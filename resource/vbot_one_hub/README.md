# VBot One Hub - USB trên Raspberry Pi và Armbian

Bo tham chiếu của VBot One Hub - USB là **RP2040 Type-C 16MB** (bộ nhớ flash 16 MB), có **1 LED RGB WS2812 tích hợp trên mạch**, nối sẵn với **GP23**. Bạn có thể thử LED ngay sau khi nạp firmware. **GP19** dành cho vòng LED WS2812B ngoài, nếu có.

**[Xem dự án và bản phát hành chính thức của VBot One Hub - USB trên GitHub](https://github.com/marion001/RP2040-VBot-One-Hub-USB)**

## Sơ đồ đấu nối RP2040 Type-C 16MB

[![Sơ đồ đấu nối VBot One Hub - USB](docs/vbot-one-hub-usb.png)](docs/vbot-one-hub-usb.png)

[Phóng to sơ đồ](docs/vbot-one-hub-usb.png) · [Hướng dẫn tiếng Việt trên GitHub](https://github.com/marion001/RP2040-VBot-One-Hub-USB/blob/main/README.vi.md)

Chép nguyên thư mục này vào `resource/vbot_one_hub` của bản VBot phát hành. Các tệp dùng chung cho ARM 32-bit và 64-bit. WebUI và các module VBot cần được cập nhật cùng phiên bản ở vị trí thông thường của dự án.

## Dùng WebUI khi Start.py dừng

Cài cùng phiên bản WebUI, Lib_VBot_RP2040 và thư mục resource/vbot_one_hub. Dừng phiên VBot cũ đang giữ USB trước khi cài lần đầu. Cắm một bo 1.0.0 và chạy trên Raspberry Pi OS hoặc Armbian có systemd, Apache và PHP cURL.

```bash
sudo bash ~/VBot_Offline/resource/vbot_one_hub/install_hub.sh pi --install
bash ~/VBot_Offline/resource/vbot_one_hub/install_hub.sh pi --check
systemctl is-active vbot-one-hub vbot-one-hub-web
journalctl -u vbot-one-hub -u vbot-one-hub-web -n 30 --no-pager
```

Đổi pi thành tài khoản chạy VBot nếu cần. Bộ cài tự chọn bin/vbot-one-hub cho armhf và bin/arm64/vbot-one-hub cho arm64. Mã Rust trong rust/vbot-hw-native/src/bin được build cùng thư viện phần cứng bằng rust/build_arch.sh. Sau khi nâng cấp binary hoặc hub_web.py, chạy lại bộ cài.

- vbot-one-hub.service giữ cổng CDC của VBot One Hub - USB cafe:40a3 và chia sẻ giao dịch qua usb.sock, quyền 0600. Cổng của thiết bị USB khác, ALSA và ổ cấu hình hoạt động riêng. Mỗi client có hàng đợi sự kiện riêng. Chỉ cắm một One Hub khi dùng tự nhận diện.
- vbot-one-hub-web.service dùng Python để phục vụ các lệnh đã hỗ trợ và SSE qua /run/vbot-one-hub/control.sock, dành cho tài khoản VBot và nhóm www-data. Không mở cổng TCP. Giữ nguyên đăng nhập và CSRF của WebUI.
- Khi VBot chạy, WebUI ưu tiên API VBot để phối hợp LED, IR và xử lý DOA. Khi VBot dừng, xem dòng Quản lý độc lập trên VBot_One_Hub.php, bật Theo dõi trực tiếp để thử nút. Hành động đánh thức và chỉ hướng cần Start.py. Đo mic cần một luồng thu đang mở. Khi chỉ muốn thử mic, có thể dùng arecord -D plughw:Hub,0 -c2 -r48000 -f S16_LE -t raw -d10 /dev/null trước khi bật đo.
- Nếu Multiroom vẫn mở loa, thao tác yêu cầu USB rảnh như nạp firmware hoặc ghi lại cấu hình sẽ vẫn bị chặn. Việc nạp qua GitHub vẫn yêu cầu chữ ký hợp lệ và quyền gắn ổ BOOTSEL.
- Nếu cần quay về kết nối trực tiếp, dừng VBot, chạy sudo systemctl disable --now vbot-one-hub.service rồi chạy lại VBot. Cài lại bằng lệnh trên để khôi phục.

## Kiểm tra và nạp firmware từ WebUI

Mở **VBot One Hub → Firmware → Kiểm tra firmware trên GitHub**. WebUI đọc [bản phát hành của One Hub](https://github.com/marion001/RP2040-VBot-One-Hub-USB/releases/latest). VBot ưu tiên ba tệp đính kèm Release. Nếu thiếu, VBot tải manifest, chữ ký và UF2 từ đúng tag GitHub. Với tag cũ thiếu riêng chữ ký (HTTP 404), VBot chỉ thử chữ ký đi kèm chương trình khi manifest trùng từng byte. Cả hai đường tải đều kiểm tra chữ ký bằng khóa đã cài trên máy, SHA-256 và cấu trúc UF2. Không lấy khóa từ gói tải về.

Khi xác minh thành công, bạn có thể bấm **Nạp lại** kể cả khi phiên bản trên bo trùng khớp. Khi nạp, VBot kiểm tra lại tag và mã SHA-256. Nếu gói thay đổi, hãy kiểm tra lại trước khi tiếp tục.

Người phát hành cần kiểm tra `sha256sum VBot_Assistant_One_Hub.uf2` khớp trường `sha256` trong manifest. Ký đúng tệp JSON cuối cùng bằng khóa ký riêng đã lưu ở ngoài kho mã nguồn. Ví dụ trên máy ký đã cấu hình đường dẫn `HUB_SIGNING_KEY` và có khóa công khai tương ứng trong `release.pub`:

```bash
openssl dgst -sha256 -sign "$HUB_SIGNING_KEY" -out hub-release.sig hub-release.json
openssl dgst -sha256 -verify release.pub -signature hub-release.sig hub-release.json
```

Sau khi xác minh thành công, đính kèm đúng ba tệp `hub-release.json`, `hub-release.sig` và `VBot_Assistant_One_Hub.uf2` vào cùng GitHub Release. Giữ nguyên nội dung và kiểu xuống dòng của JSON sau khi ký. Không đưa khóa riêng vào Git, IMG hoặc thiết bị.

Trên Pi hoặc Box, bộ cài VBot mới đã kèm khóa công khai. Chế độ `--auto` của bộ cài Armbian cài khóa ngay cả khi chưa cắm Hub. Máy đã cài VBot trước đó cần cập nhật VBot rồi chạy lệnh sau với tài khoản dùng VBot. Bộ cài kiểm tra dấu vân tay và dừng nếu máy đang dùng khóa khác.

```bash
sudo bash ~/VBot_Offline/resource/vbot_one_hub/install_hub.sh "$USER" --auto
```

Kiểm tra lại trên WebUI. VBot chỉ cho phép nạp sau khi xác minh chữ ký, nội dung UF2 và đúng bo. Dừng các luồng mic, loa và IR trước khi nạp. Bản sao cấu hình nằm trong `~/.local/state/vbot-one-hub/` của tài khoản chạy dịch vụ. VBot chỉ ghi lại cấu hình nếu giá trị thay đổi, cấu trúc tương thích và bo đang rảnh. Nếu cần xử lý thủ công, WebUI hiển thị đường dẫn bản sao.

## 1.0.0 (24/12/2026)

Firmware 1.0.0: [VBot_Assistant_One_Hub.uf2](VBot_Assistant_One_Hub.uf2)

## RC11.7

USB PCM stereo ở 0 dB. Khi tạo mới mixer VBot_One_Hub_Speaker, bộ cài đặt hai kênh ở 250/255. Cài lại giữ mức đã có. Loa firmware mặc định 95% khi bo chưa lưu cấu hình hoặc khi khôi phục mặc định. Nạp firmware giữ giá trị đã lưu. Để đổi riêng loa trên bo cũ, đặt `speaker_i2s.volume` thành `95` trong Config.json của Hub và lưu. Không cần đặt lại toàn bộ bo.

## Âm lượng USB của One Hub

Trước khi cài, dừng phát nhạc và giảm âm lượng VBot. Nếu PCM đang ở −20 dB, chuyển về 0 dB có thể làm biên độ tăng gấp 10. Trên máy đã có mixer Hub, có thể giảm trước bằng `amixer sset VBot_One_Hub_Speaker 30%` rồi tăng dần sau khi thử.

Bộ cài đặt riêng PCM stereo của Hub về 0 dB. Khi chọn loa `vbot_hub_speaker`, VBot áp dụng lại lúc kết nối và kiểm tra lại sau khi ALSA khôi phục trạng thái. Việc này giữ nguyên PCM mono, mute và các mixer khác. Nếu chỉ dùng mic Hub, VBot không tự chỉnh loa. Không cần nạp lại firmware.

- Xem mức hiện tại bằng `amixer -c Hub sget PCM,0`.
- Đồng bộ ngay bằng `bash ~/VBot_Offline/resource/vbot_one_hub/install_vbot_one_hub_speaker.sh --sync-pcm`.
- Dùng `--check` để kiểm tra mà không ghi. Nếu đổi PCM bằng tay khi đang chạy, mức này được giữ đến lần kết nối tiếp theo.
- Điều chỉnh mức nghe thường ngày bằng VBot và `VBot_One_Hub_Speaker`. Nếu dùng cấu hình riêng, thay `Hub` bằng tên card thực tế.

## Cài trên máy đã có VBot

Đăng nhập bằng tài khoản chạy VBot. Nếu thư mục cài đặt khác, sửa đường dẫn ở lệnh đầu. Cắm một bo VBot One Hub - USB.

```bash
cd ~/VBot_Offline/resource/vbot_one_hub
sudo bash install_hub.sh "$USER"
```

Bộ cài bổ sung các gói còn thiếu, thêm quyền nhóm audio và dialout nếu cần, kiểm tra USB Serial rồi tự gọi `install_vbot_one_hub_speaker.sh`. Nếu đã có PCM phù hợp, cấu hình được giữ nguyên. Không cần chạy riêng bước thêm mic và loa bên dưới. Nếu đang đăng nhập root, dùng đường dẫn tuyệt đối và thay `"$USER"` bằng tài khoản chạy VBot.

Đăng nhập lại nếu vừa thêm nhóm. Để chỉ kiểm tra, chạy `bash ~/VBot_Offline/resource/vbot_one_hub/install_hub.sh --check`. Thông báo `Ready to add` nghĩa là chưa thêm PCM. Chạy lệnh cài ở trên để hoàn tất.

## Thêm mic và loa USB riêng bằng ALSA

Chờ mic và loa USB rảnh rồi chạy trong cùng thư mục.

```bash
sudo bash install_vbot_one_hub_speaker.sh --check
sudo bash install_vbot_one_hub_speaker.sh --install
aplay -L | grep -A1 '^vbot_hub_speaker$'
arecord -L | grep -A1 '^vbot_hub_microphone$'
# Thay Hub bằng ID card thực tế nếu khác. Với mixer trên card mặc định, bỏ -c Hub.
amixer -c Hub sget VBot_One_Hub_Microphone
```

Script thêm riêng `95-vbot-one-hub-speaker.conf` và `95-vbot-one-hub-microphone.conf` còn thiếu trong `/etc/alsa/conf.d/`. Lần đầu tạo mixer mic, ALSA thu 0,1 giây vào `/dev/null`. Cài lại giữ mức âm lượng hiện có. Nếu đã có PCM tương ứng, script giữ nguyên cấu hình. Script không sửa `/etc/asound.conf`, `~/.asoundrc`, WM8960, DAC, Loopback, AEC3 hay Config.json. Mã thoát 3 nghĩa là đã thêm PCM nhưng chưa mở được mic hoặc loa. Thử lại lúc thiết bị rảnh.

Trong **Config.php → Thiết bị phát (loa)**, chọn **VBot One Hub - USB • Loa qua ALSA Mixer**. Để giữ mic WM8960 hoặc DAC, giữ nguyên mục thu âm. Chọn **VBot One Hub - USB • Mic qua ALSA Mixer** ở **Thiết bị thu âm (mic)** để dùng hai kênh. Danh sách PvRecorder có mục **VBot One Hub USB Microphone** qua mixer và mic trực tiếp. Quét lại khi cài vì ID số có thể đổi. Lưu và khởi động lại VBot. Khi chọn loa, VBot dùng hồ sơ ALSA do VBot quản lý trong thư mục nhà của người chạy. Việc này có thể ảnh hưởng các ứng dụng dùng đường phát mặc định của cùng tài khoản. VBot giữ nguyên tệp cá nhân đã có. Để quay lại, chọn **Theo cấu hình ALSA hệ thống**, lưu và khởi động lại VBot.

## Firmware

Đọc phiên bản và mã kiểm tra trong [hub-release.json](hub-release.json). Kiểm tra tệp bằng `sha256sum VBot_Assistant_One_Hub.uf2` trước khi nạp. Sao lưu cấu hình bo, giữ BOOT khi cắm USB rồi chép duy nhất [VBot_Assistant_One_Hub.uf2](VBot_Assistant_One_Hub.uf2) vào ổ RPI-RP2. Bo tự khởi động lại. Chỉ cần nạp khi muốn thay firmware.

Xem [thông tin giấy phép](LICENSE) trước khi phân phối.

## Thư viện Rust dùng chung

- ARM 32-bit (armhf) dùng `resource/vbot_one_hub/bin/libvbot_hw_rs.so`.
- ARM 64-bit (aarch64) dùng `resource/vbot_one_hub/bin/arm64/libvbot_hw_rs.so`.

Giữ cả hai tệp khi đóng gói VBot. GPIO, IR, LED, thông tin hệ thống và USB Serial dùng chung thư viện này kể cả khi chưa cắm Hub. Khi cập nhật, chép kèm `VBot_Native_Arch.py` và `resource/tools/hw_sysinfo_rs.py`. Đường dẫn cũ trong `resource/tools/bin` được giữ làm dự phòng.


## Tự nhận VBot One Hub - USB trên Armbian

Cắm Hub trước khi cài. Bộ cài chung (bao gồm TX3 Mini dùng bộ cài chung) và bộ cài Magicsee N5 gọi bước tự nhận nếu bản VBot tải về có hỗ trợ `--auto`. Bước này chỉ cài khi thấy đúng một thiết bị USB `cafe:40a3` có tên `VBot One Hub`. Nếu không có hoặc có nhiều Hub, bộ cài bỏ qua bước này. Không cần cố định số card, cổng USB hay tên model Box.

Với Box đã cài VBot, cắm một Hub và chạy dưới tài khoản sử dụng VBot (ví dụ `pi`).

```bash
cd ~/VBot_Offline
sudo bash resource/vbot_one_hub/install_hub.sh "$USER" --auto
bash resource/vbot_one_hub/install_hub.sh "$USER" --check
```

Bộ cài chọn Rust theo kiến trúc Debian armhf hoặc arm64. Trên kernel thiếu thư mục ALSA `pcm0p`, bộ cài kiểm tra thiết bị phát `/dev/snd/pcmC<N>D0p` của đúng card. Nếu chưa có PCM, bộ cài thêm từng PCM mic và loa còn thiếu trong `/etc/alsa/conf.d/`, giữ nguyên `/etc/asound.conf`. Chọn mic và loa riêng trong Config.php, lưu rồi khởi động lại VBot. Chế độ tự nhận chạy lúc cài, không tự đổi thiết bị mặc định khi cắm nóng.


## Nạp khi VBot đang chạy và theo dõi USB

Sau khi cập nhật hub_web.py, chạy `sudo systemctl restart vbot-one-hub-web.service`. Kiểm tra firmware trong WebUI rồi chọn nạp. Dịch vụ độc lập xác minh gói và serial trước khi tạm dừng dịch vụ người dùng VBot_Offline đang giữ mic hoặc loa. Sau khi thử nạp, dịch vụ sẽ yêu cầu chạy lại VBot nếu đã tạm dừng. Phiên thủ công cần dừng bằng tay. Nếu ứng dụng khác giữ âm thanh hoặc IR còn bận, hệ thống từ chối nạp. Đọc kết quả trước khi thao tác lại.

Đo 24 giờ từ thư mục VBot, mỗi 30 giây lấy một mẫu qua dịch vụ USB. Không thu âm. Giữ phiên SSH mở hoặc chạy trong tmux.

```bash
python3 -B resource/vbot_one_hub/monitor_usb.py --minutes 1440 > ~/hub-usb.jsonl
```

Mỗi dòng lưu bộ đếm của bo và số đợt không đọc được trạng thái. Khi uptime_ms giảm, kiểm tra bo có khởi động lại hay không. Một lần đọc lỗi chưa đủ kết luận cáp bị ngắt.
