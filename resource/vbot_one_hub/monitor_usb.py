"""Read only Hub status through the shared service, never open USB directly."""
import argparse
import json
import sys
import time
from pathlib import Path


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--minutes", type=int, default=60)
    parser.add_argument("--interval", type=int, default=30)
    args = parser.parse_args()
    if not 1 <= args.minutes <= 10080 or not 5 <= args.interval <= 3600:
        parser.error("minutes 1..10080, interval 5..3600")
    if not Path("/run/vbot-one-hub/usb.sock").is_socket():
        parser.error("Cần chạy vbot-one-hub.service")
    sys.path.insert(0,str(Path(__file__).resolve().parents[2]))
    import Lib_VBot_RP2040 as hub
    hub._standalone = True
    board = hub.shared()
    failures = samples = drops = 0
    until = time.monotonic()+args.minutes*60
    while time.monotonic()<until:
        try:
            status = board.get_status()
            row = {k:status.get(k) for k in ("uptime_ms","usb_connected","mic_overruns",
                    "audio_underruns","mic_dropped_frames","ir_errors","watchdog_streak")}
            if failures:
                row["recovered"] = True
            failures = 0
        except (OSError, RuntimeError, ValueError, TimeoutError) as exc:
            if not failures:
                drops += 1
            failures += 1
            row = dict(error=type(exc).__name__, consecutive_errors=failures)
        samples += 1
        print(json.dumps(dict(row,time=time.strftime("%Y-%m-%d %H:%M:%S"),
                              samples=samples,unavailable_periods=drops)),flush=True)
        time.sleep(max(0,min(args.interval,until-time.monotonic())))


if __name__ == "__main__":
    main()
