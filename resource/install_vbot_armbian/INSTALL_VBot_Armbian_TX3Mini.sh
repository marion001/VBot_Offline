#!/usr/bin/env bash
set -Eeuo pipefail
# BEGIN VBOT RELEASE BOOTSTRAP (identical in standalone installers)
vbot_release_assets() {
    /usr/bin/python3 -I - "$@" <<'VBOTZIP'
import fcntl, hashlib, os, shutil, subprocess, sys, tempfile, time, urllib.request, zipfile
from pathlib import Path

url = "https://github.com/marion001/VBot_Offline/releases/download/Armbian_Backup_INSTALL_FULL_LIB/Armbian_Backup.zip"
files = {
    "Magicsee_N5/n5.tar": "a1f1e7ac43246df157829fc6bba10349a82eb271f9d514371dabf3297f71129a",
    "Magicsee_N5/meson-gxl-s905x-magicsee-n5.dtb": "3b6d0f6a735df735866f5d0ea6dd5a44ed4653fc7c3beb07d9396d04a2092291",
    "Magicsee_N5/meson-gxl-s905x-magicsee-n5-rtl8723bs-test.dtb": "182a5ddd21dbb061827833390c028cfb40860c27ac40316ad113b1eac64469bc",
    "Magicsee_N5/rtl8723bs_config.bin": "2de98f7c01e7218a1775c1fa10bc923d9c68fee0a46222123263a9dbd516b8d5",
    "Magicsee_N5/SHA256SUMS": "178c1bb607681cc8f5d7cb5dc5de73b2bb919a9e61a16b0f4c71ccb4934077c4",
    "install_vbot_armbian_generic.sh": None,
    "VBot_Armbian_Media.sh": None,
}
os.umask(0o077)
base = Path("/var/cache/vbot-armbian") if os.geteuid() == 0 else Path.home()/".cache/vbot-armbian"
cache = base/"release"
cache.mkdir(parents=True, exist_ok=True)
def valid(path, expected):
    if path.is_symlink() or not path.is_file():
        return False
    if expected is None:
        return path.stat().st_size > 0
    with path.open("rb") as stream:
        return hashlib.file_digest(stream, "sha256").hexdigest() == expected

def fetch(dest, cached):
    print("Downloading " + url, file=sys.stderr)
    for attempt in range(3):
        try:
            with urllib.request.urlopen(url, timeout=60) as response, dest.open("wb") as out:
                if not response.geturl().startswith("https://"):
                    sys.exit("Insecure redirect")
                tag = response.headers.get("ETag", "")
                if tag and tag == cached:
                    return None
                length = response.headers.get("Content-Length")
                while chunk := response.read(1024*1024):
                    out.write(chunk)
                if length and out.tell() != int(length):
                    raise OSError("Incomplete ZIP")
            return tag
        except OSError as error:
            if attempt == 2:
                sys.exit(f"Download failed: {error}. Retry or set VBOT_BACKUP_ZIP.")
            time.sleep(2 ** attempt)

with (cache/".lock").open("a") as lock:
    fcntl.flock(lock, fcntl.LOCK_EX)
    local = os.environ.get("VBOT_BACKUP_ZIP")
    stamp = cache/".etag"
    with tempfile.TemporaryDirectory(dir=cache) as tmp:
        archive = Path(local) if local else Path(tmp)/"Armbian_Backup.zip"
        cached = ""
        if not local and stamp.is_file() and all(valid(cache/k, v) for k,v in files.items()):
            cached = stamp.read_text()
        tag = "" if local else fetch(archive, cached)
        if tag is not None:
            with zipfile.ZipFile(archive) as z:
                prefix = "" if "Magicsee_N5/n5.tar" in z.namelist() else "Armbian_Backup/"
                for name, expected in files.items():
                    temp = Path(tmp)/Path(name).name
                    with z.open(prefix + name) as src, temp.open("wb") as out:
                        shutil.copyfileobj(src, out, 1024*1024)
                    if not valid(temp, expected):
                        sys.exit("Invalid release file: " + name)
                    if name.endswith(".sh"):
                        temp.write_bytes(temp.read_bytes().replace(b"\r\n", b"\n"))
                        subprocess.run(["bash", "-n", str(temp)], check=True)
            stamp.unlink(missing_ok=True)
            for name in files:
                target = cache/name
                target.parent.mkdir(exist_ok=True)
                (Path(tmp)/target.name).replace(target)
            stamp.write_text(tag)
    print(cache)
VBOTZIP
}
# END VBOT RELEASE BOOTSTRAP
# Maintenance uses the installed tree when running a standalone installer.
case ${1:-} in
  --diagnostics|--repair|--prepare-image)
    operation=$1
    shift
    base=$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd -P)
    if [[ ! -f "$base/../tools/system_diagnostics.py" ]]; then
      base=/home/pi/VBot_Offline/resource/install_vbot_armbian
    fi
    case $operation in
      --diagnostics)
        [[ $# -eq 0 ]] || { echo "--diagnostics takes no arguments" >&2; exit 2; }
        exec /usr/bin/python3 -I -B "$base/../tools/system_diagnostics.py" ;;
      --repair) exec bash "$base/install_vbot_armbian_generic.sh" --repair-deps "$@" ;;
      --prepare-image) exec bash "$base/prepare_vbot_image.sh" "$@" ;;
    esac ;;
esac

root=/home/pi/VBot_Offline
here=$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd -P)
generic=install_vbot_armbian_generic.sh
media_helper=VBot_Armbian_Media.sh
state=/var/lib/vbot-tx3mini
boot=/boot/uEnv.txt
stock=/dtb/amlogic/meson-gxl-s905w-tx3-mini.dtb
trial=/dtb/amlogic/meson-gxl-s905w-tx3-mini-rtl8723bs-test.dtb
bt_node=/soc/bus@c1100000/serial@84c0/bluetooth
firmware=rtl_bt/rtl8723bs_config.bin
media_archive=
basic=false
bundle=

fail() { printf '%s\n' "$*" >&2; exit 1; }

usage() {
    printf '%s\n' 'bash INSTALL_VBot_Armbian_TX3Mini.sh --check' \
        'sudo bash INSTALL_VBot_Armbian_TX3Mini.sh --install [--lan CIDR] [--media-archive /path/n5.tar | --basic]' \
        'sudo bash INSTALL_VBot_Armbian_TX3Mini.sh --resume [--media-archive /path/n5.tar | --basic]' \
        'bash INSTALL_VBot_Armbian_TX3Mini.sh --verify'
}

mode=${1:---help}
case $mode in
    --help|-h) usage; exit ;;
    --check|--install|--resume|--verify|--finish) ;;
    *) usage; exit 2 ;;
esac
shift
generic_args=()
while (( $# )); do
    case $1 in
        --lan)
            (( $# >= 2 )) || fail 'Missing LAN CIDR.'
            generic_args+=("$1" "$2")
            shift 2
            ;;
        --sudo-nopasswd)
            [[ $mode == --install ]] || fail '--sudo-nopasswd requires --install.'
            generic_args+=("$1")
            shift
            ;;
        --media-archive)
            [[ $mode == --check || $mode == --install || $mode == --resume ]] || fail 'Use --media-archive with --check, --install or --resume.'
            (( $# >= 2 )) || fail 'Missing media archive path.'
            media_archive=$(realpath -e -- "$2")
            shift 2
            ;;
        --basic)
            [[ $mode == --check || $mode == --install || $mode == --resume ]] || fail 'Use --basic with --check, --install or --resume.'
            basic=true
            shift
            ;;
        *) fail "Unknown option: $1" ;;
    esac
done

[[ -r /proc/device-tree/model ]] || fail 'Missing Device Tree model.'
[[ $(tr -d '\000' </proc/device-tree/model) == 'Oranth Tanix TX3 Mini' ]] ||
    fail 'This installer is for the Oranth Tanix TX3 Mini.'
. /etc/os-release
[[ ${VERSION_CODENAME:-} == bookworm && $(dpkg --print-architecture) == arm64 ]] ||
    fail 'Armbian Bookworm ARM64 is required.'

run_generic() {
    local script
    for script in "${bundle:-$here}/$generic" "$here/$generic" "$root/resource/install_vbot_armbian/$generic" "$state/$generic"; do
        if [[ -s $script ]]; then bash "$script" "$@"; return; fi
    done
    fail "Place $generic beside INSTALL_VBot_Armbian_TX3Mini.sh."
}

load_media_helper() {
    local path
    for path in "${bundle:-$here}/$media_helper" "$here/$media_helper" "$root/resource/install_vbot_armbian/$media_helper"; do
        if [[ -s $path ]]; then source "$path"; media_helper_path=$path; return; fi
    done
    fail "Place $media_helper beside the installer."
}

prepare_acl() {
    local welcome=$root/resource/sound/welcome
    [[ $(realpath -m -- "$welcome") == "$welcome" ]] || fail 'Unexpected welcome path.'
    install -d -o pi -g pi -m750 "$welcome"
    setfacl -m u:www-data:--x "$root/resource/sound"
    setfacl -m u:www-data:r-x,d:u:www-data:r-x "$welcome"
    find "$welcome" -maxdepth 1 -type f -user pi -exec setfacl -m u:www-data:r-- -- {} +
    install_config_acl_watch
}

check_boot() {
    local device
    [[ -f /boot$stock && -f $boot && $(grep -c '^FDT=' "$boot") == 1 ]] ||
        fail 'Expected the stock TX3 Mini DTB and one FDT entry in /boot/uEnv.txt.'
    grep -Fxq "FDT=$stock" "$boot" || grep -Fxq "FDT=$trial" "$boot" ||
        fail 'Unexpected FDT entry.'
    if grep -Fxq "FDT=$stock" "$boot"; then
        [[ $(sha256sum "/lib/firmware/$firmware" | cut -d' ' -f1) == e120988a772efa67cd3c55eee84b00d24aa7fbf0109f8d2adaecc3ec3ff6d280 ]] ||
            fail 'The stock RTL8723BS firmware config differs from the tested image.'
    fi
    for device in /sys/bus/sdio/devices/*; do
        if grep -Fxiq 0x024c "$device/vendor" 2>/dev/null && grep -Fxiq 0xb723 "$device/device" 2>/dev/null; then
            return
        fi
    done
    fail 'The tested Realtek RTL8723BS SDIO device was not detected.'
}

check_media_archive() {
    if [[ $basic == true ]]; then
        [[ -z $media_archive ]] || fail 'Choose either --basic or --media-archive.'
        return
    fi
    if [[ -z $media_archive ]]; then
        if bundle=$(vbot_release_assets); then
            media_archive=$bundle/Magicsee_N5/n5.tar
        else
            [[ -z ${VBOT_BACKUP_ZIP:-} ]] || fail 'Invalid local ZIP'
            bundle=
        fi
    fi
    if [[ -z $media_archive ]]; then
        local candidate
        for candidate in "$here/n5.tar" "$here/../../Armbian_Backup/Magicsee_N5/n5.tar" /boot/Armbian_Backup/Magicsee_N5/n5.tar; do
            if [[ -f $candidate ]]; then media_archive=$candidate; break; fi
        done
    fi
    [[ -n $media_archive ]] || fail 'Full installation needs the verified n5.tar. Supply --media-archive or select --basic.'
    [[ $(sha256sum -- "$media_archive" | cut -d' ' -f1) == a1f1e7ac43246df157829fc6bba10349a82eb271f9d514371dabf3297f71129a ]] ||
        fail 'The N5 media archive does not match the tested backup.'
}

ensure_root_space() {
    local root_part disk plan status=0 backup
    if (( $(df -Pk / | awk 'END {print $4}') > 5200000 )); then return; fi
    root_part=$(findmnt -n -o SOURCE --mountpoint /)
    [[ $root_part =~ ^(/dev/mmcblk[0-9]+)p2$ ]] || fail 'Automatic expansion requires MMC partition 2.'
    disk=${BASH_REMATCH[1]}
    [[ $(findmnt -n -o SOURCE --mountpoint /boot) == "${disk}p1" &&
       $(findmnt -n -o FSTYPE --mountpoint /) == ext4 ]] || fail 'Expected ext4 root and boot on the same MMC device.'
    if ! command -v growpart >/dev/null; then
        apt-get update
        apt-get install -y --no-install-recommends cloud-guest-utils
    fi
    plan=$(LC_ALL=C growpart -N "$disk" 2 2>&1) || status=$?
    case $status in
        0)
            backup=$(mktemp /root/vbot-tx3-partitions.XXXXXXXX.sfdisk)
            sfdisk --dump "$disk" >"$backup"
            LC_ALL=C growpart "$disk" 2
            ;;
        1) [[ $plan == *NOCHANGE* ]] || fail "$plan" ;;
        *) fail "$plan" ;;
    esac
    resize2fs "$root_part"
    (( $(df -Pk / | awk 'END {print $4}') > 5200000 )) || fail 'Root still needs more than 5 GiB free.'
}

configure_respeaker() {
    if [[ -e /etc/asound.conf || ! -r /proc/asound/ArrayUAC10/stream0 ]]; then return; fi
    cat >/etc/asound.conf <<'ALSA'
pcm.dmixer {
    type dmix
    ipc_key 1024
    ipc_key_add_uid false
    ipc_perm 0666
    slave {
        pcm "hw:ArrayUAC10,0"
        format S24_3LE
        rate 16000
        channels 2
        period_time 0
        period_size 320
        buffer_size 2560
    }
}
pcm.softvol {
    type softvol
    slave.pcm "dmixer"
    control { name "VBot_DAC_Speaker" card ArrayUAC10 }
}
pcm.dmic_sv {
    type softvol
    slave.pcm "hw:ArrayUAC10,0"
    control { name "VBot_DAC_Microphone" card ArrayUAC10 }
    min_dB -3.0
    max_dB 30.0
}
pcm.!default {
    type asym
    playback.pcm { type plug slave.pcm "softvol" }
    capture.pcm { type plug slave.pcm "dmic_sv" }
}
ctl.!default { type hw card ArrayUAC10 }
ctl.softvol { type hw card ArrayUAC10 }
ctl.dmixer { type hw card ArrayUAC10 }
ALSA
}

prepare_bluetooth() {
    local override=/lib/firmware/updates/$firmware
    local backup
    if grep -Fxq "FDT=$trial" "$boot"; then
        [[ -f /boot$trial && -f $override ]] || fail 'Incomplete TX3 Mini Bluetooth setup.'
        return
    fi
    [[ ! -e $override && ! -L $override && ! -e /boot$trial ]] ||
        fail 'A Bluetooth firmware override or trial DTB already exists.'
    [[ $(fdtget -t s "/boot$stock" "$bt_node" compatible) == brcm,bcm4334-bt ]] ||
        fail 'The stock Bluetooth node differs from the tested DTB.'

    install -d -m700 /var/backups/vbot
    backup=$(mktemp -d /var/backups/vbot/tx3mini.XXXXXXXX)
    cp -- "$boot" "$backup/uEnv.txt"
    cp -- "/boot$stock" "$backup/trial.dtb"
    fdtput -t s "$backup/trial.dtb" "$bt_node" compatible realtek,rtl8723bs-bt
    /usr/bin/python3 - "/lib/firmware/$firmware" "$backup/rtl8723bs_config.bin" <<'PY'
import hashlib
import sys
from pathlib import Path

source, destination = map(Path, sys.argv[1:])
data = bytearray(source.read_bytes())
data[21:24] = bytes.fromhex("50 00 00")
assert hashlib.sha256(data).hexdigest() == "2de98f7c01e7218a1775c1fa10bc923d9c68fee0a46222123263a9dbd516b8d5"
destination.write_bytes(data)
PY
    install -m644 "$backup/uEnv.txt" "$boot.tx3-stock"
    install -m644 "$backup/trial.dtb" "/boot$trial"
    install -Dm644 "$backup/rtl8723bs_config.bin" "$override"
    sed "s|^FDT=.*|FDT=$trial|" "$backup/uEnv.txt" >"$boot.tx3-next"
    mv -- "$boot.tx3-next" "$boot"
    sync
    printf 'Original boot settings saved in %s and %s.tx3-stock\n' "$backup" "$boot"
}

case $mode in
    --check)
        check_boot
        check_media_archive
        load_media_helper
        if (( $(df -Pk / | awk 'END {print $4}') <= 5200000 )); then
            root_part=$(findmnt -n -o SOURCE --mountpoint /)
            [[ $root_part =~ ^(/dev/mmcblk[0-9]+)p2$ ]] || fail 'Root needs more than 5 GiB free.'
            disk=${BASH_REMATCH[1]}
            [[ $(findmnt -n -o SOURCE --mountpoint /boot) == "${disk}p1" &&
               $(findmnt -n -o FSTYPE --mountpoint /) == ext4 ]] || fail 'Automatic root expansion requires ext4 on the same MMC device as /boot.'
            echo 'Root low on space. --install will test whether the MMC partition can grow before installing VBot.'
        fi
        run_generic --check --board-managed --airplay --bluetooth-audio "${generic_args[@]}"
        ;;
    --install|--resume)
        (( EUID == 0 )) || fail 'Run this mode with sudo or as root.'
        check_boot
        if [[ $mode == --install && -f $state/install-complete ]]; then
            echo 'TX3 Mini installation already completed. Reboot if pending, then run --verify as pi.'
            exit 0
        fi
        if [[ $mode == --install && ! -e $root ]]; then ensure_root_space; fi
        check_media_archive
        load_media_helper
        if [[ $mode == --install && ( ! -e $root || -f /var/lib/vbot-armbian/pending-dependencies ) ]]; then
            configure_respeaker
            run_generic --install --board-managed --airplay --bluetooth-audio --sudo-nopasswd "${generic_args[@]}"
        else
            [[ -f $root/.vbot-managed-permissions &&
               -s /var/lib/vbot-armbian/python-requirements.txt &&
               -s /home/pi/.config/systemd/user/VBot_Offline.service ]] ||
                fail 'Resume requires the existing managed VBot runtime, dependency record and user service.'
            echo 'Continuing from the installed VBot runtime.'
            configure_respeaker
            systemctl enable --now bluetooth.service bluealsa.service bluealsa-aplay.service shairport-sync.service
            touch /var/lib/vbot-armbian/{airplay,bluetooth-audio}.enabled
        fi
        prepare_acl
        permissions=$here/VBot_Permissions.sh
        [[ -s $permissions ]] || permissions=$here/../VBot_Permissions.sh
        if [[ -s $permissions && ! $permissions -ef $root/resource/VBot_Permissions.sh ]]; then
            install -o pi -g pi -m755 "$permissions" "$root/resource/VBot_Permissions.sh"
            runuser -u pi -- bash "$root/resource/VBot_Permissions.sh" --apply
        fi
        if grep -q -- '--usb-respeaker' "$root/resource/VBot_Permissions.sh"; then
            bash "$root/resource/VBot_Permissions.sh" --usb-respeaker
        fi
        set_image_identity
        install_native_audio
        apt-get install -y --no-install-recommends device-tree-compiler
        install -Dm755 "${BASH_SOURCE[0]}" "$state/INSTALL_VBot_Armbian_TX3Mini.sh"
        install -m644 "$media_helper_path" "$state/$media_helper"
        install_shared_audio_route
        install_debian_media_route
        if [[ -n $media_archive ]]; then
            install -d -m700 /var/backups/vbot
            stage_media_archive
            install_n5_services
            install_airplay2
            touch "$state/media-staged"
        fi
        cat >/etc/systemd/system/vbot-tx3mini-finish.service <<'UNIT'
[Unit]
Description=Install VBot Bluetooth services on TX3 Mini
After=bluetooth.service bluealsa.service NetworkManager.service
Wants=bluetooth.service bluealsa.service NetworkManager.service
ConditionPathExists=!/var/lib/vbot-tx3mini/bluetooth-ready

[Service]
Type=oneshot
ExecStart=/bin/bash /var/lib/vbot-tx3mini/INSTALL_VBot_Armbian_TX3Mini.sh --finish
TimeoutStartSec=240

[Install]
WantedBy=multi-user.target
UNIT
        prepare_bluetooth
        systemctl daemon-reload
        systemctl enable vbot-tx3mini-finish.service
        touch "$state/install-complete"
        echo 'Installation complete. Reboot, then run bash INSTALL_VBot_Armbian_TX3Mini.sh --verify as pi.'
        ;;
    --finish)
        (( EUID == 0 )) || fail 'Run --finish with sudo.'
        load_media_helper
        finish_bluetooth
        ;;
    --verify)
        run_generic --verify
        [[ $(hostnamectl --static) == VBot-Assistant-Armbian && -s /os_image_created.txt ]] ||
            fail 'VBot image hostname or image marker is missing.'
        /usr/bin/python3 -c 'import ctypes; lib=ctypes.CDLL("/home/pi/VBot_AEC3/webrtc-2.1/libvbot_aec3_music_2_1.so"); lib.vbot_apm_version.restype=ctypes.c_char_p; assert lib.vbot_apm_version()==b"2.1"; print("WebRTC 2.1 OK")'
        systemctl is-active vbot-config-acl.path vbot-bluetooth-agent.service vbot-bt-source.service
        [[ -f $state/bluetooth-ready ]] || fail 'Bluetooth setup has not completed. Check vbot-tx3mini-finish.service.'
        bluetoothctl list | awk '/^Controller / { print; found=1 } END { exit !found }'
        if [[ -f $state/media-staged ]]; then
            systemctl is-active nqptp shairport-sync vbot-multiroom vbot-multiroom-controller vbot-multiroom-bridge vbot-pan-policy.timer
            /usr/local/bin/bluealsactl status
            /opt/vbot-tx3-media/bin/shairport-sync -V
        fi
        ;;
esac
