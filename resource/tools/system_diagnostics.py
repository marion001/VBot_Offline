"""Read-only by default. Only --recover-failed can start enabled failed units."""

import json
import os
import re
import struct
import subprocess
import sys
import sysconfig
from importlib import metadata
from pathlib import Path


RECOVERABLE = ("vbot-one-hub.service", "vbot-multiroom.service",
               "vbot-multiroom-controller.service", "vbot-multiroom-bridge.service",
               "shairport-sync.service", "bluealsa.service")


def unit_state(unit):
    if unit not in RECOVERABLE:
        raise ValueError("Unknown service")
    result = subprocess.run(
        ["/usr/bin/systemctl", "show", "-p", "LoadState,ActiveState,UnitFileState", unit],
        timeout=4, capture_output=True, text=True, check=True)
    return dict(line.split("=", 1) for line in result.stdout.splitlines() if "=" in line)


def recover_failed(unit):
    state = unit_state(unit)
    if (state.get("LoadState"), state.get("UnitFileState"), state.get("ActiveState")) != (
            "loaded", "enabled", "failed"):
        return "skipped"
    # One attempt. Never restart an active service or reset systemd's rate limit.
    subprocess.run(["/usr/bin/systemctl", "start", unit], timeout=20,
                   capture_output=True, check=True)
    return "started" if unit_state(unit).get("ActiveState") == "active" else "not_ready"


def rust_libraries(root, bits):
    result = {}
    for folder, name in (("tools", "libvbot_dbus_rs.so"), ("vbot_one_hub", "libvbot_hw_rs.so"),
                         ("microwakeword","libvbot_mww_rs.so"),("multiroom_audio","libvbot_multiroom_sender_rs.so"),
                         ("equalizer","libvbot_eq.so"),("ai_engine","libvbot_kb_rs.so")):
        subdir={"microwakeword":"lib","equalizer":""}.get(folder,"bin")
        binary = root / "resource" / folder / subdir / ("arm64" if bits == 64 else "") / name
        try:
            with binary.open("rb") as stream:
                header = stream.read(20)
                expected = (2, 183) if bits == 64 else (1, 40)
                if (header[:6] != b"\x7fELF" + bytes([expected[0], 1])
                        or header[16:20] != bytes([3, 0, expected[1], 0])):
                    result[name] = "invalid"
                else:
                    if folder not in ("tools","vbot_one_hub"):
                        result[name]="ok"
                        continue
                    symbols = (("vbot_dbus_call_scalar_alloc",) if folder == "tools" else
                               ("vbot_hw_abi_version", "vbot_hub_create", "vbot_hub_destroy", "vbot_hub_exchange"))
                    data = stream.read(4194304)
                    result[name] = "ok" if all(s.encode("ascii") + b"\0" in data for s in symbols) else "legacy"
        except OSError:
            result[name] = "unavailable"
    return result


def requirements(path):
    result = {}
    for line in path.read_text(encoding="utf-8-sig").splitlines():
        match = re.fullmatch(
            r"([a-zA-Z0-9][\w.-]*)(?:==|\s+)(\d[\w.!+-]*)", line.strip()
        )
        if match:
            result[re.sub(r"[-_.]+", "-", match[1].lower())] = match[2]
    return result


def manifest(root, bits):
    lock = Path("/var/lib/vbot-armbian/python-requirements.txt")
    if (
        (root / ".vbot-managed-permissions").is_file()
        and lock.is_file()
        and lock.stat().st_uid == 0
    ):
        return lock
    image = Path("/os_image_created.txt")
    if (
        bits == 64
        and image.is_file()
        and "Armbian-Bookworm-aarch64" in image.read_text()
    ):
        return root / "resource/pip_list_lib_armbian_bookworm_aarch64.txt"
    return (
        root
        / "resource"
        / ("pip_list_lib_arm64.txt" if bits == 64 else "pip_list_lib.txt")
    )


def packages(root, bits, version, inventory=None):
    path = manifest(root, bits)
    expected = requirements(path)
    if bits == 64:
        expected.pop("snowboy", None)
    if not expected:
        raise ValueError("empty manifest")
    installed = {}
    # Read metadata only. Never execute .pth files or import user packages as Apache.
    user = root.parent / ".local/lib" / ("python" + version) / "site-packages"
    if (
        inventory is None
        and os.geteuid() != root.parent.stat().st_uid
        and not os.access(user, os.R_OK | os.X_OK)
    ):
        raise PermissionError("User packages unavailable")
    paths = [
        user,
        Path("/usr/local/lib/python" + version + "/dist-packages"),
        Path("/usr/lib/python3/dist-packages"),
    ]
    if inventory is not None:
        installed = {
            re.sub(r"[-_.]+", "-", item["name"].lower()): item["version"]
            for item in inventory
            if isinstance(item, dict)
            and isinstance(item.get("name"), str)
            and isinstance(item.get("version"), str)
        }
        if not installed:
            raise ValueError("empty package list")
        paths = []
    for directory in paths:
        if not directory.is_dir():
            continue
        for package in metadata.distributions(path=[str(directory)]):
            name = package.metadata.get("Name")
            if name and package.version:
                installed.setdefault(
                    re.sub(r"[-_.]+", "-", name.lower()), package.version
                )
    missing = sorted(expected.keys() - installed.keys())
    wrong = sorted(
        k for k in expected.keys() & installed.keys() if installed[k] != expected[k]
    )
    return {
        "manifest": path.name,
        "total": len(expected),
        "missing": missing,
        "wrong": wrong,
    }


def modules(root, suffix, bits, *, deep=False):
    names = (root / "resource/tools/diagnostic_modules.txt").read_text(encoding="utf-8-sig").splitlines()
    if (
        not names
        or len(set(names)) != len(names)
        or not all(re.fullmatch(r"[A-Za-z_][A-Za-z0-9_]*\.py", s) for s in names)
    ):
        raise ValueError("bad inventory")
    result = {
        "total": len(names),
        "source": [],
        "missing": [],
        "invalid": [],
        "extra": [],
    }
    for name in names:
        key = name[:-3]
        binary = root / (key + suffix)
        if not binary.is_file():
            result["source" if (root / name).is_file() else "missing"].append(key)
            continue
        with binary.open("rb") as f:
            header = f.read(20)
        expected = (2, 183) if bits == 64 else (1, 40)
        if (
            len(header) < 20
            or header[:4] != b"\x7fELF"
            or header[5] != 1
            or header[16:18] != b"\x03\x00"  # ET_DYN
            or (header[4], header[18:20])
            != (expected[0], expected[1].to_bytes(2, "little"))
        ):
            result["invalid"].append(key)
        elif deep and b"PyInit_" + key.encode("ascii") + b"\0" not in binary.read_bytes():
            result["invalid"].append(key)
    known = {name[:-3] for name in names}
    result["extra"] = sorted(
        {
            p.name.split(".")[0]
            for p in root.glob("*.cpython-*.so")
            if not p.name.endswith(suffix) and p.name.split(".")[0] in known
        }
    )
    return result


def check_modules(root, suffix, bits):
    report = modules(root, suffix, bits, deep=True)
    if report["source"] and len(report["source"]) != report["total"]:
        raise ValueError("Mixed source and binary modules: " + str(report))
    if any(report[field] for field in ("missing", "invalid", "extra")):
        raise ValueError("Invalid module inventory: " + str(report))
    for name in report["source"]:
        if not (root / (name + ".py")).stat().st_size:
            raise ValueError("Empty source: " + name)
    return report["total"]


def main():
    root = Path(__file__).resolve().parents[2]
    bits = struct.calcsize("P") * 8
    version = f"{sys.version_info.major}.{sys.version_info.minor}"
    suffix = sysconfig.get_config_var("EXT_SUFFIX")
    if "--recover-failed" in sys.argv:
        if sys.argv[1:] != ["--recover-failed"] or os.geteuid() != 0:
            raise SystemExit("Run --recover-failed alone as root")
        report = {}
        for unit in RECOVERABLE:
            try:
                report[unit] = recover_failed(unit)
            except (subprocess.SubprocessError, OSError):
                report[unit] = "error"
        print(json.dumps(report))
        return int(any(v in ("error", "not_ready") for v in report.values()))
    if "--check-modules" in sys.argv:
        try:
            count = check_modules(root, suffix, bits)
        except (OSError, ValueError, TypeError) as exc:
            raise SystemExit(f"Module check failed ({suffix}): {exc}") from None
        print(f"VBot modules OK: {count} ({suffix})")
        return
    data = {"version": version, "bits": bits, "suffix": suffix,
            "rust": rust_libraries(root, bits)}
    inventory = None
    if "--inventory" in sys.argv:
        inventory = json.load(sys.stdin)
        if not isinstance(inventory, list):
            raise ValueError("invalid inventory")
    for key, function, arg in (
        ("modules", modules, (root, suffix, bits)),
        ("pip", packages, (root, bits, version, inventory)),
    ):
        try:
            data[key] = function(*arg)
        except (OSError, ValueError, TypeError):
            data[key] = None
    print(json.dumps(data))


if __name__ == "__main__":
    sys.exit(main())
