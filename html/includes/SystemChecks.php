<?php
function vbotSystemChecks($root) {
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
    $free = disk_free_space($root);
    if ($free !== false) $add('Dung lượng trống', round($free/1073741824,2).' GiB');
    foreach (['html/includes/cache','html/includes/other_data','resource/hass'] as $dir) {
        $ok = is_dir("$root/$dir") && is_writable("$root/$dir");
        $add('Quyền ghi · '.$dir, $ok ? 'Có' : 'Thiếu thư mục hoặc quyền ghi', $ok);
    }
    $cards = $read('/proc/asound/cards');
    foreach (['VBot One Hub','Loopback'] as $card) {
        $found = stripos($cards,$card)!==false;
        $add('ALSA · '.$card, $found ? 'Đã nhận' : 'Chưa thấy hoặc không đọc được ALSA', $found ?: null);
    }
    $seen = false;
    foreach (glob('/sys/bus/usb/devices/*/idVendor') ?: [] as $path) {
        if ($read($path)==='cafe' && $read(dirname($path).'/idProduct')==='40a3') $seen = true;
    }
    $add('USB · cafe:40a3', $seen ? 'Đã nhận' : 'Chưa thấy', $seen ?: null);
    if (function_exists('exec') && is_executable('/usr/bin/systemctl')) {
        $units = ['apache2','bluetooth','mosquitto','shairport-sync','bluealsa','vbot-one-hub-web','vbot-bt-source'];
        $out = [];
        exec('/usr/bin/timeout 3 /usr/bin/systemctl is-active '.implode(' ', $units).' 2>/dev/null', $out);
        foreach ($units as $i=>$unit) {
            $state = count($out)===count($units) ? $out[$i] : 'Không xác định';
            $add($unit, $state, $state==='active' ? true : ($state==='failed' ? false : null));
        }
    }
    return $rows;
}
