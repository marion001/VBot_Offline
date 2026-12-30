<?php
function vbotUsbProfiles($direction, $proc='/proc/asound', $directory='/etc/alsa/conf.d') {
    $usb = $items = [];
    foreach (glob($proc.'/card[0-9]*/usbid') ?: [] as $path) {
        $usb[trim((string)@file_get_contents($path))][] = dirname($path);
    }
    $suffix = $direction === 'capture' ? '_microphone' : '_speaker';
    foreach (glob($directory.'/95-vbot-*.conf') ?: [] as $path) {
        $text = str_replace("\r", '', (string)@file_get_contents($path));
        if (!preg_match('/^# VBot (.+) USB ([0-9a-f]{4}:[0-9a-f]{4})\n/', $text, $head)
            || count($usb[$head[2]] ?? []) !== 1) continue;
        $dir = $usb[$head[2]][0];
        $id = trim((string)@file_get_contents($dir.'/id'));
        if (!preg_match('/^[a-zA-Z0-9_-]{1,32}$/D',$id) || $id === 'Loopback') continue;
        $index = (int)substr(basename($dir),4);
        if (!preg_match('/^0*'.$index.'-0+:.*:\s*'.$direction.'\s+[1-9]/m', (string)@file_get_contents($proc.'/pcm'))) continue;
        preg_match_all('/^pcm\.(vbot_[a-z0-9_]+'.$suffix.') \{\n([\s\S]*?)^\}/m', $text, $blocks, PREG_SET_ORDER);
        foreach ($blocks as $block) {
            if ($block[1] === 'vbot_hub'.$suffix || strpos($block[2],'type softvol') === false
                || (strpos($block[2],'slave.pcm "plughw:'.$id.',0"') === false
                    && !($direction === 'capture' && strpos($block[2],"type plug\n") !== false
                        && strpos($block[2],'slave.pcm "hw:'.$id.',0"') !== false))
                || strpos($block[2],'card "'.$id.'"') === false
                || !preg_match('/name "(VBot_[A-Za-z0-9_]+)"/', $block[2], $name)) continue;
            $items[$block[1]] = ['card'=>$id, 'label'=>$head[1], 'mixer'=>$name[1]];
        }
    }
    return $items;
}

function vbotSpeakerMixers() {
    return ['vbot_hub_speaker'=>'VBot_One_Hub_Speaker'] +
        array_map(static function ($item) { return $item['mixer']; }, vbotUsbProfiles('playback'));
}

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
    foreach (vbotUsbProfiles($direction) as $key=>$item) {
        $direct = $item['card'].',0';
        if (!isset($choices[$direct])) continue;
        $choices[$direct] .= ' • Trực tiếp';
        $choices[$key] = $item['label'].' • ALSA Mixer (Khuyên dùng)';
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
        $profiles = vbotUsbProfiles($dir);
        foreach (vbotAudioChoices($dir) as $key=>$name) {
            if (isset($profiles[$key])) {
                $routes[$key]=$cards[$profiles[$key]['card']] ?? 'usb_audio';
                continue;
            }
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
    $selected = $devices['playback'] ?? '';
    $mixers = vbotSpeakerMixers();
    if (isset($mixers[$selected])) {
        if (!isset($devices['previous_mixer'])) $devices['previous_mixer'] = $old;
        $name = $mixers[$selected];
    } elseif (strpos($selected, 'vbot_') === 0) {
        $name = $old;
    } elseif (isset($devices['previous_mixer'])) {
        if ($name === $old || in_array($name, $mixers, true)) $name = $devices['previous_mixer'];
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
        $choices = array_intersect_key($choices, ['' => true] + vbotSpeakerMixers());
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
    $targets = [];
    foreach (vbotUsbProfiles($direction) as $pcm => $item) {
        if (isset($choices[$pcm])) $targets[$item['mixer']] = [$key,$pcm];
    }
    if ($targets) {
        echo '<script>window.vbotUsbMixers = Object.assign(window.vbotUsbMixers || {},'
            .json_encode($targets, JSON_HEX_TAG).');</script>';
    }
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
        const mixers = <?= json_encode(vbotSpeakerMixers(), JSON_HEX_TAG) ?>;
        let wasHub = speaker.value.startsWith('vbot_');
        function sync() {
            const play = Object.prototype.hasOwnProperty.call(mixers, speaker.value);
            const named = play || (mic && mic.value === 'vbot_hub_microphone');
            if (auto) {
                if (named) auto.checked = false;
                auto.disabled = !!named;
            }
            if (play) {
                if (!wasHub) previous = mixer.value;
                mixer.value = mixers[speaker.value];
            } else if (wasHub && !speaker.value.startsWith('vbot_')) mixer.value = previous;
            mixer.readOnly = play;
            wasHub = play || speaker.value.startsWith('vbot_');
        }
        if (mic) mic.addEventListener('change', sync);
        speaker.addEventListener('change', sync);
        sync();
    });
    </script>
    <?php
}
