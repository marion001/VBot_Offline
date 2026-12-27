"""VBot Smart TV protocol package."""

import sys
from pathlib import Path
for name in ("samsung", "lg_webos", "google_cast", "discovery"):
    folder = Path.home()/".local/share/vbot/television"/name
    if folder.is_dir() and str(folder) not in sys.path:
        sys.path.append(str(folder))
