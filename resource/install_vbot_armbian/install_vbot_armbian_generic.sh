#!/usr/bin/env bash
# Install the common VBot runtime on an existing Armbian Bookworm ARM64 system.
set -Eeuo pipefail
trap 'printf "Installation stopped at line %s\n" "$LINENO" >&2' ERR

account=pi
vbot_home=/home/pi
vbot_root=$vbot_home/VBot_Offline
python=/usr/bin/python3
repo=https://github.com/marion001/VBot_Offline.git
branch=main-arm64
requirements=
lan=
passwordless=false

fail() { printf '%s\n' "$*" >&2; exit 1; }
usage() {
    echo 'Usage: bash install_vbot_armbian_generic.sh --check | --verify'
    echo '       sudo bash install_vbot_armbian_generic.sh --install [--lan CIDR] [--requirements FILE] [--sudo-nopasswd]'
}

mode=${1:---check}
if (($#)); then shift; fi
while (($#)); do
    case "$1" in
        --lan|--requirements)
            (($# >= 2)) || fail "Missing value for $1"
            if [[ $1 == --lan ]]; then lan=$2; else requirements=$(realpath -e -- "$2"); fi
            shift 2 ;;
        --sudo-nopasswd) passwordless=true; shift ;;
        *) usage; exit 2 ;;
    esac
done

case "$mode" in
    --help|-h) usage; exit ;;
    --verify)
        [[ $(id -un) == "$account" ]] || fail "Run --verify as $account"
        for unit in apache2 ssh mosquitto avahi-daemon; do systemctl is-active "$unit"; done
        systemctl --user is-active VBot_Offline.service
        "$python" -m pip check
        curl -fsS -o /dev/null --max-time 5 http://127.0.0.1/
        curl -fsS -o /dev/null --max-time 5 http://127.0.0.1/vbot_api_external/
        exit ;;
    --check|--install) ;;
    *) usage; exit 2 ;;
esac

. /etc/os-release
[[ ${VERSION_CODENAME:-} == bookworm && $(dpkg --print-architecture) == arm64 ]] ||
    fail 'This installer requires Debian/Armbian Bookworm ARM64.'
[[ -r /etc/armbian-release || ${ARMBIAN_PRETTY_NAME:-} == Armbian* ]] ||
    fail 'Armbian installation could not be identified.'
[[ $("$python" -c 'import sysconfig; print(sysconfig.get_config_var("SOABI"))') == cpython-311-aarch64-linux-gnu ]] ||
    fail 'Expected CPython 3.11 ARM64 for the main-arm64 release.'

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
(( available > 5200000 )) || fail 'At least 5 GiB free on / is required. Expand the root filesystem using the image vendor instructions.'
if id "$account" >/dev/null 2>&1; then
    [[ $(getent passwd "$account" | cut -d: -f6) == "$vbot_home" && $(id -u "$account") -ge 1000 ]] ||
        fail 'Existing pi account has an unexpected home or UID.'
fi
echo "Preflight OK. WebUI LAN: $lan."
[[ $mode == --install ]] || exit 0
(( EUID == 0 )) || fail 'Run --install with sudo.'
[[ ! -e $vbot_root ]] || fail "Existing $vbot_root found. Back up the existing installation before running a fresh install."
[[ ! -e /etc/apache2/sites-available/vbot-armbian.conf ]] || fail 'An existing VBot Apache site was found.'
[[ ! -e $vbot_home/.config/systemd/user/VBot_Offline.service ]] || fail 'An existing VBot user service was found.'

read -rsp 'Password for pi and local WebUI SSH: ' vbot_password </dev/tty; echo
read -rsp 'Confirm password: ' vbot_confirm </dev/tty; echo
[[ -n $vbot_password && $vbot_password == "$vbot_confirm" ]] || fail 'Passwords do not match.'
unset vbot_confirm
read -rsp 'Password for the WebUI login page: ' webui_password </dev/tty; echo
[[ -n $webui_password ]] || fail 'A WebUI login password is required.'

work=$(mktemp -d /var/tmp/vbot-generic.XXXXXXXX)
trap 'rm -rf -- "$work"' EXIT
export DEBIAN_FRONTEND=noninteractive
apt-get update
apt-get install -y --no-install-recommends \
    acl sudo git curl openssh-server dbus-user-session \
    apache2 libapache2-mod-php php-cli php-curl php-mbstring php-xml php-zip php-ssh2 php-gd php-sqlite3 composer \
    python3-pip python3-dev python3-dbus python3-gi python3-pyaudio python3-nmap python3-requests \
    build-essential pkg-config libasound2-dev portaudio19-dev libspeexdsp-dev \
    alsa-utils vlc ffmpeg usbutils nmap mosquitto avahi-daemon bluez
if ! id "$account" >/dev/null 2>&1; then
    useradd -m -U -s /bin/bash "$account"
fi
usermod -aG sudo,audio,video,plugdev "$account"
printf '%s:%s\n' "$account" "$vbot_password" | chpasswd
runuser -u "$account" -- git clone --single-branch --branch "$branch" -- "$repo" "$vbot_root"
cd "$vbot_root"
for file in Config.json html/Configuration.php html/includes/OwnerJsonWrite.php Start.py; do
    [[ -s $file ]] || fail "Missing release file: $file"
done
[[ -s VBot.py || -s VBot.cpython-311-aarch64-linux-gnu.so ]] ||
    fail 'The release does not contain VBot for CPython 3.11 ARM64.'

if [[ -z $requirements ]]; then
    # The upstream list includes a Pi-only physical LED driver.
    requirements_for_box="$work/requirements-armbian.txt"
    awk '!/^[[:space:]]*rpi-ws281x([[:space:]<>=!~;]|$)/' resource/requirements_arm64.txt > "$requirements_for_box"
    chmod o+x "$work"
    chmod 0644 "$requirements_for_box"
else
    requirements_for_box=$requirements
fi
runuser -u "$account" -- "$python" -m pip install --user --break-system-packages -r "$requirements_for_box"
runuser -u "$account" -- "$python" -m pip check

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
# The common installation uses the board's ALSA defaults. Its media
# services do not assume the Magicsee N5 loopback and AEC3 topology.
for name in ("multiroom_audio", "equalizer", "dlna_renderer", "spotify_connect"):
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
runuser -u "$account" -- touch Config.json.lock .vbot-managed-permissions
setfacl -m u:www-data:--x "$vbot_home"
setfacl -m u:www-data:r-x "$vbot_root"
setfacl -m u:www-data:r-- Config.json
setfacl -m u:www-data:rw- Config.json.lock
setfacl -R -m u:www-data:rX html
install -d -o "$account" -g "$account" -m750 Backup_Upgrade
install -d -o "$account" -g "$account" -m2750 Backup_Upgrade/Backup_Config
setfacl -m u:www-data:--x Backup_Upgrade
setfacl -m u:www-data:rwx Backup_Upgrade/Backup_Config
for relative in html/includes/other_data/VBot_Server_Data html/includes/other_data/VBot_Client_Data html/includes/other_data/WebUI_Login_Security resource/log; do
    install -d -o "$account" -g "$account" -m2750 "$relative"
    setfacl -m u:www-data:rwx "$relative"
    find "$relative" -maxdepth 1 -type f \( -name '*.json' -o -name '*.json.lock' -o -name '*.log' \) \
        -exec setfacl -m u:www-data:rw- {} +
done

drive_dir=$vbot_home/_VBot_Library/google-api-php-client
runuser -u "$account" -- mkdir -p "$drive_dir"
runuser -u "$account" -- cp html/includes/other_data/Google_Driver_PHP/composer.{json,lock} "$drive_dir/"
runuser -u "$account" -- composer --working-dir="$drive_dir" install --no-dev --no-interaction --prefer-dist
setfacl -m u:www-data:--x "$vbot_home/_VBot_Library"
setfacl -R -m u:www-data:rX "$drive_dir"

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
runuser -u "$account" -- mkdir -p "$vbot_home/.config/systemd/user"
install -o "$account" -g "$account" -m644 /dev/stdin "$vbot_home/.config/systemd/user/VBot_Offline.service" <<EOF
[Unit]
Description=VBot Offline
[Service]
WorkingDirectory=$vbot_root
Environment=OPENBLAS_NUM_THREADS=1
ExecStart=/usr/bin/python3 -u -c "import VBot; VBot.main()"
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
echo 'Installed common VBot runtime. Log in as pi and use --verify after the service starts.'
