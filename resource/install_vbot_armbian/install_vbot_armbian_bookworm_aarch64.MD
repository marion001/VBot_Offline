# Cài VBot trên Magicsee N5 với Armbian Bookworm ARM64

Bộ cài dùng |tài khoản `pi`, mật khẩu: `vbot123`| - |tài khoản `root` mật khẩu: `vbot123`| chạy VBot bằng `/usr/bin/python3` và lấy mã từ nhánh `main-arm64` vào `/home/pi/VBot_Offline`.

## Chuẩn bị thẻ mới

1. Đưa bản ARM64 tương thích với CPython 3.11 và mã WebUI cập nhật lên nhánh `main-arm64`.

2. Flash IMG chuẩn: [TV-Box_Magicsee-N5-S905X_Armbian-Bookworm-arm64](https://drive.google.com/drive/folders/1ZsLbqqSrFqSji5pN8aTRlaIhpqUukthy?usp=drive_link) Trong đây có chứa IMG Debian 12 Bookworm ARM64 Server khớp phiên bản và kernel của Box Magicsee-N5 đã thử

3. **Cắm dây LAN** cho lần cài đầu, boot Box và SSH dưới tài khoản `root` qua IP router cấp. Giữ LAN trong lúc cài và sau lần reboot đầu tiên. Box cần Internet để tải mã nguồn và các gói phụ thuộc.

### Kết nối Wi-Fi khi chưa có SSH

Cắm màn hình HDMI và bàn phím, đăng nhập trực tiếp trên Box rồi chạy `nmtui`. Chọn **Activate a connection**, chọn mạng Wi-Fi và nhập mật khẩu. Dùng `ip -4 -br address` để xem IP của Wi-Fi mà router đã cấp. Sau đó có thể SSH vào IP đó. Nếu không thấy adapter Wi-Fi, xem `nmcli device status` để kiểm tra driver và trạng thái thiết bị.

Bộ cài lấy mạng con riêng từ giao diện đang được dùng cho tuyến IPv4 ra Internet và giới hạn WebUI trong mạng con đó. NetworkManager quản lý kết nối Wi-Fi thông thường. Bộ cài tắt unit AP cũ có tên `wifi-connect.service`.

Nếu Box đã được cài riêng `vbot-wifi-manager.service`, service này vẫn tự chạy cùng NetworkManager. Khi không có LAN hoặc Wi-Fi đang kết nối, nó chờ khoảng 45 giây và thử hồ sơ Wi-Fi đã lưu trước khi bật AP `VBot_Assistant`. Kết nối vào AP mở này rồi mở `http://192.168.4.1`. Portal tắt khi có LAN hoặc khi Box đã nhận địa chỉ IP từ Wi-Fi nhà.

Khi chưa lưu hồ sơ Wi-Fi nào, AP duy trì để chờ cấu hình. Nếu đã có hồ sơ lưu, AP có thể tạm tắt khi không có thiết bị kết nối để Box thử lại mạng đã lưu.

## Cài và kiểm tra

```bash
bash /boot/install_vbot_armbian_bookworm_aarch64.sh --check &&
bash /boot/install_vbot_armbian_bookworm_aarch64.sh --install
```

`--check` kiểm tra mã băm. Khi phân vùng gốc thiếu chỗ, `--install` kiểm tra bố cục thẻ và mở rộng ext4 nếu phù hợp. Bộ cài **tự động tạo tài khoản SSH mặc định là `pi` / mật khẩu `vbot123`** (không cần nhập tay), thiết lập sudo không mật khẩu cho tài khoản này và cấu hình DTB cùng firmware Bluetooth. *(Khuyến nghị đổi lại mật khẩu bằng lệnh `passwd pi` sau khi cài xong nếu cần bảo mật).*

Khi bộ cài báo `Installed.`, reboot rồi SSH bằng `pi` để kiểm tra:

```bash
bash /boot/install_vbot_armbian_bookworm_aarch64.sh --verify
```

Mở WebUI, thử gọi VBot, phát qua loa và quét lưu danh sách thiết bị. Nếu muốn chuyển sang Wi-Fi, giữ LAN trong lúc vào `http://IP_LAN_CUA_BOX/Wifi.php` để quét và kết nối Wi-Fi nhà. Tìm IP Wi-Fi trên router hoặc chạy `ip -4 -br address`. **Chỉ rút LAN sau khi mở được WebUI bằng IP Wi-Fi.** Giữ bản gói cài trên máy tính để có thể cài lại.

Nếu cần quét, kết nối hoặc đọc log Wi-Fi bằng dòng lệnh, xem [Kiểm tra và kết nối Wi-Fi qua SSH](README.md#kiểm-tra-và-kết-nối-wi-fi-qua-ssh).

Gói `Armbian_Backup/Magicsee_N5` là dữ liệu cài riêng và cần được cung cấp cùng bộ cài. Nếu dùng ảnh hoặc thiết bị khác, xem [hướng dẫn TV Box Armbian](README.md).
