"""Định tuyến nạp file nhị phân (.so / binary) tự động theo kiến trúc CPU (armhf vs aarch64).

Quy ước thư mục trong resource/:
- 32-bit (armv7l/armhf): đường dẫn gốc `<base_dir>/<filename>` (giữ nguyên 100% tương thích ngược)
- 64-bit (aarch64/arm64): ưu tiên `<base_dir>/arm64/<filename>` trước, fallback `<base_dir>/<filename>`
  (luôn xác thực ELF class khớp 32-bit/64-bit để tránh load nhầm).
"""

import platform
import struct
from pathlib import Path

_IS_ARM64 = struct.calcsize("P") == 8 and platform.machine().lower() in ("aarch64", "arm64")
_HOST_ELF_CLASS = 2 if struct.calcsize("P") == 8 else 1


def is_arm64():
    return _IS_ARM64


def elf_matches_host(path):
    try:
        with open(path, "rb") as fh:
            hdr = fh.read(5)
        return len(hdr) >= 5 and hdr[:4] == b"\x7fELF" and hdr[4] == _HOST_ELF_CLASS
    except OSError:
        return False


def resolve_native_path(base_dir, filename, require_elf_match=True):
    """Trả về đường dẫn (str) của file nhị phân tương thích kiến trúc hiện tại."""
    base = Path(base_dir)
    candidates = [base / "arm64" / filename, base / filename] if _IS_ARM64 else [base / filename]
    # Older compiled GPIO, IR, LED and Hub clients still pass resource/tools/bin.
    if filename == "libvbot_hw_rs.so" and base.name == "bin" and base.parent.name in ("tools", "vbot_one_hub"):
        resource = base.parent.parent
        suffix = Path("arm64") / filename if _IS_ARM64 else Path(filename)
        candidates = [resource / folder / "bin" / suffix for folder in ("vbot_one_hub", "tools")]
        if _IS_ARM64:
            candidates.append(resource / "tools" / "bin" / filename)
        default = candidates[0]
    else:
        default = candidates[0] if _IS_ARM64 and (base / "arm64").is_dir() else base / filename
    for cand in candidates:
        if cand.is_file():
            if not require_elf_match or elf_matches_host(cand):
                return str(cand)
    return str(default)
