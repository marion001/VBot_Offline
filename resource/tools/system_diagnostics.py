"""Read-only inventory for the system interpreter. Run with python3 -I -S."""

import json
import os
import re
import struct
import sys
import sysconfig
from importlib import metadata
from pathlib import Path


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
    if "--check-modules" in sys.argv:
        try:
            count = check_modules(root, suffix, bits)
        except (OSError, ValueError, TypeError) as exc:
            raise SystemExit(f"Module check failed ({suffix}): {exc}") from None
        print(f"VBot modules OK: {count} ({suffix})")
        return
    data = {"version": version, "bits": bits, "suffix": suffix}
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
    main()
