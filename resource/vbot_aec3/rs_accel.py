"""Optional Rust C-ABI accelerator loader for AEC3 reference, mic, and DSP loops."""
import ctypes as C
import os
from pathlib import Path
import sys
import threading
import time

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
        import platform as _plat
        _bin_dir = Path(__file__).resolve().parent / 'bin'
        so_path = (_bin_dir / 'arm64' / 'libvbot_aec3_rs.so') if C.sizeof(C.c_void_p) == 8 and _plat.machine().lower() in ('aarch64', 'arm64') and (_bin_dir / 'arm64' / 'libvbot_aec3_rs.so').is_file() else (_bin_dir / 'libvbot_aec3_rs.so')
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

            # Native ALSA Mixer control API (ABI v5, 0-fork amixer replacement)
            if abi >= 5:
                lib.vbot_alsa_mixer_set_volume_pct.argtypes = [C.c_char_p, C.c_char_p, C.c_int]
                lib.vbot_alsa_mixer_set_volume_pct.restype = C.c_int
                lib.vbot_alsa_mixer_get_volume_pct.argtypes = [C.c_char_p, C.c_char_p]
                lib.vbot_alsa_mixer_get_volume_pct.restype = C.c_int
                lib.vbot_alsa_mixer_set_raw.argtypes = [C.c_char_p, C.c_char_p, C.c_long, C.c_int]
                lib.vbot_alsa_mixer_set_raw.restype = C.c_int
                lib.vbot_alsa_mixer_set_enum.argtypes = [C.c_char_p, C.c_char_p, C.c_char_p]
                lib.vbot_alsa_mixer_set_enum.restype = C.c_int
                lib.vbot_alsa_mixer_get_summary.argtypes = [C.c_char_p, C.c_char_p, C.c_char_p, C.c_size_t]
                lib.vbot_alsa_mixer_get_summary.restype = C.c_int

            # Persistent ALSA PCM S16_LE playback stream API (ABI v6, replaces Popen('aplay') in LAN_Calls)
            if abi >= 6:
                lib.vbot_alsa_stream_open.argtypes = [C.c_char_p, C.c_int, C.c_int, C.c_int]
                lib.vbot_alsa_stream_open.restype = C.c_void_p
                lib.vbot_alsa_stream_write.argtypes = [C.c_void_p, C.c_char_p, C.c_size_t]
                lib.vbot_alsa_stream_write.restype = C.c_int
                lib.vbot_alsa_stream_interrupt.argtypes = [C.c_void_p]
                lib.vbot_alsa_stream_interrupt.restype = None
                lib.vbot_alsa_stream_close.argtypes = [C.c_void_p]
                lib.vbot_alsa_stream_close.restype = None

            # Batch ALSA Mixer snapshot API (ABI v7, single snd_mixer_open, 0 amixer forks)
            if abi >= 7:
                lib.vbot_alsa_mixer_get_summaries_batch_alloc.argtypes = [
                    C.c_char_p, C.c_char_p, C.POINTER(C.c_size_t),
                ]
                lib.vbot_alsa_mixer_get_summaries_batch_alloc.restype = C.c_void_p
                lib.vbot_alsa_mixer_free_str.argtypes = [C.c_void_p]
                lib.vbot_alsa_mixer_free_str.restype = None

            # ABI v8: peak/saturation scan + stateful ratecv (PPM drift) + fused stereo->mono ratecv
            if abi >= 8:
                lib.vbot_pcm_max_sat_s16.argtypes = [
                    C.c_char_p, C.c_size_t, C.c_int, C.POINTER(C.c_uint32),
                ]
                lib.vbot_pcm_max_sat_s16.restype = C.c_int
                lib.vbot_pcm_ratecv_s16.argtypes = [
                    C.c_char_p, C.c_size_t, C.c_int,
                    C.c_void_p, C.c_size_t, C.c_int,
                    C.POINTER(C.c_double), C.POINTER(C.c_int16), C.c_int,
                ]
                lib.vbot_pcm_ratecv_s16.restype = C.c_int
                lib.vbot_pcm_stereo_to_mono_ratecv_s16.argtypes = [
                    C.c_char_p, C.c_size_t, C.c_int,
                    C.c_void_p, C.c_size_t, C.c_int,
                    C.POINTER(C.c_double), C.POINTER(C.c_int16), C.c_int,
                ]
                lib.vbot_pcm_stereo_to_mono_ratecv_s16.restype = C.c_int

            # ABI v9: Dual-Mic ALSA Stereo (2x INMP441, WM8960, USB Stereo) + GCC-PHAT DOA + Dual-Channel AEC3
            if abi >= 9:
                lib.vbot_alsa_mic_open_ex.argtypes = [
                    C.c_char_p, C.c_int, C.c_int,
                    C.c_int, C.c_float, C.c_int, C.c_int, C.c_int,
                ]
                lib.vbot_alsa_mic_open_ex.restype = C.c_void_p
                lib.vbot_alsa_mic_read_stereo_16k.argtypes = [
                    C.c_void_p, i16p, i16p, C.c_int, C.POINTER(C.c_int),
                ]
                lib.vbot_alsa_mic_read_stereo_16k.restype = C.c_int
                lib.vbot_alsa_mic_set_aec_freeze.argtypes = [C.c_void_p, C.c_int]
                lib.vbot_alsa_mic_set_aec_freeze.restype = C.c_int
                lib.vbot_alsa_mic_get_stats_json_alloc.argtypes = [
                    C.c_void_p, C.POINTER(C.c_size_t),
                ]
                lib.vbot_alsa_mic_get_stats_json_alloc.restype = C.c_void_p
                lib.vbot_alsa_mic_free_str.argtypes = [C.c_void_p]
                lib.vbot_alsa_mic_free_str.restype = None

                lib.vbot_dual_aec3_rs_create.argtypes = [
                    C.c_char_p, C.c_int, C.c_int, C.c_int, C.c_float, C.c_int,
                ]
                lib.vbot_dual_aec3_rs_create.restype = C.c_void_p
                lib.vbot_dual_aec3_rs_feed_render.argtypes = [C.c_void_p, i16p, C.c_size_t]
                lib.vbot_dual_aec3_rs_feed_render.restype = C.c_int
                lib.vbot_dual_aec3_rs_process_capture.argtypes = [
                    C.c_void_p, i16p, i16p, C.c_size_t, C.c_int, i16p, C.c_size_t,
                ]
                lib.vbot_dual_aec3_rs_process_capture.restype = C.c_int
                lib.vbot_dual_aec3_rs_counts.argtypes = [
                    C.c_void_p, C.POINTER(C.c_uint64), C.POINTER(C.c_uint64),
                ]
                lib.vbot_dual_aec3_rs_counts.restype = None
                lib.vbot_dual_aec3_rs_destroy.argtypes = [C.c_void_p]
                lib.vbot_dual_aec3_rs_destroy.restype = None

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


def pcm_max_sat_s16(pcm_bytes, sat_threshold=32767):
    """Quét 1 lượt biên độ đỉnh + số mẫu bão hòa (ABI v8); trả (peak, saturated) hoặc None."""
    lib = _pcm_rs_lib()
    if lib is None or not hasattr(lib, 'vbot_pcm_max_sat_s16'):
        return None
    raw = pcm_bytes if isinstance(pcm_bytes, bytes) else bytes(pcm_bytes)
    n_bytes = (len(raw) // 2) * 2
    if n_bytes == 0:
        return 0, 0
    sat = C.c_uint32(0)
    peak = int(lib.vbot_pcm_max_sat_s16(raw, n_bytes, int(sat_threshold), C.byref(sat)))
    return peak, int(sat.value)


def pcm_ratecv_s16(pcm_bytes, in_rate, out_rate, state=None):
    """Stateful fractional-phase linear resampler bằng Rust (ABI v8, hỗ trợ cả 1_000_000 PPM drift)."""
    lib = _pcm_rs_lib()
    if lib is None or not hasattr(lib, 'vbot_pcm_ratecv_s16'):
        return None
    ir = int(in_rate)
    or_ = int(out_rate)
    if ir <= 0 or or_ <= 0:
        return None
    raw = pcm_bytes if isinstance(pcm_bytes, bytes) else bytes(pcm_bytes)
    in_samples = len(raw) // 2
    if in_samples == 0:
        return b'', state
    if ir == or_:
        return raw[:in_samples * 2], state
    out_cap = max(4, int((in_samples * or_) // ir) + 8)
    out_buf = C.create_string_buffer(out_cap * 2)
    has_state = 1 if (isinstance(state, tuple) and len(state) == 2) else 0
    io_pos = C.c_double(float(state[0]) if has_state else 0.0)
    io_prev = C.c_int16(int(state[1]) if has_state else 0)
    rc = int(lib.vbot_pcm_ratecv_s16(
        raw, in_samples, ir, out_buf, out_cap, or_,
        C.byref(io_pos), C.byref(io_prev), has_state,
    ))
    if rc < 0:
        return None
    return out_buf.raw[:rc * 2], (float(io_pos.value), int(io_prev.value))


def pcm_stereo_to_mono_ratecv_s16(stereo_bytes, in_rate, out_rate=16000, state=None):
    """Gộp downmix stereo->mono + stateful resample trong 1 lượt Rust (ABI v8)."""
    lib = _pcm_rs_lib()
    if lib is None or not hasattr(lib, 'vbot_pcm_stereo_to_mono_ratecv_s16'):
        return None
    ir = int(in_rate)
    or_ = int(out_rate)
    if ir <= 0 or or_ <= 0:
        return None
    raw = stereo_bytes if isinstance(stereo_bytes, bytes) else bytes(stereo_bytes)
    in_frames = len(raw) // 4
    if in_frames == 0:
        return b'', state
    out_cap = max(4, int((in_frames * or_) // ir) + 8)
    out_buf = C.create_string_buffer(out_cap * 2)
    has_state = 1 if (isinstance(state, tuple) and len(state) == 2) else 0
    io_pos = C.c_double(float(state[0]) if has_state else 0.0)
    io_prev = C.c_int16(int(state[1]) if has_state else 0)
    rc = int(lib.vbot_pcm_stereo_to_mono_ratecv_s16(
        raw, in_frames, ir, out_buf, out_cap, or_,
        C.byref(io_pos), C.byref(io_prev), has_state,
    ))
    if rc < 0:
        return None
    return out_buf.raw[:rc * 2], (float(io_pos.value), int(io_prev.value))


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


def _alsa_mixer_rs_lib():
    if os.environ.get('VBOT_USE_PYTHON_ALSA_MIXER', '').strip().lower() in ('1', 'true', 'yes'):
        return None
    lib = load_rust_aec3()
    if lib is None or not hasattr(lib, 'vbot_alsa_mixer_set_volume_pct'):
        return None
    return lib


def alsa_mixer_set_volume_pct(control, pct, card=None):
    """Đặt âm lượng ALSA mixer theo % (0..100) trực tiếp qua libasound (0 fork amixer)."""
    lib = _alsa_mixer_rs_lib()
    if lib is None or not control:
        return False
    card_b = str(card).encode('utf-8') if card else None
    ctl_b = str(control).encode('utf-8')
    return int(lib.vbot_alsa_mixer_set_volume_pct(card_b, ctl_b, int(pct))) == 1


def alsa_mixer_get_volume_pct(control, card=None):
    """Đọc âm lượng ALSA mixer theo % (0..100) trực tiếp qua libasound; trả None nếu lỗi."""
    lib = _alsa_mixer_rs_lib()
    if lib is None or not control:
        return None
    card_b = str(card).encode('utf-8') if card else None
    ctl_b = str(control).encode('utf-8')
    val = int(lib.vbot_alsa_mixer_get_volume_pct(card_b, ctl_b))
    return val if 0 <= val <= 100 else None


def alsa_mixer_set_raw(control, raw_value=-1, switch_mode=-1, card=None):
    """Đặt giá trị raw ALSA mixer và/hoặc công tắc (switch_mode: -1 giữ nguyên, 0 off, 1 on, 2 cap, 3 nocap)."""
    lib = _alsa_mixer_rs_lib()
    if lib is None or not control:
        return False
    card_b = str(card).encode('utf-8') if card else None
    ctl_b = str(control).encode('utf-8')
    return int(lib.vbot_alsa_mixer_set_raw(card_b, ctl_b, int(raw_value), int(switch_mode))) == 1


def alsa_mixer_set_enum(control, item_name, card=None):
    """Đặt giá trị enum ALSA mixer (vd: 'ALC Function' -> 'Off') trực tiếp qua libasound."""
    lib = _alsa_mixer_rs_lib()
    if lib is None or not control or not item_name:
        return False
    card_b = str(card).encode('utf-8') if card else None
    ctl_b = str(control).encode('utf-8')
    item_b = str(item_name).encode('utf-8')
    return int(lib.vbot_alsa_mixer_set_enum(card_b, ctl_b, item_b)) == 1


def alsa_mixer_get_summary(control, card=None):
    """Đọc tóm tắt trạng thái 1 control ALSA mixer trực tiếp qua libasound; trả None nếu lỗi."""
    lib = _alsa_mixer_rs_lib()
    if lib is None or not control:
        return None
    card_b = str(card).encode('utf-8') if card else None
    ctl_b = str(control).encode('utf-8')
    buf = C.create_string_buffer(256)
    rc = int(lib.vbot_alsa_mixer_get_summary(card_b, ctl_b, buf, 256))
    if rc < 0:
        return None
    return buf.value.decode('utf-8', errors='replace')


def alsa_mixer_get_summaries_batch(controls, card=None):
    """Đọc tóm tắt nhiều control ALSA mixer trong 1 lần mở card duy nhất (ABI v7, 0 fork amixer)."""
    lib = _alsa_mixer_rs_lib()
    if lib is None or not hasattr(lib, 'vbot_alsa_mixer_get_summaries_batch_alloc'):
        return None
    clean = [str(c).strip() for c in (controls or ()) if str(c).strip()]
    if not clean:
        return {}
    card_b = str(card).encode('utf-8') if card else None
    ctls_b = '\n'.join(clean).encode('utf-8')
    out_len = C.c_size_t(0)
    ptr = lib.vbot_alsa_mixer_get_summaries_batch_alloc(card_b, ctls_b, C.byref(out_len))
    if not ptr:
        return None
    try:
        raw = C.string_at(ptr, int(out_len.value)).decode('utf-8', errors='replace')
    finally:
        lib.vbot_alsa_mixer_free_str(ptr)
    try:
        import json as _json
        data = _json.loads(raw)
        if isinstance(data, dict):
            return {c: str(data.get(c, '')) for c in clean}
    except Exception:
        pass
    return None


class RustAlsaStream:
    """Luồng phát PCM S16_LE trực tiếp qua ALSA bằng Rust (ABI v6), thay thế Popen(['aplay', ...])."""

    def __init__(self, device=None, sample_rate=16000, channels=1, latency_us=60000):
        if os.environ.get('VBOT_DISABLE_RUST_ALSA_PLAY', '').strip().lower() in ('1', 'true', 'yes'):
            raise RuntimeError('Rust ALSA stream disabled by env')
        lib = load_rust_aec3()
        if lib is None or not hasattr(lib, 'vbot_alsa_stream_open'):
            raise RuntimeError('libvbot_aec3_rs ABI v6 không khả dụng')
        dev_b = device.encode('utf-8') if isinstance(device, str) and device else None
        h = lib.vbot_alsa_stream_open(dev_b, int(sample_rate), int(channels), int(latency_us))
        if not h:
            raise RuntimeError(f'Không mở được ALSA stream device={device or "default"}')
        self._lib = lib
        self._handle = h
        self._closed = False
        self._lock = threading.Lock()
        self._cv = threading.Condition(self._lock)
        self._in_flight = 0

    def write(self, pcm_bytes):
        with self._lock:
            if self._closed or not self._handle:
                raise RuntimeError('ALSA phát âm thanh đã dừng')
            h = self._handle
            self._in_flight += 1
        try:
            if not pcm_bytes:
                return 0
            raw = pcm_bytes if isinstance(pcm_bytes, bytes) else bytes(pcm_bytes)
            rc = int(self._lib.vbot_alsa_stream_write(h, raw, len(raw)))
            if rc < 0:
                raise RuntimeError(f'ALSA phát âm thanh đã dừng (rc={rc})')
            return rc
        finally:
            with self._lock:
                self._in_flight -= 1
                if self._in_flight == 0:
                    self._cv.notify_all()

    def interrupt(self):
        with self._lock:
            h = self._handle if not self._closed else None
            if h:
                self._lib.vbot_alsa_stream_interrupt(h)

    def close(self):
        with self._lock:
            if self._closed:
                return
            self._closed = True
            h = self._handle
            if h:
                try:
                    self._lib.vbot_alsa_stream_interrupt(h)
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
            self._lib.vbot_alsa_stream_close(h)

    def __del__(self):
        try:
            self.close()
        except Exception:
            pass


def open_alsa_stream(device=None, sample_rate=16000, channels=1, latency_us=60000):
    """Mở RustAlsaStream; trả None nếu cần fallback về aplay."""
    try:
        return RustAlsaStream(device=device, sample_rate=sample_rate, channels=channels, latency_us=latency_us)
    except Exception:
        return None


class RustAudioOpCompat:
    """Drop-in replacement cho module `audioop` (bị xóa từ Python 3.13) dùng libvbot_aec3_rs (ABI v4+)."""

    @staticmethod
    def rms(fragment, width):
        if width == 2:
            val = pcm_rms_s16(fragment)
            if val is not None:
                return val
        import array as _arr
        import math as _math
        if not fragment or width != 2:
            return 0
        samples = _arr.array('h')
        samples.frombytes(fragment[:(len(fragment) // 2) * 2])
        if not samples:
            return 0
        acc = sum(s * s for s in samples)
        return int(_math.sqrt(acc / len(samples)))

    @staticmethod
    def mul(fragment, width, factor):
        if width == 2:
            res = pcm_scale_s16(fragment, factor)
            if res is not None:
                return res[0]
        import array as _arr
        if not fragment or width != 2:
            return b''
        g = float(factor)
        samples = _arr.array('h')
        samples.frombytes(fragment[:(len(fragment) // 2) * 2])
        out = _arr.array('h', (max(-32768, min(32767, int(round(s * g)))) for s in samples))
        return out.tobytes()

    @staticmethod
    def max(fragment, width):
        if not fragment or width != 2:
            return 0
        res = pcm_max_sat_s16(fragment, 32767)
        if res is not None:
            return res[0]
        import array as _arr
        samples = _arr.array('h')
        samples.frombytes(fragment[:(len(fragment) // 2) * 2])
        if not samples:
            return 0
        lo = min(samples)
        hi = max(samples)
        return max(abs(lo), abs(hi))

    @staticmethod
    def tomono(fragment, width, lfactor, rfactor):
        if width == 2 and abs(float(lfactor) - 0.5) < 1e-6 and abs(float(rfactor) - 0.5) < 1e-6:
            res = pcm_to_mono_s16(fragment, 2)
            if res is not None:
                return res
        import array as _arr
        if not fragment or width != 2:
            return b''
        samples = _arr.array('h')
        samples.frombytes(fragment[:(len(fragment) // 4) * 4])
        lf, rf = float(lfactor), float(rfactor)
        out = _arr.array(
            'h',
            (
                max(-32768, min(32767, int(round(samples[i] * lf + samples[i + 1] * rf))))
                for i in range(0, len(samples), 2)
            ),
        )
        return out.tobytes()

    @staticmethod
    def ratecv(fragment, width, nchannels, inrate, outrate, state, _weightA=1, _weightB=0):
        if inrate == outrate or not fragment:
            return fragment, state
        # Stateful fractional-phase linear resampling so small PPM drift (e.g. 1000000 -> 1000500)
        # accurately inserts/drops samples across 10ms frames instead of rounding away to 0.
        if width == 2 and nchannels == 1:
            rs_res = pcm_ratecv_s16(fragment, inrate, outrate, state)
            if rs_res is not None:
                return rs_res
            if state is None and int(inrate) <= 192000 and int(outrate) <= 192000:
                res = pcm_resample_linear_s16(fragment, inrate, outrate)
                if res is not None:
                    return res, state
            import array as _arr
            samples = _arr.array('h')
            samples.frombytes(fragment[:(len(fragment) // 2) * 2])
            n_in = len(samples)
            if n_in == 0:
                return b'', state
            if isinstance(state, tuple) and len(state) == 2:
                pos, prev_s = float(state[0]), int(state[1])
            else:
                pos, prev_s = 0.0, int(samples[0])
            step = float(inrate) / float(outrate)
            out = _arr.array('h')
            limit = float(n_in)
            while pos < limit:
                if pos < 0.0:
                    frac = pos + 1.0
                    val = prev_s * (1.0 - frac) + samples[0] * frac
                else:
                    i0 = int(pos)
                    if i0 >= n_in - 1:
                        val = samples[n_in - 1]
                    else:
                        frac = pos - i0
                        val = samples[i0] * (1.0 - frac) + samples[i0 + 1] * frac
                iv = int(round(val))
                if iv > 32767:
                    iv = 32767
                elif iv < -32768:
                    iv = -32768
                out.append(iv)
                pos += step
            new_state = (pos - limit, int(samples[-1]))
            return out.tobytes(), new_state
        import array as _arr
        ch = max(1, int(nchannels))
        samples = _arr.array('h')
        frame_bytes = 2 * ch
        samples.frombytes(fragment[:(len(fragment) // frame_bytes) * frame_bytes])
        n_in_frames = len(samples) // ch
        if n_in_frames == 0:
            return b'', state
        n_out_frames = max(1, int(round(n_in_frames * float(outrate) / float(inrate))))
        ratio = float(inrate) / float(outrate)
        out = _arr.array('h')
        last_idx = n_in_frames - 1
        for j in range(n_out_frames):
            pos = j * ratio
            i0 = int(pos)
            if i0 >= last_idx:
                base = last_idx * ch
                for c in range(ch):
                    out.append(samples[base + c])
            else:
                frac = pos - i0
                one_m = 1.0 - frac
                b0 = i0 * ch
                b1 = (i0 + 1) * ch
                for c in range(ch):
                    val = int(round(samples[b0 + c] * one_m + samples[b1 + c] * frac))
                    if val > 32767:
                        val = 32767
                    elif val < -32768:
                        val = -32768
                    out.append(val)
        return out.tobytes(), state


def get_audioop_compat():
    return RustAudioOpCompat
