"""Optional Rust C-ABI system/network/process helper loader (libvbot_hw_rs.so ABI v4).

Replaces `psutil` for process start time, PID state, and network interface addresses
(IPv4 + MAC via libc getifaddrs) with zero Python psutil overhead (~3-5 MB RAM saved).
"""
import ctypes as C
import json
import os
from pathlib import Path
import sys
import threading
import time

_LOCK = threading.Lock()
_LOADED = False
_LIB = None


def load_hw_sysinfo_lib():
    global _LOADED, _LIB
    if _LOADED:
        return _LIB
    with _LOCK:
        if _LOADED:
            return _LIB
        _LOADED = True
        if not sys.platform.startswith("linux") or os.environ.get("VBOT_USE_PYTHON_HW", "").strip().lower() in ("1", "true", "yes"):
            return None
        import platform as _plat
        resource = Path(__file__).resolve().parents[1]
        arm64 = C.sizeof(C.c_void_p) == 8 and _plat.machine().lower() in ("aarch64", "arm64")
        suffix = Path("arm64/libvbot_hw_rs.so" if arm64 else "libvbot_hw_rs.so")
        so_path = resource / "vbot_one_hub" / "bin" / suffix
        if not so_path.is_file():
            so_path = resource / "tools" / "bin" / suffix
        if arm64 and not so_path.is_file():
            so_path = resource / "tools" / "bin" / "libvbot_hw_rs.so"
        if not so_path.is_file():
            return None
        try:
            lib = C.CDLL(str(so_path))
            lib.vbot_hw_abi_version.argtypes = []
            lib.vbot_hw_abi_version.restype = C.c_int
            if int(lib.vbot_hw_abi_version()) < 4:
                return None
            lib.vbot_hw_proc_state.argtypes = [C.c_int]
            lib.vbot_hw_proc_state.restype = C.c_int
            lib.vbot_hw_proc_create_time_sec.argtypes = [C.c_int]
            lib.vbot_hw_proc_create_time_sec.restype = C.c_int64
            lib.vbot_hw_net_if_addrs_json.argtypes = [C.c_char_p, C.c_size_t]
            lib.vbot_hw_net_if_addrs_json.restype = C.c_int
            _LIB = lib
            return lib
        except OSError:
            return None


def proc_create_time_sec(pid=0):
    """Return process start epoch (seconds) via Rust /proc reader (or fallback)."""
    lib = load_hw_sysinfo_lib()
    if lib is not None:
        val = int(lib.vbot_hw_proc_create_time_sec(int(pid)))
        if val > 0:
            return val
    # Lightweight pure-Linux /proc fallback without importing psutil
    try:
        target = os.getpid() if int(pid) <= 0 else int(pid)
        with open(f"/proc/{target}/stat", "r", encoding="utf-8", errors="ignore") as f:
            txt = f.read()
        rp = txt.rfind(")")
        if rp > 0:
            start_ticks = int(txt[rp + 1:].split()[19])
            btime = None
            with open("/proc/stat", "r", encoding="utf-8", errors="ignore") as f:
                for line in f:
                    if line.startswith("btime "):
                        btime = int(line.split()[1])
                        break
            if btime is not None:
                hz = os.sysconf("SC_CLK_TCK") if hasattr(os, "sysconf") else 100
                return int(btime + start_ticks // max(1, int(hz)))
    except Exception:
        pass
    return int(time.time())


def proc_state_code(pid):
    """Return Linux process state char ('R','S','D','T','Z','X'), '' if process gone, or None on error."""
    lib = load_hw_sysinfo_lib()
    if lib is not None:
        rc = int(lib.vbot_hw_proc_state(int(pid)))
        if rc == 0:
            return ""
        if rc > 0:
            return chr(rc)
        return None
    try:
        with open(f"/proc/{int(pid)}/stat", "r", encoding="utf-8", errors="ignore") as f:
            txt = f.read()
        rp = txt.rfind(")")
        if rp > 0:
            rest = txt[rp + 1:].lstrip()
            return rest[0] if rest else None
    except FileNotFoundError:
        return ""
    except Exception:
        return None
    return None


def net_if_addrs():
    """Return {iface: {'ipv4': [...], 'mac': 'aa:bb:...' | None}} via Rust getifaddrs()."""
    lib = load_hw_sysinfo_lib()
    if lib is not None:
        buf = C.create_string_buffer(16384)
        n = int(lib.vbot_hw_net_if_addrs_json(buf, 16384))
        if n > 0:
            try:
                data = json.loads(buf.raw[:n].decode("utf-8", errors="replace"))
                if isinstance(data, dict):
                    return data
            except Exception:
                pass
    return None
