#!/usr/bin/env bash
# Magicsee N5 S905X, Armbian Bookworm ARM64. Run from a trusted VBot source tree.
set -Eeuo pipefail
trap 'echo "Installation stopped at line $LINENO" >&2' ERR
script_dir=$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd -P)
src=$script_dir
if [[ $script_dir == */resource/install_vbot_armbian ]]; then
 src=$(dirname -- "$(dirname -- "$script_dir")")
fi
assets=$src/Armbian_Backup/Magicsee_N5
script_name=${BASH_SOURCE[0]##*/}
vbot_home=/home/pi
root=$vbot_home/VBot_Offline
dt=meson-gxl-s905x-magicsee-n5
digest=a1f1e7ac43246df157829fc6bba10349a82eb271f9d514371dabf3297f71129a
fail(){ echo "$*" >&2; exit 1; }
services=(bluetooth bluealsa bluealsa-aplay vbot-bluetooth-agent vbot-bt-source vbot-pan-policy.timer mosquitto avahi-daemon nqptp shairport-sync vbot-multiroom vbot-multiroom-controller vbot-multiroom-bridge apache2)
check_assets(){
  (cd "$assets"
   sha256sum -c SHA256SUMS
   echo "$digest  n5.tar" | sha256sum -c -
  )
  
}
ensure_root_space(){
  local root_part boot_part disk plan status
  if (( $(df -Pk / | awk 'END{print $4}') > 5200000 )); then
    return
  fi
  root_part=$(findmnt -n -o SOURCE --mountpoint /)
  boot_part=$(findmnt -n -o SOURCE --mountpoint /boot)
  [[ $root_part =~ ^(/dev/mmcblk[0-9]+)p2$ ]] || fail "Need >5GB free on /; automatic expansion requires partition 2 on an MMC device"
  disk=${BASH_REMATCH[1]}
  [[ $boot_part == "${disk}p1" && $(findmnt -n -o FSTYPE --mountpoint /) == ext4 ]] ||
    fail "Need >5GB free on /; expected ext4 root and /boot on partition 1 of the same device"
  echo "Checking whether $root_part can expand into the free space on $disk"
  if ! command -v growpart >/dev/null; then
    apt-get update
    apt-get install -y --no-install-recommends cloud-guest-utils
  fi
  status=0
  plan=$(LC_ALL=C growpart -N "$disk" 2 2>&1) || status=$?
  case $status in
    0)
      local table_backup
      table_backup=$(mktemp /root/vbot-partitions.XXXXXXXX.sfdisk)
      sfdisk --dump "$disk" > "$table_backup"
      echo "Partition table backup: $table_backup"
      LC_ALL=C growpart "$disk" 2
      ;;
    1) [[ $plan == *NOCHANGE* ]] || fail "$plan" ;;
    *) fail "$plan" ;;
  esac
  # Also handles a previous run that grew the partition before growing ext4.
  resize2fs "$root_part"
  (( $(df -Pk / | awk 'END{print $4}') > 5200000 )) ||
    fail "Need >5GB free on / after expansion. Check lsblk and df -h /; reboot if the kernel still reports the old partition size."
  df -h /
}
case ${1:---check} in
 --check) check_assets; exit ;;
 --verify)
  for unit in "${services[@]}"; do systemctl is-active "$unit" || fail "$unit unavailable"; done
  systemctl --user is-active VBot_Offline
  if python3 -c 'import json,sys; sys.exit(not json.load(open(sys.argv[1]))["homekit"]["active"])' "$HOME/VBot_Offline/Config.json"; then
    systemctl --user is-active vbot-homekit
  fi
  bluealsactl status
  curl -fsS -o /dev/null http://127.0.0.1/
  curl -fsS -o /dev/null http://127.0.0.1/vbot_api_external/
  /usr/bin/python3 -m pip check
  exit ;;
 --install) ;;
 *) fail "Use bash $script_name --check, --install or --verify" ;;
esac
[[ $EUID == 0 ]] || fail "Use sudo for --install"
. /etc/os-release
[[ $VERSION_CODENAME == bookworm && $(dpkg --print-architecture) == arm64 ]] || fail "Requires Bookworm arm64"
grep -iq '024c:b723' /sys/bus/sdio/devices/*/uevent || fail "Expected RTL8723BS"
boot=/boot/dtb/amlogic
grep -Eq "^FDT=/dtb/amlogic/$dt(-rtl8723bs-test)?[.]dtb[[:space:]]*$" /boot/uEnv.txt || fail "Wrong FDT"
check_assets
cmp "$assets/$dt.dtb" "$boot/$dt.dtb" || fail "Base DTB mismatch"
lan_dev=$(ip -4 route get 1.1.1.1 2>/dev/null | awk 'NR == 1 {for (i=1; i<NF; i++) if ($i=="dev") {print $(i+1); exit}}') ||
  fail "Connect to a private network using Wi-Fi or Ethernet before installing"
[[ -n $lan_dev ]] || fail "No active IPv4 network interface found"
lan=$(ip -4 route show dev "$lan_dev" scope link | awk '$1 ~ /^(192\.168\.|10\.|172\.(1[6-9]|2[0-9]|3[01])\.)/ && !seen++ {print $1}')
python3 - "$lan" <<'PY' || fail "The active network must have a private IPv4 subnet"
import ipaddress
import sys

try:
    subnet = ipaddress.IPv4Network(sys.argv[1], strict=True)
except ValueError:
    sys.exit(1)
private = ("10.0.0.0/8", "172.16.0.0/12", "192.168.0.0/16")
sys.exit(0 if any(subnet.subnet_of(ipaddress.IPv4Network(net)) for net in private) else 1)
PY
echo "WebUI network: $lan on $lan_dev"
if [[ -e $root && $src != "$root" ]]; then fail "Existing project at $root. Run from it."; fi
ensure_root_space
if id pi >/dev/null 2>&1; then
 [[ $(getent passwd pi|cut -d: -f6) == "$vbot_home" && $(id -u pi) -ge 1000 ]] || fail "Unexpected pi account"
else
 useradd -m -U -s /bin/bash pi
fi
secret="${VBOT_SSH_PASSWORD:-vbot123}"
echo "Using default account: pi | password: ${secret} (change after setup with 'passwd pi')"
work=$(mktemp -d /var/tmp/vbot-n5.XXXXXXXX)
trap 'rm -rf -- "$work"' EXIT
tar -xf "$assets/n5.tar" -C "$work"
stage=$work/tree
mkdir "$stage"
for f in runtime settings extra python; do tar --no-same-owner -xzf "$work/$f.gz" -C "$stage"; done
export DEBIAN_FRONTEND=noninteractive
apt-get update
mapfile -t deps < <(grep -E '^[a-z0-9][a-z0-9.+-]+$' "$work/packages" | grep -Ev '^(pulseaudio|libspa-0.2-bluetooth|bluez-alsa-utils|libasound2-plugin-bluez)$')
apt-get install -y --no-install-recommends --no-remove "${deps[@]}" python3-venv python3-pip acl sudo rsync curl git composer nmap python3-nmap python3-requests openssh-server dbus-user-session libapache2-mod-php php-ssh2 zram-tools avahi-daemon mosquitto vlc bluez kmod v4l-utils swig autoconf automake libtool pkg-config xxd zlib1g-dev usbutils
modprobe snd-aloop
printf '%s\n' snd-aloop > /etc/modules-load.d/vbot-loopback.conf
getent group bluetooth >/dev/null || groupadd --system bluetooth
usermod -aG sudo,audio,video,plugdev,bluetooth pi
printf 'pi:%s\n' "$secret" | chpasswd
getent passwd shairport-sync >/dev/null || useradd -r -M -s /usr/sbin/nologin -U shairport-sync
usermod -aG audio shairport-sync
if [[ ! -e "$root" ]]; then
 runuser -u pi -- git clone --single-branch --branch main-arm64 -- https://github.com/marion001/VBot_Offline.git "$root"
fi
for file in Config.json html/Configuration.php Update_Owner.py resource/pip_list_lib_armbian_bookworm_aarch64.txt; do
 test -s "$root/$file" || fail "Missing $file in main-arm64. Publish the matching release first."
done
if [[ ! -s "$root/VBot.py" ]]; then
 compgen -G "$root/VBot.cpython-311-*aarch64*.so" >/dev/null || fail "Missing VBot for CPython 3.11 ARM64"
fi
find "$root" -type f -name '*.sh' -exec sed -i 's/\r$//' {} + -exec chmod 755 {} +
chown -hR pi:pi "$root"
chmod -R go-w "$root"
if [[ -d $root/Armbian_Backup ]]; then chmod 700 "$root/Armbian_Backup"; fi
mkdir -p /var/backups/vbot
backup=$(mktemp -d /var/backups/vbot/install.XXXXXXXX)
cp -a /boot/uEnv.txt /etc/apache2/sites-available/000-default.conf "$root/Config.json" "$backup/"
for file in /etc/asound.conf /etc/shairport-sync.conf /etc/bluetooth/main.conf; do
 if [[ -f $file ]]; then cp -a "$file" "$backup/"; fi
done
archive_home=$(find "$stage/home" -mindepth 1 -maxdepth 1 -type d ! -name pi -printf '%p\n' 2>/dev/null | head -n 1 || true)
archive_user=${archive_home:+$(basename -- "$archive_home")}
rewrite_dirs=("$stage/etc/systemd" "$stage/etc/apache2" "$stage/usr/local/sbin")
[[ -n ${archive_home:-} && -d $archive_home/.config ]] && rewrite_dirs+=("$archive_home/.config")
[[ -d $stage/home/pi/.config ]] && rewrite_dirs+=("$stage/home/pi/.config")
if [[ -n ${archive_user:-} ]]; then
 find "${rewrite_dirs[@]}" -type f ! -name wifi-connect -exec sed -i "s|\b${archive_user}\b|pi|g" {} +
fi
sed -i "s|192\.168\.14\.0/24|$lan|g" "$stage/etc/apache2/sites-available/000-default.conf"
for tree in usr opt lib etc; do rsync -a "$stage/$tree/" "/$tree/"; done
ln -sfn /opt/node-v22.22.3-linux-arm64/bin/npm /usr/local/bin/npm
ln -sfn /opt/node-v22.22.3-linux-arm64/bin/npx /usr/local/bin/npx
ldconfig
[[ -d $stage/home/pi ]] && rsync -a --chown=pi:pi "$stage/home/pi/" "$vbot_home/"
if [[ -n ${archive_home:-} && -d $archive_home ]]; then
 rsync -a --chown=pi:pi --exclude=VBot_venv "$archive_home/" "$vbot_home/"
fi
vbot_user_site=$(runuser -u pi -- /usr/bin/python3 -m site --user-site)
[[ $vbot_user_site == "$vbot_home/.local/lib/python3.11/site-packages" ]] || fail "Unexpected Python user site"
runuser -u pi -- mkdir -p "$vbot_user_site"
if [[ -n ${archive_home:-} && -d $archive_home/VBot_venv/lib/python3.11/site-packages ]]; then
 rsync -a --chown=pi:pi --exclude=__pycache__ "$archive_home/VBot_venv/lib/python3.11/site-packages/" "$vbot_user_site/"
fi
runuser -u pi -- /usr/bin/python3 -m pip install --user --break-system-packages picovoice==3.0.4 pvrhino==3.0.3 pvporcupine==3.0.3
runuser -u pi -- /usr/bin/python3 -c 'import picovoice, pvrhino, pvporcupine'
runuser -u pi -- /usr/bin/python3 -m pip check
sed -i -e 's|/home/pi/VBot_venv/bin/python|/usr/bin/python3|g' -e 's|/home/pi/VBot_venv/bin:||g' \
 -e "s|^ExecStart=.*|ExecStart=/usr/bin/python3 -u $root/Start.py|" \
 "$vbot_home/.config/systemd/user/VBot_Offline.service"
cd "$root"
VBOT_ARCHIVE_USER="${archive_user:-}" runuser -u pi -- python3 - 3<<<"$secret" <<'PY'
import json,os,pathlib
p=pathlib.Path('Config.json')
raw=p.read_text()
old_user=os.environ.get('VBOT_ARCHIVE_USER','').strip()
if old_user and old_user != 'pi':
    raw=raw.replace(f'/home/{old_user}/', '/home/pi/')
c=json.loads(raw)
c['ssh_server'].update(ssh_username='pi',ssh_password=os.fdopen(3).read().rstrip('\n'),ssh_port=22)
c['xiaozhi']['auto_reconnect']=True
s=c['smart_config']
s['fix_time_sync_error']=False
s['smart_wakeup']['hotword']['select_wakeup']='microwakeword'
socket=c.get('api', {}).get('streaming_server', {}).get('protocol', {}).get('socket')
if isinstance(socket, dict):
    socket['select_wakeup']='microwakeword'
button = s.get('button_active')
if not isinstance(button, dict):
    button = {}
    s['button_active'] = button
button['active'] = False
s['led'].update(active=any(i.read_text().strip()=='2886' and (i.parent/'idProduct').read_text().strip()=='0018' for i in pathlib.Path('/sys/bus/usb/devices').glob('*/idVendor')),led_type='ReSpeaker_Mic_Array_v2.0',number_led=12)
s.setdefault('audio_devices',dict(capture='',playback=''))
if s['led']['active'] and not s['audio_devices'].get('capture'):
    s['audio_devices']['capture']='ArrayUAC10,0'
s['speaker']['system'].update(alsamixer_name='VBot_DAC_Speaker',play_sound_output_route='vbot')
s['mic'].update(scan_on_boot=True)
p.write_text(json.dumps(c,indent=2,ensure_ascii=False)+'\n')
PY
unset secret
chmod 600 Config.json
runuser -u pi -- touch Config.json.lock
setfacl -m u:www-data:--x "$vbot_home"
setfacl -m u:www-data:r-x "$root"
setfacl -m u:www-data:r-- Config.json
setfacl -m u:www-data:rw- Config.json.lock
setfacl -R -m u:www-data:rX html
install -d -o pi -g pi -m750 "$root/Backup_Upgrade"
install -d -o pi -g pi -m2750 "$root/Backup_Upgrade/Backup_Config"
setfacl -m u:www-data:--x "$root/Backup_Upgrade"
setfacl -m u:www-data:rwx "$root/Backup_Upgrade/Backup_Config"
install -d -o pi -g pi -m2750 "$root/html/Backup_Upgrade"
setfacl -m u:www-data:rwx,d:u:www-data:rwx,d:u:pi:rwx "$root/html/Backup_Upgrade"
for scratch in "$root"/html/Backup_Upgrade/{Download,Extract,Backup_Interface,Backup_Program}; do
 install -d -o pi -g pi -m2750 "$scratch"
 setfacl -m u:www-data:rwx,d:u:www-data:rwx,d:u:pi:rwx "$scratch"
done
for scan_data in VBot_Server_Data VBot_Client_Data; do
 scan_dir="$root/html/includes/other_data/$scan_data"
 install -d -o pi -g pi -m2750 "$scan_dir"
 setfacl -m u:www-data:rwx "$scan_dir"
 find "$scan_dir" -maxdepth 1 -type f \( -name '*.json' -o -name '*.json.lock' \) -exec setfacl -m u:www-data:rw- {} +
done
runuser -u pi -- touch .vbot-managed-permissions
drive_dir=$vbot_home/_VBot_Library/google-api-php-client
install -d -o pi -g pi -m755 "$drive_dir"
runuser -u pi -- cp html/includes/other_data/Google_Driver_PHP/composer.{json,lock} "$drive_dir/"
runuser -u pi -- composer --working-dir="$drive_dir" install --no-dev --no-interaction --prefer-dist
hostnamectl set-hostname VBot-Assistant-Armbian
if grep -q '^127\.0\.1\.1[[:space:]]' /etc/hosts; then
 sed -i -E 's/^127\.0\.1\.1[[:space:]]+[^[:space:]]+/127.0.1.1 VBot-Assistant-Armbian/' /etc/hosts
else
 printf '127.0.1.1 VBot-Assistant-Armbian\n' >> /etc/hosts
fi
printf '%s\n' 'VBot Assistant OS Image Build: 19/12/2026-Armbian-Bookworm-aarch64' > /os_image_created.txt
for path in html/Logs html/logs html/Backup_Upgrade Logs; do
 if [[ -d $path ]]; then setfacl -R -m u:www-data:rwX "$path"; fi
done
for pair in dlna_renderer:dlna-renderer spotify:spotify-connect; do
 dir=resource/${pair%:*}
 unit=vbot-${pair#*:}.service
 hash=$(sha256sum "$dir/run.sh"|cut -d' ' -f1)
 sed -E "s|@VBOT_ROOT@|$root|g;s|@[A-Z_]+SHA256@|$hash|g;s/\r$//" "$dir/$unit" > "/etc/systemd/system/$unit"
done
a2enmod proxy proxy_http
a2ensite 000-default
cat > /etc/apache2/conf-available/vbot-backup-private.conf <<EOF
<Directory "$root/html/Backup_Upgrade">
    Require all denied
</Directory>
EOF
a2enconf vbot-backup-private
apachectl configtest
install -Dm644 "$assets/rtl8723bs_config.bin" /lib/firmware/updates/rtl_bt/rtl8723bs_config.bin
install -m644 "$assets/$dt-rtl8723bs-test.dtb" "$boot/"
sed -i "s|^FDT=.*|FDT=/dtb/amlogic/$dt-rtl8723bs-test.dtb|" /boot/uEnv.txt
cat > /etc/systemd/system/vbot-bluetooth-name.service <<'UNIT'
[Unit]
Description=Apply VBot name to the Bluetooth controller
After=bluetooth.service
Requires=bluetooth.service
ConditionPathExists=/home/pi/VBot_Offline/Config.json

[Service]
Type=oneshot
ExecStart=/usr/bin/python3 -c "import json, subprocess; name = json.load(open('/home/pi/VBot_Offline/Config.json'))['contact_info']['full_name'].strip(); name and subprocess.run(['/usr/bin/timeout','10','/usr/bin/bluetoothctl','system-alias',name],check=True)"
Restart=on-failure
RestartSec=5
NoNewPrivileges=yes

[Install]
WantedBy=multi-user.target
UNIT
systemctl daemon-reload
systemctl enable vbot-bluetooth-name.service
for unit in armbian-ramlog armbian-zram-config; do
 if systemctl is-enabled --quiet "$unit.service" 2>/dev/null; then
   systemctl disable "$unit.service"
 fi
done
systemctl enable log2ram.service log2ram-daily.timer zramswap.service
loginctl enable-linger pi
uid=$(id -u pi)
systemctl start "user@$uid.service"
as_pi(){ runuser -u pi -- env XDG_RUNTIME_DIR=/run/user/"$uid" systemctl --user "$@"; }
as_pi daemon-reload
as_pi enable VBot_Offline
systemctl enable ssh "${services[@]}"
systemctl disable wifi-connect.service btwifiset.service tailscaled.service
rules="$work/sudo"
printf '%s\n' 'pi ALL=(ALL:ALL) NOPASSWD: ALL' > "$rules"
visudo -cf "$rules"
install -o root -g root -m440 "$rules" /etc/sudoers.d/99-vbot-pi
if [[ -f /etc/sudoers.d/armbian-newt-colors && ! -L /etc/sudoers.d/armbian-newt-colors ]]; then
 chmod 0440 /etc/sudoers.d/armbian-newt-colors
fi
runuser -u pi -- sudo -n /usr/bin/true
systemctl restart apache2
# Khoi tao softvol VBot_DAC_Speaker va luu vao asound.state de khong bao loi luc moi boot
if aplay -l 2>/dev/null | grep -q 'ArrayUAC10'; then
 head -c 6400 /dev/zero | timeout 5 aplay -D default -q -t raw -f S16_LE -r 16000 -c 2 2>/dev/null || true
 amixer -c ArrayUAC10 sset VBot_DAC_Speaker 55% >/dev/null 2>&1 || true
 alsactl store >/dev/null 2>&1 || true
fi
sync
echo "Installed. Backup $backup. Reboot, log in as pi and run bash $script_dir/$script_name --verify."
