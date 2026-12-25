# AEC3 cho wake word khi VLC phát nhạc trong VBot

**Cập nhật cấu hình mic:** dùng [README_WebRTC_MIC.md](README_WebRTC_MIC.md).
Các ví dụ `smart_config.aec3` dưới đây là schema trước khi chuyển đổi; hiện tại
đặt AEC3 trong `smart_config.audio_processing.aec3` và NS/AGC trong cùng khối
`audio_processing`. Công cụ chuyển đổi giữ nguyên các thiết bị và đường tham chiếu.

Tích hợp thử nghiệm, chưa xác nhận ổn định ở 3 mét. Không tích hợp gọi LAN.

Tùy chọn nhận wake word khi phát nhạc (độc lập với công tắc AEC3):

```json
"media_player": { "wake_up_in_media_player": true }
```

```json
"smart_config": {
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
    "noise_suppression": "off",
    "bypass_legacy_filters": true
  }
}
```

Chỉ thêm các khóa trên vào cấu hình đang dùng, không thay toàn bộ Config.json.
Trang Config có mục AEC3 ngay trong khối “Lọc Nhiễu Âm Thanh Đầu Vào MIC”.
Sau khi lưu phải khởi động lại VBot. AEC3 dùng công tắc riêng, không phụ thuộc
wake_up_in_media_player. Tùy chọn đó chỉ điều khiển nhận wake word khi phát nhạc.

## Cơ chế và phạm vi

VLC media_player giải mã PCM stereo 44.1 kHz, áp dụng âm lượng phần mềm VLC;
callback phát qua ALSA đúng playback_device. PCM được ALSA nhận làm tham
chiếu AEC sau khi chuyển mono 16 kHz và bù clock. Không đổi alsamixer, không
tắt dịch vụ I2S zero. Giữ một PvRecorder đang có, không mở recorder thứ hai.
AEC xử lý từng khung 10 ms, ghép lại đúng frame_length của engine wake word.

Wake word khi có tham chiếu media dùng PCM qua AEC3. NS/AGC WebRTC xử lý
tiếp sau AEC3 cho cả linear và normal; STT và mic lúc không phát nhạc cũng
dùng NS/AGC từ cổng đọc PvRecorder chung. Đã bỏ VAD/RMS/Speex và gain cũ.
Cuộc gọi LAN vẫn giữ pipeline riêng ở bản test.

Multiroom lấy tham chiếu sau gain từ điểm ghi ALSA ở local bridge và loa nhận.
PCM 48 kHz được gửi qua socket nội bộ, kèm độ trễ ALSA; không đổi giao thức mạng
hoặc mở thêm mic. Gói tham chiếu thiếu/cũ khiến AEC reset hoặc trở về mic gốc.
Bluetooth/AirPlay có thể đi cùng đường PCM chung sau khi cài `install_media_routes.py`.
Trộn ALSA diễn ra trước điểm lấy tham chiếu, không gửi từng nguồn riêng vào AEC.
TTS/âm báo của
VBot vẫn phát theo player hiện có; AEC này dành cho nhạc VLC media, không
phải bộ khử vọng tổng cho mọi nguồn phát cùng lúc.

Linear có thể giữ giọng tốt hơn nhưng còn nhạc dư; cần kiểm tra kích hoạt
nhầm. Nếu thiếu/sai thư viện khi khởi tạo, giữ VLC/PCM mic gốc và báo log.
Nếu AEC lỗi trong lúc chạy, wake word trở về mic gốc và có log lỗi. Nếu
loa/ALSA lỗi, tắt AEC3 và khởi động lại để về đường VLC mặc định.

## Bluetooth và AirPlay

Trên `.175` đã cài đường PCM chung `vbot_aec_media` tại Loopback subdevice 1.
BlueALSA aplay dùng PCM này với software volume; Shairport Sync xuất 48 kHz
S16 vào cùng PCM; nhạc VLC dùng cùng đầu ra. Local bridge hoặc loa nhận
Multiroom vẫn là điểm đưa PCM ra loa và gửi tham chiếu AEC3.

`smart_config.aec3.external_sources` là cờ do công cụ cài đặt quản lý. Không
tự đổi cờ này trong JSON khi các dịch vụ vẫn dùng đường PCM chung. Tắt AEC3
hoặc wake-in-media chỉ tắt lọc mic, không tháo đường phát; mic lúc im lặng
vẫn giữ PCM/gain cũ. Không mở thêm recorder khi phát Bluetooth/AirPlay.

Khi nhóm Multiroom đang lấy PCM từ bus này, nội dung Bluetooth/AirPlay trên
bus cũng thuộc nguồn gửi tới nhóm. TTS/âm báo phát trực tiếp ngoài bus chưa
được đưa vào tham chiếu; đây chưa phải AEC cho mọi âm thanh của hệ thống.

Cài trên Pi có mã nguồn và các module mới (dừng VBot trước):

```bash
sudo python3 resource/vbot_aec3/install_media_routes.py --root /home/pi/VBot_Offline --apply
```

Công cụ sao lưu Config.json, `/etc/asound.conf`, Shairport config và drop-in
BlueALSA vào `/home/pi/VBot_AEC3/routing_backups/`. Không sửa mic/alsamixer
hoặc đường I2S `/dev/zero`. Nó đổi capture bridge sang `plughw:Loopback,1,1`.
Bridge đọc cấu hình lúc khởi động để không chờ VBot chạy mới có âm thanh.

Khôi phục đường phát trên `.175` (dừng VBot trước):

```bash
sudo python3 resource/vbot_aec3/install_media_routes.py --root /home/pi/VBot_Offline --restore /home/pi/VBot_AEC3/routing_backups/20261013_194525
```

Kiểm tra PCM của Bluetooth/AirPlay khi điện thoại đang phát (VBot đã dừng):

```bash
python3 resource/test_device/Test_Media_AEC3.py --config Config.json --external --listen-only --seconds 60 --record-dir /home/pi/VBot_AEC3/measurements/phone-media
```

Không khởi tạo engine wake trong probe này. Đã đo phát thật từ điện thoại
qua AirPlay và Bluetooth trên `.175`; chưa xác nhận wake ở 3 m. Cần thử
wake word và STT bằng VBot thực tế sau đó.

Bus dùng period 50 ms và buffer 200 ms; cả local bridge và source Multiroom
dùng cùng chu kỳ capture. Bluetooth/AAC vẫn có vài underrun ở phía nguồn
trong lượt đo; `underruns: 0` trong log AEC chỉ nói về điểm phát ra loa,
không bao gồm lỗi phía BlueALSA. TTS/âm báo và đồng bộ `.132` chưa kiểm tra.

Cơ chế PCM tham khảo [ALSA dmix/plug](https://www.alsa-project.org/alsa-doc/alsa-lib/pcm_plugins.html)
và [cấu hình ALSA Shairport Sync](https://github.com/mikebrady/shairport-sync/blob/master/scripts/shairport-sync.conf).

## Thư viện và file cần có

Thư viện vẫn dưới /home/pi/VBot_AEC3. .175 đã có thư viện chẩn đoán linear.
Không ghi đè libvbot_aec3.so dùng cho cuộc gọi. Máy khác cần thư viện tương
thích hệ điều hành/kiến trúc, hoặc build nguồn resource/vbot_aec3/vbot_aec3_music.cpp
theo mục build linear trong aec_music_test/README.md. Source chỉ dành cho
WebRTC Audio Processing 1.3; bật export ở cả APM và filter của EchoCanceller3.

Các file tích hợp: Lib.py, VBot.py, Media_Player.py, Lib_AEC3.py,
resource/vbot_aec3/__init__.py, resource/vbot_aec3/processing.py, resource/vbot_aec3/playback.py,
resource/vbot_aec3/reference.py, resource/vbot_aec3/output.py,
html/Config.php và html/includes/AEC3Settings.php. Code có thể nằm ở thư mục
bất kỳ; thư viện được trỏ bằng smart_config.aec3.library.

## Kiểm tra

Đã kiểm tra Python/PHP, gate hai công tắc, ghép frame, bỏ qua bộ lọc cũ và
bảo toàn PCM khi không có tham chiếu. Probe trên Pi không import Lib/VBot,
không khởi tạo Porcupine, chỉ đọc cấu hình và thử đúng adapter libVLC mới:

```bash
python3 resource/test_device/Test_Media_AEC3.py --config /home/pi/VBot_Offline/Config.json --music /đường/dẫn/bài.mp3 --seconds 30 --volume 30 --exercise-controls
```

Cần VBot đã dừng để mic trống. Probe bật hai công tắc chỉ trong bản cấu hình
trong RAM, không ghi file. Python 3.9 trên Pi có audioop (giống VBot hiện có).
Probe không kiểm tra tỷ lệ wake word, chỉ đường PCM/khởi tạo/pause/resume/volume.

Kiểm tra thực tế bằng VBot: bắt đầu volume thấp, thử wake word khi không có
nhạc, rồi có nhạc ở khoảng cách 1 m/3 m; ghi số câu nói, số lần nhận và chạy
nhạc không nói 10–15 phút. Log [AEC3] mỗi 30 giây có clipping, underruns,
thời gian xử lý và output. Không chỉ tăng gain/độ nhạy để đạt bộ đếm cao.

## Khôi phục

Tắt smart_config.audio_processing.active và khởi động lại để bỏ xử lý mic.
Đường phát âm thanh chung vẫn được giữ lại.
.175 có bản sao trước tích hợp tại
/home/pi/VBot_AEC3/integration_backups/20261013_180714.
Không thay đổi lựa chọn engine/model/key wake word trong VBot khi triển khai.
