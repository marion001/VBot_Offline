# VBot Smart TV

VBot điều khiển thiết bị trong mạng LAN trực tiếp. Không cài service systemd riêng. Tính năng Beta mặc định tắt. Mở Config.php để bật, sau đó vào VBot Smart TV (Beta) để quét và ghép đôi. Khả năng phát YouTube qua Cast phụ thuộc vào ứng dụng trên TV.

## Điều khiển ứng dụng và điều hướng

Trên Android TV đã ghép đôi, chọn Tự chọn hoặc Android TV / Google TV để thấy các phím tắt YouTube, Netflix, FPT Play và VieON. Đây là các liên kết đặt sẵn. TV quyết định mở ứng dụng, trình duyệt hoặc bỏ qua tùy ứng dụng đã cài và khả năng xử lý liên kết. Nhấn **Trạng thái** để xem ứng dụng hiện tại, nguồn và âm lượng nếu TV cung cấp. Tên ứng dụng không xác nhận video đang phát.

- “Mở YouTube trên tivi phòng khách” gửi liên kết mở ứng dụng.
- “Mở nhạc trẻ remix lên tivi phòng khách” tìm và phát video.
- “Sang trái trên tivi phòng khách”, “Di chuyển xuống trên tivi phòng khách”, “Chọn OK trên tivi phòng khách” gửi phím điều hướng.
- Khi còn trong thời gian ghi nhớ TV, có thể nói “Sang phải”, “Di chuyển lên”, “Chọn OK”, “Quay lại” sau khi gọi VBot.

## Remote nâng cao

- Bật **Theo dõi trực tiếp** để nhận trạng thái qua SSE từ WebUI. Máy chủ hỏi TV khoảng 4 giây một lần khi trang đang hiện. Chuyển TV hoặc giao thức sẽ tắt theo dõi. Khi không có phản hồi, WebUI giãn thời gian thử lại. Cần bật API VBot.
- Mở **Toàn màn hình** để dùng phím số, mũi tên, Enter và +/−. Nhấn Esc để thoát. Giữ nút âm lượng tối đa 6 giây mỗi lượt. Thanh âm lượng chỉ hoạt động nếu giao thức cho phép đặt theo phần trăm.
- Android TV hỗ trợ gửi phím số, kênh, chọn đầu vào, HDMI 1–4 và phím tua. TV và ứng dụng quyết định có thực hiện hay không. Ví dụ “Chuyển tivi phòng khách sang HDMI 2”, “Chuyển tivi sang kênh 5”, “Tua tiến tivi phòng khách”. Câu “Tua lùi 30 giây trên tivi phòng khách” dùng Google Cast và cần nội dung có thể tua.
- Khi sửa thiết bị, mở **Ứng dụng Android TV tùy chỉnh**, nhập mỗi dòng theo mẫu `Tên|Biệt danh = https://example.org/` và lưu. Dùng liên kết HTTPS chính thức của ứng dụng. Gọi “Mở ứng dụng Biệt danh trên tivi phòng khách”.
- “Tắt tivi phòng khách sau 30 phút”, “Hủy hẹn tắt tivi phòng khách”. Hẹn từ 1 phút đến 24 giờ, mỗi TV giữ một hẹn trong bộ nhớ VBot. Hẹn mới thay hẹn cũ. Dừng VBot, sửa hoặc xóa TV sẽ hủy hẹn. “Tắt tất cả tivi” gửi lệnh tới tất cả TV đã lưu.
- Khi kết nối mới thất bại và cho phép tự kết nối lại, VBot tìm IP mới cho thiết bị có mã Cast hoặc UUID SSDP ổn định. Chỉ đổi IP nếu tìm thấy một kết quả khớp trong LAN và IP chưa thuộc TV khác. Nếu không có mã ổn định, hãy quét và xác nhận thủ công. IR dự phòng cần bật trong cấu hình và đã ánh xạ phím. VBot không tự gửi lại lệnh đã chuyển cho TV.

## Tìm kiếm, âm lượng và giờ hẹn

- “Tìm phim hành động trên tivi phòng khách” mở liên kết tìm kiếm YouTube. Ứng dụng trên TV quyết định có nhận liên kết hay không. Ô gửi phím riêng dành cho ô nhập đã chọn trên Android TV, tối đa 64 ký tự thường không dấu, chữ số, khoảng trắng, chấm và gạch ngang. Không dùng để gửi mật khẩu.
- “Tivi phòng khách đang phát bài gì?” ưu tiên thông tin tiêu đề từ Google Cast. Nội dung phát trong ứng dụng gốc có thể không công bố tiêu đề. Chọn Android TV và bấm Trạng thái để xem tên ứng dụng.
- “Tăng âm lượng tivi thêm 10%” cộng 10 điểm phần trăm. “Tăng âm lượng tivi lên 50%” đặt mức đích 50%. Android TV phải phản hồi mức âm lượng sau từng phím. VBot dừng khi không nhận được phản hồi, TV đang tắt tiếng hoặc hết thời gian.
- “Tắt tivi phòng khách lúc 10 giờ tối”, “Tắt tivi lúc 22:30”, “Bao lâu nữa tivi phòng khách tắt?”. Giờ theo đồng hồ loa. Nếu giờ đã qua, VBot hẹn ngày mai. Hẹn chỉ còn hiệu lực trong phiên VBot đang chạy.
- Khi nhiều TV cùng phòng, sửa một thiết bị và đánh dấu **TV ưu tiên khi gọi tên phòng**. Tên và biệt danh cụ thể vẫn được ưu tiên hơn phòng. Nếu không nói tên phòng, VBot dùng TV mặc định trong cấu hình.

## Cài đặt

### Android TV và Google TV

1. Chạy `bash ~/VBot_Offline/resource/television/install_television.sh android_tv` bằng tài khoản chạy VBot. Trình điều khiển Android chạy trong tiến trình riêng để giữ nguyên protobuf của VBot.
2. Bật TV và VBot, mở **VBot Smart TV (Beta)**, quét và lưu TV có giao thức Android TV.
3. Chọn TV, chọn **Android TV / Google TV**, nhấn **Ghép đôi**. Nhập mã sáu ký tự trên TV vào WebUI trong 90 giây. Không chia sẻ mã hoặc khóa.
   Nếu đóng hộp thoại hoặc tải lại trang, chọn đúng TV rồi nhấn **Nhập PIN đang hiện trên TV** để tiếp tục phiên cũ. Hết 90 giây thì ghép đôi lại. Nhấn **Đóng kết nối** để hủy phiên.
4. Chọn **Tự chọn**, nhập ID hoặc URL video rồi nhấn **Phát YouTube**. Sau khi ghép đôi thành công, VBot ưu tiên mở liên kết YouTube trực tiếp qua Android TV. Chọn Google Cast nếu muốn thử Cast riêng.
5. Nếu TV chỉ hiện *Ready to cast*, hãy kiểm tra trạng thái và chọn đường Android TV. Thông báo đã gửi lệnh không đảm bảo video đã phát. VBot không tự gửi lặp lệnh phát.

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

Các thư viện tùy chọn nằm ở `~/.local/share/vbot/television`. Android TV dùng tiến trình con theo phiên và dùng chung protobuf với VBot trên các bản đã thử (4.25.8 trên Pi ARM32, 5.29.6 trên Armbian ARM64). Nếu phiên bản khác hoặc chưa cài, bộ cài giữ protobuf 4.25.8 riêng cho Android TV. Chạy lại lệnh cài Android TV sau khi nâng cấp thư viện VBot để áp dụng. Sony và DLNA dùng aiohttp sẵn có của VBot. IR cần thiết lập VBot One Hub và IR nội bộ trước.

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

Trong WebUI, xem FAQ → VBot Smart TV để lấy mẫu JSON. Lệnh `list` cung cấp ID, tên và giao thức. Dùng `id` hoặc `target` với `action: control`. Gửi thêm `request_id` (1–64 ký tự chữ và số ASCII, dấu chấm, gạch ngang hoặc gạch dưới) để đối chiếu phản hồi. Mã này không chống lặp lệnh.

## Nút, IR, lịch và kịch bản

Khi Smart TV bật, chọn thao tác TV mặc định hoặc thiết bị cụ thể trong nhóm hành động VBot. Bật API để WebUI lấy danh sách từng TV. Thao tác đã lưu dùng ID ổn định, ví dụ `tv:default:off` hoặc `tv:<id>:netflix`. Nếu không còn TV đã chọn, lệnh theo ID phải thất bại. Danh sách thao tác nằm trong `resource/television/actions.json`. Có thể gán chuỗi bật TV, chờ và mở ứng dụng qua kịch bản. Chỉ gán phím IR khác với tín hiệu phát dự phòng để tránh lặp.

## Gửi lệnh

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

## Hẹn bật TV bằng Wake-on-LAN

Lưu IP và MAC của giao diện mạng đang dùng trên TV. Bật Wake-on-LAN trên TV và thử nút Bật ở chế độ Tự động trước. TV cần ở chế độ chờ và vẫn cấp nguồn cho mạng. VBot chỉ xác nhận đã gửi gói đánh thức.

Trong Television.php, mở **Hẹn giờ và nguồn**, chọn số phút hoặc giờ theo đồng hồ của loa, rồi nhấn nút hẹn bật tương ứng. Lịch bật và tắt độc lập, mỗi loại một lịch cho từng TV. Đặt lại thay thế lịch cùng loại. Sửa hoặc xóa TV sẽ hủy lịch. Khi khởi động lại, VBot nạp lịch còn hạn và bỏ qua lượt đã lỡ. Cần VBot chạy liên tục, không dùng CLI một lần để đặt lịch.

- “Bật tivi phòng khách sau 15 phút.”
- “Hẹn bật tivi phòng ngủ lúc 7 giờ sáng.”
- “Còn bao lâu nữa tivi phòng ngủ bật?”
- “Hủy hẹn bật tivi phòng ngủ.”

API POST /television và MQTT dùng chung nội dung lệnh. Ví dụ `{"action":"control","target":"tivi phòng ngủ","command":"wake_at","value":"07:00"}`. Dùng `wake` với số phút 1–1440, giá trị 0 để hủy và `wake_query` để kiểm tra.

## Samsung Tizen và LG webOS qua mạng nội bộ

1. Chạy bằng tài khoản đang chạy VBot. Chỉ cài giao thức cần dùng.

   ```bash
   cd ~/VBot_Offline
   bash resource/television/install_television.sh samsung
   bash resource/television/install_television.sh lg_webos
   bash resource/television/install_television.sh --check
   ```

2. Khởi động lại VBot sau lần cài đầu. Bật TV cùng LAN. Trong Television.php, quét hoặc thêm IP, đặt tên riêng và phòng cho từng TV. Chọn đúng giao thức, lưu, nhấn Ghép đôi và cho phép trên TV. Khóa lưu riêng theo TV trong ~/.local/state/vbot/television/. Không chép khóa sang thiết bị khác.
3. Nhấn Trạng thái. Samsung có thể chỉ báo kết nối nếu không cung cấp trạng thái nguồn. LG có thể báo ứng dụng, âm lượng và tắt tiếng. Mức hỗ trợ tùy model. Chọn Tự động khi bật bằng Wake-on-LAN với MAC đã lưu.
4. Thử “Kênh tiếp theo trên tivi phòng khách”, “Tua lùi trên tivi phòng khách”. Samsung hỗ trợ phím số và nguồn vào. LG hỗ trợ “Chuyển tivi phòng ngủ sang HDMI 2” và đặt mức âm lượng. Khi ghép đôi lại, bật TV và chấp thuận yêu cầu mới.
5. Khi TV vừa khởi động lại, đợi TV có mạng. VBot kiểm tra phiên trước khi dùng lại và có thể mở lại kết nối theo cấu hình. Nếu mất kết nối trong khi gửi, kiểm tra trạng thái trước khi thử lại để tránh lặp lệnh.

## Theo dõi và điều khiển tiếp

Chọn TV rồi nhấn **Trạng thái** để xem nguồn, ứng dụng, âm lượng và lịch hẹn. Bật **Theo dõi trực tiếp** để cập nhật qua SSE khi trang đang hiển thị. TV có thể chỉ báo dịch vụ điều khiển Android. Dùng nút kiểm tra nội dung đang phát để hỏi Google Cast nếu TV hỗ trợ. Khi kéo thanh âm lượng, nhấn **Đặt** để gửi mức đã chọn.

Sau khi điều khiển một TV bằng giọng nói trên loa, thử “Tua lùi 30 giây”, “Đang phát bài gì?”, “Hẹn 30 phút nữa tắt”, “Bao lâu nữa tắt?” hoặc “Hủy hẹn tắt”. Chọn **Bật mỗi ngày** khi hẹn theo giờ hoặc nói “Bật tivi phòng khách lúc 7 giờ sáng mỗi ngày”. Lịch nằm trong thư mục trạng thái Television của tài khoản chạy VBot. Máy cần hoạt động đúng giờ hẹn. Hẹn bật cần MAC và Wake-on-LAN.

Thử “Bật tivi phòng khách rồi mở Netflix”, “Mở nhạc trên tivi phòng khách và đặt âm lượng 30 phần trăm”, “Bật tất cả tivi” hoặc “Tắt tất cả tivi”. Lệnh thứ hai dùng đúng TV đã nhận lệnh đầu. Mã ứng dụng Samsung và LG có thể khác theo model, thị trường và ứng dụng đã cài. Tự chọn chỉ chuyển sang giao thức dự phòng nếu mở kết nối thất bại trước khi gửi lệnh.

Nút YouTube nhận tên video, ID, liên kết xem thông thường, youtu.be, Shorts, Live, Embed và YouTube Music. Tìm bằng tên cần khóa YouTube Data API. VBot so khớp tiêu đề và tên kênh trong năm kết quả đầu và bỏ qua chương trình chưa phát.

Với Android TV hoặc Samsung có phím số, mở **Ánh xạ kênh VTV**, nhập ví dụ `VTV3 = 8` nếu VTV3 nằm ở kênh số 8, rồi lưu. Nói “Mở VTV3 trên tivi phòng khách”. Mỗi TV có bảng kênh riêng.


## Kiểm tra nguồn và trạng thái theo phòng

Đặt tên riêng cho từng TV và kiểm tra đúng phòng trước khi điều khiển. VBot chặn lệnh nguồn giống nhau gửi liên tiếp trong 3 giây cho cùng TV. Android TV dùng WAKEUP để bật, chờ trạng thái ổn định. BRAVIA chỉ nhận phím POWER để tắt khi xác nhận đang bật. Kiểm tra lịch hẹn tắt nếu TV tự tắt. LG webOS và Samsung có thể cần Wake-on-LAN với MAC đã lưu. Chọn Trạng thái để xem dữ liệu TV cung cấp và chọn nội dung đang phát qua Cast khi có hỗ trợ.
