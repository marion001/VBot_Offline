#!/usr/bin/env bash
# Cài đặt balena wifi-connect đa kiến trúc (armhf / aarch64) cho cả Bullseye 32-bit và Bookworm 64-bit.
set -euo pipefail

WIFI_CONNECT_VERSION="${WIFI_CONNECT_VERSION:-latest}"
ARCH="$(uname -m)"

case "$ARCH" in
    aarch64|arm64)
        ASSET_ARCH="aarch64-unknown-linux-gnu"
        ;;
    armv7l|armv6l)
        ASSET_ARCH="armv7-unknown-linux-gnueabihf"
        ;;
    x86_64|amd64)
        ASSET_ARCH="x86_64-unknown-linux-gnu"
        ;;
    *)
        echo "[wifi-connect] Kiến trúc không được hỗ trợ: $ARCH" >&2
        exit 1
        ;;
esac

echo "[wifi-connect] Kiến trúc phát hiện: $ARCH -> $ASSET_ARCH (${WIFI_CONNECT_VERSION})"

TMP_DIR="$(mktemp -d)"
trap 'rm -rf "$TMP_DIR"' EXIT

TARBALL="wifi-connect-${ASSET_ARCH}.tar.gz"
if [ "$WIFI_CONNECT_VERSION" = "latest" ]; then
    DOWNLOAD_URL="https://github.com/balena-os/wifi-connect/releases/latest/download/${TARBALL}"
else
    DOWNLOAD_URL="https://github.com/balena-os/wifi-connect/releases/download/${WIFI_CONNECT_VERSION}/${TARBALL}"
fi

echo "[wifi-connect] Đang tải: $DOWNLOAD_URL"
curl -fSL "$DOWNLOAD_URL" -o "${TMP_DIR}/${TARBALL}"

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
UI_DIR="/usr/local/share/wifi-connect/ui"
sudo mkdir -p "$UI_DIR" /usr/local/sbin
tar -xzf "${TMP_DIR}/${TARBALL}" -C "$TMP_DIR"

if [ -f "${TMP_DIR}/wifi-connect" ]; then
    sudo install -m 0755 "${TMP_DIR}/wifi-connect" /usr/local/sbin/wifi-connect
else
    BIN_FOUND="$(find "$TMP_DIR" -maxdepth 3 -type f -name wifi-connect | head -n 1 || true)"
    [ -n "$BIN_FOUND" ] || { echo "[wifi-connect] Không tìm thấy binary wifi-connect trong tarball!" >&2; exit 1; }
    sudo install -m 0755 "$BIN_FOUND" /usr/local/sbin/wifi-connect
fi

if [ -d "${SCRIPT_DIR}/ui" ] && [ -f "${SCRIPT_DIR}/ui/index.html" ]; then
    echo "[wifi-connect] Cài đặt giao diện VBot tùy chỉnh từ ${SCRIPT_DIR}/ui..."
    sudo rm -rf "${UI_DIR:?}"/*
    sudo cp -a "${SCRIPT_DIR}/ui/." "$UI_DIR/"
elif [ -d "${TMP_DIR}/ui" ]; then
    sudo rm -rf "${UI_DIR:?}"/*
    sudo cp -a "${TMP_DIR}/ui/." "$UI_DIR/"
fi

echo "[wifi-connect] Đã cài đặt thành công:"
/usr/local/sbin/wifi-connect --version || true
