"""Offline only. Never import or execute code from the target filesystem."""
import argparse
import json
import os
from pathlib import Path
import re
import shutil
import stat
import tempfile

APP = "home/pi/VBot_Offline/"
UNIT = "etc/systemd/system/"
KEYS = {
    UNIT+"vbot-image-keys.service": b"""[Unit]
Description=Generate missing SSH host keys for VBot
After=local-fs.target
Before=ssh.service
[Service]
Type=oneshot
ExecStart=/usr/bin/ssh-keygen -A
""",
    UNIT+"ssh.service.d/90-vbot-image.conf": b"""[Unit]
Requires=vbot-image-keys.service
After=vbot-image-keys.service
""",
    "etc/machine-id": b"",
}


def validate_mount(root):
    if os.geteuid() or root == Path("/") or root in Path(__file__).resolve().parents:
        raise ValueError("Run as root from outside the offline image")
    mounts = []
    for line in Path("/proc/self/mountinfo").read_text().splitlines():
        fields, source = line.split(" - ", 1)
        fields = fields.split()
        point = Path(re.sub(r"\\([0-7]{3})", lambda m: chr(int(m[1], 8)), fields[4]))
        if root in point.parents:
            raise ValueError("Unmount nested filesystems first")
        if fields[2] == "%d:%d" % (os.major(root.stat().st_dev), os.minor(root.stat().st_dev)):
            mounts.append((point, fields[3], source.split()[:2]))
    if len(mounts) != 1 or mounts[0][:2] != (root, "/") or not re.fullmatch(
            r"ext4 /dev/loop\d+p\d+", " ".join(mounts[0][2])):
        raise ValueError("Expected a separate ext4 loop partition mounted exactly at --root")


def checked(root, rel):
    path = root
    if Path(rel).is_absolute() or ".." in Path(rel).parts:
        raise ValueError(rel)
    for part in Path(rel).parts:
        path /= part
        if path.is_symlink():
            raise ValueError("Unexpected symlink: "+rel)
        if path.exists() and not (path.is_dir() or path.is_file()):
            raise ValueError("Unexpected file type: "+rel)
    return path


def replace(path, data, mode=0o644):
    path.parent.mkdir(parents=True, exist_ok=True)
    with tempfile.NamedTemporaryFile(dir=path.parent, delete=False) as stream:
        tmp = Path(stream.name)
        stream.write(data)
    try:
        if path.exists():
            info = path.stat()
            os.chown(tmp, info.st_uid, info.st_gid)
            mode = stat.S_IMODE(info.st_mode) & 0o777
            if hasattr(os, "listxattr") and "system.posix_acl_access" in os.listxattr(path):
                os.setxattr(tmp, "system.posix_acl_access", os.getxattr(path, "system.posix_acl_access"))
        tmp.chmod(mode)
        tmp.replace(path)
    finally:
        tmp.unlink(missing_ok=True)


def inspect_image(root, clean, apply=False):
    get = lambda rel: checked(root, rel)
    for rel in ("etc/armbian-release", "usr/bin/ssh-keygen", APP+"Start.py", APP+"Config.json"):
        if not get(rel).is_file():
            raise ValueError("Missing "+rel)
    versions = {}
    for name, rel in (("program", "Version.json"), ("webui", "html/Version.json")):
        version = json.loads(get(APP+rel).read_text("utf-8-sig"))["version"]
        if not re.fullmatch(r"[0-9A-Za-z._+-]{1,50}", version):
            raise ValueError("Invalid version")
        versions[name] = version
    print("VBot", versions)
    blocked = []
    for rel in ("home/pi/BUILD_SO", "home/pi/VBot_Offline_Old", "var/backups/vbot",
                APP+".git", "var/lib/tailscale/tailscaled.state", "root/.cloudflared"):
        if get(rel).exists():
            blocked.append(rel)
    service = get("home/pi/.config/systemd/user/default.target.wants")/"VBot_Offline.service"
    if (not service.is_symlink() or os.readlink(service) not in (
            "../VBot_Offline.service", "/home/pi/.config/systemd/user/VBot_Offline.service")
            or not get("home/pi/.config/systemd/user/VBot_Offline.service").is_file()):
        blocked.append("VBot_Offline.service")
    manifest = Path(__file__).resolve().parents[1]/"tools/diagnostic_modules.txt"
    modules = [Path(s).stem for s in manifest.read_text().splitlines() if s.endswith(".py")]
    if len(set(modules)) != 61 or not all(name.isidentifier() for name in modules):
        raise ValueError("Expected 61 distinct VBot modules for this image profile")
    binaries = [name+".cpython-311-aarch64-linux-gnu.so" for name in modules]
    binaries += ["resource/tools/bin/arm64/libvbot_dbus_rs.so",
                 "resource/vbot_one_hub/bin/arm64/libvbot_hw_rs.so"]
    for rel in binaries:
        file = get(APP+rel)
        if file.is_file():
            with file.open("rb") as stream:
                header = stream.read(20)
                if header[:6] == b"\x7fELF\x02\x01" and header[16:20] == b"\x03\x00\xb7\x00":
                    continue
        blocked.append(rel)
    writes = dict(KEYS)
    writes["etc/vbot-image.json"] = (json.dumps(versions)+"\n").encode()
    if clean:
        clean = clean.resolve(strict=True)
        if root in clean.parents or not clean.is_file():
            raise ValueError("Use a trusted clean config outside the image")
        data = clean.read_bytes()
        config = json.loads(data.decode("utf-8-sig"))
        if not isinstance(config, dict) or not config:
            raise ValueError("Invalid clean config")
        writes[APP+"Config.json"] = data
    else:
        blocked.append("--clean-config")
    changes = {}
    for rel, data in writes.items():
        path = get(rel)
        if path.is_file() and path.read_bytes() == data:
            continue
        if path.is_dir() or (rel.startswith(UNIT) and path.exists()):
            blocked.append(rel)
        else:
            changes[path] = data
    remove = set()
    def mark(rel):
        path = get(rel)
        if path.exists():
            remove.add(path)
    for rel in ("home/pi/.ssh", "root/.ssh", "root/.bash_history", "home/pi/.bash_history",
                "var/lib/systemd/random-seed", APP+"stt_token_google_cloud.json",
                APP+"tts_token_google_cloud.json", APP+"Backup_Upgrade", APP+"html/Backup_Upgrade"):
        mark(rel)
    dbus = get("var/lib/dbus")/"machine-id"
    if dbus.is_symlink():
        if os.readlink(dbus) not in ("/etc/machine-id", "../../../etc/machine-id"):
            blocked.append("var/lib/dbus/machine-id")
    else:
        mark("var/lib/dbus/machine-id")
    for profile in get("etc/NetworkManager/system-connections").glob("*"):
        rel = str(profile.relative_to(root))
        if profile.is_file() and re.search(rb"(?m)^type=(wifi|802-11-wireless)\s*$", get(rel).read_bytes()):
            mark(rel)
        else:
            blocked.append("Review non-WiFi NetworkManager profile "+ascii(rel))
    for folder, pattern in (("etc/ssh","ssh_host_*_key*"), ("etc/wpa_supplicant","wpa_supplicant*.conf"),
                            ("var/lib/bluetooth","*"),
                            ("var/lib/dhcp","*"), ("var/log/journal","*"), ("var/hdd.log","*"),
                            (APP+"html/includes/cache","*"), (APP+"resource/log","*")):
        for path in get(folder).glob(pattern):
            mark(str(path.relative_to(root)))
    for name in modules:
        mark(APP+name+".py")
    for path in get(APP).rglob("__pycache__"):
        mark(str(path.relative_to(root)))
    for path in get("var/log").rglob("*"):
        if path.is_file() and not path.is_symlink() and path.stat().st_size and not any(
                p in remove for p in path.parents):
            changes[get(str(path.relative_to(root)))] = b""
    print("Blocked:", blocked, "Replace:", len(changes), "Remove:", len(remove))
    for path in sorted(changes.keys() | remove):
        print("replace" if path in changes else "remove", ascii(str(path.relative_to(root))))
    if apply:
        if blocked:
            raise ValueError("Resolve blockers before applying")
        for path, data in changes.items():
            replace(path, data)
        for path in sorted(remove, key=lambda p: len(p.parts), reverse=True):
            if path.is_dir():
                shutil.rmtree(path)
            else:
                path.unlink()
        os.sync()
        return inspect_image(root, clean)
    return not (blocked or changes or remove)


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("mode", choices=["prepare", "verify"])
    parser.add_argument("--root", type=Path, required=True)
    parser.add_argument("--clean-config", type=Path)
    parser.add_argument("--apply", action="store_true")
    args = parser.parse_args()
    if args.apply and args.mode != "prepare":
        parser.error("verify is read-only")
    root = args.root.resolve(strict=True)
    validate_mount(root)
    return 0 if inspect_image(root, args.clean_config, args.apply) else 1


if __name__ == "__main__":
    try:
        raise SystemExit(main())
    except (OSError, ValueError, KeyError, TypeError) as error:
        raise SystemExit("STOP: "+str(error))
