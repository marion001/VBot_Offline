# Chuẩn bị IMG cho Magicsee N5 và TX3 Mini

> Nếu bạn dùng **TX3 Mini-A** (Amlogic **S905W**, RAM **2 GB**), có thể tải bản đã cài sẵn VBot. [Tải IMG VBot cài sẵn cho TX3 Mini-A trên Google Drive](https://drive.google.com/drive/u/6/folders/19PimUCDxv2qlCrxbiJWDCTmVemAgGJDI) · [Hướng dẫn ghi thẻ và kết nối lần đầu](README_TX3_MINI_INSTALL.md)

Dùng trên máy Linux với **bản sao IMG riêng** của từng Box đã tắt sạch. Giữ bản gốc để phục hồi. Công cụ chuẩn bị phân vùng root có sẵn trong IMG, không đọc thẻ đang chạy và không tự tạo ảnh đĩa. Hồ sơ hiện tại dành cho Armbian arm64, Python 3.11, 61 module và tài khoản pi. Không dùng IMG của Box này cho Box kia.

## 1. Kiểm thử trên Box trước khi sao chép

Kiểm tra LAN, đồng bộ giờ, Apache, WebUI, VBot tự chạy sau reboot và quyền lưu cấu hình. Cắm Hub, thử đánh thức, âm báo, mic stereo, loa, nút và điều chỉnh âm lượng AirPlay. Kiểm tra lại sau khi tháo và cắm Hub. Chạy dưới tài khoản pi để xem môi trường thực tế.

```bash
cd ~/VBot_Offline
python3 -I -B -S resource/tools/system_diagnostics.py --check-modules
python3 -m pip check
systemctl --user status VBot_Offline.service
systemctl --failed
arecord -l
aplay -l
```

Nếu cần, dùng trang System_Diagnostics.php để xem tình trạng dịch vụ. Chỉ khi đã xử lý nguyên nhân và tin cậy mã nguồn, chạy `sudo python3 -I -B -S resource/tools/system_diagnostics.py --recover-failed`. Mỗi lần gọi chỉ thử khởi động một lần cho mỗi dịch vụ trong danh sách cho phép đang enabled và failed. Không bật lại dịch vụ người dùng chủ động dừng.

## 2. Gắn bản sao trên máy Linux

Đứng tại thư mục resource/install_vbot_armbian của bộ mã nguồn tin cậy bên ngoài IMG. Giữ nguyên tệp ../tools/diagnostic_modules.txt. Chuẩn bị Config.json mặc định đã loại bỏ thông tin cá nhân ở thư mục riêng. Không lấy lại Config.json đang dùng trên Box làm bản sạch. Chỉ thao tác với IMG do bạn tạo, không mở đồng thời bằng phần mềm khác.

```bash
IMG="$HOME/tx3mini-copy.img"
CLEAN="$HOME/vbot-clean/Config.json"
ROOT=/mnt/vbot-image
sudo mkdir -p "$ROOT"
LOOP=$(sudo losetup --find --show --partscan "$IMG")
lsblk -o NAME,FSTYPE,SIZE,MOUNTPOINTS "$LOOP"
```

Xác nhận đúng phân vùng Linux ext4 trước khi chạy tiếp. Ví dụ dưới đây dùng p2. Không gắn thêm phân vùng boot vào bên trong ROOT.

```bash
sudo mount -o ro,noload,nodev,nosuid,noexec "${LOOP}p2" "$ROOT"
sudo bash prepare_vbot_image.sh --root "$ROOT" --clean-config "$CLEAN"
```

Mặc định chỉ liệt kê. Mã 1 báo còn thay đổi hoặc mục bị chặn. Khi có Blocked, xử lý từng mục trên bản sao rồi kiểm tra lại. Ví dụ cần kiểm tra thủ công hồ sơ mạng dây, thư mục BUILD_SO, bản sao lưu VBot và thông tin Tailscale. Công cụ không tự xóa các mục này.

## 3. Áp dụng và kiểm tra

Chỉ thực hiện sau khi đã xem danh sách. Thao tác sẽ thay Config.json, bỏ khóa SSH máy chủ và thư mục .ssh của pi và root, lịch sử Bash, hồ sơ Wi-Fi, ghép đôi Bluetooth, token Google STT/TTS ở đường dẫn chuẩn, cache, bản sao cập nhật và mã .py tương ứng với 61 module. Log trong /var/log được làm rỗng, dữ liệu journal và bản log2ram trong /var/hdd.log được dọn. Xin bảo đảm có cách đăng nhập lần đầu qua console hoặc quy trình cấp tài khoản riêng trước khi bỏ khóa SSH.

```bash
sudo umount "$ROOT" &&
sudo mount -o nodev,nosuid,noexec "${LOOP}p2" "$ROOT" &&
sudo bash prepare_vbot_image.sh --root "$ROOT" --clean-config "$CLEAN" --apply &&
sudo bash verify_vbot_image.sh --root "$ROOT" --clean-config "$CLEAN"
```

Kết quả mong đợi là `Blocked: [] Replace: 0 Remove: 0` và mã thoát 0. Nếu ghi lỗi giữa chừng, bỏ bản sao và tạo lại từ bản gốc. Phiên bản lấy từ hai Version.json và lưu trong /etc/vbot-image.json. systemd sẽ tạo machine-id mới khi boot. Dịch vụ vbot-image-keys chạy ssh-keygen -A trước ssh.service để sinh khóa còn thiếu.

Tháo sau khi kiểm tra, kể cả khi hủy.

```bash
sudo umount "$ROOT" && sudo losetup -d "$LOOP"
```

## 4. Trước khi phân phối

Đây là kiểm tra theo danh sách. Công cụ đọc phần đầu ELF, chưa xác nhận nạp thư viện thành công. Công cụ không đổi mật khẩu Linux, không kiểm tra mọi bí mật trong JSON, cơ sở dữ liệu, Home Assistant, MQTT, chứng chỉ, hồ sơ trình duyệt, thư mục khác hoặc phân vùng boot. Rà soát riêng các mục đó, đặc biệt serial riêng trong DTB. Không phát hành mật khẩu chung hoặc thông tin đăng nhập của bạn.

Tệp đã xóa có thể khôi phục từ vùng trống của IMG thô. Với ảnh công khai, dùng hệ thống tệp mới chỉ chứa dữ liệu đã duyệt. Flash thử ra thẻ khác, kiểm tra mỗi Box nhận machine-id và khóa SSH riêng, đăng nhập lần đầu, kết nối LAN rồi thử lại các mục ở bước 1. Giữ IMG chưa boot cho bản phân phối.
