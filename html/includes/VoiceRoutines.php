<?php
function vbotRoutineTvAction(string $action): bool {
    require_once __DIR__.'/ActionRegistry.php';
    return vbotTvActionValid($action);
}
// Schema validation is mirrored by Voice_Routines.validate at execution time.
function vbotRoutineAllowedStaticActions(): array {
    return ['wakeup','lan_call_toggle','lan_call_end','bt_connect','bt_disconnect','volume_up','volume_down','volume_max','volume_min',
        'mic_toggle','mic_on_off','mic_on','mic_off','conversation_toggle','conversation_on','conversation_off',
        'wakeup_reply_toggle','wakeup_reply_on','wakeup_reply_off','stop_tts','cancel_wakeup',
        'media_play_pause','media_play','media_pause','media_stop','media_next','media_previous','media_toggle',
        'repeat_toggle','shuffle_toggle','mute','unmute','play_all_local','speak_time','speak_date','speak_ip',
        'speak_volume','check_update'];
}
function vbotRoutineActions(array $config): array {
    require_once __DIR__.'/ActionRegistry.php';
    $allowed = array_flip(vbotRoutineAllowedStaticActions());
    $actions = array_filter(vbotActionRegistryOptions($config, true, true), static function ($key) use ($allowed) {
        return isset($allowed[$key]) || strpos($key,'tv:')===0
            || preg_match('/^(?:playlist:[A-Za-z0-9_-]{1,64}|radio:[0-9a-f]{12}|wol:[A-Za-z0-9_-]{1,64}|ir:[0-9a-f]{40}|tuya:[A-Za-z0-9_-]{1,260}:(?:on|off)|hass:[A-Za-z0-9_-]{1,220}|toggle:tuya:[A-Za-z0-9_-]{1,260}:(?:on|off)|toggle:hass:[A-Za-z0-9_-]{1,220}|led_effect:[a-z][a-z0-9_]{0,63}|bt_(?:connect|disconnect):[0-9A-Fa-f]{12})$/D', $key);
    }, ARRAY_FILTER_USE_KEY);
    return $actions + ['play_local_file'=>'Phát một bài nhạc Local cụ thể',
        'play_url'=>'Phát từ URL / link trực tiếp / stream'];
}
function vbotRoutineTuyaEntries(string $root): array {
    $path=rtrim($root,'/\\').'/resource/tuya_local/tuya_local_devices.json';
    if (!is_file($path) || is_link($path) || (@filesize($path) ?: 0)>10485760) return [];
    $raw=@file_get_contents($path);
    $data=is_string($raw)?json_decode($raw,true):null;
    if (!is_array($data) || !is_array($data['devices']??null) || !is_array($data['selected_ids']??null)) return [];
    $selected=array_fill_keys(array_map('strval',$data['selected_ids']),true);
    $entries=[];
    foreach ($data['devices'] as $device) {
        if (!is_array($device)) continue;
        $deviceId=(string)($device['device_id']??$device['id']??'');
        if ($deviceId==='' || !isset($selected[$deviceId])) continue;
        $deviceName=trim((string)($device['display_name']??$device['app_name']??$device['name']??$deviceId));
        $dps=$device['tuya']['dps']??[];
        if (!is_array($dps)) continue;
        foreach ($dps as $entryKey=>$entry) {
            if (!is_array($entry) || ($entry['enabled']??false)!==true || !isset($entry['dps_id'])) continue;
            $entryKey=(string)$entryKey;
            if ($entryKey==='' || strlen($entryKey)>128) continue;
            $entryName=trim((string)($entry['display_name']??$entryKey));
            $dpsId=(string)$entry['dps_id'];
            $entries[]=[
                'device_id'=>$deviceId,
                'entry_key'=>$entryKey,
                'label'=>$deviceName.' — '.$entryName.' (DPS '.$dpsId.')',
            ];
        }
    }
    usort($entries,static fn($a,$b)=>strnatcasecmp($a['label'],$b['label']));
    return $entries;
}
function vbotRoutineMediaUrl($value): string {
    $url=vbotRoutineText($value,'Link media',8192);
    $parts=parse_url($url);
    if ($url!==$value || !is_array($parts) || !in_array(strtolower($parts['scheme']??''),['http','https'],true) ||
        empty($parts['host']) || isset($parts['user']) || isset($parts['pass']) || preg_match('/[\x00-\x20\x7f]/',$url))
        throw new InvalidArgumentException('Link media phải là URL HTTP/HTTPS hợp lệ, không chứa tài khoản hoặc khoảng trắng');
    return $url;
}
function vbotRoutineHassActions(): array {
    return ['light'=>['turn_on','turn_off','toggle','turn_setup'], 'fan'=>['turn_on','turn_off','toggle','turn_setup'],
        'switch'=>['turn_on','turn_off','toggle'], 'input_boolean'=>['turn_on','turn_off','toggle'],
        'climate'=>['turn_on','turn_off','toggle','turn_setup','turn_cool','turn_auto','turn_heat','turn_dry','turn_fan_only'],
        'cover'=>['turn_open','turn_close','turn_stop','turn_setup'], 'script'=>['turn_on'], 'scene'=>['turn_on']];
}
function vbotRoutineNormalize($text): string {
    if (class_exists('Normalizer')) $text = Normalizer::normalize($text, Normalizer::FORM_C);
    $upper = preg_split('//u', 'ÀÁẢÃẠĂẰẮẲẴẶÂẦẤẨẪẬÈÉẺẼẸÊỀẾỂỄỆÌÍỈĨỊÒÓỎÕỌÔỒỐỔỖỘƠỜỚỞỠỢÙÚỦŨỤƯỪỨỬỮỰỲÝỶỸỴĐ', -1, PREG_SPLIT_NO_EMPTY);
    $lower = preg_split('//u', 'àáảãạăằắẳẵặâầấẩẫậèéẻẽẹêềếểễệìíỉĩịòóỏõọôồốổỗộơờớởỡợùúủũụưừứửữựỳýỷỹỵđ', -1, PREG_SPLIT_NO_EMPTY);
    // PHP 7 strtolower is locale-sensitive and can corrupt UTF-8 bytes.
    $text = strtr(strtr($text, array_combine($upper, $lower)), 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', 'abcdefghijklmnopqrstuvwxyz');
    return trim(rtrim(trim(preg_replace('/\s+/u', ' ', $text)), '.!?'));
}
function vbotRoutineText($value, $label, $limit=200): string {
    if (!is_string($value) || trim($value)==='' || preg_match_all('/./us', $value) > $limit)
        throw new InvalidArgumentException($label.' phải có từ 1 đến '.$limit.' ký tự');
    return trim($value);
}
function vbotRoutineNumber($value, $min, $max, $label) {
    if ((!is_int($value) && !is_float($value)) || !is_finite((float)$value) || $value<$min || $value>$max)
        throw new InvalidArgumentException($label.' phải từ '.$min.' đến '.$max);
    return $value;
}
function vbotRoutineList($value): bool {
    return is_array($value) && $value===array_values($value);
}
function vbotRoutineCondition($condition): void {
    if ($condition===null) return;
    if (!is_array($condition) || !in_array($condition['mode']??null,['none','time','date_time'],true)) throw new InvalidArgumentException('Loại điều kiện kịch bản không hợp lệ');
    if ($condition['mode']==='none') return;
    $windows=array_key_exists('time_windows',$condition)?$condition['time_windows']:[$condition];
    if (!vbotRoutineList($windows) || count($windows)<1 || count($windows)>30) throw new InvalidArgumentException('Kịch bản cần từ 1 đến 30 khung giờ');
    foreach ($windows as $window) {
        if (!is_array($window)) throw new InvalidArgumentException('Khung giờ điều kiện không hợp lệ');
        foreach (['start_time','end_time'] as $field) {
            if (!is_string($window[$field]??null) || !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D',$window[$field])) throw new InvalidArgumentException('Giờ điều kiện phải đúng định dạng 24 giờ HH:MM');
        }
        if ($window['start_time']===$window['end_time']) throw new InvalidArgumentException('Giờ bắt đầu và kết thúc phải khác nhau');
    }
    if ($condition['mode']==='date_time') {
        foreach (['start_date','end_date'] as $field) {
            $value=$condition[$field]??null;
            if (!is_string($value) || !preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/D',$value,$parts) || !checkdate((int)$parts[2],(int)$parts[3],(int)$parts[1])) throw new InvalidArgumentException('Ngày điều kiện không hợp lệ, cần YYYY-MM-DD');
        }
        if (strcmp($condition['start_date'],$condition['end_date'])>0) throw new InvalidArgumentException('Ngày bắt đầu phải trước hoặc bằng ngày kết thúc');
    }
}
function vbotRoutineDirectoryPermissions($directory): bool {
    clearstatcache(true,$directory);
    if (is_file(dirname(__DIR__, 2).'/.vbot-managed-permissions')) {
        return is_dir($directory) && is_readable($directory) && is_writable($directory);
    }
    $permissions=@fileperms($directory);
    // Do not run a system command when the directory already has 0777.
    if ($permissions===false || ($permissions & 0777)!==0777) {
        if (PHP_OS_FAMILY!=='Windows' && is_callable('exec')) {
            $command='chmod 0777 -- '.escapeshellarg($directory);
            $output=[];$status=1;
            @exec($command.' 2>&1',$output,$status);
            // Existing directories may belong to pi/root. Never prompt from PHP.
            if ($status!==0) {
                $output=[];
                @exec('sudo -n '.$command.' 2>&1',$output,$status);
            }
        }
        clearstatcache(true,$directory);
    }
    // Actual access is authoritative; ACLs/ownership can differ from mode bits.
    return is_dir($directory) && is_readable($directory) && is_writable($directory);
}

function vbotRoutineStoragePath($root): string {
    $directory=rtrim($root,'/\\').'/resource/voice_routines';
    if (is_link($directory)) throw new RuntimeException('Thư mục kịch bản không được là liên kết');
    if (!is_dir($directory) && !@mkdir($directory,0777,true) && !is_dir($directory))
        throw new RuntimeException('Không tạo được thư mục kịch bản');
    if (!vbotRoutineDirectoryPermissions($directory)) throw new RuntimeException('Thư mục kịch bản không có quyền đọc/ghi: '.$directory);
    return $directory.'/voice_routines.json';
}

function vbotRoutineStorageMigrate($path): void {
    // Caller holds the NEW path lock; also serialize with legacy WebUI writers.
    $legacy=dirname(dirname($path)).'/voice_routines.json';
    if (!is_file($legacy) && !is_file($legacy.'.bak')) return;
    $lock=@fopen($legacy.'.lock','c+');
    if (is_resource($lock) && !vbotRoutineFilePermissions0777($legacy.'.lock')) {
        fclose($lock);
        throw new RuntimeException('Không cấp được quyền 0777 cho khóa cấu hình cũ');
    }
    if (!$lock || !flock($lock,LOCK_EX)) {
        if (is_resource($lock)) fclose($lock);
        throw new RuntimeException('Không khóa được cấu hình kịch bản cũ');
    }
    try {
        foreach (['','.bak'] as $suffix) {
            $source=$legacy.$suffix;$target=$path.$suffix;
            if (is_link($source) || is_link($target)) throw new RuntimeException('File kịch bản không được là liên kết');
            // Never overwrite an existing configuration at the new location.
            if (is_file($source) && !file_exists($target) && !@rename($source,$target))
                throw new RuntimeException('Không chuyển được cấu hình kịch bản cũ');
        }
    } finally {flock($lock,LOCK_UN);fclose($lock);}
}

function vbotRoutineFilePermissions0777($path): bool {
    if (is_file(dirname(__DIR__, 2).'/.vbot-managed-permissions')) {
        clearstatcache(true, $path);
        return is_readable($path) && is_writable($path);
    }
    // Windows does not provide Unix mode bits; Linux deployment requires 0777.
    if (PHP_OS_FAMILY==='Windows') return true;
    clearstatcache(true,$path);
    $permissions=@fileperms($path);
    if ($permissions!==false && ($permissions & 0777)===0777) return true;
    if (!is_callable('exec')) return false;
    $command='chmod 0777 -- '.escapeshellarg($path);
    $output=[];$status=1;
    @exec($command.' 2>&1',$output,$status);
    if ($status!==0) {
        $output=[];
        @exec('sudo -n '.$command.' 2>&1',$output,$status);
    }
    clearstatcache(true,$path);
    $permissions=@fileperms($path);
    return $status===0 && $permissions!==false && ($permissions & 0777)===0777;
}

function vbotRoutineWrite($path, $content, $permissions=0777): bool {
    // Caller holds the main config lock for both backup and replacement.
    // Set permissions BEFORE rename so the Python service can always read it.
    $temporary=@tempnam(dirname($path),'.vbot-routine-');
    if ($temporary===false) return false;
    $handle=null;
    try {
        if (realpath(dirname($temporary))!==realpath(dirname($path))) return false;
        $handle=@fopen($temporary,'wb');
        if (!$handle) return false;
        $offset=0; $length=strlen($content);
        while ($offset<$length) {
            $written=fwrite($handle,substr($content,$offset));
            if ($written===false || $written===0) return false;
            $offset+=$written;
        }
        if (!fflush($handle)) return false;
        if (function_exists('fsync') && !fsync($handle)) return false;
        fclose($handle); $handle=null;
        if (is_file(dirname(__DIR__, 2).'/.vbot-managed-permissions')) {
            if (!@chmod($temporary, 0660)) return false;
        } elseif ($permissions===0777) {
            if (!vbotRoutineFilePermissions0777($temporary)) return false;
        } elseif (!@chmod($temporary,0644)) return false;
        return @rename($temporary,$path);
    } finally {
        if (is_resource($handle)) fclose($handle);
        if (is_file($temporary)) @unlink($temporary);
    }
}
function vbotRoutinesValidate($data): array {
    if (!is_array($data) || ($data['version']??null)!==1 || !vbotRoutineList($data['routines']??null) || count($data['routines'])>50)
        throw new InvalidArgumentException('Cấu hình phải có version=1 và tối đa 50 kịch bản');
    $ids=[]; $names=[]; $triggers=[]; $routes=[]; $hass=vbotRoutineHassActions();
    $actions=array_merge(vbotRoutineAllowedStaticActions(),
        ['play_local_file','play_url','play_youtube','play_zingmp3','play_nhaccuatui']);
    foreach ($data['routines'] as $item) {
        if (!is_array($item)) throw new InvalidArgumentException('Kịch bản không hợp lệ');
        $id=vbotRoutineText($item['id']??null,'ID',64);
        $name=vbotRoutineNormalize(vbotRoutineText($item['name']??null,'Tên',100));
        if ($name==='') throw new InvalidArgumentException('Tên kịch bản không được chỉ có dấu câu');
        if ($id!==$item['id'] || !preg_match('/^[A-Za-z0-9_-]+$/D',$id) || isset($ids[$id]) || isset($names[$name]))
            throw new InvalidArgumentException('ID và tên kịch bản phải duy nhất');
        $ids[$id]=true; $names[$name]=true;
        foreach (['enabled','stop_on_error'] as $field)
            if (!is_bool($item[$field]??null)) throw new InvalidArgumentException($field.' phải là true/false');
        if (isset($item['event'])) {
            $event=$item['event'];
            $kind=$event['kind']??null;
            $key=$event['key']??null;
            $value=$event['value']??null;
            $delay=$event['cooldown']??30;
            if (!is_array($event) || !in_array($kind,['mqtt','hass','webhook'],true) ||
                !is_string($key) || strlen($key)>128 ||
                !preg_match($kind==='hass'?'/^[a-z0-9_]+[.][a-z0-9_]+$/D':'/^[a-zA-Z0-9_-]+$/D',$key) ||
                !is_string($value) || trim($value)==='' || trim($value)!==$value || preg_match_all('/./us',$value)>128 ||
                !is_int($delay) || $delay<5 || $delay>86400)
                throw new InvalidArgumentException('Kiểm tra nguồn, tên, giá trị và thời gian chờ của sự kiện.');
        }
        vbotRoutineCondition($item['condition']??null);
        if (!in_array($item['after_completion']??'default',['default','continue','wait'],true)) throw new InvalidArgumentException('Trạng thái sau khi hoàn tất kịch bản không hợp lệ');
        if (!vbotRoutineList($item['triggers']??null) || count($item['triggers'])<1 || count($item['triggers'])>10)
            throw new InvalidArgumentException('Mỗi kịch bản cần 1 đến 10 câu gọi');
        $keys=[];
        foreach ($item['triggers'] as $alias) {
            $key=vbotRoutineNormalize(vbotRoutineText($alias,'Câu gọi'));
            if ($key==='') throw new InvalidArgumentException('Câu gọi không được chỉ có dấu câu');
            if (isset($triggers[$key])) throw new InvalidArgumentException('Câu gọi phải duy nhất');
            $triggers[$key]=true; $keys[]=$key;
        }
        $keys[]='chạy kịch bản '.$name; $keys[]='kích hoạt kịch bản '.$name;
        foreach (['run routine','run the routine','activate routine','activate the routine'] as $prefix) $keys[]=$prefix.' '.$name;
        foreach ($keys as $key) {
            if (isset($routes[$key]) && $routes[$key]!==$id) throw new InvalidArgumentException('Câu gọi trùng với tên kịch bản khác');
            $routes[$key]=$id;
        }
        if (!vbotRoutineList($item['steps']??null) || count($item['steps'])<1 || count($item['steps'])>30)
            throw new InvalidArgumentException('Mỗi kịch bản cần 1 đến 30 bước');
        $mode=$item['room_state']??'any';
        if (!in_array($mode,['any','online','idle','playing','paused'],true) ||
            ($mode!=='any' && (!is_string($item['room_name']??null) || trim($item['room_name'])==='' || mb_strlen($item['room_name'])>100)))
            throw new InvalidArgumentException('Kiểm tra tên và trạng thái loa');
        $batch=[];
        $wait=0;
        foreach ($item['steps'] as $step) {
            if (!is_array($step)) throw new InvalidArgumentException('Bước không hợp lệ');
            $t=$step['type']??'';
            $key=$t==='home_assistant'?'ha:'.($step['entity_id']??''):($t==='tuya_local'?'tuya:'.($step['device_id']??''):'');
            if ($t==='action' && preg_match('/^tv:([a-f0-9]{32}):/', $step['action']??'', $match)) $key='tv:'.$match[1];
            if (!is_bool($step['parallel']??false)) throw new InvalidArgumentException('Kiểm tra chế độ song song');
            if (empty($step['parallel'])) $batch=[];
            elseif (!$batch || count($batch)>=4 || !$key || isset($batch['']) || isset($batch[$key]))
                throw new InvalidArgumentException('Chỉ chạy song song 2 đến 4 thiết bị HASS, Tuya hoặc TV có ID khác nhau');
            $batch[$key]=true;
            switch ($step['type']??'') {
                case 'wait': $wait+=vbotRoutineNumber($step['seconds']??null,0,120,'Thời gian chờ'); break;
                case 'volume': vbotRoutineNumber($step['value']??null,0,100,'Âm lượng'); break;
                case 'led_brightness': vbotRoutineNumber($step['value']??null,0,100,'Độ sáng LED'); break;
                case 'speak': vbotRoutineText($step['text']??null,'Thông báo',500); break;
                case 'action':
                    if (isset($step['toggle_fallback']) && !in_array($step['toggle_fallback'],['error','on','off'],true)) throw new InvalidArgumentException('Invalid toggle fallback');
                    $action=vbotRoutineText($step['action']??null,'Thao tác',is_string($step['action']??null) && strpos($step['action'],'tv:')===0?300:100);
                    if ($action!==$step['action'] || (!in_array($action,$actions,true)
                        && !(strpos($action,'tv:')===0 && vbotRoutineTvAction($action))
                        && !preg_match('/^(?:playlist:[A-Za-z0-9_-]{1,64}|radio:[0-9a-f]{12})$/D',$action)
                        && !preg_match('/^(?:wol:[A-Za-z0-9_-]{1,64}|ir:[0-9a-f]{40}|tuya:[A-Za-z0-9_-]{1,260}:(?:on|off)|hass:[A-Za-z0-9_-]{1,220}|toggle:tuya:[A-Za-z0-9_-]{1,260}:(?:on|off)|toggle:hass:[A-Za-z0-9_-]{1,220}|led_effect:[a-z][a-z0-9_]{0,63}|bt_(?:connect|disconnect):[0-9A-Fa-f]{12})$/D',$action)))
                        throw new InvalidArgumentException('Thao tác loa không được hỗ trợ');
                    if (in_array($action,['play_url','play_youtube','play_zingmp3','play_nhaccuatui'],true)) vbotRoutineMediaUrl($step['url']??null);
                    if ($action==='play_local_file') {
                        $path=vbotRoutineText($step['path']??null,'Bài nhạc Local',2048);
                        if ($path!==$step['path'] || strpos($path,"\0")!==false || strpos($path,'://')!==false)
                            throw new InvalidArgumentException('Đường dẫn bài nhạc Local không hợp lệ');
                    }
                    if (in_array($action,['play_local_file','play_url','play_youtube','play_zingmp3','play_nhaccuatui'],true)) {
                        $title=array_key_exists('title',$step)?$step['title']:'';
                        if (!is_string($title) || preg_match_all('/./us',$title)>200 || strpos($title,"\0")!==false)
                            throw new InvalidArgumentException('Tên media phải là văn bản tối đa 200 ký tự');
                    }
                    break;
                case 'home_assistant':
                    if (isset($step['toggle_fallback']) && !in_array($step['toggle_fallback'],['error','on','off'],true)) throw new InvalidArgumentException('Invalid toggle fallback');
                    $entity=vbotRoutineText($step['entity_id']??null,'Entity ID',150);
                    $domain=explode('.',$entity)[0]; $action=$step['action']??'';
                    if ($entity!==$step['entity_id'] || !preg_match('/^[a-z_]+\.[a-z0-9_]+$/D',$entity) || !in_array($action,$hass[$domain]??[],true))
                        throw new InvalidArgumentException('Entity ID hoặc thao tác Home Assistant không hợp lệ');
                    if ($action==='turn_setup') vbotRoutineNumber($step['value']??null,$domain==='climate'?5:0,$domain==='climate'?40:100,'Giá trị thiết bị');
                    elseif (isset($step['value'])) throw new InvalidArgumentException('Chỉ bước đặt giá trị mới nhận giá trị thiết bị');
                    break;
                case 'tuya_local':
                    if (isset($step['toggle_fallback']) && !in_array($step['toggle_fallback'],['error','on','off'],true)) throw new InvalidArgumentException('Invalid toggle fallback');
                    $deviceId=vbotRoutineText($step['device_id']??null,'Device ID Tuya',128);
                    $entryKey=vbotRoutineText($step['entry_key']??null,'Entry Tuya',128);
                    if ($deviceId!==$step['device_id'] || !preg_match('/^[A-Za-z0-9_-]+$/D',$deviceId) ||
                        $entryKey!==$step['entry_key'] || !preg_match('/^[A-Za-z0-9_.:-]+$/D',$entryKey) ||
                        !in_array($step['action']??null,['turn_on','turn_off','toggle'],true))
                        throw new InvalidArgumentException('Thiết bị, Entry hoặc thao tác Tuya Local không hợp lệ');
                    break;
                default: throw new InvalidArgumentException('Loại bước không được hỗ trợ');
            }
        }
        if ($wait>300) throw new InvalidArgumentException('Tổng thời gian chờ tối đa 300 giây');
    }
    return $data;
}
