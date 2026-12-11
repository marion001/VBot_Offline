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
            if abi < 1:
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

            # Lightweight S16_LE PCM DSP helpers (ABI v4)
            if abi >= 4:
                lib.vbot_pcm_rms_s16.argtypes = [C.c_char_p, C.c_size_t]
                lib.vbot_pcm_rms_s16.restype = C.c_int
                lib.vbot_pcm_scale_s16.argtypes = [
                    C.c_char_p, C.c_void_p, C.c_size_t, C.c_float, C.POINTER(C.c_uint32),
                ]
                lib.vbot_pcm_scale_s16.restype = C.c_int
                lib.vbot_pcm_to_mono_s16.argtypes = [
                    C.c_char_p, C.c_void_p, C.c_size_t, C.c_int,
                ]
                lib.vbot_pcm_to_mono_s16.restype = C.c_int
                lib.vbot_pcm_resample_linear_s16.argtypes = [
                    C.c_char_p, C.c_size_t, C.c_int, C.c_void_p, C.c_size_t, C.c_int,
                ]
                lib.vbot_pcm_resample_linear_s16.restype = C.c_int
                lib.vbot_pcm_trim_silence_s16.argtypes = [
                    C.c_char_p, C.c_size_t, C.c_int, C.c_int, C.c_int,
                    C.POINTER(C.c_size_t), C.POINTER(C.c_size_t),
                ]
                lib.vbot_pcm_trim_silence_s16.restype = C.c_int

            _LIB = lib
            return lib
        except OSError:
            return None


def _pcm_rs_lib():
    if os.environ.get('VBOT_USE_PYTHON_PCM', '').strip().lower() in ('1', 'true', 'yes'):
        return None
    lib = load_rust_aec3()
    if lib is None or not hasattr(lib, 'vbot_pcm_rms_s16'):
        return None
    return lib


def pcm_rms_s16(pcm_bytes):
    """Tính RMS PCM S16_LE bằng Rust (ABI v4); trả None nếu fallback Python."""
    lib = _pcm_rs_lib()
    if lib is None:
        return None
    raw = pcm_bytes if isinstance(pcm_bytes, bytes) else bytes(pcm_bytes)
    if len(raw) < 2:
        return 0
    return int(lib.vbot_pcm_rms_s16(raw, len(raw)))


def pcm_scale_s16(pcm_bytes, gain):
    """Nhân gain S16_LE có bão hòa + đếm mẫu clip bằng Rust; trả (bytes, clipped) hoặc None."""
    lib = _pcm_rs_lib()
    if lib is None:
        return None
    raw = pcm_bytes if isinstance(pcm_bytes, bytes) else bytes(pcm_bytes)
    n_bytes = (len(raw) // 2) * 2
    if n_bytes == 0:
        return b'', 0
    out_buf = C.create_string_buffer(n_bytes)
    clipped = C.c_uint32(0)
    rc = int(lib.vbot_pcm_scale_s16(raw, out_buf, n_bytes, float(gain), C.byref(clipped)))
    if rc != n_bytes:
        return None
    return out_buf.raw, int(clipped.value)


def pcm_to_mono_s16(pcm_bytes, channels):
    """Trộn PCM S16_LE (1..8 kênh) sang mono bằng Rust; trả bytes hoặc None."""
    lib = _pcm_rs_lib()
    if lib is None:
        return None
    ch = int(channels)
    if ch < 1 or ch > 8:
        return None
    raw = pcm_bytes if isinstance(pcm_bytes, bytes) else bytes(pcm_bytes)
    frame_bytes = ch * 2
    num_frames = len(raw) // frame_bytes
    if num_frames == 0:
        return b''
    if ch == 1:
        return raw[:num_frames * 2]
    out_buf = C.create_string_buffer(num_frames * 2)
    rc = int(lib.vbot_pcm_to_mono_s16(raw, out_buf, num_frames, ch))
    if rc != num_frames:
        return None
    return out_buf.raw


def pcm_resample_linear_s16(pcm_bytes, in_rate, out_rate=16000):
    """Resample mono S16_LE tuyến tính bằng Rust; trả bytes hoặc None."""
    lib = _pcm_rs_lib()
    if lib is None:
        return None
    ir = int(in_rate)
    or_ = int(out_rate)
    if ir < 4000 or ir > 192000 or or_ < 4000 or or_ > 192000:
        return None
    raw = pcm_bytes if isinstance(pcm_bytes, bytes) else bytes(pcm_bytes)
    in_samples = len(raw) // 2
    if in_samples == 0:
        return b''
    if ir == or_:
        return raw[:in_samples * 2]
    out_cap = max(1, (in_samples * or_) // ir + 2)
    out_buf = C.create_string_buffer(out_cap * 2)
    rc = int(lib.vbot_pcm_resample_linear_s16(raw, in_samples, ir, out_buf, out_cap, or_))
    if rc < 0:
        return None
    return out_buf.raw[:rc * 2]


def pcm_trim_silence_s16(pcm_bytes, sample_rate=16000, rms_threshold=250, pad_ms=120):
    """Cắt khoảng lặng đầu/cuối mono S16_LE bằng Rust; trả bytes đã cắt hoặc None nếu fallback."""
    lib = _pcm_rs_lib()
    if lib is None:
        return None
    raw = pcm_bytes if isinstance(pcm_bytes, bytes) else bytes(pcm_bytes)
    n_bytes = (len(raw) // 2) * 2
    if n_bytes == 0:
        return b''
    start_b = C.c_size_t(0)
    end_b = C.c_size_t(0)
    rc = int(lib.vbot_pcm_trim_silence_s16(
        raw, n_bytes, int(sample_rate), int(rms_threshold), int(pad_ms),
        C.byref(start_b), C.byref(end_b),
    ))
    if rc < 0:
        return None
    if rc == 0:
        return b''
    return raw[int(start_b.value):int(end_b.value)]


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
