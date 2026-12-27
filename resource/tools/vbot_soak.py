"""Collect bounded numeric VBot diagnostics on localhost. Output is JSON Lines."""
import argparse
import json
import time
from http.client import HTTPException
from pathlib import Path
from urllib.request import HTTPRedirectHandler, ProxyHandler, Request, build_opener


class LocalOnly(HTTPRedirectHandler):
    def redirect_request(self, *args):
        return None


def metrics(report):
    data = report.get("data", report)
    result = {}
    for group, fields in (
        ("power_health", ("process_rss_mb", "ram_avail_mb", "cpu_temp_c")),
        ("process_usage", ("cpu_one_core_pct", "fd_count", "socket_count", "api_tasks")),
        ("threads", ("total",)),
        ("connections", ("sse_clients",)),
    ):
        for field in fields:
            value = data.get(group, {}).get(field)
            if type(value) in (float, int):
                result["threads" if field == "total" else field] = value
    if "process_rss_mb" not in result:
        raise ValueError("Missing process metrics")
    return result


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--samples", type=int, default=1440)
    parser.add_argument("--interval", type=int, default=60)
    args = parser.parse_args()
    if not 1 <= args.samples <= 100000 or not 5 <= args.interval <= 3600:
        parser.error("samples 1..100000, interval 5..3600 s")
    config = Path(__file__).resolve().parents[2] / "Config.json"
    api = json.loads(config.read_text(encoding="utf-8-sig"))["api"]
    port = int(api["port"])
    req = Request(f"http://127.0.0.1:{port}/runtime/diagnostics")
    if api.get("auth", {}).get("active"):
        req.add_header("VBot-API-Key", api["auth"]["api_key"])
    client = build_opener(ProxyHandler({}), LocalOnly())
    failures = 0
    for index in range(args.samples):
        started = time.monotonic()
        record = {"sample": index + 1, "epoch": int(time.time())}
        try:
            with client.open(req, timeout=4) as response:
                record.update(metrics(json.loads(response.read(1048576))))
        except (OSError, HTTPException, ValueError, AttributeError, TypeError) as error:
            failures += 1
            record["error"] = type(error).__name__
        record["failures"] = failures
        print(json.dumps(record), flush=True)
        if index + 1 < args.samples:
            time.sleep(max(0, args.interval - (time.monotonic() - started)))
    return int(bool(failures))


if __name__ == "__main__":
    raise SystemExit(main())
