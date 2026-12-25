#!/usr/bin/env bash
# ==============================================================================
# VBot Assistant — Bộ Cài Đặt Chuẩn 1 Lệnh Cho Raspberry Pi OS Lite 64-bit
# (Debian 12 Bookworm, aarch64 — chạy từ Pi Zero 2 W -> Pi 3 -> Pi 4 -> Pi 5)
#
# Nguyên tắc thiết kế:
#   - KHÔNG dùng Python venv: chạy trực tiếp trên /usr/bin/python3 (Python 3.11)
#     với cờ --break-system-packages (PEP 668) cho các gói cài qua pip.
#   - Tối ưu RAM cho Pi Zero 2 W 512MB (zram 512MB LZ4 + gpu_mem=16 trên Pi 0-4).
#   - Hỗ trợ Pi 5 (GPIO RP1 qua python3-rpi-lgpio, /boot/firmware/config.txt,
#     WS2812 bắt buộc qua SPI GPIO10).
#   - Giữ Apache2 + PHP 8.2 + systemd user service VBot_Offline.service chuẩn.
#
# Cách chạy:
#   sudo bash /home/pi/VBot_Offline/resource/tools/install_vbot_arm64_bookworm.sh
# ==============================================================================
set -euo pipefail

if [ "$(id -u)" -ne 0 ]; then
    echo "[ERROR] Vui lòng chạy script này với quyền sudo!" >&2
    exit 1
fi

ARCH="$(uname -m)"
if [ "$ARCH" != "aarch64" ] && [ "$ARCH" != "arm64" ]; then
    echo "[ERROR] Script này dành cho hệ điều hành 64-bit (aarch64). Phát hiện: $ARCH" >&2
    exit 1
fi

VBOT_USER="${VBOT_USER:-${SUDO_USER:-pi}}"
if ! id "$VBOT_USER" >/dev/null 2>&1; then
    VBOT_USER="pi"
fi
VBOT_UID="$(id -u "$VBOT_USER")"
VBOT_GID="$(id -g "$VBOT_USER")"
VBOT_ROOT="${VBOT_ROOT:-/home/${VBOT_USER}/VBot_Offline}"

check_vbot_modules() {
    local diag="$VBOT_ROOT/resource/tools/system_diagnostics.py"
    if [[ -f "$diag" ]] && grep -q -- '--check-modules' "$diag"; then
        runuser -u "$VBOT_USER" -- /usr/bin/python3 -I -S "$diag" --check-modules
    elif [[ -e "$VBOT_ROOT/resource/tools/diagnostic_modules.txt" ]]; then
        echo "Missing compatible module checker: $diag" >&2
        return 1
    else
        echo "WARNING: legacy package without module inventory. Full ABI check unavailable." >&2
    fi
}
check_vbot_modules

BOOT_CONFIG="/boot/firmware/config.txt"
[ -f "$BOOT_CONFIG" ] || BOOT_CONFIG="/boot/config.txt"

PI_MODEL="$(tr -d '\0' < /proc/device-tree/model 2>/dev/null || echo 'Raspberry Pi')"
IS_PI5=0
if echo "$PI_MODEL" | grep -qi "Raspberry Pi 5"; then
    IS_PI5=1
fi

echo "======================================================================"
echo "  VBot Assistant — Cài đặt OS 64-bit Bookworm (aarch64, No-Venv)"
echo "======================================================================"
echo "Model      : ${PI_MODEL} (IS_PI5=${IS_PI5})"
echo "User       : ${VBOT_USER} (uid=${VBOT_UID})"
echo "VBot Root  : ${VBOT_ROOT}"
echo "Boot config: ${BOOT_CONFIG}"
echo "Python     : $(python3 --version 2>/dev/null || echo 'chưa cài')"
echo "======================================================================"

echo "[1/7] Cập nhật APT và cài đặt các gói hệ thống (Apache2, PHP 8.2, Audio, BT, GPIO)..."
export DEBIAN_FRONTEND=noninteractive
apt-get update
apt-get install -y --no-install-recommends \
    ca-certificates curl wget git unzip zip tar dos2unix jq file lsof \
    build-essential pkg-config cmake \
    apache2 libapache2-mod-php8.2 \
    php8.2 php8.2-cli php8.2-curl php8.2-zip php8.2-mbstring php8.2-xml php8.2-gd php8.2-ssh2 \
    vlc ffmpeg mpg123 alsa-utils libasound2-dev portaudio19-dev \
    libopus0 libmpg123-0 libffi-dev libssl-dev \
    bluez bluez-tools bluez-alsa-utils \
    network-manager iw wireless-tools avahi-daemon lirc zram-tools \
    python3 python3-pip python3-dev python3-setuptools python3-wheel \
    python3-numpy python3-pil python3-cryptography python3-psutil \
    python3-pyaudio python3-pydbus python3-dbus python3-gi python3-requests \
    python3-bs4 python3-spidev python3-rpi-lgpio python3-flask \
    python3-flask-cors python3-aiohttp

echo "[2/7] Cấu hình ZRAM (tối ưu cho Pi Zero 2 W 512MB RAM & các dòng Pi 64-bit)..."
cat > /etc/default/zramswap <<'EOF'
ALGO=lz4
PERCENT=100
SIZE=512
PRIORITY=100
EOF
systemctl enable --now zramswap.service || true

echo "[3/7] Cấu hình ${BOOT_CONFIG} (SPI GPIO10 + khóa core_freq chống loạn LED WS2812, I2C, gpu_mem cho Pi 0-4)..."
if [ -f "$BOOT_CONFIG" ]; then
    if ! grep -qE '^\s*dtparam=spi=on' "$BOOT_CONFIG"; then
        echo "dtparam=spi=on" >> "$BOOT_CONFIG"
        echo "  + Đã bật dtparam=spi=on"
    fi
    if ! grep -qE '^\s*dtparam=i2c_arm=on' "$BOOT_CONFIG"; then
        echo "dtparam=i2c_arm=on" >> "$BOOT_CONFIG"
        echo "  + Đã bật dtparam=i2c_arm=on"
    fi
    if [ "$IS_PI5" -eq 0 ]; then
        if ! grep -qE '^\s*gpu_mem=' "$BOOT_CONFIG"; then
            echo "gpu_mem=16" >> "$BOOT_CONFIG"
            echo "  + Đã thêm gpu_mem=16 (giải phóng RAM cho Pi 0-4)"
        fi
        # Khóa GPU core_freq=500 cố định để xung SPI0 (GPIO10) không bị hạ xung khi idle -> chống lỗi WS2812 sáng trắng/xanh khi tắt LED
        if ! grep -qE '^\s*core_freq=' "$BOOT_CONFIG"; then
            echo "core_freq=500" >> "$BOOT_CONFIG"
        fi
        if ! grep -qE '^\s*core_freq_min=' "$BOOT_CONFIG"; then
            echo "core_freq_min=500" >> "$BOOT_CONFIG"
        fi
        echo "  + Đã khóa core_freq=500 / core_freq_min=500 ổn định xung SPI LED WS2812"
    fi
fi
BOOT_CMDLINE="/boot/firmware/cmdline.txt"
[ -f "$BOOT_CMDLINE" ] || BOOT_CMDLINE="/boot/cmdline.txt"
if [ -f "$BOOT_CMDLINE" ] && ! grep -q 'spidev.bufsiz=' "$BOOT_CMDLINE"; then
    sed -i 's|$| spidev.bufsiz=32768|' "$BOOT_CMDLINE"
    echo "  + Đã thêm spidev.bufsiz=32768 vào ${BOOT_CMDLINE}"
fi

# Nạp snd-aloop (Loopback cho WebRTC AEC3 / Multiroom)
if [ -f "${VBOT_ROOT}/resource/vbot-loopback.conf" ]; then
    install -m 0644 "${VBOT_ROOT}/resource/vbot-loopback.conf" /etc/modules-load.d/vbot-loopback.conf
    modprobe snd-aloop || true
fi

echo "[4/7] Cài đặt thư viện Python trực tiếp vào hệ thống (/usr/bin/python3, --break-system-packages)..."
PIP_FLAGS=()
if python3 -c "import sysconfig, pathlib; p = pathlib.Path(sysconfig.get_path('stdlib')) / 'EXTERNALLY-MANAGED'; raise SystemExit(0 if p.exists() else 1)" 2>/dev/null; then
    PIP_FLAGS+=(--break-system-packages)
fi

REQ_FILE="${VBOT_ROOT}/resource/requirements_arm64.txt"
if [ -f "$REQ_FILE" ]; then
    PIP_CONFIG_FILE=/dev/null python3 -m pip install "${PIP_FLAGS[@]}" --index-url https://pypi.org/simple --retries 5 --timeout 60 --upgrade --prefer-binary -r "$REQ_FILE"
else
    echo "[WARN] Không tìm thấy ${REQ_FILE}, bỏ qua cài pip requirements."
fi

# Cài pytubefix==11.4.0 với --no-deps để tránh kéo nodejs-wheel-binaries và đụng aiohttp
PIP_CONFIG_FILE=/dev/null python3 -m pip install "${PIP_FLAGS[@]}" --index-url https://pypi.org/simple --retries 5 --timeout 60 --upgrade --no-deps "pytubefix==11.4.0" || true

echo "[5/7] Cấu hình Apache2 + PHP 8.2 trỏ về ${VBOT_ROOT}/html..."
# Debian 12 Bookworm mặc định /home/<user> là 0700 -> cần +x (0755) để www-data đi qua vào html/
chmod 0755 "/home/${VBOT_USER}" 2>/dev/null || true
chmod 0755 "${VBOT_ROOT}" 2>/dev/null || true
a2enmod rewrite proxy proxy_http headers >/dev/null 2>&1 || true
cat > /etc/apache2/sites-available/000-default.conf <<EOF
<VirtualHost *:80>
    DocumentRoot ${VBOT_ROOT}/html
    <Directory ${VBOT_ROOT}/html>
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    ProxyPreserveHost On
    ProxyPass /vbot_api_external/ http://127.0.0.1:5002/ flushpackets=on
    ProxyPassReverse /vbot_api_external/ http://127.0.0.1:5002/
    ErrorLog \${APACHE_LOG_DIR}/error.log
    CustomLog \${APACHE_LOG_DIR}/access.log combined
</VirtualHost>
EOF
if [ -f /etc/php/8.2/apache2/php.ini ]; then
    sed -i -E 's|^upload_max_filesize\s*=.*|upload_max_filesize = 512M|' /etc/php/8.2/apache2/php.ini
    sed -i -E 's|^post_max_size\s*=.*|post_max_size = 512M|' /etc/php/8.2/apache2/php.ini
    sed -i -E 's|^max_execution_time\s*=.*|max_execution_time = 300|' /etc/php/8.2/apache2/php.ini
    sed -i -E 's|^memory_limit\s*=.*|memory_limit = 256M|' /etc/php/8.2/apache2/php.ini
fi
apache2ctl configtest && systemctl enable --now apache2 && systemctl restart apache2

echo "[6/7] Cài đặt wifi-connect (aarch64), Node.js v22, Bluetooth A2DP/BLE, log2ram..."
if [ -x "${VBOT_ROOT}/resource/wifi_manager/install-wifi-connect.sh" ] || [ -f "${VBOT_ROOT}/resource/wifi_manager/install-wifi-connect.sh" ]; then
    bash "${VBOT_ROOT}/resource/wifi_manager/install-wifi-connect.sh" || echo "[WARN] Không cài được wifi-connect (có thể cài lại sau)."
fi

if ! command -v node >/dev/null 2>&1; then
    NODE_VER="v22.22.3"
    NODE_TAR="node-${NODE_VER}-linux-arm64.tar.xz"
    TMP_NODE="$(mktemp -d)"
    if curl -fSL "https://nodejs.org/dist/${NODE_VER}/${NODE_TAR}" -o "${TMP_NODE}/${NODE_TAR}"; then
        rm -rf /usr/local/lib/node_modules/npm /usr/local/lib/node_modules/corepack
        tar -xJf "${TMP_NODE}/${NODE_TAR}" -C /usr/local --strip-components=1
        echo "  + Đã cài Node.js $(/usr/local/bin/node --version)"
    else
        echo "[WARN] Không tải được Node.js ${NODE_VER}, bỏ qua."
    fi
    rm -rf "$TMP_NODE"
fi

# Cấu hình Bluetooth (BlueALSA + A2DP Source + Coex fix + BTwifiSet + PAN policy)
if [ -f /etc/bluetooth/main.conf ]; then
    sed -i -E '/^\s*#?\s*Class\s*=/c\Class = 0x200414' /etc/bluetooth/main.conf
    sed -i -E '/^\s*#?\s*DiscoverableTimeout\s*=/c\DiscoverableTimeout = 0' /etc/bluetooth/main.conf
    sed -i -E '/^\s*#?\s*PairableTimeout\s*=/c\PairableTimeout = 0' /etc/bluetooth/main.conf
    sed -i -E '/^\s*#?\s*FastConnectable\s*=/c\FastConnectable = true' /etc/bluetooth/main.conf
    sed -i -E '/^\s*#?\s*AutoEnable\s*=/c\AutoEnable = true' /etc/bluetooth/main.conf
    sed -i -E '/^\s*#?\s*ReverseServiceDiscovery\s*=/c\ReverseServiceDiscovery = false' /etc/bluetooth/main.conf
fi
if [ -f /lib/systemd/system/bluetooth.service ]; then
    cp /lib/systemd/system/bluetooth.service /etc/systemd/system/bluetooth.service
    if ! grep -q -- '--experimental' /etc/systemd/system/bluetooth.service; then
        sed -i 's|^ExecStart=.*bluetoothd\b|& --experimental -P battery|' /etc/systemd/system/bluetooth.service
    fi
fi
if [ -f "${VBOT_ROOT}/resource/bluetooth/bluetooth_agent.py" ]; then
    cp "${VBOT_ROOT}/resource/bluetooth/bluetooth_agent.py" /usr/local/bin/bluetooth_agent.py
    chmod +x /usr/local/bin/bluetooth_agent.py
    sed "s|/home/pi/VBot_Offline|${VBOT_ROOT}|g" "${VBOT_ROOT}/resource/bluetooth/vbot-bluetooth-agent.service" > /etc/systemd/system/vbot-bluetooth-agent.service
fi
if [ -f "${VBOT_ROOT}/resource/set_wifi_via_ble/btwifiset.py" ]; then
    mkdir -p /usr/local/btwifiset
    cp "${VBOT_ROOT}/resource/set_wifi_via_ble/btwifiset.py" /usr/local/btwifiset/btwifiset.py
    cp "${VBOT_ROOT}/resource/set_wifi_via_ble/btpassword.py" /usr/local/btwifiset/btpassword.py
    cp "${VBOT_ROOT}/resource/set_wifi_via_ble/passwordREADME.txt" /usr/local/btwifiset/passwordREADME.txt 2>/dev/null || true
    chmod +x /usr/local/btwifiset/btwifiset.py /usr/local/btwifiset/btpassword.py
    cat > /etc/systemd/system/btwifiset.service <<'EOF'
[Unit]
Description=btwifiset Wi-Fi Configuration over Bluetooth
Wants=bluetooth.service
After=dbus.service hciuart.service bluetooth.service
StartLimitIntervalSec=120
StartLimitBurst=4

[Service]
Type=simple
ExecStart=/usr/bin/python3 /usr/local/btwifiset/btwifiset.py --syslog
Restart=on-failure
RestartSec=5

[Install]
WantedBy=multi-user.target
EOF
fi
cat > /etc/systemd/system/vbot-pan-policy.service <<EOF
[Unit]
Description=VBot Wi-Fi priority and Bluetooth PAN policy
After=NetworkManager.service bluetooth.service
ConditionPathExists=/var/lib/vbot-pan/installed.json

[Service]
Type=oneshot
LogLevelMax=warning
ExecStart=/usr/bin/python3 "${VBOT_ROOT}/resource/bluetooth/pan_manager.py" reconcile
TimeoutStartSec=60
EOF
cat > /etc/systemd/system/vbot-pan-policy.timer <<'EOF'
[Unit]
Description=Check VBot Bluetooth PAN policy

[Timer]
OnBootSec=15
OnUnitInactiveSec=30
AccuracySec=5
Unit=vbot-pan-policy.service

[Install]
WantedBy=timers.target
EOF
systemctl daemon-reload
systemctl enable --now bluealsa.service vbot-bluetooth-agent.service btwifiset.service vbot-pan-policy.timer || true
python3 "${VBOT_ROOT}/resource/bluetooth/source_manager.py" install || true
python3 "${VBOT_ROOT}/resource/bluetooth/fix_wifi_bluetooth.py" --apply || true

# Cài đặt log2ram (giảm ghi thẻ nhớ 24/7)
if ! systemctl list-unit-files log2ram.service 2>/dev/null | grep -q log2ram.service; then
    TMP_L2R="$(mktemp -d)"
    if git clone --depth 1 https://github.com/azlux/log2ram.git "${TMP_L2R}/log2ram"; then
        (cd "${TMP_L2R}/log2ram" && ./install.sh) || true
    fi
    rm -rf "$TMP_L2R"
fi
if [ -f /etc/log2ram.conf ]; then
    sed -i -E 's|^SIZE=.*|SIZE=32M|' /etc/log2ram.conf
    sed -i -E 's|^USE_RSYNC=.*|USE_RSYNC=false|' /etc/log2ram.conf
    sed -i -E 's|^ZL2R=.*|ZL2R=false|' /etc/log2ram.conf
    sed -i -E 's|^COMP_ALG=.*|COMP_ALG=lz4|' /etc/log2ram.conf
    sed -i -E 's|^LOG_DISK_SIZE=.*|LOG_DISK_SIZE=80M|' /etc/log2ram.conf
fi

echo "[7/7] Đồng bộ đường dẫn động (non-/home/pi), systemd user service & quyền truy cập..."
VBOT_BASE="$(dirname "$VBOT_ROOT")"
if [ -f "${VBOT_ROOT}/Config.json" ] && [ "$VBOT_ROOT" != "/home/pi/VBot_Offline" ]; then
    python3 - "${VBOT_ROOT}/Config.json" "$VBOT_ROOT" "$VBOT_BASE" <<'PY'
import json, pathlib, sys
cfg_p, vbot_root, vbot_base = pathlib.Path(sys.argv[1]), sys.argv[2], sys.argv[3]
data = json.loads(cfg_p.read_text(encoding="utf-8-sig"))
changed = False
def rewrite(obj):
    global changed
    if isinstance(obj, dict):
        for k, v in obj.items():
            if isinstance(v, str):
                nv = v.replace("/home/pi/VBot_Offline", vbot_root).replace("/home/pi/VBot_AEC3", vbot_base + "/VBot_AEC3").replace("/home/pi/VBot_Node", vbot_base + "/VBot_Node")
                if nv != v:
                    obj[k] = nv
                    changed = True
            else:
                rewrite(v)
    elif isinstance(obj, list):
        for item in obj:
            rewrite(item)
rewrite(data)
if changed:
    cfg_p.write_text(json.dumps(data, ensure_ascii=False, indent=4) + "\n", encoding="utf-8")
    print(f"  + Đã tự động cập nhật đường dẫn Config.json sang {vbot_root} / {vbot_base}")
PY
fi

hub_installer="$VBOT_ROOT/resource/vbot_one_hub/install_hub.sh"
if [[ -f "$hub_installer" ]] && grep -q -- '--auto)' "$hub_installer"; then
    bash "$hub_installer" "$VBOT_USER" --auto
fi
loginctl enable-linger "$VBOT_USER" || true
USER_SYSTEMD_DIR="/home/${VBOT_USER}/.config/systemd/user"
mkdir -p "${USER_SYSTEMD_DIR}/default.target.wants"
if [ -f "${VBOT_ROOT}/resource/VBot_Offline.service" ]; then
    sed "s|/home/pi/VBot_Offline|${VBOT_ROOT}|g" "${VBOT_ROOT}/resource/VBot_Offline.service" > "${USER_SYSTEMD_DIR}/VBot_Offline.service"
    chmod 0644 "${USER_SYSTEMD_DIR}/VBot_Offline.service"
    ln -sfn "${USER_SYSTEMD_DIR}/VBot_Offline.service" "${USER_SYSTEMD_DIR}/default.target.wants/VBot_Offline.service"
fi
chown -R "${VBOT_UID}:${VBOT_GID}" "/home/${VBOT_USER}/.config/systemd"
usermod -aG audio,gpio,spi,i2c,bluetooth,dialout "$VBOT_USER" 2>/dev/null || true

if [ -f "${VBOT_ROOT}/Sync_System_Services.py" ]; then
    python3 "${VBOT_ROOT}/Sync_System_Services.py" --root "$VBOT_ROOT" --apply --install || true
fi

echo "======================================================================"
echo "  HOÀN TẤT CÀI ĐẶT VBOT 64-BIT BOOKWORM!"
echo "  - Python : $(python3 --version) (chạy trực tiếp, không dùng venv)"
echo "  - PHP    : $(php -v | head -n 1)"
echo "  - Arch   : $(uname -m)"
echo "  Vui lòng chạy 'sudo reboot' để áp dụng cấu hình SPI/ZRAM/Audio."
echo "======================================================================"
