#!/bin/bash
# Install Hub dependencies, USB permissions and additive mic and speaker PCMs.
set -euo pipefail
usage() { echo "Usage: bash $0 [account] [--check|--install|--auto]" >&2; exit 2; }
mode=''
account=''
for arg in "$@"; do
    case "$arg" in
        --check|--install|--auto) [[ -z "$mode" ]] || usage; mode=$arg ;;
        -*|'') usage ;;
        *) [[ -z "$account" ]] || usage; account=$arg ;;
    esac
done
mode=${mode:---install}
src=$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd -P)
install_hub_key() {
    local key_dir=/etc/vbot-one-hub
    local expected=92e8bab1689da58b1b562ccb697f0c7b69fd08264a9412c6f57f30ccb3fb6ba7
    local key="$key_dir/release.pub" source="$src/release.pub"
    [[ -f "$source" && ! -L "$source" && ! -L "$key_dir" && ! -L "$key" ]] ||
        { echo 'One Hub: missing key or unexpected symlink.' >&2; return 1; }
    [[ $(tr -d '\r' < "$source" | sha256sum | cut -d' ' -f1) == "$expected" ]] ||
        { echo 'One Hub: unexpected bundled public key.' >&2; return 1; }
    if [[ -e "$key" ]]; then
        [[ -f "$key" && $(tr -d '\r' < "$key" | sha256sum | cut -d' ' -f1) == "$expected" ]] ||
            { echo 'One Hub: different signing key already installed, leaving it unchanged.' >&2; return 1; }
    elif [[ $mode == --check ]]; then
        echo 'One Hub: release.pub missing. Run --install.' >&2
        return 1
    fi
    if [[ $mode != --check ]]; then
        [[ $EUID == 0 ]] || { echo 'Run with sudo or use --check.' >&2; return 1; }
        if [[ ! -d "$key_dir" ]]; then install -d -o root -g root -m 0755 "$key_dir"; fi
        [[ $(stat -c %u "$key_dir") == 0 && $((8#$(stat -c %a "$key_dir") & 022)) == 0 ]] ||
            { echo 'Unsafe owner or permissions on /etc/vbot-one-hub.' >&2; return 1; }
        if [[ ! -e "$key" ]]; then
            local tmp
            tmp=$(mktemp "$key_dir/.release.XXXXXXXX")
            tr -d '\r' < "$source" > "$tmp"
            if [[ $(sha256sum "$tmp" | cut -d' ' -f1) != "$expected" ]]; then
                unlink "$tmp"; return 1
            fi
            chmod 0644 "$tmp"
            mv -T "$tmp" "$key"
        fi
    fi
    [[ $(stat -c %u "$key") == 0 && $((8#$(stat -c %a "$key") & 022)) == 0 ]] ||
        { echo 'Unsafe owner or permissions on release.pub.' >&2; return 1; }
    echo 'One Hub: firmware verification key OK.'
}
# Armbian --auto also provisions the key before a Hub is connected.
install_hub_key
if [[ $mode == --auto ]]; then
    # Optional step during OS installation. Never guess between devices.
    hubs=()
    for usb in /sys/bus/usb/devices/*; do
        [[ -r $usb/idVendor && -r $usb/idProduct && -r $usb/product ]] || continue
        [[ $(<"$usb/idVendor") == cafe && $(<"$usb/idProduct") == 40a3 &&
           $(<"$usb/product") == "VBot One Hub" ]] || continue
        hubs+=("$usb")
    done
    if (( ${#hubs[@]} != 1 )); then
        echo "One Hub: found ${#hubs[@]} matching USB devices. Skipping automatic installation."
        exit 0
    fi
    command -v udevadm >/dev/null && udevadm settle --timeout=10 || :
    mode=--install
fi
account=${account:-${SUDO_USER:-$(id -un)}}
speaker=$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd -P)/install_vbot_one_hub_speaker.sh
src=$(dirname "$speaker")
root=$(cd "$src/../.." && pwd -P)
if [[ ! -f "$root/Start.py" ]]; then
    root="$(getent passwd "$account" | cut -d: -f6)/VBot_Offline"
fi
case "$(dpkg --print-architecture)" in
    armhf) binary="$src/bin/vbot-one-hub" ;;
    arm64) binary="$src/bin/arm64/vbot-one-hub" ;;
    *) echo 'Requires armhf or arm64.' >&2; exit 1 ;;
esac
[[ "$account" =~ ^[a-zA-Z_][a-zA-Z0-9_-]*$ && "$root" =~ ^/[a-zA-Z0-9_./-]+$ ]] || exit 2
for file in "$binary" "$src"/{hub_web.py,vbot-one-hub.service,vbot-one-hub-web.service} "$root/Start.py"; do
    [[ -f "$file" ]] || { echo "Missing $file" >&2; exit 1; }
done
[[ -r "$speaker" && -f "$speaker" ]] || { echo "Missing $speaker" >&2; exit 1; }
bash -n "$speaker"
id "$account" >/dev/null
if [[ $(id -u "$account") == 0 ]]; then echo 'Specify the non-root VBot account.' >&2; exit 2; fi
missing=()
for package in python3-serial python3-numpy alsa-utils usbutils openssl udisks2; do
    dpkg-query -W -f='${Status}' "$package" 2>/dev/null | grep -qx 'install ok installed' || missing+=("$package")
done
groups=$(id -nG "$account")
needed=()
for group in dialout audio; do
    [[ " $groups " == *" $group "* ]] || needed+=("$group")
done
if [[ $mode == --install ]]; then
    [[ $EUID == 0 ]] || { echo 'Run with sudo or use --check.' >&2; exit 2; }
    if ((${#missing[@]})); then
        apt-get update
        apt-get install -y "${missing[@]}"
    fi
    if ((${#needed[@]})); then
        usermod -aG dialout,audio "$account"
        echo "Log out and back in to refresh groups for $account."
    fi
elif ((${#missing[@]} || ${#needed[@]})); then
    echo "Missing packages: ${missing[*]:-none}. Missing groups: ${needed[*]:-none}." >&2
    exit 1
fi
as_user=()
if [[ $EUID == 0 ]]; then as_user=(runuser -u "$account" --); else [[ $(id -un) == "$account" ]] || exit 2; fi
cd "$root"
"${as_user[@]}" /usr/bin/python3 -B -c 'from Lib_VBot_RP2040 import _ServiceCDC' ||
    { echo 'Update Lib_VBot_RP2040 for this Python version before installing.' >&2; exit 1; }
"${as_user[@]}" python3 -B - <<'PY'
import os,serial
from serial.tools.list_ports import comports
print('pySerial',serial.VERSION)
ports=[p for p in comports() if (p.vid,p.pid)==(0xcafe,0x40a3)]
for p in ports:
    print(p.device,p.serial_number)
    if not os.access(p.device,os.R_OK|os.W_OK): raise SystemExit('Check dialout permissions')
if len(ports)!=1: raise SystemExit('Connect exactly one VBot One Hub and repeat the command.')
PY
# Also synchronize PCM,0 when an existing Hub profile is reused.
if [[ $mode == --install ]]; then
    echo 'USB stereo: 0 dB. New Hub speaker mixer: 250/255. Microphone: ALSA softvol. Existing mixer levels are preserved.'
fi
bash "$speaker" "$mode"
if [[ $mode == --install ]]; then
    dst=/usr/local/lib/vbot-one-hub
    install -d -m 0755 "$dst"
    install -m 0755 "$binary" "$dst/vbot-one-hub.new"
    mv -f "$dst/vbot-one-hub.new" "$dst/vbot-one-hub"
    for unit in vbot-one-hub.service vbot-one-hub-web.service; do
        sed -e "s|@ACCOUNT@|$account|g" -e "s|@ROOT@|$root|g" "$src/$unit" > "/etc/systemd/system/$unit"
        chmod 0644 "/etc/systemd/system/$unit"
    done
    systemctl daemon-reload
    systemctl enable vbot-one-hub.service
    systemctl restart vbot-one-hub.service
    for attempt in {1..40}; do
        [[ -S /run/vbot-one-hub/usb.sock && -S /run/vbot-one-hub/control.sock ]] && break
        sleep .25
    done
    [[ -S /run/vbot-one-hub/usb.sock && -S /run/vbot-one-hub/control.sock ]] || {
        echo 'Check journalctl -u vbot-one-hub -u vbot-one-hub-web' >&2; exit 1;
    }
    echo 'Hub service installed. Select the input and output in Config.php, save and restart VBot.'
fi
if [[ "$mode" == --install || -S /run/vbot-one-hub/usb.sock ]]; then
    "${as_user[@]}" /usr/bin/python3 -B - <<'PY'
from Lib_VBot_RP2040 import RP2040, _ServiceCDC
import time
for attempt in range(6):
    try:
        with RP2040() as hub:
            if not isinstance(hub._native, _ServiceCDC):
                raise RuntimeError('Rust service unavailable')
            print('USB service OK:', hub.get_device_info()['release'])
        break
    except OSError:
        if attempt == 5:
            raise SystemExit('Stop old VBot/Serial clients, then run --check again.')
        time.sleep(1)
PY
fi
