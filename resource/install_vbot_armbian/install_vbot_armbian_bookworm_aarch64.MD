# Cài VBot trên Magicsee N5 với Armbian Bookworm ARM64

Bộ cài dùng |tài khoản `pi`, mật khẩu: `vbot123`| - |tài khoản `root` mật khẩu: `vbot123`| chạy VBot bằng `/usr/bin/python3` và lấy mã từ nhánh `main-arm64` vào `/home/pi/VBot_Offline`.


## Tải bộ cài qua SSH

Cắm LAN, đăng nhập vào Box chạy Armbian Bookworm ARM64 và chọn đúng bộ cài cho bo mạch. Chỉ cần tải script bên dưới. Bộ cài đầy đủ tự tải [Armbian_Backup.zip từ GitHub Releases](https://github.com/marion001/VBot_Offline/releases/download/Armbian_Backup_INSTALL_FULL_LIB/Armbian_Backup.zip) khoảng 349 MiB, không cần chép thủ công vào BOOT.

```bash
cd /var/tmp
curl -fL --retry 3 -o install_vbot_armbian_bookworm_aarch64.sh https://raw.githubusercontent.com/marion001/VBot_Offline/main-arm64/resource/install_vbot_armbian/install_vbot_armbian_bookworm_aarch64.sh &&
sudo bash install_vbot_armbian_bookworm_aarch64.sh --check &&
sudo bash install_vbot_armbian_bookworm_aarch64.sh --install
```

Kiểm tra đúng model và DTB trước khi chạy. Nếu thiếu `curl`, cài bằng `sudo apt-get update && sudo apt-get install -y curl ca-certificates`. Cả hai bước dùng sudo để chia sẻ bộ nhớ đệm tại `/var/cache/vbot-armbian`. Cần trống khoảng 790 MiB với gói hiện tại cho bước tải và giải nén, chưa tính dung lượng cài VBot. Không chạy hai bộ cài cùng lúc.

Bộ cài kiểm tra SHA-256 của n5.tar, DTB và firmware, cùng cú pháp các script phụ. Nếu tải bị gián đoạn, chạy lại lệnh. Để dùng ZIP đã tải sẵn, thêm `VBOT_BACKUP_ZIP=/duong/dan/Armbian_Backup.zip` sau `sudo` và trước `bash`. Máy vẫn cần Internet để tải các gói hệ thống và mã VBot. Sau khi cài thành công và reboot, đăng nhập bằng `pi` rồi chạy `bash /var/tmp/install_vbot_armbian_bookworm_aarch64.sh --verify`.

Khi đóng gói lại, giữ thư mục `Magicsee_N5/` và các script ở gốc ZIP hoặc trong `Armbian_Backup/`. Bạn có thể cập nhật script và README tại cùng URL. Bộ cài dùng ETag của GitHub để nhận biết gói mới. Chỉ dùng ZIP từ nguồn tin cậy vì các script bên trong có thể chạy với quyền root.

## Cài lại trên Magicsee N5 đã có VBot

Nếu thấy `Existing project at /home/pi/VBot_Offline. Run from it.`, bộ cài đã tìm thấy dự án cũ. Bộ cài kiểm tra vị trí tệp `.sh`, nên chỉ đổi thư mục làm việc bằng `cd` vẫn chưa đủ.

Sau khi tải bộ cài vào `/var/tmp` như hướng dẫn trên, đăng nhập bằng `root` và chạy cả hai dòng sau. Lệnh đầu sao chép bộ cài vào thư mục dự án. Lệnh sau chỉ chạy khi sao chép thành công.

```bash
install -m 0755 /var/tmp/install_vbot_armbian_bookworm_aarch64.sh /home/pi/VBot_Offline/install_vbot_armbian_bookworm_aarch64.sh &&
bash /home/pi/VBot_Offline/install_vbot_armbian_bookworm_aarch64.sh --install
```

Giữ nguyên thư mục `/home/pi/VBot_Offline`. Hãy sao lưu cấu hình trước khi cài lại vì bộ cài có thể thay đổi dịch vụ và cấu hình khởi động. Chỉ dùng lệnh này cho **Magicsee N5**.

## Chuẩn bị thẻ mới

1. Flash IMG chuẩn đã cài sẵn VBot Assistant: [TV-Box_Magicsee-N5-S905X_Armbian-Bookworm-arm64](https://drive.google.com/drive/folders/1ZsLbqqSrFqSji5pN8aTRlaIhpqUukthy?usp=drive_link) Trong đây có chứa IMG Debian 12 Bookworm ARM64 Server khớp phiên bản và kernel của Box Magicsee-N5 đã thử

2. **Cắm dây LAN** cho lần cài đầu, boot Box và SSH dưới tài khoản `root` qua IP router cấp. Giữ LAN trong lúc cài và sau lần reboot đầu tiên. Box cần Internet để tải mã nguồn và các gói phụ thuộc.

### Kết nối Wi-Fi khi chưa có SSH

Cắm màn hình HDMI và bàn phím, đăng nhập trực tiếp trên Box rồi chạy `nmtui`. Chọn **Activate a connection**, chọn mạng Wi-Fi và nhập mật khẩu. Dùng `ip -4 -br address` để xem IP của Wi-Fi mà router đã cấp. Sau đó có thể SSH vào IP đó. Nếu không thấy adapter Wi-Fi, xem `nmcli device status` để kiểm tra driver và trạng thái thiết bị.

Bộ cài lấy mạng con riêng từ giao diện đang được dùng cho tuyến IPv4 ra Internet và giới hạn WebUI trong mạng con đó. NetworkManager quản lý kết nối Wi-Fi thông thường. Bộ cài tắt unit AP cũ có tên `wifi-connect.service`.

Nếu Box đã được cài riêng `vbot-wifi-manager.service`, service này vẫn tự chạy cùng NetworkManager. Khi không có LAN hoặc Wi-Fi đang kết nối, nó chờ khoảng 45 giây và thử hồ sơ Wi-Fi đã lưu trước khi bật AP `VBot_Assistant`. Kết nối vào AP mở này rồi mở `http://192.168.4.1`. Portal tắt khi có LAN hoặc khi Box đã nhận địa chỉ IP từ Wi-Fi nhà.

Khi chưa lưu hồ sơ Wi-Fi nào, AP duy trì để chờ cấu hình. Nếu đã có hồ sơ lưu, AP có thể tạm tắt khi không có thiết bị kết nối để Box thử lại mạng đã lưu.

## Cài và kiểm tra

```bash
sudo bash /var/tmp/install_vbot_armbian_bookworm_aarch64.sh --check &&
sudo bash /var/tmp/install_vbot_armbian_bookworm_aarch64.sh --install
```

`--check` kiểm tra mã băm. Khi phân vùng gốc thiếu chỗ, `--install` kiểm tra bố cục thẻ và mở rộng ext4 nếu phù hợp. Bộ cài **tự động tạo tài khoản SSH mặc định là `pi` / mật khẩu `vbot123`** (không cần nhập tay), thiết lập sudo không mật khẩu cho tài khoản này và cấu hình DTB cùng firmware Bluetooth. *(Khuyến nghị đổi lại mật khẩu bằng lệnh `passwd pi` sau khi cài xong nếu cần bảo mật).*

Khi bộ cài báo `Installed.`, reboot rồi SSH bằng `pi` để kiểm tra:

```bash
bash /var/tmp/install_vbot_armbian_bookworm_aarch64.sh --verify
```

Mở WebUI, thử gọi VBot, phát qua loa và quét lưu danh sách thiết bị. Nếu muốn chuyển sang Wi-Fi, giữ LAN trong lúc vào `http://IP_LAN_CUA_BOX/Wifi.php` để quét và kết nối Wi-Fi nhà. Tìm IP Wi-Fi trên router hoặc chạy `ip -4 -br address`. **Chỉ rút LAN sau khi mở được WebUI bằng IP Wi-Fi.** Giữ bản gói cài trên máy tính để có thể cài lại.

Nếu cần quét, kết nối hoặc đọc log Wi-Fi bằng dòng lệnh, xem [Kiểm tra và kết nối Wi-Fi qua SSH](README.md#kiểm-tra-và-kết-nối-wi-fi-qua-ssh).

Bộ cài tự tải DTB, firmware Bluetooth và `n5.tar` trong `Magicsee_N5/`. Chỉ dùng với Magicsee N5 đúng phần cứng. Xem [hướng dẫn cho các TV Box khác](README.md).
