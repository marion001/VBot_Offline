#!/bin/bash
# Auto install pytubefix + Node.js system binary + nodejs_wheel shim
# Không cài/upgrade aiohttp.
#
# Usage:
#   dos2unix Install_Pytubefix_10_11_0_Node.sh
#   chmod +x Install_Pytubefix_10_11_0_Node.sh
#   ./Install_Pytubefix_10_11_0_Node.sh
#
# Tùy chọn nâng cao (mặc định tự bỏ qua nếu đã đúng/đủ phiên bản):
#   PYTUBEFIX_VERSION=11.4.0 NODE_VERSION=22.22.3 FORCE_NODE_REINSTALL=1 ./Install_Pytubefix_10_11_0_Node.sh

set -euo pipefail

PYTHON_BIN="${PYTHON_BIN:-python3}"
PYTUBEFIX_VERSION="${PYTUBEFIX_VERSION:-11.4.0}"
NODE_VERSION="${NODE_VERSION:-22.22.3}"
NODE_MAX_HTTP_HEADER_SIZE="${NODE_MAX_HTTP_HEADER_SIZE:-131072}"
FORCE_NODE_REINSTALL="${FORCE_NODE_REINSTALL:-0}"

log() {
    echo
    echo "============================================================"
    echo "$1"
    echo "============================================================"
}

die() {
    echo "ERROR: $*" >&2
    exit 1
}

[[ "$NODE_MAX_HTTP_HEADER_SIZE" =~ ^[1-9][0-9]{0,8}$ ]] || die "NODE_MAX_HTTP_HEADER_SIZE không hợp lệ"
command -v "$PYTHON_BIN" >/dev/null 2>&1 || die "Không tìm thấy $PYTHON_BIN"
command -v sudo >/dev/null 2>&1 || die "Không tìm thấy sudo"
command -v tar >/dev/null 2>&1 || die "Không tìm thấy tar"
command -v sha256sum >/dev/null 2>&1 || die "Không tìm thấy sha256sum"

ARCH="$(uname -m)"

case "$ARCH" in
    armv7l)
        NODE_ARCH="armv7l"
        EXPECTED_NODE_PROC_ARCH="arm"
        ;;
    aarch64|arm64)
        NODE_ARCH="arm64"
        EXPECTED_NODE_PROC_ARCH="arm64"
        ;;
    x86_64|amd64)
        NODE_ARCH="x64"
        EXPECTED_NODE_PROC_ARCH="x64"
        ;;
    *)
        die "Kiến trúc chưa hỗ trợ: $ARCH"
        ;;
esac

NODE_FILE="node-v${NODE_VERSION}-linux-${NODE_ARCH}.tar.xz"
NODE_DIR="node-v${NODE_VERSION}-linux-${NODE_ARCH}"
NODE_BASE_URL="https://nodejs.org/dist/v${NODE_VERSION}"
TMP_DIR="$(mktemp -d)"

cleanup() {
    rm -rf "$TMP_DIR"
}
trap cleanup EXIT

download_file() {
    local url="$1"
    local output="$2"

    if command -v curl >/dev/null 2>&1; then
        curl -fL --retry 3 --connect-timeout 20 "$url" -o "$output"
    elif command -v wget >/dev/null 2>&1; then
        wget -O "$output" "$url"
    else
        die "Cần curl hoặc wget để tải file"
    fi
}

# Kiểm tra kỹ Node.js hiện tại tại /usr/local/bin/node:
# - Tồn tại & có quyền thực thi
# - Chạy được thực tế (không lỗi thư viện động/sai kiến trúc)
# - process.arch khớp kiến trúc máy
# - Phiên bản >= NODE_VERSION (so sánh số học major.minor.patch)
check_existing_node() {
    NODE_SKIP_INSTALL=0
    NODE_CHECK_REASON=""

    if [ "$FORCE_NODE_REINSTALL" = "1" ]; then
        NODE_CHECK_REASON="FORCE_NODE_REINSTALL=1 (bắt buộc cài lại Node.js)"
        return 0
    fi

    if [ ! -f /usr/local/bin/node ]; then
        NODE_CHECK_REASON="Chưa có /usr/local/bin/node"
        return 0
    fi

    if [ ! -x /usr/local/bin/node ]; then
        NODE_CHECK_REASON="/usr/local/bin/node không có quyền thực thi"
        return 0
    fi

    local probe_out=""
    if ! probe_out="$(/usr/local/bin/node -e 'console.log(process.version + "|" + process.arch + "|" + process.platform)' 2>/dev/null)"; then
        NODE_CHECK_REASON="/usr/local/bin/node không chạy được (binary lỗi hoặc thiếu thư viện)"
        return 0
    fi

    local installed_ver=""
    local installed_arch=""
    local installed_plat=""
    IFS='|' read -r installed_ver installed_arch installed_plat <<< "$probe_out"

    if [ "$installed_plat" != "linux" ]; then
        NODE_CHECK_REASON="Platform Node không hợp lệ: ${installed_plat}"
        return 0
    fi

    if [ "$installed_arch" != "$EXPECTED_NODE_PROC_ARCH" ]; then
        NODE_CHECK_REASON="Sai kiến trúc Node (hiện tại: ${installed_arch}, cần: ${EXPECTED_NODE_PROC_ARCH})"
        return 0
    fi

    local ver_status=""
    ver_status="$(
        INSTALLED_VER="$installed_ver" TARGET_VER="$NODE_VERSION" "$PYTHON_BIN" - <<'PYEOF'
import os, re

def parse_ver(raw):
    m = re.fullmatch(r"v?(\d+)\.(\d+)\.(\d+)", str(raw or "").strip())
    if not m:
        return None
    return tuple(int(g) for g in m.groups())

cur = parse_ver(os.environ.get("INSTALLED_VER", ""))
req = parse_ver(os.environ.get("TARGET_VER", ""))
if cur is None or req is None:
    print("INVALID")
elif cur >= req:
    print("OK")
else:
    print("OLD")
PYEOF
    )"

    if [ "$ver_status" = "OK" ]; then
        NODE_SKIP_INSTALL=1
        NODE_CHECK_REASON="Đã có Node.js ${installed_ver} (arch=${installed_arch}) tại /usr/local/bin/node, đạt yêu cầu >= v${NODE_VERSION}"
    elif [ "$ver_status" = "OLD" ]; then
        NODE_CHECK_REASON="Node.js hiện tại ${installed_ver} cũ hơn yêu cầu v${NODE_VERSION} -> cần nâng cấp"
    else
        NODE_CHECK_REASON="Không đọc được chuỗi phiên bản Node hợp lệ (${installed_ver})"
    fi
}

log "1/6 - Kiểm tra hệ thống"

echo "Architecture      : $ARCH (Node arch: $NODE_ARCH / $EXPECTED_NODE_PROC_ARCH)"
echo "Python            : $("$PYTHON_BIN" --version 2>&1)"
echo "pytubefix target  : $PYTUBEFIX_VERSION"
echo "Node.js target    : v${NODE_VERSION}"
echo "Node package      : $NODE_FILE"

# Chỉ kiểm tra aiohttp đã có, không cài hay upgrade.
if ! "$PYTHON_BIN" -c "import aiohttp; print('aiohttp           : ' + aiohttp.__version__)" 2>/dev/null; then
    die "Không tìm thấy aiohttp. Script này không tự cài aiohttp."
fi

check_existing_node
echo "Node.js status    : $NODE_CHECK_REASON"

log "2/6 - Cài đúng pytubefix==${PYTUBEFIX_VERSION}"

CURRENT_PYTUBEFIX="$(
    "$PYTHON_BIN" -c "import pytubefix; print(getattr(pytubefix, '__version__', ''))" 2>/dev/null || true
)"
if [ "$CURRENT_PYTUBEFIX" = "$PYTUBEFIX_VERSION" ]; then
    echo "Đã có sẵn pytubefix==${PYTUBEFIX_VERSION}, bỏ qua cài lại."
else
    # --no-deps để không kéo nodejs-wheel-binaries và không đụng aiohttp.
    PIP_PEP668_ARGS=()
    if "$PYTHON_BIN" -c "import sysconfig, pathlib; p = pathlib.Path(sysconfig.get_path('stdlib')) / 'EXTERNALLY-MANAGED'; raise SystemExit(0 if p.exists() else 1)" 2>/dev/null; then
        PIP_PEP668_ARGS=(--break-system-packages)
    fi
    "$PYTHON_BIN" -m pip install \
        "${PIP_PEP668_ARGS[@]}" \
        --user \
        --upgrade \
        --no-deps \
        "pytubefix==${PYTUBEFIX_VERSION}"
fi

if [ "$NODE_SKIP_INSTALL" = "1" ]; then
    log "3/6 - Tải Node.js binary chính thức (Bỏ qua)"
    echo "$NODE_CHECK_REASON -> Không cần tải lại."

    log "4/6 - Cài Node.js vào /usr/local (Bỏ qua)"
    echo "Node              : $(/usr/local/bin/node --version)"
    if [ -x /usr/local/bin/npm ]; then
        echo -n "npm               : "
        PATH="/usr/local/bin:$PATH" /usr/local/bin/npm --version
    fi
else
    log "3/6 - Tải Node.js binary chính thức"
    echo "Lý do cài Node.js : $NODE_CHECK_REASON"

    cd "$TMP_DIR"

    download_file \
        "${NODE_BASE_URL}/${NODE_FILE}" \
        "$NODE_FILE"

    download_file \
        "${NODE_BASE_URL}/SHASUMS256.txt" \
        "SHASUMS256.txt"

    EXPECTED_SHA="$(
        awk -v file="$NODE_FILE" '$2 == file {print $1}' SHASUMS256.txt
    )"

    [ -n "$EXPECTED_SHA" ] || die "Không tìm thấy SHA256 của $NODE_FILE"

    ACTUAL_SHA="$(sha256sum "$NODE_FILE" | awk '{print $1}')"

    echo "Expected SHA256: $EXPECTED_SHA"
    echo "Actual SHA256  : $ACTUAL_SHA"

    [ "$EXPECTED_SHA" = "$ACTUAL_SHA" ] || die "SHA256 không khớp"

    log "4/6 - Cài Node.js vào /usr/local"

    tar -xJf "$NODE_FILE"

    [ -x "${NODE_DIR}/bin/node" ] || die "Không tìm thấy Node sau khi giải nén"

    # Test binary trước khi cài hệ thống.
    "${NODE_DIR}/bin/node" --version

    sudo cp -a "${NODE_DIR}/." /usr/local/

    [ -x /usr/local/bin/node ] || die "/usr/local/bin/node không tồn tại"

    echo "Node              : $(/usr/local/bin/node --version)"

    if [ -x /usr/local/bin/npm ]; then
        echo -n "npm               : "
        PATH="/usr/local/bin:$PATH" /usr/local/bin/npm --version
    fi
fi

log "5/6 - Kiểm tra / tạo nodejs_wheel shim ở mức hệ thống"

PY_VERSION="$(
    "$PYTHON_BIN" -c \
    'import sys; print("{}.{}".format(sys.version_info.major, sys.version_info.minor))'
)"

SYSTEM_SITE="/usr/local/lib/python${PY_VERSION}/dist-packages"
SHIM_DIR="${SYSTEM_SITE}/nodejs_wheel"

# The user wheel may shadow the shim before the next login.
NODE_OPTIONS="$("$PYTHON_BIN" - "$NODE_MAX_HTTP_HEADER_SIZE" <<'PYOPTIONS'
import os, re, sys
opts = os.environ.get("NODE_OPTIONS", "")
pattern = r"(?<!\S)--max-http-header-size(?:=|\s+)(\d+)(?=\s|$)"
size = max([int(sys.argv[1])] + [int(n) for n in re.findall(pattern, opts)])
print((re.sub(pattern, "", opts).strip() + " --max-http-header-size=" + str(size)).strip())
PYOPTIONS
)"
export NODE_OPTIONS
if [[ ! -e "$SHIM_DIR/__init__.py" && ! -e "$SHIM_DIR/executable.py" ]] || grep -qs '^# Compatibility shim for pytubefix' "$SHIM_DIR/executable.py"; then
sudo mkdir -p "$SHIM_DIR"

sudo tee "${SHIM_DIR}/__init__.py" >/dev/null <<'PYEOF'
from . import executable
PYEOF

sudo tee "${SHIM_DIR}/executable.py" >/dev/null <<PYEOF
# Compatibility shim for pytubefix.
# Node.js được cài trực tiếp tại /usr/local.
import os as _os

ROOT_DIR = "/usr/local"

# Tăng giới hạn HTTP header của Node.js (mặc định 16KB gây UND_ERR_HEADERS_OVERFLOW ở botGuard.js)
_node_opts = _os.environ.get("NODE_OPTIONS", "")
if "--max-http-header-size" not in _node_opts:
    _os.environ["NODE_OPTIONS"] = (_node_opts + " --max-http-header-size=${NODE_MAX_HTTP_HEADER_SIZE}").strip()
PYEOF
else
    echo "Giữ nguyên gói nodejs_wheel hiện có tại $SHIM_DIR"
fi

# Fix cứng mức hệ thống cho cả shell, PAM, systemd system và systemd --user (VBot service)
sudo tee /etc/profile.d/vbot-node-options.sh >/dev/null <<SHEOF
# Auto-configured by VBot Install_Pytubefix_10_11_0_Node.sh
case " \${NODE_OPTIONS:-} " in
    *" --max-http-header-size="*) ;;
    *) export NODE_OPTIONS="\${NODE_OPTIONS:+\${NODE_OPTIONS} }--max-http-header-size=${NODE_MAX_HTTP_HEADER_SIZE}" ;;
esac
SHEOF
sudo chmod 644 /etc/profile.d/vbot-node-options.sh

if [ -f /etc/environment ]; then
    if ! grep -q '^NODE_OPTIONS=' /etc/environment; then
        echo "NODE_OPTIONS=\"--max-http-header-size=${NODE_MAX_HTTP_HEADER_SIZE}\"" | sudo tee -a /etc/environment >/dev/null
    elif ! grep -q -- '--max-http-header-size=' /etc/environment; then
        sudo sed -i -E "s|^NODE_OPTIONS=\"?(.*)\"?$|NODE_OPTIONS=\"\1 --max-http-header-size=${NODE_MAX_HTTP_HEADER_SIZE}\"|" /etc/environment
    fi
fi

sudo mkdir -p /etc/systemd/system.conf.d /etc/systemd/user.conf.d
sudo tee /etc/systemd/system.conf.d/vbot-node-options.conf >/dev/null <<SYSEOF
[Manager]
DefaultEnvironment="NODE_OPTIONS=--max-http-header-size=${NODE_MAX_HTTP_HEADER_SIZE}"
SYSEOF
sudo tee /etc/systemd/user.conf.d/vbot-node-options.conf >/dev/null <<SYSEOF
[Manager]
DefaultEnvironment="NODE_OPTIONS=--max-http-header-size=${NODE_MAX_HTTP_HEADER_SIZE}"
SYSEOF
sudo chmod 644 /etc/systemd/system.conf.d/vbot-node-options.conf /etc/systemd/user.conf.d/vbot-node-options.conf

if command -v systemctl >/dev/null 2>&1; then
    sudo systemctl daemon-reload 2>/dev/null || true
    systemctl --user set-environment "NODE_OPTIONS=--max-http-header-size=${NODE_MAX_HTTP_HEADER_SIZE}" 2>/dev/null || true
    systemctl --user daemon-reload 2>/dev/null || true
fi
echo "System NODE_OPTIONS: --max-http-header-size=${NODE_MAX_HTTP_HEADER_SIZE} (profile.d + /etc/environment + systemd)"

log "6/6 - Kiểm tra"

PYTUBEFIX_VERSION="$PYTUBEFIX_VERSION" \
NODE_VERSION="$NODE_VERSION" \
NODE_MAX_HTTP_HEADER_SIZE="$NODE_MAX_HTTP_HEADER_SIZE" \
EXPECTED_NODE_PROC_ARCH="$EXPECTED_NODE_PROC_ARCH" \
"$PYTHON_BIN" - <<'PYEOF'
import os
import re
import subprocess
import aiohttp
import pytubefix
import nodejs_wheel.executable

expected_pytubefix = os.environ["PYTUBEFIX_VERSION"]
expected_node = os.environ["NODE_VERSION"]
expected_header_size = int(os.environ["NODE_MAX_HTTP_HEADER_SIZE"])
expected_arch = os.environ["EXPECTED_NODE_PROC_ARCH"]

print("aiohttp           :", aiohttp.__version__)
print("pytubefix         :", getattr(pytubefix, "__version__", "unknown"))
print("nodejs_wheel root :", nodejs_wheel.executable.ROOT_DIR)
print("NODE_OPTIONS      :", os.environ.get("NODE_OPTIONS", ""))

node_path = os.path.join(
    nodejs_wheel.executable.ROOT_DIR,
    "bin",
    "node"
)

print("Node path         :", node_path)

if not os.path.isfile(node_path):
    raise SystemExit("Không tìm thấy Node tại: " + node_path)

if not os.access(node_path, os.X_OK):
    raise SystemExit("Node không có quyền execute: " + node_path)

out = subprocess.check_output(
    [node_path, "-e", "const http=require('http'); console.log(process.version + '|' + process.arch + '|' + http.maxHeaderSize)"],
    text=True,
    timeout=10,
).strip()
parts = out.split("|")
node_ver_str = parts[0] if len(parts) > 0 else ""
node_arch = parts[1] if len(parts) > 1 else ""
node_max_header = int(parts[2]) if len(parts) > 2 and parts[2].isdigit() else 0
print("Node runtime      :", node_ver_str, f"(arch={node_arch}, maxHeaderSize={node_max_header})")

def _parse_ver(raw):
    m = re.fullmatch(r"v?(\d+)\.(\d+)\.(\d+)", str(raw or "").strip())
    return tuple(int(g) for g in m.groups()) if m else None

cur_node = _parse_ver(node_ver_str)
req_node = _parse_ver(expected_node)
if cur_node is None or req_node is None or cur_node < req_node:
    raise SystemExit(f"Phiên bản Node.js không đạt: {node_ver_str} (cần >= v{expected_node})")

if node_arch != expected_arch:
    raise SystemExit(f"Sai kiến trúc Node.js: {node_arch} (cần {expected_arch})")

if node_max_header < expected_header_size:
    raise SystemExit(f"maxHeaderSize của Node.js quá nhỏ: {node_max_header} (cần >= {expected_header_size})")

if getattr(pytubefix, "__version__", None) != expected_pytubefix:
    raise SystemExit(
        "Sai phiên bản pytubefix: "
        + str(getattr(pytubefix, "__version__", None))
        + " (cần " + expected_pytubefix + ")"
    )

print("Kiểm tra hoàn tất: OK")
PYEOF

echo
echo "============================================================"
echo "CÀI ĐẶT HOÀN TẤT"
echo "============================================================"
echo "pytubefix : ${PYTUBEFIX_VERSION}"
echo "Node.js   : $(/usr/local/bin/node --version)"
echo "Shim      : ${SHIM_DIR}/executable.py"
