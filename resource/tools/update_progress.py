"""Small, public, non-sensitive snapshot for the updater's SSE stream."""
import json
import os
import tempfile
import time

_previous = (None, 0.)

def publish(root, stage, percent=None, restart_required=None):
    global _previous
    now = time.monotonic()
    if stage == _previous[0] and now - _previous[1] < 1 and percent != 100:
        return
    _previous = stage, now
    with tempfile.NamedTemporaryFile(mode="w", dir=root, delete=False) as stream:
        snapshot=dict(stage=stage, percent=percent, at=time.time())
        if isinstance(restart_required,bool):
            snapshot["restart_required"]=restart_required
        json.dump(snapshot, stream)
    try:
        os.chmod(stream.name, 0o644)
        os.replace(stream.name, root / ".vbot_update_progress.json")
    finally:
        if os.path.exists(stream.name):
            os.unlink(stream.name)
