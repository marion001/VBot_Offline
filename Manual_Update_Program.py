#!/usr/bin/env python3
'''
Code By: Vũ Tuyển
GitHub VBot: https://github.com/marion001/VBot_Offline.git
Facebook Group: https://www.facebook.com/groups/1148385343358824
Facebook: https://www.facebook.com/TWFyaW9uMDAx
Mail: VBot.Assistant@gmail.com
'''

"""Cập nhật thủ công chương trình VBot khi WebUI không sử dụng được."""

#Cập nhật $:> python3 Manual_Update_Program.py

import argparse
import contextlib
import datetime as dt
import hashlib
import json
import os
from pathlib import Path, PurePosixPath
import platform
import re
import shutil
import stat
import struct
import subprocess
import sys
import sysconfig
import tarfile
import tempfile
import time
import urllib.request
import urllib.error
import http.client
import zipfile

from Update_Backup import create_full_backup
from Update_Paths import relative_target, rollback_plan

try:
    import fcntl
except ImportError:
    fcntl = None

ROOT = Path(__file__).resolve().parent
ERROR_LOG = ROOT / "resource/log/Vbot_error.log"
MARKER = ROOT / ".program_upgrade_in_progress"
UPGRADE_LOCK = ROOT / ".vbot_upgrade.lock"
UPDATE_RESULT = ROOT / ".vbot_update_result.json"
START_SOUND = ROOT / "resource/sound/default/update_the_vbot_program.mp3"
SUCCESS_SOUND = ROOT / "resource/sound/default/updated_the_program_successfully.mp3"
ERROR_SOUND = ROOT / "resource/sound/default/vbot_program_update_failed.mp3"
CORE_UPDATE_JSON = {
    "Version.json",
    "resource/lang_keywords/vi-VN.json",
    "resource/SYS_CMD.json",
    "resource/VietNam_Localtion.json",
    "resource/API_VBot_OFFLINE.postman_collection.json",
    "resource/ai_engine/ai_skills_descriptions.json",
}

for _stream in (sys.stdout, sys.stderr):
    try:
        _stream.reconfigure(encoding="utf-8", errors="replace")
    except (AttributeError, OSError):
        pass

def log(message, error=False):
    level = "ERROR" if error else "INFO"
    line = f"[{dt.datetime.now():%H:%M:%S %d-%m-%Y}] [MANUAL PROGRAM {level}] {message}"
    print(line)
    if error:
        ERROR_LOG.parent.mkdir(parents=True, exist_ok=True)
        with ERROR_LOG.open("a", encoding="utf-8") as handle:
            handle.write(line + "\n")

def log_result(message, error=False):
    """Persist the final outcome; ordinary progress remains console-only."""
    level = "ERROR" if error else "INFO"
    line = f"[{dt.datetime.now():%H:%M:%S %d-%m-%Y}] [MANUAL PROGRAM {level}] {message}"
    print(line)
    ERROR_LOG.parent.mkdir(parents=True, exist_ok=True)
    with ERROR_LOG.open("a", encoding="utf-8") as handle:
        handle.write(line + "\n")

def play_result_sound(path):
    path = Path(path)
    if not path.is_file():
        log_result(f"Không tìm thấy âm báo kết quả: {path}", error=True)
        return False
    candidates = (
        ("mpg123", ["mpg123", "-q", str(path)]),
        ("cvlc", ["cvlc", "--play-and-exit", "--quiet", str(path)]),
        ("ffplay", ["ffplay", "-nodisp", "-autoexit", "-loglevel", "quiet", str(path)]),
    )
    for executable, command in candidates:
        if not shutil.which(executable):
            continue
        try:
            result = subprocess.run(command, check=False, timeout=60)
            if result.returncode == 0:
                return True
        except (OSError, subprocess.SubprocessError) as error:
            log(f"Trình phát {executable} không phát được âm báo: {error}", error=True)
    log_result("Không thể phát âm báo kết quả bằng mpg123, cvlc hoặc ffplay", error=True)
    return False

def finish_without_update_manager(result, restart_required, service_name="VBot_Offline.service"):
    """Fallback for SSH/manual runs when no active VBot watcher accepts the result."""
    service_stopped = bool(result.get("service_stopped_for_update"))
    if not service_stopped:
        deadline = time.monotonic() + 10
        while UPDATE_RESULT.exists() and time.monotonic() < deadline:
            time.sleep(0.25)
        if not UPDATE_RESULT.exists():
            log("Update Manager đã nhận kết quả và sẽ restart service sau âm báo")
            return
    # Tránh service mới đọc lại cùng kết quả và restart lần thứ hai.
    UPDATE_RESULT.unlink(missing_ok=True)
    status = result.get("status")
    message = str(result.get("message") or "Không có nội dung kết quả cập nhật")
    log_result(f"[Update] {message}", error=status != "success")
    sound_enabled = bool(result.get("sound_notification", True))
    played = True
    if sound_enabled:
        played = play_result_sound(SUCCESS_SOUND if status == "success" else ERROR_SOUND)
        if not played:
            log_result("Không thể phát hết âm báo kết quả; vẫn khôi phục service để tránh VBot bị dừng", error=True)
    else:
        log_result("Đã tắt thông báo âm thanh kết quả cập nhật")
    if not restart_required:
        log_result("Đã hoàn tất cập nhật; giữ service ở trạng thái dừng theo cấu hình không tự restart")
        return
    log_result(f"[Update] Đã hoàn tất bước âm báo, tiến hành restart {service_name}")
    restarted = service(["restart", service_name])
    if restarted.returncode:
        raise RuntimeError("Không thể restart service sau thông báo kết quả: " + restarted.stdout.strip())
    if service_stopped and status == "success":
        # A successful systemctl restart can precede an immediate Python failure.
        time.sleep(3)
        if service(["is-active", "--quiet", service_name]).returncode:
            time.sleep(5)
            if service(["is-active", "--quiet", service_name]).returncode:
                raise RuntimeError("Dịch vụ chưa hoạt động sau khi khởi động lại")
        verify_managed_api()

def read_json(path):
    with Path(path).open("r", encoding="utf-8-sig") as handle:
        value = json.load(handle)
    if not isinstance(value, dict):
        raise ValueError(f"{path} không chứa JSON object")
    return value

def backup_version_metadata(path):
    try:
        data = read_json(path)
    except (OSError, ValueError, json.JSONDecodeError):
        data = {}
    clean = lambda value, fallback: re.sub(r"[^0-9A-Za-z._-]", "-", str(value or fallback))
    return clean(data.get("releaseDate"), "unknown-date"), clean(data.get("version"), "unknown-version")

def backup_limit(config, section):
    try:
        limit = int(config["backup_upgrade"][section]["backup"]["limit_backup_files"])
        return limit if limit >= 1 else 5
    except (KeyError, TypeError, ValueError):
        return 5

def prune_backups(directory, prefix, limit, keep=None):
    limit = max(1, limit)
    backups = sorted(
        (item for item in directory.glob(f"{prefix}_*.tar.gz") if item.is_file() and not item.is_symlink()),
        key=lambda item: (item.stat().st_mtime_ns, item.name),
    )
    removed = 0
    excess = max(0, len(backups) - limit)
    for item in backups:
        if removed >= excess:
            break
        if keep is not None and item == keep:
            continue
        try:
            item.unlink()
            removed += 1
            log(f"Đã xóa backup chương trình cũ: {item.name}")
        except OSError as error:
            log(f"Không thể xóa backup cũ {item}: {error}", error=True)
    log(f"Đã kiểm tra giới hạn backup: giữ tối đa {limit} tệp, đã xóa {removed} tệp cũ")

def package_rollback(rollback, prefix, release_date, version, limit=5):
    if not rollback.is_dir():
        raise RuntimeError(f"Không tìm thấy thư mục rollback để nén: {rollback}")
    name = f"{prefix}_{dt.datetime.now():%d%m%Y_%H%M%S}_{release_date}_{version}.tar.gz"
    archive = rollback.parent / name
    log(f"Đang tiến hành nén bản sao lưu thành tệp tar.gz: {archive.name}")
    fd, temp_name = tempfile.mkstemp(prefix=".manual-backup-", suffix=".tar.gz", dir=str(rollback.parent))
    os.close(fd)
    try:
        with tarfile.open(temp_name, "w:gz") as package:
            package.add(rollback, arcname=".", recursive=True)
        with tarfile.open(temp_name, "r:gz") as package:
            if not package.getmembers():
                raise RuntimeError("Tệp backup vừa nén không chứa dữ liệu")
        os.replace(temp_name, archive)
        os.chmod(archive, 0o600)
        shutil.rmtree(rollback)
    finally:
        if os.path.exists(temp_name):
            os.unlink(temp_name)
    log(f"Đã nén rollback thành: {archive}")
    prune_backups(archive.parent, prefix, limit, keep=archive)
    return archive

def merge_config(template, old):
    result = dict(template)
    for key, old_value in old.items():
        if key not in result:
            continue
        if isinstance(old_value, dict) and isinstance(result[key], dict):
            result[key] = merge_config(result[key], old_value)
            if key == "smart_config" and isinstance(old_value.get("audio_devices"), dict):
                devices = result[key].setdefault("audio_devices", {})
                if isinstance(devices, dict):
                    for field in ("capture", "playback", "previous_mixer"):
                        value = old_value["audio_devices"].get(field)
                        if isinstance(value, str):
                            devices[field] = value
        else:
            result[key] = old_value
    return result

def migrate_shared_media_routes(config):
    """Upgrade legacy bus endpoints without replacing custom hardware routes."""
    media = config.get('media_player', {})
    if not isinstance(media, dict):
        return False
    routes = media.get('multiroom_audio', {})
    if not isinstance(routes, dict):
        return False
    changed = False
    for key, old, new in (
        ('vlc_loopback_output_device', 'plughw:Loopback,0,0', 'vbot_aec_media'),
        ('vlc_loopback_capture_device', 'plughw:Loopback,1,0', 'plughw:Loopback,1,1'),
    ):
        if routes.get(key) == old:
            routes[key] = new
            changed = True
    return changed


def _report_stage(stage, percent=None, restart_required=None):
    try:
        import importlib.util
        if not hasattr(_report_stage, 'helper'):
            spec = importlib.util.spec_from_file_location('_vbot_update_progress', ROOT / 'resource/tools/update_progress.py')
            helper = importlib.util.module_from_spec(spec)
            spec.loader.exec_module(helper)
            _report_stage.helper = helper
        try:
            _report_stage.helper.publish(ROOT, stage, percent, restart_required=restart_required)
        except TypeError:
            _report_stage.helper.publish(ROOT, stage, percent)
    except Exception:
        pass  # Older installations can lack the optional monitor.

def download_with_progress(url, destination, timeout):
    overall_deadline = time.monotonic() + 1200
    # Only repeat the GET. Never repeat installation or rollback.
    for attempt in range(3):
        try:
            return _download_once(url, destination, timeout, overall_deadline)
        except urllib.error.HTTPError as exc:
            exc.close()
            if exc.code not in (502, 503, 504) or attempt == 2:
                raise
        except urllib.error.URLError as exc:
            if not isinstance(exc.reason, (ConnectionError, TimeoutError)) or attempt == 2:
                raise
        except (ConnectionError, TimeoutError, http.client.IncompleteRead):
            if attempt == 2:
                raise
        delay = 2 ** (attempt + 1)
        if time.monotonic() + delay >= overall_deadline:
            raise TimeoutError("Đã hết thời gian tải bản cập nhật.")
        log(f"Kết nối tải gói bị gián đoạn. Thử lại lần {attempt + 1}/2 sau {delay} giây.")
        time.sleep(delay)


def _download_once(url, destination, timeout, overall_deadline):
    request = urllib.request.Request(url, headers={"User-Agent": "VBot-Manual-Updater"})
    with urllib.request.urlopen(request, timeout=timeout) as response, destination.open("wb") as out:
        total_header = response.headers.get("Content-Length")
        total = int(total_header) if total_header and total_header.isdigit() else 0
        reserve = 64 * 1024 * 1024
        if shutil.disk_usage(destination.parent).free < total + reserve:
            raise OSError("Không đủ dung lượng tải bản cập nhật và giữ trống 64 MiB cho hệ thống.")
        next_space_check = 8 * 1024 * 1024
        downloaded = 0
        started = time.monotonic()
        last_display = 0.0
        # timeout chỉ áp cho từng lần đọc socket; chặn cả trường hợp server
        # "nhỏ giọt" bằng deadline tổng cho toàn bộ tiến trình tải.
        while True:
            chunk = response.read(64 * 1024)
            if not chunk:
                break
            out.write(chunk)
            downloaded += len(chunk)
            if getattr(download_with_progress, "report", False):
                _report_stage("download", min(100,downloaded * 100 // total) if total else None)
            if downloaded >= next_space_check:
                if shutil.disk_usage(destination.parent).free < reserve:
                    raise OSError("Dừng tải vì dung lượng trống còn dưới 64 MiB.")
                next_space_check = downloaded + 8 * 1024 * 1024
            now = time.monotonic()
            if now > overall_deadline:
                raise urllib.error.URLError(f"Tải xuống vượt quá 1200 giây, hủy tải {url}")
            if now - last_display < 0.2:
                continue
            elapsed = max(now - started, 0.001)
            speed = downloaded / elapsed / (1024 * 1024)
            current_mb = downloaded / (1024 * 1024)
            if total > 0:
                total_mb = total / (1024 * 1024)
                percent = min(100.0, downloaded * 100 / total)
                status = f"Đang tải: {current_mb:.2f}/{total_mb:.2f} MB ({percent:5.1f}%) | {speed:.2f} MB/s"
            else:
                status = f"Đang tải: {current_mb:.2f} MB | {speed:.2f} MB/s"
            sys.stdout.write("\r" + status.ljust(90))
            sys.stdout.flush()
            last_display = now
        if not downloaded or (total and downloaded != total):
            raise OSError("Gói cập nhật rỗng hoặc sai kích thước tải xuống.")
        out.flush()
        os.fsync(out.fileno())
    elapsed = max(time.monotonic() - started, 0.001)
    speed = downloaded / elapsed / (1024 * 1024)
    current_mb = downloaded / (1024 * 1024)
    if total > 0:
        final_status = (
            f"Đang tải: {current_mb:.2f}/{total / (1024 * 1024):.2f} MB "
            f"(100.0%) | {speed:.2f} MB/s"
        )
    else:
        final_status = f"Đã tải: {current_mb:.2f} MB | {speed:.2f} MB/s"
    sys.stdout.write("\r" + final_status.ljust(90) + "\n")
    sys.stdout.flush()
    log(f"Tải xuống hoàn tất: {downloaded / (1024 * 1024):.2f} MB trong {elapsed:.1f} giây")

def atomic_json_write(path, value):
    path = Path(path)
    lock_path = Path(str(path) + ".lock")
    lock_path.parent.mkdir(parents=True, exist_ok=True)
    managed = (ROOT / ".vbot-managed-permissions").is_file()
    shared_config = not managed and path == ROOT / "Config.json"
    def open_lock(name, flags):
        return os.open(name, flags | getattr(os, "O_NOFOLLOW", 0), 0o660)
    with open(lock_path, "a+", opener=open_lock) as lock:
        entry = os.fstat(lock.fileno())
        if not stat.S_ISREG(entry.st_mode) or entry.st_nlink != 1:
            raise ValueError("Tệp khóa không hợp lệ")
        if shared_config and os.name == "posix" and entry.st_uid == os.geteuid():
            os.fchmod(lock.fileno(), 0o777)
        if fcntl is not None:
            fcntl.flock(lock.fileno(), fcntl.LOCK_EX)
        fd, temp_name = tempfile.mkstemp(prefix=".manual-update-", dir=str(path.parent))
        try:
            with os.fdopen(fd, "w", encoding="utf-8") as handle:
                json.dump(value, handle, ensure_ascii=False, indent=4)
                handle.flush()
                if shared_config and os.name == "posix":
                    os.fchmod(handle.fileno(), 0o777)
                os.fsync(handle.fileno())
            if managed and path in (ROOT / "Config.json", UPDATE_RESULT):
                subprocess.run(["setfacl", "-m", "u:www-data:r--", temp_name], check=True, timeout=15)
            os.replace(temp_name, path)
        finally:
            if os.path.exists(temp_name):
                os.unlink(temp_name)
            if fcntl is not None:
                fcntl.flock(lock.fileno(), fcntl.LOCK_UN)

def atomic_copy_file(source, destination):
    source = Path(source)
    destination = Path(destination)
    destination.parent.mkdir(parents=True, exist_ok=True)
    fd, temp_name = tempfile.mkstemp(prefix=".manual-copy-", dir=str(destination.parent))
    try:
        with source.open("rb") as src, os.fdopen(fd, "wb") as out:
            shutil.copyfileobj(src, out, length=1024 * 1024)
            out.flush()
            os.fsync(out.fileno())
        try:
            os.chmod(temp_name, stat.S_IMODE(source.stat().st_mode))
        except OSError:
            pass
        if (ROOT / ".vbot-managed-permissions").is_file() and destination.is_file() and not destination.is_symlink():
            acl = subprocess.check_output(["getfacl", "-cpE", "--", str(destination)], timeout=15)
            subprocess.run(["setfacl", "--set-file=-", "--", temp_name], input=acl, check=True, timeout=15)
        os.replace(temp_name, destination)
    except Exception as error:
        raise OSError(f"Không thể sao chép {source} -> {destination}: {error}") from error
    finally:
        if os.path.exists(temp_name):
            os.unlink(temp_name)

def apply_project_permissions(root):
    root = Path(root)
    if (root / ".vbot-managed-permissions").is_file():
        helper = root / "resource/VBot_Permissions.sh"
        if not helper.is_file():
            helper = root / "VBot_Permissions.sh"
        subprocess.run(["bash", str(helper), "--apply"], check=True, timeout=300)
        return
    excluded_roots = {root / "TTS_Audio", root / "Media", root / "html"}
    changed = 0
    already_correct = 0
    skipped_locks = 0
    permission_errors = []
    other_owners = []
    uid = os.geteuid() if hasattr(os, "geteuid") else None

    def chmod_path(path):
        nonlocal changed, already_correct
        try:
            entry = path.lstat()
            if stat.S_ISLNK(entry.st_mode):
                return
            if not (stat.S_ISDIR(entry.st_mode) or (stat.S_ISREG(entry.st_mode) and entry.st_nlink == 1)):
                return
            if path.name.lower() in ("config.json", ".env") or path.name.lower().endswith((".pem", ".key", ".bak", "_token_google_cloud.json")):
                return
            mode = 0o777
            if uid not in (None, 0, entry.st_uid):
                if mode == stat.S_IMODE(entry.st_mode):
                    already_correct += 1
                else:
                    other_owners.append(str(path.relative_to(root)))
                return
        except FileNotFoundError:
            return
        except OSError as error:
            permission_errors.append(f"{path}: {error}")
            return
        try:
            os.chmod(path, mode)
            changed += 1
        except OSError as error:
            try:
                if stat.S_IMODE(os.stat(path, follow_symlinks=False).st_mode) == mode:
                    already_correct += 1
                    return
            except OSError:
                pass
            permission_errors.append(f"{path}: {error}")

    chmod_path(root)
    for current, directories, files in os.walk(root, topdown=True, followlinks=False):
        current_path = Path(current)
        kept_directories = []
        for name in directories:
            path = current_path / name
            if name in ("__pycache__", ".git", ".github", "signing", "Backup_Upgrade", "node_modules", ".venv", "venv") or path in excluded_roots or path.is_symlink():
                continue
            chmod_path(path)
            kept_directories.append(name)
        directories[:] = kept_directories
        for name in files:
            path = current_path / name
            if path.is_symlink() or name.endswith((".lock", ".pyc", ".pyo")):
                if name.endswith(".lock"):
                    skipped_locks += 1
                continue
            chmod_path(path)
    log(
        f"Đã cập nhật quyền an toàn cho {changed} file/thư mục trong {root} "
        f"({already_correct} mục đã đúng quyền); "
        f"đã loại trừ TTS_Audio, Media, toàn bộ html, __pycache__, liên kết mềm và {skipped_locks} file *.lock"
    )
    if other_owners:
        log(f"[Quyền] Giữ nguyên quyền của {len(other_owners)} mục thuộc tài khoản khác. "
            f"Kiểm tra chủ sở hữu và quyền ghi nhóm/người khác nếu cần. Ví dụ: {', '.join(other_owners[:3])}")
    if permission_errors:
        log(f"Có {len(permission_errors)} file/thư mục không thể chmod, bản cập nhật vẫn tiếp tục vì đây chỉ là lỗi metadata quyền", error=True)
        for detail in permission_errors:
            log(f"Không thể chmod: {detail}", error=True)

def acquire_zip(args, work):
    archive = work / "update.zip"
    if args.zip:
        log(f"Đang sử dụng gói ZIP local: {args.zip}")
        atomic_copy_file(Path(args.zip).expanduser().resolve(), archive)
    else:
        url = f"{args.repo.rstrip('/')}/archive/refs/heads/{args.branch}.zip"
        log(f"Đang tải: {url}")
        download_with_progress.report = args.apply
        download_with_progress(url, archive, args.timeout)
    if archive.stat().st_size < 1024:
        raise RuntimeError("Gói ZIP rỗng hoặc quá nhỏ")
    log(f"Đã kiểm tra kích thước ZIP: {archive.stat().st_size / (1024 * 1024):.2f} MB")
    return archive

def safe_extract(archive, target):
    log("Đang kiểm tra an toàn và giải nén gói cập nhật...")
    with zipfile.ZipFile(archive) as package:
        for info in package.infolist():
            name = PurePosixPath(info.filename.replace("\\", "/"))
            relative_target(target, info.filename)
            mode = (info.external_attr >> 16) & 0o170000
            if name.is_absolute() or ".." in name.parts or mode == stat.S_IFLNK:
                raise RuntimeError(f"ZIP chứa đường dẫn/liên kết không an toàn: {info.filename}")
        target.mkdir(parents=True, exist_ok=True)
        if sum(info.file_size for info in package.infolist()) > shutil.disk_usage(target).free:
            raise RuntimeError("Không đủ dung lượng giải nén gói cập nhật")
        package.extractall(target)
    roots = [item for item in target.iterdir() if item.is_dir()]
    if len(roots) != 1:
        raise RuntimeError("Không xác định được thư mục gốc duy nhất trong ZIP")
    log(f"Giải nén thành công: {roots[0].name}")
    return roots[0]

def safe_extract_tar(archive, target):
    log(f"Đang kiểm tra an toàn tệp rollback: {archive.name}")
    target.mkdir(parents=True, exist_ok=True)
    with tarfile.open(archive, "r:gz") as package:
        members = package.getmembers()
        if not members:
            raise RuntimeError("Tệp rollback tar.gz không chứa dữ liệu")
        for member in members:
            name = PurePosixPath(member.name.replace("\\", "/"))
            if name.parts:
                relative_target(target, member.name)
            if name.is_absolute() or ".." in name.parts or member.issym() or member.islnk() or member.isdev():
                raise RuntimeError(f"Tệp rollback chứa mục không an toàn: {member.name}")
        if sum(item.size for item in members if item.isfile()) > shutil.disk_usage(target).free:
            raise RuntimeError("Không đủ dung lượng giải nén bản khôi phục")
        if hasattr(tarfile, "data_filter"):
            package.extractall(target, members=members, filter="data")
        else:
            package.extractall(target, members=members)
    log("Đã kiểm tra và giải nén tệp rollback an toàn")
    return target

def newest_backup(paths, prefix):
    candidates = [
        item
        for directory in paths
        if directory.is_dir()
        for item in directory.glob(f"{prefix}_*.tar.gz")
        if item.is_file() and not item.is_symlink()
    ]
    if not candidates:
        locations = ", ".join(str(path) for path in paths)
        raise RuntimeError(f"Không tìm thấy backup {prefix}_*.tar.gz trong: {locations}")
    return max(candidates, key=lambda item: (item.stat().st_mtime_ns, item.name))

def requested_backup(value, paths, prefix):
    if value == "latest":
        return newest_backup(paths, prefix)
    requested = Path(value).expanduser()
    if requested.is_symlink():
        raise RuntimeError(f"Không chấp nhận file backup là liên kết mềm: {requested}")
    try:
        archive = requested.resolve(strict=True)
    except OSError as error:
        raise RuntimeError(f"File backup được chỉ định không tồn tại/không đọc được: {requested}") from error
    allowed_directories = {path.resolve() for path in paths}
    if archive.parent not in allowed_directories:
        raise RuntimeError("File backup phải nằm trực tiếp trong một thư mục backup được cho phép")
    if not archive.is_file() or not archive.name.startswith(prefix + "_") or not archive.name.endswith(".tar.gz"):
        raise RuntimeError(f"Tên file backup không hợp lệ, yêu cầu {prefix}_*.tar.gz")
    return archive

def restore_full_tree(source, destination, skip_html=False):
    restored = 0
    for item in source.rglob("*"):
        if not item.is_file():
            continue
        relative = item.relative_to(source)
        if skip_html and relative.parts and relative.parts[0] == "html":
            continue
        target = relative_target(destination, relative.as_posix())
        if relative.as_posix() == "Config.json":
            atomic_json_write(target, read_json(item))
        else:
            atomic_copy_file(item, target)
        restored += 1
    if restored == 0:
        raise RuntimeError("Backup không chứa tệp nào có thể khôi phục")
    return restored

def verify_managed_api():
    if (ROOT / ".vbot-managed-permissions").is_file():
        started = time.monotonic()
        log("Đang chờ API VBot sẵn sàng sau khi khởi động lại...")
        try:
            result = subprocess.run([
                "curl", "--fail", "--silent", "--output", "/dev/null",
                "--write-out", "%{http_code}", "--noproxy", "*",
                "--max-time", "5", "--retry", "10", "--retry-delay", "2", "--retry-all-errors",
                "http://127.0.0.1/vbot_api_external/",
            ], capture_output=True, text=True, timeout=80)
        except subprocess.TimeoutExpired as exc:
            raise RuntimeError("API VBot chưa sẵn sàng sau 80 giây") from exc
        code = result.stdout.strip()
        if result.returncode or len(code) != 3 or not code.isdigit() or not code.startswith("2"):
            raise RuntimeError(f"API VBot chưa sẵn sàng (HTTP {code or '000'}, curl {result.returncode}). "
                               "Kiểm tra VBot_Offline.service và proxy Apache.")
        log(f"API VBot đã sẵn sàng sau {time.monotonic() - started:.1f} giây (HTTP {code}).")


def _digest(path):
    if path.is_symlink() or not path.is_file():
        raise ValueError(f"Tệp không hợp lệ: {path}")
    digest = hashlib.sha256()
    with path.open('rb') as stream:
        for part in iter(lambda: stream.read(1024 * 1024), b''):
            digest.update(part)
    return digest.digest()


def _remember_transaction(args, program_archive, web_args):
    # Only the updater that actually stopped a working service may revert it.
    paths = [program_archive]
    watched = [ROOT / "Config.json", ROOT / "Version.json"]
    if web_args is not None:
        paths.append(web_args.transaction_archive)
        watched.append(ROOT / "html/Version.json")
    args.recovery = ([(p, _digest(p)) for p in paths],
                     [(p, _digest(p), p.stat().st_mtime_ns) for p in watched])


def _recover_failed_start(args):
    recovery = getattr(args, "recovery", None)
    if not recovery or args.service != "VBot_Offline.service":
        return False
    def failed():
        state = service(["show", "--property=ActiveState", "--value", args.service])
        return state.returncode == 0 and state.stdout.strip() == "failed"
    # A proxy outage, slow activation or intentional stop is not a failed unit.
    if not failed():
        return False
    time.sleep(3)
    archives, watched = recovery
    with upgrade_guard(), tempfile.TemporaryDirectory(prefix="vbot-health-") as tmp:
        if not failed():
            return False
        trees = []
        for i, (archive, digest) in enumerate(archives):
            if _digest(archive) != digest:
                raise RuntimeError("Backup đã thay đổi, dừng tự khôi phục")
            tree = safe_extract_tar(archive, Path(tmp) / str(i))
            rollback_plan(tree, ROOT if i == 0 else ROOT / "html")
            trees.append(tree)
        original = read_json(trees[0] / "Config.json")
        if not isinstance(original, dict) or not original:
            raise RuntimeError("Config.json trong bản sao lưu không hợp lệ")
        if any(p.stat().st_mtime_ns != stamp or _digest(p) != digest for p, digest, stamp in watched):
            raise RuntimeError("Phiên bản hoặc cấu hình đã thay đổi, dừng tự khôi phục")
        if not failed():
            return False
        log("Service đã failed. Đang phục hồi đúng giao dịch vừa cập nhật.", error=True)
        if len(trees) == 2:
            import Manual_Update_WebUI as web
            web.rollback_transaction(trees[1])
        rollback_transaction(trees[0])
        atomic_json_write(ROOT / "Config.json", original)
        apply_project_permissions(ROOT)
    service(["reset-failed", args.service])
    if service(["restart", args.service]).returncode:
        raise RuntimeError("Không khởi động được bản đã phục hồi")
    time.sleep(3)
    if service(["is-active", "--quiet", args.service]).returncode:
        raise RuntimeError("Bản đã phục hồi chưa hoạt động")
    verify_managed_api()
    log_result("[Update] Bản mới khởi động lỗi, đã phục hồi phiên bản trước.", error=True)
    return True


def rollback_latest(args):
    search_paths = (
        ROOT / "Backup_Upgrade/Manual_Program",
        ROOT / "html/Backup_Upgrade/Backup_Program",
    )
    archive = requested_backup(args.rollback, search_paths, "VBot_Program")
    log(f"Đã chọn bản sao lưu chương trình mới nhất: {archive}")
    with tempfile.TemporaryDirectory(prefix="vbot-manual-program-rollback-") as temp:
        extracted = safe_extract_tar(archive, Path(temp) / "extract")
        manual_format = (extracted / "created.json").is_file()
        if manual_format:
            log("Đã nhận diện backup rollback thủ công; đang khôi phục các tệp thay đổi...")
            rollback_transaction(extracted)
            config_backup = extracted / "Config.json"
            if config_backup.is_file():
                atomic_json_write(ROOT / "Config.json", read_json(config_backup))
        else:
            log("Đã nhận diện backup đầy đủ từ WebUI; đang khôi phục chương trình...")
            restored = restore_full_tree(extracted, ROOT, skip_html=True)
            log(f"Đã khôi phục {restored} tệp chương trình từ backup đầy đủ")
        apply_project_permissions(ROOT)
    if args.no_restart:
        log(f"Rollback hoàn tất từ {archive.name}; hoãn restart đến sau âm báo kết quả")
        return
    log(f"Đang restart service sau rollback: {args.service}")
    restarted = service(["restart", args.service])
    if restarted.returncode:
        raise RuntimeError("Không thể restart service sau rollback: " + restarted.stdout.strip())
    time.sleep(3)
    if service(["is-active", "--quiet", args.service]).returncode:
        raise RuntimeError("Service không active sau rollback")
    verify_managed_api()
    log(f"Rollback chương trình thành công từ: {archive.name}")

def normalize_arch_tag(machine=None):
    raw = str(machine or platform.machine() or "").strip().lower()
    if machine is None and raw in ("aarch64", "arm64") and __import__("struct").calcsize("P") == 4:
        return "armhf"
    if raw in ("aarch64", "arm64"):
        return "aarch64"
    if raw in ("armv7l", "armv6l", "armhf", "arm"):
        return "armhf"
    return raw


def default_update_branch(config=None):
    """Chọn nhánh OTA theo kiến trúc CPU: aarch64 -> main-arm64, 32-bit armhf -> main."""
    cfg = config
    if cfg is None:
        try:
            cfg = read_json(ROOT / "Config.json")
        except Exception:
            cfg = {}
    if isinstance(cfg, dict):
        override = (
            cfg.get("backup_upgrade", {})
            .get("advanced_settings", {})
            .get("update_branch")
        )
        if isinstance(override, str):
            override = override.strip()
            if override and re.fullmatch(r"[A-Za-z0-9._/-]+", override):
                return override
    return "main-arm64" if normalize_arch_tag() == "aarch64" else "main"


def _read_elf_class_machine(path):
    """Đọc (ei_class, e_machine) từ header ELF; trả None nếu không phải tệp ELF."""
    try:
        with Path(path).open("rb") as handle:
            hdr = handle.read(20)
    except OSError:
        return None
    if len(hdr) < 20 or hdr[:4] != b"\x7fELF":
        return None
    ei_class = hdr[4]
    ei_data = hdr[5]
    if ei_data == 1:
        e_machine = struct.unpack("<H", hdr[18:20])[0]
    elif ei_data == 2:
        e_machine = struct.unpack(">H", hdr[18:20])[0]
    else:
        return None
    return ei_class, e_machine


def validate_package_abi(source, host_machine=None, host_soabi=None, host_py_tag=None):
    """Khóa bảo vệ ELF/SOABI: chặn cài nhầm gói 32-bit lên 64-bit hoặc ngược lại."""
    source = Path(source)
    explicit_host = host_machine is not None
    arch_tag = normalize_arch_tag(host_machine)
    expected_map = {
        "aarch64": (2, 183, "ELF64 aarch64"),
        "armhf": (1, 40, "ELF32 armhf"),
    }
    if arch_tag not in expected_map:
        if explicit_host:
            raise RuntimeError(f"Kiến trúc kiểm tra không được hỗ trợ: {arch_tag}")
        log(f"Bỏ qua kiểm tra ELF ARM trên máy phát triển ({arch_tag or 'unknown'})")
        return

    expected_class, expected_machine, expected_label = expected_map[arch_tag]
    expected_soabi = host_soabi if host_soabi is not None else (sysconfig.get_config_var("SOABI") or "")
    expected_py = host_py_tag if host_py_tag is not None else f"cp{sys.version_info.major}{sys.version_info.minor}"

    version_data = read_json(source / "Version.json")
    pkg_arch = version_data.get("target_arch")
    if isinstance(pkg_arch, str) and pkg_arch.strip():
        pkg_arch_norm = normalize_arch_tag(pkg_arch)
        if pkg_arch_norm != arch_tag:
            raise RuntimeError(
                f"Sai kiến trúc gói cập nhật: gói dành cho '{pkg_arch}' ({pkg_arch_norm}) "
                f"nhưng thiết bị đang chạy '{arch_tag}' (nhánh chuẩn: {default_update_branch()})"
            )
    pkg_py = version_data.get("python_abi")
    if isinstance(pkg_py, str) and pkg_py.strip():
        norm_pkg_py = pkg_py.strip().lower().replace("cpython-", "cp").replace(".", "")
        if norm_pkg_py and not norm_pkg_py.startswith(expected_py):
            raise RuntimeError(
                f"Sai phiên bản Python ABI trong gói cập nhật: gói yêu cầu '{pkg_py}' "
                f"nhưng máy đang chạy '{expected_py}'"
            )

    elf_mismatches = []
    soabi_mismatches = []
    soabi_pattern = re.compile(r"\.(cpython-\d+[^.]*)\.so$")

    for item in source.rglob("*"):
        if not item.is_file() or item.is_symlink():
            continue
        rel = item.relative_to(source)
        rel_posix = rel.as_posix()
        if rel.parts and rel.parts[0] == "html":
            continue
        # Snowboy là nhị phân 32-bit legacy tùy chọn; trên 64-bit VBot tự chuyển sang microWakeWord.
        if rel_posix.endswith("resource/snowboy/_snowboydetect.so") or rel.name == "_snowboydetect.so":
            continue

        # Hỗ trợ thư mục đa kiến trúc trong resource/ (vd: .../arm64/..., .../linux_arm64/..., .../linux_armv7l/...)
        parts_lower = [p.lower() for p in rel.parts]
        if "arm64" in parts_lower or "linux_arm64" in parts_lower:
            if arch_tag != "aarch64":
                continue
        if "armhf" in parts_lower or "linux_armv7l" in parts_lower:
            if arch_tag != "armhf":
                continue

        m = soabi_pattern.search(rel.name)
        if m and expected_soabi and m.group(1) != expected_soabi:
            # Nếu tồn tại bản .so cùng module khớp đúng SOABI + ELF bên cạnh (thư mục đa ABI), bỏ qua bản của ABI khác
            mod_prefix = rel.name[:m.start()]
            sibling_so = item.parent / f"{mod_prefix}.{expected_soabi}.so"
            if sibling_so.is_file() and _read_elf_class_machine(sibling_so) == (expected_class, expected_machine):
                continue
            soabi_mismatches.append(f"{rel_posix} (có {m.group(1)}, cần {expected_soabi})")

        elf_info = _read_elf_class_machine(item)
        if elf_info is not None and elf_info != (expected_class, expected_machine):
            # Trên aarch64, cho phép tệp 32-bit nằm cạnh thư mục con arm64/<name> chứa đúng ELF64 tương ứng
            if arch_tag == "aarch64":
                arm64_sibling = item.parent / "arm64" / item.name
                if arm64_sibling.is_file() and _read_elf_class_machine(arm64_sibling) == (expected_class, expected_machine):
                    continue
                if rel.name == "libtensorflowlite_c.so":
                    tflite_arm64 = source / "resource/microwakeword/lib/linux_arm64/libtensorflowlite_c.so"
                    if tflite_arm64.is_file() and _read_elf_class_machine(tflite_arm64) == (expected_class, expected_machine):
                        continue
            actual_cls = "ELF64" if elf_info[0] == 2 else ("ELF32" if elf_info[0] == 1 else f"ELF({elf_info[0]})")
            elf_mismatches.append(f"{rel_posix} ({actual_cls}/machine={elf_info[1]}, cần {expected_label})")

    if soabi_mismatches:
        sample = "; ".join(soabi_mismatches[:5])
        raise RuntimeError(
            f"Phát hiện {len(soabi_mismatches)} tệp Cython .so sai Python SOABI ({sample}). "
            f"Đã hủy cập nhật để bảo vệ hệ thống!"
        )
    if elf_mismatches:
        sample = "; ".join(elf_mismatches[:5])
        raise RuntimeError(
            f"Phát hiện {len(elf_mismatches)} tệp nhị phân/thư viện sai kiến trúc CPU ({sample}). "
            f"Đã hủy cập nhật để tránh treo VBot!"
        )
    log(f"Khóa bảo vệ ELF/SOABI hợp lệ ({expected_label}, SOABI={expected_soabi or 'n/a'})")


def validate_module_inventory(source):
    manifest = source / "resource/tools/diagnostic_modules.txt"
    compiled = list(source.glob("*.cpython-*.so"))
    if not manifest.is_file() and compiled:
        manifest = ROOT / "resource/tools/diagnostic_modules.txt"
    if not manifest.is_file():
        return  # Older releases predate the inventory.
    names = manifest.read_text(encoding="utf-8-sig").splitlines()
    if not names or len(set(names)) != len(names) or any(
            not re.fullmatch(r"[A-Za-z_][A-Za-z0-9_]*\.py", name) for name in names):
        raise RuntimeError("Danh sách mô-đun VBot không hợp lệ")
    for name in names:
        stem = name[:-3]
        if not compiled:
            if not (source / name).is_file() or not (source / name).stat().st_size:
                raise RuntimeError(f"Thiếu mô-đun {name}")
            continue
        matches = [p for p in compiled if p.name.startswith(stem + ".cpython-")]
        if len(matches) != 1:
            raise RuntimeError(f"Thiếu hoặc trùng mô-đun đã build: {stem}")
        binary = matches[0].read_bytes()
        if (binary[:4] != b"\x7fELF" or binary[5:6] != b"\x01"
                or binary[16:18] != b"\x03\x00"
                or b"PyInit_" + stem.encode("ascii") + b"\x00" not in binary):
            raise RuntimeError(f"Mô-đun Python không hợp lệ: {matches[0].name}")


def validate_package(source):
    log("Đang kiểm tra các tệp chương trình bắt buộc...")
    for name in ("Config.json", "Version.json", "Start.py"):
        path = source / name
        if not path.is_file() or path.stat().st_size == 0:
            raise RuntimeError(f"Thiếu tệp bắt buộc: {name}")
    for label, patterns in {
        "Lib": ("Lib.py", "Lib.cpython-*.so"),
        "VBot": ("VBot.py", "VBot.cpython-*.so"),
    }.items():
        if not any(path.is_file() and path.stat().st_size > 0 for pattern in patterns for path in source.glob(pattern)):
            raise RuntimeError(f"Thiếu module {label}: {', '.join(patterns)}")
    read_json(source / "Config.json")
    read_json(source / "Version.json")
    log("Config.json và Version.json trong gói cập nhật hợp lệ")
    validate_module_inventory(source)
    validate_package_abi(source)
    if any(path.is_file() for path in source.rglob("*.py")):
        log("Đang kiểm tra cú pháp Python trong gói cập nhật...")
        lint_cache = source.parent / "python_lint_cache"
        environment = os.environ.copy()
        environment["PYTHONPYCACHEPREFIX"] = str(lint_cache)
        result = subprocess.run(
            [sys.executable, "-m", "compileall", "-q", str(source)],
            stdout=subprocess.PIPE, stderr=subprocess.STDOUT, text=True,
            env=environment, timeout=180,
        )
        if result.returncode:
            raise RuntimeError("Cú pháp Python không hợp lệ: " + result.stdout.strip())
        log("Cú pháp Python trong gói cập nhật hợp lệ")

def matches_keep_entry(relative, keep_entries):
    value = relative.as_posix().strip("/")
    parts = relative.parts
    return any(
        value == entry
        or value.startswith(entry + "/")
        or ("/" not in entry and entry in parts)
        for entry in keep_entries
    )

def configured_keep_entries(config, section):
    values = (
        config.get("backup_upgrade", {})
        .get(section, {})
        .get("upgrade", {})
        .get("keep_file_directory", [])
    )
    if not isinstance(values, (list, tuple, set)):
        log(f"backup_upgrade.{section}.upgrade.keep_file_directory không phải danh sách; bỏ qua")
        return set()
    return {
        value.replace("\\", "/").strip("/")
        for value in values
        if isinstance(value, str) and value.strip("/\\")
    }

def copy_transaction(source, rollback, keep_entries, replace_json):
    files_root = rollback / "files"
    created = []
    preserved = []
    created_file = rollback / "created.json"
    atomic_json_write(created_file, [])
    for item in source.rglob("*"):
        if not item.is_file():
            continue
        relative = item.relative_to(source)
        if relative.parts[0] == "html" or relative.as_posix() in {"Config.json", "Config.json.bak"}:
            continue
        destination = relative_target(ROOT, relative.as_posix())
        relative_text = relative.as_posix()
        # Device-local CPU identity must never come from an update package,
        # even when the destination file does not exist yet.
        if relative.name in {"cpu_info", "cpu_serial"}:
            preserved.append(relative_text)
            continue
        # A renamed user-data file is still existing data. Do not install the
        # package's example at the new path before WebUI migrates the old file.
        legacy_routines = (
            relative_text == 'resource/voice_routines/voice_routines.json'
            and (ROOT / 'resource/voice_routines.json').is_file()
        )
        preserve_existing_json = (
            (destination.exists() or legacy_routines)
            and relative.suffix.lower() == ".json"
            and relative_text not in CORE_UPDATE_JSON
            and relative_text not in replace_json
            and relative.name not in replace_json
        )
        if matches_keep_entry(relative, keep_entries) or preserve_existing_json:
            preserved.append(relative_text)
            continue
        if destination.exists():
            backup = files_root / relative
            atomic_copy_file(destination, backup)
        else:
            created.append(relative.as_posix())
            atomic_json_write(created_file, created)
        # Dọn các tệp *.cpython-*.so cũ khác ABI cùng module để tránh xung đột import
        so_match = re.match(r"^([^.]+)\.cpython-[^.]+\.so$", relative.name)
        if so_match and destination.parent.is_dir():
            mod_prefix = so_match.group(1)
            for stale in destination.parent.glob(f"{mod_prefix}.cpython-*.so"):
                if stale.name != destination.name and stale.is_file() and not stale.is_symlink():
                    stale_rel = stale.relative_to(ROOT)
                    atomic_copy_file(stale, files_root / stale_rel)
                    stale.unlink()
                    log(f"Đã dọn tệp Cython .so khác ABI cũ: {stale_rel.as_posix()}")
        atomic_copy_file(item, destination)
    log(f"Đã sao chép chương trình mới; có {len(created)} tệp mới được tạo")
    if preserved:
        log(f"Đã giữ lại {len(preserved)} tệp/thư mục dữ liệu người dùng:")
        for relative in preserved:
            print(f"  - {relative}")

def rollback_transaction(rollback):
    log("Đang khôi phục các tệp chương trình từ rollback...")
    created, restored = rollback_plan(rollback, ROOT)
    for target in created:
        if target.is_file():
            target.unlink()
    for backup, destination in restored:
        atomic_copy_file(backup, destination)
    log("Đã khôi phục các tệp chương trình cũ")

def service(command):
    args = ["systemctl", "--user", *command]
    query = command[0] == "is-active"
    try:
        result = subprocess.run(args, timeout=15 if query else 120,
                                stdout=subprocess.PIPE, stderr=subprocess.STDOUT, text=True)
    except subprocess.TimeoutExpired:
        if query:
            raise RuntimeError("Hết thời gian kiểm tra trạng thái VBot") from None
        return subprocess.CompletedProcess(args, 124, "systemctl quá thời gian chờ")
    if query and result.returncode not in (0, 3):
        raise RuntimeError("Không xác định được trạng thái VBot: " + result.stdout.strip())
    return result

@contextlib.contextmanager
def upgrade_guard():
    """Giữ khóa nâng cấp thật; tự phục hồi marker nếu lần chạy trước bị dừng."""
    acquired = False
    lock = UPGRADE_LOCK.open("a+")
    try:
        if fcntl is not None:
            try:
                fcntl.flock(lock.fileno(), fcntl.LOCK_EX | fcntl.LOCK_NB)
            except BlockingIOError as error:
                raise RuntimeError("Một tiến trình cập nhật khác đang hoạt động") from error
        # Đã lấy được flock nên marker hiện có chắc chắn là cờ bị sót.
        acquired = True
        if MARKER.exists():
            MARKER.unlink()
            log(f"Đã xóa marker cập nhật bị sót: {MARKER}")
        MARKER.write_text(dt.datetime.now().isoformat() + "\n", encoding="utf-8")
        log("Đã bật khóa nâng cấp dùng chung và marker bảo vệ Config.json")
        yield
    finally:
        if acquired:
            MARKER.unlink(missing_ok=True)
        if fcntl is not None:
            fcntl.flock(lock.fileno(), fcntl.LOCK_UN)
        lock.close()


def _update(args):
    if args.rollback is not None:
        rollback_latest(args)
        return
    stamp = dt.datetime.now().strftime("%Y%m%d_%H%M%S")
    rollback = ROOT / "Backup_Upgrade/Manual_Program" / stamp
    with tempfile.TemporaryDirectory(prefix="vbot-manual-program-") as temp:
        work = Path(temp)
        source = safe_extract(acquire_zip(args, work), work / "extract")
        validate_package(source)
        if (ROOT / "Audio_Devices.py").exists() and not (source / "Audio_Devices.py").is_file() and not list(source.glob("Audio_Devices*.so")):
            raise RuntimeError("OTA package lacks Audio_Devices for Armbian")
        log(f"Gói cập nhật hợp lệ: {source.name}")
        web_source = None
        if getattr(args, "both", False):
            # Import before replacing any updater on disk. Both phases use the
            # original updater code, shared extraction and program upgrade_guard.
            import Manual_Update_WebUI as web
            web_source = web.prepare_web_package(source)
            web_args = argparse.Namespace(
                rollback=None, apply=True, no_configured_keep=False,
                keep=args.web_keep, replace_json=[], no_configured_backup_excludes=False,
                backup_before_update=args.web_backup_before_update,
                backup_exclude=args.web_backup_exclude,
                backup_exclude_format=args.web_backup_exclude_format,
            )
            log("Đã kiểm tra cả hai phần. Dùng chung một gói ZIP cho chương trình và WebUI.")
        if not args.apply:
            log("Đã hoàn tất chế độ --check-only; không có dữ liệu nào được cập nhật")
            return
        old_config = read_json(ROOT / "Config.json")
        old_release_date, old_version = backup_version_metadata(ROOT / "Version.json")
        manual_backup_limit = backup_limit(old_config, "vbot_program")
        log(f"Giới hạn backup chương trình thủ công: {manual_backup_limit} tệp")
        log("Đã đọc Config.json hiện tại")
        merged_config = merge_config(read_json(source / "Config.json"), old_config)
        if migrate_shared_media_routes(merged_config):
            log("[Audio routes] Migrated legacy Loopback endpoints to the shared media bus")
        log("Đã merge giá trị Config cũ vào mẫu Config mới")
        keep_entries = configured_keep_entries(old_config, "vbot_program")
        if args.no_configured_keep:
            keep_entries = set()
        keep_entries.update(
            str(value).replace("\\", "/").strip("/")
            for value in args.keep
            if str(value).strip("/\\")
        )
        replace_json = {
            str(value).replace("\\", "/").strip("/")
            for value in args.replace_json
            if str(value).strip("/\\")
        }
        log(f"Đã nạp {len(keep_entries)} mục cần giữ từ Config.json, các JSON người dùng hiện có sẽ không bị ghi đè")
        backup_config = old_config.get("backup_upgrade", {}).get("vbot_program", {})
        backup_options = backup_config.get("backup", {}) if isinstance(backup_config, dict) else {}
        upgrade_options = backup_config.get("upgrade", {}) if isinstance(backup_config, dict) else {}
        make_full_backup = args.backup_before_update
        if make_full_backup is None:
            make_full_backup = upgrade_options.get("backup_before_updating", False)
            if not isinstance(make_full_backup, bool):
                raise RuntimeError("backup_before_updating phải là true hoặc false")
        configured_folders = backup_options.get("exclude_files_folder", [])
        configured_formats = backup_options.get("exclude_file_format", [])
        if not isinstance(configured_folders, (list, tuple, set)) or not isinstance(configured_formats, (list, tuple, set)):
            raise RuntimeError("Danh sách loại trừ full backup chương trình không hợp lệ")
        backup_folders = [] if args.no_configured_backup_excludes else configured_folders
        backup_formats = [] if args.no_configured_backup_excludes else configured_formats
        backup_folders = list(backup_folders) + list(args.backup_exclude)
        backup_formats = list(backup_formats) + list(args.backup_exclude_format)
        if make_full_backup:
            backup_path = Path(str(backup_options.get("backup_path", "Backup_Upgrade/Backup_Program")))
            if not backup_path.is_absolute():
                backup_path = ROOT / "html" / backup_path
            create_full_backup(
                ROOT, backup_path, "VBot_Program", old_release_date, old_version,
                backup_folders, backup_formats, manual_backup_limit, log,
            )
        else:
            log("Đã tắt full backup trước cập nhật; rollback giao dịch vẫn luôn được tạo")
        # Never replace Python/Cython modules inside the running VBot process.
        # A transient updater unit survives this intentional service stop and
        # owns result audio plus the single final restart.
        args.service_stopped_for_update = True
        active = service(["is-active", "--quiet", args.service]).returncode == 0
        if active:
            log(f"Đang dừng {args.service} an toàn trước khi thay tệp chương trình...")
            stopped = service(["stop", args.service])
            if stopped.returncode:
                raise RuntimeError("Không thể dừng service trước cập nhật: " + stopped.stdout.strip())
            if service(["is-active", "--quiet", args.service]).returncode == 0:
                raise RuntimeError("Service vẫn còn active; đã hủy thay tệp chương trình")
            log(f"Đã dừng {args.service}; bắt đầu thay tệp khi tiến trình VBot không còn chạy")
        else:
            log(f"{args.service} đã ở trạng thái dừng trước khi thay tệp chương trình")

        base_rollback = rollback
        attempt = 0
        while rollback.exists():
            attempt += 1
            rollback = Path(f"{base_rollback}_{attempt}")
        rollback.mkdir(parents=True, exist_ok=False)
        atomic_copy_file(ROOT / "Config.json", rollback / "Config.json")
        log(f"Đã tạo vùng rollback: {rollback}")
        try:
            log(("[1/2] " if web_source else "") + "Đang sao chép các tệp chương trình mới...")
            _report_stage("Program")
            copy_transaction(source, rollback, keep_entries, replace_json)
            atomic_copy_file(rollback / "Config.json", ROOT / "Config.json.bak")
            atomic_json_write(ROOT / "Config.json", merged_config)
            log("Đã cài Config.json mới và tạo Config.json.bak")
            log("Đang áp dụng quyền an toàn cho phần chương trình, bỏ qua toàn bộ html và *.lock...")
            apply_project_permissions(ROOT)
            if web_source is not None:
                log("[2/2] Đang cập nhật WebUI từ cùng gói chương trình...")
                if (ROOT / ".vbot-managed-permissions").is_file():
                    web.apply_project_permissions(web.HTML_ROOT)
                web._update(web_args, prepared_source=web_source)
            if not args.no_restart:
                log(f"Đang restart service: {args.service}")
                restarted = service(["restart", args.service])
                if restarted.returncode:
                    raise RuntimeError("Không thể restart service: " + restarted.stdout.strip())
                log("Đã gửi lệnh restart; chờ service khởi động ổn định trong 3 giây...")
                time.sleep(3)
                healthy = service(["is-active", "--quiet", args.service])
                if healthy.returncode:
                    raise RuntimeError("Service không active sau cập nhật: " + healthy.stdout.strip())
                verify_managed_api()
                log(f"Service {args.service} đang active")
            else:
                log("Đã bỏ qua restart service theo tùy chọn --no-restart")
            try:
                rollback_archive = package_rollback(
                    rollback, "VBot_Program", old_release_date, old_version, manual_backup_limit
                )
            except Exception as package_error:
                rollback_archive = rollback
                log(f"Không thể nén rollback, thư mục backup được giữ nguyên: {package_error}", error=True)
            log(f"Cập nhật chương trình thành công. Backup rollback: {rollback_archive}")
            if active and getattr(args, 'verify_restart', False):
                try:
                    _remember_transaction(args, rollback_archive, web_args if web_source is not None else None)
                except (AttributeError, OSError, ValueError) as exc:
                    log(f"Không thể chuẩn bị tự khôi phục sau khi restart: {exc}", error=True)
        except (Exception, KeyboardInterrupt) as update_error:
            reason = "Người dùng đã dừng bằng Ctrl+C" if isinstance(update_error, KeyboardInterrupt) else str(update_error)
            log(f"Cập nhật bị dừng/lỗi: {reason}. Đang rollback chương trình và Config.json", error=True)
            rollback_errors = []
            try:
                rollback_transaction(rollback)
            except Exception as rollback_error:
                rollback_errors.append(f"mã nguồn: {rollback_error}")
                log(f"Rollback mã nguồn phát sinh lỗi: {rollback_error}", error=True)
            try:
                atomic_json_write(ROOT / "Config.json", read_json(rollback / "Config.json"))
                if (ROOT / ".vbot-managed-permissions").is_file():
                    apply_project_permissions(ROOT)
                log("Đã khôi phục Config.json cũ")
            except Exception as config_error:
                rollback_errors.append(f"Config.json: {config_error}")
                log(f"Rollback Config.json phát sinh lỗi: {config_error}", error=True)
            if not args.no_restart:
                restart_old = service(["restart", args.service])
                if restart_old.returncode:
                    rollback_errors.append(f"restart bản cũ: {restart_old.stdout.strip()}")
                    log(f"Không thể restart phiên bản cũ: {restart_old.stdout.strip()}", error=True)
            try:
                package_rollback(
                    rollback, "VBot_Program", old_release_date, old_version, manual_backup_limit
                )
            except Exception as package_error:
                rollback_errors.append(f"nén rollback: {package_error}")
                log(f"Không thể nén rollback; thư mục backup được giữ nguyên: {package_error}", error=True)
            detail = "; ".join(rollback_errors)
            if detail:
                raise RuntimeError(f"{reason} | Rollback chưa hoàn chỉnh: {detail}") from update_error
            raise


def update(args):
    if not args.apply and args.rollback is None:
        return _update(args)
    with upgrade_guard():
        if (ROOT / ".vbot-managed-permissions").is_file():
            apply_project_permissions(ROOT)
        return _update(args)

def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--repo", default="https://github.com/marion001/VBot_Offline")
    parser.add_argument("--branch", default=default_update_branch())
    parser.add_argument("--zip", help="Dùng gói ZIP local thay vì tải GitHub")
    parser.add_argument("--both", action="store_true", help="Cập nhật chương trình rồi WebUI từ cùng một ZIP")
    parser.add_argument("--web-keep", action="append", default=[])
    parser.add_argument("--web-backup-before-update", action="store_true", default=None)
    parser.add_argument("--web-backup-exclude", action="append", default=[])
    parser.add_argument("--web-backup-exclude-format", action="append", default=[])
    parser.add_argument("--timeout", type=int, default=60)
    parser.add_argument("--service", default="VBot_Offline.service")
    parser.add_argument("--keep", action="append", default=[], help="Tệp/thư mục tương đối cần giữ lại")
    parser.add_argument("--no-configured-keep", action="store_true", help="Không nạp danh sách giữ lại từ Config.json")
    parser.set_defaults(backup_before_update=None)
    parser.add_argument("--backup-before-update", dest="backup_before_update", action="store_true")
    parser.add_argument("--no-backup-before-update", dest="backup_before_update", action="store_false")
    parser.add_argument("--backup-exclude", action="append", default=[])
    parser.add_argument("--backup-exclude-format", action="append", default=[])
    parser.add_argument("--no-configured-backup-excludes", action="store_true")
    parser.add_argument(
        "--replace-json", action="append", default=[],
        help="Cho phép thay thế một JSON hiện có; dùng đường dẫn tương đối và có thể lặp lại",
    )
    parser.set_defaults(apply=True)
    parser.add_argument(
        "--check-only", dest="apply", action="store_false",
        help="Chỉ tải và kiểm tra gói, không cập nhật; mặc định công cụ cập nhật ngay",
    )
    parser.add_argument("--no-restart", action="store_true")
    parser.add_argument("--no-result-sound", action="store_true")
    parser.add_argument(
        "--start-sound", action="store_true",
        help="Phát hết âm báo bắt đầu trước khi tải và cài đặt; dùng cho WebUI khi VBot API không chạy",
    )
    parser.add_argument(
        "--rollback", nargs="?", const="latest", default=None, metavar="FILE",
        help="Khôi phục FILE backup; nếu không truyền FILE sẽ dùng bản .tar.gz mới nhất",
    )
    args = parser.parse_args()
    if args.both and args.rollback is not None:
        parser.error("Khôi phục riêng từng phần, không dùng --both cùng --rollback")
    check_only = not args.apply and args.rollback is None
    restart_required = not args.no_restart
    args.verify_restart = restart_required and args.rollback is None
    # Mọi đường cập nhật đều hoãn restart: kết quả, log và âm báo phải hoàn
    # tất trước. Update Manager hoặc fallback bên dưới sẽ restart cuối cùng.
    args.no_restart = True
    started_at = int(time.time())
    finishing = False
    try:
        if (not check_only and os.name == 'posix' and Path('/etc/armbian-release').is_file()
                and Path('/os_image_created.txt').is_file()
                and not (ROOT / '.vbot-managed-permissions').is_file()):
            subprocess.run(['bash', str(ROOT / 'resource/VBot_Permissions.sh'), '--recover'],
                           check=True, timeout=90)
        if args.start_sound and not check_only:
            if not play_result_sound(START_SOUND):
                raise RuntimeError("Không thể phát hết âm báo bắt đầu cập nhật")
        update(args)
        if check_only:
            log("Kiểm tra gói cập nhật hoàn tất; không ghi kết quả, không phát âm báo và không restart service")
            return 0
        result = {"target": "program", "status": "success", "message": "Cập nhật chương trình VBot thành công", "started_at": started_at, "finished_at": int(time.time()), "restart_required": restart_required, "service": args.service, "service_stopped_for_update": bool(getattr(args, "service_stopped_for_update", False)), "sound_notification": not args.no_result_sound}
        if args.both:
            result["message"] = "Cập nhật chương trình VBot và WebUI thành công"
        atomic_json_write(UPDATE_RESULT, result)
        _report_stage(result["status"], restart_required=restart_required)
        finishing = True
        finish_without_update_manager(result, restart_required, args.service)
        return 0
    except KeyboardInterrupt:
        if finishing:
            _report_stage("error")
            return 130
        log("Đã nhận Ctrl+C; dữ liệu tạm và marker cập nhật đã được dọn dẹp", error=True)
        result = {
            "target": "program",
            "status": "error",
            "message": "Cập nhật chương trình VBot đã bị dừng bởi người dùng",
            "started_at": started_at,
            "finished_at": int(time.time()),
            "restart_required": restart_required,
            "service": args.service,
            "service_stopped_for_update": bool(getattr(args, "service_stopped_for_update", False)),
            "sound_notification": not args.no_result_sound,
        }
        try:
            atomic_json_write(UPDATE_RESULT, result)
            _report_stage(result["status"], restart_required=restart_required)
            finish_without_update_manager(result, restart_required, args.service)
        except Exception as finish_error:
            log(f"Không thể phục hồi service sau khi updater bị dừng: {finish_error}", error=True)
        return 130
    except Exception as error:
        if finishing:
            _report_stage("error")
            log(f"Đã thay tệp nhưng chưa xác nhận được dịch vụ sau cập nhật: {error}", error=True)
            try:
                if _recover_failed_start(args):
                    _report_stage("restored")
                else:
                    log("Không đủ điều kiện tự khôi phục. Kiểm tra trạng thái service và nhật ký.", error=True)
            except Exception as recovery_error:
                log(f"Không thể hoàn tất tự khôi phục: {recovery_error}", error=True)
            return 1
        log(f"Lỗi cập nhật chương trình: {error}", error=True)
        if not args.apply and args.rollback is None:
            return 1
        result = {"target": "program", "status": "error", "message": f"Cập nhật chương trình VBot thất bại: {error}", "started_at": started_at, "finished_at": int(time.time()), "restart_required": restart_required, "service": args.service, "service_stopped_for_update": bool(getattr(args, "service_stopped_for_update", False)), "sound_notification": not args.no_result_sound}
        atomic_json_write(UPDATE_RESULT, result)
        _report_stage(result["status"], restart_required=restart_required)
        try:
            finish_without_update_manager(result, restart_required, args.service)
        except Exception as finish_error:
            log(f"Lỗi hoàn tất cập nhật: {finish_error}", error=True)
        return 1

if __name__ == "__main__":
    sys.exit(main())
