"""One-shot CLI using the same registry, credential store and locks as VBot."""
import os
import json
import sys
from pathlib import Path

def main():
    root = Path(__file__).resolve().parents[2]
    os.chdir(root)
    sys.path.insert(0,str(root))
    import Lib_Television as tv
    try:
        cfg = json.loads((root/"Config.json").read_text(encoding="utf-8-sig"))
        p = json.loads(sys.argv[1] if len(sys.argv)>1 else sys.stdin.readline(8193))
        if p.get("command") in ("wake","wake_at","wake_query","sleep","sleep_at","sleep_query"):
            raise ValueError("Hẹn giờ cần VBot và API đang chạy.")
        result = tv.request(p,cfg,True)
        if result.get("pin_required"):
            if sys.stdin.isatty():
                import getpass
                result = tv.request(dict(action="pin",id=p["id"],value=getpass.getpass("PIN: ")),cfg,True)
            else:
                result = dict(success=False,message="Ghép Android TV cần VBot đang chạy hoặc CLI tương tác qua SSH.")
        print(json.dumps(result,ensure_ascii=False))
    finally:
        tv.close()

if __name__=="__main__":
    main()
