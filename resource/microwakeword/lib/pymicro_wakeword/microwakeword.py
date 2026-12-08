import ctypes
import json
import logging
import statistics
from collections import deque
from collections.abc import Iterable
from pathlib import Path
from typing import Deque, List, Optional, Union

import numpy as np
from pymicro_features import MicroFrontend

from .const import Model
from .wakeword import TfLiteWakeWord, get_platform

_DIR = Path(__file__).parent
_REPO_DIR = _DIR.parent
_MODULE_LIB_DIR = _DIR / "lib"
_REPO_LIB_DIR = _REPO_DIR / "lib"
_MODELS_DIR = _DIR / "models"

_LOGGER = logging.getLogger(__name__)

SAMPLES_PER_SECOND = 16000
SAMPLES_PER_CHUNK = 160  # 10ms
BYTES_PER_SAMPLE = 2  # 16-bit
BYTES_PER_CHUNK = SAMPLES_PER_CHUNK * BYTES_PER_SAMPLE
SECONDS_PER_CHUNK = SAMPLES_PER_CHUNK / SAMPLES_PER_SECOND
DEFAULT_STRIDE = 3

# TfLiteType enum value -> numpy dtype for quantized tensors.
# 3 == kTfLiteUInt8, 9 == kTfLiteInt8
_TFLITE_TYPE_TO_NP = {3: np.uint8, 9: np.int8}


class MicroWakeWord(TfLiteWakeWord):
    """Tensorflow-based wake word detection.

    Parameters
    ----------
    id: str
        Unique id of wake word
    wake_word: str
        Wake word phrase (.e.g, "Okay Nabu")
    tflite_model: str or Path
        Path to Tensorflow-lite model file (.tflite)
    probability_cutoff: float
        Threshold for detection (0-1)
    sliding_window_size: int
        Number of probabilities to average for detection
    trained_languages: list[str]
        List of languages that this model was trained for
    libtensorflowlite_c_path: str | Path
        Path to tensorflowlite_c shared library
    debug_probabilities: bool
        If True, wake word probabilties are logged at the DEBUG level

    See: https://github.com/kahrendt/microWakeWord/
    """

    def __init__(
        self,
        id: str,  # pylint: disable=redefined-builtin
        *,
        wake_word: str,
        tflite_model: Union[str, Path],
        probability_cutoff: float,
        sliding_window_size: int,
        trained_languages: List[str],
        libtensorflowlite_c_path: Union[str, Path],
        debug_probabilities: bool = False,
    ) -> None:
        """Initialize wakeword."""
        self.model: Optional[ctypes.c_void_p] = None
        self.interpreter: Optional[ctypes.c_void_p] = None
        TfLiteWakeWord.__init__(self, libtensorflowlite_c_path)

        self.id = id
        self.wake_word = wake_word
        self.tflite_model = tflite_model
        self.probability_cutoff = probability_cutoff
        self.sliding_window_size = sliding_window_size
        self.trained_languages = trained_languages
        self.stride = DEFAULT_STRIDE
        self.debug_probabilities = debug_probabilities

        # Load the model and create interpreter
        self.model_path = str(Path(tflite_model).resolve()).encode("utf-8")
        self._load_model()

        self._features: List[np.ndarray] = []
        self._probabilities: Deque[float] = deque(maxlen=self.sliding_window_size)

    def _init_interpreter(self) -> None:
        if not self.model:
            raise RuntimeError("TFLite model is not loaded")
        self.interpreter = self.lib.TfLiteInterpreterCreate(self.model, None)
        status = self.lib.TfLiteInterpreterAllocateTensors(self.interpreter)
        if status != 0:
            raise RuntimeError(f"TfLiteInterpreterAllocateTensors failed with status {status}")

        # Access input and output tensor
        self.input_tensor = self.lib.TfLiteInterpreterGetInputTensor(
            self.interpreter, 0
        )
        self.output_tensor = self.lib.TfLiteInterpreterGetOutputTensor(
            self.interpreter, 0
        )

        num_dims = self.lib.TfLiteTensorNumDims(self.input_tensor)
        if num_dims < 2:
            raise ValueError(f"Unexpected microWakeWord input rank: {num_dims}")
        self.stride = self.lib.TfLiteTensorDim(self.input_tensor, 1)
        if self.stride <= 0:
            raise ValueError(f"Invalid microWakeWord input stride: {self.stride}")

        self.input_bytes = int(self.lib.TfLiteTensorByteSize(self.input_tensor))
        self.output_bytes = int(self.lib.TfLiteTensorByteSize(self.output_tensor))

        # Get quantization parameters
        input_q = self.lib.TfLiteTensorQuantizationParams(self.input_tensor)
        output_q = self.lib.TfLiteTensorQuantizationParams(self.output_tensor)

        self.input_scale, self.input_zero_point = input_q.scale, input_q.zero_point
        self.output_scale, self.output_zero_point = output_q.scale, output_q.zero_point
        if not self.input_scale:
            raise ValueError("Invalid microWakeWord input quantization scale (0)")

        # Quantized tensors may be int8 or uint8. Use the dtype the model
        # actually declares so negative quantized values are not mangled by an
        # out-of-range float -> uint8 cast.
        input_type = self.lib.TfLiteTensorType(self.input_tensor)
        output_type = self.lib.TfLiteTensorType(self.output_tensor)
        try:
            self.input_dtype = _TFLITE_TYPE_TO_NP[input_type]
            self.output_dtype = _TFLITE_TYPE_TO_NP[output_type]
        except KeyError as exc:
            raise ValueError(
                f"Unsupported quantized tensor type (input={input_type}, "
                f"output={output_type}); expected int8 or uint8"
            ) from exc

        expected_output_elems = self.output_bytes // np.dtype(self.output_dtype).itemsize
        if expected_output_elems != 1:
            raise ValueError(
                f"Unexpected microWakeWord output size: {expected_output_elems} elements"
            )
        input_info = np.iinfo(self.input_dtype)
        self._input_min = int(input_info.min)
        self._input_max = int(input_info.max)

    def _load_model(self) -> None:
        try:
            self.model = self.lib.TfLiteModelCreateFromFile(self.model_path)
            self._init_interpreter()
        except Exception:
            self.close()
            raise

    def close(self) -> None:
        """Release resources."""
        lib = getattr(self, "lib", None)
        if getattr(self, "interpreter", None):
            if lib is not None:
                lib.TfLiteInterpreterDelete(self.interpreter)
            self.interpreter = None

        if getattr(self, "model", None):
            if lib is not None:
                lib.TfLiteModelDelete(self.model)
            self.model = None

    @staticmethod
    def from_config(
        config_path: Union[str, Path],
        libtensorflowlite_c_path: Optional[Union[str, Path]] = None,
    ) -> "MicroWakeWord":
        """Load a microWakeWord model from a JSON config file.

        Parameters
        ----------
        config_path: str or Path
            Path to JSON configuration file
        """
        config_path = Path(config_path)
        with open(config_path, "r", encoding="utf-8") as config_file:
            config = json.load(config_file)

        micro_config = config["micro"]

        if libtensorflowlite_c_path is None:
            # Try module lib dir first (inside wheel)
            libtensorflowlite_c_path = next(
                iter(_MODULE_LIB_DIR.glob("*tensorflowlite_c.*")), None
            )

            if not libtensorflowlite_c_path:
                # Try repo dir
                platform = get_platform()
                if not platform:
                    raise ValueError("Unable to detect platform for tensorflowlite_c")

                lib_dir = _REPO_LIB_DIR / platform
                libtensorflowlite_c_path = next(
                    iter(lib_dir.glob("*tensorflowlite_c.*")), None
                )

            if not libtensorflowlite_c_path:
                raise ValueError("Failed to find tensorflowlite_c library")

        return MicroWakeWord(
            id=Path(config["model"]).stem,
            wake_word=config["wake_word"],
            tflite_model=config_path.parent / config["model"],
            probability_cutoff=micro_config["probability_cutoff"],
            sliding_window_size=micro_config["sliding_window_size"],
            trained_languages=config.get("trained_languages", []),
            libtensorflowlite_c_path=libtensorflowlite_c_path,
        )

    @staticmethod
    def from_builtin(
        model: Model,
        models_dir: Union[str, Path] = _MODELS_DIR,
        libtensorflowlite_c_path: Optional[Union[str, Path]] = None,
    ) -> "MicroWakeWord":
        """Load a builtin microWakeWord model."""
        models_dir = Path(models_dir)

        return MicroWakeWord.from_config(
            models_dir / f"{model.value}.json",
            libtensorflowlite_c_path=libtensorflowlite_c_path,
        )

    def process_streaming(self, features: np.ndarray) -> Optional[bool]:
        """Return True if wake word is detected.

        Parameters
        ----------
        features: ndarray
            Audio features from MicroWakeWordFeatures
        """
        prob = self.process_streaming_prob(features)
        if prob is None:
            return None

        if prob <= self.probability_cutoff:
            return False

        if self.debug_probabilities:
            _LOGGER.debug(
                "Wake word '%s' activated (probability %.3f exceeded threshold %.3f)",
                self.wake_word,
                prob,
                self.probability_cutoff,
            )

        return True

    def process_streaming_prob(self, features: np.ndarray) -> Optional[float]:
        """Return wake word probability.

        Compare to probability_cutoff to determine if wake word was detected.

        Parameters
        ----------
        features: ndarray
            Audio features from MicroWakeWordFeatures
        """
        if (not self.interpreter) or (not self.model):
            return None

        self._features.append(features)

        if len(self._features) < self.stride:
            # Not enough windows
            return 0.0

        # Allocate and quantize input data (clip to dtype bounds to prevent int8 wraparound on loud peaks)
        quant_features = np.clip(
            np.round(
                np.concatenate(self._features, axis=1) / self.input_scale
                + self.input_zero_point
            ),
            self._input_min,
            self._input_max,
        ).astype(self.input_dtype)

        # Stride instead of rolling
        self._features.clear()

        # Set tensor
        if quant_features.nbytes != self.input_bytes:
            raise RuntimeError(
                f"Input feature byte size mismatch: got {quant_features.nbytes}, expected {self.input_bytes}"
            )
        quant_ptr = quant_features.ctypes.data_as(ctypes.c_void_p)
        status = self.lib.TfLiteTensorCopyFromBuffer(
            self.input_tensor, quant_ptr, quant_features.nbytes
        )
        if status != 0:
            raise RuntimeError(f"TfLiteTensorCopyFromBuffer failed with status {status}")

        # Run inference
        status = self.lib.TfLiteInterpreterInvoke(self.interpreter)
        if status != 0:
            raise RuntimeError(f"TfLiteInterpreterInvoke failed with status {status}")

        # Read output
        output_bytes = self.output_bytes
        output_data = np.empty(
            output_bytes // np.dtype(self.output_dtype).itemsize,
            dtype=self.output_dtype,
        )
        status = self.lib.TfLiteTensorCopyToBuffer(
            self.output_tensor,
            output_data.ctypes.data_as(ctypes.c_void_p),
            output_bytes,
        )
        if status != 0:
            raise RuntimeError(f"TfLiteTensorCopyToBuffer failed with status {status}")

        # Dequantize output
        result = (
            output_data.astype(np.float32) - self.output_zero_point
        ) * self.output_scale

        self._probabilities.append(result.item())

        if len(self._probabilities) < self.sliding_window_size:
            # Not enough probabilities
            return 0.0

        prob_mean = statistics.mean(self._probabilities)

        return prob_mean

    def reset(self) -> None:
        self._features.clear()
        self._probabilities.clear()

        # Recreate interpreter from in-memory model to reset streaming ring buffers
        # without re-reading the .tflite file from SD card on every trigger/reset.
        if self.interpreter:
            self.lib.TfLiteInterpreterDelete(self.interpreter)
            self.interpreter = None
        if self.model:
            try:
                self._init_interpreter()
                return
            except Exception:
                self.close()
                raise
        self._load_model()

    def __del__(self) -> None:
        self.close()


# -----------------------------------------------------------------------------


class MicroWakeWordFeatures:
    """Audio feature generator for microWakeWord."""

    def __init__(
        self,
    ) -> None:
        self._audio_buffer = bytes()
        self._frontend = MicroFrontend()

    def process_streaming(self, audio_bytes: bytes) -> Iterable[np.ndarray]:
        """Generate audio features from raw audio.

        Audio must be 16Khz 16-bit mono.
        """
        self._audio_buffer += audio_bytes

        if len(self._audio_buffer) < BYTES_PER_CHUNK:
            # Not enough audio to get features
            return

        audio_buffer_idx = 0
        try:
            while (audio_buffer_idx + BYTES_PER_CHUNK) <= len(self._audio_buffer):
                # Process chunk
                chunk_bytes = self._audio_buffer[
                    audio_buffer_idx : audio_buffer_idx + BYTES_PER_CHUNK
                ]
                frontend_result = self._frontend.process_samples(chunk_bytes)
                if frontend_result.samples_read <= 0:
                    break
                audio_buffer_idx += frontend_result.samples_read * BYTES_PER_SAMPLE

                if not frontend_result.features:
                    # Not enough audio for a full window
                    continue

                yield np.array(frontend_result.features).reshape(
                    (1, 1, len(frontend_result.features))
                )
        finally:
            # Always discard already-consumed audio even if caller breaks early or raises
            self._audio_buffer = self._audio_buffer[audio_buffer_idx:]

    def reset(self) -> None:
        self._frontend.reset()
        self._audio_buffer = bytes()
