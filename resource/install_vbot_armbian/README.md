# Hướng dẫn cài VBot trên TV Box chạy Armbian

Hướng dẫn này dành cho TV Box có thể boot Armbian từ thẻ nhớ hoặc USB. Quy trình gồm chọn ảnh theo bo mạch, kiểm tra phần cứng, chọn bản VBot đúng ABI Python, thử âm thanh, rồi bật service và WebUI.

Chương trình chạy trên IMG OS: **Armbian_bookworm_arm64_server_...**

| Thiết bị | Cách cài |
| --- | --- |
| Magicsee N5, Amlogic S905X, RAM 2 GB, ROM 16 GB, ảnh Bookworm ARM64 đã thử | Dùng [bộ cài và hướng dẫn Magicsee N5](install_vbot_armbian_bookworm_aarch64.MD). |
| TV Box khác đã boot Armbian Bookworm ARM64 và có CPython 3.11 | Dùng [bộ cài chung](install_vbot_armbian_generic.sh). |
| Ảnh Armbian có ABI khác | Chạy kiểm tra bên dưới. Nếu muốn dùng bộ cài hiện tại, chọn ảnh Bookworm ARM64 và DTB phù hợp với bo mạch. |

Bộ cài tự động Magicsee N5 kiểm tra DTB gốc và thiết bị Bluetooth cụ thể trước khi cài. Giữ DTB, firmware, cấu hình ALSA và bộ thư viện đúng cho Box của bạn. Hai máy cùng SoC vẫn có thể dùng bo mạch và chip Wi-Fi hoặc Bluetooth khác nhau.

## Kiểm tra tương thích trước khi cài

Cắm LAN, SSH vào Box rồi chép [check_vbot_compatibility.sh](check_vbot_compatibility.sh) lên máy. Chạy trong thư mục chứa tệp:

```bash
bash check_vbot_compatibility.sh
```

Script chỉ đọc thông tin hệ thống. Kết quả **Đủ điều kiện cơ bản** cho phép chuyển sang bước kiểm tra riêng của bộ cài. Nếu báo **Chưa đủ điều kiện**, đọc các dòng `[CHƯA ĐẠT]` để biết cần xử lý gì. Ví dụ, Armbian Trixie có Python 3.13 sẽ báo khác ABI của bản VBot Bookworm dùng Python 3.11. Các dòng `[LƯU Ý]` về Wi-Fi, Bluetooth, mic hoặc loa giúp kiểm tra thiết bị tùy chọn.

Thêm `--online` nếu muốn kiểm tra kết nối tới GitHub và kho Debian. Nếu bộ cài cần chỉ định mạng LAN, dùng cùng CIDR khi kiểm tra, ví dụ `bash check_vbot_compatibility.sh --lan 192.168.1.0/24`.

## Cắm LAN khi cài lần đầu

1. **Cắm dây LAN** vào router trước khi boot Box. Dùng IP router cấp để SSH và chạy bộ cài. Giữ dây LAN trong lúc cài VBot và WebUI, kể cả lần reboot kiểm tra.
2. Sau khi WebUI hoạt động, mở `http://IP_LAN_CUA_BOX/Wifi.php`. Bấm **Quét Mạng Wifi**, chọn Wi-Fi nhà và nhập mật khẩu. Giữ dây LAN trong lúc Box kết nối Wi-Fi.
3. Xem IP Wi-Fi mới trên router hoặc bằng lệnh `ip -4 -br address` qua SSH. **Chỉ rút LAN sau khi mở được WebUI bằng IP Wi-Fi.** IP Wi-Fi có thể khác IP LAN.

Cách này dùng Wi-Fi nhà để truy cập VBot, nên vẫn áp dụng được trên Box không phát được AP cấu hình.

### Kiểm tra và kết nối Wi-Fi qua SSH

Dùng các lệnh dưới đây khi muốn kiểm tra nhanh hoặc khi WebUI chưa hoạt động. Giữ dây LAN trong lúc SSH. Nếu đang dùng tài khoản `root`, bỏ tiền tố `sudo`. Box khác có thể có tên giao diện Wi-Fi khác `wlan0`. Dùng tên hiển thị ở bước đầu.

1. Kiểm tra NetworkManager, trạng thái radio và tên giao diện:

   ```bash
   systemctl is-active NetworkManager
   nmcli device status
   nmcli radio wifi
   ip -4 -br address
   ```

2. Bật radio nếu đang tắt, rồi quét mạng:

   ```bash
   sudo nmcli radio wifi on
   sudo nmcli --wait 15 device wifi list ifname wlan0 --rescan yes
   ```

3. Kết nối Wi-Fi. Thay `TEN_WIFI` bằng SSID của bạn. `--ask` sẽ hỏi mật khẩu trong terminal, tránh ghi mật khẩu vào lịch sử lệnh:

   ```bash
   sudo nmcli --ask --wait 30 device wifi connect "TEN_WIFI" ifname wlan0
   nmcli -f NAME,TYPE,DEVICE connection show --active
   ```

   NetworkManager lưu hồ sơ khi kết nối thành công. Nếu đã lưu hồ sơ nhưng chưa bật tự kết nối, lấy tên hồ sơ ở lệnh trên rồi dùng `sudo nmcli connection modify "TEN_HO_SO" connection.autoconnect yes`.

4. Xác nhận IP và đường kết nối qua Wi-Fi trước khi rút LAN:

   ```bash
   ip -4 -br address show dev wlan0
   ip -4 route show default dev wlan0
   ```

   Từ máy khác trong cùng mạng, mở WebUI hoặc SSH vào IP Wi-Fi vừa thấy. Phiên SSH đang mở qua LAN có thể ngắt khi rút dây.

Nếu `nmcli device status` không thấy giao diện Wi-Fi, kiểm tra driver bằng `iw dev` và nhật ký kernel. Nếu giao diện có mặt nhưng không quét được, kiểm tra `rfkill list` nếu máy có công cụ này. Nếu quét được nhưng kết nối thất bại, xem mật khẩu, tín hiệu và log NetworkManager:

```bash
sudo journalctl -b -u NetworkManager -n 60 --no-pager
```

Nếu đã cài Wi-Fi Manager riêng, dùng `systemctl is-active vbot-wifi-manager` và `sudo journalctl -b -u vbot-wifi-manager -n 60 --no-pager` để kiểm tra AP dự phòng. Wi-Fi client kết nối được với router chưa xác nhận rằng card cũng phát được AP.

## Cài tự động trên các TV Box Bookworm ARM64 khác

Sau khi `check_vbot_compatibility.sh` báo đủ điều kiện cơ bản, chép [install_vbot_armbian_generic.sh](install_vbot_armbian_generic.sh) lên Box. Chạy `--check` của bộ cài trước. Nếu bước này đạt, chạy `--install`:

```bash
bash install_vbot_armbian_generic.sh --check
sudo bash install_vbot_armbian_generic.sh --install
```

Nếu đã đăng nhập `root`, chạy trực tiếp lệnh thứ hai bằng `bash`. Bộ cài nhận mạng LAN từ Ethernet, kiểm tra ABI và dung lượng, **tự động đặt tài khoản SSH mặc định là `pi` / mật khẩu `vbot123`**, và hỏi mật khẩu đăng nhập WebUI (nhấn `Enter` để dùng mặc định `vbot123`). Box cần Internet để tải APT, pip, Composer và nhánh `main-arm64`. Bộ cài dành cho lần cài mới tại `/home/pi/VBot_Offline`. Nếu thư mục này đã tồn tại, hãy giữ bản sao rồi xử lý cài đặt cũ trước khi tiếp tục. *(Khuyến nghị đổi lại mật khẩu bằng lệnh `passwd pi` sau khi cài xong nếu cần bảo mật).*

| Nhóm cấu hình | Bộ cài chung |
| --- | --- |
| Phần dùng chung từ lần cài Magicsee N5 | Tài khoản `pi`, mã VBot, pip cho Python hệ thống, kiểm tra phụ thuộc, Apache/PHP/SSH2, proxy API, Composer cho Google Drive, Apache ACL, thư mục sao lưu/quét thiết bị, service VBot, Mosquitto và Avahi. |
| Tùy chọn | Dùng `--lan 192.168.1.0/24` để chọn CIDR LAN của bạn. Dùng `--requirements /đường/dẫn/requirements-box.txt` cho các phiên bản thay thế đã kiểm thử, dạng `gói==phiên_bản`. Dùng `--python-archive /đường/dẫn/n5.tar` để lấy riêng bộ gói Python đã thử từ bản sao Magicsee N5 cho ảnh có cùng ABI. Hai tùy chọn danh sách riêng và archive dùng riêng từng lần. Dùng `--sudo-nopasswd` nếu muốn cấp toàn quyền sudo không mật khẩu cho `pi`. |
| Dịch vụ âm thanh tùy chọn | Dùng `--airplay` để cài Shairport Sync của Bookworm. Dùng `--bluetooth-audio` để cài BlueALSA và plugin ALSA của Bookworm. |
| Phần theo từng bo mạch | DTB, firmware UART Bluetooth, ALSA loopback, BlueALSA tùy biến, AEC3, Multiroom, EQ, HomeKit, BLE cấp Wi-Fi, AP dự phòng, DLNA và Spotify cần chuẩn bị riêng trước khi bật. Script giữ cấu hình boot của ảnh đang chạy và dùng âm thanh ALSA cơ bản. |

### AirPlay, Bluetooth và các mục cài đặt trong FAQ

Để cài cả hai dịch vụ cùng WebUI trong lần cài mới, chạy từ thư mục chứa script. Có thể bỏ tùy chọn của dịch vụ không dùng.

```bash
bash install_vbot_armbian_generic.sh --check --airplay --bluetooth-audio
sudo bash install_vbot_armbian_generic.sh --install --airplay --bluetooth-audio
```

Nếu muốn cài cả hai dịch vụ và dùng quyền sudo không mật khẩu cho tài khoản `pi` như trên Magicsee N5, chạy lệnh cài với `--install --airplay --bluetooth-audio --sudo-nopasswd`. WebUI dùng SSH dưới tài khoản `pi` cho những thao tác cần sudo, gồm kết nối Wi-Fi. Bộ cài giữ cấu hình mạng của ảnh Armbian đang dùng. `--check` và `--verify` báo khi NetworkManager chưa chạy hoặc driver chưa cung cấp giao diện Wi-Fi.

| Mục trong FAQ và WebUI | Trên các Box dùng bộ cài chung |
| --- | --- |
| WebUI, API VBot, thư viện Python và SpeexDSP | Cài tự động Apache, PHP, SSH2, proxy API, quyền dữ liệu WebUI và các thư viện đã chốt phiên bản. `--verify` kiểm tra lại WebUI và API. |
| Google Drive, Google STT/TTS và các dịch vụ đám mây | Cài thư viện dùng chung. Người dùng nhập OAuth Desktop, token hoặc thông tin tài khoản của mình trong WebUI. |
| AirPlay | `--airplay` cài [Shairport Sync của Bookworm](https://packages.debian.org/bookworm/shairport-sync) cho AirPlay audio cơ bản. Thử phát từ một thiết bị trong LAN và kiểm tra đầu ra ALSA mặc định của Box. Cấu hình AirPlay 2 và `nqptp` thuộc bộ cài Magicsee N5. |
| Bluetooth audio | `--bluetooth-audio` bật BlueZ, `bluealsa` và `bluealsa-aplay` từ [gói Bookworm](https://packages.debian.org/bookworm/arm64/bluez-alsa-utils/filelist). Kiểm tra controller bằng `bluetoothctl list`, ghép đôi và thử từng chiều âm thanh. Codec AAC, Bluetooth Agent, A2DP Source riêng của VBot và PAN cần cấu hình riêng nếu sử dụng. |
| Wi-Fi, BLE cấp Wi-Fi, AP dự phòng | Cài lần đầu qua Ethernet. Sau đó cấu hình Wi-Fi qua `Wifi.php` hoặc dùng lệnh SSH ở phần trên. BLE và AP cần driver và chế độ radio tương thích của từng Box. |
| Home Assistant, HomeKit, Tuya, DLNA, Spotify và Multiroom | Thiết lập theo thiết bị, tài khoản và đường âm thanh đang dùng. |
| Cloudflare Tunnel và Tailscale Funnel | Cài riêng khi cần truy cập từ ngoài. WebUI của bộ cài chung phục vụ LAN. |
| ZRAM, log2ram, GPIO, IR, OLED và âm thanh I²S | Kiểm tra tính năng có sẵn của ảnh Armbian, chân trên bo mạch và driver trước khi cấu hình. |

Sau khi cài, `--verify` kiểm tra các dịch vụ AirPlay và BlueALSA đã chọn. Trạng thái `active` cần được kiểm chứng thêm bằng một lần phát thật trên loa của Box.

Mặc định script dùng **142 phiên bản Python đã đối chiếu** trong `resource/pip_list_lib_armbian_bookworm_aarch64.txt`. Các gói APT được lấy từ kho Bookworm của ảnh, chỉ cài thêm gói còn thiếu và ghi lại phiên bản thực vào `/var/lib/vbot-armbian/apt-versions.tsv`. Với Python, pip cài hoặc điều chỉnh đúng phiên bản đã khóa. SpeexDSP NS 0.1.2 được build từ revision cố định nếu chưa nạp được bản đúng. Script đối chiếu lại từng phiên bản, chạy `pip check`, thử import các mô-đun và kiểm tra thư viện động của các tệp `.so` ARM64. Khi dùng `--python-archive`, script kiểm tra SHA-256 rồi chỉ khôi phục gói Python. DTB, firmware, binary và cấu hình hệ thống của Magicsee N5 vẫn thuộc bộ cài riêng.

Nếu VBot đã có trên Box và chỉ cần sửa thư viện, chạy:

```bash
sudo bash install_vbot_armbian_generic.sh --repair-deps
```

`--repair-deps` cũng áp lại ACL trên bản cài có dấu quản lý quyền. `--verify` đối chiếu các gói APT, dùng danh sách phiên bản Python đã lưu và kiểm tra lại quyền WebUI.

Chế độ này cài APT/pip còn thiếu, khôi phục đúng các phiên bản đã ghi trong `/var/lib/vbot-armbian/python-requirements.txt` nếu có, rồi chạy kiểm tra lại. Cấu hình VBot, âm thanh và các unit đang dùng được giữ nguyên. Kết quả cũng là mốc so sánh của `Lib_pip.php` trên bản WebUI có hỗ trợ. Nếu một gói đúng phiên bản không có wheel tương thích, hãy xem lỗi build hoặc dùng archive đã xác minh khi cài mới. Google Drive vẫn cần thông tin OAuth cá nhân.

Sau khi cài, đăng nhập SSH bằng `pi` và chạy từ thư mục chứa script:

```bash
bash install_vbot_armbian_generic.sh --verify
```

Hai bộ cài Armbian và hai updater dùng chung `VBot_Permissions.sh` để áp dụng và kiểm tra quyền thư mục chương trình, cấu hình, dữ liệu quét thiết bị và dữ liệu sao lưu. Trên bản cài Armbian được quản lý, có thể kiểm tra hoặc sửa lại quyền từ tài khoản `pi`:

```bash
cd ~/VBot_Offline
bash resource/VBot_Permissions.sh --check
bash resource/VBot_Permissions.sh --apply
```

`--check` đối chiếu ACL hiệu lực. Nếu `pi` có sudo không mật khẩu, lệnh còn thử tạo và xóa tệp dưới tài khoản Apache. `--verify` của bộ cài kiểm tra thêm vùng sao lưu trả HTTP 403 khi truy cập trực tiếp. Các bước OTA tự áp dụng quyền trước và sau khi thay tệp, kể cả khi khôi phục bản sao lưu.

Mở WebUI tại IP của Box, chọn mic và loa rồi thử gọi VBot. Phần cài thủ công bên dưới giải thích cách kiểm tra từng lớp nếu có lỗi. Bộ cài chung chưa được chạy trọn quy trình trên từng model TV Box.

Nếu cài đặt dừng sau khi clone mã, xem dòng báo lỗi trước khi chạy lại. Thư mục VBot và cấu hình đã tạo được giữ để kiểm tra và sao lưu.
##
## Cài Thủ Công Trên Các TV Box Bookworm ARM64 khác
## 1. Chọn ảnh và boot thử

### Với TV-Box Magicsee N5, S905X, RAM 2 GB, ROM 16 GB

Chọn ảnh **Ophub Armbian 26.11.0, Debian 12 Bookworm, ARM64, Server**, kernel **6.12.120-ophub**. Tệp phát hành khớp các thông số của ảnh đã chạy trên Box thử là:

```text
Armbian_26.11.0_amlogic_s905x_bookworm_6.12.120_server_2026.12.01.img.gz
```

[Tải đúng tệp IMG từ Ophub](https://github.com/ophub/amlogic-s9xxx-armbian/releases/download/Armbian_bookworm_arm64_server_2026.12/Armbian_26.11.0_amlogic_s905x_bookworm_6.12.120_server_2026.12.01.img.gz)

Sau khi flash, mở phân vùng boot và kiểm tra mục `FDT` trong `uEnv.txt`. Bộ cài riêng yêu cầu DTB gốc sau đây, có SHA-256 khớp với tệp trong gói `Armbian_Backup/Magicsee_N5`:

```ini
FDT=/dtb/amlogic/meson-gxl-s905x-magicsee-n5.dtb
```

Nếu ảnh thiếu DTB này hoặc bộ cài báo `Base DTB mismatch`, hãy kiểm tra lại ảnh và gói cài trước khi tiếp tục. Bộ cài mới chọn DTB Bluetooth đã sửa sau khi đặt firmware. Xem [các bước chép thẻ dành riêng cho Magicsee N5](install_vbot_armbian_bookworm_aarch64.MD).

### Các TV Box khác

Trong [trang phát hành Ophub](https://github.com/ophub/amlogic-s9xxx-armbian/releases), tìm đúng nhóm IMG **`Armbian_bookworm_arm64_server_...`**. Chọn tệp theo đúng model hoặc biến thể bo mạch được tài liệu Ophub chỉ định. Tên tệp thường có dạng `Armbian_<phiên-bản>_<nền-tảng>_<bo-mạch>_bookworm_<kernel>_server_<ngày>.img.gz`. Với bộ cài chung VBot, chọn **Bookworm ARM64 Server**. Số kernel và tên bo mạch có thể khác mẫu Magicsee N5.

1. Ghi lại model đầy đủ, phiên bản bo mạch nếu biết, SoC và dung lượng RAM. Chọn ảnh có hướng dẫn boot cho đúng model. Dùng tài liệu của nơi cung cấp ảnh để xác định cách kích hoạt boot từ thẻ hoặc USB. [Danh sách thiết bị và hướng dẫn Ophub](https://github.com/ophub/amlogic-s9xxx-armbian#supported-devices)
2. Sao lưu dữ liệu cần giữ, rồi flash vào **thẻ hoặc USB thử nghiệm**. Kiểm tra đúng ổ đích vì thao tác flash ghi đè dữ liệu trên ổ đó. Giữ bản Android hoặc thẻ đang chạy để có thể quay lại khi cần.
3. Boot theo hướng dẫn của ảnh, cắm LAN và xem IP router cấp cho Box. Đăng nhập SSH bằng tài khoản khởi tạo của ảnh. Với ảnh Ophub mới, thông tin mặc định được công bố trong tài liệu của ảnh. Đổi mật khẩu khi đăng nhập lần đầu. [Thông tin đăng nhập mặc định Ophub](https://github.com/ophub/amlogic-s9xxx-armbian#default-information-for-armbian-system)
4. Kiểm tra Box khởi động lại ổn định từ thẻ và SSH vào được trước khi cài VBot. Việc chuyển hệ điều hành vào eMMC là bước riêng theo hướng dẫn của từng model.

## 2. Kiểm tra hệ điều hành, ABI và dung lượng

Chạy trên Box:

```bash
cat /etc/os-release
tr -d '\0' </proc/device-tree/model; echo
uname -m
dpkg --print-architecture
/usr/bin/python3 -c 'import struct, sys, sysconfig; print(sys.version.split()[0], struct.calcsize("P") * 8, sysconfig.get_config_var("SOABI"))'
lsblk -o NAME,SIZE,FSTYPE,MOUNTPOINTS
df -hT /
ip -br address
```

Chọn nhánh theo **ABI của Python đang chạy**. Một kernel ARM64 vẫn có thể chạy hệ điều hành và Python ARM32.

| Kết quả kiểm tra Python | Bản VBot phù hợp |
| --- | --- |
| CPython 3.11 ARM64, ABI `cpython-311-aarch64-linux-gnu` | Nhánh `main-arm64` có các mô-đun ARM64 tương ứng. |
| CPython 3.9 ARM32 hard-float, ABI `cpython-39-arm-linux-gnueabihf` | Nhánh `main` có các mô-đun ARM32 tương ứng. |
| CPython hoặc ABI khác | Dùng bản phát hành khớp ABI hoặc tự build từ mã nguồn trên môi trường đích. |

Nếu `/` còn ít chỗ, kiểm tra phần chưa phân vùng bằng `lsblk` và dùng quy trình mở rộng rootfs của ảnh đang chạy. Tên phân vùng trên Box khác có thể là `mmcblk0`, `mmcblk1` hoặc tên ổ USB. Xác định thiết bị đang gắn tại `/` trước khi thay đổi kích thước. Bộ cài Magicsee N5 cần hơn khoảng 5 GiB trống để giải nén và cài các thành phần.

## 3. Chuẩn bị tài khoản và lấy mã

Ví dụ dưới đây dùng tài khoản `pi`. Nếu ảnh đã có tài khoản phù hợp, có thể dùng tài khoản đó và thay đường dẫn tương ứng khi cấu hình service. Chạy các lệnh quản trị từ tài khoản đang có sudo hoặc bỏ tiền tố `sudo` nếu đang đăng nhập root.

```bash
sudo apt update
sudo apt install git alsa-utils vlc python3 python3-pip usbutils
```

Tạo tài khoản nếu chưa có, đặt mật khẩu riêng và thêm vào nhóm âm thanh:

```bash
id pi >/dev/null 2>&1 || sudo adduser pi
sudo usermod -aG audio pi
```

Đăng nhập lại bằng `pi` để nhận nhóm mới. Với Box Bookworm chạy CPython 3.11 ARM64, lấy mã như sau. Với bản ARM32 có ABI phù hợp, thay `main-arm64` bằng `main`.

```bash
git clone --single-branch --branch main-arm64 https://github.com/marion001/VBot_Offline.git ~/VBot_Offline
cd ~/VBot_Offline
```

Nếu đã có thư mục VBot, sao lưu cấu hình và dữ liệu cá nhân trước khi cập nhật. Giữ thông tin đăng nhập, token và bản sao cấu hình bên ngoài cây mã đưa lên GitHub.

## 4. Cài thư viện Python

Box Magicsee N5 đã thử chạy `/usr/bin/python3`, với các gói bổ sung trong vùng gói của tài khoản `pi`. Khi cài thủ công, dùng cùng một tài khoản và cùng trình Python cho lệnh pip, kiểm tra thủ công và service.

- Tham khảo `resource/requirements_arm64.txt` nếu dùng Bookworm ARM64. Danh sách có cả mục dành cho Raspberry Pi. Rà lại các gói GPIO, LED và thư viện phụ thuộc phần cứng trước khi cài trên TV Box.
- Với ARM32, đối chiếu `resource/pip_list_lib.txt` và tài liệu trong bản phát hành. Danh sách phiên bản là dữ liệu đối chiếu. Dùng tệp requirements dành cho hệ đích để cài gói.
- Ưu tiên các gói native do Debian cung cấp khi phù hợp với ABI. Với gói bổ sung qua pip trên Bookworm, cài dưới tài khoản chạy VBot. Ví dụ với danh sách đã rà cho Box:

```bash
/usr/bin/python3 -m pip install --user --break-system-packages -r requirements-box.txt
/usr/bin/python3 -m pip check
```

`requirements-box.txt` trong ví dụ là tệp bạn đã chuẩn bị từ danh sách của bản phát hành, chỉ gồm các gói phù hợp với Box. Kiểm tra thư viện nào báo xung đột trước khi thay phiên bản. Danh sách kiểm tra của Magicsee N5 trong `resource/pip_list_lib_armbian_bookworm_aarch64.txt` phản ánh bộ gói của ảnh thử.

## 5. Chọn mic, loa và thiết bị ngoại vi

Liệt kê card và kiểm tra một kênh thu trước khi chạy VBot:

```bash
lsusb
cat /proc/asound/cards
arecord -l
aplay -l
amixer scontrols
```

1. Chọn card capture và playback theo tên ALSA. Nếu có USB sound card hoặc ReSpeaker, ưu tiên tên thiết bị cố định trong cấu hình VBot. ID số có thể đổi theo thứ tự cắm USB và thứ tự kernel nhận card.
2. Thử thu và phát trực tiếp với thiết bị đã chọn. Thay `TEN_CARD_MIC` và `TEN_CARD_LOA` bằng tên trong `/proc/asound/cards`, và chỉnh số thiết bị theo kết quả `arecord -l` hoặc `aplay -l`.

   ```bash
   arecord -D plughw:TEN_CARD_MIC,0 -f S16_LE -r 16000 -c 1 -d 3 /tmp/vbot-mic-test.wav
   aplay -D plughw:TEN_CARD_LOA,0 /tmp/vbot-mic-test.wav
   ```

3. Trong WebUI, chọn thiết bị thu, thiết bị phát và tên điều khiển mixer, rồi khởi động lại VBot để áp dụng. Có thể bắt đầu với microWakeWord. Chỉ bật LED ReSpeaker nếu đúng model USB và quyền thiết bị đã được cấp. Tắt nút GPIO theo sơ đồ Raspberry Pi nếu Box không có bố trí chân phù hợp.
4. Nếu dùng Bluetooth, chạy `bluetoothctl list` để xác nhận có controller. Sau đó thử ghép đôi, kiểm tra đầu phát và đầu thu theo nhu cầu. Với cấu hình BlueALSA, `bluealsactl status` cho biết adapter và codec khả dụng. Driver, firmware và DTB thuộc về từng bo mạch.

### Cấu hình khi thay mic USB hoặc USB sound card

Bạn có thể thay thiết bị mà không cần flash lại ảnh hoặc build lại VBot nếu Armbian nhận được card. Cắm thiết bị, kiểm tra bằng các lệnh ở trên rồi tải lại **WebUI → Config.php** để danh sách hiển thị card mới.

| Phần cứng mới | Chọn trong `Config.php` |
| --- | --- |
| Mic USB riêng, giữ loa cũ | Đổi **Thiết bị thu âm (mic)**. Giữ cấu hình đầu phát và mixer đang dùng. |
| USB sound card chỉ dùng để phát | Đổi **Thiết bị phát (loa)** và chọn **Tên thiết bị (alsamixer)** có điều khiển âm lượng phù hợp với đầu phát mới. |
| USB sound card có cả mic và loa | Chọn đầu thu và đầu phát riêng. Một số card có đầu cắm mic và tai nghe nhưng hệ điều hành liệt kê chúng ở hai mục khác nhau. |
| Tháo ReSpeaker để dùng card khác | Chọn lại cả đầu thu và đầu phát cần dùng. Tắt LED ReSpeaker nếu đã tháo thiết bị. |

Ví dụ một card có tên ALSA `ArrayUAC10` và dùng thiết bị số `0` sẽ xuất hiện dưới dạng `ArrayUAC10,0`. Chọn theo tên card trong danh sách giúp tránh nhầm khi số thứ tự card đổi sau reboot. Nếu mục thu âm để **Dùng ID Mic bên dưới**, nhấn **Tìm Kiếm ID Mic** sau khi cắm USB rồi chọn lại ID. Tên điều khiển mixer chọn theo kết quả `amixer -c TEN_CARD_LOA scontrols` hoặc nút **Tìm Kiếm** cạnh trường alsamixer. Tên mixer chỉ phục vụ chỉnh âm lượng.

Nếu **Thiết bị phát (loa)** không xuất hiện, ảnh đang dùng chưa có tuyến `dmixer` mà bộ chọn này cần. Hãy cấu hình thiết bị phát mặc định của ALSA theo tài liệu của ảnh. Trên ảnh Magicsee N5 đã cấu hình sẵn ReSpeaker, khi thay hẳn card cần kiểm tra các tham chiếu `ArrayUAC10` trong `/etc/asound.conf`. Sao lưu tệp trước khi sửa và thử `aplay -D default /tmp/vbot-mic-test.wav` sau khi đổi tuyến. Dùng tên card lấy từ chính Box.

Sau khi lưu, khởi động lại service từ tài khoản chạy VBot:

```bash
systemctl --user restart VBot_Offline.service
systemctl --user status VBot_Offline.service --no-pager
```

Thử gọi VBot và nghe phản hồi trước. Nếu âm báo và phản hồi có tiếng nhưng AirPlay, Bluetooth, Multiroom hoặc EQ vẫn im, kiểm tra riêng đầu ra của dịch vụ và tuyến ALSA dùng chung. Các dịch vụ đó có thể vẫn trỏ về card cũ. Nếu thiết bị chưa hiện trong `arecord -l` hoặc `aplay -l`, kiểm tra cổng USB, dây và driver trước khi đổi cấu hình VBot.

## 6. Chạy thử VBot và bật tự khởi động

Chạy bằng tài khoản `pi` từ thư mục dự án:

```bash
cd ~/VBot_Offline
OPENBLAS_NUM_THREADS=1 /usr/bin/python3 -u Start.py
```

Chờ log báo VBot sẵn sàng, gọi từ đánh thức, thử nghe phản hồi và kiểm tra API theo cổng trong `Config.json`. Sau đó dừng lần chạy thủ công bằng Ctrl+C trước khi khởi chạy một bản khác.

Khi chạy tay ổn định, tạo `~/.config/systemd/user/VBot_Offline.service` dưới `pi`. Nếu dùng tài khoản khác, thay đường dẫn `/home/pi`:

```ini
[Unit]
Description=VBot Offline

[Service]
Type=simple
WorkingDirectory=/home/pi/VBot_Offline
Environment=OPENBLAS_NUM_THREADS=1
ExecStart=/usr/bin/python3 -u /home/pi/VBot_Offline/Start.py
Restart=on-failure
RestartSec=10

[Install]
WantedBy=default.target
```

Dùng phiên quản trị để chạy `sudo loginctl enable-linger pi`. Sau đó, dưới tài khoản `pi`, chạy:

```bash
systemctl --user daemon-reload
systemctl --user enable --now VBot_Offline.service
systemctl --user status VBot_Offline.service
journalctl --user -u VBot_Offline.service -n 60 --no-pager
```

Để cô lập lỗi khởi động, dùng `systemctl --user disable --now VBot_Offline.service` và chạy tay lại. Nếu ảnh chưa có journal cho phiên người dùng, xem log VBot và nhật ký của unit từ tài khoản quản trị.

## 7. Cấu hình WebUI và tính năng tùy chọn

1. Cài Apache và PHP từ kho của hệ điều hành, gồm các extension VBot dùng như SSH2, cURL, mbstring, XML, ZIP, GD và SQLite. Đặt DocumentRoot vào `/home/pi/VBot_Offline/html`. Chỉ cho phép truy cập từ localhost và mạng LAN tin cậy.
2. Nếu dùng proxy API, bật `proxy` và `proxy_http` cho Apache. Dùng tuyến `/vbot_api_external/` tới API VBot cục bộ, mặc định `http://127.0.0.1:5002/`. Chạy `apache2ctl configtest` trước khi reload.
3. Tài khoản Apache cần quyền đi qua thư mục cha, đọc WebUI và quyền ghi ở đúng các thư mục dữ liệu cần thiết. Tạo trước thư mục sao lưu Config bên ngoài DocumentRoot và các thư mục JSON cho danh sách thiết bị. Giữ khóa, token và bản sao Config riêng tư. Bộ cài Magicsee N5 có ví dụ cấp các ACL cụ thể.
4. Trong cấu hình WebUI, dùng thông tin SSH của tài khoản chạy VBot. Kiểm tra `Lib_pip.php` bằng đúng Python dùng trong service. Nếu không muốn sử dụng một tính năng cần quản trị tự động, thiết lập service đó từ phiên SSH quản trị.
5. Chỉ bật AirPlay, Bluetooth, Multiroom, EQ, DLNA hoặc Spotify sau khi thử được luồng mic và loa. Mỗi tính năng có thành phần hệ thống hoặc thư viện native riêng. Google Drive cần tệp OAuth Desktop và bước xác thực của tài khoản người dùng. [Cấu hình và FAQ](../../README.md)

## 8. Kiểm tra sau reboot

| Kiểm tra | Kết quả cần thấy |
| --- | --- |
| `systemctl --user is-active VBot_Offline` dưới tài khoản VBot | `active`. |
| WebUI và API | WebUI đăng nhập được. API phản hồi qua tuyến proxy nếu đã cấu hình. |
| Mic, loa và wake word | VBot nhận tín hiệu đánh thức, nghe câu hỏi và phát phản hồi. |
| Ethernet, Wi-Fi và quét Client | IP đúng theo kết nối. Nếu bật Wi-Fi, quét được mạng. Quét VBot hoặc Client xong có thể lưu danh sách. |
| Bluetooth và EQ | Có controller nếu phần cứng hỗ trợ. Ghép đôi và phát thử. Kiểm tra EQ nghe được thay đổi khi bật. |
| `/usr/bin/python3 -m pip check` dưới tài khoản VBot | Các yêu cầu phiên bản đang cài không xung đột. |

Nếu Box mất mạng khi bật VBot, tạm tắt tự khởi động từ console hoặc SSH, sau đó chạy tay để lấy lỗi đầu tiên. Khi gửi nhật ký hỗ trợ, kèm model bo mạch, ảnh đang dùng, kết quả ABI Python, danh sách card âm thanh và log startup. Che mật khẩu, token và khóa riêng trước khi chia sẻ.
