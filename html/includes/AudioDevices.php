<?php
function vbotAudioChoices($direction) {
    $choices = [];
    foreach (@file('/proc/asound/pcm', FILE_IGNORE_NEW_LINES) ?: [] as $line) {
        if (!preg_match('/^(\d+)-(\d+):/', $line, $m) ||
            !preg_match('/:\s*'.$direction.'\s+[1-9]/', $line)) continue;
        $dir = '/proc/asound/card'.intval($m[1]);
        $id = trim((string)@file_get_contents($dir.'/id'));
        if ($id === 'Loopback' || !preg_match('/^[a-zA-Z0-9_-]+$/D', $id)) continue;
        $name = trim(explode(' at ', (@file($dir.'/stream0')[0] ?? $id))[0]);
        $key = $id.','.intval($m[2]);
        $choices[$key] = $name.' ('.$key.')';
    }
    return $choices;
}

function vbotSaveAudioDevices(&$config, $post) {
    foreach (['capture', 'playback'] as $direction) {
        $key = 'alsa_'.$direction;
        if (!isset($post[$key]) || !is_string($post[$key])) continue;
        $value = $post[$key];
        if ($value === '' || isset(vbotAudioChoices($direction)[$value])) {
            $config['smart_config']['audio_devices'][$direction] = $value;
        }
    }
}

function vbotAudioSelect($config, $direction) {
    $capture = $direction === 'capture';
    if (!$capture && !preg_match('/slave\.pcm\s+"dmixer"/', (string)@file_get_contents('/etc/asound.conf'))) return;
    $key = 'alsa_'.$direction;
    $current = $config['smart_config']['audio_devices'][$direction] ?? '';
    $choices = ['' => $capture ? 'Dùng ID Mic bên dưới' : 'Theo cấu hình ALSA hệ thống'] + vbotAudioChoices($direction);
    if (!isset($choices[$current])) $choices[$current] = $current.' • Đã ngắt kết nối';
    $label = $capture ? 'Thiết bị thu âm (mic)' : 'Thiết bị phát (loa)';
    echo "<div class='mb-3'><label class='form-label fw-bold' for='$key'>$label</label>";
    echo "<select class='form-select' id='$key' name='$key'>";
    foreach ($choices as $id => $name) {
        echo '<option value="'.htmlspecialchars($id, ENT_QUOTES).'"'.($current === $id ? ' selected' : '').'>'.htmlspecialchars($name, ENT_QUOTES).'</option>';
    }
    echo '</select><small>Cắm thiết bị trước khi mở trang. Lưu cài đặt và khởi động lại VBot để áp dụng. ';
    echo $capture ? 'Chọn mic sẽ ưu tiên hơn ID số.' : 'Áp dụng cho đường phát dùng chung của VBot. Tên mixer bên dưới chỉ dùng để chỉnh âm lượng.';
    echo '</small></div>';
}
