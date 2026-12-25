"""
VBot microWakeWord Engine Wrapper (.tflite-only).

Chạy hoàn toàn offline bằng TensorFlow Lite C (`libtensorflowlite_c.so`) và
`pymicro-features`, chỉ cần duy nhất 1 file `.tflite` cho mỗi từ đánh thức.
Mọi thông số ngưỡng (`probability_cutoff`, `sliding_window_size`) được lấy
trực tiếp từ `Config.json`.
"""

import array
import ctypes
import math
import os
import platform
import struct
import sys
import threading
import time
from pathlib import Path

_THIS_DIR = Path(__file__).resolve().parent
_DEFAULT_LIB_DIR = _THIS_DIR / "lib"
_DEFAULT_MODELS_DIR = _THIS_DIR / "models"
_PATH_LOCK = threading.Lock()
_MWW_RS_LOADED = False
_MWW_RS_LIB = None
_MWW_RS_LOCK = threading.Lock()
_BYTES_PER_CHUNK = 320  # 10ms @ 16kHz 16-bit mono
_BYTES_PER_SAMPLE = 2
_MAX_BATCH_FRAMES = 16


def _load_mww_rs(lib_dir=None):
    """Tải thư viện native Rust libvbot_mww_rs.so (tự fallback về pymicro_wakeword)."""
    global _MWW_RS_LOADED, _MWW_RS_LIB
    if os.environ.get("VBOT_USE_PYTHON_MWW", "").strip().lower() in ("1", "true", "yes"):
        return None
    if _MWW_RS_LOADED:
        return _MWW_RS_LIB
    with _MWW_RS_LOCK:
        if _MWW_RS_LOADED:
            return _MWW_RS_LIB
        base = Path(lib_dir or _DEFAULT_LIB_DIR).resolve()
        _arm64_lib = base / "arm64" / "libvbot_mww_rs.so"
        lib_path = _arm64_lib if ctypes.sizeof(ctypes.c_void_p) == 8 and platform.machine().lower() in ("aarch64", "arm64") and _arm64_lib.is_file() else (base / "libvbot_mww_rs.so")
        try:
            if lib_path.is_file():
                lib = ctypes.CDLL(str(lib_path))
                lib.vbot_mww_abi_version.argtypes = []
                lib.vbot_mww_abi_version.restype = ctypes.c_int
                abi = int(lib.vbot_mww_abi_version())
                if abi >= 1:
                    lib.vbot_mww_create.argtypes = [ctypes.c_char_p]
                    lib.vbot_mww_create.restype = ctypes.c_void_p
                    lib.vbot_mww_add_model.argtypes = [
                        ctypes.c_void_p,
                        ctypes.c_char_p,
                        ctypes.c_float,
                        ctypes.c_int,
                    ]
                    lib.vbot_mww_add_model.restype = ctypes.c_int
                    lib.vbot_mww_feed_batch.argtypes = [
                        ctypes.c_void_p,
                        ctypes.POINTER(ctypes.c_float),
                        ctypes.c_int,
                        ctypes.c_int,
                        ctypes.POINTER(ctypes.c_float),
                    ]
                    lib.vbot_mww_feed_batch.restype = ctypes.c_int
                    if abi >= 2:
                        lib.vbot_mww_set_frontend_lib.argtypes = [
                            ctypes.c_void_p,
                            ctypes.c_char_p,
                        ]
                        lib.vbot_mww_set_frontend_lib.restype = ctypes.c_int
                        lib.vbot_mww_process_pcm.argtypes = [
                            ctypes.c_void_p,
                            ctypes.POINTER(ctypes.c_int16),
                            ctypes.c_int,
                            ctypes.POINTER(ctypes.c_float),
                        ]
                        lib.vbot_mww_process_pcm.restype = ctypes.c_int
                    if abi >= 3:
                        lib.vbot_mww_poll_idle_loop.argtypes = [
                            ctypes.c_void_p,
                            ctypes.c_void_p,
                            ctypes.c_void_p,
                            ctypes.c_void_p,
                            ctypes.c_void_p,
                            ctypes.c_int,
                            ctypes.c_int,
                            ctypes.c_int,
                            ctypes.POINTER(ctypes.c_int),
                            ctypes.POINTER(ctypes.c_float),
                            ctypes.POINTER(ctypes.c_int),
                        ]
                        lib.vbot_mww_poll_idle_loop.restype = ctypes.c_int
                    lib.vbot_mww_reset.argtypes = [ctypes.c_void_p]
                    lib.vbot_mww_reset.restype = ctypes.c_int
                    lib.vbot_mww_destroy.argtypes = [ctypes.c_void_p]
                    lib.vbot_mww_destroy.restype = None
                    _MWW_RS_LIB = lib
        except Exception:
            _MWW_RS_LIB = None
        _MWW_RS_LOADED = True
        return _MWW_RS_LIB


def _ensure_lib_on_path(lib_dir=None):
    base = Path(lib_dir or _DEFAULT_LIB_DIR).resolve()
    target = str(base)
    with _PATH_LOCK:
        if os.path.isdir(target) and target not in sys.path:
            sys.path.insert(0, target)
        if ctypes.sizeof(ctypes.c_void_p) == 8 and platform.machine().lower() in ("aarch64", "arm64"):
            arm64_dir = str(base / "arm64")
            if os.path.isdir(arm64_dir) and arm64_dir not in sys.path:
                sys.path.insert(0, arm64_dir)
    return target


def _find_tflite_c_lib(lib_dir=None):
    base = Path(lib_dir or _DEFAULT_LIB_DIR).resolve()
    mach = (ctypes.sizeof(ctypes.c_void_p) == 8 and platform.machine() or "").lower()
    arch_sub = "linux_arm64" if mach in ("aarch64", "arm64") else ("linux_armv7l" if mach.startswith("arm") else f"linux_{mach}")
    candidates = [
        base / "pymicro_wakeword" / "lib" / arch_sub / "libtensorflowlite_c.so",
        base / arch_sub / "libtensorflowlite_c.so",
        base / "pymicro_wakeword" / "lib" / "libtensorflowlite_c.so",
        base / "libtensorflowlite_c.so",
    ]
    for path in candidates:
        if path.is_file():
            return path
    raise FileNotFoundError(f"Không tìm thấy libtensorflowlite_c.so trong {base}")


def _pcm_to_bytes(pcm):
    if isinstance(pcm, (bytes, bytearray)):
        return bytes(pcm)
    if isinstance(pcm, memoryview):
        return pcm.tobytes()
    if isinstance(pcm, array.array) and pcm.typecode == "h":
        return pcm.tobytes()
    tobytes = getattr(pcm, "tobytes", None)
    if callable(tobytes):
        return tobytes()
    return array.array("h", pcm).tobytes()


def _resolve_tflite_path(file_name, models_dir):
    models_root = Path(models_dir).resolve()
    raw = str(file_name or "").strip()
    if not raw:
        raise ValueError("Tên file model microWakeWord rỗng")
    candidate = Path(raw)
    if not candidate.is_absolute():
        candidate = models_root / candidate
    candidate = candidate.resolve()
    try:
        candidate.relative_to(models_root)
    except ValueError as exc:
        raise ValueError(
            f"Đường dẫn model microWakeWord không hợp lệ (nằm ngoài {models_root}): {raw}"
        ) from exc
    # Tương thích ngược nếu Config.json cũ còn ghi tên .json -> tự trỏ sang .tflite cùng tên
    if candidate.suffix.lower() == ".json":
        tflite_sibling = candidate.with_suffix(".tflite")
        if tflite_sibling.is_file():
            return tflite_sibling
    return candidate


def _clamp_cutoff(value, default=0.85):
    try:
        v = float(value)
    except (TypeError, ValueError):
        return float(default)
    if not math.isfinite(v):
        return float(default)
    if v < 0.05:
        return 0.05
    if v > 0.999:
        return 0.999
    return v


def _clamp_window(value, default=5):
    try:
        v = int(value)
    except (TypeError, ValueError):
        return int(default)
    return max(1, min(30, v))


class MicroWakeWordDetector:
    """Bộ phát hiện nhiều từ đánh thức microWakeWord chỉ dùng file .tflite."""

    frame_length = 512

    def __init__(self, model_entries, models_dir=None, lib_dir=None, cooldown_sec=1.2):
        _ensure_lib_on_path(lib_dir)

        self._lock = threading.RLock()
        self._closed = False
        self._models_dir = Path(models_dir or _DEFAULT_MODELS_DIR).resolve()
        self._tflite_c_path = _find_tflite_c_lib(lib_dir)
        self._cooldown_sec = max(0.0, float(cooldown_sec))
        self._last_trigger_mono = -self._cooldown_sec
        self._features = None
        self._detectors = []
        self._rs_lib = None
        self._rs_engine = None
        self._rs_native_fe = False
        self._rs_out_prob = ctypes.c_float(0.0)
        self._rs_frontend = None
        self._rs_process_fn = None
        self._rs_reset_fn = None
        self._rs_audio_buf = bytearray()
        self._rs_feat_buf = None
        self._rs_models_meta = []
        self.model_names = []
        self.last_detected_name = None
        self.last_detected_wake_word = None
        self.last_detected_probability = 0.0

        active_entries = [
            entry for entry in (model_entries or [])
            if isinstance(entry, dict) and entry.get("active", False) and entry.get("file_name")
        ]
        if not active_entries:
            raise ValueError("Không có model microWakeWord (.tflite) nào được kích hoạt trong Config.json")

        resolved_specs = []
        missing = []
        for entry in active_entries:
            raw_name = str(entry["file_name"]).strip()
            tflite_path = _resolve_tflite_path(raw_name, self._models_dir)
            if not tflite_path.is_file():
                missing.append(str(tflite_path))
                continue
            cutoff = _clamp_cutoff(entry.get("probability_cutoff", entry.get("sensitive", 0.85)))
            window = _clamp_window(entry.get("sliding_window_size", 5))
            wake_label = str(entry.get("wake_word") or tflite_path.stem.replace("_", " ").strip())
            resolved_specs.append((tflite_path, cutoff, window, wake_label))

        if missing:
            raise FileNotFoundError(f"Thiếu file model microWakeWord (.tflite): {', '.join(missing)}")
        if not resolved_specs:
            raise ValueError("Không nạp được model microWakeWord (.tflite) nào")

        # Ưu tiên lõi Rust libvbot_mww_rs.so (0 NumPy, 0 GIL khi chạy TFLite C)
        rs_lib = _load_mww_rs(lib_dir)
        if rs_lib is not None:
            try:
                engine = rs_lib.vbot_mww_create(os.fsencode(str(self._tflite_c_path)))
                if engine:
                    try:
                        for tflite_path, cutoff, window, wake_label in resolved_specs:
                            slot = int(rs_lib.vbot_mww_add_model(
                                engine,
                                os.fsencode(str(tflite_path)),
                                float(cutoff),
                                int(window),
                            ))
                            if slot < 0:
                                raise RuntimeError(f"Rust MWW không nạp được model {tflite_path.name}")
                            self._rs_models_meta.append((tflite_path.name, wake_label, cutoff))
                            self.model_names.append(tflite_path.name)
                        self._rs_lib = rs_lib
                        self._rs_engine = engine
                        # ABI v2: gọi trực tiếp C FrontendProcessSamples trong Rust (0 Python loop, 0 PyFloat, 0 GIL)
                        if hasattr(rs_lib, "vbot_mww_set_frontend_lib") and hasattr(rs_lib, "vbot_mww_process_pcm"):
                            fe_so_candidates = []
                            try:
                                import micro_features_cpp as _mfc
                                if getattr(_mfc, "__file__", None):
                                    fe_so_candidates.append(Path(_mfc.__file__))
                            except Exception:
                                pass
                            base_lib = Path(lib_dir or _DEFAULT_LIB_DIR).resolve()
                            if ctypes.sizeof(ctypes.c_void_p) == 8 and platform.machine().lower() in ("aarch64", "arm64"):
                                fe_so_candidates.insert(0, base_lib / "arm64" / "micro_features_cpp.abi3.so")
                            else:
                                fe_so_candidates.append(base_lib / "micro_features_cpp.abi3.so")
                            for fe_path in fe_so_candidates:
                                if fe_path.is_file():
                                    if int(rs_lib.vbot_mww_set_frontend_lib(engine, os.fsencode(str(fe_path)))) == 0:
                                        self._rs_native_fe = True
                                        break
                        if not self._rs_native_fe:
                            try:
                                from micro_features_cpp import create_frontend as _cf, process_samples as _ps, reset_frontend as _rf
                                self._rs_frontend = _cf()
                                self._rs_process_fn = _ps
                                self._rs_reset_fn = _rf
                            except Exception:
                                from pymicro_features import MicroFrontend
                                fe = MicroFrontend()
                                self._rs_frontend = fe
                                self._rs_process_fn = None
                                self._rs_reset_fn = None
                            self._rs_feat_buf = (ctypes.c_float * (_MAX_BATCH_FRAMES * 40))()
                        return
                    except Exception:
                        rs_lib.vbot_mww_destroy(engine)
                        self._rs_models_meta.clear()
                        self.model_names.clear()
            except Exception:
                self._rs_models_meta.clear()
                self.model_names.clear()

        from pymicro_wakeword import MicroWakeWord, MicroWakeWordFeatures
        self._features = MicroWakeWordFeatures()
        try:
            for tflite_path, cutoff, window, wake_label in resolved_specs:
                detector = MicroWakeWord(
                    id=tflite_path.stem,
                    wake_word=wake_label,
                    tflite_model=str(tflite_path),
                    probability_cutoff=cutoff,
                    sliding_window_size=window,
                    trained_languages=[],
                    libtensorflowlite_c_path=str(self._tflite_c_path),
                )
                self._detectors.append((tflite_path.name, detector))
                self.model_names.append(tflite_path.name)
        except Exception:
            self.close()
            raise

    def _process_rust(self, pcm_bytes, now):
        self._rs_audio_buf.extend(pcm_bytes)
        if len(self._rs_audio_buf) < _BYTES_PER_CHUNK:
            return -1

        buf = self._rs_audio_buf
        total = len(buf)
        idx = 0
        feat_buf = self._rs_feat_buf
        frontend = self._rs_frontend
        proc_fn = self._rs_process_fn
        reset_fn = self._rs_reset_fn
        out_prob = ctypes.c_float(0.0)
        detected_idx = -1
        pack_into = struct.pack_into

        try:
            while (idx + _BYTES_PER_CHUNK) <= total:
                n_frames = 0
                while n_frames < _MAX_BATCH_FRAMES and (idx + _BYTES_PER_CHUNK) <= total:
                    chunk = bytes(buf[idx : idx + _BYTES_PER_CHUNK])
                    if proc_fn is not None:
                        feats, samples_read = proc_fn(frontend, chunk)
                    else:
                        res = frontend.process_samples(chunk)
                        feats, samples_read = res.features, res.samples_read
                    if samples_read <= 0:
                        idx = total
                        break
                    idx += samples_read * _BYTES_PER_SAMPLE
                    if not feats or len(feats) != 40:
                        continue
                    pack_into("<40f", feat_buf, n_frames * 160, *feats)
                    n_frames += 1

                if n_frames > 0:
                    rc = int(self._rs_lib.vbot_mww_feed_batch(
                        self._rs_engine,
                        feat_buf,
                        n_frames,
                        40,
                        ctypes.byref(out_prob),
                    ))
                    if rc >= 0:
                        detected_idx = rc
                        self._last_trigger_mono = now
                        file_name, wake_label, _ = self._rs_models_meta[rc]
                        self.last_detected_name = file_name
                        self.last_detected_wake_word = wake_label
                        self.last_detected_probability = float(out_prob.value)
                        if reset_fn is not None:
                            reset_fn(frontend)
                        else:
                            frontend.reset()
                        break
        finally:
            if detected_idx >= 0:
                self._rs_audio_buf.clear()
            elif idx > 0:
                del self._rs_audio_buf[:idx]
        return detected_idx

    def poll_idle_rust(
        self,
        alsa_read_addr,
        alsa_handle,
        mic_proc_addr,
        mic_proc_handle,
        frame_samples=512,
        max_frames=8,
        reset_mic_fifo=0,
        stop_flag=None,
    ):
        """Chạy gộp tối đa max_frames khung (ALSA mic -> MicProcessor -> MicroFrontend -> TFLite) trong Rust (0 GIL)."""
        if not self._rs_native_fe or not self._rs_engine or not hasattr(self._rs_lib, "vbot_mww_poll_idle_loop"):
            return -5, 0
        with self._lock:
            if self._closed or not self._rs_engine:
                return -5, 0
            now = time.monotonic()
            if (now - self._last_trigger_mono) < self._cooldown_sec:
                return -5, 0
            out_prob = self._rs_out_prob
            out_prob.value = 0.0
            frames_read = ctypes.c_int(0)
            stop_ptr = ctypes.byref(stop_flag) if stop_flag is not None else None
            rc = int(self._rs_lib.vbot_mww_poll_idle_loop(
                self._rs_engine,
                alsa_read_addr,
                alsa_handle,
                mic_proc_addr or None,
                mic_proc_handle or None,
                int(frame_samples),
                int(max_frames),
                int(reset_mic_fifo),
                stop_ptr,
                ctypes.byref(out_prob),
                ctypes.byref(frames_read),
            ))
            n_read = int(frames_read.value)
            if rc >= 0:
                self._last_trigger_mono = time.monotonic()
                file_name, wake_label, _ = self._rs_models_meta[rc]
                self.last_detected_name = file_name
                self.last_detected_wake_word = wake_label
                self.last_detected_probability = float(out_prob.value)
                return rc, n_read
            return rc, n_read

    def process_i16_ptr(self, pcm_ptr, num_samples):
        """Fast-path 0-copy: đẩy thẳng con trỏ int16* vào Rust (FrontendProcessSamples + TFLite C, 0 GIL)."""
        if not pcm_ptr or num_samples <= 0 or not self._rs_native_fe:
            return -1
        with self._lock:
            if self._closed or not self._rs_engine:
                return -1
            now = time.monotonic()
            if (now - self._last_trigger_mono) < self._cooldown_sec:
                return -1
            out_prob = self._rs_out_prob
            out_prob.value = 0.0
            rc = int(self._rs_lib.vbot_mww_process_pcm(
                self._rs_engine,
                pcm_ptr,
                int(num_samples),
                ctypes.byref(out_prob),
            ))
            if rc >= 0:
                self._last_trigger_mono = now
                file_name, wake_label, _ = self._rs_models_meta[rc]
                self.last_detected_name = file_name
                self.last_detected_wake_word = wake_label
                self.last_detected_probability = float(out_prob.value)
                return rc
            return -1

    def process(self, pcm):
        """Xử lý 1 khung PCM 16kHz 16-bit mono. Trả index >= 0 nếu phát hiện, -1 nếu không."""
        if self._rs_native_fe and self._rs_engine:
            if isinstance(pcm, array.array) and pcm.typecode == "h":
                n_samples = len(pcm)
                if n_samples <= 0:
                    return -1
                addr, _ = pcm.buffer_info()
                return self.process_i16_ptr(ctypes.cast(addr, ctypes.POINTER(ctypes.c_int16)), n_samples)
            if isinstance(pcm, ctypes.Array):
                n_bytes = ctypes.sizeof(pcm)
                if n_bytes < 2:
                    return -1
                return self.process_i16_ptr(ctypes.cast(pcm, ctypes.POINTER(ctypes.c_int16)), n_bytes // 2)
            pcm_bytes = _pcm_to_bytes(pcm)
            n_samples = len(pcm_bytes) // 2
            if n_samples <= 0:
                return -1
            return self.process_i16_ptr(ctypes.cast(pcm_bytes, ctypes.POINTER(ctypes.c_int16)), n_samples)

        pcm_bytes = _pcm_to_bytes(pcm)
        if not pcm_bytes:
            return -1

        with self._lock:
            if self._closed:
                return -1

            now = time.monotonic()
            if (now - self._last_trigger_mono) < self._cooldown_sec:
                return -1

            if self._rs_engine:
                return self._process_rust(pcm_bytes, now)

            if not self._detectors:
                return -1

            detected_idx = -1
            for features in self._features.process_streaming(pcm_bytes):
                for idx, (file_name, det) in enumerate(self._detectors):
                    if det.process_streaming(features):
                        detected_idx = idx
                        self._last_trigger_mono = now
                        self.last_detected_name = file_name
                        self.last_detected_wake_word = getattr(det, "wake_word", file_name)
                        probs = getattr(det, "_probabilities", None)
                        self.last_detected_probability = (
                            float(sum(probs) / len(probs)) if probs else float(det.probability_cutoff)
                        )
                        break
                if detected_idx >= 0:
                    break

            if detected_idx >= 0:
                self._features.reset()
                for _, det in self._detectors:
                    det.reset()
            return detected_idx

    def reset(self):
        with self._lock:
            if self._closed:
                return
            if self._rs_engine:
                self._rs_audio_buf.clear()
                if self._rs_frontend is not None:
                    if self._rs_reset_fn is not None:
                        self._rs_reset_fn(self._rs_frontend)
                    else:
                        self._rs_frontend.reset()
                self._rs_lib.vbot_mww_reset(self._rs_engine)
                return
            if self._features is not None:
                self._features.reset()
            for _, det in self._detectors:
                det.reset()

    def close(self):
        with self._lock:
            if self._closed:
                return
            self._closed = True
            if self._rs_engine:
                try:
                    self._rs_lib.vbot_mww_destroy(self._rs_engine)
                except Exception:
                    pass
                self._rs_engine = None
            self._rs_audio_buf.clear()
            if self._rs_frontend is not None:
                try:
                    self._rs_frontend.reset()
                except Exception:
                    pass
                self._rs_frontend = None
            if self._features is not None:
                try:
                    self._features.reset()
                except Exception:
                    pass
            for _, det in self._detectors:
                try:
                    det.close()
                except Exception:
                    pass
            self._detectors.clear()
