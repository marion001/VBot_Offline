#!/usr/bin/env bash
# Thêm serial phần cứng hoặc gỡ thuộc tính khỏi DTB. Chỉ reboot khi xác nhận.
set +x
set -euo pipefail
export PATH=/usr/sbin:/usr/bin:/sbin:/bin
case ${1:-} in
    ''|--check|-remove) ;;
    *) echo "Dùng bash $0 [--check|-remove]" >&2; exit 2 ;;
esac
[[ $# -le 1 ]] || exit 2
exec /usr/bin/python3 -I -S - "${1:-}" <<'PY'
from pathlib import Path
import fcntl
import os
import re
import shutil
import stat
import subprocess
import sys
import tempfile


def _armbian_boot_dtb(boot):
    """Return one explicit boot candidate. Never guess from the board name."""
    candidates = set()
    for name in ('uEnv.txt', 'armbianEnv.txt', 'extlinux/extlinux.conf'):
        path = boot / name
        if not path.is_file():
            continue
        lines = path.read_text(encoding='utf-8-sig', errors='replace').splitlines()
        if name.endswith('extlinux.conf'):
            entries = {}
            default = None
            section = []
            common = section
            for line in lines:
                fields = line.split('#', 1)[0].strip().split(None, 1)
                if not fields:
                    continue
                key = fields[0].lower()
                if key in ('include', 'config'):
                    return None
                if key in ('label', 'default') and len(fields) != 2:
                    return None
                if key == 'default':
                    default = fields[1].strip()
                elif key == 'label':
                    label = fields[1].strip()
                    if label in entries:
                        return None
                    section = entries[label] = []
                else:
                    section.append(line)
            if entries:
                if default is None and len(entries) == 1:
                    default = next(iter(entries))
                if default not in entries:
                    return None
                lines = common + entries[default]
        for line in lines:
            match = re.match(r'^\s*(?:FDTDIR|FDTFILE|FDT)(?:\s*=\s*|\s+)(.*)$', line, re.I)
            if not match:
                continue
            value = match.group(1).split('#', 1)[0].strip().strip('"\'')
            if not re.fullmatch(r'/?[A-Za-z0-9_.,+/-]+\.dtb', value) or '..' in value.split('/'):
                return None
            value = value.lstrip('/')
            if value.startswith('boot/'):
                value = value[5:]
            if name == 'armbianEnv.txt' and not value.startswith('dtb'):
                value = 'dtb/' + value
            candidate = boot / value
            if not candidate.is_file() or candidate.is_symlink() or boot.resolve() not in candidate.resolve().parents:
                return None
            candidates.add(candidate.resolve())
    return next(iter(candidates)) if len(candidates) == 1 else None


def confirm(prompt):
    with open('/dev/tty', 'r') as tty:
        while True:
            print(prompt + ' [y/N] ', end='', flush=True)
            answer = tty.readline().strip().lower()
            if answer in ('y', 'n', ''):
                return answer == 'y'
            print('Vui lòng nhập y hoặc n.')


def offer_reboot(remove=False):
    result = 'Đã gỡ serial-number khỏi DTB' if remove else 'Đã xác minh serial'
    try:
        if confirm(result + '. Bạn có muốn khởi động lại hệ thống ngay không?'):
            subprocess.run(['reboot'], check=True)
            return
    except (OSError, subprocess.CalledProcessError):
        print('Không thể tự khởi động lại.')
    print(result + ', hãy reboot lại hệ thống để áp dụng mới')
    print('$:> sudo reboot')


def run(root, check, remove=False):
    if not (root / 'etc/armbian-release').is_file():
        raise SystemExit('Chỉ áp dụng cho Armbian trên Amlogic.')
    live = root / 'sys/firmware/devicetree/base/serial-number'
    source = root / 'sys/devices/platform/firmware:secure-monitor/serial'
    if not remove and not source.is_file():
        raise SystemExit('Không tìm thấy serial phần cứng Amlogic tại ' + str(source))
    serial = None if remove else source.read_bytes().strip().rstrip(b'\0')
    if not remove and (not re.fullmatch(rb'[A-Za-z0-9_-]{1,128}', serial) or not serial.strip(b'0')):
        raise SystemExit('Serial phần cứng trống hoặc không hợp lệ.')
    if not remove and live.exists():
        if live.read_bytes().rstrip(b'\0\r\n') != serial:
            raise SystemExit('Serial đang chạy khác phần cứng. Giữ nguyên DTB.')
        print('Đã xác minh serial-number đang chạy khớp với phần cứng. Giữ nguyên DTB.')
        return
    dtb = _armbian_boot_dtb(root / 'boot')
    if not dtb:
        raise SystemExit('Không xác định được một DTB duy nhất. Kiểm tra /boot/uEnv.txt, /boot/armbianEnv.txt và /boot/extlinux/extlinux.conf.')
    print('DTB phát hiện từ cấu hình boot:', dtb)
    if not all(shutil.which(tool) for tool in ('fdtget', 'fdtput')):
        raise SystemExit('Cài công cụ rồi chạy lại script bằng lệnh sudo apt install device-tree-compiler')
    def read(path):
        return subprocess.check_output(['fdtget', '-t', 's', path, '/', 'serial-number']).rstrip(b'\n')

    def verified(path):
        if not remove:
            return read(path) == serial
        result = subprocess.run(['fdtget', '-t', 's', path, '/', 'serial-number'],
                                capture_output=True)
        return (result.returncode != 0 and b'FDT_ERR_NOTFOUND' in result.stderr
                and b'serial-number' not in subprocess.check_output(
                    ['fdtget', '-p', path, '/']).splitlines())

    with dtb.open('rb') as handle:
        fcntl.flock(handle, fcntl.LOCK_EX | fcntl.LOCK_NB)
        original = handle.read()
        props = subprocess.check_output(['fdtget', '-p', dtb, '/']).splitlines()
        if remove and b'serial-number' not in props:
            print('DTB không có serial-number. Không cần gỡ.')
            return
        if not remove and b'serial-number' in props:
            if read(dtb) != serial:
                raise SystemExit('DTB có serial khác. Dừng để tránh ghi đè.')
            print('DTB đã có đúng serial. Kiểm tra mục boot nếu đã khởi động lại.')
            return
        if check:
            print('Đủ điều kiện. Chưa ghi thay đổi.')
            return
        if os.geteuid() != 0:
            raise SystemExit('Cần chạy bằng sudo bash để cập nhật DTB.')
        action = 'Gỡ serial-number khỏi DTB' if remove else 'Lưu thay đổi'
        if remove:
            print('Không thể xác định ai đã tạo thuộc tính này. Chỉ gỡ nếu bạn đã thêm nó.')
        if not confirm('Đã dừng VBot và xác nhận đúng DTB? ' + action):
            raise SystemExit('Đã hủy. Chưa thay đổi DTB.')
        with tempfile.NamedTemporaryFile(dir=dtb.parent, prefix=dtb.name+'.bak.', delete=False) as out:
            backup = Path(out.name)
            out.write(original)
            out.flush()
            os.fsync(out.fileno())
        if backup.read_bytes() != original:
            raise SystemExit('Bản sao lưu không khớp.')
        print('Sao lưu:', backup)
        print('Khôi phục nếu cần: sudo cp --', backup, dtb)
        with tempfile.NamedTemporaryFile(dir=dtb.parent, prefix=dtb.name+'.tmp.', delete=False) as out:
            tmp = Path(out.name)
        try:
            tmp.write_bytes(original)
            if remove:
                subprocess.run(['fdtput', '-d', tmp, '/', 'serial-number'], check=True)
            else:
                subprocess.run(['fdtput', '-t', 's', tmp, '/', 'serial-number', serial], check=True)
            if not verified(tmp) or dtb.read_bytes() != original or dtb.is_symlink():
                raise SystemExit('DTB đã thay đổi hoặc kiểm tra thất bại. Giữ nguyên tệp boot.')
            tmp.chmod(stat.S_IMODE(os.fstat(handle.fileno()).st_mode))
            os.replace(tmp, dtb)
            os.sync()
            if not verified(dtb):
                raise SystemExit('Kiểm tra thất bại. Khôi phục bản sao trước khi reboot.')
            if remove:
                print('Đã kiểm tra bằng fdtget: FDT_ERR_NOTFOUND.')
        finally:
            tmp.unlink(missing_ok=True)
    offer_reboot(remove)


if __name__ == '__main__':
    try:
        run(Path('/'), sys.argv[1] == '--check', sys.argv[1] == '-remove')
    except (OSError, subprocess.CalledProcessError, RuntimeError) as exc:
        # The fdtput command arguments contain the hardware serial.
        raise SystemExit('Xử lý DTB thất bại (%s). Không reboot. Kiểm tra quyền, dung lượng và bản sao lưu.' % type(exc).__name__)
PY
