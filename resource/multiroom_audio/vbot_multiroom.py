#!/usr/bin/env python3

'''
Code By: Vũ Tuyển
GitHub VBot: https://github.com/marion001/VBot_Offline.git
Facebook Group: https://www.facebook.com/groups/1148385343358824
Facebook: https://www.facebook.com/TWFyaW9uMDAx
Mail: VBot.Assistant@gmail.com
'''

import os
import sys
import traceback
from datetime import datetime

#Thư mục gốc VBot:
#/home/pi/VBot_Offline
VBOT_ROOT_PATH = os.path.abspath(os.path.join(os.path.dirname(os.path.realpath(__file__)), "..", ".."))

if VBOT_ROOT_PATH not in sys.path:
    sys.path.insert(0, VBOT_ROOT_PATH)

LOG_FILE = f"{VBOT_ROOT_PATH}/resource/log/Vbot_error.log"
MAX_LOG_BYTES = 5 * 1024 * 1024

def write_error_log(error):
    try:
        os.makedirs(os.path.dirname(LOG_FILE), exist_ok=True)
        try:
            if os.path.getsize(LOG_FILE) >= MAX_LOG_BYTES:
                os.replace(LOG_FILE, LOG_FILE + ".1")
        except OSError:
            pass
        current_time = datetime.now().strftime("%H:%M:%S %d-%m-%Y")
        with open(LOG_FILE, "a", encoding="utf-8") as log_file:
            log_file.write(
                "\n"
                "============================================================\n"
                f"[{current_time}] "
                "[VBot Multiroom] Khởi động thất bại\n"
                f"Lỗi: {error}\n"
                f"{traceback.format_exc()}"
                "============================================================\n"
            )
    except Exception:
        traceback.print_exc(file=sys.stderr)

def _try_exec_rust_daemon():
    if (
        not sys.platform.startswith("linux")
        or os.environ.get("VBOT_USE_PYTHON_MULTIROOM") == "1"
        or len(sys.argv) < 2
        or sys.argv[1] != "daemon"
    ):
        return
    import platform as _plat
    _bin_dir = os.path.join(os.path.dirname(os.path.realpath(__file__)), "bin")
    _arm64_bin = os.path.join(_bin_dir, "arm64", "vbot-multiroom-daemon")
    rust_bin = _arm64_bin if _plat.machine().lower() in ("aarch64", "arm64") and os.path.isfile(_arm64_bin) else os.path.join(_bin_dir, "vbot-multiroom-daemon")
    if os.path.isfile(rust_bin) and os.access(rust_bin, os.X_OK):
        try:
            os.execv(rust_bin, [rust_bin] + sys.argv[1:])
        except OSError:
            pass

def main():
    try:
        _try_exec_rust_daemon()
        from VBot_Multiroom_Audio import main as multiroom_main
        return multiroom_main()
    except KeyboardInterrupt:
        return 0
    except Exception as error:
        current_time = datetime.now().strftime("%H:%M:%S %d-%m-%Y")
        print(f"[{current_time}] [VBot Multiroom] Lỗi: {error}", file=sys.stderr)
        write_error_log(error)
        return 1

if __name__ == "__main__":
    sys.exit(main())