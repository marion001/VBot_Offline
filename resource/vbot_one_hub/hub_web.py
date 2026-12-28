"""Local WebUI adapter. Only the Rust process owns the Hub CDC device."""
import fcntl
import json
import os
import socketserver
import sys
import threading
import time
from http.server import BaseHTTPRequestHandler
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
sys.path.insert(0, str(ROOT))
import Lib_VBot_RP2040 as hub

hub._standalone = True
runtime = Path(hub._service_dir)
cache = {}
lock = threading.RLock()


def online():
    with (runtime/'runtime.lock').open('r') as f:
        try:
            fcntl.flock(f, fcntl.LOCK_SH | fcntl.LOCK_NB)
            return False
        except BlockingIOError:
            return True


def sample(levels):
    with lock:
        now = time.monotonic()
        if levels in cache and now < cache[levels][0]:
            return cache[levels][1]
        board = hub.shared()
        for _ in range(64):
            ev = board.event(0)
            if not ev:
                break
            if ev.get('event') == 'button':
                hub._track_button(ev)
                hub._latest_button = ev.copy()
        data = hub.control(dict(action='status', preview=True, levels=levels))
        cache[levels] = (now + .85, data)
        return data


def install_with_service(payload):
    """Only pause our own user unit, after checking the signed image and board."""
    import subprocess
    meta, image = hub.verified_release(payload.get("tag", "local"))
    serial = payload.get("serial")
    if not serial or meta["sha256"] != payload.get("sha256"):
        raise ValueError("Hãy kiểm tra lại firmware và USB.")
    board = hub.shared()
    if board.get_device_info().get("serial_number") != serial:
        raise ValueError("Bo đã thay đổi. Hãy kiểm tra lại USB.")
    env = dict(os.environ, XDG_RUNTIME_DIR="/run/user/%d" % os.getuid())
    def unit(op):
        return subprocess.run(["systemctl","--user",op,"VBot_Offline.service"],
                              env=env, capture_output=True, timeout=18, check=True)
    paused = False
    result = None
    try:
        status = board.get_status()
        if status.get("disk_pending"):
            raise RuntimeError("Chờ ghi xong cấu hình Hub trước khi nạp.")
        if status.get("recording") or status.get("playing"):
            if online():
                try:
                    unit("is-active")
                except subprocess.SubprocessError as exc:
                    raise RuntimeError("Hãy dừng phiên VBot chạy thủ công trước khi nạp.") from exc
                paused = True
                unit("stop")
        for _ in range(20):
            if not any(status.get(k) for k in ("recording","playing","ir_busy")):
                break
            time.sleep(.25)
            status = board.get_status()
        result = hub.install_release(board,meta,image,serial)
        return result
    finally:
        if paused:
            try:
                unit("start")
                if result is not None:
                    result["service_restarted"] = True
            except (OSError,subprocess.SubprocessError) as exc:
                if result is None:
                    raise RuntimeError("Nạp chưa hoàn tất và cần khởi động lại VBot thủ công.") from exc
                result["service_restarted"] = False


class Handler(BaseHTTPRequestHandler):
    def setup(self):
        super().setup()
        self.connection.settimeout(10)

    def log_message(self, *args):
        pass

    def do_POST(self):
        try:
            length = int(self.headers.get('Content-Length', 0))
            if self.path != '/one-hub' or not 0 < length <= 16384:
                raise ValueError('Invalid Hub request')
            payload = json.loads(self.rfile.read(length))
            action = payload['action']
            if action == 'watch':
                self.watch(payload.get('levels') is True)
                return
            if action == 'status' and payload.get('preview') is True:
                data = sample(payload.get('levels') is True)
            else:
                with lock:
                    cache.clear()
                    if action == "install_release" and payload.get("pause_vbot") is True:
                        data = install_with_service(payload)
                    else:
                        data = hub.control(payload)
            response = dict(success=True, data=data)
        except (BrokenPipeError, ConnectionResetError):
            return
        except Exception as exc:
            response = dict(success=False, message=str(exc))
        self.send_response(200 if response['success'] else 409)
        self.send_header('Content-Type', 'application/json')
        self.end_headers()
        self.wfile.write(json.dumps(response).encode())

    def watch(self, levels):
        self.send_response(200)
        self.send_header('Content-Type', 'text/event-stream')
        self.send_header('Cache-Control', 'no-store')
        self.end_headers()
        initial = online()
        end = time.monotonic() + 42
        while time.monotonic() < end and online() == initial:
            try:
                result = dict(success=True, data=sample(levels))
            except Exception as exc:
                result = dict(success=False, message=str(exc))
            self.wfile.write(('data: ' + json.dumps(result) + '\n\n').encode())
            time.sleep(1)


class Server(socketserver.ThreadingUnixStreamServer):
    daemon_threads = True
    request_queue_size = 12
    next_directory_check = 0.0

    def service_actions(self):
        # A fresh clone can replace the directory while the old process still
        # holds its inode. Let systemd reload the adapter and its native modules.
        now = time.monotonic()
        if now < self.next_directory_check:
            return
        self.next_directory_check = now + 5
        try:
            if os.path.samefile('.', ROOT) or not (ROOT / 'Config.json').is_file():
                return
            if not (ROOT / 'resource/vbot_one_hub/hub_web.py').is_file():
                return
        except OSError:
            return
        raise SystemExit('VBot directory replaced; reloading Hub WebUI adapter')


if __name__ == '__main__':
    os.chdir(ROOT)
    os.umask(0o007)
    path = runtime/'control.sock'
    path.unlink(missing_ok=True)
    lease = runtime/'runtime.lock'
    lease.touch(exist_ok=True)
    # The assistant may have created the lease first during boot.
    os.chown(lease, -1, os.getegid())
    lease.chmod(0o640)
    with Server(str(path), Handler) as server:
        path.chmod(0o660)
        server.serve_forever()
