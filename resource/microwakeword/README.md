# VBot microWakeWord v2 Runtime (Offline ARMv7 / Raspberry Pi)

Engine đánh thức **microWakeWord v2** (`pymicro-wakeword 2.5.0`, Open Home Foundation / Home Assistant) tích hợp sẵn cho VBot:
- **100% Offline**, không cần Access Key Picovoice, không cần lùi đồng hồ hệ thống.
- **Chỉ cần duy nhất 1 file `.tflite`** cho mỗi từ đánh thức trong VBot (không cần file `.json` đi kèm — mọi thông số `probability_cutoff` và `sliding_window_size` lưu trong `Config.json` và chỉnh trực tiếp trên WebUI).
- Chạy song song **nhiều từ đánh thức cùng lúc** (dùng chung 1 `MicroFrontend`, nạp thêm model gần như không tốn thêm RAM).
- Tương thích sẵn **Raspberry Pi OS 32-bit Bullseye (`GLIBC 2.31`)** và Bookworm (`armhf`), cả Python `3.9+` và NumPy `1.x` / `2.x`.

## Tài liệu chuyên sâu kèm theo
- **Hướng dẫn thu âm & train từ đánh thức tiếng Việt (Google Colab T4):** [README_TRAIN_HOTWORD.md](README_TRAIN_HOTWORD.md)
- **Hướng dẫn biên dịch lại `libtensorflowlite_c.so` cho ARMv7/Bullseye (WSL2 + Zig):** [README_BUILD_TFLITE_ARMHF.md](README_BUILD_TFLITE_ARMHF.md)

## Danh sách model `.tflite` tích hợp sẵn (`models/`)

| File model | Từ đánh thức | Mặc định bật | Ngưỡng (`Cutoff`) | Cửa sổ trượt (`Win`) | Ghi chú kiểm chứng trên Pi |
| :--- | :--- | :---: | :---: | :---: | :--- |
| `e_cu.tflite` | **Ê cu** | Bật | `0.95` | `5` | `31/31 (100%)` nhận đúng, `0/100` báo nhầm |
| `vbot_oi.tflite` | **Vê Bót ơi** | Bật | `0.95` | `6` | `30/31 (96.8%)` nhận đúng, `0/71` báo nhầm |
| `chao_ban.tflite` | **Chào bạn** | Bật | `0.95` | `6` | `29/29 (100%)` nhận đúng, `0/102` báo nhầm |
| `okay_nabu.tflite` | Okay Nabu | Tắt | `0.85` | `5` | Mẫu tiếng Anh chuẩn ESPHome v2 |
| `hey_jarvis.tflite` | Hey Jarvis | Tắt | `0.97` | `5` | Mẫu tiếng Anh chuẩn ESPHome v2 |
| `hey_mycroft.tflite` | Hey Mycroft | Tắt | `0.95` | `5` | Mẫu tiếng Anh chuẩn ESPHome v2 |
| `alexa.tflite` | Alexa | Tắt | `0.90` | `5` | Mẫu tiếng Anh chuẩn ESPHome v2 |

## Giải thích 2 thông số tinh chỉnh trên WebUI
Cứ mỗi **30 ms** (`stride = 3 × 10 ms`), model chấm 1 điểm xác suất từ `0.00` đến `1.00`:
- **Cửa sổ trượt (`sliding_window_size`):** Số lần chấm điểm liên tiếp gần nhất được lấy **trung bình cộng** để làm mượt (vd `6` là trung bình `180 ms`), giúp lọc tiếng ho/gõ bàn/âm tiết thoáng qua trên TV. Tăng lên → chống nhiễu tốt hơn; giảm xuống → bắt nhanh hơn cho từ ngắn.
- **Ngưỡng (`probability_cutoff`, `0.05 – 0.999`):** Mức điểm sàn mà trung bình cửa sổ trượt phải vượt qua thì VBot mới bật nghe. Gọi khó ăn → hạ từng nấc `0.02`; hay tự bật nhầm khi mở TV → tăng từng nấc `0.01–0.02` hoặc tăng Cửa sổ trượt thêm `1`.

## Lưu ý tương thích model (Quan trọng)
**Không phải mọi file `.tflite` đều dùng được!** VBot **chỉ hỗ trợ model chuẩn `microWakeWord v2`**:
- **Hỗ trợ:** Model **`microWakeWord v2`** (MixedNet streaming lượng tử hóa `int8`/`uint8`, bước `10 ms / frame`, kích thước thường `~45 – 100 KB`).
  - Nguồn chuẩn: [microwakeword.com/library](https://microwakeword.com/library) (ưu tiên lọc thế hệ **V4 / V3**), [esphome/micro-wake-word-models (`models/v2`)](https://github.com/esphome/micro-wake-word-models/tree/main/models/v2), hoặc tự train bằng `train_vietnamese_colab.ipynb`.
- **KHÔNG hỗ trợ:** `microWakeWord v1` cũ (`20 ms/frame`), `openWakeWord` `.tflite` (khác kiến trúc đầu vào), và `vad.tflite`.

## Cấu trúc thư mục `resource/microwakeword/`
- `detector.py` — Wrapper `MicroWakeWordDetector` nạp trực tiếp các file `.tflite`, dùng chung 1 `MicroFrontend`, hỗ trợ cooldown, reset trong RAM và đóng tài nguyên an toàn.
- `lib/pymicro_wakeword/lib/libtensorflowlite_c.so` — TensorFlow Lite C v2.17.1 cross-compile cho `ARMv7-A + NEON` (`MAX GLIBC = 2.29`, không phụ thuộc `libstdc++`, `~3.0 MB`).
- `lib/micro_features_cpp.abi3.so` — `pymicro-features 2.0.2` (`cp39-abi3-linux_armv7l`, `MAX GLIBC = 2.27`).
- `models/` — Thư mục chứa các file `.tflite`.
- `record_samples.py` — Công cụ thu âm mẫu giọng thật `16kHz mono WAV` trực tiếp trên Pi (nhấn Enter thu/lưu).
- `auto_record_negatives.py` — Công cụ thu âm tự động nền/nhiễu phòng thật (`3s/file`) trực tiếp trên Pi để chống nhận nhầm.
- `train_vietnamese_colab.ipynb` — Notebook Google Colab hoàn chỉnh train từ đánh thức tiếng Việt (15.000 bước chia 2 chặng, tự xuất & so sánh cả `best_weights` + `last_weights` + `.json`).
- `build_tflite_armhf.sh` — Script tái biên dịch `libtensorflowlite_c.so` trên WSL2 với `zig` + `cmake` + `ninja`.

## Hiệu năng đo thực tế trên Raspberry Pi Zero 2 W
- **CPU `microWakeWord`:** `~2.2%` toàn Pi (`~8.9%` của 1 nhân, nhanh hơn thời gian thực `11×`).
- **Độ trễ mỗi chunk 32 ms (512 samples):** trung vị `2.67 ms`.
- **Thời gian `reset()` trong RAM sau khi kích hoạt:** `~3.0 ms` (không đọc lại thẻ nhớ SD).
- **RAM cộng thêm:** `~2.1 MB`.
