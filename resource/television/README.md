# VBot Smart TV

VBot điều khiển thiết bị trong mạng LAN trực tiếp. Không cài service systemd riêng. Tính năng Beta mặc định tắt. Mở Config.php để bật, sau đó vào VBot Smart TV (Beta) để quét và ghép đôi. Khả năng phát YouTube qua Cast phụ thuộc vào ứng dụng trên TV.

## Cài đặt

Chạy bằng tài khoản đang chạy VBot, ví dụ pi. Dùng Python hệ thống từ 3.9 trên Linux có iproute2.

```bash
cd ~/VBot_Offline
bash resource/television/install_television.sh --check
```

Chỉ chạy dòng tương ứng nếu cần. Kiểm tra bằng --check chỉ cho biết có gói, chưa chứng nhận model TV.

```bash
bash resource/television/install_television.sh discovery
bash resource/television/install_television.sh android_tv
bash resource/television/install_television.sh google_cast
bash resource/television/install_television.sh samsung
bash resource/television/install_television.sh lg_webos
```

Các thư viện tùy chọn nằm ở ~/.local/share/vbot/television. Android TV dùng tiến trình Python con khi kết nối để nạp protobuf riêng, đóng theo phiên TV. Không nâng protobuf của Google Speech hoặc Google AI. Sony và DLNA dùng aiohttp sẵn có của VBot. IR cần thiết lập VBot One Hub và IR nội bộ trước.

## Kết nối lần đầu

1. Bật TV và kết nối cùng LAN với loa. Không dùng mạng khách cách ly thiết bị. Mở Config.php → VBot Smart TV → bật điều khiển → lưu và khởi động lại VBot.
2. Mở Television.php → Quét TV. Nếu multicast bị chặn, dùng Thêm thủ công. Quét mDNS và SSDP chỉ cho biết ứng viên. DLNA có thể là đầu nhận nhạc. Google Home Mini và đầu Cast chỉ phát âm thanh được lọc khỏi kết quả Cast.
3. Xác minh IP, đặt tên “Tivi phòng ngủ”, thêm biệt danh “TV tầng hai”. Chọn nhiều giao thức nếu cùng TV. Tên phòng để quản lý, dùng tên hoặc biệt danh trong câu lệnh. Dùng IP cố định qua DHCP nếu có thể. Khi IP thay đổi hãy quét, kiểm tra kỹ và lưu lại, sau đó ghép lại.
4. Chọn TV đã lưu, chọn một giao thức cụ thể và ghép đôi. Android TV Remote v2 yêu cầu nhập PIN trên TV trong 90 giây với VBot và API đang chạy. Samsung dùng WebSocket TLS cổng 8002. LG webOS và Samsung cần chấp thuận trên màn hình. Sony dùng PSK của IP Control trên LAN tin cậy. DLNA và Cast không cần bấm ghép đôi.
5. Thử Trạng thái rồi thử lệnh. Một số model không hỗ trợ hết nút. Nhấn Đóng kết nối để giải phóng phiên. Quên TV xóa khóa ghép đôi đã lưu tại loa. Có thể cần thu hồi quyền trên TV.
6. Sao chép ID TV vào mục mặc định ở Config.php nếu có nhiều TV. Để trống nếu muốn nêu rõ từng tên. Khi không có đích rõ ràng và có nhiều TV, VBot yêu cầu nêu tên. Nói lại đầy đủ câu lệnh.
7. Tìm YouTube theo tên cần khóa Google YouTube Data API trong cấu hình media_player.youtube.google_apis_key. Có thể dùng trực tiếp ID hoặc liên kết video trên WebUI. TV tự nhận nội dung từ Internet. Không thay đổi đầu ra loa ALSA. MP3 qua Cast hoặc DLNA cần URL trực tiếp mà TV truy cập được.

## Thử bằng giọng nói

- Mở nhạc trẻ remix lên tivi phòng ngủ.
- Tạm dừng trên tivi phòng ngủ.
- Tăng âm lượng tivi phòng ngủ.
- Đặt âm lượng tivi phòng ngủ về 25 phần trăm.
- Tắt tivi phòng ngủ.

Các mẫu câu được phân tích tại loa trước đường AI và bộ nhớ đệm. Chỉ một số lệnh ngắn như “tăng âm lượng”, “tạm dừng”, “bài tiếp theo” dùng lại TV trong thời gian nhớ của lượt đánh thức tại loa. Một yêu cầu khác xóa ngữ cảnh. Cấu hình 0 giây để vô hiệu hóa. Không duy trì ngữ cảnh này giữa các tiến trình CLI.

## API, MQTT và CLI

POST JSON tới /television. Từ máy khác cần bật xác thực API và dùng VBot-API-Key. Quản lý danh sách và ghép đôi qua WebUI cục bộ. MQTT dùng <client_name>/script/television/set, phản hồi tại <client_name>/script/television/state. Không gửi bản tin retained. Chỉ cấp quyền ghi cho tài khoản tin cậy.

```json
{"action":"control","target":"tivi phòng ngủ","command":"youtube","value":"nhạc trẻ remix"}
```

```bash
cd ~/VBot_Offline
python3 resource/television/television_cli.py '{"action":"list"}'
python3 resource/television/television_cli.py '{"action":"scan"}'
python3 resource/television/television_cli.py '{"action":"control","target":"tivi phòng ngủ","command":"status"}'
python3 resource/television/television_cli.py '{"action":"control","target":"tivi phòng ngủ","command":"set_volume","value":25}'
python3 resource/television/television_cli.py '{"action":"pair","id":"THAY_ID","protocol":"android_tv"}'
```

WebUI dùng API nội bộ hoặc PHP SSH2 tới 127.0.0.1 khi VBot dừng. SSH phải là đúng tài khoản Linux chạy loa. Không tự gửi lại khi API timeout. Ghép PIN Android TV khi VBot dừng dùng CLI tương tác. IR phụ thuộc đường điều khiển Hub đang hoạt động.

## Phiên và dữ liệu riêng

- keep_alive mặc định 60 giây, 0 đóng sau từng lệnh, -1 giữ đến lúc VBot dừng, người dùng đóng hoặc kết nối lỗi. CLI kết thúc sau một yêu cầu. Kết nối có thể bị TV đóng sớm. DLNA và Sony gửi HTTP từng lần.
- auto_reconnect thử lại khi mở kết nối gặp lỗi mạng trước khi gửi. Không lặp lệnh cần xác nhận. Wake-on-LAN cần MAC và TV cho phép bật từ chế độ chờ. Nếu bật tùy chọn tự bật, loa gửi gói đánh thức trước khi phát, TV khởi động chậm có thể cần đợi rồi yêu cầu lại.
- verified=false nghĩa là chưa xác nhận được kết quả thực tế. Khi trạng thái không rõ, kiểm tra TV trước khi gửi lại. Một số thiết bị không duy trì phát sau khi đóng phiên.
- ~/.local/state/vbot/television/television_devices.json lưu thiết bị. Các thư mục theo ID chứa khóa. Không sao chép thư mục này vào Git, bản sao công khai hoặc IMG phát hành. Không chmod 0777 thư mục này.
- Để tắt, bỏ chọn Television trong Config.php, lưu và khởi động lại. Không có service Television cần gỡ.
