#!/usr/bin/env bash
# Shared install functions for Armbian Bookworm ARM64.

install_config_acl_watch() {
    runuser -u pi -- setfacl -m u:www-data:r-- "$root/Config.json"
    cat >/etc/systemd/system/vbot-config-acl.service <<'UNIT'
[Unit]
Description=Restore Apache read ACL on VBot configuration
ConditionPathIsRegular=/home/pi/VBot_Offline/Config.json

[Service]
Type=oneshot
User=pi
ExecCondition=/bin/sh -c '! /usr/bin/getfacl -cp -- /home/pi/VBot_Offline/Config.json | /usr/bin/grep -qx user:www-data:r--'
ExecStart=/usr/bin/setfacl -m u:www-data:r-- -- /home/pi/VBot_Offline/Config.json
UNIT
    cat >/etc/systemd/system/vbot-config-acl.path <<'UNIT'
[Unit]
Description=Watch VBot configuration for replacement

[Path]
PathChanged=/home/pi/VBot_Offline/Config.json

[Install]
WantedBy=multi-user.target
UNIT
    systemctl daemon-reload
    systemctl enable --now vbot-config-acl.path
}

set_image_identity() {
    local target=VBot-Assistant-Armbian
    hostnamectl set-hostname "$target"
    if grep -q '^127\.0\.1\.1[[:space:]]' /etc/hosts; then
        sed -i -E "s|^(127\\.0\\.1\\.1[[:space:]]+)[^[:space:]]+|\\1$target|" /etc/hosts
    else
        printf '127.0.1.1\t%s\n' "$target" >> /etc/hosts
    fi
    if [[ ! -s /os_image_created.txt ]]; then
        printf 'VBot Assistant OS Image Build: %s-Armbian-Bookworm-aarch64\n' "$(date +%d/%m/%Y)" > /os_image_created.txt
    fi
    chmod 0644 /os_image_created.txt
}

install_native_audio() (
    local tool=$root/resource/tools/audio_native/runtime_bundle.py
    local bundle=$root/resource/vbot_aec3/vbot_audio_runtime_arm64_py311.zip
    local audio_root=/home/pi/VBot_AEC3 packages package uid
    local -a missing=()
    /usr/bin/python3 "$tool" check-platform "$bundle"
    packages=$(/usr/bin/python3 "$tool" packages "$bundle")
    for package in $packages; do
        if [[ $(dpkg-query -W -f='${db:Status-Status}' "$package" 2>/dev/null) != installed ]]; then
            missing+=("$package")
        fi
    done
    if (( ${#missing[@]} )); then apt-get install -y --no-install-recommends "${missing[@]}"; fi
    [[ $(realpath -m "$audio_root") == "$audio_root" ]] || fail 'Unexpected native audio root.'
    install -d -o pi -g pi -m755 "$audio_root"
    uid=$(id -u pi)
    user_service() { runuser -u pi -- env XDG_RUNTIME_DIR="/run/user/$uid" systemctl --user "$@"; }
    user_service stop VBot_Offline.service
    trap 'user_service start VBot_Offline.service' EXIT
    runuser -u pi -- /usr/bin/python3 "$tool" install "$bundle" --root "$audio_root"
)
stage_media_archive() {
    install -d -m700 "$state/airplay2-probe" "$state/bluealsa-probe" "$state/portable"
    /usr/bin/python3 - "$media_archive" "$state" <<'PY'
import shutil
import sys
import tarfile
from pathlib import Path

archive, state = map(Path, sys.argv[1:])
prefixes = {
    "etc/dbus-1/system.d": ("airplay2-probe", ("shairport-sync-dbus.conf",)),
    "usr/local/bin": ("airplay2-probe", ("nqptp", "shairport-sync")),
    "usr/bin": ("bluealsa-probe", ("bluealsad", "bluealsactl", "bluealsa-aplay")),
    "usr/lib": ("bluealsa-probe", ("libfdk-aac.so.2.0.4", "libfdk-xhe-aac.so.0.0.0")),
    "usr/lib/aarch64-linux-gnu/alsa-lib": (
        "bluealsa-probe",
        ("libasound_module_ctl_bluealsa.so", "libasound_module_pcm_bluealsa.so"),
    ),
}
wanted = {
    f"{prefix}/{name}": state / directory / name
    for prefix, (directory, names) in prefixes.items()
    for name in names
}
for name in ("gmediarender", "go-librespot", "log2ram"):
    wanted[f"usr/local/bin/{name}"] = state / "portable" / name
for name in ("grender-64x64.png", "grender-128x128.png"):
    wanted[f"usr/local/share/gmediarender/{name}"] = state / "portable" / name
extra = {"etc/log2ram.conf": state / "portable" / "log2ram.conf"}
for name in ("log2ram.service", "log2ram-daily.service", "log2ram-daily.timer"):
    extra[f"etc/systemd/system/{name}"] = state / "portable" / name
with tarfile.open(archive) as outer:
    for archive_name, files in (("extra.gz", extra), ("runtime.gz", wanted)):
        with tarfile.open(fileobj=outer.extractfile(archive_name), mode="r|gz") as entries:
            for member in entries:
                destination = files.pop(member.name.removeprefix("./"), None)
                if destination is None:
                    continue
                if not member.isfile() or member.size > 32 * 1024 * 1024:
                    raise SystemExit(f"Invalid media archive member: {member.name}")
                with entries.extractfile(member) as source, destination.open("wb") as target:
                    shutil.copyfileobj(source, target)
                destination.chmod(0o755)
        if files:
            raise SystemExit(f"Missing media files: {', '.join(files)}")
PY
    ln -sfn libfdk-aac.so.2.0.4 "$state/bluealsa-probe/libfdk-aac.so.2"
    ln -sfn libfdk-xhe-aac.so.0.0.0 "$state/bluealsa-probe/libfdk-xhe-aac.so.0"
}

install_n5_services() {
    local portable=$state/portable unit pair directory digest
    apt-get install -y --no-install-recommends \
        gstreamer1.0-alsa gstreamer1.0-plugins-base gstreamer1.0-plugins-good libupnp13
    install -m755 "$portable/"{gmediarender,go-librespot} /usr/local/bin/
    install -d /usr/local/share/gmediarender
    install -m644 "$portable/"*.png /usr/local/share/gmediarender/
    install -m644 "$root/resource/dlna_renderer/vbot-mpris.conf" /etc/dbus-1/system.d/vbot-mpris.conf
    for pair in dlna_renderer:dlna-renderer spotify:spotify-connect; do
        directory=$root/resource/${pair%:*}
        unit=vbot-${pair#*:}.service
        digest=$(sha256sum "$directory/run.sh" | cut -d' ' -f1)
        sed -E "s|@VBOT_ROOT@|$root|g;s|@[A-Z_]+SHA256@|$digest|g;s/\r$//" "$directory/$unit" >"/etc/systemd/system/$unit"
    done
    systemctl daemon-reload
    systemctl reload dbus
    if [[ ${1:-} == --renderers-only ]]; then return; fi
    apt-get install -y --no-install-recommends zram-tools
    install -m755 "$portable/log2ram" /usr/local/bin/log2ram
    install -m644 "$portable/log2ram.conf" /etc/log2ram.conf
    install -m644 "$portable/"{log2ram.service,log2ram-daily.service,log2ram-daily.timer} /etc/systemd/system/
    systemctl daemon-reload
    for unit in armbian-ramlog.service armbian-zram-config.service; do
        if systemctl is-enabled --quiet "$unit"; then systemctl disable "$unit"; fi
    done
    systemctl enable log2ram.service log2ram-daily.timer zramswap.service
}

install_media_bridge() (
root=/home/pi/VBot_Offline
stamp=$(date +%Y%m%d-%H%M%S)
saved="/var/backups/vbot/tx3-media-$stamp"
install -d -m700 "$saved"
if [[ -f /etc/asound.conf ]]; then cp -a /etc/asound.conf "$saved/asound.conf"; fi
touch /etc/asound.conf
for unit in vbot-multiroom.service vbot-multiroom-controller.service; do
    install -m644 "$root/resource/multiroom_audio/$unit" "/etc/systemd/system/$unit"
done
find "$root/resource/multiroom_audio/bin/arm64" -maxdepth 1 -type f -name 'vbot-*' -exec chmod u+x -- {} +
runuser -u pi -- chmod u+x "$root/resource/multiroom_audio/bin/arm64/vbot-multiroom-bridge"
modprobe snd-aloop
grep -q Loopback /proc/asound/cards
printf 'snd-aloop\n' > /etc/modules-load.d/vbot-tx3-loopback.conf
if ! grep -q '^pcm\.vbot_aec_media {' /etc/asound.conf; then
    tr -d '\r' < "$root/resource/vbot_aec3/media_bus.conf" >> /etc/asound.conf
fi
if [[ ! -e /etc/systemd/system/vbot-multiroom-bridge.service ]]; then
    cat >/etc/systemd/system/vbot-multiroom-bridge.service <<'UNIT'
[Unit]
Description=VBot audio bridge for TX3 Mini
After=sound.target network.target vbot-multiroom-controller.service
Wants=vbot-multiroom-controller.service
Before=shairport-sync.service bluealsa-aplay.service

[Service]
Type=simple
User=pi
Group=pi
SupplementaryGroups=audio
WorkingDirectory=/home/pi/VBot_Offline/resource/multiroom_audio
Environment=VBOT_MULTIROOM_CONFIG=/home/pi/VBot_Offline/Config.json
ExecStart=/home/pi/VBot_Offline/resource/multiroom_audio/bin/arm64/vbot-multiroom-bridge serve
Restart=on-failure
RestartSec=3
NoNewPrivileges=yes

[Install]
WantedBy=multi-user.target
UNIT
fi
systemctl daemon-reload
systemctl enable --now vbot-multiroom.service vbot-multiroom-controller.service vbot-multiroom-bridge.service
python3 - <<'PY'
import json, socket, time
for _ in range(20):
    try:
        with socket.socket(socket.AF_UNIX) as client:
            client.settimeout(2)
            client.connect("/tmp/vbot_audio_bridge.sock")
            client.sendall(b'{"cmd":"status"}\n')
            response=json.loads(client.makefile("rb").readline())
        if response.get("mode") in ("local", "aec"):
            if not response.get("local_passthrough_running"):
                print("Shared ALSA bridge is reachable. Select and test a physical speaker in WebUI.")
            else:
                print("Shared ALSA bridge: LOCAL active")
            break
    except (OSError, ValueError):
        pass
    time.sleep(1)
else:
    raise SystemExit("Audio bridge did not report its routing mode")
PY
)

install_shared_audio_route() {
    install -d -m700 /var/backups/vbot
    if [[ ! -e /etc/asound.conf ]]; then
        local capture playback
        capture=$({ arecord -l 2>/dev/null || true; } | sed -nE 's/^card [0-9]+: ([^ ]+) .*device ([0-9]+):.*/\1,\2/p' | awk '$0 !~ /^Loopback,/ && !seen++')
        playback=$({ aplay -l 2>/dev/null || true; } | sed -nE 's/^card [0-9]+: ([^ ]+) .*device ([0-9]+):.*/\1,\2/p' | awk '$0 !~ /^Loopback,/ && !seen++')
        printf '# VBot ALSA configuration. Keep the hardware route separate from vbot_aec_media.\n' >/etc/asound.conf
        if [[ $playback =~ ^[A-Za-z0-9_-]+,[0-9]+$ && $capture =~ ^[A-Za-z0-9_-]+,[0-9]+$ ]]; then
            cat >>/etc/asound.conf <<ALSA
pcm.!default {
    type asym
    playback.pcm "vbot_system_playback"
    capture.pcm { type plug slave.pcm "hw:$capture" }
}
pcm.vbot_system_playback { type plug slave.pcm "hw:$playback" }
ctl.!default { type hw card "${playback%,*}" }
ALSA
        fi
    fi
    install_media_bridge
}

install_debian_media_route() {
    install -d -m755 /etc/vbot-armbian /etc/systemd/system/shairport-sync.service.d \
        /etc/systemd/system/bluealsa-aplay.service.d
    cat >/etc/vbot-armbian/shairport-sync.conf <<'CONF'
general = { output_backend = "alsa"; };
alsa = { output_device = "vbot_aec_media"; };
metadata = { enabled = "yes"; };
mqtt = { enabled = "yes"; port = 1883; topic = "shairport/vbot"; };
CONF
    cat >/etc/systemd/system/shairport-sync.service.d/80-vbot-audio-route.conf <<'UNIT'
[Unit]
Wants=vbot-multiroom-bridge.service
After=vbot-multiroom-bridge.service

[Service]
ExecStart=
ExecStart=/usr/bin/shairport-sync -c /etc/vbot-armbian/shairport-sync.conf
SupplementaryGroups=audio
UNIT
    cat >/etc/systemd/system/bluealsa-aplay.service.d/80-vbot-audio-route.conf <<'UNIT'
[Unit]
Wants=vbot-multiroom-bridge.service
After=vbot-multiroom-bridge.service

[Service]
ExecStart=
ExecStart=/usr/bin/bluealsa-aplay -D vbot_aec_media
SupplementaryGroups=audio
UNIT
    systemctl daemon-reload
    systemctl restart shairport-sync.service bluealsa-aplay.service
}

install_airplay2() (
stage=$state
probe=$stage/airplay2-probe
dest=/opt/vbot-tx3-media
saved=$(mktemp -d /var/backups/vbot/tx3-airplay.XXXXXX)
DEBIAN_FRONTEND=noninteractive apt-get install -y --no-install-recommends libplist3 avahi-utils
for file in nqptp shairport-sync; do
    if ldd "$probe/$file" | grep 'not found'; then exit 1; fi
done
"$probe/shairport-sync" --version | tee "$saved/version.txt"
grep -qi airplay2 "$saved/version.txt"
id shairport-sync >/dev/null
install -d -m755 "$dest/bin" "$dest/etc"
install -m755 "$probe/nqptp" "$probe/shairport-sync" "$dest/bin/"
cat >"$dest/etc/shairport-sync.conf" <<'CONF'
general = { name = "VBot TX3 Mini"; output_backend = "alsa"; default_airplay_volume = -18.0; };
alsa = { output_device = "vbot_aec_media"; output_rate = 48000; output_format = "S16"; };
metadata = { enabled = "yes"; include_cover_art = "yes"; };
mqtt = { enabled = "yes"; port = 1883; topic = "shairport/vbot"; publish_parsed = "yes"; publish_cover = "yes"; enable_remote = "yes"; };
CONF
if [[ ! -e /etc/dbus-1/system.d/shairport-sync-dbus.conf ]]; then
    install -m644 "$probe/shairport-sync-dbus.conf" /etc/dbus-1/system.d/shairport-sync-dbus.conf
    systemctl reload dbus
fi
cat >/etc/systemd/system/nqptp.service <<'UNIT'
[Unit]
Description=NQPTP for VBot TX3 Mini
Wants=network-online.target
After=network-online.target
Before=shairport-sync.service

[Service]
ExecStart=/opt/vbot-tx3-media/bin/nqptp
DynamicUser=yes
LimitRTPRIO=6
AmbientCapabilities=CAP_NET_BIND_SERVICE

[Install]
WantedBy=multi-user.target
UNIT
drop=/etc/systemd/system/shairport-sync.service.d/90-vbot-tx3.conf
install -d -m755 "$(dirname "$drop")"
if [[ -f $drop ]]; then cp -a "$drop" "$saved/90-vbot-tx3.conf"; fi
cat >"$drop" <<'UNIT'
[Unit]
Requires=nqptp.service vbot-multiroom-bridge.service
Wants=mosquitto.service
After=nqptp.service vbot-multiroom-bridge.service mosquitto.service avahi-daemon.service

[Service]
ExecStart=
ExecStart=/opt/vbot-tx3-media/bin/shairport-sync -c /opt/vbot-tx3-media/etc/shairport-sync.conf
SupplementaryGroups=audio
Restart=on-failure
RestartSec=5
UNIT
systemctl daemon-reload
systemctl enable --now nqptp.service
systemctl restart shairport-sync.service
sleep 3
if ! systemctl is-active --quiet shairport-sync.service; then
    journalctl -u shairport-sync.service -n 15 --no-pager
    if [[ -f "$saved/90-vbot-tx3.conf" ]]; then cp -a "$saved/90-vbot-tx3.conf" "$drop"; else rm -f -- "$drop"; fi
    systemctl daemon-reload
    systemctl restart shairport-sync.service
    exit 1
fi
systemctl is-active shairport-sync.service nqptp.service
timeout 7 avahi-browse -rt _airplay._tcp | grep -E 'VBot TX3 Mini|AirPlay' | head -8 || true
)

install_bluealsa_aac() (
stage=$state
probe=$stage/bluealsa-probe
dest=/opt/vbot-tx3-media
saved=$(mktemp -d /var/backups/vbot/tx3-bluealsa.XXXXXX)
bluetoothctl list | grep -q '^Controller '
install -d -m755 "$dest/bin" "$dest/lib" "$dest/alsa-lib" /etc/systemd/system/bluealsa.service.d /etc/systemd/system/bluealsa-aplay.service.d
install -m755 "$probe/bluealsad" "$probe/bluealsa-aplay" "$probe/bluealsactl" "$dest/bin/"
install -m644 "$probe/libfdk-aac.so.2.0.4" "$probe/libfdk-xhe-aac.so.0.0.0" "$dest/lib/"
ln -sf libfdk-aac.so.2.0.4 "$dest/lib/libfdk-aac.so.2"
ln -sf libfdk-xhe-aac.so.0.0.0 "$dest/lib/libfdk-xhe-aac.so.0"
install -m644 "$probe/libasound_module_ctl_bluealsa.so" "$probe/libasound_module_pcm_bluealsa.so" "$dest/alsa-lib/"
for file in "$dest/bin/bluealsad" "$dest/bin/bluealsa-aplay" "$dest/bin/bluealsactl" "$dest/alsa-lib/"*.so; do
    if LD_LIBRARY_PATH="$dest/lib" ldd "$file" | grep 'not found'; then exit 1; fi
done
LD_LIBRARY_PATH="$dest/lib" "$dest/bin/bluealsad" --version
drop=/etc/systemd/system/bluealsa.service.d/90-vbot-tx3.conf
play=/etc/systemd/system/bluealsa-aplay.service.d/90-vbot-tx3.conf
test ! -f "$drop" || cp -a "$drop" "$saved/bluealsa.conf"
test ! -f "$play" || cp -a "$play" "$saved/bluealsa-aplay.conf"
cat > "$drop" <<'UNIT'
[Service]
ExecStart=
ExecStart=/opt/vbot-tx3-media/bin/bluealsad -p a2dp-sink -p a2dp-source --keep-alive=5 --all-codecs
Environment=LD_LIBRARY_PATH=/opt/vbot-tx3-media/lib
UNIT
cat > "$play" <<'UNIT'
[Unit]
Wants=vbot-multiroom-bridge.service
After=vbot-multiroom-bridge.service

[Service]
ExecStart=
ExecStart=/opt/vbot-tx3-media/bin/bluealsa-aplay --single-audio --volume=software --pcm=vbot_aec_media --pcm-buffer-time=200000 --pcm-period-time=50000
Environment=LD_LIBRARY_PATH=/opt/vbot-tx3-media/lib
Environment=ALSA_PLUGIN_DIR=/opt/vbot-tx3-media/alsa-lib
UNIT
systemctl daemon-reload
if systemctl restart bluealsa.service bluealsa-aplay.service; then sleep 3; fi
if ! systemctl is-active --quiet bluealsa.service || ! systemctl is-active --quiet bluealsa-aplay.service; then
    journalctl -u bluealsa.service -u bluealsa-aplay.service -n 20 --no-pager
    if [[ -f "$saved/bluealsa.conf" ]]; then cp -a "$saved/bluealsa.conf" "$drop"; else rm -f -- "$drop"; fi
    if [[ -f "$saved/bluealsa-aplay.conf" ]]; then cp -a "$saved/bluealsa-aplay.conf" "$play"; else rm -f -- "$play"; fi
    systemctl daemon-reload
    systemctl restart bluealsa.service bluealsa-aplay.service
    exit 1
fi
if [[ ! -e /usr/local/bin/bluealsactl ]]; then
    cat >/usr/local/bin/bluealsactl <<'CMD'
#!/bin/sh
LD_LIBRARY_PATH=/opt/vbot-tx3-media/lib exec /opt/vbot-tx3-media/bin/bluealsactl "$@"
CMD
    chmod 755 /usr/local/bin/bluealsactl
fi
/usr/local/bin/bluealsactl status
) 

finish_bluetooth() {
    local controller=
    for _ in {1..20}; do
        controller=$(timeout 3 bluetoothctl list || true)
        if grep -q '^Controller ' <<<"$controller"; then break; fi
        sleep 1
    done
    grep -q '^Controller ' <<<"$controller" || fail 'Bluetooth controller not ready.'
    if [[ -f $state/media-staged ]]; then install_bluealsa_aac; fi
    cd "$root"
    install -m644 resource/bluetooth/vbot-bluetooth-agent.service /etc/systemd/system/vbot-bluetooth-agent.service
    if [[ -f resource/bluetooth/bin/arm64/vbot-bt-agent ]]; then
        runuser -u pi -- chmod u+x resource/bluetooth/bin/arm64/vbot-bt-agent
    fi
    /usr/bin/python3 resource/bluetooth/source_manager.py install --skip-coexistence
    systemctl enable --now vbot-bluetooth-agent.service
    cat >/etc/systemd/system/vbot-bluetooth-name.service <<'UNIT'
[Unit]
Description=Apply VBot name to Bluetooth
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
    systemctl enable --now vbot-bluetooth-name.service
    if systemctl is-active --quiet NetworkManager.service; then
        /usr/bin/python3 resource/bluetooth/pan_manager.py install
        systemctl is-active --quiet vbot-pan-policy.timer
        touch "$state/pan-ready"
    else
        echo 'Bluetooth PAN requires NetworkManager on this image.'
    fi
    systemctl is-active --quiet vbot-bt-source.service
    systemctl is-active --quiet vbot-bluetooth-agent.service
    touch "$state/bluetooth-ready"
}

