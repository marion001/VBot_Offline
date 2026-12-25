# Đồng bộ file dịch vụ hệ thống

`Start.py` gọi `Sync_System_Services.py` trước khi khởi chạy VBot.
Hàm `prepare_startup()` trong module này quản lý cả kiểm tra quyền file, đồng bộ dịch vụ và kiểm tra/cài Paho MQTT khi MQTT được bật. Phần Paho chạy bằng người dùng khởi chạy VBot, giữ đúng môi trường Python và thư viện `--user`. `Start.py` chỉ gọi hàm chuẩn bị, khởi chạy VBot và quản lý tín hiệu dừng/log lỗi.
Lỗi ở một bước chuẩn bị được ghi log riêng và không ngăn các bước còn lại. Chỉ file có nội dung thay đổi mới được kiểm tra cú pháp trước khi thay thế; file đã khớp không bị phân tích lại.
File quản lý tập trung các bản sao đang được dịch vụ hệ thống sử dụng:

| Nhóm | File nguồn | Đích |
| --- | --- | --- |
| wifi | `resource/wifi_manager/start-wifi-connect.sh` hoặc bản `wifi_only` | `/home/pi/start-wifi-connect.sh` |
| wifi | `resource/wifi_manager/_VBot_IP.py` | `/home/pi/_VBot_IP.py` khi dùng chế độ đọc IP |
| wifi | `resource/wifi_manager/wifi-connect.service` | `/etc/systemd/system/wifi-connect.service` |
| bluetooth_agent | `resource/bluetooth/bluetooth_agent.py` và file service | `/usr/local/bin/bluetooth_agent.py` và service hệ thống |
| ble | `resource/set_wifi_via_ble/btwifiset.py` | `/usr/local/btwifiset/btwifiset.py` |
| loopback | `resource/vbot-loopback.conf` | `/etc/modules-load.d/vbot-loopback.conf` |
| speaker_ip | `resource/wifi_manager/_VBot_IP.py` | `/home/pi/_VBot_IP.py`, kể cả khi chưa cài Wi-Fi Manager |
| multiroom_receiver/controller/bridge | Các file service trong `resource/multiroom_audio` | Các service tương ứng trong `/etc/systemd/system` |
| ntp | `resource/timesyncd.conf` | `/etc/systemd/timesyncd.conf`, khi bật chức năng sửa đồng bộ thời gian |

Bluetooth Agent và BTwifiSet là hai dịch vụ riêng. Đồng bộ không thay khóa BLE, thiết bị đã ghép đôi hay Config.json.

Khi VBot khởi động, bộ đồng bộ không tạo bản sao lưu trên đĩa và không giữ nội dung cũ trong RAM để khôi phục. Nếu áp dụng lỗi, hệ thống ghi log và tiếp tục khởi động; file đã thay không được tự khôi phục. Lệnh cài đặt/sửa thủ công vẫn sao lưu theo mặc định; thêm `--no-backup` để bỏ cả sao lưu và khôi phục. Quy tắc này áp dụng cho các bản sao file do `Sync_System_Services` quản lý; bộ cài đường âm thanh chung vẫn giữ giao dịch sao lưu riêng khi cần thay đổi cấu hình âm thanh.

Kiểm tra các bản sao mà chưa thay đổi:

```bash
cd /home/pi/VBot_Offline
sudo python3 Sync_System_Services.py --root /home/pi/VBot_Offline
```

Đồng bộ các dịch vụ đã cài:

```bash
sudo python3 Sync_System_Services.py --root /home/pi/VBot_Offline --apply
```

Cài/cập nhật Wi-Fi Manager kèm đọc IP, tương ứng nút trong Command.php:

```bash
sudo python3 Sync_System_Services.py --root /home/pi/VBot_Offline --only wifi --wifi-mode with-ip --install --apply
```

Ở lần khởi chạy bình thường, dịch vụ chưa cài sẽ được bỏ qua; chế độ Wi-Fi đã chọn được giữ nguyên. File không đổi sẽ không bị ghi lại hoặc restart. File thay đổi được kiểm tra cú pháp, chuẩn hóa LF, thay thế nguyên tử rồi restart dịch vụ tương ứng. Khi chạy thủ công với sao lưu bật, bản sao được lưu tại `/home/pi/VBot_AEC3/integration_backups/system_sync_*` và nội dung cũ được khôi phục nếu áp dụng lỗi. Khi khởi động, lỗi chỉ được ghi log, không khôi phục file; VBot vẫn tiếp tục chạy.

Các nút cài Wi-Fi, Agent và cập nhật BLE trong Command.php, thao tác reset Wi-Fi và kiểm tra Wi-Fi của PAN dùng chung bộ này. Chuẩn bị Loopback/đường âm thanh chung lúc khởi động cũng đi qua bộ điều phối này; phần cài đường âm thanh vẫn do `install_media_routes.py` thực hiện để giữ nguyên cơ chế sao lưu/khôi phục riêng.

Các bộ cài đầy đủ A2DP Source và đường âm thanh chung còn giữ thao tác copy Agent trong giao dịch cài đặt của chúng, vì cần khôi phục đồng bộ với BlueALSA và các file âm thanh khi có lỗi. Không gọi thêm restart trung gian trong các giao dịch đó.

File quản lý nằm tại root: `Sync_System_Services.py`. Các chỗ gọi trong hệ thống dùng import module trong tiến trình Python riêng, hỗ trợ cả bản `.py` và `.so`; `Start.py` vẫn giữ dạng Python. Nếu chỉ còn bản `.so`, chạy thủ công bằng:

```bash
cd /home/pi/VBot_Offline
sudo python3 -c 'import Sync_System_Services as sync; raise SystemExit(sync.main())' --root /home/pi/VBot_Offline --apply
```

Đã bỏ thao tác copy IP khi import `Lib.py`, copy Agent/restart vô điều kiện trong `Lib_Bluetooth.py`, copy service riêng trong `Lib_Multiroom.py` và copy NTP trong `VBot.py`. Các hàm cũ còn làm điểm gọi để giữ tương thích. Multiroom chỉ yêu cầu đồng bộ file; thứ tự restart và kiểm tra socket vẫn do luồng Multiroom quản lý. NTP chỉ được xử lý khi chức năng sửa thời gian yêu cầu, không tự bật trên mọi lần khởi động.

Các symlink thư mục âm thanh WebUI và dữ liệu phiên người dùng thuộc luồng streaming/phiên làm việc, không phải bản sao dịch vụ hệ thống; chúng tiếp tục được quản lý tại luồng tương ứng.
