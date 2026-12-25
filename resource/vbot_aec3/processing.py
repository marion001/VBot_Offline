"""Native AEC3, exact 10 ms reframing, no silent unprocessed fallback."""
import ctypes as C
import array
from collections import deque
import math
from pathlib import Path
import random
import statistics
import threading
import time

try:
    from .rs_accel import load_rust_aec3 as _load_rust_aec3
except ImportError:
    def _load_rust_aec3():
        return None

# The generic ratecv shim extends the last sample at each chunk boundary.
# Reference timing requires a streaming interpolator with a carried sample.
try:
    import audioop as _audioop
except ImportError:
    _audioop = None

ROOT = Path(__file__).resolve().parent
FRAME_BYTES = 320
_PCM160 = C.c_int16 * 160


def validate_aec(value):
    if not isinstance(value, dict) or type(value.get('active', False)) is not bool:
        raise ValueError('test_audio.aec.active phải là true hoặc false')
    result = dict(value)
    result.setdefault('active', False)
    level = result.setdefault('noise_suppression', 'off')
    if not isinstance(level, str) or level not in ('off', 'low', 'moderate', 'high', 'very_high'):
        raise ValueError('test_audio.aec.noise_suppression phải là off, low, moderate, high hoặc very_high')
    for name, default, low, high in (('capture_delay_ms', 0, -100, 500),
                                   ('playback_latency_ms', 100, 20, 200),
                                   ('render_clock_ppm', 0, -3000, 3000)):
        item = result.setdefault(name, default)
        if type(item) is not int or not low <= item <= high:
            unit = 'ppm' if name == 'render_clock_ppm' else 'ms'
            raise ValueError('test_audio.aec.' + name + f' phải từ {low} đến {high} {unit}')
    return result


class ReferenceClock:
    """Match render reference to capture clock without changing the speaker PCM."""
    def __init__(self, ppm=0):
        if type(ppm) is not int or not -3000 <= ppm <= 3000:
            raise ValueError('render_clock_ppm phải từ -3000 đến 3000')
        self.ppm = ppm
        self.output_rate = 1_000_000 + ppm
        self.pending = array.array('h')
        self.phase = 0
        self.rate_state = None
        self.backend = 'audioop' if _audioop is not None else 'python'

    def feed(self, pcm):
        if len(pcm) % 2:
            raise ValueError('PCM phải là S16_LE')
        if not self.ppm:
            return pcm
        if _audioop is not None:
            # Same streaming linear interpolation as the Python loop below,
            # using an exact integer ppm ratio. Preserve state across packets.
            # This changes only AEC reference PCM, never speaker playback.
            output, self.rate_state = _audioop.ratecv(
                pcm, 2, 1, 1000000, 1000000 + self.ppm, self.rate_state)
            return output
        self.pending.extend(array.array('h', pcm))
        output = array.array('h')
        # Exact rational phase keeps rounding independent of USB packet sizes.
        rate = self.output_rate
        last = len(self.pending) - 1
        phase = self.phase
        while phase <= last * rate:
            index, remainder = divmod(phase, rate)
            sample = self.pending[index]
            if remainder:
                delta = self.pending[index + 1] - sample
                sample += (delta * remainder + rate // 2) // rate
            output.append(sample)
            phase += 1_000_000
        consumed = min(phase // rate, max(0, last))
        if consumed:
            del self.pending[:consumed]
        self.phase = phase - consumed * rate
        return output.tobytes()


class AEC3:
    def __init__(self, noise_suppression='off', library='/home/pi/VBot_AEC3/libvbot_aec3.so', output='normal'):
        levels = {'off': 0, 'low': 1, 'moderate': 2, 'high': 3, 'very_high': 4}
        if not isinstance(noise_suppression, str) or noise_suppression not in levels:
            raise ValueError('Mức giảm nhiễu không hợp lệ')
        self.noise_suppression = noise_suppression
        self.lock = threading.Lock()
        self.handle = None
        self.render_pending = bytearray()
        self.capture_pending = bytearray()
        self.normal_output = b''
        self.capture_blocks = self.render_blocks = 0
        self.capture_max_ms = 0.0
        self.capture_times_ms = deque(maxlen=512)
        self.capture_over_budget = 0
        if output not in ('normal', 'linear'):
            raise ValueError('AEC output must be normal or linear')
        self.output = output
        try:
            self.lib = C.CDLL(str(library))
        except OSError as error:
            raise RuntimeError('Không nạp được AEC3 tại ' + str(library) + '. Kiểm tra thư viện và phụ thuộc: ' + str(error)) from error
        self.backend = 'WebRTC Audio Processing 1.3 (AEC3)'
        version = getattr(self.lib, 'vbot_apm_version', None)
        if version is not None:
            version.argtypes, version.restype = [], C.c_char_p
            value = version()
            if value:
                self.backend = 'WebRTC Audio Processing ' + value.decode('ascii') + ' (AEC3)'
        pcm = C.POINTER(C.c_int16)
        for name, args, result in (
            ('vbot_aec_abi', [], C.c_int),
            ('vbot_aec_create', [], C.c_void_p),
            ('vbot_aec_render', [C.c_void_p, pcm], C.c_int),
            ('vbot_aec_capture', [C.c_void_p, pcm, pcm, C.c_int], C.c_int),
            ('vbot_aec_destroy', [C.c_void_p], None)):
            function = getattr(self.lib, name)
            function.argtypes, function.restype = args, result
        if self.lib.vbot_aec_abi() != 1:
            raise RuntimeError('ABI AEC3 không đúng; build lại /home/pi/VBot_AEC3/libvbot_aec3.so từ vbot_aec3.cpp mới')
        self._rs_lib = None
        self._rs_handle = None
        rs_lib = _load_rust_aec3()
        if rs_lib is not None:
            rs_h = rs_lib.vbot_aec3_rs_create(
                str(library).encode('utf-8'),
                levels[noise_suppression],
                1 if output == 'linear' else 0,
            )
            if rs_h:
                self._rs_lib = rs_lib
                self._rs_handle = rs_h
                self.handle = rs_h
                return
        self.handle = self.lib.vbot_aec_create()
        if not self.handle:
            raise RuntimeError('WebRTC không khởi tạo được AEC3')
        if output == 'linear':
            try:
                self.linear = self.lib.vbot_aec_get_linear
                self.linear.argtypes = [C.c_void_p, pcm]
                self.linear.restype = C.c_int
            except AttributeError:
                self.close()
                raise RuntimeError('Linear output requires the separate music diagnostic library')
        if noise_suppression != 'off':
            try:
                setter = self.lib.vbot_aec_set_noise_suppression
                setter.argtypes = [C.c_void_p, C.c_int]
                setter.restype = C.c_int
                if setter(self.handle, levels[noise_suppression]):
                    raise RuntimeError('WebRTC không bật được giảm nhiễu')
            except AttributeError as error:
                self.close()
                raise RuntimeError('Thư viện AEC3 cũ chưa hỗ trợ giảm nhiễu; build lại libvbot_aec3.so từ vbot_aec3.cpp mới') from error
            except Exception:
                self.close()
                raise

    def feed_render(self, pcm):
        if len(pcm) % 2:
            raise ValueError('PCM phải là S16_LE')
        with self.lock:
            if not self.handle:
                raise RuntimeError('AEC3 đã đóng')
            if getattr(self, '_rs_handle', None):
                n_samples = len(pcm) // 2
                if n_samples > 0:
                    in_buf = getattr(self, '_rs_render_buf', None)
                    if in_buf is None or len(in_buf) < n_samples:
                        in_buf = (C.c_int16 * max(n_samples, 1024))()
                        self._rs_render_buf = in_buf
                    C.memmove(in_buf, pcm, n_samples * 2)
                    rc = self._rs_lib.vbot_aec3_rs_feed_render(
                        self._rs_handle,
                        in_buf,
                        n_samples,
                    )
                    if rc != 0:
                        raise RuntimeError('AEC3 lỗi xử lý tín hiệu phát')
                    self.render_blocks += n_samples // 160
                return
            self.render_pending.extend(pcm)
            offset = 0
            pending_len = len(self.render_pending)
            try:
                while pending_len - offset >= FRAME_BYTES:
                    frame = _PCM160.from_buffer_copy(self.render_pending[offset:offset + FRAME_BYTES])
                    offset += FRAME_BYTES
                    if self.lib.vbot_aec_render(self.handle, frame):
                        raise RuntimeError('AEC3 lỗi xử lý tín hiệu phát')
                    self.render_blocks += 1
            finally:
                if offset:
                    del self.render_pending[:offset]

    def process_capture(self, pcm, delay_ms):
        if len(pcm) % 2:
            raise ValueError('PCM phải là S16_LE')
        output = bytearray()
        want_linear = (self.output == 'linear')
        normal_output = bytearray() if want_linear else None
        clamped_delay = max(0, min(500, int(delay_ms)))
        with self.lock:
            if not self.handle:
                raise RuntimeError('AEC3 đã đóng')
            if getattr(self, '_rs_handle', None):
                n_samples = len(pcm) // 2
                cap_samples = n_samples + 160
                in_buf = getattr(self, '_rs_cap_in_buf', None)
                if in_buf is None or len(in_buf) < max(n_samples, 1):
                    in_buf = (C.c_int16 * max(n_samples, 1024))()
                    self._rs_cap_in_buf = in_buf
                primary_buf = getattr(self, '_rs_primary_buf', None)
                if primary_buf is None or len(primary_buf) < cap_samples:
                    primary_buf = (C.c_int16 * max(cap_samples, 1024))()
                    self._rs_primary_buf = primary_buf
                normal_buf = None
                if want_linear:
                    normal_buf = getattr(self, '_rs_normal_buf', None)
                    if normal_buf is None or len(normal_buf) < cap_samples:
                        normal_buf = (C.c_int16 * max(cap_samples, 1024))()
                        self._rs_normal_buf = normal_buf
                if n_samples > 0:
                    C.memmove(in_buf, pcm, n_samples * 2)
                written = self._rs_lib.vbot_aec3_rs_process_capture(
                    self._rs_handle,
                    in_buf if n_samples > 0 else None,
                    n_samples,
                    clamped_delay,
                    primary_buf,
                    normal_buf,
                    cap_samples,
                )
                if written < 0:
                    raise RuntimeError(f'AEC3 lỗi xử lý microphone: {written}')
                self.capture_blocks += written // 160
                result = C.string_at(primary_buf, written * 2) if written > 0 else b''
                self.normal_output = (C.string_at(normal_buf, written * 2) if written > 0 else b'') if normal_buf is not None else result
                return result
            self.capture_pending.extend(pcm)
            cleaned = _PCM160()
            offset = 0
            pending_len = len(self.capture_pending)
            try:
                while pending_len - offset >= FRAME_BYTES:
                    frame = _PCM160.from_buffer_copy(self.capture_pending[offset:offset + FRAME_BYTES])
                    offset += FRAME_BYTES
                    start = time.perf_counter()
                    rc = self.lib.vbot_aec_capture(self.handle, frame, cleaned, clamped_delay)
                    if rc:
                        raise RuntimeError(f'AEC3 lỗi xử lý microphone: {rc}')
                    if want_linear:
                        normal_output.extend(cleaned)
                        rc = self.linear(self.handle, cleaned)
                        if rc:
                            raise RuntimeError(f'AEC3 linear output failed: {rc}')
                    elapsed_ms = (time.perf_counter() - start) * 1000
                    self.capture_max_ms = max(self.capture_max_ms, elapsed_ms)
                    self.capture_times_ms.append(elapsed_ms)
                    if elapsed_ms > 10:
                        self.capture_over_budget += 1
                    output.extend(cleaned)
                    self.capture_blocks += 1
            finally:
                if offset:
                    del self.capture_pending[:offset]
            result = bytes(output)
            self.normal_output = bytes(normal_output) if want_linear else result
            return result

    def snapshot(self):
        with self.lock:
            times = sorted(self.capture_times_ms)
            return dict(backend=self.backend, capture_blocks=self.capture_blocks,
                        render_blocks=self.render_blocks, capture_max_ms=round(self.capture_max_ms, 3),
                        capture_recent_mean_ms=round(statistics.mean(times), 3) if times else 0,
                        capture_recent_p95_ms=round(times[math.ceil(len(times)*.95)-1], 3) if times else 0,
                        capture_over_10ms=self.capture_over_budget,
                        noise_suppression=self.noise_suppression, output=self.output)

    def close(self):
        with self.lock:
            if getattr(self, '_rs_handle', None):
                h = self._rs_handle
                self._rs_handle = None
                self.handle = None
                self._rs_lib.vbot_aec3_rs_destroy(h)
            elif self.handle:
                self.lib.vbot_aec_destroy(self.handle)
                self.handle = None


class DualAEC3:
    """Dual-Channel WebRTC AEC3 backed by Rust ABI v9 (`vbot_dual_aec3_rs_*`).

    Runs independent AEC3 filters on Left and Right mic channels sharing 1 speaker render stream,
    then runs 2-mic Beamforming + Coherence Post-Filter AFTER echo cancellation so dynamic
    steering never disturbs AEC3 convergence.
    """

    def __init__(
        self,
        noise_suppression='off',
        library='/home/pi/VBot_AEC3/libvbot_aec3.so',
        output='normal',
        dual_mode=1,
        mic_distance_mm=58.0,
        post_filter=1,
    ):
        levels = {'off': 0, 'low': 1, 'moderate': 2, 'high': 3, 'very_high': 4}
        if noise_suppression not in levels:
            raise ValueError('Mức giảm nhiễu không hợp lệ')
        if output not in ('normal', 'linear'):
            raise ValueError('AEC output must be normal or linear')
        rs_lib = _load_rust_aec3()
        if rs_lib is None or not hasattr(rs_lib, 'vbot_dual_aec3_rs_create'):
            raise RuntimeError('libvbot_aec3_rs ABI v9 DualAEC3 unavailable')
        rs_h = rs_lib.vbot_dual_aec3_rs_create(
            str(library).encode('utf-8'),
            levels[noise_suppression],
            1 if output == 'linear' else 0,
            int(dual_mode),
            float(mic_distance_mm),
            int(post_filter),
        )
        if not rs_h:
            raise RuntimeError('Không khởi tạo được DualAEC3 Rust')
        self._rs_lib = rs_lib
        self._rs_handle = rs_h
        self.handle = rs_h
        self.lock = threading.Lock()
        self.noise_suppression = noise_suppression
        self.output = output
        self.backend = 'WebRTC 2.1 Dual-Channel AEC3 + Post-Beamforming (Rust ABI v9)'
        self.render_blocks = 0
        self.capture_blocks = 0
        self.normal_output = b''

    def feed_render(self, pcm):
        if len(pcm) % 2:
            raise ValueError('PCM phải là S16_LE')
        with self.lock:
            if not self._rs_handle:
                raise RuntimeError('DualAEC3 đã đóng')
            n_samples = len(pcm) // 2
            if n_samples > 0:
                in_buf = getattr(self, '_rs_render_buf', None)
                if in_buf is None or len(in_buf) < n_samples:
                    in_buf = (C.c_int16 * max(n_samples, 1024))()
                    self._rs_render_buf = in_buf
                C.memmove(in_buf, pcm, n_samples * 2)
                rc = self._rs_lib.vbot_dual_aec3_rs_feed_render(self._rs_handle, in_buf, n_samples)
                if rc != 0:
                    raise RuntimeError(f'DualAEC3 lỗi render: {rc}')
                self.render_blocks += n_samples // 160

    def process_capture_stereo(self, pcm_l, pcm_r, delay_ms):
        if len(pcm_l) % 2 or len(pcm_r) % 2:
            raise ValueError('PCM phải là S16_LE')
        n_samples = min(len(pcm_l), len(pcm_r)) // 2
        clamped_delay = max(0, min(500, int(delay_ms)))
        with self.lock:
            if not self._rs_handle:
                raise RuntimeError('DualAEC3 đã đóng')
            cap_samples = n_samples + 160
            buf_l = getattr(self, '_rs_cap_l_buf', None)
            if buf_l is None or len(buf_l) < max(n_samples, 1):
                buf_l = (C.c_int16 * max(n_samples, 1024))()
                self._rs_cap_l_buf = buf_l
            buf_r = getattr(self, '_rs_cap_r_buf', None)
            if buf_r is None or len(buf_r) < max(n_samples, 1):
                buf_r = (C.c_int16 * max(n_samples, 1024))()
                self._rs_cap_r_buf = buf_r
            out_buf = getattr(self, '_rs_out_buf', None)
            if out_buf is None or len(out_buf) < cap_samples:
                out_buf = (C.c_int16 * max(cap_samples, 1024))()
                self._rs_out_buf = out_buf
            if n_samples > 0:
                C.memmove(buf_l, pcm_l, n_samples * 2)
                C.memmove(buf_r, pcm_r, n_samples * 2)
            written = self._rs_lib.vbot_dual_aec3_rs_process_capture(
                self._rs_handle,
                buf_l if n_samples > 0 else None,
                buf_r if n_samples > 0 else None,
                n_samples,
                clamped_delay,
                out_buf,
                cap_samples,
            )
            if written < 0:
                raise RuntimeError(f'DualAEC3 lỗi capture: {written}')
            self.capture_blocks += written // 160
            res = C.string_at(out_buf, written * 2) if written > 0 else b''
            self.normal_output = res
            return res

    def snapshot(self):
        with self.lock:
            return dict(
                backend=self.backend,
                capture_blocks=self.capture_blocks,
                render_blocks=self.render_blocks,
                noise_suppression=self.noise_suppression,
                output=self.output,
            )

    def close(self):
        with self.lock:
            h = self._rs_handle
            self._rs_handle = None
            self.handle = None
            if h:
                self._rs_lib.vbot_dual_aec3_rs_destroy(h)


def benchmark():
    """Real native synthetic echo test, not a hardware/acoustic guarantee."""
    rng = random.Random(1234)
    processor = AEC3()
    echo_history = [0] * 800  # 50 ms echo delay
    raw_energy = clean_energy = 0
    elapsed = []
    try:
        for block in range(1500):
            far = [rng.randint(-8000, 8000) for _ in range(160)]
            echo_history.extend(far)
            near = [round(.5 * echo_history.pop(0)) for _ in range(160)]
            source = bytes((C.c_int16 * 160)(*far))
            mic = bytes((C.c_int16 * 160)(*near))
            start = time.perf_counter()
            processor.feed_render(source)
            cleaned = processor.process_capture(mic, 50)
            elapsed.append((time.perf_counter() - start) * 1000)
            if block >= 1000:
                output = (C.c_int16 * 160).from_buffer_copy(cleaned)
                raw_energy += sum(x*x for x in near)
                clean_energy += sum(x*x for x in output)
        reduction = 10 * math.log10((raw_energy + 1) / (clean_energy + 1))
        ordered = sorted(elapsed)
        report = dict(backend=processor.backend, synthetic_echo_reduction_db=round(reduction, 2),
                      frame_budget_ms=10, mean_ms=round(statistics.mean(elapsed), 3),
                      p95_ms=round(ordered[int(len(ordered)*.95)], 3), max_ms=round(max(elapsed), 3))
        if reduction < 10 or report['p95_ms'] >= 10:
            raise RuntimeError('AEC3 chưa đạt kiểm tra khử vọng/tốc độ: ' + str(report))
        # A muted output could "pass" an echo-only test. Check local speech alone too.
        processor.close()
        processor = AEC3()
        local_energy = preserved_energy = 0
        for block in range(300):
            local = [round(3000 * math.sin(2*math.pi*350*(block*160+i)/16000)) for i in range(160)]
            processor.feed_render(b'\0' * FRAME_BYTES)
            output = (C.c_int16 * 160).from_buffer_copy(
                processor.process_capture(bytes((C.c_int16 * 160)(*local)), 0))
            if block >= 100:
                local_energy += sum(x*x for x in local)
                preserved_energy += sum(x*x for x in output)
        preserved_db = 10 * math.log10((preserved_energy+1)/(local_energy+1))
        report['local_voice_gain_db'] = round(preserved_db, 2)
        if preserved_db < -6:
            raise RuntimeError('AEC3 làm mất tín hiệu nói gần: ' + str(report))
        return report
    finally:
        processor.close()
