#!/usr/bin/env bash
# Install the common VBot runtime on an existing Armbian Bookworm ARM64 system.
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
trap 'printf "Installation stopped at line %s\n" "$LINENO" >&2' ERR

account=pi
vbot_home=/home/pi
vbot_path=$vbot_home/.local/bin:/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin
vbot_root=$vbot_home/VBot_Offline
root=$vbot_root
script_dir=$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd -P)
python=/usr/bin/python3
repo=https://github.com/marion001/VBot_Offline.git
branch=main-arm64
requirements=
lan=
passwordless=false
python_archive=
airplay=true
bluetooth_audio=true
board_managed=false
media_archive=
archive_sha256=a1f1e7ac43246df157829fc6bba10349a82eb271f9d514371dabf3297f71129a
state_dir=/var/lib/vbot-armbian
state=$state_dir
python_lock=$state_dir/python-requirements.txt
reference_manifest=$vbot_root/resource/pip_list_lib_armbian_bookworm_aarch64.txt
apt_requirements=(
    acl sudo git curl openssh-server dbus-user-session rsync
    apache2 libapache2-mod-php php-cli php-curl php-mbstring php-xml php-zip php-ssh2 php-gd php-sqlite3 composer
    python3-pip python3-serial udisks2 openssl usbutils python3-dev python3-dbus python3-gi python3-pyaudio python3-nmap python3-requests
    python3-numpy python3-psutil python3-pil python3-scipy python3-cairo python3-bs4 python3-pydbus
    build-essential pkg-config libpopt-dev swig libasound2-dev portaudio19-dev libspeexdsp-dev libffi-dev
    libjpeg-dev zlib1g-dev libfreetype6-dev libopenjp2-7-dev libtiff-dev libwebp-dev libxml2-dev libxslt1-dev
    alsa-utils libasound2 libportaudio2 libopus0 libsndfile1 libvlc5 vlc vlc-plugin-base ffmpeg
    usbutils nmap iputils-ping iw rfkill dnsmasq-base mosquitto avahi-daemon bluez
)
python_imports=(
    aiofiles aiohttp alsaaudio bs4 dbus edge_tts flask flask_cors gi
    google.auth google.generativeai google.cloud.speech_v1p1beta1 google.cloud.texttospeech
    google.protobuf google.cloud.translate google.cloud.speech_v2
    Levenshtein micro_features_cpp numpy nmap opuslib paho.mqtt.client PIL psutil pyaudio pydbus
    picovoice pvporcupine pvrhino pvrecorder pytubefix requests schedule scipy
    sounddevice speexdsp_ns speech_recognition tinytuya usb.core vlc webrtcvad yt_dlp zeroconf
)

fail() { printf '%s\n' "$*" >&2; exit 1; }
usage() {
    echo 'Usage: bash install_vbot_armbian_generic.sh --check [--airplay] [--bluetooth-audio] | --verify'
    echo '       sudo bash install_vbot_armbian_generic.sh --install [--lan CIDR] [--requirements FILE | --python-archive n5.tar] [--media-archive n5.tar] [--sudo-nopasswd]'
    echo '       sudo bash install_vbot_armbian_generic.sh --repair-deps [--requirements FILE]'
    echo '       sudo bash install_vbot_armbian_generic.sh --repair-media [--media-archive n5.tar]'
}

configure_media() {
    local helper="${bundle:-$script_dir}/VBot_Armbian_Media.sh"
    [[ -s $helper ]] || helper="$vbot_root/resource/install_vbot_armbian/VBot_Armbian_Media.sh"
    [[ -s $helper ]] || fail 'Place VBot_Armbian_Media.sh beside the installer.'
    source "$helper"
    set_image_identity
    install_config_acl_watch
    install_shared_audio_route
    install_debian_media_route
    if [[ -n $media_archive ]]; then
        stage_media_archive
        # Install the full N5 userspace set, including Log2ram and zram-tools.
        install_n5_services
        for unit in log2ram.service log2ram-daily.timer zramswap.service; do
            systemctl is-enabled --quiet "$unit" || fail "$unit was not enabled."
        done
        touch "$state_dir/ram-services.enabled"
        echo 'Log2ram and zram-tools enabled. Reboot after installation before running --verify.'
        install_airplay2
        touch "$state/media-staged"
    fi
    if bluetoothctl list | grep -q '^Controller '; then
        finish_bluetooth
    else
        echo 'Bluetooth packages are installed. Attach a supported controller and use --repair-media to finish A2DP and PAN.'
    fi
    install_native_audio
    touch "$state_dir/media-configured"
}

missing_apt_packages() {
    local package
    for package in "${apt_requirements[@]}"; do
        if [[ $(dpkg-query -W -f='${db:Status-Status}' "$package" 2>/dev/null) != installed ]]; then
            printf '%s\n' "$package"
        fi
    done
}

install_apt_dependencies() {
    local -a missing
    mapfile -t missing < <(missing_apt_packages)
    if (( ${#missing[@]} > 0 )); then
        apt-get -o Acquire::Retries=4 -o Acquire::https::Timeout=30 update
        apt-get -o Acquire::Retries=4 -o Acquire::https::Timeout=30 install -y --no-install-recommends --no-remove "${missing[@]}"
    fi
}

report_wifi_readiness() {
    if ! command -v nmcli >/dev/null || ! systemctl is-active --quiet NetworkManager.service; then
        echo 'Wi-Fi setup in Wifi.php requires an active NetworkManager. This image can still use Ethernet.' >&2
    elif ! nmcli -t -f TYPE device status | awk '$0 == "wifi" {found=1} END {exit !found}'; then
        echo 'NetworkManager is active but has no Wi-Fi interface. Check the Box driver or attach a supported USB Wi-Fi adapter.' >&2
    else
        echo 'NetworkManager detects a Wi-Fi interface.'
    fi
}

as_vbot() {
    if [[ $(id -un) == "$account" ]]; then
        env PATH="$vbot_path" "$@"
    else
        runuser -u "$account" -- env PATH="$vbot_path" "$@"
    fi
}

check_vbot_modules() {
    local diag="$vbot_root/resource/tools/system_diagnostics.py"
    if [[ -f "$diag" ]] && grep -q -- '--check-modules' "$diag"; then
        as_vbot "$python" -I -S "$diag" --check-modules
    elif [[ -e "$vbot_root/resource/tools/diagnostic_modules.txt" ]]; then
        echo "Missing compatible module checker: $diag" >&2
        return 1
    else
        echo "WARNING: legacy package without module inventory. Full ABI check unavailable." >&2
    fi
}

configure_user_path() {
    local profile=$vbot_home/.profile
    local dropin=$vbot_home/.config/systemd/user/VBot_Offline.service.d
    local session=/run/user/$(id -u "$account")
    # Appending the login setup also covers images with an empty profile.
    as_vbot bash -s -- "$profile" "$dropin" "$vbot_path" <<'BASH'
set -e
profile=$1
dropin=$2
mkdir -p "$HOME/.local/bin" "$dropin"
if ! grep -Fqx '# VBot user tools PATH' "$profile" 2>/dev/null; then
    cat >> "$profile" <<'PROFILE'

# VBot user tools PATH
case ":$PATH:" in
    *":$HOME/.local/bin:"*) ;;
    *) export PATH="$HOME/.local/bin:$PATH" ;;
esac
PROFILE
fi
printf '[Service]\nEnvironment=PATH=%s\n' "$3" > "$dropin/20-user-path.conf"
BASH
    if [[ -S $session/bus ]]; then
        as_vbot env XDG_RUNTIME_DIR="$session" systemctl --user daemon-reload
    fi
}

check_python_dependencies() {
    local status=0
    as_vbot "$python" -m pip check || status=1
    as_vbot "$python" - "${python_imports[@]}" <<'PY' || status=1
import subprocess
import sys

failed = []
for module in sys.argv[1:]:
    try:
        result = subprocess.run(
            [sys.executable, "-c", "import importlib, sys; importlib.import_module(sys.argv[1])", module],
            capture_output=True, text=True, timeout=25,
        )
    except subprocess.TimeoutExpired:
        failed.append(f"{module}: import timed out")
        continue
    if result.returncode:
        message = result.stderr.strip().splitlines()
        detail = message[-1] if message else f"exit {result.returncode}"
        failed.append(f"{module}: {detail}")
if failed:
    print("Python module checks failed:", *failed, sep="\n", file=sys.stderr)
    sys.exit(1)
print(f"Imported all {len(sys.argv) - 1} Python modules in the dependency check.")
PY
    return "$status"
}

write_python_lock() {
    "$python" - "$reference_manifest" "$requirements" <<'PY'
from pathlib import Path
import re
import sys

reference, overrides = sys.argv[1:]
pattern = re.compile(r"([A-Za-z0-9][A-Za-z0-9_.-]*)(?:==|\s+)([A-Za-z0-9][A-Za-z0-9.!+_-]*)")
packages = {}

def record(line, *, pinned_only=False):
    text = line.split("#", 1)[0].strip()
    if not text:
        return
    match = pattern.fullmatch(text)
    if not match or (pinned_only and "==" not in text):
        raise SystemExit(f"Expected an exact Python package version: {text}")
    name = re.sub(r"[-_.]+", "-", match[1].lower())
    packages[name] = match[2]

for line in Path(reference).read_text(encoding="utf-8").splitlines()[2:]:
    record(line)
if not packages:
    raise SystemExit("The Armbian Python version manifest is empty.")
if overrides:
    for line in Path(overrides).read_text(encoding="utf-8").splitlines():
        record(line, pinned_only=True)
if packages.get("speexdsp-ns") != "0.1.2":
    raise SystemExit("This installer builds SpeexDSP NS 0.1.2 from the pinned source revision.")
for name, version in sorted(packages.items()):
    print(f"{name}=={version}")
PY
}

check_python_versions() {
    local list=$1
    as_vbot "$python" - "$list" <<'PY'
from importlib.metadata import PackageNotFoundError, version
from pathlib import Path
import sys

locked = dict(line.split("==", 1) for line in Path(sys.argv[1]).read_text().splitlines() if line)
bad = []
for name, expected in locked.items():
    try:
        installed = version(name)
    except PackageNotFoundError:
        installed = "<missing>"
    if installed != expected:
        bad.append(f"{name}: expected {expected}, found {installed}")
if bad:
    print("Python version checks failed:", *bad, sep="\n", file=sys.stderr)
    sys.exit(1)
print(f"All {len(locked)} pinned Python package versions match.")
PY
}

check_native_dependencies() {
    local obj missing=0 report found=0
    for obj in "$vbot_root"/*.cpython-311-aarch64-linux-gnu.so; do
        [[ -f $obj ]] || continue
        found=1
        if ! report=$(ldd "$obj" 2>&1); then
            printf 'Cannot inspect %s: %s\n' "$obj" "$report" >&2
            missing=1
        elif grep -q '=> not found' <<<"$report"; then
            printf 'Missing shared libraries in %s:\n' "$obj" >&2
            grep '=> not found' <<<"$report" >&2
            missing=1
        fi
    done
    if (( found )); then echo 'Checked shared-library links in the ARM64 extensions.'; fi
    if (( missing )); then fail 'Install the Debian packages that provide the shared libraries listed above.'; fi
}

check_web_dependencies() {
    as_vbot php -r '
        foreach (["curl", "gd", "mbstring", "sqlite3", "ssh2", "xml", "zip"] as $name) {
            if (!extension_loaded($name)) {
                fwrite(STDERR, "Missing PHP extension: ".$name.PHP_EOL);
                exit(1);
            }
        }
        require $argv[1];
        exit(class_exists("Google\\Service\\Drive") ? 0 : 1);
    ' "$vbot_home/_VBot_Library/google-api-php-client/vendor/autoload.php"
}

install_python_dependencies() {
    local requirements_for_box="$work/requirements-armbian.txt" archive_site box_site
    local resolved_lock="$work/python-requirements.txt"
    chmod o+x "$work"
    if [[ $mode == --repair-deps && -z $requirements && -r $python_lock ]]; then
        cp -- "$python_lock" "$resolved_lock"
    else
        write_python_lock > "$resolved_lock"
    fi
    grep -vx 'speexdsp-ns==0.1.2' "$resolved_lock" > "$requirements_for_box"
    chmod 0644 "$resolved_lock" "$requirements_for_box"
    if [[ -n $python_archive ]]; then
        # Restore only the vetted CPython 3.11 package tree. The runtime and
        # settings archives contain Magicsee-specific units and drivers.
        box_site=$(as_vbot "$python" -m site --user-site)
        [[ $box_site == "$vbot_home/.local/lib/python3.11/site-packages" ]] ||
            fail 'Unexpected Python user package directory.'
        [[ ! -d $box_site || -z $(find "$box_site" -mindepth 1 -maxdepth 1 -print -quit) ]] ||
            fail 'The verified archive requires an empty Python user package directory.'
        tar -xOf "$python_archive" python.gz | tar --no-same-owner -xz -C "$work"
        archive_site=$(find "$work/home" -maxdepth 5 -type d -path '*/VBot_venv/lib/python3.11/site-packages' 2>/dev/null | head -n 1 || true)
        [[ -n $archive_site && -d $archive_site ]] || fail 'Python package directory was not found in the archive.'
        as_vbot mkdir -p "$box_site"
        rsync -a --chown="$account:$(id -gn "$account")" --exclude=__pycache__ "$archive_site/" "$box_site/"
    fi
    as_vbot "$python" -m pip install --timeout 30 --retries 5 --user --break-system-packages -r "$requirements_for_box"
    if ! as_vbot "$python" -c 'from importlib.metadata import version; from speexdsp_ns import NoiseSuppression; raise SystemExit(version("speexdsp-ns") != "0.1.2")' >/dev/null 2>&1; then
        # Rebuild the exact reference version if there is no usable installed copy.
        as_vbot "$python" -m pip install --timeout 30 --retries 5 --user --break-system-packages --force-reinstall --no-deps \
            'git+https://github.com/TeaPoly/speexdsp-ns-python.git@8af784a230e23f4eeaa4a58111774ad0864b1f0b'
    fi
    check_python_versions "$resolved_lock"
    check_python_dependencies
    check_native_dependencies
    install -Dm644 "$resolved_lock" "$python_lock"
    dpkg-query -W -f='${Package}\t${Version}\n' "${apt_requirements[@]}" > "$work/apt-versions.tsv"
    install -Dm644 "$work/apt-versions.tsv" "$state_dir/apt-versions.tsv"
}

mode=${1:---check}
if (($#)); then shift; fi
while (($#)); do
    case "$1" in
        --lan|--requirements|--python-archive|--media-archive)
            (($# >= 2)) || fail "Missing value for $1"
            case "$1" in
                --lan) lan=$2 ;;
                --requirements) requirements=$(realpath -e -- "$2") ;;
                --python-archive) python_archive=$(realpath -e -- "$2") ;;
                --media-archive) media_archive=$(realpath -e -- "$2") ;;
            esac
            shift 2 ;;
        --sudo-nopasswd) passwordless=true; shift ;;
        --airplay) airplay=true; shift ;;
        --bluetooth-audio) bluetooth_audio=true; shift ;;
        --board-managed) board_managed=true; shift ;;
        *) usage; exit 2 ;;
    esac
done

if [[ $mode == --verify || $mode == --repair-deps ]]; then
    airplay=false
    bluetooth_audio=false
    if [[ -f $state_dir/airplay.enabled ]]; then airplay=true; fi
    if [[ -f $state_dir/bluetooth-audio.enabled ]]; then bluetooth_audio=true; fi
fi
bundle=
media_units=()
if [[ $airplay == true ]]; then
    apt_requirements+=(shairport-sync)
    media_units+=(shairport-sync.service)
fi
if [[ $bluetooth_audio == true ]]; then
    apt_requirements+=(bluez-alsa-utils libasound2-plugin-bluez)
    media_units+=(bluetooth.service bluealsa.service bluealsa-aplay.service)
fi

case "$mode" in
    --help|-h) usage; exit ;;
    --verify)
        [[ $(id -un) == "$account" ]] || fail "Run --verify as $account"
        /usr/bin/python3 -B "$vbot_root/resource/tools/audio_calibration.py" --check || fail 'Audio calibration tools unavailable'
        missing=$(missing_apt_packages)
        [[ -z $missing ]] || fail "APT packages missing. Run --repair-deps as root:"$'\n'"$missing"
        for unit in apache2 ssh mosquitto avahi-daemon "${media_units[@]}"; do systemctl is-active "$unit"; done
        systemctl --user is-active VBot_Offline.service
        [[ -r $python_lock ]] || fail 'Python version record missing. Run --repair-deps as root first.'
        check_vbot_modules
        check_python_versions "$python_lock"
        check_python_dependencies
        check_native_dependencies
        check_web_dependencies
        bash "$vbot_root/resource/VBot_Permissions.sh" --check
        curl -fsS -o /dev/null --max-time 5 http://127.0.0.1/
        [[ $(curl -sS -o /dev/null -w '%{http_code}' --max-time 5 http://127.0.0.1/Backup_Upgrade/) == 403 ]] ||
            fail 'Apache must deny direct HTTP access to Backup_Upgrade.'
        curl -fsS -o /dev/null --max-time 5 http://127.0.0.1/vbot_api_external/
        if [[ -f $state_dir/ram-services.enabled ]]; then
            for unit in log2ram.service log2ram-daily.timer zramswap.service; do
                systemctl is-enabled --quiet "$unit" && systemctl is-active --quiet "$unit" ||
                    fail "$unit is not ready. Reboot once, then check systemctl status $unit."
            done
            grep -q '^/dev/zram[0-9]' /proc/swaps || fail 'No active ZRAM swap. Check zramswap.service and kernel support.'
            echo 'Log2ram, daily timer and ZRAM swap OK.'
        fi
        if [[ -f $state_dir/media-configured ]]; then
            [[ $(hostnamectl --static) == VBot-Assistant-Armbian && -s /os_image_created.txt ]]
            [[ -r $vbot_home/VBot_AEC3/webrtc-2.1/libvbot_aec3_music_2_1.so ]]
            grep -q 'Loopback' /proc/asound/cards
            systemctl is-active vbot-multiroom-bridge.service
            if [[ -f $state_dir/bluetooth-ready ]]; then
                systemctl is-active vbot-bluetooth-agent.service vbot-bt-source.service
            fi
            if [[ -f $state_dir/pan-ready ]]; then
                systemctl is-active vbot-pan-policy.timer
            fi
        fi
        report_wifi_readiness
        exit ;;
    --check|--install|--repair-deps|--repair-media) ;;
    *) usage; exit 2 ;;
esac

. /etc/os-release
[[ ${VERSION_CODENAME:-} == bookworm && $(dpkg --print-architecture) == arm64 ]] ||
    fail 'This installer requires Debian/Armbian Bookworm ARM64.'
[[ -r /etc/armbian-release || ${ARMBIAN_PRETTY_NAME:-} == Armbian* ]] ||
    fail 'Armbian installation could not be identified.'
[[ $("$python" -c 'import sysconfig; print(sysconfig.get_config_var("SOABI"))') == cpython-311-aarch64-linux-gnu ]] ||
    fail 'Expected CPython 3.11 ARM64 for the main-arm64 release.'

if [[ -z $media_archive && $board_managed == false && ( $mode == --check || $mode == --install || $mode == --repair-media ) ]]; then
    if bundle=$(vbot_release_assets); then
        media_archive=$bundle/Magicsee_N5/n5.tar
    else
        [[ -z ${VBOT_BACKUP_ZIP:-} ]] || fail 'Invalid local ZIP'
        bundle=
    fi
    if [[ -z $media_archive ]]; then
    for archive_candidate in "$script_dir/n5.tar" /boot/Armbian_Backup/Magicsee_N5/n5.tar; do
        if [[ -f $archive_candidate ]]; then media_archive=$archive_candidate; break; fi
    done
    [[ -n $media_archive ]] || fail 'No verified media archive. Retry the download or use --media-archive.'
    fi
fi
if [[ -n $media_archive ]]; then
    [[ $mode == --check || $mode == --install || $mode == --repair-media ]] || fail '--media-archive requires --check, --install or --repair-media.'
    [[ $(sha256sum -- "$media_archive" | awk '{print $1}') == "$archive_sha256" ]] || fail 'Media archive checksum mismatch.'
fi

if [[ -n $python_archive ]]; then
    [[ $mode != --repair-deps && -z $requirements ]] ||
        fail '--python-archive is for a fresh installation and cannot be combined with --requirements.'
    [[ $(sha256sum -- "$python_archive" | awk '{print $1}') == "$archive_sha256" ]] ||
        fail 'Python archive SHA-256 does not match the verified Magicsee N5 backup.'
fi

if [[ $mode == --repair-deps ]]; then
    (( EUID == 0 )) || fail 'Run --repair-deps with sudo.'
    [[ -f $vbot_root/Config.json && -f $reference_manifest ]] ||
        fail "Existing VBot installation or ARM64 version manifest not found at $vbot_root."
    if [[ -f $vbot_root/.vbot-managed-permissions ]]; then
        [[ -s $vbot_root/resource/VBot_Permissions.sh ]] ||
            fail 'Update the installed release to include resource/VBot_Permissions.sh before repairing managed permissions.'
    fi
    work=$(mktemp -d /var/tmp/vbot-generic.XXXXXXXX)
    trap 'rm -rf -- "$work"' EXIT
    export DEBIAN_FRONTEND=noninteractive
    install_apt_dependencies
    configure_user_path
    install_python_dependencies
    if [[ -f $vbot_root/.vbot-managed-permissions ]]; then
        as_vbot bash "$vbot_root/resource/VBot_Permissions.sh" --apply
    fi
    echo 'Dependency repair complete. Restart VBot when ready, then run --verify as pi.'
    exit
fi
if [[ $mode == --repair-media ]]; then
    (( EUID == 0 )) || fail 'Run --repair-media with sudo.'
    [[ -f $vbot_root/Config.json && -f $vbot_root/.vbot-managed-permissions ]] || fail 'Managed VBot installation required.'
    export DEBIAN_FRONTEND=noninteractive
    install_apt_dependencies
    systemctl enable --now "${media_units[@]}"
    configure_media
    exit
fi

if [[ -z $lan ]]; then
    lan=$(ip -4 route show scope link | awk '$1 ~ /^(192\.168\.|10\.|172\.(1[6-9]|2[0-9]|3[01])\.)/ && $3 ~ /^e/ && !seen++ {print $1}')
fi
"$python" - "$lan" <<'PY' || fail 'Connect Ethernet or pass a private IPv4 network with --lan CIDR.'
import ipaddress
import sys

subnet = ipaddress.IPv4Network(sys.argv[1], strict=True)
private = ('10.0.0.0/8', '172.16.0.0/12', '192.168.0.0/16')
sys.exit(0 if any(subnet.subnet_of(ipaddress.IPv4Network(net)) for net in private) else 1)
PY
available=$(df -Pk / | awk 'END { print $4 }')
if (( available <= 5200000 )) && [[ $mode != --check || $board_managed != true ]]; then
    fail 'At least 5 GiB free on / is required. Expand the root filesystem using the image vendor instructions.'
fi
if id "$account" >/dev/null 2>&1; then
    [[ $(getent passwd "$account" | cut -d: -f6) == "$vbot_home" && $(id -u "$account") -ge 1000 ]] ||
        fail 'Existing pi account has an unexpected home or UID.'
fi
echo "Preflight OK. WebUI LAN: $lan."
report_wifi_readiness
if [[ $mode == --check ]]; then
    echo 'APT packages to install if absent:'
    missing_apt_packages
    exit 0
fi
[[ $mode == --install ]] || exit 0
(( EUID == 0 )) || fail 'Run --install with sudo.'
resume_deps=false
checkpoint="$state_dir/pending-dependencies"
if [[ -f $checkpoint && ! -L $checkpoint && ! -L $vbot_root && -d $vbot_root/.git &&
      $(stat -c %u "$checkpoint") == 0 && $(stat -c %U "$vbot_root") == "$account" &&
      $(cat "$checkpoint") == "$(stat -c %d:%i "$vbot_root") $branch $repo" ]]; then
    [[ $(as_vbot git -C "$vbot_root" remote get-url origin) == "$repo" ]] || fail 'Repository changed'
    as_vbot git -C "$vbot_root" diff --quiet HEAD -- || fail 'Existing files changed. Inspect before resuming.'
    resume_deps=true
    echo 'Resuming dependency installation.'
fi
[[ ! -e $vbot_root || $resume_deps == true ]] || fail "Existing $vbot_root found. Back up the existing installation before running a fresh install."
[[ ! -e /etc/apache2/sites-available/vbot-armbian.conf ]] || fail 'An existing VBot Apache site was found.'
[[ ! -e $vbot_home/.config/systemd/user/VBot_Offline.service ]] || fail 'An existing VBot user service was found.'

vbot_password="${VBOT_SSH_PASSWORD:-vbot123}"
echo "Installing for SSH account: $account"
read -rsp 'Password for the WebUI login page (Enter = vbot123): ' webui_password </dev/tty; echo
webui_password="${webui_password:-vbot123}"

work=$(mktemp -d /var/tmp/vbot-generic.XXXXXXXX)
trap 'rm -rf -- "$work"' EXIT
export DEBIAN_FRONTEND=noninteractive
install_apt_dependencies
if ! id "$account" >/dev/null 2>&1; then
    useradd -m -U -s /bin/bash "$account"
fi
usermod -aG sudo,audio,video,dialout,plugdev "$account"
configure_user_path
printf '%s:%s\n' "$account" "$vbot_password" | chpasswd
if [[ $resume_deps == false ]]; then
    runuser -u "$account" -- git clone --single-branch --branch "$branch" -- "$repo" "$vbot_root"
    install -d -m755 "$state_dir"
    printf '%s %s %s\n' "$(stat -c %d:%i "$vbot_root")" "$branch" "$repo" > "$checkpoint"
fi
cd "$vbot_root"
for file in Config.json html/Configuration.php html/includes/OwnerJsonWrite.php Start.py \
    resource/pip_list_lib_armbian_bookworm_aarch64.txt resource/VBot_Permissions.sh; do
    [[ -s $file ]] || fail "Missing release file: $file"
done
[[ -s VBot.py || -s VBot.cpython-311-aarch64-linux-gnu.so ]] ||
    fail 'The release does not contain VBot for CPython 3.11 ARM64.'

check_vbot_modules

install_python_dependencies
rm -f -- "$checkpoint"

runuser -u "$account" -- "$python" - 3<<<"$vbot_password" 4<<<"$webui_password" <<'PY'
import json
import os
from pathlib import Path

path = Path("Config.json")
config = json.loads(path.read_text(encoding="utf-8"))
config["ssh_server"].update(
    ssh_username="pi", ssh_password=os.fdopen(3).read().rstrip("\n"), ssh_port=22
)
config["contact_info"]["user_login"].update(
    active=True, user_password=os.fdopen(4).read().rstrip("\n")
)
smart = config["smart_config"]
smart["fix_time_sync_error"] = False
smart["smart_wakeup"]["hotword"]["select_wakeup"] = "microwakeword"
button = smart.get("button_active")
if not isinstance(button, dict):
    button = smart["button_active"] = {}
button["active"] = False
smart["led"]["active"] = False
smart["mic"].update(id=-1, scan_on_boot=True)
smart["audio_devices"] = {"capture": "", "playback": ""}
# The shared media bridge uses the board's selected physical output.
multiroom = config.get("media_player", {}).get("multiroom_audio")
if isinstance(multiroom, dict):
    multiroom["active"] = True
smart.get("speaker", {}).get("system", {})["play_sound_output_route"] = "vbot"
for name in ("equalizer", "dlna_renderer", "spotify_connect"):
    section = config.get("media_player", {}).get(name)
    if isinstance(section, dict):
        section["active"] = False
aec = smart.get("audio_processing", {}).get("aec3")
if isinstance(aec, dict):
    aec.update(active=False, external_sources=False)
for name in ("homekit", "lan_calls"):
    section = config.get(name)
    if isinstance(section, dict):
        section["active"] = False
socket = config.get("api", {}).get("streaming_server", {}).get("protocol", {}).get("socket")
if isinstance(socket, dict):
    socket["select_wakeup"] = "microwakeword"
path.write_text(json.dumps(config, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")
PY
unset vbot_password webui_password
chmod 0600 Config.json
runuser -u "$account" -- touch .vbot-managed-permissions
setfacl -R -m u:www-data:rX html
as_vbot bash "$vbot_root/resource/VBot_Permissions.sh" --apply
if grep -q -- '--usb-respeaker' "$vbot_root/resource/VBot_Permissions.sh"; then
    bash "$vbot_root/resource/VBot_Permissions.sh" --usb-respeaker
else
    local_permissions="$script_dir/../VBot_Permissions.sh"
    if [[ -s $local_permissions ]] && grep -q -- '--usb-respeaker' "$local_permissions"; then
        bash "$local_permissions" --usb-respeaker
    fi
fi

drive_dir=$vbot_home/_VBot_Library/google-api-php-client
runuser -u "$account" -- mkdir -p "$drive_dir"
runuser -u "$account" -- cp html/includes/other_data/Google_Driver_PHP/composer.{json,lock} "$drive_dir/"
runuser -u "$account" -- composer --working-dir="$drive_dir" install --no-dev --no-interaction --prefer-dist
setfacl -m u:www-data:--x "$vbot_home/_VBot_Library"
setfacl -R -m u:www-data:rX "$drive_dir"
check_web_dependencies

api_port=$("$python" -c 'import json; n=int(json.load(open("Config.json"))["api"].get("port",5002)); assert 0<n<65536; print(n)')
cat > /etc/apache2/sites-available/vbot-armbian.conf <<EOF
<VirtualHost *:80>
    ServerName localhost
    DocumentRoot "$vbot_root/html"
    <Directory "$vbot_root/html">
        Options -Indexes
        AllowOverride None
        Require ip 127.0.0.1 ::1 $lan
        <FilesMatch "(?i)^(client_secret|verify_token|.*token.*)\.json$">
            Require all denied
        </FilesMatch>
    </Directory>
    <Directory "$vbot_root/html/Backup_Upgrade">
        Require all denied
    </Directory>
    <Directory "$vbot_root/html/includes/other_data/WebUI_Login_Security">
        Require all denied
    </Directory>
    ProxyRequests Off
    <Location "/vbot_api_external/">
        Require ip 127.0.0.1 ::1 $lan
    </Location>
    ProxyPass /vbot_api_external/browser-call-test !
    <Location "/vbot_api_external/browser-call-test">
        Require all denied
    </Location>
    ProxyPass /vbot_api_external/ http://127.0.0.1:$api_port/
    ProxyPassReverse /vbot_api_external/ http://127.0.0.1:$api_port/
</VirtualHost>
EOF
a2enmod proxy proxy_http
a2ensite vbot-armbian
a2dissite 000-default
apache2ctl configtest
systemctl enable --now ssh apache2 mosquitto avahi-daemon
systemctl reload apache2

if [[ $passwordless == true ]]; then
    printf '%s\n' 'pi ALL=(ALL:ALL) NOPASSWD: ALL' > "$work/sudo"
    visudo -cf "$work/sudo"
    install -o root -g root -m440 "$work/sudo" /etc/sudoers.d/99-vbot-pi
    if [[ -f /etc/sudoers.d/armbian-newt-colors && ! -L /etc/sudoers.d/armbian-newt-colors ]]; then
        chmod 0440 /etc/sudoers.d/armbian-newt-colors
    fi
    runuser -u "$account" -- sudo -n /usr/bin/true
fi
as_vbot bash "$vbot_root/resource/VBot_Permissions.sh" --check
hub_installer="$vbot_root/resource/vbot_one_hub/install_hub.sh"
if [[ -f "$hub_installer" ]] && grep -q -- '--auto)' "$hub_installer"; then
    bash "$hub_installer" "$account" --auto
fi
runuser -u "$account" -- mkdir -p "$vbot_home/.config/systemd/user"
install -o "$account" -g "$account" -m644 /dev/stdin "$vbot_home/.config/systemd/user/VBot_Offline.service" <<EOF
[Unit]
Description=VBot Offline
[Service]
WorkingDirectory=$vbot_root
Environment=OPENBLAS_NUM_THREADS=1
ExecStart=/usr/bin/python3 -u $vbot_root/Start.py
Restart=on-failure
RestartSec=10
[Install]
WantedBy=default.target
EOF
loginctl enable-linger "$account"
uid=$(id -u "$account")
systemctl start "user@$uid.service"
runuser -u "$account" -- env XDG_RUNTIME_DIR="/run/user/$uid" systemctl --user daemon-reload
runuser -u "$account" -- env XDG_RUNTIME_DIR="/run/user/$uid" systemctl --user enable --now VBot_Offline.service
curl -fsS -o /dev/null --max-time 5 http://127.0.0.1/
if [[ $board_managed == false ]] && ! curl -fsS -o /dev/null --max-time 5 --retry 40 --retry-delay 3 --retry-connrefused \
    http://127.0.0.1/vbot_api_external/; then
    fail 'VBot API did not become ready. Check systemctl --user status VBot_Offline and the user journal as pi.'
fi
if (( ${#media_units[@]} )); then
    systemctl enable --now "${media_units[@]}"
    for unit in "${media_units[@]}"; do systemctl is-active "$unit"; done
    if [[ $airplay == true ]]; then
        install -m644 /dev/null "$state_dir/airplay.enabled"
    fi
    if [[ $bluetooth_audio == true ]]; then
        install -m644 /dev/null "$state_dir/bluetooth-audio.enabled"
    fi
fi
if [[ $board_managed == false ]]; then
    configure_media
fi
echo 'Installed common VBot runtime. Reboot, then log in as pi and use --verify.'
