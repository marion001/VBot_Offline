"""On-demand health samples. No recording, network requests or background workers."""
import sys
import time
import threading
from collections import deque
from importlib.machinery import SourceFileLoader, ExtensionFileLoader, PathFinder
from contextlib import contextmanager

startup = {}
samples = deque(maxlen=31)
lock = threading.Lock()

@contextmanager
def profile(root):
    """Time project module execution only, without tracing every Python call."""
    import os
    owner = threading.get_ident()
    root = os.path.normcase(os.path.abspath(root))

    class ProjectFinder:
        @staticmethod
        def find_spec(fullname, path=None, target=None):
            if path is not None or threading.get_ident() != owner:
                return None
            spec = PathFinder.find_spec(fullname, path, target)
            if spec is None or not isinstance(spec.loader, (SourceFileLoader, ExtensionFileLoader)):
                return spec
            if os.path.normcase(os.path.dirname(os.path.abspath(spec.origin))) != root:
                return spec
            loader = spec.loader
            execute = loader.exec_module

            def timed(module):
                del loader.exec_module
                then = time.perf_counter()
                try:
                    return execute(module)
                finally:
                    startup[fullname] = round(1000*(time.perf_counter()-then), 2)

            loader.exec_module = timed
            return spec

    # Preserve earlier custom finders, including editors and test tools.
    start = time.perf_counter()
    finders = sys.meta_path
    if PathFinder in finders:
        finders.insert(finders.index(PathFinder), ProjectFinder)
    try:
        yield
    finally:
        if ProjectFinder in finders:
            finders.remove(ProjectFinder)
        startup['import_total'] = round(1000*(time.perf_counter()-start), 2)


def observe(data):
    now = time.monotonic()
    row = dict(data.get('process_usage') or {})
    row['rss_mb'] = (data.get('power_health') or {}).get('process_rss_mb')
    with lock:
        if not samples or now-samples[-1][0]>=30:
            samples.append((now,row))
        recent = [r for ts,r in samples if now-ts<=930]
    rising = []
    for field, threshold in [('rss_mb',32),('socket_count',12),('api_tasks',20),('fd_count',32)]:
        values=[r.get(field) for r in recent]
        if len(values)>=10 and all(isinstance(n,(float,int)) for n in values):
            if values[-1]-values[0]>=threshold and sum(b>a for a,b in zip(values,values[1:]))>=len(values)*0.6:
                rising.append(field)
    stale = []
    for name, state in ((data.get('watchdog') or {}).get('targets') or {}).items():
        checked = state.get('last_check')
        if state.get('enabled') and (state.get('consecutive_failures',0)>=3 or
                (isinstance(checked,(float,int)) and time.time()-checked>120)):
            stale.append(name)
    voice = (data.get('voice_latency') or {}).get('last') or {}
    stages = {k:voice[k] for k in ('stt_ms','process_ms','tts_first_ms') if isinstance(voice.get(k),(float,int))}
    return dict(startup_ms=dict(startup), samples=len(recent), rising=rising, stale=stale,
                longest_stage=max(stages,key=stages.get) if stages else None)
