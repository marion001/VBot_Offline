#!/usr/bin/env bash
# ==============================================================================
# Build libtensorflowlite_c.so (TensorFlow Lite C API v2.17.1) cho aarch64 (arm64)
# Chạy native trên Armbian / Raspberry Pi OS 64-bit Bookworm (khuyên dùng)
# hoặc cross-compile từ x86_64 Linux có aarch64-linux-gnu-gcc/g++.
#
# Kết quả: resource/microwakeword/lib/linux_arm64/libtensorflowlite_c.so
# ==============================================================================
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
TF_VERSION="${TF_VERSION:-v2.17.1}"
BUILD_ROOT="${BUILD_ROOT:-/tmp/vbot_tflite_arm64_build}"
OUT_DIR="${OUT_DIR:-${SCRIPT_DIR}/lib/linux_arm64}"
JOBS="${JOBS:-$(nproc 2>/dev/null || echo 2)}"

echo "=== Build libtensorflowlite_c.so (${TF_VERSION}) cho aarch64 ==="
echo "Host arch : $(uname -m)"
echo "Build root: ${BUILD_ROOT}"
echo "Output dir: ${OUT_DIR}"
echo "Jobs      : ${JOBS}"

for cmd in git cmake ninja; do
    if ! command -v "$cmd" >/dev/null 2>&1; then
        echo "[INFO] Đang cài đặt công cụ build thiếu (cmake, ninja-build, git, build-essential)..."
        sudo apt-get update -qq
        sudo apt-get install -y --no-install-recommends git cmake ninja-build build-essential ca-certificates
        break
    fi
done

mkdir -p "$BUILD_ROOT" "$OUT_DIR"
TF_SRC="${BUILD_ROOT}/tensorflow"

if [ ! -d "${TF_SRC}/.git" ]; then
    echo "[1/3] Đang clone TensorFlow ${TF_VERSION} (shallow)..."
    git clone --depth 1 --branch "$TF_VERSION" https://github.com/tensorflow/tensorflow.git "$TF_SRC"
else
    echo "[1/3] Đã có mã nguồn TensorFlow tại ${TF_SRC}"
fi

BUILD_DIR="${BUILD_ROOT}/build_aarch64"
mkdir -p "$BUILD_DIR"

CMAKE_ARGS=(
    -G Ninja
    -DCMAKE_BUILD_TYPE=Release
    -DTFLITE_ENABLE_XNNPACK=ON
    -DTFLITE_ENABLE_RUY=ON
    -DTFLITE_ENABLE_GPU=OFF
    -DTFLITE_ENABLE_MMAP=ON
    -DTFLITE_C_BUILD_SHARED_LIBS=ON
)

HOST_ARCH="$(uname -m)"
if [ "$HOST_ARCH" != "aarch64" ] && [ "$HOST_ARCH" != "arm64" ]; then
    echo "[2/3] Phát hiện host ${HOST_ARCH} -> kích hoạt cross-compile aarch64-linux-gnu..."
    if ! command -v aarch64-linux-gnu-g++ >/dev/null 2>&1; then
        echo "[ERROR] Cần cài gcc-aarch64-linux-gnu và g++-aarch64-linux-gnu để cross-compile!" >&2
        exit 1
    fi
    CMAKE_ARGS+=(
        -DCMAKE_SYSTEM_NAME=Linux
        -DCMAKE_SYSTEM_PROCESSOR=aarch64
        -DCMAKE_C_COMPILER=aarch64-linux-gnu-gcc
        -DCMAKE_CXX_COMPILER=aarch64-linux-gnu-g++
        -DXNNPACK_ENABLE_ARM_I8MM=OFF
        -DXNNPACK_ENABLE_ARM_BF16=OFF
    )
else
    echo "[2/3] Build native trên aarch64..."
    # Tắt ARMv8.2+ i8mm/bf16 để binary chạy tương thích cả Cortex-A53 (Pi Zero 2 W / Pi 3) lẫn Cortex-A76 (Pi 5)
    CMAKE_ARGS+=(
        -DCMAKE_C_FLAGS="-O3 -march=armv8-a"
        -DCMAKE_CXX_FLAGS="-O3 -march=armv8-a"
        -DXNNPACK_ENABLE_ARM_I8MM=OFF
        -DXNNPACK_ENABLE_ARM_BF16=OFF
    )
fi

cmake -S "${TF_SRC}/tensorflow/lite/c" -B "$BUILD_DIR" "${CMAKE_ARGS[@]}"

echo "[3/3] Đang biên dịch libtensorflowlite_c.so (-j${JOBS})..."
cmake --build "$BUILD_DIR" --target tensorflowlite_c -j "$JOBS"

LIB_FOUND="$(find "$BUILD_DIR" -maxdepth 3 -name 'libtensorflowlite_c.so*' -type f | head -n 1 || true)"
if [ -z "$LIB_FOUND" ]; then
    echo "[ERROR] Không tìm thấy libtensorflowlite_c.so sau khi build!" >&2
    exit 1
fi

install -m 0755 "$LIB_FOUND" "${OUT_DIR}/libtensorflowlite_c.so"
if command -v aarch64-linux-gnu-strip >/dev/null 2>&1; then
    aarch64-linux-gnu-strip --strip-unneeded "${OUT_DIR}/libtensorflowlite_c.so" || true
elif [ "$HOST_ARCH" = "aarch64" ] && command -v strip >/dev/null 2>&1; then
    strip --strip-unneeded "${OUT_DIR}/libtensorflowlite_c.so" || true
fi

echo "=== HOÀN TẤT ==="
ls -lh "${OUT_DIR}/libtensorflowlite_c.so"
file "${OUT_DIR}/libtensorflowlite_c.so" || true
