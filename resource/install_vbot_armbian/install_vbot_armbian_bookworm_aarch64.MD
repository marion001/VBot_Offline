# Cài VBot trên Magicsee N5 với Armbian Bookworm ARM64

Bộ cài dùng tài khoản `pi`, chạy VBot bằng `/usr/bin/python3` và lấy mã từ nhánh `main-arm64` vào `/home/pi/VBot_Offline`.

## Chuẩn bị thẻ mới

1. Đưa bản ARM64 tương thích với CPython 3.11 và mã WebUI cập nhật lên nhánh `main-arm64`.
2. Flash ảnh Armbian Bookworm ARM64 cho Magicsee N5. Giữ thẻ đang chạy làm bản dự phòng.
3. Chép `install_vbot_armbian_bookworm_aarch64.sh` và thư mục `Armbian_Backup/Magicsee_N5` vào thư mục gốc của phân vùng boot. Thư mục sao lưu cần có `n5.tar`, hai tệp DTB, `rtl8723bs_config.bin` và `SHA256SUMS`. Giữ DTB gốc trong `uEnv.txt` cho lần boot đầu.
4. Cắm Ethernet, boot Box và SSH dưới tài khoản `root`. Box cần Internet để tải mã nguồn và các gói phụ thuộc.

## Cài và kiểm tra

```bash
bash /boot/install_vbot_armbian_bookworm_aarch64.sh --check &&
bash /boot/install_vbot_armbian_bookworm_aarch64.sh --install
```

`--check` kiểm tra mã băm. Khi phân vùng gốc thiếu chỗ, `--install` kiểm tra bố cục thẻ và mở rộng ext4 nếu phù hợp. Bộ cài hỏi mật khẩu của `pi`, thiết lập sudo không mật khẩu cho tài khoản này và cấu hình DTB cùng firmware Bluetooth.

Khi bộ cài báo `Installed.`, reboot rồi SSH bằng `pi` để kiểm tra:

```bash
bash /boot/install_vbot_armbian_bookworm_aarch64.sh --verify
```

Mở WebUI, thử gọi VBot, phát qua loa và quét lưu danh sách thiết bị. Giữ bản gói cài trên máy tính để có thể cài lại.

Gói `Armbian_Backup/Magicsee_N5` là dữ liệu cài riêng và cần được cung cấp cùng bộ cài. Nếu dùng ảnh hoặc thiết bị khác, xem [hướng dẫn TV Box Armbian](README.md).
