<?php
function vbotAudioChoices($direction) {
    $choices = [];
    $hubs = [];
    foreach (@file('/proc/asound/pcm', FILE_IGNORE_NEW_LINES) ?: [] as $line) {
        if (!preg_match('/^(\d+)-(\d+):/', $line, $m) ||
            !preg_match('/:\s*'.$direction.'\s+[1-9]/', $line)) continue;
        $dir = '/proc/asound/card'.intval($m[1]);
        $id = trim((string)@file_get_contents($dir.'/id'));
        if ($id === 'Loopback' || !preg_match('/^[a-zA-Z0-9_-]+$/D', $id)) continue;
        $name = trim(explode(' at ', (@file($dir.'/stream0')[0] ?? $id))[0]);
        $key = $id.','.intval($m[2]);
        $choices[$key] = preg_replace('/VBot One Hub(?! - USB)/', 'VBot One Hub - USB', $name).' ('.$key.')';
        if (intval($m[2]) === 0 && trim((string)@file_get_contents($dir.'/usbid')) === 'cafe:40a3'
            && strpos($name,'VBot One Hub') !== false) $hubs[] = $key;
    }
    if (count($hubs) === 1) {
        $capture = $direction === 'capture';
        $pcm = $capture ? 'vbot_hub_microphone' : 'vbot_hub_speaker';
        $choices[$pcm] = 'VBot One Hub - USB • '.($capture ? 'Mic' : 'Loa').' qua ALSA Mixer ('.$pcm.')';
        $choices[$hubs[0]] .= ' • Trực tiếp';
    }
    return $choices;
}

function vbotAudioPresetMap() {
    $map = ['profiles'=>[], 'routes'=>[], 'os'=>is_file('/etc/armbian-release') ? 'Armbian' : 'Linux'];
    foreach (['generic','vbot_one_hub','usb_audio','respeaker','i2s','wm8960'] as $board) {
        $map['profiles'][$board] = [
            'audio'=>vbotAudioBoardPreset('/os_image_created.txt',$board),
            'mixer'=>vbotALSAMixerPreset('/os_image_created.txt',$board)
        ];
    }
    $cards = [];
    foreach (glob('/proc/asound/card[0-9]*/id') ?: [] as $path) {
        $id = trim((string)@file_get_contents($path));
        $usb = strtolower(trim((string)@file_get_contents(dirname($path).'/usbid')));
        $name = (string)@file_get_contents(dirname($path).'/stream0',false,null,0,256);
        if ($usb === 'cafe:40a3' && strpos($name,'VBot One Hub') !== false) $board='vbot_one_hub';
        elseif ($usb === '2886:0018' || stripos($name,'respeaker') !== false) $board='respeaker';
        elseif ($usb !== '') $board='usb_audio';
        else $board=['sndrpigooglevoi'=>'i2s','wm8960soundcard'=>'wm8960'][$id] ?? 'generic';
        $cards[$id]=$board;
    }
    foreach (['capture','playback'] as $dir) {
        $routes = [];
        foreach (vbotAudioChoices($dir) as $key=>$name) {
            $routes[$key] = strpos($key,'vbot_hub_')===0 ? 'vbot_one_hub' : ($cards[explode(',',$key)[0]] ?? 'generic');
        }
        $routes[''] = vbotAudioBoardId('/os_image_created.txt') ?? 'generic';
        $map['routes'][$dir]=$routes;
    }
    return $map;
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

function vbotNamedHubAudio($config) {
    $devices = $config['smart_config']['audio_devices'] ?? [];
    return ($devices['capture'] ?? '') === 'vbot_hub_microphone'
        || ($devices['playback'] ?? '') === 'vbot_hub_speaker';
}

function vbotSaveSpeakerMixer(&$config, $post) {
    $devices = $config['smart_config']['audio_devices'] ?? [];
    $system = &$config['smart_config']['speaker']['system'];
    $old = $system['alsamixer_name'] ?? '';
    $name = $post['alsamixer_name'] ?? $old;
    if (($devices['playback'] ?? '') === 'vbot_hub_speaker') {
        if (!isset($devices['previous_mixer'])) $devices['previous_mixer'] = $old;
        $name = 'VBot_One_Hub_Speaker';
    } elseif (isset($devices['previous_mixer'])) {
        if ($name === 'VBot_One_Hub_Speaker') $name = $devices['previous_mixer'];
        unset($devices['previous_mixer']);
    }
    if ($devices || isset($config['smart_config']['audio_devices'])) {
        $config['smart_config']['audio_devices'] = $devices;
    }
    $system['alsamixer_name'] = $name;
}

function vbotAudioSelect($config, $direction) {
    $capture = $direction === 'capture';
    $system = (string)@file_get_contents('/etc/asound.conf');
    $normal = preg_match('/slave\.pcm\s+"dmixer"/', $system);
    $wm = preg_match('/playback\.pcm\s+"speaker"/', $system)
        && preg_match('/pcm\.speaker\s*\{[^}]*slave\.pcm\s+"dmixed"/', $system);
    $armbian = preg_match('/^[ \t]*playback\.pcm\s+"vbot_system_playback"/m', $system)
        || preg_match('/^[ \t]*pcm\.!default\s*\{\s*type\s+asym\s+'
            .'playback\.pcm\s*\{\s*type\s+plug\s+slave\.pcm\s+"hw:[\w-]+,\d+"\s*\}\s*'
            .'capture\.pcm\s*\{\s*type\s+plug\s+slave\.pcm\s+"hw:[\w-]+,\d+"\s*\}\s*\}/m', $system);
    if (!$capture && !$normal && !$wm && !$armbian) return;
    $key = 'alsa_'.$direction;
    $current = $config['smart_config']['audio_devices'][$direction] ?? '';
    $choices = ['' => $capture ? 'Dùng Cấu Hình ID Mic bên dưới' : 'Theo cấu hình ALSA hệ thống'] + vbotAudioChoices($direction);
    if (!$capture && !$normal) {
        $choices = array_intersect_key($choices, ['' => true, 'vbot_hub_speaker' => true]);
    }
    $offline = !isset($choices[$current]);
    if ($offline) $choices[$current] = $current.' • Đã ngắt kết nối';
    $label = $capture ? 'Thiết bị thu âm (mic)' : 'Thiết bị phát (loa)';
    $help = 'Cắm thiết bị trước khi mở trang. Lưu cài đặt và khởi động lại VBot để áp dụng. ';
    $help .= $capture ? "\nKhi bạn chọn một mic trong mục “Thiết bị thu âm (mic)”, VBot sẽ thu âm qua ALSA và bỏ qua ID Mic." : 'Mục này chọn nơi VBot phát âm thanh. “Theo cấu hình ALSA hệ thống” dùng đường phát mặc định trong /etc/asound.conf, chẳng hạn I2S hoặc WM8960. Chọn “VBot One Hub - USB • Loa qua ALSA Mixer” để phát qua USB và tự đặt tên điều khiển âm lượng thành VBot_One_Hub_Speaker. Nếu chọn thiết bị khác, VBot phát qua thiết bị đó.';
    // select_field renders option keys and text as HTML.
    $escape = static function ($value) {
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    };
    $options = [];
    foreach ($choices as $id => $name) $options[$escape($id)] = $escape($name);
    $selected = $escape($current);
    echo select_field($key, $label, $options, $selected, $offline ? [$selected] : [], $help);
    if ($capture) return;
    $previous = $config['smart_config']['audio_devices']['previous_mixer'] ?? '';
    ?>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const mic = document.querySelector('[name="alsa_capture"]');
        const speaker = document.querySelector('[name="alsa_playback"]');
        const mixer = document.querySelector('[name="alsamixer_name"]');
        const auto = document.querySelector('input[type="checkbox"][name="hub_audio"]');
        if (!speaker || !mixer) return;
        let previous = <?= json_encode($previous, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        let wasHub = speaker.value === 'vbot_hub_speaker';
        function sync() {
            const play = speaker.value === 'vbot_hub_speaker';
            const named = play || (mic && mic.value === 'vbot_hub_microphone');
            if (auto) {
                if (named) auto.checked = false;
                auto.disabled = !!named;
            }
            if (play) {
                if (!wasHub) previous = mixer.value;
                mixer.value = 'VBot_One_Hub_Speaker';
            } else if (wasHub) mixer.value = previous;
            mixer.readOnly = play;
            wasHub = play;
        }
        if (mic) mic.addEventListener('change', sync);
        speaker.addEventListener('change', sync);
        sync();
    });
    </script>
    <?php
}
