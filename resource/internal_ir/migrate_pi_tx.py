"""Migrate a single legacy gpio-ir-tx line on Raspberry Pi. Never reboot."""
import os
from pathlib import Path
import re
import stat
import sys
import tempfile


def migrate(config, gpio, marker):
    if not 0 <= gpio <= 27 or config.is_symlink() or not config.is_file():
        raise ValueError("GPIO hoặc tệp boot không hợp lệ")
    original = config.read_bytes()
    lines = original.splitlines(keepends=True)
    matches = []
    section = b"all"
    for i, line in enumerate(lines):
        code = line.split(b"#", 1)[0].strip().lower()
        if code.startswith(b"["):
            section = code[1:-1].strip()
        if re.match(rb"^dtoverlay\s*=\s*gpio-ir-tx(?:\s*,|$)", code):
            match = re.fullmatch(rb"dtoverlay\s*=\s*gpio-ir-tx\s*,\s*gpio_pin\s*=\s*(\d+)", code)
            if section != b"all" or not match or int(match[1]) != gpio:
                raise ValueError(f"Kiểm tra thủ công {config}:{i+1}, TX khác chân hoặc cấu hình có điều kiện")
            matches.append(i)
    if not matches:
        return None
    if len(matches) != 1:
        raise ValueError("Có nhiều dòng TX tĩnh, cần kiểm tra thủ công")
    index = matches[0]
    lines[index] = b"#" + lines[index]
    updated = b"".join(lines)
    info = config.stat()

    def write_copy(data, suffix):
        with tempfile.NamedTemporaryFile(dir=config.parent, prefix=config.name + suffix, delete=False) as out:
            out.write(data)
            out.flush()
            current = os.fstat(out.fileno())
            if (hasattr(os, "fchown") and os.geteuid() == 0
                    and (current.st_uid, current.st_gid) != (info.st_uid, info.st_gid)):
                os.fchown(out.fileno(), info.st_uid, info.st_gid)
            if stat.S_IMODE(current.st_mode) != stat.S_IMODE(info.st_mode):
                os.chmod(out.name, stat.S_IMODE(info.st_mode))
            os.fsync(out.fileno())
        path = Path(out.name)
        if path.read_bytes() != data:
            raise OSError(f"Không xác minh được {path}")
        return path

    backup = write_copy(original, ".vbot-ir.bak.")
    temp = write_copy(updated, ".vbot-ir.tmp.")
    try:
        if config.is_symlink() or config.read_bytes() != original:
            raise OSError("Cấu hình boot vừa thay đổi, dừng ghi")
        # /run is cleared at boot. Block live TX even if VBot restarts first.
        marker.write_text(str(backup), encoding="utf-8")
        try:
            os.replace(temp, config)
        except OSError:
            marker.unlink(missing_ok=True)
            raise
        if config.read_bytes() != updated:
            raise OSError(f"Không xác minh được cấu hình boot. Bản sao lưu {backup}")
    finally:
        temp.unlink(missing_ok=True)
    return backup


def main():
    import fcntl
    if not Path("/proc/device-tree/model").read_bytes().startswith(b"Raspberry Pi "):
        raise ValueError("Chỉ hỗ trợ Raspberry Pi")
    marker = Path("/run/vbot-ir-tx-reboot")
    with open("/run/vbot-ir-tx.lock", "a") as lock:
        fcntl.flock(lock, fcntl.LOCK_EX)
        config = next(p for p in (Path("/boot/firmware/config.txt"), Path("/boot/config.txt")) if p.is_file())
        if marker.exists():
            print(marker.read_text())
            return
        backup = migrate(config, int(sys.argv[1]), marker)
        if backup:
            print(backup)


if __name__ == "__main__":
    try:
        main()
    except (OSError, ValueError) as error:
        sys.exit(str(error))
