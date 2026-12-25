# VBot Multiroom Audio

Tài liệu vận hành và test hệ thống **VBot Multiroom Audio**.

> Mục tiêu: nhiều loa VBot trong cùng LAN có thể phát đồng bộ, tạo group, thêm/xóa loa khi đang phát, pause/resume/stop, chỉnh volume 0–100, mute từng loa, điều khiển chéo từ các loa trong phiên và phát được cả file local lẫn URL HTTP/HTTPS.

---

## 1. Bộ file cần dùng

Đặt tất cả file runtime trong cùng thư mục, ví dụ:

```text
/home/pi/VBot_Offline/resource/multiroom_audio/
├── vbot_mdns.py
├── vbot_multiroom_config.py
├── vbot_multiroom.py
├── vbot_multiroom_controller.py
├── vbot_multiroom_group.py
└── multiroom_groups.json        # tự sinh sau khi tạo group
```

### Mapping từ các file tải xuống mới nhất

```text
VBot_MultiRoom_Engine_URL_Unicode_v3.py
    -> vbot_multiroom.py

VBot_MultiRoom_Controller_URL_v2.py
    -> vbot_multiroom_controller.py

VBot_MultiRoom_Settings_URL_v2.py
    -> vbot_multiroom_config.py
```

Hai file còn lại:

```text
vbot_mdns.py
vbot_multiroom_group.py
```

giữ nguyên tên runtime như trên.

### Vai trò từng file

| File | Vai trò |
|---|---|
| `vbot_mdns.py` | Identity, hostname `.local`, discovery và resolve mDNS |
| `vbot_multiroom_config.py` | Nguồn cấu hình dùng chung cho engine/controller |
| `vbot_multiroom.py` | Audio daemon, Clock Sync, UDP Audio, Jitter Buffer, ALSA, volume/mute receiver |
| `vbot_multiroom_controller.py` | Playback Controller: play/pause/resume/stop/volume/mute/add/remove/status và mesh control |
| `vbot_multiroom_group.py` | Quản lý group bằng `device_id`, không lưu IP |
| `multiroom_groups.json` | Dữ liệu group, tự tạo khi dùng lệnh `create` |

---

## 2. Cài dependency

Trên **mỗi VBot**:

```bash
sudo apt update
sudo apt install -y ffmpeg alsa-utils
python3 -m pip install zeroconf==0.39.1
```

Kiểm tra:

```bash
ffmpeg -version
aplay --version
python3 -c "import zeroconf; print(zeroconf.__version__)"
```

---

## 3. Kiểm tra syntax các file

```bash
cd /home/pi/VBot_Offline/resource/multiroom_audio

python3 -m py_compile vbot_mdns.py
python3 -m py_compile vbot_multiroom_config.py
python3 -m py_compile vbot_multiroom.py
python3 -m py_compile vbot_multiroom_controller.py
python3 -m py_compile vbot_multiroom_group.py
```

Không có output là syntax hợp lệ.

---

## 4. Identity và địa chỉ mDNS duy nhất

Mỗi VBot có một `device_id` ổn định và hostname dạng:

```text
vbot-<device_id>.local
```

Ví dụ hệ thống test hiện tại:

```text
VBot Phòng Khách
device_id = 88a29e061cfa
hostname  = vbot-88a29e061cfa.local

VBot Phòng Ngủ
device_id = d83add38ef88
hostname  = vbot-d83add38ef88.local
```

Kiểm tra:

```bash
python3 vbot_mdns.py identity --name "VBot Phòng Khách"
```

hoặc:

```bash
python3 vbot_mdns.py identity --name "VBot Phòng Ngủ"
```

Ví dụ output:

```json
{
  "id": "88a29e061cfa",
  "name": "VBot Phòng Khách",
  "host": "vbot-88a29e061cfa.local",
  "service": "vbot-88a29e061cfa._vbot-multiroom._tcp.local."
}
```

> Multiroom **không lưu IP DHCP**. Group chỉ lưu `device_id`. IP chỉ được mDNS resolve tạm thời trong RAM khi mở socket.

---

## 5. Các cổng mạng

```text
TCP 9850  Control Layer
UDP 9851  Audio Layer
UDP 9852  Clock Sync Layer
```

Các port được khai báo trong `vbot_multiroom.py`:

```python
CONTROL_PORT = 9850
AUDIO_PORT   = 9851
SYNC_PORT    = 9852
```

---

## 6. Audio format hiện tại

```text
Sample rate     : 48000 Hz
Channels        : 2
Sample width    : 16-bit
Packet duration : 5 ms
Start delay     : 700 ms
```

PCM raw hiện tại:

```text
48000 × 16 × 2 = 1.536 Mb/s / loa
```

chưa tính UDP overhead.

---

## 7. Cấu hình dùng chung

File:

```text
vbot_multiroom_config.py
```

Nguồn mặc định:

```python
MULTIROOM_DEFAULTS = {
    "default_volume": 100,
    "default_muted": False,
    "allowed_url_schemes": ["http", "https"],
    "url_timeout_seconds": 15,
    "url_reconnect": True,
}
```

Ví dụ muốn volume mặc định là `50`:

```python
"default_volume": 50,
```

### Tích hợp với `Config.json` của VBot

Có thể đặt:

```json
{
  "multiroom": {
    "default_volume": 50,
    "default_muted": false,
    "allowed_url_schemes": ["http", "https"],
    "url_timeout_seconds": 15,
    "url_reconnect": true
  }
}
```

Nếu daemon/controller chạy process riêng:

```bash
export VBOT_MULTIROOM_CONFIG=/home/pi/VBot_Offline/Config.json
```

rồi mới start daemon/controller.

Module config sẽ tìm:

```text
multiroom_audio
```

trước, nếu không có thì tìm:

```text
multiroom
```

---

# PHẦN A — KHỞI ĐỘNG HỆ THỐNG

## 8. Audio daemon — bắt buộc trên mọi VBot

### VBot Phòng Khách

```bash
cd /home/pi/VBot_Offline/resource/multiroom_audio

python3 vbot_multiroom.py daemon \
    --name "VBot Phòng Khách" \
    --alsa-device default
```

### VBot Phòng Ngủ

```bash
cd /home/pi/VBot_Offline/resource/multiroom_audio

python3 vbot_multiroom.py daemon \
    --name "VBot Phòng Ngủ" \
    --alsa-device default
```

Expected log:

```text
ClockSync UDP listening 0.0.0.0:9852
Control TCP listening 0.0.0.0:9850
VBot MultiRoom daemon started ...
```

### Calibration riêng nếu latency phần cứng khác nhau

```bash
python3 vbot_multiroom.py daemon \
    --name "VBot Phòng Ngủ" \
    --alsa-device default \
    --output-delay-ms 2.5
```

`--output-delay-ms` dùng để bù thêm latency riêng của DAC/ALSA/amp.

---

## 9. Playback Controller

Controller sở hữu source/ffmpeg của VBot coordinator.

Khuyến nghị chạy `serve` trên **mọi VBot** để bất kỳ VBot nào cũng có thể khởi tạo một phiên mới.

```bash
cd /home/pi/VBot_Offline/resource/multiroom_audio

python3 vbot_multiroom_controller.py serve
```

Expected:

```text
VBot MultiRoom Controller listening:
/tmp/vbot_multiroom_controller.sock
```

Unix socket:

```text
/tmp/vbot_multiroom_controller.sock
```

> Một VBot member vẫn có thể forward các control tới coordinator bằng mesh-control. Nhưng để VBot đó tự khởi tạo `play`, controller local phải chạy.

---

# PHẦN B — DISCOVERY / DEBUG MẠNG

## 10. Discovery bằng engine

```bash
python3 vbot_multiroom.py discover
```

Có thể tăng timeout:

```bash
python3 vbot_multiroom.py discover --timeout 3
```

---

## 11. Discovery bằng Group Manager

```bash
python3 vbot_multiroom_group.py devices
```

---

## 12. Ping Control Layer

Ví dụ từ Phòng Khách sang Phòng Ngủ:

```bash
python3 vbot_multiroom.py ping \
    vbot-d83add38ef88.local
```

Chiều ngược lại:

```bash
python3 vbot_multiroom.py ping \
    vbot-88a29e061cfa.local
```

---

## 13. Clock Sync test

```bash
python3 vbot_multiroom.py clock-test \
    vbot-d83add38ef88.local \
    --samples 20
```

Chiều ngược lại:

```bash
python3 vbot_multiroom.py clock-test \
    vbot-88a29e061cfa.local \
    --samples 20
```

Clock filter hiện có:

```text
max RTT               = 12 ms
best window           = 3 mẫu
resync samples        = 7
max offset jump       = 1 ms
smoothing             = 10%
```

Các mẫu RTT/outlier xấu sẽ bị `discard` hoặc `REJECT`.

---

## 14. Resolve mDNS trực tiếp

Theo `device_id`:

```bash
python3 vbot_mdns.py resolve d83add38ef88
```

Hoặc hostname:

```bash
python3 vbot_mdns.py resolve vbot-d83add38ef88.local
```

---

# PHẦN C — GROUP MANAGER

## 15. Tạo group

Ví dụ tạo `tang_1`:

```bash
python3 vbot_multiroom_group.py create \
    --id tang_1 \
    --name "Tầng 1" \
    --member 88a29e061cfa \
    --member d83add38ef88
```

File tự tạo:

```text
multiroom_groups.json
```

Ví dụ:

```json
{
  "version": 1,
  "groups": {
    "tang_1": {
      "name": "Tầng 1",
      "members": [
        "88a29e061cfa",
        "d83add38ef88"
      ]
    }
  }
}
```

Group **không lưu IP** và cũng không cần lưu hostname.

---

## 16. List group

```bash
python3 vbot_multiroom_group.py list
```

---

## 17. Xem group + trạng thái online

```bash
python3 vbot_multiroom_group.py show tang_1
```

---

## 18. Đổi tên group

```bash
python3 vbot_multiroom_group.py rename tang_1 \
    --name "Phòng Khách + Phòng Ngủ"
```

---

## 19. Thêm loa vào group

```bash
python3 vbot_multiroom_group.py add tang_1 \
    --member d83add38ef88
```

---

## 20. Xóa loa khỏi group

```bash
python3 vbot_multiroom_group.py remove tang_1 \
    --member d83add38ef88
```

---

## 21. Đặt lại toàn bộ member

```bash
python3 vbot_multiroom_group.py set-members tang_1 \
    --member 88a29e061cfa \
    --member d83add38ef88
```

---

## 22. Xóa group

```bash
python3 vbot_multiroom_group.py delete tang_1
```

---

## 23. Custom group config path

Mặc định:

```text
<folder chứa vbot_multiroom_group.py>/multiroom_groups.json
```

Có thể dùng file khác:

```bash
python3 vbot_multiroom_group.py \
    --config /home/pi/VBot_Offline/resource/multiroom_audio/groups_test.json \
    list
```

---

# PHẦN D — PLAYBACK CONTROLLER

> Đây là cách phát **khuyến nghị**. Không nên dùng `vbot_multiroom_group.py play` cho luồng production vì controller mới có đầy đủ pause/resume/volume/mute/add/remove/status/mesh-control.

## 24. Phát file local vào toàn group

```bash
python3 vbot_multiroom_controller.py play tang_1 \
    --source "/home/pi/Music/bai_hat.mp3"
```

Hoặc tương thích cú pháp cũ:

```bash
python3 vbot_multiroom_controller.py play tang_1 \
    --file "/home/pi/Music/bai_hat.mp3"
```

`--source` và `--file` hiện là alias của nhau.

---

## 25. Phát URL HTTP/HTTPS trực tiếp

```bash
python3 vbot_multiroom_controller.py play tang_1 \
    --source "https://server.example/music/bai_hat.mp3"
```

Chỉ coordinator/source tải URL. Các receiver nhận PCM UDP từ coordinator.

Hỗ trợ tùy khả năng của `ffmpeg`, ví dụ:

```text
MP3 URL
AAC stream
FLAC URL
radio stream
HLS .m3u8
```

Không phải URL trang web HTML thông thường.

---

## 26. URL có dấu tiếng Việt / Unicode

Có thể truyền trực tiếp:

```bash
python3 vbot_multiroom_controller.py play tang_1 \
    --source "http://192.168.14.113/assets/sound/Music_Local/Thuyền Quyên.mp3"
```

Engine tự normalize thành dạng percent-encoded:

```text
Thuy%E1%BB%81n%20Quy%C3%AAn.mp3
```

Nếu URL đã encode `%xx` sẵn thì engine tránh encode kép.

Ví dụ các tên hợp lệ:

```text
Thuyền Quyên.mp3
Em Của Ngày Hôm Qua.mp3
Có Chắc Yêu Là Đây.flac
Hãy Trao Cho Anh - Sơn Tùng M-TP.mp3
```

> URL media có thể dùng IP hoặc hostname của server media. Điều này không liên quan tới identity multiroom; các **loa VBot vẫn được định danh bằng device_id/mDNS**, không lưu IP DHCP.

---

## 27. Chỉ phát subset loa trong group

Ví dụ chỉ Phòng Ngủ:

```bash
python3 vbot_multiroom_controller.py play tang_1 \
    --source "/home/pi/Music/bai_hat.mp3" \
    --speaker-id d83add38ef88
```

Nhiều loa:

```bash
python3 vbot_multiroom_controller.py play tang_1 \
    --source "/home/pi/Music/bai_hat.mp3" \
    --speaker-id 88a29e061cfa \
    --speaker-id d83add38ef88
```

---

## 28. Status

```bash
python3 vbot_multiroom_controller.py status
```

Status có thể gồm:

```text
state
group_id
file/source
stream_id
started_at
finished_at
duration_seconds
group_volume
speakers
coordinator_host
remote_control
```

Trạng thái chính:

```text
idle
starting
playing
paused
finished
stopped
error
```

---

## 29. Pause

```bash
python3 vbot_multiroom_controller.py pause
```

Pause không restart stream.

Receiver vẫn giữ sync/timeline sống.

---

## 30. Resume

```bash
python3 vbot_multiroom_controller.py resume
```

---

## 31. Stop

```bash
python3 vbot_multiroom_controller.py stop
```

Stop đúng cách sẽ:

```text
dừng ffmpeg/source
dừng UDP sender
gửi stop_stream tới receiver
giữ controller service chạy
```

Không dùng `Ctrl+C` để điều khiển playback.

---

# PHẦN E — VOLUME / MUTE

## 32. Volume toàn phiên/group 0–100

```bash
python3 vbot_multiroom_controller.py volume 50
```

Kết quả:

```text
tất cả loa đang tham gia = 50
group_volume             = 50
```

`group_volume` cũng là default cho loa được add vào sau trong phiên hiện tại.

---

## 33. Volume riêng một loa

Phòng Ngủ = 20:

```bash
python3 vbot_multiroom_controller.py volume 20 \
    --speaker-id d83add38ef88
```

Phòng Khách = 70:

```bash
python3 vbot_multiroom_controller.py volume 70 \
    --speaker-id 88a29e061cfa
```

---

## 34. Volume nhiều loa cụ thể

```bash
python3 vbot_multiroom_controller.py volume 40 \
    --speaker-id 88a29e061cfa \
    --speaker-id d83add38ef88
```

---

## 35. Mute riêng một loa

```bash
python3 vbot_multiroom_controller.py mute \
    --speaker-id d83add38ef88
```

Mute không đổi giá trị volume.

Ví dụ:

```text
volume = 20
muted  = true
```

---

## 36. Unmute

```bash
python3 vbot_multiroom_controller.py unmute \
    --speaker-id d83add38ef88
```

Loa quay lại volume trước mute.

---

## 37. Khác nhau giữa volume 0 và mute

```bash
python3 vbot_multiroom_controller.py volume 0 \
    --speaker-id d83add38ef88
```

nghĩa là:

```text
volume = 0
muted  = false
```

Còn:

```bash
python3 vbot_multiroom_controller.py mute \
    --speaker-id d83add38ef88
```

có thể giữ:

```text
volume = 50
muted  = true
```

Sau `unmute` sẽ trở lại 50.

---

# PHẦN F — ADD / REMOVE LOA TRONG KHI ĐANG PHÁT

## 38. Remove một loa mà không dừng các loa khác

```bash
python3 vbot_multiroom_controller.py remove-speaker \
    --speaker-id d83add38ef88
```

Ví dụ:

```text
Phòng Khách -> tiếp tục phát
Phòng Ngủ   -> dừng
```

Group lưu trong JSON **không bị sửa**.

---

## 39. Remove nhiều loa

```bash
python3 vbot_multiroom_controller.py remove-speaker \
    --speaker-id d83add38ef88 \
    --speaker-id abcdef123456
```

Nếu remove loa cuối cùng, controller có thể kết thúc phiên vì không còn target.

---

## 40. Add loa lại giữa bài — Live Join

```bash
python3 vbot_multiroom_controller.py add-speaker \
    --speaker-id d83add38ef88
```

Receiver mới join tại sequence hiện tại:

```text
join_live=True
Live join stream <id> tai seq=<current_seq>
```

Không restart bài nhạc và không đổi `stream_id` của các loa đang phát.

---

## 41. Add nhiều loa

```bash
python3 vbot_multiroom_controller.py add-speaker \
    --speaker-id d83add38ef88 \
    --speaker-id abcdef123456
```

---

## 42. Cho phép thử hostname nếu discovery tạm không thấy

```bash
python3 vbot_multiroom_controller.py add-speaker \
    --speaker-id d83add38ef88 \
    --allow-undiscovered
```

---

# PHẦN G — MESH CONTROL / ĐIỀU KHIỂN CHÉO

## 43. Nguyên tắc

Mỗi stream chỉ có **một coordinator/source**.

Nhưng bất kỳ VBot đang tham gia stream đều có thể gửi:

```text
status
pause
resume
stop
volume
mute
unmute
add-speaker
remove-speaker
```

tới coordinator qua mDNS + TCP Control.

Ví dụ:

```text
Phòng Khách = coordinator
Phòng Ngủ   = receiver
```

Đứng trên Phòng Ngủ vẫn chạy được:

```bash
python3 vbot_multiroom_controller.py pause
```

Controller sẽ route tới:

```text
vbot-88a29e061cfa.local
```

nếu Phòng Khách là coordinator.

---

## 44. Runtime route state

Daemon ghi metadata route tại:

```text
/tmp/vbot_multiroom_route.json
```

Kiểm tra:

```bash
cat /tmp/vbot_multiroom_route.json
```

Ví dụ ở Phòng Ngủ:

```json
{
  "version": 1,
  "active": true,
  "stream_id": 123456789,
  "coordinator_host": "vbot-88a29e061cfa.local",
  "last_stream_id": 123456789,
  "last_coordinator_host": "vbot-88a29e061cfa.local"
}
```

Điểm quan trọng:

```text
coordinator_host
```

phải là VBot thật sự khởi tạo source.

---

## 45. Controller start sau khi nhạc đã phát

Được hỗ trợ.

Ví dụ Phòng Khách phát trước.

Sau đó mới chạy trên Phòng Ngủ:

```bash
python3 vbot_multiroom_controller.py serve
```

Rồi:

```bash
python3 vbot_multiroom_controller.py status
python3 vbot_multiroom_controller.py pause
python3 vbot_multiroom_controller.py resume
python3 vbot_multiroom_controller.py volume 40
```

Controller Phòng Ngủ sẽ đọc route runtime và forward về coordinator.

---

## 46. Loa vừa remove vẫn có thể add chính nó lại

Phòng Ngủ đã bị remove nhưng vẫn nhớ:

```text
last_stream_id
last_coordinator_host
```

Tại chính Phòng Ngủ:

```bash
python3 vbot_multiroom_controller.py add-speaker \
    --speaker-id d83add38ef88
```

Coordinator sẽ kiểm tra `stream_id` để tránh điều khiển nhầm một phiên mới.

---

# PHẦN H — LỆNH TEST TRỰC TIẾP ENGINE

> Các lệnh sau dùng debug/test. Playback production nên đi qua controller.

## 47. Phát trực tiếp bằng engine

```bash
python3 vbot_multiroom.py play \
    --file "/home/pi/Music/bai_hat.mp3" \
    --speaker-id 88a29e061cfa \
    --speaker-id d83add38ef88
```

Engine mới cũng chấp nhận URL qua `--file`, nhưng controller vẫn là đường khuyến nghị.

---

## 48. Chỉ một loa

```bash
python3 vbot_multiroom.py play \
    --file "/home/pi/Music/bai_hat.mp3" \
    --speaker-id 88a29e061cfa
```

---

## 49. Chỉ định coordinator hostname thủ công — debug

```bash
python3 vbot_multiroom.py play \
    --file "/home/pi/Music/bai_hat.mp3" \
    --speaker-id 88a29e061cfa \
    --speaker-id d83add38ef88 \
    --coordinator-host vbot-88a29e061cfa.local
```

Thông thường không cần vì engine tự suy ra coordinator local.

---

# PHẦN I — GROUP PLAY LEGACY / TEST

## 50. Group Manager play

Lệnh này vẫn tồn tại:

```bash
python3 vbot_multiroom_group.py play tang_1 \
    --file "/home/pi/Music/bai_hat.mp3"
```

Subset:

```bash
python3 vbot_multiroom_group.py play tang_1 \
    --file "/home/pi/Music/bai_hat.mp3" \
    --speaker-id d83add38ef88
```

Nhưng khuyến nghị dùng:

```bash
vbot_multiroom_controller.py play
```

vì controller mới giữ state và hỗ trợ đầy đủ control realtime.

---

# PHẦN J — AUDIO / CLOCK LOG

## 51. Log prepare stream

Ví dụ:

```text
Stream 985370628 prepared |
clock offset=443651262.775 ms |
RTT=2.108 ms |
clock samples=10/12 discard=2 |
ALSA=default |
join_live=False |
volume=100 |
muted=False
```

Offset monotonic có thể rất lớn giữa hai Pi vì hai máy boot khác thời điểm. Điều quan trọng là độ ổn định/delta, không phải trị tuyệt đối.

---

## 52. Clock resync bình thường

```text
Clock resync stream ... |
offset=... |
delta=-0.129 ms |
RTT=2.340 ms |
valid=6/7 discard=1
```

---

## 53. Clock sample xấu bị bỏ

```text
Clock resync SKIP ...
```

hoặc:

```text
Clock resync REJECT ...
```

Đây không nhất thiết là lỗi playback. Filter cố tình giữ offset cũ khi sample mới không đáng tin cậy.

---

## 54. Live join

```text
join_live=True
Live join stream 2090688492 tai seq=7937
```

---

## 55. Audio stats

Engine có thống kê jitter/ALSA định kỳ, ví dụ:

```text
Audio stats stream ... |
recv=...
missing=...
late_drop=...
overflow_drop=...
buffer=...
seq=... |
alsa_slow=...
alsa_max=... ms
```

Đây là log quan trọng khi debug mất tiếng.

---

## 56. Jitter Buffer

Packet cũ hơn `playback_seq` bị drop, tránh buffer stale đầy làm stream im lặng.

Các metric:

```text
late_drop
overflow_drop
missing
buffer
```

---

## 57. Audio packet gap

Nếu packet hụt tạm thời, receiver giữ stream bằng silence thay vì tự chết ngay.

Ngưỡng hiện tại:

```text
warning  = 2 giây
failsafe = 15 giây
```

---

# PHẦN K — ALSA DEBUG

## 58. Xem card playback

```bash
aplay -l
```

Xem PCM name:

```bash
aplay -L
```

---

## 59. Kiểm tra process đang giữ playback device

```bash
sudo fuser -v /dev/snd/pcm*C*D*p 2>/dev/null
```

Nếu Shairport/Media Player đang chiếm device, lần test có thể phải dừng process đó hoặc sau này tích hợp Audio Output Manager của VBot.

---

## 60. Chọn ALSA device khác

Ví dụ:

```bash
python3 vbot_multiroom.py daemon \
    --name "VBot Phòng Khách" \
    --alsa-device plughw:CARD=Device,DEV=0
```

---

# PHẦN L — SOURCE URL

## 61. URL timeout/reconnect

Trong config:

```python
"url_timeout_seconds": 15,
"url_reconnect": True,
```

`ffmpeg` sẽ được bật reconnect cho HTTP/HTTPS.

---

## 62. URL Unicode được normalize trong engine

Ví dụ input:

```text
http://server/Music/Thuyền Quyên.mp3
```

engine đưa tới `ffmpeg` dưới dạng:

```text
http://server/Music/Thuy%E1%BB%81n%20Quy%C3%AAn.mp3
```

---

## 63. Live radio và URL không có điểm kết thúc

Một radio/live stream có thể chạy vô hạn cho tới khi:

```bash
python3 vbot_multiroom_controller.py stop
```

File MP3/FLAC thông thường sẽ tự kết thúc khi `ffmpeg` hết input.

---

# PHẦN M — PLAYBACK FINISHED

## 64. File phát hết tự nhiên

Controller phân biệt:

```text
finished = file phát hết tự nhiên
stopped  = người dùng chủ động stop
error    = lỗi playback
```

Expected controller log:

```text
Playback finished |
stream=<stream_id> |
file=<source> |
duration=<seconds>s
```

Sau đó:

```bash
python3 vbot_multiroom_controller.py status
```

sẽ phản ánh state phù hợp.

---

# PHẦN N — QUY TRÌNH TEST ĐẦY ĐỦ

## 65. Bước 1 — start daemon cả hai loa

Phòng Khách:

```bash
python3 vbot_multiroom.py daemon \
    --name "VBot Phòng Khách" \
    --alsa-device default
```

Phòng Ngủ:

```bash
python3 vbot_multiroom.py daemon \
    --name "VBot Phòng Ngủ" \
    --alsa-device default
```

---

## 66. Bước 2 — start controller trên source

```bash
python3 vbot_multiroom_controller.py serve
```

---

## 67. Bước 3 — discovery

```bash
python3 vbot_multiroom_group.py devices
```

---

## 68. Bước 4 — group

```bash
python3 vbot_multiroom_group.py show tang_1
```

Nếu chưa có:

```bash
python3 vbot_multiroom_group.py create \
    --id tang_1 \
    --name "Tầng 1" \
    --member 88a29e061cfa \
    --member d83add38ef88
```

---

## 69. Bước 5 — play

```bash
python3 vbot_multiroom_controller.py play tang_1 \
    --source "/home/pi/Music/bai_hat.mp3"
```

hoặc URL:

```bash
python3 vbot_multiroom_controller.py play tang_1 \
    --source "http://192.168.14.113/assets/sound/Music_Local/Thuyền Quyên.mp3"
```

---

## 70. Bước 6 — status

```bash
python3 vbot_multiroom_controller.py status
```

---

## 71. Bước 7 — volume

```bash
python3 vbot_multiroom_controller.py volume 50
```

Riêng Phòng Ngủ:

```bash
python3 vbot_multiroom_controller.py volume 20 \
    --speaker-id d83add38ef88
```

---

## 72. Bước 8 — mute/unmute

```bash
python3 vbot_multiroom_controller.py mute \
    --speaker-id d83add38ef88
```

```bash
python3 vbot_multiroom_controller.py unmute \
    --speaker-id d83add38ef88
```

---

## 73. Bước 9 — remove/add live

```bash
python3 vbot_multiroom_controller.py remove-speaker \
    --speaker-id d83add38ef88
```

Sau vài giây:

```bash
python3 vbot_multiroom_controller.py add-speaker \
    --speaker-id d83add38ef88
```

Không được restart stream.

---

## 74. Bước 10 — pause/resume

```bash
python3 vbot_multiroom_controller.py pause
```

```bash
python3 vbot_multiroom_controller.py resume
```

---

## 75. Bước 11 — mesh control từ Phòng Ngủ

Trên Phòng Ngủ:

```bash
cat /tmp/vbot_multiroom_route.json
```

sau đó:

```bash
python3 vbot_multiroom_controller.py status
```

```bash
python3 vbot_multiroom_controller.py volume 40
```

```bash
python3 vbot_multiroom_controller.py pause
```

```bash
python3 vbot_multiroom_controller.py resume
```

Các lệnh phải tự forward về coordinator hiện tại.

---

## 76. Bước 12 — stop

```bash
python3 vbot_multiroom_controller.py stop
```

---

# PHẦN O — FILE RUNTIME / DEBUG

## 77. Unix socket controller

```text
/tmp/vbot_multiroom_controller.sock
```

Có thể override:

```bash
export VBOT_MULTIROOM_CONTROLLER_SOCKET=/tmp/my_controller.sock
```

---

## 78. Route state

```text
/tmp/vbot_multiroom_route.json
```

Có thể override:

```bash
export VBOT_MULTIROOM_ROUTE_STATE=/tmp/my_multiroom_route.json
```

---

## 79. Group state

```text
multiroom_groups.json
```

Group được lưu lâu dài, khác với `/tmp/...` chỉ là runtime state.

---

# PHẦN P — FILE NÀO PHẢI CHẠY?

## 80. `vbot_mdns.py`

Không cần chạy `advertise` riêng khi:

```bash
vbot_multiroom.py daemon
```

đang chạy, vì daemon đã tự publish mDNS.

Dùng `vbot_mdns.py` chủ yếu cho:

```text
identity
discover
resolve
debug
```

---

## 81. `vbot_multiroom.py`

**Bắt buộc chạy daemon trên mọi loa VBot** muốn tham gia Multiroom.

```bash
python3 vbot_multiroom.py daemon ...
```

---

## 82. `vbot_multiroom_controller.py`

Khuyến nghị chạy `serve` trên mọi VBot:

```bash
python3 vbot_multiroom_controller.py serve
```

Đặc biệt bắt buộc trên VBot muốn trở thành source/coordinator khi gọi `play`.

---

## 83. `vbot_multiroom_group.py`

Không phải daemon.

Chỉ chạy khi cần:

```text
devices
create
list
show
rename
add
remove
set-members
delete
```

---

## 84. `vbot_multiroom_config.py`

Không chạy trực tiếp.

Được import bởi engine/controller.

---

# PHẦN Q — CÁC HELP COMMAND

## 85. Engine help

```bash
python3 vbot_multiroom.py --help
```

```bash
python3 vbot_multiroom.py daemon --help
python3 vbot_multiroom.py play --help
python3 vbot_multiroom.py ping --help
python3 vbot_multiroom.py discover --help
python3 vbot_multiroom.py clock-test --help
```

---

## 86. Controller help

```bash
python3 vbot_multiroom_controller.py --help
```

```bash
python3 vbot_multiroom_controller.py serve --help
python3 vbot_multiroom_controller.py play --help
python3 vbot_multiroom_controller.py pause --help
python3 vbot_multiroom_controller.py resume --help
python3 vbot_multiroom_controller.py add-speaker --help
python3 vbot_multiroom_controller.py remove-speaker --help
python3 vbot_multiroom_controller.py volume --help
python3 vbot_multiroom_controller.py mute --help
python3 vbot_multiroom_controller.py unmute --help
python3 vbot_multiroom_controller.py stop --help
python3 vbot_multiroom_controller.py status --help
```

---

## 87. Group help

```bash
python3 vbot_multiroom_group.py --help
```

```bash
python3 vbot_multiroom_group.py devices --help
python3 vbot_multiroom_group.py create --help
python3 vbot_multiroom_group.py list --help
python3 vbot_multiroom_group.py show --help
python3 vbot_multiroom_group.py rename --help
python3 vbot_multiroom_group.py add --help
python3 vbot_multiroom_group.py remove --help
python3 vbot_multiroom_group.py set-members --help
python3 vbot_multiroom_group.py delete --help
python3 vbot_multiroom_group.py play --help
```

---

## 88. mDNS help

```bash
python3 vbot_mdns.py --help
```

```bash
python3 vbot_mdns.py identity --help
python3 vbot_mdns.py advertise --help
python3 vbot_mdns.py discover --help
python3 vbot_mdns.py resolve --help
```

---

# PHẦN R — LƯU Ý TÍCH HỢP VÀO VBOT

## 89. Không lưu IP của loa

Nên lưu:

```json
{
  "members": [
    "88a29e061cfa",
    "d83add38ef88"
  ]
}
```

Không nên lưu:

```json
{
  "ip": "192.168.x.x"
}
```

---

## 90. API Python sau này

Nên để Media Player của VBot gọi controller/module trực tiếp thay vì shell CLI.

Concept:

```python
play_multiroom(
    source="/home/pi/Music/song.mp3",
    group_id="tang_1"
)
```

hoặc:

```python
play_multiroom(
    source="https://server/song.mp3",
    group_id="tang_1"
)
```

---

## 91. Audio source và audio output là hai lớp riêng

```text
Local file / URL / Radio / Assistant / TTS
                 │
                 ▼
             Coordinator
                 │
                 ▼
             PCM Stream
                 │
        ┌────────┴────────┐
        ▼                 ▼
      VBot A            VBot B
```

Shairport/AirPlay có thể được thêm như một source khác sau này mà không thay engine sync.

---

## 92. Các mục nên hoàn thiện tiếp

Trước khi tích hợp production hoàn toàn vào VBot:

```text
1. systemd cho daemon/controller trên mọi VBot
2. coordinator conflict / arbitration
3. seek / position / duration
4. next / previous / playlist
5. policy riêng cho live radio
6. authentication/token cho Control Layer LAN
7. persistent per-speaker default volume
8. codec Opus/FLAC nếu số loa tăng nhiều
9. Audio Output Manager để tránh ALSA conflict với Shairport/Media Player
10. API/UI VBot cho group, speaker, volume và playback
```

---

# Quick Reference

```bash
# Daemon
python3 vbot_multiroom.py daemon --name "VBot Phòng Khách" --alsa-device default

# Controller
python3 vbot_multiroom_controller.py serve

# Devices
python3 vbot_multiroom_group.py devices

# Group
python3 vbot_multiroom_group.py show tang_1

# Play local
python3 vbot_multiroom_controller.py play tang_1 \
    --source "/home/pi/Music/bai_hat.mp3"

# Play URL Unicode
python3 vbot_multiroom_controller.py play tang_1 \
    --source "http://192.168.14.113/assets/sound/Music_Local/Thuyền Quyên.mp3"

# Status
python3 vbot_multiroom_controller.py status

# Pause / Resume
python3 vbot_multiroom_controller.py pause
python3 vbot_multiroom_controller.py resume

# Group volume
python3 vbot_multiroom_controller.py volume 50

# Speaker volume
python3 vbot_multiroom_controller.py volume 20 \
    --speaker-id d83add38ef88

# Mute / Unmute
python3 vbot_multiroom_controller.py mute \
    --speaker-id d83add38ef88

python3 vbot_multiroom_controller.py unmute \
    --speaker-id d83add38ef88

# Remove / Add live
python3 vbot_multiroom_controller.py remove-speaker \
    --speaker-id d83add38ef88

python3 vbot_multiroom_controller.py add-speaker \
    --speaker-id d83add38ef88

# Stop
python3 vbot_multiroom_controller.py stop
```

---

**Runtime directory đề xuất:**

```text
/home/pi/VBot_Offline/resource/multiroom_audio
```

**Multiroom device addressing:**

```text
device_id -> vbot-<device_id>.local -> mDNS -> IP hiện tại
```

**Không lưu IP DHCP của loa trong group/config.**
