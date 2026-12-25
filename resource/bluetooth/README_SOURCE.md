# Phát âm thanh sang loa/tai nghe Bluetooth (A2DP Source)

Mở WebUI → **Quản Lý Thiết Bị Bluetooth** (`Bluetooth_Source.php`).

1. Nhấn **Cài đặt / Bật A2DP Source** một lần. Việc này restart BlueALSA và agent nên có thể ngắt nhạc Bluetooth đang phát.
2. Bật chế độ ghép đôi trên loa/tai nghe, nhấn **Quét thiết bị**.
3. Nhấn **Ghép đôi**, sau đó **Kết nối và phát**.
4. Bật **Tự kết nối** nếu muốn tự nối lại thiết bị đã chọn sau reboot/mất kết nối. Không tự ghép đôi thiết bị lạ.
5. **Ngắt** tắt tự kết nối; **Phát về loa VBot** chuyển về loa tích hợp; **Quên** xóa ghép đôi của thiết bị được chỉ định.

Lệnh cài thủ công:

```bash
cd /home/pi/VBot_Offline
sudo python3 resource/bluetooth/source_manager.py install
# Chỉ cần restart bridge sau khi nâng cấp mã playback.py lần đầu:
sudo systemctl restart vbot-multiroom-bridge.service
sudo python3 resource/bluetooth/source_manager.py status
```

Nút cài Source và nút **Fix Bluetooth Về Cấu Hình Mặc Định** trong Command.php đều kiểm tra sửa Wi-Fi/Bluetooth theo phần cứng, có backup trước khi thay đổi. Không tự ngắt Wi-Fi/reboot. Nếu vừa sửa firmware cần chủ động reboot. Xem FAQ → **Sửa Wi-Fi/Bluetooth — Nhạc ra loa Bluetooth bị giật trên Pi Zero 2 W**.

```bash
sudo python3 resource/bluetooth/fix_wifi_bluetooth.py --check
sudo python3 resource/bluetooth/fix_wifi_bluetooth.py --apply
# Khôi phục: thay đường dẫn bằng backup do lệnh --apply vừa in ra
sudo python3 resource/bluetooth/fix_wifi_bluetooth.py --restore /home/pi/VBot_AEC3/bluetooth_coexistence_backups/coexistence_THU_MUC_BACKUP
# Nếu chỉ cài Source, không sửa firmware:
sudo python3 resource/bluetooth/source_manager.py install --skip-coexistence
```

Chỉ hỗ trợ model Zero 2 W khi nhận diện đúng chip BCM43430/1 hoặc /2 và file firmware tương ứng từ log kernel. Không đoán theo IMG I2S/WM8960. Trường hợp không nhận diện được sẽ bỏ qua. Backup tại `/home/pi/VBot_AEC3/bluetooth_coexistence_backups/`; thao tác `--restore` kiểm tra checksum và chip trước khi khôi phục, đồng thời backup trạng thái trước khôi phục. Tham số có thể giảm thông lượng Wi-Fi; cần thử trên phần cứng thật.

Source dùng chung tên/adapter BlueZ với Sink và PAN. Installer giữ các tham số BlueALSA hiện tại và thêm profile Source bằng drop-in `/etc/systemd/system/bluealsa.service.d/90-vbot-source.conf`.

Thiết lập riêng lưu tại `/var/lib/vbot-bt-source/settings.json`; trạng thái đầu ra tạm tại `/run/vbot-bt-source.json`. Service `vbot-bt-source.service` chạy độc lập với VBot. Không thay đổi microphone, mixer hoặc `/etc/asound.conf`. Backup agent trước cài đặt nằm trong `/home/pi/VBot_AEC3/bluetooth_source_backups/`.

Đường phát chung hỗ trợ chuyển đầu ra khi đang phát và trở về loa VBot nếu Bluetooth lỗi. EQ vẫn xử lý một lần trước đầu ra. Áp dụng cho nguồn thực sự đi qua bridge/ALSAPlayback với `equalizer=True`; cuộc gọi và các âm báo/TTS phát trực tiếp ngoài đường chung vẫn dùng đầu ra cũ. Chưa thay đổi đầu ra cuộc gọi.

Bluetooth thêm độ trễ không cố định; cần kiểm thử AEC/wake word, chất lượng và đồng thời nhận/phát trên adapter thật. Không coi kiểm tra trạng thái D-Bus là xác nhận đã nghe được âm thanh.

A2DP Source cần kiểm thử trên từng bộ phần cứng. Trên .175 (Zero 2 W, BCM43430/1), nhạc thật đã được xác nhận liền mạch sau sửa Wi-Fi/Bluetooth coexistence và reboot, cả qua bridge/EQ và khi có tải Wi-Fi. Đây chưa phải bảo đảm cho mọi firmware/loa hoặc thử bền nhiều giờ. Trạng thái đầu ra và tự nối lại dùng PCM A2DP Source của BlueALSA, tách khỏi kết nối Bluetooth/PAN. Nhấn Ngắt đầu ra sẽ bỏ chọn loa và tắt tự nối lại, không ngắt PAN. Cài đặt sao lưu agent, service, drop-in và trạng thái service; nếu lỗi sẽ cố phục hồi các thành phần đó và báo rõ nếu hoàn tác chưa đầy đủ.

Khi phát hành bản Python đã build `.so`, cần build lại module root `Bluetooth.py` có cơ chế phân biệt thiết bị nhận và phát. Các script trong `resource/bluetooth` và `resource/vbot_aec3` giữ dạng Python để installer/service chạy được. Không cần build lại thư viện native WebRTC/PJSIP/EQ cho thay đổi này.

## Giới hạn kết nối loa/tai nghe

Trong Bluetooth_Source.php → Thiết lập nâng cao, đặt giới hạn từ 1–7, mặc định 5, rồi nhấn Lưu giới hạn. Cấu hình nằm tại /var/lib/vbot-bt-source/connection_limits.json, giữ sau reboot. Không giới hạn danh sách đã ghép đôi, không giới hạn điện thoại chỉ hỗ trợ A2DP Source nhận nhạc vào VBot. Thiết bị hỗ trợ A2DP Sink và đang kết nối sẽ được tính vào giới hạn.

WebUI chặn kết nối mới khi đầy; dịch vụ vbot-bt-source nhận sự kiện DBus để ngắt kết nối vượt giới hạn từ phía thiết bị, ưu tiên giữ đầu ra đang chọn và các kết nối có trước. Đối chiếu trạng thái đầy đủ mỗi 15 giây làm dự phòng. Không tự ngắt nhạc khi người dùng giảm giới hạn: cần ngắt bớt thiết bị rồi lưu. Chỉ một thiết bị được chọn làm đầu ra phát nhạc; khả năng giữ nhiều kết nối tùy phần cứng, không đồng nghĩa phát đồng thời ra nhiều loa.

## DBus và cập nhật đầu ra qua SSE

Source nghe PropertiesChanged, InterfacesAdded/Removed của BlueZ/BlueALSA và nhận biết hai dịch vụ khởi động lại. Callback chỉ báo có thay đổi; xử lý kết nối chạy ngoài luồng DBus, gộp tín hiệu trong 100 ms và dùng chung khóa với thao tác WebUI. File cấu hình được kiểm tra metadata mỗi giây để nhận các thay đổi không phát sinh tín hiệu Bluetooth.

Nhịp báo sống route vẫn mỗi 3 giây nhưng dùng snapshot đã có, không truy vấn DBus ở mỗi nhịp. Snapshot UI nằm trong RAM tại `/run/vbot-bt-source-status.json`. `Api_HTTP.py` đọc snapshot này và đưa vào luồng SSE all_info hiện có. `index.php` tự cập nhật danh sách đầu ra, tên loa và đầu ra đang chọn; không mở thêm SSE, không gọi PHP/SSH theo từng sự kiện. Select không dựng lại khi thông tin không đổi. Nút làm mới vẫn dùng để dự phòng.

SSE cần VBot chạy. Khi VBot dừng, bridge và Source vẫn hoạt động, WebUI vẫn có thể đọc/chọn đầu ra qua nút làm mới. Sau cập nhật, restart `vbot-bt-source.service` và chạy lại VBot để nạp `Api_HTTP.py`. Khi phát hành bản `.so`, build lại `Api_HTTP.py`; không phải build lại WebRTC/PJSIP/EQ.

Riêng trang `Bluetooth_Source.php` có SSE đọc cùng snapshot RAM qua
`includes/php_ajax/Bluetooth_Source_Events.php`, nên vẫn tự cập nhật khi VBot
dừng. Endpoint kiểm tra đăng nhập, đóng session trước khi stream, gửi thay đổi
và heartbeat; không chạy SSH/DBus hoặc quét thiết bị trong request SSE. Mỗi
phiên stream tối đa 25 giây và trình duyệt tự kết nối lại. Khi rời trang chỉ
đóng EventSource của trang này, không tác động các SSE khác.

Bảng không dựng lại khi snapshot không đổi (bỏ qua timestamp và RSSI). Khi
đang học nút hoặc thực hiện lệnh, giữ snapshot mới nhất và cập nhật sau khi
thao tác kết thúc. Giữ nguyên modal đang sửa và giá trị giới hạn chưa lưu.
# Công tắc A2DP và đồng bộ Home Assistant

Trong **Config.php → Cấu Hình Âm Thanh Volume/Mic, Bluetooth → Bluetooth Adapter** có hai công tắc độc lập:

- `bluetooth.a2dp_sink_active`: nhận nhạc từ điện thoại vào VBot.
- `bluetooth.a2dp_source_active`: phát từ VBot ra loa/tai nghe Bluetooth.

Cấu hình cũ thiếu khóa mặc định bật cả hai. Khi tắt cả hai, VBot không khởi chạy monitor Bluetooth và worker điều khiển âm thanh. Tắt Sink sẽ bỏ luồng nhận/metadata; tắt Source đưa đường phát chung về loa VBot và ngăn tự kết nối đầu ra. Ghép đôi và Bluetooth PAN vẫn độc lập.

Sau khi cập nhật code, dùng **Cài đặt / Bật A2DP Source** một lần để cập nhật agent và dịch vụ chính sách đã cài, rồi khởi động lại VBot. Các lần lưu cấu hình sau được dịch vụ đọc lại; khởi động lại VBot bảo đảm các luồng được dựng theo cấu hình mới, kể cả khi MQTT không bật.

Custom component 1.14.0 thêm tab Bluetooth và chọn đầu ra ngay dưới nguồn phát Media. Trạng thái xác nhận được gửi qua `<client>/bluetooth/state`; lệnh không lưu retained đi qua `<client>/script/bluetooth_output_control/set`. Hai công tắc lưu vào cùng Config.json; chuyển đầu ra dùng cùng bộ điều khiển/khóa với WebUI. Không dùng trạng thái giả lập khi vừa nhấn.

# Chọn điện thoại phát nhạc vào VBot

Trong **Thiết lập nâng cao**, **Giới hạn Điện thoại → VBot** mặc định là **2**, cho phép đặt từ 1 đến 7. Cấu hình được lưu tại `/var/lib/vbot-bt-source/connection_limits.json`, khóa `max_input_connections`; khóa `max_output_connections` vẫn dùng riêng cho loa/tai nghe. Agent tự dùng 2 nếu file/khóa bị thiếu, không đọc được hoặc giá trị không hợp lệ. Thay đổi giới hạn áp dụng cho kết nối mới, không cần restart agent đã cập nhật. Phần cứng có thể không hỗ trợ đồng thời toàn bộ số kết nối đã đặt.

Trong `index.php`, **Chuyển nguồn phát đầu vào** liệt kê `Bluetooth {tên thiết bị}` cho từng điện thoại đang kết nối. Các điện thoại trùng tên sẽ có thêm MAC để phân biệt. Mặc định cho phép hai điện thoại đầu vào, có thể đổi giới hạn trong WebUI; loa/tai nghe đầu ra không nằm trong danh sách này.

Khi đổi điện thoại, VBot chuyển riêng profile âm thanh A2DP và giữ kết nối Bluetooth/PAN của điện thoại còn lại. Nếu điện thoại không hỗ trợ lệnh phát từ xa, hãy bấm phát nhạc trên điện thoại sau khi chọn. Mã `bluetooth_agent.py` và `source_manager.py` mới cần được cập nhật cùng các module VBot; cài lại qua nút **Cài đặt / Bật A2DP Source** để cập nhật agent hệ thống.

