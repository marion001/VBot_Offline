#!/usr/bin/env bash
set -euo pipefail
cd -- "$(dirname -- "$0")"
case "$1" in
    generic) script=install_vbot_armbian_generic.sh ;;
    tx3mini) script=INSTALL_VBot_Armbian_TX3Mini.sh ;;
    n5) script=install_vbot_armbian_bookworm_aarch64.sh ;;
    *) exit 2 ;;
esac
(( EUID == 0 )) || exit 1
mode=$2
shift 2
exec 9>/run/vbot-maintenance.lock
flock -n 9 || exit 1
install -d -m755 /var/log/vbot-install
report=$(mktemp /var/log/vbot-install/check.XXXXXXXX)
trap 'rc=$?; printf "exit=%s\n" "$rc" >> "$report"; echo "Báo cáo: $report"' EXIT
date -Is > "$report"
printf '%s %s\n' "$script" "$mode" >> "$report"
case "$mode" in
    --install) bash "$script" --install "$@" ;;
    --repair) [[ $script != *bookworm* ]] || exit 2
              bash install_vbot_armbian_generic.sh --repair-deps "$@" ;;
    --verify) ;;
    *) exit 2 ;;
esac
for unit in apache2 bluetooth mosquitto shairport-sync; do
    printf '%s ' "$unit"
    systemctl is-active "$unit" || true
done | tee -a "$report"
df -h / /boot | tee -a "$report"
runuser -u pi -- env XDG_RUNTIME_DIR="/run/user/$(id -u pi)" bash "$script" --verify 2>&1 | tee -a "$report"
