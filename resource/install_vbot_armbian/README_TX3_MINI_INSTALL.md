# Cài VBot trên Tanix TX3 Mini

## Cách 1. Dùng IMG đã cài sẵn VBot

[Tải IMG VBot cài sẵn cho TX3 Mini-A trên Google Drive](https://drive.google.com/drive/u/6/folders/19PimUCDxv2qlCrxbiJWDCTmVemAgGJDI)

Bản IMG này được tạo trên **TX3 Mini-A** (Amlogic **S905W**, RAM **2 GB**). Kiểm tra model trên tem máy trước khi ghi thẻ. Nếu Box khác phiên bản phần cứng, hãy chọn ảnh Armbian và DTB phù hợp với bo mạch.

1. Tải bản IMG về máy tính. Nếu tệp được nén, giải nén để lấy tệp `.img`.
2. Sao lưu dữ liệu trên thẻ microSD. Dùng balenaEtcher chọn tệp `.img`, chọn đúng thẻ và ghi ảnh. **Thao tác này xóa dữ liệu trên thẻ đã chọn.**
3. Khi ghi và xác minh xong, ngắt nguồn Box, lắp thẻ, cắm dây LAN rồi cấp nguồn để khởi động từ thẻ.
4. Tìm địa chỉ IP của Box trong danh sách thiết bị trên router. Mở `http://<IP-của-Box>/` để vào WebUI và kiểm tra cấu hình mic, loa.
5. Nếu muốn chuyển sang Wi-Fi, mở **Wi-Fi** trong WebUI, kết nối mạng và kiểm tra truy cập bằng IP Wi-Fi trước khi rút dây LAN.

**Đến đây là hoàn tất.** Bản IMG đã có VBot, bạn có thể bỏ qua các lệnh cài đặt bên dưới.

## Cách 2. Cài thủ công trên Armbian

Thiết bị thử nghiệm là Tanix TX3 Mini dùng Amlogic S905W. Ảnh đã khởi động và qua kiểm tra tương thích là `Armbian_27.02.0_amlogic_s905w_bookworm_6.18.68_server_2026.12.16.img.gz`, với DTB `meson-gxl-s905w-tx3-mini.dtb`. Linux báo model `Oranth Tanix TX3 Mini`.

Nếu cần đối chiếu hiện tượng ReSpeaker khó nhận USB, có thể flash ảnh S905W Bookworm cùng đợt với kernel 6.12.122 trên thẻ SD khác rồi thử `lsusb -d 2886:0018` và `arecord -l` trước khi cài VBot. Dùng DTB của chính ảnh thử. Chỉ chạy bộ cài TX3 Mini sau khi `--check` đạt. [Ảnh S905W Bookworm 6.12.122 của Ophub](https://github.com/ophub/amlogic-s9xxx-armbian/releases/download/Armbian_bookworm_arm64_server_2026.12/Armbian_27.02.0_amlogic_s905w_bookworm_6.12.122_server_2026.12.16.img.gz)

## Cài mới bằng INSTALL_VBot_Armbian_TX3Mini.sh

## Tải bộ cài qua SSH

Cắm LAN, đăng nhập vào Box chạy Armbian Bookworm ARM64 và chọn đúng bộ cài cho bo mạch. Chỉ cần tải script bên dưới. Bộ cài đầy đủ tự tải [Armbian_Backup.zip từ GitHub Releases](https://github.com/marion001/VBot_Offline/releases/download/Armbian_Backup_INSTALL_FULL_LIB/Armbian_Backup.zip) khoảng 349 MiB, không cần chép thủ công vào BOOT.

```bash
cd /var/tmp
curl -fL --retry 3 -o INSTALL_VBot_Armbian_TX3Mini.sh https://raw.githubusercontent.com/marion001/VBot_Offline/main-arm64/resource/install_vbot_armbian/INSTALL_VBot_Armbian_TX3Mini.sh &&
sudo bash INSTALL_VBot_Armbian_TX3Mini.sh --check &&
sudo bash INSTALL_VBot_Armbian_TX3Mini.sh --install
```

Kiểm tra đúng model và DTB trước khi chạy. Nếu thiếu `curl`, cài bằng `sudo apt-get update && sudo apt-get install -y curl ca-certificates`. Cả hai bước dùng sudo để chia sẻ bộ nhớ đệm tại `/var/cache/vbot-armbian`. Cần trống khoảng 790 MiB với gói hiện tại cho bước tải và giải nén, chưa tính dung lượng cài VBot. Không chạy hai bộ cài cùng lúc.

Bộ cài kiểm tra SHA-256 của n5.tar, DTB và firmware, cùng cú pháp các script phụ. Nếu tải bị gián đoạn, chạy lại lệnh. Để dùng ZIP đã tải sẵn, thêm `VBOT_BACKUP_ZIP=/duong/dan/Armbian_Backup.zip` sau `sudo` và trước `bash`. Máy vẫn cần Internet để tải các gói hệ thống và mã VBot. Sau khi cài thành công và reboot, đăng nhập bằng `pi` rồi chạy `bash /var/tmp/INSTALL_VBot_Armbian_TX3Mini.sh --verify`.

Khi đóng gói lại, giữ thư mục `Magicsee_N5/` và các script ở gốc ZIP hoặc trong `Armbian_Backup/`. Bạn có thể cập nhật script và README tại cùng URL. Bộ cài dùng ETag của GitHub để nhận biết gói mới. Chỉ dùng ZIP từ nguồn tin cậy vì các script bên trong có thể chạy với quyền root.


Bản đầy đủ tự tải bộ cài chung, VBot_Armbian_Media.sh và n5.tar. Nếu dùng `--basic` hoặc `--media-archive` để bỏ qua tải ZIP, đặt hai script phụ cạnh script TX3 Mini.

Nếu nhánh phát hành `main-arm64` chưa có bản quyền WebUI và udev ReSpeaker mới, chép thêm [VBot_Permissions.sh](../VBot_Permissions.sh) cạnh ba script. Các sửa đổi PHP và bản build `Led.so` vẫn lấy từ nhánh phát hành.

```bash
sudo bash INSTALL_VBot_Armbian_TX3Mini.sh --check
sudo bash INSTALL_VBot_Armbian_TX3Mini.sh --install
sudo reboot
```

Nếu bộ cài cũ dừng với `VBot API did not become ready` sau khi đã tạo service, cập nhật hai script cài rồi chạy lại `--install`. Bộ cài tiếp tục từ runtime đã cài. Bộ cài TX3 Mini hoàn thiện các dịch vụ theo bo trước khi dùng `--verify` để kiểm tra API sau reboot.

Đăng nhập lại bằng `pi` và chạy `bash INSTALL_VBot_Armbian_TX3Mini.sh --verify`. Bản cài đầy đủ đặt hostname `VBot-Assistant-Armbian`, tạo `/os_image_created.txt`, cấp sudo không mật khẩu cho `pi`, cài Apache và reverse proxy, WebUI, Python hệ thống, WebRTC 2.1 và PJSUA2. Sau lần reboot, `vbot-tx3mini-finish.service` tự cài Agent, A2DP Source, alias Bluetooth và PAN. Xem nhật ký bằng `sudo journalctl -u vbot-tx3mini-finish.service -b` nếu bước này lỗi.

Nếu archive ở vị trí khác, chỉ rõ đường dẫn bằng `--media-archive`. Chế độ đầy đủ cài AirPlay 2, BlueALSA 5.0.0 với AAC, ba dịch vụ Multiroom, DLNA và Spotify dưới dạng dịch vụ để bật khi cần, cùng log2ram và zram-tools. Nếu chưa có archive và muốn cài riêng bộ cơ bản, dùng `--basic` cho cả `--check` và `--install`.

```bash
sudo bash INSTALL_VBot_Armbian_TX3Mini.sh --check --media-archive /duong/dan/n5.tar
sudo bash INSTALL_VBot_Armbian_TX3Mini.sh --install --media-archive /duong/dan/n5.tar
```

Script chỉ lấy các thành phần userspace trong danh sách cho phép từ archive. ALSA dùng cấu hình ReSpeaker 16 kHz khi thấy `ArrayUAC10` và chưa có cấu hình riêng. Với thiết bị khác, chọn đầu thu và đầu phát ở WebUI. Script dùng DTB gốc của TX3 Mini để tạo DTB thử cho Bluetooth. Bản cấu hình boot gốc nằm ở `/boot/uEnv.txt.tx3-stock`. Khi root ext4 nằm ở phân vùng 2 trên cùng thiết bị MMC với `/boot` và thiếu dung lượng, bộ cài lưu bảng phân vùng trước khi mở rộng root.

## Cài lại trên TX3 Mini đã có VBot

Nếu TX3 Mini đã cài VBot bằng bộ cài này và cần chạy lại các bước cấu hình bo mạch, âm thanh và dịch vụ, hãy dùng `--resume`. Khi máy đã có dấu hoàn tất, `--install` sẽ báo `TX3 Mini installation already completed` rồi thoát.

Sao lưu cấu hình trước khi chạy. Đăng nhập bằng `root` và dán cả khối dưới đây từ bất kỳ thư mục nào. Nếu đã tải đúng tệp vào `/var/tmp`, bạn có thể bỏ qua dòng `curl`.

```bash
curl -fL --retry 3 -o /var/tmp/INSTALL_VBot_Armbian_TX3Mini.sh https://raw.githubusercontent.com/marion001/VBot_Offline/main-arm64/resource/install_vbot_armbian/INSTALL_VBot_Armbian_TX3Mini.sh &&
install -m 0755 /var/tmp/INSTALL_VBot_Armbian_TX3Mini.sh /home/pi/VBot_Offline/INSTALL_VBot_Armbian_TX3Mini.sh &&
bash /home/pi/VBot_Offline/INSTALL_VBot_Armbian_TX3Mini.sh --resume
```

- Nếu lần cài đầu bị ngắt khi cài thư viện và còn tệp `/var/lib/vbot-armbian/pending-dependencies`, thay `--resume` bằng `--install` để tiếp tục cài thư viện.
- Nếu trước đây cài bản cơ bản, thêm `--basic` sau `--resume` để giữ chế độ đó.
- Nếu thấy `Resume requires the existing managed VBot runtime`, kiểm tra lại bản cài, danh sách thư viện và dịch vụ VBot của tài khoản `pi`. Giữ nguyên thư mục dự án để kiểm tra.

Khi bộ cài báo hoàn tất, khởi động lại Box. Sau đó đăng nhập bằng `pi` và kiểm tra kết quả.

```bash
bash /home/pi/VBot_Offline/INSTALL_VBot_Armbian_TX3Mini.sh --verify
```

## Môi trường đã xác nhận

| Hạng mục | Kết quả |
| --- | --- |
| Hệ điều hành | Armbian Bookworm ARM64 |
| Python | 3.11.2, SOABI `cpython-311-aarch64-linux-gnu` |
| VBot | Nhánh `main-arm64`, commit được máy thử thấy trước cài là `3da730b`. |
| Cấu hình lần đầu | Ethernet và SSH, tài khoản chạy VBot là `pi` |
| Wi-Fi và Bluetooth | NetworkManager thấy Wi-Fi RTL8723BS. Sysfs có `hci0`, nhưng BlueZ chưa liệt kê được controller. |
| Phân vùng chạy thử | `/dev/mmcblk1p2`, ext4 trên thiết bị loại `SD`, còn khoảng 12 GiB trước khi cài. |
| Âm thanh USB | ReSpeaker 4 Mic Array (UAC1.0), ALSA `ArrayUAC10,0`. Mic mono S16_LE 16 kHz, đầu phát stereo S24_3LE 16 kHz. |

## Trình tự cài

1. Xác nhận model, ABI, ổ đang boot và dung lượng. Nếu dự định dùng eMMC, xác nhận Box đã boot từ eMMC trước khi cài VBot lên đó.

   ```bash
   cat /etc/os-release
   tr -d '\000' </proc/device-tree/model
   findmnt -no SOURCE /
   df -h /
   bash check_vbot_compatibility.sh
   ```

2. Chạy bộ cài chung của VBot cho Armbian Bookworm ARM64. Chọn các tùy chọn âm thanh ngay trong lần cài mới.

   ```bash
   bash install_vbot_armbian_generic.sh --check --airplay --bluetooth-audio
   sudo bash install_vbot_armbian_generic.sh --install --airplay --bluetooth-audio --sudo-nopasswd
   ```

3. Sau khi cài, đăng nhập bằng `pi` và chạy `bash install_vbot_armbian_generic.sh --verify`. Kiểm tra WebUI, proxy API, quyền ghi và dịch vụ đã chọn.

4. Cắm mic và loa rồi kiểm tra `arecord -l` và `aplay -l`. Chọn hai thiết bị trong WebUI. Thử phát AirPlay và Bluetooth, sau đó thử Wi-Fi qua `Wifi.php` khi vẫn giữ dây LAN.

## Phần cần kiểm chứng theo bo mạch

Giữ DTB, firmware và cấu hình lưu trữ của TX3 Mini. Bộ cài riêng Magicsee N5 có các thành phần đã kiểm chứng trên S905X, gồm firmware Bluetooth, AirPlay 2, codec AAC và tuyến ALSA cho Multiroom. Trên TX3 Mini, quy trình ban đầu dùng gói AirPlay và BlueALSA của Debian Bookworm. Từng thành phần tùy biến cần được thử trên đúng TX3 Mini trước khi đưa vào bộ cài riêng.

## Kết quả triển khai thực tế

Đã khớp model trên Device Tree, phân vùng đang chạy, kiến trúc và SOABI. `check_vbot_compatibility.sh` và chế độ `--check` của bộ cài chung đều qua. Đã mở được mic ReSpeaker 16 kHz mono và thử ghi dữ liệu im lặng 48 kHz stereo qua ALSA `plug` → `dmix` → ReSpeaker 16 kHz. Phép thử này kiểm tra mở thiết bị và chuyển định dạng. Âm thanh nghe được còn phụ thuộc loa và dây đang nối.

Máy thử chưa có `/etc/asound.conf`. Đã thêm profile ReSpeaker theo tên ALSA `ArrayUAC10,0`, dùng `dmix` stereo S24_3LE 16 kHz cho phát, `plug` cho chuyển định dạng và `softvol` tạo mixer `VBot_DAC_Speaker` cùng `VBot_DAC_Microphone`. Profile được thử trong một tệp ALSA riêng trước khi đặt thành mặc định. Nếu Box khác dùng thiết bị USB khác, kiểm tra định dạng thực tế trong `/proc/asound/<card-id>/stream0` trước khi áp profile.

Lần chạy này giữ LAN suốt quá trình. `wlan0` được NetworkManager nhận dạng, chưa kết nối. `hci0` xuất hiện trong sysfs. Máy đã tải 208 MB gói APT cho bộ cài và hai tùy chọn âm thanh. Nhật ký bộ cài nằm trong `~/vbot-tx3-install/install.log`.

DTB gốc gán nút Bluetooth của UART `serial@84c0` cho `brcm,bcm4334-bt`. Driver Broadcom báo `Reset failed (-110)`, và `bluetoothctl list` không liệt kê controller. Wi-Fi cùng bo có SDIO ID `024c:b723`, dùng driver `rtw88_8723bs`. Kernel có alias `realtek,rtl8723bs-bt` và hệ thống đã có firmware RTL8723BS. Bản thử được tạo từ DTB TX3 Mini, chỉ đổi thuộc tính `compatible` tại nút Bluetooth. Nút gốc không khai báo GPIO điều khiển Bluetooth. Cần kiểm tra UART, firmware và địa chỉ Bluetooth sau reboot trước khi tích hợp bản thử vào bộ cài.

Đã chạy kiểm tra phiên bản cho các binary ARM64 AirPlay 2 và BlueALSA 5.0.0 từ bộ sao lưu N5 trong thư mục thử trên TX3 Mini. Shairport Sync báo hỗ trợ AirPlay 2 sau khi cài `libplist3`. Các kiểm tra phiên bản này chưa xác nhận phát nhạc trên TX3 Mini.

Đã checkout `main-arm64` tại commit `3da730b`. Lần clone đầy đủ tải khoảng 1,3 GiB dữ liệu Git. Bộ cài dùng `/usr/bin/python3` và thư mục gói của `pi` ở `~/.local/lib/python3.11/site-packages`. `speexdsp-ns` 0.1.2 được build thành wheel ARM64. Bộ cài kiểm tra đủ 142 phiên bản Python đã ghim và `pip check` báo không có phụ thuộc lỗi.

Bộ cài kết thúc với mã 0. Composer hoàn tất Google API PHP Client. Apache qua kiểm tra cú pháp. Khi VBot đang khởi động, reverse proxy trả 503 trong thời gian ngắn, sau đó `/vbot_api_external/` trả 200. Trang chủ trả 302 tới trang đăng nhập và `/Backup_Upgrade/` trả 403. Apache qua phép thử ghi của `VBot_Permissions.sh` và `sudo -n true` chạy được bằng tài khoản `pi`. Dịch vụ người dùng `VBot_Offline.service` đã được bật tự khởi động.

Bản thử Bluetooth được đặt riêng tại `/boot/dtb/amlogic/meson-gxl-s905w-tx3-mini-rtl8723bs-test.dtb` và chọn qua `FDT` trong `/boot/uEnv.txt`. Bản sao cấu hình boot gốc nằm ở `/boot/uEnv.txt.tx3-stock` và `/var/backups/vbot/tx3-dtb.fMcWPn/uEnv.txt`. Để quay lại cấu hình gốc, thay `uEnv.txt` bằng bản `uEnv.txt.tx3-stock` trên chính phân vùng boot rồi khởi động lại.

Sau lần reboot với DTB thử, UART trả `lmp_subver=8723` và ROM version 1. Driver Realtek nhận đúng chip nhưng tải firmware bị timeout ở lệnh `0xfc20`. Đã đối chiếu tệp cấu hình 68 byte trên Box với tệp từng dùng trên N5. Ba byte khác nhau nằm trong bản ghi UART. Tệp thử được đặt ở `/lib/firmware/updates/rtl_bt/rtl8723bs_config.bin`, theo thứ tự tìm firmware của kernel. Tệp và symlink do gói Armbian cung cấp vẫn nằm trong `/lib/firmware/rtl_bt/`. Gỡ tệp override trước khi reboot nếu cần quay lại hành vi firmware gốc.

Đã nạp `snd-aloop` và thêm PCM `vbot_aec_media` từ `resource/vbot_aec3/media_bus.conf`. `vbot-multiroom-bridge.service` chạy dưới `pi` và socket trả chế độ `local` với passthrough đang chạy. Cấu hình ALSA trước thay đổi được giữ ở `/var/backups/vbot/tx3-media-20261220-134649/asound.conf`.

AirPlay 2 5.8.2 và NQPTP được đặt ở `/opt/vbot-tx3-media/`. Cấu hình Shairport Sync dùng PCM `vbot_aec_media` và MQTT `shairport/vbot`. `nqptp.service`, `shairport-sync.service` và audio bridge đều active. Avahi phát hiện `VBot TX3 Mini` trên Ethernet. Phát nhạc từ máy khách và nghe qua loa là bước xác nhận riêng.

Sau reboot với cấu hình UART thử, driver tải firmware thành công và log báo phiên bản `0x365d462e`. BlueZ liệt kê controller `hci0` ở trạng thái Powered. Bộ binary BlueALSA 5.0.0 được đặt trong `/opt/vbot-tx3-media/` kèm thư viện FDK AAC. `bluealsactl status` báo A2DP Source có SBC, AAC, LDAC và A2DP Sink có SBC, AAC. BlueALSA nhận nhạc qua bridge `vbot_aec_media` theo drop-in TX3 Mini.

Đã cài `vbot-bluetooth-agent.service` từ mã nguồn, chạy `sudo python3 resource/bluetooth/source_manager.py install --skip-coexistence` và `sudo python3 resource/bluetooth/pan_manager.py install`. Hai trình cài báo thành công. `vbot-bluetooth-name.service` đọc `contact_info.full_name` trong `Config.json` để đặt alias sau khi BlueZ chạy lên. Đã xác nhận alias trùng tên VBot. Ghép đôi thiết bị, phát nhạc AAC và kết nối PAN cần thử với thiết bị đầu bên kia.

### Kiểm tra sau cài

`install_vbot_armbian_generic.sh --verify` đã trả mã 0 sau lần reboot với cấu hình UART. Đã xác nhận 142 phiên bản gói, import 40 module Python, liên kết thư viện ARM64, PHP, quyền ghi của Apache, API và giao diện Wi-Fi. Apache qua IP LAN trả 302 tại trang chủ, 200 tại API và 403 tại thư mục backup.

```bash
systemctl --user is-active VBot_Offline.service
systemctl is-active apache2 bluetooth bluealsa bluealsa-aplay vbot-bluetooth-agent vbot-bt-source
systemctl is-active nqptp shairport-sync vbot-multiroom-bridge
bluetoothctl list
bluealsactl status
avahi-browse -rt _airplay._tcp
curl -fsS http://127.0.0.1/vbot_api_external/ >/dev/null
```

Giữ Ethernet trong lần cài đầu. Sau khi vào được WebUI, dùng `Wifi.php` kết nối Wi-Fi. Xác nhận Box có IP Wi-Fi và mở được WebUI qua địa chỉ đó trước khi rút LAN. Việc cài này được thực hiện trên thẻ SD và chưa thử khả năng phát AP hay cài lên eMMC.

### Khôi phục quyền đọc Config.json sau reboot

Bản `Lib_System` ARM64 trên Box ghi lại `Config.json` lúc khởi động và tệp mới mất ACL dành cho Apache. JSON vẫn hợp lệ. Đã chạy `bash resource/VBot_Permissions.sh --apply` từ thư mục VBot bằng user `pi` để khôi phục quyền. Với bản build hiện có trên Box, `vbot-config-acl.path` theo dõi tệp và gọi `vbot-config-acl.service` khi tệp thay đổi. Dịch vụ chỉ thêm ACL đọc cho `www-data` nếu Apache đang thiếu quyền đọc. Đã thử bỏ ACL và xác nhận PHP dưới tài khoản `www-data` đọc lại JSON sau khi dịch vụ phục hồi quyền. Khi cập nhật bản build giữ ACL trong lúc ghi nguyên tử, kiểm tra lại sau reboot trước khi bỏ hai unit tương thích này.

`Config.php` cần quyền liệt kê `resource/sound/welcome` và đọc các tệp âm thanh trong đó. Lần clone của bộ cài tạo thư mục với quyền riêng của `pi`. Đã thêm ACL chỉ đọc/liệt kê cho Apache vào `resource/VBot_Permissions.sh` và bộ cài TX3 Mini. Kiểm tra PHP dưới tài khoản `www-data` đã đọc được một tệp âm thanh chào trên Box.

Đã kiểm tra lại quyền PHP với `resource/action_registry.json` và `BackList.json`. `www-data` có quyền ghi riêng vào `BackList.json` vì WebUI có thao tác cập nhật danh sách chặn. Quy tắc udev `99-vbot-respeaker.rules` chỉ áp dụng thiết bị USB `2886:0018`, cấp quyền điều khiển USB cho nhóm `plugdev`. Khi `lsusb -d 2886:0018` không trả thiết bị thì cần xử lý nhận diện USB trước.

Đã đổi hostname thành `VBot-Assistant-Armbian`, tạo `/os_image_created.txt` và cài WebRTC 2.1/PJSUA2 từ ZIP ARM64 đã khớp ABI. Sau restart, log VBot xác nhận đã nạp NS và digital AGC. WebUI đọc phiên bản từ binary khai báo cho dịch vụ, báo BlueALSA 5.0.0 và AirPlay 2 5.8.2. Đã bật daemon và controller Multiroom, chuẩn bị các dịch vụ DLNA/Spotify để bật theo cấu hình, và bật log2ram/zramswap cho lần boot tiếp theo.
