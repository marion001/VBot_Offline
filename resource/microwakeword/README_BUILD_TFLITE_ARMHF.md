# Hướng Dẫn Cross-Compile `libtensorflowlite_c.so` Cho Raspberry Pi 32-bit (`armhf` / Bullseye)

Tài liệu này hướng dẫn tái biên dịch thư viện lõi **`libtensorflowlite_c.so`** (`TensorFlow v2.17.1`, `ARMv7-A + NEON`) từ Windows WSL2 để chạy mượt trên **Raspberry Pi Zero 2 W / Pi 3 / Pi 4 dùng Raspberry Pi OS 32-bit Bullseye (`GLIBC 2.31`)** và Bookworm.

## Tại sao phải tự biên dịch thay vì cài wheel PyPI?
1. Wheel `pymicro-wakeword` `armv7l` trên PyPI được build với `GLIBC_2.34` / `GLIBCXX_3.4.30`, không chạy được trên Raspbian Bullseye (`GLIBC 2.31`).
2. `tflite-runtime 2.13.0` trên piwheels dùng C-API của NumPy `1.x`, gây lỗi `AttributeError: _ARRAY_API not found` khi máy cài `numpy 2.x`.
3. Biên dịch thuần C (`libtensorflowlite_c.so`) với **`zig c++ -target arm-linux-gnueabihf.2.31`** giải quyết triệt để cả hai:
   - **`MAX GLIBC = 2.29`** (`<= 2.31`, chạy được từ Bullseye trở lên).
   - **Không phụ thuộc `libstdc++.so.6`** (static link chuẩn C++ qua Zig).
   - Giao tiếp Python qua `ctypes` thuần C ABI → **không phụ thuộc phiên bản Python hay NumPy (`1.x` & `2.x`)**.
   - Kích thước sau `strip`: **`~3.0 MB`**.

## Các bản vá quan trọng đã tích hợp sẵn trong `build_tflite_armhf.sh`
- **`-DTFLITE_ENABLE_MMAP=OFF`**: Tránh lỗi `Mmap of fd failed with error 22 (EINVAL)` trên 32-bit `armhf` khi dùng Zig glibc target `2.31`.
- **Vá `tensorflow/lite/allocation.cc`** sang ANSI C `fseek`/`ftell`: Tránh lệch ký hiệu `fstat` / `__fxstat@GLIBC_2.4` khiến TFLite báo `Failed to get file size`.
- **`-DTFLITE_ENABLE_RUY=ON`, `-DTFLITE_ENABLE_XNNPACK=OFF`**: Bật nhân ma trận RUY tối ưu cho ARMv7 NEON, tắt XNNPACK để giảm kích thước binary và tránh lỗi tương thích tập lệnh cũ.

---

## Các bước biên dịch trên WSL2 (Ubuntu)

### 1. Chuẩn bị công cụ trong WSL2
Cần có `zig 0.13.0`, `cmake >= 3.24`, `ninja`, `git`, `python3` (trong `$PATH` hoặc `$HOME/.local/bin`):
```bash
# Kiểm tra công cụ
zig version      # khuyến nghị 0.13.0
cmake --version
ninja --version
```

### 2. Chạy script biên dịch `build_tflite_armhf.sh`
Đảm bảo file `build_tflite_armhf.sh` ở định dạng xuống dòng **LF** (Unix):
```bash
cd /mnt/c/Users/PC-Tuyen/Desktop/Vbot_ToiUu_VBot/resource/microwakeword
bash build_tflite_armhf.sh
```
Quá trình clone TensorFlow `v2.17.1` (shallow) và biên dịch bằng Ninja mất khoảng `5 – 12 phút` tùy CPU.

### 3. Kết quả đầu ra & cài đặt vào VBot
Sau khi build xong, file đã strip nằm tại:
```text
$HOME/vbot_tflite_build/build/libtensorflowlite_c_stripped.so
```
Copy đè vào thư mục thư viện của VBot:
```bash
cp "$HOME/vbot_tflite_build/build/libtensorflowlite_c_stripped.so" \
   /mnt/c/Users/PC-Tuyen/Desktop/Vbot_ToiUu_VBot/resource/microwakeword/lib/pymicro_wakeword/lib/libtensorflowlite_c.so
```

---

## Kiểm tra tương thích trước khi phát hành (trên WSL2 & Raspberry Pi)

### 1. Kiểm tra phiên bản GLIBC & phụ thuộc động
```bash
# Phải đảm bảo MAX GLIBC <= 2.31 và KHÔNG có libstdc++.so.6
readelf -V lib/pymicro_wakeword/lib/libtensorflowlite_c.so | grep -oE 'GLIBC_[0-9.]+' | sort -Vu | tail -n 5
readelf -d lib/pymicro_wakeword/lib/libtensorflowlite_c.so | grep NEEDED
```
Kết quả chuẩn mong đợi:
- GLIBC tối đa: `GLIBC_2.29` (hoặc `<= 2.31`).
- `NEEDED`: chỉ `libm.so.6`, `libpthread.so.0`, `libdl.so.2`, `libc.so.6` (không có `libstdc++.so.6`).

### 2. Kiểm tra thành phần đi kèm `pymicro-features`
- `lib/micro_features_cpp.abi3.so` lấy từ wheel `pymicro-features 2.0.2` (`cp39-abi3-linux_armv7l`, `MAX GLIBC = 2.27`, tương thích mọi Python `3.9+` trên ARMv7).

### 3. Smoke test trực tiếp trên Raspberry Pi
```bash
python3 -c "
import sys
sys.path.insert(0, '/home/pi/VBot_Offline/resource/microwakeword')
from detector import MicroWakeWordDetector
det = MicroWakeWordDetector([{'active': True, 'file_name': 'e_cu.tflite', 'probability_cutoff': 0.95, 'sliding_window_size': 5}])
print('Loaded:', det.model_names, 'test:', det.process(b'\\x00' * 1024))
det.close()
print('OK!')
"
```
