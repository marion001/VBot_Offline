"""
VBot microWakeWord Engine Wrapper (.tflite-only).

Chạy hoàn toàn offline bằng TensorFlow Lite C (`libtensorflowlite_c.so`) và
`pymicro-features`, chỉ cần duy nhất 1 file `.tflite` cho mỗi từ đánh thức.
Mọi thông số ngưỡng (`probability_cutoff`, `sliding_window_size`) được lấy
trực tiếp từ `Config.json`.
"""

import array
import math
import os
import sys
import threading
import time
from pathlib import Path

_THIS_DIR = Path(__file__).resolve().parent
_DEFAULT_LIB_DIR = _THIS_DIR / "lib"
_DEFAULT_MODELS_DIR = _THIS_DIR / "models"
_PATH_LOCK = threading.Lock()


def _ensure_lib_on_path(lib_dir=None):
    target = str(Path(lib_dir or _DEFAULT_LIB_DIR).resolve())
    with _PATH_LOCK:
        if os.path.isdir(target) and target not in sys.path:
            sys.path.insert(0, target)
    return target


def _find_tflite_c_lib(lib_dir=None):
    base = Path(lib_dir or _DEFAULT_LIB_DIR).resolve()
    candidates = [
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
        from pymicro_wakeword import MicroWakeWord, MicroWakeWordFeatures

        self._lock = threading.RLock()
        self._closed = False
        self._models_dir = Path(models_dir or _DEFAULT_MODELS_DIR).resolve()
        self._tflite_c_path = _find_tflite_c_lib(lib_dir)
        self._cooldown_sec = max(0.0, float(cooldown_sec))
        self._last_trigger_mono = -self._cooldown_sec
        self._features = MicroWakeWordFeatures()
        self._detectors = []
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

    def process(self, pcm):
        """Xử lý 1 khung PCM 16kHz 16-bit mono. Trả index >= 0 nếu phát hiện, -1 nếu không."""
        pcm_bytes = _pcm_to_bytes(pcm)
        if not pcm_bytes:
            return -1

        with self._lock:
            if self._closed or not self._detectors:
                return -1

            now = time.monotonic()
            if (now - self._last_trigger_mono) < self._cooldown_sec:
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
            self._features.reset()
            for _, det in self._detectors:
                det.reset()

    def close(self):
        with self._lock:
            if self._closed:
                return
            self._closed = True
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
