"""Optional Rust C-ABI D-Bus signal listener & sync client loader (libvbot_dbus_rs.so).

Replaces GLib.MainLoop + pydbus for AirPlay (Shairport-Sync), Bluetooth (BlueZ),
and DLNA Renderer (gmediarender MPRIS) with 0-ms shutdown and zero GLib overhead.
Set VBOT_USE_PYTHON_DBUS=1 to force fallback to GLib/pydbus.
"""
import ctypes as C
import json
import math
import os
from pathlib import Path
import subprocess
import sys
import threading
import time

_LOCK = threading.Lock()
_LOADED = False
_LIB = None
_CLOSED_SENTINEL = (1 << (C.sizeof(C.c_size_t) * 8)) - 1  # usize::MAX


def load_rust_dbus():
    """Return configured CDLL for libvbot_dbus_rs.so on Linux, or None to use Python fallback."""
    global _LOADED, _LIB
    if _LOADED:
        return _LIB
    with _LOCK:
        if _LOADED:
            return _LIB
        _LOADED = True
        if not sys.platform.startswith("linux") or os.environ.get("VBOT_USE_PYTHON_DBUS", "").strip().lower() in ("1", "true", "yes"):
            return None
        import platform as _plat
        _bin_dir = Path(__file__).resolve().parent / "bin"
        so_path = (_bin_dir / "arm64" / "libvbot_dbus_rs.so") if C.sizeof(C.c_void_p) == 8 and _plat.machine().lower() in ("aarch64", "arm64") and (_bin_dir / "arm64" / "libvbot_dbus_rs.so").is_file() else (_bin_dir / "libvbot_dbus_rs.so")
        if not so_path.is_file():
            return None
        try:
            lib = C.CDLL(str(so_path))
            lib.vbot_dbus_abi_version.argtypes = []
            lib.vbot_dbus_abi_version.restype = C.c_int
            abi = int(lib.vbot_dbus_abi_version())
            if abi < 1:
                return None

            lib.vbot_dbus_free_str.argtypes = [C.c_void_p]
            lib.vbot_dbus_free_str.restype = None

            lib.vbot_dbus_open_system.argtypes = []
            lib.vbot_dbus_open_system.restype = C.c_void_p

            lib.vbot_dbus_add_match.argtypes = [C.c_void_p, C.c_char_p]
            lib.vbot_dbus_add_match.restype = C.c_int

            lib.vbot_dbus_poll_signal_alloc.argtypes = [C.c_void_p, C.c_int, C.POINTER(C.c_size_t)]
            lib.vbot_dbus_poll_signal_alloc.restype = C.c_void_p

            lib.vbot_dbus_wake.argtypes = [C.c_void_p]
            lib.vbot_dbus_wake.restype = None

            lib.vbot_dbus_close.argtypes = [C.c_void_p]
            lib.vbot_dbus_close.restype = None

            lib.vbot_dbus_destroy.argtypes = [C.c_void_p]
            lib.vbot_dbus_destroy.restype = None

            lib.vbot_dbus_get_all_props_alloc.argtypes = [
                C.c_char_p, C.c_char_p, C.c_char_p, C.c_int, C.POINTER(C.c_size_t),
            ]
            lib.vbot_dbus_get_all_props_alloc.restype = C.c_void_p

            lib.vbot_dbus_get_prop_alloc.argtypes = [
                C.c_char_p, C.c_char_p, C.c_char_p, C.c_char_p, C.c_int, C.POINTER(C.c_size_t),
            ]
            lib.vbot_dbus_get_prop_alloc.restype = C.c_void_p

            lib.vbot_dbus_call_void.argtypes = [
                C.c_char_p, C.c_char_p, C.c_char_p, C.c_char_p, C.c_int,
            ]
            lib.vbot_dbus_call_void.restype = C.c_int

            lib.vbot_dbus_set_prop_scalar.argtypes = [
                C.c_char_p, C.c_char_p, C.c_char_p, C.c_char_p, C.c_int, C.c_double, C.c_int,
            ]
            lib.vbot_dbus_set_prop_scalar.restype = C.c_int

            if abi >= 2:
                lib.vbot_dbus_call_void_reply_json_alloc.argtypes = [
                    C.c_char_p, C.c_char_p, C.c_char_p, C.c_char_p, C.c_int, C.POINTER(C.c_size_t),
                ]
                lib.vbot_dbus_call_void_reply_json_alloc.restype = C.c_void_p
                lib.vbot_dbus_set_prop_bytes.argtypes = [
                    C.c_char_p, C.c_char_p, C.c_char_p, C.c_char_p, C.c_char_p, C.c_size_t, C.c_int,
                ]
                lib.vbot_dbus_set_prop_bytes.restype = C.c_int
                lib.vbot_dbus_systemd_unit_state_alloc.argtypes = [
                    C.c_char_p, C.c_int, C.POINTER(C.c_size_t),
                ]
                lib.vbot_dbus_systemd_unit_state_alloc.restype = C.c_void_p

            if abi >= 3:
                lib.vbot_dbus_avahi_open.argtypes = []
                lib.vbot_dbus_avahi_open.restype = C.c_void_p
                lib.vbot_dbus_avahi_add_address.argtypes = [C.c_void_p, C.c_char_p, C.c_char_p]
                lib.vbot_dbus_avahi_add_address.restype = C.c_int
                lib.vbot_dbus_avahi_add_service.argtypes = [
                    C.c_void_p, C.c_char_p, C.c_char_p, C.c_char_p, C.c_uint16, C.c_char_p,
                ]
                lib.vbot_dbus_avahi_add_service.restype = C.c_int
                lib.vbot_dbus_avahi_commit.argtypes = [C.c_void_p]
                lib.vbot_dbus_avahi_commit.restype = C.c_int
                lib.vbot_dbus_avahi_reset.argtypes = [C.c_void_p]
                lib.vbot_dbus_avahi_reset.restype = C.c_int
                lib.vbot_dbus_avahi_close.argtypes = [C.c_void_p]
                lib.vbot_dbus_avahi_close.restype = None

            if abi >= 4:
                lib.vbot_dbus_call_ex_alloc.argtypes = [
                    C.c_char_p, C.c_char_p, C.c_char_p, C.c_char_p, C.c_char_p, C.c_int, C.POINTER(C.c_size_t),
                ]
                lib.vbot_dbus_call_ex_alloc.restype = C.c_void_p
                lib.vbot_dbus_set_prop_bool_ex_alloc.argtypes = [
                    C.c_char_p, C.c_char_p, C.c_char_p, C.c_char_p, C.c_int, C.c_int, C.POINTER(C.c_size_t),
                ]
                lib.vbot_dbus_set_prop_bool_ex_alloc.restype = C.c_void_p

            if abi >= 6:
                lib.vbot_dbus_call_scalar_alloc.argtypes = [
                    C.c_char_p, C.c_char_p, C.c_char_p, C.c_char_p,
                    C.c_int, C.c_void_p, C.c_int, C.POINTER(C.c_size_t),
                ]
                lib.vbot_dbus_call_scalar_alloc.restype = C.c_void_p

            if abi >= 5:
                lib.vbot_dbus_avahi_resolve_host_alloc.argtypes = [
                    C.c_char_p, C.c_int, C.POINTER(C.c_size_t),
                ]
                lib.vbot_dbus_avahi_resolve_host_alloc.restype = C.c_void_p
                lib.vbot_dbus_avahi_browse_alloc.argtypes = [
                    C.c_char_p, C.c_char_p, C.c_int, C.POINTER(C.c_size_t),
                ]
                lib.vbot_dbus_avahi_browse_alloc.restype = C.c_void_p

            _LIB = lib
            return lib
        except OSError:
            return None


def is_available():
    return load_rust_dbus() is not None


class RustDbusListener:
    """Private SystemBus D-Bus signal listener backed by Rust libvbot_dbus_rs.so (0-ms shutdown)."""

    def __init__(self, lib=None):
        self._lib = lib or load_rust_dbus()
        if self._lib is None:
            raise RuntimeError("libvbot_dbus_rs.so không khả dụng")
        self._handle = self._lib.vbot_dbus_open_system()
        if not self._handle:
            raise RuntimeError("Không mở được kết nối SystemBus qua libvbot_dbus_rs.so")
        self._destroyed = False
        self._lock = threading.Lock()
        self._cv = threading.Condition(self._lock)
        self._in_flight = 0

    def add_match(self, rule):
        with self._lock:
            if not self._handle or self._destroyed:
                return False
            h = self._handle
            self._in_flight += 1
        try:
            rc = int(self._lib.vbot_dbus_add_match(h, str(rule).encode("utf-8")))
            if rc != 1:
                raise RuntimeError(f"vbot_dbus_add_match thất bại (rc={rc}): {rule}")
            return True
        finally:
            with self._lock:
                self._in_flight -= 1
                if self._in_flight == 0:
                    self._cv.notify_all()

    def poll_signal(self, timeout_ms=1000):
        """Chờ tín hiệu D-Bus ngoài GIL. Trả ('signal', dict) | ('disconnected', None) | ('timeout', None) | ('closed', None)."""
        with self._lock:
            if not self._handle or self._destroyed:
                return "closed", None
            h = self._handle
            self._in_flight += 1
        try:
            out_len = C.c_size_t(0)
            ptr = self._lib.vbot_dbus_poll_signal_alloc(h, int(timeout_ms), C.byref(out_len))
            if not ptr:
                if int(out_len.value) == _CLOSED_SENTINEL:
                    return "closed", None
                return "timeout", None
            try:
                raw = C.string_at(ptr, int(out_len.value)).decode("utf-8", errors="replace")
            finally:
                self._lib.vbot_dbus_free_str(ptr)
            data = json.loads(raw)
            if isinstance(data, dict) and data.get("type") == "disconnected":
                return "disconnected", None
            return "signal", data
        finally:
            with self._lock:
                self._in_flight -= 1
                if self._in_flight == 0:
                    self._cv.notify_all()

    def wake(self):
        with self._lock:
            h = self._handle if not self._destroyed else None
            if h:
                self._lib.vbot_dbus_wake(h)

    def stop(self):
        with self._lock:
            h = self._handle if not self._destroyed else None
            if h:
                self._lib.vbot_dbus_close(h)

    def quit(self):
        """Alias tương thích GLib.MainLoop.quit()."""
        self.stop()

    def is_running(self):
        return bool(self._handle and not self._destroyed)

    def destroy(self):
        with self._lock:
            if self._destroyed:
                return
            self._destroyed = True
            h = self._handle
            if h:
                try:
                    self._lib.vbot_dbus_close(h)
                except Exception:
                    pass
            deadline = time.monotonic() + 2.0
            while self._in_flight > 0:
                rem = deadline - time.monotonic()
                if rem <= 0:
                    return
                self._cv.wait(timeout=rem)
            self._handle = None
        if h:
            self._lib.vbot_dbus_destroy(h)

    def __del__(self):
        try:
            self.destroy()
        except Exception:
            pass


def get_all_props(dest, path, iface, timeout_ms=2500):
    """Đọc Properties.GetAll(iface) qua Rust; trả dict hoặc None nếu lỗi."""
    lib = load_rust_dbus()
    if lib is None:
        return None
    out_len = C.c_size_t(0)
    ptr = lib.vbot_dbus_get_all_props_alloc(
        str(dest).encode("utf-8"),
        str(path).encode("utf-8"),
        str(iface).encode("utf-8"),
        int(timeout_ms),
        C.byref(out_len),
    )
    if not ptr:
        return None
    try:
        raw = C.string_at(ptr, int(out_len.value)).decode("utf-8", errors="replace")
    finally:
        lib.vbot_dbus_free_str(ptr)
    try:
        data = json.loads(raw)
        return data if isinstance(data, dict) else None
    except Exception:
        return None


def get_prop(dest, path, iface, prop, timeout_ms=2500):
    """Đọc Properties.Get(iface, prop) qua Rust; trả (True, val) hoặc (False, None)."""
    lib = load_rust_dbus()
    if lib is None:
        return False, None
    out_len = C.c_size_t(0)
    ptr = lib.vbot_dbus_get_prop_alloc(
        str(dest).encode("utf-8"),
        str(path).encode("utf-8"),
        str(iface).encode("utf-8"),
        str(prop).encode("utf-8"),
        int(timeout_ms),
        C.byref(out_len),
    )
    if not ptr:
        return False, None
    try:
        raw = C.string_at(ptr, int(out_len.value)).decode("utf-8", errors="replace")
    finally:
        lib.vbot_dbus_free_str(ptr)
    try:
        return True, json.loads(raw)
    except Exception:
        return False, None


def call_void(dest, path, iface, method, timeout_ms=2500):
    """Gọi method D-Bus 0 tham số qua Rust; trả True nếu thành công."""
    lib = load_rust_dbus()
    if lib is None:
        return False
    rc = int(lib.vbot_dbus_call_void(
        str(dest).encode("utf-8"),
        str(path).encode("utf-8"),
        str(iface).encode("utf-8"),
        str(method).encode("utf-8"),
        int(timeout_ms),
    ))
    return rc == 1


def call_method_ex(dest, path, iface, method, str_arg=None, timeout_ms=10000):
    """Gọi method D-Bus (0 tham số hoặc 1 tham số chuỗi, vd ConnectProfile(uuid)) kèm chuỗi lỗi chính xác (ABI v4)."""
    lib = load_rust_dbus()
    if lib is None or not hasattr(lib, "vbot_dbus_call_ex_alloc"):
        return False, "libvbot_dbus_rs ABI v4 unavailable"
    err_len = C.c_size_t(0)
    arg_b = str(str_arg).encode("utf-8") if str_arg is not None else None
    ptr = lib.vbot_dbus_call_ex_alloc(
        str(dest).encode("utf-8"),
        str(path).encode("utf-8"),
        str(iface).encode("utf-8"),
        str(method).encode("utf-8"),
        arg_b,
        int(timeout_ms),
        C.byref(err_len),
    )
    if not ptr:
        return True, ""
    try:
        err = C.string_at(ptr, int(err_len.value)).decode("utf-8", errors="replace")
    finally:
        lib.vbot_dbus_free_str(ptr)
    return False, err


def set_prop_bool_ex(dest, path, iface, prop, value, timeout_ms=5000):
    """Đặt thuộc tính bool qua org.freedesktop.DBus.Properties.Set kèm chuỗi lỗi chính xác (ABI v4)."""
    lib = load_rust_dbus()
    if lib is None or not hasattr(lib, "vbot_dbus_set_prop_bool_ex_alloc"):
        return False, "libvbot_dbus_rs ABI v4 unavailable"
    err_len = C.c_size_t(0)
    ptr = lib.vbot_dbus_set_prop_bool_ex_alloc(
        str(dest).encode("utf-8"),
        str(path).encode("utf-8"),
        str(iface).encode("utf-8"),
        str(prop).encode("utf-8"),
        1 if value else 0,
        int(timeout_ms),
        C.byref(err_len),
    )
    if not ptr:
        return True, ""
    try:
        err = C.string_at(ptr, int(err_len.value)).decode("utf-8", errors="replace")
    finally:
        lib.vbot_dbus_free_str(ptr)
    return False, err


def set_prop_bool(dest, path, iface, prop, value, timeout_ms=2500):
    lib = load_rust_dbus()
    if lib is None:
        return False
    rc = int(lib.vbot_dbus_set_prop_scalar(
        str(dest).encode("utf-8"),
        str(path).encode("utf-8"),
        str(iface).encode("utf-8"),
        str(prop).encode("utf-8"),
        0,
        1.0 if value else 0.0,
        int(timeout_ms),
    ))
    return rc == 1


def set_prop_double(dest, path, iface, prop, value, timeout_ms=2500):
    lib = load_rust_dbus()
    if lib is None:
        return False
    rc = int(lib.vbot_dbus_set_prop_scalar(
        str(dest).encode("utf-8"),
        str(path).encode("utf-8"),
        str(iface).encode("utf-8"),
        str(prop).encode("utf-8"),
        1,
        float(value),
        int(timeout_ms),
    ))
    return rc == 1


def set_prop_bytes(dest, path, iface, prop, data_bytes, timeout_ms=2500):
    lib = load_rust_dbus()
    if lib is None or not hasattr(lib, "vbot_dbus_set_prop_bytes"):
        return False
    raw = bytes(data_bytes)
    rc = int(lib.vbot_dbus_set_prop_bytes(
        str(dest).encode("utf-8"),
        str(path).encode("utf-8"),
        str(iface).encode("utf-8"),
        str(prop).encode("utf-8"),
        raw,
        len(raw),
        int(timeout_ms),
    ))
    return rc == 1


def call_void_reply_json(dest, path, iface, method, timeout_ms=4000):
    lib = load_rust_dbus()
    if lib is None or not hasattr(lib, "vbot_dbus_call_void_reply_json_alloc"):
        return False, None
    out_len = C.c_size_t(0)
    ptr = lib.vbot_dbus_call_void_reply_json_alloc(
        str(dest).encode("utf-8"),
        str(path).encode("utf-8"),
        str(iface).encode("utf-8"),
        str(method).encode("utf-8"),
        int(timeout_ms),
        C.byref(out_len),
    )
    if not ptr:
        return False, None
    try:
        raw = C.string_at(ptr, int(out_len.value)).decode("utf-8", errors="replace")
    finally:
        lib.vbot_dbus_free_str(ptr)
    try:
        return True, json.loads(raw)
    except Exception:
        return False, None


def systemd_unit_state(unit, timeout_ms=2000):
    """Đọc LoadState/ActiveState/SubState/MainPID của unit systemd trực tiếp qua D-Bus (< 1 ms, 0 fork systemctl)."""
    lib = load_rust_dbus()
    if lib is None or not hasattr(lib, "vbot_dbus_systemd_unit_state_alloc") or not unit:
        return None
    out_len = C.c_size_t(0)
    ptr = lib.vbot_dbus_systemd_unit_state_alloc(
        str(unit).encode("utf-8"),
        int(timeout_ms),
        C.byref(out_len),
    )
    if not ptr:
        return None
    try:
        raw = C.string_at(ptr, int(out_len.value)).decode("utf-8", errors="replace")
    finally:
        lib.vbot_dbus_free_str(ptr)
    try:
        data = json.loads(raw)
        return data if isinstance(data, dict) else None
    except Exception:
        return None


# ---------------------------------------------------------------------------
# Drop-in dbus-python compatible sync client backed by libvbot_dbus_rs.so (ABI v2)
# Eliminates `import dbus` (dbus-python) from VBot runtime when Rust D-Bus is active.
# ---------------------------------------------------------------------------

class RustDbusException(Exception):
    pass


class _RustDbusExceptionsModule:
    DBusException = RustDbusException


class _RustDbusTypedVal:
    __slots__ = ("kind", "value")

    def __init__(self, kind, value):
        self.kind = kind
        self.value = value


def _timeout_to_ms(timeout, default_ms=2500):
    if timeout is None:
        return default_ms
    try:
        return max(200, min(30000, int(float(timeout) * 1000)))
    except Exception:
        return default_ms


class RustDbusProxy:
    __slots__ = ("_dest", "_path")

    def __init__(self, dest, path):
        self._dest = str(dest)
        self._path = str(path)


class RustDbusInterface:
    __slots__ = ("_dest", "_path", "_iface")

    def __init__(self, obj, dbus_interface):
        self._dest = str(getattr(obj, "_dest", ""))
        self._path = str(getattr(obj, "_path", ""))
        self._iface = str(dbus_interface)

    def Get(self, iface, prop, timeout=None):
        ok, val = get_prop(self._dest, self._path, iface, prop, timeout_ms=_timeout_to_ms(timeout))
        if not ok:
            raise RustDbusException(f"D-Bus Properties.Get({iface}, {prop}) thất bại trên {self._dest}{self._path}")
        return val

    def GetAll(self, iface, timeout=None):
        val = get_all_props(self._dest, self._path, iface, timeout_ms=_timeout_to_ms(timeout))
        if val is None:
            raise RustDbusException(f"D-Bus Properties.GetAll({iface}) thất bại trên {self._dest}{self._path}")
        return val

    def Set(self, iface, prop, value, timeout=None):
        tmo = _timeout_to_ms(timeout)
        if isinstance(value, _RustDbusTypedVal):
            if value.kind == "b":
                ok = set_prop_bool(self._dest, self._path, iface, prop, bool(value.value), timeout_ms=tmo)
            elif value.kind == "d":
                ok = set_prop_double(self._dest, self._path, iface, prop, float(value.value), timeout_ms=tmo)
            elif value.kind == "ay":
                ok = set_prop_bytes(self._dest, self._path, iface, prop, bytes(value.value), timeout_ms=tmo)
            else:
                ok = False
        elif isinstance(value, bool):
            ok = set_prop_bool(self._dest, self._path, iface, prop, value, timeout_ms=tmo)
        elif isinstance(value, (int, float)):
            ok = set_prop_double(self._dest, self._path, iface, prop, float(value), timeout_ms=tmo)
        elif isinstance(value, (bytes, bytearray, list, tuple)):
            ok = set_prop_bytes(self._dest, self._path, iface, prop, bytes(int(x) & 0xFF for x in value), timeout_ms=tmo)
        else:
            ok = False
        if not ok:
            raise RustDbusException(f"D-Bus Properties.Set({iface}, {prop}) thất bại trên {self._dest}{self._path}")
        return None

    def ChangeVolume(self, value, timeout=None):
        if isinstance(value, _RustDbusTypedVal):
            value = value.value
        volume = float(value)
        if not 0 <= volume <= 100:
            raise RustDbusException("Âm lượng AirPlay phải từ 0 đến 100%")
        self._call_scalar("ChangeVolume", volume, _timeout_to_ms(timeout, default_ms=2500))

    def _call_scalar(self, method, value, ms):
        if isinstance(value, _RustDbusTypedVal):
            value = value.value
        if isinstance(value, bool):
            kind, scalar, text = "b", C.c_uint32(value), str(value).lower()
        elif isinstance(value, int) and -(2**31) <= value < 2**31:
            kind, scalar, text = "i", C.c_int32(value), str(value)
        elif isinstance(value, float) and math.isfinite(value):
            kind, scalar, text = "d", C.c_double(value), str(value)
        elif isinstance(value, str) and "\0" not in value:
            kind, scalar, text = "s", C.create_string_buffer(value.encode()), value
        else:
            raise RustDbusException(f"{method}: unsupported D-Bus argument")
        lib = load_rust_dbus()
        if hasattr(lib, "vbot_dbus_call_scalar_alloc"):
            size = C.c_size_t()
            err = lib.vbot_dbus_call_scalar_alloc(
                self._dest.encode(), self._path.encode(), self._iface.encode(), method.encode(),
                ord(kind), C.byref(scalar), ms, C.byref(size))
            if err:
                try:
                    message = C.string_at(err, size.value).decode("utf-8", "replace")
                finally:
                    lib.vbot_dbus_free_str(err)
                raise RustDbusException(f"{method}: {message}")
            return
        # Legacy ABI only. Never resend a possibly executed command after an error.
        if kind == "s" and hasattr(lib, "vbot_dbus_call_ex_alloc"):
            ok, error = call_method_ex(self._dest, self._path, self._iface, method, text, ms)
            if not ok:
                raise RustDbusException(f"{method}: {error}")
            return
        try:
            result = subprocess.run(
                ["busctl", "--system", f"--timeout={ms}ms", "--", "call", self._dest,
                 self._path, self._iface, method, kind, text],
                capture_output=True, text=True, timeout=ms / 1000 + 1,
            )
        except (OSError, subprocess.TimeoutExpired) as error:
            raise RustDbusException(f"{method}: {error}") from error
        if result.returncode:
            raise RustDbusException(f"{method}: {result.stderr.strip() or result.returncode}")

    def GetManagedObjects(self, timeout=None):
        ok, val = call_void_reply_json(
            self._dest, self._path, self._iface, "GetManagedObjects",
            timeout_ms=_timeout_to_ms(timeout, default_ms=4000),
        )
        if not ok or not isinstance(val, dict):
            raise RustDbusException(f"D-Bus GetManagedObjects thất bại trên {self._dest}{self._path}")
        return val

    def Ping(self, timeout=None):
        ok = call_void(
            self._dest, self._path, self._iface, "Ping",
            timeout_ms=_timeout_to_ms(timeout, default_ms=1000),
        )
        if not ok:
            raise RustDbusException(f"D-Bus Peer.Ping thất bại trên {self._dest}{self._path}")
        return None

    def __getattr__(self, method_name):
        if method_name.startswith("_"):
            raise AttributeError(method_name)

        def _invoke(*_args, timeout=None, **_kwargs):
            if _kwargs or len(_args) > 1:
                raise RustDbusException(f"{method_name}: unsupported D-Bus arguments")
            if _args:
                return self._call_scalar(method_name, _args[0], _timeout_to_ms(timeout))
            ok = call_void(
                self._dest, self._path, self._iface, method_name,
                timeout_ms=_timeout_to_ms(timeout),
            )
            if not ok:
                raise RustDbusException(f"D-Bus {self._iface}.{method_name}() thất bại trên {self._dest}{self._path}")
            return None

        return _invoke


class RustDbusSystemBus:
    def get_object(self, bus_name, object_path, introspect=False, **_kwargs):
        return RustDbusProxy(bus_name, object_path)

    def Interface(self, obj, dbus_interface):
        return RustDbusInterface(obj, dbus_interface)


class RustDbusCompatModule:
    """Drop-in replacement cho `dbus` module dùng libvbot_dbus_rs.so (ABI v2)."""
    exceptions = _RustDbusExceptionsModule

    @staticmethod
    def SystemBus(*_args, **_kwargs):
        return RustDbusSystemBus()

    @staticmethod
    def Interface(obj, dbus_interface):
        return RustDbusInterface(obj, dbus_interface)

    @staticmethod
    def Double(val, **_kwargs):
        return _RustDbusTypedVal("d", float(val))

    @staticmethod
    def Boolean(val, **_kwargs):
        return _RustDbusTypedVal("b", bool(val))

    @staticmethod
    def Array(items, signature=None, **_kwargs):
        if signature == "y":
            return _RustDbusTypedVal("ay", bytes(int(x) & 0xFF for x in items))
        return list(items)


def get_compat_dbus():
    """Trả về RustDbusCompatModule nếu libvbot_dbus_rs.so ABI >= 2 khả dụng; ngược lại trả None."""
    lib = load_rust_dbus()
    if lib is None or not hasattr(lib, "vbot_dbus_call_void_reply_json_alloc"):
        return None
    return RustDbusCompatModule


class RustAvahiGroup:
    """Đăng ký dịch vụ mDNS trực tiếp qua Avahi D-Bus (ABI v3), thay thế Python zeroconf."""

    def __init__(self, lib=None):
        self._lib = lib or load_rust_dbus()
        if self._lib is None or not hasattr(self._lib, "vbot_dbus_avahi_open"):
            raise RuntimeError("libvbot_dbus_rs.so ABI v3 (Avahi) không khả dụng")
        self._handle = self._lib.vbot_dbus_avahi_open()
        if not self._handle:
            raise RuntimeError("Không kết nối được org.freedesktop.Avahi qua D-Bus")
        self._closed = False

    def add_address(self, host, ipv4):
        if self._closed or not self._handle:
            return False
        rc = int(self._lib.vbot_dbus_avahi_add_address(
            self._handle,
            str(host).rstrip(".").encode("utf-8"),
            str(ipv4).encode("utf-8"),
        ))
        return rc == 1

    def add_service(self, name, stype, port, properties=None, host=""):
        if self._closed or not self._handle:
            return False
        clean_type = str(stype).strip().rstrip(".")
        if clean_type.endswith(".local"):
            clean_type = clean_type[:-6]
        clean_host = str(host or "").strip().rstrip(".")
        txt_lines = []
        if isinstance(properties, dict):
            for k, v in properties.items():
                if v is None:
                    continue
                ks = k.decode("utf-8", errors="ignore") if isinstance(k, (bytes, bytearray)) else str(k)
                vs = v.decode("utf-8", errors="ignore") if isinstance(v, (bytes, bytearray)) else str(v)
                line = f"{ks}={vs}".replace("\n", " ").replace("\r", " ")
                line_b = line.encode("utf-8")
                if len(line_b) > 255:
                    line_b = line_b[:255]
                    while line_b:
                        try:
                            line = line_b.decode("utf-8")
                            break
                        except UnicodeDecodeError:
                            line_b = line_b[:-1]
                txt_lines.append(line)
        txt_blob = "\n".join(txt_lines).encode("utf-8") if txt_lines else b""
        rc = int(self._lib.vbot_dbus_avahi_add_service(
            self._handle,
            str(name).encode("utf-8"),
            clean_type.encode("utf-8"),
            clean_host.encode("utf-8"),
            int(port) & 0xFFFF,
            txt_blob,
        ))
        return rc == 1

    def commit(self):
        if self._closed or not self._handle:
            return False
        return int(self._lib.vbot_dbus_avahi_commit(self._handle)) == 1

    def reset(self):
        if self._closed or not self._handle:
            return False
        return int(self._lib.vbot_dbus_avahi_reset(self._handle)) == 1

    def close(self):
        if self._closed:
            return
        self._closed = True
        h = self._handle
        self._handle = None
        if h:
            self._lib.vbot_dbus_avahi_close(h)


def open_avahi_group():
    """Mở RustAvahiGroup; trả None nếu Avahi D-Bus không khả dụng hoặc bị tắt."""
    if os.environ.get("VBOT_USE_PYTHON_ZEROCONF", "").strip().lower() in ("1", "true", "yes"):
        return None
    try:
        return RustAvahiGroup()
    except Exception:
        return None


def avahi_resolve_host(host, timeout_ms=1500):
    """Phân giải hostname .local -> IPv4 trực tiếp qua Avahi D-Bus (ABI v5). Trả None nếu không tìm thấy."""
    if os.environ.get("VBOT_USE_PYTHON_ZEROCONF", "").strip().lower() in ("1", "true", "yes"):
        return None
    lib = load_rust_dbus()
    if lib is None or not hasattr(lib, "vbot_dbus_avahi_resolve_host_alloc"):
        return None
    host_s = str(host or "").strip().rstrip(".")
    if not host_s:
        return None
    out_len = C.c_size_t(0)
    ptr = lib.vbot_dbus_avahi_resolve_host_alloc(
        host_s.encode("utf-8"),
        int(timeout_ms),
        C.byref(out_len),
    )
    if not ptr:
        return None
    try:
        val = C.string_at(ptr, int(out_len.value)).decode("utf-8", errors="replace").strip()
        return val or None
    finally:
        lib.vbot_dbus_free_str(ptr)


def avahi_browse_services(service_type, timeout_ms=1500, domain="local"):
    """Quét và phân giải DNS-SD IPv4 trực tiếp qua Avahi D-Bus (ABI v5, 0 python-zeroconf).

    Trả list[dict] khi Avahi phản hồi thành công (có thể rỗng), hoặc None nếu Avahi không khả dụng
    để caller fallback sang python-zeroconf.
    """
    if os.environ.get("VBOT_USE_PYTHON_ZEROCONF", "").strip().lower() in ("1", "true", "yes"):
        return None
    lib = load_rust_dbus()
    if lib is None or not hasattr(lib, "vbot_dbus_avahi_browse_alloc"):
        return None
    stype = str(service_type or "").strip().rstrip(".")
    if stype.endswith(".local"):
        stype = stype[:-6]
    if not stype:
        return None
    dom = str(domain or "local").strip().rstrip(".") or "local"
    out_len = C.c_size_t(0)
    ptr = lib.vbot_dbus_avahi_browse_alloc(
        stype.encode("utf-8"),
        dom.encode("utf-8"),
        int(timeout_ms),
        C.byref(out_len),
    )
    if not ptr:
        return None
    try:
        raw = C.string_at(ptr, int(out_len.value)).decode("utf-8", errors="replace")
    finally:
        lib.vbot_dbus_free_str(ptr)
    try:
        data = json.loads(raw)
        return data if isinstance(data, list) else None
    except Exception:
        return None
