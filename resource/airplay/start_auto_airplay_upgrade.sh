#!/bin/bash
#
# VBot AirPlay - Automatic Shairport Sync and NQPTP Upgrade
# Author: Vũ Tuyển
#

set -euo pipefail

REPO="https://github.com/marion001/shairport-sync"
NQPTP_REPO="https://github.com/mikebrady/nqptp.git"
mode=${1:---upgrade}
case "$mode" in
    --upgrade|--check|--deps-only|--reboot) ;;
    *) echo "Dùng: $0 [--check | --deps-only | --upgrade | --reboot]" >&2; exit 2 ;;
esac

echo "[1/13] Kiểm tra thư viện build Shairport Sync và NQPTP..."
source "$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)/airplay_dependencies.sh" || exit 1
airplay_dependencies build "$mode"
if [[ $mode == --check || $mode == --deps-only ]]; then exit 0; fi

WORKDIR="$(mktemp -d /tmp/shairport-sync.XXXXXX)"
installing=0
restore_shairport=0
restore_nqptp=0
cleanup() {
    local rc=$?
    trap - EXIT
    if (( rc && installing )); then
        echo "Cài đặt chưa hoàn tất. Thử bật lại dịch vụ đang chạy trước đó." >&2
        sudo systemctl daemon-reload || :
        if (( restore_nqptp )); then sudo systemctl start nqptp || :; fi
        if (( restore_shairport )); then sudo systemctl start shairport-sync || :; fi
    fi
    cd / || :
    if [[ $WORKDIR == /tmp/shairport-sync.?????? ]]; then
        rm -rf -- "$WORKDIR" || echo "Không dọn được $WORKDIR" >&2
    fi
    exit "$rc"
}
trap cleanup EXIT
trap 'exit 130' INT
trap 'exit 143' TERM
jobs=$(nproc)
if (( jobs > 2 )); then jobs=2; fi

echo "[2/13] Clone source mới: $REPO"
git clone "$REPO" "$WORKDIR"

cd "$WORKDIR"

echo
echo "[3/13] Chuẩn bị source..."
chmod +x verify-gitversion

if command -v dos2unix >/dev/null 2>&1; then
    dos2unix verify-gitversion >/dev/null 2>&1 || true
fi

echo
echo "[4/13] Dọn dẹp build cũ..."
make clean >/dev/null 2>&1 || true

echo
echo "[5/13] Chạy autoreconf..."
autoreconf -fi

echo
echo "[6/13] Configure..."

./configure \
    --with-mqtt-client \
    --sysconfdir=/etc \
    --with-alsa \
    --with-soxr \
    --with-avahi \
    --with-dbus-interface \
    --with-ssl=openssl \
    --with-systemd-startup \
    --with-airplay-2

echo
echo "[7/13] Build..."
make -j"$jobs"

echo
echo "[8/13] Clone và build NQPTP mới nhất..."
git clone --depth 1 "$NQPTP_REPO" "$WORKDIR/nqptp"
cd "$WORKDIR/nqptp"
autoreconf -fi
./configure --with-systemd-startup
make -j"$jobs"

echo
echo "[9/13] Cài đặt và khởi động lại NQPTP..."
# Không ngắt âm thanh trước khi cả hai bản build đã hoàn tất.
sudo -v
if systemctl is-active --quiet shairport-sync; then restore_shairport=1; fi
if systemctl is-active --quiet nqptp; then restore_nqptp=1; fi
installing=1
sudo systemctl stop shairport-sync
if (( restore_nqptp )); then sudo systemctl stop nqptp; fi
sudo make install
# Giữ nguyên user, tham số khởi động và file cấu hình riêng của VBot.
if systemctl show nqptp -p ExecStart --value | grep -F 'path=/opt/vbot-tx3-media/bin/nqptp ' >/dev/null; then
    sudo install -m755 /usr/local/bin/nqptp /opt/vbot-tx3-media/bin/nqptp
fi
sudo systemctl daemon-reload
sudo systemctl enable nqptp
sudo systemctl restart nqptp
# Cho NQPTP thời gian khởi tạo shared memory trước khi chạy Shairport Sync.
sleep 3
sudo systemctl is-active --quiet nqptp
/usr/local/bin/nqptp -V
cd "$WORKDIR"

echo
echo "[10/13] Install..."
sudo make install

echo
echo "[11/13] Reload systemd..."
start=$(systemctl show shairport-sync -p ExecStart --value)
if [[ "$start" == *"path=/opt/vbot-tx3-media/bin/shairport-sync "* ]]; then
    sudo install -m755 /usr/local/bin/shairport-sync /opt/vbot-tx3-media/bin/shairport-sync
elif [[ "$start" == *"path=/usr/bin/shairport-sync "* && "$start" == *" -c /etc/vbot-armbian/shairport-sync.conf "* ]]; then
    sudo install -d /etc/systemd/system/shairport-sync.service.d
    printf '%s\n' '[Service]' 'ExecStart=' 'ExecStart=/usr/local/bin/shairport-sync -c /etc/vbot-armbian/shairport-sync.conf' |
        sudo tee /etc/systemd/system/shairport-sync.service.d/95-vbot-upgrade.conf >/dev/null
fi
sudo systemctl daemon-reload

echo
echo "[12/13] Khởi động lại Shairport Sync..."
sudo systemctl restart shairport-sync

echo
echo "[13/13] Kiểm tra trạng thái..."
sleep 3
sudo systemctl is-active --quiet nqptp
sudo systemctl is-active --quiet shairport-sync
sudo systemctl --no-pager --full status nqptp shairport-sync

echo
echo "============================================================"
echo "Phiên bản hiện tại:"
echo "============================================================"

for unit in nqptp shairport-sync; do
    pid=$(systemctl show "$unit" -p MainPID --value)
    [[ "$pid" =~ ^[1-9][0-9]*$ ]] || exit 1
    if ! sudo cmp -s "/proc/$pid/exe" "/usr/local/bin/$unit"; then
        echo "$unit đang chạy bản khác. Kiểm tra systemctl cat $unit." >&2
        exit 1
    fi
done
/usr/local/bin/shairport-sync -V
installing=0

echo
echo "============================================================"
echo "NÂNG CẤP NQPTP VÀ SHAIRPORT SYNC THÀNH CÔNG"
echo "============================================================"

if [[ $mode == --reboot ]]; then
    echo "Khởi động lại hệ thống theo yêu cầu..."
    sudo reboot
fi
