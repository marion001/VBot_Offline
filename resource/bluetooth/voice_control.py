#!/usr/bin/env python3
"""Quản lý lệnh giọng nói & hành động kết nối / ngắt kết nối thiết bị Bluetooth đã ghép đôi.

Hỗ trợ gán riêng câu lệnh kết nối / ngắt kết nối (có công tắc kích hoạt độc lập)
cho từng thiết bị Bluetooth đã kết nối trước đó.

Dùng chung cho:
- Chế độ từ khóa (Data_Processing.py)
- Chế độ AI (AI_Skill_Registry.py + AI_Action_Dispatcher.py)
- Lịch hẹn giờ (Scheduler.py / Scheduler.php)
- Kịch bản giọng nói (Voice_Routines.py / Voice_Routines.php)
- Giao diện WebUI (Bluetooth_Source.php)
"""
from difflib import SequenceMatcher
import json
import os
from pathlib import Path
import re
import subprocess
import sys
import tempfile
import threading
import time
import unicodedata

THIS_DIR = Path(__file__).resolve().parent
ROOT_DIR = THIS_DIR.parent.parent
CONFIG_PATH = THIS_DIR / "voice_commands.json"
BACKUP_DIR = ROOT_DIR / "html" / "Backup_Upgrade" / "Backup_Bluetooth_Voice"
SOURCE_MANAGER_PATH = THIS_DIR / "source_manager.py"
import platform as _plat
_ARM64_BT_SOURCE_BIN = THIS_DIR / "bin" / "arm64" / "vbot-bt-source-watch"
RUST_BT_SOURCE_BIN = _ARM64_BT_SOURCE_BIN if _plat.machine().lower() in ("aarch64", "arm64") and _ARM64_BT_SOURCE_BIN.is_file() else (THIS_DIR / "bin" / "vbot-bt-source-watch")
RUNTIME_STATUS_PATH = Path("/run/vbot-bt-source-status.json")

_MAC_RE = re.compile(r"^(?:[0-9A-Fa-f]{2}:){5}[0-9A-Fa-f]{2}$")
_TOKEN_RE = re.compile(r"^[0-9A-Fa-f]{12}$")
_BACKUP_NAME_RE = re.compile(r"^bt_voice_[0-9]{8}_[0-9]{6}_[a-f0-9]{8}\.json$")
_MAX_BACKUPS = 5

_PENDING_LOCK = threading.Lock()
_PENDING_CHOICES = {}
_PENDING_TTL_SECONDS = 30.0
_CONFIG_LOCK = threading.Lock()
_LOCK_FILE = Path("/run/lock/vbot-bluetooth-voice.lock")


class _ConfigFileLock:
    """Khóa tiến trình (fcntl.flock) + luồng cho mọi thao tác ghi voice_commands.json / backup."""
    def __init__(self):
        self._fp = None

    def __enter__(self):
        _CONFIG_LOCK.acquire()
        try:
            import fcntl
            _LOCK_FILE.parent.mkdir(parents=True, exist_ok=True)
            fp = open(_LOCK_FILE, "a")
            try:
                os.chmod(str(_LOCK_FILE), 0o666)
            except OSError:
                pass
            fcntl.flock(fp, fcntl.LOCK_EX)
            self._fp = fp
        except Exception:
            self._fp = None
        return self

    def __exit__(self, exc_type, exc, tb):
        try:
            if self._fp is not None:
                try:
                    import fcntl
                    fcntl.flock(self._fp, fcntl.LOCK_UN)
                except Exception:
                    pass
                try:
                    self._fp.close()
                except Exception:
                    pass
                self._fp = None
        finally:
            _CONFIG_LOCK.release()

DEFAULT_CONNECT_PHRASE = "kết nối bluetooth"
DEFAULT_DISCONNECT_PHRASE = "ngắt kết nối bluetooth"


def normalize_mac(mac):
    raw = str(mac or "").strip().upper()
    if _MAC_RE.fullmatch(raw):
        return raw
    if _TOKEN_RE.fullmatch(raw):
        return ":".join(raw[i:i + 2] for i in range(0, 12, 2))
    return ""


def mac_to_token(mac):
    norm = normalize_mac(mac)
    return norm.replace(":", "") if norm else ""


def token_to_mac(token):
    return normalize_mac(token)


def _strip_accents(text):
    text = unicodedata.normalize("NFC", str(text or ""))
    text = text.replace("đ", "d").replace("Đ", "d")
    decomposed = unicodedata.normalize("NFD", text)
    return "".join(ch for ch in decomposed if unicodedata.category(ch) != "Mn")


def normalize_text(text):
    s = unicodedata.normalize("NFC", str(text or "")).casefold()
    s = re.sub(r"[^\w\s]", " ", s, flags=re.UNICODE)
    return re.sub(r"\s+", " ", s).strip()


def normalize_ascii(text):
    return normalize_text(_strip_accents(text))


def _sanitize_phrase(raw):
    lines = []
    total = 0
    for line in re.split(r"\r\n|\r|\n", str(raw or "")):
        cleaned = re.sub(r"[ \t]+", " ", line).strip()
        if not cleaned:
            continue
        add_len = len(cleaned) + (1 if lines else 0)
        if total + add_len > 500:
            remain = 500 - total - (1 if lines else 0)
            if remain > 0:
                lines.append(cleaned[:remain].strip())
            break
        lines.append(cleaned)
        total += add_len
    return "\n".join(lines)


def _sanitize_device_entry(raw):
    if not isinstance(raw, dict):
        return None
    mac = normalize_mac(raw.get("mac", ""))
    if not mac:
        return None
    name = str(raw.get("name", "") or "").strip()[:120] or mac
    role = str(raw.get("role", "") or "").strip().lower()
    if role not in ("", "output", "input", "auto"):
        role = ""
    conn_phrase = _sanitize_phrase(raw.get("connect_phrase", ""))
    disc_phrase = _sanitize_phrase(raw.get("disconnect_phrase", ""))
    conn_active = bool(raw.get("connect_active", False)) and bool(conn_phrase)
    disc_active = bool(raw.get("disconnect_active", False)) and bool(disc_phrase)
    return {
        "mac": mac,
        "name": name,
        "role": role,
        "connect_active": conn_active,
        "connect_phrase": conn_phrase,
        "disconnect_active": disc_active,
        "disconnect_phrase": disc_phrase,
    }


def _migrate_v1_to_v2(raw):
    """Chuyển đổi cấu hình v1 (connect/disconnect đơn) sang v2 (danh sách devices)."""
    by_mac = {}
    for side in ("connect", "disconnect"):
        entry = raw.get(side)
        if not isinstance(entry, dict):
            continue
        mac = normalize_mac(entry.get("mac", ""))
        if not mac:
            continue
        row = by_mac.setdefault(mac, {
            "mac": mac,
            "name": str(entry.get("name") or mac).strip()[:120],
            "role": str(entry.get("role") or "").strip().lower(),
            "connect_active": False,
            "connect_phrase": "",
            "disconnect_active": False,
            "disconnect_phrase": "",
        })
        if entry.get("name"):
            row["name"] = str(entry["name"]).strip()[:120]
        if entry.get("role"):
            row["role"] = str(entry["role"]).strip().lower()
        row[f"{side}_active"] = bool(entry.get("active", False))
        row[f"{side}_phrase"] = _sanitize_phrase(entry.get("phrase", ""))
    devices = []
    for item in by_mac.values():
        clean = _sanitize_device_entry(item)
        if clean is not None:
            devices.append(clean)
    return {"version": 2, "devices": devices}


_VOICE_BINDINGS_CACHE = {"sig": None, "data": None}
_VBOT_CONFIG_THRESHOLD_CACHE = {"sig": None, "value": None}
VBOT_CONFIG_PATH = ROOT_DIR / "Config.json"
DEFAULT_MINIMUM_THRESHOLD = 0.95


def _clamp_threshold(value, default=DEFAULT_MINIMUM_THRESHOLD):
    try:
        v = float(value)
    except (TypeError, ValueError):
        v = float(default)
    return round(max(0.50, min(1.00, v)), 2)


def get_voice_command_threshold(fallback=DEFAULT_MINIMUM_THRESHOLD):
    """Đọc bluetooth.voice_command_threshold từ Config.json (cache theo mtime/size)."""
    try:
        if VBOT_CONFIG_PATH.is_file():
            st = VBOT_CONFIG_PATH.stat()
            sig = (str(VBOT_CONFIG_PATH), st.st_mtime_ns, st.st_size)
        else:
            sig = (str(VBOT_CONFIG_PATH), -1, -1)
    except OSError:
        sig = None
    if sig is not None and _VBOT_CONFIG_THRESHOLD_CACHE["sig"] == sig:
        cached_val = _VBOT_CONFIG_THRESHOLD_CACHE["value"]
        return _clamp_threshold(cached_val, fallback) if cached_val is not None else _clamp_threshold(fallback)
    raw_val = None
    try:
        if VBOT_CONFIG_PATH.is_file():
            cfg = json.loads(VBOT_CONFIG_PATH.read_text(encoding="utf-8-sig"))
            if isinstance(cfg, dict):
                bt = cfg.get("bluetooth")
                if isinstance(bt, dict) and bt.get("voice_command_threshold") is not None:
                    raw_val = _clamp_threshold(bt.get("voice_command_threshold"), fallback)
    except Exception:
        raw_val = None
    if sig is not None:
        _VBOT_CONFIG_THRESHOLD_CACHE["sig"] = sig
        _VBOT_CONFIG_THRESHOLD_CACHE["value"] = raw_val
    return raw_val if raw_val is not None else _clamp_threshold(fallback)


def _split_phrase_variants(raw_phrase):
    """Tách nhiều biến thể câu lệnh theo từng dòng (xuống dòng) hoặc dấu phẩy (,), chấm phẩy (;)."""
    text = str(raw_phrase or "")
    parts = []
    seen = set()
    for seg in re.split(r"[\r\n,;]+", text):
        asc = normalize_ascii(seg)
        if asc and asc not in seen:
            seen.add(asc)
            parts.append((asc, seg.strip()))
    return parts


def _string_similarity(a, b):
    try:
        import Levenshtein as _lev
        return float(_lev.ratio(a, b))
    except Exception:
        import difflib as _dl
        return float(_dl.SequenceMatcher(None, a, b).ratio())


def _query_action_direction(asc_text, norm_text=""):
    """Phân biệt chiều hành động ngắt vs kết nối (giống Home Assistant action lock) để không bao giờ khớp mờ chéo chiều."""
    toks = set(asc_text.split())
    norm_toks = set(str(norm_text or "").split())
    if (
        toks & {"ngat", "tat", "huy", "ngung", "disconnect"}
        or "dừng" in norm_toks
        or "dung lai" in asc_text
        or "dung phat" in asc_text
        or "dung ket noi" in asc_text
        or "bo ket noi" in asc_text
        or "ngat ket noi" in asc_text
    ):
        return "disconnect"
    if (
        "ket noi" in asc_text
        or "ghep noi" in asc_text
        or "noi bluetooth" in asc_text
        or "connect" in asc_text
        or toks & {"bat", "mo"}
    ):
        return "connect"
    return None


def load_voice_bindings():
    try:
        if CONFIG_PATH.is_file():
            st = CONFIG_PATH.stat()
            sig = (str(CONFIG_PATH), st.st_mtime_ns, st.st_size)
        else:
            sig = (str(CONFIG_PATH), -1, -1)
    except OSError:
        sig = None
    if sig is not None and _VOICE_BINDINGS_CACHE["sig"] == sig and isinstance(_VOICE_BINDINGS_CACHE["data"], dict):
        cached = _VOICE_BINDINGS_CACHE["data"]
        file_th = _clamp_threshold(cached.get("_file_threshold", DEFAULT_MINIMUM_THRESHOLD))
        return {
            "version": cached.get("version", 2),
            "minimum_threshold": get_voice_command_threshold(file_th),
            "devices": [dict(d) for d in cached.get("devices", [])],
        }

    data = {}
    try:
        if CONFIG_PATH.is_file():
            raw = json.loads(CONFIG_PATH.read_text(encoding="utf-8-sig"))
            if isinstance(raw, dict):
                data = raw
    except Exception:
        data = {}

    file_th = _clamp_threshold(data.get("minimum_threshold", DEFAULT_MINIMUM_THRESHOLD))
    min_th = get_voice_command_threshold(file_th)
    if isinstance(data.get("devices"), list):
        devices = []
        seen = set()
        for item in data["devices"]:
            clean = _sanitize_device_entry(item)
            if clean is None or clean["mac"] in seen:
                continue
            seen.add(clean["mac"])
            devices.append(clean)
        result = {"version": 2, "_file_threshold": file_th, "devices": devices}
    elif "connect" in data or "disconnect" in data:
        result = _migrate_v1_to_v2(data)
        result["_file_threshold"] = file_th
    else:
        result = {"version": 2, "_file_threshold": file_th, "devices": []}

    if sig is not None:
        _VOICE_BINDINGS_CACHE["sig"] = sig
        _VOICE_BINDINGS_CACHE["data"] = result
    return {
        "version": result.get("version", 2),
        "minimum_threshold": min_th,
        "devices": [dict(d) for d in result.get("devices", [])],
    }


def _write_bindings_atomic(data):
    CONFIG_PATH.parent.mkdir(parents=True, exist_ok=True)
    tmp_name = None
    try:
        with tempfile.NamedTemporaryFile(mode="w", encoding="utf-8", dir=str(CONFIG_PATH.parent), delete=False) as f:
            tmp_name = f.name
            json.dump(data, f, ensure_ascii=False, indent=2)
            f.write("\n")
        try:
            os.chmod(tmp_name, 0o666)
        except OSError:
            pass
        try:
            if hasattr(os, "geteuid") and os.geteuid() == 0:
                owner = CONFIG_PATH.parent.stat()
                os.chown(tmp_name, owner.st_uid, owner.st_gid)
        except OSError:
            pass
        os.replace(tmp_name, CONFIG_PATH)
        tmp_name = None
    finally:
        if tmp_name and os.path.exists(tmp_name):
            try:
                os.unlink(tmp_name)
            except OSError:
                pass


def _validate_devices_list(devices):
    """Kiểm tra hợp lệ & chống trùng câu lệnh đang kích hoạt giữa các thiết bị."""
    active_phrases = {}
    for entry in devices:
        c_act = bool(entry.get("connect_active"))
        d_act = bool(entry.get("disconnect_active"))
        c_vars = _split_phrase_variants(entry.get("connect_phrase", ""))
        d_vars = _split_phrase_variants(entry.get("disconnect_phrase", ""))
        if c_act and not c_vars:
            raise ValueError("Vui lòng nhập câu lệnh kết nối khi bật kích hoạt.")
        if d_act and not d_vars:
            raise ValueError("Vui lòng nhập câu lệnh ngắt kết nối khi bật kích hoạt.")
        c_set = {a for a, _ in c_vars}
        d_set = {a for a, _ in d_vars}
        if c_act and d_act and (c_set & d_set):
            raise ValueError("Câu lệnh kết nối và câu lệnh ngắt kết nối của cùng thiết bị không được trùng nhau.")
        for active, variants, label in ((c_act, c_vars, "kết nối"), (d_act, d_vars, "ngắt kết nối")):
            if not active:
                continue
            for ph_asc, ph_raw in variants:
                existing = active_phrases.get(ph_asc)
                if existing is not None:
                    other_name, other_label = existing
                    raise ValueError(
                        f"Câu lệnh {label} '{ph_raw}' "
                        f"đang trùng với câu lệnh {other_label} đã kích hoạt của thiết bị {other_name}."
                    )
                active_phrases[ph_asc] = (entry["name"], label)


def save_voice_bindings(payload):
    """Lưu toàn bộ danh sách cấu hình (v2)."""
    with _ConfigFileLock():
        return _save_voice_bindings_unlocked(payload)


def _save_voice_bindings_unlocked(payload):
    raw_list = (payload or {}).get("devices")
    if not isinstance(raw_list, list):
        if isinstance(payload, dict) and ("connect" in payload or "disconnect" in payload):
            migrated = _migrate_v1_to_v2(payload)
            raw_list = migrated["devices"]
        else:
            raw_list = []
    if len(raw_list) > 64:
        raise ValueError("Chỉ hỗ trợ tối đa 64 thiết bị Bluetooth được gán câu lệnh.")

    paired = {d["mac"]: d for d in list_paired_devices()}
    devices = []
    seen = set()
    for item in raw_list:
        clean = _sanitize_device_entry(item)
        if clean is None:
            continue
        if clean["mac"] in seen:
            continue
        seen.add(clean["mac"])
        if clean["mac"] in paired:
            p_dev = paired[clean["mac"]]
            if not clean["name"] or clean["name"] == clean["mac"]:
                clean["name"] = p_dev.get("name") or clean["mac"]
            if not clean["role"]:
                clean["role"] = "output" if p_dev.get("audio_sink") else ("input" if p_dev.get("audio_source") else "auto")
        devices.append(clean)
    _validate_devices_list(devices)
    min_th = _clamp_threshold((payload or {}).get("minimum_threshold", load_voice_bindings().get("minimum_threshold", DEFAULT_MINIMUM_THRESHOLD)))
    result = {"version": 2, "minimum_threshold": min_th, "devices": devices}
    _write_bindings_atomic(result)
    return result


def save_minimum_threshold(value):
    """Lưu riêng ngưỡng khớp câu lệnh Bluetooth (0.50–1.00, giống Home Assistant)."""
    th = _clamp_threshold(value)
    with _ConfigFileLock():
        current = load_voice_bindings()
        result = {"version": 2, "minimum_threshold": th, "devices": list(current["devices"])}
        _write_bindings_atomic(result)
        return result


def upsert_device_binding(entry_payload, original_mac=""):
    """Thêm mới hoặc cập nhật 1 thiết bị trong danh sách gán câu lệnh."""
    if not isinstance(entry_payload, dict):
        raise ValueError("Dữ liệu cấu hình thiết bị Bluetooth không hợp lệ.")
    mac = normalize_mac(entry_payload.get("mac", ""))
    if not mac:
        raise ValueError("Vui lòng chọn thiết bị Bluetooth hợp lệ.")
    conn_active = bool(entry_payload.get("connect_active", False))
    disc_active = bool(entry_payload.get("disconnect_active", False))
    conn_phrase = _sanitize_phrase(entry_payload.get("connect_phrase", ""))
    disc_phrase = _sanitize_phrase(entry_payload.get("disconnect_phrase", ""))
    if conn_active and not conn_phrase:
        raise ValueError("Vui lòng nhập câu lệnh kết nối khi bật Kích hoạt.")
    if disc_active and not disc_phrase:
        raise ValueError("Vui lòng nhập câu lệnh ngắt kết nối khi bật Kích hoạt.")
    if not conn_phrase and not disc_phrase:
        raise ValueError("Vui lòng nhập ít nhất một câu lệnh kết nối hoặc ngắt kết nối.")

    paired = {d["mac"]: d for d in list_paired_devices()}
    orig_norm = normalize_mac(original_mac)
    with _ConfigFileLock():
        current = load_voice_bindings()
        devices = list(current["devices"])

        if orig_norm and orig_norm != mac and any(r["mac"] == mac for r in devices):
            conflict = next((r for r in devices if r["mac"] == mac), {})
            raise ValueError(
                f"Thiết bị {conflict.get('name') or mac} ({mac}) đã có trong danh sách gán câu lệnh. "
                "Hãy chọn Sửa trực tiếp dòng của thiết bị đó thay vì ghi đè."
            )

        existing_old = next((d for d in devices if d["mac"] == (orig_norm or mac)), None)
        name = str(entry_payload.get("name") or "").strip()[:120]
        role = str(entry_payload.get("role") or "").strip().lower()
        if mac in paired:
            p_dev = paired[mac]
            name = p_dev.get("name") or name or mac
            role = "output" if p_dev.get("audio_sink") else ("input" if p_dev.get("audio_source") else (role or "auto"))
        elif existing_old is not None and existing_old["mac"] == mac:
            name = name or existing_old.get("name") or mac
            role = role or existing_old.get("role") or "auto"
        else:
            name = name or mac
            if role not in ("output", "input", "auto"):
                role = "auto"

        new_entry = {
            "mac": mac,
            "name": name,
            "role": role,
            "connect_active": conn_active,
            "connect_phrase": conn_phrase,
            "disconnect_active": disc_active,
            "disconnect_phrase": disc_phrase,
        }

        updated = []
        replaced = False
        for row in devices:
            if orig_norm and row["mac"] == orig_norm:
                if not replaced:
                    updated.append(new_entry)
                    replaced = True
                continue
            if row["mac"] == mac:
                if not replaced:
                    updated.append(new_entry)
                    replaced = True
                continue
            updated.append(row)
        if not replaced:
            if len(updated) >= 64:
                raise ValueError("Chỉ hỗ trợ tối đa 64 thiết bị Bluetooth được gán câu lệnh.")
            updated.append(new_entry)

        _validate_devices_list(updated)
        result = {"version": 2, "minimum_threshold": current.get("minimum_threshold", DEFAULT_MINIMUM_THRESHOLD), "devices": updated}
        _write_bindings_atomic(result)
        return result, new_entry


def delete_device_binding(mac):
    target_mac = normalize_mac(mac)
    if not target_mac:
        raise ValueError("Địa chỉ MAC thiết bị Bluetooth không hợp lệ.")
    with _ConfigFileLock():
        current = load_voice_bindings()
        before = len(current["devices"])
        remaining = [d for d in current["devices"] if d["mac"] != target_mac]
        if len(remaining) == before:
            raise ValueError("Không tìm thấy thiết bị trong danh sách câu lệnh đã lưu.")
        result = {"version": 2, "minimum_threshold": current.get("minimum_threshold", DEFAULT_MINIMUM_THRESHOLD), "devices": remaining}
        _write_bindings_atomic(result)
        return result


def _read_status_snapshot():
    try:
        if RUNTIME_STATUS_PATH.is_file():
            raw = json.loads(RUNTIME_STATUS_PATH.read_text(encoding="utf-8", errors="ignore"))
            if isinstance(raw, dict) and isinstance(raw.get("devices"), list):
                return raw
    except Exception:
        pass
    return None


def _run_source_manager(args, timeout=25):
    args_list = list(args)
    use_rust_bin = (
        os.environ.get("VBOT_USE_PYTHON_BT_WATCH", "").strip().lower() not in ("1", "true", "yes")
        and RUST_BT_SOURCE_BIN.is_file()
        and os.access(str(RUST_BT_SOURCE_BIN), os.X_OK)
        and args_list
        and args_list[0] in ("status", "connect", "select", "disconnect", "device_disconnect", "sink_connect", "sink_disconnect", "local", "autoconnect")
    )
    if args_list == ["status"]:
        cmd = [sys.executable, str(SOURCE_MANAGER_PATH), "status"]
        use_rust_bin = False
    elif use_rust_bin:
        cmd = ["sudo", "-n", str(RUST_BT_SOURCE_BIN)] + args_list + ["--root", str(ROOT_DIR)]
    else:
        cmd = ["sudo", "-n", "python3", str(SOURCE_MANAGER_PATH)] + args_list
    try:
        proc = subprocess.run(cmd, capture_output=True, text=True, timeout=timeout, check=False)
        if use_rust_bin and proc.returncode != 0:
            err_low = (proc.stderr or "").lower()
            if "password" in err_low or "not allowed" in err_low or "no such file" in err_low:
                fallback_cmd = ["sudo", "-n", "python3", str(SOURCE_MANAGER_PATH)] + args_list
                proc = subprocess.run(fallback_cmd, capture_output=True, text=True, timeout=timeout, check=False)
    except subprocess.TimeoutExpired:
        return False, "Hết thời gian chờ thao tác Bluetooth.", None
    except OSError as error:
        return False, f"Không chạy được trình quản lý Bluetooth: {error}", None
    out = (proc.stdout or "").strip()
    try:
        data = json.loads(out) if out else None
    except ValueError:
        data = None
    if isinstance(data, dict):
        ok = bool(data.get("success", proc.returncode == 0))
        msg = str(data.get("message") or "").strip()
        return ok, msg, data
    if proc.returncode == 0:
        return True, "", None
    err = (proc.stderr or out or "Thao tác Bluetooth thất bại").strip()
    return False, err, None


def _get_dbus_rs():
    try:
        import importlib.util as _ilu
        import sys as _sys
        mod = _sys.modules.get("_vbot_dbus_rs_mod")
        if mod is not None:
            return mod
        rs_path = ROOT_DIR / "resource" / "tools" / "dbus_rs.py"
        if rs_path.is_file():
            spec = _ilu.spec_from_file_location("_vbot_dbus_rs_mod", str(rs_path))
            if spec is not None and spec.loader is not None:
                mod = _ilu.module_from_spec(spec)
                try:
                    spec.loader.exec_module(mod)
                except Exception:
                    return None
                _sys.modules["_vbot_dbus_rs_mod"] = mod
                return mod
    except Exception:
        pass
    return None


def _read_bluez_paired_fallback():
    """Đọc trực tiếp BlueZ + BlueALSA ObjectManager qua Rust libvbot_dbus_rs.so (0 fork, ~3ms)."""
    try:
        mod = _get_dbus_rs()
        if mod is not None and hasattr(mod, "call_void_reply_json"):
            ok, objs = mod.call_void_reply_json("org.bluez", "/", "org.freedesktop.DBus.ObjectManager", "GetManagedObjects", timeout_ms=4000)
            if ok and isinstance(objs, dict):
                out_connected = set()
                in_connected = set()
                ok_ba, ba_objs = mod.call_void_reply_json("org.bluealsa", "/org/bluealsa", "org.freedesktop.DBus.ObjectManager", "GetManagedObjects", timeout_ms=2500)
                if ok_ba and isinstance(ba_objs, dict):
                    for _ba_path, ba_ifaces in ba_objs.items():
                        pcm = ba_ifaces.get("org.bluealsa.PCM1") if isinstance(ba_ifaces, dict) else None
                        if not isinstance(pcm, dict):
                            continue
                        dev_path = str(pcm.get("Device") or "")
                        mode = str(pcm.get("Mode") or "").lower()
                        transport = str(pcm.get("Transport") or "").upper()
                        if "A2DP" not in transport or not dev_path:
                            continue
                        if mode == "sink":
                            out_connected.add(dev_path)
                        elif mode == "source":
                            in_connected.add(dev_path)
                rows = []
                for path, ifaces in objs.items():
                    dev = ifaces.get("org.bluez.Device1") if isinstance(ifaces, dict) else None
                    if not isinstance(dev, dict):
                        continue
                    paired = bool(dev.get("Paired", False))
                    connected = bool(dev.get("Connected", False))
                    if not (paired or connected):
                        continue
                    mac = normalize_mac(dev.get("Address", ""))
                    if not mac:
                        continue
                    uuids = [str(u).lower() for u in (dev.get("UUIDs") or [])]
                    rows.append({
                        "mac": mac,
                        "name": str(dev.get("Alias") or dev.get("Name") or mac).strip(),
                        "paired": paired,
                        "connected": connected,
                        "audio_sink": "0000110b-0000-1000-8000-00805f9b34fb" in uuids,
                        "audio_source": "0000110a-0000-1000-8000-00805f9b34fb" in uuids,
                        "output_connected": path in out_connected,
                        "input_connected": path in in_connected,
                        "path": path,
                    })
                rows.sort(key=lambda d: (not d["connected"], d["name"].casefold(), d["mac"]))
                return rows
    except Exception:
        pass
    return []


def list_paired_devices(force_live=False):
    """Chỉ trả về các thiết bị Bluetooth đã ghép đôi / đã từng kết nối trước đó."""
    if force_live:
        # Ưu tiên đọc trực tiếp qua libvbot_dbus_rs.so (0 fork, 0 sudo, <10ms)
        live_rows = _read_bluez_paired_fallback()
        if live_rows:
            return live_rows
    snap = None
    if force_live:
        ok, _msg, data = _run_source_manager(["status"], timeout=_VOICE_STATUS_PROC_TIMEOUT)
        if ok and isinstance(data, dict) and isinstance(data.get("devices"), list):
            snap = data
    if snap is None:
        snap = _read_status_snapshot()
    if snap is not None:
        rows = []
        for item in snap.get("devices") or []:
            if not isinstance(item, dict):
                continue
            if not (item.get("paired") or item.get("connected")):
                continue
            mac = normalize_mac(item.get("mac", ""))
            if not mac:
                continue
            rows.append({
                "mac": mac,
                "name": str(item.get("name") or mac).strip(),
                "paired": bool(item.get("paired")),
                "connected": bool(item.get("connected")),
                "audio_sink": bool(item.get("audio_sink")),
                "audio_source": bool(item.get("audio_source")),
                "output_connected": bool(item.get("output_connected")),
                "input_connected": bool(item.get("input_connected")),
                "path": str(item.get("path") or ""),
            })
        rows.sort(key=lambda d: (not d["connected"], d["name"].casefold(), d["mac"]))
        return rows
    return _read_bluez_paired_fallback()


def _is_device_connected(dev):
    return bool(dev.get("connected") or dev.get("output_connected") or dev.get("input_connected"))


_VOICE_CONNECT_BLUEZ_TIMEOUT = 10
_VOICE_CONNECT_PROC_TIMEOUT = 16
_VOICE_DISCONNECT_PROC_TIMEOUT = 15
_VOICE_STATUS_PROC_TIMEOUT = 8


def _humanize_bt_error(raw_msg, name, action="connect"):
    """Việt hóa gọn các mã lỗi BlueZ / D-Bus / timeout thành câu đọc TTS tự nhiên."""
    raw = str(raw_msg or "").strip()
    low = raw.casefold()
    dev_label = str(name or "Bluetooth").strip()

    if any(tok in low for tok in ("giới hạn", "đang có ")):
        return raw
    if "đang chạy" in low and "thao tác bluetooth" in low:
        return "Hệ thống đang bận thực hiện một thao tác Bluetooth khác, vui lòng thử lại sau vài giây."
    if any(tok in low for tok in (
        "page-timeout", "page timeout", "host is down", "no route to host",
        "timed out", "timeout", "noreply", "hết thời gian chờ",
    )):
        if action == "disconnect":
            return f"Hết thời gian chờ khi ngắt kết nối thiết bị Bluetooth {dev_label}, vui lòng thử lại."
        return f"Không thể kết nối thiết bị Bluetooth {dev_label}, có thể thiết bị đang tắt nguồn, đang bận, có kết nối khác hoặc ở quá xa không phản hồi."
    if any(tok in low for tok in (
        "refused", "busy", "inprogress", "in progress", "create-socket",
        "connection aborted", "resource temporarily unavailable", "software caused connection abort",
        "already connected", "already exists",
    )):
        if action == "disconnect":
            return f"Thiết bị Bluetooth {dev_label} đang bận, chưa thể ngắt kết nối ngay."
        return f"Không thể kết nối thiết bị Bluetooth {dev_label}, có thể thiết bị đang bận hoặc đang kết nối với thiết bị khác."
    if any(tok in low for tok in (
        "profile-unavailable", "protocol not available", "not available",
        "không công bố hỗ trợ", "không hỗ trợ", "đã tắt trong cấu hình",
    )):
        return f"Thiết bị Bluetooth {dev_label} hiện không hỗ trợ kết nối âm thanh hoặc chức năng Bluetooth tương ứng đang tắt."
    if any(tok in low for tok in (
        "authentication", "not paired", "not authorized", "chưa ghép đôi", "hãy ghép đôi", "link key",
    )):
        return f"Thiết bị Bluetooth {dev_label} chưa sẵn sàng hoặc đã mất thông tin ghép đôi, vui lòng ghép đôi lại trên giao diện Web."

    # Nếu lỗi là chuỗi kỹ thuật D-Bus/tiếng Anh thì chuyển sang câu Việt hóa tự nhiên cho TTS
    if not raw or any(tok in low for tok in ("org.bluez", "org.freedesktop", "dbus", "br-connection", "traceback", "errno")):
        if action == "disconnect":
            return f"Không thể ngắt kết nối thiết bị Bluetooth {dev_label}, vui lòng thử lại sau."
        return f"Không thể kết nối thiết bị Bluetooth {dev_label}, có thể thiết bị đang tắt nguồn, ở quá xa hoặc đang kết nối với thiết bị khác."

    if action == "disconnect":
        return f"Không thể ngắt kết nối thiết bị Bluetooth {dev_label}: {raw}"
    return f"Không thể kết nối thiết bị Bluetooth {dev_label}: {raw}"


def connect_device_by_mac(mac, preferred_role=None, fallback_name="", devices=None):
    target_mac = normalize_mac(mac)
    if not target_mac:
        return False, "Địa chỉ MAC thiết bị Bluetooth không hợp lệ.", None
    if devices is None:
        devices = list_paired_devices(force_live=True)
    dev = next((d for d in devices if d["mac"] == target_mac), None)
    if dev is None or not dev.get("paired"):
        if fallback_name:
            return False, f"Thiết bị Bluetooth {fallback_name} hiện không khả dụng trên hệ thống (chưa ghép đôi hoặc đã bị xóa).", None
        return False, "Thiết bị Bluetooth này chưa được ghép đôi trước đó hoặc đã bị xóa; chỉ hỗ trợ kết nối thiết bị đã từng kết nối.", None

    name = dev["name"]
    role = (preferred_role or "").strip().lower()
    if dev.get("audio_sink") and role != "input":
        if dev.get("output_connected"):
            return True, f"Thiết bị Bluetooth {name} đang được kết nối sẵn.", dev
        ok, msg, _data = _run_source_manager(
            ["select", f"--mac={target_mac}", "--enabled=0", f"--connect-timeout={_VOICE_CONNECT_BLUEZ_TIMEOUT}"],
            timeout=_VOICE_CONNECT_PROC_TIMEOUT,
        )
        if ok:
            return True, f"Đã kết nối thiết bị Bluetooth {name}.", dev
        return False, _humanize_bt_error(msg, name, action="connect"), dev

    if dev.get("audio_source"):
        if dev.get("input_connected"):
            return True, f"Thiết bị Bluetooth {name} đang được kết nối sẵn.", dev
        ok, msg, _data = _run_source_manager(
            ["sink_connect", f"--mac={target_mac}", "--enabled=0", f"--connect-timeout={_VOICE_CONNECT_BLUEZ_TIMEOUT}"],
            timeout=_VOICE_CONNECT_PROC_TIMEOUT,
        )
        if ok:
            return True, f"Đã kết nối thiết bị Bluetooth {name}.", dev
        return False, _humanize_bt_error(msg, name, action="connect"), dev

    try:
        rs_mod = _get_dbus_rs()
        if rs_mod is not None and dev.get("path"):
            if hasattr(rs_mod, "call_method_ex"):
                ok_c, err_c = rs_mod.call_method_ex("org.bluez", dev["path"], "org.bluez.Device1", "Connect", timeout_ms=_VOICE_CONNECT_BLUEZ_TIMEOUT * 1000)
                if ok_c:
                    return True, f"Đã kết nối thiết bị Bluetooth {name}.", dev
                return False, _humanize_bt_error(err_c, name, action="connect"), dev
            if rs_mod.call_void("org.bluez", dev["path"], "org.bluez.Device1", "Connect", timeout_ms=_VOICE_CONNECT_BLUEZ_TIMEOUT * 1000):
                return True, f"Đã kết nối thiết bị Bluetooth {name}.", dev
    except Exception as err:
        return False, _humanize_bt_error(str(err), name, action="connect"), dev
    return False, _humanize_bt_error("", name, action="connect"), dev


def disconnect_device_by_mac(mac, fallback_name="", devices=None):
    target_mac = normalize_mac(mac)
    if not target_mac:
        return False, "Địa chỉ MAC thiết bị Bluetooth không hợp lệ.", None
    if devices is None:
        devices = list_paired_devices(force_live=True)
    dev = next((d for d in devices if d["mac"] == target_mac), None)
    if dev is None:
        if fallback_name:
            return False, f"Thiết bị Bluetooth {fallback_name} hiện không khả dụng trên hệ thống (đã bị xóa).", None
        return False, "Không tìm thấy thiết bị Bluetooth đã lưu trên hệ thống.", None
    name = dev["name"]
    if not _is_device_connected(dev):
        return True, f"Thiết bị Bluetooth {name} hiện không kết nối.", dev
    ok, msg, _data = _run_source_manager(["device_disconnect", f"--mac={target_mac}", "--enabled=0"], timeout=_VOICE_DISCONNECT_PROC_TIMEOUT)
    if ok:
        return True, f"Đã ngắt kết nối thiết bị Bluetooth {name}.", dev
    return False, _humanize_bt_error(msg, name, action="disconnect"), dev


def _match_devices(query, candidates):
    q_norm = normalize_text(query)
    q_asc = normalize_ascii(query)
    if not q_asc:
        return []
    scored = []
    for dev in candidates:
        name = dev.get("name") or ""
        n_norm = normalize_text(name)
        n_asc = normalize_ascii(name)
        mac_clean = dev.get("mac", "").lower()
        if q_norm == n_norm or q_asc == n_asc or q_asc == mac_clean.replace(":", ""):
            scored.append((1.0, dev))
            continue
        if q_asc in n_asc or n_asc in q_asc:
            ratio = min(len(q_asc), len(n_asc)) / max(1, max(len(q_asc), len(n_asc)))
            scored.append((0.80 + 0.19 * ratio, dev))
            continue
        q_tokens = set(q_asc.split())
        n_tokens = set(n_asc.split())
        if q_tokens and n_tokens and (q_tokens.issubset(n_tokens) or n_tokens.issubset(q_tokens)):
            scored.append((0.82, dev))
            continue
        sim = SequenceMatcher(None, q_asc, n_asc).ratio()
        if sim >= 0.62:
            scored.append((sim, dev))
    scored.sort(key=lambda item: -item[0])
    if not scored:
        return []
    top_score = scored[0][0]
    if top_score >= 0.98:
        return [d for s, d in scored if s >= 0.98]
    if len(scored) == 1 or (top_score - scored[1][0]) >= 0.12:
        return [scored[0][1]]
    return [d for s, d in scored if top_score - s < 0.12]


def _format_device_names(devices):
    return ", ".join(d["name"] for d in devices[:6])


def _set_pending(session_key, action, candidates):
    with _PENDING_LOCK:
        _PENDING_CHOICES[session_key or "default"] = {
            "action": action,
            "candidates": list(candidates),
            "expires_at": time.monotonic() + _PENDING_TTL_SECONDS,
        }


def clear_pending_clarification(session_key=None):
    with _PENDING_LOCK:
        if session_key is None:
            _PENDING_CHOICES.clear()
        else:
            _PENDING_CHOICES.pop(session_key, None)


def has_pending_clarification(session_key="default"):
    now = time.monotonic()
    with _PENDING_LOCK:
        entry = _PENDING_CHOICES.get(session_key or "default")
        if not entry:
            return False
        if now > entry["expires_at"]:
            _PENDING_CHOICES.pop(session_key or "default", None)
            return False
        return True


def list_devices_with_bindings(force_live=False):
    """Gộp danh sách thiết bị đã ghép đôi trên hệ thống với danh sách đã gán câu lệnh trong Bluetooth_Source.php."""
    paired = list_paired_devices(force_live=force_live)
    bindings = load_voice_bindings()
    paired_by_mac = {d["mac"]: d for d in paired}
    bound_by_mac = {d["mac"]: d for d in (bindings.get("devices") or [])}

    rows = []
    seen = set()
    for d in paired:
        mac = d["mac"]
        seen.add(mac)
        b = bound_by_mac.get(mac, {})
        rows.append({
            "mac": mac,
            "name": d["name"],
            "available": True,
            "paired": bool(d.get("paired")),
            "connected": _is_device_connected(d),
            "role": "output" if d.get("audio_sink") else ("input" if d.get("audio_source") else b.get("role", "auto")),
            "connect_active": bool(b.get("connect_active", False)),
            "connect_phrase": str(b.get("connect_phrase", "") or ""),
            "disconnect_active": bool(b.get("disconnect_active", False)),
            "disconnect_phrase": str(b.get("disconnect_phrase", "") or ""),
        })
    for mac, b in bound_by_mac.items():
        if mac in seen:
            continue
        rows.append({
            "mac": mac,
            "name": b.get("name") or mac,
            "available": False,
            "paired": False,
            "connected": False,
            "role": b.get("role") or "auto",
            "connect_active": bool(b.get("connect_active", False)),
            "connect_phrase": str(b.get("connect_phrase", "") or ""),
            "disconnect_active": bool(b.get("disconnect_active", False)),
            "disconnect_phrase": str(b.get("disconnect_phrase", "") or ""),
        })
    return rows


def resolve_binding_by_query(action, query, bindings=None):
    """Tìm entry duy nhất đã gán trong voice_commands.json theo câu lệnh đang kích hoạt hoặc tên/MAC chính xác."""
    q_asc = normalize_ascii(query)
    if not q_asc:
        return None
    if bindings is None:
        bindings = load_voice_bindings()
    entries = bindings.get("devices") or []
    action_key = "disconnect" if str(action or "").strip().lower() == "disconnect" else "connect"
    # 1. Khớp chính xác câu lệnh đang kích hoạt (hỗ trợ nhiều dòng / biến thể)
    for entry in entries:
        if entry.get(f"{action_key}_active"):
            variants = [ph for ph, _ in _split_phrase_variants(entry.get(f"{action_key}_phrase", ""))]
            if q_asc in variants:
                return entry
    # 2. Khớp chính xác MAC hoặc tên thiết bị
    exact = []
    for entry in entries:
        n_asc = normalize_ascii(entry.get("name", ""))
        m_asc = entry.get("mac", "").lower().replace(":", "")
        if q_asc == n_asc or q_asc == m_asc:
            exact.append(entry)
    if len(exact) == 1:
        return exact[0]
    return None


def _find_default_binding_device(bindings, action, available_devices):
    """Tìm thiết bị mặc định cho lệnh tổng quát (khi câu lệnh mặc định được gán cho 1 thiết bị)."""
    avail_by_mac = {d["mac"]: d for d in available_devices}
    entries = bindings.get("devices") or []
    default_phrase = normalize_ascii(DEFAULT_CONNECT_PHRASE if action == "connect" else DEFAULT_DISCONNECT_PHRASE)
    active_key = f"{action}_active"
    phrase_key = f"{action}_phrase"
    # Ưu tiên thiết bị được gán đúng câu lệnh mặc định
    for row in entries:
        if row.get(active_key):
            variants = [ph for ph, _ in _split_phrase_variants(row.get(phrase_key, ""))]
            if default_phrase in variants:
                return row, avail_by_mac.get(row["mac"])
    return None, None


def handle_voice_intent(action, device_query="", session_key="default", target_mac="", target_name="", preferred_role="", store_pending=True):
    """Xử lý yêu cầu kết nối / ngắt kết nối Bluetooth (dùng chung Keyword, AI & XiaoZhi MCP)."""
    action = str(action or "").strip().lower()
    query = str(device_query or "").strip()
    target_mac = normalize_mac(target_mac)
    bindings = load_voice_bindings()
    bound_by_mac = {d["mac"]: d for d in (bindings.get("devices") or [])}
    devices = list_paired_devices(force_live=True)

    # Bổ sung tên/vai trò đã lưu nếu caller chỉ truyền target_mac hoặc query khớp đúng binding đã lưu
    if target_mac and target_mac in bound_by_mac:
        b_info = bound_by_mac[target_mac]
        if not target_name:
            target_name = b_info.get("name", "")
        if not preferred_role:
            preferred_role = b_info.get("role", "")
    elif not target_mac and query and action in ("connect", "disconnect"):
        b_match = resolve_binding_by_query(action, query, bindings=bindings)
        if b_match is not None:
            target_mac = b_match["mac"]
            target_name = b_match.get("name", "")
            preferred_role = b_match.get("role", "")

    if action == "list_devices":
        if not devices:
            return {"ok": True, "message": "Chưa có thiết bị Bluetooth nào đã kết nối trước đó.", "needs_clarification": False, "device": None, "candidates": []}
        parts = [f"{d['name']} ({'đang kết nối' if _is_device_connected(d) else 'chưa kết nối'})" for d in devices]
        return {"ok": True, "message": f"Các thiết bị Bluetooth đã lưu gồm: {', '.join(parts)}.", "needs_clarification": False, "device": None, "candidates": devices}

    if action == "connect":
        if target_mac:
            ok, msg, dev = connect_device_by_mac(target_mac, preferred_role=preferred_role, fallback_name=target_name, devices=devices)
            return {"ok": ok, "message": msg, "needs_clarification": False, "device": dev, "candidates": []}

        paired = [d for d in devices if d.get("paired")]
        if not paired:
            return {"ok": False, "message": "Chưa có thiết bị Bluetooth nào từng kết nối trước đó để kết nối lại.", "needs_clarification": False, "device": None, "candidates": []}

        if query:
            matches = _match_devices(query, paired)
            if len(matches) == 1:
                ok, msg, dev = connect_device_by_mac(matches[0]["mac"], devices=devices)
                return {"ok": ok, "message": msg, "needs_clarification": False, "device": dev, "candidates": []}
            if len(matches) > 1:
                if store_pending:
                    _set_pending(session_key, "connect", matches)
                return {
                    "ok": True,
                    "message": f"Có {len(matches)} thiết bị Bluetooth phù hợp: {_format_device_names(matches)}. Bạn muốn kết nối thiết bị nào?",
                    "needs_clarification": True,
                    "device": None,
                    "candidates": matches,
                }
            # Kiểm tra xem có phải thiết bị đã lưu nhưng đã bị xóa khỏi hệ thống không
            deleted_bound = [b for b in (bindings.get("devices") or []) if b["mac"] not in {d["mac"] for d in paired}]
            del_matches = _match_devices(query, deleted_bound)
            if len(del_matches) == 1:
                return {
                    "ok": False,
                    "message": f"Thiết bị Bluetooth {del_matches[0]['name']} hiện không khả dụng trên hệ thống (chưa ghép đôi hoặc đã bị xóa).",
                    "needs_clarification": False,
                    "device": None,
                    "candidates": paired,
                }
            return {
                "ok": False,
                "message": f"Không tìm thấy thiết bị Bluetooth {query} trong danh sách đã kết nối trước đó. Các thiết bị hiện có là: {_format_device_names(paired)}.",
                "needs_clarification": False,
                "device": None,
                "candidates": paired,
            }

        cfg_row, assigned = _find_default_binding_device(bindings, "connect", paired)
        if cfg_row is not None:
            if assigned is None:
                return {"ok": False, "message": f"Thiết bị Bluetooth {cfg_row['name']} hiện không khả dụng trên hệ thống (đã bị xóa).", "needs_clarification": False, "device": None, "candidates": []}
            ok, msg, dev = connect_device_by_mac(assigned["mac"], preferred_role=cfg_row.get("role"), devices=devices)
            return {"ok": ok, "message": msg, "needs_clarification": False, "device": dev, "candidates": []}

        if len(paired) == 1:
            ok, msg, dev = connect_device_by_mac(paired[0]["mac"], devices=devices)
            return {"ok": ok, "message": msg, "needs_clarification": False, "device": dev, "candidates": []}

        if store_pending:
            _set_pending(session_key, "connect", paired)
        return {
            "ok": True,
            "message": f"Hiện có {len(paired)} thiết bị Bluetooth đã kết nối trước đó là: {_format_device_names(paired)}. Bạn muốn kết nối tới thiết bị nào?",
            "needs_clarification": True,
            "device": None,
            "candidates": paired,
        }

    if action == "disconnect":
        if target_mac:
            ok, msg, dev = disconnect_device_by_mac(target_mac, fallback_name=target_name, devices=devices)
            return {"ok": ok, "message": msg, "needs_clarification": False, "device": dev, "candidates": []}

        connected = [d for d in devices if _is_device_connected(d)]
        paired_macs = {d["mac"] for d in devices}
        cfg_row, _ = _find_default_binding_device(bindings, "disconnect", devices)
        if not query and cfg_row is not None and cfg_row["mac"] not in paired_macs:
            return {"ok": False, "message": f"Thiết bị Bluetooth {cfg_row['name']} hiện không khả dụng trên hệ thống (đã bị xóa).", "needs_clarification": False, "device": None, "candidates": []}

        if not connected:
            return {"ok": True, "message": "Hiện không có thiết bị Bluetooth nào đang kết nối.", "needs_clarification": False, "device": None, "candidates": []}

        if query:
            if normalize_ascii(query) in ("tat ca", "toan bo", "het", "all"):
                names = []
                for d in connected:
                    ok_d, _, _ = disconnect_device_by_mac(d["mac"], devices=devices)
                    if ok_d:
                        names.append(d["name"])
                return {"ok": bool(names), "message": f"Đã ngắt kết nối toàn bộ thiết bị Bluetooth: {', '.join(names)}." if names else "Không thể ngắt kết nối thiết bị Bluetooth.", "needs_clarification": False, "device": None, "candidates": []}
            matches = _match_devices(query, connected)
            if len(matches) == 1:
                ok, msg, dev = disconnect_device_by_mac(matches[0]["mac"], devices=devices)
                return {"ok": ok, "message": msg, "needs_clarification": False, "device": dev, "candidates": []}
            if len(matches) > 1:
                if store_pending:
                    _set_pending(session_key, "disconnect", matches)
                return {
                    "ok": True,
                    "message": f"Có {len(matches)} thiết bị đang kết nối phù hợp: {_format_device_names(matches)}. Bạn muốn ngắt kết nối thiết bị nào?",
                    "needs_clarification": True,
                    "device": None,
                    "candidates": matches,
                }
            return {
                "ok": False,
                "message": f"Thiết bị {query} hiện không kết nối. Đang kết nối với: {_format_device_names(connected)}.",
                "needs_clarification": False,
                "device": None,
                "candidates": connected,
            }

        cfg_row_c, assigned = _find_default_binding_device(bindings, "disconnect", connected)
        if cfg_row_c is not None:
            if assigned is not None:
                ok, msg, dev = disconnect_device_by_mac(assigned["mac"], devices=devices)
                return {"ok": ok, "message": msg, "needs_clarification": False, "device": dev, "candidates": []}
            return {"ok": True, "message": f"Thiết bị Bluetooth {cfg_row_c['name']} hiện không kết nối.", "needs_clarification": False, "device": None, "candidates": []}

        if len(connected) == 1:
            ok, msg, dev = disconnect_device_by_mac(connected[0]["mac"], devices=devices)
            return {"ok": ok, "message": msg, "needs_clarification": False, "device": dev, "candidates": []}

        if store_pending:
            _set_pending(session_key, "disconnect", connected)
        return {
            "ok": True,
            "message": f"Hiện đang kết nối {len(connected)} thiết bị Bluetooth: {_format_device_names(connected)}. Bạn muốn ngắt kết nối thiết bị nào?",
            "needs_clarification": True,
            "device": None,
            "candidates": connected,
        }

    return {"ok": False, "message": f"Thao tác Bluetooth không hợp lệ: {action}", "needs_clarification": False, "device": None, "candidates": []}


def _parse_ordinal_index(text_ascii, count):
    mapping = {
        "1": 0, "mot": 0, "so 1": 0, "so mot": 0, "thu 1": 0, "thu nhat": 0, "dau tien": 0, "cai dau": 0, "cai dau tien": 0,
        "2": 1, "hai": 1, "so 2": 1, "so hai": 1, "thu 2": 1, "thu hai": 1, "cai thu hai": 1,
        "3": 2, "ba": 2, "so 3": 2, "so ba": 2, "thu 3": 2, "thu ba": 2, "cai thu ba": 2,
        "4": 3, "bon": 3, "so 4": 3, "thu 4": 3, "thu tu": 3,
        "5": 4, "nam": 4, "so 5": 4, "thu 5": 4, "thu nam": 4,
    }
    if text_ascii in mapping and mapping[text_ascii] < count:
        return mapping[text_ascii]
    m = re.search(r"\b(?:so|thu)\s*([1-9])\b", text_ascii)
    if m:
        idx = int(m.group(1)) - 1
        if 0 <= idx < count:
            return idx
    return None


def handle_pending_clarification(text, session_key="default"):
    """Xử lý câu trả lời chọn tên thiết bị Bluetooth khi VBot vừa hỏi làm rõ."""
    key = session_key or "default"
    now = time.monotonic()
    with _PENDING_LOCK:
        entry = _PENDING_CHOICES.get(key)
        if not entry:
            return None
        if now > entry["expires_at"]:
            _PENDING_CHOICES.pop(key, None)
            return None

    t_asc = normalize_ascii(text)
    if not t_asc:
        return None
    if t_asc in ("huy", "huy bo", "thoi", "bo qua", "khong", "khong can", "dung"):
        clear_pending_clarification(key)
        return {"ok": True, "message": "Đã hủy thao tác Bluetooth.", "needs_clarification": False, "device": None, "candidates": []}

    action = entry["action"]
    candidates = entry["candidates"]

    if action == "disconnect" and t_asc in ("tat ca", "toan bo", "het", "ngat het", "ngat tat ca", "all"):
        clear_pending_clarification(key)
        names = []
        for d in candidates:
            ok_d, _, _ = disconnect_device_by_mac(d["mac"])
            if ok_d:
                names.append(d["name"])
        return {"ok": bool(names), "message": f"Đã ngắt kết nối toàn bộ thiết bị Bluetooth: {', '.join(names)}." if names else "Không thể ngắt kết nối thiết bị Bluetooth.", "needs_clarification": False, "device": None, "candidates": []}

    ord_idx = _parse_ordinal_index(t_asc, len(candidates))
    chosen = candidates[ord_idx] if ord_idx is not None else None
    if chosen is None:
        cleaned = re.sub(r"^(?:ket noi|ngat ket noi|ngat|chon|toi|den|voi|thiet bi|loa|tai nghe|dien thoai)\s+", "", t_asc).strip()
        matches = _match_devices(cleaned or t_asc, candidates)
        if len(matches) == 1:
            chosen = matches[0]
        elif len(matches) > 1:
            _set_pending(key, action, matches)
            return {
                "ok": True,
                "message": f"Vẫn còn {len(matches)} thiết bị trùng khớp: {_format_device_names(matches)}. Bạn hãy nói rõ tên thiết bị hơn nhé?",
                "needs_clarification": True,
                "device": None,
                "candidates": matches,
            }
        else:
            clear_pending_clarification(key)
            return None

    clear_pending_clarification(key)
    if action == "connect":
        ok, msg, dev = connect_device_by_mac(chosen["mac"])
    else:
        ok, msg, dev = disconnect_device_by_mac(chosen["mac"])
    return {"ok": ok, "message": msg, "needs_clarification": False, "device": dev, "candidates": []}


_DISCONNECT_PREFIXES = (
    "ngat ket noi toi thiet bi bluetooth",
    "ngat ket noi den thiet bi bluetooth",
    "ngat ket noi thiet bi bluetooth",
    "ngat ket noi loa bluetooth",
    "ngat ket noi tai nghe bluetooth",
    "ngat ket noi dien thoai bluetooth",
    "ngat ket noi toi bluetooth",
    "ngat ket noi bluetooth",
    "huy ket noi thiet bi bluetooth",
    "huy ket noi bluetooth",
    "tat ket noi bluetooth",
    "ngat thiet bi bluetooth",
    "ngat loa bluetooth",
    "ngat bluetooth",
    "disconnect bluetooth",
)

_CONNECT_PREFIXES = (
    "ket noi lai toi thiet bi bluetooth",
    "ket noi lai thiet bi bluetooth",
    "ket noi lai loa bluetooth",
    "ket noi lai bluetooth",
    "ket noi toi thiet bi bluetooth",
    "ket noi den thiet bi bluetooth",
    "ket noi voi thiet bi bluetooth",
    "ket noi thiet bi bluetooth",
    "ket noi toi loa bluetooth",
    "ket noi den loa bluetooth",
    "ket noi loa bluetooth",
    "ket noi tai nghe bluetooth",
    "ket noi dien thoai bluetooth",
    "ket noi toi bluetooth",
    "ket noi den bluetooth",
    "ket noi voi bluetooth",
    "ket noi bluetooth",
    "connect bluetooth",
)

_POLITE_PREFIX_RE = re.compile(r"^(?:hay|vui long|lam on|giup toi|giup minh|vbot oi|bot oi|oi|cho toi|cho minh|muon)\s+")
_POLITE_SUFFIX_RE = re.compile(r"\s+(?:cho toi|cho minh|giup toi|giup minh|di|nhe|nha|voi|ngay|luon|nay|dang ket noi)$")
_DEVICE_LEAD_RE = re.compile(r"^(?:toi|den|voi|la|ten|ten la|thiet bi|loa|tai nghe|dien thoai)\s+")


def _strip_polite_suffix_ascii(text_asc):
    s = text_asc
    for _ in range(3):
        m = _POLITE_SUFFIX_RE.search(s)
        if not m:
            break
        s = s[:m.start()].strip()
    return s


def _clean_device_query(raw_tail):
    s = normalize_text(raw_tail)
    for _ in range(3):
        s_asc = normalize_ascii(s)
        m = _POLITE_SUFFIX_RE.search(s_asc)
        if not m:
            break
        words_to_drop = len(m.group(0).strip().split())
        parts = s.split()
        s = " ".join(parts[:-words_to_drop]) if len(parts) > words_to_drop else ""
    for _ in range(3):
        s_asc = normalize_ascii(s)
        m = _DEVICE_LEAD_RE.match(s_asc)
        if not m:
            break
        words_to_drop = len(m.group(0).strip().split())
        parts = s.split()
        s = " ".join(parts[words_to_drop:]) if len(parts) > words_to_drop else ""
    s_asc = normalize_ascii(s)
    if s_asc in ("", "bluetooth", "thiet bi", "thiet bi bluetooth", "loa", "loa bluetooth", "tai nghe", "dien thoai", "dang ket noi"):
        return ""
    return s.strip()


def parse_voice_command(text):
    """Phân tích câu nói thành dict {action, device_query, target_mac, target_name, preferred_role} hoặc None."""
    norm = normalize_text(text)
    asc = normalize_ascii(text)
    if not asc:
        return None
    for _ in range(3):
        m = _POLITE_PREFIX_RE.match(asc)
        if not m:
            break
        drop = len(m.group(0).strip().split())
        asc = " ".join(asc.split()[drop:])
        norm = " ".join(norm.split()[drop:])
    asc_trimmed = _strip_polite_suffix_ascii(asc)

    # 1. Ưu tiên tất cả câu lệnh đang kích hoạt (active=True) của từng thiết bị trong Bluetooth_Source.php
    # Sắp xếp câu lệnh dài hơn trước (và disconnect trước connect nếu bằng độ dài) để tránh khớp nhầm tiền tố ngắn.
    bindings = load_voice_bindings()
    min_threshold = _clamp_threshold(bindings.get("minimum_threshold", DEFAULT_MINIMUM_THRESHOLD))
    rules = []
    for dev in bindings.get("devices") or []:
        for action_key in ("disconnect", "connect"):
            if not dev.get(f"{action_key}_active"):
                continue
            for phrase_asc, _phrase_raw in _split_phrase_variants(dev.get(f"{action_key}_phrase", "")):
                if phrase_asc:
                    rules.append((len(phrase_asc), 0 if action_key == "disconnect" else 1, phrase_asc, action_key, dev))
    rules.sort(key=lambda item: (-item[0], item[1]))

    _generic_prefixes = set(_CONNECT_PREFIXES) | set(_DISCONNECT_PREFIXES)
    for _plen, _prio, phrase_asc, action_key, dev in rules:
        if asc == phrase_asc or asc_trimmed == phrase_asc:
            return {
                "action": action_key,
                "device_query": "",
                "target_mac": dev["mac"],
                "target_name": dev["name"],
                "preferred_role": dev.get("role", ""),
                "match_score": 1.0,
            }
        if asc.startswith(phrase_asc + " "):
            tail_words = norm.split()[len(phrase_asc.split()):]
            tail = _clean_device_query(" ".join(tail_words))
            if not tail:
                return {
                    "action": action_key,
                    "device_query": "",
                    "target_mac": dev["mac"],
                    "target_name": dev["name"],
                    "preferred_role": dev.get("role", ""),
                    "match_score": 1.0,
                }
            # Chỉ cho phép bắt phần tên thiết bị phía sau khi cụm lệnh là câu lệnh Bluetooth mặc định;
            # tránh câu lệnh tùy chỉnh ngắn (vd: "mở loa") cướp nhầm câu lệnh khác ("mở loa to lên").
            if phrase_asc in _generic_prefixes:
                return {
                    "action": action_key,
                    "device_query": tail,
                    "target_mac": "",
                    "target_name": "",
                    "preferred_role": "",
                    "match_score": 1.0,
                }

    # 1b. Khớp mờ theo ngưỡng minimum_threshold giống Home Assistant (Levenshtein.ratio + unique_best margin 0.05)
    # Kèm khóa chiều kết nối / ngắt kết nối để tuyệt đối không nhầm connect <-> disconnect.
    if min_threshold < 1.0 and rules and len(asc_trimmed) >= 6:
        q_dir = _query_action_direction(asc_trimmed, norm)
        best_by_key = {}
        for _plen, _prio, phrase_asc, action_key, dev in rules:
            if len(phrase_asc) < 6 or len(phrase_asc.split()) < 2:
                continue
            if q_dir is not None and q_dir != action_key:
                continue
            # Tránh cụm ngắn cướp câu dài gấp đôi
            if len(asc_trimmed) > len(phrase_asc) * 1.9 or len(phrase_asc) > len(asc_trimmed) * 1.9:
                continue
            sc = _string_similarity(asc_trimmed, phrase_asc)
            if sc < min_threshold:
                continue
            key = (dev["mac"], action_key)
            prev = best_by_key.get(key)
            if prev is None or sc > prev[0]:
                best_by_key[key] = (sc, action_key, dev)
        if best_by_key:
            ranked = sorted(best_by_key.values(), key=lambda x: -x[0])
            top_sc, top_act, top_dev = ranked[0]
            second_sc = ranked[1][0] if len(ranked) > 1 else None
            if second_sc is None or (top_sc - second_sc) >= 0.05:
                return {
                    "action": top_act,
                    "device_query": "",
                    "target_mac": top_dev["mac"],
                    "target_name": top_dev["name"],
                    "preferred_role": top_dev.get("role", ""),
                    "match_score": round(top_sc, 3),
                }

    # 2. Kiểm tra câu lệnh ngắt kết nối mặc định
    for prefix in _DISCONNECT_PREFIXES:
        if asc == prefix or asc_trimmed == prefix:
            return {"action": "disconnect", "device_query": "", "target_mac": "", "target_name": "", "preferred_role": ""}
        if asc.startswith(prefix + " "):
            tail_words = norm.split()[len(prefix.split()):]
            return {"action": "disconnect", "device_query": _clean_device_query(" ".join(tail_words)), "target_mac": "", "target_name": "", "preferred_role": ""}

    # 3. Kiểm tra câu lệnh kết nối mặc định
    for prefix in _CONNECT_PREFIXES:
        if asc == prefix or asc_trimmed == prefix:
            return {"action": "connect", "device_query": "", "target_mac": "", "target_name": "", "preferred_role": ""}
        if asc.startswith(prefix + " "):
            tail_words = norm.split()[len(prefix.split()):]
            return {"action": "connect", "device_query": _clean_device_query(" ".join(tail_words)), "target_mac": "", "target_name": "", "preferred_role": ""}

    return None


def execute_registry_action(action):
    """Thực thi action chuẩn của Action_Registry / Scheduler / Voice_Routines:
    - bt_connect
    - bt_disconnect
    - bt_connect:<12HEX>
    - bt_disconnect:<12HEX>
    """
    raw = str(action or "").strip()
    bindings = load_voice_bindings()
    bound_by_mac = {d["mac"]: d for d in bindings.get("devices") or []}

    if raw == "bt_connect":
        all_devices = list_paired_devices(force_live=True)
        paired = [d for d in all_devices if d.get("paired")]
        cfg_row, assigned = _find_default_binding_device(bindings, "connect", paired)
        if cfg_row is not None:
            if assigned is None:
                return False, f"Thiết bị Bluetooth {cfg_row['name']} hiện không khả dụng trên hệ thống."
            ok, msg, _ = connect_device_by_mac(assigned["mac"], preferred_role=cfg_row.get("role"), devices=all_devices)
            return ok, msg
        active_conn = [d for d in bindings.get("devices") or [] if d.get("connect_active")]
        if len(active_conn) == 1:
            row = active_conn[0]
            ok, msg, _ = connect_device_by_mac(row["mac"], preferred_role=row.get("role"), fallback_name=row.get("name", ""), devices=all_devices)
            return ok, msg
        res = handle_voice_intent("connect", "", session_key="scheduler", store_pending=False)
        return bool(res.get("ok") and not res.get("needs_clarification")), str(res.get("message") or "")

    if raw == "bt_disconnect":
        all_devices = list_paired_devices(force_live=True)
        connected = [d for d in all_devices if _is_device_connected(d)]
        paired_macs = {d["mac"] for d in all_devices}
        cfg_row, assigned = _find_default_binding_device(bindings, "disconnect", connected)
        if cfg_row is None:
            active_disc = [d for d in bindings.get("devices") or [] if d.get("disconnect_active")]
            if len(active_disc) == 1:
                cfg_row = active_disc[0]
                assigned = next((d for d in connected if d["mac"] == cfg_row["mac"]), None)
        if cfg_row is not None:
            if cfg_row["mac"] not in paired_macs:
                return False, f"Thiết bị Bluetooth {cfg_row['name']} hiện không khả dụng trên hệ thống."
            if assigned is not None:
                ok, msg, _ = disconnect_device_by_mac(assigned["mac"], devices=all_devices)
                return ok, msg
            return True, f"Thiết bị Bluetooth {cfg_row['name']} hiện không kết nối."
        if not connected:
            return True, "Hiện không có thiết bị Bluetooth nào đang kết nối."
        names = []
        last_err = ""
        for d in connected:
            ok_d, msg_d, _ = disconnect_device_by_mac(d["mac"], devices=all_devices)
            if ok_d:
                names.append(d["name"])
            else:
                last_err = msg_d
        if names:
            return True, f"Đã ngắt kết nối thiết bị Bluetooth: {', '.join(names)}."
        return False, last_err or "Không thể ngắt kết nối thiết bị Bluetooth."

    m = re.fullmatch(r"bt_(connect|disconnect):([0-9A-Fa-f]{12})", raw)
    if m:
        kind, hex_mac = m.group(1), m.group(2)
        mac = token_to_mac(hex_mac)
        bound = bound_by_mac.get(mac, {})
        if kind == "connect":
            ok, msg, _ = connect_device_by_mac(mac, preferred_role=bound.get("role"), fallback_name=bound.get("name", ""))
            return ok, msg
        ok, msg, _ = disconnect_device_by_mac(mac, fallback_name=bound.get("name", ""))
        return ok, msg
    return False, f"Hành động Bluetooth không hợp lệ: {raw}"


def _chown_to_parent(path_obj):
    try:
        if hasattr(os, "geteuid") and os.geteuid() == 0:
            owner = path_obj.parent.stat()
            os.chown(str(path_obj), owner.st_uid, owner.st_gid)
    except OSError:
        pass


def _ensure_backup_dir():
    BACKUP_DIR.mkdir(parents=True, exist_ok=True)
    try:
        os.chmod(str(BACKUP_DIR), 0o777)
    except OSError:
        pass
    _chown_to_parent(BACKUP_DIR)


def _prune_backups():
    if not BACKUP_DIR.is_dir():
        return
    files = sorted(
        (p for p in BACKUP_DIR.iterdir() if p.is_file() and _BACKUP_NAME_RE.fullmatch(p.name)),
        key=lambda p: (p.stat().st_mtime, p.name),
        reverse=True,
    )
    for old in files[_MAX_BACKUPS:]:
        try:
            old.unlink()
        except OSError:
            pass


def list_backups():
    if not BACKUP_DIR.is_dir():
        return []
    rows = []
    for p in BACKUP_DIR.iterdir():
        if not p.is_file() or p.is_symlink() or not _BACKUP_NAME_RE.fullmatch(p.name):
            continue
        try:
            st = p.stat()
            count = 0
            try:
                doc = json.loads(p.read_text(encoding="utf-8-sig"))
                if isinstance(doc, dict) and isinstance(doc.get("devices"), list):
                    count = len(doc["devices"])
            except Exception:
                pass
            rows.append({
                "name": p.name,
                "size": st.st_size,
                "mtime": int(st.st_mtime),
                "count": count,
            })
        except OSError:
            continue
    rows.sort(key=lambda item: (item["mtime"], item["name"]), reverse=True)
    return rows


def create_backup():
    with _ConfigFileLock():
        return _create_backup_unlocked()


def _create_backup_unlocked():
    import hashlib
    _ensure_backup_dir()
    data = load_voice_bindings()
    raw_text = json.dumps(data, ensure_ascii=False, indent=2) + "\n"
    digest = hashlib.sha256(raw_text.encode("utf-8")).hexdigest()[:8]
    stamp = time.strftime("%Y%m%d_%H%M%S", time.localtime())
    name = f"bt_voice_{stamp}_{digest}.json"
    target = BACKUP_DIR / name
    tmp_name = None
    try:
        with tempfile.NamedTemporaryFile(mode="w", encoding="utf-8", dir=str(BACKUP_DIR), delete=False) as f:
            tmp_name = f.name
            f.write(raw_text)
        try:
            os.chmod(tmp_name, 0o666)
        except OSError:
            pass
        _chown_to_parent(Path(tmp_name))
        os.replace(tmp_name, target)
        tmp_name = None
    finally:
        if tmp_name and os.path.exists(tmp_name):
            try:
                os.unlink(tmp_name)
            except OSError:
                pass
    _prune_backups()
    return name, list_backups()


def read_backup_json(name=""):
    clean_name = str(name or "").strip()
    if not clean_name:
        data = load_voice_bindings()
        return "voice_commands.json", json.dumps(data, ensure_ascii=False, indent=2)
    if not _BACKUP_NAME_RE.fullmatch(clean_name):
        raise ValueError("Tên bản sao lưu không hợp lệ.")
    target = BACKUP_DIR / clean_name
    if not target.is_file() or target.is_symlink():
        raise ValueError("Không tìm thấy bản sao lưu đã chọn.")
    if target.stat().st_size > 1048576:
        raise ValueError("File bản sao lưu vượt quá 1 MB.")
    raw = json.loads(target.read_text(encoding="utf-8-sig"))
    return clean_name, json.dumps(raw, ensure_ascii=False, indent=2)


def _validate_payload_before_backup(payload):
    """Kiểm tra trước tính hợp lệ của payload (tránh tạo/xóa bản sao lưu cũ khi file nhập lỗi)."""
    raw_list = (payload or {}).get("devices")
    if not isinstance(raw_list, list):
        if isinstance(payload, dict) and ("connect" in payload or "disconnect" in payload):
            raw_list = _migrate_v1_to_v2(payload)["devices"]
        else:
            raw_list = []
    if len(raw_list) > 64:
        raise ValueError("Chỉ hỗ trợ tối đa 64 thiết bị Bluetooth được gán câu lệnh.")
    devices = []
    seen = set()
    for item in raw_list:
        clean = _sanitize_device_entry(item)
        if clean is None or clean["mac"] in seen:
            continue
        seen.add(clean["mac"])
        devices.append(clean)
    _validate_devices_list(devices)


def restore_backup(name):
    clean_name = str(name or "").strip()
    if not _BACKUP_NAME_RE.fullmatch(clean_name):
        raise ValueError("Tên bản sao lưu không hợp lệ.")
    with _ConfigFileLock():
        target = BACKUP_DIR / clean_name
        if not target.is_file() or target.is_symlink():
            raise ValueError("Không tìm thấy bản sao lưu cần khôi phục.")
        if target.stat().st_size > 1048576:
            raise ValueError("File bản sao lưu vượt quá 1 MB.")
        parsed = json.loads(target.read_text(encoding="utf-8-sig"))
        if not isinstance(parsed, dict):
            raise ValueError("Nội dung bản sao lưu JSON không hợp lệ.")
        _validate_payload_before_backup(parsed)
        _create_backup_unlocked()
        saved = _save_voice_bindings_unlocked(parsed)
        return saved, list_backups()


def delete_backup(name):
    clean_name = str(name or "").strip()
    if not _BACKUP_NAME_RE.fullmatch(clean_name):
        raise ValueError("Tên bản sao lưu không hợp lệ.")
    with _ConfigFileLock():
        target = BACKUP_DIR / clean_name
        if not target.is_file() or target.is_symlink():
            raise ValueError("Không tìm thấy bản sao lưu cần xóa.")
        target.unlink()
        return list_backups()


def import_bindings_json(raw_text):
    if not isinstance(raw_text, str) or not raw_text.strip():
        raise ValueError("File JSON tải lên đang trống.")
    if len(raw_text.encode("utf-8")) > 1048576:
        raise ValueError("File JSON tải lên vượt quá 1 MB.")
    cleaned_raw = raw_text.lstrip("\ufeff")
    parsed = json.loads(cleaned_raw)
    if not isinstance(parsed, dict) or (not isinstance(parsed.get("devices"), list) and "connect" not in parsed and "disconnect" not in parsed):
        raise ValueError("File JSON không đúng định dạng cấu hình câu lệnh Bluetooth (thiếu trường 'devices').")
    with _ConfigFileLock():
        _validate_payload_before_backup(parsed)
        if CONFIG_PATH.is_file():
            _create_backup_unlocked()
        saved = _save_voice_bindings_unlocked(parsed)
        return saved, list_backups()


if __name__ == "__main__":
    import argparse
    import base64
    parser = argparse.ArgumentParser()
    parser.add_argument("cmd", choices=[
        "get_bindings", "save_bindings", "save_device", "delete_device", "save_threshold",
        "list_paired", "execute",
        "backup_list", "backup_create", "backup_read", "backup_restore", "backup_delete", "import_json",
    ])
    parser.add_argument("--payload", default="")
    parser.add_argument("--payload-b64", default="")
    parser.add_argument("--mac", default="")
    parser.add_argument("--original-mac", default="")
    parser.add_argument("--name", default="")
    parser.add_argument("--action", default="")
    args = parser.parse_args()
    try:
        raw_payload_text = args.payload
        if args.payload_b64:
            raw_payload_text = base64.b64decode(args.payload_b64.encode("ascii")).decode("utf-8")
        if args.cmd == "get_bindings":
            print(json.dumps({"success": True, "bindings": load_voice_bindings(), "paired": list_paired_devices(), "backups": list_backups()}, ensure_ascii=False))
        elif args.cmd == "save_bindings":
            payload = json.loads(raw_payload_text) if raw_payload_text else {}
            saved = save_voice_bindings(payload)
            print(json.dumps({"success": True, "bindings": saved, "backups": list_backups(), "message": "Đã lưu danh sách câu lệnh Bluetooth thành công."}, ensure_ascii=False))
        elif args.cmd == "save_device":
            payload = json.loads(raw_payload_text) if raw_payload_text else {}
            saved, entry = upsert_device_binding(payload, original_mac=args.original_mac)
            print(json.dumps({"success": True, "bindings": saved, "device": entry, "backups": list_backups(), "message": f"Đã lưu câu lệnh cho thiết bị Bluetooth {entry['name']}."}, ensure_ascii=False))
        elif args.cmd == "delete_device":
            saved = delete_device_binding(args.mac)
            print(json.dumps({"success": True, "bindings": saved, "backups": list_backups(), "message": "Đã xóa thiết bị khỏi danh sách câu lệnh Bluetooth."}, ensure_ascii=False))
        elif args.cmd == "save_threshold":
            payload = json.loads(raw_payload_text) if raw_payload_text else {}
            saved = save_minimum_threshold(payload.get("minimum_threshold", DEFAULT_MINIMUM_THRESHOLD))
            print(json.dumps({"success": True, "bindings": saved, "message": f"Đã lưu ngưỡng khớp câu lệnh Bluetooth: {saved['minimum_threshold']:.2f}."}, ensure_ascii=False))
        elif args.cmd == "backup_list":
            print(json.dumps({"success": True, "backups": list_backups(), "message": "Đã tải lại danh sách bản sao lưu."}, ensure_ascii=False))
        elif args.cmd == "backup_create":
            bname, backups = create_backup()
            print(json.dumps({"success": True, "backup_name": bname, "backups": backups, "message": f"Đã tạo bản sao lưu {bname}."}, ensure_ascii=False))
        elif args.cmd == "backup_read":
            fname, content = read_backup_json(args.name)
            print(json.dumps({"success": True, "filename": fname, "json": content}, ensure_ascii=False))
        elif args.cmd == "backup_restore":
            saved, backups = restore_backup(args.name)
            print(json.dumps({"success": True, "bindings": saved, "backups": backups, "message": f"Đã khôi phục cấu hình câu lệnh Bluetooth từ {args.name}."}, ensure_ascii=False))
        elif args.cmd == "backup_delete":
            backups = delete_backup(args.name)
            print(json.dumps({"success": True, "backups": backups, "message": f"Đã xóa bản sao lưu {args.name}."}, ensure_ascii=False))
        elif args.cmd == "import_json":
            saved, backups = import_bindings_json(raw_payload_text)
            print(json.dumps({"success": True, "bindings": saved, "backups": backups, "message": f"Đã tải lên và khôi phục thành công ({len(saved['devices'])} thiết bị)."}, ensure_ascii=False))
        elif args.cmd == "list_paired":
            print(json.dumps({"success": True, "devices": list_paired_devices()}, ensure_ascii=False))
        elif args.cmd == "execute":
            ok, msg = execute_registry_action(args.action)
            print(json.dumps({"success": ok, "message": msg}, ensure_ascii=False))
    except Exception as exc:
        print(json.dumps({"success": False, "message": str(exc)}, ensure_ascii=False))
        raise SystemExit(1)
