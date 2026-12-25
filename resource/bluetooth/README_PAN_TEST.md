# Bluetooth PAN: lấy Internet từ điện thoại

PAN dùng chung adapter, tên Bluetooth và thiết bị đã ghép đôi với Bluetooth âm thanh. Không cần đổi tên loa hoặc ghép đôi lần nữa nếu điện thoại đã được ghép đôi.

Bản thử trên loa .175 dùng NetworkManager có sẵn; không thay cấu hình BlueALSA, AirPlay hay ALSA.

## Quản lý qua WebUI

### Thiết bị mới — cài lần đầu

1. Cập nhật đầy đủ mã nguồn WebUI và `resource/bluetooth/pan_manager.py`, cùng thư mục `resource/wifi_manager`.
2. Cho loa truy cập Internet bằng Wi-Fi/Ethernet, cấu hình tài khoản SSH trong VBot.
3. Mở **Command → Bluetooth PAN — Cài đặt / Kiểm tra**, nhấn cài đặt. Bộ cài kiểm tra NetworkManager đang hoạt động, chỉ cài `bluez`/`python3-dbus` khi thiếu, nạp BNEP và cấu hình nạp lại sau reboot, chuẩn bị script chống phát AP nhầm. Không nâng cấp các gói Bluetooth đã có và không restart NetworkManager. FAQ có mục **Bluetooth PAN — Cài đặt và chia sẻ Internet từ điện thoại** gồm cả cách chạy file và cài thủ công.
4. Bật **Kích hoạt Bluetooth PAN**, ghép đôi điện thoại, bật chia sẻ mạng rồi chọn **Kết nối PAN**. Tùy chọn tự kết nối được đặt riêng cho từng điện thoại.

Cũng có thể chạy thủ công:

```bash
cd /home/pi/VBot_Offline
sudo python3 resource/bluetooth/pan_manager.py install
```

Bộ cài có thể chạy lại: giữ nguyên chính sách bật/tắt và hồ sơ điện thoại đã có. Thiết bị cài mới chưa có chính sách sẽ mặc định tắt PAN. Nếu thiết bị chưa dùng NetworkManager, bộ cài báo rõ và dừng; không tự thay cơ chế quản lý Wi-Fi. Dấu cài hoàn tất ở `/var/lib/vbot-pan/installed.json`.

Mở **Mạng Bluetooth PAN** trong menu, ngay dưới **Wifi Network**, hoặc mở `Bluetooth_PAN.php`. Trang hiển thị tên Bluetooth dùng chung, điện thoại đã ghép đôi, hồ sơ PAN, IP Bluetooth và đường mạng đang ưu tiên. Có thể kết nối, ngắt PAN và bật/tắt tự kết nối mà không chạy VBot.

Trang tải trạng thái khi mở, nhấn Làm mới hoặc sau thao tác; không tự cập nhật định kỳ. **Kiểm tra Internet qua PAN** chỉ chạy khi nhấn nút: ping gateway, gửi DNS qua socket gắn với `bnep`, rồi HTTPS gắn với giao diện đó và IP vừa phân giải. Không dùng kết quả Internet đi qua Wi-Fi. Kết quả ghi thời điểm đo, giữ tối đa 5 phút và bỏ khi giao diện được tạo lại. Ping không phản hồi chưa đủ kết luận mất mạng; điện thoại có thể chặn ICMP. DNS thử qua gateway điện thoại, có dự phòng 1.1.1.1 riêng cho phép đo; không thay DNS hệ thống.

Script Wi-Fi V2 tiếp tục dò Wi-Fi đã lưu có bật tự kết nối khi PAN đang dùng, chỉ thử các mạng nhìn thấy, không tắt radio Wi-Fi/PAN và không tự reboot. Khi PAN còn gateway thì không phát AP, kể cả gateway không trả lời ping. Nếu mất toàn bộ mạng, AP cấu hình vẫn có thể hoạt động. Việc thử mất Wi-Fi thật hoặc reboot cần thực hiện khi có cách truy cập dự phòng.

Kết nối lần đầu giữ tự kết nối ở trạng thái tắt; bật riêng nếu cần. Ngắt PAN sẽ tắt tự kết nối để tránh nối lại ngay. Không ngắt PAN khi chỉ đang truy cập WebUI qua IP Bluetooth nếu chưa có đường truy cập khác.

Công tắc **Kích hoạt Bluetooth PAN** bật/tắt chung quyền sử dụng mạng Bluetooth. Khi tắt, NetworkManager ngừng quản lý các thiết bị mạng Bluetooth; không tắt adapter, BlueZ hay BlueALSA, nên Bluetooth âm thanh vẫn hoạt động. Các lựa chọn tự kết nối theo điện thoại được giữ để dùng khi bật lại. Chính sách nằm ở `/etc/NetworkManager/conf.d/90-vbot-pan.conf`, được nạp lại không restart NetworkManager và có hiệu lực sau reboot. Chưa có chính sách này thì giữ hành vi PAN hiện tại.

Cần NetworkManager, BlueZ, `python3-dbus`, PHP SSH2 và tài khoản SSH cấu hình trong VBot có quyền chạy `sudo -n python3`, như cơ chế quản trị Wi-Fi hiện tại. Không cấp thêm quyền sudo cho Apache. Không tự cài hoặc chuyển trình quản lý Wi-Fi khi máy chưa dùng NetworkManager. Kết nối/bật tự kết nối sẽ kiểm tra và cập nhật script tự phát AP đã biết của VBot, có sao lưu tại `/home/pi/VBot_AEC3/pan_backups` nếu cần sửa.

## Tương thích với dịch vụ tự phát AP

Cần dùng bản mới của `resource/wifi_manager/start-wifi-connect.sh` tại `/home/pi/start-wifi-connect.sh` nếu dịch vụ `wifi-connect.service` đang chạy file đó. Script cũ ghép các gateway mặc định thành một chuỗi khi Wi-Fi và PAN cùng kết nối, khiến kiểm tra ping thất bại và phát AP nhầm.

Bản V4 phân biệt Wi-Fi router với AP của chính loa. Không có Wi-Fi router thì vẫn phát AP cấu hình, kể cả khi PAN đã có Internet. Script thử lại Wi-Fi đã lưu theo chu kỳ, không reboot hoặc tắt radio. Bộ cài sao lưu và cập nhật script đang chạy, rồi restart riêng `wifi-connect.service` nếu cần; không restart NetworkManager hoặc Bluetooth.

## Chính sách tự kết nối mới

- **Auto VBot**: Wi-Fi router có địa chỉ thì không dùng PAN; mất Wi-Fi thì tự dùng PAN của điện thoại đang kết nối Bluetooth. Có Wi-Fi trở lại thì ngắt PAN. Đây là mặc định cho thiết bị chưa đặt chế độ.
- **Bật**: tự kết nối PAN khi điện thoại kết nối Bluetooth, kể cả khi Wi-Fi hoạt động.
- **Tắt**: không tự kết nối; vẫn cho kết nối PAN thủ công. Muốn ngắt ngay thì dùng nút **Ngắt PAN** (đồng thời đặt chế độ Tắt).

Chế độ từng điện thoại lưu tại `/var/lib/vbot-pan/devices.json`; công tắc PAN chung vẫn có ưu tiên cao nhất. Hồ sơ cũ có `connection.autoconnect=yes` được chuyển sang Bật để giữ lựa chọn trước đó. Bộ quản lý tắt tự kết nối độc lập của NetworkManager trên hồ sơ PAN, sau đó tự quản lý theo chế độ đã lưu.

Sau khi cập nhật mã nguồn, chạy lại bộ cài để có timer chính sách và script mới:

```bash
cd /home/pi/VBot_Offline
sudo python3 resource/bluetooth/pan_manager.py install
systemctl status vbot-pan-policy.timer --no-pager
```

Timer đối chiếu khoảng mỗi 10 giây, độc lập VBot/WebUI. Thử kết nối thất bại được giãn thời gian chờ; trạng thái thử lại nằm trong `/run` (RAM). Một lượt chỉ thử kích hoạt một điện thoại, ưu tiên giữ điện thoại Auto đang cấp mạng nếu có nhiều thiết bị kết nối.

## Điện thoại

- iPhone: bật dữ liệu di động, Bluetooth và Điểm truy cập cá nhân / Cho phép người khác kết nối. Lần đầu thử nên giữ trang này mở.
- Android: bật dữ liệu di động và Chia sẻ kết nối qua Bluetooth (tên mục tùy máy).

Chỉ kết nối Bluetooth âm thanh chưa đủ để có Internet.

## Xem và kết nối hồ sơ

```bash
nmcli -f NAME,UUID,TYPE connection show
```

Chọn UUID của hồ sơ bluetooth loại `panu`, thay `UUID_HO_SO` bên dưới bằng UUID đó:

```bash
sudo nmcli connection modify uuid UUID_HO_SO connection.autoconnect no ipv4.route-metric 1800 ipv6.route-metric 1800
sudo nmcli --wait 25 connection up uuid UUID_HO_SO
ip -brief addr
ip route
```

Metric 1800 để ưu tiên Wi-Fi đang dùng metric thấp hơn. Khi dùng chính sách VBot, chọn Auto VBot/Bật/Tắt trên WebUI thay vì sửa `connection.autoconnect` bằng nmcli. Auto VBot tự ngắt PAN khi có Wi-Fi; chọn Bật nếu muốn giữ hai kết nối. Điện thoại vẫn cần cho phép chia sẻ mạng. Trong thời gian AP cấu hình đang chạy, cổng 80 dùng cho captive portal wifi-connect theo cơ chế hiện có của loa.

Kiểm tra Internet trực tiếp qua giao diện PAN (thường là `bnep0`):

```bash
ping -I bnep0 -c 3 1.1.1.1
curl --interface bnep0 --connect-timeout 10 --max-time 20 -I https://example.com
```

Không tắt Wi-Fi qua SSH để thử nếu chưa có cách truy cập dự phòng. Cần thử thêm nhận IP, DNS, kết nối lại và phát nhạc Bluetooth đồng thời trước khi đưa vào bản phát hành.

## Dừng thử

```bash
sudo python3 /home/pi/VBot_Offline/resource/bluetooth/pan_manager.py disconnect --mac 08:87:C7:DB:05:5C
```

Thay MAC ví dụ bằng MAC điện thoại của bạn. Lệnh ngắt lưu chế độ Tắt để timer không tự nối lại. Có thể tắt toàn bộ PAN bằng công tắc chung trên WebUI.
