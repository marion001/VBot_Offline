# WebRTC cho micro VBot

Thay VAD/RMS, Speex, webrtc_noise_gain và gain hotword/STT cũ bằng một pipeline:

`PvRecorder → AEC3 khi phát nhạc → WebRTC Noise Suppression → digital AGC → wake word/STT`

Không khởi tạo thêm PvRecorder, không chỉnh volume microphone trong alsamixer.
AEC3 giữ nguyên tham chiếu VLC, Bluetooth, AirPlay và Multiroom đã cài trên thiết bị.
NS/AGC dùng một APM riêng sau AEC3 nên hoạt động cả với đầu ra `linear`.

## Cấu hình

Các khóa đặt trong `smart_config.audio_processing`:

```json
{
  "active": true,
  "noise_suppression": "low",
  "high_pass_filter": true,
  "agc": {
    "active": true,
    "target_level_dbfs": 6,
    "compression_gain_db": 9,
    "limiter": true
  },
  "aec3": {
    "active": true,
    "library": "/home/pi/VBot_AEC3/music_test/libvbot_aec3_music.so",
    "output": "linear",
    "playback_device": "default",
    "playback_latency_ms": 100,
    "capture_delay_ms": 32,
    "render_clock_ppm": 980,
    "capture_gain": 1.0,
    "wake_gain": 1.0,
    "external_sources": false
  }
}
```

Ví dụ không thay các gain/route đã đo trên loa. Công cụ chuyển đổi giữ các giá trị
AEC3 hiện có, ID mic và `media_player.wake_up_in_media_player`.
`external_sources` do công cụ cài đường âm thanh quản lý, không tự bật nếu chưa cài.

- `active=false`: tắt xử lý mic, giữ đường phát âm thanh chung.
- NS: `off`, `low`, `moderate`, `high`, `very_high`. Bắt đầu `low`.
- AGC là adaptive digital, không thay đổi mixer. `6` nghĩa là mục tiêu −6 dBFS.
  `0` là mục tiêu 0 dBFS, **không phải tắt AGC**. Tắt bằng `agc.active=false`.
- `compression_gain_db` 0–90; bắt đầu 9. Gain lớn có thể kéo nhiễu/vọng dư lên.
- AEC3 cần `audio_processing.active` và `aec3.active`; độc lập với
  `media_player.wake_up_in_media_player`. Tùy chọn đó chỉ cho phép nhận wake word
  khi phát nhạc. NS/AGC vẫn dùng khi không phát nhạc.
- Không có VAD/RMS gate cũ làm mất giọng nhỏ. STT vẫn giữ cơ chế kết thúc câu hiện có.

Lưu cấu hình trong giao diện và khởi động lại VBot để áp dụng.
Log `[WebRTC MIC]` báo NS/AGC, thời gian xử lý và số mẫu clipping.
Log `[AEC3]` báo riêng phần khử vọng.

Khi có wake nhầm từ nhạc, dùng đầu ra `normal` để bật phần gạt tiếng vọng
còn dư của AEC; `linear` dành cho đối chiếu và có thể còn nhiều nhạc lọt vào mic.
Trên .175 đã chuyển sang `normal`, giữ nguyên mức gain/NS/AGC và độ nhạy keyword.
Khi media đang phát nhưng tham chiếu chưa sẵn sàng, không đưa mic thô vào engine.
Sau mỗi lần reset, AEC vẫn xử lý để thích nghi nhưng bỏ khoảng 250 ms khỏi luồng
wake word. Khi không có media, mic vẫn hoạt động theo đường bình thường.

`max_ms` là đỉnh thời gian chờ thực tính từ lúc khởi tạo, không phải mỗi lượt
log đều bị chậm như vậy. Log `[WebRTC MIC]` bổ sung `cpu_max_ms`,
`cpu_recent_p95_ms` và `off_cpu_max_ms` để phân biệt CPU với thời gian luồng
không được chạy (ví dụ chờ lịch/GIL). Log `[Wake]` phân biệt nhận keyword
với tiếp tục hội thoại/manual; `index` là chỉ số mô hình đã nhận.

## Thư viện

Đã bổ sung ứng viên WebRTC Audio Processing 2.1 độc lập tại
`/home/pi/VBot_AEC3/webrtc-2.1/libvbot_aec3_music_2_1.so` trên loa .175.
Nguồn wrapper và bộ build/kiểm tra ở `aec_music_test/webrtc_2_1/`.
Muốn dùng bản này cần trỏ `audio_processing.aec3.library` đến đúng file;
không thay wrapper 1.3 hoặc vendor cũ bằng thư viện 2.1.
Không cần build lại PJSIP/PJSUA2. Các bước build bên dưới dành cho nhánh 1.3.

Nhánh build mặc định bên dưới dùng WebRTC Audio Processing **1.3**.
Nguồn bổ sung ABI `vbot_mic_create` nằm ở `resource/vbot_aec3/vbot_aec3_music.cpp`.
Thư viện cũ không có ABI này sẽ báo lỗi rõ và trả mic thô; không dùng bộ lọc cũ thay thế.

Build trên Pi đã có vendor/source 1.3:

```bash
cd /home/pi/VBot_Offline
c++ -O2 -std=c++17 -fPIC -shared -DWEBRTC_APM_DEBUG_DUMP=0 \
  resource/vbot_aec3/vbot_aec3_music.cpp \
  -I/home/pi/VBot_AEC3/build/webrtc-audio-processing-1.3/webrtc \
  -march=armv7-a -mfpu=neon -mfloat-abi=hard \
  $(PKG_CONFIG_PATH=/home/pi/VBot_AEC3/vendor/lib/pkgconfig pkg-config --cflags --libs webrtc-audio-processing-1) \
  '-Wl,-rpath,$ORIGIN/../vendor/lib' \
  -o /home/pi/VBot_AEC3/music_test/libvbot_aec3_unified.so.new
```

Không ghi đè thư viện đang được VBot sử dụng. Dừng VBot, sao lưu, kiểm tra native,
rồi thay nguyên tử thư viện music. Thư viện call test `/home/pi/VBot_AEC3/libvbot_aec3.so` giữ nguyên.

Chuyển Config cũ (tạo `Config.json.before_webrtc.json` nếu cần):

```bash
python3 resource/vbot_aec3/migrate_config.py Config.json
```

VBot cũng chuyển các khóa cũ trong RAM khi khởi động; giao diện ghi schema mới khi lưu.
Không tải toàn bộ Config mẫu lên loa vì sẽ ghi đè cấu hình riêng và các khóa dịch vụ.

Dịch vụ Bluetooth chạy bản riêng `/usr/local/bin/bluetooth_agent.py`. Khi cập nhật
agent trong dự án, cần đồng bộ bản đó và khởi động lại dịch vụ; chỉ tải file vào
`resource/bluetooth` không thay đổi agent đang chạy. Công cụ cài đường PCM chung
đã sao lưu và đồng bộ cả bản agent hệ thống. Agent tự tạo player cũng dùng buffer
200 ms, period 50 ms giống đường phát qua dịch vụ.

## Kiểm tra thực tế

Thử im lặng trước: wake word và một câu STT. Sau đó thử cùng khoảng cách/mức giọng
khi phát VLC, AirPlay, Bluetooth và Multiroom. Theo dõi clipping và kích hoạt nhầm.
AGC không khôi phục được âm thanh đã méo ngay từ microphone. Kiểm tra tự động không
thay thế việc người dùng nói thử ở 3 mét với mức nhạc thường dùng.
