#!/usr/bin/env bash
# Cross-compile libtensorflowlite_c.so (TensorFlow v2.17.1) for Raspberry Pi OS 32-bit
# (Raspbian 11 Bullseye armhf / ARMv7-A NEON, MAX GLIBC 2.31, static libc++).
# Run inside WSL2 Debian (requires zig 0.13+, cmake, ninja, git).
set -euo pipefail

export PATH="$HOME/.local/bin:$PATH"
REPO_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
WORK="${WORK:-$HOME/vbot_tflite_build}"

mkdir -p "$HOME/.local/bin" "$WORK"

cat > "$HOME/.local/bin/zig-armhf-c" <<'EOF'
#!/usr/bin/env bash
exec "$HOME/.local/bin/zig" cc -target arm-linux-gnueabihf.2.31 -mcpu=generic+v7a+neon "$@"
EOF
cat > "$HOME/.local/bin/zig-armhf-cxx" <<'EOF'
#!/usr/bin/env bash
exec "$HOME/.local/bin/zig" c++ -target arm-linux-gnueabihf.2.31 -mcpu=generic+v7a+neon "$@"
EOF
cat > "$HOME/.local/bin/zig-armhf-ar" <<'EOF'
#!/usr/bin/env bash
exec "$HOME/.local/bin/zig" ar "$@"
EOF
cat > "$HOME/.local/bin/zig-armhf-ranlib" <<'EOF'
#!/usr/bin/env bash
exec "$HOME/.local/bin/zig" ranlib "$@"
EOF
chmod +x "$HOME/.local/bin/zig-armhf-c" "$HOME/.local/bin/zig-armhf-cxx" "$HOME/.local/bin/zig-armhf-ar" "$HOME/.local/bin/zig-armhf-ranlib"

if [ ! -d "$WORK/tensorflow/.git" ]; then
  git clone --depth 1 --branch v2.17.1 --filter=blob:none --sparse \
    https://github.com/tensorflow/tensorflow.git "$WORK/tensorflow"
  cd "$WORK/tensorflow"
  git sparse-checkout set tensorflow/lite tensorflow/core/public tensorflow/core/platform \
    tensorflow/core/lib tensorflow/compiler/mlir/lite third_party
fi

# Patch allocation.cc to use ANSI C fseek/ftell instead of fstat (__fxstat mismatch on 32-bit armhf)
python3 - "$WORK/tensorflow/tensorflow/lite/allocation.cc" <<'PYEOF'
import sys
p = sys.argv[1]
s = open(p, encoding="utf-8").read()
if "fseek(file.get(), 0, SEEK_END)" not in s:
    old = """  struct stat sb;

// support usage of msvc's posix-like fileno symbol
#ifdef _WIN32
#define FILENO(_x) _fileno(_x)
#else
#define FILENO(_x) fileno(_x)
#endif
  if (fstat(FILENO(file.get()), &sb) != 0) {
    error_reporter_->Report("Failed to get file size of '%s'.", filename);
    return;
  }
#undef FILENO
  buffer_size_bytes_ = sb.st_size;"""
    new = """  if (fseek(file.get(), 0, SEEK_END) != 0) {
    error_reporter_->Report("Failed to seek end of '%s'.", filename);
    return;
  }
  long fsize = ftell(file.get());
  if (fsize < 0 || fseek(file.get(), 0, SEEK_SET) != 0) {
    error_reporter_->Report("Failed to get file size of '%s'.", filename);
    return;
  }
  buffer_size_bytes_ = static_cast<size_t>(fsize);"""
    assert old in s, "Expected fstat block not found in allocation.cc"
    open(p, "w", encoding="utf-8").write(s.replace(old, new, 1))
PYEOF

mkdir -p "$WORK/build"
cd "$WORK/build"
cmake -G Ninja \
  -DCMAKE_BUILD_TYPE=Release \
  -DCMAKE_POLICY_VERSION_MINIMUM=3.5 \
  -DCMAKE_SYSTEM_NAME=Linux \
  -DCMAKE_SYSTEM_PROCESSOR=armv7l \
  -DCMAKE_C_COMPILER="$HOME/.local/bin/zig-armhf-c" \
  -DCMAKE_CXX_COMPILER="$HOME/.local/bin/zig-armhf-cxx" \
  -DCMAKE_AR="$HOME/.local/bin/zig-armhf-ar" \
  -DCMAKE_RANLIB="$HOME/.local/bin/zig-armhf-ranlib" \
  -DTFLITE_C_BUILD_SHARED_LIBS=ON \
  -DTFLITE_ENABLE_XNNPACK=OFF \
  -DTFLITE_ENABLE_RUY=ON \
  -DTFLITE_ENABLE_GPU=OFF \
  -DTFLITE_ENABLE_NNAPI=OFF \
  -DTFLITE_ENABLE_MMAP=OFF \
  -DCMAKE_C_FLAGS="-O2 -fPIC" \
  -DCMAKE_CXX_FLAGS="-O2 -fPIC -Wno-deprecated-declarations -Wno-c++11-narrowing" \
  "$WORK/tensorflow/tensorflow/lite/c"

cmake --build . --target tensorflowlite_c -j "$(nproc)"
zig objcopy --strip-all libtensorflowlite_c.so libtensorflowlite_c_stripped.so

DEST="$REPO_ROOT/resource/microwakeword/lib/pymicro_wakeword/lib/libtensorflowlite_c.so"
mkdir -p "$(dirname "$DEST")"
cp libtensorflowlite_c_stripped.so "$DEST"
chmod 755 "$DEST"
ls -lh "$DEST"
readelf -d "$DEST" | grep NEEDED || true
readelf -V "$DEST" | grep -oE 'GLIBC_[0-9.]+' | sort -V | uniq | tail -5 || true
