"""Read-only checks. No audio, access keys, transcripts or device IDs are logged."""
import argparse
import json
import math
import os
from pathlib import Path
import subprocess
import time
import urllib.request


def preflight(root):
    hotword = json.loads((root / "Config.json").read_text(encoding="utf-8-sig"))["smart_config"]["smart_wakeup"]["hotword"]
    report = {"mode": hotword.get("select_wakeup"), "ntp": None}
    try:
        state = subprocess.check_output(["timedatectl","show","-p","NTPSynchronized","--value"],
                                       timeout=4,text=True,stderr=subprocess.DEVNULL).strip()
        if state in ("yes","no"):
            report["ntp"] = state=="yes"
    except (OSError,subprocess.SubprocessError):
        pass
    lang = hotword.get("lang")
    if lang in ("vi","eng"):
        entries = [m for m in hotword.get("porcupine",{}).get(lang,[]) if m.get("active")]
        def readable(path):
            try:
                if not path.is_file():
                    return False
                with path.open("rb") as f:
                    return bool(f.read(1))
            except OSError:
                return False
        report["keywords"] = len(entries)
        report["models_readable"] = bool(entries) and all(
            readable(root/"resource/hotword"/lang/m.get("file_name","")) for m in entries)
        report["params_readable"] = readable(root/"resource/picovoice/library"/hotword.get("library",{}).get(lang,{}).get("modelFilePath",""))
        report["sensitivities_ok"] = bool(entries) and all(
            type(m.get("sensitive")) in (int,float) and math.isfinite(m["sensitive"]) and 0<=m["sensitive"]<=1 for m in entries)
    return report


def sample(process):
    row = {"time":int(time.time())}
    try:
        if not process.is_running():
            return dict(row, stopped=True)
        row.update(pid=process.pid,rss_kib=process.memory_info().rss//1024,threads=process.num_threads(),
                   cpu=process.cpu_percent(),fds=process.num_fds())
        sockets = 0
        for fd in Path("/proc",str(process.pid),"fd").iterdir():
            try:
                sockets += os.readlink(fd).startswith("socket:")
            except FileNotFoundError:
                continue
        row["sockets"] = sockets
        with urllib.request.urlopen("http://127.0.0.1:5002/runtime/diagnostics", timeout=3) as response:
            data = json.load(response)
        conn = data["connections"]
        ws = conn.get("websocket") or {}
        latency = data.get("voice_latency") or {}
        row.update(api=data.get("success"),mqtt=conn["mqtt"].get("connected"),clients=ws.get("connected_clients"),
                   timeouts=ws.get("control_timeouts"),turns=latency.get("count"),avg_ms=latency.get("avg_response_ms"))
    except Exception as error:
        row["error"] = type(error).__name__
    return row


if __name__=="__main__":
    parser = argparse.ArgumentParser()
    parser.add_argument("--pid",type=int)
    parser.add_argument("--minutes",type=int,default=1)
    parser.add_argument("--interval",type=int,default=10)
    args = parser.parse_args()
    print(json.dumps(preflight(Path(__file__).resolve().parents[2])),flush=True)
    if args.pid:
        import psutil
        proc = psutil.Process(args.pid)
        proc.cpu_percent()
        deadline = time.monotonic()+60*max(1,min(1440,args.minutes))
        while time.monotonic()<deadline:
            time.sleep(min(max(1,args.interval),max(0,deadline-time.monotonic())))
            result = sample(proc)
            print(json.dumps(result),flush=True)
            if result.get("stopped"):
                break
