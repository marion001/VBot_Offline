#!/usr/bin/env bash
# VBOT_PAN_WIFI_RECOVERY_V5
VBOT_HOME=$(cd "$(dirname "$0")" && pwd)
case "$VBOT_HOME" in
  */resource/wifi_manager) VBOT_HOME=$(dirname "$(dirname "$(dirname "$VBOT_HOME")")") ;;
  /usr/local/sbin) VBOT_HOME=$(getent passwd "$(id -un)" | cut -d: -f6) ;;
esac
VBOT_ROOT="$VBOT_HOME/VBot_Offline"
VBOT_USER=$(stat -c %U "$VBOT_HOME")
export LC_ALL=C.UTF-8
export PATH="/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin:${PATH:-}"
_vbot_elf_ok() {
    local f="$1"
    [ -x "$f" ] || return 1
    local cls; cls=$(od -An -j4 -N1 -tu1 "$f" 2>/dev/null | tr -d ' \n')
    case "$(uname -m)" in
        aarch64|arm64) [ "$cls" = "2" ] ;;
        arm*)          [ "$cls" = "1" ] ;;
        *)             return 0 ;;
    esac
}
_vbot_pick_bin() {
    local base="$1" name="$2"
    case "$(uname -m)" in
        aarch64|arm64) [ -x "$base/arm64/$name" ] && { echo "$base/arm64/$name"; return 0; } ;;
    esac
    echo "$base/$name"
}
WIFI_WD_BIN="$(_vbot_pick_bin "$VBOT_ROOT"/resource/wifi_manager/bin vbot-wifi-watchdog)"
if [ "${VBOT_USE_BASH_WIFI_CONNECT:-0}" != "1" ] && _vbot_elf_ok "$WIFI_WD_BIN"; then
    exec "$WIFI_WD_BIN"
fi
sleep 5
# Chu kỳ tạm hạ AP (khi không có client) để về Station quét & nối lại Wi-Fi nhà (chip Broadcom không quét được ở AP mode).
TIME_AP=180
OFFLINE_GRACE_SECS=45
OFFLINE_SINCE=0
SSID="VBot_Assistant"
FAILED_WIFI_UUID=
FAILED_WIFI_UNTIL=0
FAILED_WIFI_ENTRIES=
APACHE_STOPPED=0
WIFI_LOGGED=0

disable_wifi_power_save() {
    if [ -d /etc/NetworkManager/conf.d ] && [ ! -f /etc/NetworkManager/conf.d/95-vbot-wifi-powersave-off.conf ]; then
        printf '# VBot Pi Zero 2 W: disable Wi-Fi power_save\n[connection]\nwifi.powersave = 2\n' >/etc/NetworkManager/conf.d/95-vbot-wifi-powersave-off.conf 2>/dev/null || true
    fi
    if command -v iw >/dev/null 2>&1; then
        timeout 3 iw dev wlan0 set power_save off >/dev/null 2>&1 || true
    fi
}
disable_wifi_power_save

uptime_seconds() {
    awk '{printf "%d\n", $1}' /proc/uptime
}

nmcli_query() {
    timeout 5 nmcli "$@"
}

check_local_ping() {
    ip -4 route show default | awk '
        { gateway=""; iface="";
          for(i=1;i<=NF;i++) {
            if($i=="via") gateway=$(i+1);
            if($i=="dev") iface=$(i+1);
          }
          if(gateway!="" && iface!="") print iface, gateway;
        }' | (while read -r GATEWAY_IF GATEWAY_IP; do
        if ping -I "$GATEWAY_IF" -c 2 -W 3 "$GATEWAY_IP" >/dev/null 2>&1; then exit 0; fi
    done
    exit 1)
}

pan_has_address() {
    # Diagnostic only: PAN must not suppress the Wi-Fi setup AP.
    ip -4 route show default | awk '{for(i=1;i<=NF;i++) if($i=="dev" && $(i+1) ~ /^bnep[0-9]+$/) found=1} END {exit !found}'
}

wifi_station_connected() {
    nmcli_query -e no -t -f UUID,TYPE,DEVICE connection show --active | (
        while IFS=: read -r uuid kind device; do
            [ "$kind" = wifi ] || [ "$kind" = 802-11-wireless ] || continue
            [ "$device" = wlan0 ] || continue
            mode=$(nmcli_query -g 802-11-wireless.mode connection show uuid "$uuid") || continue
            [ "$mode" = ap ] && continue
            if ip -4 -o addr show dev wlan0 scope global | grep -q ' inet '; then exit 0; fi
        done
        exit 1
    )
}

retry_saved_wifi() {
    wifi_station_connected && return 0
    uuid=$(find_saved_wifi) || return 1
    try_saved_uuid "$uuid"
}

wifi_uuid_in_backoff() {
    now_up=$(uptime_seconds)
    if [ "$1" = "${FAILED_WIFI_UUID:-}" ] && [ "$now_up" -lt "${FAILED_WIFI_UNTIL:-0}" ]; then
        return 0
    fi
    for entry in ${FAILED_WIFI_ENTRIES:-}; do
        f_uuid=${entry%%:*}
        f_until=${entry#*:}
        if [ "$f_uuid" = "$1" ] && [ "$now_up" -lt "$f_until" ]; then
            return 0
        fi
    done
    return 1
}

record_failed_wifi() {
    now_up=$(uptime_seconds)
    next_entries=
    for entry in ${FAILED_WIFI_ENTRIES:-}; do
        f_uuid=${entry%%:*}
        f_until=${entry#*:}
        if [ "$f_uuid" != "$1" ] && [ "$now_up" -lt "$f_until" ]; then
            next_entries="${next_entries:+$next_entries }$entry"
        fi
    done
    if [ "${2:-0}" -gt 0 ]; then
        until_up=$((now_up + $2))
        FAILED_WIFI_UUID=$1
        FAILED_WIFI_UNTIL=$until_up
        next_entries="${next_entries:+$next_entries }$1:$until_up"
    elif [ "${FAILED_WIFI_UUID:-}" = "$1" ]; then
        FAILED_WIFI_UUID=
        FAILED_WIFI_UNTIL=0
    fi
    FAILED_WIFI_ENTRIES=$next_entries
}

find_saved_wifi() {
    timeout 6 nmcli --wait 5 device wifi rescan ifname wlan0 >/dev/null 2>&1 || true
    available=$(nmcli_query -e no -t -f SSID device wifi list ifname wlan0 --rescan no) || return 1
    deadline=$(($(uptime_seconds) + 10))
    for uuid in $(nmcli_query -t -f UUID,TYPE connection show | awk -F: '$2=="wifi" || $2=="802-11-wireless" {print $1}'); do
        [ "$(uptime_seconds)" -lt "$deadline" ] || break
        if wifi_uuid_in_backoff "$uuid"; then continue; fi
        auto=$(nmcli_query -g connection.autoconnect connection show uuid "$uuid")
        [ "$auto" = yes ] || continue
        mode=$(nmcli_query -g 802-11-wireless.mode connection show uuid "$uuid") || continue
        [ "$mode" = ap ] && continue
        name=$(nmcli_query -e no -g 802-11-wireless.ssid connection show uuid "$uuid")
        [ -n "$name" ] || continue
        printf '%s\n' "$available" | grep -Fxq -- "$name" || continue
        printf '%s\n' "$uuid"
        return 0
    done
    return 1
}

try_saved_uuid() {
    [ -n "$1" ] || return 1
    printf 'Thử một hồ sơ Wi-Fi đã lưu (tối đa 12 giây): %s\n' "$1"
    if timeout 15 nmcli --wait 12 connection up uuid "$1" ifname wlan0 >/dev/null 2>&1 && wifi_station_connected; then
        record_failed_wifi "$1" 0
        return 0
    fi
    record_failed_wifi "$1" 300
    return 1
}

ap_has_clients() {
    if command -v iw >/dev/null 2>&1; then
        clients=$(timeout 3 iw dev wlan0 station dump 2>/dev/null) || clients=
        if [ -n "$clients" ]; then
            printf '%s\n' "$clients" | grep -q '^Station ' && return 0
            return 1
        fi
    fi
    awk 'NR>1 && $6=="wlan0" && $1 ~ /^192\.168\.4\./ && $1!="192.168.4.1" && $3!="0x0" {found=1} END {exit !found}' /proc/net/arp 2>/dev/null
}

setup_ap_active() {
    nmcli_query -e no -t -f UUID,TYPE,DEVICE connection show --active | (
        while IFS=: read -r uuid kind device; do
            [ "$device" = wlan0 ] || continue
            [ "$kind" = wifi ] || [ "$kind" = 802-11-wireless ] || continue
            mode=$(nmcli_query -g 802-11-wireless.mode connection show uuid "$uuid")
            name=$(nmcli_query -e no -g 802-11-wireless.ssid connection show uuid "$uuid")
            if [ "$mode" = ap ] && [ "$name" = "$SSID" ]; then exit 0; fi
        done
        exit 1
    )
}

#Phát AP khi không có Wi-Fi router, kể cả khi PAN có Internet; không reboot.
cleanup_ap() {
    if [ -n "${WIFI_CONNECT_PID:-}" ]; then
        kill "$WIFI_CONNECT_PID" 2>/dev/null || true
        grace=0
        while kill -0 "$WIFI_CONNECT_PID" 2>/dev/null && [ "$grace" -lt 5 ]; do
            sleep 1
            grace=$((grace + 1))
        done
        if kill -0 "$WIFI_CONNECT_PID" 2>/dev/null; then
            printf 'Portal chưa thoát; dừng tiến trình AP sau 5 giây chờ.\n'
            pkill -TERM -P "$WIFI_CONNECT_PID" 2>/dev/null || true
            kill -KILL "$WIFI_CONNECT_PID" 2>/dev/null || true
        fi
        wait "$WIFI_CONNECT_PID" 2>/dev/null || true
        WIFI_CONNECT_PID=
        for uuid in $(nmcli_query -t -f UUID,TYPE,DEVICE connection show --active | awk -F: '($2=="wifi" || $2=="802-11-wireless") && $3=="wlan0" {print $1}'); do
            mode=$(nmcli_query -g 802-11-wireless.mode connection show uuid "$uuid")
            name=$(nmcli_query -e no -g 802-11-wireless.ssid connection show uuid "$uuid")
            if [ "$mode" = ap ] && [ "$name" = "$SSID" ]; then
                timeout 6 nmcli --wait 5 connection down uuid "$uuid" >/dev/null 2>&1 || true
            fi
        done
    fi
    if [ "$APACHE_STOPPED" = 1 ]; then
        timeout 10 systemctl start apache2 || true
        APACHE_STOPPED=0
    fi
}
trap cleanup_ap EXIT
trap 'exit 0' TERM INT

wired_lan_connected() {
    nmcli_query -t -f TYPE,DEVICE connection show --active | (
        while IFS=: read -r kind device; do
            case "$kind" in ethernet|802-3-ethernet) ;; *) continue ;; esac
            if ip -4 -o addr show dev "$device" scope global | grep -q ' inet '; then exit 0; fi
        done
        exit 1
    )
}

start_ap() {
    if wired_lan_connected; then return; fi
    if wifi_station_connected; then return; fi
    # Dọn trạng thái bận trên wlan0 và thử quét lại nếu chưa thấy mạng trước khi chạy wifi-connect
    timeout 5 nmcli device disconnect wlan0 >/dev/null 2>&1 || true
    sleep 2
    timeout 6 nmcli --wait 5 device wifi rescan ifname wlan0 >/dev/null 2>&1 || true
    avail_cnt=$(nmcli_query -e no -t -f SSID device wifi list ifname wlan0 --rescan no | grep -c -v '^$' || true)
    if [ "${avail_cnt:-0}" -eq 0 ]; then
        printf 'Chưa thấy mạng Wi-Fi trên wlan0, thử quét lại.\n'
        sleep 2
        if wifi_station_connected; then return; fi
        disable_wifi_power_save
        timeout 6 nmcli --wait 5 device wifi rescan ifname wlan0 >/dev/null 2>&1 || true
    fi
    if retry_saved_wifi; then return; fi
    if ! command -v wifi-connect >/dev/null 2>&1; then
        printf 'Thiếu chương trình wifi-connect; chưa thể phát AP.\n'
        sleep 10
        return
    fi
    if wired_lan_connected || wifi_station_connected; then return; fi
    APACHE_STOPPED=1
    if ! timeout 10 systemctl stop apache2; then
        printf 'Không dừng được Apache2; thử lại sau, không reboot.\n'
        cleanup_ap
        sleep 5
        return
    fi
    printf 'Tiến hành phát điểm truy cập Wifi: %s\n' "$SSID"
    if [ -d /usr/local/share/wifi-connect/ui ]; then
        wifi-connect -i wlan0 -u /usr/local/share/wifi-connect/ui -s "$SSID" -g 192.168.4.1 -d 192.168.4.2,192.168.4.5 &
    else
        wifi-connect -i wlan0 -s "$SSID" -g 192.168.4.1 -d 192.168.4.2,192.168.4.5 &
    fi
    WIFI_CONNECT_PID=$!
    count=0
    seen_ap=0
    missing_ap=0
    started=$(uptime_seconds)
    while kill -0 "$WIFI_CONNECT_PID" 2>/dev/null; do
        sleep 5
        count=$((count + 5))
        if wired_lan_connected; then break; fi
        if wifi_station_connected; then
            systemctl start --no-block vbot-pan-policy.service >/dev/null 2>&1 || true
            break
        fi
        if [ "$seen_ap" = 0 ]; then
            if setup_ap_active; then
                seen_ap=1
                printf 'AP đã hoạt động: %s — mở http://192.168.4.1 để cấu hình.\n' "$SSID"
            elif [ "$(uptime_seconds)" -ge "$((started + 45))" ]; then
                printf 'Portal chưa phát AP sau 45 giây; khởi động lại riêng portal.\n'
                break
            fi
        elif setup_ap_active; then
            missing_ap=0
        else
            missing_ap=$((missing_ap + 5))
            if [ "$missing_ap" -ge 60 ]; then
                printf 'Tiến trình portal còn chạy nhưng AP đã mất 60 giây; thử tạo AP lại.\n'
                break
            fi
        fi
        if ap_has_clients; then
            count=0
        elif [ "$count" -ge "$TIME_AP" ]; then
            count=0
            # Tạm hạ AP về Station trước khi quét lại Wi-Fi đã lưu (chip Broadcom không quét được ở AP mode)
            printf 'AP không có thiết bị kết nối trong %s giây; tạm tắt AP để kiểm tra lại Wi-Fi đã lưu.\n' "$TIME_AP"
            cleanup_ap
            sleep 3
            FAILED_WIFI_UUID=; FAILED_WIFI_UNTIL=0; FAILED_WIFI_ENTRIES=
            retry_saved_wifi || true
            return
        fi
    done
    cleanup_ap
    sleep 3
}

while true; do
    # Do not start a setup AP during a timed trial of a new IP/DNS config.
    if grep -Eq '"stage"[[:space:]]*:[[:space:]]*"(scheduled|applying|awaiting_confirm)"' /var/lib/vbot-network/*.json 2>/dev/null; then
        if python3 -c 'import glob,json,time,subprocess,pathlib; pending=False
boot=pathlib.Path("/proc/sys/kernel/random/boot_id").read_text().strip()
for path in glob.glob("/var/lib/vbot-network/*.json"):
 try:
  with open(path,encoding="utf-8") as fh: data=json.load(fh)
  if data.get("stage") not in ("scheduled","applying","awaiting_confirm"): continue
  expired=time.time()>=data.get("deadline",0)+45 or data.get("boot_id")!=boot
  helper=data.get("helper","")
  if expired and pathlib.Path(helper).is_file() and helper.endswith("/resource/wifi_manager/network_manager.py"):
   result=subprocess.run(["python3",helper,"rollback","--uuid="+pathlib.Path(path).stem,"--token="+data.get("token","")],timeout=75)
   if result.returncode: print("Khôi phục thử cấu hình thất bại; cho phép AP dự phòng.")
  elif not expired: pending=True
 except subprocess.TimeoutExpired: print("Khôi phục thử cấu hình hết thời gian; cho phép AP dự phòng.")
 except (OSError,ValueError): pass
raise SystemExit(0 if pending else 1)' ; then
            printf 'Đang thử cấu hình Wi-Fi mới; chưa chuyển sang AP.\n'
            sleep 10
            continue
        fi
    fi
    if wired_lan_connected && ! wifi_station_connected; then
        OFFLINE_SINCE=0
        WIFI_LOGGED=0
        sleep 10
        continue
    fi
    retry_saved_wifi || true
    if wifi_station_connected; then
        OFFLINE_SINCE=0
        CURRENT_IP=$(ip -4 -o addr show dev wlan0 scope global | awk '{split($4,a,"/"); print a[1]; exit}')
        CURRENT_SSID=$(iwgetid -r 2>/dev/null || iw dev wlan0 link 2>/dev/null | awk -F'SSID: ' '/SSID:/{print $2; exit}' || nmcli -t -f ACTIVE,SSID dev wifi 2>/dev/null | awk -F: '$1=="yes"{print $2; exit}')
        OLD_IP=$(cat "$VBOT_HOME"/ip.txt 2>/dev/null)
        OLD_WIFI=$(cat "$VBOT_HOME"/wifi.txt 2>/dev/null)
        if [ -n "$CURRENT_SSID" ] && [ -n "$CURRENT_IP" ] && { [ "$OLD_IP" != "$CURRENT_IP" ] || [ "$OLD_WIFI" != "$CURRENT_SSID" ]; }; then
            printf '%s\n' "$CURRENT_IP" >"$VBOT_HOME"/ip.txt
            printf '%s\n' "$CURRENT_SSID" >"$VBOT_HOME"/wifi.txt
            sudo -u "$VBOT_USER" python3 "$VBOT_HOME"/_VBot_IP.py
        fi
        if ! systemctl is-active --quiet apache2; then
            systemctl start apache2 || printf 'Không khởi động được Apache2; không reboot.\n'
        fi
        if [ "$WIFI_LOGGED" = 0 ]; then
            systemctl start --no-block vbot-pan-policy.service >/dev/null 2>&1 || true
            printf 'Wi-Fi router đang kết nối; kiểm tra mỗi 10 giây. Auto VBot sẽ ưu tiên Wi-Fi.\n'
            WIFI_LOGGED=1
        fi
        sleep 10
    else
        WIFI_LOGGED=0
        now_up=$(uptime_seconds)
        if [ "${OFFLINE_SINCE:-0}" -eq 0 ]; then OFFLINE_SINCE=$now_up; fi
        if [ $((now_up - OFFLINE_SINCE)) -lt "$OFFLINE_GRACE_SECS" ]; then
            printf 'Tạm mất Wi-Fi (%ss/%ss); chờ tự kết nối lại trước khi phát AP...\n' "$((now_up - OFFLINE_SINCE))" "$OFFLINE_GRACE_SECS"
            sleep 10
            continue
        fi
        printf 'Chưa có Wi-Fi; phát AP cấu hình và giữ Bluetooth/PAN hoạt động.\n'
        start_ap
    fi
done
