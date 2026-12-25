#!/usr/bin/env bash
# Run Balena WiFi Connect only when the box has no usable wired or saved Wi-Fi connection.
set -u
export LC_ALL=C.UTF-8

iface=${VBOT_WIFI_INTERFACE:-wlan0}
ssid=${VBOT_WIFI_PORTAL_SSID:-VBot_Assistant}
portal=/usr/local/sbin/vbot-wifi-portal
ui=/usr/local/share/vbot-wifi-manager/ui
portal_pid=
apache_paused=false
offline_since=0
last_state=

log_state() {
    if [[ $last_state != "$1" ]]; then
        printf '%s\n' "$1"
        last_state=$1
    fi
}

nm() { timeout 8 nmcli "$@"; }

wired_connected() {
    local device kind state
    while IFS=: read -r device kind state; do
        [[ $kind == ethernet && $state == connected ]] || continue
        ip -4 -o addr show dev "$device" scope global | grep -q ' inet ' && return 0
    done < <(nm -t -f DEVICE,TYPE,STATE device status)
    return 1
}

wifi_station_connected() {
    local uuid kind device mode
    ip -4 -o addr show dev "$iface" scope global | grep -q ' inet ' || return 1
    while IFS=: read -r uuid kind device; do
        [[ $device == "$iface" && ( $kind == wifi || $kind == 802-11-wireless ) ]] || continue
        mode=$(nm -g 802-11-wireless.mode connection show uuid "$uuid") || continue
        [[ -z $mode || $mode == infrastructure ]] && return 0
    done < <(nm -t -f UUID,TYPE,DEVICE connection show --active)
    return 1
}

saved_wifi_profile() {
    local uuid kind mode autoconnect
    while IFS=: read -r uuid kind; do
        [[ $kind == wifi || $kind == 802-11-wireless ]] || continue
        mode=$(nm -g 802-11-wireless.mode connection show uuid "$uuid") || continue
        [[ -z $mode || $mode == infrastructure ]] || continue
        autoconnect=$(nm -g connection.autoconnect connection show uuid "$uuid") || continue
        [[ $autoconnect == yes ]] || continue
        printf '%s\n' "$uuid"
        return 0
    done < <(nm -t -f UUID,TYPE connection show)
    return 1
}

try_saved_wifi() {
    local uuid
    # NetworkManager handles normal autoconnect. Retry once before starting the portal.
    uuid=$(saved_wifi_profile) || return 1
    timeout 18 nmcli --wait 15 connection up uuid "$uuid" ifname "$iface" >/dev/null 2>&1 || true
    wifi_station_connected
}

cleanup_portal() {
    if [[ -n $portal_pid ]]; then
        kill -TERM "$portal_pid" 2>/dev/null || true
        for _ in {1..5}; do
            kill -0 "$portal_pid" 2>/dev/null || break
            sleep 1
        done
        kill -KILL "$portal_pid" 2>/dev/null || true
        wait "$portal_pid" 2>/dev/null || true
        portal_pid=
        local uuid kind device mode name
        while IFS=: read -r uuid kind device; do
            [[ $device == "$iface" && ( $kind == wifi || $kind == 802-11-wireless ) ]] || continue
            mode=$(nm -g 802-11-wireless.mode connection show uuid "$uuid") || continue
            name=$(nm -g 802-11-wireless.ssid connection show uuid "$uuid") || continue
            [[ $mode == ap && $name == "$ssid" ]] && nm --wait 5 connection down uuid "$uuid" >/dev/null || true
        done < <(nm -t -f UUID,TYPE,DEVICE connection show --active)
    fi
    if [[ $apache_paused == true ]]; then
        systemctl start apache2.service || true
        apache_paused=false
    fi
}
trap cleanup_portal EXIT
trap 'exit 0' INT TERM

[[ -x $portal && -r $ui/index.html ]] || exit 1

while true; do
    if wired_connected; then
        offline_since=0
        log_state 'Ethernet connected; setup AP is off.'
    elif wifi_station_connected; then
        offline_since=0
        log_state 'Wi-Fi connected; setup AP is off.'
    elif ! nm -t -f DEVICE,TYPE device status | grep -Fxq "$iface:wifi"; then
        offline_since=0
        log_state "Waiting for Wi-Fi interface $iface."
    else
        if (( offline_since == 0 )); then offline_since=$SECONDS; fi
        log_state 'Waiting for a saved Wi-Fi connection before starting setup AP.'
        if (( SECONDS - offline_since >= 45 )); then
            if try_saved_wifi || wired_connected; then
                offline_since=0
                continue
            fi
            if systemctl is-active --quiet apache2.service; then
                if ! systemctl stop apache2.service; then sleep 10; continue; fi
                apache_paused=true
            fi
            log_state "Starting $ssid; open http://192.168.4.1 to configure Wi-Fi."
            "$portal" -i "$iface" -u "$ui" -s "$ssid" \
                -g 192.168.4.1 -d 192.168.4.2,192.168.4.20 &
            portal_pid=$!
            portal_since=$SECONDS
            while kill -0 "$portal_pid" 2>/dev/null; do
                if wired_connected || wifi_station_connected; then break; fi
                if (( SECONDS - portal_since >= 180 )) &&
                    ! ip neigh show dev "$iface" | grep -q 'lladdr' &&
                    saved_wifi_profile >/dev/null; then
                    break
                fi
                sleep 5
            done
            cleanup_portal
            offline_since=0
        fi
    fi
    sleep 5
done
