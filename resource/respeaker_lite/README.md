# ReSpeaker Lite USB cho VBot

Dùng Bash trên Raspberry Pi OS 32/64-bit hoặc TV Box Armbian có ALSA. Cắm một ReSpeaker Lite USB (`2886:0019`). Nếu thiếu công cụ, cài bằng `sudo apt install alsa-utils`.

```bash
cd ~/VBot_Offline/resource/respeaker_lite
sudo bash install_respeaker_lite.sh --install
bash install_respeaker_lite.sh --verify
```

`--install` tự cài `alsa-utils` nếu thiếu và đọc tần số thu, phát từ USB, ưu tiên 16 kHz nếu có. Bộ cài chỉ thêm `/etc/alsa/conf.d/95-vbot-respeaker-lite.conf`. Chạy lại giữ nguyên tệp và âm lượng. Nếu xung đột, bộ cài dừng. Khi chưa tạo được mixer vì thiết bị bận, dừng ứng dụng đang dùng thiết bị rồi chạy lại.

- `--check` kiểm tra card và hai PCM, dùng cấu hình tạm nếu chưa cài.
- `--verify` kiểm tra cấu hình đã cài và hai mixer, không mở luồng âm thanh.
- Trước khi gỡ, chọn mic và loa khác trong WebUI, lưu và khởi động lại VBot. Chạy `sudo bash install_respeaker_lite.sh --remove` để gỡ đúng tệp cấu hình của bộ cài. Tệp đã chỉnh sửa được giữ nguyên. Cắm lại USB nếu mixer cũ còn hiển thị.

| Đường âm thanh | PCM | Mixer |
|---|---|---|
| Thu | vbot_respeaker_lite_microphone | VBot_ReSpeaker_Lite_Microphone |
| Phát | vbot_respeaker_lite_speaker | VBot_ReSpeaker_Lite_Speaker |

Bộ cài mở mic 0,1 giây và phát tín hiệu im lặng 1 giây nếu cần khởi tạo mixer. Không đổi thiết bị mặc định, cấu hình VBot, One Hub hay Loopback. Chọn trực tiếp `Lite,0` sẽ đi qua phần cứng và bỏ qua hai mixer mềm. Nếu tên card trên máy khác, thay `Lite` trong lệnh kiểm tra bằng tên bộ cài in ra.

## Chọn trong WebUI

1. Mở lại **Config.php** sau khi cắm mic và cài xong. Trong phần âm thanh, chọn **ReSpeaker Lite • ALSA Mixer (Khuyên dùng)** ở mục thu, phát hoặc cả hai. Bạn có thể chỉ chọn mic và giữ loa cũ. Khi chọn mic qua ALSA, VBot bỏ qua ID Mic số.
2. Khi chọn đường phát qua mixer, VBot tự điền `VBot_ReSpeaker_Lite_Speaker`. Để trở lại đường phát cũ, chọn **Theo cấu hình ALSA hệ thống** hoặc thiết bị trước đó.
3. Lưu rồi khởi động lại VBot. VBot chỉ thay đổi cấu hình phát do VBot quản lý trong `~/.asoundrc` khi áp dụng lựa chọn. Nếu có cấu hình riêng do bạn tạo, VBot giữ nguyên tệp đó.

Khi rút USB, tải lại trang. Lựa chọn đang lưu có thể hiện **Đã ngắt kết nối**. Nếu tên card ALSA thay đổi, hãy đối chiếu tệp cũ trước khi chạy lại bộ cài. Không áp dụng cấu hình hai mic 48 kHz của One Hub cho firmware Lite 16 kHz.

## Kiểm tra với firmware stereo 16 kHz

```bash
amixer -c Lite sget VBot_ReSpeaker_Lite_Microphone
amixer -c Lite sget VBot_ReSpeaker_Lite_Speaker
arecord -D vbot_respeaker_lite_microphone -t wav -f S16_LE -r 16000 -c 2 -d 5 -V stereo lite-test.wav
aplay -D vbot_respeaker_lite_speaker lite-test.wav
```

Nếu ứng dụng đang mở chưa thấy PCM mới, mở lại ứng dụng. Bộ cài không tự khởi động lại dịch vụ.

## Quy ước cho bộ cài USB khác

Tạo tệp riêng `/etc/alsa/conf.d/95-vbot-<tên>.conf` theo đúng mẫu trong hàm `profile` của script. Dòng đầu là `# VBot <tên hiển thị> USB vvvv:pppp` với VID và PID viết thường. Dùng tên PCM riêng dạng `vbot_<tên>_microphone` hoặc `vbot_<tên>_speaker`. Mỗi PCM dùng `softvol`, tên mixer riêng bắt đầu bằng `VBot_`, cùng mã card ở `control.card` và `plughw:<card>,0`. Giữ nguyên cách xuống dòng và dấu ngoặc của mẫu.

VBot kiểm tra mã USB, tên card và chiều thu/phát của thiết bị số 0. Hiện mỗi mã USB cần đúng một card và đường phát cần hỗ trợ stereo. Bộ cài One Hub vẫn dùng cơ chế nhận diện riêng.
