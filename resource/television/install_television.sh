#!/usr/bin/env bash
set -euo pipefail
if [[ $(id -u) == 0 ]]; then echo "Chạy bằng tài khoản VBot, không dùng sudo."; exit 1; fi
base="$HOME/.local/share/vbot/television"
case "${1:---check}" in
  --check)
    python3 - <<'PY'
import importlib.metadata as md, sys
from pathlib import Path
for name,mod in [('discovery','zeroconf'),('android_tv','androidtvremote2'),('samsung','samsungtvws'),('lg_webos','aiowebostv'),('google_cast','PyChromecast'),('dlna / sony','aiohttp')]:
    sys.path.insert(0,str(Path.home()/'.local/share/vbot/television'/name))
    try:print(name,md.version(mod))
    except md.PackageNotFoundError:print(name,'Chưa cài')
    sys.path.pop(0)
PY
    exit;;
  android_tv) packages=(androidtvremote2==0.0.13 aiofiles==24.1.0); module=androidtvremote2;;
  samsung) packages=(samsungtvws==3.0.5); module=samsungtvws;;
  lg_webos) packages=(aiowebostv==0.4.2); module=aiowebostv;;
  google_cast) packages=(PyChromecast==13.1.0); module=pychromecast;;
  discovery) packages=(zeroconf==0.131.0); module=zeroconf;;
  *) echo "Dùng --check | android_tv | samsung | lg_webos | google_cast | discovery"; exit 2;;
esac
umask 077
mkdir -p "$base"
dir="$base/$1"
tmp=$(mktemp -d "$base/.install.XXXXXXXX")
# Keep VBot's shared libraries unchanged. Verify actual imports before switching.
if [[ $1 == android_tv ]]; then
    python3 -c 'import cryptography' || packages+=(cryptography)
    if python3 -c 'import google.protobuf as p; print("Protobuf VBot:",p.__version__); assert p.__version__ in ("4.25.8","5.29.6")' 2>/dev/null; then
        echo "Dùng chung protobuf với VBot."
    else
        echo "Môi trường cũ hoặc chưa kiểm thử. Cài protobuf riêng cho Android TV."
        packages+=(protobuf==4.25.8)
    fi
fi
python3 -m pip install --no-deps --target "$tmp" "${packages[@]}"
check() {
    python3 - "$tmp" "$module" <<'PY'
import sys,importlib
if sys.argv[2]=='androidtvremote2':sys.path.insert(0,sys.argv[1])
else:sys.path.append(sys.argv[1])
importlib.import_module(sys.argv[2])
if sys.argv[2]=='pychromecast':importlib.import_module('pychromecast.controllers.youtube')
PY
}
if ! check; then
    if [[ $1 == android_tv ]]; then
        echo "Không nạp được Android TV. Giữ nguyên bản đang dùng." >&2
        exit 1
    fi
    python3 -m pip install --target "$tmp" "${packages[@]}"
    check
fi
if [[ -e $dir ]]; then mv -- "$dir" "$tmp.previous"; fi
mv -- "$tmp" "$dir"
echo "Đã cài $1. Khởi động lại VBot nếu thư viện đang được dùng."
