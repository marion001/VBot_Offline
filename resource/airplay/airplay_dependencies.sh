#!/bin/bash
# Shared by preflight, initial installation and upgrade. No work when sourced.
airplay_missing() {
    local pkg status
    local -A installed=()
    missing=()
    while IFS='|' read -r pkg status; do
        case "$status" in
            'install ok installed'|'hold ok installed') installed["$pkg"]=1 ;;
        esac
    done < <(dpkg-query -W -f='${Package}|${Status}\n' "$@" 2>/dev/null)
    for pkg in "$@"; do
        if [[ ${installed[$pkg]:-0} != 1 ]]; then missing+=("$pkg"); fi
    done
}

airplay_dependencies() {
    local profile=$1 mode=$2 tool
    local PATH="$PATH:/usr/sbin:/sbin"
    local -a missing deps tools
    deps=(build-essential git autoconf automake libtool pkg-config xxd
          libpopt-dev libconfig-dev libasound2-dev libsoxr-dev libavahi-client-dev
          libssl-dev libplist-dev libplist-utils libsodium-dev libgcrypt20-dev
          libavutil-dev libavcodec-dev libavformat-dev libswresample-dev
          uuid-dev libglib2.0-dev libmosquitto-dev)
    tools=(git autoreconf gcc g++ make pkg-config plistutil xxd gdbus-codegen)
    if [[ $profile == full ]]; then
        deps+=(jq alsa-utils avahi-daemon mosquitto mosquitto-clients zram-tools
              python3 python3-gi iproute2 iputils-ping iw)
        tools+=(jq aplay amixer python3 ip ping iw mosquitto_pub mosquitto_sub)
        if ! python3 -B -c 'import pydbus' >/dev/null 2>&1; then
            deps+=(python3-pydbus)
        fi
    fi
    if ! pkg-config --exists systemd 2>/dev/null && apt-cache show systemd-dev 2>/dev/null | grep '^Package: systemd-dev$' >/dev/null; then
        deps+=(systemd-dev)
    fi
    airplay_missing "${deps[@]}"
    if (( ${#missing[@]} )); then
        echo "AirPlay còn thiếu: ${missing[*]}"
        if [[ $mode == --check ]]; then return 1; fi
        sudo apt-get -o Acquire::Retries=3 update || return 1
        sudo apt-get -o Acquire::Retries=3 install -y --no-install-recommends --no-remove "${missing[@]}" || return 1
        airplay_missing "${deps[@]}"
        if (( ${#missing[@]} )); then
            echo "Cài chưa thành công: ${missing[*]}" >&2
            return 1
        fi
    fi
    for tool in "${tools[@]}"; do
        if ! command -v "$tool" >/dev/null; then
            echo "Không tìm thấy $tool. Kiểm tra PATH và gói cung cấp công cụ." >&2
            return 1
        fi
    done
    if [[ $profile == full ]] && ! python3 -B -c 'import pydbus' >/dev/null 2>&1; then
        echo "Python hiện tại không nạp được pydbus. Kiểm tra python3-pydbus và python3-gi." >&2
        return 1
    fi
    pkg-config --print-errors --exists popt soxr alsa avahi-client openssl gio-unix-2.0 libplist-2.0 libsodium libavcodec libavformat libavutil libswresample uuid systemd || return 1
    echo "Đủ phụ thuộc AirPlay ($profile), popt $(pkg-config --modversion popt)."
}
