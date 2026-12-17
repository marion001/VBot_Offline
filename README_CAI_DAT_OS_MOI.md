# Hướng Dẫn Tự Cài Đặt VBot Assistant Trên Hệ Điều Hành Mới (32-bit & 64-bit)

Tài liệu này dành cho người dùng muốn **tự cài đặt VBot Assistant từ đầu trên Raspberry Pi OS trắng** (hoặc các thiết bị Linux tương thích với đường dẫn thư mục tùy ý), thay vì dùng file `.img` dựng sẵn.

- 🔵 **Bản 32-bit (`main`):** [Mã nguồn GitHub](https://github.com/marion001/VBot_Offline/tree/main) · [Tải OS IMG 32-bit (Google Drive)](https://drive.google.com/drive/folders/1jWw_3d6rJrusFO_wNk0uONZyoBSliOIq?usp=drive_link)
- 🟢 **Bản 64-bit (`main-arm64`):** [Mã nguồn GitHub](https://github.com/marion001/VBot_Offline/tree/main-arm64) · [Tải OS IMG 64-bit (Google Drive)](https://drive.google.com/drive/folders/19ZibaZHXT6KJZ7FHu4W3i6C8VB9-EL5a?usp=drive_link)
- ↩️ **Quay lại tài liệu tổng quan:** [README.md](README.md)

---

## Mục lục nhanh
1. [Chọn đúng hệ điều hành chuẩn](#1-chọn-đúng-hệ-điều-hành-chuẩn)
2. [Cấu hình phần cứng âm thanh, LED WS2812 & hồng ngoại (Boot Config)](#2-cấu-hình-phần-cứng-âm-thanh-led-ws2812--hồng-ngoại-boot-config)
3. [Tải mã nguồn đúng nhánh & tạo file nhận diện mạch `/os_image_created.txt`](#3-tải-mã-nguồn-đúng-nhánh--tạo-file-nhận-diện-mạch-os_image_createdtxt)
4. [Chạy script cài đặt nền tảng VBot](#4-chạy-script-cài-đặt-nền-tảng-vbot)
5. [Cài đặt WebRTC 2.1 AEC3, PJSIP, ALSA Mixer & Kiểm tra 24 hạng mục](#5-cài-đặt-webrtc-21-aec3-pjsip-alsa-mixer--kiểm-tra-24-hạng-mục)
6. [Cài đặt các dịch vụ mở rộng (AirPlay 2, HomeKit, Spotify, DLNA, IR, Tuya)](#6-cài-đặt-các-dịch-vụ-mở-rộng-airplay-2-homekit-spotify-dlna-ir-tuya)
7. [Cấu hình múi giờ, khởi động lại & kiểm tra sau cài đặt](#7-cấu-hình-múi-giờ-khởi-động-lại--kiểm-tra-sau-cài-đặt)
8. [Lưu ý khi cài ngoài `/home/pi/VBot_Offline` hoặc biên dịch lại `.so`](#8-lưu-ý-khi-cài-ngoài-homepivbot_offline-hoặc-biên-dịch-lại-so)

---

## 1. Chọn đúng hệ điều hành chuẩn

> **Khuyến nghị mạnh:** Nếu phần cứng mới từ **Pi Zero 2 W → Pi 5**, hãy ưu tiên **64-bit Bookworm (`main-arm64`)** vì hỗ trợ đầy đủ Pi 5 (`pinctrl-rp1`), chạy kernel mới có sẵn driver WM8960 (không cần build DKMS cũ), và có sẵn bộ script cài tự động `install_vbot_arm64_bookworm.sh`.

| Thành phần | Bản 64-bit (`main-arm64`) — Khuyên dùng | Bản 32-bit (`main`) |
|---|---|---|
| **OS trong Raspberry Pi Imager** | **Raspberry Pi OS (Legacy, 64-bit) Lite** — *Debian 12 Bookworm* | **Raspberry Pi OS (Legacy, 32-bit) Lite** — *Debian 11 Bullseye* |
| **Lưu ý tránh nhầm OS** | Không dùng Debian 13 (Trixie) hoặc bản Desktop nếu chạy Pi Zero 2 W | Không dùng Bookworm 32-bit cho bản phát hành Python 3.9 |
| **Pi hỗ trợ** | Pi Zero 2 W, Pi 3, Pi 4, Pi 5 | Pi Zero 2 W, Pi 3, Pi 4 |
| **Python / PHP** | Python **3.11** (không dùng `venv`, dùng `--break-system-packages`) + **PHP 8.2** | Python **3.9** (không dùng `venv`) + **PHP 7.4** |

Khi flash bằng **Raspberry Pi Imager**:
1. Vào **Edit Settings** (OS Customisation): đặt sẵn **Hostname** (ví dụ `VBot-Assistant`), **Username/Password** (khuyến nghị `pi` / `vbot123`), **Wi-Fi**, và bật **SSH**.
2. Flash thẻ nhớ, gắn vào Pi, chờ khởi động rồi SSH vào thiết bị.

---

## 2. Cấu hình phần cứng âm thanh, LED WS2812 & hồng ngoại (Boot Config)

Trên **Bookworm 64-bit**, file cấu hình nằm ở `/boot/firmware/config.txt` và `/boot/firmware/cmdline.txt` *(trên Bullseye 32-bit là `/boot/config.txt` và `/boot/cmdline.txt`)*.

Chỉnh sửa file `config.txt` (`sudo nano /boot/firmware/config.txt` hoặc `/boot/config.txt`):

1. **Bật giao tiếp phần cứng chung:**
   ```ini
   dtparam=i2c_arm=on
   dtparam=spi=on
   ```
   *(Tắt âm thanh HDMI onboard bằng `#dtparam=audio=on` hoặc để mặc định tùy mạch).*

2. **Chọn đúng driver Soundcard theo phần cứng loa/mic bạn dùng:**
   - **Nếu dùng mạch I2S (INMP441 + MAX98357 / `VBot AIO I2S`):**
     ```ini
     dtparam=i2s=on
     dtoverlay=googlevoicehat-soundcard
     ```
   - **Nếu dùng mạch WM8960 (`ReSpeaker 2-Mics` / `VBot AIO WM8960`):**
     - Trên **Bookworm 64-bit (kernel 6.12+):** chỉ cần thêm dòng sau (kernel đã tích hợp sẵn, chạy được từ Pi Zero 2 W tới Pi 5):
       ```ini
       dtoverlay=wm8960-soundcard
       ```
     - Trên **Bullseye 32-bit:** cài thêm driver `wm8960-soundcard` DKMS theo mạch nếu kernel cũ chưa có sẵn.

3. **Ổn định LED WS2812 SPI (chống lỗi sáng trắng/xanh khi tắt LED trên Pi Zero 2 W – Pi 4):**
   - Trong `config.txt` (không cần trên Pi 5):
     ```ini
     core_freq=500
     core_freq_min=500
     gpu_mem=16
     ```
   - Trong `cmdline.txt` (cùng 1 dòng, cách nhau bởi dấu cách):
     ```text
     spidev.bufsiz=32768
     ```
   *(Lưu ý: Script `install_vbot_arm64_bookworm.sh` sẽ tự kiểm tra và thêm sẵn các dòng SPI/`core_freq`/`gpu_mem`/`spidev.bufsiz` này nếu bạn chưa thêm).*

4. **Nếu dùng Hồng ngoại tích hợp (Internal IR):**
   ```ini
   dtoverlay=gpio-ir,gpio_pin=4
   dtoverlay=gpio-ir-tx,gpio_pin=17
   ```
   *(Hoặc chạy script ở Bước 6 để tự đọc GPIO từ `Config.json`).*

---

## 3. Tải mã nguồn đúng nhánh & tạo file nhận diện mạch `/os_image_created.txt`

Kiểm tra kiến trúc OS trước khi tải:
```bash
uname -m
python3 --version
```

### Trường hợp A: Máy đang chạy 64-bit (`aarch64`, Python 3.11) → nhánh `main-arm64`
```bash
sudo apt-get update && sudo apt-get install -y git dos2unix
cd ~
git clone --depth 1 --branch main-arm64 https://github.com/marion001/VBot_Offline.git VBot_Offline
```

### Trường hợp B: Máy đang chạy 32-bit (`armv7l`, Python 3.9) → nhánh `main`
```bash
sudo apt-get update && sudo apt-get install -y git dos2unix
cd ~
git clone --depth 1 --branch main https://github.com/marion001/VBot_Offline.git VBot_Offline
```

> Nếu không dùng `git clone`, bạn có thể tải trực tiếp file ZIP của nhánh tương ứng từ GitHub, giải nén vào `/home/<user>/VBot_Offline` (hoặc thư mục bạn muốn) rồi chạy `chmod -R 0777 VBot_Offline`.

### Tạo file đánh dấu phần cứng `/os_image_created.txt`
File này giúp các script cài đặt (`fix_and_verify_audio_webrtc.sh`, `install_airplay_v3.sh`, nút đặt lại mặc định trên `Config.php`) nhận diện chính xác mạch âm thanh:

- **Nếu dùng mạch I2S (INMP441 + DAC I2S):**
  ```bash
  echo "VBot Assistant OS Image Build: manual-i2s-$(uname -m)" | sudo tee /os_image_created.txt
  ```
- **Nếu dùng mạch WM8960:**
  ```bash
  echo "VBot Assistant OS Image Build: manual-wm8960-$(uname -m)" | sudo tee /os_image_created.txt
  ```

Cấp quyền chuẩn để Apache2 (`www-data`) đọc được WebUI trong `/home/<user>`:
```bash
chmod 0755 "$HOME"
chmod -R 0777 "$HOME/VBot_Offline"
find "$HOME/VBot_Offline/resource" -name "*.sh" -exec dos2unix {} + 2>/dev/null || true
```

---

## 4. Chạy script cài đặt nền tảng VBot

### Với bản 64-bit Bookworm (`main-arm64`) — Tự động hóa 1 lệnh
Script `resource/tools/install_vbot_arm64_bookworm.sh` sẽ tự động thực hiện trọn bộ 7 bước:
- Cài toàn bộ gói APT (`apache2`, `php8.2`, `vlc`, `ffmpeg`, `bluez`, `bluez-alsa-utils`, `python3-rpi-lgpio`, `zram-tools`...).
- Cấu hình ZRAM `512MB LZ4`, `gpu_mem=16`, SPI/I2C và khóa `core_freq=500` cho LED WS2812.
- Cài đặt các thư viện Python trong `resource/requirements_arm64.txt` trực tiếp vào hệ thống (`--break-system-packages`, **không dùng `venv`**).
- Cấu hình Apache2 + PHP 8.2 (`upload_max_filesize = 512M`) + Reverse Proxy `/vbot_api_external/` cho SSE.
- Cài đặt `wifi-connect`, Node.js `v22.22.3`, Bluetooth Agent/Source/BTwifiSet, fix Wi-Fi/BT Coexistence, và `log2ram`.
- Tự động cập nhật đường dẫn trong `Config.json` nếu bạn cài ngoài `/home/pi/VBot_Offline`, bật `loginctl enable-linger`, tạo user service `VBot_Offline.service` và chạy `Sync_System_Services.py`.

Chạy lệnh (nên khởi động lại 1 lần sau Bước 2 trước khi chạy để kernel nhận sẵn soundcard, hoặc chạy trước rồi reboot ở Bước 7):
```bash
cd "$HOME/VBot_Offline"
sudo VBOT_USER="$USER" VBOT_ROOT="$HOME/VBot_Offline" bash resource/tools/install_vbot_arm64_bookworm.sh
```

> **Lưu ý về Bluetooth trên 64-bit:** `apt` cài sẵn `bluez` của Debian. Nếu muốn có phiên bản mới nhất tương đương OS dựng sẵn (`BlueZ 5.86`, `BlueALSA v5.0.0` hỗ trợ `FDK-AAC` không báo `8bac18d`), hãy tham khảo hướng dẫn biên dịch trong WebUI `FAQ.php` hoặc build từ mã nguồn theo `resource/bluetooth/Bluetooth_Guide_Install.txt`.

### Với bản 32-bit Bullseye (`main`)
Thực hiện cài các gói nền tảng theo thứ tự:
1. Cài APT cơ bản: `apache2`, `php7.4`, `php7.4-ssh2`, `php7.4-curl`, `php7.4-zip`, `php7.4-mbstring`, `php7.4-xml`, `php7.4-gd`, `vlc`, `ffmpeg`, `mpg123`, `alsa-utils`, `bluez`, `bluez-alsa-utils`, `lirc`, `zram-tools`, `python3-pip`, `python3-dev`.
2. Cấu hình Apache2 `DocumentRoot` trỏ vào `<VBOT_ROOT>/html`, bật `a2enmod rewrite proxy proxy_http headers` và thêm `ProxyPass /vbot_api_external/ http://127.0.0.1:5002/ flushpackets=on`.
3. Cài thư viện Python từ `resource/pip_list_lib.txt` (và wheel dựng sẵn nếu có trong `resource/whl_build_file/`).
4. Cài `wifi-connect` (`resource/wifi_manager/install-wifi-connect.sh`), Bluetooth & BTwifiSet (`resource/bluetooth/install_config_bluetooth.sh`, `resource/set_wifi_via_ble/btwifisetInstall.sh`).
5. Tạo user service từ `resource/VBot_Offline.service`, bật `loginctl enable-linger "$USER"`, và chạy:
   ```bash
   sudo python3 "$HOME/VBot_Offline/Sync_System_Services.py" --root "$HOME/VBot_Offline" --apply --install
   ```

---

## 5. Cài đặt WebRTC 2.1 AEC3, PJSIP, ALSA Mixer & Kiểm tra 24 hạng mục

Sau khi đã bật driver soundcard ở Bước 2 (và reboot nếu mới sửa `config.txt`), chạy **1 lệnh duy nhất**:

```bash
sudo bash "$HOME/VBot_Offline/resource/tools/fix_and_verify_audio_webrtc.sh"
```

Script này sẽ tự động:
- Nhận diện mạch (`I2S` hoặc `WM8960`) qua `/os_image_created.txt`.
- Giải nén và kiểm tra checksum gói runtime nhị phân phù hợp:
  - 64-bit: `resource/vbot_aec3/vbot_audio_runtime_arm64_py311.zip`
  - 32-bit: `resource/vbot_aec3/vbot_audio_runtime_armhf_py39.zip`
- Cấu hình `/etc/asound.conf` (`dsnoop` / `dmix` + `vbot_aec_media`), cân chỉnh `amixer` chống clipping, đồng bộ `Config.json` và chạy bộ kiểm tra 24 mục (`23 OK` / `0 LỖI`).

> Xem thêm tài liệu chi tiết tại [resource/tools/README_INSTALL_WEBRTC21_PJSIP_PREBUILT.md](resource/tools/README_INSTALL_WEBRTC21_PJSIP_PREBUILT.md).

---

## 6. Cài đặt các dịch vụ mở rộng (AirPlay 2, HomeKit, Spotify, DLNA, IR, Tuya)

Bạn có thể cài thêm các tính năng tùy nhu cầu sử dụng (chỉ cần cài những mục muốn dùng):

1. **AirPlay 2 (`nqptp` + `shairport-sync`):**
   ```bash
   cd "$HOME/VBot_Offline/resource/airplay"
   chmod +x pre_check_airplay_on_pi.sh install_airplay_v3.sh
   ./pre_check_airplay_on_pi.sh
   sudo TERM=xterm ./install_airplay_v3.sh
   ```
2. **Apple HomeKit (`VBot HomeKit Bridge`):** *(chạy bằng user thường, **không** dùng `sudo`)*
   ```bash
   bash "$HOME/VBot_Offline/resource/HomeKit/install.sh"
   ```
   *(Chi tiết cấu hình xem [resource/HomeKit/README.md](resource/HomeKit/README.md)).*
3. **Spotify Connect (`go-librespot`):**
   ```bash
   sudo sh "$HOME/VBot_Offline/resource/spotify/install.sh"
   ```
4. **DLNA Audio Renderer (`gmediarender`):**
   ```bash
   sudo sh "$HOME/VBot_Offline/resource/dlna_renderer/install.sh"
   ```
5. **Hồng ngoại nội bộ (Internal IR):**
   ```bash
   sudo bash "$HOME/VBot_Offline/resource/internal_ir/install_internal_ir.sh"
   ```
6. **Local Tuya & Cloudflare Tunnel:**
   - **Tuya:** đã có sẵn `tinytuya` (64-bit) trong `requirements_arm64.txt` — xem hướng dẫn chi tiết trên WebUI mục **FAQ → Hướng dẫn cài đặt ban đầu Tuya Local** (`html/FAQ.php`).
   - **Cloudflare Tunnel:** xem [resource/cloudflare_tunnel/README.MD](resource/cloudflare_tunnel/README.MD) hoặc cài `cloudflared` trực tiếp trong WebUI.

---

## 7. Cấu hình múi giờ, khởi động lại & kiểm tra sau cài đặt

1. Đặt đúng múi giờ Việt Nam và khởi động lại thiết bị:
   ```bash
   sudo timedatectl set-timezone Asia/Ho_Chi_Minh
   sudo reboot
   ```
2. Sau khi Pi khởi động lại, kiểm tra nhanh toàn hệ thống:
   ```bash
   # 1. Trạng thái VBot service
   systemctl --user status VBot_Offline.service --no-pager

   # 2. Kiểm tra WebRTC 2.1 AEC3, PJSIP, ALSA
   bash "$HOME/VBot_Offline/resource/tools/fix_and_verify_audio_webrtc.sh" --check-only

   # 3. Kiểm tra card âm thanh và các service hệ thống bị lỗi (nếu có)
   aplay -l && arecord -l
   systemctl --failed --no-pager
   ```
3. Mở trình duyệt truy cập **`http://<IP_CỦA_PI>/`**, vào **Thư viện Python (`Lib_pip.php`)** để đối chiếu nếu cần cài thêm gói lẻ, rồi vào **`Config.php`** kiểm tra `mic.id` (nếu dùng WM8960 qua ALSA mặc định có thể đặt `-1` hoặc chọn đúng tên card), nút đánh thức và API Key AI/STT/TTS.

---

## 8. Lưu ý khi cài ngoài `/home/pi/VBot_Offline` hoặc biên dịch lại `.so`

- **Cài ở user hoặc thư mục khác `/home/pi/VBot_Offline` (ví dụ `/home/tuyen/VBot_Offline` hay `/opt/VBot_Offline`):**
  - Toàn bộ mã Python và WebUI PHP đã dùng đường dẫn động tương đối theo thư mục gốc cài đặt.
  - Bắt buộc cấp quyền đi qua thư mục cha (`chmod 0755 /home/<user>`) để Apache2 (`www-data`) truy cập được `<VBOT_ROOT>/html`.
  - Khi cần đồng bộ lại các systemd service về đúng đường dẫn mới, chạy:
    ```bash
    sudo python3 "<ĐƯỜNG_DẪN_VBOT>/Sync_System_Services.py" --root "<ĐƯỜNG_DẪN_VBOT>" --apply --install
    ```
- **Tùy biến mã nguồn hoặc biên dịch lại `.so`:**
  - Các file `Start.py`, `Manual_Update_Program.py`, `Manual_Update_WebUI.py`, `Dev_*.py` luôn chạy ở dạng `.py`, bạn có thể sửa trực tiếp không cần biên dịch lại.
  - Nếu dùng mã nguồn DEV có thư mục `HuongDan/`, xem hướng dẫn tự build Cython `.so` cho 32-bit và 64-bit tại `HuongDan/README_BUILD_SO.md`.
