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
            abi = int(lib.vbot_aec3_rs_abi())
            if abi not in (1, 2, 3):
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

            # Native ALSA 16kHz mono mic capture API (ABI v2)
            if abi >= 2:
                lib.vbot_alsa_mic_open.argtypes = [C.c_char_p, C.c_int, C.c_int]
                lib.vbot_alsa_mic_open.restype = C.c_void_p
                lib.vbot_alsa_mic_start.argtypes = [C.c_void_p]
                lib.vbot_alsa_mic_start.restype = C.c_int
                lib.vbot_alsa_mic_read.argtypes = [C.c_void_p, i16p, C.c_int]
                lib.vbot_alsa_mic_read.restype = C.c_int
                lib.vbot_alsa_mic_stop.argtypes = [C.c_void_p]
                lib.vbot_alsa_mic_stop.restype = C.c_int
                lib.vbot_alsa_mic_destroy.argtypes = [C.c_void_p]
                lib.vbot_alsa_mic_destroy.restype = None

            # Native ALSA S16_LE short-sound playback API (ABI v3)
            if abi >= 3:
                lib.vbot_alsa_play_pcm_s16.argtypes = [
                    C.c_char_p, i16p, C.c_int, C.c_int, C.c_int, C.c_float,
                ]
                lib.vbot_alsa_play_pcm_s16.restype = C.c_int

            _LIB = lib
            return lib
        except OSError:
            return None


def play_alsa_pcm_s16(pcm_bytes, sample_rate=44100, channels=2, volume_scale=1.0, device=None):
    """Phát trực tiếp PCM S16_LE qua ALSA bằng Rust (0 fork aplay, tự scale volume)."""
    if not pcm_bytes or os.environ.get('VBOT_DISABLE_RUST_ALSA_PLAY', '').strip().lower() in ('1', 'true', 'yes'):
        return False
    lib = load_rust_aec3()
    if lib is None or not hasattr(lib, 'vbot_alsa_play_pcm_s16'):
        return False
    frame_bytes = int(channels) * 2
    if frame_bytes <= 0 or len(pcm_bytes) < frame_bytes:
        return False
    num_frames = len(pcm_bytes) // frame_bytes
    dev_arg = device.encode('utf-8') if isinstance(device, str) and device else None
    buf = (C.c_int16 * (num_frames * int(channels))).from_buffer_copy(pcm_bytes[:num_frames * frame_bytes])
    rc = int(lib.vbot_alsa_play_pcm_s16(dev_arg, buf, int(num_frames), int(sample_rate), int(channels), float(volume_scale)))
    return rc == 1
