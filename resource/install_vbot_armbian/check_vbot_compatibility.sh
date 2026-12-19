#!/usr/bin/env bash
# Kiểm tra hệ thống cho các bản VBot phát hành hiện tại.
set -u
export LC_ALL=C

lan_override=
online=false
while (($#)); do
    case $1 in
        --lan)
            if (($# < 2)); then
                echo 'Thiếu CIDR sau --lan.' >&2
                exit 2
            fi
            lan_override=$2
            shift 2 ;;
        --online) online=true; shift ;;
        --help|-h)
            echo 'Cách dùng: bash check_vbot_compatibility.sh [--lan 192.168.1.0/24] [--online]'
            echo 'Mã thoát: 0 đủ điều kiện cơ bản, 1 chưa đủ điều kiện, 2 tham số không hợp lệ.'
            exit 0 ;;
        *) printf 'Tham số không hợp lệ: %s\n' "$1" >&2; exit 2 ;;
    esac
done

failures=0
fail() { printf '[CHƯA ĐẠT] %s\n' "$*"; failures=$((failures + 1)); }
warn() { printf '[LƯU Ý] %s\n' "$*"; }

if [[ ! -r /etc/os-release ]]; then
    fail 'Không đọc được /etc/os-release. Hãy chạy trên Linux của Box hoặc Pi.'
    exit 1
fi
. /etc/os-release

codename=${VERSION_CODENAME:-unknown}
kernel_arch=$(uname -m)
user_arch=$(dpkg --print-architecture 2>/dev/null || true)
python=/usr/bin/python3
python_version=
soabi=
if [[ -x $python ]]; then
    python_version=$("$python" -V 2>/dev/null || true)
    soabi=$("$python" -c 'import sysconfig; print(sysconfig.get_config_var("SOABI") or "")' 2>/dev/null || true)
fi

model=
for path in /proc/device-tree/model /sys/firmware/devicetree/base/model; do
    if [[ -r $path ]]; then model=$(tr -d '\000' < "$path"); break; fi
done
free_kib=$(df -Pk / 2>/dev/null | awk 'END { print $4 }')
free_ram=$(awk '$1 == "MemTotal:" { printf "%.2f GiB", $2/1048576 }' /proc/meminfo 2>/dev/null)
printf 'Hệ điều hành: %s (%s)\n' "${PRETTY_NAME:-Linux}" "$codename"
printf 'Model: %s\n' "${model:-không đọc được Device Tree}"
printf 'Kiến trúc: kernel %s | hệ điều hành %s\n' "$kernel_arch" "${user_arch:-không xác định}"
printf 'Python hệ thống: %s | SOABI %s\n' "${python_version:-thiếu /usr/bin/python3}" "${soabi:-không xác định}"
printf 'Bộ nhớ: %s | phân vùng / còn %s KiB\n' "${free_ram:-không rõ}" "${free_kib:-không rõ}"

profile=
expected_os=
expected_abi=
branch=
if [[ -r /etc/armbian-release || ${ARMBIAN_PRETTY_NAME:-} == Armbian* ]]; then
    profile=armbian
    expected_os=bookworm
    expected_abi=cpython-311-aarch64-linux-gnu
    branch=main-arm64
    [[ $user_arch == arm64 ]] || fail 'Bộ cài Armbian cần hệ điều hành ARM64 (arm64).'
elif [[ $model == 'Raspberry Pi'* || -r /etc/rpi-issue ]]; then
    profile=pi
    case $user_arch in
        arm64) expected_os=bookworm; expected_abi=cpython-311-aarch64-linux-gnu; branch=main-arm64 ;;
        armhf) expected_os=bullseye; expected_abi=cpython-39-arm-linux-gnueabihf; branch=main ;;
        *) fail 'Bản VBot cho Raspberry Pi cần hệ điều hành arm64 hoặc armhf.' ;;
    esac
else
    fail 'Chưa nhận diện được ảnh Armbian hoặc Raspberry Pi dùng trong các bộ cài hiện tại.'
fi

if [[ -n $expected_os && $codename != "$expected_os" ]]; then
    fail "Nhánh $branch cần Debian $expected_os. Hệ điều hành hiện tại là $codename."
fi
if [[ -n $expected_abi && $soabi != "$expected_abi" ]]; then
    fail "Cần Python có SOABI $expected_abi để nạp các tệp .so của VBot."
fi
if [[ $(ps -p 1 -o comm= 2>/dev/null) != systemd ]]; then
    fail 'Bộ cài cần hệ thống khởi động bằng systemd.'
fi

if [[ $profile == armbian ]]; then
    if [[ ! $free_kib =~ ^[0-9]+$ ]] || ((free_kib <= 5200000)); then
        fail 'Phân vùng / cần hơn 5.200.000 KiB trống để chạy bộ cài Armbian chung.'
    fi
    if [[ -e /home/pi/VBot_Offline || -e /etc/apache2/sites-available/vbot-armbian.conf ||
          -e /home/pi/.config/systemd/user/VBot_Offline.service ]]; then
        fail 'Đã có thư mục hoặc dịch vụ VBot. Bộ cài mới yêu cầu hệ thống sạch; dùng bản cập nhật hoặc chế độ sửa phụ thuộc cho bản đang có.'
    fi
    if getent passwd pi >/dev/null 2>&1; then
        home_pi=$(getent passwd pi | cut -d: -f6)
        uid_pi=$(id -u pi)
        [[ $home_pi == /home/pi && $uid_pi -ge 1000 ]] ||
            fail 'Tài khoản pi hiện tại cần /home/pi và UID từ 1000 trở lên.'
    fi
fi

lan=$lan_override
if [[ -z $lan ]] && command -v ip >/dev/null; then
    lan=$(ip -4 route show scope link 2>/dev/null |
        awk '$1 ~ /^(192\.168\.|10\.|172\.(1[6-9]|2[0-9]|3[01])\.)/ && $3 ~ /^e/ {print $1; exit}')
fi
if [[ -n $lan && -x $python ]]; then
    if "$python" - "$lan" <<'PY'
import ipaddress
import sys

try:
    lan = ipaddress.IPv4Network(sys.argv[1], strict=True)
except ValueError:
    raise SystemExit(1)
allowed = ('10.0.0.0/8', '172.16.0.0/12', '192.168.0.0/16')
raise SystemExit(0 if any(lan.subnet_of(ipaddress.IPv4Network(item)) for item in allowed) else 1)
PY
    then
        printf '[ĐẠT] Mạng LAN cho WebUI: %s\n' "$lan"
    else
        fail "CIDR LAN không hợp lệ: $lan. Ví dụ: --lan 192.168.1.0/24."
    fi
elif [[ $profile == armbian ]]; then
    fail 'Chưa xác định được LAN. Cắm Ethernet hoặc truyền --lan CIDR cho bộ cài.'
else
    warn 'Chưa xác định được LAN Ethernet; kiểm tra đường mạng trước khi cài.'
fi

if command -v nmcli >/dev/null && systemctl is-active --quiet NetworkManager.service &&
    nmcli -t -f TYPE device status 2>/dev/null | awk '$0 == "wifi" {found=1} END {exit !found}'; then
    echo '[ĐẠT] NetworkManager nhận giao diện Wi-Fi.'
else
    warn 'Chưa thấy giao diện Wi-Fi qua NetworkManager. Có thể tiếp tục bằng Ethernet.'
fi

if command -v arecord >/dev/null && command -v aplay >/dev/null &&
    arecord -l 2>/dev/null | grep -q '^card [0-9]' && aplay -l 2>/dev/null | grep -q '^card [0-9]'; then
    echo '[ĐẠT] ALSA nhận ít nhất một thiết bị thu và một thiết bị phát.'
else
    warn 'Chưa xác nhận được cả mic và loa qua ALSA. Kiểm tra bằng arecord -l và aplay -l sau khi cắm thiết bị.'
fi
if compgen -G '/sys/class/bluetooth/hci[0-9]*' >/dev/null; then
    echo '[ĐẠT] Linux nhận controller Bluetooth.'
else
    warn 'Chưa thấy controller Bluetooth; đây là tính năng tùy chọn.'
fi

if [[ $online == true ]]; then
    if ! command -v curl >/dev/null; then
        warn 'Thiếu curl để kiểm tra kết nối GitHub và kho Debian.'
    else
        for url in https://github.com/marion001/VBot_Offline https://deb.debian.org/debian/; do
            if curl -fsSL --connect-timeout 5 --max-time 12 -o /dev/null "$url"; then
                printf '[ĐẠT] Truy cập được %s\n' "$url"
            else
                fail "Không truy cập được $url để lấy mã nguồn hoặc gói cài."
            fi
        done
    fi
fi

if ((failures)); then
    printf '\nKết luận: Chưa đủ điều kiện cài bản phát hành hiện tại (%d mục cần xử lý).\n' "$failures"
    exit 1
fi

printf '\nKết luận: Đủ điều kiện cơ bản cho nhánh %s.\n' "$branch"
if [[ $profile == armbian ]]; then
    echo 'Bước kiểm tra tiếp theo: bash install_vbot_armbian_generic.sh --check'
    if [[ ${model,,} == *magicsee*n5* ]]; then
        warn 'Có thể chọn bộ cài Magicsee N5 sau khi kiểm tra ảnh, DTB và bộ dữ liệu của đúng bo mạch.'
    fi
else
    echo 'Dùng hướng dẫn cài cho Raspberry Pi ở đúng nhánh đã nêu.'
fi
