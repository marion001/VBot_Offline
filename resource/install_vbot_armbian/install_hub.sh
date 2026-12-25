#!/bin/bash
# Add USB Hub dependencies to an existing VBot machine. Leave ALSA and Config.json alone.
set -euo pipefail
account=${1:-${SUDO_USER:-$(id -un)}}
id "$account" >/dev/null
if [[ $account == root ]]; then echo 'Specify the non-root VBot account.' >&2; exit 2; fi
if [[ ${2:-} != --check ]]; then
    [[ $EUID == 0 ]] || { echo 'Run with sudo or use --check.' >&2; exit 2; }
    missing=()
    for package in python3-serial alsa-utils usbutils openssl udisks2; do
        dpkg-query -W -f='${Status}' "$package" 2>/dev/null | grep -qx 'install ok installed' || missing+=("$package")
    done
    if ((${#missing[@]})); then
        apt-get update
        apt-get install -y "${missing[@]}"
    fi
    usermod -aG dialout,audio "$account"
fi
as_user=()
if [[ $EUID == 0 ]]; then as_user=(runuser -u "$account" --); else [[ $(id -un) == "$account" ]] || exit 2; fi
"${as_user[@]}" python3 - <<'PY'
import os,serial
from serial.tools.list_ports import comports
print('pySerial',serial.VERSION)
ports=[p for p in comports() if (p.vid,p.pid)==(0xcafe,0x40a3)]
for p in ports:
    print(p.device,p.serial_number)
    if not os.access(p.device,os.R_OK|os.W_OK): raise SystemExit('Check dialout permissions')
if not ports: print('Connect VBot One Hub and repeat --check')
PY
echo 'Log in again if group membership changed. Use the WebUI to choose Hub functions.'
