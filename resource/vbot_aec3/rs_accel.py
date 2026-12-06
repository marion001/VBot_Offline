"""Optional Rust C-ABI accelerator loader for AEC3 reference, mic, and DSP loops."""
import ctypes as C
import os
from pathlib import Path
import sys
import threading

_LOCK = threading.Lock()
_LOADED = False
_LIB = None


def load_rust_aec3():
    """Return configured CDLL for libvbot_aec3_rs.so on Linux, or None to use Python fallback."""
    global _LOADED, _LIB
    if _LOADED:
        return _LIB
    with _LOCK:
        if _LOADED:
            return _LIB
        _LOADED = True
        if not sys.platform.startswith('linux') or os.environ.get('VBOT_USE_PYTHON_AEC3') == '1':
            return None
        so_path = Path(__file__).resolve().parent / 'bin' / 'libvbot_aec3_rs.so'
        if not so_path.is_file():
            return None
        try:
            lib = C.CDLL(str(so_path))
            lib.vbot_aec3_rs_abi.argtypes = []
            lib.vbot_aec3_rs_abi.restype = C.c_int
            if lib.vbot_aec3_rs_abi() != 1:
                return None

            # ReferenceListener API
            lib.vbot_ref_create.argtypes = [C.c_char_p, C.c_int]
            lib.vbot_ref_create.restype = C.c_void_p
            lib.vbot_ref_set_capture_active.argtypes = [C.c_void_p, C.c_int]
            lib.vbot_ref_set_capture_active.restype = C.c_int
            lib.vbot_ref_pop_batch.argtypes = [
                C.c_void_p, C.c_void_p, C.c_size_t,
                C.POINTER(C.c_uint32), C.POINTER(C.c_uint32),
                C.POINTER(C.c_uint32), C.POINTER(C.c_int),
            ]
            lib.vbot_ref_pop_batch.restype = C.c_int
            lib.vbot_ref_get_stats.argtypes = [C.c_void_p] + [C.POINTER(C.c_uint64)] * 5
            lib.vbot_ref_get_stats.restype = None
            lib.vbot_ref_destroy.argtypes = [C.c_void_p]
            lib.vbot_ref_destroy.restype = None

            # MicrophoneProcessor API
            i16p = C.POINTER(C.c_int16)
            lib.vbot_mic_rs_create.argtypes = [C.c_char_p] + [C.c_int] * 6
            lib.vbot_mic_rs_create.restype = C.c_void_p
            lib.vbot_mic_rs_process.argtypes = [C.c_void_p, i16p, i16p, C.c_size_t, C.c_int]
            lib.vbot_mic_rs_process.restype = C.c_int
            lib.vbot_mic_rs_blocks.argtypes = [C.c_void_p]
            lib.vbot_mic_rs_blocks.restype = C.c_uint64
            lib.vbot_mic_rs_destroy.argtypes = [C.c_void_p]
            lib.vbot_mic_rs_destroy.restype = None

            # AEC3 Processor API
            lib.vbot_aec3_rs_create.argtypes = [C.c_char_p, C.c_int, C.c_int]
            lib.vbot_aec3_rs_create.restype = C.c_void_p
            lib.vbot_aec3_rs_feed_render.argtypes = [C.c_void_p, i16p, C.c_size_t]
            lib.vbot_aec3_rs_feed_render.restype = C.c_int
            lib.vbot_aec3_rs_process_capture.argtypes = [
                C.c_void_p, i16p, C.c_size_t, C.c_int, i16p, i16p, C.c_size_t,
            ]
            lib.vbot_aec3_rs_process_capture.restype = C.c_int
            lib.vbot_aec3_rs_counts.argtypes = [
                C.c_void_p, C.POINTER(C.c_uint64), C.POINTER(C.c_uint64),
            ]
            lib.vbot_aec3_rs_counts.restype = None
            lib.vbot_aec3_rs_destroy.argtypes = [C.c_void_p]
            lib.vbot_aec3_rs_destroy.restype = None

            _LIB = lib
            return lib
        except OSError:
            return None
