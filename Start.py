'''
Code By: Vũ Tuyển
GitHub VBot: https://github.com/marion001/VBot_Offline.git
Facebook Group: https://www.facebook.com/groups/1148385343358824
Facebook: https://www.facebook.com/TWFyaW9uMDAx
Mail: VBot.Assistant@gmail.com
'''

import errno
import os
import signal
import subprocess
import sys

os.environ.setdefault("LIBASOUND_THREAD_SAFE", "1")
import threading
import time
import traceback
from concurrent.futures import ThreadPoolExecutor
from datetime import datetime
from pathlib import Path

# Backport CPython 3.10+ fix (bpo-39784) cho Python 3.9 trên Raspbian Bullseye:
# tránh ValueError("Invalid file descriptor: -1") trong BaseSelectorEventLoop.__del__
# khi _ssock bị GC đóng trước vòng lặp sự kiện lúc shutdown.
if sys.version_info < (3, 10):
    try:
        from asyncio.selector_events import BaseSelectorEventLoop as _VBotSelectorLoop
        if not getattr(_VBotSelectorLoop, "_vbot_safe_self_pipe_patched", False):
            def _vbot_safe_close_self_pipe(self):
                ssock = getattr(self, "_ssock", None)
                if ssock is not None:
                    try:
                        fd = ssock.fileno()
                        if fd >= 0:
                            self._remove_reader(fd)
                    except (ValueError, OSError):
                        pass
                    try:
                        ssock.close()
                    except OSError:
                        pass
                    self._ssock = None
                csock = getattr(self, "_csock", None)
                if csock is not None:
                    try:
                        csock.close()
                    except OSError:
                        pass
                    self._csock = None
                if getattr(self, "_internal_fds", 0) > 0:
                    self._internal_fds -= 1
            _VBotSelectorLoop._close_self_pipe = _vbot_safe_close_self_pipe
            _VBotSelectorLoop._vbot_safe_self_pipe_patched = True
    except Exception:
        pass

# asyncio.to_thread() lazily imports ThreadPoolExecutor on first use.  VBot
# starts several background components concurrently, so preload it completely
# on the main thread before importing VBot to avoid a partially initialized
# concurrent.futures.thread module during startup.
_THREAD_POOL_EXECUTOR_CLASS = ThreadPoolExecutor

VBOT_PATH = Path(__file__).resolve().parent


class _ResilientConsole:
    """Keep a disconnected journal or terminal from aborting voice processing."""

    def __init__(self, stream):
        self._stream = stream
        self._disconnected = False

    def __getattr__(self, name):
        return getattr(self._stream, name)

    def _disconnect(self, error):
        windows_pipe = False
        if os.name == "nt" and error.errno == errno.EINVAL:
            import stat
            windows_pipe = stat.S_ISFIFO(os.fstat(self._stream.fileno()).st_mode)
        if not windows_pipe and not isinstance(error, BrokenPipeError) and error.errno not in (
            errno.EPIPE, errno.ECONNRESET, errno.ENOTCONN, errno.EIO
        ):
            raise error
        self._disconnected = True

    def write(self, text):
        if not self._disconnected:
            try:
                return self._stream.write(text)
            except OSError as error:
                self._disconnect(error)
        # syslog uses a separate socket, independent of stdout/stderr.
        if text.strip() and os.environ.get("JOURNAL_STREAM"):
            try:
                import syslog
                syslog.syslog(syslog.LOG_INFO, text.rstrip()[:4096])
            except (ImportError, OSError, ValueError, RuntimeError):
                pass
        return len(text)

    def flush(self):
        if not self._disconnected:
            try:
                self._stream.flush()
            except OSError as error:
                self._disconnect(error)

def _append_startup_error(text):
    log_file = VBOT_PATH / "resource" / "log" / "Vbot_error.log"
    log_file.parent.mkdir(parents=True, exist_ok=True)
    payload = text.encode("utf-8", errors="replace")
    if len(payload) > 65536:
        payload = b"[truncated]\n" + payload[-65500:].decode("utf-8", "ignore").encode("utf-8")
    with log_file.open("ab") as handle:
        if os.fstat(handle.fileno()).st_size + len(payload) > 262144:
            handle.truncate(0)
        handle.write(payload)


def _write_startup_log(message: str, *, error: bool = False, context: str = 'Start MQTT') -> None:
    text = str(message)
    timestamp = datetime.now().strftime("%H:%M:%S %d-%m-%Y")
    rendered = "\n".join(f"[{timestamp}] - {line}" for line in (text.splitlines() or [""]))
    try:
        print(rendered)
    except UnicodeEncodeError:
        encoding = getattr(sys.stdout, "encoding", None) or "utf-8"
        safe_text = rendered.encode(encoding, errors="replace").decode(encoding, errors="replace")
        print(safe_text)
    if not error:
        return
    try:
        _append_startup_error(f"[{timestamp}] [{context}] {text}\n")
    except Exception as log_error:
        print(f"[{timestamp}] - [{context}] Không thể ghi file log: {log_error}", file=sys.stderr)


def main() -> int:
    try:
        if (os.name == 'posix' and Path('/etc/armbian-release').is_file()
                and Path('/os_image_created.txt').is_file()
                and not (VBOT_PATH / '.vbot-managed-permissions').is_file()):
            # Recover before prepare_startup can enter the legacy chmod path.
            subprocess.run(['bash', str(VBOT_PATH / 'resource/VBot_Permissions.sh'), '--recover'],
                           check=True, timeout=90)
        try:
            sync_start = time.perf_counter()
            from Sync_System_Services import prepare_startup
            prepare_startup(VBOT_PATH)
        except Exception as error:
            _write_startup_log(f'[System Sync] {error}', error=True, context='Start System Sync')
        try:
            import importlib.util
            spec = importlib.util.spec_from_file_location('_vbot_runtime_health', VBOT_PATH / 'resource/tools/runtime_health.py')
            health = importlib.util.module_from_spec(spec)
            spec.loader.exec_module(health)
            sys.modules[spec.name] = health
            profile, startup = health.profile, health.startup
            startup['system_sync'] = round((time.perf_counter()-sync_start)*1000, 2)
        except (ImportError, OSError, SyntaxError):
            from contextlib import nullcontext as profile
        with profile(VBOT_PATH):
            import VBot
        shutdown_started = False

        def force_exit_if_threads_keep_process_alive(delay_sec=10.0, msg=None):
            # Cleanup đã dừng dịch vụ đồng bộ. Một số worker nền bên thứ ba có
            # thể vẫn giữ interpreter; chỉ ép thoát nếu chúng chưa tự kết thúc.
            time.sleep(delay_sec)
            _write_startup_log(
                msg or "[Shutdown] Cleanup đã xong; buộc kết thúc tiến trình còn bị giữ bởi luồng nền."
            )
            try:
                sys.stdout.flush()
                sys.stderr.flush()
            finally:
                os._exit(0)

        def arm_shutdown_guard(delay_sec=10.0, msg=None):
            threading.Thread(
                target=force_exit_if_threads_keep_process_alive,
                args=(delay_sec, msg),
                daemon=True,
                name="vbot-shutdown-guard",
            ).start()

        def handle_shutdown_signal(signum, _frame):
            nonlocal shutdown_started
            if shutdown_started:
                return
            shutdown_started = True
            signal_name = signal.Signals(signum).name
            _write_startup_log(f"Nhận {signal_name}, đang dọn dẹp trước khi dừng VBot...")
            # Failsafe 10s phòng trường hợp cleanup bị treo vô hạn ở driver/luồng nền.
            arm_shutdown_guard(
                10.0,
                "[Shutdown] Quá thời gian chờ cleanup (10s); buộc kết thúc tiến trình còn bị giữ bởi luồng nền.",
            )
            request_shutdown = getattr(VBot, "request_shutdown_from_signal", None)
            if callable(request_shutdown) and request_shutdown():
                return
            VBot.cleanup()
            raise SystemExit(0)

        signal.signal(signal.SIGTERM, handle_shutdown_signal)
        signal.signal(signal.SIGINT, handle_shutdown_signal)
        VBot.main()
        if shutdown_started:
            # Cleanup đã hoàn tất thật sự; cho luồng non-daemon tối đa 1.5s tự thoát rồi kết thúc gọn.
            arm_shutdown_guard(1.5)
        return 0
    except KeyboardInterrupt:
        return 0
    except Exception as e:
        traceback_text = traceback.format_exc()
        msg_error = f"[Start] Lỗi khi khởi động VBot: {e}\n{traceback_text}"
        try:
            _append_startup_error(f"\n[{datetime.now().strftime('%H:%M:%S %d-%m-%Y')}]\n {msg_error}\n")
        except Exception as log_error:
            print(f"[Start] Không thể ghi file log: {log_error}", file=sys.stderr)
        try:
            # Importing Lib again after a failed initialization can restart workers.
            loaded_lib = sys.modules.get("Lib")
            if loaded_lib is None:
                print(f"[Start] Lỗi khi khởi động VBot: {e}", file=sys.stderr)
            else:
                loaded_lib.show_log(f"[Start] Lỗi khi khởi động VBot: {e}", color=loaded_lib.Color.RED)
        except Exception:
            print(f"[Start] Lỗi khi khởi động VBot: {e}", file=sys.stderr)
        print(traceback_text, file=sys.stderr, end="")
        return 1

if __name__ == "__main__":
    if sys.stdout is not None:
        sys.stdout = _ResilientConsole(sys.stdout)
    if sys.stderr is not None:
        sys.stderr = _ResilientConsole(sys.stderr)
    sys.exit(main())
