<?php
require_once __DIR__.'/LocalProcess.php';

function vbotDiagnosticDirs() {
    return ['html/includes/cache','html/includes/other_data','resource/hass',
            'html/includes/other_data/VBot_Server_Data'];
}

function vbotRepairDiagnosticDirs($root) {
    $root = realpath($root);
    $created = [];
    if (!$root) return [];
    foreach (vbotDiagnosticDirs() as $dir) {
        $path = $root.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $dir);
        $parent = dirname($path);
        if (is_link($path) || file_exists($path) || realpath($parent) !== $parent ||
            !is_writable($parent)) continue;
        if (@mkdir($path, 0770) && is_dir($path)) $created[] = $dir;
    }
    clearstatcache();
    return $created;
}

function vbotDiagnosticPipList($port, $user, $password) {
    if (!function_exists('ssh2_connect') || $port < 1 || $port > 65535 || !$user) return null;
    $ssh = @ssh2_connect('127.0.0.1', $port);
    if (!$ssh || !@ssh2_auth_password($ssh, $user, $password)) return null;
    $stream = @ssh2_exec($ssh, '/usr/bin/timeout 15 /usr/bin/python3 -B -m pip list --no-cache-dir --disable-pip-version-check --format=json 2>/dev/null');
    if (!$stream) return null;
    stream_set_blocking($stream, false);
    $end = microtime(true) + 17;
    $output = '';
    while (!feof($stream) && microtime(true) < $end && strlen($output) < 1048576) {
        $chunk = fread($stream, 8192);
        if ($chunk === false) break;
        if ($chunk === '') usleep(30000);
        $output .= $chunk;
    }
    fclose($stream);
    return is_array(json_decode($output)) && strlen($output) < 1048576 ? $output : null;
}

function vbotPythonChecks($root, $add, $inventory) {
    $data = null;
    try {
        $cmd = ['/usr/bin/python3','-I','-S','-B',$root.'/resource/tools/system_diagnostics.py'];
        if ($inventory !== null) $cmd[] = '--inventory';
        $result = vbotRunLocalProcess($cmd, $inventory ?? '', 8);
        if ($result['exit'] === 0) $data = json_decode($result['stdout'], true);
    } catch (Throwable $error) {
        // Keep the remaining checks available when proc_open is disabled.
    }
    if (!isset($data['version'],$data['bits'],$data['suffix'])) {
        $add('Python', 'Không chạy được công cụ kiểm tra Python', false);
        return;
    }
    $add('Python hệ thống', $data['version'].' · '.$data['bits'].' bit · '.$data['suffix']);
    $rustLabels = ['ok'=>'Đúng kiến trúc ELF','invalid'=>'Sai định dạng hoặc kiến trúc ELF',
        'legacy'=>'Thiếu hàm truyền tham số D-Bus ABI 6','unavailable'=>'Thiếu tệp hoặc không đọc được'];
    foreach (($data['rust'] ?? []) as $name=>$state) {
        $add('Rust · '.$name, $rustLabels[$state] ?? 'Chưa xác định',
            $state === 'ok' ? true : ($state === 'invalid' ? false : null));
    }
    $m = $data['modules'] ?? null;
    if ($m) {
        $good = $m['total'] - count($m['source']) - count($m['missing']) - count($m['invalid']);
        $add('Module đúng ABI ARM', $good.'/'.$m['total'].' tệp .so', $good === $m['total'] ? true : null);
        foreach (['source'=>'Đang dùng mã Python', 'missing'=>'Thiếu module',
                  'invalid'=>'Sai ELF', 'extra'=>'Có thêm ABI khác'] as $key=>$label) {
            if ($m[$key]) $add($label, implode(', ', $m[$key]), $key==='source' ? null : false);
        }
    } else $add('Module Python', 'Không đọc được danh sách hoặc tệp module', false);
    $pip = $data['pip'] ?? null;
    if ($pip) {
        $add('Thư viện Python', $pip['total'].' gói · '.$pip['manifest'], !$pip['missing'] && !$pip['wrong']);
        if ($pip['missing']) $add('Chưa thấy gói', implode(', ', $pip['missing']), false);
        if ($pip['wrong']) $add('Khác phiên bản', implode(', ', $pip['wrong']), false);
    } else $add('Thư viện Python', 'Chưa xác minh được. Kiểm tra bằng tài khoản VBot và kiểm tra tệp danh sách phiên bản.', null);
}

function vbotSystemChecks($root, $inventory = null) {
    $rows = [];
    $add = static function ($label, $value, $ok = null) use (&$rows) {
        $rows[] = ['name'=>$label, 'value'=>$value, 'ok'=>$ok];
    };
    $read = static function ($file) {
        return is_readable($file) ? trim((string)file_get_contents($file)) : '';
    };
    $add('Kiến trúc kernel', php_uname('m'));
    $add('PHP', PHP_VERSION);
    foreach (['curl','ssh2','json','zip','mbstring'] as $ext) {
        $ok = extension_loaded($ext);
        $add('PHP · '.$ext, $ok ? 'Đã nạp' : 'Chưa nạp', $ok);
    }
    $mem = $read('/proc/meminfo');
    if (preg_match('/MemAvailable:\s+(\d+)/', $mem, $m)) {
        $add('RAM khả dụng', round($m[1]/1024).' MiB');
    }
    $temp = $read('/sys/class/thermal/thermal_zone0/temp');
    if (is_numeric($temp)) $add('Nhiệt độ vùng 0', round($temp/1000,1).' °C');
    foreach (['capture'=>'ALSA · Thu âm','playback'=>'ALSA · Phát âm thanh'] as $kind=>$label) {
        $count=0;
        foreach (glob('/proc/asound/card[0-9]*/pcm*[cp]/info') ?: [] as $audioInfo) {
            if (substr(dirname($audioInfo),-1) === $kind[0]) $count++;
        }
        $add($label, $count.' thiết bị PCM phần cứng / ảo', $count>0);
    }
    $free = disk_free_space($root);
    if ($free !== false) $add('Dung lượng trống', round($free/1073741824,2).' GiB');
    $config = json_decode($read($root.'/Config.json'), true);
    $marker = $root.'/.vbot-managed-permissions';
    $managedImage = is_file('/etc/armbian-release') &&
        preg_match('/^VBot Assistant OS Image Build: .+-Armbian-/', $read('/os_image_created.txt'));
    if (is_link($marker) || (file_exists($marker) &&
        (!is_file($marker) || fileowner($marker) !== fileowner($root)))) {
        $add('Quản lý quyền VBot', 'Tệp đánh dấu không hợp lệ. Kiểm tra chủ sở hữu và liên kết.', false);
    } elseif (is_file($marker)) {
        $add('Quản lý quyền VBot', 'Đã có tệp đánh dấu. Dùng VBot_Permissions.sh --check để kiểm tra toàn bộ ACL.');
        $lockOk = is_writable($root.'/Config.json.lock') && !is_link($root.'/Config.json.lock');
        $add('Khóa Config.json', $lockOk ? 'WebUI có quyền ghi' : 'Thiếu khóa hoặc quyền ghi', $lockOk);
    } elseif ($managedImage) {
        $add('Quản lý quyền VBot', 'Thiếu tệp đánh dấu. Chạy bash resource/VBot_Permissions.sh --recover bằng chủ thư mục.', false);
    }
    $add('Config.json', is_array($config) ? 'Đọc được JSON' : 'Không đọc được cấu hình', is_array($config));
    if (is_array($config)) {
        $missing = [];
        foreach (['api','contact_info.user_login','smart_config.mic','smart_config.speaker.system',
                  'smart_config.led','smart_config.smart_wakeup','backup_upgrade'] as $key) {
            $node = $config;
            foreach (explode('.', $key) as $part) $node = $node[$part] ?? null;
            if (!is_array($node)) $missing[] = $key;
        }
        $add('Nhóm cấu hình chính', $missing ? 'Thiếu hoặc sai kiểu · '.implode(', ', $missing) : 'Đủ nhóm', !$missing);
    }
    foreach (vbotDiagnosticDirs() as $dir) {
        $ok = is_dir("$root/$dir") && is_writable("$root/$dir");
        $add('Quyền ghi · '.$dir, $ok ? 'Có' : 'Thiếu thư mục hoặc quyền ghi', $ok);
    }
    $cards = $read('/proc/asound/cards');
    foreach (['/sys/class/bluetooth/hci*'=>'Bluetooth', '/sys/class/net/*/wireless'=>'Wi-Fi'] as $pattern=>$name) {
        $adapters = glob($pattern) ?: [];
        $add($name, $adapters ? count($adapters).' giao diện' : 'Chưa phát hiện giao diện', $adapters ? true : null);
    }
    $providers = [];
    foreach (['chrony','ntpsec','ntp','systemd-timesyncd'] as $provider) {
        if (is_file('/run/'.$provider.'.pid') || is_dir('/sys/fs/cgroup/system.slice/'.$provider.'.service'))
            $providers[] = $provider;
    }
    $add('Dịch vụ đồng bộ giờ', $providers ? implode(', ', $providers) : 'Kiểm tra bằng timedatectl status');
    $synced = file_exists('/run/systemd/timesync/synchronized');
    $add('Đồng bộ giờ hệ thống', $synced ? 'timesyncd đã đồng bộ' : 'Chưa xác nhận qua timesyncd', $synced ?: null);
    if (is_array($config) && !empty($config['home_assistant']['active'])) {
        $ha = $config['home_assistant'];
        $assist = ($ha['processing_source'] ?? 'vbot') === 'assist';
        $valid = !$assist || (($ha['realtime_state_ws'] ?? true) && !empty($ha['long_token']));
        $add('Nguồn xử lý Home Assistant', !$valid ? 'Assist cần WebSocket và token' : ($assist ? 'Assist' : 'VBot'), $valid);
    }
    $pcm = $read('/proc/asound/pcm');
    foreach (['capture'=>'Thiết bị thu','playback'=>'Thiết bị phát'] as $type=>$label) {
        $count = 0;
        foreach (explode("\n", $pcm) as $line) {
            if (stripos($line,'loopback')===false && preg_match('/\b'.$type.'\s+[1-9]/', $line)) $count++;
        }
        $add('ALSA · '.$label, $count.' PCM ngoài Loopback', $count ? true : null);
    }
    $aec = dirname($root).'/VBot_AEC3/webrtc-2.1/libvbot_aec3_music_2_1.so';
    $add('WebRTC AEC3 2.1', is_readable($aec) ? 'Có thư viện' : 'Chưa thấy thư viện', is_readable($aec) ?: null);
    foreach (['VBot One Hub','Loopback'] as $card) {
        $found = stripos($cards,$card)!==false;
        $add('ALSA · '.$card, $found ? 'Đã nhận' : 'Chưa thấy hoặc không đọc được ALSA', $found ?: null);
    }
    $seen = false;
    foreach (glob('/sys/bus/usb/devices/*/idVendor') ?: [] as $path) {
        if ($read($path)==='cafe' && $read(dirname($path).'/idProduct')==='40a3') $seen = true;
    }
    $add('USB · cafe:40a3', $seen ? 'Đã nhận' : 'Chưa thấy', $seen ?: null);
    $swap = $read('/proc/swaps');
    $zram = preg_match('~^/dev/zram[0-9]+\s~m', $swap);
    $add('ZRAM', $zram ? 'Đang dùng làm swap' : 'Chưa thấy swap ZRAM',
        $zram ? true : (is_file('/var/lib/vbot-armbian/ram-services.enabled') ? false : null));
    if (is_executable('/usr/bin/systemctl')) {
        $units = ['apache2','bluetooth','mosquitto','shairport-sync','bluealsa','vbot-one-hub-web','vbot-bt-source',
                  'vbot-one-hub','vbot-bluetooth-agent','vbot-multiroom','vbot-spotify-connect','vbot-dlna-renderer',
                  'vbot-multiroom-controller','vbot-multiroom-bridge','log2ram','log2ram-daily.timer','zramswap'];
        $out = [];
        try {
            $probe = vbotRunLocalProcess(array_merge(['/usr/bin/systemctl','is-active'], $units), '', 3);
            $out = preg_split('/\R/', trim($probe['stdout']));
        } catch (Throwable $error) {
            $add('systemd', 'Không truy vấn được trạng thái dịch vụ trong 3 giây', null);
        }
        foreach ($units as $i=>$unit) {
            $state = count($out)===count($units) ? $out[$i] : 'Không xác định';
            $add($unit, $state, $state==='active' ? true : ($state==='failed' ? false : null));
        }
    }
    vbotPythonChecks($root, $add, $inventory);
    return $rows;
}
