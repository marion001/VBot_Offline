"""WebRTC NS + digital AGC, after echo cancellation, at 16 kHz mono."""
import array
import ctypes as C
from collections import deque
import threading
import time

try:
    from .rs_accel import get_audioop_compat as _get_audioop_compat
    _audioop = _get_audioop_compat()
except Exception:
    try:
        import audioop as _audioop
    except ImportError:
        _audioop = None

try:
    from .rs_accel import load_rust_aec3 as _load_rust_aec3
except ImportError:
    def _load_rust_aec3():
        return None

_PCM160 = C.c_int16 * 160

AUDIO_DEBUG_LOGS = False

DEFAULTS = dict(active=True, noise_suppression='low', high_pass_filter=True,
                agc=dict(active=True, target_level_dbfs=6, compression_gain_db=9,
                         limiter=True))


def settings(config):
    value = dict(DEFAULTS, **config.get('smart_config', {}).get('audio_processing', {}))
    value['agc'] = dict(DEFAULTS['agc'], **value.get('agc', {}))
    for name in ('active', 'high_pass_filter'):
        if type(value[name]) is not bool:
            raise ValueError('WebRTC ' + name + ' must be boolean')
    if value['noise_suppression'] not in ('off', 'low', 'moderate', 'high', 'very_high'):
        raise ValueError('Invalid WebRTC noise_suppression')
    for name in ('active', 'limiter'):
        if type(value['agc'][name]) is not bool:
            raise ValueError('WebRTC AGC ' + name + ' must be boolean')
    for name, maximum in (('target_level_dbfs', 31), ('compression_gain_db', 90)):
        item = value['agc'][name]
        if type(item) is not int or not 0 <= item <= maximum:
            raise ValueError('Invalid WebRTC AGC ' + name)
    return value


class MicrophoneProcessor:
    """A bounded 10 ms FIFO preserves every input sample and caller frame size."""
    def __init__(self, value, library, log=print):
        self.value, self.log = value, log
        self.lock = threading.Lock()
        self.input = bytearray()
        self.output = bytearray(320)  # constant 10 ms adaptation latency
        self.handle = None
        self.lib = C.CDLL(str(library))
        pcm = C.POINTER(C.c_int16)
        create = self.lib.vbot_mic_create  # old libraries must fail explicitly
        create.argtypes, create.restype = [C.c_int] * 6, C.c_void_p
        self.lib.vbot_aec_capture.argtypes = [C.c_void_p, pcm, pcm, C.c_int]
        self.lib.vbot_aec_capture.restype = C.c_int
        self.lib.vbot_aec_destroy.argtypes, self.lib.vbot_aec_destroy.restype = [C.c_void_p], None
        levels = dict(off=0, low=1, moderate=2, high=3, very_high=4)
        agc = value['agc']
        self._rs_lib = None
        self._rs_handle = None
        rs_lib = _load_rust_aec3()
        if rs_lib is not None:
            rs_h = rs_lib.vbot_mic_rs_create(
                str(library).encode('utf-8'),
                levels[value['noise_suppression']],
                int(bool(agc['active'])),
                int(agc['target_level_dbfs']),
                int(agc['compression_gain_db']),
                int(bool(agc['limiter'])),
                int(bool(value['high_pass_filter'])),
            )
            if rs_h:
                self._rs_lib = rs_lib
                self._rs_handle = rs_h
        if self._rs_handle:
            self.handle = None
        else:
            self.handle = create(levels[value['noise_suppression']], agc['active'],
                                 agc['target_level_dbfs'], agc['compression_gain_db'],
                                 agc['limiter'], value['high_pass_filter'])
            if not self.handle:
                raise RuntimeError('WebRTC microphone processor initialization failed')
        self.blocks = self.clipped = 0
        self.max_ms = 0.0
        self.over_10ms = 0
        self.times = deque(maxlen=512)
        self.cpu_times = deque(maxlen=512)
        self.cpu_max_ms = self.off_cpu_max_ms = 0.0
        self.off_cpu_over_10ms = 0
        self.last_log = 0
        self.source = None
        self.last_frame = 0
        log('[WebRTC MIC] NS=' + value['noise_suppression'] + ', digital AGC=' + str(agc['active']))

    def process_frame(self, frame, source=None):
        with self.lock:
            if not self._rs_handle and not self.handle:
                raise RuntimeError('WebRTC microphone processor is closed')
            if not len(frame):
                return array.array("h")
            now = time.monotonic()
            # Do not leak a previous wakeword/command tail into another capture owner.
            need_reset = (source != self.source or now - self.last_frame > .3)
            self.source, self.last_frame = source, now
            if getattr(self, '_rs_handle', None):
                n_samples = len(frame)
                in_arr = frame if isinstance(frame, array.array) and frame.typecode == 'h' else array.array('h', frame)
                out_arr = array.array('h', [0]) * n_samples
                in_addr, _ = in_arr.buffer_info()
                out_addr, _ = out_arr.buffer_info()
                rc = self._rs_lib.vbot_mic_rs_process(
                    self._rs_handle,
                    C.cast(in_addr, C.POINTER(C.c_int16)),
                    C.cast(out_addr, C.POINTER(C.c_int16)),
                    n_samples,
                    1 if need_reset else 0,
                )
                if rc != 0:
                    raise RuntimeError('WebRTC MIC ProcessStream error ' + str(rc))
                # Rust retains partial 160-sample blocks across input frames.
                self.blocks = self._rs_lib.vbot_mic_rs_blocks(self._rs_handle)
                return out_arr
            if need_reset:
                self.input.clear()
                self.output = bytearray(320)
            size = len(frame) * 2
            self.input.extend(frame if isinstance(frame, array.array) and frame.typecode == 'h' else array.array('h', frame))
            offset = 0
            input_len = len(self.input)
            block_buf = getattr(self, '_block_buf', None)
            if block_buf is None:
                block_buf = _PCM160()
                self._block_buf = block_buf
            result_buf = getattr(self, '_result_buf', None)
            if result_buf is None:
                result_buf = _PCM160()
                self._result_buf = result_buf
            block_bytes_mv = memoryview(block_buf).cast('B')
            result_bytes_mv = memoryview(result_buf).cast('B')
            debug_stats = bool(AUDIO_DEBUG_LOGS)
            try:
                while input_len - offset >= 320:
                    chunk = self.input[offset:offset + 320]
                    block_bytes_mv[:] = chunk
                    # APM 1.3 leaves dest untouched when every processing module is off.
                    # Seed it with input so disabling NS/AGC/HPF never produces silence.
                    result_bytes_mv[:] = chunk
                    if debug_stats:
                        start = time.perf_counter()
                        cpu_start = time.thread_time()
                    rc = self.lib.vbot_aec_capture(self.handle, block_buf, result_buf, 0)
                    if rc:
                        raise RuntimeError('WebRTC MIC ProcessStream error ' + str(rc))
                    offset += 320
                    self.output.extend(result_bytes_mv)
                    self.blocks += 1
                    if debug_stats:
                        cpu_ms = (time.thread_time() - cpu_start) * 1000
                        elapsed = (time.perf_counter() - start) * 1000
                        self.max_ms = max(self.max_ms, elapsed)
                        self.times.append(elapsed)
                        self.cpu_times.append(cpu_ms)
                        self.cpu_max_ms = max(self.cpu_max_ms, cpu_ms)
                        off_cpu = max(0.0, elapsed - cpu_ms)
                        self.off_cpu_max_ms = max(self.off_cpu_max_ms, off_cpu)
                        self.off_cpu_over_10ms += int(off_cpu > 10)
                        self.over_10ms += int(elapsed > 10)
                        if _audioop is None or _audioop.max(result_bytes_mv, 2) >= 32767:
                            self.clipped += sum(abs(x) >= 32767 for x in result_buf)
            finally:
                block_bytes_mv.release()
                result_bytes_mv.release()
                if offset:
                    del self.input[:offset]
            out = array.array('h')
            out.frombytes(self.output[:size])
            del self.output[:size]
            if len(out) != len(frame):
                raise RuntimeError('WebRTC MIC frame size mismatch')
            if debug_stats and now - self.last_log >= 30:
                self.log('[WebRTC MIC] ' + str(self._snapshot_unlocked()))
                self.last_log = now
            return out

    def _snapshot_unlocked(self):
        recent = sorted(self.times)
        cpu = sorted(self.cpu_times)
        return dict(blocks=self.blocks, max_ms=round(self.max_ms, 3), over_10ms=self.over_10ms,
                    cpu_max_ms=round(self.cpu_max_ms, 3),
                    cpu_recent_p95_ms=round(cpu[int(.95 * (len(cpu)-1))], 3) if cpu else 0,
                    off_cpu_max_ms=round(self.off_cpu_max_ms, 3), off_cpu_over_10ms=self.off_cpu_over_10ms,
                    recent_p95_ms=round(recent[int(.95 * (len(recent)-1))], 3) if recent else 0,
                    clipped_samples=self.clipped, noise_suppression=self.value['noise_suppression'],
                    agc=self.value['agc'], latency_ms=10)

    def snapshot(self):
        with self.lock:
            return self._snapshot_unlocked()

    def close(self):
        with self.lock:
            if getattr(self, '_rs_handle', None):
                h = self._rs_handle
                self._rs_handle = None
                self.handle = None
                self._rs_lib.vbot_mic_rs_destroy(h)
            elif self.handle:
                self.lib.vbot_aec_destroy(self.handle)
                self.handle = None
