<?php
if (PHP_SAPI !== 'cli' && !headers_sent() && extension_loaded('zlib') && !ini_get('zlib.output_compression') && ob_get_level() === 0) {
    @ob_start('ob_gzhandler');
}
require_once __DIR__.'/includes/AudioDevices.php';
function vbotMigrateHubAudio(&$config) {
    if (!empty($config['rp2040']['active']) && !empty($config['rp2040']['audio']) && !vbotNamedHubAudio($config)) {
        $config['smart_config']['audio_devices']['capture'] = 'vbot_hub_microphone';
        $config['smart_config']['audio_devices']['playback'] = 'vbot_hub_speaker';
    }
}
require_once __DIR__.'/includes/AEC3Settings.php';
$aec3ConfigError='';
#Code By: Vũ Tuyển
#Designed by: BootstrapMade
#GitHub VBot: https://github.com/marion001/VBot_Offline.git
#Facebook Group: https://www.facebook.com/groups/1148385343358824
#Facebook: https://www.facebook.com/TWFyaW9uMDAx
#Email: VBot.Assistant@gmail.com

// Both configuration pages edit the same speaker location in Config.json.
function vbotSpeakerLocationUpdate(array &$config, array $post): ?string {
    if (!isset($post['speaker_location_present'])) return null;
    $active=isset($post['speaker_location_active']);
    $room=$post['speaker_location_room']??'';
    if (!is_string($room) || strlen($room)>400 || preg_match('/[\x00-\x1f\x7f]/',$room))
        return 'Tên phòng đặt loa không hợp lệ, cấu hình phòng được giữ nguyên.';
    $room=trim($room);
    if ($active && $room==='') return 'Cần nhập tên phòng đặt loa khi bật tính năng; cấu hình phòng được giữ nguyên.';
    $config['speaker_location']=array_merge($config['speaker_location']??[],['active'=>$active,'room'=>$room]);
    return null;
}
function vbotSpeakerLocationSwitch(array $config): void {
    $checked=($config['speaker_location']['active']??false)===true?'checked':'';
    $help='Khi bật, câu gọi chỉ nêu loại thiết bị sẽ dùng phòng đặt loa đã cấu hình. Ví dụ loa đặt ở <strong>Phòng ngủ</strong>: nói <strong>“bật đèn”</strong>, <strong>“tắt đèn”</strong> hoặc <strong>“bật quạt”</strong> để tìm thiết bị tương ứng trong phòng ngủ. Nếu có một thiết bị phù hợp, VBot thực hiện ngay; nếu có nhiều thiết bị, VBot hỏi lại để bạn nói tên cụ thể hoặc hủy trong phiên hiện tại.<br><br>'
      .'Nếu nói rõ phòng khác, như <strong>“bật đèn phòng khách”</strong>, hoặc nhập Entity ID, VBot ưu tiên đích được chỉ rõ. Câu gọi có tên thiết bị cụ thể, như <strong>“bật đèn bàn”</strong>, vẫn tìm theo tên thiết bị. Cần gán thiết bị vào Area tương ứng trong Home Assistant; nếu không xác định được phòng hoặc thiết bị hợp lệ, VBot không tự chọn thiết bị ở phòng khác. Khi tắt, VBot tìm kiếm theo cách thông thường. Lưu và khởi động lại VBot sau khi thay đổi.';
    $helpArgument=htmlspecialchars(json_encode($help,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT),ENT_QUOTES,'UTF-8');
    echo '<div class="row mb-3 align-items-center"><label class="col-sm-3 col-form-label">Sử dụng phòng đặt loa: <i class="bi bi-question-circle-fill" role="button" tabindex="0" title="Hướng dẫn sử dụng phòng đặt loa" onclick="event.preventDefault();show_message('.$helpArgument.')" onkeydown="if(event.key===\'Enter\'||event.key===\' \'){event.preventDefault();this.click();}"></i></label>
      <div class="col-sm-9"><div class="form-check form-switch"><input class="form-check-input border-success" type="checkbox" name="speaker_location_active" id="speaker_location_active" '.$checked.'><label class="form-check-label">Ưu tiên thiết bị Home Assistant trong phòng đặt loa</label></div></div></div>';
}
function vbotSpeakerLocationFields(array $config, bool $showSwitch=true): void {
    $location=$config['speaker_location']??[];
    $room=htmlspecialchars((string)($location['room']??''),ENT_QUOTES,'UTF-8');
    echo '<input type="hidden" name="speaker_location_present" value="1">';
    if ($showSwitch) vbotSpeakerLocationSwitch($config);
    $help='Nhập tên, bí danh hoặc Area ID của phòng trong Home Assistant, theo ngôn ngữ bạn sử dụng. Khi nói “bật đèn”, VBot tìm đèn trong phòng này; nhiều thiết bị sẽ được hỏi lại theo phiên. Câu nêu rõ phòng khác hoặc Entity ID được ưu tiên. Cần gán thiết bị vào Area và bật Home Assistant. Lưu rồi khởi động lại VBot để áp dụng.';
    $helpArgument=htmlspecialchars(json_encode($help,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT),ENT_QUOTES,'UTF-8');
    echo '<div class="row mb-3"><label class="col-sm-3 col-form-label fw-semibold text-danger" for="speaker_location_room">Phòng Đặt Loa: <i class="bi bi-question-circle-fill" role="button" tabindex="0" title="Hướng dẫn cấu hình phòng đặt loa" onclick="event.preventDefault();show_message('.$helpArgument.')" onkeydown="if(event.key===\'Enter\'||event.key===\' \'){event.preventDefault();this.click();}"></i></label><div class="col-sm-9"><input class="form-control border-success" type="text" name="speaker_location_room" id="speaker_location_room" maxlength="100" value="'.$room.'" placeholder="Ví dụ: Phòng ngủ / Bedroom"></div></div>';
}

$phpErrorLog = __DIR__ . '/../resource/log/Vbot_error.log';
ini_set('log_errors', '1');
ini_set('error_log', $phpErrorLog);
error_reporting(E_ALL);

// Yêu cầu kiểm tra ngôn ngữ trả JSON trong cùng endpoint nhưng không render lại trang.
$keywordLanguageCheckAjax = isset($_GET['keyword_language_check']) && $_GET['keyword_language_check'] === '1';
if ($keywordLanguageCheckAjax) {
  ob_start();
}

// Fatal/parse/runtime errors có thể làm trang tải lại trước khi người dùng đọc
// được thông báo. Shutdown handler bảo đảm chúng vẫn được ghi vào log chung.
register_shutdown_function(static function () use ($phpErrorLog): void {
  $error = error_get_last();
  if ($error === null || !in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)) {
    return;
  }
  $requestUri = $_SERVER['REQUEST_URI'] ?? 'CLI/unknown';
  $message = sprintf(
    "[PHP Config Fatal] %s | %s in %s:%d",
    $requestUri,
    $error['message'],
    $error['file'],
    $error['line']
  );
  error_log($message, 0);
});

include 'Configuration.php';
require_once __DIR__.'/includes/ActionRegistry.php';
require_once __DIR__.'/includes/LANCalls.php';
require_once __DIR__.'/includes/WakeOnLANSettings.php';
$lanConfigError='';

function vbotButtonActionOptions($Config, bool $includeDeviceActions=true): array
{
  $options = [];
  foreach (vbotActionRegistryOptions($Config, $includeDeviceActions) as $id => $label) $options['vbot_action:'.$id] = $label;
  return $options;
}

function vbotNormalizeButtonAction($Config, $action): string
{
  $action = trim((string)$action);
  return array_key_exists($action, vbotButtonActionOptions($Config)) ? $action : 'vbot_action:none';
}

function vbotRenderStateActionFields($Config, array $value, string $namePrefix, array $defaults=[]): string
{
  $html = '<div style="min-width:260px">';
  foreach (vbotActionRegistryStates() as $state => $label) {
    $selected = (string)($value['actions_by_state'][$state] ?? $defaults[$state] ?? $value['action'] ?? 'none');
    $selectId = 'button_action_'.substr(sha1($namePrefix.'_'.$state), 0, 12);
    $html .= '<div class="mb-2 vbot-config-action-field">'
      .'<label class="form-label">'.htmlspecialchars($label, ENT_QUOTES, 'UTF-8').'</label>'
      .'<select data-searchable-select data-search-placeholder="Tìm thao tác..." class="form-select border-success vbot-config-action-select" id="'.$selectId.'" name="'.$namePrefix.'[actions_by_state]['.$state.']" aria-label="'.htmlspecialchars($label, ENT_QUOTES, 'UTF-8').'">'
      .vbotActionRegistryRender($Config, $selected, '', false).'</select>'
      .'</div>';
  }
  return $html.'</div>';
}

function vbotLegacyButtonHoldStateActions(string $buttonName): array
{
  $common = [
    'down'=>'volume_min', 'up'=>'volume_max',
  ];
  if (isset($common[$buttonName])) return array_fill_keys(array_keys(vbotActionRegistryStates()), $common[$buttonName]);
  if ($buttonName === 'wakeup') return [
    'playlist'=>'media_stop', 'idle'=>'conversation_toggle', 'media'=>'media_stop',
    'media_paused'=>'media_play', 'tts'=>'stop_tts', 'recording'=>'cancel_wakeup'
  ];
  if ($buttonName === 'mic') return [
    'playlist'=>'media_stop', 'idle'=>'wakeup_reply_toggle', 'media'=>'media_stop',
    'media_paused'=>'media_play', 'tts'=>'stop_tts', 'recording'=>'cancel_wakeup'
  ];
  return array_fill_keys(array_keys(vbotActionRegistryStates()), 'none');
}

function vbotLegacyEncoderHoldStateActions(array $config): array
{
  $legacy = (string)($config['action_gpio_sw'] ?? 'mic');
  $direct = [
    'wakeup'=>'wakeup', 'mic'=>'mic_toggle', 'conversation_mode'=>'conversation_toggle',
    'play_playlist'=>'playlist:default', 'pause_media'=>'media_play_pause',
    'stop_media_player'=>'media_stop', 'restart_vbot'=>'restart_vbot', 'reboot_os'=>'reboot_os'
  ];
  $action = $direct[$legacy] ?? 'none';
  return array_fill_keys(array_keys(vbotActionRegistryStates()), $action);
}

function vbotSaveStateActions($Config, $posted, $fallback='none'): array
{
  $result = [];
  $posted = is_array($posted) ? $posted : [];
  foreach (vbotActionRegistryStates() as $state => $_label) {
    $result[$state] = vbotActionRegistryNormalize($Config, $posted[$state] ?? $fallback);
  }
  return $result;
}

function vbotConfigSetFullPermissions($filePath, $label)
{
  global $ssh_host, $ssh_port, $ssh_user, $ssh_password;

  clearstatcache(true, $filePath);
  $currentPermissions = @fileperms($filePath);
  if ($currentPermissions !== false && (($currentPermissions & 0777) === 0777)) {
    return true;
  }

  if (@chmod($filePath, 0777)) {
    return true;
  }

  if (!function_exists('ssh2_connect') || !function_exists('ssh2_sftp') || !function_exists('ssh2_sftp_chmod')) {
    error_log('[PHP Config ERROR] Không thể đặt quyền 0777 cho ' . $label . ': PHP SSH2/SFTP không khả dụng', 0);
    return false;
  }

  $connection = @ssh2_connect($ssh_host, intval($ssh_port));
  if (!$connection || !@ssh2_auth_password($connection, $ssh_user, $ssh_password)) {
    error_log('[PHP Config ERROR] Không thể kết nối hoặc xác thực SSH để đặt quyền 0777 cho ' . $label, 0);
    return false;
  }

  $sftp = @ssh2_sftp($connection);
  if (!$sftp || !@ssh2_sftp_chmod($sftp, $filePath, 0777)) {
    error_log('[PHP Config ERROR] SSH/SFTP không thể đặt quyền 0777 cho ' . $label . ': ' . $filePath, 0);
    return false;
  }

  return true;
}

function vbotConfigPrepareLockFile(string $lockPath, string $label): bool
{
  global $ssh_host, $ssh_port, $ssh_user, $ssh_password;
  clearstatcache(true, $lockPath);
  if (is_file($lockPath) && is_writable($lockPath)) return true;
  if (!file_exists($lockPath) && is_writable(dirname($lockPath))) return true;

  if (function_exists('ssh2_connect') && function_exists('ssh2_auth_password') && function_exists('ssh2_exec')) {
    $connection = @ssh2_connect($ssh_host, intval($ssh_port));
    if ($connection && @ssh2_auth_password($connection, $ssh_user, $ssh_password)) {
      // `pi` owns the application tree; run chmod as that configured account, never as root.
      $command = 'if [ -e '.escapeshellarg($lockPath).' ]; then chmod 0777 -- '.escapeshellarg($lockPath)
        .'; else touch -- '.escapeshellarg($lockPath).' && chmod 0777 -- '.escapeshellarg($lockPath).'; fi';
      $stream = @ssh2_exec($connection, $command);
      if ($stream !== false) {
        $errorStream = @ssh2_fetch_stream($stream, SSH2_STREAM_STDERR);
        stream_set_blocking($stream, true);
        if (is_resource($errorStream)) stream_set_blocking($errorStream, true);
        $stdout = stream_get_contents($stream);
        $stderr = is_resource($errorStream) ? stream_get_contents($errorStream) : '';
        fclose($stream);
        if (is_resource($errorStream)) fclose($errorStream);
        clearstatcache(true, $lockPath);
        if (is_file($lockPath) && is_writable($lockPath)) return true;
        error_log('[PHP Config ERROR] SSH không đặt được quyền lock 0777 cho '.$label.': '.trim((string)$stderr.' '.(string)$stdout));
      } else {
        error_log('[PHP Config ERROR] Không chạy được chmod SSH cho lock '.$label.': '.$lockPath);
      }
    } else {
      error_log('[PHP Config ERROR] Không kết nối/xác thực SSH để sửa quyền lock '.$label);
    }
  } else {
    error_log('[PHP Config ERROR] PHP SSH2 exec không khả dụng để sửa quyền lock '.$label);
  }
  return false;
}

function vbotConfigWriteFile($filePath, $content, $label)
{
  if (!is_string($content)) {
    error_log('[PHP Config ERROR] Nội dung ghi không hợp lệ cho ' . $label, 0);
    return false;
  }
  if (!vbotAtomicWriteFile($filePath, $content, $label)) {
    $lastError = error_get_last();
    error_log('[PHP Config ERROR] Không thể ghi ' . $label . ': ' . ($lastError['message'] ?? $filePath), 0);
    return false;
  }
  vbotConfigSetFullPermissions($filePath, $label);
  return true;
}

function vbotConfigWriteJson($filePath, array $data, $label)
{
  global $Config_filePath, $VBot_Config_Load_Snapshot, $Config;
  if ($filePath === $Config_filePath && is_array($VBot_Config_Load_Snapshot)) {
    if (!vbotConfigWriteChanges($filePath, $VBot_Config_Load_Snapshot, $data, $saved)) return false;
    $Config = $saved;
    $VBot_Config_Load_Snapshot = $saved;
    if (is_writable(dirname($filePath))) vbotConfigSetFullPermissions($filePath, $label);
    return true;
  }
  $encoded = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  if ($encoded === false) {
    error_log('[PHP Config ERROR] Không thể mã hóa ' . $label . ': ' . json_last_error_msg(), 0);
    return false;
  }
  return vbotConfigWriteFile($filePath, $encoded, $label);
}

function vbotConfigIsValidJsonFile($filePath)
{
  if (!is_file($filePath) || !is_readable($filePath)) {
    return false;
  }
  $content = file_get_contents($filePath);
  if ($content === false || trim($content) === '') {
    return false;
  }
  $decoded = json_decode($content, true);
  return json_last_error() === JSON_ERROR_NONE && is_array($decoded);
}
if (!empty($Configuration_Load_Status['recovered'])) {
  $messages[] = 'Config.json đã được tự động khôi phục từ: '
    . (isset($Configuration_Load_Status['backup_file']) ? $Configuration_Load_Status['backup_file'] : '');
}
if (!empty($Configuration_Load_Status['error'])) {
  $messages[] = $Configuration_Load_Status['error'];
}
// Trang lưu cấu hình luôn ghi lỗi vào file, kể cả khi WebUI tắt hiển thị lỗi.
// display_errors vẫn giữ theo Configuration.php nên không lộ lỗi trên giao diện.
ini_set('log_errors', '1');
ini_set('error_log', $phpErrorLog);
error_reporting(E_ALL);
if ($Config['contact_info']['user_login']['active']) {
  session_start();
  if (
    !isset($_SESSION['user_login']) ||
    (isset($_SESSION['user_login']['login_time']) && (time() - $_SESSION['user_login']['login_time'] > 43200))
  ) {
    session_unset();
    session_destroy();
    header('Location: Login.php');
    exit;
  }
}

$directoryPath_Backup_Config = $Config['backup_upgrade']['config_json']['backup_path'];
$managedConfigBackup = is_file(rtrim($VBot_Offline, '/').'/.vbot-managed-permissions')
  && rtrim($directoryPath_Backup_Config, '/\\') === 'Backup_Upgrade/Backup_Config';
if ($managedConfigBackup) {
  $directoryPath_Backup_Config = rtrim($VBot_Offline, '/').'/Backup_Upgrade/Backup_Config';
}

if ($Config['backup_upgrade']['config_json']['active'] === true) {
  if (!is_dir($directoryPath_Backup_Config)) {
    if (!@mkdir($directoryPath_Backup_Config, $managedConfigBackup ? 0750 : 0777, true) && !is_dir($directoryPath_Backup_Config)) {
      error_log('[PHP Config ERROR] Không thể tạo thư mục backup Config: ' . $directoryPath_Backup_Config, 0);
    } elseif (!$managedConfigBackup && !vbotConfigSetFullPermissions($directoryPath_Backup_Config, 'thư mục backup Config')) {
      //Lỗi chi tiết đã được ghi vào Vbot_error.log.
    }
  }
}

$read_stt_token_google_cloud = null;

// Keep partial snapshots separate from the full Config.json restore list.
$componentLabels = ['television'=>'Smart TV','rp2040'=>'VBot One Hub','speaker_rooms'=>'Phòng loa',
  'speaker_groups'=>'Nhóm loa','listening'=>'Nghe khi phát nhạc','voice_routines'=>'Kịch bản giọng nói'];
$componentDir = rtrim($directoryPath_Backup_Config, '/\\').'/components';
function vbotComponentSnapshot($dir,$section,$value) {
  if (!is_array($value) || is_link($dir) || (!is_dir($dir) && !@mkdir($dir,0700))) return false;
  $json = json_encode([$section=>$value], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
  if ($json===false || strlen($json)>2097152) return false;
  $path = $dir.'/'.$section.'_'.date('Ymd_His').'_'.bin2hex(random_bytes(12)).'.json';
  $fh = @fopen($path,'xb');
  if (!$fh) return false;
  $ok = @chmod($path,0600) && fwrite($fh,$json)===strlen($json);
  fclose($fh);
  if (!$ok) @unlink($path);
  return $ok;
}
if (isset($_POST['component_action'])) {
  $section = (string)($_POST['component_key']??'');
  $base = vbotConfigReadObject($Config_filePath,$rawConfig);
  if (!isset($componentLabels[$section]) || !is_array($base[$section]??null) || is_link($componentDir)) {
    $messages[] = 'Thành phần chưa có cấu hình hợp lệ.';
  } elseif ($_POST['component_action']==='save') {
    $messages[]=vbotComponentSnapshot($componentDir,$section,$base[$section])
      ? 'Đã sao lưu riêng thành phần đã chọn.' : 'Không thể tạo bản sao thành phần.';
  } elseif ($_POST['component_action']==='restore') {
    $file=(string)($_POST['component_file']??'');
    $path=$componentDir.'/'.$file;
    $part=null;
    if (preg_match('/^'.$section.'_[0-9]{8}_[0-9]{6}_[a-f0-9]{24}\.json$/D',$file)
        && !is_link($path) && is_file($path) && filesize($path)<=2097152) {
      $part=json_decode((string)@file_get_contents($path),true);
    }
    $next=$base;
    if (is_array($part[$section]??null)) $next[$section]=$part[$section];
    if (!is_array($part[$section]??null) || array_keys($part)!==[$section]) {
      $messages[]='Bản sao không khớp thành phần đã chọn.';
    } elseif (!vbotRejectRestoreGpioConflicts($next,'bản sao thành phần')
        && vbotComponentSnapshot($componentDir,$section,$base[$section])
        && vbotConfigWriteChanges($Config_filePath,$base,$next,$savedComponent,function($current) use ($base){return $current===$base;})) {
      $Config=$VBot_Config_Load_Snapshot=$savedComponent;
      $messages[]='Đã sao lưu trạng thái trước và khôi phục thành phần. Khởi động lại VBot để áp dụng.';
    } else {
      $messages[]='Chưa khôi phục được thành phần. Kiểm tra cấu hình và quyền, rồi tải lại trang.';
    }
  }
}
//Khôi phục dữ liệu File Config.json
if (isset($_POST['start_recovery_config_json'])) {
  $data_recovery_type = $_POST['start_recovery_config_json'];
  if ($data_recovery_type === "khoi_phuc_tu_tep_he_thong") {
    $selectedBackup = basename($_POST['backup_config_json_files'] ?? '');
    $start_recovery_config_json = rtrim($directoryPath_Backup_Config, '/\\') . '/' . $selectedBackup;
    if ($selectedBackup !== '') {
      if (vbotConfigIsValidJsonFile($start_recovery_config_json)) {
        $recoveryContent = @file_get_contents($start_recovery_config_json);
        $recoveryConfig = is_string($recoveryContent) ? json_decode($recoveryContent, true) : null;
        if (!is_array($recoveryConfig)) {
          $messages[] = "Lỗi: Nội dung tệp sao lưu Config.json không hợp lệ";
        } elseif (vbotRejectRestoreGpioConflicts($recoveryConfig, 'bản sao lưu hệ thống')) {
          $messages[] = "Không thể khôi phục Config.json do cấu hình GPIO bị xung đột; xem thông báo chi tiết.";
        } elseif (vbotAtomicWriteFile($Config_filePath, $recoveryContent, 'Config.json khôi phục')) {
          vbotConfigSetFullPermissions($Config_filePath, 'Config.json sau khi khôi phục');
          $messages[] = "Đã khôi phục dữ liệu Config.json từ tệp sao lưu trên hệ thống thành công";
        } else {
          $messages[] = "Lỗi xảy ra khi sao chép tệp khôi phục Config.json";
          error_log('[PHP Config ERROR] Không thể khôi phục từ: ' . $start_recovery_config_json, 0);
        }
      } else {
        $messages[] = "Lỗi: Tệp " . htmlspecialchars($selectedBackup) . " không tồn tại hoặc không phải JSON hợp lệ";
      }
    } else {
      $messages[] = "Không có tệp sao lưu Config nào được chọn để khôi phục!";
    }
  } else if ($data_recovery_type === "khoi_phuc_tu_tep_tai_len") {
    $uploadOk = 1;
    if (isset($_FILES["fileToUpload_configjson_restore"]) && $_FILES["fileToUpload_configjson_restore"]["error"] !== UPLOAD_ERR_NO_FILE) {
      $targetFile = $VBot_Offline .
        'Config.json';
      $fileName = basename($_FILES["fileToUpload_configjson_restore"]["name"]);
      if ($_FILES["fileToUpload_configjson_restore"]["error"] !== UPLOAD_ERR_OK) {
        $messages[] = "- Tệp tải lên gặp lỗi, mã lỗi: " . intval($_FILES["fileToUpload_configjson_restore"]["error"]);
        $uploadOk = 0;
      } elseif (
        !is_uploaded_file($_FILES["fileToUpload_configjson_restore"]["tmp_name"])
        || (int)($_FILES["fileToUpload_configjson_restore"]["size"] ?? 0) <= 0
        || (int)($_FILES["fileToUpload_configjson_restore"]["size"] ?? 0) > 10485760
      ) {
        $messages[] = "- Tệp Config tải lên không hợp lệ hoặc vượt quá 10 MB";
        $uploadOk = 0;
      } elseif (!preg_match('/\.json$/i', $fileName) || !preg_match('/^Config/i', $fileName)) {
        $messages[] = "- Chỉ chấp nhận tệp .json, dành cho Config.json";
        $uploadOk = 0;
      } elseif (!vbotConfigIsValidJsonFile($_FILES["fileToUpload_configjson_restore"]["tmp_name"])) {
        $messages[] = "- Nội dung tệp Config.json không hợp lệ";
        $uploadOk = 0;
      }
      if ($uploadOk === 1) {
        $uploadedConfigContent = @file_get_contents($_FILES["fileToUpload_configjson_restore"]["tmp_name"]);
        $uploadedConfig = is_string($uploadedConfigContent) ? json_decode($uploadedConfigContent, true) : null;
        if (!is_array($uploadedConfig)) {
          $messages[] = "- Nội dung tệp Config.json không hợp lệ";
          $uploadOk = 0;
        } elseif (vbotRejectRestoreGpioConflicts($uploadedConfig, 'tệp tải lên')) {
          $messages[] = "- Không thể khôi phục Config.json do cấu hình GPIO bị xung đột; xem thông báo chi tiết";
          $uploadOk = 0;
        }
      }
      if ($uploadOk == 0) {
        $messages[] = "- Tệp sao lưu không được tải lên";
      } else {
        if (move_uploaded_file($_FILES["fileToUpload_configjson_restore"]["tmp_name"], $targetFile)) {
          vbotConfigSetFullPermissions($targetFile, 'Config.json tải lên khôi phục');
          $messages[] = "- Tệp " . htmlspecialchars($fileName) . " đã được tải lên và khôi phục thành công";
        } else {
          $messages[] = "- Có lỗi xảy ra khi tải lên tệp sao lưu của bạn";
        }
      }
    } else {
      $messages[] = "- Không có tệp sao lưu nào được tải lên";
    }
  }
}

#Lưu lại các giá trị Config.json
function vbotConfigGpioConflicts(array $post, array $config): array {

  $buttonActive = array_key_exists('button_active', $post)
    ? isset($post['button_active'])
    : !empty($config['smart_config']['button_active']['active']);
  $buttonType = (string)($post['button_type'] ?? ($config['smart_config']['button_active']['button_type'] ?? 'touch_low'));
  $usedPins = [];
  if ($buttonActive && $buttonType === 'respeaker_2_mic_pi_hat_v1_0') {
    $usedPins[] = ['gpio'=>17, 'label'=>'Nút ReSpeaker 2-Mics Pi HAT v1.0'];
  } elseif ($buttonActive && $buttonType === 'encoder_rotary') {
    $encoder = $config['smart_config']['button_active']['encoder_rotary'] ?? [];
    foreach ([
      'encoder_rotary_gpio_clk'=>['gpio_clk','Encoder CLK/S1'],
      'encoder_rotary_gpio_dt'=>['gpio_dt','Encoder DT/S2'],
      'encoder_rotary_gpio_ws'=>['gpio_sw','Encoder SW/KEY'],
    ] as $postKey=>[$configKey,$label]) {
      $value = filter_var($post[$postKey] ?? ($encoder[$configKey] ?? null), FILTER_VALIDATE_INT);
      if ($value !== false && $value !== null) $usedPins[] = ['gpio'=>(int)$value,'label'=>$label];
    }
  } elseif ($buttonActive && $buttonType !== 'rp2040') {
    $buttons = is_array($post['button'] ?? null) ? $post['button'] : ($config['smart_config']['button'] ?? []);
    foreach ($buttons as $name=>$button) {
      if (!is_array($button) || empty($button['active'])) continue;
      $value = filter_var($button['gpio'] ?? null, FILTER_VALIDATE_INT);
      if ($value !== false && $value !== null) {
        $usedPins[] = ['gpio'=>(int)$value,'label'=>'Nút nhấn "'.(string)$name.'"'];
      }
    }
  }

  $conflicts = [];
  $ledConfig = $config['smart_config']['led'] ?? [];
  $ledActive = array_key_exists('led_active_on_off', $post)
    ? isset($post['led_active_on_off'])
    : !empty($ledConfig['active']);
  $ledType = (string)($post['led_type_select'] ?? ($ledConfig['led_type'] ?? ''));
  if ($buttonActive && $buttonType === 'encoder_rotary' && $ledActive
      && in_array($ledType, ['apa102', 'ReSpeaker_2_Mics_Pi_HAT_v1.0'], true)) {
    foreach ($usedPins as $pin) {
      $spiPins = [10=>'SPI0 MOSI', 11=>'SPI0 SCLK'];
      if (isset($spiPins[(int)$pin['gpio']])) {
        $spiName = $spiPins[(int)$pin['gpio']];
        $conflicts[] = $pin['label'].' GPIO'.$pin['gpio'].' xung đột với LED APA102 ('.$spiName.'). Hãy đổi GPIO Encoder hoặc tắt/đổi kiểu LED.';
      }
    }
  }

  $byPin = [];
  foreach ($usedPins as $pin) $byPin[$pin['gpio']][] = $pin['label'];
  foreach ($byPin as $gpio=>$labels) {
    if (count($labels) > 1) $conflicts[] = 'GPIO'.$gpio.' bị dùng đồng thời bởi '.implode(' và ', $labels).'.';
  }

  if (($post['ir_source'] ?? (!empty($config['rp2040']['ir']) ? 'rp2040' : 'gpio')) === 'rp2040') {
    return array_values(array_unique($conflicts));
  }
  $irConfig = $config['internal_ir'] ?? [];
  foreach ([
    ['field'=>'internal_ir_tx_active','gpio_field'=>'internal_ir_tx_gpio','config_key'=>'tx_gpio','label'=>'IR phát (TX)'],
    ['field'=>'internal_ir_rx_active','gpio_field'=>'internal_ir_rx_gpio','config_key'=>'rx_gpio','label'=>'IR thu (RX)'],
  ] as $ir) {
    if (!isset($post[$ir['field']])) continue;
    $gpio = filter_var($post[$ir['gpio_field']] ?? ($irConfig[$ir['config_key']] ?? null), FILTER_VALIDATE_INT);
    if ($gpio === false || $gpio === null) continue;
    $gpio = (int)$gpio;
    foreach ($usedPins as $pin) {
      if ($gpio === $pin['gpio']) {
        // ReSpeaker GPIO17 intentionally owns the pin; Lib.py suppresses IR TX
        // at runtime while preserving the requested TX setting in Config.json.
        if ($ir['label'] === 'IR phát (TX)'
            && $buttonType === 'respeaker_2_mic_pi_hat_v1_0'
            && $gpio === 17
            && $pin['label'] === 'Nút ReSpeaker 2-Mics Pi HAT v1.0') {
          continue;
        }
        $conflicts[] = $ir['label'].' và '.$pin['label'].' cùng sử dụng GPIO'.$gpio.'.';
      }
    }
    if ($gpio === 10) $conflicts[] = $ir['label'].' đang dùng GPIO10, chân này dành cho LED.';
    if ($gpio === 16) $conflicts[] = $ir['label'].' đang dùng GPIO16, chân này được dành cho amplifier theo cấu hình phần cứng VBot.';
  }

  $txGpio = filter_var($post['internal_ir_tx_gpio'] ?? ($irConfig['tx_gpio'] ?? 17), FILTER_VALIDATE_INT);
  $rxGpio = filter_var($post['internal_ir_rx_gpio'] ?? ($irConfig['rx_gpio'] ?? 4), FILTER_VALIDATE_INT);
  $txActive = array_key_exists('internal_ir_tx_active', $post)
    ? isset($post['internal_ir_tx_active'])
    : !empty($irConfig['tx_active'] ?? $irConfig['active'] ?? false);
  $rxActive = array_key_exists('internal_ir_rx_active', $post)
    ? isset($post['internal_ir_rx_active'])
    : !empty($irConfig['rx_active'] ?? $irConfig['active'] ?? false);
  if ($txActive && $rxActive && $txGpio !== false && $rxGpio !== false && (int)$txGpio === (int)$rxGpio) {
    $conflicts[] = 'IR phát (TX) và IR thu (RX) cùng được bật trên GPIO'.(int)$txGpio.'.';
  }

  return array_values(array_unique($conflicts));
}

function vbotConfigGpioConflictsFromConfig(array $candidate): array {
  $smart = $candidate['smart_config'] ?? [];
  $buttonActive = $smart['button_active'] ?? [];
  $ir = $candidate['internal_ir'] ?? [];
  $post = ['all_config_save' => '1'];
  if (!empty($buttonActive['active'])) $post['button_active'] = '1';
  if (isset($buttonActive['button_type'])) $post['button_type'] = $buttonActive['button_type'];
  if (isset($smart['button']) && is_array($smart['button'])) $post['button'] = $smart['button'];
  $encoder = $buttonActive['encoder_rotary'] ?? [];
  foreach (['gpio_clk'=>'encoder_rotary_gpio_clk','gpio_dt'=>'encoder_rotary_gpio_dt','gpio_sw'=>'encoder_rotary_gpio_ws'] as $key=>$field) {
    if (isset($encoder[$key])) $post[$field] = $encoder[$key];
  }
  foreach (['tx'=>'tx_gpio','rx'=>'rx_gpio'] as $direction=>$key) {
    if (array_key_exists($direction.'_active', $ir)
        ? !empty($ir[$direction.'_active'])
        : !empty($ir['active'])) {
      $post['internal_ir_'.$direction.'_active'] = '1';
    }
    if (isset($ir[$key])) $post['internal_ir_'.$direction.'_gpio'] = $ir[$key];
  }
  return vbotConfigGpioConflicts($post, $candidate);
}

function vbotRejectRestoreGpioConflicts(array $candidate, string $source): bool {
  $conflicts = vbotConfigGpioConflictsFromConfig($candidate);
  if ($conflicts === []) return false;
  error_log('[PHP Config GPIO CONFLICT] Từ chối khôi phục Config.json từ '.$source.'. Chi tiết: '.implode(' | ', $conflicts), 0);
  $GLOBALS['gpioConflictMessage'] = "Không thể khôi phục Config.json vì phát hiện xung đột GPIO:\n- ".implode("\n- ", $conflicts);
  return true;
}

$configGpioConflicts = vbotConfigGpioConflicts($_POST, $Config);
if ($configGpioConflicts !== []) {
  $gpioConflictDetails = implode("\n- ", $configGpioConflicts);
  error_log('[PHP Config GPIO CONFLICT] Từ chối toàn bộ lần lưu Config.json; không ghi cấu hình hoặc tạo backup. Chi tiết: '.implode(' | ', $configGpioConflicts), 0);
  $gpioConflictMessage = "Không lưu được cấu hình vì phát hiện xung đột GPIO:\n- ".$gpioConflictDetails."\n\nHãy đổi GPIO hoặc tắt một chức năng đang dùng chung chân, rồi lưu lại.";
}

if (isset($_POST['all_config_save']) && $configGpioConflicts === []) {
  if (isset($_POST['wol_settings_present'])) {
    $Config['wake_on_lan']['active']=isset($_POST['wol_active']);
  }
  $lanConfigError='';
  $lanButtonRemapMessages=[];
  if (vbotLANCallsSettingsSubmitted($_POST)) {
    try {
      $postedButtonType = (string)($_POST['button_type'] ?? ($Config['smart_config']['button_active']['button_type'] ?? 'touch_low'));
      if ($postedButtonType==='respeaker_2_mic_pi_hat_v1_0') {
        $lanAvailableButtons=['respeaker'=>['active'=>isset($_POST['button_active']),'gpio'=>17]];
      } elseif ($postedButtonType==='encoder_rotary') {
        $lanAvailableButtons=['encoder'=>['active'=>isset($_POST['button_active']),'gpio'=>$Config['smart_config']['button_active']['encoder_rotary']['gpio_sw']??null]];
      } else {
        $lanAvailableButtons=$Config['smart_config']['button']??[];
        foreach ($lanAvailableButtons as $name=>&$button) {
          $button['active']=isset($_POST['button_active']) && (isset($_POST['button'])
            ? !empty($_POST['button'][$name]['active']) : !empty($button['active']));
        }
        unset($button);
      }
      // Prefer the physical "wakeup" button for LAN roles when available;
      // otherwise use the first active button supported by the selected type.
      $firstActiveLanButton=null;
      if (!empty($lanAvailableButtons['wakeup']['active'])) $firstActiveLanButton='wakeup';
      foreach ($lanAvailableButtons as $name=>$button) {
        if ($firstActiveLanButton===null && !empty($button['active'])) $firstActiveLanButton=(string)$name;
      }
      foreach ([
        ['lan_accept_controls_present','lan_accept_button_active','lan_accept_button','Nhận cuộc gọi'],
        ['lan_end_button_present','lan_end_button_active','lan_end_button','Kết thúc cuộc gọi'],
        ['lan_ptt_present','lan_ptt_button_active','lan_ptt_button','Nhấn giữ để nói'],
      ] as [$marker,$activeField,$buttonField,$roleLabel]) {
        if (!isset($_POST[$marker]) || !isset($_POST[$activeField])) continue;
        $selected=(string)($_POST[$buttonField]??'');
        if ((!isset($lanAvailableButtons[$selected]) || empty($lanAvailableButtons[$selected]['active'])) && $firstActiveLanButton!==null) {
          $_POST[$buttonField]=$firstActiveLanButton;
          $buttonLabel=$firstActiveLanButton==='respeaker'?'ReSpeaker — GPIO 17':($firstActiveLanButton==='encoder'?'Encoder':$firstActiveLanButton.' — GPIO '.($lanAvailableButtons[$firstActiveLanButton]['gpio']??'?'));
          $oldLabel=$selected!==''?$selected:'chưa chọn';
          $lanButtonRemapMessages[]='Đã tự động ánh xạ '.$roleLabel.' từ nút "'.$oldLabel.'" sang "'.$buttonLabel.'"'.($firstActiveLanButton==='wakeup'?' (ưu tiên nút wakeup khả dụng).':'.');
        }
      }
      $Config['lan_calls']=vbotLANCallsSettings($_POST,$Config['lan_calls']??[],
        $lanAvailableButtons,$Config['contact_info']['full_name']??'Loa VBot');
    } catch (InvalidArgumentException $error) {
      $lanConfigError=$error->getMessage();
      $configErrorFocus=['field'=>$error instanceof VBotLANFieldError?$error->field:'lanCallConfiguration','message'=>$lanConfigError];
      $messages[]='Chưa lưu cấu hình: '.$lanConfigError;
    }
  }
  #error_log('[PHP Config] Bắt đầu xử lý yêu cầu lưu Config.json', 0);
  if ($Config['backup_upgrade']['config_json']['active'] === true) {
    $dateTime = new DateTime();
    $newFileName = 'Config_' . $dateTime->format('dmY_His') . '_' . bin2hex(random_bytes(6)) . '.json';
    $destinationFile_Backup_Config = $directoryPath_Backup_Config . '/' . $newFileName;
    if (is_dir($directoryPath_Backup_Config) && copy($Config_filePath, $destinationFile_Backup_Config)) {
      if ($managedConfigBackup) {
        chmod($destinationFile_Backup_Config, 0640);
      } else {
        vbotConfigSetFullPermissions($destinationFile_Backup_Config, 'bản backup Config');
      }
      $files_ConfigJso_BUP = (glob($directoryPath_Backup_Config . '/*.json') ?: []);
      $backupLimit = max(1, intval($Config['backup_upgrade']['config_json']['limit_backup_files']));
      
      // Sắp xếp file theo thời gian chỉnh sửa (cũ nhất đầu tiên)
      usort($files_ConfigJso_BUP, function ($a, $b) {
        return filemtime($a) - filemtime($b);
      });
      
      // Xóa các file thừa để giữ chính xác số lượng limit
      $filesToDelete = count($files_ConfigJso_BUP) - $backupLimit;
      if ($filesToDelete > 0) {
        foreach (array_slice($files_ConfigJso_BUP, 0, $filesToDelete) as $oldestFile_configBaup) {
          if (unlink($oldestFile_configBaup)) {
            // Thành công
          } else {
            error_log('[PHP Config ERROR] Không thể xóa bản backup cũ: ' . $oldestFile_configBaup, 0);
          }
        }
      }
    } else {
      $backupError = error_get_last();
      error_log('[PHP Config ERROR] Không thể tạo bản backup Config trước khi lưu: ' . $destinationFile_Backup_Config
        . ' | thư mục tồn tại=' . (is_dir($directoryPath_Backup_Config) ? 'có' : 'không')
        . ' | chi tiết=' . ($backupError['message'] ?? 'copy() thất bại hoặc Config.json không đọc được'), 0);
    }
  }

  #CẬP NHẬT CÁC GIÁ TRỊ TRONG mic
  vbotMigrateHubAudio($Config);
  vbotSaveAudioDevices($Config, $_POST);
  $Config['smart_config']['mic']['id'] = intval($_POST['mic_id']);
  $Config['smart_config']['mic']['scan_on_boot'] = isset($_POST['mic_scan_on_boot']) ? true : false;
  $allowedDualMicModes = ['auto_beamforming', 'fixed_front', 'best_snr_switch', 'left_only', 'right_only'];
  $dualMicMode = strtolower(trim((string)($_POST['dual_mic_mode'] ?? 'auto_beamforming')));
  if (!in_array($dualMicMode, $allowedDualMicModes, true)) {
    $dualMicMode = 'auto_beamforming';
  }
  $dualMicDist = floatval($_POST['dual_mic_distance_mm'] ?? 58);
  if (!is_finite($dualMicDist)) {
    $dualMicDist = 58;
  }
  $dualMicDist = max(20, min(200, round($dualMicDist, 1)));
  $allowedDualMicPf = ['off', 'low', 'medium', 'high'];
  $dualMicPf = strtolower(trim((string)($_POST['dual_mic_post_filter'] ?? 'low')));
  if (!in_array($dualMicPf, $allowedDualMicPf, true)) {
    $dualMicPf = 'low';
  }
  $dualMicAecMode = strtolower(trim((string)($_POST['dual_mic_aec_mode'] ?? 'dual')));
  if (!in_array($dualMicAecMode, ['dual', 'eco'], true)) {
    $dualMicAecMode = 'dual';
  }
  $Config['smart_config']['mic']['dual_mic'] = [
    'active' => isset($_POST['dual_mic_active']),
    'mode' => $dualMicMode,
    'mic_distance_mm' => $dualMicDist,
    'swap_lr' => isset($_POST['dual_mic_swap_lr']),
    'auto_gain_balance' => isset($_POST['dual_mic_auto_gain']),
    'post_filter_strength' => $dualMicPf,
    'aec_dual_mode' => $dualMicAecMode,
  ];

  #Bluetooth adapter dùng cho bluetooth_agent.py
  $bluetoothAdapter = strtolower(trim($_POST['bluetooth_adapter'] ?? 'hci0'));
  if (!preg_match('/^hci\d+$/', $bluetoothAdapter)) {
    $messages[] = 'Bluetooth adapter không hợp lệ, đã sử dụng mặc định hci0.';
    error_log('[PHP Config WARNING] Bluetooth adapter không hợp lệ: ' . $bluetoothAdapter . '; dùng hci0', 0);
    $bluetoothAdapter = 'hci0';
  }
  $Config['bluetooth']['adapter'] = $bluetoothAdapter;
  $Config['bluetooth']['a2dp_sink_active'] = isset($_POST['bluetooth_a2dp_sink_active']);
  $Config['bluetooth']['a2dp_source_active'] = isset($_POST['bluetooth_a2dp_source_active']);
  $Config['bluetooth']['sync_agent_runtime_on_boot'] = isset($_POST['bluetooth_sync_agent_runtime_on_boot']);
  $btVoiceThreshold = $_POST['bluetooth_voice_command_threshold'] ?? ($Config['bluetooth']['voice_command_threshold'] ?? 0.95);
  $Config['bluetooth']['voice_command_threshold'] = is_numeric($btVoiceThreshold)
    ? round(max(0.50, min(1.00, floatval($btVoiceThreshold))), 2)
    : 0.95;

  #CẬP NHẬT CÁC GIÁ TRỊ TRONG API
  $Config['api']['active'] = isset($_POST['api_active']) ? true : false;
  $Config['api']['port'] = intval($_POST['api_port']);
  $Config['api']['show_log']['max_log'] = intval($_POST['max_logs_api']);
  $Config['api']['show_log']['active'] = isset($_POST['api_log_active']) ? true : false;
  $apiLogLevel = strtoupper(trim($_POST['api_log_active_log_lever'] ?? 'INFO'));
  $Config['api']['show_log']['log_lever'] = in_array($apiLogLevel, ['DEBUG', 'INFO', 'WARNING', 'ERROR', 'CRITICAL'], true)
    ? $apiLogLevel
    : 'INFO';
  $Config['api']['auth']['active'] = isset($_POST['api_auth_active']);
  $Config['api']['auth']['api_key'] = $_POST['api_auth_key'];

  #Cấu hình VBot HomeKit Bridge
  $homekitCurrent = isset($Config['homekit']) && is_array($Config['homekit']) ? $Config['homekit'] : [];
  $Config['homekit']['active'] = isset($_POST['homekit_active']);
  $homekitAccessoryType = strtolower(trim((string)($_POST['homekit_accessory_type'] ?? 'hybrid')));
  $Config['homekit']['accessory_type'] = in_array($homekitAccessoryType, ['speaker', 'television', 'switches', 'hybrid'], true)
    ? $homekitAccessoryType : 'hybrid';
  $Config['homekit']['manufacturer'] = trim((string)($_POST['homekit_manufacturer'] ?? 'VBot')) ?: 'VBot';
  $Config['homekit']['model'] = trim((string)($_POST['homekit_model'] ?? 'VBot Smart Speaker')) ?: 'VBot Smart Speaker';
  $Config['homekit']['serial_number'] = trim((string)($_POST['homekit_serial_number'] ?? 'VBot-Assistant')) ?: 'VBot-Assistant';
  $homekitPincode = trim((string)($_POST['homekit_pincode'] ?? '031-45-154'));
  #Cho phép nhập 031-45-154, 03145154 hoặc 0314-5154; luôn lưu theo chuẩn HAP XXX-XX-XXX.
  $homekitPincodeDigits = preg_replace('/[^0-9]/', '', $homekitPincode);
  if (preg_match('/^\d{8}$/', $homekitPincodeDigits)) {
    $Config['homekit']['pincode'] = substr($homekitPincodeDigits, 0, 3) . '-'
      . substr($homekitPincodeDigits, 3, 2) . '-'
      . substr($homekitPincodeDigits, 5, 3);
  } else {
    $Config['homekit']['pincode'] = $homekitCurrent['pincode'] ?? '031-45-154';
  }
  $homekitUsername = strtoupper(trim((string)($_POST['homekit_username'] ?? 'auto')));
  $Config['homekit']['username'] = ($homekitUsername === 'AUTO' || preg_match('/^([0-9A-F]{2}:){5}[0-9A-F]{2}$/', $homekitUsername))
    ? ($homekitUsername === 'AUTO' ? 'auto' : $homekitUsername)
    : ($homekitCurrent['username'] ?? 'auto');
  $Config['homekit']['port'] = max(1, min(65535, intval($_POST['homekit_port'] ?? 51826)));
  $Config['homekit']['request_timeout_ms'] = max(500, min(60000, intval($_POST['homekit_request_timeout_ms'] ?? 4000)));
  $Config['homekit']['sse_reconnect_ms'] = max(500, min(60000, intval($_POST['homekit_sse_reconnect_ms'] ?? 3000)));
  $homekitRemoteDefaults = [
    'arrow_up' => 'volume_up', 'arrow_down' => 'volume_down',
    'arrow_left' => 'media_previous', 'arrow_right' => 'media_next',
    'select' => 'wakeup', 'back' => 'cancel_wakeup', 'exit' => 'media_stop',
    'play_pause' => 'media_play_pause', 'information' => 'speak_volume',
    'rewind' => 'media_previous', 'fast_forward' => 'media_next',
    'next_track' => 'media_next', 'previous_track' => 'media_previous',
    'volume_up' => 'volume_up', 'volume_down' => 'volume_down',
    'mute' => 'mute', 'power' => 'media_stop'
  ];
  foreach ($homekitRemoteDefaults as $homekitRemoteKey => $homekitRemoteDefault) {
    $homekitCurrentRemote = $homekitCurrent['remote_buttons'][$homekitRemoteKey] ?? $homekitRemoteDefault;
    if (!is_array($homekitCurrentRemote)) {
      $homekitCurrentRemote = ['action' => (string)$homekitCurrentRemote, 'actions_by_state' => []];
    }
    $homekitFallbackAction = vbotActionRegistryNormalize(
      $Config,
      $homekitCurrentRemote['action'] ?? $homekitRemoteDefault
    );
    $homekitPostedRemote = $_POST['homekit_remote_' . $homekitRemoteKey] ?? [];
    $homekitPostedRemote = is_array($homekitPostedRemote) ? $homekitPostedRemote : [];
    $Config['homekit']['remote_buttons'][$homekitRemoteKey] = [
      'action' => $homekitFallbackAction,
      'actions_by_state' => vbotSaveStateActions(
        $Config,
        $homekitPostedRemote['actions_by_state'] ?? [],
        $homekitFallbackAction
      )
    ];
  }
  // iOS co the gui cung mot vung trai/phai bang ma ARROW hoac TRACK tuy
  // phien ban/ngu canh. Luu hai ma cung mot cau hinh de khong thuc thi nham.
  $Config['homekit']['remote_buttons']['previous_track'] = $Config['homekit']['remote_buttons']['arrow_left'];
  $Config['homekit']['remote_buttons']['rewind'] = $Config['homekit']['remote_buttons']['arrow_left'];
  $Config['homekit']['remote_buttons']['next_track'] = $Config['homekit']['remote_buttons']['arrow_right'];
  $Config['homekit']['remote_buttons']['fast_forward'] = $Config['homekit']['remote_buttons']['arrow_right'];

  #Cập nhật giá trị đường dẫn path web ui
  $Config['web_interface']['path'] = isset($_POST['webui_path']) ? $_POST['webui_path'] : $directory_path;
  $Config['web_interface']['errors_display'] = isset($_POST['webui_errors_display']) ? true : false;
  $Config['web_interface']['external']['active'] = isset($_POST['webui_external']) ? true : false;
  $Config['web_interface']['file_access_security'] = isset($_POST['webui_file_access_security']) ? true : false;

  #CẬP NHẬT CÁC GIÁ TRỊ TRONG home_assistant
  $hassKnownDomains = ['switch','light','fan','media_player','climate','automation','cover','script','button','scene','input_boolean','humidifier'];
  $hassExtraDomains = preg_split('/[\s,;]+/', trim((string)($_POST['hass_extra_domains'] ?? '')), -1, PREG_SPLIT_NO_EMPTY);
  $hassInvalidDomains = array_filter($hassExtraDomains, function($domain) {return !preg_match('/^[a-z][a-z0-9_]*$/D', $domain);});
  if ($hassInvalidDomains) {$hassExtraDomains = []; $messages[] = 'Loại thực thể bổ sung không hợp lệ; chỉ dùng chữ thường, số và dấu gạch dưới.';}
  $hassPreviousDomains = $Config['home_assistant']['entity_types'] ?? [];
  $hassPostedEnabled = is_array($_POST['hass_domain_enabled'] ?? null) ? $_POST['hass_domain_enabled'] : [];
  $hassPostedOnOff = is_array($_POST['hass_domain_on_off'] ?? null) ? $_POST['hass_domain_on_off'] : [];
  $Config['home_assistant']['entity_types'] = [];
  $Config['home_assistant']['on_off_entity_types'] = [];
  foreach (array_unique(array_merge($hassKnownDomains, $hassExtraDomains)) as $domain) {
    $isNewDomain = !array_key_exists($domain, $hassPreviousDomains) && (!in_array($domain, $hassKnownDomains, true) || in_array($domain, $hassExtraDomains, true));
    $enabled = isset($hassPostedEnabled[$domain]) || $isNewDomain;
    $Config['home_assistant']['entity_types'][$domain] = $enabled;
    if ($enabled && !in_array($domain, ['cover','script','button','scene'], true) && (isset($hassPostedOnOff[$domain]) || $isNewDomain)) $Config['home_assistant']['on_off_entity_types'][] = $domain;
  }
  $Config['home_assistant']['search_sources']['friendly_name'] = isset($_POST['hass_search_name']);
  $Config['home_assistant']['search_sources']['entity_id'] = isset($_POST['hass_search_entity_id']);
  $Config['home_assistant']['search_sources']['aliases'] = isset($_POST['hass_search_aliases']);
  if (!$Config['home_assistant']['search_sources']['friendly_name'] && !$Config['home_assistant']['search_sources']['entity_id'] && !$Config['home_assistant']['search_sources']['aliases']) {
    $Config['home_assistant']['search_sources']['friendly_name'] = true;
    $messages[] = '- Cần chọn ít nhất một nguồn tên thiết bị; đã bật friendly_name.';
  }
  $allowedHassIds = preg_split('/[\s,;]+/', trim((string)($_POST['hass_allowed_entity_ids'] ?? '')), -1, PREG_SPLIT_NO_EMPTY);
  $invalidHassIds = array_filter($allowedHassIds, fn($id)=>!preg_match('/^[a-z_][a-z0-9_]*\.[a-z0-9_]+$/D', $id));
  $Config['home_assistant']['allowed_entities']['active'] = isset($_POST['hass_allowed_entities_active']);
  $Config['home_assistant']['allowed_entities']['entity_ids'] = $invalidHassIds ? [] : array_values(array_unique($allowedHassIds));
  if ($invalidHassIds) $messages[] = '- Danh sách entity_id không hợp lệ; đã để danh sách cho phép trống. Khi bật giới hạn, mọi đích sẽ bị chặn.';
  $Config['home_assistant']['search_sources']['area'] = isset($_POST['hass_search_area']);
  $blockedHassText = $_POST['hass_blocked_entity_ids'] ?? '';
  $blockedHassIds = is_string($blockedHassText) ? preg_split('/[\s,;]+/', trim($blockedHassText), -1, PREG_SPLIT_NO_EMPTY) : [];
  $invalidBlockedHassIds = !is_string($blockedHassText) || array_filter($blockedHassIds, fn($id)=>!preg_match('/^[a-z_][a-z0-9_]*\.[a-z0-9_]+$/D', $id));
  if ($invalidBlockedHassIds) {
    $messages[] = '- Danh sách entity_id bị chặn không hợp lệ; giữ nguyên danh sách và trạng thái chặn đã lưu trước đó.';
  } else {
    $Config['home_assistant']['blocked_entities']['active'] = isset($_POST['hass_blocked_entities_active']);
    $Config['home_assistant']['blocked_entities']['entity_ids'] = array_values(array_unique($blockedHassIds));
  }
  $Config['home_assistant']['area_control']['allow_multiple'] = isset($_POST['hass_area_allow_multiple']);
  $Config['home_assistant']['verify_after_control'] = isset($_POST['hass_verify_after_control']);
  $Config['home_assistant']['check_state_before_control'] = isset($_POST['hass_check_state_before_control']);
  $Config['home_assistant']['minimum_threshold'] = floatval($_POST['hass_minimum_threshold']);
  $Config['home_assistant']['lowest_to_display_logs'] = floatval($_POST['hass_lowest_to_display_logs']);
  $Config['home_assistant']['time_out'] = intval($_POST['hass_time_out']);
  $Config['home_assistant']['internal_url'] = $_POST['hass_internal_url'];
  $Config['home_assistant']['external_url'] = $_POST['hass_external_url'];
  $Config['home_assistant']['long_token'] = $_POST['hass_long_token'];
  $Config['home_assistant']['active'] = isset($_POST['hass_active']) ? true : false;
  $source = $_POST['hass_processing_source'] ?? ($Config['home_assistant']['processing_source'] ?? 'vbot');
  $Config['home_assistant']['processing_source'] = $source === 'assist' ? 'assist' : 'vbot';
  foreach (['assist_agent_id'=>'/^[a-zA-Z0-9_.-]{0,128}$/D', 'assist_language'=>'/^(?:[a-zA-Z]{2,3}(?:-[a-zA-Z0-9]{2,8})*)?$/D',
            'assist_device_id'=>'/^[a-zA-Z0-9_-]{0,128}$/D'] as $field=>$pattern) {
    if (isset($_POST[$field]) && is_string($_POST[$field]) && preg_match($pattern, trim($_POST[$field]))) {
      $Config['home_assistant'][$field] = trim($_POST[$field]);
    }
  }
  if (isset($_POST['hass_processing_source'])) $Config['home_assistant']['assist_conversation'] = isset($_POST['assist_conversation']);
  $Config['home_assistant']['auto_refresh_on_startup'] = isset($_POST['hass_auto_refresh_on_startup']);
  $Config['home_assistant']['realtime_state_ws'] = $source === 'assist' || isset($_POST['hass_realtime_state_ws']);
  $hassWsUrlMode = trim((string)($_POST['hass_realtime_state_ws_url_mode'] ?? 'auto'));
  $Config['home_assistant']['realtime_state_ws_url_mode'] = in_array($hassWsUrlMode, ['auto', 'internal', 'external'], true) ? $hassWsUrlMode : 'auto';
  $Config['home_assistant']['custom_commands']['active'] = isset($_POST['hass_custom_commands_active']) ? true : false;
  $Config['home_assistant']['custom_commands']['minimum_threshold'] = floatval($_POST['hass_custom_commands_threshold']);
  $hassMemDefaults = is_array($Config['home_assistant']['device_memory_timeouts'] ?? null)
    ? $Config['home_assistant']['device_memory_timeouts']
    : [];
  $rawHassCtrlSec = $_POST['hass_memory_control_context_sec'] ?? ($hassMemDefaults['control_context_sec'] ?? 120);
  $rawHassClarSec = $_POST['hass_memory_clarification_choice_sec'] ?? ($hassMemDefaults['clarification_choice_sec'] ?? 30);
  $rawHassAiSec = $_POST['hass_memory_ai_context_sec'] ?? ($hassMemDefaults['ai_context_sec'] ?? 60);
  $Config['home_assistant']['device_memory_timeouts'] = [
    'control_context_sec' => is_numeric($rawHassCtrlSec) ? max(0, min(3600, intval($rawHassCtrlSec))) : 120,
    'clarification_choice_sec' => is_numeric($rawHassClarSec) ? max(5, min(300, intval($rawHassClarSec))) : 30,
    'ai_context_sec' => is_numeric($rawHassAiSec) ? max(0, min(3600, intval($rawHassAiSec))) : 60,
  ];

  # Cập nhật cấu hình điều khiển Tuya Local
  $Config['local_tuya'] = is_array($Config['local_tuya'] ?? null) ? $Config['local_tuya'] : [];
  $Config['local_tuya']['active'] = isset($_POST['local_tuya_active']);
  $localTuyaThreshold = $_POST['local_tuya_minimum_threshold'] ?? ($Config['local_tuya']['minimum_threshold'] ?? 0.7);
  $Config['local_tuya']['minimum_threshold'] = is_numeric($localTuyaThreshold)
    ? max(0.1, min(1.0, (float)$localTuyaThreshold))
    : 0.7;

  #Cập nhật các giá trị trong MQTT Broker
  $Config['mqtt_broker']['mqtt_active'] = isset($_POST['mqtt_active']) ? true : false;
  $Config['mqtt_broker']['mqtt_show_logs_reconnect'] = isset($_POST['mqtt_show_logs_reconnect']) ? true : false;
  $Config['mqtt_broker']['mqtt_retain'] = isset($_POST['mqtt_retain']) ? true : false;
  $Config['mqtt_broker']['mqtt_host'] = $_POST['mqtt_host'];
  $Config['mqtt_broker']['mqtt_port'] = intval($_POST['mqtt_port']);
  $Config['mqtt_broker']['mqtt_time_out'] = intval($_POST['mqtt_time_out']);
  $Config['mqtt_broker']['mqtt_connection_waiting_time'] = intval($_POST['mqtt_connection_waiting_time']);
  $mqttQos = $_POST['mqtt_qos'] ?? null;
  if (is_string($mqttQos) && in_array($mqttQos, ['0', '1', '2'], true)) {
    $Config['mqtt_broker']['mqtt_qos'] = intval($mqttQos);
  } else {
    $messages[] = '- QoS MQTT không hợp lệ: chỉ chấp nhận 0, 1 hoặc 2. Đã giữ giá trị hiện tại.';
  }
  $Config['mqtt_broker']['mqtt_username'] = $_POST['mqtt_username'];
  $Config['mqtt_broker']['mqtt_password'] = $_POST['mqtt_password'];
  $Config['mqtt_broker']['mqtt_client_name'] = $_POST['mqtt_client_name'];

  #CẬP NHẬT CÁC GIÁ TRỊ TRONG LOG HỆ THỐNG show_log
  $Config['smart_config']['show_log']['active'] = isset($_POST['log_active']) ? true : false;
  $Config['smart_config']['show_log']['log_display_style'] = $_POST['log_display_style'];
  $Config['smart_config']['show_log']['voice_latency'] = isset($_POST['log_voice_latency']) ? true : false;

  #Cập nhật bật, tắt thông tin khi chương trình khởi động thành công
  $Config['smart_config']['read_information_startup']['active'] = isset($_POST['read_information_startup']) ? true : false;
  $Config['smart_config']['read_information_startup']['read_number'] = intval($_POST['read_information_startup_read_number']);

  #CẬP NHẬT CÁC GIÁ TRỊ TRONG Thiết Bị Đầu Ra/Âm Lượng (Volume):
  vbotSaveSpeakerMixer($Config, $_POST);
  $Config['smart_config']['speaker']['volume'] = intval($_POST['bot_volume']);
  $Config['smart_config']['speaker']['volume_min'] = intval($_POST['bot_volume_min']);
  $Config['smart_config']['speaker']['volume_max'] = intval($_POST['bot_volume_max']);
  $Config['smart_config']['speaker']['volume_step'] = intval($_POST['bot_volume_step']);
  $Config['smart_config']['speaker']['remember_last_volume'] = isset($_POST['remember_last_volume']) ? true : false;

  #CẬP NHẬT GIÁ TRỊ TRONG Speak To Text (STT)speak_to_text:
  $Config['smart_config']['smart_wakeup']['speak_to_text']['duration_recording'] = intval($_POST['duration_recording']);
  $Config['smart_config']['smart_wakeup']['speak_to_text']['connection_timeout'] = floatval($_POST['connection_timeout']);
  $Config['smart_config']['smart_wakeup']['speak_to_text']['streaming_session_timeout'] = floatval($_POST['streaming_session_timeout']);
  $Config['smart_config']['smart_wakeup']['speak_to_text']['result_timeout'] = floatval($_POST['result_timeout']);
  $Config['smart_config']['smart_wakeup']['speak_to_text']['failure_cooldown'] = floatval($_POST['failure_cooldown']);
  unset($Config['smart_config']['smart_wakeup']['speak_to_text']['timeout_connect']);
  unset($Config['smart_config']['smart_wakeup']['speak_to_text']['stt_default_session_timeout']);
  $Config['smart_config']['smart_wakeup']['speak_to_text']['interim_results'] = isset($_POST['stt_interim_results']) ? true : false;
  if (isset($_POST['smart_eos_present'])) {
    $eosSilence = isset($_POST['stt_smart_eos_silence_ms']) ? intval($_POST['stt_smart_eos_silence_ms']) : 650;
    $eosNoSpeech = isset($_POST['stt_smart_eos_no_speech_timeout']) ? floatval($_POST['stt_smart_eos_no_speech_timeout']) : 3.5;
    $eosVad = isset($_POST['stt_smart_eos_vad_aggressiveness']) ? intval($_POST['stt_smart_eos_vad_aggressiveness']) : 2;
    $Config['smart_config']['smart_wakeup']['speak_to_text']['smart_eos'] = [
      'active' => isset($_POST['stt_smart_eos_active']) ? true : false,
      'silence_ms' => max(350, min(2500, $eosSilence)),
      'no_speech_timeout' => round(max(1.5, min(15.0, $eosNoSpeech)), 1),
      'vad_aggressiveness' => max(0, min(3, $eosVad)),
      'use_dual_mic_coherence' => isset($_POST['stt_smart_eos_use_coherence']) ? true : false,
    ];
  }
	if (isset($_POST['stt_select'])) {
		$stt = $_POST['stt_select'];
		$Config['smart_config']['smart_wakeup']['speak_to_text']['stt_select'] = $stt;
        $Config['smart_config']['smart_wakeup']['speak_to_text']['fallback_default_on_timeout'] = isset($_POST['fallback_default_on_timeout']);
		if ($stt === 'stt_ggcloud') {
			$Config['smart_config']['smart_wakeup']['speak_to_text']['stt_ggcloud']['language_code'] = $_POST['stt_ggcloud_language_code'];
		} elseif ($stt === 'stt_ggcloud_v2') {
			$Config['smart_config']['smart_wakeup']['speak_to_text']['stt_ggcloud']['language_code'] = $_POST['stt_ggcloud_language_code_v2'];
		}
	}

  #Cập nhật Chế Độ Hội Thoại/Trò Chuyện Liên Tục conversation_mode:
  $Config['smart_config']['smart_wakeup']['conversation_mode'] = isset($_POST['conversation_mode']) ? true : false;
  if (isset($_POST['device_context_present'])) {
    $Config['smart_config']['smart_wakeup']['device_context'] = [
      'active' => isset($_POST['dc_active']),
      'timeout_sec' => max(1, min(3600, (int)($_POST['dc_timeout_sec'] ?? 90))),
      'max_turns' => max(1, min(30, (int)($_POST['dc_max_turns'] ?? 6))),
      'clear_on_topic_change' => isset($_POST['dc_clear_on_topic_change']),
    ];
  }
  if (isset($_POST['smart_followup_present'])) {
    $sfMode = isset($_POST['smart_followup_mode']) ? trim((string)$_POST['smart_followup_mode']) : 'smart';
    if (!in_array($sfMode, ['smart', 'question_only', 'always'], true)) {
      $sfMode = 'smart';
    }
    $sfTimeout = isset($_POST['smart_followup_listen_timeout']) ? floatval($_POST['smart_followup_listen_timeout']) : 6.0;
    $sfMaxTurns = isset($_POST['smart_followup_max_turns']) ? intval($_POST['smart_followup_max_turns']) : 6;
    $sfExitBehavior = isset($_POST['smart_followup_exit_behavior']) ? trim((string)$_POST['smart_followup_exit_behavior']) : 'play_sound';
    $Config['smart_config']['smart_wakeup']['smart_followup'] = [
      'active' => isset($_POST['smart_followup_active']) ? true : false,
      'mode' => $sfMode,
      'listen_timeout_sec' => round(max(2.5, min(15.0, $sfTimeout)), 1),
      'max_turns' => max(1, min(20, $sfMaxTurns)),
      'silent_exit' => ($sfExitBehavior === 'silent') ? true : false,
      'play_ding' => isset($_POST['smart_followup_play_ding']) ? true : false,
    ];
  }

  #Cập nhật chế độ đa lệnh trong 1 câu
  $Config['multiple_command']['active'] = isset($_POST['multiple_command']) ? true : false;
  $Config['multiple_command']['continue_listening_after_commands'] = isset($_POST['continue_listening_after_commands']) ? true : false;

  #CẬP NHẬT CHẾ ĐỘ Hotword Engine Picovoice KEY hotword_engine:
  $Config['smart_config']['smart_wakeup']['hotword_engine']['key'] = $_POST['hotword_engine_key'];
  $Config['smart_config']['smart_wakeup']['hotword']['lang'] = $_POST['select_hotword_lang'];
  $rawHotwordSelect = isset($_POST['hotword_select_wakeup']) ? trim((string)$_POST['hotword_select_wakeup']) : '';
  if ($rawHotwordSelect === 'null' || $rawHotwordSelect === '') {
    $Config['smart_config']['smart_wakeup']['hotword']['select_wakeup'] = null;
  } elseif (in_array($rawHotwordSelect, ['porcupine', 'snowboy', 'microwakeword'], true)) {
    $Config['smart_config']['smart_wakeup']['hotword']['select_wakeup'] = $rawHotwordSelect;
  }
  $Config['smart_config']['smart_wakeup']['hotword_engine']['use_the_key'] = $_POST['use_the_key_picovoice'] ?? 'system_default';
  $Config['smart_config']['smart_wakeup']['hotword']['continue_running_if_hotword_initialization_fails'] = isset($_POST['continue_running_if_hotword_initialization_fails']) ? true : false;
  $rawRbPorcupine = $_POST['ring_buffer_porcupine'] ?? null;
  $Config['smart_config']['smart_wakeup']['hotword']['ring_buffer_porcupine'] = is_numeric($rawRbPorcupine)
    ? max(1, min(60, intval($rawRbPorcupine)))
    : intval($Config['smart_config']['smart_wakeup']['hotword']['ring_buffer_porcupine'] ?? 5);
  $rawRbSnowboy = $_POST['ring_buffer_snowboy'] ?? null;
  $Config['smart_config']['smart_wakeup']['hotword']['ring_buffer_snowboy'] = is_numeric($rawRbSnowboy)
    ? max(1, min(60, intval($rawRbSnowboy)))
    : intval($Config['smart_config']['smart_wakeup']['hotword']['ring_buffer_snowboy'] ?? 15);
  $rawRbMww = $_POST['ring_buffer_microwakeword'] ?? null;
  $Config['smart_config']['smart_wakeup']['hotword']['ring_buffer_microwakeword'] = is_numeric($rawRbMww)
    ? max(1, min(30, intval($rawRbMww)))
    : intval($Config['smart_config']['smart_wakeup']['hotword']['ring_buffer_microwakeword'] ?? 8);
  if (isset($_POST['mww_table_present'])) {
    $parsedMww = vbotParseMicroWakeWordPost($_POST, $VBot_Offline . 'resource/microwakeword/models');
    if (!empty($parsedMww)) {
      $Config['smart_config']['smart_wakeup']['hotword']['microwakeword'] = $parsedMww;
    }
  }

  #CẬP NHẬT CHẾ ĐỘ Text To Speak (TTS) text_to_speak:
  $Config['smart_config']['smart_answer']['cache_tts']['active'] = isset($_POST['cache_tts']) ? true : false;
  if (isset($_POST['tts_gapless_present'])) {
    $Config['smart_config']['smart_answer']['text_to_speak']['gapless_streaming'] = isset($_POST['tts_gapless_streaming']) ? true : false;
  }
  $ttsOutputRoute = isset($_POST['tts_output_route']) ? trim((string)$_POST['tts_output_route']) : 'vbot';
  $Config['smart_config']['smart_answer']['text_to_speak']['output_route'] = in_array($ttsOutputRoute, ['vbot', 'selected'], true) ? $ttsOutputRoute : 'vbot';
  $playSoundOutputRoute = isset($_POST['play_sound_output_route']) ? trim((string)$_POST['play_sound_output_route']) : 'vbot';
  $Config['smart_config']['speaker']['system']['play_sound_output_route'] = in_array($playSoundOutputRoute, ['vbot', 'selected'], true) ? $playSoundOutputRoute : 'vbot';
  $Config['smart_config']['smart_answer']['text_to_speak']['tts_select'] = $_POST['tts_select'];
  $Config['smart_config']['smart_answer']['text_to_speak']['fallback_ggtranslate'] = isset($_POST['fallback_ggtranslate']);
  $Config['smart_config']['smart_answer']['text_to_speak']['directory_tts'] = $_POST['directory_tts'];
  $Config['smart_config']['smart_answer']['text_to_speak']['clean_cache_tts_max_file'] = intval($_POST['clean_cache_tts_max_file']);

  #Cập Nhật TTS Dev Custom
  $Config['smart_config']['smart_answer']['text_to_speak']['tts_dev_customize']['active'] = isset($_POST['tts_dev_customize_active']) ? true : false;

  #CẬP NHẬT GIÁ TRỊ TRONG tts GOOGEL CLOUD
  $Config['smart_config']['smart_answer']['text_to_speak']['tts_ggcloud']['language_code'] = $_POST['tts_ggcloud_language_code'];
  $Config['smart_config']['smart_answer']['text_to_speak']['tts_ggcloud']['voice_name'] = $_POST['tts_ggcloud_voice_name'];
  $Config['smart_config']['smart_answer']['text_to_speak']['tts_ggcloud']['speaking_speed'] = floatval($_POST['tts_gcloud_speaking_speed']);

  #CẬP NHẬT GIÁ TRỊ TRONG tts Google CLOUD token key
  $Config['smart_config']['smart_answer']['text_to_speak']['tts_ggcloud_key']['token_key'] = $_POST['tts_ggcloud_key_token'];
  $Config['smart_config']['smart_answer']['text_to_speak']['tts_ggcloud_key']['language_code'] = $_POST['tts_ggcloud_key_language_code'];
  $Config['smart_config']['smart_answer']['text_to_speak']['tts_ggcloud_key']['voice_name'] = $_POST['tts_ggcloud_key_voice_name'];
  $Config['smart_config']['smart_answer']['text_to_speak']['tts_ggcloud_key']['speaking_speed'] = floatval($_POST['tts_ggcloud_key_speaking_speed']);

  #cập nhật giá trị trong tts tts_default
  $Config['smart_config']['smart_answer']['text_to_speak']['tts_default']['speaking_speed'] = floatval($_POST['tts_default_speaking_speed']);
  $Config['smart_config']['smart_answer']['text_to_speak']['tts_default']['quality'] = intval($_POST['tts_default_quality']);
  $Config['smart_config']['smart_answer']['text_to_speak']['tts_default']['voice_name'] = intval($_POST['tts_default_voice_name']);
  $Config['smart_config']['smart_answer']['text_to_speak']['tts_default']['authentication_zai_did'] = $_POST['authentication_zai_did'];
  $Config['smart_config']['smart_answer']['text_to_speak']['tts_default']['expires_zai_did'] = $_POST['expires_zai_did'];

  try {
    $Config['smart_config']['audio_processing']=vbotAudioProcessingSettings($_POST,$Config['smart_config']);
    $Config['smart_config']['alsa_mixer']=vbotALSAMixerSettings($_POST,$Config['smart_config']);
    unset($Config['smart_config']['webrtcvad'],$Config['smart_config']['aec3']);
  } catch (Throwable $error) {
    $aec3ConfigError=$error->getMessage(); $messages[]='Chưa lưu cấu hình: '.$aec3ConfigError;
  }

  #cập nhật giá trị trong tts tts_edge
  $Config['smart_config']['smart_answer']['text_to_speak']['tts_edge']['speaking_speed'] = floatval($_POST['tts_edge_speaking_speed']);
  $postedEdgeVoice = isset($_POST['tts_edge_voice_name']) ? trim((string)$_POST['tts_edge_voice_name']) : 'vi-VN-HoaiMyNeural';
  $postedEdgeLang = isset($_POST['tts_edge_language_code']) ? trim((string)$_POST['tts_edge_language_code']) : 'vi-VN';
  if ($postedEdgeLang === '' || $postedEdgeLang === 'ALL') {
    $postedEdgeLang = preg_match('/^([A-Za-z]{2,4}-[A-Za-z0-9]{2,8})/', $postedEdgeVoice, $mEdgeL) ? $mEdgeL[1] : 'vi-VN';
  }
  $Config['smart_config']['smart_answer']['text_to_speak']['tts_edge']['voice_name'] = $postedEdgeVoice;
  $Config['smart_config']['smart_answer']['text_to_speak']['tts_edge']['language_code'] = $postedEdgeLang;

  #cập nhật giá trị trong tts tts_edge_ssml
  if (!isset($Config['smart_config']['smart_answer']['text_to_speak']['tts_edge_ssml']) || !is_array($Config['smart_config']['smart_answer']['text_to_speak']['tts_edge_ssml'])) {
    $Config['smart_config']['smart_answer']['text_to_speak']['tts_edge_ssml'] = [];
  }
  $edgeSsmlSpeed = isset($_POST['tts_edge_ssml_speaking_speed']) ? floatval($_POST['tts_edge_ssml_speaking_speed']) : 1.0;
  $Config['smart_config']['smart_answer']['text_to_speak']['tts_edge_ssml']['speaking_speed'] = max(0.25, min(2.0, $edgeSsmlSpeed));
  $postedEdgeSsmlVoice = isset($_POST['tts_edge_ssml_voice_name']) && trim((string)$_POST['tts_edge_ssml_voice_name']) !== '' ? trim((string)$_POST['tts_edge_ssml_voice_name']) : 'vi-VN-HoaiMyNeural';
  $postedEdgeSsmlLang = isset($_POST['tts_edge_ssml_language_code']) && trim((string)$_POST['tts_edge_ssml_language_code']) !== '' ? trim((string)$_POST['tts_edge_ssml_language_code']) : 'vi-VN';
  if ($postedEdgeSsmlLang === 'ALL') {
    $postedEdgeSsmlLang = preg_match('/^([A-Za-z]{2,4}-[A-Za-z0-9]{2,8})/', $postedEdgeSsmlVoice, $mEdgeSL) ? $mEdgeSL[1] : 'vi-VN';
  }
  $Config['smart_config']['smart_answer']['text_to_speak']['tts_edge_ssml']['voice_name'] = $postedEdgeSsmlVoice;
  $Config['smart_config']['smart_answer']['text_to_speak']['tts_edge_ssml']['language_code'] = $postedEdgeSsmlLang;
  unset(
    $Config['smart_config']['smart_answer']['text_to_speak']['tts_edge_ssml']['pitch'],
    $Config['smart_config']['smart_answer']['text_to_speak']['tts_edge_ssml']['volume']
  );
  $Config['smart_config']['smart_answer']['text_to_speak']['tts_edge_ssml']['ssml_enabled'] = isset($_POST['tts_edge_ssml_enabled']) ? true : false;
  $Config['smart_config']['smart_answer']['text_to_speak']['tts_edge_ssml']['retry'] = isset($Config['smart_config']['smart_answer']['text_to_speak']['tts_edge_ssml']['retry']) ? max(1, intval($Config['smart_config']['smart_answer']['text_to_speak']['tts_edge_ssml']['retry'])) : 4;

  #cập nhật giá trị trong tts tts_ggtranslate (Google Translate TTS Tiêu chuẩn)
  if (!isset($Config['smart_config']['smart_answer']['text_to_speak']['tts_ggtranslate']) || !is_array($Config['smart_config']['smart_answer']['text_to_speak']['tts_ggtranslate'])) {
    $Config['smart_config']['smart_answer']['text_to_speak']['tts_ggtranslate'] = [];
  }
  $postedGgTransLang = isset($_POST['tts_ggtranslate_language_code']) ? trim((string)$_POST['tts_ggtranslate_language_code']) : 'vi-VN';
  if (!preg_match('/^[A-Za-z]{2,3}(?:-[A-Za-z]{2,4})?$/', $postedGgTransLang)) {
    $postedGgTransLang = 'vi-VN';
  }
  $Config['smart_config']['smart_answer']['text_to_speak']['tts_ggtranslate']['language_code'] = $postedGgTransLang;
  $Config['smart_config']['smart_answer']['text_to_speak']['tts_ggtranslate']['slow'] = isset($_POST['tts_ggtranslate_slow']) ? true : false;
  $Config['smart_config']['smart_answer']['text_to_speak']['tts_ggtranslate']['retry'] = isset($Config['smart_config']['smart_answer']['text_to_speak']['tts_ggtranslate']['retry']) ? max(1, intval($Config['smart_config']['smart_answer']['text_to_speak']['tts_ggtranslate']['retry'])) : 3;

  #Cập nhật giá trị trong Google Cloud Drive
  $Config['backup_upgrade']['google_cloud_drive']['active'] = isset($_POST['google_cloud_drive_active']) ? true : false;
  $Config['backup_upgrade']['google_cloud_drive']['backup_folder_name'] = $_POST['gcloud_drive_backup_folder_name'];
  $Config['backup_upgrade']['google_cloud_drive']['backup_folder_vbot_name'] = $_POST['gcloud_drive_backup_folder_vbot_name'];
  $Config['backup_upgrade']['google_cloud_drive']['backup_folder_interface_name'] = $_POST['gcloud_drive_backup_folder_interface_name'];
  $gdriveSharingPermission = isset($_POST['gcloud_drive_sharing_permission']) ? trim((string) $_POST['gcloud_drive_sharing_permission']) : 'private';
  $Config['backup_upgrade']['google_cloud_drive']['sharing_permission'] = in_array($gdriveSharingPermission, ['private', 'anyone_with_link'], true) ? $gdriveSharingPermission : 'private';
  $Config['backup_upgrade']['google_cloud_drive']['setAccessType'] = $_POST['gcloud_drive_setAccessType'];
  $Config['backup_upgrade']['google_cloud_drive']['setPrompt'] = $_POST['gcloud_drive_setPrompt'];

  #Cập nhật tts zalo
  $apiKeys_ZALO_TTS = array_map('trim', explode("\n", $_POST['tts_zalo_api_key']));
  $apiKeys_ZALO_TTS = array_filter(array_map(function ($key_tts_ZL) {
    return str_replace("\r", '', $key_tts_ZL);
  }, $apiKeys_ZALO_TTS), function ($key_tts_ZL) {
    return !empty($key_tts_ZL);
  });
  $apiKeys_ZALO_TTS = array_values($apiKeys_ZALO_TTS);
  $Config['smart_config']['smart_answer']['text_to_speak']['tts_zalo']['api_key'] = $apiKeys_ZALO_TTS;
  $Config['smart_config']['smart_answer']['text_to_speak']['tts_zalo']['speaking_speed'] = floatval($_POST['tts_zalo_speaking_speed']);
  $Config['smart_config']['smart_answer']['text_to_speak']['tts_zalo']['voice_name'] = intval($_POST['tts_zalo_voice_name']);

  #Cập nhật TTS Viettel
  $apiKeys_VIETTEL_TTS = array_map('trim', explode("\n", $_POST['tts_viettel_api_key']));
  $apiKeys_VIETTEL_TTS = array_filter(array_map(function ($key_tts_VT) {
    return str_replace("\r", '', $key_tts_VT);
  }, $apiKeys_VIETTEL_TTS), function ($key_tts_VT) {
    return !empty($key_tts_VT);
  });
  $apiKeys_VIETTEL_TTS = array_values($apiKeys_VIETTEL_TTS);
  $Config['smart_config']['smart_answer']['text_to_speak']['tts_viettel']['api_key'] = $apiKeys_VIETTEL_TTS;
  $Config['smart_config']['smart_answer']['text_to_speak']['tts_viettel']['speaking_speed'] = floatval($_POST['tts_viettel_speaking_speed']);
  $Config['smart_config']['smart_answer']['text_to_speak']['tts_viettel']['voice_name'] = $_POST['tts_viettel_voice_name'];
  $Config['smart_config']['smart_answer']['text_to_speak']['tts_viettel']['without_filter'] = isset($_POST['tts_viettel_without_filter']) ? true : false;

  #Cập nhật cấu hình SSH Server:
  #$Config['ssh_server']['ssh_host'] = $_POST['ssh_host'];
  $Config['ssh_server']['ssh_port'] = intval($_POST['ssh_port']);
  $Config['ssh_server']['ssh_username'] = $_POST['ssh_username'];
  $Config['ssh_server']['ssh_password'] = $_POST['ssh_password'];

  #CẬP NHẬT cẤU hình BUTTON NÚT NHẤN
  $Config['smart_config']['button_active']['active'] = isset($_POST['button_active']) ? true : false;
  $validButtonTypes = ['rp2040', 'aio', 'touch_low', 'touch_high', 'encoder_rotary', 'respeaker_2_mic_pi_hat_v1_0'];
  $buttonType = isset($_POST['button_type']) ? trim((string)($_POST['button_type'] ?? '')) : 'touch_low';
  if (!in_array($buttonType, $validButtonTypes, true)) {
    $buttonType = 'touch_low';
  }
  $Config['smart_config']['button_active']['button_type'] = $buttonType;
  if ($buttonType === 'respeaker_2_mic_pi_hat_v1_0') {
    $postedRespeaker = $_POST['respeaker_button'] ?? [];
    $respeakerAction = static function($value) use ($Config): string {
      $value = vbotNormalizeButtonAction($Config, $value ?? 'vbot_action:none');
      return in_array($value, ['vbot_action:wakeup','vbot_action:mic_toggle','vbot_action:volume_up','vbot_action:volume_down'], true)
        ? $value : 'vbot_action:none';
    };
    $respeakerLongDuration = max(1, min(10, intval($postedRespeaker['long_press']['duration'] ?? 2)));
    $respeakerDoubleInterval = max(50, min(1000, intval($postedRespeaker['double_press']['interval_ms'] ?? 250)));
    $respeakerLongFallback = $respeakerAction($postedRespeaker['long_press']['action'] ?? 'vbot_action:mic_toggle');
    $respeakerDoubleFallback = $respeakerAction($postedRespeaker['double_press']['action'] ?? 'vbot_action:volume_up');
    $Config['smart_config']['button']['respeaker'] = [
      'active'=>true, 'gpio'=>17, 'bounce_time'=>80,
      'short_press'=>['action'=>$respeakerAction($postedRespeaker['short_press']['action'] ?? 'vbot_action:wakeup')],
      'long_press'=>[
        'active'=>isset($postedRespeaker['long_press']['active']), 'duration'=>$respeakerLongDuration,
        'action'=>$respeakerLongFallback,
        'actions_by_state'=>vbotSaveStateActions($Config, $postedRespeaker['long_press']['actions_by_state'] ?? [], $respeakerLongFallback)
      ],
      'double_press'=>[
        'active'=>isset($postedRespeaker['double_press']['active']), 'interval_ms'=>$respeakerDoubleInterval,
        'action'=>$respeakerDoubleFallback,
        'actions_by_state'=>vbotSaveStateActions($Config, $postedRespeaker['double_press']['actions_by_state'] ?? [], $respeakerDoubleFallback)
      ]
    ];
  } elseif (isset($_POST['button']) && is_array($_POST['button'])) foreach ($_POST['button'] as $buttonName => $buttonData) {
    $Config['smart_config']['button'][$buttonName]['gpio'] = intval($buttonData['gpio']);
    $Config['smart_config']['button'][$buttonName]['active'] = isset($buttonData['active']) ? (bool)$buttonData['active'] : false;
    $Config['smart_config']['button'][$buttonName]['bounce_time'] = intval($buttonData['bounce_time']);
    $Config['smart_config']['button'][$buttonName]['long_press']['active'] = isset($buttonData['long_press']['active']) ? (bool)$buttonData['long_press']['active'] : false;
    $Config['smart_config']['button'][$buttonName]['long_press']['duration'] = intval($buttonData['long_press']['duration']);
    $Config['smart_config']['button'][$buttonName]['long_press']['actions_by_state'] = vbotSaveStateActions(
      $Config, $buttonData['long_press']['actions_by_state'] ?? [], 'none'
    );
    $Config['smart_config']['button'][$buttonName]['double_press']['active'] = isset($buttonData['double_press']['active']) ? (bool)$buttonData['double_press']['active'] : false;
    $doublePressInterval = intval($buttonData['double_press']['interval_ms'] ?? 200);
    $Config['smart_config']['button'][$buttonName]['double_press']['interval_ms'] = max(50, min(1000, $doublePressInterval));
    $Config['smart_config']['button'][$buttonName]['double_press']['action'] = vbotNormalizeButtonAction($Config, $buttonData['double_press']['action'] ?? 'vbot_action:none');
    $Config['smart_config']['button'][$buttonName]['double_press']['actions_by_state'] = vbotSaveStateActions($Config, $buttonData['double_press']['actions_by_state'] ?? []);
  }
  if ($buttonType === 'respeaker_2_mic_pi_hat_v1_0' && isset($_POST['lan_accept_controls_present'])) {
    $selected = (string)($_POST['lan_accept_button'] ?? 'respeaker');
      if ($selected === 'respeaker') {
      $acceptPress = (string)($_POST['lan_accept_button_press'] ?? 'short');
      if (in_array($acceptPress, ['short','hold','double'], true)) {
        $Config['smart_config']['button']['respeaker']['accept_call'] = ['active'=>isset($_POST['lan_accept_button_active']), 'press'=>$acceptPress];
      }
    }
  }

  #CẬP NHẬT CẤU HÌNH ÂM THANH HỆ THỐNG
  $Config['smart_config']['smart_wakeup']['sound']['welcome']['active'] = isset($_POST['sound_welcome_active']) ? true : false;
  $Config['smart_config']['smart_wakeup']['sound']['welcome']['welcome_file'] = $_POST['sound_welcome_file_path'];

  #cập nhật cấu hình đèn LED
  $Config['smart_config']['led']['active'] = isset($_POST['led_active_on_off']) ? true : false;
  $ledMusicMode = (string)($_POST['led_music_mode'] ?? ($Config['smart_config']['led']['music_mode'] ?? 'default'));
  $Config['smart_config']['led']['music_mode'] = in_array($ledMusicMode, ['default', 'music_reactive'], true) ? $ledMusicMode : 'default';
  $Config['smart_config']['led']['led_gpio'] = intval($_POST['led_gpio']);
  $Config['smart_config']['led']['led_type'] = $_POST['led_type_select'];
  if (isset($_POST['television_options'])) {
    $tv = $Config['television'] ?? [];
    foreach (['active','ir_fallback','auto_power_on','auto_reconnect','show_log'] as $key)
      $tv[$key] = isset($_POST['tv_'.$key]);
    foreach (['connection_timeout'=>[2,15],'command_timeout'=>[2,20],'discovery_timeout'=>[2,15],'keep_alive'=>[-1,3600],'conversation_timeout'=>[0,300]] as $key=>$range)
      $tv[$key] = min($range[1],max($range[0],(int)($_POST['tv_'.$key] ?? $range[0])));
    $tv['default_device'] = trim((string)($_POST['tv_default_device'] ?? ''));
    $Config['television'] = $tv;
  }
  if (isset($_POST['hub_options'])) {
    $hub = $Config['rp2040'] ?? [];
    $hub['buttons'] = $buttonType === 'rp2040' && !empty($Config['smart_config']['button_active']['active']);
    $hub['ir'] = ($_POST['ir_source'] ?? 'gpio') === 'rp2040';
    unset($hub['audio']);
    $hub['active'] = isset($_POST['hub_active']) || vbotNamedHubAudio($Config) || $hub['buttons'] || ($hub['ir'] && (isset($_POST['internal_ir_tx_active']) || isset($_POST['internal_ir_rx_active'])))
      || (!empty($Config['smart_config']['led']['active']) && ($_POST['led_type_select'] ?? '') === 'VBot One Hub');
    $target = $_POST['hub_led_target'] ?? 'external';
    $hub['led_target'] = in_array($target, ['external','onboard','both'], true) ? $target : 'external';
    $Config['rp2040'] = $hub;
  }
  $Config['smart_config']['led']['led_gpio'] = intval($_POST['led_gpio']);
  $Config['smart_config']['led']['number_led'] = $_POST['led_type_select'] === 'ReSpeaker_2_Mics_Pi_HAT_v1.0'
    ? 3
    : intval($_POST['number_led']);
  $ledFreqHz = filter_var($_POST['led_freq_hz'] ?? ($Config['smart_config']['led']['led_freq_hz'] ?? 1000000), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
  if ($ledFreqHz === false) {
    $messages[] = '- led_freq_hz không hợp lệ: cần số nguyên dương không vượt quá 2147483647 Hz. Đã giữ giá trị hiện tại.';
  } else {
    $Config['smart_config']['led']['led_freq_hz'] = $ledFreqHz;
  }
  $Config['smart_config']['led']['brightness'] = intval(min(100, max(0, intval($_POST['led_brightness']))) * 255 / 100);
  $Config['smart_config']['led']['led_invert'] = isset($_POST['led_invert']) ? true : false;
  $Config['smart_config']['led']['led_reversed'] = isset($_POST['led_reversed']) ? true : false;
  $Config['smart_config']['led']['remember_last_brightness'] = isset($_POST['remember_last_brightness']) ? true : false;
  $Config['smart_config']['led']['led_starting_up'] = isset($_POST['led_starting_up']) ? true : false;
  $Config['smart_config']['led']['effect']['led_think'] = $_POST['led_think'];
  $Config['smart_config']['led']['effect']['led_mute'] = $_POST['led_mute'];
  if (isset($_POST['led_doa_present'])) {
    $doaLayout = isset($_POST['led_doa_layout']) ? trim((string)$_POST['led_doa_layout']) : 'ring';
    if (!in_array($doaLayout, ['ring', 'linear'], true)) {
      $doaLayout = 'ring';
    }
    $doaOffset = isset($_POST['led_doa_offset_deg']) ? floatval($_POST['led_doa_offset_deg']) : 0.0;
    $doaOffset = round(max(-180.0, min(180.0, $doaOffset)), 1);
    $doaDim = isset($_POST['led_doa_base_dim_pct']) ? intval($_POST['led_doa_base_dim_pct']) : 22;
    $doaDim = max(5, min(65, $doaDim));
    $doaWidth = isset($_POST['led_doa_width_leds']) ? intval($_POST['led_doa_width_leds']) : 3;
    $doaWidth = max(1, min(7, $doaWidth));
    $doaPtrColor = strtoupper(ltrim(trim((string)($_POST['led_doa_pointer_color'] ?? '00FFFF')), '#'));
    if (!preg_match('/^[0-9A-F]{6}$/', $doaPtrColor)) {
      $doaPtrColor = '00FFFF';
    }
    $Config['smart_config']['led']['doa_indicator'] = [
      'active' => isset($_POST['led_doa_active']) ? true : false,
      'layout' => $doaLayout,
      'offset_deg' => $doaOffset,
      'reverse_dir' => isset($_POST['led_doa_reverse_dir']) ? true : false,
      'pointer_color' => $doaPtrColor,
      'base_dim_pct' => $doaDim,
      'width_leds' => $doaWidth,
    ];
  }

  #cẬP NHẬT CẤU HÌNH Ưu tiên nguồn phát/tìm kiếm Media:
  $music_source_priority_1 = isset($_POST['music_source_priority1']) ? $_POST['music_source_priority1'] : '';
  $music_source_priority_2 = isset($_POST['music_source_priority2']) ? $_POST['music_source_priority2'] : '';
  $music_source_priority_3 = isset($_POST['music_source_priority3']) ? $_POST['music_source_priority3'] : '';
  $music_source_priority_4 = isset($_POST['music_source_priority4']) ? $_POST['music_source_priority4'] : '';
  $music_source_priority_5 = isset($_POST['music_source_priority5']) ? $_POST['music_source_priority5'] : '';
  $Config['media_player']['prioritize_music_source'] = [$music_source_priority_1, $music_source_priority_2, $music_source_priority_3, $music_source_priority_4, $music_source_priority_5];

  #Cập nhật cấu hình PlayList
  $Config['media_player']['play_list']['newspaper_play_mode'] = isset($_POST['newspaper_play_mode']) ? $_POST['newspaper_play_mode'] : 'sequential';
  $Config['media_player']['play_list']['music_play_mode'] = isset($_POST['music_play_mode']) ? $_POST['music_play_mode'] : 'random';

  #Cập nhật cấu hình nguồn xử lý thời tiết
  $Config['weather']['source'] = isset($_POST['weather_source']) ? $_POST['weather_source'] : 'virtual_assistant';

  #Cập nhật nguồn xử lý lịch âm/dương; chỉ chấp nhận các giá trị hệ thống hỗ trợ
  $calendar_sources = ['system', 'virtual_assistant_priority', 'dev_calendar'];
  $calendar_source = isset($_POST['calendar_source']) ? trim((string)$_POST['calendar_source']) : 'system';
  $Config['calendar']['source'] = in_array($calendar_source, $calendar_sources, true) ? $calendar_source : 'system';
  $Config['calendar']['events'] = array_merge($Config['calendar']['events']??[], [
    'active' => isset($_POST['calendar_events_active']),
    'minimum_threshold' => max(0.1,min(1.0,floatval($_POST['calendar_events_minimum_threshold']??($Config['calendar']['events']['minimum_threshold']??0.90)))),
  ]);

  #cập nhật đồng bộ hóa media với web ui
  $Config['media_player']['media_sync_ui']['active'] = isset($_POST['media_sync_ui']) ? true : false;
  $Config['media_player']['media_sync_ui']['delay_time'] = intval($_POST['media_sync_ui_delay_time']);

  #Cập Nhật Bật hoặc tắt Sử dụng Media Player
  $Config['media_player']['active'] = isset($_POST['media_player_active']) ? true : false;
  if (isset($_POST['speaker_eq_present'])) {
    $Config['media_player']['equalizer']=['active'=>isset($_POST['speaker_eq_active'])];
  }
  $Config['media_player']['multiroom_audio']['active'] = isset($_POST['multiroom_audio_active']) ? true : false;
  $Config['media_player']['dlna_renderer']['active'] = isset($_POST['dlna_renderer_active']);
  $spotify_bitrate = intval($_POST['spotify_connect_bitrate'] ?? ($Config['media_player']['spotify_connect']['bitrate'] ?? 320));
  $Config['media_player']['spotify_connect'] = array_merge($Config['media_player']['spotify_connect'] ?? [], [
    'active' => isset($_POST['spotify_connect_active']),
    'device_name' => substr(trim((string)($_POST['spotify_connect_device_name'] ?? '')), 0, 64),
    'bitrate' => in_array($spotify_bitrate, [96, 160, 320], true) ? $spotify_bitrate : 320,
    'initial_volume' => max(0, min(100, intval($_POST['spotify_connect_initial_volume'] ?? ($Config['media_player']['spotify_connect']['initial_volume'] ?? 80)))),
    'api_port' => max(1024, min(65535, intval($_POST['spotify_connect_api_port'] ?? ($Config['media_player']['spotify_connect']['api_port'] ?? 3678)))),
  ]);
  $Config['media_player']['multiroom_audio']['default_volume'] = max(0, min(100, intval($_POST['multiroom_audio_default_volume'] ?? 90)));
  $Config['media_player']['multiroom_audio']['default_muted'] = isset($_POST['multiroom_audio_default_muted']);

  $multiroom_url_schemes = preg_split('/[\s,]+/', strtolower(trim($_POST['multiroom_audio_allowed_url_schemes'] ?? 'http,https')));
  $multiroom_url_schemes = array_values(array_unique(array_filter($multiroom_url_schemes, function ($scheme) {
    return preg_match('/^[a-z][a-z0-9+.-]*$/', $scheme) === 1;
  })));
  $Config['media_player']['multiroom_audio']['allowed_url_schemes'] = !empty($multiroom_url_schemes) ? $multiroom_url_schemes : ['http', 'https'];
  $Config['media_player']['multiroom_audio']['url_timeout_seconds'] = max(0, floatval($_POST['multiroom_audio_url_timeout_seconds'] ?? 15));
  $Config['media_player']['multiroom_audio']['url_reconnect'] = isset($_POST['multiroom_audio_url_reconnect']);

  $multiroom_string_defaults = [
    'vlc_loopback_output_device' => 'vbot_aec_media',
    'vlc_loopback_capture_device' => 'plughw:Loopback,1,1',
    'local_playback_device' => 'default',
    'alsa_capture_command' => 'arecord',
    'alsa_playback_command' => 'aplay',
  ];
  foreach ($multiroom_string_defaults as $multiroom_key => $multiroom_default) {
    $multiroom_value = trim($_POST['multiroom_audio_' . $multiroom_key] ?? '');
    $Config['media_player']['multiroom_audio'][$multiroom_key] = $multiroom_value !== '' ? $multiroom_value : $multiroom_default;
  }
  $Config['media_player']['multiroom_audio']['bridge_switch_delay_ms'] = max(0, intval($_POST['multiroom_audio_bridge_switch_delay_ms'] ?? 80));
  $Config['media_player']['wake_up_in_media_player'] = isset($_POST['wake_up_in_media_player']) ? true : false;
  
  #Phát lặp lại danh sách nhạc
  $Config['media_player']['play_list']['loop'] = in_array(strtolower(trim($_POST['play_list_loop'] ?? '')), ['true','1']);

  #CẬP NHẬT CÁC GIÁ TRỊ TRONG music_local
  $allowed_formats_str = $_POST['music_local_allowed_formats'];
  $Config['media_player']['music_local']['path'] = $_POST['music_local_path'];
  $Config['media_player']['music_local']['active'] = isset($_POST['music_local_active']) ? true : false;
  $Config['media_player']['music_local']['minimum_threshold'] = floatval($_POST['music_local_minimum_threshold']);
  $Config['media_player']['music_local']['allowed_formats'] = array_map('trim', explode(',', $allowed_formats_str));

  #Cập nhật giá trị đọc truyện, kể truyện
  $Config['media_player']['podcast']['active'] = isset($_POST['podcast_active']) ? true : false;
  $Config['media_player']['podcast']['allows_priority_use_of_virtual_assistants'] = isset($_POST['podcast_virtual_assistants_active']) ? true : false;

  #Cập nhật giá trị Dev custom music
  $Config['media_player']['dev_custom_music']['active'] = isset($_POST['dev_custom_music_active']) ? true : false;

  #cẬP NHẬT GIÁ TRỊ youtube
  $Config['media_player']['youtube']['google_apis_key'] = $_POST['youtube_google_apis_key'];
  $Config['media_player']['youtube']['active'] = isset($_POST['youtube_active']) ? true : false;
  $youtube_get_link_sources = ['system', 'dev_youtube_getlink'];
  $youtube_get_link_source_post = isset($_POST['youtube_get_link_source']) ? trim((string)$_POST['youtube_get_link_source']) : 'system';
  $Config['media_player']['youtube']['get_link_source'] = in_array($youtube_get_link_source_post, $youtube_get_link_sources, true) ? $youtube_get_link_source_post : 'system';

  #Cập nhật giá trị Zingmp3 xem có kích hoạt hay không
  $Config['media_player']['zing_mp3']['active'] = isset($_POST['zing_mp3_active']) ? true : false;

  #Cập nhật giá trị nhaccuatui xem có được kích hoạt hay không
  $Config['media_player']['nhaccuatui']['active'] = isset($_POST['nhaccuatui_active']) ? true : false;

  #cẬP NHẬT GIÁ TRỊ Trợ Lý Ảo/Assistant:
  $apiKeys_GEMINI_AI = array_map('trim', explode("\n", (string)($_POST['google_gemini_key'] ?? '')));
  $apiKeys_GEMINI_AI = array_values(array_filter(array_map(function ($k) {
    return str_replace("\r", '', $k);
  }, $apiKeys_GEMINI_AI), function ($k) {
    return !empty($k);
  }));
  $Config['virtual_assistant']['google_gemini']['api_key'] = $apiKeys_GEMINI_AI;
  $submittedGeminiModel = trim((string)($_POST['gemini_models_name'] ?? ''));
  if (strtolower($submittedGeminiModel) === 'gemini-2.5-flash-lite') {
    $submittedGeminiModel = 'gemini-3.5-flash-lite';
  }
  $Config['virtual_assistant']['google_gemini']['model_name'] = $submittedGeminiModel;
  $submittedGeminiVisionModel = trim((string)($_POST['gemini_vision_model_name'] ?? $submittedGeminiModel));
  if ($submittedGeminiVisionModel === '' || strtolower($submittedGeminiVisionModel) === 'gemini-2.5-flash-lite') {
    $submittedGeminiVisionModel = 'gemini-3.5-flash-lite';
  }
  $Config['virtual_assistant']['google_gemini']['vision_model_name'] = $submittedGeminiVisionModel;
  $Config['virtual_assistant']['google_gemini']['api_version'] = $_POST['gemini_api_version'];
  $Config['virtual_assistant']['google_gemini']['active'] = isset($_POST['google_gemini_active']) ? true : false;
  $Config['virtual_assistant']['google_gemini']['time_out'] = intval($_POST['google_gemini_time_out']);

  #Cập nhật giá trị trợ lý ảo Groq AI (hỗ trợ nhiều API key, mỗi key 1 dòng)
  if (!isset($Config['virtual_assistant']['groq_ai']) || !is_array($Config['virtual_assistant']['groq_ai'])) {
    $Config['virtual_assistant']['groq_ai'] = [];
  }
  $Config['virtual_assistant']['groq_ai']['active'] = isset($_POST['groq_ai_active']) ? true : false;
  $apiKeys_GROQ_AI = array_map('trim', explode("\n", (string)($_POST['groq_ai_api_key'] ?? '')));
  $apiKeys_GROQ_AI = array_values(array_filter(array_map(function ($k) {
    return str_replace("\r", '', $k);
  }, $apiKeys_GROQ_AI), function ($k) {
    return !empty($k);
  }));
  $Config['virtual_assistant']['groq_ai']['api_key'] = $apiKeys_GROQ_AI;
  $Config['virtual_assistant']['groq_ai']['model_name'] = trim((string)($_POST['groq_ai_model_name'] ?? 'llama-3.3-70b-versatile')) ?: 'llama-3.3-70b-versatile';
  $Config['virtual_assistant']['groq_ai']['vision_model_name'] = trim((string)($_POST['groq_ai_vision_model_name'] ?? 'meta-llama/llama-4-scout-17b-16e-instruct')) ?: 'meta-llama/llama-4-scout-17b-16e-instruct';
  $Config['virtual_assistant']['groq_ai']['api_url'] = trim((string)($_POST['groq_ai_url'] ?? 'https://api.groq.com/openai/v1/chat/completions')) ?: 'https://api.groq.com/openai/v1/chat/completions';
  $Config['virtual_assistant']['groq_ai']['time_out'] = max(3, min(30, intval($_POST['groq_ai_time_out'] ?? 10)));

  #Cập nhật cấu hình AI chuẩn OpenAI tùy chọn (Ollama LAN / LM Studio / OpenRouter / Cerebras...)
  if (!isset($Config['virtual_assistant']['openai_compat']) || !is_array($Config['virtual_assistant']['openai_compat'])) {
    $Config['virtual_assistant']['openai_compat'] = [];
  }
  $Config['virtual_assistant']['openai_compat']['active'] = isset($_POST['openai_compat_active']) ? true : false;
  $apiKeys_OAI_COMPAT = array_map('trim', explode("\n", (string)($_POST['openai_compat_api_key'] ?? '')));
  $apiKeys_OAI_COMPAT = array_values(array_filter(array_map(function ($k) {
    return str_replace("\r", '', $k);
  }, $apiKeys_OAI_COMPAT), function ($k) {
    return !empty($k);
  }));
  $Config['virtual_assistant']['openai_compat']['api_key'] = $apiKeys_OAI_COMPAT;
  $Config['virtual_assistant']['openai_compat']['model_name'] = trim((string)($_POST['openai_compat_model_name'] ?? 'qwen2.5:7b')) ?: 'qwen2.5:7b';
  $Config['virtual_assistant']['openai_compat']['vision_model_name'] = trim((string)($_POST['openai_compat_vision_model_name'] ?? ''));
  $submittedOaiUrl = trim((string)($_POST['openai_compat_url'] ?? 'http://192.168.1.10:11434/v1/chat/completions'));
  if ($submittedOaiUrl === '' || !preg_match('/^https?:\/\/\S+$/i', $submittedOaiUrl)) {
    $submittedOaiUrl = 'http://192.168.1.10:11434/v1/chat/completions';
  }
  $Config['virtual_assistant']['openai_compat']['api_url'] = $submittedOaiUrl;
  $Config['virtual_assistant']['openai_compat']['time_out'] = max(3, min(30, intval($_POST['openai_compat_time_out'] ?? 20)));

  #Cập nhật giá trị trợ lý ảo Default Assistant
  $Config['virtual_assistant']['default_assistant']['time_out'] = intval($_POST['default_assistant_time_out']);
  $Config['virtual_assistant']['default_assistant']['active'] = isset($_POST['default_assistant_active']) ? true : false;
  $Config['virtual_assistant']['default_assistant']['convert_audio_to_text']['used_for_chatbox'] = isset($_POST['default_assistant_convert_audio_to_text_used_for_chatbox']) ? true : false;
  $Config['virtual_assistant']['default_assistant']['convert_audio_to_text']['used_for_display_and_logs'] = isset($_POST['default_assistant_convert_audio_to_text_used_for_display_and_logs']) ? true : false;

  #Cập nhật trợ lý ảo Olli
  $Config['virtual_assistant']['olli']['active'] = isset($_POST['olli_assistant_active']) ? true : false;
  $Config['virtual_assistant']['olli']['time_out'] = intval($_POST['olli_assistant_time_out']);
  $Config['virtual_assistant']['olli']['voice_name'] = $_POST['olli_assistant_voice_name'];
  $Config['virtual_assistant']['olli']['password'] = $_POST['olli_assistant_password'];
  $Config['virtual_assistant']['olli']['convert_audio_to_text']['used_for_chatbox'] = isset($_POST['olli_convert_audio_to_text_used_for_chatbox']) ? true : false;
  $Config['virtual_assistant']['olli']['convert_audio_to_text']['used_for_display_and_logs'] = isset($_POST['olli_convert_audio_to_text_used_for_display_and_logs']) ? true : false;
  $input_olli_assistant_username = trim((string)($_POST['olli_assistant_username'] ?? ''));
  if (filter_var($input_olli_assistant_username, FILTER_VALIDATE_EMAIL)) {
    $Config['virtual_assistant']['olli']['username'] = $input_olli_assistant_username;
  } elseif (preg_match('/^\d{9,10}$/', $input_olli_assistant_username)) {
    if (strlen($input_olli_assistant_username) == 10 && $input_olli_assistant_username[0] == '0') {
      $input_olli_assistant_username = substr($input_olli_assistant_username, 1);
    }
    $Config['virtual_assistant']['olli']['username'] = '+84' . $input_olli_assistant_username;
  } else {
    $Config['virtual_assistant']['olli']['username'] = trim((string)($_POST['olli_assistant_username'] ?? ''));
  }

  #Cập nhật giá trị trợ lý ảo chatgpt
  $Config['virtual_assistant']['chat_gpt']['key_chat_gpt'] = $_POST['chat_gpt_key'];
  $Config['virtual_assistant']['chat_gpt']['role_system_content'] = $_POST['chat_gpt_role_system_content'];
  $Config['virtual_assistant']['chat_gpt']['url_api'] = $_POST['chat_gpt_url_api'];
  $Config['virtual_assistant']['chat_gpt']['model'] = !empty($_POST['chat_gpt_model']) ? $_POST['chat_gpt_model'] : 'gpt-3.5-turbo';
  $Config['virtual_assistant']['chat_gpt']['active'] = isset($_POST['chat_gpt_active']) ? true : false;
  $Config['virtual_assistant']['chat_gpt']['time_out'] = intval($_POST['chat_gpt_time_out']);

  #Cập nhật trợ lý ảo zalo_assistant
  $Config['virtual_assistant']['zalo_assistant']['active'] = isset($_POST['zalo_assistant_active']) ? true : false;
  $Config['virtual_assistant']['zalo_assistant']['time_out'] = intval($_POST['zalo_assistant_time_out']);
  $Config['virtual_assistant']['zalo_assistant']['set_expiration_time'] = intval($_POST['zalo_assistant_set_expiration_time']);

  #Cập nhật trợ lý ảo Difi AI
  $Config['virtual_assistant']['dify_ai']['active'] = isset($_POST['dify_ai_active']) ? true : false;
  $Config['virtual_assistant']['dify_ai']['session_chat_conversation'] = isset($_POST['dify_ai_session_chat']) ? true : false;
  $Config['virtual_assistant']['dify_ai']['time_out'] = intval($_POST['dify_ai_time_out']);
  $Config['virtual_assistant']['dify_ai']['api_key'] = $_POST['dify_ai_key'];
  $Config['virtual_assistant']['dify_ai']['user_id'] = $_POST['dify_ai_user_id'];

  #Cập nhật trợ lý ảo custom assistant customize_developer_assistant_active
  $Config['virtual_assistant']['customize_developer_assistant']['active'] = isset($_POST['customize_developer_assistant_active']) ? true : false;

  #Cập nhật Streaming
  $Config['api']['streaming_server']['active'] = isset($_POST['streming_active']) ? true : false;
  $Config['api']['streaming_server']['connection_protocol'] = $_POST['streaming_server_connection_protocol'];

  #Cập nhật UDP Streaming


  #Cập nhật Socket Streaming
  $Config['api']['streaming_server']['protocol']['socket']['port'] = intval($_POST['port_server_socket_streaming_audio']);
  $Config['api']['streaming_server']['protocol']['socket']['maximum_recording_time'] = intval($_POST['socket_maximum_recording_time']);
  $Config['api']['streaming_server']['protocol']['socket']['maximum_client_connected'] = intval($_POST['socket_maximum_client_connected']);
  $Config['api']['streaming_server']['protocol']['socket']['source_stt'] = $_POST['socket_source_stt'];
  $rawSocketWakeup = isset($_POST['socket_select_wakeup']) ? trim((string)$_POST['socket_select_wakeup']) : '';
  if (in_array($rawSocketWakeup, ['porcupine', 'snowboy', 'microwakeword'], true)) {
    $Config['api']['streaming_server']['protocol']['socket']['select_wakeup'] = $rawSocketWakeup;
  }
  $Config['api']['streaming_server']['protocol']['socket']['data_client_name'] = $_POST['socket_server_data_client_name'];
  $Config['api']['streaming_server']['protocol']['socket']['client_conversation_mode'] = isset($_POST['socket_client_conversation_mode']) ? true : false;

  #Cập nhật Ưu tiên trợ lý ảo prioritize_virtual_assistants (chuẩn hóa 5 vị trí Top 1..Top 5 & tự động khử trùng lặp):
  $allowedPriorityAssistants = [
    'default_assistant',
    'olli',
    'google_gemini',
    'groq_ai',
    'openai_compat',
    'chat_gpt',
    'zalo_assistant',
    'dify_ai',
    'xiaozhi',
    'dev_ai_engine',
    'customize_developer_assistant',
  ];
  $cleanPriorityAssistants = [];
  $seenPriorityAssistants = [];
  for ($vaIdx = 1; $vaIdx <= 5; $vaIdx++) {
    $rawVa = isset($_POST['virtual_assistant_priority' . $vaIdx]) ? trim((string)$_POST['virtual_assistant_priority' . $vaIdx]) : '';
    if ($rawVa !== '' && in_array($rawVa, $allowedPriorityAssistants, true) && !isset($seenPriorityAssistants[$rawVa])) {
      $seenPriorityAssistants[$rawVa] = true;
      $cleanPriorityAssistants[] = $rawVa;
    } else {
      $cleanPriorityAssistants[] = '';
    }
  }
  $Config['virtual_assistant']['prioritize_virtual_assistants'] = $cleanPriorityAssistants;

  #Cache trợ lý ảo:
  $Config['virtual_assistant']['cache_active'] = isset($_POST['virtual_assistant_cache_active']) ? true : false;

  #Cập nhật sao lưu trương trình VBot
  $Config['backup_upgrade']['advanced_settings']['restart_vbot'] = isset($_POST['restart_vbot_upgrade']) ? true : false;
  $Config['backup_upgrade']['advanced_settings']['rollback_program_on_start_failure'] = isset($_POST['rollback_program_on_start_failure']) ? true : false;
  $Config['backup_upgrade']['advanced_settings']['automatically_check_for_updates'] = isset($_POST['automatically_check_for_updates']) ? true : false;
  $Config['backup_upgrade']['advanced_settings']['sound_notification'] = isset($_POST['sound_notification_backup_upgrade']) ? true : false;
  $Config['backup_upgrade']['advanced_settings']['refresh_page_ui'] = isset($_POST['refresh_page_ui_backup_upgrade']) ? true : false;

  #Cập nhật sao lưu Vbot cài đặt Config.json
  $Config['backup_upgrade']['config_json']['active'] = isset($_POST['backup_config_json_active']) ? true : false;
  $Config['backup_upgrade']['config_json']['limit_backup_files'] = intval($_POST['limit_backup_files_config_json']);
  $Config['backup_upgrade']['config_json']['backup_path'] = $_POST['backup_path_config_json'];
  $Config['backup_upgrade']['vbot_program']['backup']['backup_to_cloud']['google_drive'] = isset($_POST['backup_vbot_google_drive']) ? true : false;
  $Config['backup_upgrade']['vbot_program']['backup']['limit_backup_files'] = intval($_POST['backup_upgrade_vbot_limit_backup_files']);

  #Cập nhật sao lưu Custom Home Assistant
  $Config['backup_upgrade']['custom_home_assistant']['active'] = isset($_POST['custom_home_assistant_active']) ? true : false;
  $Config['backup_upgrade']['custom_home_assistant']['limit_backup_files'] = intval($_POST['limit_backup_custom_home_assistant']);
  $Config['backup_upgrade']['custom_home_assistant']['backup_path'] = $_POST['backup_path_custom_home_assistant'];

  #Cập nhật sao lưu lời nhắc, thông báo Scheduler
  $Config['backup_upgrade']['scheduler']['active'] = isset($_POST['backup_scheduler_active']) ? true : false;
  $Config['backup_upgrade']['scheduler']['limit_backup_files'] = intval($_POST['limit_backup_scheduler']);
  $Config['backup_upgrade']['scheduler']['backup_path'] = $_POST['backup_path_scheduler'];

  #Cập nhật  Chương trình Vbot
  $Config['backup_upgrade']['vbot_program']['upgrade']['backup_before_updating'] = isset($_POST['make_a_backup_before_updating_vbot']) ? true : false;

  #Câu Phản Hồi
  $Config['smart_config']['smart_wakeup']['wakeup_reply']['active'] = isset($_POST['wakeup_reply_active']) ? true : false;

  #broadlink
  $Config['broadlink']['remote']['active'] = isset($_POST['broadlink_remote_active']) ? true : false;
  $Config['broadlink']['remote']['minimum_threshold'] = floatval($_POST['broadlink_remote_minimum_threshold']);
  #IR nội bộ Raspberry Pi
  if (!isset($Config['internal_ir'])) $Config['internal_ir'] = [];
  $postedInternalIrTxGpio = filter_var($_POST['internal_ir_tx_gpio'] ?? ($Config['internal_ir']['tx_gpio'] ?? 17), FILTER_VALIDATE_INT);
  if ($postedInternalIrTxGpio === false) $postedInternalIrTxGpio = (int)($Config['internal_ir']['tx_gpio'] ?? 17);
  $respeakerOwnsInternalIrTxGpio = empty($Config['rp2040']['ir']) && !empty($Config['smart_config']['button_active']['active'])
    && ($Config['smart_config']['button_active']['button_type'] ?? '') === 'respeaker_2_mic_pi_hat_v1_0'
    && (int)$postedInternalIrTxGpio === 17;
  if (!$respeakerOwnsInternalIrTxGpio || isset($_POST['internal_ir_tx_active'])) {
    $Config['internal_ir']['tx_active'] = isset($_POST['internal_ir_tx_active']);
  }
  $Config['internal_ir']['rx_active'] = isset($_POST['internal_ir_rx_active']);
  $Config['internal_ir']['rx_control_active'] = $Config['internal_ir']['rx_active'] && isset($_POST['internal_ir_rx_control_active']);
  $internalIrMatchThreshold = filter_var($_POST['internal_ir_receive_match_threshold'] ?? null, FILTER_VALIDATE_FLOAT);
  $internalIrMatchMargin = filter_var($_POST['internal_ir_receive_match_margin'] ?? null, FILTER_VALIDATE_FLOAT);
  $internalIrMinimumPulses = filter_var($_POST['internal_ir_receive_minimum_pulses'] ?? null, FILTER_VALIDATE_INT);
  $internalIrDebounceMs = filter_var($_POST['internal_ir_receive_debounce_ms'] ?? null, FILTER_VALIDATE_INT);
  $internalIrTxRxGuardMs = filter_var($_POST['internal_ir_tx_rx_guard_ms'] ?? null, FILTER_VALIDATE_INT);
  if ($internalIrMatchThreshold === false || $internalIrMatchThreshold < 0.4 || $internalIrMatchThreshold > 0.99) {
      $messages[] = '- Ngưỡng khớp mã IR phải từ 0.40 đến 0.99';
      $internalIrMatchThreshold = floatval($Config['internal_ir']['receive_match_threshold'] ?? 0.92);
  }
  if ($internalIrMatchMargin === false || $internalIrMatchMargin < 0 || $internalIrMatchMargin > 0.30) {
      $messages[] = '- Khoảng cách phân biệt mã IR phải từ 0.00 đến 0.30';
      $internalIrMatchMargin = floatval($Config['internal_ir']['receive_match_margin'] ?? 0.06);
  }
  if ($internalIrMinimumPulses === false || $internalIrMinimumPulses < 7 || $internalIrMinimumPulses > 500) {
      $messages[] = '- Số xung IR tối thiểu phải từ 7 đến 500';
      $internalIrMinimumPulses = intval($Config['internal_ir']['receive_minimum_pulses'] ?? 20);
  }
  if ($internalIrDebounceMs === false || $internalIrDebounceMs < 100 || $internalIrDebounceMs > 3000) {
      $messages[] = '- Thời gian chống lặp IR phải từ 100 đến 3000 mili giây';
      $internalIrDebounceMs = intval($Config['internal_ir']['receive_debounce_ms'] ?? 450);
  }
  if ($internalIrTxRxGuardMs === false || $internalIrTxRxGuardMs < 0 || $internalIrTxRxGuardMs > 3000) {
      $messages[] = '- Thời gian tạm khóa mắt thu sau khi phát IR phải từ 0 đến 3000 mili giây';
      $internalIrTxRxGuardMs = intval($Config['internal_ir']['tx_rx_guard_ms'] ?? 500);
  }
  $Config['internal_ir']['receive_match_threshold'] = round($internalIrMatchThreshold, 2);
  $Config['internal_ir']['receive_match_margin'] = round($internalIrMatchMargin, 2);
  $Config['internal_ir']['receive_minimum_pulses'] = $internalIrMinimumPulses;
  $Config['internal_ir']['receive_debounce_ms'] = $internalIrDebounceMs;
  $Config['internal_ir']['tx_rx_guard_ms'] = $internalIrTxRxGuardMs;
  unset($Config['internal_ir']['active']);
  $Config['internal_ir']['backend'] = 'ir_ctl';
  if (empty($Config['rp2040']['ir'])) {
    $internalIrTxGpio = filter_var($_POST['internal_ir_tx_gpio'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 27]]);
    $internalIrRxGpio = filter_var($_POST['internal_ir_rx_gpio'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 27]]);
    if ($internalIrTxGpio === false || $internalIrRxGpio === false || $internalIrTxGpio === $internalIrRxGpio || $internalIrTxGpio === 10 || $internalIrRxGpio === 10) {
        $messages[] = '- GPIO phát/thu IR phải thuộc BCM 0-27, không trùng nhau và không được dùng GPIO10 vì GPIO10 đang điều khiển LED';
        $internalIrTxGpio = intval($Config['internal_ir']['tx_gpio'] ?? 17);
        $internalIrRxGpio = intval($Config['internal_ir']['rx_gpio'] ?? 4);
    }
    $Config['internal_ir']['tx_gpio'] = $internalIrTxGpio;
    $Config['internal_ir']['rx_gpio'] = $internalIrRxGpio;
    $Config['internal_ir']['tx_device'] = '/dev/lirc0';
    $Config['internal_ir']['rx_device'] = '/dev/lirc1';
  }

  #Cập nhật giao diện vbot
  $Config['backup_upgrade']['web_interface']['upgrade']['backup_before_updating'] = isset($_POST['make_a_backup_before_updating_interface']) ? true : false;

  #Cập nhật bỏ qua file, thư mục không cần sao lưu trương trình vbot
  $Backup_Upgrade_VBot_Exclude_Files_Folder = $_POST['backup_upgrade_vbot_exclude_files_folder'];
  $exclude_FilesFolder_Vbot_backup_upgrade = array_filter(array_map('trim', explode("\n", $Backup_Upgrade_VBot_Exclude_Files_Folder)));
  #Lưu dữ liệu
  $Config['backup_upgrade']['vbot_program']['backup']['exclude_files_folder'] = $exclude_FilesFolder_Vbot_backup_upgrade;

  #Cập nhật bỏ qua định dạng tệp tin không cần sao lưu trương trình Vbot
  $Backup_Upgrade_VBot_exclude_file_Format = $_POST['backup_upgrade_vbot_exclude_file_format'];
  $excludefile_Format_Vbot_backup_upgrade = array_filter(array_map('trim', explode("\n", $Backup_Upgrade_VBot_exclude_file_Format)));
  #Lưu dữ liệu
  $Config['backup_upgrade']['vbot_program']['backup']['exclude_file_format'] = $excludefile_Format_Vbot_backup_upgrade;

  #Cập nhật: giữ lại tệp, thư mục không cho cập nhật chương trình vbot
  $vbot_program_upgrade_keep_the_file_folder = $_POST['vbot_program_upgrade_keep_the_file_folder'];
  $vbot_program_upgrade_keep_the_file_folder_tuyen = array_filter(array_map('trim', explode("\n", $vbot_program_upgrade_keep_the_file_folder)));
  #Lưu dữ liệu
  $Config['backup_upgrade']['vbot_program']['upgrade']['keep_file_directory'] = $vbot_program_upgrade_keep_the_file_folder_tuyen;

  #Cập nhật: giữ lại tệp, thư mục không cho cập nhật Giao diện vbot
  $vbot_web_interface_upgrade_keep_the_file_folder = $_POST['vbot_web_interface_upgrade_keep_the_file_folder'];
  $vbot_web_interface_upgrade_keep_the_file_folder_tuyen = array_filter(array_map('trim', explode("\n", $vbot_web_interface_upgrade_keep_the_file_folder)));
  #Lưu dữ liệu
  $Config['backup_upgrade']['web_interface']['upgrade']['keep_file_directory'] = $vbot_web_interface_upgrade_keep_the_file_folder_tuyen;

  #Cập nhật sao lưu Giao diện Web UI
  $Config['backup_upgrade']['web_interface']['backup']['backup_to_cloud']['google_drive'] = isset($_POST['backup_web_interface_google_drive']) ? true : false;
  $Config['backup_upgrade']['web_interface']['backup']['limit_backup_files'] = intval($_POST['backup_web_interface_limit_backup_files']);

  #Cập nhật bỏ qua file, thư mục không cần sao lưu Giao diện vbot
  $Backup_Web_Interface_Exclude_Files_Folder = $_POST['backup_upgrade_web_interface_exclude_files_folder'];
  $exclude_FilesFolder_Web_Interface_backup_upgrade = array_filter(array_map('trim', explode("\n", $Backup_Web_Interface_Exclude_Files_Folder)));
  #Lưu dữ liệu
  $Config['backup_upgrade']['web_interface']['backup']['exclude_files_folder'] = $exclude_FilesFolder_Web_Interface_backup_upgrade;

  #Cập nhật bỏ qua định dạng tệp tin không cần sao lưu giao diện Vbot
  $Backup_Upgrade_web_interface_exclude_file_Format = $_POST['backup_upgrade_web_interface_exclude_file_format'];
  $excludefile_Format_web_interface_backup_upgrade = array_filter(array_map('trim', explode("\n", $Backup_Upgrade_web_interface_exclude_file_Format)));
  #Lưu dữ liệu
  $Config['backup_upgrade']['web_interface']['backup']['exclude_file_format'] = $excludefile_Format_web_interface_backup_upgrade;

  #Cập nhật bật tắt Kích hoạt radio
  $Config['media_player']['radio']['active'] = isset($_POST['radio_active']) ? true : false;

  #Cập nhật bật tắt kích hoạt đọc báo, tin tức
  $Config['media_player']['news_paper']['active'] = isset($_POST['news_paper_active']) ? true : false;

  #Chỉ cập nhật cấu hình Encoder khi loại nút Encoder Rotary đang được chọn;
  #các khu vực đang ẩn/disable không gửi POST nên phải giữ nguyên cấu hình cũ.
  $encoderButtonType = (string)($_POST['button_type'] ?? ($Config['smart_config']['button_active']['button_type'] ?? 'touch_low'));
  if ($encoderButtonType === 'encoder_rotary') {
    $encoderConfig =& $Config['smart_config']['button_active']['encoder_rotary'];
    $encoderConfig['long_press_gpio_sw'] = is_array($encoderConfig['long_press_gpio_sw'] ?? null) ? $encoderConfig['long_press_gpio_sw'] : [];
    $encoderConfig['double_press_gpio_sw'] = is_array($encoderConfig['double_press_gpio_sw'] ?? null) ? $encoderConfig['double_press_gpio_sw'] : [];
    $encoderConfig['long_press_gpio_sw']['active'] = isset($_POST['ncoder_rotary_long_press_active']);
    $encoderConfig['rotating_show_logs'] = isset($_POST['encoder_rotating_show_logs']);
    foreach (['gpio_clk'=>'encoder_rotary_gpio_clk','gpio_dt'=>'encoder_rotary_gpio_dt','gpio_sw'=>'encoder_rotary_gpio_ws',
              'rotating_step'=>'encoder_rotary_gpio_step','bounce_time_gpio_sw'=>'encoder_rotary_bounce_time_sw'] as $configKey=>$postKey) {
      if (isset($_POST[$postKey]) && is_numeric($_POST[$postKey])) $encoderConfig[$configKey] = (int)$_POST[$postKey];
    }
    if (isset($_POST['encoder_rotary_action_gpio_sw'])) $encoderConfig['action_gpio_sw'] = (string)$_POST['encoder_rotary_action_gpio_sw'];
    if (isset($_POST['encoder_rotary_long_press_duration']) && is_numeric($_POST['encoder_rotary_long_press_duration'])) {
      $encoderConfig['long_press_gpio_sw']['duration'] = (int)$_POST['encoder_rotary_long_press_duration'];
    }
    $encoderConfig['long_press_gpio_sw']['action_gpio_sw'] = $_POST['encoder_rotary_long_press_action_gpio_sw'] ?? ($encoderConfig['long_press_gpio_sw']['action_gpio_sw'] ?? 'mic');
    if (isset($_POST['encoder_rotary_long_press'])) {
      $encoderConfig['long_press_gpio_sw']['actions_by_state'] = vbotSaveStateActions($Config, $_POST['encoder_rotary_long_press']['actions_by_state'] ?? []);
    }
    $encoderConfig['double_press_gpio_sw']['active'] = isset($_POST['encoder_rotary_double_press_active']);
    $encoderDoublePressInterval = intval($_POST['encoder_rotary_double_press_interval_ms'] ?? ($encoderConfig['double_press_gpio_sw']['interval_ms'] ?? 200));
    $encoderConfig['double_press_gpio_sw']['interval_ms'] = max(50, min(1000, $encoderDoublePressInterval));
    $encoderConfig['double_press_gpio_sw']['action'] = vbotNormalizeButtonAction($Config, $_POST['encoder_rotary_double_press_action'] ?? ($encoderConfig['double_press_gpio_sw']['action'] ?? 'vbot_action:none'));
    if (isset($_POST['encoder_rotary_double_press'])) {
      $encoderConfig['double_press_gpio_sw']['actions_by_state'] = vbotSaveStateActions($Config, $_POST['encoder_rotary_double_press']['actions_by_state'] ?? []);
    }
    unset($encoderConfig);
  }

  #Cập nhật Custom Skill active
  $Config['developer_customization']['active'] = isset($_POST['developer_customization_active']) ? true : false;
  $Config['developer_customization']['if_custom_skill_can_not_handle']['vbot_processing'] = isset($_POST['developer_customization_vbot_processing']) ? true : false;

  #lệnh điều khiển hệ thống System
  $Config['voice_command_system']['active'] = isset($_POST['voice_command_system_active']) ? true : false;
  $Config['voice_command_system']['minimum_result_threshold'] = floatval($_POST['voice_command_system_threshold']);

  #Cập Nhật STT Google Cloud V2
  $Config['smart_config']['smart_wakeup']['speak_to_text']['stt_ggcloud']['stt_ggcloud_v2']['recognizer_id'] = $_POST['stt_ggcloud_v2_recognizer_id'];
  $Config['smart_config']['smart_wakeup']['speak_to_text']['stt_ggcloud']['stt_ggcloud_v2']['time_out'] = intval($_POST['stt_ggcloud_v2_time_out']);
  $Config['smart_config']['smart_wakeup']['speak_to_text']['stt_ggcloud']['stt_ggcloud_v2']['model'] = $_POST['stt_ggcloud_v2_model'];

  #Cập nhật lịch, lời nhắc, thông báo
  if (isset($_POST['voice_routines_setting_present'])) {
    $Config['voice_routines']['mqtt_events'] = isset($_POST['routine_mqtt']);
    if (isset($_POST['listening_duck'],$_POST['music_ceiling'])) {
        $Config['listening']['duck_percent']=max(0,min(100,(int)$_POST['listening_duck']));
        $Config['listening']['music_ceiling']=max(0,min(100,(int)$_POST['music_ceiling']));
        $Config['listening']['tts_ceiling']=max(0,min(100,(int)($_POST['tts_ceiling']??100)));
        $Config['memory_per_speaker']=isset($_POST['memory_per_speaker']);
        $Config['ai_compat_only']=isset($_POST['ai_compat_only']);
        if (isset($_POST['assistant_rooms'])) {
            $styles = [];
            foreach (explode("\n",(string)$_POST['assistant_rooms']) as $line) {
                $pair = explode("=", $line, 2);
                if (count($pair) === 2 && trim($pair[0]) !== '' && trim($pair[1]) !== '') $styles[trim($pair[0])] = trim($pair[1]);
            }
            $Config['assistant_profiles']['rooms']=(object)$styles;
        }
        $Config['assistant_profiles']['default']=trim((string)($_POST['assistant_style']??''));
    }
    $Config['voice_routines']['active'] = isset($_POST['voice_routines_active']) ? true : false;
    $Config['voice_routines']['minimum_threshold'] = max(0.1,min(1.0,floatval($_POST['voice_routines_minimum_threshold']??($Config['voice_routines']['minimum_threshold']??0.90))));
  }
  $Config['schedule']['active'] = isset($_POST['schedule_active']) ? true : false;
  $Config['schedule']['auto_delete_completed_voice_control'] = isset($_POST['schedule_auto_delete_completed_voice_control']);
  #Cập nhật xử lý lỗi
  $Config['smart_config']['auto_restart_program_error'] = isset($_POST['auto_restart_program_error']) ? true : false;
  $Config['smart_config']['fix_time_sync_error'] = isset($_POST['fix_time_sync_error']) ? true : false;

  #Cập nhật XiaoZhi AI
  $Config['xiaozhi']['active'] = isset($_POST['xiaozhi_ai_active']) ? true : false;
  $Config['xiaozhi']['mcp_system_control'] = isset($_POST['xiaozhi_ai_mcp_system']) ? true : false;
  $Config['xiaozhi']['fake_mac']['active'] = isset($_POST['xiaozhi_fakemac_active']) ? true : false;
  $Config['xiaozhi']['fake_mac']['address'] = $_POST['xiaozhi_mac_fake'];
  $Config['xiaozhi']['version_active'] = $_POST['xiaozhi_version_active'];
  $Config['xiaozhi']['start_the_protocol'] = $_POST['xiaozhi_start_the_protocol'];
  $Config['xiaozhi']['auto_reconnect'] = isset($_POST['xiaozhi_auto_reconnect']) ? true : false;
  $xiaozhiInputMode = strtolower(trim($_POST['xiaozhi_assistant_input_mode'] ?? 'audio'));
  $Config['xiaozhi']['assistant_input_mode'] = in_array($xiaozhiInputMode, ['audio', 'text', 'auto'], true) ? $xiaozhiInputMode : 'audio';
  $Config['xiaozhi']['assistant_text_max_length'] = max(1, min(10000, intval($_POST['xiaozhi_assistant_text_max_length'] ?? 12)));
  $Config['xiaozhi']['assistant_pcm_frame_delay_ms'] = max(0.0, min(60.0, floatval($_POST['xiaozhi_assistant_pcm_frame_delay_ms'] ?? 5)));
  $Config['xiaozhi']['tts_time_out'] = intval($_POST['xiaozhi_tts_time_out']);
  $Config['xiaozhi']['reconnection_timeout'] = intval($_POST['xiaozhi_reconnection_timeout']);
  $Config['xiaozhi']['tts_stream_silence_time'] = intval($_POST['xiaozhi_tts_stream_silence_time']);
  $Config['xiaozhi']['time_out_output_stream'] = floatval($_POST['xiaozhi_time_out_output_stream']);
  $Config['xiaozhi']['pcm_output_gain'] = max(0.0, min(4.0, floatval($_POST['xiaozhi_pcm_output_gain'] ?? 1.0)));
  $oldXiaozhiOtaUrl = rtrim((string)($Config['xiaozhi']['system_options']['network']['ota_version_url'] ?? ''), '/') . '/';
  $newXiaozhiOtaUrl = rtrim(trim((string)($_POST['xiaozhi_ota_version_url'] ?? '')), '/') . '/';
  $Config['xiaozhi']['system_options']['network']['ota_version_url'] = $newXiaozhiOtaUrl;
  if ($oldXiaozhiOtaUrl !== $newXiaozhiOtaUrl) {
    // Bắt buộc lần khởi động sau lấy lại endpoint/token từ OTA mới.
    $Config['xiaozhi']['system_options']['network']['ota_config_source'] = '';
  }
  foreach (['speaker_groups','speaker_rooms'] as $mapKey) {
    if (!isset($_POST[$mapKey])) continue;
    $rawMap=$_POST[$mapKey];
    $map=is_string($rawMap) && strlen($rawMap)<=16384 ? json_decode($rawMap) : null;
    $valid=is_object($map) && count((array)$map)<=64;
    if ($valid) foreach ($map as $name=>$entry) {
      if (trim((string)$name)==='' || strlen((string)$name)>320) { $valid=false; break; }
      $values=$mapKey==='speaker_groups'?$entry:[$entry];
      if (!is_array($values) || !$values || count($values)>32) { $valid=false; break; }
      foreach ($values as $v) {
        if (!is_string($v) || trim($v)==='' || strlen($v)>320) { $valid=false; break 2; }
      }
    }
    if ($valid) $Config[$mapKey]=$map;
    else $messages[]='- Dữ liệu '.$mapKey.' không hợp lệ. Đã giữ cấu hình cũ.';
  }
  $speakerLocationError=vbotSpeakerLocationUpdate($Config,$_POST);
  if ($speakerLocationError!==null) $messages[]='- '.$speakerLocationError;
  #Cập nhật chế độ chạy toàn bộ chương trình
  $Config['launch_source'] = !empty($_POST['launch_source']) ? $_POST['launch_source'] : 'VBot_Assistant';
  #Cập nhật cấu hình processing_pipeline (Chế độ xử lý dữ liệu AI / VBot theo từ khóa)
  if (!isset($Config['processing_pipeline']) || !is_array($Config['processing_pipeline'])) {
    $Config['processing_pipeline'] = [];
  }
  $pipelineMode = isset($_POST['processing_pipeline_mode']) ? trim((string)$_POST['processing_pipeline_mode']) : 'vbot';
  if (!in_array($pipelineMode, ['vbot', 'ai'], true)) {
    $pipelineMode = 'vbot';
  }
  $pipelineAiProvider = isset($_POST['processing_pipeline_ai_provider']) ? trim((string)$_POST['processing_pipeline_ai_provider']) : 'gemini_ai';
  if (!in_array($pipelineAiProvider, ['gemini_ai', 'groq_ai', 'openai_compat', 'dev_ai_engine'], true)) {
    $pipelineAiProvider = 'gemini_ai';
  }
  $Config['processing_pipeline']['mode'] = $pipelineMode;
  $Config['processing_pipeline']['ai_provider'] = $pipelineAiProvider;
  $Config['processing_pipeline']['fallback_to_vbot_on_error'] = isset($_POST['processing_pipeline_fallback']);
  $Config['processing_pipeline']['web_search_active'] = isset($_POST['processing_pipeline_web_search']);
  $Config['processing_pipeline']['ai_memory_active'] = isset($_POST['processing_pipeline_ai_memory']);
  $Config['processing_pipeline']['ai_knowledge_active'] = isset($_POST['processing_pipeline_ai_knowledge']);
  $Config['processing_pipeline']['ai_knowledge_vector_active'] = isset($_POST['processing_pipeline_ai_knowledge_vector']);
  $Config['processing_pipeline']['ai_vision_active'] = isset($_POST['processing_pipeline_ai_vision']);
  $visionUsbDev = trim((string)($_POST['processing_pipeline_ai_vision_usb_device'] ?? '/dev/video0'));
  if ($visionUsbDev === '' || !preg_match('/^\/dev\/[A-Za-z0-9._\/-]+$/', $visionUsbDev)) {
    $visionUsbDev = '/dev/video0';
  }
  $Config['processing_pipeline']['ai_vision_usb_device'] = $visionUsbDev;
  $Config['processing_pipeline']['intent_cache_active'] = isset($_POST['processing_pipeline_intent_cache']);
  $Config['processing_pipeline']['face_display_sse_active'] = isset($_POST['processing_pipeline_face_display_sse']);
  #Cập nhật locale keyword; dữ liệu chỉ được áp dụng sau khi restart VBot
  $keywordLocale = str_replace('_', '-', trim((string)($_POST['keyword_language_primary'] ?? 'vi-VN')));
  if (!preg_match('/^[A-Za-z]{2,3}(?:-[A-Za-z0-9]{2,8})?$/', $keywordLocale)) {
    $messages[] = '- Locale keyword không hợp lệ, giữ nguyên cấu hình hiện tại';
  } else {
    if (!isset($Config['language']) || !is_array($Config['language'])) {
      $Config['language'] = [];
    }
    $Config['language']['primary'] = $keywordLocale;
    $Config['language']['fallback'] = 'vi-VN';
  }

  ##############################################
  //Cập nhật radio_data từ POST
  $updated_radio_data = [];
  foreach ($_POST as $key => $value) {
    if (strpos($key, 'radio_name_') === 0) {
      $index = str_replace('radio_name_', '', $key);
      $link_key = 'radio_link_' . $index;
      if (isset($_POST[$link_key]) && !empty(trim($_POST[$key])) && !empty(trim($_POST[$link_key]))) {
        $updated_radio_data[] = [
          "name" => $_POST[$key],
          "link" => $_POST[$link_key]
        ];
      }
    }
  }
  // Lưu dữ liệu radio đã cập nhật vào cấu hình
  $Config['media_player']['radio_data'] = $updated_radio_data;
  ##########################################

  //Cập nhật newspaper
  $updated_news_paper_data = [];
  foreach ($_POST as $key_newspaper => $value) {
    if (strpos($key_newspaper, 'newspaper_name_') === 0) {
      $index = str_replace('newspaper_name_', '', $key_newspaper);
      $link_key_newspaper = 'newspaper_link_' . $index;
      if (isset($_POST[$link_key_newspaper]) && !empty(trim($_POST[$key_newspaper])) && !empty(trim($_POST[$link_key_newspaper]))) {
        $updated_news_paper_data[] = [
          "name" => $_POST[$key_newspaper],
          "link" => $_POST[$link_key_newspaper]
        ];
      }
    }
  }
  // Lưu dữ liệu radio đã cập nhật vào cấu hình
  $Config['media_player']['news_paper_data'] = $updated_news_paper_data;

  $tokenErrors = [];
  $tokenFields = [
    ['tts_ggcloud_json_file_token', $tts_token_google_cloud, 'TTS Google Cloud']
  ];
  $selectedStt = $_POST['stt_select'] ?? '';
  if ($selectedStt === 'stt_ggcloud') {
    $tokenFields[] = ['stt_ggcloud_json_file_token', $stt_token_google_cloud, 'STT Google Cloud V1'];
  } elseif ($selectedStt === 'stt_ggcloud_v2') {
    $tokenFields[] = ['stt_ggcloud_v2_json_file_token', $stt_token_google_cloud, 'STT Google Cloud V2'];
  }
  foreach ($tokenFields as [$field, $path, $label]) {
    if (!isset($_POST[$field])) continue;
    $value = $_POST[$field];
    if (is_string($value) && trim($value) === '') continue;
    if (!is_string($value) || !is_object(json_decode($value))) {
      $tokenErrors[] = "Token $label phải là một đối tượng JSON hợp lệ.";
      continue;
    }
    $value = trim(str_replace("\r\n", "\n", $value));
    $previous = @file_get_contents($path);
    if ($previous !== false && trim(str_replace("\r\n", "\n", $previous)) === $value) continue;
    if (!vbotAtomicWriteFile($path, $value, 'token '.$label)) {
      $tokenErrors[] = "Không thể lưu token $label.";
    }
  }
  foreach ($tokenErrors as $error) $messages[] = 'Lỗi: '.$error;
  $configSaved = $aec3ConfigError==='' && $lanConfigError==='' && vbotConfigWriteJson($Config_filePath, $Config, 'Config.json');
  if ($configSaved) {
    $messages[] = $tokenErrors ? 'Đã lưu Config.json nhưng chưa lưu đủ token Google Cloud.' : 'Cấu hình đã được lưu thành công!';
    if (isset($_POST['speaker_eq_present']) && !empty($Config['media_player']['equalizer']['active'])) {
      try {
        require_once __DIR__.'/includes/EqualizerRuntime.php';
        vbotEQEnsureRuntime($Config_filePath,$ssh_host,$ssh_port,$ssh_user,$ssh_password);
      } catch (Throwable $error) {
        $messages[] = 'Đã lưu cấu hình EQ nhưng chưa kích hoạt được đường âm thanh: '.$error->getMessage();
        error_log('[EQ Runtime] '.$error->getMessage());
      }
    }
  } else {
    $saveFailureReasons = [];
    if ($aec3ConfigError !== '') $saveFailureReasons[] = 'Cấu hình audio: '.$aec3ConfigError;
    if ($lanConfigError !== '') $saveFailureReasons[] = 'Cấu hình cuộc gọi LAN: '.$lanConfigError;
    if ($aec3ConfigError === '' && $lanConfigError === '') $saveFailureReasons[] = 'Không ghi/gộp được Config.json; xem log PHP Config ERROR ngay trước dòng này để biết nguyên nhân chi tiết.';
    error_log('[PHP Config ERROR] Lưu Config.json thất bại: '.implode(' | ', $saveFailureReasons), 0);
    $messages[] = "Đã xảy ra lỗi khi lưu cấu hình";
  }

  #Đồng thời Restart VBot nếu được nhấn
  if ($configSaved && !$tokenErrors && $_POST['all_config_save'] === 'and_restart_VBot') {
    $CMD = "systemctl --user restart VBot_Offline.service";
    if (!function_exists('ssh2_connect')) {
      $messages[] = 'Không thể khởi động lại VBot vì PHP chưa cài extension SSH2.';
      error_log('[PHP Config ERROR] Không thể restart VBot: PHP SSH2 extension không khả dụng', 0);
      $connection = false;
    } else {
      $connection = @ssh2_connect($ssh_host, $ssh_port);
    }
    if ($connection) {
      if (@ssh2_auth_password($connection, $ssh_user, $ssh_password)) {
        $stream = @ssh2_exec($connection, $CMD);
        if (is_resource($stream)) {
          stream_set_blocking($stream, true);
          $output = stream_get_contents(ssh2_fetch_stream($stream, SSH2_STREAM_STDIO));
          $messages[] = 'Đang Khởi Động Lại Chương Trình VBot';
        } else {
          $messages[] = 'Không thể gửi lệnh khởi động lại VBot.';
          error_log('[PHP Config ERROR] ssh2_exec không thể chạy lệnh restart VBot', 0);
        }
      } else {
        $messages[] = 'Xác thực SSH không thành công.';
      }
    } elseif (function_exists('ssh2_connect')) {
      $messages[] = 'Không thể kết nối tới máy chủ SSH';
    }
  }
}

#########################
#Lưu các giá trị cấu hình chi tiết trong hotword Snowboy
if (isset($_POST['save_hotword_snowboy'])) {
  $updatedConfig = [];
  foreach ($_POST as $key => $value) {
    if (strpos($key, 'snowboy_file_name_') === 0) {
      $index = str_replace('snowboy_file_name_', '', $key);
      $active_key = 'snowboy_active_' . $index;
      $sensitive_key = 'snowboy_sensitive_' . $index;
      $active = isset($_POST[$active_key]) && $_POST[$active_key] === 'on';
      $file_name = isset($_POST[$key]) ? $_POST[$key] : '';
	  $sensitive = (isset($_POST[$sensitive_key]) && $_POST[$sensitive_key] !== '') ? floatval($_POST[$sensitive_key]) : 0.5;
      if ($file_name !== '') {
        $updatedConfig[] = [
          "active" => $active,
          "file_name" => $file_name,
          "sensitive" => $sensitive
        ];
      }
    }
  }
  $Config['smart_config']['smart_wakeup']['hotword']['snowboy'] = $updatedConfig;
  if (vbotConfigWriteJson($Config_filePath, $Config, 'Config.json - Hotword Snowboy')) {
    $messages[] = 'Cập nhật các giá trị trong Hotword Snowboy thành công';
  } else {
    $messages[] = 'Không thể lưu cấu hình Hotword Snowboy';
  }
}

function vbotParseMicroWakeWordPost(array $post, string $modelsDir): array {
  $updatedConfig = [];
  $seenNames = [];
  $modelsReal = realpath($modelsDir);
  if ($modelsReal === false) {
    return [];
  }
  foreach ($post as $key => $value) {
    if (strpos((string)$key, 'mww_file_name_') !== 0) {
      continue;
    }
    $index = substr((string)$key, strlen('mww_file_name_'));
    $rawName = trim((string)$value);
    $cleanName = str_replace('\\', '/', $rawName);
    $dotPos = strrpos($cleanName, '.');
    $stem = ($dotPos === false) ? '' : substr($cleanName, 0, $dotPos);
    $ext = ($dotPos === false) ? '' : strtolower(substr($cleanName, $dotPos + 1));
    if (
      $cleanName === ''
      || strpos($cleanName, '/') !== false
      || strpos($cleanName, '..') !== false
      || $cleanName[0] === '.'
      || preg_match('/[\x00-\x1F\x7F<>:"|?*]/u', $cleanName)
      || $ext !== 'tflite'
      || $stem === ''
    ) {
      continue;
    }
    if (isset($seenNames[$cleanName])) {
      continue;
    }
    $resolved = realpath($modelsReal . DIRECTORY_SEPARATOR . $cleanName);
    if ($resolved === false || strpos($resolved, $modelsReal . DIRECTORY_SEPARATOR) !== 0 || !is_file($resolved)) {
      continue;
    }
    $seenNames[$cleanName] = true;
    $active_key = 'mww_active_' . $index;
    $cutoff_key = 'mww_cutoff_' . $index;
    $window_key = 'mww_window_' . $index;
    $active = isset($post[$active_key]) && $post[$active_key] === 'on';
    $cutoff = (isset($post[$cutoff_key]) && is_numeric($post[$cutoff_key])) ? floatval($post[$cutoff_key]) : 0.85;
    $cutoff = max(0.05, min(0.999, $cutoff));
    $window = (isset($post[$window_key]) && is_numeric($post[$window_key])) ? intval($post[$window_key]) : 5;
    $window = max(1, min(30, $window));
    $updatedConfig[] = [
      "active" => $active,
      "file_name" => $cleanName,
      "probability_cutoff" => $cutoff,
      "sliding_window_size" => $window
    ];
  }
  return $updatedConfig;
}

#Lưu các giá trị cấu hình chi tiết trong hotword microWakeWord
if (isset($_POST['save_hotword_microwakeword'])) {
  if (!isset($_POST['mww_table_present'])) {
    $messages[] = 'Không có dữ liệu bảng microWakeWord hợp lệ để lưu.';
  } else {
    $updatedConfig = vbotParseMicroWakeWordPost($_POST, $VBot_Offline . 'resource/microwakeword/models');
    if (empty($updatedConfig)) {
      $messages[] = 'Không tìm thấy file model microWakeWord (.tflite) hợp lệ nào để lưu.';
    } else {
      $Config['smart_config']['smart_wakeup']['hotword']['microwakeword'] = $updatedConfig;
      #Đồng bộ luôn lựa chọn nguồn wakeup & ring_buffer_microwakeword để reload trang không làm mất thay đổi vừa chọn
      if (isset($_POST['hotword_select_wakeup'])) {
        $rawSelect = trim((string)$_POST['hotword_select_wakeup']);
        if ($rawSelect === 'null' || $rawSelect === '') {
          $Config['smart_config']['smart_wakeup']['hotword']['select_wakeup'] = null;
        } elseif (in_array($rawSelect, ['porcupine', 'snowboy', 'microwakeword'], true)) {
          $Config['smart_config']['smart_wakeup']['hotword']['select_wakeup'] = $rawSelect;
        }
      }
      if (isset($_POST['ring_buffer_microwakeword']) && is_numeric($_POST['ring_buffer_microwakeword'])) {
        $Config['smart_config']['smart_wakeup']['hotword']['ring_buffer_microwakeword'] = max(1, min(30, intval($_POST['ring_buffer_microwakeword'])));
      }
      if (vbotConfigWriteJson($Config_filePath, $Config, 'Config.json - Hotword microWakeWord')) {
        $messages[] = 'Cập nhật các giá trị trong Hotword microWakeWord thành công';
        $hasActiveMww = false;
        foreach ($updatedConfig as $mwwItem) {
          if (!empty($mwwItem['active'])) { $hasActiveMww = true; break; }
        }
        if (!$hasActiveMww) {
          $messages[] = 'Lưu ý: Hiện chưa có model microWakeWord nào được bật kích hoạt.';
        }
      } else {
        $messages[] = 'Không thể lưu cấu hình Hotword microWakeWord';
      }
    }
  }
}

#Lưu các giá trị cấu hình chi tiết trong hotword Picovoice/Procupine
if (isset($_POST['save_hotword_theo_lang'])) {
  $lang = $_POST['lang_hotword_get'] ?? '';
  $Lib_modelFilePath = trim($_POST['select_file_lib_pv'] ?? '');
  $updatedConfig = [];
  if (empty($Lib_modelFilePath)) {
    $messages[] = "Lỗi, Cần chọn file thư viện Hotword .pv";
  } else {
    if ($lang !== 'eng' && $lang !== 'vi') {
      $messages[] = "Thất bại, Giá trị ngôn ngữ không có hoặc không phải là 'eng' hay 'vi'";
    } else {
      foreach ($_POST as $key => $value) {
        if (strpos($key, 'file_name_') === 0) {
          $index = str_replace('file_name_', '', $key);
          $active_key = 'active_' . $index;
          $sensitive_key = 'sensitive_' . $index;
          $active = isset($_POST[$active_key]) && $_POST[$active_key] === 'on';
          $file_name = isset($_POST[$key]) ? $_POST[$key] : '';
		  $sensitive = (isset($_POST[$sensitive_key]) && $_POST[$sensitive_key] !== '') ? floatval($_POST[$sensitive_key]) : 0.5;
          if ($file_name !== '') {
            $updatedConfig[] = [
              "active" => $active,
              "file_name" => $file_name,
              "sensitive" => $sensitive
            ];
          }
        }
      }
      $Config['smart_config']['smart_wakeup']['hotword']['porcupine'][$lang] = $updatedConfig;
      $Config['smart_config']['smart_wakeup']['hotword']['library'][$lang]['modelFilePath'] = $Lib_modelFilePath;
      if (vbotConfigWriteJson($Config_filePath, $Config, 'Config.json - Hotword Picovoice')) {
        $messages[] = 'Cập nhật các giá trị trong Hotword Picovoice/Procupine thành công';
      } else {
        $messages[] = 'Không thể lưu cấu hình Hotword Picovoice/Procupine';
      }
    }
  }
}

#Lưu các giá trị trong câu phản hồi
if (isset($_POST['save_config_wakeup_reply'])) {
  $newSoundFileList = [];
  foreach ($_POST as $key => $value) {
    if (strpos($key, 'save_wakeup_reply_file_name_') === 0) {
      $index = str_replace('save_wakeup_reply_file_name_', '', $key);
      $fileName = $_POST['save_wakeup_reply_file_name_' . $index];
      $isActive = isset($_POST['save_wakeup_reply_active_' . $index]) ? true : false;
      $newSoundFileList[] = [
        'file_name' => $fileName,
        'active' => $isActive
      ];
    }
  }
  $Config['smart_config']['smart_wakeup']['wakeup_reply']['sound_file'] = $newSoundFileList;
  $Config['smart_config']['smart_wakeup']['wakeup_reply']['active'] = isset($_POST['wakeup_reply_active']) ? true : false;
  if (vbotConfigWriteJson($Config_filePath, $Config, 'Config.json - Wakeup Reply')) {
    $messages[] = 'Cập nhật các giá trị trong Câu Phản Hồi (wakeup_reply) thành công';
  } else {
    $messages[] = 'Không thể lưu cấu hình Câu Phản Hồi (wakeup_reply)';
  }
}

#Đọc File stt và tts google cloud
if (file_exists($stt_token_google_cloud)) {
  $read_stt_token_google_cloud = file_get_contents($stt_token_google_cloud);
} else {
  $read_stt_token_google_cloud = '';
  $messages[] = 'Lỗi: File read_stt_token_google_cloud không tồn tại.';
}
if (file_exists($tts_token_google_cloud)) {
  $read_tts_token_google_cloud = file_get_contents($tts_token_google_cloud);
} else {
  $read_tts_token_google_cloud = '';
  $messages[] = 'Lỗi: File read_tts_token_google_cloud không tồn tại.';
}

#Tự Sinh HTML
function vbotConfigFieldHelp($name, $help = '') {
  if ($help !== '') return $help;
  $descriptions = [
    'audio_processing_active'=>'Bật giảm nhiễu và tự cân bằng âm lượng mic cho wake word và STT. Cần cài WebRTC 2.1; nếu không nạp được thư viện, VBot ghi lỗi và tiếp tục dùng mic gốc.',
    'audio_noise_suppression'=>'Giảm tiếng quạt và nhiễu nền trong mic. Mức cao hơn có thể làm mất chi tiết giọng nói. Chọn Tắt để đối chiếu âm thanh gốc. Mạch VBot AIO I2S = Nhẹ (low). Mạch VBot AIO WM8960 = Nhẹ (low).',
    'audio_high_pass_filter'=>'Giảm tiếng ù và rung ở tần số thấp. Nên bật khi mic thu tiếng rung bàn hoặc tiếng gió trầm; không thay thế bộ khử vọng AEC3.',
    'audio_agc_active'=>'Tự điều chỉnh mức giọng thu được sau khử vọng và giảm nhiễu. Tăng gain quá cao có thể khuếch đại cả tiếng nền; không thay đổi âm lượng trong alsamixer.',
    'audio_agc_limiter'=>'Giới hạn đỉnh tín hiệu sau AGC để giảm vỡ tiếng khi nói lớn. Nên bật khi dùng AGC; không sửa được tín hiệu đã vỡ ngay từ microphone.',
    'aec3_active'=>'Dùng âm thanh đang phát làm tham chiếu để giảm nhạc lọt vào mic trước khi nhận wake word. Cần WebRTC 2.1 và đường âm thanh chung cho các nguồn bên ngoài. Công tắc này độc lập với tùy chọn cho phép wake khi phát nhạc.',
    'aec3_output'=>'Linear giữ nguyên dạng sóng giọng nói tự nhiên cho Porcupine bắt từ đánh thức chính xác nhất trên cả hai mạch I2S và WM8960. Normal nén phi tuyến mạnh hơn nhưng có thể làm giảm độ nhạy wake word.',
    'lan_active'=>'Khởi tạo dịch vụ gọi LAN cùng VBot để gọi và nhận cuộc gọi. Cần PJSIP và WebRTC 2.1; thiếu thư viện sẽ bỏ qua gọi LAN và ghi log, các chức năng khác vẫn chạy.',
    'lan_control_port'=>'Cổng TCP điều khiển cuộc gọi giữa các loa, cố định 5010. Khác với cổng SIP UDP và các cổng RTP truyền âm thanh.',
    'lan_output_device'=>'Thiết bị ALSA phát tiếng người gọi trên loa này. Mặc định default; chỉ thay khi đã kiểm tra tên thiết bị bằng aplay -L.',
    'lan_ring_timeout'=>'Thời gian chờ người nhận bắt máy, mặc định 30 giây. Hết thời gian thì hủy cuộc gọi và dừng nhạc chuông.',
    'lan_max_duration'=>'Giới hạn thời lượng một cuộc gọi để tránh giữ mic và kết nối quá lâu. Mặc định 3600 giây, tương đương 1 giờ.',
    'lan_mode'=>'Hai chiều đồng thời cho phép hai bên cùng nói và nghe. Nhấn giữ để nói chỉ truyền mic khi giữ nút hoặc điều khiển PTT tương ứng.',
    'lan_ptt_button_active'=>'Cho phép dùng nút GPIO đã cấu hình để nhấn giữ truyền mic. Chỉ có tác dụng trong cuộc gọi dùng chế độ nhấn giữ để nói.',
    'lan_end_button_active'=>'Cho phép nút vật lý kết thúc cuộc gọi đang kết nối hoặc đang trò chuyện. Chọn nút và thao tác bên dưới; ngoài cuộc gọi nút giữ chức năng thông thường.',
    'lan_end_button'=>'Chọn nút đã bật trong cấu hình Button để kết thúc cuộc gọi. Nếu dùng nút Mic đồng thời bật tắt mic, dùng nhấn giữ để kết thúc nhằm tránh trùng thao tác.',
    'lan_accept_button_active'=>'Cho phép bắt máy bằng nút vật lý khi có cuộc gọi đến. Khi tắt vẫn có thể nhận bằng WebUI hoặc tự nhận theo cấu hình từng loa.',
    'lan_accept_button'=>'Chọn nút đã cấu hình và bật để nhận cuộc gọi đến. Thao tác nhấn nhả, nhấn giữ hoặc nhấn đúp được chọn ở mục bên dưới.',
    'lan_pjsip_runtime'=>'Thư mục cài đặt PJSUA2 runtime cho gọi nội bộ LAN (bắt đầu bằng /, mặc định /home/pi/VBot_AEC3/pjsip).',
    'lan_pjsip_sip_port'=>'Cổng UDP báo hiệu SIP, cố định 5060. Hai loa cần kết nối được tới cổng này để thiết lập cuộc gọi.',
    'lan_pjsip_rtp_port'=>'Cổng UDP bắt đầu cho luồng âm thanh RTP, mặc định 40000. PJSIP có thể sử dụng thêm các cổng kế tiếp cho RTP/RTCP; cần tránh trùng dịch vụ khác.',
    'lan_pjsip_codec'=>'Codec mã hóa âm thanh cuộc gọi SIP/RTP giữa các loa. Khuyên dùng G.722/16000/1 (băng rộng 16 kHz, khớp trực tiếp tần số mẫu PvRecorder). Hai loa cần dùng chung codec.',
  ];
  return $descriptions[$name] ?? '';
}

function vbotConfigHelpIcon($help) {
  if ($help === '') return '';
  $action = htmlspecialchars('show_message('.json_encode($help, JSON_UNESCAPED_UNICODE|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_TAG|JSON_HEX_AMP).')', ENT_QUOTES, 'UTF-8');
  return ' <i class="bi bi-question-circle-fill" role="button" tabindex="0" style="cursor:pointer" onclick="'.$action.'" onkeydown="if(event.key===\'Enter\'||event.key===\' \'){event.preventDefault();this.click();}" aria-label="Giải thích cấu hình"></i>';
}

function switch_field($name, $label, $checked, $help = '', $attributes = '', $id = null, $tableCell = false) {
  $help = vbotConfigFieldHelp($name, $help);
  $label .= vbotConfigHelpIcon($help);
  $id = $id ?? $name;
  $safeId = htmlspecialchars($id, ENT_QUOTES, 'UTF-8');
  $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
  if ($tableCell) return '<div class="form-switch"><input aria-label="'.htmlspecialchars(strip_tags($label),ENT_QUOTES,'UTF-8').'" class="form-check-input border-success" type="checkbox" name="'.$safeName.'" id="'.$safeId.'" '.($checked?'checked':'').' '.$attributes.'>'.vbotConfigHelpIcon($help).'</div>';
  $helpHtml = $help !== '' ? '<div class="form-text">'.htmlspecialchars($help, ENT_QUOTES, 'UTF-8').'</div>' : '';
  return '<div class="row mb-3"><label class="col-sm-3 col-form-label">'.$label.':</label><div class="col-sm-9"><div class="form-switch"><input class="form-check-input border-success" type="checkbox" name="'.$safeName.'" id="'.$safeId.'" '.($checked?'checked':'').' '.$attributes.'></div>'.$helpHtml.'</div></div>';
}

function input_field($id, $label, $value = '', $disabled = '', $type = 'text', $step = '', $min = '', $max = '', $help = '',
  $extra_class = 'border-success',
  $button_label = '',
  $button_action = '',
  $button_class = 'btn btn-success border-success',
  $button_type = 'onclick',
  $button_target = '_blank') {
  $help = vbotConfigFieldHelp($id, $help);
  $is_full_html = preg_match('/^\s*<[^>]+>.*<\/[^>]+>\s*$/s', $help);
  if ($is_full_html) {
    $help_icon = '';
    $help_html = $help;
  } else {
    $safe_help = htmlspecialchars($help, ENT_QUOTES);
    $help_icon = $help ? " <i class='bi bi-question-circle-fill' style='cursor:pointer;' onclick=\"show_message('$safe_help')\"></i>" : '';
    $help_html = '';
  }
  $step_attr = ($type === 'number' && $step !== '') ? "step='$step'" : '';
  $min_attr  = ($type === 'number' && $min !== '') ? "min='$min'" : '';
  $max_attr  = ($type === 'number' && $max !== '') ? "max='$max'" : '';
  if (!empty($button_label)) {
    if ($button_type === 'onclick') {
      $button_html = "<button type='button' class='$button_class' onclick=\"$button_action\">$button_label</button>";
    }
    elseif ($button_type === 'link') {
      $safe_url = htmlspecialchars($button_action, ENT_QUOTES);
      $button_html = "<button type='button' class='$button_class'><a href='$safe_url' target='$button_target' style='color:white; text-decoration:none;'>$button_label</a></button>";
    }
    $input_html = "<div class='input-group mb-3'><input $disabled class='form-control $extra_class' type='$type' $step_attr $min_attr $max_attr name='$id' id='$id' value='" . htmlspecialchars($value, ENT_QUOTES) . "'>$button_html</div>";
  } else {
    $input_html = "<input $disabled class='form-control $extra_class' type='$type' $step_attr $min_attr $max_attr name='$id' id='$id' value='" . htmlspecialchars($value, ENT_QUOTES) . "'>";
  }
  return "
    <div class='row mb-3'><label for='$id' class='col-sm-3 col-form-label'>$label $help_html $help_icon:</label><div class='col-sm-9'>$input_html</div></div>";
}

function select_field($id, $label, $options, $selected, $disabled_options = [], $help = '', $tableCell = false){
  $help = vbotConfigFieldHelp($id, $help);
  if ($tableCell) {
    $html='<select class="form-select border-success" name="'.htmlspecialchars($id,ENT_QUOTES,'UTF-8').'" id="'.htmlspecialchars($id,ENT_QUOTES,'UTF-8').'" aria-label="'.htmlspecialchars($label,ENT_QUOTES,'UTF-8').'">';
    foreach ($options as $value=>$text) $html.='<option value="'.$value.'" '.((string)$value===(string)$selected?'selected':'').' '.(in_array($value,$disabled_options)?'disabled':'').'>'.$text.'</option>';
    return $html.'</select>'.vbotConfigHelpIcon($help);
  }
  $label .= vbotConfigHelpIcon($help);
  $html = "
  <div class='row mb-3'>
    <label for='$id' class='col-sm-3 col-form-label'>$label:</label>
    <div class='col-sm-9'>
      <select class='form-select border-success' name='$id' id='$id'>";
  foreach ($options as $value => $text) {
    $sel = ((string)$value === (string)$selected) ? 'selected' : '';
    $dis = (in_array($value, $disabled_options)) ? 'disabled' : '';
    $html .= "<option value='$value' $sel $dis>$text</option>";
  }
  $helpHtml = $help !== '' ? '<div class="form-text">'.htmlspecialchars($help, ENT_QUOTES, 'UTF-8').'</div>' : '';
  if ($id === 'alsa_capture') $helpHtml = nl2br($helpHtml, false);
  $html .= "</select>$helpHtml</div></div>";
  return $html;
}

#Select nhận giá trị bool
function select_field_bool($id, $label, $options, $selected, $disabled_options = []) {

  // normalize selected về 'true' / 'false' / ''
  function norm($v) {
    if (is_bool($v)) return $v ? 'true' : 'false';

    $v = strtolower(trim((string)$v));

    if (in_array($v, ['1','true','on','yes'])) return 'true';
    if (in_array($v, ['0','false','off','no',''])) return 'false';

    return $v;
  }

  $selected_norm = norm($selected);

  $html = "
  <div class='row mb-3'>
    <label for='$id' class='col-sm-3 col-form-label'>$label:</label>
    <div class='col-sm-9'>
      <select class='form-select border-success' name='$id' id='$id'>";

  foreach ($options as $value => $text) {
    //xử lý key true/false bị PHP convert
    if ($value === 1 || $value === '1') {
      $value_norm = 'true';
    } elseif ($value === 0 || $value === '0') {
      $value_norm = 'false';
    } elseif ($value === '') {
      $value_norm = '';
    } else {
      $value_norm = norm($value);
    }

    $sel = ($value_norm === $selected_norm) ? 'selected' : '';
    $dis = in_array($value, $disabled_options, true) ? 'disabled' : '';

    $html .= "<option value='$value_norm' $sel $dis>$text</option>";
  }

  $html .= "</select></div></div>";
  return $html;
}

?>
<!DOCTYPE html>
<html lang="vi">
<?php
include 'html_head.php';
?>

<head>
  <link rel="stylesheet" href="assets/vendor/prism/prism-tomorrow.min.css?v=<?php echo $Cache_UI_Ver; ?>">
  <style>
    #modal_dialog_show_config {
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 20px auto;
      max-width: calc(100vw - 40px);
    }

    #modal_dialog_show_config .modal-content {
      max-height: calc(100vh - 40px);
      overflow-y: auto;
    }

    .scroll-btn {
      position: fixed;
      right: 5px;
      width: 40px;
      height: 40px;
      border-radius: 50%;
      background-color: #007bff;
      color: white;
      text-align: center;
      line-height: 40px;
      font-size: 24px;
      z-index: 2;
    }

    .scroll-to-bottom {
      bottom: 15px;
    }

    .scroll-to-top {
      bottom: 60px;
    }
	.empty-field {
		border-color: #dc3545 !important;
		box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.30) !important;
		animation: shake 0.5s linear;
	}

	@keyframes shake {
		0% { transform: translateX(0); }
		25% { transform: translateX(-5px); }
		50% { transform: translateX(5px); }
		75% { transform: translateX(-5px); }
		100% { transform: translateX(0); }
	}

	.accordion-collapse {
		transition: all 0.3s ease-out;
	}

    .config-toolbar {
      position: sticky;
      top: 64px;
      z-index: 900;
      background: linear-gradient(135deg, rgba(239, 247, 255, 0.97), rgba(224, 239, 255, 0.97));
      backdrop-filter: blur(8px);
      border: 1px solid rgba(13, 110, 253, 0.2);
      border-radius: 0.75rem;
      box-shadow: 0 0.25rem 0.75rem rgba(0, 0, 0, 0.08);
      padding: 0.75rem;
      margin-bottom: 1rem;
    }
    .config-section-search-hidden { display: none !important; }
    #config-search-empty { display: none; }
    #config-quick-navigation {
      width: 100%;
      min-height: 38px;
      height: auto;
      white-space: normal;
      overflow-wrap: anywhere;
      text-align: left;
      display: flex;
      align-items: center;
    }
    #config-quick-navigation-menu {
      width: 100%;
      max-height: min(60vh, 480px);
      overflow-y: auto;
      white-space: normal;
      overflow-wrap: anywhere;
    }
    #config-quick-navigation-menu .dropdown-item {
      white-space: normal;
      overflow-wrap: anywhere;
      word-break: normal;
      line-height: 1.35;
    }
    #config-quick-navigation-menu .dropdown-item:hover,
    #config-quick-navigation-menu .dropdown-item:focus {
      background-color: #e2e8f0;
      color: #0a3622;
    }
    @media (max-width: 767.98px) {
      .config-toolbar { top: 58px; }
      .config-toolbar .btn { white-space: nowrap; }
    }
    @media (max-width: 575.98px) {
      #keyword-language-checker .input-group > .form-select {
        flex: 1 0 100%;
        width: 100%;
        margin-bottom: 0.5rem;
        border-radius: 0.375rem;
      }
      #keyword-language-checker .input-group > .btn {
        flex: 1 1 auto;
      }
      #keyword-language-checker .input-group > .btn:first-of-type {
        border-radius: 0.375rem 0 0 0.375rem;
      }
      #keyword-language-checker .input-group > .btn:last-child {
        border-radius: 0 0.375rem 0.375rem 0;
      }
    }
    #tvSettingsStatus,
    #heading_vbot_one_hub > span {
      font: inherit;
      white-space: nowrap;
    }
    #heading_vbot_one_hub {
      flex-wrap: wrap;
      row-gap: .25rem;
    }
  </style>
</head>

<body>
  <?php
  //Hiển thị thông báo php
  if (!empty($gpioConflictMessage)) {
    $gpioConflictHtml = nl2br(htmlspecialchars($gpioConflictMessage, ENT_QUOTES, 'UTF-8'), false);
    $safeGpioConflictMessage = json_encode($gpioConflictHtml, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    // html_head.php defines show_message() before the modal body exists; wait
    // until the parsed DOM contains #notificationModal .modal-body.
    echo '<script>window.addEventListener("DOMContentLoaded",function(){if(typeof window.show_message==="function"){window.show_message('.$safeGpioConflictMessage.');}else if(typeof window.showMessagePHP==="function"){window.showMessagePHP('.$safeGpioConflictMessage.');}}, {once:true});</script>';
  }
  if (!empty($messages)) {
    $safeMessages = array_map(function ($msg) {
      return htmlspecialchars($msg, ENT_QUOTES, 'UTF-8');
    }, $messages);
    $allMessages = implode("\\n", $safeMessages);
    echo "<script>showMessagePHP('$allMessages');</script>";
  }
  if (!empty($configSaved) && !empty($lanButtonRemapMessages)) {
    $remapMessage=json_encode(implode('<br>', $lanButtonRemapMessages), JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT);
    echo '<script>showMessagePHP('.$remapMessage.');</script>';
  }
  include 'html_header_bar.php';
  include 'html_sidebar.php';
  ?>
  <!-- End Sidebar-->
  <!-- 
      <div class="card accordion" id="accordion_button_media_player_source">
      <div class="card-body">
      <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_media_player_source" aria-expanded="false" aria-controls="collapse_button_media_player_source">
      Tets  Drop Down:</h5>
      <div id="collapse_button_media_player_source" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_media_player_source">
      hihi Vũ Tuyển
      </div>
      </div>
      </div>
      -->

  <main id="main" class="main">
    <div class="pagetitle">
      <h1>Cấu hình <font color="red" onclick="readJSON_file_path('<?php echo $Config_filePath; ?>')">Config.json</font>
      </h1>
      <nav>
        <ol class="breadcrumb">
          <li class="breadcrumb-item" onclick="loading('show')"><a href="index.php">Trang chủ</a></li>
          <li class="breadcrumb-item active" onclick="readJSON_file_path('<?php echo $Config_filePath; ?>')">Config.json</li>
        </ol>
      </nav>
    </div>
    <form class="row g-3 needs-validation" id="hotwordForm" enctype="multipart/form-data" novalidate method="POST" action="" onsubmit="return validateConfigSaveWithLoading()">
      <section class="section">
        <div class="row">
		  <div class="col-12 config-toolbar border border-primary" id="config-toolbar" aria-label="Tìm kiếm và điều hướng cấu hình">
			<div class="row g-2 align-items-center">
			  <div class="col-12 col-lg-4"><div class="input-group">
				<span class="input-group-text border-primary"><i class="bi bi-search"></i></span>
				<input type="search" id="config-section-search" class="form-control border-primary" placeholder="Tìm cấu hình, ví dụ: Bluetooth, STT, Multiroom..." autocomplete="off">
				<button type="button" id="config-search-clear" class="btn btn-outline-secondary" title="Xóa từ khóa"><i class="bi bi-x-lg"></i></button>
			  </div></div>
			  <div class="col-12 col-md-5 col-lg-3">
                <div class="dropdown w-100">
                  <button type="button" id="config-quick-navigation" class="btn btn-outline-primary dropdown-toggle w-100 text-wrap" data-bs-toggle="dropdown" aria-expanded="false">Chuyển nhanh tới nhóm cấu hình...</button>
                  <div id="config-quick-navigation-menu" class="dropdown-menu w-100" aria-label="Danh sách nhóm cấu hình"></div>
                </div>
              </div>
			  <div class="col-12 col-md-7 col-lg-5 d-flex flex-wrap gap-2 justify-content-lg-end">
				<button type="submit" name="all_config_save" value="" class="btn btn-primary rounded-pill flex-grow-1" title="Lưu toàn bộ cấu hình"><i class="bi bi-save"></i> Lưu Cài Đặt</button>
				<button type="submit" name="all_config_save" value="and_restart_VBot" class="btn btn-danger rounded-pill flex-grow-1" title="Lưu cấu hình và khởi động lại VBot"><i class="bi bi-save"></i> Lưu Cài Đặt Và Restart VBot</button>
			  </div>
			</div>
		  </div>
		  <div id="config-search-empty" class="col-12 alert alert-warning"><i class="bi bi-search"></i> Không tìm thấy nhóm cấu hình phù hợp.</div>
          <div class="col-lg-12" id="config-sections">
		<div class="alert alert-danger" role="alert">
           
			
		
            <script>
              (function() {
                function syncVbotProcessingPipelineUI() {
                  var launchSel = document.getElementById('launch_source');
                  var modeSel = document.getElementById('processing_pipeline_mode');
                  var pipelineWrap = document.getElementById('vbot_processing_pipeline_wrap');
                  var providerWrap = document.getElementById('vbot_processing_ai_provider_wrap');
                  var aiOnlyRow = document.getElementById('vbot_ai_mode_only_provider_row');
                  var vbotAssistHint = document.getElementById('vbot_keyword_ai_assistant_hint');
                  if (!launchSel || !modeSel || !pipelineWrap || !providerWrap) return;
                  var isVbot = (launchSel.value === 'VBot_Assistant');
                  var isAiMode = (modeSel.value === 'ai');
                  pipelineWrap.style.display = isVbot ? '' : 'none';
                  providerWrap.style.display = isVbot ? '' : 'none';
                  if (aiOnlyRow) aiOnlyRow.style.display = (isVbot && isAiMode) ? '' : 'none';
                  if (vbotAssistHint) vbotAssistHint.style.display = (isVbot && !isAiMode) ? '' : 'none';
                }
                document.addEventListener('DOMContentLoaded', function() {
                  var launchSel = document.getElementById('launch_source');
                  var modeSel = document.getElementById('processing_pipeline_mode');
                  if (launchSel) launchSel.addEventListener('change', syncVbotProcessingPipelineUI);
                  if (modeSel) modeSel.addEventListener('change', syncVbotProcessingPipelineUI);
                  syncVbotProcessingPipelineUI();
                });
              })();
            </script>
            <?php vbotSpeakerLocationFields($Config,false); ?>

 <div class="alert alert-warning" role="alert">
              <div class="row mb-3 align-items-center">
                <label for="launch_source" class="col-sm-3 col-form-label fw-semibold text-danger">Chế Độ Khởi Chạy Toàn Bộ Chương Trình <i class="bi bi-question-circle-fill" onclick="show_message('- Chạy VBot Assistant có thể cấu hình sử dụng XiaoZhi AI làm trợ lý ảo ưu tiên<br/>- Chỉ Chạy XiaoZhi AI Xuyên Suốt toàn bộ chương trình sẽ chỉ chạy XiaoZhi, Mọi xử lý cũng đều do XiaoZhi<br/>- Người dùng tự code, xử lý dữ liệu, các bạn sẽ cần phải tự code xử lý ở file: <b>Dev_Processing.py</b>')"></i>:</label>
                <div class="col-sm-9">
                  <select class="form-select border-success" name="launch_source" id="launch_source">
                    <option value="VBot_Assistant" <?php if ($Config['launch_source'] === "VBot_Assistant") echo "selected"; ?>>Chạy VBot Assistant (Nên Dùng)</option>
                    <option value="XiaoZhi_AI" <?php if ($Config['launch_source'] === "XiaoZhi_AI") echo "selected"; ?>>Chỉ Chạy XiaoZhi AI</option>
                    <option value="DEV_Processing" <?php if ($Config['launch_source'] === "DEV_Processing") echo "selected"; ?>>Người Dùng Tự Code Xử Lý Dữ Liệu - Dev_Processing.py</option>
                  </select>
                </div>
              </div>
              <?php
                $vbotPipelineCfg = (isset($Config['processing_pipeline']) && is_array($Config['processing_pipeline'])) ? $Config['processing_pipeline'] : [];
                $vbotPipelineMode = (string)($vbotPipelineCfg['mode'] ?? 'vbot');
                if (!in_array($vbotPipelineMode, ['vbot', 'ai'], true)) $vbotPipelineMode = 'vbot';
                $vbotPipelineProvider = (string)($vbotPipelineCfg['ai_provider'] ?? 'gemini_ai');
                if (!in_array($vbotPipelineProvider, ['gemini_ai', 'groq_ai', 'openai_compat', 'dev_ai_engine'], true)) $vbotPipelineProvider = 'gemini_ai';
                $vbotPipelineFallback = array_key_exists('fallback_to_vbot_on_error', $vbotPipelineCfg) ? (bool)$vbotPipelineCfg['fallback_to_vbot_on_error'] : true;
                $vbotPipelineWebSearch = array_key_exists('web_search_active', $vbotPipelineCfg) ? (bool)$vbotPipelineCfg['web_search_active'] : false;
                $vbotPipelineAiMemory = array_key_exists('ai_memory_active', $vbotPipelineCfg) ? (bool)$vbotPipelineCfg['ai_memory_active'] : true;
                $vbotPipelineAiKnowledge = array_key_exists('ai_knowledge_active', $vbotPipelineCfg) ? (bool)$vbotPipelineCfg['ai_knowledge_active'] : true;
                $vbotPipelineAiKnowledgeVector = array_key_exists('ai_knowledge_vector_active', $vbotPipelineCfg) ? (bool)$vbotPipelineCfg['ai_knowledge_vector_active'] : true;
                $vbotPipelineAiVision = array_key_exists('ai_vision_active', $vbotPipelineCfg) ? (bool)$vbotPipelineCfg['ai_vision_active'] : false;
                $vbotPipelineAiVisionUsbDevice = trim((string)($vbotPipelineCfg['ai_vision_usb_device'] ?? '/dev/video0'));
                if ($vbotPipelineAiVisionUsbDevice === '') $vbotPipelineAiVisionUsbDevice = '/dev/video0';
                $vbotPipelineIntentCache = array_key_exists('intent_cache_active', $vbotPipelineCfg) ? (bool)$vbotPipelineCfg['intent_cache_active'] : true;
                $vbotPipelineFaceSse = array_key_exists('face_display_sse_active', $vbotPipelineCfg) ? (bool)$vbotPipelineCfg['face_display_sse_active'] : false;
                $showVbotPipelineWrap = ($Config['launch_source'] === 'VBot_Assistant');
                $showVbotAiProviderWrap = $showVbotPipelineWrap;
              ?>
              <div id="vbot_processing_pipeline_wrap" style="<?php echo $showVbotPipelineWrap ? '' : 'display:none;'; ?>">
                <div class="row mb-3 align-items-center">
                  <label class="col-sm-3 col-form-label fw-semibold text-primary">Chế Độ Xử Lý Dữ Liệu <i class="bi bi-question-circle-fill" onclick="show_message('- <b>Áp dụng AI để xử lý dữ liệu</b>: Toàn bộ câu nói STT sẽ được gửi sang AI (Function Calling) để phân tích ý định và gọi đúng công cụ đang bật trong VBot.<br/>- <b>Hệ thống VBot xử lý dữ liệu (theo từ khóa)</b>: Chạy bộ từ khóa/regex nội bộ trước; khi câu nói không khớp từ khóa sẽ chuyển sang danh sách <b>Ưu tiên trợ lý ảo</b> (Top 1 &rarr; Top 5). Nếu đến lượt <b>Groq AI</b> hoặc <b>Google Gemini</b>, trợ lý vẫn sử dụng đầy đủ <code>ai_skills_descriptions.json</code> và toàn bộ tính năng AI bên dưới.')"></i>:</label>
                  <div class="col-sm-9"><div class="form-floating mb-3">
                    <select class="form-select border-primary" name="processing_pipeline_mode" id="processing_pipeline_mode">
                      <option value="ai" <?php if ($vbotPipelineMode === 'ai') echo 'selected'; ?>>Áp dụng AI để xử lý dữ liệu</option>
                      <option value="vbot" <?php if ($vbotPipelineMode === 'vbot') echo 'selected'; ?>>Hệ thống VBot xử lý dữ liệu (theo từ khóa)</option>
                    </select>
					<label for="processing_pipeline_mode">Sử dụng AI hoặc hệ thống VBot xử lý dữ liệu</label>
                  </div>
                  </div>
                </div>
                <div id="vbot_processing_ai_provider_wrap" style="<?php echo $showVbotAiProviderWrap ? '' : 'display:none;'; ?>">
                  <div class="border border-primary rounded-3 p-3 mb-2 bg-white bg-opacity-75 shadow-sm">
                    <h6 class="fw-bold text-primary border-bottom pb-2 mb-3"><i class="bi bi-cpu-fill me-1"></i> Cấu Hình Sử Dụng AI (Dùng Cho Chế Độ AI &amp; Trợ Lý Ảo Groq / Gemini):</h6>
                  <div id="vbot_keyword_ai_assistant_hint" class="alert alert-info py-2 px-3 small mb-3" style="<?php echo ($vbotPipelineMode !== 'ai') ? '' : 'display:none;'; ?>">
                    <i class="bi bi-info-circle-fill me-1"></i> Đang dùng <b>VBot xử lý theo từ khóa</b>: Hệ thống khớp từ khóa nội bộ trước; khi không xử lý được sẽ gọi theo thứ tự <b>Ưu tiên trợ lý ảo (Top 1 &rarr; Top 5)</b>. Khi đến lượt <b>Groq AI</b>, <b>Google Gemini</b>, <b>OpenAI-Compatible (Ollama LAN / OpenRouter)</b> hoặc <b>Dev_AI_Engine.py</b>, trợ lý tự động nạp <code>ai_skills_descriptions.json</code> và dùng toàn bộ các tính năng AI bật bên dưới (tự động lùi sang Top kế tiếp nếu lỗi/mất mạng/quá tải).
                  </div>
                  <div id="vbot_ai_mode_only_provider_row" class="row mb-3 align-items-center" style="<?php echo ($vbotPipelineMode === 'ai') ? '' : 'display:none;'; ?>">
                    <label for="processing_pipeline_ai_provider" class="col-sm-3 col-form-label fw-semibold text-success">Chọn AI Xử Lý Dữ Liệu <i class="bi bi-question-circle-fill" onclick="show_message('Chọn mô hình AI thực hiện phân tích câu lệnh và gọi công cụ (Function Calling) khi bật Chế độ Áp dụng AI để xử lý dữ liệu. (Ở chế độ VBot theo từ khóa, thứ tự AI tuân theo danh sách Ưu tiên trợ lý ảo Top 1..Top 5).')"></i>:</label>
                    <div class="col-sm-9">
                      <select class="form-select border-success" name="processing_pipeline_ai_provider" id="processing_pipeline_ai_provider">
                        <option value="gemini_ai" <?php if ($vbotPipelineProvider === 'gemini_ai') echo 'selected'; ?>>Gemini AI (Google)</option>
                        <option value="groq_ai" <?php if ($vbotPipelineProvider === 'groq_ai') echo 'selected'; ?>>Groq AI (Khuyên dùng)</option>
                        <option value="openai_compat" <?php if ($vbotPipelineProvider === 'openai_compat') echo 'selected'; ?>>OpenAI-Compatible (Ollama LAN / OpenRouter / vLLM)</option>
                        <option value="dev_ai_engine" <?php if ($vbotPipelineProvider === 'dev_ai_engine') echo 'selected'; ?>>Dev Custom AI - Dev_AI_Engine.py</option>
                      </select>
                    </div>
                  </div>
                  <div class="row mb-3 align-items-center">
                    <label class="col-sm-3 col-form-label fw-semibold">Xử Lý Dự Phòng Khi AI Lỗi:</label>
                    <div class="col-sm-9">
                      <div class="form-switch">
                        <input class="form-check-input border-success" type="checkbox" name="processing_pipeline_fallback" id="processing_pipeline_fallback" value="1" <?php if ($vbotPipelineFallback) echo 'checked'; ?>>
                        <label class="form-check-label">Tự động chuyển về Hệ thống VBot xử lý theo từ khóa (hoặc lùi sang Trợ lý ảo Top 2 &rarr; Top 5) nếu AI có lỗi, mất mạng hoặc quá tải</label>
                      </div>
                    </div>
                  </div>
                  <div class="row mb-3 align-items-center">
                    <label class="col-sm-3 col-form-label fw-semibold text-info">AI Tìm Kiếm Internet (Web Search) <i class="bi bi-question-circle-fill" onclick="show_message('Kích hoạt tra cứu tin tức thời gian thực. Cho phép AI tự tìm kiếm thông tin thời gian thực ví dụ như (giá vàng, tỷ giá, tin tức hôm nay...)')"></i>:</label>
                    <div class="col-sm-9">
                      <div class="form-switch">
                        <input class="form-check-input border-success" type="checkbox" name="processing_pipeline_web_search" id="processing_pipeline_web_search" value="1" <?php if ($vbotPipelineWebSearch) echo 'checked'; ?>>
                      </div>
                    </div>
                  </div>
                  <div class="row mb-3 align-items-center">
                    <label class="col-sm-3 col-form-label fw-semibold text-success">AI bộ nhớ nhớ dài hạn <i class="bi bi-question-circle-fill" onclick="show_message('Cho phép AI ghi nhớ thông tin cá nhân dài hạn (vị trí đồ vật, mật khẩu, sở thích...) và quản lý danh sách mua sắm bằng giọng nói. Dữ liệu lưu tại resource/ai_engine/ai_memory.json.')"></i>:</label>
                    <div class="col-sm-9">
                      <div class="d-flex flex-wrap align-items-center gap-2">
                        <div class="form-switch me-2">
                          <input class="form-check-input border-success" type="checkbox" name="processing_pipeline_ai_memory" id="processing_pipeline_ai_memory" value="1" <?php if ($vbotPipelineAiMemory) echo 'checked'; ?>>
                        </div>
                        <?php $vbotAiMemoryFilePath = rtrim((string)$VBot_Offline, '/\\') . '/resource/ai_engine/ai_memory.json'; ?>
                        <button type="button" class="btn btn-sm btn-primary rounded-pill" onclick="readJSON_file_path('<?php echo addslashes($vbotAiMemoryFilePath); ?>')" title="Xem nội dung file ai_memory.json"><i class="bi bi-eye"></i> Xem Dữ Liệu</button>
                        <button type="button" class="btn btn-sm btn-danger rounded-pill" onclick="clear_ai_memory_file()" title="Xóa sạch toàn bộ Trí Nhớ AI và Danh Sách Mua Sắm"><i class="bi bi-trash"></i> Xóa Sạch Bộ Nhớ</button>
                      </div>
                    </div>
                  </div>
                  <div class="row mb-3">
                    <div class="col-sm-3 col-form-label"><label for="memory_per_speaker">Tách bộ nhớ dài hạn theo ID Client</label><?= vbotConfigHelpIcon('Bật để lưu ghi nhớ riêng theo ID từng loa Client. Tắt để dùng bộ nhớ chung. Danh sách mua sắm vẫn dùng chung. Tùy chọn này không phân biệt từng người nói trên cùng một loa.') ?></div>
                    <div class="col-sm-9"><div class="form-switch"><input class="form-check-input border-success" type="checkbox" id="memory_per_speaker" name="memory_per_speaker" <?= !empty($Config['memory_per_speaker']) ? 'checked' : '' ?>></div></div>
                  </div>
                  <div class="row mb-3 align-items-center">
                    <label class="col-sm-3 col-form-label fw-semibold text-primary">AI Kho Tri Thức Knowledge (RAG Cục Bộ) <i class="bi bi-question-circle-fill" onclick="show_message('Bật/tắt khả năng AI tra cứu tài liệu riêng trong resource/ai_engine/knowledge/ qua công cụ search_knowledge (Catalog + FTS5 + Vector Semantic Hybrid). Quản lý, phân loại và tải tài liệu tại trang AI_Knowledge.php.')"></i>:</label>
                    <div class="col-sm-9">
                      <div class="d-flex flex-wrap align-items-center gap-3">
                        <div class="form-switch">
                          <input class="form-check-input border-success" type="checkbox" name="processing_pipeline_ai_knowledge" id="processing_pipeline_ai_knowledge" value="1" <?php if ($vbotPipelineAiKnowledge) echo 'checked'; ?>>
                        </div>
                        <a href="AI_Knowledge.php" class="btn btn-sm btn-warning rounded-pill" title="Mở trang quản lý, phân loại, tải lên và lập chỉ mục tri thức"><i class="bi bi-journal-text"></i> Mở Trang Kho Tri Thức</a>
                      </div>
						<div class="form-switch">
                          <input class="form-check-input border-info" type="checkbox" name="processing_pipeline_ai_knowledge_vector" id="processing_pipeline_ai_knowledge_vector" value="1" <?php if ($vbotPipelineAiKnowledgeVector) echo 'checked'; ?>>
                          <label class="form-check-label" title="Kết hợp FTS5 BM25 + Vector Embedding (Gemini) hợp nhất RRF; tự dự phòng FTS5 khi mất mạng">Tìm kiếm ngữ nghĩa Hybrid Vector</label>
                          <i class="bi bi-question-circle-fill text-info" onclick="show_message('Khi bật: hệ thống tạo bảng vector ngữ nghĩa (<b>kb_vectors</b>, 256 chiều float32) lưu trong SQLite để kết hợp với FTS5 BM25 bằng thuật toán RRF.<br/>- <b>Lưu ý:</b> Cần nhập <b>Google Gemini API Key</b> tại mục <b>Trợ Lý Ảo &rarr; Google Gemini</b> bên dưới để tạo bảng <code>kb_vectors</code> khi xử lý tài liệu tải lên (kể cả khi bạn chọn Groq AI làm bộ xử lý chính, vì Groq không cung cấp API Embedding). Nếu không có Gemini Key hoặc mất mạng, hệ thống tự động dự phòng về FTS5.')"></i>
                        </div>
                    </div>
                  </div>
                  <div class="row mb-3 align-items-center">
                    <label class="col-sm-3 col-form-label fw-semibold text-primary">AI Cache Bộ Đệm Lệnh Cục Bộ <i class="bi bi-question-circle-fill" onclick="show_message('Lưu lại các câu lệnh điều khiển quen thuộc đã được AI phân tích thành công vào resource/ai_engine/ai_intent_cache.json. Lần sau nói lại sẽ thực thi tức thì<br/>Tự động lưu & khớp nhanh câu lệnh lặp lại nhiều lần trong quá trình sử dụng')"></i>:</label>
                    <div class="col-sm-9">
                      <div class="d-flex flex-wrap align-items-center gap-2">
                        <div class="form-switch me-2">
                          <input class="form-check-input border-success" type="checkbox" name="processing_pipeline_intent_cache" id="processing_pipeline_intent_cache" value="1" <?php if ($vbotPipelineIntentCache) echo 'checked'; ?>>
                        </div>
                        <?php $vbotAiIntentCacheFilePath = rtrim((string)$VBot_Offline, '/\\') . '/resource/ai_engine/ai_intent_cache.json'; ?>
                        <button type="button" class="btn btn-sm btn-primary rounded-pill" onclick="readJSON_file_path('<?php echo addslashes($vbotAiIntentCacheFilePath); ?>')" title="Xem nội dung file ai_intent_cache.json"><i class="bi bi-eye"></i> Xem Cache</button>
                        <button type="button" class="btn btn-sm btn-danger rounded-pill" onclick="clear_ai_intent_cache_file()" title="Xóa sạch Bộ Đệm Lệnh AI Cục Bộ"><i class="bi bi-trash"></i> Xóa Cache</button>
                      </div>
                    </div>
                  </div>
                  <div class="row mb-3 align-items-center">
                    <label class="col-sm-3 col-form-label fw-semibold text-primary">AI VBot Camera/Vision <i class="bi bi-question-circle-fill" onclick="show_message('Cho phép hỏi AI kiểm tra hình ảnh trực tiếp từ Camera Home Assistant (camera.*) hoặc USB/Pi Camera gắn trên loa (vd: <i>Xem camera cổng có người không?</i>, <i>Ngoài sân có trời mưa không?</i>).<br/>- Xử lý ảnh 100% trên RAM (Zero-disk), không ghi thẻ nhớ SD, tự giải phóng ngay sau khi trả lời.<br/>- Chạy đúng theo trợ lý AI bạn đang chọn (<b>Groq Vision</b> Llama 4 Scout hoặc <b>Gemini Vision</b>) và tự động dự phòng chéo khi hết hạn mức.')"></i>:</label>
                    <div class="col-sm-9">
                      <div class="d-flex flex-wrap align-items-center gap-2">
                        <div class="form-switch me-2">
                          <input class="form-check-input border-success" type="checkbox" name="processing_pipeline_ai_vision" id="processing_pipeline_ai_vision" value="1" <?php if ($vbotPipelineAiVision) echo 'checked'; ?>>
                        </div>
                        <div class="input-group input-group-sm" style="max-width: 280px;">
                          <span class="input-group-text border-success" title="Đường dẫn thiết bị USB Camera cục bộ trên Linux/Pi"><i class="bi bi-camera-video"></i>&nbsp;USB</span>
                          <input type="text" class="form-control border-success" name="processing_pipeline_ai_vision_usb_device" id="processing_pipeline_ai_vision_usb_device" value="<?php echo htmlspecialchars($vbotPipelineAiVisionUsbDevice, ENT_QUOTES, 'UTF-8'); ?>" placeholder="/dev/video0">
                        </div>
                        <?php
                          //Kiểm tra nhanh công cụ chụp ảnh USB/Pi Camera có sẵn trên hệ thống (chỉ kiểm tra PATH bằng is_executable, 0 fork shell)
                          $visionToolStatus = [];
                          $visionSearchDirs = array_values(array_unique(array_filter(array_merge(
                            explode(PATH_SEPARATOR, (string)(getenv('PATH') ?: '')),
                            ['/usr/local/bin', '/usr/bin', '/bin', '/usr/sbin', '/sbin']
                          ))));
                          foreach (['ffmpeg', 'fswebcam', 'rpicam-still', 'libcamera-still'] as $visionTool) {
                            $visionFound = false;
                            foreach ($visionSearchDirs as $vDir) {
                              $candidateBin = rtrim($vDir, '/\\') . DIRECTORY_SEPARATOR . $visionTool;
                              if (@is_file($candidateBin) && @is_executable($candidateBin)) {
                                $visionFound = true;
                                break;
                              }
                            }
                            $visionToolStatus[$visionTool] = $visionFound;
                          }
                          $visionDevExists = @file_exists($vbotPipelineAiVisionUsbDevice);
                          $visionAnyTool = in_array(true, $visionToolStatus, true);
                        ?>
                        <div class="w-100 small">
                          <span class="badge <?php echo $visionDevExists ? 'bg-success' : 'bg-secondary'; ?>" title="Thiết bị camera USB"><?php echo htmlspecialchars($vbotPipelineAiVisionUsbDevice, ENT_QUOTES, 'UTF-8'); ?>: <?php echo $visionDevExists ? 'Có' : 'Không thấy'; ?></span>
                          <?php foreach ($visionToolStatus as $vtName => $vtFound) { ?>
                            <span class="badge <?php echo $vtFound ? 'bg-success' : 'bg-secondary'; ?>"><?php echo htmlspecialchars($vtName); ?>: <?php echo $vtFound ? 'Có' : 'Chưa cài'; ?></span>
                          <?php } ?>
                          <?php if (!$visionAnyTool) { ?>
                            <div class="text-danger mt-1">Chưa có công cụ chụp ảnh cho USB/Pi Camera. Cài bằng lệnh: <code>sudo apt install -y ffmpeg</code> (Camera Home Assistant không cần cài).</div>
                          <?php } ?>
                        </div>
                      </div>
                    </div>
                  </div>
                  </div>
                </div>

              </div>
              </div>
<div class="alert alert-success" role="alert">
                <div class="row mb-0 align-items-center">
                  <label class="col-sm-3 col-form-label fw-semibold text-info">Màn Hình, Giao Diện Biểu Cảm <i class="bi bi-question-circle-fill" onclick="show_message('Mặc định TẮT (khi tắt Python sẽ không khởi tạo luồng SSE /ai-face/events). Khi bật, mở trang Face.php trên điện thoại, máy tính bảng hoặc màn hình Pi để hiển thị 21 biểu cảm hoạt họa chuẩn theo thời gian thực khi VBot hoạt động (hỗ trợ cả 2 chế độ AI và VBot theo từ khóa).')"></i>:</label>
                  <div class="col-sm-9">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                      <div class="form-switch me-2">
                        <input class="form-check-input border-success" type="checkbox" name="processing_pipeline_face_display_sse" id="processing_pipeline_face_display_sse" value="1" <?php if ($vbotPipelineFaceSse) echo 'checked'; ?>>
                      </div>
                      <a href="Face.php" class="btn btn-sm btn-info rounded-pill" title="Mở Màn Hình Biểu Cảm, Hoạt Họa ở tab mới"><i class="bi bi-display"></i> Đi tới trang màn hình</a>
                    </div>
                  </div>
                </div>
                </div>

<div class="alert alert-primary" role="alert">
            <div class="row mb-3 align-items-center">
			
              <label for="keyword_language_primary" class="col-sm-3 col-form-label fw-semibold text-danger">Ngôn Ngữ Câu Lệnh Hệ Thống <i class="bi bi-question-circle-fill" onclick="show_message('Mỗi ngôn ngữ dùng một file resource/lang_keywords/&lt;locale&gt;.json, bao gồm vi-VN.json.<br/>Sau khi thay đổi cần Lưu Cài Đặt Và Restart VBot.')"></i>:</label>
              <div class="col-sm-9">
                <?php
                $keywordLocaleCurrent = str_replace('_', '-', (string)($Config['language']['primary'] ?? 'vi-VN'));
                $keywordLocaleOptions = [];
                $keywordLocaleStatuses = [];
                $keywordLocaleConflicts = [];
                $keywordLocaleInvalidFiles = [];
                $keywordLocaleReports = [];
                $keywordGroupsAreValid = static function ($groups) {
                  if (!is_array($groups) || $groups === []) return false;
                  foreach ($groups as $category => $phrases) {
                    if (!is_string($category) || trim($category) === '' || !is_array($phrases)) return false;
                    foreach ($phrases as $phrase) {
                      if (!is_string($phrase)) return false;
                    }
                  }
                  return true;
                };
                $keywordPhraseListIsValid = static function ($phrases) {
                  if (!is_array($phrases) || count($phrases) > 512) return false;
                  foreach ($phrases as $phrase) {
                    if (!is_string($phrase) || strlen($phrase) > 1024) return false;
                  }
                  return true;
                };
                $keywordWeatherIsValid = static function ($weather) use ($keywordPhraseListIsValid) {
                  if (!is_array($weather)) return false;
                  foreach (['intent', 'location_cleanup', 'administrative_prefixes'] as $section) {
                    $groups = $weather[$section] ?? [];
                    if (!is_array($groups)) return false;
                    foreach ($groups as $phrases) {
                      if (!$keywordPhraseListIsValid($phrases)) return false;
                    }
                  }
                  $days = $weather['days'] ?? [];
                  if (!is_array($days) || count($days) > 32) return false;
                  foreach ($days as $day) {
                    if (!is_array($day) || !is_int($day['offset'] ?? null) || !is_string($day['label'] ?? null)) return false;
                    foreach (['phrases', 'standalone_phrases'] as $field) {
                      if (!$keywordPhraseListIsValid($day[$field] ?? [])) return false;
                    }
                  }
                  $defaultDay = $weather['default_day'] ?? null;
                  return is_array($defaultDay)
                    && is_int($defaultDay['offset'] ?? null)
                    && is_string($defaultDay['label'] ?? null);
                };
                $keywordResponsesAreValid = null;
                $keywordResponsesAreValid = static function ($responses, $depth = 0) use (&$keywordResponsesAreValid) {
                  if (!is_array($responses) || $depth > 3 || count($responses) > 256) return false;
                  foreach ($responses as $key => $value) {
                    // json_decode chuyển khóa JSON dạng "0", "45"... trong
                    // responses.weather.codes thành int. Đây vẫn là khóa hợp lệ.
                    if ((!is_string($key) && !is_int($key)) || trim((string)$key) === '') return false;
                    if (is_array($value)) {
                      if (!$keywordResponsesAreValid($value, $depth + 1)) return false;
                    } elseif (!is_string($value) || strlen($value) > 4096) {
                      return false;
                    }
                  }
                  return true;
                };
                $keywordArrayIsList = static function ($value) {
                  if (!is_array($value)) return false;
                  return array_keys($value) === range(0, count($value) - 1);
                };
                $keywordMissingKeys = null;
                $keywordMissingKeys = static function ($reference, $candidate, $path = '') use (&$keywordMissingKeys, $keywordArrayIsList) {
                  if (!is_array($reference) || $keywordArrayIsList($reference)) return [];
                  if (!is_array($candidate) || $keywordArrayIsList($candidate)) return [$path !== '' ? $path : '(gốc)'];
                  $missing = [];
                  foreach ($reference as $key => $referenceValue) {
                    $childPath = $path === '' ? (string)$key : $path . '.' . $key;
                    if (!array_key_exists($key, $candidate)) {
                      $missing[] = $childPath;
                    } elseif (is_array($referenceValue) && !$keywordArrayIsList($referenceValue)) {
                      $missing = array_merge($missing, $keywordMissingKeys($referenceValue, $candidate[$key], $childPath));
                    }
                  }
                  return $missing;
                };
                $keywordPlaceholderErrors = null;
                $keywordPlaceholderErrors = static function ($reference, $candidate, $path = '') use (&$keywordPlaceholderErrors, $keywordArrayIsList) {
                  if (!is_array($reference) || !is_array($candidate)
                      || $keywordArrayIsList($reference) || $keywordArrayIsList($candidate)) return [];
                  $errors = [];
                  foreach ($reference as $key => $referenceValue) {
                    if (!array_key_exists($key, $candidate)) continue;
                    $candidateValue = $candidate[$key];
                    $childPath = $path === '' ? (string)$key : $path . '.' . $key;
                    if (is_array($referenceValue)) {
                      $errors = array_merge($errors, $keywordPlaceholderErrors($referenceValue, $candidateValue, $childPath));
                    } elseif (is_string($referenceValue) && is_string($candidateValue)) {
                      preg_match_all('/\{[A-Za-z_][A-Za-z0-9_]*\}/', $referenceValue, $referenceMatches);
                      preg_match_all('/\{[A-Za-z_][A-Za-z0-9_]*\}/', $candidateValue, $candidateMatches);
                      $referencePlaceholders = array_values(array_unique($referenceMatches[0] ?? []));
                      $candidatePlaceholders = array_values(array_unique($candidateMatches[0] ?? []));
                      sort($referencePlaceholders);
                      sort($candidatePlaceholders);
                      // Câu giờ được phép chọn định dạng 24 giờ hoặc 12 giờ.
                      if ($childPath === 'responses.time.current') {
                        $allowedTimePlaceholders = ['{hour_12}', '{hour_24}', '{minute}', '{period}'];
                        if (!in_array('{minute}', $candidatePlaceholders, true)
                            || array_diff($candidatePlaceholders, $allowedTimePlaceholders) !== []) {
                          $errors[] = $childPath;
                        }
                      } elseif ($referencePlaceholders !== $candidatePlaceholders) {
                        $errors[] = $childPath;
                      }
                    }
                  }
                  return $errors;
                };
                $keywordTypeErrors = null;
                $keywordTypeErrors = static function ($reference, $candidate, $path = '') use (&$keywordTypeErrors, $keywordArrayIsList) {
                  $errors = [];
                  if (is_array($reference)) {
                    if (!is_array($candidate) || $keywordArrayIsList($reference) !== $keywordArrayIsList($candidate)) {
                      return [$path !== '' ? $path : '(gốc)'];
                    }
                    if ($keywordArrayIsList($reference)) {
                      if ($reference !== [] && $candidate !== []) {
                        $referenceType = gettype($reference[0]);
                        foreach ($candidate as $item) {
                          if (gettype($item) !== $referenceType) return [$path];
                        }
                      }
                      return [];
                    }
                    foreach ($reference as $key => $referenceValue) {
                      if (!array_key_exists($key, $candidate)) continue;
                      $childPath = $path === '' ? (string)$key : $path . '.' . $key;
                      $errors = array_merge($errors, $keywordTypeErrors($referenceValue, $candidate[$key], $childPath));
                    }
                    return $errors;
                  }
                  if (gettype($reference) !== gettype($candidate)) $errors[] = $path;
                  return $errors;
                };
                $keywordReferenceFile = dirname(__DIR__) . '/resource/lang_keywords/vi-VN.json';
                $keywordReferenceRaw = @file_get_contents($keywordReferenceFile);
                $keywordReferenceData = is_string($keywordReferenceRaw) ? json_decode($keywordReferenceRaw, true) : null;
                if (!is_array($keywordReferenceData)) $keywordReferenceData = [];
                $keywordSchemaSections = ['actions', 'objects', 'adverbs', 'weather', 'responses', 'values'];
                $keywordReferenceSchema = array_intersect_key($keywordReferenceData, array_flip($keywordSchemaSections));
                $keywordFindConflicts = static function ($data) {
                  $conflicts = [];
                  // Trùng trong adverbs thường là có chủ đích (từ bổ nghĩa/làm sạch).
                  // Chỉ cảnh báo nhóm có thể làm thay đổi intent chính.
                  foreach (['actions', 'objects'] as $section) {
                    $locations = [];
                    foreach (($data[$section] ?? []) as $category => $phrases) {
                      if (!is_array($phrases)) continue;
                      foreach ($phrases as $phrase) {
                        if (!is_string($phrase)) continue;
                        $normalized = preg_replace('/\s+/u', ' ', trim($phrase));
                        $normalized = function_exists('mb_strtolower')
                          ? mb_strtolower($normalized, 'UTF-8') : strtolower($normalized);
                        if ($normalized === '') continue;
                        $locations[$normalized][$section . '.' . $category] = true;
                      }
                    }
                    foreach ($locations as $phrase => $groups) {
                      if (count($groups) > 1) $conflicts[$phrase] = $groups;
                    }
                  }
                  return $conflicts;
                };
                foreach (glob(dirname(__DIR__) . '/resource/lang_keywords/*.json') ?: [] as $keywordLocaleFile) {
                  if (substr(basename($keywordLocaleFile), -13) === '.example.json') {
                    continue;
                  }
                  $keywordLocaleName = pathinfo($keywordLocaleFile, PATHINFO_FILENAME);
                  $keywordLocaleValid = preg_match('/^[A-Za-z]{2,3}(?:-[A-Za-z0-9]{2,8})?$/', $keywordLocaleName) === 1;
                  $keywordLocaleSize = @filesize($keywordLocaleFile);
                  $keywordLocaleRaw = ($keywordLocaleValid && $keywordLocaleSize !== false && $keywordLocaleSize > 0 && $keywordLocaleSize <= 524288)
                    ? @file_get_contents($keywordLocaleFile) : false;
                  $keywordLocaleData = is_string($keywordLocaleRaw) ? json_decode($keywordLocaleRaw, true) : null;
                  $keywordLocaleDeclared = is_array($keywordLocaleData) ? str_replace('_', '-', trim((string)($keywordLocaleData['locale'] ?? ''))) : '';
                  $keywordLocaleSections = is_array($keywordLocaleData)
                    ? array_values(array_intersect(['actions', 'objects', 'adverbs'], array_keys($keywordLocaleData))) : [];
                  $keywordLocaleValid = $keywordLocaleValid
                    && is_array($keywordLocaleData)
                    && json_last_error() === JSON_ERROR_NONE
                    && strcasecmp($keywordLocaleDeclared, $keywordLocaleName) === 0
                    && (!isset($keywordLocaleData['schema_version']) || $keywordLocaleData['schema_version'] === 1)
                    && (!isset($keywordLocaleData['inherit_fallback']) || is_bool($keywordLocaleData['inherit_fallback']))
                    && $keywordLocaleSections !== [];
                  foreach ($keywordLocaleSections as $keywordLocaleSection) {
                    if (!$keywordGroupsAreValid($keywordLocaleData[$keywordLocaleSection])) {
                      $keywordLocaleValid = false;
                      break;
                    }
                  }
                  if (isset($keywordLocaleData['weather']) && !$keywordWeatherIsValid($keywordLocaleData['weather'])) {
                    $keywordLocaleValid = false;
                  }
                  if (isset($keywordLocaleData['responses']) && !$keywordResponsesAreValid($keywordLocaleData['responses'])) {
                    $keywordLocaleValid = false;
                  }
                  if (isset($keywordLocaleData['values']) && !is_array($keywordLocaleData['values'])) {
                    $keywordLocaleValid = false;
                  }
                  if (strcasecmp($keywordLocaleName, 'vi-VN') === 0
                      && count($keywordLocaleSections) !== 3) {
                    $keywordLocaleValid = false;
                  }
                  $keywordCandidateSchema = is_array($keywordLocaleData)
                    ? array_intersect_key($keywordLocaleData, array_flip($keywordSchemaSections)) : [];
                  $keywordLocaleMissingKeys = $keywordLocaleValid
                    ? $keywordMissingKeys($keywordReferenceSchema, $keywordCandidateSchema) : [];
                  $keywordLocalePlaceholderErrors = $keywordLocaleValid
                    ? $keywordPlaceholderErrors($keywordReferenceSchema, $keywordCandidateSchema) : [];
                  $keywordLocaleTypeErrors = $keywordLocaleValid
                    ? $keywordTypeErrors($keywordReferenceSchema, $keywordCandidateSchema) : [];
                  $keywordLocaleInherits = is_array($keywordLocaleData)
                    && ($keywordLocaleData['inherit_fallback'] ?? true) !== false;
                  if ($keywordLocalePlaceholderErrors !== [] || $keywordLocaleTypeErrors !== []
                      || ($keywordLocaleMissingKeys !== [] && !$keywordLocaleInherits)) {
                    $keywordLocaleValid = false;
                  }
                  $keywordInvalidReason = '';
                  $keywordLocaleFoundConflicts = is_array($keywordLocaleData)
                    ? $keywordFindConflicts($keywordLocaleData) : [];
                  if ($keywordLocaleValid) {
                    $keywordLocaleLabel = trim((string)($keywordLocaleData['name'] ?? ''));
                    $keywordLocaleOptions[$keywordLocaleName] = $keywordLocaleLabel !== ''
                      ? $keywordLocaleLabel : $keywordLocaleName;
                    $keywordLocaleConflicts[$keywordLocaleName] = $keywordLocaleFoundConflicts;
                    $keywordLocaleStatus = $keywordLocaleMissingKeys === []
                      ? 'Hợp lệ'
                      : 'Thiếu ' . count($keywordLocaleMissingKeys) . ' khóa — kế thừa vi-VN';
                    $keywordLocaleStatuses[$keywordLocaleName] = $keywordLocaleStatus;
                  } else {
                    $keywordInvalidReason = 'sai cấu trúc hoặc kiểu dữ liệu';
                    if (is_array($keywordLocaleData)
                        && isset($keywordLocaleData['schema_version'])
                        && $keywordLocaleData['schema_version'] !== 1) {
                      $keywordInvalidReason = 'schema_version không được hỗ trợ; hiện chỉ chấp nhận phiên bản 1';
                    } elseif ($keywordLocaleSize !== false && $keywordLocaleSize > 524288) {
                      $keywordInvalidReason = 'kích thước vượt quá 512 KB';
                    } elseif ($keywordLocalePlaceholderErrors !== []) {
                      $keywordInvalidReason = 'sai placeholder: ' . implode(', ', array_slice($keywordLocalePlaceholderErrors, 0, 3));
                    } elseif ($keywordLocaleTypeErrors !== []) {
                      $keywordInvalidReason = 'sai kiểu dữ liệu: ' . implode(', ', array_slice($keywordLocaleTypeErrors, 0, 3));
                    } elseif ($keywordLocaleMissingKeys !== [] && !$keywordLocaleInherits) {
                      $keywordInvalidReason = 'thiếu ' . count($keywordLocaleMissingKeys) . ' khóa nhưng đã tắt kế thừa';
                    }
                    $keywordLocaleInvalidFiles[] = basename($keywordLocaleFile) . ' (' . $keywordInvalidReason . ')';
                  }
                  $keywordLocaleReports[basename($keywordLocaleFile)] = [
                    'file' => basename($keywordLocaleFile),
                    'locale' => $keywordLocaleDeclared,
                    'size' => $keywordLocaleSize !== false ? (int)$keywordLocaleSize : 0,
                    'valid' => (bool)$keywordLocaleValid,
                    'inherits' => (bool)$keywordLocaleInherits,
                    'status' => $keywordLocaleValid
                      ? ($keywordLocaleStatuses[$keywordLocaleName] ?? 'Hợp lệ')
                      : 'Không hợp lệ: ' . $keywordInvalidReason,
                    'sections' => $keywordLocaleSections,
                    'missing' => array_values($keywordLocaleMissingKeys),
                    'placeholders' => array_values($keywordLocalePlaceholderErrors),
                    'types' => array_values($keywordLocaleTypeErrors),
                    'conflicts' => array_keys($keywordLocaleFoundConflicts),
                  ];
                }
                ksort($keywordLocaleOptions, SORT_NATURAL | SORT_FLAG_CASE);
                ksort($keywordLocaleReports, SORT_NATURAL | SORT_FLAG_CASE);
                if ($keywordLanguageCheckAjax) {
                  $keywordCheckFile = (string)($_GET['file'] ?? '');
                  $keywordCheckSafe = $keywordCheckFile !== ''
                    && strlen($keywordCheckFile) <= 128
                    && basename($keywordCheckFile) === $keywordCheckFile
                    && preg_match('/^[A-Za-z0-9._-]+\.json$/', $keywordCheckFile) === 1;
                  if (ob_get_level() > 0) ob_clean();
                  header('Content-Type: application/json; charset=UTF-8');
                  header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
                  header('X-Content-Type-Options: nosniff');
                  if (!$keywordCheckSafe || !isset($keywordLocaleReports[$keywordCheckFile])) {
                    http_response_code(404);
                    echo json_encode(['success' => false, 'error' => 'Không tìm thấy file ngôn ngữ hợp lệ.'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                  } else {
                    echo json_encode(['success' => true, 'report' => $keywordLocaleReports[$keywordCheckFile]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                  }
                  exit;
                }
                $keywordLocaleCurrentAvailable = false;
                foreach (array_keys($keywordLocaleOptions) as $keywordLocaleAvailable) {
                  if (strcasecmp($keywordLocaleCurrent, $keywordLocaleAvailable) === 0) {
                    $keywordLocaleCurrent = $keywordLocaleAvailable;
                    $keywordLocaleCurrentAvailable = true;
                    break;
                  }
                }
                ?>
                <select class="form-select border-success" name="keyword_language_primary" id="keyword_language_primary" required>
                  <?php if (!$keywordLocaleCurrentAvailable): ?>
                    <option value="<?php echo htmlspecialchars($keywordLocaleCurrent, ENT_QUOTES, 'UTF-8'); ?>" selected>
                      <?php echo htmlspecialchars($keywordLocaleCurrent . ' (không tìm thấy hoặc không hợp lệ)', ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                  <?php endif; ?>
                  <?php foreach ($keywordLocaleOptions as $keywordLocaleOption => $keywordLocaleLabel): ?>
                    <option value="<?php echo htmlspecialchars($keywordLocaleOption, ENT_QUOTES, 'UTF-8'); ?>" <?php echo strcasecmp($keywordLocaleCurrent, $keywordLocaleOption) === 0 ? 'selected' : ''; ?>>
                      <?php echo htmlspecialchars($keywordLocaleLabel . ' — ' . $keywordLocaleOption . '.json [' . ($keywordLocaleStatuses[$keywordLocaleOption] ?? 'Hợp lệ') . ']', ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                  <?php endforeach; ?>
                </select>
                <div class="form-text">Tự quét và đối chiếu file JSON với vi-VN.json khi tải trang. Trạng thái Hợp lệ hoặc Thiếu khóa được hiển thị trong danh sách, cần restart VBot để áp dụng.</div>
                <div class="form-text text-danger fw-semibold">Lưu ý: Cần lựa chọn Speak To Text (STT) và Text To Speak (TTS) có ngôn ngữ tương ứng với ngôn ngữ câu lệnh để nhận dạng và phản hồi chính xác.</div>
                <?php if (($keywordLocaleConflicts[$keywordLocaleCurrent] ?? []) !== []): ?>
                  <div class="small text-warning mt-1">Cảnh báo: File đang chọn có <?php echo count($keywordLocaleConflicts[$keywordLocaleCurrent]); ?> keyword nằm trong nhiều category của cùng một nhóm chức năng. File vẫn hợp lệ nhưng nên kiểm tra để tránh nhận nhầm lệnh.</div>
                <?php endif; ?>
                <?php if ($keywordLocaleInvalidFiles !== []): ?>
                  <div class="small text-warning mt-1">Bỏ qua file không hợp lệ: <?php echo htmlspecialchars(implode(', ', $keywordLocaleInvalidFiles), ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endif; ?>
                <div class="card border-primary mt-3" id="keyword-language-checker">
                  <div class="card-body py-3">
                    <strong class="text-primary d-block mb-2"><i class="bi bi-filetype-json"></i> Kiểm Tra Cấu Trúc File Json Ngôn Ngữ</strong>
                    <div class="input-group mb-3">
                      <select class="form-select border-primary" id="keyword_language_check_file" aria-label="File ngôn ngữ cần kiểm tra">
                        <?php foreach ($keywordLocaleReports as $keywordReportFile => $keywordReport): ?>
                          <option value="<?php echo htmlspecialchars($keywordReportFile, ENT_QUOTES, 'UTF-8'); ?>" <?php echo strcasecmp($keywordReportFile, $keywordLocaleCurrent . '.json') === 0 ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($keywordReportFile . ' — ' . $keywordReport['status'], ENT_QUOTES, 'UTF-8'); ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                      <button type="button" class="btn btn-secondary" id="keyword_language_check_view"><i class="bi bi-eye"></i> Xem JSON</button>
                      <button type="button" class="btn btn-primary" id="keyword_language_check_run"><i class="bi bi-check2-circle"></i> Kiểm Tra</button>
                    </div>
                    <button type="button" class="btn btn-sm btn-success mb-2" id="keyword_language_check_download" disabled><i class="bi bi-download"></i> Tải Báo Cáo JSON</button>
                    <div id="keyword_language_check_result" class="small alert alert-secondary mb-0" role="status" aria-live="polite">Chọn file và bấm Xem Kết Quả.</div>
                    <div class="form-text">Công cụ chỉ đọc và kiểm tra file trong <code>resource/lang_keywords</code>; không lưu cấu hình và không restart VBot.</div>
                  </div>
                </div>

              </div>
            </div>
            </div>
		</div>
            <div class="card accordion" id="accordion_button_ssh">
              <div class="card-body">
                <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_ssh" aria-expanded="false" aria-controls="collapse_button_ssh">
                  Cấu Hình Kết Nối SSH Server <font color="red"> (Bắt Buộc)</font>:
                </h5>
                <div id="collapse_button_ssh" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_ssh">
				<div class="alert alert-success" role="alert">
                  <?php
                  echo input_field('ssh_port', 'Cổng kết nối', $Config['ssh_server']['ssh_port'] ?? 22, 'required', 'number', '1', '', '', '<font color="red" size="6" title="Bắt Buộc Nhập">*</font>', 'border-danger', '', '', '', '', '');
                  echo input_field('ssh_username', 'Tài Khoản', $Config['ssh_server']['ssh_username'], 'required', 'text', '', '', '', '<font color="red" size="6" title="Bắt Buộc Nhập">*</font>', 'border-danger', '', '', '', '', '');
                  echo input_field('ssh_password', 'Mật khẩu', $Config['ssh_server']['ssh_password'], 'required', 'text', '', '', '', '<font color="red" size="6" title="Bắt Buộc Nhập">*</font>', 'border-danger', '', '', '', '', '');
                  ?>
                  <div class="row mb-3">
                    <b class="text-danger">Bạn Muốn Truy Cập Thẳng Vào Thiết Bị Raspberry Pi: <a href="https://bitvise.com/ssh-client-download" target="_blank">Hãy Tải Và Cài Đặt Phần Mềm Truy Cập Bằng SSH Trên Máy Tính Tại Đây</a></b>
                  </div>
                  <center><button type="button" class="btn btn-success rounded-pill" onclick="checkSSHConnection('<?php echo $serverIp; ?>')">Kiểm tra kết nối SSH</button></center>
                </div>
              </div>
            </div>
            </div>
      <div class="card accordion border-0" id="accordion_button_call_local_lan">
      <div class="card-body">

<h5 class="card-title accordion-button collapsed text-danger" role="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_call_local_lan" aria-expanded="false" aria-controls="collapse_button_call_local_lan">
    Gọi Điện Trong Mạng Nội Bộ, Call Local Lan: <?php echo !empty($Config['lan_calls']['active']) ? '<font color=green>&nbsp;Đang Bật</font>' : '<font color=red>&nbsp;Đang Tắt</font>'; ?>
</h5>

<div id="collapse_button_call_local_lan" class="accordion-collapse collapse" aria-labelledby="headingThree">
<div class="alert alert-success border-0" role="alert">
            <?php
$lanSettings=$Config['lan_calls']??[];
if (!empty($lanConfigError)) {
    foreach ($_POST as $field=>$value) {
        if (strpos($field,'lan_pjsip_')===0 && is_string($value)) $lanSettings['pjsip'][substr($field,10)]=$value;
        elseif (strpos($field,'lan_')===0 && is_string($value)) $lanSettings[substr($field,4)]=$value;
    }
    $lanSettings['active']=isset($_POST['lan_active']);
    $lanSettings['use_mdns_id']=isset($_POST['lan_use_mdns_id']);
}
$lanAutomaticIdentity=($lanSettings['use_mdns_id']??true)===true;
$lanLocalIdentity=$lanAutomaticIdentity?vbotStableDeviceId():($lanSettings['id']??'');
$lanDisplayKey=trim((string)($lanSettings['shared_key']??''));
if ($lanDisplayKey==='') $lanDisplayKey='vbot_call_lan_audio';
?>
<div class="col-12" id="lanCallConfiguration">
<h2 class="h5">Cấu hình gọi nội bộ</h2>
<p><a href="FAQ.php#native-audio-prebuilt" class="btn btn-outline-primary btn-sm" target="_blank" rel="noopener noreferrer"><i class="bi bi-book"></i> Hướng dẫn cài đặt PJSIP và WebRTC 2.1</a></p>
<input type="hidden" name="lan_settings_present" value="1">
<input type="hidden" name="lan_enabled_control_present" value="1">
<input type="hidden" name="lan_browser_call_present" value="1">
<input type="hidden" name="lan_audio_port" value="<?= vbotLANEscape($lanSettings['audio_port']??5011) ?>">
<p class="form-text">Các tùy chọn được lưu vào Config.json → lan_calls. Lưu cài đặt và khởi động lại VBot để áp dụng. Danh sách loa và thao tác gọi nằm ở <a href="LAN_Calls.php">Gọi điện LAN</a>.</p>
<?php
echo switch_field('lan_active','Bật gọi điện LAN khi VBot khởi động',!empty($lanSettings['active']));
echo switch_field('lan_browser_call_active','Cho phép gọi từ trình duyệt tới loa này',!empty($lanSettings['browser_call']['active']),
    'Cần bật gọi LAN và mở WebUI bằng HTTPS. Mic dùng chung với VBot; AEC/NS/AGC không xử lý hai lần.');
echo switch_field('lan_use_mdns_id','Dùng ID mDNS ổn định của loa',$lanAutomaticIdentity,'Dùng chung danh tính với Multiroom.','','lanUseMdnsId');
foreach (['id'=>['ID loa này','vbot_local'],'control_port'=>['Điều khiển cuộc gọi TCP',5010],'output_device'=>['Thiết bị phát ALSA','default'],'ring_timeout'=>['Chờ nhận cuộc gọi (giây)',30],'max_duration'=>['Thời lượng tối đa (giây)',3600]] as $key=>$field) {
    $value=$key==='control_port'?5010:($key==='id' && $lanLocalIdentity!==''?$lanLocalIdentity:($lanSettings[$key]??$field[1]));
    $attrs='required'.(($key==='control_port' || ($key==='id' && $lanAutomaticIdentity))?' readonly':'');
    $help=$key==='id'?'Khi dùng ID mDNS, ID lấy tự động từ phần cứng của loa. Sao chép ID này vào danh sách loa đích trên loa còn lại; không dùng ID MQTT.':'';
    echo input_field('lan_'.$key,$field[0],$value,$attrs,is_int($field[1])?'number':'text','','','',$help,in_array($key,['id','control_port','output_device'],true)?'border-danger':'border-success');
}
?>
<p class="form-text">Tên loa được lấy từ hồ sơ: <strong><?= vbotLANEscape($Config['contact_info']['full_name']??'Loa VBot') ?></strong>. Chỉnh tên tại <a href="Users_Profile.php">Hồ sơ người dùng</a> rồi khởi động lại VBot để áp dụng.</p>
<?php
echo input_field('lan_shared_key','Khóa chung giữa các loa',$lanDisplayKey,'autocomplete="off" spellcheck="false" maxlength="200" placeholder="Nhập khóa từ 16 đến 200 ký tự"','text','','','',
    'Các loa cần cùng khóa, từ 16–200 ký tự ASCII, không có khoảng trắng bên trong. Khoảng trắng đầu/cuối tự bỏ khi lưu.','border-danger');
echo select_field('lan_mode','Chế độ microphone khi nhận',['full_duplex'=>'Hai chiều đồng thời','push_to_talk'=>'Nhấn giữ để nói'],$lanSettings['mode']??'full_duplex');
echo input_field('lan_auto_accept_delay','Chờ trước khi tự nhận (giây)',$lanSettings['auto_accept_delay']??3,'','number','1','0','30',
    'Mặc định 3 giây. Chỉ áp dụng cho loa được chọn tự nhận trong danh sách Gọi điện LAN; các loa khác nhận thủ công.');
require __DIR__.'/includes/LANCallRingtones.php';
$lanButtonOptions=[];
if (($Config['smart_config']['button_active']['button_type']??'')==='respeaker_2_mic_pi_hat_v1_0') {
    $lanButtonOptions['respeaker']=vbotLANEscape('ReSpeaker 2-Mics Pi HAT v1.0 (1 nút GPIO17)');
    $lanDisabledButtons=[];
} else foreach (($Config['smart_config']['button']??[]) as $buttonName=>$button) {
    $lanButtonOptions[vbotLANEscape($buttonName)]=vbotLANEscape($buttonName.' — GPIO '.($button['gpio']??'').(empty($button['active'])?' (đang tắt)':''));
}
require __DIR__.'/includes/LANCallReceiveControls.php';
?>
<div class="border border-success rounded p-3 mb-3">
<h6 class="border-bottom pb-2">Kết nối PJSIP &amp; Xử lý âm thanh cuộc gọi (LAN / Trình duyệt)</h6>
<input type="hidden" name="lan_pjsip_settings_present" value="1">
<?php
$lanPjsip=array_merge(vbotLANCallPjsipDefaults(),is_array($lanSettings['pjsip']??null)?$lanSettings['pjsip']:[]);
echo input_field('lan_pjsip_runtime','Thư mục PJSIP Runtime',$lanPjsip['runtime'],'required','text','','','','','border-danger');
foreach (['sip_port'=>5060,'rtp_port'=>40000] as $field=>$default) {
    echo input_field('lan_pjsip_'.$field,$field==='sip_port'?'SIP UDP (cố định)':'Cổng bắt đầu RTP UDP',
        $field==='sip_port'?5060:($lanPjsip[$field]??$default),$field==='sip_port'?'readonly':'required','number','1','1024',$field==='rtp_port'?'65526':'65535','','border-danger');
}
echo select_field('lan_pjsip_codec','Codec âm thanh SIP/RTP',[
    'G722/16000/1'=>'G.722 — Băng rộng 16 kHz (khuyên dùng)',
    'PCMU/8000/1'=>'PCMU (G.711 μ-law) — 8 kHz',
    'PCMA/8000/1'=>'PCMA (G.711 A-law) — 8 kHz',
],(string)$lanPjsip['codec']);
echo input_field('lan_pjsip_capture_gain','Gain mic cuộc gọi (sau AEC3)',$lanPjsip['capture_gain'],'required','number','0.05','0.05','64','Nhân sau khử vọng AEC3 và ngay trước bộ WebRTC NS + AGC dùng chung (từ 0.05 đến 64). Để 1 để bộ AGC tự cân bằng giọng nói mà không phóng đại tiếng vọng dư hay gây vỡ tiếng khi nói gần.<br><br><b>Mạch VBot AIO I2S:</b> 1<br><b>Mạch VBot AIO WM8960:</b> 1','border-success');
echo input_field('lan_pjsip_output_gain','Hệ số âm lượng loa cuộc gọi',$lanPjsip['output_gain'],'required','number','0.01','0.01','1','Tỷ lệ biên độ âm thanh phát ra loa khi gọi (từ 0.01 đến 1.0). Để 0.5 giúp đàm thoại hai chiều rõ tiếng, tránh bão hòa loa gây dội ngược vào mic.<br><br><b>Mạch VBot AIO I2S:</b> 0.5<br><b>Mạch VBot AIO WM8960:</b> 0.5','border-success');
echo input_field('lan_pjsip_playback_latency_ms','Buffer loa cuộc gọi (ms)',$lanPjsip['playback_latency_ms'],'required','number','1','20','200','Độ dài bộ đệm ALSA khi phát âm thanh cuộc gọi trực tiếp 16 kHz (20–200 ms). Mặc định 100 ms giúp chống hụt gói qua mạng LAN.<br><br><b>Mạch VBot AIO I2S:</b> 100 ms<br><b>Mạch VBot AIO WM8960:</b> 100 ms','border-success');
echo input_field('lan_pjsip_capture_delay_ms','Độ trễ mic cuộc gọi bổ sung (ms)',$lanPjsip['capture_delay_ms'],'required','number','1','-100','500','Cộng thêm vào độ trễ ALSA khi gọi (khác với phát nhạc vì âm thanh cuộc gọi mở thẳng thiết bị ALSA 16 kHz, không qua Loopback; mạch WM8960 đi qua thêm tầng trộn mic dsnoop nên trễ hơn mạch I2S khoảng 24 ms).<br><br><b>Mạch VBot AIO I2S:</b> 0 ms<br><b>Mạch VBot AIO WM8960:</b> 24 ms','border-success');
echo input_field('lan_pjsip_render_clock_ppm','Bù clock tham chiếu cuộc gọi (ppm)',$lanPjsip['render_clock_ppm'],'required','number','1','-3000','3000','Bù chênh lệch tốc độ xung nhịp giữa phát và thu trong cuộc gọi (-3000 đến 3000 ppm). Cả mạch I2S và WM8960 đều dùng chung thạch anh phần cứng cho loa và mic nên đặt chuẩn 0 ppm.<br><br><b>Mạch VBot AIO I2S:</b> 0 ppm<br><b>Mạch VBot AIO WM8960:</b> 0 ppm','border-success');
?>
<p class="form-text">Áp dụng chung cho cả Gọi nội bộ LAN (PJSIP) và Gọi từ trình duyệt WebUI. Mic dùng chung PvRecorder; AEC cuộc gọi và NS/AGC chung chỉ xử lý một lần. Cổng audio_port cũ không còn dùng cho RTP PJSIP.</p>
<?php $lanBoardPreset = vbotLANCallBoardPreset(); ?>
<div class="d-flex flex-wrap align-items-center gap-2 mt-3">
  <button type="button" class="btn btn-primary" id="lan_calls_reset_defaults"
    data-board-preset="<?= vbotLANEscape(json_encode($lanBoardPreset, JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)) ?>"
    onclick="resetLANCallBoardDefaults(this)">
    <i class="bi bi-arrow-counterclockwise"></i> Đặt lại mặc định các thông số
  </button>
  <span class="form-text m-0">Nhận diện mạch: <?= vbotLANEscape($lanBoardPreset['label']) ?></span>
  <?= vbotConfigHelpIcon('Kiểm tra /os_image_created.txt trên thiết bị: nếu có chữ i2s sẽ đặt thông số chuẩn cho mạch VBot AIO I2S (capture_delay_ms = 0 ms, render_clock_ppm = 0, capture_gain = 1); nếu không có chữ i2s sẽ đặt thông số chuẩn cho mạch VBot AIO WM8960 (capture_delay_ms = 24 ms, render_clock_ppm = 0, capture_gain = 1). Đồng thời đặt lại thiết bị phát ALSA, chế độ gọi, thời gian chờ, cổng RTP, codec G.722, hệ số loa 0.5 và buffer 100 ms. Giữ nguyên công tắc bật/tắt, ID loa, khóa chung, nhạc chuông và nút nhấn. Nhấn Lưu Cài Đặt rồi khởi động lại VBot để áp dụng.') ?>
</div>
</div>
</div>
<script>document.getElementById('lanUseMdnsId').addEventListener('change',function(){document.getElementById('lan_id').readOnly=this.checked;});</script>
<script>
(() => {
    const container=document.getElementById('lanCallConfiguration');
    const enabled=container.querySelector('[name="lan_active"]');
    const requiredControls=Array.from(container.querySelectorAll('[required]'));
    const sync=()=>requiredControls.forEach(control=>{ control.required=enabled.checked; });
    enabled.addEventListener('change',sync);sync();
    const mic=container.querySelector('[name="lan_mic_button_mute"]');
    const endButton=container.querySelector('[name="lan_end_button"]');
    const endPress=container.querySelector('[name="lan_end_button_press"]');
    const syncMic=()=>{
        const reserved=mic.checked && endButton.value==='mic';
        for(const option of endPress.options)option.disabled=reserved && option.value!=='hold';
        if(reserved)endPress.value='hold';
    };
    mic.addEventListener('change',syncMic);endButton.addEventListener('change',syncMic);syncMic();

})();
</script>
<script src="assets/js/lan-ringtones.js?v=<?php echo $Cache_UI_Ver; ?>" defer></script>

      </div>
      </div>
      </div>
      </div>
            <div class="card accordion" id="accordion_button_webui_path">
              <div class="card-body">
                <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_webui_path" aria-expanded="false" aria-controls="collapse_button_webui_path">
                  Cấu Hình Web Interface/Cloudflare Tunnel/Tailscale Funnel (Giao Diện):
                </h5>
                <div id="collapse_button_webui_path" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_webui_path">
                <div class="alert alert-success" role="alert">   <div class="row mb-3">
                    <label class="col-sm-3 col-form-label">Danh s&#225;ch thi&#7871;t b&#7883; &#273;&#227; &#273;&#7891;ng b&#7897;</label>
                    <div class="col-sm-9">
                      <div class="form-switch">
                        <input class="form-check-input border-success" type="checkbox" name="webui_errors_display" id="webui_errors_display" <?php echo $Config['web_interface']['errors_display'] ? 'checked' : ''; ?>>
                      </div>
                    </div>
                  </div>
                  <div class="row mb-3">
                    <label class="col-sm-3 col-form-label">Cho Phép Truy Cập Bên Ngoài Internet <i class="bi bi-question-circle-fill" onclick="show_message('Cần kích hoạt lần đầu trong Tab: <b>Command/Terminal -> WebUI External -> Kích Hoạt WebUI Ra Internet</b><br/><br/> - Sau đó Reboot lại hệ thống hoặc restart lại Apache2 để áp dụng<br/><br/>- Bạn có thể trỏ Tên Miền, Domain, DNS, thông qua Modem, Route, VPN, V..v... về địa chỉ ip Local của thiết bị này bình thường<br/><br/>- Để đảm bảo an toàn khi truy cập bên ngoài Internet bạn nên kích hoạt mật khẩu đăng nhập WebUI và đổi mật khẩu mặc định: <b>Cá Nhân -> Cài Đặt -> Bật Đăng Nhập WebUI</b>')"></i> :</label>
                    <div class="col-sm-9">
                      <div class="form-switch">
                        <input class="form-check-input border-success" type="checkbox" name="webui_external" id="webui_external" <?php echo $Config['web_interface']['external']['active'] ? 'checked' : ''; ?>>
                      </div>
                    </div>
                  </div>
                  <div class="row mb-3">
                    <label class="col-sm-3 col-form-label">Bảo Mật: Chặn Xem/Tải Tệp <i class="bi bi-question-circle-fill" onclick="show_message('Khi bật, WebUI chặn xem và tải xuống Config.json, token, credentials và chỉ cho phép truy cập các vùng tệp công khai khi không bật đăng nhập. Khi tắt, WebUI cho phép xem và tải tệp theo quyền truy cập đường dẫn cũ. Chỉ nên tắt tạm thời trong mạng nội bộ tin cậy.')"></i> :</label>
                    <div class="col-sm-9">
                      <div class="form-switch">
                        <input class="form-check-input border-success" type="checkbox" name="webui_file_access_security" id="webui_file_access_security" <?php echo !array_key_exists('file_access_security', $Config['web_interface']) || !empty($Config['web_interface']['file_access_security']) ? 'checked' : ''; ?>>
                      </div>
                      <div class="form-text text-danger">Khuyến nghị luôn bật khi sử dụng Cloudflare Tunnel hoặc Tailscale Funnel.</div>
                    </div>
                  </div>
                  <?php
                  echo input_field('webui_path', 'Path (Đường Dẫn) ', $directory_path, 'required', 'text', '', '', '', '<font color="red" size="6" title="Bắt Buộc Nhập">*</font>', 'border-success', 'Cập Nhật', 'update_webui_link(\'' . $directory_path . '\')', 'btn btn-success border-success', 'onclick', '');
                  ?>
                  <div class="row mb-3">
                    <b class="text-danger">Nếu sử dụng Cloudflared Tunnel để gắn tên miền/domain truy cập bên ngoài Internet:</b>
                    <div class="d-flex flex-wrap gap-2 mt-2">
                      <a href="Cloudflare_Tunnel.php" class="btn btn-primary btn-sm" onclick="loading('show')"><i class="bi bi-cloud-check"></i> Quản Lý Cloudflare Tunnel</a>
                      <a href="FAQ.php#accordion_button_Cloudflare_Tunnel" class="btn btn-outline-primary btn-sm" target="_blank" rel="noopener noreferrer"><i class="bi bi-book"></i> Xem Hướng Dẫn Cài Đặt</a>
                    </div>
                  </div>
                  <div class="row mb-3">
                    <b class="text-danger">Nếu sử dụng Tailscale Funnel để tạo URL HTTPS truy cập WebUI từ bên ngoài Internet:</b>
                    <div class="d-flex flex-wrap gap-2 mt-2">
                      <a href="Tailscale_Funnel.php" class="btn btn-success btn-sm" onclick="loading('show')"><i class="bi bi-globe2"></i> Quản Lý Tailscale Funnel</a>
                      <a href="FAQ.php#accordion_button_Tailscale_Funnel" class="btn btn-outline-success btn-sm" target="_blank" rel="noopener noreferrer"><i class="bi bi-book"></i> Xem Hướng Dẫn Cài Đặt</a>
                    </div>
                    <div class="form-text mt-2"><i class="bi bi-terminal"></i> Cài đặt, đăng nhập hoặc cấp quyền Funnel lần đầu cần truy cập SSH để chạy lệnh và mở URL xác thực do Tailscale cung cấp.</div>
                  </div>
                </div>
              </div>
            </div>
            </div>
            <div class="card accordion" id="accordion_button_setting_API">
              <div class="card-body">
                <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_setting_API" aria-expanded="false" aria-controls="collapse_button_setting_API">
                  Cấu Hình API VBot Server: <?php echo $Config['api']['active'] ? '<font color=green>&nbsp;Đang Bật</font>' : '<font color=red>&nbsp;Đang Tắt</font>'; ?>
                </h5>
                <div id="collapse_button_setting_API" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_setting_API">
                  <div class="alert alert-success" role="alert"> <div class="row mb-3">
                    <label class="col-sm-3 col-form-label">Kích Hoạt API <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc Tắt để sử dụng và giao tiếp với VBot thông qua API')"></i> :</label>
                    <div class="col-sm-9">
                      <div class="form-switch">
                        <input class="form-check-input border-success" type="checkbox" name="api_active" id="api_active" <?php echo $Config['api']['active'] ? 'checked' : ''; ?>>
                      </div>
                    </div>
                  </div>
                  <?php
                  echo input_field('api_port', 'Port API ', htmlspecialchars((string)($Config['api']['port'] ?? '')), 'required', 'number', '1', '', '9999', '<font color="red" size="6" title="Bắt Buộc Nhập">*</font>', 'border-success', 'Kiểm Tra', "$Protocol$serverIp:$Port_API", 'btn btn-success border-success', 'link', '_blank');
                  ?>
                  <div class="row mb-3">
                    <label class="col-sm-3 col-form-label">Hiển Thị Log API <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc Tắt hiển thị log của API, Chỉ hiển thị khi Debug trực tiếp trên Console, Terminal')"></i> :</label>
                    <div class="col-sm-9">
                      <div class="form-switch">
                        <input class="form-check-input border-success" type="checkbox" name="api_log_active" id="api_log_active" <?php echo $Config['api']['show_log']['active'] ? 'checked' : ''; ?>>
                      </div>
                    </div>
                  </div>
                  <?php
                  echo input_field('max_logs_api', 'Tối Đa Dòng Logs API', $Config['api']['show_log']['max_log'] ?? 30, 'required', 'number', '1', '10', '100', '<font color="red" size="6" title="Bắt Buộc Nhập">*</font>', 'border-success', '', '', '', '', '');
                  echo select_field(
                    'api_log_active_log_lever',
                    'Mức Độ Hiển Thị Log',
                    [
                      'DEBUG' => 'DEBUG (Các thông tin gỡ lỗi)',
                      'INFO' => 'INFO (Các thông tin)',
                      'WARNING' => 'WARNING (Các cảnh báo lỗi)',
                      'ERROR' => 'ERROR (Lỗi nghiêm trọng)',
                      'CRITICAL' => 'CRITICAL (Lỗi rất nghiêm trọng)'
                    ],
                    $Config['api']['show_log']['log_lever'],
					[]
                  );
                  echo input_field('', 'Danh Sách Dữ Liệu API', "http://$serverIp/API_List.php", 'disabled', 'text', '', '', '', '', 'border-danger', 'Truy Cập', "http://$serverIp/API_List.php", 'btn btn-success border-danger', 'link', '_blank');
                  ?>
				<div class="alert alert-danger" role="alert">
					<h5 class="card-title">Thiết lập bảo mật, xác thực khi dùng API, API Auth (Authentication: Header VBot-API-Key)</h5>
                  <div class="row mb-3">
                    <label class="col-sm-3 col-form-label">Kích hoạt <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc Tắt xác thực khi thực hiện truy vấn, gửi dữ liệu từ API (Khuyến nghị nên tắt)')"></i> :</label>
                    <div class="col-sm-9">
                      <div class="form-switch">
                        <input class="form-check-input border-success" type="checkbox" name="api_auth_active" id="api_auth_active" <?php echo $Config['api']['auth']['active'] ? 'checked' : ''; ?>>
                      </div>
                    </div>
                  </div>
				<?php
				echo input_field('api_auth_key', 'Key Authentication', $Config['api']['auth']['api_key'], '', 'text', '', '', '', '', 'border-danger', '', '', '', '', '');
				?>
				<p class="text-primary"><b>Lưu Ý:</b><br/>- Khi bật API Auth, WebUI cần bật đăng nhập tài khoản và bật <b>[Cấu Hình Web Interface/Cloudflare Tunnel (Giao Diện) =&gt; Cho Phép Truy Cập Bên Ngoài Internet]</b>. Đăng nhập rồi tải lại trang để nhận phiên truy cập API.<br/>- Ứng dụng gọi API trực tiếp cần gửi header <b>VBot-API-Key</b> với khóa đã cấu hình bên trên.</p>
				</div>
                </div>
              </div>
            </div>
            </div>

            <div class="card accordion" id="accordion_button_streaming_server_audio">
              <div class="card-body">
                <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_streaming_server_audio" aria-expanded="false" aria-controls="collapse_button_streaming_server_audio">
                  Streming Audio Server <font color=red> (VBot Client, Client - Server) </font><i class="bi bi-question-circle-fill" onclick="show_message('Kiểm Tra Và Test Hãy Truy Cập Vào Trang <b>Hướng Dẫn</b> Hoặc <a href=\'FAQ.php\' target=\'_blank\'>Nhấn Vào Đây</a>')"></i>:
				  <?php echo $Config['api']['streaming_server']['active'] ? '<font color=green>&nbsp;Đang Bật</font>' : '<font color=red>&nbsp;Đang Tắt</font>'; ?>
				  </h5>
                <div id="collapse_button_streaming_server_audio" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_streaming_server_audio">
				<div class="alert alert-success" role="alert">
                  <div class="row mb-3">
                    <label class="col-sm-3 col-form-label">Kích Hoạt <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc Tắt để sử dụng thiết bị chạy chương trình VBot làm Server')"></i> :</label>
                    <div class="col-sm-9">
                      <div class="form-switch">
                        <input class="form-check-input border-success" type="checkbox" name="streming_active" id="streming_active" <?php echo $Config['api']['streaming_server']['active'] ? 'checked' : ''; ?>>
                      </div>
                    </div>
                  </div>
                  <details class="mb-3" id="speaker-groups-settings"><summary class="fw-bold">Gán phòng và nhóm loa WebSocket<span onclick="event.preventDefault()"><?= vbotConfigHelpIcon('Lấy loa đang kết nối hoặc thêm đúng tên Client. Gán phòng cho từng loa, sau đó chọn thành viên cho nhóm để điều khiển nhiều loa cùng lúc. Ví dụ, nhóm Tầng một gồm Bếp và Phòng khách.') ?></span></summary>
                    <p class="form-text">Dùng đúng tên client trong VBot Client. Đặt tên phòng riêng để tránh nhầm loa.</p>
                    <div id="speakerEditor">
                      <button type="button" class="btn btn-outline-primary btn-sm" id="speakerDiscover">Lấy loa đang kết nối</button>
                      <button type="button" class="btn btn-outline-secondary btn-sm" id="speakerAdd">Thêm loa</button>
                      <div id="speakerFeedback" role="status" class="small my-2"></div>
                      <div id="speakerRows"></div>
                      <button type="button" id="speakerGroupAdd" class="btn btn-outline-primary btn-sm my-2">Thêm nhóm loa</button>
                      <div id="speakerGroupRows"></div>
                      <p class="form-text">Đặt tên từng nhóm và đánh dấu các loa thành viên. Lưu cấu hình và khởi động lại VBot để áp dụng.</p>
                    </div>
                    <script defer src="assets/js/speaker-rooms.js?v=168a"></script>
                    <details><summary>Dữ liệu JSON nâng cao<span onclick="event.preventDefault()"><?= vbotConfigHelpIcon('Dành cho người muốn nhập trực tiếp tên loa, phòng và nhóm. Nếu đã dùng trình chỉnh sửa ở trên thì không cần nhập lại.') ?></span></summary>
                    <?php foreach (['speaker_rooms'=>'Phòng của từng loa','speaker_groups'=>'Nhóm và danh sách loa'] as $mapKey=>$mapLabel) { ?>
                      <label class="form-label" for="<?= $mapKey ?>"><?= $mapLabel ?></label><?= vbotConfigHelpIcon($mapKey === 'speaker_rooms' ? 'Mỗi tên Client WebSocket ánh xạ tới một tên phòng. Tên Client phải khớp với tên trong VBot Client.' : 'Mỗi tên nhóm ánh xạ tới một danh sách phòng đã gán. Ví dụ, Tầng một gồm Phòng khách và Bếp.') ?>
                      <textarea class="form-control font-monospace mb-1" rows="3" id="<?= $mapKey ?>" name="<?= $mapKey ?>"><?= htmlspecialchars(json_encode((object)($Config[$mapKey]??[]),JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT),ENT_QUOTES,'UTF-8') ?></textarea>
                      <div class="form-text mb-3">Ví dụ <code><?= $mapKey==='speaker_rooms'?'{"Phicomm R1 VBot Client":"phòng ngủ","VBot Client Khu Bếp":"bếp"}':'{"tầng một":["phòng ngủ","bếp"]}' ?></code></div>
                    <?php } ?>
                    </details>
                  </details>
					<?php
					echo select_field(
						'streaming_server_connection_protocol',
						'Kiểu Loại Kết Nối <font color="red" size="6" title="Bắt Buộc Nhập">*</font>',
						[
							'socket' => 'Socket (Khuyến nghị, nên sử dụng)'
						],
						$Config['api']['streaming_server']['connection_protocol'],
						[]
					);
					?>


                  <div class="card accordion" id="accordion_button_socket_server_streaming">
                    <div class="card-body">
                      <h5 class="card-title accordion-button collapsed text-danger" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_socket_server_streaming" aria-expanded="false" aria-controls="collapse_button_socket_server_streaming">
                        Cấu Hình Kiểu Kết Nối Socket:</h5>
                      <div id="collapse_button_socket_server_streaming" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_socket_server_streaming">
						<div class="alert alert-primary" role="alert">
                        <div class="row mb-3">
                          <label class="col-sm-3 col-form-label">Flash Firmware (Client ESP):</label>
                          <div class="col-sm-9">
                            <a href="https://github.com/marion001/VBot_Client_Offline/tree/main/SOCKET_CONNECTION" target="_blank"> ESP32, ESP32S3, ESP32 D1 Mini, ESP32S3 Supper Mini (Chạy VBot Client)<i class="bi bi-github"></i></a>
                          </div>
                        </div>
                        <div class="row mb-3">
                          <label class="col-sm-3 col-form-label">Flash Firmware (Client Phicomm-R1):</label>
                          <div class="col-sm-9">
                            <a href="https://github.com/marion001/VBot_Client_Offline/tree/main/SOCKET_CONNECTION/Phicomm_R1" target="_blank"> Loa Phicomm-R1 (Chạy VBot Client) <i class="bi bi-github"></i></a>
                          </div>
                        </div>
                        <div class="row mb-3">
                          <label class="col-sm-3 col-form-label">Chế Độ Hội Thoại <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc Tắt để sử dụng chế độ hội thoại, trò chuyện liên tục')"></i> :</label>
                          <div class="col-sm-9">
                            <div class="form-switch">
                              <input class="form-check-input border-success" type="checkbox" name="socket_client_conversation_mode" id="socket_client_conversation_mode" <?php echo $Config['api']['streaming_server']['protocol']['socket']['client_conversation_mode'] ? 'checked' : ''; ?>>
                            </div>
                          </div>
                        </div>
                        <?php
                        echo input_field('port_server_socket_streaming_audio', 'Port Server', $Config['api']['streaming_server']['protocol']['socket']['port'] ?? 5003, 'required', 'number', '1', '', '', '<font color="red" size="6" title="Bắt Buộc Nhập">*</font>', 'border-success', '', '', '', '', '');
                        echo input_field('socket_maximum_recording_time', 'Thời Gian Thu Âm Tối Đa (s)', $Config['api']['streaming_server']['protocol']['socket']['maximum_recording_time'] ?? 5, 'required', 'number', '1', '3', '10', '<font color="red" size="6" title="Bắt Buộc Nhập">*</font>', 'border-success', '', '', '', '', '');
                        echo input_field('socket_maximum_client_connected', 'Tối Đa Client Kết Nối', $Config['api']['streaming_server']['protocol']['socket']['maximum_client_connected'] ?? 3, 'required', 'number', '1', '1', '10', '<font color="red" size="6" title="Bắt Buộc Nhập">*</font>', 'border-success', '', '', '', '', '');
                        echo select_field('socket_source_stt', 'Nguồn xử lý âm thanh STT Cho Client', ['stt_default' => 'STT Mặc Định VBot (Free)', 'stt_ggcloud' => 'STT Google Cloud V1 (Nên Dùng)', 'stt_ggcloud_v2' => 'STT Google Cloud V2', 'stt_dev' => 'DEV STT Customize (Dev_STT.py)'], $Config['api']['streaming_server']['protocol']['socket']['source_stt'], []);
                        $snowboySupported = vbotIsSnowboySupported($VBot_Offline);
                        $socketWakeupOpts = ['porcupine' => 'Picovoice/Porcupine WakeUp Client (Nên Dùng)', 'microwakeword' => 'microWakeWord Client (Offline)'];
                        if ($snowboySupported) {
                          $socketWakeupOpts['snowboy'] = 'Snowboy WakeUP Client';
                        }
                        $socketWakeupSelected = $Config['api']['streaming_server']['protocol']['socket']['select_wakeup'] ?? 'porcupine';
                        if (!$snowboySupported && $socketWakeupSelected === 'snowboy') {
                          $socketWakeupSelected = 'microwakeword';
                        }
                        echo select_field('socket_select_wakeup', 'Nguồn Đánh Thức Hotword Client <font color="red" size="6" title="Bắt Buộc Nhập">*</font>',
                          $socketWakeupOpts, $socketWakeupSelected, []);
                        echo input_field('socket_server_data_client_name', 'Tệp Dữ Liệu Client', $Config['api']['streaming_server']['protocol']['socket']['data_client_name'], 'required', 'text', '', '', '', '', 'border-danger', '', '', '', '', '');
                        echo input_field('socket_server_streaming_audio', 'Server Streaming Audio', 'ws://'.$serverIp . ':' . $Port_Server_Streaming_Audio_Socket, 'disabled', 'text', '', '', '', '', 'border-danger', '', '', '', '', '');
                        echo input_field('socket_server_streaming_audio_local', 'URL Audio Local', htmlspecialchars('http://' . $serverIp . '/assets/sound/'), 'disabled', 'text', '', '', '', '', 'border-danger', 'Truy Cập', htmlspecialchars('http://' . $serverIp . '/assets/sound/'), 'btn btn-success border-danger', 'link', '_blank');
                        echo input_field('client_flash_firmware_url', 'Flash Firmware Socket URL', 'https://github.com/marion001/VBot_Client_Offline/tree/main/SOCKET_CONNECTION', 'disabled', 'text', '', '', '', '', 'border-danger', 'Truy Cập', 'https://github.com/marion001/VBot_Client_Offline/tree/main/SOCKET_CONNECTION', 'btn btn-success border-danger', 'link', '_blank');
                        ?>
                      </div>
                    </div>
                  </div>
                  </div>

                </div>
              </div>
            </div>
            </div>

            <?php $tvSettings=$Config['television']??[]; ?>
            <div class="card accordion" id="accordion_television">
              <div class="card-body">
                <h5 class="card-title accordion-button collapsed" data-bs-toggle="collapse" data-bs-target="#tvSettings" aria-expanded="false" aria-controls="tvSettings">VBot Smart TV &nbsp; <span id="tvSettingsStatus" class="<?=empty($tvSettings['active'])?'text-danger':'text-success'?>" aria-live="polite"><?=empty($tvSettings['active'])?'(Đang tắt)':'(Đang bật)'?></span></h5>
                <div class="collapse" id="tvSettings">
                  <input type="hidden" name="television_options" value="1">
                  <?php foreach (['active'=>'Điều khiển TV qua mạng nội bộ','auto_power_on'=>'Gửi Wake-on-LAN trước khi phát nếu đã lưu MAC','auto_reconnect'=>'Kết nối lại nếu mất kết nối trước khi gửi','ir_fallback'=>'Dùng IR đã gán khi thiếu lệnh mạng','show_log'=>'Ghi nhật ký thao tác TV'] as $key=>$label): ?>
                  <div class="row mb-3"><label class="col-sm-3 col-form-label fw-semibold" for="tv_<?=$key?>"><?=$label?></label>
                    <div class="col-sm-9 form-check form-switch"><input class="form-check-input" type="checkbox" id="tv_<?=$key?>" name="tv_<?=$key?>" <?=($tvSettings[$key]??in_array($key,['auto_reconnect','show_log']))?'checked':''?>></div></div>
                  <?php endforeach; ?>
                  <?php foreach (['default_device'=>['ID TV mặc định',''],'keep_alive'=>['Giữ kết nối (giây)',60],'discovery_timeout'=>['Thời gian quét (giây)',8],'connection_timeout'=>['Chờ kết nối (giây)',5],'command_timeout'=>['Chờ lệnh (giây)',5],'conversation_timeout'=>['Nhớ TV trong hội thoại (giây)',90]] as $key=>$info): ?>
                  <div class="row mb-3"><label class="col-sm-3 col-form-label fw-semibold" for="tv_<?=$key?>"><?=$info[0]?></label>
                    <div class="col-sm-9"><input class="form-control" type="<?=$key==='default_device'?'text':'number'?>" id="tv_<?=$key?>" name="tv_<?=$key?>" value="<?=htmlspecialchars((string)($tvSettings[$key]??$info[1]),ENT_QUOTES,'UTF-8')?>"></div></div>
                  <?php endforeach; ?>
                  <p class="form-text">Giữ kết nối 0 giây để đóng ngay, -1 để giữ đến khi dừng VBot. Lưu và khởi động lại VBot để áp dụng.</p>
                  <a class="btn btn-outline-primary btn-sm" href="Television.php">Quản lý TV và lấy ID</a>
                  <script>
                    (() => {
                      const toggle = document.getElementById('tv_active');
                      const status = document.getElementById('tvSettingsStatus');
                      function updateStatus() {
                        status.className = toggle.checked ? 'text-success' : 'text-danger';
                        status.textContent = toggle.checked ? '(Đang bật)' : '(Đang tắt)';
                      }
                      toggle.addEventListener('change', updateStatus);
                      window.addEventListener('pageshow', updateStatus);
                      updateStatus();
                    })();
                  </script>
                </div>
              </div>
            </div>
            <?php vbotMigrateHubAudio($Config); $hub = $Config['rp2040'] ?? []; ?>
            <div class="card accordion" id="accordion_vbot_one_hub">
              <div class="card-body">
                <h5 id="heading_vbot_one_hub" class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_vbot_one_hub" aria-expanded="false" aria-controls="collapse_vbot_one_hub">
                  Cấu Hình VBot One Hub - USB <span class="text-danger ms-1">(RP2040)</span>
                  <a class="ms-1" href="FAQ.php#install-vbot-one-hub" target="_blank" rel="noopener" aria-label="Hướng dẫn VBot One Hub - USB" onclick="event.stopPropagation()"><i class="bi bi-question-circle-fill" aria-hidden="true"></i></a>
                  <?= !empty($hub['active']) ? '<span class="text-success ms-1">Đang Bật</span>' : '<span class="text-danger ms-1">Đang Tắt</span>' ?>
                </h5>
                <div id="collapse_vbot_one_hub" class="accordion-collapse collapse" aria-labelledby="heading_vbot_one_hub" data-bs-parent="#accordion_vbot_one_hub">
                  <input type="hidden" name="hub_options" value="1">
                  <?= switch_field('hub_active', 'Kết nối VBot One Hub - USB', !empty($hub['active']),
                    'Khi lưu, VBot tự bật USB nếu mic hoặc loa dùng Hub, hoặc nếu bạn bật nút nhấn, LED hay IR (thu hoặc phát) trên Hub. Khi tắt cả thu và phát IR, bạn vẫn có thể giữ nguồn IR là Hub.', 'aria-describedby="hub-usb-functions"') ?>
                  <div class="row mb-3">
                    <div class="col-sm-9 offset-sm-3 small text-body-secondary" id="hub-usb-functions">
                      <p class="mb-1">Khi bật kết nối USB, VBot có thể thực hiện các chức năng sau tùy theo cấu hình.</p>
                      <ul class="mb-0 ps-3">
                        <li>Điều khiển LED ngoài (GP19) và LED trên bo (GP23).</li>
                        <li>Nhận sự kiện nhấn và thả từ bốn nút.</li>
                        <li>Thu và phát tín hiệu hồng ngoại (IR).</li>
                        <li>Đọc trạng thái, phiên bản firmware và cấu hình bo.</li>
                        <li>Theo dõi kết nối và tự kết nối lại khi USB hoạt động trở lại.</li>
                      </ul>
                    </div>
                  </div>
                  <div class="row mb-3"><div class="col-sm-9 offset-sm-3 form-text">
                    Chọn riêng mic và loa trong mục <strong>Cấu Hình Luồng Âm Thanh</strong> bên dưới. Bạn có thể dùng mic Hub cùng loa I2S hoặc ngược lại. Lưu và khởi động lại VBot để áp dụng.
                  </div></div>
                  <div class="row mb-3"><div class="col-sm-9 offset-sm-3 d-flex flex-wrap gap-2">
                    <a class="btn btn-outline-primary btn-sm" href="VBot_One_Hub.php">Quản lý VBot One Hub - USB</a>
                    <a class="btn btn-outline-success btn-sm" href="FAQ.php#install-vbot-one-hub" target="_blank" rel="noopener"><i class="bi bi-book me-1" aria-hidden="true"></i>Hướng dẫn cài lần đầu</a>
                    <a class="btn btn-outline-secondary btn-sm" href="https://github.com/marion001/RP2040-VBot-One-Hub-USB" target="_blank" rel="noopener noreferrer"><i class="bi bi-github me-1" aria-hidden="true"></i>VBot One Hub trên GitHub</a>
                  </div></div>
                </div>
              </div>
            </div>

            <div class="card accordion" id="accordion_button_volume_setting">
              <div class="card-body">
                <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_volume_setting" aria-expanded="false" aria-controls="collapse_button_volume_setting">
                  Cấu Hình Luồng Âm Thanh, Volume, Mic, Bluetooth, V..v... <font color=red>(Lọc Nhiễu Mic: WebRTC: NS, AEC3, AGC: <?php echo ($Config['smart_config']['audio_processing']['active']??true) ? '<font color=green>&nbsp;Đang Bật</font>' : '<font color=red>&nbsp;Đang Tắt</font>'; ?>)</font>
                </h5>
                <div id="collapse_button_volume_setting" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_volume_setting">
                 <div class="alert alert-info border-primary mb-3" role="alert">
                   <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                     <strong><i class="bi bi-terminal-fill me-1"></i> Lệnh tự động cài đặt, sửa lỗi &amp; kiểm tra Âm thanh / WebRTC 2.1 / AEC3 / PJSIP / ALSA (I2S &amp; WM8960):</strong>
                     <a href="FAQ.php#fix-verify-audio-webrtc" class="btn btn-outline-primary btn-sm" target="_blank" rel="noopener noreferrer"><i class="bi bi-book"></i> Xem chi tiết tại FAQ</a>
                   </div>
                   <div class="small mb-2">Chạy lệnh dưới đây qua SSH (tài khoản <code>pi</code>) sau khi cập nhật VBot hoặc khi muốn tự động đồng bộ toàn bộ thư viện <code>.so</code>, <code>/etc/asound.conf</code>, <code>vbot_aec_media</code>, mức Mixer chống clipping và đối chiếu 24 mục:</div>
                   <div class="input-group input-group-sm">
                     <input type="text" class="form-control font-monospace bg-dark text-light border-secondary" id="vbot_fix_audio_webrtc_cmd" value="sudo bash /home/pi/VBot_Offline/resource/tools/fix_and_verify_audio_webrtc.sh" readonly onclick="this.select()">
                     <button class="btn btn-primary" type="button" onclick="(function(btn){var el=document.getElementById('vbot_fix_audio_webrtc_cmd');if(!el)return;el.select();el.setSelectionRange(0,99999);var done=function(){var old=btn.innerHTML;btn.innerHTML='<i class=\'bi bi-check-lg\'></i> Đã chép';setTimeout(function(){btn.innerHTML=old;},1800);};if(navigator.clipboard&&window.isSecureContext){navigator.clipboard.writeText(el.value).then(done);}else{document.execCommand('copy');done();}})(this)"><i class="bi bi-clipboard"></i> Sao chép</button>
                   </div>
                 </div>
                 <div class="alert alert-success" role="alert">
                    <h5 class="card-title">Âm lượng nhạc và lời trả lời</h5>
                    <?php foreach ([
                      'listening_duck' => ['duck_percent', 'Mức nhạc nền khi tương tác (%)', 'Chọn 100 để tạm dừng nhạc nội bộ khi trò chuyện. Chọn 0 để nhạc chạy im lặng. Với mức 25, nhạc đang ở 80% sẽ giảm còn 20% nếu không có giới hạn khác. Khi kết thúc, VBot khôi phục mức nhạc. AirPlay và Bluetooth giữ cách xử lý riêng.'],
                      'music_ceiling' => ['music_ceiling', 'Giới hạn âm lượng nhạc nội bộ (%)', 'Mức phát tối đa cho nhạc nội bộ của VBot. Ví dụ, đặt 60 thì nhạc ở 80% chỉ phát ở 60%, còn nhạc ở 40% vẫn giữ 40%. Không thay đổi âm lượng ALSA.'],
                      'tts_ceiling' => ['tts_ceiling', 'Giới hạn âm lượng trả lời TTS (%)', 'Giới hạn độ lớn của giọng VBot khi đọc câu trả lời. Chọn 100 để theo âm lượng hiện tại hoặc 0 để tắt tiếng trả lời. Không thay đổi mức nhạc hay giọng đọc.'],
                    ] as $field => [$key, $title, $help]): ?>
                      <div class="row mb-3">
                        <div class="col-sm-3 col-form-label"><label for="<?= $field ?>"><?= $title ?></label><?= vbotConfigHelpIcon($help) ?></div>
                        <div class="col-sm-9"><input type="number" class="form-control border-success" min="0" max="100" required id="<?= $field ?>" name="<?= $field ?>" value="<?= (int)($Config['listening'][$key] ?? 100) ?>"></div>
                      </div>
                    <?php endforeach; ?>

                    <div class="card">
                      <div class="card-body">
                        <h5 class="card-title">Bluetooth Adapter</h5>
                        <div class="alert alert-primary" role="alert">
                          <?php
                          echo input_field(
                            'bluetooth_adapter',
                            'Bluetooth Device',
                            htmlspecialchars((string)($Config['bluetooth']['adapter'] ?? 'hci0')),
                            'required',
                            'text',
                            '', '', '',
                            'Nhập adapter BlueZ cần sử dụng, ví dụ hci0 hoặc hci1. Nếu Config.json lỗi, thiếu khóa, giá trị sai hoặc adapter không tồn tại, Bluetooth Agent sẽ tự dùng hci0, hệ thống cũng hỗ trợ nhiều thiết bị USB Bluetooth ngoài để cho chất lượng âm thanh cao hơn',
                            'border-success', 'Tìm Kiếm Thiết Bị', "scan_bluetooth_adapters()", 'btn btn-success border-success', 'onclick', ''
                          );
                          ?>
                          <div class="row mb-3"><label class="col-sm-3 col-form-label">Sử dụng A2DP Sink <i class="bi bi-question-circle-fill" onclick="show_message('Nhận nhạc từ điện thoại vào VBot. Tắt sẽ ngừng luồng nhận âm thanh; Bluetooth PAN và ghép đôi vẫn được giữ. Khởi động lại VBot sau khi lưu cấu hình để áp dụng các luồng runtime.')"></i></label><div class="col-sm-9"><div class="form-switch"><input class="form-check-input border-success" type="checkbox" id="bluetooth_a2dp_sink_active" name="bluetooth_a2dp_sink_active" <?= ($Config['bluetooth']['a2dp_sink_active']??true)?'checked':'' ?>></div></div></div>
                          <div class="row mb-3"><label class="col-sm-3 col-form-label">Sử dụng A2DP Source <i class="bi bi-question-circle-fill" onclick="show_message('Phát âm thanh từ VBot ra loa hoặc tai nghe Bluetooth. Tắt sẽ đưa đầu ra về loa VBot; không xóa ghép đôi hoặc tắt Bluetooth PAN. Khởi động lại VBot sau khi lưu cấu hình để áp dụng các luồng runtime.')"></i></label><div class="col-sm-9"><div class="form-switch"><input class="form-check-input border-success" type="checkbox" id="bluetooth_a2dp_source_active" name="bluetooth_a2dp_source_active" <?= ($Config['bluetooth']['a2dp_source_active']??true)?'checked':'' ?>></div></div></div>
                          <div class="row mb-3">
                            <label class="col-sm-3 col-form-label">
                              Dọn Trạng Thái Bluetooth Audio Khi Khởi Động
                              <i class="bi bi-question-circle-fill" onclick="show_message('Bật để xóa marker tạm treo nhận âm thanh Bluetooth từ lần chạy trước. File Bluetooth Agent luôn được Sync_System_Services kiểm tra khi khởi động; chỉ cập nhật và restart dịch vụ khi nội dung thay đổi. Tắt tùy chọn này chỉ bỏ qua bước dọn marker.')"></i>:
                            </label>
                            <div class="col-sm-9">
                              <div class="form-check form-switch">
                                <input class="form-check-input border-success" type="checkbox"
                                  name="bluetooth_sync_agent_runtime_on_boot"
                                  id="bluetooth_sync_agent_runtime_on_boot"
                                  <?php echo ($Config['bluetooth']['sync_agent_runtime_on_boot'] ?? false) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="bluetooth_sync_agent_runtime_on_boot">
                                  Dọn marker tạm Bluetooth Audio khi VBot khởi động
                                </label>
                              </div>
                            </div>
                          </div>
                          <?php
                          echo input_field(
                            'bluetooth_voice_command_threshold',
                            'Ngưỡng Khớp Điều Khiển Câu Lệnh Bluetooth',
                            $Config['bluetooth']['voice_command_threshold'] ?? 0.95,
                            'required',
                            'number',
                            '0.01',
                            '0.5',
                            '1',
                            'Ngưỡng tương đồng tối thiểu từ <b>0.50 → 1.00</b> (mặc định <b>0.95</b>, tương đương 95%) dùng để khớp câu lệnh điều khiển thiết bị Bluetooth đã gán trong <b>Thiết Bị Bluetooth</b>.<br/><br/>- Hệ thống luôn ưu tiên khớp chính xác 100% trước.<br/>- Dùng cùng cơ chế <b>Levenshtein + khoảng cách an toàn 0.05</b> như Home Assistant, kèm khóa chống lẫn giữa <b>kết nối</b> và <b>ngắt kết nối</b>.<br/>- Đặt <b>1.00</b> nếu muốn bắt buộc khớp chính xác tuyệt đối.',
                            'border-success', '', '', '', '', ''
                          );
                          ?>
                          <div class="alert alert-warning mt-2 mb-2" role="alert">
                            <i class="bi bi-exclamation-triangle-fill"></i> <b>Lưu Ý:</b><br/>
                            - Sau khi thay đổi <b>Bluetooth Device</b>, hãy nhấn nút <b>Lưu Và Restart Bluetooth</b> bên dưới để áp dụng ngay<br/><br/>
							- Hệ thống cũng hỗ trợ, kết nối với các USB Bluetooth khác, thông qua kết nối USB để tăng chất lượng âm thanh và kết nối ổn định hơn so với Bluetooth on board trên pi
                          </div>
                          <div id="bluetooth_adapter_scanner" class="mt-3"></div>
                          <div class="d-flex justify-content-center mb-2">
                            <button type="button" class="btn btn-success rounded-pill" title="Lưu adapter đang chọn và khởi động lại Bluetooth Agent" onclick="saveAndRestartBluetoothAdapter()">
                              <i class="bi bi-arrow-clockwise"></i> Lưu Và Restart Bluetooth
                            </button>
                          </div>
                        </div>
                      </div>
                    </div>

					<div class="card">
                    <div class="card-body">
                      <h5 class="card-title">Định Tuyến Âm Thanh Bluetooth/AirPlay/TTS — Loopback</h5>
                      <div class="alert alert-info" role="alert">Các thiết bị loopback dùng chung cho tuyến âm thanh nguồn ngoài như Bluetooth/AirPlay và tuyến VLC/TTS khi được cấu hình. Việc cài đặt tuyến PCM hệ thống do cấu hình AEC3/installer quản lý.</div>
                      <?php
                      $multiroom_audio_config = $Config['media_player']['multiroom_audio'] ?? [];
                      echo input_field('multiroom_audio_vlc_loopback_output_device', 'Thiết Bị VLC Loopback Output', $multiroom_audio_config['vlc_loopback_output_device'] ?? 'vbot_aec_media', 'required', 'text', '', '', '', 'Thiết bị ALSA để VLC và tuyến âm thanh dùng chung ghi vào loopback. Mặc định: vbot_aec_media.', 'border-danger');
                      echo input_field('multiroom_audio_vlc_loopback_capture_device', 'Thiết Bị Loopback Capture', $multiroom_audio_config['vlc_loopback_capture_device'] ?? 'plughw:Loopback,1,1', 'required', 'text', '', '', '', 'Thiết bị ALSA được Audio Bridge dùng để thu PCM từ loopback. Mặc định: plughw:Loopback,1,1.', 'border-danger');
                      $tts_output_route = $Config['smart_config']['smart_answer']['text_to_speak']['output_route'] ?? 'vbot';
                      if (!in_array($tts_output_route, ['vbot', 'selected'], true)) $tts_output_route = 'vbot';
                      echo select_field('tts_output_route', 'Đầu Ra Âm Thanh TTS', [
                        'vbot' => 'Phát thẳng ra loa VBot',
                        'selected' => 'Áp dụng theo nguồn phát đầu ra',
                      ], $tts_output_route, []);
                      echo '<p class="form-text">Chỉ áp dụng cho TTS (Text To Speak). Chọn theo nguồn phát đầu ra để TTS dùng tuyến Bluetooth/AirPlay hoặc Multiroom đã cấu hình.</p>';
                      $play_sound_output_route = $Config['smart_config']['speaker']['system']['play_sound_output_route'] ?? 'vbot';
                      if (!in_array($play_sound_output_route, ['vbot', 'selected'], true)) $play_sound_output_route = 'vbot';
                      echo select_field('play_sound_output_route', 'Đầu Ra Các File Âm Thanh Mặc Định Có Trên Hệ Thống', [
                        'vbot' => 'Phát thẳng ra loa VBot',
                        'selected' => 'Áp dụng theo nguồn phát đầu ra',
                      ], $play_sound_output_route, []);
                      echo '<p class="form-text">Chỉ áp dụng cho file âm thanh cục bộ có sẵn trên hệ thống VBot</p>';
                      ?>
                    </div>
                    </div>
                  </div>

					<div class="card">
                    <div class="card-body">
                      <h5 class="card-title">Xử lý âm thanh MIC — WebRTC Audio Processing</h5>
                      <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                        <a href="FAQ.php#native-audio-prebuilt" class="btn btn-outline-primary btn-sm" target="_blank" rel="noopener noreferrer"><i class="bi bi-book"></i> Hướng dẫn cài đặt WebRTC 2.1 và PJSIP</a>
                        <a href="FAQ.php#fix-verify-audio-webrtc" class="btn btn-outline-success btn-sm" target="_blank" rel="noopener noreferrer"><i class="bi bi-wrench-adjustable-circle"></i> Hướng dẫn chạy lệnh tự động sửa &amp; kiểm tra</a>
                        <code class="px-2 py-1 rounded bg-dark text-light small user-select-all">sudo bash /home/pi/VBot_Offline/resource/tools/fix_and_verify_audio_webrtc.sh</code>
                      </div>
                      <div class="alert alert-primary" role="alert">
                      <?php
                      $audio=vbotAudioProcessingSettings([], $Config['smart_config']);
                      $aec3=array_replace(vbotAEC3Defaults(),$audio['aec3']);
                      ?>
                      <input type="hidden" name="audio_processing_present" value="1">
                      <?php echo switch_field('audio_processing_active','Bật xử lý mic WebRTC cho wake word và STT',$audio['active']); ?>
                      <p class="form-text">Một đường xử lý chung từ PvRecorder: khử vọng khi phát nhạc → giảm nhiễu → AGC. Không lọc bỏ giọng nói bằng ngưỡng RMS/VAD cũ và không thay đổi alsamixer.</p>
                      <?php
                      echo select_field('audio_noise_suppression','Mức khử nhiễu nền',['off'=>'Tắt','low'=>'Nhẹ (khuyên dùng)','moderate'=>'Trung bình','high'=>'Mạnh','very_high'=>'Rất mạnh'],$audio['noise_suppression'],[]);
                      ?>
                      <?php echo switch_field('audio_high_pass_filter','Lọc tần số thấp của mic',$audio['high_pass_filter']); ?>
                      <h6>Tự động cân bằng âm thanh mic — AGC kỹ thuật số</h6>
                      <?php echo switch_field('audio_agc_active','Bật AGC',$audio['agc']['active']); ?>
                      <?php echo switch_field('audio_agc_limiter','Giới hạn đỉnh âm thanh',$audio['agc']['limiter']); ?>
                      <?php
                      echo input_field('audio_agc_target_level_dbfs','Mức đỉnh mục tiêu AGC (dBFS)',$audio['agc']['target_level_dbfs'],'required','number','1','0','31','6 nghĩa là mục tiêu -6 dBFS. Giá trị 0 không tắt AGC; dùng công tắc Bật AGC.<br><br><b>Mạch VBot AIO I2S:</b> 6.<br><b>Mạch VBot AIO WM8960:</b> 6.','border-success','','','','','');
                      echo input_field('audio_agc_compression_gain_db','Gain nén AGC tối đa (dB)',$audio['agc']['compression_gain_db'],'required','number','1','0','90','Tăng quá cao có thể kéo cả nhiễu và vọng dư lên.<br><br><b>Mạch VBot AIO I2S:</b> 9 dB.<br><b>Mạch VBot AIO WM8960:</b> 9 dB.','border-success','','','','','');
                      ?>
                      <hr><h6>AEC3 — Khử nhạc lọt vào mic khi đánh thức</h6>
                      <p class="form-text">AEC3 dùng công tắc riêng trong mục xử lý mic, độc lập với “Đánh thức khi Media Player hoạt động”. VLC/Multiroom dùng tham chiếu ALSA; Bluetooth/AirPlay cần cài đường PCM chung. Lưu và khởi động lại VBot cùng dịch vụ Multiroom để áp dụng.</p>
                      <p class="form-text">Đường PCM chung Bluetooth/AirPlay: <?= !empty($aec3['external_sources'])?'Đã cấu hình':'Chưa cấu hình' ?>. Cấu hình này do công cụ cài đặt quản lý; tắt AEC3 chỉ tắt lọc mic.</p>
                      <input type="hidden" name="aec3_settings_present" value="1">
                      <?php echo switch_field('aec3_active','Bật AEC3 cho wake word khi phát nhạc',$aec3['active']); ?>
                      <?php
                      echo input_field('aec3_library','Thư viện AEC3',htmlspecialchars($aec3['library']),'required','text','','','','Đường dẫn thư viện đã build trên thiết bị. Linear cần thư viện hỗ trợ export linear.','border-danger','','','','','');
                      echo select_field('aec3_output','Tín hiệu cho wake word',['linear'=>'Tuyến tính — giữ giọng cho Porcupine (khuyên dùng cho I2S & WM8960)','normal'=>'AEC thông thường — giảm vọng dư mạnh hơn'],$aec3['output'],[]);
                      echo input_field('aec3_playback_device','Thiết bị loa ALSA',htmlspecialchars($aec3['playback_device']),'required','text','','','','Mặc định default. AEC3 giữ âm lượng phần mềm VLC, không chỉnh alsamixer.','border-danger','','','','','');
                      echo input_field('aec3_capture_gain','Gain mic trước AEC3',$aec3['capture_gain'],'required','number','0.1','0.1','8','Không cộng gain wake word cũ. Gain phần mềm không sửa được tín hiệu đã clipping ngay tại ADC/softvol (I2S: để VBot_DAC_Microphone ~150; WM8960: Input Boost=2, Capture=35, ADC HPF=on).<br><br><b>Mạch VBot AIO I2S:</b> 1<br><b>Mạch VBot AIO WM8960:</b> 1','border-success','','','','','');
                      echo input_field('aec3_wake_gain','Gain wake word sau AEC3',$aec3['wake_gain'],'required','number','0.1','0.1','8','Tăng có thể tăng kích hoạt nhầm.<br><br><b>Mạch VBot AIO I2S:</b> 1<br><b>Mạch VBot AIO WM8960:</b> 1','border-success','','','','','');
                      echo input_field('aec3_playback_latency_ms','Buffer loa (ms)',$aec3['playback_latency_ms'],'required','number','1','20','200','Bộ đệm khi AEC3 trực tiếp phát ra ALSA. Giảm giúp giảm trễ nhưng dễ xẹt hoặc thiếu dữ liệu, tăng có thể ổn định hơn nhưng tăng trễ. Đường âm thanh chung dùng bộ đệm của bridge.<br><br><b>Mạch VBot AIO I2S:</b> 100 ms.<br><b>Mạch VBot AIO WM8960:</b> 100 ms','border-success','','','','','');
                      echo input_field('aec3_capture_delay_ms','Độ trễ mic bổ sung (ms)',$aec3['capture_delay_ms'],'required','number','1','-100','500','Cộng với độ trễ ALSA đo được (hỗ trợ giá trị âm khi khối thu PvRecorder 32 ms sớm hơn độ trễ đỉnh hàng đợi ALSA).<br><br><b>Mạch VBot AIO I2S:</b> -16 ms.<br><b>Mạch VBot AIO WM8960:</b> 8 ms','border-success','','','','','');
                      echo input_field('aec3_render_clock_ppm','Bù clock tham chiếu (ppm)',$aec3['render_clock_ppm'],'required','number','1','-3000','3000','Bù sai lệch tốc độ giữa clock phát và thu, không phải bù độ trễ. Cả hai mạch I2S và WM8960 dùng chung xung clock phần cứng giữa phát và thu nên đặt 0 ppm.<br><br><b>Mạch VBot AIO I2S:</b> 0 ppm.<br><b>Mạch VBot AIO WM8960:</b> 0 ppm','border-success','','','','','');
                      ?>
                      <p class="form-text">NS và AGC ở trên xử lý sau AEC3 cho cả linear và normal. Công tắc đánh thức khi phát nhạc chỉ điều khiển nhận wake word, không bật/tắt AEC3. Lưu và khởi động lại VBot để áp dụng; thư viện phải hỗ trợ vbot_mic_create.</p>
                      <?php $audioBoardPreset = vbotAudioBoardPreset(); ?>
                      <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
                        <button type="button" class="btn btn-primary" id="audio_processing_reset_defaults"
                          data-board-preset="<?= htmlspecialchars(json_encode($audioBoardPreset, JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8') ?>"
                          onclick="resetMicrophoneBoardDefaults(this)" <?= $audioBoardPreset === null ? 'disabled' : '' ?>>
                          <i class="bi bi-arrow-counterclockwise"></i> Đặt lại mặc định các thông số
                        </button>
                        <span class="form-text m-0" id="audio_preset_label"></span>
                        <?= vbotConfigHelpIcon('Điền thông số xử lý âm thanh theo mic ALSA đã chọn. Khi dùng ID Mic, hãy kiểm tra tên bộ thông số bên cạnh nút. Độ trễ AEC là giá trị tham khảo. Giữ nguyên công tắc WebRTC/AEC3, thư viện và đường phát. Lưu cài đặt rồi khởi động lại VBot để áp dụng.') ?>
                      </div>
                    </div>
                    </div>
                  </div>
                  <div class="card">
                    <div class="card-body">
                      <h5 class="card-title">Đo và hiệu chỉnh âm thanh</h5>
                      <p class="form-text">Chọn mic ALSA và dừng các ứng dụng đang thu. Giữ yên lặng trong giây đầu rồi nói hai giây ở khoảng cách sử dụng. Nếu đo độ trễ, giảm âm lượng loa trước khi thử và giữ yên lặng suốt phép đo.</p>
                      <div class="form-check mb-2"><input class="form-check-input" type="checkbox" id="calibrate_probe"><label for="calibrate_probe" class="form-check-label">Phát tín hiệu thử ngắn qua loa đã chọn để ước tính độ trễ</label></div>
                      <button type="button" id="calibrate_audio" class="btn btn-outline-primary"><i class="bi bi-mic"></i> Đo và đề xuất thông số</button>
                      <div id="calibrate_result" class="mt-2 text-break" style="white-space:pre-line" role="status"></div>
                      <button type="button" id="calibrate_apply" class="btn btn-primary mt-2" hidden>Điền thông số đề xuất</button>
                      <script type="application/json" id="audio_preset_map"><?= json_encode(vbotAudioPresetMap(),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?></script>
                      <h5 class="card-title">Cân chỉnh ALSA Mixer theo thiết bị thu và phát</h5>
                      <div class="alert alert-primary" role="alert">
                      <?php
                      $alsaMixer=vbotALSAMixerSettings([], $Config['smart_config']);
                      $alsaMixerPreset=vbotALSAMixerPreset();
                      ?>
                      <input type="hidden" name="alsa_mixer_present" value="1">
                      <?php
                      echo switch_field('alsa_mixer_active','Bật tự động đặt ALSA Mixer theo phiên bản OS Image (I2S / WM8960) khi khởi chạy VBot',$alsaMixer['active'],
                          'Tự động khi khởi động chỉ dành cho I2S và WM8960. Với One Hub, nút đặt lại bên dưới sẽ hỏi xác nhận trước khi áp dụng vào mixer USB.');
                      echo switch_field('alsa_mixer_persist_state','Lưu bền vững qua Reboot vào /var/lib/alsa/asound.state (và vbot-wm8960.state)',$alsaMixer['persist_state'],
                          'Chỉ ghi xuống thẻ nhớ khi phát hiện giá trị alsamixer thay đổi so với lần trước, giúp giữ nguyên mức Capture/Speaker sau mỗi lần khởi động lại thiết bị.');
                      ?>
                      <div class="border border-success rounded p-3 mb-3">
                        <h6 class="border-bottom pb-2">Mạch VBot AIO I2S (<code>sndrpigooglevoi</code> — INMP441 + MAX98357)</h6>
                        <?php
                        echo input_field('alsa_i2s_mic_capture','VBot_DAC_Microphone — Capture I2S (0–255)',$alsaMixer['i2s']['mic_capture'],'required','number','1','0','255','Mức âm lượng thu mic softvol I2S (0–255). Khuyên dùng 150 (~59%, +16.4 dB) để tránh vỡ tiếng clipping +30 dB ở mức 255 trước khi qua WebRTC AEC3.<br><br><b>Mặc định chuẩn I2S:</b> 150, 150 [59%]','border-success');
                        echo input_field('alsa_i2s_speaker','VBot_DAC_Speaker — Loa I2S (0–255)',$alsaMixer['i2s']['speaker'],'required','number','1','0','255','Mức âm lượng đầu ra softvol loa I2S (0–255).<br><br><b>Mặc định chuẩn I2S:</b> 247, 247 [97%]','border-success');
                        ?>
                      </div>
                      <div class="border border-success rounded p-3 mb-3">
                        <h6 class="border-bottom pb-2">Mạch VBot AIO WM8960 (<code>wm8960soundcard</code>)</h6>
                        <?php
                        echo input_field('alsa_wm8960_capture','Capture — Âm lượng thu Mic WM8960 (0–63)',$alsaMixer['wm8960']['capture'],'required','number','1','0','63','Mức PGA Capture trên chip WM8960 (0–63, tự động bật [on]). Khuyên dùng trong khoảng 33–35 (35 = 56%, +9.00 dB) kết hợp Input Boost = 2 (+20 dB).<br><br><b>Mặc định chuẩn WM8960:</b> 35, 35 [56%] [+9.00 dB] [on]','border-success');
                        echo select_field('alsa_wm8960_input_boost','Input Boost LINPUT1 / RINPUT1',[
                            '0'=>'0 — Tắt Boost (Mute)',
                            '1'=>'1 — +13 dB',
                            '2'=>'2 — +20 dB (khuyên dùng)',
                            '3'=>'3 — +29 dB (dễ gây clipping analog)',
                        ],(string)$alsaMixer['wm8960']['input_boost'],[],'Mức khuếch đại analog đầu vào mic trước ADC trên WM8960. Khuyên dùng mức 2 (+20 dB) để không bão hòa ADC khi loa phát lớn.');
                        echo switch_field('alsa_wm8960_adc_hpf','Bật lọc thông cao phần cứng ADC (ADC High Pass Filter = on)',$alsaMixer['wm8960']['adc_hpf'],'Khử thành phần một chiều DC và tiếng ù tần số cực thấp ngay trên chip WM8960.');
                        echo switch_field('alsa_wm8960_alc_off','Tắt tự động cân bằng phần cứng (ALC Function = Off)',$alsaMixer['wm8960']['alc_off'],'Giữ độ lợi mic tuyến tính để bộ khử vọng WebRTC AEC3 và Digital AGC xử lý chính xác, không bị bơm nhiễu nền.');
                        echo input_field('alsa_wm8960_speaker','Speaker — Công suất loa ngoài WM8960 (0–127)',$alsaMixer['wm8960']['speaker'],'required','number','1','0','127','Mức khuếch đại tầng công suất loa ngoài trên WM8960 (0–127).<br><br><b>Mặc định chuẩn WM8960:</b> 123, 123 [97%] [+2.00 dB]','border-success');
                        echo input_field('alsa_wm8960_playback','Playback — Âm lượng DAC số WM8960 (0–255)',$alsaMixer['wm8960']['playback'],'required','number','1','0','255','Mức âm lượng giải mã DAC số trên WM8960 (0–255, 255 = 100% / 0.00 dB).<br><br><b>Mặc định chuẩn WM8960:</b> 255, 255 [100%]','border-success');
                        ?>
                      </div>
                      <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
                        <button type="button" class="btn btn-primary" id="alsa_mixer_reset_defaults"
                          data-board-preset="<?= htmlspecialchars(json_encode($alsaMixerPreset, JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8') ?>"
                          onclick="resetALSAMixerBoardDefaults(this)">
                          <i class="bi bi-arrow-counterclockwise"></i> Đặt lại mặc định các thông số
                        </button>
                        <span class="form-text m-0" id="mixer_preset_label"></span>
                        <?= vbotConfigHelpIcon('Mic và loa được nhận diện riêng. Với I2S và WM8960, lưu cài đặt rồi khởi động lại VBot. Với VBot One Hub, mixer ALSA thay đổi ngay khi xác nhận. Hãy dừng nhạc trước khi đặt lại. Cấu hình firmware trên bo được giữ nguyên.') ?>
                      </div>
                      </div>
                    </div>
                  </div>
				 <div class="card">
                    <div class="card-body">
                      <h5 class="card-title" title="Âm Lượng (Volume)/Audio Out">Cài Đặt Mic &nbsp;<i class="bi bi-question-circle-fill" onclick="show_message('Bạn có thể tham khảo hướng dẫn tại đây: <a href=\'FAQ.php\' target=\'_blank\'>Hướng Dẫn</a> <br/> Lưu Ý: Nếu Bạn Sử Dụng Mic I2S: INMP441 kết hợp với MAX98357 Thì Cần Flash IMG (VBot I2S) Và Phải Đặt ID Mic Luôn Luôn Là (-1) Nhé')"></i> &nbsp;:</h5>
                      <div class="alert alert-primary" role="alert">
					  <?php
                      vbotAudioSelect($Config, 'capture');
                      echo input_field('mic_id', 'ID Mic', $Config['smart_config']['mic']['id'] ?? -1, 'required', 'number', '', '', '', 'Bạn có thể tham khảo hướng dẫn tại đây: <a href="FAQ.php" target="_blank">Hướng Dẫn</a> <br/> Lưu Ý: Nếu Bạn Sử Dụng Mic I2S: INMP441 kết hợp với MAX98357 Thì Cần Flash IMG (VBot I2S) Và Phải Đặt ID Mic Luôn Luôn Là (-1) Nhé', 'border-success', 'Tìm Kiếm ID Mic', "scan_audio_devices('scan_mic')", 'btn btn-success border-success', 'onclick', '_blank');
                      ?>
                      <div class="row mb-3">
                        <label class="col-sm-3 col-form-label">Auto Scan Mic <i class="bi bi-question-circle-fill" onclick="show_message('Khi được bật hệ thống sẽ tìm kiếm và liệt kê các ID và Tên của Microphone có trên hệ thống, và hiển thị ra các đường Logs mỗi khi trương trình được khởi chạy')"></i> :</label>
                        <div class="col-sm-9">
                          <div class="form-switch">
                            <input class="form-check-input border-success" type="checkbox" name="mic_scan_on_boot" id="mic_scan_on_boot" <?php echo !empty($Config['smart_config']['mic']['scan_on_boot']) ? 'checked' : ''; ?>>
                          </div>
                        </div>
                      </div>
                      <div class="row mb-3">
                        <div id="mic_scanner"></div>
                      </div>
                      <?php
                      $dualMicCfg = (isset($Config['smart_config']['mic']['dual_mic']) && is_array($Config['smart_config']['mic']['dual_mic']))
                        ? $Config['smart_config']['mic']['dual_mic']
                        : [];
                      $dualMicActive = !empty($dualMicCfg['active']);
                      $dualMicModeVal = (string)($dualMicCfg['mode'] ?? 'auto_beamforming');
                      $dualMicDistVal = (float)($dualMicCfg['mic_distance_mm'] ?? 58);
                      $dualMicSwapLr = !empty($dualMicCfg['swap_lr']);
                      $dualMicAutoGain = array_key_exists('auto_gain_balance', $dualMicCfg) ? !empty($dualMicCfg['auto_gain_balance']) : true;
                      $dualMicPfVal = (string)($dualMicCfg['post_filter_strength'] ?? 'low');
                      $dualMicAecVal = (string)($dualMicCfg['aec_dual_mode'] ?? 'dual');
                      ?>
                      <hr class="my-3">
                      <h6 class="fw-bold text-primary mb-3">
                        <i class="bi bi-mic-fill me-1"></i>Cấu Hình 2 Micro (Dual-Mic Beamforming &amp; Fail-Safe)
                        <i class="bi bi-question-circle-fill ms-1" style="cursor:pointer" onclick="show_message('Hỗ trợ đồng thời 3 phần cứng: <b>2× INMP441 I2S</b> (chung bus L/R=GND &amp; VDD), <b>WM8960 / ReSpeaker 2-Mics HAT</b> và <b>USB Stereo Mic</b>.<br/><br/>- Khi 2 mic đặt cách nhau <b>40–80 mm</b> trên mặt loa, lõi Rust sẽ căn pha ở 48 kHz theo hướng người nói (GCC-PHAT DOA) giúp bắt lệnh xa rõ hơn ở mọi góc mà không bị triệt tiêu tiếng.<br/>- <b>An toàn tự động (Fail-Safe):</b> nếu chỉ lắp 1 mic, mic hỏng/mất tín hiệu hoặc mở stereo thất bại, hệ thống tự động hạ về chế độ 1 mic mặc định, không làm giảm âm lượng hay treo thu âm.')"></i>
                      </h6>
                      <div class="row mb-3">
                        <label class="col-sm-3 col-form-label" for="dual_mic_active">Kích hoạt 2 Micro :</label>
                        <div class="col-sm-9">
                          <div class="form-switch">
                            <input class="form-check-input border-success" type="checkbox" name="dual_mic_active" id="dual_mic_active" <?php echo $dualMicActive ? 'checked' : ''; ?>>
                            <small class="text-muted ms-2">Bật xử lý 2 mic thuần Rust (tự về 1 mic nếu phát hiện lỗi 1 bên)</small>
                          </div>
                        </div>
                      </div>
                      <div id="dual_mic_options_box" style="<?php echo $dualMicActive ? '' : 'display:none;'; ?>">
                        <div class="row mb-3">
                          <label class="col-sm-3 col-form-label" for="dual_mic_mode">Chế độ xử lý 2 Mic <i class="bi bi-question-circle-fill" style="cursor:pointer" onclick="show_message('<b>Tự động định hướng (Khuyên dùng):</b> Tự dò góc người nói (GCC-PHAT) và căn pha 48 kHz — lý tưởng cho 2 mic cách 40–80 mm hướng lên nắp loa.<br/><b>Cố định hướng trước (0°):</b> Tập trung thu phía trước, giảm dội 2 bên hông.<br/><b>Tự chọn mic sạch nhất (Best SNR):</b> Phù hợp khi 2 mic đặt cách xa &gt; 120 mm hoặc 2 mặt đối diện vỏ loa.<br/><b>Chỉ Mic Trái / Chỉ Mic Phải:</b> Ép dùng 1 kênh để kiểm tra từng mic độc lập.')"></i> :</label>
                          <div class="col-sm-9">
                            <select class="form-select border-success" name="dual_mic_mode" id="dual_mic_mode">
                              <option value="auto_beamforming" <?php echo $dualMicModeVal === 'auto_beamforming' ? 'selected' : ''; ?>>Tự động định hướng (Auto Beamforming + DOA — Khuyên dùng)</option>
                              <option value="fixed_front" <?php echo $dualMicModeVal === 'fixed_front' ? 'selected' : ''; ?>>Cố định hướng mặt trước (Fixed Front 0°)</option>
                              <option value="best_snr_switch" <?php echo $dualMicModeVal === 'best_snr_switch' ? 'selected' : ''; ?>>Tự chọn mic sạch nhất (Best-SNR Diversity)</option>
                              <option value="left_only" <?php echo $dualMicModeVal === 'left_only' ? 'selected' : ''; ?>>Chỉ dùng Mic Trái (Left / L-R=GND)</option>
                              <option value="right_only" <?php echo $dualMicModeVal === 'right_only' ? 'selected' : ''; ?>>Chỉ dùng Mic Phải (Right / L-R=VDD)</option>
                            </select>
                          </div>
                        </div>
                        <div class="row mb-3">
                          <label class="col-sm-3 col-form-label" for="dual_mic_distance_mm">Khoảng cách 2 Mic (mm) <i class="bi bi-question-circle-fill" style="cursor:pointer" onclick="show_message('Khoảng cách từ tâm lỗ thu Mic Trái đến tâm lỗ thu Mic Phải (tính bằng milimet, từ 20 đến 200 mm).<br/>Ví dụ: ReSpeaker 2-Mics / WM8960 là <b>58 mm</b>; 2× INMP441 gắn nắp loa thường từ <b>40–80 mm</b>.')"></i> :</label>
                          <div class="col-sm-9">
                            <input type="number" class="form-control border-success" name="dual_mic_distance_mm" id="dual_mic_distance_mm" min="20" max="200" step="1" value="<?php echo htmlspecialchars((string)$dualMicDistVal, ENT_QUOTES, 'UTF-8'); ?>">
                          </div>
                        </div>
                        <div class="row mb-3">
                          <label class="col-sm-3 col-form-label" for="dual_mic_post_filter">Lọc nhiễu hậu kỳ (Coherence) <i class="bi bi-question-circle-fill" style="cursor:pointer" onclick="show_message('Bộ lọc Zelinski/Wiener so sánh độ đồng pha giữa 2 mic để giảm tiếng quạt/TV/vang phòng:<br/>- <b>Nhẹ (Low - Khuyên dùng):</b> Giảm ồn nền tự nhiên, giữ nguyên độ nhạy hotword.<br/>- <b>Trung bình (Medium):</b> Môi trường nhiều tiếng quạt/vang.<br/>- <b>Mạnh (High):</b> Phòng rất ồn.<br/>- <b>Tắt (Off):</b> Chỉ căn pha Delay-and-Sum thuần.')"></i> :</label>
                          <div class="col-sm-9">
                            <select class="form-select border-success" name="dual_mic_post_filter" id="dual_mic_post_filter">
                              <option value="off" <?php echo $dualMicPfVal === 'off' ? 'selected' : ''; ?>>Tắt (Chỉ căn pha Delay-and-Sum)</option>
                              <option value="low" <?php echo $dualMicPfVal === 'low' ? 'selected' : ''; ?>>Nhẹ (Low — Khuyên dùng cho Hotword + STT)</option>
                              <option value="medium" <?php echo $dualMicPfVal === 'medium' ? 'selected' : ''; ?>>Trung bình (Medium — Phòng có quạt / vang)</option>
                              <option value="high" <?php echo $dualMicPfVal === 'high' ? 'selected' : ''; ?>>Mạnh (High — Môi trường rất ồn)</option>
                            </select>
                          </div>
                        </div>
                        <div class="row mb-3">
                          <label class="col-sm-3 col-form-label" for="dual_mic_aec_mode">Khử vọng AEC3 khi phát nhạc <i class="bi bi-question-circle-fill" style="cursor:pointer" onclick="show_message('<b>Dual-AEC3 (Khuyên dùng):</b> Chạy 2 bộ khử vọng AEC3 độc lập cho Mic Trái và Mic Phải trước khi tạo búp sóng — giữ độ hội tụ khử vọng tối ưu.<br/><b>Tiết kiệm CPU (Eco):</b> Khóa góc búp sóng 0° khi phát nhạc để dùng 1 bộ AEC3 duy nhất.')"></i> :</label>
                          <div class="col-sm-9">
                            <select class="form-select border-success" name="dual_mic_aec_mode" id="dual_mic_aec_mode">
                              <option value="dual" <?php echo $dualMicAecVal === 'dual' ? 'selected' : ''; ?>>Dual-AEC3 (2 nhánh AEC3 độc lập + Beamforming sau AEC — Khuyên dùng)</option>
                              <option value="eco" <?php echo $dualMicAecVal === 'eco' ? 'selected' : ''; ?>>Tiết kiệm CPU (Eco — Khóa pha 0° + 1 nhánh AEC3)</option>
                            </select>
                          </div>
                        </div>
                        <div class="row mb-3">
                          <label class="col-sm-3 col-form-label" for="dual_mic_auto_gain">Tự cân bằng độ nhạy L ↔ R :</label>
                          <div class="col-sm-9">
                            <div class="form-switch">
                              <input class="form-check-input border-success" type="checkbox" name="dual_mic_auto_gain" id="dual_mic_auto_gain" <?php echo $dualMicAutoGain ? 'checked' : ''; ?>>
                              <small class="text-muted ms-2">Tự bù sai lệch độ nhạy (±6 dB) giữa 2 module mic rời như INMP441</small>
                            </div>
                          </div>
                        </div>
                        <div class="row mb-3">
                          <label class="col-sm-3 col-form-label" for="dual_mic_swap_lr">Đảo kênh Trái / Phải :</label>
                          <div class="col-sm-9">
                            <div class="form-switch">
                              <input class="form-check-input border-success" type="checkbox" name="dual_mic_swap_lr" id="dual_mic_swap_lr" <?php echo $dualMicSwapLr ? 'checked' : ''; ?>>
                              <small class="text-muted ms-2">Bật nếu góc DOA bị ngược trái/phải so với vị trí lắp thực tế</small>
                            </div>
                          </div>
                        </div>
                      </div>
                      <div class="card border-info mt-3 mb-0">
                        <div class="card-body py-3">
                          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <span class="fw-semibold text-info-emphasis"><i class="bi bi-soundwave me-1"></i>Kiểm Tra Trực Tiếp 2 Micro (VU Meter L/R &amp; Hướng DOA)</span>
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill" id="btn_toggle_dual_mic_meter" onclick="toggleDualMicLiveMeter()">
                              <i class="bi bi-play-fill"></i> Bắt đầu đo trực tiếp
                            </button>
                          </div>
                          <div id="dual_mic_live_panel" style="display:none;">
                            <div class="small mb-2" id="dual_mic_live_status">Đang kết nối VBot API...</div>
                            <div class="mb-2">
                              <div class="d-flex justify-content-between small">
                                <span>Mic Trái (Left / GND)</span>
                                <span id="dual_mic_rms_l_txt">RMS: 0 | Peak: 0</span>
                              </div>
                              <div class="progress" style="height: 10px;">
                                <div id="dual_mic_bar_l" class="progress-bar bg-success" role="progressbar" style="width: 0%;"></div>
                              </div>
                            </div>
                            <div class="mb-2">
                              <div class="d-flex justify-content-between small">
                                <span>Mic Phải (Right / VDD)</span>
                                <span id="dual_mic_rms_r_txt">RMS: 0 | Peak: 0</span>
                              </div>
                              <div class="progress" style="height: 10px;">
                                <div id="dual_mic_bar_r" class="progress-bar bg-info" role="progressbar" style="width: 0%;"></div>
                              </div>
                            </div>
                            <div class="row g-2 small text-muted mt-1">
                              <div class="col-sm-4">Hướng giọng nói (DOA): <strong id="dual_mic_doa_txt">0.0°</strong></div>
                              <div class="col-sm-4">Bù lệch Gain R→L: <strong id="dual_mic_gain_txt">0.00 dB</strong></div>
                              <div class="col-sm-4">Đồng pha (Coherence): <strong id="dual_mic_coh_txt">1.00</strong></div>
                            </div>
                          </div>
                          <hr class="my-3">
                          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <span class="fw-semibold text-primary-emphasis"><i class="bi bi-mic-fill me-1"></i>Thu Thử 5 Giây &amp; Nghe Lại So Sánh A/B <i class="bi bi-question-circle-fill" style="cursor:pointer" onclick="show_message('Ghi âm nhanh 5 giây trực tiếp từ micro VBot đang chạy (lưu tạm trên RAM, không ghi thẻ nhớ) để bạn tự nghe kiểm tra:<br/><br/>- <b>Đầu ra gửi STT:</b> nghe đúng âm thanh sau Beamforming + lọc nền Zelinski + WebRTC NS/AGC.<br/>- <b>Tách riêng Mic Trái &amp; Phải gốc:</b> thu đồng thời 2 kênh L/R để kiểm tra từng micro có bị rè, nhỏ tiếng hay lệch phần cứng không.')"></i></span>
                            <div class="d-flex flex-wrap gap-2">
                              <button type="button" class="btn btn-sm btn-success rounded-pill" id="btn_mic_ab_processed" onclick="startMicAbTest('processed', 5)">
                                <i class="bi bi-record-circle"></i> Thu 5s: Đầu ra gửi STT
                              </button>
                              <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill" id="btn_mic_ab_raw_lr" onclick="startMicAbTest('raw_lr', 5)">
                                <i class="bi bi-headphones"></i> Thu 5s: Tách Mic Trái &amp; Phải gốc
                              </button>
                            </div>
                          </div>
                          <div id="dual_mic_ab_status" class="small text-muted"></div>
                          <div id="dual_mic_ab_players" class="row g-2 mt-1"></div>
                        </div>
                      </div>
                    </div>
                    </div>
                  </div>
                  <div class="card">
                    <div class="card-body">
                      <h5 class="card-title" title="Âm Lượng (Volume)/Audio Out">Âm Lượng (Volume)/Audio Out &nbsp;<i class="bi bi-question-circle-fill" onclick="show_message('<font color=green>- Trương trình sẽ tương tác và thay đổi âm lượng của trình phát VLC <br/>- Sẽ không can thiệp vào âm lượng trên hệ thống của thiết bị (Trương trình sẽ bị giới hạn mức âm lượng, nếu âm lượng của hệ thống alsamixer đầu ra bị hạn chế hoặc được đặt ở mức thấp)</font><br/>Bạn có thể tham khảo hướng dẫn tại đây: <a href=\'FAQ.php\' target=\'_blank\'> Hướng Dẫn</a>')"></i> &nbsp;:</h5>
                      <div class="alert alert-primary" role="alert">
					  <?php
                      vbotAudioSelect($Config, 'playback');
                      echo input_field('alsamixer_name', 'Tên điều khiển âm lượng (alsamixer)', htmlspecialchars((string)($Config['smart_config']['speaker']['system']['alsamixer_name'] ?? '')), '', 'text', '', '', '', 'Nhập đúng tên điều khiển âm lượng của loa hoặc nhấn Tìm Kiếm để chọn trong danh sách ALSA Mixer.', 'border-success', 'Tìm Kiếm', "scan_audio_devices('scan_alsamixer')", 'btn btn-success border-success', 'onclick', '_blank');
                      ?>
                      <div class="row mb-3">
                        <div class="col-sm-9 offset-sm-3 form-text">
                          <div>Chọn <strong>ALSA Mixer</strong> cho ReSpeaker Lite hoặc One Hub để dùng bộ điều chỉnh âm lượng riêng. Chọn <strong>Trực tiếp</strong> sẽ bỏ qua mixer mềm của thiết bị USB.</div>
                          <div>Trong kết quả <strong>Tìm Kiếm</strong>, chọn mixer USB đã nhận diện để liên kết đúng đường mic hoặc loa. Gõ tên thủ công chỉ đổi bộ điều khiển âm lượng.</div>
                          <div>Khi chuyển về <strong>Theo cấu hình ALSA hệ thống</strong>, VBot khôi phục tên mixer đã dùng trước đó.</div>
                        </div>
                      </div>
                      <?php
                      echo input_field('bot_volume', 'Âm lượng', $Config['smart_config']['speaker']['volume'] ?? 50, 'required', 'number', '1', '0', '100', 'Đặt mức âm lượng mặc định khi bắt đầu khởi chạy chương trình', 'border-success', '', '', '', '', '');
                      echo input_field('bot_volume_min', 'Giới hạn âm lượng thấp nhất', $Config['smart_config']['speaker']['volume_min'] ?? 0, 'required', 'number', '1', '0', '100', 'Mức âm lượng thấp nhất cho phép khi giảm âm lượng, thấp nhất là 0', 'border-success', '', '', '', '', '');
                      echo input_field('bot_volume_max', 'Giới hạn âm lượng cao nhất', $Config['smart_config']['speaker']['volume_max'] ?? 100, 'required', 'number', '1', '0', '100', 'Mức âm lượng cao nhất khi tăng âm lương, cao nhất là 100', 'border-success', '', '', '', '', '');
                      echo input_field('bot_volume_step', 'Bước âm lượng', $Config['smart_config']['speaker']['volume_step'] ?? 10, 'required', 'number', '1', '0', '100', 'Bước âm lượng thay đổi khi mỗi lần nhấn nút tăng hoặc giảm âm lượng', 'border-danger', '', '', '', '', '');
                      ?>
                      <div class="row mb-3">
                        <label class="col-sm-3 col-form-label">Ghi Nhớ Âm Lượng Khi Được Thay Đổi <i class="bi bi-question-circle-fill" onclick="show_message('Khi được bật hệ thống sẽ lưu lại giá trị âm lượng vào tệp Config.json mỗi khi được thay đổi trong quá trình Bot hoạt động')"></i> :</label>
                        <div class="col-sm-9">
                          <div class="form-switch">
                            <input class="form-check-input border-success" type="checkbox" name="remember_last_volume" id="remember_last_volume" <?php echo $Config['smart_config']['speaker']['remember_last_volume'] ? 'checked' : ''; ?>>
                          </div>
                        </div>
                      </div>
                      <div class="row mb-3">
                        <div id="alsamixer_scan"></div>
                      </div>
                    </div>
                  </div>
                  </div>
                  </div>
                </div>
              </div>

            <div class="card accordion" id="accordion_button_hotword_engine">
              <div class="card-body">
                <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_hotword_engine" aria-expanded="false" aria-controls="collapse_button_hotword_engine">
                  Cấu Hình WakeUP Hotword Engine (Từ Đánh Thức) Picovoice/Snowboy/microWakeWord:
				  <?php
					$options_hotword = ['porcupine' => '<font color=green>Picovoice/Porcupine</font>', 'snowboy' => '<font color=green>Snowboy</font>', 'microwakeword' => '<font color=green>microWakeWord (Offline)</font>', '' => '<font color=red>Không Sử Dụng</font>'];
					$selected_hotword = (string)($Config['smart_config']['smart_wakeup']['hotword']['select_wakeup'] ?? '');
					if (isset($options_hotword[$selected_hotword])) {echo '&nbsp;'.$options_hotword[$selected_hotword];}
					?>
                </h5>
                <div id="collapse_button_hotword_engine" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#accordion_button_hotword_engine" style="">
                  <div class="alert alert-success" role="alert"> <div class="card">
                    <div class="card-body">
                      <h5 class="card-title">Hotword / Từ Nóng Đánh Thức <i class="bi bi-question-circle-fill" onclick="show_message('Danh sách file thư viện Porcupine: <a href=\'https://github.com/Picovoice/porcupine/tree/master/lib/common\' target=\'_blank\'>Github</a><br/>Mẫu các từ khóa đánh thức: <a href=\'https://github.com/Picovoice/porcupine/tree/master/resources\' target=\'_blank\'>Github</a>')"></i> :</h5>
                      <div class="alert alert-primary" role="alert"> <div class="row mb-3">
                        <label for="" class="col-sm-3 col-form-label">Cho Phép Chạy Chương Trình Khi Lỗi Khởi Tạo Hotword, Wakeup <i class="bi bi-question-circle-fill" onclick="show_message('Cho Phép Chương Trình Tiếp Tục Khởi Chạy Khi Tiến Trình khởi Tạo Từ Đánh Thức Wake Up Gặp Lỗi. (Và sẽ không dùng được Từ nóng Hotword để đánh thức)')"></i> :</label>
                        <div class="col-sm-9">
                          <div class="form-switch">
                            <input class="form-check-input border-success" type="checkbox" name="continue_running_if_hotword_initialization_fails" id="continue_running_if_hotword_initialization_fails" <?php echo $Config['smart_config']['smart_wakeup']['hotword']['continue_running_if_hotword_initialization_fails'] ? 'checked' : ''; ?>>
                          </div>
                        </div>
                      </div>
					  <div class="alert alert-success" role="alert">
						<?php
						$snowboySupportedUi = vbotIsSnowboySupported($VBot_Offline);
						$value_select_wakeup = $Config['smart_config']['smart_wakeup']['hotword']['select_wakeup'];
						if ($value_select_wakeup === null) {$value_select_wakeup = '';}
						$wakeupEngineChoices = ['porcupine' => 'Picovoice/Porcupine', 'microwakeword' => 'microWakeWord (Offline, Không Cần Key)'];
						if ($snowboySupportedUi) {
							$wakeupEngineChoices['snowboy'] = 'Snowboy';
						} elseif ($value_select_wakeup === 'snowboy') {
							$value_select_wakeup = 'microwakeword';
							echo '<div class="alert alert-info py-2 small mb-2"><i class="bi bi-info-circle"></i> Thiết bị đang chạy hệ điều hành <b>64-bit (aarch64)</b> không hỗ trợ thư viện Snowboy 32-bit cũ. VBot tự động chuyển sang <b>microWakeWord v2 (Offline)</b>.</div>';
						}
						$wakeupEngineChoices[''] = 'Không Sử Dụng Hotword WakeUP';
						echo select_field('hotword_select_wakeup', 'Chọn Nguồn Đánh Thức', $wakeupEngineChoices, $value_select_wakeup, []);
						?>
                      <!-- nếu hotword được chọn là Picovoice Procupine -->
                      <div id="select_show_picovoice_porcupine">

						<?php
						$picovoice_use_the_key = $Config['smart_config']['smart_wakeup']['hotword_engine']['use_the_key'];
						if ($picovoice_use_the_key === null) {$picovoice_use_the_key = '';}
						echo select_field('use_the_key_picovoice', 'Cơ Chế Sử Dụng Key Picovoice', ['system_default' => 'Dùng KEY có sẵn trên hệ thống', 'user' => 'Sử dụng KEY của người dùng (Cấu hình KEY bên dưới)'], $picovoice_use_the_key, []);
						?>
						<div class="alert alert-warning mt-2" role="alert">
						  <b>Ghi chú:</b> Nếu không đánh thức được Hotword khi chọn chế độ Picovoice/Porcupine, bạn cần vào mục <b>Cấu Hình Âm Thanh Volume/Mic, Bluetooth</b> → <b>Cài Đặt Mic</b> → <b>Tìm Kiếm ID Mic</b> để quét lại ID Mic và chọn ID Mic tương ứng đã bị thay đổi.
						</div>

                        <?php
                        echo input_field('hotword_engine_key', 'Picovoice Token Key ', htmlspecialchars((string)($Config['smart_config']['smart_wakeup']['hotword_engine']['key'] ?? '')), '', 'text', '', '', '', 'Key này chỉ sử dụng khi chọn chế độ <b>Cơ Chế Sử Dụng Key Picovoice:</b> là: <b>Sử dụng KEY của người dùng</b><br/> Đăng ký, lấy key: <a href="https://console.picovoice.ai" target="_blank">https://console.picovoice.ai</a>', 'border-success', 'Kiểm Tra', 'test_key_Picovoice()', 'btn btn-success border-success', 'onclick', '_blank');
						echo input_field('ring_buffer_porcupine', 'Đệm âm thanh (Ring Buffer)', $Config['smart_config']['smart_wakeup']['hotword']['ring_buffer_porcupine'] ?? 5, 'required', 'number', '1', '5', '30', 'Tạo một hàng đợi vòng (ring buffer) để lưu các khung âm thanh (audio frame) đọc từ microphone, cung cấp dữ liệu cho bộ phát hiện wakeword. Hotword Porcupine nên để trong khoảng 5 –> 8 (Mặc định là 5)', 'border-success', '', '', '', '', '');
                        ?>
                        <div class="form-floating mb-3">
                          <select name="select_hotword_lang" id="select_hotword_lang" class="form-select border-success" aria-label="Default select example">
                            <option value="vi" <?php echo $Config['smart_config']['smart_wakeup']['hotword']['lang'] === 'vi' ? 'selected' : ''; ?>>Tiếng việt</option>
                            <option value="eng" <?php echo $Config['smart_config']['smart_wakeup']['hotword']['lang'] === 'eng' ? 'selected' : ''; ?>>Tiếng anh</option>
                            <option value="customize" <?php echo $Config['smart_config']['smart_wakeup']['hotword']['lang'] === 'customize' ? 'selected' : ''; ?>>Customize, Người dùng tự tùy chỉnh (Dev_Picovoice.py)</option>
                          </select>
                          <label for="select_hotword_lang">Chọn ngôn ngữ để gọi, đánh thức Bot:</label>
                        </div>
                        <table class="table table-bordered border-primary">
                          <thead>
                            <tr>
                              <th scope="col" colspan="5">
                                <h5 class="card-title">
                                  <center>
                                    <font color=red>Cài đặt nâng cao Hotword:</font>
                                  </center>
                                </h5>
                              </th>
                            </tr>
                            <tr>
                              <th scope="col" colspan="8">
                                <center>
                                  <button type="button" class="btn btn-primary rounded-pill" onclick="loadConfigHotword('vi')" data-bs-toggle="tooltip" data-bs-placement="bottom" data-bs-original-title="Cài đặt Hotword Tiếng Việt">Tiếng Việt</button>
                                  <button type="button" class="btn btn-primary rounded-pill" onclick="loadConfigHotword('eng')" data-bs-toggle="tooltip" data-bs-placement="bottom" data-bs-original-title="Cài đặt Hotword Tiếng Anh">Tiếng Anh</button>
                                  <button type="button" class="btn btn-warning rounded-pill" onclick="reload_hotword_config()" data-bs-toggle="tooltip" data-bs-placement="bottom" data-bs-original-title="Tự động tìm scan các file Hotword có trong thư mục eng và vi để cấu hình trong Config.json">Scan Và Ghi Mới</button>
                                </center>
                                <span id="language_hotwordd" value=""></span>
                            </tr>
                          </thead>
                          <thead id="results_body_hotword1"></thead>
                          <tbody id="results_body_hotword"></tbody>
                        </table>
                      </div>
                      <div id="select_show_snowboy"<?php echo !vbotIsSnowboySupported($VBot_Offline) ? ' style="display:none;"' : ''; ?>>
					  <?php
						echo input_field('ring_buffer_snowboy', 'Đệm âm thanh (Ring Buffer)', $Config['smart_config']['smart_wakeup']['hotword']['ring_buffer_snowboy'] ?? 5, 'required', 'number', '1', '5', '30', 'Tạo một hàng đợi vòng (ring buffer) để lưu các khung âm thanh (audio frame) đọc từ microphone, cung cấp dữ liệu cho bộ phát hiện wakeword. Hotword Snowboy nên để trong khoảng 15 –> 20 (Mặc định là 15)', 'border-success', '', '', '', '', '');
					  ?>
                        <center>
                          <button type="button" class="btn btn-primary rounded-pill" onclick="loadConfigHotword('snowboy')" data-bs-toggle="tooltip" data-bs-placement="bottom" data-bs-original-title="Hiển thị danh sách Hotword Snowboy" aria-describedby="tooltip849515">Danh Sách Hotword</button>
                          <button type="button" class="btn btn-warning rounded-pill" onclick="reload_hotword_config('snowboy')" data-bs-toggle="tooltip" data-bs-placement="bottom" data-bs-original-title="Tự động tìm scan các file Hotword Snowboy có trong thư mục để cấu hình trong Config.json">Scan Và Ghi Mới</button>
                        </center>
                        <br />
                        <div class="row mb-3">
                          <label for="" class="col-sm-3 col-form-label">Cài Thư Viện, Train Hotword:</label>
                          <div class="col-sm-9">
                            <a href="FAQ.php" target="_blank">Nhấn Vào Đây Để Xem Hướng Dẫn</a>
                          </div>
                        </div>
                        <table class="table table-bordered border-primary">
                          <thead id="results_body_hotword_snowboy1"></thead>
                          <tbody id="results_body_hotword_snowboy"></tbody>
                        </table>
                      </div>
                      <div id="select_show_microwakeword">
					  <?php
						echo input_field('ring_buffer_microwakeword', 'Đệm âm thanh (Ring Buffer)', $Config['smart_config']['smart_wakeup']['hotword']['ring_buffer_microwakeword'] ?? 8, 'required', 'number', '1', '1', '30', 'Hàng đợi vòng (ring buffer) cho microWakeWord. Khuyến nghị 6 -> 10 (Mặc định 8).', 'border-success', '', '', '', '', '');
					  ?>
                        <div class="alert alert-info mt-2" role="alert">
                          <b>microWakeWord v2 (100% Offline):</b> Mỗi từ đánh thức chỉ cần duy nhất <b>1 file <code>.tflite</code> chuẩn <code>microWakeWord v2</code></b> (<code>10ms</code>, MixedNet streaming) trong <code>resource/microwakeword/models/</code> — <b>không dùng được</b> bản <code>v1</code> cũ hay model <code>openWakeWord</code>. Ngưỡng <b>Cutoff</b> càng cao (vd <code>0.85–0.97</code>) càng ít nhận diện nhầm.<br/>
                          <b>Tải thêm model <code>.tflite</code> có sẵn:</b>
                          <a href="https://microwakeword.com/library" target="_blank" rel="noopener noreferrer">microwakeword.com/library</a> (ưu tiên lọc thế hệ <b>V4 / V3</b>, hoặc tự train tại <a href="https://microwakeword.com/" target="_blank" rel="noopener noreferrer">microwakeword.com</a>) &bull;
                          <a href="https://github.com/esphome/micro-wake-word-models/tree/main/models/v2" target="_blank" rel="noopener noreferrer">ESPHome Official v2 Models</a>
                        </div>
                        <center>
                          <button type="button" class="btn btn-primary rounded-pill" onclick="loadConfigHotword('microwakeword')" data-bs-toggle="tooltip" data-bs-placement="bottom" data-bs-original-title="Hiển thị danh sách model microWakeWord">Danh Sách Model microWakeWord</button>
                          <button type="button" class="btn btn-warning rounded-pill" onclick="reload_hotword_config('microwakeword')" data-bs-toggle="tooltip" data-bs-placement="bottom" data-bs-original-title="Quét các file .tflite (tự đọc thông số mặc định từ tệp .json tương ứng nếu có) trong resource/microwakeword/models để cập nhật Config.json">Scan Và Ghi Mới</button>
                          <a href="FAQ.php#accordion_button_mww_train_hotword" target="_blank" rel="noopener noreferrer" class="btn btn-success rounded-pill" data-bs-toggle="tooltip" data-bs-placement="bottom" data-bs-original-title="Xem hướng dẫn thu âm trên Pi và tự huấn luyện (Train) từ đánh thức microWakeWord v2 bằng Google Colab"><i class="bi bi-book"></i> Hướng Dẫn Train Hotword</a>
                        </center>
                        <br />
                        <table class="table table-bordered border-primary">
                          <thead id="results_body_hotword_microwakeword1"></thead>
                          <tbody id="results_body_hotword_microwakeword"></tbody>
                        </table>
                      </div>
					  
                    </div>
                    </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            </div>

            <div class="card accordion" id="accordion_button_setting_stt">
              <div class="card-body">
                <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_setting_stt" aria-expanded="false" aria-controls="collapse_button_setting_stt">
                  Chuyển Giọng Nói Thành Văn Bản - Speak To Text (STT) &nbsp;<i class="bi bi-question-circle-fill" onclick="show_message('Chuyển đổi giọng nói thành văn bản để chương trình xử lý dữ liệu')"></i> &nbsp;:
				  <?php
					$options_tts_zz = [
						'stt_default'	=> '<font color=green>Mặc Định (VBot Free)</font>',
						'stt_ggcloud'	=> '<font color=green>GCloud V1</font>',
						'stt_ggcloud_v2'	=> '<font color=green>GCloud V2</font>',
						'stt_dev'	=> '<font color=green>DEV STT Customize (Dev_STT.py)</font>'
					];
					$selected_tts_zzz = $Config['smart_config']['smart_wakeup']['speak_to_text']['stt_select'] ?? null;
					if (isset($options_tts_zz[$selected_tts_zzz])) {echo '&nbsp;'.$options_tts_zz[$selected_tts_zzz];}
					?>
                </h5>
                <div id="collapse_button_setting_stt" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#accordion_button_setting_stt" style="">
               <div class="alert alert-success" role="alert">
				<?php
                  echo input_field('duration_recording', 'Thời gian lắng nghe tối đa (giây)', $Config['smart_config']['smart_wakeup']['speak_to_text']['duration_recording'] ?? 6, 'required', 'number', '1', '3', '10', 'Thời gian lắng nghe tối đa khi Bot được đánh thức', 'border-success', '', '', '', '', '');
                  echo input_field('connection_timeout', 'Timeout kết nối STT', $Config['smart_config']['smart_wakeup']['speak_to_text']['connection_timeout'] ?? ($Config['smart_config']['smart_wakeup']['speak_to_text']['timeout_connect'] ?? 5), 'required', 'number', '1', '2', '20', 'Thời gian tối đa để mở kết nối tới server STT. Giá trị này không giới hạn độ dài câu nói.', 'border-success', '', '', '', '', '');
                  echo input_field('streaming_session_timeout', 'Timeout an toàn phiên Streaming STT', $Config['smart_config']['smart_wakeup']['speak_to_text']['streaming_session_timeout'] ?? 30, 'required', 'number', '1', '15', '300', 'Ngưỡng chống treo toàn phiên. Bình thường server VAD hoặc is_final sẽ kết thúc sớm khi người dùng nói xong.', 'border-success', '', '', '', '', '');
                  echo input_field('result_timeout', 'Timeout xử lý file STT', $Config['smart_config']['smart_wakeup']['speak_to_text']['result_timeout'] ?? 15, 'required', 'number', '1', '5', '60', 'Thời gian chờ kết quả khi chuyển file âm thanh sang văn bản.', 'border-success', '', '', '', '', '');
                  echo input_field('failure_cooldown', 'Tạm nghỉ backend sau lỗi', $Config['smart_config']['smart_wakeup']['speak_to_text']['failure_cooldown'] ?? 2.5, 'required', 'number', '0.5', '1', '30', 'Thời gian tạm bỏ qua backend STT sau timeout hoặc lỗi kết nối.', 'border-success', '', '', '', '', '');

                  ?>
			<div class="row mb-3">
			<label for="" class="col-sm-3 col-form-label">Hiển Thi Logs Dữ Liệu Tạm Thời <i class="bi bi-question-circle-fill" onclick="show_message('Hiển Thị Logs Trung gian dữ liệu (kết quả tạm thời) trong quá trình thu âm chuyển đổi từ STT sang Text')"></i> :</label>
			<div class="col-sm-9">
			  <div class="form-switch">
				<input class="form-check-input border-success" type="checkbox" name="stt_interim_results" id="stt_interim_results" <?php echo $Config['smart_config']['smart_wakeup']['speak_to_text']['interim_results'] ? 'checked' : ''; ?>>
			  </div>
			</div>
		  </div>
		  <?php
		    $smart_eos_cfg = $Config['smart_config']['smart_wakeup']['speak_to_text']['smart_eos'] ?? [];
		    $smart_eos_active = array_key_exists('active', $smart_eos_cfg) ? !empty($smart_eos_cfg['active']) : true;
		    $smart_eos_silence = intval($smart_eos_cfg['silence_ms'] ?? 650);
		    $smart_eos_no_speech = floatval($smart_eos_cfg['no_speech_timeout'] ?? 3.5);
		    $smart_eos_vad = intval($smart_eos_cfg['vad_aggressiveness'] ?? 2);
		    $smart_eos_coh = array_key_exists('use_dual_mic_coherence', $smart_eos_cfg) ? !empty($smart_eos_cfg['use_dual_mic_coherence']) : true;
		  ?>
		  <div class="card border-info mb-3">
		    <div class="card-body py-3">
		      <input type="hidden" name="smart_eos_present" value="1">
		      <h6 class="card-title mb-2 text-primary"><i class="bi bi-soundwave me-1"></i> Chốt Câu STT Thông Minh (Smart EOS VAD)</h6>
		      <div class="row mb-2">
		        <label class="col-sm-3 col-form-label">Kích hoạt chốt câu thông minh <i class="bi bi-question-circle-fill" onclick="show_message('Dùng WebRTC VAD + ngưỡng ồn thích ứng (hỗ trợ cả 1 Mic và 2 Mic; khi dùng 2 Mic sẽ tự kết hợp thêm độ đồng pha Coherence) để nhận biết bạn vừa nói xong và chốt STT ngay lập tức, nhanh hơn 400–1000 ms và chống treo thu âm khi phòng có tiếng quạt/TV.')"></i> :</label>
		        <div class="col-sm-9 d-flex align-items-center">
		          <div class="form-switch">
		            <input class="form-check-input border-success" type="checkbox" name="stt_smart_eos_active" id="stt_smart_eos_active" <?php echo $smart_eos_active ? 'checked' : ''; ?>>
		          </div>
		        </div>
		      </div>
		      <div class="row mb-2">
		        <label class="col-sm-3 col-form-label">Ngưỡng im lặng chốt câu (ms) <i class="bi bi-question-circle-fill" onclick="show_message('Sau khi bạn ngừng nói bao nhiêu mili-giây thì hệ thống tự chốt câu gửi STT xử lý ngay. Mặc định 650 ms: nhanh mà không bị cắt ngang khi ngập ngừng ngắn (phạm vi 350–2500 ms).')"></i> :</label>
		        <div class="col-sm-9">
		          <input type="number" class="form-control border-success" name="stt_smart_eos_silence_ms" id="stt_smart_eos_silence_ms" min="350" max="2500" step="50" value="<?php echo $smart_eos_silence; ?>">
		        </div>
		      </div>
		      <div class="row mb-2">
		        <label class="col-sm-3 col-form-label">Chờ bắt đầu nói tối đa (giây) <i class="bi bi-question-circle-fill" onclick="show_message('Nếu đánh thức xong mà không có ai nói trong khoảng thời gian này, hệ thống tự đóng phiên STT sớm thay vì treo chờ hết 6–30 giây. Mặc định 3.5 giây.')"></i> :</label>
		        <div class="col-sm-9">
		          <input type="number" class="form-control border-success" name="stt_smart_eos_no_speech_timeout" id="stt_smart_eos_no_speech_timeout" min="1.5" max="15" step="0.5" value="<?php echo $smart_eos_no_speech; ?>">
		        </div>
		      </div>
		      <div class="row mb-2">
		        <label class="col-sm-3 col-form-label">Độ nhạy lọc giọng WebRTC VAD <i class="bi bi-question-circle-fill" onclick="show_message('Mức lọc tiếng ồn nền của WebRTC VAD: 0 = rất nhạy (phòng cực yên tĩnh), 2 = cân bằng (khuyên dùng), 3 = lọc tạp âm mạnh nhất (phòng có quạt/TV).')"></i> :</label>
		        <div class="col-sm-9">
		          <select class="form-select border-success" name="stt_smart_eos_vad_aggressiveness" id="stt_smart_eos_vad_aggressiveness">
		            <option value="0" <?php echo $smart_eos_vad === 0 ? 'selected' : ''; ?>>0 — Rất nhạy (phòng yên tĩnh)</option>
		            <option value="1" <?php echo $smart_eos_vad === 1 ? 'selected' : ''; ?>>1 — Nhạy nhẹ</option>
		            <option value="2" <?php echo $smart_eos_vad === 2 ? 'selected' : ''; ?>>2 — Cân bằng (Khuyên dùng)</option>
		            <option value="3" <?php echo $smart_eos_vad === 3 ? 'selected' : ''; ?>>3 — Lọc ồn mạnh (phòng quạt/TV)</option>
		          </select>
		        </div>
		      </div>
		      <div class="row mb-0">
		        <label class="col-sm-3 col-form-label">Kết hợp đồng pha 2 Mic (tùy chọn) <i class="bi bi-question-circle-fill" onclick="show_message('Chỉ tự động kích hoạt khi hệ thống đang dùng 2 Micro (1 Mic sẽ tự bỏ qua). Dùng chỉ số đồng pha Coherence để phân biệt giọng người có hướng rõ ràng với tiếng quạt/điều hòa tỏa đều.')"></i> :</label>
		        <div class="col-sm-9 d-flex align-items-center">
		          <div class="form-switch">
		            <input class="form-check-input border-success" type="checkbox" name="stt_smart_eos_use_coherence" id="stt_smart_eos_use_coherence" <?php echo $smart_eos_coh ? 'checked' : ''; ?>>
		          </div>
		        </div>
		      </div>
		    </div>
		  </div>
				<div class="row">
                    <div class="col-lg-6">
                      <div class="card">
                        <div class="card-body">
                          <h5 class="card-title" title="Chuyển giọng nói thành văn bản">Lựa chọn STT (Speak To Text) <font color="red" size="6" title="Bắt Buộc Nhập">*</font> :</h5>
						  <div class="alert alert-primary" role="alert">
                          <?php
                          $GET_stt_select = $Config['smart_config']['smart_wakeup']['speak_to_text']['stt_select'];
                          if ($GET_stt_select === "stt_default") {
                            $replace_text_stt = "Mặc Định";
                          } else if ($GET_stt_select === "stt_ggcloud") {
                            $replace_text_stt = "Google Cloud V1";
                          } else if ($GET_stt_select === "stt_ggcloud_v2") {
                            $replace_text_stt = "Google Cloud V2";
                          }else if ($GET_stt_select === "stt_dev") {
                            $replace_text_stt = "DEV STT Customize (Dev_STT.py Người Dùng Tự Code)";
                          } else {
                            $replace_text_stt = "Không có dữ liệu";
                          }
                          ?>
                          <center>Bạn đang dùng TTS: <font color=red><?php echo $replace_text_stt; ?></font>
                          </center>
                          <div class="col-sm-9">
                            <div class="form-check">
                              <div class="form-check form-switch mb-3">
                                <input class="form-check-input" id="sttBackup" name="fallback_default_on_timeout" type="checkbox" <?= !empty($Config['smart_config']['smart_wakeup']['speak_to_text']['fallback_default_on_timeout'])?'checked':'' ?>>
                                <label for="sttBackup">Dùng STT mặc định nếu Google Cloud hết thời gian chờ</label>
                                <div class="form-text">Khi bật, VBot gửi lại bản ghi của lượt nói hiện tại tới dịch vụ STT mặc định một lần qua WSS. Không mở lại mic.</div>
                              </div>
                              <input class="form-check-input border-success" type="radio" name="stt_select" id="stt_default" value="stt_default" <?php echo $Config['smart_config']['smart_wakeup']['speak_to_text']['stt_select'] === 'stt_default' ? 'checked' : ''; ?>>
                              <label class="form-check-label" for="stt_default">STT Mặc Định VBot (Free)</label>
                            </div>
                            <div class="form-check">
                              <input class="form-check-input border-success" type="radio" name="stt_select" id="stt_ggcloud" value="stt_ggcloud" <?php echo $Config['smart_config']['smart_wakeup']['speak_to_text']['stt_select'] === 'stt_ggcloud' ? 'checked' : ''; ?>>
                              <label class="form-check-label" for="stt_ggcloud">STT Google Cloud V1 (Authentication.json) <font color=red>Nên sử dụng</font> <i class="bi bi-question-circle-fill" onclick="show_message('Hướng Dẫn Đăng Ký Hãy Xem Ở Hướng Dẫn Sau Trong Thư  Mục <b>Guide</b> -> <b>Tạo STT Google Cloud</b> <br/><br/>-Link: <a href=\'https://drive.google.com/drive/folders/1rB3P8rev2byxgRsXS7mAdkKRj7j0M4xZ\' target=\'_blank\'>https://drive.google.com/drive/folders/1rB3P8rev2byxgRsXS7mAdkKRj7j0M4xZ</a>')"></i></label>
                            </div>
                            <div class="form-check">
                              <input class="form-check-input border-success" type="radio" name="stt_select" id="stt_ggcloud_v2" value="stt_ggcloud_v2" <?php echo $Config['smart_config']['smart_wakeup']['speak_to_text']['stt_select'] === 'stt_ggcloud_v2' ? 'checked' : ''; ?>>
                              <label class="form-check-label" for="stt_ggcloud_v2">STT Google Cloud V2 (Authentication.json) <i class="bi bi-question-circle-fill" onclick="show_message('Hướng Dẫn Đăng Ký Hãy Xem Ở Hướng Dẫn Sau Trong Thư  Mục <b>Guide</b> -> <b>Tạo STT Google Cloud</b><br/>Lệnh Update Cập Nhật Lib: <b>$:> pip install --upgrade google-cloud-speech</b><br/><br/>-Link: <a href=\'https://drive.google.com/drive/folders/1rB3P8rev2byxgRsXS7mAdkKRj7j0M4xZ\' target=\'_blank\'>https://drive.google.com/drive/folders/1rB3P8rev2byxgRsXS7mAdkKRj7j0M4xZ</a>')"></i></label>
                            </div>
                            <div class="form-check">
                              <input class="form-check-input border-success" type="radio" name="stt_select" id="stt_dev" value="stt_dev" <?php echo $Config['smart_config']['smart_wakeup']['speak_to_text']['stt_select'] === 'stt_dev' ? 'checked' : ''; ?>>
                              <label class="form-check-label text-danger" for="stt_dev">DEV STT Customize (<b>Dev_STT.py</b> Người Dùng Tự Code) <i class="bi bi-question-circle-fill" onclick="show_message('Khi được chọn, Người dùng tự code ở file <b>Dev_STT.py</b> để sử dụng dịch vụ chuyển giọng nói thành văn bản theo ý muốn')"></i></label>
                            </div>
                          </div>
                        </div>
                      </div>
                      </div>
                    </div>
                    <div class="col-lg-6">
                      <div class="card">
                        <div class="card-body">
                          <h5 class="card-title">Cấu hình STT:</h5>
						  <div class="alert alert-primary" role="alert">

							<?php
							$gstt_languages = [];
							$json_file_gstt_languages = "includes/other_data/list_voices_stt_gcloud.json";
							if (is_file($json_file_gstt_languages)) {
								$json_gstt_languages = json_decode(file_get_contents($json_file_gstt_languages), true);

								if (is_array($json_gstt_languages)) {
									foreach ($json_gstt_languages as $language) {
										if (!empty($language['code']) && !empty($language['name'])) {
											$gstt_languages[$language['code']] = $language['name'];
										}
									}
								}
							}
							$current_gcloud_language_code =$Config['smart_config']['smart_wakeup']['speak_to_text']['stt_ggcloud']['language_code'] ?? 'vi-VN';
							?>

                          <!-- ẩn hiện cấu hình select_stt_ggcloud_html -->
                          <div id="select_stt_ggcloud_html" class="col-12" style="display: none;">
                            <h4 class="card-title" title="Chuyển giọng nói thành văn bản">
                              <center>
                                <font color=red>STT Google Cloud V1 (Authentication.json)</font>
                              </center>
                            </h4>
                            <div class="form-floating mb-3">
                              <textarea class="form-control border-success" placeholder="Tệp tin json xác thực" name="stt_ggcloud_json_file_token" id="stt_ggcloud_json_file_token" style="height: 150px;">
<?php echo htmlspecialchars(trim($read_stt_token_google_cloud)); ?>
</textarea>
                              <label for="stt_ggcloud_json_file_token">Tệp tin json xác thực: stt_token_google_cloud.json</label>
                            </div>
                            <div class="form-floating mb-3">
                              <center><button type="button" class="btn btn-success" title="Tải xuống" onclick="downloadFile('<?php echo $VBot_Offline . $Config['smart_config']['smart_wakeup']['speak_to_text']['stt_ggcloud']['authentication_json_file']; ?>')"><i class="bi bi-download"></i> Tải Xuống Tệp Json</button></center>
                            </div>
                            <div class="form-floating mb-3">
                              <select name="stt_ggcloud_language_code" id="stt_ggcloud_language_code" class="form-select border-success" aria-label="Default select example">
								<?php
								foreach ($gstt_languages as $code_gstt => $nameGstt) {
								  $selected = ($current_gcloud_language_code === $code_gstt) ? 'selected' : '';
								  echo "<option value='$code_gstt' $selected>$code_gstt - $nameGstt</option>";
								}
								?>
                              </select>
                              <label for="stt_ggcloud_language_code">Ngôn ngữ:</label>
                            </div>
                            <div class="form-floating mb-3">
                              <input readonly type="number" class="form-control border-danger" min="0" step="1" name="stt_ggcloud_rate" id="stt_ggcloud_rate" placeholder="16000" value="<?php echo $Config['smart_config']['smart_wakeup']['speak_to_text']['stt_ggcloud']['rate']; ?>">
                              <label for="stt_ggcloud_rate">Sample Rate:</label>
                            </div>
                            <div class="form-floating mb-3">
                              <input readonly type="number" class="form-control border-danger" name="stt_ggcloud_channels" id="stt_ggcloud_channels" placeholder="1" value="<?php echo $Config['smart_config']['smart_wakeup']['speak_to_text']['stt_ggcloud']['channels']; ?>">
                              <label for="stt_ggcloud_channels">Số Lượng Kênh (Channels):</label>
                            </div>
                            <div class="form-floating mb-3">
                              <input readonly type="number" class="form-control border-danger" name="stt_ggcloud_chunk" id="stt_ggcloud_chunk" placeholder="1024" value="<?php echo $Config['smart_config']['smart_wakeup']['speak_to_text']['stt_ggcloud']['chunk']; ?>">
                              <label for="stt_ggcloud_chunk">Chunk:</label>
                            </div>
                          </div>
                          <div id="select_stt_ggcloud_v2_html" class="col-12" style="display: none;">
                            <h4 class="card-title" title="Chuyển giọng nói thành văn bản">
                              <center>
                                <font color=red>STT Google Cloud V2 (Authentication.json)</font>
                              </center>
                            </h4>
                            <div class="form-floating mb-3">
                              <input required type="text" class="form-control border-success" name="stt_ggcloud_v2_recognizer_id" id="stt_ggcloud_v2_recognizer_id" placeholder="<?php echo $Config['smart_config']['smart_wakeup']['speak_to_text']['stt_ggcloud']['stt_ggcloud_v2']['recognizer_id']; ?>" value="<?php echo $Config['smart_config']['smart_wakeup']['speak_to_text']['stt_ggcloud']['stt_ggcloud_v2']['recognizer_id']; ?>">
                              <label for="stt_ggcloud_rate">Recognizer ID (Điền ID của bạn vào đây nhé):</label>
                            </div>
                            <div class="form-floating mb-3">
                              <input required type="number" class="form-control border-success" min="0" step="1" max="120" name="stt_ggcloud_v2_time_out" id="stt_ggcloud_v2_time_out" placeholder="60" value="<?php echo $Config['smart_config']['smart_wakeup']['speak_to_text']['stt_ggcloud']['stt_ggcloud_v2']['time_out']; ?>">
                              <label for="stt_ggcloud_rate">Thời gian chờ tối đa (giây):</label>
                            </div>
                            <div class="form-floating mb-3">
                              <textarea class="form-control border-success" placeholder="Tệp tin json xác thực" name="stt_ggcloud_v2_json_file_token" id="stt_ggcloud_v2_json_file_token" style="height: 150px;">
<?php echo htmlspecialchars(trim($read_stt_token_google_cloud)); ?>
</textarea>
                              <label for="stt_ggcloud_v2_json_file_token">Tệp tin json xác thực: stt_token_google_cloud.json</label>
                            </div>
                            <div class="form-floating mb-3">
                              <center><button type="button" class="btn btn-success" title="Tải xuống" onclick="downloadFile('<?php echo $VBot_Offline . $Config['smart_config']['smart_wakeup']['speak_to_text']['stt_ggcloud']['authentication_json_file']; ?>')"><i class="bi bi-download"></i> Tải Xuống Tệp Json</button></center>
                            </div>
                            <div class="form-floating mb-3">
                              <select name="stt_ggcloud_language_code_v2" id="stt_ggcloud_language_code_v2" class="form-select border-success" aria-label="Default select example">
								<?php
								foreach ($gstt_languages as $code_gstt => $nameGstt) {
								  $selected = ($current_gcloud_language_code === $code_gstt) ? 'selected' : '';
								  echo "<option value='$code_gstt' $selected>$code_gstt - $nameGstt</option>";
								}
								?>
                              </select>
                              <label for="stt_ggcloud_language_code_v2">Ngôn ngữ:</label>
                            </div>
                            <div class="form-floating mb-3">
                              <input readonly type="text" class="form-control border-danger" name="stt_ggcloud_v2_model" id="stt_ggcloud_v2_model" placeholder="short" value="<?php echo $Config['smart_config']['smart_wakeup']['speak_to_text']['stt_ggcloud']['stt_ggcloud_v2']['model']; ?>">
                              <label for="stt_ggcloud_rate">Model:</label>
                            </div>
                            <div class="form-floating mb-3">
                              <input readonly type="number" class="form-control border-danger" min="0" step="1" name="stt_ggcloud_rate" id="stt_ggcloud_rate" placeholder="16000" value="<?php echo $Config['smart_config']['smart_wakeup']['speak_to_text']['stt_ggcloud']['rate']; ?>">
                              <label for="stt_ggcloud_rate">Sample Rate:</label>
                            </div>
                            <div class="form-floating mb-3">
                              <input readonly type="number" class="form-control border-danger" name="stt_ggcloud_channels" id="stt_ggcloud_channels" placeholder="1" value="<?php echo $Config['smart_config']['smart_wakeup']['speak_to_text']['stt_ggcloud']['channels']; ?>">
                              <label for="stt_ggcloud_channels">Số Lượng Kênh (Channels):</label>
                            </div>
                            <div class="form-floating mb-3">
                              <input readonly type="number" class="form-control border-danger" name="stt_ggcloud_chunk" id="stt_ggcloud_chunk" placeholder="1024" value="<?php echo $Config['smart_config']['smart_wakeup']['speak_to_text']['stt_ggcloud']['chunk']; ?>">
                              <label for="stt_ggcloud_chunk">Chunk:</label>
                            </div>
                          </div>
                          <!-- ẩn hiện cấu hình select_stt_default_html -->
                          <div id="select_stt_default_html" class="col-12" style="display: none;">
                            <h4 class="card-title" title="Chuyển giọng nói thành văn bản">
                              <center>
                                <font color=red>STT Default</font>
                              </center>
                            </h4>
                            <center>Không cần cấu hình</center>
                          </div>
                          <!-- ẩn hiện cấu hình stt_dev -->
                          <div id="select_stt_dev_html" class="col-12" style="display: none;">
                            <h4 class="card-title" title="Chuyển giọng nói thành văn bản">
                              <center>
                                <font color=red>DEV STT Customize (Dev_STT.py Người Dùng Tự Code)</font>
                              </center>
                            </h4>
                            <center>Không Cần Cấu Hình, Bạn Cần Tự Code Ở File: Dev_STT.py</center>
                          </div>
                        </div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            </div>

            <div class="card accordion" id="accordion_button_setting_tts">
              <div class="card-body">
                <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_setting_tts" aria-expanded="false" aria-controls="collapse_button_setting_tts">
                  Chuyển Văn Bản Thành Giọng Nói - Text To Speak (TTS) &nbsp;<i class="bi bi-question-circle-fill" onclick="show_message('Chuyển đổi kết quả từ văn bản thành giọng nói để phát ra loa')"></i> &nbsp;:
				  <?php
					$options_TTSss = [
						'tts_default' => '<font color=green>Default Free</font>',
						'tts_ggcloud'   => '<font color=green>GCloud</font>',
						'tts_viettel'   => '<font color=green>Viettel</font>',
						'tts_edge'   => '<font color=green>Edge</font>',
						'tts_edge_ssml'   => '<font color=green>Edge SSML</font>',
						'tts_ggtranslate' => '<font color=green>Google Translate TTS</font>',
						'tts_ggcloud_key'   => '<font color=green>GCloud Key</font>',
						'tts_dev_customize'   => '<font color=green>DEV Custom</font>',
						'tts_zalo'      => '<font color=green>Zalo</font>'
					];
					$selected_TTS_sss = $Config['smart_config']['smart_answer']['text_to_speak']['tts_select'] ?? null;
					if (isset($options_TTSss[$selected_TTS_sss])) {echo '&nbsp;'.$options_TTSss[$selected_TTS_sss];}
					?>
                </h5>
                <div id="collapse_button_setting_tts" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#accordion_button_setting_tts" style="">
                 <div class="alert alert-success" role="alert"> <div class="row mb-3">
                  <label class="col-sm-3 col-form-label">Kích hoạt Cache lại TTS:</label>
                    <div class="col-sm-9">
                      <div class="form-switch">
                        <input class="form-check-input border-success" type="checkbox" name="cache_tts" id="cache_tts" <?php echo $Config['smart_config']['smart_answer']['cache_tts']['active'] ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="cache_tts"> (Bật hoặc Tắt sử dụng Cache)</label>
                      </div>
                    </div>
                  </div>
                  <?php
                    $tts_gapless_streaming = array_key_exists('gapless_streaming', $Config['smart_config']['smart_answer']['text_to_speak'] ?? [])
                      ? !empty($Config['smart_config']['smart_answer']['text_to_speak']['gapless_streaming'])
                      : true;
                  ?>
                  <div class="row mb-3">
                    <input type="hidden" name="tts_gapless_present" value="1">
                    <label class="col-sm-3 col-form-label">Phát TTS nối câu không khựng (Zero-gap) <i class="bi bi-question-circle-fill" onclick="show_message('Giải mã sẵn MP3/WAV bằng libmpg123 và phát liên tục qua 1 luồng ALSA Rust duy nhất cho toàn bộ đoạn trả lời AI/TTS nhiều câu, cắt bỏ khoảng khựng 250–400 ms giữa các câu. Tự động fallback sang VLC khi phát URL trực tuyến hoặc định dạng khác.')"></i> :</label>
                    <div class="col-sm-9 d-flex align-items-center">
                      <div class="form-switch">
                        <input class="form-check-input border-success" type="checkbox" name="tts_gapless_streaming" id="tts_gapless_streaming" <?php echo $tts_gapless_streaming ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="tts_gapless_streaming"> (Khuyên dùng — nghe liền mạch tự nhiên)</label>
                      </div>
                    </div>
                  </div>
                  <?php
                  echo input_field('directory_tts', 'Thư Mục Chứa TTS', $Config['smart_config']['smart_answer']['text_to_speak']['directory_tts'], 'readonly', 'text', '', '', '', '', 'border-danger', '', '', '', '', '');
                  echo input_field('clean_cache_tts_max_file', 'Dọn Dẹp TTS Nếu Vượt Quá (file)', $Config['smart_config']['smart_answer']['text_to_speak']['clean_cache_tts_max_file'], 'required', 'number', '1', '50', '', 'Tự động dọn dẹp tts nếu số lượng tệp tin vượt quá ngưỡng cho phép', 'border-success', '', '', '', '', '');
                  ?>
                  <div class="row">
                    <div class="col-lg-6">
                      <div class="card">
                        <div class="card-body">
                          <div class="form-check form-switch mt-3">
                            <input class="form-check-input" type="checkbox" name="fallback_ggtranslate" id="fallback_ggtranslate" <?= !empty($Config['smart_config']['smart_answer']['text_to_speak']['fallback_ggtranslate'])?'checked':'' ?>>
                            <label class="form-check-label" for="fallback_ggtranslate">Dùng Google Translate làm TTS dự phòng</label>
                            <div class="form-text">Khi dịch vụ chính không trả âm thanh, VBot có thể gửi văn bản này tới Google Translate để đọc. Mặc định tắt.</div>
                          </div>
                          <h5 class="card-title" title="Chuyển giọng nói thành văn bản">Lựa chọn TTS (Text To Speak) <font color="red" size="6" title="Bắt Buộc Nhập">*</font> <i class="bi bi-question-circle-fill" onclick="show_message('Cần lựa chọn TTS bên dưới để sử dụng hoặc cấu hình cài đặt cho TTS đó')"></i> :</h5>
                          <div class="alert alert-primary" role="alert">
						  <?php
                          $GET_tts_select = $Config['smart_config']['smart_answer']['text_to_speak']['tts_select'];
                          if ($GET_tts_select === "tts_default") {
                            $replace_text_tts = "Mặc Định";
                          } else if ($GET_tts_select === "tts_ggcloud") {
                            $replace_text_tts = "Google Cloud Authentication.json";
                          } else if ($GET_tts_select === "tts_zalo") {
                            $replace_text_tts = "Zalo AI";
                          } else if ($GET_tts_select === "tts_viettel") {
                            $replace_text_tts = "Viettel AI";
                          } else if ($GET_tts_select === "tts_edge") {
                            $replace_text_tts = "Microsoft edge";
                          } else if ($GET_tts_select === "tts_edge_ssml") {
                            $replace_text_tts = "Microsoft Edge SSML";
                          } else if ($GET_tts_select === "tts_ggtranslate") {
                            $replace_text_tts = "Google Translate TTS (Tiêu chuẩn)";
                          } else if ($GET_tts_select === "tts_ggcloud_key") {
                            $replace_text_tts = "Google Cloud Key";
                          } else if ($GET_tts_select === "tts_dev_customize") {
                            $replace_text_tts = "TTS DEV Customize";
                          } else {
                            $replace_text_tts = "Không có dữ liệu";
                          }
                          ?>
                          <center>Bạn đang dùng TTS: <font color=red><?php echo $replace_text_tts; ?></font>
                          </center>
                          <?php
                          $tts_list_select = [
                            'tts_default' => [
                              'label' => 'TTS Mặc Định (Free)',
                              'help'  => "Với tts_default này sẽ không mất phí với người dùng và vẫn đảm bảo chất lượng cao, ổn định",
                              //'disabled' => true,
                            ],
                            'tts_ggcloud' => [
                              'label' => 'TTS Google Cloud (Authentication.json) <font color=green>Khuyến Khích Nên sử dụng</font>',
                              'help'  => "Hướng Dẫn Đăng Ký Hãy Xem Ở Hướng Dẫn Sau Trong Thư Mục <b>Guide</b> -> <b>Tạo STT Google Cloud</b><br/><br/>-Link: <a href='https://drive.google.com/drive/folders/1rB3P8rev2byxgRsXS7mAdkKRj7j0M4xZ' target='_blank'>https://drive.google.com/drive/folders/1rB3P8rev2byxgRsXS7mAdkKRj7j0M4xZ</a>",
                            ],
                            'tts_ggcloud_key' => [
                              'label' => 'TTS Google Cloud (Free Key)',
                              'help'  => "Sử dụng Key miễn phí bằng cách lấy thủ công và có thời gian hết hạn: https://www.gstatic.com/cloud-site-ux/text_to_speech/text_to_speech.min.html",
                            ],
                            'tts_zalo' => [
                              'label' => 'TTS Zalo (Api Keys)',
                              'help'  => "Cần sử dụng Api keys của zalo càng nhiều Keys càng tốt, Mỗi Keys một dòng<br/>Key Lỗi hoặc Hết giới hạn dùng miễn phí sẽ tự động chuyển vào file BackList, và sẽ tự động làm mới nội dung BackList vào hôm sau<br/>Trang Chủ: <a href='https://zalo.ai/account/manage-keys' target='_blank'>https://zalo.ai/account/manage-keys</a>",
                            ],
                            'tts_viettel' => [
                              'label' => 'TTS Viettel (Api Keys)',
                              'help'  => "Cần sử dụng Api keys của Viettel càng nhiều Keys càng tốt, Mỗi Keys một dòng<br/>Key Lỗi hoặc Hết giới hạn dùng miễn phí sẽ tự động chuyển vào file BackList, và sẽ tự động làm mới nội dung BackList vào hôm sau<br/>Trang Chủ: <a href='https://viettelai.vn/dashboard/token' target='_blank'>https://viettelai.vn/dashboard/token</a>",
                            ],
                            'tts_edge' => [
                              'label' => 'TTS Microsoft Edge (Free) <font color=green>(Khuyến Khích Nên Sử Dụng)</font>',
                              'help'  => 'TTS Microsoft edge Free (dùng thư viện pip edge-tts)',
                            ],
                            'tts_edge_ssml' => [
                              'label' => 'TTS Microsoft Edge SSML (Direct Free) <font color=green>(Hỗ trợ SSML)</font>',
                              'help'  => "Kết nối trực tiếp WebSocket Microsoft Edge Neural TTS kèm mã xác thực Sec-MS-GEC v2 (không phụ thuộc pip edge-tts).<br/>- Tự động biên dịch các thẻ SSML như <b>&lt;speak&gt;</b>, <b>&lt;voice name=...&gt;</b>, <b>&lt;prosody&gt;</b>, <b>&lt;break time=&#39;500ms&#39;/&gt;</b> mà không bị lỗi 1007 SSML invalid.",
                            ],
                            'tts_ggtranslate' => [
                              'label' => 'Google Translate TTS (Tiêu chuẩn - pip gTTS) <font color=green>(Miễn phí, không cần Key)</font>',
                              'help'  => "Sử dụng thư viện Python pip <b>gTTS</b> (<code>pip install gTTS</code>) ổn định, miễn phí, không cần API Key.<br/>- Tự động tách văn bản dài theo câu và từ nguyên vẹn (tối đa 180 ký tự/đoạn), ghép thành MP3 và hỗ trợ Cache TTS.",
                            ],
                            'tts_dev_customize' => [
                              'label' => 'TTS DEV Customize: Dev_TTS.py <font color=red>(Người Dùng Tự Code)</font>',
                              'help'  => "Người dùng sẽ tự code, chuyển văn bản thành giọng nói nếu chọn tts này, dữ liệu để các bạn code sẽ nằm trong tệp: <b>Dev_TTS.py</b><br/>- Cần thêm kích hoạt bên dưới để sử dụng vào chương trình",
                              'extra' => [
                                'id' => 'tts_dev_customize_active',
                                'label' => 'Kích Hoạt',
                                'help'  => "Nếu Dùng TTS DEV Custom bạn cần phải kích hoạt để được khởi tạo dữ liệu khi chạy chương trình",
                                'checked' => !empty($Config['smart_config']['smart_answer']['text_to_speak']['tts_dev_customize']['active']),
                              ],
                            ],
                          ];
                          ?>
                          <div class="col-sm-9">
                            <?php foreach ($tts_list_select as $id => $opt): ?>
                              <div class="form-check">
                                <input class="form-check-input border-success" type="radio" name="tts_select" id="<?php echo $id; ?>" value="<?php echo $id; ?>" <?php echo ($Config['smart_config']['smart_answer']['text_to_speak']['tts_select'] === $id) ? 'checked' : ''; ?> <?php echo !empty($opt['disabled']) ? 'disabled' : ''; ?>>
                                <label class="form-check-label" for="<?php echo $id; ?>">
                                  <?php echo $opt['label']; ?>
                                  <i class="bi bi-question-circle-fill" onclick="show_message('<?php echo addslashes($opt['help']); ?>')"></i>
                                </label>
                                <?php if (!empty($opt['extra'])): ?>
                                  <div class="form-switch mt-1">
                                    <label class="form-label" for="<?php echo $opt['extra']['id']; ?>">
                                      <?php echo $opt['extra']['label']; ?>
                                      <i class="bi bi-question-circle-fill" onclick="show_message('<?php echo addslashes($opt['extra']['help']); ?>')"></i>
                                    </label>
                                    <input class="form-check-input border-success" type="checkbox" name="<?php echo $opt['extra']['id']; ?>" id="<?php echo $opt['extra']['id']; ?>" <?php echo $opt['extra']['checked'] ? 'checked' : ''; ?>>
                                  </div>
                                <?php endif; ?>
                              </div>
                            <?php endforeach; ?>
                          </div>
                        </div>
                        </div>
                      </div>
                    </div>
                    <div class="col-lg-6">
                      <div class="card">
                        <div class="card-body">
                          <h5 class="card-title">Cấu hình TTS:</h5>
						  <div class="alert alert-primary" role="alert">
                          <!-- ẩn hiện cấu hình select_tts_default_html style="display: none;" -->
                          <div id="select_tts_default_html" class="col-12" style="display: none;">
                            <h4 class="card-title" title="Chuyển giọng nói thành văn bản">
                              <center>
                                <font color=red>TTS Default</font>
                              </center>
                            </h4>
                            <div class="form-floating mb-3">
                              <select name="tts_default_quality" id="tts_default_quality" class="form-select border-success" aria-label="Default select example">
                                <option value="0" <?php echo $Config['smart_config']['smart_answer']['text_to_speak']['tts_default']['quality'] === 0 ? 'selected' : ''; ?>>Tiêu chuẩn</option>
                                <option disabled value="0" <?php echo $Config['smart_config']['smart_answer']['text_to_speak']['tts_default']['quality'] === 1 ? 'selected' : ''; ?>>Chất lượng cao</option>
                              </select>
                              <label for="tts_default_quality">Chất lượng giọng đọc:</label>
                            </div>
                            <div class="form-floating mb-3">
                              <input type="number" min="0.8" step="0.1" max="1.2" class="form-control border-success" name="tts_default_speaking_speed" id="tts_default_speaking_speed" value="<?php echo $Config['smart_config']['smart_answer']['text_to_speak']['tts_default']['speaking_speed']; ?>">
                              <label for="tts_default_speaking_speed" class="form-label">Tốc độ đọc:</label>
                            </div>
                            <div class="form-floating mb-3">
                              <select name="tts_default_voice_name" id="tts_default_voice_name" class="form-select border-success" aria-label="Default select example">
                                <option value="1" <?php echo $Config['smart_config']['smart_answer']['text_to_speak']['tts_default']['voice_name'] === 1 ? 'selected' : ''; ?>>Giọng Miền Nam (Nữ)</option>
                                <option value="3" <?php echo $Config['smart_config']['smart_answer']['text_to_speak']['tts_default']['voice_name'] === 3 ? 'selected' : ''; ?>>Giọng Miền Nam (Nam)</option>
                                <option value="2" <?php echo $Config['smart_config']['smart_answer']['text_to_speak']['tts_default']['voice_name'] === 2 ? 'selected' : ''; ?>>Giọng Miền Bắc (Nữ)</option>
                                <option value="4" <?php echo $Config['smart_config']['smart_answer']['text_to_speak']['tts_default']['voice_name'] === 4 ? 'selected' : ''; ?>>Giọng Miền Bắc (Nam)</option>
                                <option value="6" <?php echo $Config['smart_config']['smart_answer']['text_to_speak']['tts_default']['voice_name'] === 6 ? 'selected' : ''; ?>>Giọng Miền Trung (Nữ)</option>
                                <option value="8" <?php echo $Config['smart_config']['smart_answer']['text_to_speak']['tts_default']['voice_name'] === 8 ? 'selected' : ''; ?>>Giọng Miền Trung (Nam)</option>
                              </select>
                              <label for="tts_default_voice_name">Giọng đọc:</label>
                            </div>
                            <div class="form-floating mb-3">
                              <input class="form-control border-danger" type="text" name="authentication_zai_did" id="authentication_zai_did" placeholder="<?php echo $Config['smart_config']['smart_answer']['text_to_speak']['tts_default']['authentication_zai_did']; ?>" value="<?php echo $Config['smart_config']['smart_answer']['text_to_speak']['tts_default']['authentication_zai_did']; ?>">
                              <label for="authentication_zai_did" class="form-label">Mã Token zai_did:</label>
                            </div>
                            <div class="form-floating mb-3">
                              <input class="form-control border-danger" type="text" name="expires_zai_did" id="expires_zai_did" placeholder="<?php echo $Config['smart_config']['smart_answer']['text_to_speak']['tts_default']['expires_zai_did']; ?>" value="<?php echo $Config['smart_config']['smart_answer']['text_to_speak']['tts_default']['expires_zai_did']; ?>">
                              <label for="expires_zai_did" class="form-label">Hết hạn zai_did:</label>
                            </div>
                            <div class="form-floating mb-3">
                              <center><button class="btn btn-success rounded-pill" type="button" onclick="get_token_tts_default_zai_did()">Lấy Token zai_did</button> <i class="bi bi-question-circle-fill" onclick="show_message('zai_did Chỉ dùng cho trợ lý ảo Default Assistant, với chức năng: Chuyển đổi thêm kết quả thành văn bản (text), Hạn sử dụng 1 năm')"></i></center>
                            </div>
                          </div>

							<?php
							$gcloudVoices_TTS = json_decode(file_get_contents('includes/other_data/list_voices_tts_gcloud.json'), true);
							$languages_gTTS = [];
							foreach ($gcloudVoices_TTS as $voice_gtts) {
								$languages_gTTS[$voice_gtts['language_code']] = $voice_gtts['language'];
							}
							ksort($languages_gTTS);
							$currentLanguage_gTTS = $Config['smart_config']['smart_answer']['text_to_speak']['tts_ggcloud']['language_code'] ?? 'vi-VN';
							$currentVoice_gTTS = $Config['smart_config']['smart_answer']['text_to_speak']['tts_ggcloud']['voice_name'] ?? '';
							?>

                          <!-- ẩn hiện cấu hình select_tts_default_html style="display: none;" -->
                          <div id="select_tts_ggcloud_html" class="col-12" style="display: none;">
                            <h4 class="card-title" title="Chuyển văn bản thành văn bản">
                              <center>
                                <font color=red>TTS Google Cloud</font>
                              </center>
                            </h4>
                            <div class="form-floating mb-3">
								<select name="tts_ggcloud_language_code" id="tts_ggcloud_language_code" class="form-select border-success">
								<?php foreach($languages_gTTS as $code_GTTS => $name_gTTS): ?>
								<option value="<?= htmlspecialchars($code_GTTS) ?>"
								<?= $code_GTTS == $currentLanguage_gTTS ? 'selected' : '' ?>>
								<?= htmlspecialchars($name_gTTS) ?>
								</option>
								<?php endforeach; ?>
								</select>
                              <label for="tts_ggcloud_language_code">Ngôn ngữ:</label>
                            </div>
                            <div class="input-group mb-3">
                              <div class="form-floating">
                                <select name="tts_ggcloud_voice_name" id="tts_ggcloud_voice_name" class="form-select border-success" aria-label="Default select example">
                                  <option value="<?php echo $Config['smart_config']['smart_answer']['text_to_speak']['tts_ggcloud']['voice_name']; ?>" selected><?php echo $Config['smart_config']['smart_answer']['text_to_speak']['tts_ggcloud']['voice_name']; ?></option>
                                </select>
                                <label for="tts_ggcloud_voice_name">Giọng đọc:</label>
                              </div>
                              <button type="button" name="load_list_gcloud_tts" id="load_list_gcloud_tts" class="btn btn-primary" onclick="load_list_GoogleVoices_tts('tts_ggcloud', 'ok')" title="Tải danh sách giọng đọc TTS GCloud"><i class="bi bi-list-ul"></i></button>
                              <button type="button" name="tts_sample_gcloud_play" id="tts_sample_gcloud_play" class="btn btn-success" onclick="play_tts_sample_gcloud('tts_ggcloud_voice_name')"><i class="bi bi-play-circle"></i></button><button type="button" class="btn btn-outline-danger" onclick="stopAudio()" title="D&#7915;ng nghe th&#7917;" aria-label="D&#7915;ng nghe th&#7917;"><i class="bi bi-stop-circle"></i></button>
								<button type="button" title="Cập nhật danh sách giọng đọc từ Google" name="get_voice_name_gcloud" id="get_voice_name_gcloud" class="btn btn-info" onclick="voice_name_gcloud_get()"><i class="bi bi-cloud-download"></i> <i class="bi bi-arrow-repeat"></i></button>
                            </div>
                            <div class="form-floating mb-3">
                              <input type="number" min="0.25" step="0.25" max="4.0" class="form-control border-success" name="tts_gcloud_speaking_speed" id="tts_gcloud_speaking_speed" value="<?php echo $Config['smart_config']['smart_answer']['text_to_speak']['tts_ggcloud']['speaking_speed']; ?>">
                              <label for="tts_gcloud_speaking_speed" class="form-label">Tốc độ đọc:</label>
                            </div>
                            <div class="form-floating mb-3">
                              <textarea class="form-control border-success" placeholder="Tệp tin json xác thực" name="tts_ggcloud_json_file_token" id="tts_ggcloud_json_file_token" style="height: 150px;">
<?php echo htmlspecialchars(trim($read_tts_token_google_cloud)); ?>
</textarea>
                              <label for="tts_ggcloud_json_file_token">Tệp tin json xác thực: tts_token_google_cloud.json</label>
                            </div>
                            <div class="form-floating mb-3">
                              <input disabled type="text" class="form-control border-danger" name="list_voices_tts_gcloud" id="list_voices_tts_gcloud" value="<?php echo $directory_path.'/includes/other_data/list_voices_tts_gcloud.json'; ?>">
                              <label for="list_voices_tts_gcloud" class="form-label">Đường Dẫn Danh Sách Giọng Đọc:</label>
                            </div>
                            <div class="form-floating mb-3">
                              <center><button type="button" class="btn btn-success" title="Tải xuống" onclick="downloadFile('<?php echo $VBot_Offline . $Config['smart_config']['smart_answer']['text_to_speak']['tts_ggcloud']['authentication_json_file']; ?>')"><i class="bi bi-download"></i> Tải Xuống Tệp Json</button></center>
                            </div>
                          </div>
                          <!-- ẩn hiện cấu hình select_tts_zalo_html style="display: none;" -->
                          <div id="select_tts_zalo_html" class="col-12" style="display: none;">
                            <h4 class="card-title" title="Chuyển giọng nói thành văn bản">
                              <center>
                                <font color=red>TTS Zalo AI</font>
                              </center>
                            </h4>
                            <div class="form-floating mb-3">
                              <input type="number" min="0.8" step="0.1" max="1.2" class="form-control border-success" name="tts_zalo_speaking_speed" id="tts_zalo_speaking_speed" value="<?php echo $Config['smart_config']['smart_answer']['text_to_speak']['tts_zalo']['speaking_speed']; ?>">
                              <label for="tts_zalo_speaking_speed" class="form-label">Tốc độ đọc:</label>
                            </div>
                            <div class="form-floating mb-3">
                              <select name="tts_zalo_voice_name" id="tts_zalo_voice_name" class="form-select border-success" aria-label="Default select example">
                                <option value="1" <?php echo $Config['smart_config']['smart_answer']['text_to_speak']['tts_zalo']['voice_name'] === 1 ? 'selected' : ''; ?>>(Nữ) Miền Nam 1</option>
                                <option value="2" <?php echo $Config['smart_config']['smart_answer']['text_to_speak']['tts_zalo']['voice_name'] === 2 ? 'selected' : ''; ?>>(Nữ) Miền Bắc 1</option>
                                <option value="3" <?php echo $Config['smart_config']['smart_answer']['text_to_speak']['tts_zalo']['voice_name'] === 3 ? 'selected' : ''; ?>>(Nam) Miền Nam</option>
                                <option value="4" <?php echo $Config['smart_config']['smart_answer']['text_to_speak']['tts_zalo']['voice_name'] === 4 ? 'selected' : ''; ?>>(Nam) Miền Bắc</option>
                                <option value="5" <?php echo $Config['smart_config']['smart_answer']['text_to_speak']['tts_zalo']['voice_name'] === 5 ? 'selected' : ''; ?>>(Nữ) Miền Bắc 2</option>
                                <option value="6" <?php echo $Config['smart_config']['smart_answer']['text_to_speak']['tts_zalo']['voice_name'] === 6 ? 'selected' : ''; ?>>(Nữ) Miền Nam 2</option>
                              </select>
                              <label for="tts_zalo_voice_name">Giọng đọc:</label>
                            </div>
                            <div class="form-floating mb-3">
                              <textarea class="form-control border-success" placeholder="Api Keys, Mỗi Keys tương ứng với 1 dòng" name="tts_zalo_api_key" id="tts_zalo_api_key" style="height: 150px;">
<?php
//Hiển thị api Key zalo theo dòng
$apiKeys_tts_zalo = isset($Config['smart_config']['smart_answer']['text_to_speak']['tts_zalo']['api_key']) ? $Config['smart_config']['smart_answer']['text_to_speak']['tts_zalo']['api_key'] : [];
$textareaContent_tts_zalo = implode("\n", array_map('trim', $apiKeys_tts_zalo));
echo htmlspecialchars($textareaContent_tts_zalo);
?></textarea>
                              <label for="tts_zalo_api_key">Api Keys (Mỗi Keys 1 dòng):</label>
                            </div>
                            <div class="form-floating mb-3">
                              <textarea readonly class="form-control border-danger" name="tts_zalo_backlist_content" id="tts_zalo_backlist_content" style="height: 150px;">
                                </textarea>
                              <label for="tts_zalo_api_key">Nội Dung Keys BackList Zalo | <?php echo $Config['smart_config']['backlist_file_name']; ?>:</label>
                            </div>
                            <center>
                              <button type="button" class="btn btn-warning rounded-pill" onclick="changeBacklistValue('backlist->tts_zalo->backlist_limit', '[]')" title="Làm mới nội dung tts_zalo trong Backlist"><i class="bi bi-recycle"></i> Clear BackList</button>
                              <button type="button" class="btn btn-primary rounded-pill" onclick="getBacklistData('backlist->tts_zalo', 'tts_zalo_backlist_content')" title="Làm mới nội dung tts_zalo trong Backlist"><i class="bi bi-arrow-repeat"></i> Re-Load BackList</button>
                            </center>
                          </div>
                          <!-- ẩn hiện cấu hình select_tts_viettel_html style="display: none;" -->
                          <div id="select_tts_viettel_html" class="col-12" style="display: none;">
                            <h4 class="card-title" title="Chuyển giọng nói thành văn bản">
                              <center>
                                <font color=red>TTS Viettel AI</font>
                              </center>
                            </h4>
                            <div class="form-floating mb-3">
                              <input type="number" min="0.8" step="0.1" max="1.2" class="form-control border-success" name="tts_viettel_speaking_speed" id="tts_viettel_speaking_speed" value="<?php echo $Config['smart_config']['smart_answer']['text_to_speak']['tts_viettel']['speaking_speed']; ?>">
                              <label for="tts_viettel_speaking_speed" class="form-label">Tốc độ đọc:</label>
                            </div>
                            <?php
                            $voices_tts_viettel = [
                              'Miền Bắc' => [
                                'hn-quynhanh'   => '(Nữ) Miền Bắc: Quỳnh Anh',
                                'hn-phuongtrang' => '(Nữ) Miền Bắc: Phương Trang',
                                'hn-thaochi'    => '(Nữ) Miền Bắc: Thảo Chi',
                                'hn-thanhha'    => '(Nữ) Miền Bắc: Thanh Hà',
                                'hn-thanhphuong' => '(Nữ) Miền Bắc: Thanh Phương',
                                'hn-thanhtung'  => '(Nam) Miền Bắc: Thanh Tùng',
                                'hn-namkhanh'   => '(Nam) Miền Bắc: Nam Khánh',
                                'hn-tienquan'   => '(Nam) Miền Bắc: Tiến Quân',
                              ],
                              'Miền Trung' => [
                                'hue-maingoc' => '(Nữ) Miền Trung: Mai Ngọc',
                                'hue-baoquoc' => '(Nam) Miền Trung: Bảo Quốc',
                              ],
                              'Miền Nam' => [
                                'hcm-diemmy'   => '(Nữ) Miền Nam: Diễm My',
                                'hcm-phuongly' => '(Nữ) Miền Nam: Phương Ly',
                                'hcm-thuydung' => '(Nữ) Miền Nam: Thùy Dung',
                                'hcm-thuyduyen' => '(Nữ) Miền Nam: Thùy Duyên',
                                'hcm-minhquan' => '(Nam) Miền Nam: Minh Quân',
                              ],
                            ];
                            ?>
                            <div class="form-floating mb-3">
                              <select name="tts_viettel_voice_name" id="tts_viettel_voice_name" class="form-select border-success" aria-label="Default select example">
                                <?php foreach ($voices_tts_viettel as $region => $list): ?>
                                  <optgroup label="<?php echo htmlspecialchars($region); ?>">
                                    <?php foreach ($list as $value => $label): ?>
                                      <option value="<?php echo htmlspecialchars($value); ?>"
                                        <?php echo ($Config['smart_config']['smart_answer']['text_to_speak']['tts_viettel']['voice_name'] === $value) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($label); ?>
                                      </option>
                                    <?php endforeach; ?>
                                  </optgroup>
                                <?php endforeach; ?>
                              </select>
                              <label for="tts_viettel_voice_name">Giọng đọc:</label>
                            </div>
                            <div class="form-floating mb-3">
                              <div class="form-switch">
                                <input class="form-check-input border-success" type="checkbox" name="tts_viettel_without_filter" id="tts_viettel_without_filter" <?php echo $Config['smart_config']['smart_answer']['text_to_speak']['tts_viettel']['without_filter'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="cache_tts"> <i class="bi bi-question-circle-fill" onclick="show_message('Bật để tăng chất lượng giọng nói nhưng tốc độ sẽ xử lý chậm hơn và ngược lại')"> </i> (Bật, Tắt) Tăng chất lượng giọng nói</label>
                              </div>
                            </div>
                            <div class="form-floating mb-3">
                              <textarea class="form-control border-success" placeholder="Api Keys, Mỗi Keys tương ứng với 1 dòng" name="tts_viettel_api_key" id="tts_viettel_api_key" style="height: 150px;">
<?php
//Hiển thị api Key Viettel theo dòng
$apiKeys_tts_viettel = isset($Config['smart_config']['smart_answer']['text_to_speak']['tts_viettel']['api_key']) ? $Config['smart_config']['smart_answer']['text_to_speak']['tts_viettel']['api_key'] : [];
$textareaContent_tts_viettel = implode("\n", array_map('trim', $apiKeys_tts_viettel));
echo htmlspecialchars($textareaContent_tts_viettel);
?></textarea>
                              <label for="tts_viettel_api_key">Api Keys (Mỗi Keys 1 dòng):</label>
                            </div>
                            <div class="form-floating mb-3">
                              <textarea readonly class="form-control border-danger" name="tts_viettel_backlist_content" id="tts_viettel_backlist_content" style="height: 150px;">
                                </textarea>
                              <label for="tts_viettel_api_key">Nội Dung Keys BackList Viettel | <?php echo $Config['smart_config']['backlist_file_name']; ?>:</label>
                            </div>
                            <center>
                              <button type="button" class="btn btn-warning rounded-pill" onclick="changeBacklistValue('backlist->tts_viettel->backlist_limit', '[]')" title="Làm mới nội dung tts_viettel trong Backlist"><i class="bi bi-recycle"></i> Clear BackList</button>
                              <button type="button" class="btn btn-primary rounded-pill" onclick="getBacklistData('backlist->tts_viettel', 'tts_viettel_backlist_content')" title="Làm mới nội dung tts_viettel trong Backlist"><i class="bi bi-arrow-repeat"></i> Re-Load BackList</button>
                            </center>
                          </div>
                          <!-- ẩn hiện cấu hình select_tts_edge_html style="display: none;" -->
                          <?php
                            $edgeVoicesJsonPath = 'includes/other_data/list_voices_tts_edge.json';
                            $edgeVoices_TTS = is_file($edgeVoicesJsonPath) ? (json_decode(file_get_contents($edgeVoicesJsonPath), true) ?: []) : [];
                            if (empty($edgeVoices_TTS)) {
                              $edgeVoices_TTS = [
                                ['language' => 'Vietnamese (Vietnam)', 'language_code' => 'vi-VN', 'name' => 'vi-VN-HoaiMyNeural', 'display_name' => 'HoaiMy', 'type' => 'Neural', 'gender' => 'FEMALE'],
                                ['language' => 'Vietnamese (Vietnam)', 'language_code' => 'vi-VN', 'name' => 'vi-VN-NamMinhNeural', 'display_name' => 'NamMinh', 'type' => 'Neural', 'gender' => 'MALE'],
                              ];
                            }
                            $languages_EdgeTTS = [];
                            foreach ($edgeVoices_TTS as $vEdgeItem) {
                              $eCode = $vEdgeItem['language_code'] ?? '';
                              $eLang = $vEdgeItem['language'] ?? $eCode;
                              if ($eCode !== '' && !isset($languages_EdgeTTS[$eCode])) {
                                $languages_EdgeTTS[$eCode] = $eLang . ' (' . $eCode . ')';
                              }
                            }
                            uksort($languages_EdgeTTS, function ($a, $b) use ($languages_EdgeTTS) {
                              if ($a === 'vi-VN') return -1;
                              if ($b === 'vi-VN') return 1;
                              return strcmp($languages_EdgeTTS[$a], $languages_EdgeTTS[$b]);
                            });
                            $currentEdgeLang = $Config['smart_config']['smart_answer']['text_to_speak']['tts_edge']['language_code'] ?? 'vi-VN';
                            $currentEdgeVoice = $Config['smart_config']['smart_answer']['text_to_speak']['tts_edge']['voice_name'] ?? 'vi-VN-HoaiMyNeural';
                            $edgeSsmlCfg = $Config['smart_config']['smart_answer']['text_to_speak']['tts_edge_ssml'] ?? [];
                            $edgeSsmlVoice = $edgeSsmlCfg['voice_name'] ?? 'vi-VN-HoaiMyNeural';
                            $edgeSsmlLang = $edgeSsmlCfg['language_code'] ?? 'vi-VN';
                            $edgeSsmlSpeedVal = $edgeSsmlCfg['speaking_speed'] ?? 1.0;
                            $edgeSsmlEnabledVal = isset($edgeSsmlCfg['ssml_enabled']) ? (bool)$edgeSsmlCfg['ssml_enabled'] : true;
                          ?>
                          <div id="select_tts_edge_html" class="col-12" style="display: <?php echo ($GET_tts_select === 'tts_edge') ? 'block' : 'none'; ?>;">
                            <h4 class="card-title" title="Chuyển giọng nói thành văn bản">
                              <center>
                                <font color=red>TTS Microsoft Edge Azure</font>
                              </center>
                            </h4>
                            <div class="form-floating mb-3">
                              <select name="tts_edge_language_code" id="tts_edge_language_code" class="form-select border-success">
                                <option value="ALL" <?php echo ($currentEdgeLang === 'ALL') ? 'selected' : ''; ?>>Tất cả ngôn ngữ (<?php echo count($edgeVoices_TTS); ?> giọng đọc)</option>
                                <?php foreach ($languages_EdgeTTS as $code_ETTS => $name_ETTS): ?>
                                  <option value="<?php echo htmlspecialchars($code_ETTS); ?>" <?php echo ($code_ETTS === $currentEdgeLang) ? 'selected' : ''; ?>><?php echo htmlspecialchars($name_ETTS); ?></option>
                                <?php endforeach; ?>
                              </select>
                              <label for="tts_edge_language_code" class="form-label">Ngôn Ngữ (<?php echo count($languages_EdgeTTS); ?> khu vực):</label>
                            </div>
                            <div class="input-group mb-3">
                              <div class="form-floating">
                                <select name="tts_edge_voice_name" id="tts_edge_voice_name" class="form-select border-success" aria-label="Giọng đọc Edge TTS">
                                  <option value="<?php echo htmlspecialchars($currentEdgeVoice); ?>" selected><?php echo htmlspecialchars($currentEdgeVoice); ?></option>
                                </select>
                                <label for="tts_edge_voice_name">Giọng đọc Neural:</label>
                              </div>
                              <button type="button" class="btn btn-primary" onclick="load_list_EdgeVoices_tts('tts_edge', true)" title="Tải lại danh sách giọng đọc theo ngôn ngữ"><i class="bi bi-list-ul"></i></button>
                              <button type="button" class="btn btn-info" onclick="voice_name_edge_get()" title="Cập nhật danh sách giọng đọc mới nhất từ Microsoft Edge"><i class="bi bi-cloud-download"></i> <i class="bi bi-arrow-repeat"></i></button>
                            </div>
                            <div class="form-floating mb-3">
                              <input type="number" min="0.1" step="0.1" max="1.9" class="form-control border-success" name="tts_edge_speaking_speed" id="tts_edge_speaking_speed" value="<?php echo $Config['smart_config']['smart_answer']['text_to_speak']['tts_edge']['speaking_speed']; ?>">
                              <label for="tts_edge_speaking_speed" class="form-label">Tốc độ đọc:</label>
                            </div>
                          </div>
                          <!-- ẩn hiện cấu hình select_tts_edge_ssml_html -->
                          <div id="select_tts_edge_ssml_html" class="col-12" style="display: <?php echo ($GET_tts_select === 'tts_edge_ssml') ? 'block' : 'none'; ?>;">
                            <h4 class="card-title" title="TTS Microsoft Edge SSML Direct">
                              <center>
                                <font color=red>TTS Microsoft Edge SSML</font>
                              </center>
                            </h4>
                            <div class="form-floating mb-3">
                              <select name="tts_edge_ssml_language_code" id="tts_edge_ssml_language_code" class="form-select border-success">
                                <option value="ALL" <?php echo ($edgeSsmlLang === 'ALL') ? 'selected' : ''; ?>>Tất cả ngôn ngữ (<?php echo count($edgeVoices_TTS); ?> giọng đọc)</option>
                                <?php foreach ($languages_EdgeTTS as $code_ETTS => $name_ETTS): ?>
                                  <option value="<?php echo htmlspecialchars($code_ETTS); ?>" <?php echo ($code_ETTS === $edgeSsmlLang) ? 'selected' : ''; ?>><?php echo htmlspecialchars($name_ETTS); ?></option>
                                <?php endforeach; ?>
                              </select>
                              <label for="tts_edge_ssml_language_code" class="form-label">Ngôn Ngữ (<?php echo count($languages_EdgeTTS); ?> khu vực):</label>
                            </div>
                            <div class="input-group mb-3">
                              <div class="form-floating">
                                <select name="tts_edge_ssml_voice_name" id="tts_edge_ssml_voice_name" class="form-select border-success" aria-label="Giọng đọc Edge SSML">
                                  <option value="<?php echo htmlspecialchars($edgeSsmlVoice); ?>" selected><?php echo htmlspecialchars($edgeSsmlVoice); ?></option>
                                </select>
                                <label for="tts_edge_ssml_voice_name">Giọng đọc Neural:</label>
                              </div>
                              <button type="button" class="btn btn-primary" onclick="load_list_EdgeVoices_tts('tts_edge_ssml', true)" title="Tải lại danh sách giọng đọc theo ngôn ngữ"><i class="bi bi-list-ul"></i></button>
                              <button type="button" class="btn btn-info" onclick="voice_name_edge_get()" title="Cập nhật danh sách giọng đọc mới nhất từ Microsoft Edge"><i class="bi bi-cloud-download"></i> <i class="bi bi-arrow-repeat"></i></button>
                            </div>
                            <div class="form-floating mb-3">
                              <input type="number" min="0.25" step="0.05" max="2.0" class="form-control border-success" name="tts_edge_ssml_speaking_speed" id="tts_edge_ssml_speaking_speed" value="<?php echo htmlspecialchars((string)$edgeSsmlSpeedVal); ?>">
                              <label for="tts_edge_ssml_speaking_speed" class="form-label">Tốc độ đọc (0.25 - 2.0):</label>
                            </div>
                            <div class="form-check form-switch mb-2">
                              <input class="form-check-input border-success" type="checkbox" name="tts_edge_ssml_enabled" id="tts_edge_ssml_enabled" <?php echo $edgeSsmlEnabledVal ? 'checked' : ''; ?>>
                              <label class="form-check-label" for="tts_edge_ssml_enabled">
                                Tự động phân tích thẻ SSML trong văn bản (<code>&lt;speak&gt;</code>, <code>&lt;prosody&gt;</code>, <code>&lt;voice&gt;</code>, <code>&lt;break&gt;</code>)
                                <i class="bi bi-question-circle-fill" onclick="show_message('Khi bật: Nếu văn bản truyền vào có thẻ SSML như:<br/><code>&amp;lt;speak&amp;gt;&amp;lt;prosody pitch=&amp;#39;+5Hz&amp;#39;&amp;gt;Xin chào&amp;lt;/prosody&amp;gt; &amp;lt;break time=&amp;#39;500ms&amp;#39;/&amp;gt; &amp;lt;voice name=&amp;#39;vi-VN-NamMinhNeural&amp;#39;&amp;gt;Tôi là Nam Minh&amp;lt;/voice&amp;gt;&amp;lt;/speak&amp;gt;</code><br/>Hệ thống sẽ tự động tách đoạn theo từng giọng/cao độ/tốc độ và chèn khoảng nghỉ MP3 chuẩn xác mà không bị Microsoft chặn lỗi 1007 SSML invalid.')"></i>
                              </label>
                            </div>
                          </div>
                          <?php
                            $ggTransCfg = $Config['smart_config']['smart_answer']['text_to_speak']['tts_ggtranslate'] ?? [];
                            $ggTransLang = trim((string)($ggTransCfg['language_code'] ?? 'vi-VN'));
                            $ggTransShortMap = ['vi'=>'vi-VN','en'=>'en-US','zh'=>'zh-CN','ja'=>'ja-JP','ko'=>'ko-KR','fr'=>'fr-FR','de'=>'de-DE','es'=>'es-ES','th'=>'th-TH','ru'=>'ru-RU','id'=>'id-ID','it'=>'it-IT','pt'=>'pt-BR','ms'=>'ms-MY'];
                            if (isset($ggTransShortMap[strtolower($ggTransLang)])) $ggTransLang = $ggTransShortMap[strtolower($ggTransLang)];
                            if ($ggTransLang === '') $ggTransLang = 'vi-VN';
                            $ggTransSlow = !empty($ggTransCfg['slow']);
                            $ggTransLanguages = [
                              'vi-VN' => 'Tiếng Việt (vi-VN)',
                              'en-US' => 'Tiếng Anh - Mỹ (en-US)',
                              'en-GB' => 'Tiếng Anh - Anh (en-GB)',
                              'zh-CN' => 'Tiếng Trung - Giản thể (zh-CN)',
                              'zh-TW' => 'Tiếng Trung - Phồn thể (zh-TW)',
                              'ja-JP' => 'Tiếng Nhật (ja-JP)',
                              'ko-KR' => 'Tiếng Hàn (ko-KR)',
                              'fr-FR' => 'Tiếng Pháp (fr-FR)',
                              'de-DE' => 'Tiếng Đức (de-DE)',
                              'es-ES' => 'Tiếng Tây Ban Nha (es-ES)',
                              'th-TH' => 'Tiếng Thái (th-TH)',
                              'ru-RU' => 'Tiếng Nga (ru-RU)',
                              'id-ID' => 'Tiếng Indonesia (id-ID)',
                              'it-IT' => 'Tiếng Ý (it-IT)',
                              'pt-BR' => 'Tiếng Bồ Đào Nha (pt-BR)',
                              'ms-MY' => 'Tiếng Mã Lai (ms-MY)',
                            ];
                          ?>
                          <!-- ẩn hiện cấu hình select_tts_ggtranslate_html -->
                          <div id="select_tts_ggtranslate_html" class="col-12" style="display: <?php echo ($GET_tts_select === 'tts_ggtranslate') ? 'block' : 'none'; ?>;">
                            <h4 class="card-title" title="Google Translate TTS (Tiêu chuẩn)">
                              <center>
                                <font color=red>Google Translate TTS (Tiêu chuẩn)</font>
                              </center>
                            </h4>
                            <div class="form-floating mb-3">
                              <select name="tts_ggtranslate_language_code" id="tts_ggtranslate_language_code" class="form-select border-success">
                                <?php foreach ($ggTransLanguages as $gCode => $gLabel): ?>
                                  <option value="<?php echo htmlspecialchars($gCode, ENT_QUOTES, 'UTF-8'); ?>" <?php echo ($gCode === $ggTransLang) ? 'selected' : ''; ?>><?php echo htmlspecialchars($gLabel, ENT_QUOTES, 'UTF-8'); ?></option>
                                <?php endforeach; ?>
                              </select>
                              <label for="tts_ggtranslate_language_code" class="form-label">Ngôn ngữ Google TTS:</label>
                            </div>
                            <div class="form-check form-switch mb-2">
                              <input class="form-check-input border-success" type="checkbox" name="tts_ggtranslate_slow" id="tts_ggtranslate_slow" <?php echo $ggTransSlow ? 'checked' : ''; ?>>
                              <label class="form-check-label" for="tts_ggtranslate_slow">Đọc chậm hơn (chế độ đọc rõ từng từ)</label>
                            </div>
                            <div class="small text-muted">
                              Sử dụng thư viện pip <code>gTTS</code> (ổn định, không cần API Key); tự động tách đoạn văn bản dài theo câu và từ (≤ 180 ký tự/đoạn) và hỗ trợ Cache TTS.
                            </div>
                          </div>
                          <!-- ẩn hiện cấu hình select_tts_ggcloud_key style="display: none;" -->
                          <div id="select_tts_ggcloud_key" class="col-12" style="display: none;">
                            <h4 class="card-title" title="Chuyển giọng nói thành văn bản">
                              <center>
                                <font color=red>TTS Google Cloud KEY</font>
                              </center>
                            </h4>
                            - Lấy Key Miễn Phí: <i class="bi bi-question-circle-fill" onclick="show_message('Truy Cập: <a href=\'https://www.gstatic.com/cloud-site-ux/text_to_speech/text_to_speech.min.html\' target=\'_blank\'>https://www.gstatic.com/cloud-site-ux/text_to_speech/text_to_speech.min.html</a> <br/>- <b>Nhấn F12</b>, Chuyển Qua Tab: <b>Mạng</b> Lựa Chọn Ngôn Ngữ Tiếng Việt nhập bất kỳ văn bản vào ô rồi nhấn nút: <b>SPEAK IT</b> sau đó <b>Xác Minh Capcha.</b><br/> Nhìn vào Tab vừa nhấn F12 tìm tới giá trị bắt đầu bằng <b>proxy?url=</b> trong toàn bộ giá trị đó tìm tới chỗ: <b>&token=</b> Sau dấu = đó chính mã token hãy sao chép và dán vào ô bên dưới<br/><b>- Lưu Ý: Key Miễn Phí này sẽ có thời gian sử dụng, nếu key hết hạn bạn cần lấy key mới thủ công</b>')"></i>
                            <div class="form-floating mb-3">
                              <input type="text" class="form-control border-success" name="tts_ggcloud_key_token" id="tts_ggcloud_key_token" value="<?php echo $Config['smart_config']['smart_answer']['text_to_speak']['tts_ggcloud_key']['token_key']; ?>">
                              <label for="tts_ggcloud_key_token" class="form-label">Token Key:</label>
                            </div>
							<div class="form-floating mb-3">
							  <select name="tts_ggcloud_key_language_code" id="tts_ggcloud_key_language_code" class="form-select border-success">
								<?php foreach ($languages_gTTS as $code_GTTS => $name_gTTS): ?>
								  <option value="<?php echo htmlspecialchars($code_GTTS); ?>"
									<?php echo ($code_GTTS === ($Config['smart_config']['smart_answer']['text_to_speak']['tts_ggcloud_key']['language_code'] ?? 'vi-VN')) ? 'selected' : ''; ?>>
									<?php echo htmlspecialchars($name_gTTS); ?>
								  </option>
								<?php endforeach; ?>
							  </select>
							  <label for="tts_ggcloud_key_language_code">Ngôn ngữ:</label>
							</div>
                            <div class="input-group mb-3">
                              <div class="form-floating">
                                <select name="tts_ggcloud_key_voice_name" id="tts_ggcloud_key_voice_name" class="form-select border-success" aria-label="Default select example">
                                  <option value="<?php echo $Config['smart_config']['smart_answer']['text_to_speak']['tts_ggcloud_key']['voice_name']; ?>" selected><?php echo $Config['smart_config']['smart_answer']['text_to_speak']['tts_ggcloud_key']['voice_name']; ?></option>
                                </select>
                                <label for="tts_ggcloud_key_voice_name">Giọng đọc:</label>
                              </div>
                              <button type="button" name="load_list_gcloudkey_tts" id="load_list_gcloudkey_tts" class="btn btn-primary" onclick="load_list_GoogleVoices_tts('tts_ggcloud_key', 'ok')" title="Tải danh sách giọng đọc TTS GCloud"><i class="bi bi-list-ul"></i></button>
                              <button type="button" name="tts_sample_gcloud_key_play" id="tts_sample_gcloud_key_play" class="btn btn-success" onclick="play_tts_sample_gcloud('tts_ggcloud_key_voice_name')"><i class="bi bi-play-circle"></i></button><button type="button" class="btn btn-outline-danger" onclick="stopAudio()" title="D&#7915;ng nghe th&#7917;" aria-label="D&#7915;ng nghe th&#7917;"><i class="bi bi-stop-circle"></i></button>
                              <button type="button" title="Cập nhật danh sách giọng đọc từ Google" name="get_voice_name_gcloud_key" id="get_voice_name_gcloud_key" class="btn btn-info" onclick="voice_name_gcloud_get()"><i class="bi bi-cloud-download"></i> <i class="bi bi-arrow-repeat"></i></button>
                            </div>
                            <div class="form-floating mb-3">
                              <input type="number" min="0.25" step="0.25" max="4.0" class="form-control border-success" name="tts_ggcloud_key_speaking_speed" id="tts_ggcloud_key_speaking_speed" value="<?php echo $Config['smart_config']['smart_answer']['text_to_speak']['tts_ggcloud_key']['speaking_speed']; ?>">
                              <label for="tts_ggcloud_key_speaking_speed" class="form-label">Tốc độ đọc:</label>
                            </div>
                          </div>
                          <!-- ẩn hiện cấu hình select_tts_ggcloud_key style="display: none;" -->
                        </div>

                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            </div>

            <?php
              $homekitConfig = isset($Config['homekit']) && is_array($Config['homekit']) ? $Config['homekit'] : [];
              $homekitQrPath = (function_exists('vbotBaseDir') ? vbotBaseDir() : '/home/pi') . '/VBot_Node/HomeKit/HomeKit_Pairing_QR.svg';
              $homekitQrSvg = @file_get_contents($homekitQrPath);
              $homekitQrSvgClean = is_string($homekitQrSvg) ? preg_replace('/^\s*(?:<!--[\s\S]*?-->\s*)*/', '', $homekitQrSvg) : '';
              $homekitQrDataUri = (is_string($homekitQrSvgClean) && strpos($homekitQrSvgClean, '<svg') === 0)
                ? 'data:image/svg+xml;base64,' . base64_encode($homekitQrSvgClean) : '';
              $homekitPairingDigits = preg_replace('/[^0-9]/', '', (string)($homekitConfig['pincode'] ?? '031-45-154'));
            ?>
            <div class="card accordion" id="accordion_button_setting_homekit">
              <div class="card-body">
                <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_setting_homekit" aria-expanded="false" aria-controls="collapse_button_setting_homekit">
                  <i class="bi bi-apple"></i>&nbsp; Liên Kết, Thêm Loa VBot Vào HomeKit: <?php echo !empty($homekitConfig['active']) ? '<font color=green>&nbsp;Đang Bật</font>' : '<font color=red>&nbsp;Đang Tắt</font>'; ?>
                </h5>
                <div id="collapse_button_setting_homekit" class="accordion-collapse collapse" data-bs-parent="#accordion_button_setting_homekit">
                  <div class="alert alert-success" role="alert">
				  <div class="alert alert-warning mt-3 mb-0"><i class="bi bi-info-circle"></i> 
				  <br/> - Lần đầu sử dụng, cần chạy file thiết lập cấu hình HomeKit vào hệ thống: <a class="alert-link" href="FAQ.php#accordion_button_homekit_install" target="_blank" rel="noopener noreferrer">Nhấn để xem hướng dẫn install.sh</a><br/>
				  - HomeKit chỉ chạy sau khi API VBot sẵn sàng. Sau khi thay đổi, hãy lưu và khởi động lại VBot.</div>

                    <div class="row mb-3">
                      <label class="col-sm-3 col-form-label">Kích hoạt:</label>
                      <div class="col-sm-9"><div class="form-switch">
                        <input class="form-check-input border-success" type="checkbox" name="homekit_active" id="homekit_active" <?php echo !empty($homekitConfig['active']) ? 'checked' : ''; ?>>
                      </div></div>
                    </div>
                    <?php
                    echo select_field('homekit_accessory_type', 'Kiểu Phụ Kiện Chính', [
                      'hybrid' => 'Kết hợp Loa + Remote (Khuyên dùng)',
                      'speaker' => 'Loa thông minh (SmartSpeaker)',
                      'television' => 'Remote điều khiển media (Television)',
                      'switches' => 'Chỉ dùng Nút và Công tắc'
                    ], $homekitConfig['accessory_type'] ?? 'hybrid', ['speaker','television', 'switches']);
                    echo input_field('homekit_manufacturer', 'Nhà Sản Xuất', $homekitConfig['manufacturer'] ?? 'VBot', 'required', 'text', '', '', '', '', 'border-success');
                    echo input_field('homekit_model', 'Model', $homekitConfig['model'] ?? 'VBot Smart Speaker', 'required', 'text', '', '', '', '', 'border-success');
                    echo input_field('homekit_serial_number', 'Serial Number Dự Phòng', $homekitConfig['serial_number'] ?? 'VBot-Assistant', 'required', 'text', '', '', '', 'HomeKit Chỉ dùng giá trị này khi thiết bị không đọc được OTP định danh riêng cho mỗi thiết bị, Mỗi Serial Number sẽ định danh riêng cho thiết bị, nếu có nhiều thiết bị VBot cần thay đổi Serial Number khác nhau để tránh bị trùng', 'border-success');
                    echo input_field(
                      'homekit_pincode', 'Mã Ghép Đôi, Pairing', $homekitConfig['pincode'] ?? '000-00-000',
                      'required', 'text', '', '', '',
                      '- 8 ký tự số, có thể thay đổi cách nhập tùy ý như: 000-00-00, 00000000 hoặc 0000-0000 Hệ thống tự động chuẩn hóa khi lưu<br/><br/>- Tuy nhiên không phải mọi dãy số đều hợp lệ. Theo công cụ chính thức của Apple, không được dùng mã toàn một số lặp lại <b>(Nên Dùng Số Ngẫu Nhiên)</b>',
                      'border-success', '<i class="bi bi-qr-code"></i> Xem Mã QR',
                      "bootstrap.Modal.getOrCreateInstance(document.getElementById('homekitPairingQrModal')).show()",
                      'btn btn-primary border-success'
                    );
                    echo input_field('homekit_username', 'HomeKit Username', $homekitConfig['username'] ?? 'auto', 'required readonly', 'text', '', '', '', 'Nên giữ auto, nếu thay đổi có thể phải ghép đôi lại.', 'border-danger');
                    echo input_field('homekit_port', 'Cổng Kết Nối', $homekitConfig['port'] ?? 51826, 'required readonly', 'number', '1', '1', '65535', '', 'border-danger');
                    echo input_field('homekit_request_timeout_ms', 'API Timeout (ms)', $homekitConfig['request_timeout_ms'] ?? 4000, 'required', 'number', '100', '500', '60000', '', 'border-success');
                    echo input_field('homekit_sse_reconnect_ms', 'SSE Reconnect (ms)', $homekitConfig['sse_reconnect_ms'] ?? 3000, 'required', 'number', '100', '500', '60000', '', 'border-success');
                    ?>
                    <div class="row mb-3">
                      <label class="col-sm-3 col-form-label">Đặt Lại Dữ Liệu Ghép Đôi HomeKit:</label>
                      <div class="col-sm-9">
                        <button type="button" class="btn btn-danger rounded-pill" onclick="command_php('reset_homekit_pairing')">
                          <i class="bi bi-arrow-counterclockwise"></i> Reset, Đặt Lại Dữ Liệu
                        </button>
                        <div class="form-text text-danger">
                          Dùng khi ứng dụng Nhà báo lỗi: phụ kiện đã ở trong một Nhà khác. Dữ liệu pairing hiện tại sẽ được sao lưu và loa phải được thêm lại bằng mã QR.
                        </div>
                      </div>
                    </div>
                    <?php
                    $homekitRemoteDefaults = [
                      'arrow_up' => ['Phím Lên <i class="bi bi-chevron-up text-danger"></i>', 'volume_up'], 'arrow_down' => ['Phím Xuống <i class="bi bi-chevron-down text-danger"></i>', 'volume_down'],
                      'arrow_left' => ['Phím Trái <i class="bi bi-chevron-left text-danger"></i>', 'media_previous'], 'arrow_right' => ['Phím Phải <i class="bi bi-chevron-right text-danger"></i>', 'media_next'],
                      'select' => ['Phím Giữa Chọn/OK <i class="bi bi-circle text-danger"></i>', 'wakeup'], 'back' => ['Phím <font class="text-danger">Quay Lại</font>', 'cancel_wakeup'],
                      'exit' => ['Phím Thoát', 'media_stop'], 'play_pause' => ['Phím Phát/Tạm Dừng <i class="bi bi-play-fill text-danger"></i><i class="bi bi-pause-fill text-danger"></i>', 'media_play_pause'],
                      'information' => ['Phím Thông Tin <i class="bi bi-info text-danger"></i>', 'speak_volume'], 'rewind' => ['Phím Tua Lùi', 'media_previous'],
                      'fast_forward' => ['Phím Tua Tới', 'media_next'], 'next_track' => ['Phím Bài Tiếp', 'media_next'],
                      'previous_track' => ['Phím Bài Trước', 'media_previous'],
                      'volume_up' => ['Phím Volume + <font class="text-danger">(Nút nhấn vật lý)</font>', 'volume_up'],
                      'volume_down' => ['Phím Volume - <font class="text-danger">(Nút nhấn vật lý)</font>', 'volume_down'],
                      'mute' => ['Phím Mute <i class="bi bi-volume-mute text-danger"></i>', 'mute'],
                      'power' => ['Phím Nguồn <i class="bi bi-power text-danger"></i>', 'media_stop']
                    ];
                    echo '<div class="alert alert-danger">
							- Gán Chức Năng VBot vào Phím trên APP hệ thống của IOS là: <b>ĐK Từ Xa (Remote)</b><br/>
							- Mỗi phím có thể thực hiện hành động khác nhau theo 6 trạng thái của VBot.<br/>
							- Chọn (Không thực hiện) để vô hiệu hóa phím ở trạng thái tương ứng.</div>';
                    echo '<div class="table-responsive w-100">'
                      .'<table class="table table-bordered border-primary align-middle mb-0 vbot-homekit-remote-table">'
                      .'<thead class="table-primary"><tr>'
                      .'<th scope="col" style="text-align: center; vertical-align: middle;">Tên phím</th>'
                      .'<th scope="col" style="text-align: center; vertical-align: middle;">Hành động tương ứng</th>'
                      .'</tr></thead><tbody>';
                    foreach ($homekitRemoteDefaults as $homekitRemoteKey => $homekitRemoteDefinition) {
                      // PREVIOUS/NEXT_TRACK la ma thay the ma iOS co the gui cho
                      // chinh Phim Trai/Phai; khong hien them dong cau hinh trung.
                      if (in_array($homekitRemoteKey, ['previous_track', 'rewind', 'next_track', 'fast_forward'], true)) continue;
                      $homekitRemoteValue = $homekitConfig['remote_buttons'][$homekitRemoteKey] ?? $homekitRemoteDefinition[1];
                      if (!is_array($homekitRemoteValue)) {
                        $homekitRemoteValue = ['action' => (string)$homekitRemoteValue, 'actions_by_state' => []];
                      }
                      $homekitRemoteBaseAction = vbotActionRegistryNormalize($Config, $homekitRemoteValue['action'] ?? $homekitRemoteDefinition[1]);
                      $homekitRemoteStateDefaults = array_fill_keys(array_keys(vbotActionRegistryStates()), $homekitRemoteBaseAction);
                      echo '<tr>'
                        .'<th scope="row" class="fw-semibold" style="text-align: center; vertical-align: middle;">'.$homekitRemoteDefinition[0].'</th>'
                        .'<td>'
                        .vbotRenderStateActionFields($Config, $homekitRemoteValue, 'homekit_remote_' . $homekitRemoteKey, $homekitRemoteStateDefaults)
                        .'</td></tr>';
                    }
                    echo '</tbody></table></div>';
                    ?>
                  </div>
                </div>
              </div>
            </div>

            <div class="modal fade" id="homekitPairingQrModal" tabindex="-1" aria-labelledby="homekitPairingQrModalLabel" aria-hidden="true">
              <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                  <div class="modal-header">
                    <h5 class="modal-title" id="homekitPairingQrModalLabel">Mã QR Ghép Đôi VBot HomeKit</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                  </div>
                  <div class="modal-body text-center">
                    <?php if ($homekitQrDataUri !== ''): ?>
                      <img src="<?php echo htmlspecialchars($homekitQrDataUri, ENT_QUOTES); ?>" class="img-fluid bg-white rounded p-2" style="max-width:360px" alt="Mã QR ghép đôi VBot HomeKit">
						<div class="alert alert-danger" role="alert">
Nếu lỗi trong quá trình ghép đôi bằng mã QR, bạn cần kết nối bằng mã thủ công bên dưới đây
</div>
                      <div class="mt-3">Mã nhập thủ công: <strong class="fs-4 font-monospace"><?php echo htmlspecialchars(substr($homekitPairingDigits, 0, 4) . '-' . substr($homekitPairingDigits, 4, 4), ENT_QUOTES); ?></strong></div>
                      <div class="text-muted mt-2">Mở ứng dụng <b>Nhà</b> trên iPhone, chọn <b>Thêm phụ kiện</b> rồi quét mã này.</div>
                    <?php else: ?>
                      <div class="alert alert-warning mb-0"> - Chưa có mã QR. Hãy chạy file cài đặt, bật HomeKit và khởi động VBot để bridge tạo mã QR lần đầu<br/>
					  <a class="alert-link" href="FAQ.php#accordion_button_homekit_install" target="_blank" rel="noopener noreferrer">- Nhấn để xem hướng dẫn install.sh</a></div>
                    <?php endif; ?>
                  </div>
                  <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                  </div>
                </div>
              </div>
            </div>

            <div class="card accordion" id="accordion_button_setting_homeassistant">
              <div class="card-body">
                <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_setting_homeassistant" aria-expanded="false" aria-controls="collapse_button_setting_homeassistant">
                  Cấu Hình Kết Nối Tới Home Assistant (HASS): <?php echo $Config['home_assistant']['active'] ? '<font color=green>&nbsp;Đang Bật</font>' : '<font color=red>&nbsp;Đang Tắt</font>'; ?>
                </h5>
                <div id="collapse_button_setting_homeassistant" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_setting_homeassistant">
                 <div class="alert alert-success" role="alert">  <div class="row mb-3">
                    <label class="col-sm-3 col-form-label">Kích hoạt <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc Tắt để sử dụng điều khiển nhà thông minh Home Assistant')"></i> :</label>
                    <div class="col-sm-9">
                      <div class="form-switch">
                        <input class="form-check-input border-success" type="checkbox" name="hass_active" id="hass_active" <?php echo $Config['home_assistant']['active'] ? 'checked' : ''; ?>>
                      </div>
                    </div>
                  </div>
                  <div class="row mb-3">
                    <label class="col-sm-3 col-form-label" for="hass_processing_source">Nguồn xử lý dữ liệu Home Assistant</label>
                    <div class="col-sm-9">
                      <?php $useAssist = ($Config['home_assistant']['processing_source'] ?? 'vbot') === 'assist'; ?>
                      <select class="form-select border-success" id="hass_processing_source" name="hass_processing_source" aria-describedby="hass_source_help">
                        <option value="vbot" <?= !$useAssist ? 'selected' : '' ?>>Hệ thống VBot Xử Lý</option>
                        <option value="assist" <?= $useAssist ? 'selected' : '' ?>>Assist Home Assistant xử lý</option>
                      </select>
                      <div class="form-text" id="hass_source_help">VBot xử lý theo bộ lọc bên dưới. Với Assist, hãy quản lý thiết bị được phép điều khiển trong Home Assistant vì bộ lọc của VBot sẽ được bỏ qua. Lưu và khởi động lại VBot để áp dụng.</div>
                    </div>
                  </div>
                  <div id="assist_settings" <?= $useAssist ? '' : 'hidden' ?>>
                    <?php foreach (['assist_agent_id'=>['Assist Agent','conversation.home_assistant','Để trống để dùng Agent mặc định.'],
                        'assist_language'=>['Ngôn ngữ Assist','vi','Để trống để dùng ngôn ngữ lệnh của VBot.'],
                        'assist_device_id'=>['ID thiết bị trong Home Assistant','device_id','Tùy chọn. Dùng ID thiết bị đã gán vào phòng của loa trong Home Assistant.']] as $field=>$info): ?>
                    <div class="row mb-3">
                      <label class="col-sm-3 col-form-label" for="<?= $field ?>"><?= $info[0] ?></label>
                      <div class="col-sm-9"><input class="form-control" maxlength="128" name="<?= $field ?>" id="<?= $field ?>" placeholder="<?= $info[1] ?>" value="<?= htmlspecialchars($Config['home_assistant'][$field] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                      <?php if ($field === 'assist_agent_id'): ?>
                      <button type="button" class="btn btn-sm btn-outline-primary mt-2" id="assist_agents">Lấy danh sách tác nhân Assist</button>
                      <select class="form-select mt-2" aria-label="Chọn tác nhân Assist" id="assist_choices" hidden></select>
                      <div class="form-text" id="assist_agents_status" role="status"></div>
                      <?php endif; ?>
                      <div class="form-text"><?= $info[2] ?></div></div>
                    </div>
                    <?php endforeach; ?>
                    <div class="row mb-3"><div class="col-sm-9 offset-sm-3">
                      <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="assist_conversation" id="assist_conversation" <?= ($Config['home_assistant']['assist_conversation'] ?? true) ? 'checked' : '' ?>>
                      <label for="assist_conversation" class="form-check-label">Giữ ngữ cảnh các lệnh Assist trong 60 giây</label></div>
                      <div id="assist_status" class="form-text" role="status"></div>
                      <div class="input-group mt-2"><input class="form-control" id="assist_text" maxlength="500" aria-label="Câu lệnh Assist" placeholder="Đèn phòng khách đang bật chưa?">
                      <button type="button" class="btn btn-outline-primary" id="assist_test">Thử Assist</button></div>
                      <div class="form-text">Dùng cấu hình đang chạy trên VBot. Lệnh thử có thể điều khiển thiết bị thật.</div>
                      <div id="assist_reply" class="mt-2" role="status"></div>
                    </div></div>
                  </div>
                  <div class="row mb-3">
                    <label class="col-sm-3 col-form-label">T&#7921; &#272;&#7897;ng L&#224;m M&#7899;i V&#224; &#272;&#7891;ng B&#7897; D&#7919; Li&#7879;u Khi Kh&#7903;i Ch&#7841;y Ch&#432;&#417;ng Tr&#236;nh</label>
                    <div class="col-sm-9">
                      <div class="form-check form-switch mb-2">
                        <input class="form-check-input border-success" type="checkbox" name="hass_auto_refresh_on_startup" id="hass_auto_refresh_on_startup" <?php echo !empty($Config['home_assistant']['auto_refresh_on_startup']) ? 'checked' : ''; ?>>
                      </div>
                      <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-success btn-sm" id="hass-refresh-states"><i class="bi bi-arrow-repeat"></i> L&#224;m m&#7899;i v&#224; &#273;&#7891;ng b&#7897; Home_Assistant.json</button>
                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="readJSON_file_path(<?php echo htmlspecialchars(json_encode($VBot_Offline.'resource/hass/Home_Assistant.json', JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8'); ?>)"><i class="bi bi-eye"></i> Xem D&#7919; Li&#7879;u Json</button>
                      </div>
                      <div id="hass-refresh-states-status" class="small mt-2" role="status"></div>
                    </div>
                  </div>
                  <div class="row mb-3">
                    <label class="col-sm-3 col-form-label">Đồng Bộ Thời Gian Thực (HomeAssistant Socket) <i class="bi bi-question-circle-fill" onclick="show_message('<b>Đồng Bộ Thời Gian Thực (Home Assistant WS):</b><br/>- Khi <b>BẬT</b>: VBot giữ 1 kết nối WebSocket nền tới Home Assistant để nhận trạng thái thiết bị (<i>state_changed</i>), danh sách phòng/Area, alias theo thời gian thực và ưu tiên gửi lệnh điều khiển (<i>call_service</i>) trực tiếp qua socket đang mở (0 lượt HTTP GET, phản hồi gần như tức thì).<br/>- Khi socket bị mất kết nối hoặc lỗi: VBot tự động chuyển dự phòng sang HTTP để điều khiển không bị gián đoạn và tự kết nối lại nền.<br/>- Khi <b>TẮT</b>: VBot không giữ socket nền, quay về dùng HTTP truyền thống (cache 4 giây) và tự mở WS riêng lấy Area mỗi 5 phút.<br/><br/><b>Chế độ URL kết nối Home Assistant WS:</b><br/>- <b>Tự Động</b>: Ưu tiên <i>URL nội bộ</i>, nếu lỗi chuyển sang <i>URL bên ngoài</i>, nếu tiếp tục lỗi sẽ lặp lại.<br/>- <b>Chỉ Kết Nối URL Nội Bộ Local</b>: Chỉ dùng <i>internal_url</i>.<br/>- <b>Chỉ Kết Nối URL Bên Ngoài</b>: Chỉ dùng <i>external_url</i>.<br/><br/><i>Lưu ý: Cần khởi động lại VBot sau khi lưu cấu hình để áp dụng.</i>')"></i> :</label>
                    <div class="col-sm-9">
                      <div class="form-check form-switch mb-2">
                        <input class="form-check-input border-success" type="checkbox" name="hass_realtime_state_ws" id="hass_realtime_state_ws" <?php echo ($Config['home_assistant']['realtime_state_ws'] ?? true) !== false ? 'checked' : ''; ?>>
                      </div>
                      <?php $hassWsMode = (string)($Config['home_assistant']['realtime_state_ws_url_mode'] ?? 'auto'); ?>
                      <label class="form-label small fw-bold mb-1" for="hass_realtime_state_ws_url_mode">Cơ Chế URL kết nối</label>
                      <select class="form-select border-success" name="hass_realtime_state_ws_url_mode" id="hass_realtime_state_ws_url_mode">
                        <option value="auto" <?php echo $hassWsMode === 'auto' ? 'selected' : ''; ?>>Tự Động</option>
                        <option value="internal" <?php echo $hassWsMode === 'internal' ? 'selected' : ''; ?>>Chỉ Dùng Kết Nối URL Nội Bộ Local</option>
                        <option value="external" <?php echo $hassWsMode === 'external' ? 'selected' : ''; ?>>Chỉ Dùng Kết Nối URL Bên Ngoài</option>
                      </select>
                      <a class="btn btn-outline-success btn-sm mt-2" href="HASS_WS_Monitor.php"><i class="bi bi-activity"></i> Mở trang theo dõi HomeAssistant Socket & độ trễ</a>
                    </div>
                  </div>
                  <?php
                  vbotSpeakerLocationSwitch($Config);
                  echo input_field('hass_long_token', 'Mã Token (Long Token)', $Config['home_assistant']['long_token'], '', 'text', '', '', '', '', 'border-success', '', '', '', '', '');
                  echo input_field('hass_internal_url', 'URL nội bộ ', htmlspecialchars((string)($Config['home_assistant']['internal_url'] ?? '')), '', 'text', '', '', '', '<font color="red" size="6" title="Bắt Buộc Nhập">*</font>', 'border-success', 'Kiểm Tra', "CheckConnectionHomeAssistant('hass_internal_url')", 'btn btn-success border-success', 'onclick', '_blank');
                  echo input_field('hass_external_url', 'URL bên ngoài ', htmlspecialchars((string)($Config['home_assistant']['external_url'] ?? '')), '', 'text', '', '', '', '<font color="red" size="6" title="Bắt Buộc Nhập">*</font>', 'border-success', 'Kiểm Tra', "CheckConnectionHomeAssistant('hass_external_url')", 'btn btn-success border-success', 'onclick', '_blank');
                  echo input_field('hass_minimum_threshold', 'Ngưỡng kết quả tối thiểu', $Config['home_assistant']['minimum_threshold'] ?? 0.7, 'required', 'number', '0.01', '0.5', '0.9', 'Ngưỡng kết quả cho phép từ <b>0.1 -> 0.9</b> ngưỡng càng cao thì yêu cầu độ chính xác từ khóa cao khi VBot tìm kiếm và lọc thiết bị', 'border-success', '', '', '', '', '');
                  echo input_field('hass_lowest_to_display_logs', 'Ngưỡng tối thiểu hiển thị ra logs', $Config['home_assistant']['lowest_to_display_logs'] ?? 0.39, 'required', 'number', '0.01', '0', '0.45', 'Ngưỡng kết quả tối thiểu để hiển thị các kết quả chưa đạt ngưỡng ra logs chỉ số từ <b>0 -> 0.45</b> là hợp lý, chỉ số hợp lý trong khoảng <b>0.35-0.39</b>, chỉ số này cần phải thấp hơn  chỉ số ngưỡng kết quả tối thiểu bên trên', 'border-danger', '', '', '', '', '');
                  echo input_field('hass_time_out', 'Thời gian chờ tối đa (giây)', $Config['home_assistant']['time_out'] ?? 15, 'required', 'number', '1', '5', '60', 'Thời gian chờ phản hồi tối đa khi kết nối với Hass, Home Assistant', 'border-success', '', '', '', '', '');
                  echo input_field('', 'Liên Kết Loa VBot Qua HACS Lên Home Assistant (Hass)', 'https://github.com/marion001/VBot_Offline_Custom_Component', 'disabled', 'text', '', '', '', '<font color="red" size="6" title="Bắt Buộc Nhập">*</font>', 'border-danger', 'Truy Cập', "https://github.com/marion001/VBot_Offline_Custom_Component", 'btn btn-success border-danger', 'link', '_blank');
                  ?>

				<div class="alert alert-primary" role="alert">
                  <div class="row mb-3">
                    <label class="col-sm-3 col-form-label">Lệnh tùy chỉnh (Customize Command) <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc Tắt để sử dụng câu lệnh tùy chỉnh (Custom Command) cho điều khiển nhà thông minh Home Assistant<br/>- Thiết lập câu lệnh trong: <b>Thiết Lập Nâng Cao -> Home Assistant Customize Command</b>')"></i> :</label>
                    <div class="col-sm-9">
                      <div class="form-switch">
                        <input class="form-check-input border-success" type="checkbox" name="hass_custom_commands_active" id="hass_custom_commands_active" <?php echo $Config['home_assistant']['custom_commands']['active'] ? 'checked' : ''; ?>>
                      </div>
                    </div>
                  </div>
				  <?php
				echo input_field('hass_custom_commands_threshold', 'Ngưỡng kết quả tối thiểu', $Config['home_assistant']['custom_commands']['minimum_threshold'] ?? 0.85, 'required', 'number', '0.01', '0.5', '0.9', 'Ngưỡng kết quả cho phép từ <b>0.1 -> 1</b> ngưỡng càng cao thì yêu cầu độ chính xác cao khi bot tìm kiếm và lọc thiết bị', 'border-success', '', '', '', '', '');
				  ?>
				  <a class="btn btn-primary mb-3" href="HASS_Customize.php">Đi tới Home Assistant Customize Command</a>
				</div>
				<div class="border rounded mb-3">
				<div class="alert alert-primary" role="alert">
                  <h6 class="fw-bold">Kiểm tra trạng thái trước và sau khi điều khiển</h6>
                  <div class="form-switch mb-2">
                    <input class="form-check-input border-success" type="checkbox" name="hass_check_state_before_control" id="hass_check_state_before_control" <?php echo ($Config['home_assistant']['check_state_before_control'] ?? true) !== false ? 'checked' : ''; ?>>
                    <label class="form-check-label">Kiểm tra trạng thái thiết bị trước khi thực hiện hành động</label>
                  </div>
                  <p class="small text-danger">Mặc định sẽ bật, mỗi lần đọc lại trạng thái chờ tối đa 3 giây. Nếu thiết bị đã ở trạng thái hoặc giá trị yêu cầu thì thông báo và bỏ qua lệnh. Nếu trạng thái không xác định hoặc không đọc được thì vẫn thực hiện đúng hành động đã yêu cầu. Tắt mục này để luôn gửi hành động hợp lệ, kể cả thiết bị đã bật/tắt hoặc đã đúng giá trị. Việc tìm đúng đích, hỏi lại khi có nhiều đích, giới hạn quyền và khả năng thiết bị vẫn được kiểm tra. Tùy chọn này độc lập với xác nhận sau khi gửi lệnh ở dưới.</p>
                  <div class="form-switch">
                    <input class="form-check-input border-success" type="checkbox" name="hass_verify_after_control" id="hass_verify_after_control" <?php echo ($Config['home_assistant']['verify_after_control'] ?? false) === true ? 'checked' : ''; ?>>
                    <label class="form-check-label">Đọc lại trạng thái Home Assistant sau khi gửi lệnh</label>
                  </div>
                  <p class="small mt-2 mb-0 text-danger">Mặc định sẽ tắt, Khi bật, kiểm tra tối đa 3 giây cho mỗi thiết bị, phản hồi có thể chậm hơn. Kiểm tra trạng thái bật/tắt, độ sáng, tốc độ quạt, độ mở rèm và chế độ/nhiệt độ đặt của điều hòa. Rèm đang di chuyển được báo riêng. Nếu chưa xác nhận được, VBot báo đã gửi lệnh và không tự gửi lại. Script, automation và hành động chưa hỗ trợ chỉ báo đã gửi. Lệnh tùy chỉnh qua dịch vụ riêng không áp dụng kiểm tra này.</p>
                </div>
                </div>
                 <div class="border rounded mb-3">
				   <div class="alert alert-primary" role="alert">
                   <h6 class="fw-bold">Nguồn tìm kiếm thiết bị</h6>
                 <p class="small text-primary">Cơ chế tìm kiếm thiết bị trên home assistant sẽ tìm theo friendly_name bạn cần đổi tên friendly_name tương ứng để VBot có thể tìm thấy thiết bị điều khiển</p>
                   <p class="small">Có thể chọn nhiều nguồn. Mặc định dùng friendly_name, alias là tên thay thế của thực thể trong Home Assistant. entity_id được khớp chính xác, không chọn tên gần giống nếu mã không tồn tại. Nếu bỏ cả ba nguồn tên, WebUI giữ friendly_name để vẫn có thể tìm thiết bị.</p>
                   <div class="form-switch"><input class="form-check-input border-success" type="checkbox" name="hass_search_name" id="hass_search_name" <?php echo ($Config['home_assistant']['search_sources']['friendly_name'] ?? true) ? 'checked' : ''; ?>><label class="form-check-label">&nbsp; Tên hiển thị (friendly_name)</label></div>
                   <div class="form-switch"><input class="form-check-input border-success" type="checkbox" name="hass_search_entity_id" id="hass_search_entity_id" <?php echo !empty($Config['home_assistant']['search_sources']['entity_id']) ? 'checked' : ''; ?>><label class="form-check-label">&nbsp; entity_id chính xác — ví dụ bật light.den_ban</label></div>
                   <div class="form-switch"><input class="form-check-input border-success" type="checkbox" name="hass_search_aliases" id="hass_search_aliases" <?php echo !empty($Config['home_assistant']['search_sources']['aliases']) ? 'checked' : ''; ?>><label class="form-check-label">&nbsp; Alias riêng của thực thể trong Home Assistant</label></div>
                   <div class="form-switch"><input class="form-check-input border-success" type="checkbox" name="hass_search_area" id="hass_search_area" <?php echo !empty($Config['home_assistant']['search_sources']['area']) ? 'checked' : ''; ?>><label class="form-check-label">&nbsp; Tìm theo phòng/khu vực (Area), bao gồm alias của Area</label></div>
                   <div class="form-switch"><input class="form-check-input border-success" type="checkbox" name="hass_area_allow_multiple" id="hass_area_allow_multiple" <?php echo !empty($Config['home_assistant']['area_control']['allow_multiple']) ? 'checked' : ''; ?>><label class="form-check-label">&nbsp; Cho phép điều khiển nhiều thiết bị trong một Area khi câu có “tất cả”</label></div>
                   <p class="small mb-0 mt-2 text-danger">Gán thiết bị hoặc thực thể vào Area trong Home Assistant. Ví dụ: “bật đèn bàn phòng ngủ”, “tắt tất cả đèn phòng khách”. Nếu có nhiều đích mà không nói “tất cả”, VBot sẽ từ chối. Tối đa 20 thiết bị mỗi lệnh. Thông tin Area được lưu cache 5 phút, khi không đọc được dữ liệu, VBot không điều khiển. Cần khởi động lại VBot sau khi lưu cấu hình.</p>
                   <div class="text-center"><button type="button" class="btn btn-primary btn-sm mt-2" id="hass-refresh-registry">Làm mới dữ liệu Area và alias</button></div>
                   <p id="hass-refresh-status" class="small mt-2" role="status"></p>

                   </div>
				   <div class="alert alert-primary" role="alert">
                   <details class="rounded mb-3" open><summary class="fw-bold">Loại thực thể được tìm kiếm và điều khiển</summary>
                   <?php
                     $hassUiKnown = ['switch','light','fan','media_player','climate','automation','cover','script','button','scene','input_boolean','humidifier'];
                     $hassUiDomains = $Config['home_assistant']['entity_types'] ?? array_fill_keys($hassUiKnown, true);
                     $hassUiOnOff = $Config['home_assistant']['on_off_entity_types'] ?? ['switch','light','fan','media_player'];
                   ?>
                   <div class="table-responsive"><table class="table table-sm"><thead><tr><th>Loại (domain)</th><th>Cho phép tìm kiếm</th><th>Tìm trong nhóm bật/tắt thông thường</th></tr></thead><tbody>
                   <?php foreach (array_unique(array_merge($hassUiKnown, array_keys($hassUiDomains))) as $domain): if (!preg_match('/^[a-z][a-z0-9_]*$/D', $domain)) continue; $escapedDomain=htmlspecialchars($domain, ENT_QUOTES, 'UTF-8'); ?>
                     <tr><td><code><?php echo $escapedDomain; ?></code></td>
                       <td><div class="form-switch"><input type="checkbox" class="form-check-input border-success" aria-label="Cho phép <?php echo $escapedDomain; ?>" name="hass_domain_enabled[<?php echo $escapedDomain; ?>]" <?php echo !empty($hassUiDomains[$domain]) ? 'checked' : ''; ?>></div></td>
                       <td><?php if (!in_array($domain, ['cover','script','button','scene'], true)): ?><div class="form-switch"><input type="checkbox" class="form-check-input border-success" aria-label="Bật/tắt <?php echo $escapedDomain; ?>" name="hass_domain_on_off[<?php echo $escapedDomain; ?>]" <?php echo in_array($domain, $hassUiOnOff, true) ? 'checked' : ''; ?>></div><?php else: ?><?php echo in_array($domain, ['button','scene'], true) ? 'Dùng lệnh tùy chỉnh: '.($domain === 'button' ? 'button.press' : 'scene.turn_on') : 'Dùng lệnh rèm/kịch bản riêng'; ?><?php endif; ?></td></tr>
                   <?php endforeach; ?></tbody></table></div>
                   <div class="row mb-3 align-items-start">
                     <label class="col-sm-3 col-form-label">Loại thực thể bổ sung<br><small class="text-muted">Mỗi dòng một loại</small></label>
                     <div class="col-sm-9">
                       <textarea class="form-control font-monospace border-success" name="hass_extra_domains" id="hass_extra_domains" rows="4" maxlength="2000" placeholder="Ví dụ: input_boolean"><?php echo htmlspecialchars(implode("\n", array_diff(array_keys($hassUiDomains), $hassUiKnown)), ENT_QUOTES, 'UTF-8'); ?></textarea>
                     </div>
                   </div>
                   <p class="small mt-2 text-danger">Nếu Tắt “Cho phép tìm kiếm” sẽ loại domain khỏi tìm kiếm trực tiếp, entity_id và Area. Nhóm bật/tắt mặc định gồm switch, light, fan, media_player; có thể thêm climate hoặc automation. Domain bổ sung mới được bật và thêm vào nhóm bật/tắt khi lưu; cần có dịch vụ turn_on/turn_off tương ứng trong Home Assistant. Thêm domain không tự tạo hỗ trợ hành động đặc biệt. Lệnh tùy chỉnh dùng giới hạn entity_id ở dưới. Lưu và khởi động lại VBot để áp dụng.</p>
                   <p class="small text-danger">Đích entity_id của lệnh tùy chỉnh cũng phải thuộc domain được bật. Nếu tắt một domain, lệnh tùy chỉnh phải chỉ rõ entity_id; đích Area/device/floor/label hoặc không chỉ rõ thực thể sẽ bị chặn.</p>
					
                   </details></div>
                   <div class="rounded mb-3">
				   <div class="alert alert-primary" role="alert">
                   <h6 class="fw-bold">Giới hạn thực thể được điều khiển</h6>
                   <div class="row g-3">
                    <div class="col-12 col-lg-6"><div class="border rounded p-3 h-100">
                   <div class="form-switch mt-3"><input class="form-check-input border-success" type="checkbox" name="hass_allowed_entities_active" id="hass_allowed_entities_active" <?php echo !empty($Config['home_assistant']['allowed_entities']['active']) ? 'checked' : ''; ?>><label class="form-check-label">&nbsp; Kích hoạt chỉ cho phép các thực thể trong danh sách dưới đây</label></div>
                   <label for="hass_allowed_entity_ids" class="form-label mt-2">Nhập entity_id được phép (mỗi dòng một mã)</label>
                   <textarea name="hass_allowed_entity_ids" id="hass_allowed_entity_ids" class="form-control font-monospace border-success" rows="4" maxlength="30000" placeholder="Ví dụ:&#10;light.den_phong_khach&#10;switch.quat_phong_ngu&#10;climate.dieu_hoa"><?php echo htmlspecialchars(implode("\n", $Config['home_assistant']['allowed_entities']['entity_ids'] ?? []), ENT_QUOTES, 'UTF-8'); ?></textarea>
                   <p class="small text-danger">Bỏ tích: không giới hạn. Tích và để trống: chặn mọi đích. Áp dụng cả điều khiển trực tiếp, nhóm Area và lệnh tùy chỉnh. Lệnh tùy chỉnh phải có entity_id cụ thể; không dùng đích area_id/device_id/toàn bộ. Danh sách này độc lập với Expose của Assist. Script/automation được phép vẫn có thể chạy các hành động bên trong của nó.</p>
                    </div></div>
                    <div class="col-12 col-lg-6"><div class="border rounded p-3 h-100">
                   <div class="form-switch mt-3"><input class="form-check-input border-success" type="checkbox" name="hass_blocked_entities_active" id="hass_blocked_entities_active" <?php echo !empty($Config['home_assistant']['blocked_entities']['active']) ? 'checked' : ''; ?>><label class="form-check-label">&nbsp; Kích hoạt chặn điều khiển các thực thể trong danh sách dưới đây</label></div>
                   <label for="hass_blocked_entity_ids" class="form-label mt-2">Nhập entity_id không được phép điều khiển (mỗi dòng một mã)</label>
                   <textarea name="hass_blocked_entity_ids" id="hass_blocked_entity_ids" class="form-control font-monospace border-success" rows="4" maxlength="30000" placeholder="Ví dụ: switch.binh_nong_lanh"><?php echo htmlspecialchars(implode("\n", $Config['home_assistant']['blocked_entities']['entity_ids'] ?? []), ENT_QUOTES, 'UTF-8'); ?></textarea>
                   <p class="small text-danger">Danh sách chặn ưu tiên hơn danh sách cho phép và hoạt động độc lập khi được bật. Bật nhưng để trống: không chặn thêm thực thể nào. Áp dụng cả tìm theo tên/alias/entity_id, Area và lệnh tùy chỉnh. Khi bật danh sách chặn, lệnh tùy chỉnh phải chỉ rõ entity_id, không dùng đích Area/device/floor/label hoặc không rõ đích. Lưu và khởi động lại VBot để áp dụng.</p>
                    </div></div>
                   </div>
                   </div>
                   </div>
                   <div class="rounded mb-3">
                   <div class="alert alert-info mb-0" role="alert">
                     <h6 class="fw-bold"><i class="bi bi-clock-history"></i> Mốc thời gian nhớ thiết bị</h6>
                     <p class="small mb-3">Điều chỉnh thời gian (tính bằng giây) VBot ghi nhớ thiết bị Home Assistant vừa điều khiển để hiểu câu nói tắt trong phiên hội thoại.</p>
                     <?php
                       $hassMemCfg = is_array($Config['home_assistant']['device_memory_timeouts'] ?? null)
                         ? $Config['home_assistant']['device_memory_timeouts']
                         : [];
                       $hassMemControlSec = isset($hassMemCfg['control_context_sec']) && is_numeric($hassMemCfg['control_context_sec'])
                         ? intval($hassMemCfg['control_context_sec']) : 120;
                       $hassMemClarifySec = isset($hassMemCfg['clarification_choice_sec']) && is_numeric($hassMemCfg['clarification_choice_sec'])
                         ? intval($hassMemCfg['clarification_choice_sec']) : 30;
                       $hassMemAiSec = isset($hassMemCfg['ai_context_sec']) && is_numeric($hassMemCfg['ai_context_sec'])
                         ? intval($hassMemCfg['ai_context_sec']) : 60;
                       echo input_field(
                         'hass_memory_control_context_sec',
                         'Nhớ thiết bị vừa điều khiển (giây)',
                         $hassMemControlSec,
                         'required', 'number', '1', '0', '3600',
                         'Khoảng thời gian (tính bằng giây) tầng điều khiển Home Assistant ghi nhớ thiết bị bạn vừa thao tác thành công (đèn, công tắc, quạt, điều hòa, rèm...).<br><br><b>Tác dụng thực tế:</b> Trong thời gian này, bạn có thể ra lệnh ngắn gọn mà không cần đọc lại tên thiết bị. Ví dụ: vừa nói "Bật điều hòa phòng ngủ" xong, chỉ cần nói tiếp "giảm xuống 25 độ", "đang bật hay tắt" hoặc "tắt đi" là loa tự hiểu áp dụng cho điều hòa phòng ngủ. Mỗi lần thao tác thành công, đồng hồ sẽ tự đếm lại từ đầu.<br><br><b>Phạm vi &amp; Khuyến nghị:</b> Từ 0 đến 3600 giây (mặc định <b>120 giây = 2 phút</b>). Đặt <b>0</b> nếu muốn tắt tính năng nhớ để luôn yêu cầu đọc đủ tên thiết bị. Lưu ý: nếu đặt quá lâu, câu lệnh ngắn nói về sau có thể vô tình tác động nhầm vào thiết bị cũ.',
                         'border-success', '', '', '', '', ''
                       );
                       echo input_field(
                         'hass_memory_clarification_choice_sec',
                         'Chờ chọn thiết bị khi hỏi làm rõ (giây)',
                         $hassMemClarifySec,
                         'required', 'number', '1', '5', '300',
                         'Khoảng thời gian (tính bằng giây) hệ thống giữ danh sách gợi ý để chờ bạn chọn khi câu lệnh khớp với nhiều thiết bị có tên giống nhau.<br><br><b>Tác dụng thực tế:</b> Ví dụ khi bạn nói "Bật đèn phòng khách" nhưng nhà có 3 đèn ("Đèn phòng khách 1", "Đèn phòng khách 2", "Đèn phòng khách 3"), loa sẽ đọc danh sách và hỏi bạn chọn cái nào. Đồng hồ chỉ bắt đầu đếm <b>sau khi loa đọc xong câu hỏi</b>, nên câu hỏi dài không làm hụt thời gian chờ. Trong khoảng này, bạn chỉ cần trả lời "số 1", "cái thứ hai" hoặc "tất cả". Quá thời gian này, phiên chọn tự hủy để trở lại bình thường.<br><br><b>Phạm vi &amp; Khuyến nghị:</b> Từ 5 đến 300 giây (mặc định <b>30 giây</b> — đủ thoải mái để suy nghĩ và trả lời, không bị kẹt phiên chờ quá lâu).',
                         'border-success', '', '', '', '', ''
                       );
                       echo input_field(
                         'hass_memory_ai_context_sec',
                         'Nhớ ngữ cảnh thiết bị ở chế độ AI (giây)',
                         $hassMemAiSec,
                         'required', 'number', '1', '0', '3600',
                         'Khoảng thời gian (tính bằng giây) tầng AI (Groq / Google Gemini / OpenAI-Compatible) lưu giữ ngữ cảnh thiết bị vừa gọi công cụ và tối đa 2 lượt hội thoại ngắn hạn gần nhất.<br><br><b>Tác dụng thực tế:</b> Khi chạy Chế độ AI (hoặc gọi trợ lý AI trong chế độ từ khóa), AI sẽ biết thiết bị nào vừa được điều khiển để hiểu câu nói nối tiếp tự nhiên (ví dụ: "Bật đèn ngủ" &rarr; "Tắt đi giúp tôi", hoặc khi AI hỏi lại để làm rõ và bạn trả lời bổ sung). Hết thời gian này, ngữ cảnh ngắn hạn của AI tự xóa sạch để không bị nhiễu sang chủ đề mới và tiết kiệm token gửi lên AI.<br><br><b>Phạm vi &amp; Khuyến nghị:</b> Từ 0 đến 3600 giây (mặc định <b>60 giây = 1 phút</b>; muốn AI nhớ lâu tương đương tầng HASS có thể tăng lên <b>120 giây</b>; đặt <b>0</b> để tắt hoàn toàn nhớ ngữ cảnh ngắn hạn của AI).',
                         'border-success', '', '', '', '', ''
                       );
                     ?>
                   </div>
                   </div>
                 </div>
                </div>
                </div>
              </div>
			  
            </div>
            <div class="card accordion" id="accordion_button_local_tuya">
              <div class="card-body">
                <?php $localTuyaConfig = is_array($Config['local_tuya'] ?? null) ? $Config['local_tuya'] : []; ?>
                <h5 class="card-title accordion-button collapsed" role="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_local_tuya" aria-expanded="false" aria-controls="collapse_button_local_tuya">
                  Cấu Hình Tuya Smart/Smart Life Điều khiển thiết bị Tuya Local: <?php echo !empty($localTuyaConfig['active']) ? '<font color=green>&nbsp;Đang Bật</font>' : '<font color=red>&nbsp;Đang Tắt</font>'; ?>
                </h5>
                <div id="collapse_button_local_tuya" class="accordion-collapse collapse" aria-labelledby="headingThree">
                <div class="pt-3">
                <div class="mb-3"><a class="btn btn-primary" href="Tuya_Local.php"><i class="bi bi-sliders"></i> Tới trang cấu hình và liên kết thiết bị Tuya Smart/Smart Life</a></div>
                <div class="alert alert-success mb-0" role="alert">
                  <div class="row mb-3">
                    <label class="col-sm-3 col-form-label">Kích hoạt:</label>
                    <div class="col-sm-9">
                      <div class="form-switch">
                        <input class="form-check-input border-success" type="checkbox" name="local_tuya_active" id="local_tuya_active" <?php echo !empty($localTuyaConfig['active']) ? 'checked' : ''; ?>>
                      </div>
                    </div>
                  </div>
                  <?php
                  echo input_field('local_tuya_minimum_threshold', 'Ngưỡng khớp câu lệnh', htmlspecialchars((string)($localTuyaConfig['minimum_threshold'] ?? 0.7), ENT_QUOTES, 'UTF-8'), 'required', 'number', '0.01', '0.1', '1.0', 'Ngưỡng tương đồng từ 0.1 đến 1.0; ngưỡng càng cao càng cần câu lệnh khớp chính xác hơn. Chỉ thiết bị DPS đã kích hoạt ở Tab [Cấu Hình Tuya Smart/Smart Life -> Local Tuya] mới được điều khiển.', 'border-success', '', '', '', '', '');
                  ?>
                  <p class="small text-danger mb-0">Lưu cấu hình và khởi động lại VBot để áp dụng. Câu lệnh bật/tắt và tên dễ nhớ được cấu hình riêng cho từng thiết bị, DPS trong trang Tuya Local.</p>
                </div>
                <div class="mt-3">
                  <a class="btn btn-info btn-sm" href="FAQ.php#accordion_button_tuya_local_install" target="_blank" rel="noopener noreferrer"><i class="bi bi-book"></i> Hướng dẫn cài đặt ban đầu Tuya Smart/Smart Life điều khiển Tuya Local</a>
                </div>
                </div>
                </div>
              </div>
            </div>
            <div class="card accordion" id="accordion_button_mqtt_tuyen">
              <div class="card-body">
                <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_mqtt_tuyen" aria-expanded="false" aria-controls="collapse_button_mqtt_tuyen">
                  Cấu Hình Kết Nối MQTT Broker: <?php echo $Config['mqtt_broker']['mqtt_active'] ? '<font color=green>&nbsp;Đang Bật</font>' : '<font color=red>&nbsp;Đang Tắt</font>'; ?>
                </h5>
                <div id="collapse_button_mqtt_tuyen" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_mqtt_tuyen">
                <div class="alert alert-success" role="alert">   <div class="row mb-3">
                    <label class="col-sm-3 col-form-label">Kích hoạt <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc Tắt để kích hoạt sử dụng giao thức MQTT')"></i> :</label>
                    <div class="col-sm-9">
                      <div class="form-switch">
                        <input class="form-check-input border-success" type="checkbox" name="mqtt_active" id="mqtt_active" <?php echo $Config['mqtt_broker']['mqtt_active'] ? 'checked' : ''; ?>>
                      </div>
                    </div>
                  </div>
                  <div class="row mb-3">
                    <label class="col-sm-3 col-form-label">Logs MQTT <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc Tắt để hiển thị logs khi kết nối, mất kết nối MQTT')"></i> :</label>
                    <div class="col-sm-9">
                      <div class="form-switch">
                        <input class="form-check-input border-success" type="checkbox" name="mqtt_show_logs_reconnect" id="mqtt_show_logs_reconnect" <?php echo $Config['mqtt_broker']['mqtt_show_logs_reconnect'] ? 'checked' : ''; ?>>
                      </div>
                    </div>
                  </div>
                  <?php
                  echo input_field('mqtt_host', 'Máy Chủ MQTT ', htmlspecialchars((string)($Config['mqtt_broker']['mqtt_host'] ?? '')), '', 'text', '', '', '', '<font color="red" size="6" title="Bắt Buộc Nhập">*</font>', 'border-success', 'Kiểm Tra', "checkMQTTConnection()", 'btn btn-success border-success', 'onclick', '_blank');
                  echo input_field('mqtt_port', 'Cổng PORT ', htmlspecialchars((string)($Config['mqtt_broker']['mqtt_port'] ?? 1883)), '', 'number', '', '', '', '<font color="red" size="6" title="Bắt Buộc Nhập">*</font>', 'border-success', '', '', '', '', '');
                  echo input_field('mqtt_username', 'Tài Khoản ', htmlspecialchars((string)($Config['mqtt_broker']['mqtt_username'] ?? '')), '', 'text', '', '', '', '<font color="red" size="6" title="Bắt Buộc Nhập">*</font>', 'border-success', '', '', '', '', '');
                  echo input_field('mqtt_password', 'Mật Khẩu ', htmlspecialchars((string)($Config['mqtt_broker']['mqtt_password'] ?? '')), '', 'text', '', '', '', '<font color="red" size="6" title="Bắt Buộc Nhập">*</font>', 'border-success', '', '', '', '', '');
                  echo input_field('mqtt_client_name', 'Tên Client ', htmlspecialchars((string)($Config['mqtt_broker']['mqtt_client_name'] ?? '')), '', 'text', '', '', '', 'Nếu có nhiều hơn 1 thiết bị trong Mạng, bạn cần thay đổi Tên Client cho khác nhau và là duy nhất, ví dụ: <b>VBot1</b> hoặc <b>VBot2</b><br/>Tên Client này sẽ được gắn với <b>state_topic</b> và <b>command_topic</b> trong cấu hình <b>mqtts.yaml</b><br/><br/>Ví dụ tên Client là <b>Vbot1</b>:<br/><b>- state_topic: \'VBot1/switch/mic_on_off/state\'</b> <br/><b>- command_topic: \'VBot1/switch/mic_on_off/set\'</b>', 'border-success', '', '', '', '', '');
                  echo input_field('mqtt_time_out', 'Thời gian chờ (Time Out) (giây)', htmlspecialchars((string)($Config['mqtt_broker']['mqtt_time_out'] ?? 60)), '', 'number', '1', '20', '120', 'Thời gian chờ tối đa trong quá trình kết nối, nếu quá thời gian chờ mà không kết nối được thì sẽ thông báo và hệ thống sẽ tự động kết nối lại cho đến khi thành công', 'border-success', '', '', '', '', '');
                  echo input_field('mqtt_connection_waiting_time', 'Thời gian chờ kết nối lại (giây)', htmlspecialchars((string)($Config['mqtt_broker']['mqtt_connection_waiting_time'] ?? 300)), '', 'number', '1', '10', '9999', 'Thời gian chờ để kết nối lại khi bị mỗi lần bị mất kết nối hoặc kết nối không thành công, hệ thống sẽ tự động kết nối lại cho đến khi thành công', 'border-success', '', '', '', '', '');
                  echo select_field('mqtt_qos',
                    'QoS <i class="bi bi-question-circle-fill" onclick="show_message(\'- QoS 0: Không có ACK; bản tin có thể mất khi kết nối lỗi.<br/><br/>- QoS 1: Có ACK; bản tin có thể được nhận trùng.<br/><br/>- QoS 2: Dùng bắt tay MQTT để giao bản tin một lần trong phiên giao thức; cần nhiều tài nguyên và độ trễ hơn. Không đảm bảo lệnh điều khiển chỉ chạy một lần qua mọi lần khởi động lại hoặc kết nối lại. QoS không phải mức độ bảo mật.\')"></i>',
                    ['0' => '0 (At most once)', '1' => '1 (At least once)', '2' => '2 (Exactly once)'],
                    $Config['mqtt_broker']['mqtt_qos'], []);
                  ?>
                  <p class="small">QoS áp dụng cho publish, Last Will và mức subscribe yêu cầu của VBot. QoS nhận thực tế còn phụ thuộc bên gửi và mức broker cấp; xem log SUBACK để xác nhận. ACK xác nhận giao thức với broker, không xác nhận thiết bị đã thực hiện lệnh. Cần khởi động lại VBot sau khi lưu.</p>
                  <div class="row mb-3">
                    <label class="col-sm-3 col-form-label">Retain <i class="bi bi-question-circle-fill" onclick="show_message('- retain=True: Khi bạn gửi một tin nhắn với retain=True, MQTT broker sẽ giữ lại tin nhắn đó và gửi lại cho bất kỳ client nào kết nối vào MQTT đó sau này, ngay cả khi client đó đã không nhận dữ liệu ban đầu.<br/><br/>- retain=False: Tin nhắn sẽ không được lưu trữ. Khi client kết nối vào MQTT, nó sẽ không nhận lại tin nhắn cũ')"></i> :</label>
                    <div class="col-sm-9">
                      <div class="form-switch">
                        <input class="form-check-input border-success" type="checkbox" name="mqtt_retain" id="mqtt_retain" <?php echo $Config['mqtt_broker']['mqtt_retain'] ? 'checked' : ''; ?>>
                      </div>
                    </div>
                  </div>
                  <?php
                  echo input_field('', 'Liên Kết Loa VBot Qua HACS Lên Home Assistant (Hass) ', 'https://github.com/marion001/VBot_Offline_Custom_Component', 'disabled', 'text', '', '', '', 'Liên Kết Loa VBot Lên Home Assist Bằng HACS Custom Component', 'border-danger', 'Truy Cập', 'https://github.com/marion001/VBot_Offline_Custom_Component', 'btn btn-success border-danger', 'link', '_blank');
				  echo input_field('', 'Mẫu Code Automation Yaml Hass, Home Assistant', 'https://github.com/marion001/VBot_Offline/blob/main/resource/hass/mqtt_yaml_code_sample.yaml', 'disabled', 'text', '', '', '', 'Mẫu cấu trúc code Automation Home Assistant tương tác lại với VBot thông qua giao thức MQTT', 'border-danger', 'Truy Cập', "https://github.com/marion001/VBot_Offline/blob/main/resource/hass/mqtt_yaml_code_sample.yaml", 'btn btn-success border-danger', 'link', '_blank');
                  ?>
                </div>
              </div>
            </div>
            </div>
            <div class="card accordion" id="accordion_button_setting_led">
              <div class="card-body">
                <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_setting_led" aria-expanded="false" aria-controls="collapse_button_setting_led">
                  Cấu Hình Sử Dụng Đèn Led: <?php echo $Config['smart_config']['led']['active'] ? '<font color=green>&nbsp;Đang Bật</font>' : '<font color=red>&nbsp;Đang Tắt</font>'; ?>
                </h5>
                <div id="collapse_button_setting_led" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#accordion_button_setting_led">
                 <div class="alert alert-success" role="alert"> <div class="row mb-3">
                    <label class="col-sm-3 col-form-label">Kích hoạt đèn Led <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc Tắt sử dụng đèn led trạng thái')"></i> :</label>
                    <div class="col-sm-9">
                      <div class="form-switch">
                        <input class="form-check-input border-success" type="checkbox" name="led_active_on_off" id="led_active_on_off" <?php echo $Config['smart_config']['led']['active'] ? 'checked' : ''; ?>>
                      </div>
                    </div>
                  </div>

                  <?php
                  echo select_field('led_type_select',
                    'Kiểu loại Led <font color="red" size="6" title="Bắt Buộc Nhập">*</font> <i class="bi bi-question-circle-fill" onclick="show_message(\'Nếu sử dụng LED dây APA102 thì cần hàn chân <b>SDI (MOSI) -> GPIO10</b> và chân <b>CKI (SCLK) -> GPIO11</b>\')"></i>',
                    ['VBot One Hub' => 'VBot One Hub - USB', 'ws281x' => 'WS281x, SK6812, VBot AIO, Vietbot AIO', 'apa102' => 'APA102', 'ReSpeaker_2_Mics_Pi_HAT_v1.0' => 'ReSpeaker 2-Mics Pi HAT v1.0 (3 APA102)', 'ReSpeaker_Mic_Array_v2.0' => 'ReSpeaker Mic Array v2.0', 'dev_custom_led' => 'DEV Custom Led: Dev_Led.py (Người dùng tự code)'],
                    $Config['smart_config']['led']['led_type'], []);
                  ?>
                  <div id="hub-led-output" <?= ($Config['smart_config']['led']['led_type']??'')==='VBot One Hub'?'':'hidden' ?>>
                    <?= select_field('hub_led_target', 'Đầu LED',
                      ['external' => 'Vòng GP19', 'onboard' => 'GP23', 'both' => 'Cả hai'],
                      $hub['led_target'] ?? 'external') ?>
                  </div>
                  <?php
                  echo input_field('led_gpio', 'LED Pin GPIO', htmlspecialchars((string)($Config['smart_config']['led']['led_gpio'] ?? 10)), '', 'number', '1', '0', '60', 'Chân Data của LED sẽ được gán và điều khiển bởi chân GPIO, Mặc định GPIO10 (Không thay đổi được)', 'border-success', '', '', '', '', '_blank');
                  echo input_field('number_led', 'Số lượng LED', htmlspecialchars((string)($Config['smart_config']['led']['number_led'] ?? 24)), '', 'number', '1', '0', '100', 'Số lượng đèn LED bạn sử dụng (Mỗi mắt LED sẽ là 1)', 'border-success', '', '', '', '', '_blank');
                  ?>
                  <div id="led-frequency-settings">
                  <?php
                  echo input_field('led_freq_hz', 'Tần số tín hiệu LED (Hz)', htmlspecialchars((string)($Config['smart_config']['led']['led_freq_hz'] ?? 1000000)), '', 'number', '1', '1', '2147483647', 'Tần số tín hiệu điều khiển LED WS2812/NeoPixel, đơn vị Hz', 'border-success', '', '', '', '', '_blank');
                  ?>

					<div class="row mb-3">
					  <div class="col-sm-9 offset-sm-3">
						<div class="small mb-3">
						<div class="alert alert-primary" role="alert">
						  <p><strong>Lưu ý về <code>Tần số tín hiệu LED (Hz)</code>:</strong></p>
						  <p><code>Tần số tín hiệu LED (Hz)</code> là tần số tín hiệu điều khiển LED WS2812/NeoPixel, đơn vị <strong>Hz</strong>.</p>
						  <ul>
							<li>Giá trị tiêu chuẩn: <code>800000</code> Hz (800 kHz), nên sử dụng 1000000 để có thể tương thích với nhiều chip Led khác trên thị trường</li>
							<li>Tùy loại LED, phần cứng và cách tạo tín hiệu trên Raspberry Pi, có thể cần điều chỉnh <code>led_freq_hz</code> để LED hoạt động ổn định.</li>
							<li>Nếu LED bị <strong>sáng trắng, sai màu, nhấp nháy, không tắt hoàn toàn hoặc LED đầu tiên sáng hoặc hiển thị bất thường</strong>, hãy thử tăng dần <code>led_freq_hz</code>.</li>
							<li>Với GPIO10/SPI trên Raspberry Pi, có thể thử các giá trị từ <code>800000</code>, <code>810000</code>, <code>820000</code> ... đến <code>1000000</code> hoặc cao hơn nữa.</li>
							<li><strong>Raspberry Pi 5:</strong> Bắt buộc dùng chân <code>GPIO10</code> (SPI0 MOSI) và bật <code>dtparam=spi=on</code> trong <code>/boot/firmware/config.txt</code> (không hỗ trợ PWM/PCM DMA trên GPIO18/21).</li>
							<li>Nếu <code>800000</code> không ổn định, hãy thử <code>850000</code>, <code>900000</code>, <code>950000</code> hoặc <code>1000000</code>.</li>
							<li>Chỉ nên thay đổi từng bước và kiểm tra hoạt động của LED sau mỗi lần thay đổi.</li>
						  </ul>
						</div>
						</div>
					  </div>
					</div>
                  </div>
                  <?php
                  echo input_field('led_brightness', 'Độ sáng đèn LED', htmlspecialchars(intval(($Config['smart_config']['led']['brightness'] ?? 255) * 100 / 255)), '', 'number', '1', '0', '100', 'Số lượng đèn LED bạn sử dụng (Mỗi mắt LED sẽ là 1)', 'border-success', '', '', '', '', '_blank');
                  ?>
                  <div class="row mb-3">
                    <label class="col-sm-3 col-form-label">Ghi Nhớ Độ Sáng Khi Được Thay Đổi <i class="bi bi-question-circle-fill" onclick="show_message('Khi được Bật sẽ lưu lại giá trị độ sáng của đèn LED khi được thay đổi trong lúc Chương Trình đang hoạt động vào Config.json')"></i> :</label>
                    <div class="col-sm-9">
                      <div class="form-switch">
                        <input class="form-check-input border-success" type="checkbox" name="remember_last_brightness" id="remember_last_brightness" <?php echo $Config['smart_config']['led']['remember_last_brightness'] ? 'checked' : ''; ?>>
                      </div>
                    </div>
                  </div>

                  <div class="row mb-3">
                    <label class="col-sm-3 col-form-label">Đảo Ngược Chiều LED Sáng<i class="bi bi-question-circle-fill" onclick="show_message('Đảo Ngược Chiều Sáng Của Đèn LED, Nếu được bật sẽ sáng từ điểm cuối của LED trở về')"></i> :</label>
                    <div class="col-sm-9">
                      <div class="form-switch">
                        <input class="form-check-input border-success" type="checkbox" name="led_reversed" id="led_reversed" <?php echo $Config['smart_config']['led']['led_reversed'] ? 'checked' : ''; ?>>
                      </div>
                    </div>
                  </div>

                  <div class="row mb-3">
                    <label class="col-sm-3 col-form-label">Đảo Ngược Tín Hiệu (Signal Invert) <i class="bi bi-question-circle-fill" onclick="show_message('Đảo ngược tín hiệu (signal invert). Khi bạn dùng level shifter (bộ chuyển mức logic) kiểu inverting (đảo pha)'+
					' Dùng transistor NPN (hoặc MOSFET cấu hình inverting) để chuyển từ 3.3V lên 5V. Một số level shifter 74HCxx hoặc IC inverting khác. Nếu không invert mà dùng level shifter inverting thì LED sẽ không sáng hoặc hoạt động sai.<br/>')"></i> :</label>
                    <div class="col-sm-9">
                      <div class="form-switch">
                        <input class="form-check-input border-success" type="checkbox" name="led_invert" id="led_invert" <?php echo $Config['smart_config']['led']['led_invert'] ? 'checked' : ''; ?>>
                      </div>
                    </div>
                  </div>
                  <div class="row mb-3">
                    <label class="col-sm-3 col-form-label">Đèn LED khi khởi động <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc Tắt để sử dụng đèn LED báo trạng thái khi trương trình đang khởi chạy')"></i> :</label>
                    <div class="col-sm-9">
                      <div class="form-switch">
                        <input class="form-check-input border-success" type="checkbox" name="led_starting_up" id="led_starting_up" <?php echo $Config['smart_config']['led']['led_starting_up'] ? 'checked' : ''; ?>>
                      </div>
                    </div>
                  </div>
                  <h5 class="card-title">Hiệu Ứng, Màu Sắc:</h5>
				  <?php
                  echo select_field('led_music_mode', 'Chế độ LED khi phát nhạc', [
                    'default' => 'Mặc Định LED_SPEAK',
                    'music_reactive' => 'Nháy Theo Biên Độ Nhạc',
                  ], $Config['smart_config']['led']['music_mode'] ?? 'default', [], 'Nháy LED theo mức âm thanh đang phát qua luồng media chung. Chỉ hoạt động khi LED được bật; chế độ mặc định giữ nguyên hiệu ứng LED hiện tại.');

				  ?>
                  <div class="row mb-3">
                    <label for="led_think" class="col-sm-3 col-form-label" title="Màu LED Khi Lắng Nghe">LED Think <font color="red" size="6" title="Bắt Buộc Nhập">*</font> <i class="bi bi-question-circle-fill" onclick="show_message('Mã màu dạng Hex tương ứng với chế độ')"></i> :</label>
                    <div class="col-sm-9">
                      <div class="input-group">
                        <input class="form-control border-success" type="text" name="led_think" id="led_think" value="<?php echo $Config['smart_config']['led']['effect']['led_think']; ?>">
                        <input class="form-control-color border-success" type="color" id="color_led_think" onchange="updateColorCode_input('color_led_think', 'led_think')" title="Thay đổi màu LED khi được đánh thức">
                        <button class="btn btn-success border-success" type="button" onclick="test_led('led_think')">Kiểm Tra Màu</button>
                      </div>
                    </div>
                  </div>
                  <?php
                    $led_doa_cfg = $Config['smart_config']['led']['doa_indicator'] ?? [];
                    $led_doa_active = array_key_exists('active', $led_doa_cfg) ? !empty($led_doa_cfg['active']) : true;
                    $led_doa_layout = $led_doa_cfg['layout'] ?? 'ring';
                    if (!in_array($led_doa_layout, ['ring', 'linear'], true)) $led_doa_layout = 'ring';
                    $led_doa_offset = floatval($led_doa_cfg['offset_deg'] ?? 0);
                    $led_doa_reverse = !empty($led_doa_cfg['reverse_dir']);
                    $led_doa_ptr = strtoupper(ltrim((string)($led_doa_cfg['pointer_color'] ?? '00FFFF'), '#'));
                    if (!preg_match('/^[0-9A-F]{6}$/', $led_doa_ptr)) $led_doa_ptr = '00FFFF';
                    $led_doa_dim = intval($led_doa_cfg['base_dim_pct'] ?? 22);
                    $led_doa_width = intval($led_doa_cfg['width_leds'] ?? 3);
                  ?>
                  <div class="card border-info mb-3">
                    <div class="card-body py-3">
                      <input type="hidden" name="led_doa_present" value="1">
                      <h6 class="card-title mb-2 text-primary"><i class="bi bi-compass-fill me-1"></i> LED Chỉ Hướng Người Nói (DOA — hiệu ứng LED Think khi dùng 2 Mic)</h6>
                      <div class="form-text mb-3">Với VBot One Hub - USB, chọn <strong>VBot One Hub - USB • Mic qua ALSA Mixer</strong> ở mục Thiết bị thu âm và bật xử lý hai mic. ID Mic lúc này được bỏ qua. Khi VBot lắng nghe, vòng LED ngoài sáng theo giọng nói và chỉ hướng khi hai kênh đủ rõ. Chạy <code>arecord</code> riêng không kích hoạt DOA của VBot.</div>
                      <div class="row mb-2">
                        <label class="col-sm-3 col-form-label" for="led_doa_active">Bật LED chỉ hướng DOA <i class="bi bi-question-circle-fill" onclick="show_message('Khi đang lắng nghe (trạng thái LED Think) và hệ thống có 2 Micro hoạt động (trên LED WS281x, APA102 hoặc vòng LED ngoài VBot One Hub - USB từ 3 bóng trở lên), cụm bóng sáng nổi bật sẽ tự xoay mượt về phía người đang nói. Khi dùng 1 Mic hoặc Fail-Safe sẽ tự động giữ nguyên kiểu LED Think tĩnh cũ.')"></i> :</label>
                        <div class="col-sm-9 d-flex align-items-center">
                          <div class="form-switch">
                            <input class="form-check-input border-success" type="checkbox" name="led_doa_active" id="led_doa_active" <?php echo $led_doa_active ? 'checked' : ''; ?>>
                          </div>
                        </div>
                      </div>
                      <div class="row mb-2">
                        <label class="col-sm-3 col-form-label" for="led_doa_layout">Kiểu bố trí dải LED <i class="bi bi-question-circle-fill" onclick="show_message('Vòng tròn (Ring): phù hợp vòng LED 12/16/24 bóng gắn trên nắp loa. Dải thẳng (Linear): phù hợp thanh LED đặt ngang mặt trước loa (-90° = đầu trái, 0° = giữa, +90° = đầu phải).')"></i> :</label>
                        <div class="col-sm-9">
                          <select class="form-select border-success" name="led_doa_layout" id="led_doa_layout">
                            <option value="ring" <?php echo $led_doa_layout === 'ring' ? 'selected' : ''; ?>>Vòng tròn 360° (Ring LED — Mặc định)</option>
                            <option value="linear" <?php echo $led_doa_layout === 'linear' ? 'selected' : ''; ?>>Dải thẳng / Nửa vòng (Linear -90°..+90°)</option>
                          </select>
                        </div>
                      </div>
                      <div class="row mb-2">
                        <label class="col-sm-3 col-form-label" for="led_doa_offset_deg">Góc xoay lệch LED #0 (độ) <i class="bi bi-question-circle-fill" onclick="show_message('Bù góc xoay nếu bóng LED số 0 trên mạch của bạn không nằm đúng chính giữa mặt trước (-180 đến +180 độ).')"></i> :</label>
                        <div class="col-sm-9">
                          <input type="number" class="form-control border-success" name="led_doa_offset_deg" id="led_doa_offset_deg" min="-180" max="180" step="5" value="<?php echo $led_doa_offset; ?>">
                        </div>
                      </div>
                      <div class="row mb-2">
                        <label class="col-sm-3 col-form-label" for="led_doa_pointer_color">Màu điểm sáng chỉ hướng <i class="bi bi-question-circle-fill" onclick="show_message('Mã màu Hex của cụm bóng LED chỉ về hướng người đang nói (mặc định 00FFFF — xanh cyan sáng nổi trên nền LED Think).')"></i> :</label>
                        <div class="col-sm-9">
                          <div class="input-group">
                            <input class="form-control border-success" type="text" name="led_doa_pointer_color" id="led_doa_pointer_color" value="<?php echo htmlspecialchars($led_doa_ptr, ENT_QUOTES, 'UTF-8'); ?>">
                            <input class="form-control-color border-success" type="color" id="color_led_doa_pointer" value="#<?php echo htmlspecialchars($led_doa_ptr, ENT_QUOTES, 'UTF-8'); ?>" onchange="updateColorCode_input('color_led_doa_pointer', 'led_doa_pointer_color')" title="Chọn màu điểm sáng DOA">
                          </div>
                        </div>
                      </div>
                      <div class="row mb-2">
                        <label class="col-sm-3 col-form-label" for="led_doa_base_dim_pct">Độ sáng nền LED Think (%) <i class="bi bi-question-circle-fill" onclick="show_message('Độ sáng phần nền màu LED Think xung quanh điểm chỉ hướng (5–65%, mặc định 22%) để cụm bóng chỉ hướng nổi bật rõ ràng.')"></i> :</label>
                        <div class="col-sm-9">
                          <input type="number" class="form-control border-success" name="led_doa_base_dim_pct" id="led_doa_base_dim_pct" min="5" max="65" step="1" value="<?php echo $led_doa_dim; ?>">
                        </div>
                      </div>
                      <div class="row mb-2">
                        <label class="col-sm-3 col-form-label" for="led_doa_width_leds">Độ rộng cụm bóng chỉ hướng <i class="bi bi-question-circle-fill" onclick="show_message('Số bóng LED tỏa sáng mượt quanh hướng người nói (1–7 bóng, mặc định 3 bóng hợp với vòng 12–24 LED).')"></i> :</label>
                        <div class="col-sm-9">
                          <input type="number" class="form-control border-success" name="led_doa_width_leds" id="led_doa_width_leds" min="1" max="7" step="1" value="<?php echo $led_doa_width; ?>">
                        </div>
                      </div>
                      <div class="row mb-2">
                        <label class="col-sm-3 col-form-label" for="led_doa_reverse_dir">Đảo chiều xoay Trái ↔ Phải <i class="bi bi-question-circle-fill" onclick="show_message('Bật nếu thấy điểm sáng LED xoay ngược chiều với vị trí đứng thực tế của bạn.')"></i> :</label>
                        <div class="col-sm-9 d-flex align-items-center">
                          <div class="form-switch">
                            <input class="form-check-input border-success" type="checkbox" name="led_doa_reverse_dir" id="led_doa_reverse_dir" <?php echo $led_doa_reverse ? 'checked' : ''; ?>>
                          </div>
                        </div>
                      </div>
                      <div class="row mb-0 mt-2">
                        <label class="col-sm-3 col-form-label">Kiểm tra hướng LED trực tiếp <i class="bi bi-question-circle-fill" onclick="show_message('Bật thử hiệu ứng LED chỉ hướng DOA ngay theo các thông số bạn đang chọn ở trên (chưa cần Lưu hay khởi động lại VBot). Hãy nói từ các hướng Trái / Giữa / Phải quanh loa để xem cụm bóng sáng có xoay đúng hướng miệng bạn không.')"></i> :</label>
                        <div class="col-sm-9">
                          <div class="d-flex flex-wrap align-items-center gap-2">
                            <button type="button" class="btn btn-sm btn-primary rounded-pill" id="btn_test_led_doa_start" onclick="testLedDoaLive(true)">
                              <i class="bi bi-broadcast"></i> Thử LED DOA theo giọng nói
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-danger rounded-pill" id="btn_test_led_doa_stop" style="display:none;" onclick="testLedDoaLive(false)">
                              <i class="bi bi-stop-fill"></i> Dừng thử LED DOA
                            </button>
                            <span id="led_doa_test_live_info" class="small text-muted"></span>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                  <div class="row mb-3">
                    <label for="led_mute" class="col-sm-3 col-form-label" title="Màu LED khi Microphone được tắt">LED Mute <font color="red" size="6" title="Bắt Buộc Nhập">*</font> <i class="bi bi-question-circle-fill" onclick="show_message('Mã màu dạng Hex tương ứng với chế độ')"></i> :</label>
                    <div class="col-sm-9">
                      <div class="input-group">
                        <input class="form-control border-success" type="text" name="led_mute" id="led_mute" value="<?php echo $Config['smart_config']['led']['effect']['led_mute']; ?>">
                        <input class="form-control-color border-success" type="color" id="color_led_mutex" onchange="updateColorCode_input('color_led_mutex', 'led_mute')" title="Thay đổi màu LED khi Mic bị tắt">
                        <button class="btn btn-success border-success" type="button" onclick="test_led('led_mute')">Kiểm Tra Màu</button>
                      </div>
                    </div>
                  </div>

                  <div class="row mb-3">
                    <label for="led_mute" class="col-sm-3 col-form-label" title="Màu LED khi Microphone được tắt">Hiệu Ứng LED Khác:</label>
                    <div class="col-sm-9">
                      <div class="input-group">
                        <select class="form-select border-success" name="get_test_led_selected" id="get_test_led_selected">
                          <option value="">-- Chọn Hiệu Ứng Kiểm Tra/Test LED --</option>
                          <option value="speak">LED_SPEAK (Hiệu Ứng Khi Nói)</option>
                          <option value="pause">LED_PAUSE (Hiệu Ứng Khi Tạm Dừng Phát)</option>
                          <option value="loading">LED_LOADING (Hiệu Ứng Khi Xử Lý Thông Tin, Dữ Liệu)</option>
                          <option value="startup">LED_STARTUP (Hiệu Ứng Khi Đang Khởi Động)</option>
                          <option value="update">LED_UPDATE (Hiệu Ứng Khi Đang Cập Nhật)</option>
                          <option value="error">LED_ERROR (Hiệu Ứng Khi Có Lỗi Xảy Ra)</option>
                        </select>
                        <button class="btn btn-success border-success" type="button" onclick="get_test_led()">Kiểm Tra Hiệu Ứng</button>
                      </div>
                    </div>
                  </div>
                  <center><button type="button" class="btn btn-danger rounded-pill" name="led_off" id="led_off" value="led_off" onclick="test_led('led_off')">Dừng Kiểm Tra/Dừng Test LED</button></center>
                </div>
              </div>
            </div>
            </div>

            <div class="card accordion" id="accordion_button_multype_button_config">
              <div class="card-body">
                <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_multype_button_config" aria-expanded="false" aria-controls="collapse_button_multype_button_config">
                  Cấu Hình Sử Dụng Nút Nhấn: <?php echo $Config['smart_config']['button_active']['active'] ? '<font color=green>&nbsp;Đang Bật</font>' : '<font color=red>&nbsp;Đang Tắt</font>'; ?></h5>
                <div id="collapse_button_multype_button_config" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_multype_button_config">
<div class="alert alert-success" role="alert">
                  <?php
                  $buttonType = $Config['smart_config']['button_active']['button_type'] ??
                    (!empty($Config['smart_config']['button_active']['encoder_rotary']['active']) ? 'encoder_rotary' : 'touch_low');
                  if (!empty($hub['buttons'])) $buttonType = 'rp2040';
                  $buttonTypeLabels = [
                    'rp2040' => 'Nhấn Nhả => Sử dụng VBot One Hub - USB',
                    'aio' => 'Nhấn Nhả => Sử dụng mạch VBot AIO, Vietbot AIO',
                    'touch_low' => 'Nhấn Nhả => Nút nhấn chạm mức thấp (GPIO chạm GND)',
                    'touch_high' => 'Nhấn Nhả => Nút nhấn chạm mức cao (GPIO chạm 3V3)',
                    'respeaker_2_mic_pi_hat_v1_0' => 'Nhấn Nhả => ReSpeaker 2-Mics Pi HAT v1.0 (1 nút GPIO17)',
                    'encoder_rotary' => 'Nút nhấn dạng xoay (Encoder Rotary)',
                  ];
                  if (!isset($buttonTypeLabels[$buttonType])) {
                    $buttonType = 'touch_low';
                  }
                  ?>
                  <div class="row mb-3">
                    <label class="col-sm-3 col-form-label">Kích Hoạt:</label>
                    <div class="col-sm-9">
                      <div class="form-switch">
                        <input class="form-check-input border-success" type="checkbox" name="button_active" id="button_active" <?php echo $Config['smart_config']['button_active']['active'] ? 'checked' : ''; ?>>
                      </div>
                    </div>
                  </div>
                  <div class="row mb-3">
                    <label class="col-sm-3 col-form-label" for="button_type">
                      Loại Nút Nhấn
                      <i class="bi bi-question-circle-fill" onclick="show_message('Chọn đúng một loại nút. Với AIO: GPIO22 nối 3V3, GPIO23 và GPIO24 nối GND để kiểm tra bo mạch. Nếu kiểm tra AIO không đúng, VBot tự chuyển sang nút chạm mức thấp.')"></i>:
                    </label>
                    <div class="col-sm-9">
                      <select name="button_type" id="button_type" class="form-select border-success">
                        <?php foreach ($buttonTypeLabels as $value => $label) { ?>
                          <option value="<?php echo htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $buttonType === $value ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>
                          </option>
                        <?php } ?>
                      </select>
                      <div class="form-text">Lựa chọn được áp dụng sau khi lưu cấu hình và khởi động lại VBot.</div>
                    </div>
                  </div>
                  <div class="alert alert-warning py-2 <?php echo !empty($Config['smart_config']['button_active']['active']) && $buttonType === 'respeaker_2_mic_pi_hat_v1_0' && (int)($Config['internal_ir']['tx_gpio'] ?? 17) === 17 ? '' : 'd-none'; ?>" id="respeaker-button-ir-warning" role="alert">
                    <i class="bi bi-exclamation-triangle-fill"></i> Nút ReSpeaker sử dụng GPIO17. IR phát TX nếu cũng đặt ở GPIO17 sẽ bị bỏ qua để nhường chân cho nút.
                  </div>
                  <?php
                    $respeakerConfig = $Config['smart_config']['button']['respeaker'] ?? [];
                    $respeakerActionOptions = [
                      'wakeup'=>'wakeup - Đánh thức VBot', 'mic_toggle'=>'mic - Bật/Tắt microphone',
                      'volume_up'=>'up - Tăng âm lượng', 'volume_down'=>'down - Giảm âm lượng'
                    ];
                    $renderRespeakerAction = static function(string $field, string $label, string $default) use ($respeakerConfig, $respeakerActionOptions): void {
                      $selected = (string)($respeakerConfig[$field]['action'] ?? $default);
                      echo '<div class="form-floating mb-3"><select class="form-select border-success" name="respeaker_button['.$field.'][action]" id="respeaker_'.$field.'_action">';
                      foreach ($respeakerActionOptions as $value=>$text) {
                        echo '<option value="vbot_action:'.htmlspecialchars($value, ENT_QUOTES, 'UTF-8').'"'.($selected === $value || $selected === 'vbot_action:'.$value ? ' selected' : '').'>'.htmlspecialchars($text, ENT_QUOTES, 'UTF-8').'</option>';
                      }
                      echo '</select><label for="respeaker_'.$field.'_action">'.htmlspecialchars($label, ENT_QUOTES, 'UTF-8').'</label></div>';
                    };
                    $respeakerStateDefaults = static function(array $pressConfig, string $fallback): array {
                      $action = (string)($pressConfig['action'] ?? $fallback);
                      if (strpos($action, 'vbot_action:') === 0) $action = substr($action, 12);
                      return array_fill_keys(array_keys(vbotActionRegistryStates()), $action);
                    };
                  ?>
                  <div class="card border-primary mb-3" id="respeaker-single-button-config" style="display:<?php echo $buttonType === 'respeaker_2_mic_pi_hat_v1_0' ? 'block' : 'none'; ?>">
                    <div class="card-body">
                      <h6 class="card-title">Cấu hình nút ReSpeaker — GPIO17</h6>
                      <p class="small text-muted">Nút trên HAT tác động mức thấp. Các thao tác và tùy chọn nhấn giữ/nhấn đúp được sắp xếp cùng bảng như cấu hình nút nhấn dạng thường.</p>
                      <?php $respeakerLong = $respeakerConfig['long_press'] ?? []; $respeakerDouble = $respeakerConfig['double_press'] ?? []; ?>
                      <div class="table-responsive w-100">
                        <table class="table table-bordered border-primary align-middle mb-0 vbot-button-table" style="min-width:1450px">
                          <thead>
                            <tr>
                              <th colspan="1" class="text-center text-danger">Cấu Hình Chung</th>
                              <th colspan="1" class="text-center text-danger">Nhấn Nhả</th>
                              <th colspan="3" class="text-center text-danger">Nhấn Giữ</th>
                              <th colspan="3" class="text-center text-danger">Nhấn Đúp (2 Lần)</th>
                            </tr>
                            <tr>
                              <th class="text-center">GPIO</th>
                              <th class="text-center">Thao tác</th>
                              <th class="text-center">Kích hoạt</th><th class="text-center">Thời gian giữ (s)</th><th class="text-center">Thao tác theo trạng thái</th>
                              <th class="text-center">Kích hoạt</th><th class="text-center">Khoảng cách (ms)</th><th class="text-center">Thao tác theo trạng thái</th>
                            </tr>
                          </thead>
                          <tbody>
                            <tr>
                              <td class="text-center align-middle">17</td>
                              <td><?php $renderRespeakerAction('short_press', 'Thao tác nhấn nhả', 'wakeup'); ?></td>
                              <td class="text-center align-middle"><div class="form-check form-switch d-flex justify-content-center"><input class="form-check-input border-success" type="checkbox" name="respeaker_button[long_press][active]" id="respeaker_long_active" <?php echo !empty($respeakerLong['active']) || !$respeakerConfig ? 'checked' : ''; ?>></div></td>
                              <td><input class="form-control border-success" type="number" min="1" max="10" name="respeaker_button[long_press][duration]" value="<?php echo (int)($respeakerLong['duration'] ?? 2); ?>" aria-label="Thời gian nhấn giữ tính bằng giây"></td>
                              <td><?php echo vbotRenderStateActionFields($Config, $respeakerLong, 'respeaker_button[long_press]', $respeakerStateDefaults($respeakerLong, 'mic_toggle')); ?></td>
                              <td class="text-center align-middle"><div class="form-check form-switch d-flex justify-content-center"><input class="form-check-input border-success" type="checkbox" name="respeaker_button[double_press][active]" id="respeaker_double_active" <?php echo !empty($respeakerDouble['active']) ? 'checked' : ''; ?>></div></td>
                              <td><input class="form-control border-success" type="number" min="50" max="1000" step="10" name="respeaker_button[double_press][interval_ms]" value="<?php echo (int)($respeakerDouble['interval_ms'] ?? 250); ?>" aria-label="Khoảng thời gian nhấn đúp tính bằng mili giây"></td>
                              <td><?php echo vbotRenderStateActionFields($Config, $respeakerDouble, 'respeaker_button[double_press]', $respeakerStateDefaults($respeakerDouble, 'volume_up')); ?></td>
                            </tr>
                          </tbody>
                        </table>
                      </div>
                    </div>
                  </div>
            <div class="card accordion" id="accordion_button_setting_bton" style="display:<?php echo in_array($buttonType, ['respeaker_2_mic_pi_hat_v1_0','encoder_rotary'], true) ? 'none' : 'block'; ?>">
                    <div class="card-body">
                      <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_setting_bton" aria-expanded="false" aria-controls="collapse_button_setting_bton">
                        Cấu Hình Nút Nhấn Dạng Thường <font color=red> (Nhấn Nhả)</font>:
                      </h5>
                      <div id="collapse_button_setting_bton" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#accordion_button_setting_bton" style="">
                        <div class="alert alert-primary" role="alert">
                        <style>
                          .vbot-button-table th, .vbot-button-table td { vertical-align: middle; }
                          .vbot-button-table th:nth-child(4), .vbot-button-table td:nth-child(4),
                          .vbot-button-table th:nth-child(6), .vbot-button-table td:nth-child(6),
                          .vbot-button-table th:nth-child(9), .vbot-button-table td:nth-child(9) { text-align: center; }
                          .vbot-button-table td:nth-child(4) input,
                          .vbot-button-table td:nth-child(6) input,
                          .vbot-button-table td:nth-child(9) input { display: block; margin-left: auto; margin-right: auto; }
                          .vbot-button-table .form-switch { display: flex; justify-content: center; padding-left: 0; }
                          .vbot-button-table .form-switch .form-check-input { margin-left: 0; }
                        </style>
                        <div class="table-responsive w-100">
                        <table class="table table-bordered border-primary align-middle mb-0 vbot-button-table" style="min-width:1280px">
                          <thead>
                            <tr>
                              <th scope="col" colspan="2">
                                <center>
                                  <font color=red>Cấu Hình Chung</font>
                                </center>
                              </th>
                              <th scope="col" colspan="2">
                                <center>
                                  <font color=red>Nhấn Nhả</font>
                                </center>
                              </th>
                              <th scope="col" colspan="3">
                                <center>
                                  <font color=red>Nhấn Giữ</font>
                                </center>
                              </th>
                              <th scope="col" colspan="3">
                                <center>
                                  <font color=red>Nhấn Đúp (2 Lần)</font>
                                </center>
                              </th>
                            </tr>
                            <tr>
                              <th scope="col">
                                <center>
                                  <font color=blue>Nút Nhấn</font>
                                </center>
                              </th>
                              <th scope="col">
                                <center>
                                  <font color=blue>GPIO</font>
                                </center>
                              </th>
                              <th scope="col">
                                <center>
                                  <font color=blue>Kích hoạt</font>
                                </center>
                              </th>
                              <th scope="col">
                                <center>
                                  <font color=blue>Thời gian nhấn (ms)</font>
                                </center>
                              </th>
                              <th scope="col">
                                <center>
                                  <font color=blue>Kích Hoạt</font>
                                </center>
                              </th>
                              <th scope="col">
                                <center>
                                  <font color=blue>Thời Gian Giữ (s)</font>
                                </center>
                              </th>
                              <th scope="col"><center><font color=blue>Nhấn Giữ Theo Trạng Thái</font></center></th>
                              <th scope="col">
                                <center>
                                  <font color=blue>Kích Hoạt</font>
                                </center>
                              </th>
                              <th scope="col">
                                <center>
                                  <font color=blue>Khoảng Cách (ms)</font>
                                </center>
                              </th>
                              <th scope="col"><center><font color=blue>Nhấn Đúp Theo Trạng Thái</font></center></th>
                            </tr>
                          </thead>
                          <tbody>
                            <?php
                            foreach ($Config['smart_config']['button'] as $buttonName => $buttonData) {
                              if ($buttonName === 'respeaker') continue;
                              echo '<tr>';
                              echo '<th scope="row" style="text-align: center; vertical-align: middle;"><center>' . $buttonName . ':</center></th>';
                               echo '<td class="text-center align-middle"><input required type="number" style="width:90px;margin:auto" class="form-control border-success" min="1" step="1" max="30" name="button[' . $buttonName . '][gpio]" value="' . $buttonData['gpio'] . '" placeholder="' . $buttonData['gpio'] . '"><div class="invalid-feedback">Cần nhập Chân GPIO cho nút nhấn</div></td>';
                               echo '<td class="text-center align-middle"><div class="form-switch"><input type="checkbox" class="form-check-input border-success" name="button[' . $buttonName . '][active]"' . ($buttonData['active'] ? ' checked' : '') . '></div></td>';
                              echo '<td><center><!-- bounce_time --><input required type="number" min="20" max="500" step="10" style="width: 100px;" class="form-control border-success" title="" name="button[' . $buttonName . '][bounce_time]" value="' . $buttonData['bounce_time'] . '" ></center><div class="invalid-feedback">Cần nhập Chân GPIO cho nút nhấn</div></td>';
                              echo '<td style="text-align: center; vertical-align: middle;"><!-- Active nhấn giữ --><div class="form-switch"><input type="checkbox" class="form-check-input border-success" name="button[' . $buttonName . '][long_press][active]"' . ($buttonData['long_press']['active'] ? ' checked' : '') . '></div></td>';
                               echo '<td><center><!-- Thời gian Giữ --><input required type="number" min="2" step="1" max="10" style="width: 80px;" class="form-control border-success" title="" name="button[' . $buttonName . '][long_press][duration]" value="' . $buttonData['long_press']['duration'] . '" ></center><div class="invalid-feedback">Cần nhập Chân GPIO cho nút nhấn</div></td>';
                               echo '<td>'.vbotRenderStateActionFields($Config, $buttonData['long_press'] ?? [], 'button['.$buttonName.'][long_press]', vbotLegacyButtonHoldStateActions($buttonName)).'</td>';
                              $doublePress = isset($buttonData['double_press']) && is_array($buttonData['double_press']) ? $buttonData['double_press'] : [];
                              $doublePressActive = !empty($doublePress['active']);
                              $doublePressInterval = isset($doublePress['interval_ms']) ? intval($doublePress['interval_ms']) : 200;
                              echo '<td style="text-align: center; vertical-align: middle;"><div class="form-switch"><input type="checkbox" class="form-check-input border-success" name="button[' . $buttonName . '][double_press][active]"' . ($doublePressActive ? ' checked' : '') . '></div></td>';
                              echo '<td><center><input required type="number" min="50" max="1000" step="10" style="width: 100px;" class="form-control border-success" name="button[' . $buttonName . '][double_press][interval_ms]" value="' . $doublePressInterval . '"></center><div class="invalid-feedback">Khoảng nhấn đúp từ 50 đến 1000 ms</div></td>';
                               echo '<td>'.vbotRenderStateActionFields($Config, $doublePress, 'button['.$buttonName.'][double_press]').'</td>';
                              echo '</tr>';
                            }
                            ?>
                          </tbody>
                        </table>
                        </div>
                  <div class="row mb-3">
                    <b class="text-danger">Sơ Đồ 4 Nút Nhấn Nhả: <a href="https://github.com/user-attachments/assets/8c43d1fd-bf39-47db-a939-052e6540e074" target="_blank">Nhấn Vào Đây Để Xem Sơ Đồ</a></b>
                  </div>
                      </div>
                      </div>
                    </div>
                  </div>

                  <div class="card accordion" id="accordion_button_Encoder_Rotary" style="display:<?php echo $buttonType === 'encoder_rotary' ? 'block' : 'none'; ?>">
                    <div class="card-body">
                      <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_Encoder_Rotary" aria-expanded="false" aria-controls="collapse_button_Encoder_Rotary">
                        Cấu Hình Nút Nhấn Dạng Xoay <font color=red> (Sử Dụng Encoder Rotary)</font> <i class="bi bi-question-circle-fill" onclick="show_message('Sử Dụng Nút Nhấn Dạng Xoay Encoder, Tương Thích Với Các Module Encoder Có 5 Chân Trên Thị Trường Như:  <b>KY-040 RV09 EC11</b><br/>- Khuyến Nghị Chỉ Nên Kích Hoạt Sử Dụng 1 Trong 2 Kiểu Nút Nhấn Là: <b> Nút Nhấn Dạng Xoay Encoder</b> Hoặc <b>Nút Nhấn Nhả Dạng Thường</b>')"></i>:</h5>
                      <div id="collapse_button_Encoder_Rotary" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_Encoder_Rotary">
                        <div class="alert alert-info" role="alert">

<?php
  $encoderDoublePress = $Config['smart_config']['button_active']['encoder_rotary']['double_press_gpio_sw'] ?? [];
  $encoderDoublePressActive = !empty($encoderDoublePress['active']);
  $encoderDoublePressInterval = isset($encoderDoublePress['interval_ms']) ? intval($encoderDoublePress['interval_ms']) : 200;
?>

<table class="table table-bordered border-primary">
  <thead>
    <tr>
      <th scope="col" colspan="2" style="text-align: center; vertical-align: middle;">
        <font color="red">Cấu hình Encoder</font>
      </th>

      <th scope="col" colspan="6" style="text-align: center; vertical-align: middle;">
        <font color="red">Chức Năng Nút Nhấn SW, KEY</font>
      </th>
    </tr>
  </thead>

  <tbody>

    <!-- HEADER CHỨC NĂNG -->
    <tr>
      <th scope="row" style="text-align: center; vertical-align: middle;">
        <font color="blue">CLK, S1 = GPIO:</font>
      </th>

      <td>
        <input class="form-control border-success" step="1" min="1" max="35" type="number" name="encoder_rotary_gpio_clk" id="encoder_rotary_gpio_clk" value="<?php echo $Config['smart_config']['button_active']['encoder_rotary']['gpio_clk']; ?>">
      </td>

      <th colspan="2" scope="col" style="text-align: center; vertical-align: middle;">
        <font color="red">Nhấn Nhả</font>
      </th>

      <th colspan="2" scope="col" style="text-align: center; vertical-align: middle;">
        <font color="red">Nhấn Giữ</font>
      </th>

      <th colspan="2" scope="col" style="text-align: center; vertical-align: middle;">
        <font color="red">Nhấn Đúp (2 Lần)</font>
      </th>
    </tr>

    <!-- HÀNG 1 -->
    <tr>
      <th scope="row" style="text-align: center; vertical-align: middle;">
        <font color="blue">DT, S2 = GPIO:</font>
      </th>

      <td>
        <input class="form-control border-success" step="1" min="1" max="35" type="number" name="encoder_rotary_gpio_dt" id="encoder_rotary_gpio_dt" value="<?php echo $Config['smart_config']['button_active']['encoder_rotary']['gpio_dt']; ?>">
      </td>

      <!-- NHẤN NHẢ -->
      <th style="text-align: center; vertical-align: middle;">
        Thời Gian Nhấn (ms):
      </th>

      <td>
        <input class="form-control border-success" step="1" min="1" max="1000" type="number" name="encoder_rotary_bounce_time_sw" id="encoder_rotary_bounce_time_sw" value="<?php echo $Config['smart_config']['button_active']['encoder_rotary']['bounce_time_gpio_sw']; ?>">
      </td>

      <!-- NHẤN GIỮ -->
      <th style="text-align: center; vertical-align: middle;">
        Kích Hoạt
        <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc Tắt để sử dụng tính năng Nhấn Giữ')"></i>:
      </th>

      <td style="text-align: center; vertical-align: middle;">
        <div class="form-switch">
          <input class="form-check-input border-success" type="checkbox" name="ncoder_rotary_long_press_active" id="ncoder_rotary_long_press_active" <?php echo $Config['smart_config']['button_active']['encoder_rotary']['long_press_gpio_sw']['active'] ? 'checked' : ''; ?>>
        </div>
      </td>

      <!-- NHẤN ĐÚP -->
      <th style="text-align: center; vertical-align: middle;">
        Kích Hoạt
        <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc Tắt để sử dụng tính năng Nhấn Đúp (Nhấn 2 lần liên tiếp)')"></i>:
      </th>

      <td style="text-align: center; vertical-align: middle;">
        <div class="form-switch">
          <input class="form-check-input border-success" type="checkbox" name="encoder_rotary_double_press_active" id="encoder_rotary_double_press_active" <?php echo $encoderDoublePressActive ? 'checked' : ''; ?>>
        </div>
      </td>
    </tr>

    <!-- HÀNG 2 -->
    <tr>
      <th scope="row" style="text-align: center; vertical-align: middle;">
        <font color="blue">SW, KEY = GPIO:</font>
      </th>

      <td>
        <input class="form-control border-success" step="1" min="1" max="35" type="number" name="encoder_rotary_gpio_ws" id="encoder_rotary_gpio_ws" value="<?php echo $Config['smart_config']['button_active']['encoder_rotary']['gpio_sw']; ?>">
      </td>

      <!-- NHẤN NHẢ -->
      <th style="text-align: center; vertical-align: middle;">
        Hành Động:
      </th>

      <td>
        <select name="encoder_rotary_action_gpio_sw" id="encoder_rotary_action_gpio_sw" class="form-select border-success">
          <option value="wakeup" <?php echo $Config['smart_config']['button_active']['encoder_rotary']['action_gpio_sw'] === 'wakeup' ? 'selected' : ''; ?>>
            Đánh Thức (WakeUP)
          </option>
          <option value="mic" <?php echo $Config['smart_config']['button_active']['encoder_rotary']['action_gpio_sw'] === 'mic' ? 'selected' : ''; ?>>
            Bật/Tắt Mic
          </option>
        </select>
      </td>

      <!-- NHẤN GIỮ -->
      <th style="text-align: center; vertical-align: middle;">
        Thời Gian Giữ (s):
      </th>

      <td>
        <input class="form-control border-success" step="1" min="1" max="10" type="number" name="encoder_rotary_long_press_duration" id="encoder_rotary_long_press_duration" value="<?php echo $Config['smart_config']['button_active']['encoder_rotary']['long_press_gpio_sw']['duration']; ?>">
      </td>

      <!-- NHẤN ĐÚP -->
      <th style="text-align: center; vertical-align: middle;">
        Khoảng Cách (ms):
      </th>

      <td>
        <input class="form-control border-success" step="10" min="50" max="1000" type="number" name="encoder_rotary_double_press_interval_ms" id="encoder_rotary_double_press_interval_ms" value="<?php echo $encoderDoublePressInterval; ?>">
      </td>
    </tr>

    <!-- HÀNG 3 -->
    <tr>
      <th scope="row" style="text-align: center; vertical-align: middle;">
        <font color="blue">Bước Xoay, Step:</font>
      </th>

      <td>
        <input class="form-control border-success" step="1" min="1" max="10" type="number" name="encoder_rotary_gpio_step" id="encoder_rotary_gpio_step" value="<?php echo $Config['smart_config']['button_active']['encoder_rotary']['rotating_step']; ?>">
      </td>

      <!-- NHẤN NHẢ -->
      <td colspan="2"></td>

      <!-- NHẤN GIỮ -->
      <th style="text-align: center; vertical-align: middle;">
        Hành Động
        <i class="bi bi-question-circle-fill" onclick="show_message('Các Thao Tác Nâng Cao Khác Khi Nhấn Giữ Bạn Có Thể Tham Khảo Tại Đây: <a href=\'FAQ.php\' target=\'_blank\'>Hướng Dẫn</a>')"></i>:
      </th>

      <td>
        <input type="hidden" name="encoder_rotary_long_press_action_gpio_sw" value="<?php echo htmlspecialchars((string)($Config['smart_config']['button_active']['encoder_rotary']['long_press_gpio_sw']['action_gpio_sw'] ?? 'mic'), ENT_QUOTES, 'UTF-8'); ?>">
        <small class="text-muted">Cấu hình riêng theo trạng thái bên dưới</small>
        <select hidden id="encoder_rotary_long_press_action_gpio_sw">
          <option value="wakeup" <?php echo $Config['smart_config']['button_active']['encoder_rotary']['long_press_gpio_sw']['action_gpio_sw'] === 'wakeup' ? 'selected' : ''; ?>>
            Đánh Thức (WakeUP)
          </option>

          <option value="mic" <?php echo $Config['smart_config']['button_active']['encoder_rotary']['long_press_gpio_sw']['action_gpio_sw'] === 'mic' ? 'selected' : ''; ?>>
            Bật/Tắt Mic
          </option>

          <option value="conversation_mode" <?php echo $Config['smart_config']['button_active']['encoder_rotary']['long_press_gpio_sw']['action_gpio_sw'] === 'conversation_mode' ? 'selected' : ''; ?>>
            Bật/Tắt Chế Độ Hội Thoại
          </option>

          <option value="play_playlist" <?php echo $Config['smart_config']['button_active']['encoder_rotary']['long_press_gpio_sw']['action_gpio_sw'] === 'play_playlist' ? 'selected' : ''; ?>>
            Phát Danh Sách Nhạc
          </option>

          <option value="pause_media" <?php echo $Config['smart_config']['button_active']['encoder_rotary']['long_press_gpio_sw']['action_gpio_sw'] === 'pause_media' ? 'selected' : ''; ?>>
            Tạm Dừng Phát
          </option>

          <option value="stop_media_player" <?php echo $Config['smart_config']['button_active']['encoder_rotary']['long_press_gpio_sw']['action_gpio_sw'] === 'stop_media_player' ? 'selected' : ''; ?>>
            Dừng Phát Nhạc
          </option>

          <option value="restart_vbot" <?php echo $Config['smart_config']['button_active']['encoder_rotary']['long_press_gpio_sw']['action_gpio_sw'] === 'restart_vbot' ? 'selected' : ''; ?>>
            Restart VBot
          </option>

          <option value="reboot_os" <?php echo $Config['smart_config']['button_active']['encoder_rotary']['long_press_gpio_sw']['action_gpio_sw'] === 'reboot_os' ? 'selected' : ''; ?>>
            Reboot OS
          </option>
        </select>
      </td>

      <!-- NHẤN ĐÚP -->
      <th style="text-align: center; vertical-align: middle;">
        Hành Động
        <i class="bi bi-question-circle-fill" onclick="show_message('Chọn hành động sẽ thực thi khi Nhấn Đúp')"></i>:
      </th>

      <td>
        <input type="hidden" name="encoder_rotary_double_press_action" value="<?php echo htmlspecialchars((string)($encoderDoublePress['action'] ?? 'vbot_action:none'), ENT_QUOTES, 'UTF-8'); ?>">
        <small class="text-muted">Cấu hình riêng theo trạng thái bên dưới</small>
      </td>
    </tr>

    <tr>
      <th colspan="2" class="text-primary" style="text-align: center; vertical-align: middle;">Nhấn Giữ Theo Trạng Thái</th>
      <td colspan="6"><?php $encoderLongConfig = $Config['smart_config']['button_active']['encoder_rotary']['long_press_gpio_sw'] ?? []; echo vbotRenderStateActionFields($Config, $encoderLongConfig, 'encoder_rotary_long_press', vbotLegacyEncoderHoldStateActions($encoderLongConfig)); ?></td>
    </tr>
    <tr>
      <th colspan="2" class="text-primary" style="text-align: center; vertical-align: middle;">Nhấn Đúp Theo Trạng Thái</th>
      <td colspan="6"><?php echo vbotRenderStateActionFields($Config, $encoderDoublePress, 'encoder_rotary_double_press'); ?></td>
    </tr>

    <!-- LOG XOAY -->
    <tr>
      <th style="text-align: center; vertical-align: middle;">
        <font color="blue">Hiển Thị Logs Khi Xoay:</font>
      </th>
      <td style="text-align: center; vertical-align: middle;">
        <div class="form-switch">
          <input class="form-check-input border-success" type="checkbox" name="encoder_rotating_show_logs" id="encoder_rotating_show_logs" <?php echo $Config['smart_config']['button_active']['encoder_rotary']['rotating_show_logs'] ? 'checked' : ''; ?>>
        </div>
      </td>
      <td colspan="6"></td>
    </tr>

  </tbody>
</table>

                      </div>
                      </div>
                    </div>
                  </div>

                </div>
<div class="alert alert-primary mt-3">
Ghi Chú: <br/> - Nhấn giữ bất kỳ nút nhấn nào trong khoảng 20 giây rồi nhả ra để Reset Đặt lại toàn bộ cấu hình mạng wifi<br/>
- Nhấn giữ bất kỳ nút nhấn nào trong khoảng 15 giây rồi nhả ra để bật Bluetooth cấu hình Wifi (Khi đã được cấu hình -> <a href='FAQ.php' target='_blank'>Nhấn Để Xem Chi Tiết</a>)<br/>
- Nhấn giữ bất kỳ nút nhấn nào trong khoảng 10 giây rồi nhả ra để đọc địa chỉ ip hiện tại<br/>
- Nhấn giữ bất kỳ nút nhấn nào trong khoảng 6 giây rồi nhả ra để ngắt kết nối bluetooth với thiết bị đang được kết nối (Khi đã được cài trên hệ thống <a href='FAQ.php' target='_blank'>Nhấn Để Xem Chi Tiết</a>)
                    </div>
                </div>
              </div>
            </div>

            <script>
            (() => {
              const type=document.getElementById('button_type');
              const standard=document.getElementById('accordion_button_setting_bton');
              const encoder=document.getElementById('accordion_button_Encoder_Rotary');
              const respeaker=document.getElementById('respeaker-single-button-config');
              if (!type || !standard || !encoder || !respeaker) return;
              const sync=()=>{
                const selectedRespeaker=type.value==='respeaker_2_mic_pi_hat_v1_0';
                const usb=type.value==='rp2040';
                const table=standard.querySelector('.vbot-button-table');
                if (table) {
                  const [groups, columns]=table.tHead.rows;
                  for (const index of [1,3]) {
                    columns.cells[index].hidden=usb;
                    groups.cells[(index-1)/2].colSpan=usb?1:2;
                  }
                  table.querySelectorAll('input[name$="[gpio]"],input[name$="[bounce_time]"]').forEach(input=>{
                    input.closest('td').hidden=usb;
                  });
                }
                const selectedEncoder=type.value==='encoder_rotary';
                respeaker.style.display=selectedRespeaker?'block':'none';
                standard.style.display=(selectedRespeaker||selectedEncoder)?'none':'';
                encoder.style.display=selectedEncoder?'':'none';
                respeaker.querySelectorAll('input,select,textarea,button').forEach(el=>el.disabled=!selectedRespeaker);
                standard.querySelectorAll('input,select,textarea,button').forEach(el=>el.disabled=selectedRespeaker||selectedEncoder);
                encoder.querySelectorAll('input,select,textarea,button').forEach(el=>el.disabled=!selectedEncoder);
                updateInternalIrRespeakerWarning();
              };
              type.addEventListener('change',sync);
              sync();
            })();
            function updateInternalIrRespeakerWarning(){
              const warning=document.getElementById('internal-ir-respeaker-warning');
              const buttonWarning=document.getElementById('respeaker-button-ir-warning');
              const active=document.getElementById('button_active')?.checked;
              const respeaker=document.getElementById('button_type')?.value==='respeaker_2_mic_pi_hat_v1_0';
              const gpio=document.getElementById('internal_ir_tx_gpio')?.value==='17';
              const conflict=!!(document.getElementById('ir_source')?.value==='gpio'&&active&&respeaker&&gpio);
              if(warning) warning.classList.toggle('d-none',!conflict);
              if(buttonWarning) buttonWarning.classList.toggle('d-none',!conflict);
              const tx=document.getElementById('internal_ir_tx_active');
              if(tx){
                tx.disabled=false;
                if(!tx.dataset.conflictGuard){
                  tx.dataset.conflictGuard='1';
                  tx.addEventListener('change',()=>{
                    if(!tx.checked && warning && !warning.classList.contains('d-none')) tx.checked=true;
                  });
                }
              }
              const txLabel=document.querySelector('label[for="internal_ir_tx_active"]');
              if(txLabel) txLabel.classList.toggle('text-muted',conflict);
            }
            document.addEventListener('DOMContentLoaded',()=>{
              const led=document.querySelector('[name="led_type_select"]');
              const ir=document.getElementById('ir_source');
              const syncHub=()=>{
                const hubLed=led.value==='VBot One Hub';
                document.getElementById('hub-led-output').hidden=!hubLed;
                document.getElementById('led-frequency-settings').hidden=hubLed;
                for (const name of ['led_gpio','led_invert']) {
                  const row=document.querySelector('[name="'+name+'"]')?.closest('.row');
                  if (row) row.hidden=hubLed;
                }
                const gpio=document.getElementById('ir-gpio-settings');
                document.getElementById('ir-manage').href=ir.value==='rp2040'?'VBot_One_Hub_IR.php':'Internal_IR.php';
                gpio.hidden=ir.value==='rp2040';
                gpio.querySelectorAll('input').forEach(input=>input.disabled=gpio.hidden);
                updateInternalIrRespeakerWarning();
              };
              [ir,led].forEach(field=>field.addEventListener('change',syncHub));
              syncHub();
              ['button_active','button_type','internal_ir_tx_gpio'].forEach(id=>document.getElementById(id)?.addEventListener('change',updateInternalIrRespeakerWarning));
              updateInternalIrRespeakerWarning();
            });
            </script>
            <div class="card accordion" id="accordion_button_Sound_System">
              <div class="card-body">
                <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_Sound_System" aria-expanded="false" aria-controls="collapse_button_Sound_System">
                  Âm Thanh Khi Khởi Động <i class="bi bi-question-circle-fill" onclick="show_message('Âm thanh thông báo khi chương trình khởi chạy thành công')"></i>: <?php echo $Config['smart_config']['smart_wakeup']['sound']['welcome']['active'] ? '<font color=green>&nbsp;Đang Bật</font>' : '<font color=red>&nbsp;Đang Tắt</font>'; ?>
                </h5>
                <div id="collapse_button_Sound_System" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#accordion_button_Sound_System" style="">
				<div class="alert alert-success" role="alert">
                       <div class="row mb-3">
                        <label class="col-sm-3 col-form-label">Kích hoạt <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc tắt âm thanh thông báo khi chương trình khởi động')"></i> :</label>
                        <div class="col-sm-9">
                          <div class="form-switch">
                            <input class="form-check-input border-success" type="checkbox" name="sound_welcome_active" id="sound_welcome_active" <?php echo $Config['smart_config']['smart_wakeup']['sound']['welcome']['active'] ? 'checked' : ''; ?>>
                          </div>
                        </div>
                      </div>
                      <div class="row mb-3">
                        <label for="sound_welcome_file_path" class="col-sm-3 col-form-label">File âm thanh:</label>
                        <div class="col-sm-9">
                          <div class="input-group">
                            <?php
                            $Audio_welcome_file = $Config['smart_config']['smart_wakeup']['sound']['welcome']['welcome_file'];
                            if ($handle = opendir($VBot_Offline . 'resource/sound/welcome')) {
                              $audio_files = [];
                              while (false !== ($entry = readdir($handle))) {
                                $file_parts = pathinfo($entry);
                                $extension = isset($file_parts['extension']) ? strtolower($file_parts['extension']) : '';
                                if (in_array($extension, $Allowed_Extensions_Audio)) {
                                  $audio_files[] = $entry;
                                }
                              }
                              closedir($handle);
                              echo '<select name="sound_welcome_file_path" id="sound_welcome_file_path" class="form-select border-success">';
                              foreach ($audio_files as $file) {
                                $selected = ($Audio_welcome_file === 'resource/sound/welcome/' . $file) ? ' selected' : '';
                                echo '<option value="' . htmlspecialchars('resource/sound/welcome/' . $file) . '"' . $selected . '>' . htmlspecialchars($file) . '</option>';
                              }
                              echo '</select>';
                            } else {
                              echo "<script>showMessagePHP('Không thể mở thư mục welcome');</script>";
                            }
                            ?>
                            <button class="btn btn-success border-success" id="play_Audio_Welcome" type="button"><i class="bi bi-play-circle"></i></button><button type="button" class="btn btn-outline-danger" onclick="stopAudio()" title="D&#7915;ng nghe th&#7917;" aria-label="D&#7915;ng nghe th&#7917;"><i class="bi bi-stop-circle"></i></button>
                          </div>
                        </div>
                      </div>
                      <div class="row mb-3">
                        <label class="col-sm-3 col-form-label">Tải lên file âm thanh khởi động:</label>
                        <div class="col-sm-9">
                          <div class="input-group">
                            <input class="form-control border-success" type="file" id="upload_Sound_Welcome" multiple> <!-- Thêm thuộc tính multiple -->
                            <button class="btn btn-success border-success" type="button" onclick="upload_File('upload_Sound_Welcome')">Tải Lên</button>
                            <button type="button" name="list_music_startup" id="list_music_startup" class="btn btn-warning border-success" title="Hiển thị danh sách bài hát trên hệ thống Local" onclick="list_audio_show_path('scan_Audio_Startup')">Danh Sách File Âm Thanh</button>
                          </div>
                        </div>
                      </div>
                      <div class="row mb-3">
                        <table id="show_mp3_sound_welcome" class="table table-bordered border-primary">
                          <thead>
                          </thead>
                          <tbody>
                          </tbody>
                        </table>
                </div>
                </div>
              </div>
            </div>
            </div>
			
            <div class="card accordion" id="accordion_button_media_player">
              <div class="card-body">
                <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_media_player" aria-expanded="false" aria-controls="collapse_button_media_player">
                  Media Player, Playlist, DLNA, Spotify Connect, Multiroom Audio, Ưu Tiên Nguồn Phát : <?php echo $Config['media_player']['active'] ? '<font color=green>&nbsp;Đang Bật</font>' : '<font color=red>&nbsp;Đang Tắt</font>'; ?>
                </h5>
                <div id="collapse_button_media_player" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#accordion_button_media_player" style="">
                 <div class="alert alert-success" role="alert"> <div class="card">
                    <div class="card-body">
                      <h5 class="card-title">Kích hoạt Media Player <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc Tắt Để kích hoạt sử dụng trình phát nhạc Media Player<br/>Khi được tắt sẽ không ra lệnh phát được Bài Hát, PodCast, Radio')"></i> :</h5>
                     <div class="alert alert-primary" role="alert"> <div class="row mb-3">
                        <label class="col-sm-3 col-form-label">Kích hoạt: </label>
                        <div class="col-sm-9">
                          <div class="form-switch">
                            <input class="form-check-input border-success" type="checkbox" name="media_player_active" id="media_player_active" <?php echo $Config['media_player']['active'] ? 'checked' : ''; ?>>
                          </div>
                        </div>
                      </div>
                      <div class="row mb-3">
                        <label class="col-sm-3 col-form-label">Cho Phép Đánh Thức Khi Đang Phát Media player <i class="bi bi-question-circle-fill" onclick="show_message('Lưu Ý: Tính năng này được bật có thể gây nhiễu Hotword tự động đánh thức, Nên tắt để tránh nhiễu tạp âm từ loa thu vào MIC')"></i>: </label>
                        <div class="col-sm-9">
                          <div class="form-switch">
                            <input class="form-check-input border-success" type="checkbox" name="wake_up_in_media_player" id="wake_up_in_media_player" <?php echo $Config['media_player']['wake_up_in_media_player'] ? 'checked' : ''; ?>>
                          </div>
                        </div>
                      </div>
                    </div>
                    </div>
                  </div>
				  
					<div class="card">
                    <div class="card-body">
                      <h5 class="card-title">DLNA (Digital Living Network Alliance) <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc Tắt Để kích hoạt sử dụng DLNA (Digital Living Network Alliance) trong mạng lan')"></i> :</h5>
                     <div class="alert alert-primary" role="alert"> 
                      <div class="row mb-3">
                        <label class="col-sm-3 col-form-label">DLNA Audio Renderer <i class="bi bi-question-circle-fill" onclick="show_message('Cho phép điện thoại hoặc ứng dụng DLNA gửi nhạc đến VBot. Chỉ nhận âm thanh và dùng chung bus ALSA vbot_aec_media với các nguồn ngoài. Cần cài renderer một lần trên Raspberry Pi; khởi động lại VBot sau khi đổi tùy chọn.')"></i>:</label>
                        <div class="col-sm-9">
                          <div class="form-switch">
                            <input class="form-check-input border-success" type="checkbox" name="dlna_renderer_active" id="dlna_renderer_active" <?php echo !empty($Config['media_player']['dlna_renderer']['active']) ? 'checked' : ''; ?>>
                          </div>
                          <div class="form-text">Cài một lần bằng lệnh: <code>cd /home/pi/VBot_Offline && sudo sh resource/dlna_renderer/install.sh</code>. Renderer xuất âm thanh qua route chung của VBot.</div>
                        </div>
                      </div>
                    </div>
                    </div>
                  </div>

                  <?php $spotify_connect_cfg = $Config['media_player']['spotify_connect'] ?? []; ?>
                  <div class="card">
                    <div class="card-body">
                      <h5 class="card-title">Spotify Connect (go-librespot) <i class="bi bi-question-circle-fill" onclick="show_message('Biến loa VBot thành thiết bị Spotify Connect trong mạng LAN (Yêu cầu tài khoản Spotify Premium; tài khoản Free hãy phát qua AirPlay hoặc Bluetooth).<br/>Âm thanh đi qua bus chung vbot_aec_media nên tự động hỗ trợ đồng bộ Multiroom Audio, khử vọng AEC3, Equalizer và hiệu ứng LED theo nhạc.')"></i> :</h5>
                      <div class="alert alert-primary" role="alert">
                        <div class="row mb-3">
                          <label class="col-sm-3 col-form-label">Kích hoạt Spotify Connect:</label>
                          <div class="col-sm-9">
                            <div class="form-switch">
                              <input class="form-check-input border-success" type="checkbox" name="spotify_connect_active" id="spotify_connect_active" <?php echo !empty($spotify_connect_cfg['active']) ? 'checked' : ''; ?>>
                            </div>
                            <div class="form-text"><span class="text-danger fw-semibold">Lưu ý: Yêu cầu tài khoản Spotify Premium</span> (tài khoản Spotify Free không hỗ trợ Spotify Connect, có thể phát qua AirPlay hoặc Bluetooth).<br/>Cài đặt một lần bằng lệnh: <code>cd /home/pi/VBot_Offline && sudo sh resource/spotify/install.sh</code>. Khởi động lại VBot sau khi bật/tắt hoặc đổi cấu hình.</div>
                          </div>
                        </div>
                        <div class="row mb-3">
                          <label class="col-sm-3 col-form-label" for="spotify_connect_device_name">Tên hiển thị trên Spotify:</label>
                          <div class="col-sm-9">
                            <input class="form-control border-success" type="text" maxlength="64" name="spotify_connect_device_name" id="spotify_connect_device_name" placeholder="Để trống = VBot - Tên định danh loa" value="<?php echo htmlspecialchars((string)($spotify_connect_cfg['device_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                          </div>
                        </div>
                        <div class="row mb-3">
                          <label class="col-sm-3 col-form-label" for="spotify_connect_bitrate">Chất lượng âm thanh (Bitrate):</label>
                          <div class="col-sm-3">
                            <?php $spotify_cfg_bitrate = intval($spotify_connect_cfg['bitrate'] ?? 320); ?>
                            <select class="form-select border-success" name="spotify_connect_bitrate" id="spotify_connect_bitrate">
                              <option value="320" <?php echo $spotify_cfg_bitrate === 320 ? 'selected' : ''; ?>>320 kbps (Cao nhất)</option>
                              <option value="160" <?php echo $spotify_cfg_bitrate === 160 ? 'selected' : ''; ?>>160 kbps (Tiêu chuẩn)</option>
                              <option value="96" <?php echo $spotify_cfg_bitrate === 96 ? 'selected' : ''; ?>>96 kbps (Tiết kiệm mạng)</option>
                            </select>
                          </div>
                          <label class="col-sm-3 col-form-label" for="spotify_connect_initial_volume">Âm lượng khởi tạo (%):</label>
                          <div class="col-sm-3">
                            <input class="form-control border-success" type="number" min="0" max="100" name="spotify_connect_initial_volume" id="spotify_connect_initial_volume" value="<?php echo intval($spotify_connect_cfg['initial_volume'] ?? 80); ?>">
                            <input type="hidden" name="spotify_connect_api_port" value="<?php echo intval($spotify_connect_cfg['api_port'] ?? 3678); ?>">
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>

					                  <div class="card">
                    <div class="card-body">
                      <h5 class="card-title">Multiroom Audio (Liên Kết Nhiều Loa, Phát Âm Thanh Đa Vùng) <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc Tắt Để kích hoạt sử dụng liên kết các loa VBot trong cùng mạng lan khi muốn phát Media âm thanh đa vùng thông qua mạng Wifi')"></i> :</h5>
                     <div class="alert alert-primary" role="alert"> <div class="row mb-3">
                        <label class="col-sm-3 col-form-label">Kích hoạt: </label>
                        <div class="col-sm-9">
                          <div class="form-switch">
                            <input class="form-check-input border-success" type="checkbox" name="multiroom_audio_active" id="multiroom_audio_active" <?php echo $Config['media_player']['multiroom_audio']['active'] ? 'checked' : ''; ?>>
                          </div>
                        </div>
                      </div>

                      <?php
                      $multiroom_audio_config = $Config['media_player']['multiroom_audio'] ?? [];
                      $multiroom_allowed_schemes = $multiroom_audio_config['allowed_url_schemes'] ?? ['http', 'https'];
                      if (!is_array($multiroom_allowed_schemes)) {
                        $multiroom_allowed_schemes = [$multiroom_allowed_schemes];
                      }

                      echo input_field('multiroom_audio_default_volume', 'Âm Lượng PCM Mặc Định', $multiroom_audio_config['default_volume'] ?? 90, 'required', 'number', '1', '0', '100', 'Âm lượng riêng của luồng PCM Multiroom, không thay đổi âm lượng tổng Lib.Volume của loa.', 'border-success');
                      ?>
                      <div class="row mb-3">
                        <label class="col-sm-3 col-form-label" for="multiroom_audio_default_muted">Tắt Tiếng Mặc Định:</label>
                        <div class="col-sm-9">
                          <div class="form-switch">
                            <input class="form-check-input border-success" type="checkbox" name="multiroom_audio_default_muted" id="multiroom_audio_default_muted" <?php echo !empty($multiroom_audio_config['default_muted']) ? 'checked' : ''; ?>>
                          </div>
                        </div>
                      </div>
                      <?php
                      echo input_field('multiroom_audio_allowed_url_schemes', 'Giao Thức URL Cho Phép', implode(', ', $multiroom_allowed_schemes), 'required', 'text', '', '', '', 'Nhập các giao thức cách nhau bằng dấu phẩy, ví dụ: http, https.', 'border-success');
                      echo input_field('multiroom_audio_url_timeout_seconds', 'Thời Gian Chờ URL (giây)', $multiroom_audio_config['url_timeout_seconds'] ?? 15, 'required', 'number', '0.1', '0', '', 'Thời gian chờ khi kết nối nguồn âm thanh URL; đặt 0 nếu không muốn giới hạn.', 'border-success');
                      ?>
                      <div class="row mb-3">
                        <label class="col-sm-3 col-form-label" for="multiroom_audio_url_reconnect">Tự Kết Nối Lại URL:</label>
                        <div class="col-sm-9">
                          <div class="form-switch">
                            <input class="form-check-input border-success" type="checkbox" name="multiroom_audio_url_reconnect" id="multiroom_audio_url_reconnect" <?php echo !array_key_exists('url_reconnect', $multiroom_audio_config) || !empty($multiroom_audio_config['url_reconnect']) ? 'checked' : ''; ?>>
                          </div>
                        </div>
                      </div>
                      <?php
                      echo '<details class="border rounded p-3 mt-3"><summary class="fw-semibold">Cấu hình nâng cao Audio Bridge (ALSA)</summary><div class="pt-3">';
                      echo input_field('multiroom_audio_local_playback_device', 'Thiết Bị Phát Âm Thanh Local', $multiroom_audio_config['local_playback_device'] ?? 'default', 'required', 'text', '', '', '', 'Thiết bị ALSA phát âm thanh trên chính loa này.', 'border-danger');
                      echo input_field('multiroom_audio_bridge_switch_delay_ms', 'Độ Trễ Chuyển Bridge (ms)', $multiroom_audio_config['bridge_switch_delay_ms'] ?? 80, 'required', 'number', '1', '0', '', 'Thời gian nghỉ khi Audio Bridge chuyển quyền capture giữa Local và Multiroom.', 'border-success');
                      echo input_field('multiroom_audio_alsa_capture_command', 'Lệnh Thu ALSA', $multiroom_audio_config['alsa_capture_command'] ?? 'arecord', 'required', 'text', '', '', '', 'Tên hoặc đường dẫn lệnh ALSA dùng để thu âm thanh.<br>Mặc định đặt là: arecord', 'border-danger');
                      echo input_field('multiroom_audio_alsa_playback_command', 'Lệnh Phát ALSA', $multiroom_audio_config['alsa_playback_command'] ?? 'aplay', 'required', 'text', '', '', '', 'Tên hoặc đường dẫn lệnh ALSA dùng để phát âm thanh.<br>Mặc định đặt là: aplay', 'border-danger');
                      echo '</div></details>';
                      ?>
                    </div>
                    </div>
                  </div>

                  <div class="card">
                    <div class="card-body">
                      <h5 class="card-title">PlayList (Danh Sách Phát) <i class="bi bi-question-circle-fill"></i> :</h5>
					  <div class="alert alert-primary" role="alert">
                      <?php
                      echo select_field('newspaper_play_mode', 'Chế Độ Phát Báo, Tin Tức', ['' => '-- Chọn Chế Độ --', 'random' => 'random (Ngẫu nhiên)', 'sequential' => 'sequential (Tuần tự)'], $Config['media_player']['play_list']['newspaper_play_mode'], []);
                      echo select_field('music_play_mode', 'Chế Độ Phát Nhạc', ['' => '-- Chọn Chế Độ --', 'random' => 'random (Ngẫu nhiên)', 'sequential' => 'sequential (Tuần tự)'], $Config['media_player']['play_list']['music_play_mode'], []);
					  echo select_field_bool('play_list_loop', 'Chế Độ Lặp Mặc Định Cho PlayList Cũ', ['' => '-- Chọn Chế Độ --', true => 'Lặp Lại PlayList', false => 'Chỉ 1 Lần'], $Config['media_player']['play_list']['loop'], []);
					  echo '<div class="alert alert-info py-2 mt-2 mb-0 small" role="alert"><i class="bi bi-info-circle"></i> Thiết lập này áp dụng cho PlayList.json, News_Paper.json hoặc dữ liệu PlayList không có cấu hình lặp riêng. Các PlayList được quản lý trong Media Player sẽ ưu tiên sử dụng chế độ lặp đã lưu riêng cho từng PlayList.</div>';
                      ?>
                    </div>
                  </div>
                  </div>
                  <div class="card">
                    <div class="card-body">
                      <h5 class="card-title">Đồng bộ trạng thái Media với Web UI <i class="bi bi-question-circle-fill" onclick="show_message('Chế độ đồng bộ này sẽ sử dụng giao tiếp qua API, nếu bạn tắt Kích Hoạt APi thì sẽ không đồng bộ được nhé')"></i> :</h5>
                     <div class="alert alert-primary" role="alert"> <div class="row mb-3">
                        <label class="col-sm-3 col-form-label">Kích hoạt <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc Tắt tự động đồng bộ khi truy cập vào Web UI')"></i> :</label>
                        <div class="col-sm-9">
                          <div class="form-switch">
                            <input class="form-check-input border-success" type="checkbox" name="media_sync_ui" id="media_sync_ui" <?php echo $Config['media_player']['media_sync_ui']['active'] ? 'checked' : ''; ?>>
                          </div>
                        </div>
                      </div>
                      <?php
                      echo input_field('media_sync_ui_delay_time', 'Thời gian trễ (giây)', htmlspecialchars((string)($Config['media_player']['media_sync_ui']['delay_time'] ?? 2)), 'required', 'number', '1', '1', '10', 'Thời gian mỗi lần đồng bộ (thường sẽ là 1, mỗi 1 giây sẽ tự động đồng bộ 1 lần)', 'border-success', '', '', '', '', '');
                      ?>
                    </div>
                  </div>
                  </div>
                  <div class="card">
                    <div class="card-body">
                      <h5 class="card-title">Ưu tiên nguồn phát/tìm kiếm Media <i class="bi bi-question-circle-fill" onclick="show_message('Ưu tiên nguồn tìm kiếm bài hát khi Bot xử lý dữ liệu. (xử lý lần lượt theo thứ tự khi nguồn trước đó không có kết quả)')"></i> :</h5>
                      <div class="alert alert-primary" role="alert"> 
					  <?php
						echo select_field(
							'music_source_priority1',
							'Top 1',
							['' => '-- Chọn Nguồn Phát --', 'music_local' => 'Music Local', 'zing_mp3' => 'ZingMP3', 'nhaccuatui' => 'NhacCuaTui - NCT', 'youtube' => 'Youtube', 'dev_custom_music' => 'DEV Custom Music'],
							isset($Config['media_player']['prioritize_music_source'][0]) ? $Config['media_player']['prioritize_music_source'][0] : '',
							[]
						);
						echo select_field(
							'music_source_priority2',
							'Top 2',
							['' => '-- Chọn Nguồn Phát --', 'music_local' => 'Music Local', 'zing_mp3' => 'ZingMP3', 'nhaccuatui' => 'NhacCuaTui - NCT', 'youtube' => 'Youtube', 'dev_custom_music' => 'DEV Custom Music'],
							isset($Config['media_player']['prioritize_music_source'][1]) ? $Config['media_player']['prioritize_music_source'][1] : '',
							[]
						);
						echo select_field(
							'music_source_priority3',
							'Top 3',
							['' => '-- Chọn Nguồn Phát --', 'music_local' => 'Music Local', 'zing_mp3' => 'ZingMP3', 'nhaccuatui' => 'NhacCuaTui - NCT', 'youtube' => 'Youtube', 'dev_custom_music' => 'DEV Custom Music'],
							isset($Config['media_player']['prioritize_music_source'][2]) ? $Config['media_player']['prioritize_music_source'][2] : '',
							[]
						);
						echo select_field(
							'music_source_priority4',
							'Top 4',
							['' => '-- Chọn Nguồn Phát --', 'music_local' => 'Music Local', 'zing_mp3' => 'ZingMP3', 'nhaccuatui' => 'NhacCuaTui - NCT', 'youtube' => 'Youtube', 'dev_custom_music' => 'DEV Custom Music'],
							isset($Config['media_player']['prioritize_music_source'][3]) ? $Config['media_player']['prioritize_music_source'][3] : '',
							[]
						);
						echo select_field(
							'music_source_priority5',
							'Top 5',
							['' => '-- Chọn Nguồn Phát --', 'music_local' => 'Music Local', 'zing_mp3' => 'ZingMP3', 'nhaccuatui' => 'NhacCuaTui - NCT', 'youtube' => 'Youtube', 'dev_custom_music' => 'DEV Custom Music'],
							isset($Config['media_player']['prioritize_music_source'][4]) ? $Config['media_player']['prioritize_music_source'][4] : '',
							[]
						);
                      ?>
                    </div>
                  </div>
                  </div>
                </div>
              </div>
            </div>
            </div>

            <div class="card accordion" id="accordion_speaker_eq">
                    <div class="card-body">
                      <div class="mb-3">
                        <h5 class="card-title accordion-button collapsed" data-bs-toggle="collapse" data-bs-target="#collapse_speaker_eq" role="button" aria-expanded="false" aria-controls="collapse_speaker_eq">EQ âm thanh loa — Equalizer: <font class="ms-2 <?= !empty($Config['media_player']['equalizer']['active'])?'text-success':'text-danger' ?>"><?= !empty($Config['media_player']['equalizer']['active'])?'Đang bật':'Đang tắt' ?></font></h5>
                      <div id="collapse_speaker_eq" class="accordion-collapse collapse">
                        <input type="hidden" name="speaker_eq_present" value="1">
                        <?php echo str_replace(' for="speaker_eq_active"', '', switch_field('speaker_eq_active','Bật EQ âm thanh phát ra loa',!empty($Config['media_player']['equalizer']['active']),'Bật/tắt EQ cho đường âm thanh chung. Điều chỉnh dải tần và quản lý mẫu tại trang chủ, bên dưới Media Player.')); ?>
                        <a href="index.php#speaker-eq-card" class="btn btn-outline-success btn-sm">Mở giao diện chỉnh EQ</a>
                      </div>
                      </div>
                    </div>
                  </div>


            <div class="card accordion" id="accordion_button_media_player_source">
              <div class="card-body">
                <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_media_player_source" aria-expanded="false" aria-controls="collapse_button_media_player_source">
                  Nguồn Phát: Nhạc, Youtube, ZingMP3, NCT, Radio, Kể Truyện, PodCast, Báo, Tin tức:
                </h5>
                <div id="collapse_button_media_player_source" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_media_player_source">
                 <div class="alert alert-success" role="alert">  <div class="card">
                    <div class="card-body">
                      <h5 class="card-title">Zing MP3:</h5>
					  <div class="alert alert-primary" role="alert">
                      <div class="row mb-3">
                        <label class="col-sm-3 col-form-label">Kích hoạt <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc Tắt sử dụng nguồn phát nhạc Zing MP3')"></i> :</label>
                        <div class="col-sm-9">
                          <div class="form-switch">
                            <input class="form-check-input border-success" type="checkbox" name="zing_mp3_active" id="zing_mp3_active" <?php echo $Config['media_player']['zing_mp3']['active'] ? 'checked' : ''; ?>>
                          </div>
                        </div>
                      </div>
                    </div>
                    </div>
                  </div>
                  <div class="card">
                    <div class="card-body">
                      <h5 class="card-title">NhacCuaTui - NCT:</h5>
					  <div class="alert alert-primary" role="alert">
                      <div class="row mb-3">
                        <label class="col-sm-3 col-form-label">Kích hoạt <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc Tắt sử dụng nguồn phát nhạc NhacCuaTui - NCT')"></i> :</label>
                        <div class="col-sm-9">
                          <div class="form-switch">
                            <input class="form-check-input border-success" type="checkbox" name="nhaccuatui_active" id="nhaccuatui_active" <?php echo $Config['media_player']['nhaccuatui']['active'] ? 'checked' : ''; ?>>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                  </div>
                  <div class="card">
                    <div class="card-body">
                      <h5 class="card-title">Youtube:</h5>
					  <div class="alert alert-primary" role="alert">
                      <div class="row mb-3">
                        <label class="col-sm-3 col-form-label">Kích hoạt <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc Tắt sử dụng nguồn phát nhạc Youtube')"></i> :</label>
                        <div class="col-sm-9">
                          <div class="form-switch">
                            <input class="form-check-input border-success" type="checkbox" name="youtube_active" id="youtube_active" <?php echo $Config['media_player']['youtube']['active'] ? 'checked' : ''; ?>>
                          </div>
                        </div>
                      </div>
                      <?php
                      echo input_field('youtube_google_apis_key', 'Youtube Google Apis Key', htmlspecialchars((string)($Config['media_player']['youtube']['google_apis_key'] ?? '')), 'readonly', 'text', '', '', '', '', 'border-danger', '', '', '', '', '');
                      $youtube_get_link_source = $Config['media_player']['youtube']['get_link_source'] ?? 'system';
                      echo select_field(
                        'youtube_get_link_source',
                        'Nguồn xử lý Link Youtube',
                        [
                          'system' => 'Hệ Thống VBot Xử Lý',
                          'dev_youtube_getlink' => 'Người Dùng Tự Code: Dev_Youtube_GetLink.py',
                        ],
                        $youtube_get_link_source,
                        [],
                        'Chọn bộ xử lý lấy Link/URL âm thanh Youtube: Hệ Thống VBot Xử Lý (mặc định) hoặc Dev_Youtube_GetLink.py Xử Lý (người dùng tự code tùy chỉnh).'
                      );
                      ?>
                    </div>
                  </div>
                  </div>
                  <div class="card">
                    <div class="card-body">
                      <h5 class="card-title">Music Local:</h5>
					  <div class="alert alert-primary" role="alert">
                      <div class="row mb-3">
                        <label class="col-sm-3 col-form-label">Kích hoạt <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc Tắt sử dụng nguồn phát nhạc Local')"></i> :</label>
                        <div class="col-sm-9">
                          <div class="form-switch">
                            <input class="form-check-input border-success" type="checkbox" name="music_local_active" id="music_local_active" <?php echo $Config['media_player']['music_local']['active'] ? 'checked' : ''; ?>>
                          </div>
                        </div>
                      </div>
                      <?php
                      echo input_field('music_local_path', 'Đường dẫn thư mục', htmlspecialchars((string)($Config['media_player']['music_local']['path'] ?? '')), 'readonly', 'text', '', '', '', '', 'border-danger', '', '', '', '', '');
                      echo input_field('music_local_minimum_threshold', 'Ngưỡng kết quả tối thiểu', htmlspecialchars((string)($Config['media_player']['music_local']['minimum_threshold'] ?? 0.6)), 'required', 'number', '0.01', '0.4', '0.9', '', 'border-success', '', '', '', '', '');
                      ?>
                      <?php
                      $allowed_formats_str = implode(", ", $Config['media_player']['music_local']['allowed_formats']);
                      ?>
                      <div class="row mb-3">
                        <label for="music_local_allowed_formats" class="col-sm-3 col-form-label" title="Định dạng âm thanh cho phép Bot tìm kiếm">Định dạng âm thanh được phép: </label>
                        <div class="col-sm-9">
                          <input required type="text" class="form-control border-success" name="music_local_allowed_formats" id="music_local_allowed_formats" value="<?php echo htmlspecialchars($allowed_formats_str); ?>">
                          <div class="invalid-feedback">Cần nhập các dạng đuôi tệp âm thanh để cho phép tìm kiếm</div>
                        </div>
                      </div>
                      <div class="row mb-3">
                        <label class="col-sm-3 col-form-label">Tải lên bài hát:</label>
                        <div class="col-sm-9">
                          <div class="input-group">
                            <input class="form-control border-success" type="file" id="upload_Music_Local" multiple> <!-- Thêm thuộc tính multiple -->
                            <button class="btn btn-success border-success" type="button" onclick="upload_File('upload_Music_Local')">Tải Lên</button>
                            <button type="button" name="list_music_local" id="list_music_local" class="btn btn-warning border-success" title="Hiển thị danh sách bài hát trên hệ thống Local" onclick="list_audio_show_path('scan_Music_Local')">Danh Sách Bài Hát</button>
                          </div>
                        </div>
                      </div>
                      <div class="row mb-3">
                        <table id="show_mp3_music_local" class="table table-bordered border-primary">
                          <thead>
                          </thead>
                          <tbody>
                          </tbody>
                        </table>
                      </div>
                    </div>
                  </div>
                  </div>

                  <div class="card">
                    <div class="card-body">
                      <h5 class="card-title">DEV Custom Music: Dev_Music.py <font color=red>(Người Dùng Tự Code)</font> <i class="bi bi-question-circle-fill" onclick="show_message('Người dùng sẽ tự code bổ sung thêm nguồn cung cấp dữ liệu nhạc, bài hát theo ý muốn, Bạn sẽ cần code ở file: Dev_Music.py')"></i> :</h5>
                      <div class="alert alert-primary" role="alert"> <div class="row mb-3">
                        <label class="col-sm-3 col-form-label">Kích hoạt <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc Tắt sử dụng nguồn phát nhạc do người dùng tự code, bạn sẽ cần code ở file: Dev_Music.py')"></i> :</label>
                        <div class="col-sm-9">
                          <div class="form-switch">
                            <input class="form-check-input border-success" type="checkbox" name="dev_custom_music_active" id="dev_custom_music_active" <?php echo $Config['media_player']['dev_custom_music']['active'] ? 'checked' : ''; ?>>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                  </div>

                  <div class="card">
                    <div class="card-body">
                      <h5 class="card-title">Đọc Truyện, Kể Truyện, PodCast:</h5>
					  <div class="alert alert-primary" role="alert">
                      <div class="row mb-3">
                        <label class="col-sm-3 col-form-label">Kích hoạt <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc Tắt sử dụng Đọc Truyện')"></i> :</label>
                        <div class="col-sm-9">
                          <div class="form-switch">
                            <input class="form-check-input border-success" type="checkbox" name="podcast_active" id="podcast_active" <?php echo $Config['media_player']['podcast']['active'] ? 'checked' : ''; ?>>
                          </div>
                        </div>
                      </div>
                      <div class="row mb-3">
                        <label class="col-sm-3 col-form-label">Cho phép dùng ưu tiên trợ lý ảo <i class="bi bi-question-circle-fill" onclick="show_message('Khi được Kích hoạt, sẽ sử dụng dữ liệu từ chế độ: Ưu tiên trợ lý ảo')"></i> :</label>
                        <div class="col-sm-9">
                          <div class="form-switch">
                            <input class="form-check-input border-success" type="checkbox" name="podcast_virtual_assistants_active" id="podcast_virtual_assistants_active" <?php echo $Config['media_player']['podcast']['allows_priority_use_of_virtual_assistants'] ? 'checked' : ''; ?>>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                  </div>

                  <div class="card">
                    <div class="card-body">
                      <h5 class="card-title">Đài, Radio:</h5>
					  <div class="alert alert-primary" role="alert">
                      <div class="row mb-3">
                        <label class="col-sm-3 col-form-label">Kích hoạt <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc tắt để kích hoạt sử dụng nguồn phát radio')"></i> :</label>
                        <div class="col-sm-9">
                          <div class="form-switch">
                            <input class="form-check-input border-success" type="checkbox" name="radio_active" id="radio_active" <?php echo $Config['media_player']['radio']['active'] ? 'checked' : ''; ?>>
                          </div>
                        </div>
                      </div>
                      <?php
                      $radio_data = $Config['media_player']['radio_data'];
                      ?>
                      <table class="table table-bordered border-primary" id="radio-table">
                        <thead>
                          <tr>
                            <th scope="col"><center><font color="red">Tên Đài</font></center></th>
                            <th scope="col"><center><font color="red">Link Đài</font></center></th>
                            <th scope="col"><center><font color="red">Hành Động</font></center></th>
                          </tr>
                        </thead>
                        <tbody>
						<?php foreach ($radio_data as $index => $radio) { ?>
						<tr id="radio-row-<?php echo $index; ?>">
						  <td>
							<input type="text" class="form-control border-success" name="radio_name_<?php echo $index; ?>" id="radio_name_<?php echo $index; ?>" value="<?php echo htmlspecialchars($radio['name']); ?>">
						  </td>
						<td>
							<select class="form-select border-warning" id="radio_select_<?php echo $index; ?>" style="display:none;" onchange="updateRadioLinkName('<?php echo $index; ?>', this)"></select>
						  <div class="input-group mb-3" id="link-group-<?php echo $index; ?>">
							<input type="text" class="form-control border-success" name="radio_link_<?php echo $index; ?>" id="radio_link_<?php echo $index; ?>" value="<?php echo htmlspecialchars($radio['link']); ?>">
							<button type="button" class="btn btn-primary" onclick="showRadioSelect('<?php echo $index; ?>', '<?php echo $HTML_VBot_Offline; ?>')">
							  <i class="bi bi-list-task"></i>
							</button>
						  </div>
						</td>
						  <td>
							<center>
							  <button type="button" class="btn btn-danger" onclick="delete_Dai_bao_Radio('<?php echo $index; ?>', '<?php echo htmlspecialchars($radio['name']); ?>')">
								<i class="bi bi-trash" type="button" title="Xóa đài: <?php echo htmlspecialchars($radio['name']); ?>"></i>
							  </button>
							</center>
						  </td>
						</tr>
						<?php } ?>
                        </tbody>
                      </table>
					  <?php
					  $radio_lits_newspaper_radio = htmlspecialchars($directory_path.'/includes/other_data/lits_newspaper_radio.json');
					  echo input_field('lits_newspaper_radio_radio', 'Đường Dẫn Tệp Dữ Liệu', $radio_lits_newspaper_radio, 'disabled', 'text', '', '', '', '', 'border-danger', '<i class="bi bi-eye"></i>', "readJSON_file_path('$radio_lits_newspaper_radio')", 'btn btn-success border-danger', 'onclick', '');
					  ?>
                      <center> <button type="button" class="btn btn-success rounded-pill" id="add-radio" onclick="addRadio()">Thêm Đài Mới</button></center>
                    </div>
                  </div>
                  </div>

                  <div class="card">
                    <div class="card-body">
                      <h5 class="card-title">
                        Đọc Báo, Tin Tức
                        <i class="bi bi-question-circle-fill"
                          onclick="show_message('Câu Lệnh: Ví dụ Các link/url báo được hỗ trợ:<br/><br>\
                            - https://podcast.tuoitre.vn<br>\
                            - https://vnexpress.net/podcast<br/>\
                            - https://vnexpress.net/podcast/vnexpress-hom-nay<br/>\
                            - https://vietnamnet.vn/podcast/ban-tin-thoi-su<br/>\
                            - https://baomoi.com/audio/thoi-su-3.epi<br/>\
                            - https://tienphong.vn/podcast/<br/>\
                            ')">
                        </i>:</h5>
					  <div class="alert alert-primary" role="alert">
                      <div class="row mb-3">
                        <label class="col-sm-3 col-form-label">Kích hoạt <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc tắt để kích hoạt sử dụng nguồn phát radio')"></i> :</label>
                        <div class="col-sm-9">
                          <div class="form-switch">
                            <input class="form-check-input border-success" type="checkbox" name="news_paper_active" id="news_paper_active" <?php echo $Config['media_player']['news_paper']['active'] ? 'checked' : ''; ?>>
                          </div>
                        </div>
                      </div>
                      <?php
                      // Get Dữ liệu newspaper từ cấu hình
                      $newspaper_data = $Config['media_player']['news_paper_data'];
                      ?>
                      <table class="table table-bordered border-primary" id="newspaper-table">
                        <thead>
                          <tr>
                            <th scope="col"><center><font color="red">Tên Báo</font></center></th>
                            <th scope="col"><center><font color="red">Link Báo</font></center></th>
                            <th scope="col"><center><font color="red">Hành Động</font></center></th>
                          </tr>
                        </thead>
                        <tbody>
                          <?php foreach ($newspaper_data as $index_newspaper => $newspaper) { ?>
                            <tr id="newspaper-row-<?php echo $index_newspaper; ?>">
                              <td>
                                <input type="text" class="form-control border-success" name="newspaper_name_<?php echo $index_newspaper; ?>" id="newspaper_name_<?php echo $index_newspaper; ?>" value="<?php echo htmlspecialchars($newspaper['name']); ?>">
                              </td>
						<td>
							<select class="form-select border-warning" id="newspaper_select_<?php echo $index_newspaper; ?>" style="display:none;" onchange="updateNewsPaperLinkName('<?php echo $index_newspaper; ?>', this)"></select>
						  <div class="input-group mb-3" id="newspaper-link-group-<?php echo $index_newspaper; ?>">
							<input type="text" class="form-control border-success" name="newspaper_link_<?php echo $index_newspaper; ?>" id="newspaper_link_<?php echo $index_newspaper; ?>" value="<?php echo htmlspecialchars($newspaper['link']); ?>">
							<button type="button" class="btn btn-primary" onclick="showNewsPaperSelect('<?php echo $index_newspaper; ?>', '<?php echo $HTML_VBot_Offline; ?>')">
							  <i class="bi bi-list-task"></i>
							</button>
						  </div>
						</td>
                              <td>
                                <center>
                                  <button type="button" class="btn btn-danger" onclick="delete_NewsPaper('<?php echo $index_newspaper; ?>', '<?php echo htmlspecialchars($newspaper['name']); ?>')">
                                    <i class="bi bi-trash" type="button" title="Xóa Báo, Tin Tức: <?php echo htmlspecialchars($newspaper['name']); ?>"></i>
                                  </button>
                                </center>
                              </td>
                            </tr>
                          <?php } ?>
                        </tbody>
                      </table>
					  <?php
					  $paper_lits_newspaper_radio = htmlspecialchars($directory_path.'/includes/other_data/lits_newspaper_radio.json');
					  echo input_field('lits_newspaper_radio_paper', 'Đường Dẫn Tệp Dữ Liệu', $paper_lits_newspaper_radio, 'disabled', 'text', '', '', '', '', 'border-danger', '<i class="bi bi-eye"></i>', "readJSON_file_path('$paper_lits_newspaper_radio')", 'btn btn-success border-danger', 'onclick', '');
					  ?>
                      <center> <button type="button" class="btn btn-success rounded-pill" id="add-newspaper" onclick="addNewsPaper()">Thêm Báo Mới</button></center>
                    </div>
                  </div>
                  </div>
                </div>
              </div>
            </div>
            </div>

            <div class="card accordion" id="accordion_button_virtual_assistant">
              <div class="card-body">
                <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_virtual_assistant" aria-expanded="false" aria-controls="collapse_button_virtual_assistant">
                  Cấu Hình Trợ Lý Ảo/Assistant:
				  <?php
					$options_assistant = [
						'default_assistant' => '<font color=green>Default</font>',
						'olli'   => '<font color=green>Olli Maika</font>',
						'google_gemini'   => '<font color=green>Gemini</font>',
						'groq_ai'   => '<font color=green>Groq AI</font>',
						'openai_compat' => '<font color=green>OpenAI-Compat</font>',
						'chat_gpt'   => '<font color=green>ChatGPT</font>',
						'zalo_assistant'   => '<font color=green>Zalo AI</font>',
						'dify_ai'   => '<font color=green>Dify AI</font>',
						'xiaozhi'   => '<font color=green>XiaoZhi</font>',
						'dev_ai_engine' => '<font color=green>Dev AI Engine</font>',
						'customize_developer_assistant'      => '<font color=green>Custom Assistant</font>'
					];
					$selected_assitant = $Config['virtual_assistant']['prioritize_virtual_assistants'][0] ?? null;
					if (isset($options_assistant[$selected_assitant])) {echo '&nbsp;'.$options_assistant[$selected_assitant];}
					?>
                </h5>
                <div id="collapse_button_virtual_assistant" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_virtual_assistant" style="">
                  <div class="card">
                    <div class="card-body">


                      <div class="row mb-3">
                        <div class="col-sm-3 col-form-label"><label for="assistant_style">Cách xưng hô và phong cách trả lời AI</label><?= vbotConfigHelpIcon('Áp dụng khi phòng chưa có hướng dẫn riêng. Ví dụ, xưng em, gọi người dùng là anh và trả lời ngắn gọn. Giọng đọc được chọn trong cấu hình TTS.') ?></div>
                        <div class="col-sm-9"><textarea class="form-control border-success" id="assistant_style" name="assistant_style" maxlength="500"><?= htmlspecialchars((string)($Config['assistant_profiles']['default']??''),ENT_QUOTES,'UTF-8') ?></textarea></div>
                      </div>
                      <div class="row mb-3">
                        <div class="col-sm-3 col-form-label"><label for="assistant_rooms">Cách trả lời AI theo phòng</label><?= vbotConfigHelpIcon('Mỗi dòng ghi Tên phòng = cách trả lời. Tên phòng phải trùng với tên đã gán trong Streaming Audio Server. Ví dụ, Phòng ngủ = Trả lời ngắn gọn. Phòng khác vẫn dùng phong cách mặc định.') ?></div>
                        <div class="col-sm-9"><textarea id="assistant_rooms" name="assistant_rooms" class="form-control border-success" maxlength="4000" placeholder="Phòng ngủ = Trả lời ngắn gọn"><?= htmlspecialchars(implode("\n",array_map(static function($k,$v){return $k.' = '.$v;},array_keys((array)($Config['assistant_profiles']['rooms']??[])),array_values((array)($Config['assistant_profiles']['rooms']??[])))),ENT_QUOTES,'UTF-8') ?></textarea></div>
                      </div>
                      <div class="row mb-3 alert alert-primary" role="alert">
                        <label class="col-sm-3 col-form-label">Kích Hoạt Cache Trợ Lý <i class="bi bi-question-circle-fill" onclick="show_message('Khi được bật hệ thống sẽ lấy dữ liệu từ cache trước đó để trả lời nếu cấu hỏi tương đồng với dữ liệu')"></i>: </label>
                        <div class="col-sm-9">
                          <div class="form-switch">
                            <input class="form-check-input border-success" type="checkbox" name="virtual_assistant_cache_active" id="virtual_assistant_cache_active" <?php echo $Config['virtual_assistant']['cache_active'] ? 'checked' : ''; ?>>
                          </div>
                        </div>
						
                      </div>
                      </div>
					<div class="card-body">
					<div class="alert alert-success" role="alert">
                      <h5 class="card-title">Ưu tiên trợ lý ảo:</h5>
                      <?php
                      //Get Ưu tiên Nguồn Phát
                      $virtual_assistant_priority = $Config['virtual_assistant']['prioritize_virtual_assistants'];
                      $assistant_options = [
                        "default_assistant" => "Default Assistant",
                        "olli" => "Olli Maika AI Assistant (Khuyến Nghị)",
                        "google_gemini" => "Google Gemini",
                        "groq_ai" => "Groq AI (Khuyên dùng)",
                        "openai_compat" => "OpenAI-Compatible: Ollama LAN / OpenRouter / vLLM",
                        "chat_gpt" => "Chat GPT",
                        "zalo_assistant" => "Zalo AI Assistant",
                        "dify_ai" => "Dify AI Assistant",
                        "xiaozhi" => "XiaoZhi AI (Khuyến Nghị)",
                        "dev_ai_engine" => "Dev Custom AI: Dev_AI_Engine.py (Người Dùng Tự Code AI + Tool)",
                        "customize_developer_assistant" => "DEV Custom Assistant: Dev_Assistant.py (Người Dùng Tự Code)"
                      ];
                      for ($i = 0; $i < 5; $i++) {
                        $label = "Top " . ($i + 1);
                        $select_name = "virtual_assistant_priority" . ($i + 1);
                        $selected_value = $virtual_assistant_priority[$i] ?? '';
                        echo '<div class="row mb-3">';
                        echo '<label for="' . $select_name . '" class="col-sm-3 col-form-label">' . $label . ':</label>';
                        echo '<div class="col-sm-9">';
                        echo '<select class="form-select border-success" name="' . $select_name . '" id="' . $select_name . '">';
                        echo '<option value="">-- Chọn Trợ Lý --</option>';
                        foreach ($assistant_options as $value => $label_option) {
                          $selected = ($selected_value === $value) ? "selected" : "";
                          echo '<option value="' . $value . '" ' . $selected . '>' . $label_option . '</option>';
                        }
                        echo '</select>';
                        echo '</div>';
                        echo '</div>';
                      }
                      ?>
                    </div>
                    </div>
                  </div>

                  <div class="card accordion" id="accordion_button_cfg_default_assistant">
                    <div class="card-body">
                      <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_cfg_default_assistant" aria-expanded="false" aria-controls="collapse_button_cfg_default_assistant">
                        Cấu Hình Trợ Lý => Default Assistant <i class="bi bi-question-circle-fill" onclick="show_message('Trợ lý ảo mang tên Default Assistant')"></i>:
						<?php echo $Config['virtual_assistant']['default_assistant']['active'] ? '<font color=green>&nbsp;Đang Bật</font>' : '<font color=red>&nbsp;Đang Tắt</font>'; ?></h5>
                      <div id="collapse_button_cfg_default_assistant" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_cfg_default_assistant">
					  <div class="alert alert-primary" role="alert">
                        <div class="row mb-3">
                          <label class="col-sm-3 col-form-label">Kích hoạt <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc tắt để kích hoạt sử dụng trợ lý ảo Default Assistant<br/>- Phiên ID Chat của trợ lý này sẽ được tạo mới mỗi khi chương trình VBot được khởi động')"></i> :</label>
                          <div class="col-sm-9">
                            <div class="form-switch">
                              <input class="form-check-input border-success" type="checkbox" name="default_assistant_active" id="default_assistant_active" <?php echo $Config['virtual_assistant']['default_assistant']['active'] ? 'checked' : ''; ?>>
                            </div>
                          </div>
                        </div>
                        <?php
                        echo input_field('default_assistant_time_out', 'Thời gian chờ (giây)', htmlspecialchars((string)($Config['virtual_assistant']['default_assistant']['time_out'] ?? 10)), 'required', 'number', '1', '5', '90', 'Thời gian chờ phản hồi tối đa (Giây)', 'border-success', '', '', '', '', '');
                        ?>
                        <div class="card-body">
                          <h5 class="card-title">Chuyển đổi thêm kết quả từ âm thanh thành văn bản (text) <i class="bi bi-question-circle-fill" onclick="show_message('Chuyển đổi này chỉ áp dụng với trợ lý ảo Default Assistant')"></i> :</h5>
                          <div class="row mb-3">
                            <label class="col-sm-3 col-form-label">Áp dụng với Chatbot <i class="bi bi-question-circle-fill" onclick="show_message('khi được tắt dữ liệu trả về sẽ là file âm thanh, khi được bật sẽ trả về dữ liệu là file âm thanh và văn bản (text)<br/>Cân nhắc khi được bật thời gian xử lý sẽ lâu hơn')"></i> :</label>
                            <div class="col-sm-9">
                              <div class="form-switch">
                                <input class="form-check-input border-success" type="checkbox" name="default_assistant_convert_audio_to_text_used_for_chatbox" id="default_assistant_convert_audio_to_text_used_for_chatbox" <?php echo $Config['virtual_assistant']['default_assistant']['convert_audio_to_text']['used_for_chatbox'] ? 'checked' : ''; ?>>
                              </div>
                            </div>
                          </div>
                          <div class="row mb-3">
                            <label class="col-sm-3 col-form-label">Áp dụng với Hệ thống, Console, Logs, Logs API <i class="bi bi-question-circle-fill" onclick="show_message('khi được tắt dữ liệu trả về sẽ là file âm thanh, khi được bật sẽ trả về dữ liệu là file âm thanh và văn bản (text)<br/>Cân nhắc khi được bật thời gian xử lý sẽ lâu hơn')"></i> :</label>
                            <div class="col-sm-9">
                              <div class="form-switch">
                                <input class="form-check-input border-success" type="checkbox" name="default_assistant_convert_audio_to_text_used_for_display_and_logs" id="default_assistant_convert_audio_to_text_used_for_display_and_logs" <?php echo $Config['virtual_assistant']['default_assistant']['convert_audio_to_text']['used_for_display_and_logs'] ? 'checked' : ''; ?>>
                              </div>
                            </div>
                          </div>
                        </div>
                      </div>
                      </div>
                    </div>
                  </div>

                  <div class="card accordion" id="accordion_button_cfg_zaloai_assistant">
                    <div class="card-body">
                      <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_cfg_zaloai_assistant" aria-expanded="false" aria-controls="collapse_button_cfg_zaloai_assistant">
                        Cấu Hình Trợ Lý => Zalo AI Assistant: <?php echo $Config['virtual_assistant']['zalo_assistant']['active'] ? '<font color=green>&nbsp;Đang Bật</font>' : '<font color=red>&nbsp;Đang Tắt</font>'; ?></h5>
                      <div id="collapse_button_cfg_zaloai_assistant" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_cfg_zaloai_assistant">
                       <div class="alert alert-info" role="alert"> <div class="row mb-3">
                          <label class="col-sm-3 col-form-label">Kích hoạt <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc tắt để kích hoạt sử dụng trợ lý ảo Zalo Assistant<br/>- Phiên ID Chat của trợ lý này sẽ được tạo mới mỗi khi chương trình VBot được khởi động')"></i> :</label>
                          <div class="col-sm-9">
                            <div class="form-switch">
                              <input class="form-check-input border-success" type="checkbox" name="zalo_assistant_active" id="zalo_assistant_active" <?php echo $Config['virtual_assistant']['zalo_assistant']['active'] ? 'checked' : ''; ?>>
                            </div>
                          </div>
                        </div>
                        <?php
                        echo input_field('zalo_assistant_time_out', 'Thời gian chờ (giây)', htmlspecialchars((string)($Config['virtual_assistant']['zalo_assistant']['time_out'] ?? 15)), 'required', 'number', '1', '5', '30', 'Thời gian chờ phản hồi tối đa (Giây)', 'border-success', '', '', '', '', '');
                        echo input_field('zalo_assistant_set_expiration_time', 'Đặt thời gian hết hạn Token (giây)', htmlspecialchars((string)($Config['virtual_assistant']['zalo_assistant']['set_expiration_time'] ?? 86400)), 'required', 'number', '1', '21600', '604800', 'Đặt thời gian hết hạn cho token trung bình đặt 1 ngày tham số tính bằng giây: 86400', 'border-success', '', '', '', '', '');
                        ?>
                      </div>
                    </div>
                    </div>
                  </div>

                  <div class="card accordion" id="accordion_button_cfg_olliai_assistant">
                    <div class="card-body">
                      <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_cfg_olliai_assistant" aria-expanded="false" aria-controls="collapse_button_cfg_olliai_assistant">
                        Cấu Hình Trợ Lý => Olli MaiKa AI Assistant <i class="bi bi-question-circle-fill" onclick="show_message('Bạn cần đăng ký tài khoản Trên APP: Maika để sử dụng<br/>- Có thể dùng địa chỉ Email hoặc SĐT đã được đăng ký để điền vào ô bên dưới')"></i>:
						<?php echo $Config['virtual_assistant']['olli']['active'] ? '<font color=green>&nbsp;Đang Bật</font>' : '<font color=red>&nbsp;Đang Tắt</font>'; ?></h5>
                      <div id="collapse_button_cfg_olliai_assistant" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_cfg_olliai_assistant">
                        <div class="alert alert-warning" role="alert"> <div class="row mb-3">
                          <label class="col-sm-3 col-form-label">Kích hoạt <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc tắt để kích hoạt sử dụng trợ lý ảo Olli AI Assistant')"></i> :</label>
                          <div class="col-sm-9">
                            <div class="form-switch">
                              <input class="form-check-input border-success" type="checkbox" name="olli_assistant_active" id="olli_assistant_active" <?php echo $Config['virtual_assistant']['olli']['active'] ? 'checked' : ''; ?>>
                            </div>
                          </div>
                        </div>
                        <?php
                        echo input_field('olli_assistant_username', 'Tài Khoản', htmlspecialchars((string)($Config['virtual_assistant']['olli']['username'] ?? '')), '', 'text', '', '', '', 'Tài Khoản Đăng Nhập được tạo Trên APP Maika<br/>- Có thể dùng địa chỉ Email hoặc SĐT đã được đăng ký', 'border-success', '', '', '', '', '');
                        echo input_field('olli_assistant_password', 'Mật Khẩu', htmlspecialchars((string)($Config['virtual_assistant']['olli']['password'] ?? '')), '', 'text', '', '', '', 'Mật Khẩu Đăng Nhập được tạo Trên APP Maika<br/>- Có thể dùng địa chỉ Email hoặc SĐT đã được đăng ký', 'border-success', '', '', '', '', '');
                        ?>
                        <div class="row mb-3"><label class="col-sm-3 col-form-label"></label>
                          <div class="col-sm-9">
                            <center><button class="btn btn-success border-success" type="button" onclick="check_info_login_olli()">Kiểm Tra Kết Nối</button></center>
                          </div>
                        </div>
                        <?php
                        echo select_field('olli_assistant_voice_name', 'Giọng Đọc <font color="red" size="6" title="Bắt Buộc Nhập">*</font>', ['vn_north' => 'Giọng Miền Bắc', 'vn_south' => 'Giọng Miền Nam'], $Config['virtual_assistant']['olli']['voice_name'], []);
                        echo input_field('olli_assistant_time_out', 'Thời gian chờ tối đa (giây)', htmlspecialchars((string)($Config['virtual_assistant']['olli']['time_out'] ?? 10)), 'required', 'number', '1', '5', '30', 'Thời gian chờ phản hồi tối đa (Giây)', 'border-success', '', '', '', '', '');
                        ?>
                        <div class="card-body">
                          <h5 class="card-title">Chuyển đổi thêm kết quả từ âm thanh thành văn bản (text) <i class="bi bi-question-circle-fill" onclick="show_message('Chuyển đổi này chỉ áp dụng với trợ lý ảo Olli AI Assistant')"></i> :</h5>
                          <div class="row mb-3">
                            <label class="col-sm-3 col-form-label">Áp dụng với Chatbot <i class="bi bi-question-circle-fill" onclick="show_message('khi được tắt dữ liệu trả về sẽ là file âm thanh, khi được bật sẽ trả về dữ liệu là file âm thanh và văn bản (text)<br/>Cân nhắc khi được bật thời gian xử lý sẽ lâu hơn')"></i> :</label>
                            <div class="col-sm-9">
                              <div class="form-switch">
                                <input class="form-check-input border-success" type="checkbox" name="olli_convert_audio_to_text_used_for_chatbox" id="olli_convert_audio_to_text_used_for_chatbox" <?php echo $Config['virtual_assistant']['olli']['convert_audio_to_text']['used_for_chatbox'] ? 'checked' : ''; ?>>
                              </div>
                            </div>
                          </div>
                          <div class="row mb-3">
                            <label class="col-sm-3 col-form-label">Áp dụng với Hệ thống, Console, Logs, Logs API <i class="bi bi-question-circle-fill" onclick="show_message('khi được tắt dữ liệu trả về sẽ là file âm thanh, khi được bật sẽ trả về dữ liệu là file âm thanh và văn bản (text)<br/>Cân nhắc khi được bật thời gian xử lý sẽ lâu hơn')"></i> :</label>
                            <div class="col-sm-9">
                              <div class="form-switch">
                                <input class="form-check-input border-success" type="checkbox" name="olli_convert_audio_to_text_used_for_display_and_logs" id="olli_convert_audio_to_text_used_for_display_and_logs" <?php echo $Config['virtual_assistant']['olli']['convert_audio_to_text']['used_for_display_and_logs'] ? 'checked' : ''; ?>>
                              </div>
                            </div>
                          </div>
                        </div>
                      </div>
                    </div>
                    </div>
                  </div>

                  <div class="card accordion" id="accordion_button_cfg_gemini_assistant">
                    <div class="card-body">
                      <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_cfg_gemini_assistant" aria-expanded="false" aria-controls="collapse_button_cfg_gemini_assistant">
                        Cấu Hình Trợ Lý => Google Gemini <i class="bi bi-question-circle-fill" onclick="show_message('Lấy Key/Api: <a href=\'https://aistudio.google.com/app/apikey\' target=\'_blank\'>https://aistudio.google.com/app/apikey</a> ')"></i>:
						<?php echo $Config['virtual_assistant']['google_gemini']['active'] ? '<font color=green>&nbsp;Đang Bật</font>' : '<font color=red>&nbsp;Đang Tắt</font>'; ?></h5>
                      <div id="collapse_button_cfg_gemini_assistant" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_cfg_gemini_assistant">
                        <div class="alert alert-primary" role="alert"> <div class="row mb-3">
                          <label class="col-sm-3 col-form-label">Kích hoạt <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc tắt để kích hoạt sử dụng trợ lý ảo Gemini')"></i> :</label>
                          <div class="col-sm-9">
                            <div class="form-switch">
                              <input class="form-check-input border-success" type="checkbox" name="google_gemini_active" id="google_gemini_active" <?php echo $Config['virtual_assistant']['google_gemini']['active'] ? 'checked' : ''; ?>>
                            </div>
                          </div>
                        </div>
                        <?php
                        $geminiRawKeys = $Config['virtual_assistant']['google_gemini']['api_key'] ?? [];
                        if (is_string($geminiRawKeys)) {
                          $geminiKeyList = array_values(array_filter(array_map('trim', explode("\n", $geminiRawKeys))));
                        } elseif (is_array($geminiRawKeys)) {
                          $geminiKeyList = array_values(array_filter(array_map('trim', $geminiRawKeys)));
                        } else {
                          $geminiKeyList = [];
                        }
                        $textareaContent_gemini = implode("\n", $geminiKeyList);
                        ?>
                        <div class="form-floating mb-3">
                          <textarea class="form-control border-success" placeholder="Api Keys Gemini, mỗi tài khoản 1 key, mỗi key 1 dòng" name="google_gemini_key" id="google_gemini_key" style="height: 140px;"><?php echo htmlspecialchars($textareaContent_gemini); ?></textarea>
                          <label for="google_gemini_key">Api Keys Gemini (Mỗi tài khoản = 1 key, 1 dòng - tự xoay vòng khi hết hạn mức ngày):</label>
                        </div>
                        <div class="form-floating mb-3">
                          <textarea readonly class="form-control border-danger" name="gemini_backlist_content" id="gemini_backlist_content" style="height: 110px;"></textarea>
                          <label for="gemini_backlist_content">Nội Dung Keys BackList Gemini | <?php echo htmlspecialchars((string)($Config['smart_config']['backlist_file_name'] ?? 'BackList.json')); ?>:</label>
                        </div>
                        <center class="mb-3">
                          <button type="button" class="btn btn-success rounded-pill" onclick="test_key_Gemini('xin chào')" title="Kiểm tra toàn bộ danh sách API Key Gemini"><i class="bi bi-check-circle"></i> Kiểm Tra Tất Cả Key</button>
                          <button type="button" class="btn btn-warning rounded-pill" onclick="changeBacklistValue('backlist->gemini->backlist_limit', '[]')" title="Làm mới nội dung gemini trong BackList"><i class="bi bi-recycle"></i> Clear BackList</button>
                          <button type="button" class="btn btn-primary rounded-pill" onclick="getBacklistData('backlist->gemini', 'gemini_backlist_content')" title="Tải lại nội dung gemini trong BackList"><i class="bi bi-arrow-repeat"></i> Re-Load BackList</button>
                        </center>
                        <?php
                        $gemini_model_list_json_file = $HTML_VBot_Offline . '/includes/other_data/gemini_model_list.json';
                        $selected_model = $Config['virtual_assistant']['google_gemini']['model_name'] ?? 'gemini-3.5-flash-lite';
                        if (strtolower(trim((string)$selected_model)) === 'gemini-2.5-flash-lite') {
                          $selected_model = 'gemini-3.5-flash-lite';
                        }
                        $selected_vision_model = $Config['virtual_assistant']['google_gemini']['vision_model_name'] ?? $selected_model;
                        if (trim((string)$selected_vision_model) === '' || strtolower(trim((string)$selected_vision_model)) === 'gemini-2.5-flash-lite') {
                          $selected_vision_model = 'gemini-3.5-flash-lite';
                        }
                        $selected_version = $Config['virtual_assistant']['google_gemini']['api_version'] ?? 'v1beta';
                        function renderSelectOrInput_Gemini($gemini_model_list_json_file, $id, $label, $data, $selectedValue, $placeholder = '', $withButton = false)
                        {
                          echo '<div class="row mb-3">';
                          echo '<label for="' . $id . '" class="col-sm-3 col-form-label">' . htmlspecialchars($label) . ':</label>';
                          echo '<div class="col-sm-9">';
                          if (is_array($data) && !empty($data)) {
                            //Select
                            if ($withButton) {
                              echo '<div class="input-group">';
                              echo '<select name="' . $id . '" id="' . $id . '" class="form-select border-danger" aria-label="Default select example">';
                              foreach ($data as $item) {
                                $selected = ($item == $selectedValue) ? ' selected' : '';
                                echo '<option value="' . htmlspecialchars($item) . '"' . $selected . '>' . htmlspecialchars($item) . '</option>';
                              }
                              echo '</select>';
                              echo '<button class="btn btn-primary border-danger" type="button" id="btn_' . $id . '" title="' . htmlspecialchars($gemini_model_list_json_file, ENT_QUOTES) . '" onclick="readJSON_file_path(\'' . addslashes($gemini_model_list_json_file) . '\')"><i class="bi bi-eye"></i></button>';
                              echo '<button class="btn btn-info border-danger" title="Cập nhật mới các Model của Gemini đang có" type="button" id="model_gemini_get" name="model_gemini_get" onclick="get_model_gemini()"><i class="bi bi-cloud-download"></i> <i class="bi bi-arrow-repeat"></i></button>';
                              echo '</div>';
                            } else {
                              echo '<select name="' . $id . '" id="' . $id . '" class="form-select border-danger" aria-label="Default select example">';
                              foreach ($data as $item) {
                                $selected = ($item == $selectedValue) ? ' selected' : '';
                                echo '<option value="' . htmlspecialchars($item) . '"' . $selected . '>' . htmlspecialchars($item) . '</option>';
                              }
                              echo '</select>';
                            }
                          } else {
                            //Input text
                            if ($withButton) {
                              echo '<div class="input-group">';
                              echo '<input class="form-control border-danger" type="text" name="' . $id . '" id="' . $id . '" placeholder="' . htmlspecialchars($placeholder) . '" value="' . htmlspecialchars($selectedValue) . '">';
                              echo '<button class="btn btn-primary border-danger" type="button" id="btn_' . $id . '" title="' . $gemini_model_list_json_file . '"><i class="bi bi-eye"></i></button>';
							  echo '<button class="btn btn-info border-danger" title="Cập nhật mới các Model của Gemini đang có" type="button" id="model_gemini_get" name="model_gemini_get" onclick="get_model_gemini()"><i class="bi bi-cloud-download"></i> <i class="bi bi-arrow-repeat"></i></button>';
                              echo '</div>';
                            } else {
                              echo '<input class="form-control border-danger" type="text" name="' . $id . '" id="' . $id . '" placeholder="' . htmlspecialchars($placeholder) . '" value="' . htmlspecialchars($selectedValue) . '">';
                            }
                          }
                          echo '</div></div>';
                        }
                        if (file_exists($gemini_model_list_json_file)) {
                          $data = json_decode(file_get_contents($gemini_model_list_json_file), true);
                          $geminiModels = is_array($data['gemini_models'] ?? null) ? array_values($data['gemini_models']) : [];
                          if ($selected_model !== '' && !in_array($selected_model, $geminiModels, true)) {
                            array_unshift($geminiModels, $selected_model);
                          }
                          $geminiVisionModels = is_array($data['gemini_models'] ?? null) ? array_values($data['gemini_models']) : [];
                          if ($selected_vision_model !== '' && !in_array($selected_vision_model, $geminiVisionModels, true)) {
                            array_unshift($geminiVisionModels, $selected_vision_model);
                          }
                          //Chỉ gemini_models_name mới có nút
                          renderSelectOrInput_Gemini($gemini_model_list_json_file, 'gemini_models_name', 'Mô Hình Gemini', $geminiModels, $selected_model, $selected_model, true);
                          renderSelectOrInput_Gemini($gemini_model_list_json_file, 'gemini_vision_model_name', 'Mô Hình Xử Lý Ảnh (Vision)', $geminiVisionModels, $selected_vision_model, $selected_vision_model);
                          renderSelectOrInput_Gemini($gemini_model_list_json_file, 'gemini_api_version', 'Phiên Bản API', $data['gemini_api_version'] ?? null, $selected_version, $selected_version);
                        } else {
                          $geminiVisionModels = array_values(array_unique([$selected_vision_model, 'gemini-3.5-flash-lite', 'gemini-flash-lite-latest', 'gemini-2.5-flash']));
                          renderSelectOrInput_Gemini($gemini_model_list_json_file, 'gemini_models_name', 'Mô Hình Gemini', null, $selected_model, $selected_model, true);
                          renderSelectOrInput_Gemini($gemini_model_list_json_file, 'gemini_vision_model_name', 'Mô Hình Xử Lý Ảnh (Vision)', $geminiVisionModels, $selected_vision_model, $selected_vision_model);
                          renderSelectOrInput_Gemini($gemini_model_list_json_file, 'gemini_api_version', 'Phiên Bản API', null, $selected_version, $selected_version);
                        }
                        echo input_field('google_gemini_time_out', 'Thời gian chờ (giây)', htmlspecialchars((string)($Config['virtual_assistant']['google_gemini']['time_out'] ?? 25)), 'required', 'number', '1', '5', '30', 'Thời gian chờ phản hồi tối đa (Giây)', 'border-success', '', '', '', '', '');
                        echo input_field('gemini_models_path_file', 'Đường dẫn tệp mô hình (Path Model)', htmlspecialchars($gemini_model_list_json_file), 'disabled', 'text', '', '', '', '', 'border-danger', '<i class="bi bi-eye"></i>', "readJSON_file_path('$gemini_model_list_json_file')", 'btn btn-success border-danger', 'onclick', '');
                        ?>
                      </div>
                    </div>
                  </div>
                  </div>

                  <?php
                    $groqAiCfg = (isset($Config['virtual_assistant']['groq_ai']) && is_array($Config['virtual_assistant']['groq_ai'])) ? $Config['virtual_assistant']['groq_ai'] : [];
                    $groqAiActive = !empty($groqAiCfg['active']);
                    $groqAiRawKeys = $groqAiCfg['api_key'] ?? [];
                    if (is_string($groqAiRawKeys)) {
                      $groqAiKeyList = array_values(array_filter(array_map('trim', explode("\n", $groqAiRawKeys))));
                    } elseif (is_array($groqAiRawKeys)) {
                      $groqAiKeyList = array_values(array_filter(array_map('trim', $groqAiRawKeys)));
                    } else {
                      $groqAiKeyList = [];
                    }
                    $textareaContent_groq_ai = implode("\n", $groqAiKeyList);
                    $groqAiModel = (string)($groqAiCfg['model_name'] ?? 'llama-3.3-70b-versatile');
                    $groqAiVisionModel = trim((string)($groqAiCfg['vision_model_name'] ?? 'meta-llama/llama-4-scout-17b-16e-instruct'));
                    if ($groqAiVisionModel === '') $groqAiVisionModel = 'meta-llama/llama-4-scout-17b-16e-instruct';
                    $groqAiUrl = (string)($groqAiCfg['api_url'] ?? 'https://api.groq.com/openai/v1/chat/completions');
                    $groqAiTimeout = intval($groqAiCfg['time_out'] ?? 10);
                    $groq_model_list_json_file = $HTML_VBot_Offline . '/includes/other_data/groq_model_list.json';
                    $groqModelList = [
                      'llama-3.3-70b-versatile',
                      'llama-3.1-8b-instant',
                      'meta-llama/llama-4-scout-17b-16e-instruct',
                      'qwen/qwen3-32b',
                    ];
                    if (file_exists($groq_model_list_json_file)) {
                      $groqJsonData = json_decode(file_get_contents($groq_model_list_json_file), true);
                      if (is_array($groqJsonData) && !empty($groqJsonData['groq_models']) && is_array($groqJsonData['groq_models'])) {
                        $groqModelList = array_values(array_unique(array_filter(array_map('strval', $groqJsonData['groq_models']))));
                      }
                    }
                    if ($groqAiModel !== '' && !in_array($groqAiModel, $groqModelList, true)) {
                      array_unshift($groqModelList, $groqAiModel);
                    }
                    $groqVisionModelList = [
                      'meta-llama/llama-4-scout-17b-16e-instruct',
                      'meta-llama/llama-4-maverick-17b-128e-instruct',
                    ];
                    foreach ($groqModelList as $gm) {
                      if (stripos($gm, 'llama-4') !== false || stripos($gm, 'vision') !== false) {
                        if (!in_array($gm, $groqVisionModelList, true)) {
                          $groqVisionModelList[] = $gm;
                        }
                      }
                    }
                    if ($groqAiVisionModel !== '' && !in_array($groqAiVisionModel, $groqVisionModelList, true)) {
                      array_unshift($groqVisionModelList, $groqAiVisionModel);
                    }
                  ?>
                  <div class="card accordion" id="accordion_button_cfg_groq_assistant">
                    <div class="card-body">
                      <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_cfg_groq_assistant" aria-expanded="false" aria-controls="collapse_button_cfg_groq_assistant">
                        Cấu Hình Trợ Lý => Groq AI <i class="bi bi-question-circle-fill" onclick="show_message('Lấy API Key miễn phí tại: <a href=\'https://console.groq.com/keys\' target=\'_blank\'>https://console.groq.com/keys</a><br/>Hỗ trợ nhập nhiều Key (mỗi Key 1 dòng); khi Key hết hạn mức sẽ tự lưu vào BackList.json và chuyển sang Key kế tiếp.')"></i>:
                        <?php echo $groqAiActive ? '<font color=green>&nbsp;Đang Bật</font>' : '<font color=red>&nbsp;Đang Tắt</font>'; ?></h5>
                      <div id="collapse_button_cfg_groq_assistant" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#accordion_button_cfg_groq_assistant">
                        <div class="alert alert-success" role="alert">
                          <div class="row mb-3">
                            <label class="col-sm-3 col-form-label">Kích hoạt <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc tắt để kích hoạt sử dụng Groq AI')"></i> :</label>
                            <div class="col-sm-9">
                              <div class="form-switch">
                                <input class="form-check-input border-success" type="checkbox" name="groq_ai_active" id="groq_ai_active" <?php echo $groqAiActive ? 'checked' : ''; ?>>
                              </div>
                            </div>
                          </div>
                          <div class="form-floating mb-3">
                            <textarea class="form-control border-success" placeholder="Api Keys Groq, mỗi Key tương ứng với 1 dòng" name="groq_ai_api_key" id="groq_ai_api_key" style="height: 150px;"><?php echo htmlspecialchars($textareaContent_groq_ai); ?></textarea>
                            <label for="groq_ai_api_key">Api Keys Groq (Mỗi tài khoản = 1 key, 1 dòng - tự xoay vòng khi hết hạn mức ngày):</label>
                          </div>
                          <div class="form-floating mb-3">
                            <textarea readonly class="form-control border-danger" name="groq_ai_backlist_content" id="groq_ai_backlist_content" style="height: 120px;"></textarea>
                            <label for="groq_ai_backlist_content">Nội Dung Keys BackList Groq | <?php echo htmlspecialchars((string)($Config['smart_config']['backlist_file_name'] ?? 'BackList.json')); ?>:</label>
                          </div>
                          <center class="mb-3">
                            <button type="button" class="btn btn-success rounded-pill" onclick="check_groq_quota()" title="Kiểm tra trạng thái & lượng lượt/token còn lại của tất cả Key Groq"><i class="bi bi-speedometer2"></i> Kiểm Tra Token &amp; Key</button>
                            <button type="button" class="btn btn-warning rounded-pill" onclick="changeBacklistValue('backlist->groq->backlist_limit', '[]')" title="Làm mới nội dung groq trong BackList"><i class="bi bi-recycle"></i> Clear BackList</button>
                            <button type="button" class="btn btn-primary rounded-pill" onclick="getBacklistData('backlist->groq', 'groq_ai_backlist_content')" title="Tải lại nội dung groq trong BackList"><i class="bi bi-arrow-repeat"></i> Re-Load BackList</button>
                          </center>
                          <div id="groq_quota_result_box" class="mb-3" style="display:none;"></div>
                          <div class="row mb-3">
                            <label for="groq_ai_model_name" class="col-sm-3 col-form-label">Mô Hình Groq AI:</label>
                            <div class="col-sm-9">
                              <div class="input-group">
                                <select class="form-select border-success" name="groq_ai_model_name" id="groq_ai_model_name">
                                  <?php
                                    foreach ($groqModelList as $mVal) {
                                      $sel = ($groqAiModel === $mVal) ? 'selected' : '';
                                      echo '<option value="' . htmlspecialchars($mVal) . '" ' . $sel . '>' . htmlspecialchars($mVal) . '</option>';
                                    }
                                  ?>
                                </select>
                                <button class="btn btn-primary border-danger" type="button" id="btn_groq_ai_model_name" title="<?php echo htmlspecialchars($groq_model_list_json_file, ENT_QUOTES); ?>" onclick="readJSON_file_path('<?php echo addslashes($groq_model_list_json_file); ?>')"><i class="bi bi-eye"></i></button>
                                <button class="btn btn-info border-danger" title="Cập nhật mới các Model của Groq AI đang có" type="button" id="model_groq_get" name="model_groq_get" onclick="get_model_groq()"><i class="bi bi-cloud-download"></i> <i class="bi bi-arrow-repeat"></i></button>
                              </div>
                            </div>
                          </div>
                          <div class="row mb-3">
                            <label for="groq_ai_vision_model_name" class="col-sm-3 col-form-label">Mô Hình Xử Lý Ảnh (Vision) <i class="bi bi-question-circle-fill" onclick="show_message('Mô hình đa phương thức dùng cho VBot Vision (chụp và phân tích ảnh camera) khi đang chọn Groq AI. Mặc định: meta-llama/llama-4-scout-17b-16e-instruct.')"></i>:</label>
                            <div class="col-sm-9">
                              <select class="form-select border-success" name="groq_ai_vision_model_name" id="groq_ai_vision_model_name">
                                <?php
                                  foreach ($groqVisionModelList as $vmVal) {
                                    $vSel = ($groqAiVisionModel === $vmVal) ? 'selected' : '';
                                    echo '<option value="' . htmlspecialchars($vmVal) . '" ' . $vSel . '>' . htmlspecialchars($vmVal) . '</option>';
                                  }
                                ?>
                              </select>
                            </div>
                          </div>
                          <?php
                            echo input_field('groq_ai_url', 'URL API Groq', htmlspecialchars($groqAiUrl), 'required', 'text', '', '', '', 'Mặc định: https://api.groq.com/openai/v1/chat/completions', 'border-success', '', '', '', '', '');
                            echo input_field('groq_ai_time_out', 'Thời gian chờ (giây)', htmlspecialchars($groqAiTimeout), 'required', 'number', '1', '3', '30', 'Thời gian chờ phản hồi tối đa (Giây)', 'border-success', '', '', '', '', '');
                            echo input_field('groq_models_path_file', 'Đường dẫn tệp mô hình (Path Model)', htmlspecialchars($groq_model_list_json_file), 'disabled', 'text', '', '', '', '', 'border-danger', '<i class="bi bi-eye"></i>', "readJSON_file_path('$groq_model_list_json_file')", 'btn btn-success border-danger', 'onclick', '');
                          ?>
                        </div>
                      </div>
                    </div>
                  </div>

                  <?php
                    $oaiCompatCfg = (isset($Config['virtual_assistant']['openai_compat']) && is_array($Config['virtual_assistant']['openai_compat'])) ? $Config['virtual_assistant']['openai_compat'] : [];
                    $oaiCompatActive = !empty($oaiCompatCfg['active']);
                    $oaiCompatRawKeys = $oaiCompatCfg['api_key'] ?? [];
                    if (is_string($oaiCompatRawKeys)) {
                      $oaiCompatKeyList = array_values(array_filter(array_map('trim', explode("\n", $oaiCompatRawKeys))));
                    } elseif (is_array($oaiCompatRawKeys)) {
                      $oaiCompatKeyList = array_values(array_filter(array_map('trim', $oaiCompatRawKeys)));
                    } else {
                      $oaiCompatKeyList = [];
                    }
                    $textareaContent_oai_compat = implode("\n", $oaiCompatKeyList);
                    $oaiCompatModel = trim((string)($oaiCompatCfg['model_name'] ?? '')) ?: 'qwen2.5:7b';
                    $oaiCompatVisionModel = trim((string)($oaiCompatCfg['vision_model_name'] ?? ''));
                    $oaiCompatUrl = trim((string)($oaiCompatCfg['api_url'] ?? '')) ?: 'http://192.168.1.10:11434/v1/chat/completions';
                    $oaiCompatTimeout = max(3, min(30, intval($oaiCompatCfg['time_out'] ?? 20) ?: 20));
                  ?>
                  <div class="card accordion" id="accordion_button_cfg_openai_compat_assistant">
                    <div class="card-body">
                      <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_cfg_openai_compat_assistant" aria-expanded="false" aria-controls="collapse_button_cfg_openai_compat_assistant">
                        Cấu Hình Trợ Lý => OpenAI-Compatible (Ollama LAN / OpenRouter) <i class="bi bi-question-circle-fill" onclick="show_message('Kết nối tới mọi máy chủ chuẩn OpenAI Chat Completions: <b>Ollama / LM Studio / vLLM</b> chạy nội bộ trên PC/NAS (để trống API Key, 100% offline không giới hạn token) hoặc <b>OpenRouter / Cerebras / DeepSeek</b> (nhập API Key).')"></i>:
                        <?php echo $oaiCompatActive ? '<font color=green>&nbsp;Đang Bật</font>' : '<font color=red>&nbsp;Đang Tắt</font>'; ?></h5>
                      <div id="collapse_button_cfg_openai_compat_assistant" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#accordion_button_cfg_openai_compat_assistant">
                        <div class="alert alert-info" role="alert">
                          <div class="row mb-3">
                            <label class="col-sm-3 col-form-label">Kích hoạt:</label>
                            <div class="col-sm-9">
                              <div class="form-switch">
                                <input class="form-check-input border-success" type="checkbox" name="openai_compat_active" id="openai_compat_active" <?php echo $oaiCompatActive ? 'checked' : ''; ?>>
                              </div>
                            </div>
                          </div>
                          <div class="row mb-3">
                            <div class="col-sm-3 col-form-label"><label for="ai_compat_only">Chỉ dùng OpenAI Compatible cho AI Engine</label><?= vbotConfigHelpIcon('Bật để AI Engine chỉ dùng máy chủ tương thích OpenAI, ví dụ Ollama trong mạng nội bộ. Hãy bật và cấu hình nguồn này trước. Nếu máy chủ không phản hồi, VBot sẽ không chuyển sang nhà cung cấp AI khác.') ?></div>
                            <div class="col-sm-9"><div class="form-switch"><input class="form-check-input border-success" type="checkbox" id="ai_compat_only" name="ai_compat_only" <?= !empty($Config['ai_compat_only']) ? 'checked' : '' ?>></div></div>
                          </div>
                          <?php
                            echo input_field('openai_compat_url', 'URL API (Chat Completions)', htmlspecialchars($oaiCompatUrl), '', 'text', '', '', '', 'Vd Ollama: http://192.168.1.10:11434/v1/chat/completions', 'border-success', '', '', '', '', '');
                            echo input_field('openai_compat_model_name', 'Tên Mô Hình (Model)', htmlspecialchars($oaiCompatModel), '', 'text', '', '', '', 'Vd: qwen2.5:7b, llama3.2, deepseek-chat...', 'border-success', '', '', '', '', '');
                            echo input_field('openai_compat_vision_model_name', 'Mô Hình Xử Lý Ảnh (tùy chọn)', htmlspecialchars($oaiCompatVisionModel), '', 'text', '', '', '', 'Để trống nếu dùng model chính hoặc dự phòng Groq/Gemini', 'border-info', '', '', '', '', '');
                            echo input_field('openai_compat_time_out', 'Thời gian chờ (giây)', htmlspecialchars($oaiCompatTimeout), '', 'number', '1', '3', '30', 'Thời gian chờ tối đa (Giây)', 'border-success', '', '', '', '', '');
                          ?>
                          <div class="form-floating mb-2">
                            <textarea class="form-control border-success" placeholder="Để trống nếu dùng Ollama / LM Studio nội bộ" name="openai_compat_api_key" id="openai_compat_api_key" style="height: 90px;"><?php echo htmlspecialchars($textareaContent_oai_compat); ?></textarea>
                            <label for="openai_compat_api_key">API Key (để trống nếu dùng Ollama/LM Studio LAN; mỗi key 1 dòng nếu dùng OpenRouter/Cerebras):</label>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>

                  <div class="card accordion" id="accordion_button_cfg_chatgpt_assistant">
                    <div class="card-body">
                      <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_cfg_chatgpt_assistant" aria-expanded="false" aria-controls="collapse_button_cfg_chatgpt_assistant">
                        Cấu Hình Trợ Lý => Chat GPT: <?php echo $Config['virtual_assistant']['chat_gpt']['active'] ? '<font color=green>&nbsp;Đang Bật</font>' : '<font color=red>&nbsp;Đang Tắt</font>'; ?></h5>
                      <div id="collapse_button_cfg_chatgpt_assistant" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_cfg_chatgpt_assistant">
                        <div class="alert alert-info" role="alert"> <div class="row mb-3">
                          <label class="col-sm-3 col-form-label">Kích hoạt <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc tắt để kích hoạt sử dụng trợ lý ảo Chat GPT')"></i> :</label>
                          <div class="col-sm-9">
                            <div class="form-switch">
                              <input class="form-check-input border-success" type="checkbox" name="chat_gpt_active" id="chat_gpt_active" <?php echo $Config['virtual_assistant']['chat_gpt']['active'] ? 'checked' : ''; ?>>
                            </div>
                          </div>
                        </div>
                        <?php
                        echo input_field('chat_gpt_key', 'Api Keys', htmlspecialchars((string)($Config['virtual_assistant']['chat_gpt']['key_chat_gpt'] ?? '')), '', 'text', '', '', '', '<font color="red" size="6" title="Bắt Buộc Nhập">*</font>', 'border-success', 'Kiểm Tra', "test_key_ChatGPT('Chào bạn, bạn tên là gì')", 'btn btn-success border-success', 'onclick', '');
						$model_file = $HTML_VBot_Offline.'/includes/other_data/chatgpt_model_list.json';
						$model_options = ['' => '-- Chọn Model --'];
						if (file_exists($model_file)) {
							$json_data = file_get_contents($model_file);
							$models = json_decode($json_data, true);
							if (isset($models['chatgpt_models']) && is_array($models['chatgpt_models'])) {
								foreach ($models['chatgpt_models'] as $model) {
									$model_options[$model] = $model;
								}
							}
						}
						echo select_field('chat_gpt_model', 'Model', $model_options, $Config['virtual_assistant']['chat_gpt']['model'], []);
                        echo input_field('chat_gpt_role_system_content', 'Role System Content', htmlspecialchars((string)($Config['virtual_assistant']['chat_gpt']['role_system_content'] ?? '')), '', 'text', '', '', '', 'Thiết lập hành vi mong muốn của Chat GPT trong cuộc trò chuyện, gán GPT như 1 trợ lý, người, vật, v..v...! làm cho trải nghiệm người dùng phù hợp với mục đích cụ thể của bạn.', 'border-success', '', '', '', '', '');
                        echo input_field('chat_gpt_url_api', 'URL API', htmlspecialchars((string)($Config['virtual_assistant']['chat_gpt']['url_api'] ?? '')), '', 'text', '', '', '', '- Hỗ trợ với URL API và API KEY của bên thứ 3<br/><br/>hoặc URL Mặc Định của ChatGPT và Key của ChatGPT: <b>https://api.openai.com/v1/chat/completions</b>', 'border-danger', '', '', '', '', '');
                        echo input_field('chat_gpt_time_out', 'Thời gian chờ (giây)', htmlspecialchars((string)($Config['virtual_assistant']['chat_gpt']['time_out'] ?? '')), '', 'number', '1', '5', '30', 'Thời gian chờ phản hồi tối đa (Giây)', 'border-success', '', '', '', '', '');
						echo input_field('chat_gpt_models_path_file', 'Đường dẫn tệp mô hình (Path Model)', htmlspecialchars($model_file), 'disabled', 'text', '', '', '', '', 'border-danger', '<i class="bi bi-eye"></i>', "readJSON_file_path('$model_file')", 'btn btn-success border-danger', 'onclick', '');
                        ?>
                      </div>
                    </div>
                  </div>
                  </div>

                  <div class="card accordion" id="accordion_button_cfg_difyai_assistant">
                    <div class="card-body">
                      <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_cfg_difyai_assistant" aria-expanded="false" aria-controls="collapse_button_cfg_difyai_assistant">
                        Cấu Hình Trợ Lý => Difi.ai | <a href="https://cloud.dify.ai" target="_blank">cloud.dify.ai</a>: <?php echo $Config['virtual_assistant']['dify_ai']['active'] ? '<font color=green>&nbsp;Đang Bật</font>' : '<font color=red>&nbsp;Đang Tắt</font>'; ?></h5>
                      <div id="collapse_button_cfg_difyai_assistant" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_cfg_difyai_assistant">
                        <div class="alert alert-warning" role="alert"> <div class="row mb-3">
                          <label class="col-sm-3 col-form-label">Kích hoạt <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc tắt để kích hoạt sử dụng Dify AI ')"></i> :</label>
                          <div class="col-sm-9">
                            <div class="form-switch">
                              <input class="form-check-input border-success" type="checkbox" name="dify_ai_active" id="dify_ai_active" <?php echo $Config['virtual_assistant']['dify_ai']['active'] ? 'checked' : ''; ?>>
                            </div>
                          </div>
                        </div>
                        <div class="row mb-3">
                          <label class="col-sm-3 col-form-label">Giữ Phiên Chat Session <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc tắt để lưu trữ ID phiên cho các lần hỏi đáp tiếp theo<br/><br/>- Phiên sẽ được làm mới mỗi khi chương trình VBot được khởi chạy')"></i> :</label>
                          <div class="col-sm-9">
                            <div class="form-switch">
                              <input class="form-check-input border-success" type="checkbox" name="dify_ai_session_chat" id="dify_ai_session_chat" <?php echo $Config['virtual_assistant']['dify_ai']['session_chat_conversation'] ? 'checked' : ''; ?>>
                            </div>
                          </div>
                        </div>
                        <?php
                        echo input_field('dify_ai_key', 'Api Keys', htmlspecialchars((string)($Config['virtual_assistant']['dify_ai']['api_key'] ?? '')), '', 'text', '', '', '', '<font color="red" size="6" title="Bắt Buộc Nhập">*</font>', 'border-success', 'Kiểm Tra', "test_key_difyAI()", 'btn btn-success border-success', 'onclick', '');
                        echo input_field('dify_ai_user_id', 'User ID', htmlspecialchars((string)($Config['virtual_assistant']['dify_ai']['user_id'] ?? '')), '', 'text', '', '', '', 'Mã định danh người dùng, được sử dụng để xác định danh tính của người dùng cuối để truy xuất và thống kê. Phải được nhà phát triển xác định duy nhất trong ứng dụng, <br/>- Có thể thay thành bất kỳ tên nào bạn muốn', 'border-success', '', '', '', '', '');
                        echo input_field('dify_ai_time_out', 'Thời gian chờ tối đa (giây)', htmlspecialchars((string)($Config['virtual_assistant']['dify_ai']['time_out'] ?? '')), '', 'number', '1', '5', '30', 'Thời gian chờ phản hồi tối đa (Giây)', 'border-success', '', '', '', '', '');
                        ?>
                      </div>
                    </div>
                  </div>
                  </div>

                  <div class="card accordion" id="accordion_button_cfg_devassistant_assistant">
                    <div class="card-body">
                      <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_cfg_devassistant_assistant" aria-expanded="false" aria-controls="collapse_button_cfg_devassistant_assistant">
                        Cấu Hình Trợ Lý => DEV Assistant: Dev_Assistant.py <font color=red>(Custom Assistant, Người dùng tự code)</font> <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc tắt để kích hoạt sử dụng Custom Assistant, Người dùng tự code trợ lý ảo, tùy biến hoặc sử dụng theo nhu cầu riêng ở tệp <b>Dev_Assistant.py</b>, nếu sử dụng hãy kích hoạt và chọn ưu tiên trợ lý ảo này')"></i>:
						<?php echo $Config['virtual_assistant']['customize_developer_assistant']['active'] ? '<font color=green>&nbsp;Đang Bật</font>' : '<font color=red>&nbsp;Đang Tắt</font>'; ?></h5>
                      <div id="collapse_button_cfg_devassistant_assistant" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_cfg_devassistant_assistant">
                        <div class="alert alert-primary" role="alert"> <div class="row mb-3">
                          <label class="col-sm-3 col-form-label">Kích hoạt <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc tắt để kích hoạt sử dụng Custom Assistant, Người dùng tự code trợ lý ảo, tùy biến hoặc sử dụng theo nhu cầu riêng ở tệp <b>Dev_Assistant.py</b>, nếu sử dụng hãy kích hoạt và chọn ưu tiên trợ lý ảo này')"></i> :</label>
                          <div class="col-sm-9">
                            <div class="form-switch">
                              <input class="form-check-input border-success" type="checkbox" name="customize_developer_assistant_active" id="customize_developer_assistant_active" <?php echo $Config['virtual_assistant']['customize_developer_assistant']['active'] ? 'checked' : ''; ?>>
                            </div>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                  </div>
                </div>
              </div>
            </div>

            <div class="card accordion" id="accordion_button_xiaozhiai">
              <div class="card-body">
                <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_xiaozhiai" aria-expanded="false" aria-controls="collapse_button_xiaozhiai">
                  Cấu Hình Bot/Trợ Lý XiaoZhi AI (Hoặc Dùng Các Server Khác Tương Tự): <?php echo $Config['xiaozhi']['active'] ? '<font color=green>&nbsp;Đang Bật</font>' : '<font color=red>&nbsp;Đang Tắt</font>'; ?></h5>
                <div id="collapse_button_xiaozhiai" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_xiaozhiai">
				<div class="alert alert-success" role="alert">
                  <?php
                  echo "<div class='row mb-3'>
					  <label class='col-sm-3 col-form-label'>Kích hoạt 
						<i class='bi bi-question-circle-fill' onclick=\"show_message('Bật hoặc tắt để kích hoạt sử dụng XiaoZhi AI')\"></i> :
					  </label>
					  <div class='col-sm-9'>
						<div class='form-switch'>
						  <input class='form-check-input border-success' type='checkbox' name='xiaozhi_ai_active' id='xiaozhi_ai_active' " . (!empty($Config['xiaozhi']['active']) ? 'checked' : '') . ">
						</div></div></div>";
                  echo "<div class='row mb-3'>
					  <label class='col-sm-3 col-form-label'>MCP VBot System Control 
						<i class='bi bi-question-circle-fill' onclick=\"show_message('Bật hoặc tắt để kích hoạt sử dụng XiaoZhi tương tác ngược với hệ thống và chức năng của VBot thông qua MCP Có Sẵn Của VBot, <a href=XiaoZhi_MCP.php>Vào Trang Quản Lý MCP Và Hướng Dẫn</a>')\"></i> :
					  </label>
					  <div class='col-sm-9'>
						<div class='form-switch'>
						  <input class='form-check-input border-success' type='checkbox' name='xiaozhi_ai_mcp_system' id='xiaozhi_ai_mcp_system' " . (!empty($Config['xiaozhi']['mcp_system_control']) ? 'checked' : '') . ">
						</div></div></div>";
                  echo input_field('xiaozhi_ota_version_url', 'Link/URL OTA Server', $Config['xiaozhi']['system_options']['network']['ota_version_url'] ?? '', '', 'text', '', '', '', "Nhập địa chỉ Link/URL OTA của Server cần kết nối, Ví dụ: https://api.tenclass.net/xiaozhi/ota/<br/>Trang Chủ Liên Kết Thiết Bị: - https://xiaozhi.me/<hr/> Hoặc OTA Server: https://vietbot.vn/ota/ Trang Chủ: https://vietbot.vn/ ");
                  echo select_field('xiaozhi_start_the_protocol', 'Giao Thức Kết Nối', ['websocket' => 'WebSocket', 'udp' => 'UDP + MQTT (Chưa được hỗ trợ)'], $Config['xiaozhi']['start_the_protocol'] ?? 'websocket', ['udp']);
                  echo "<div class='row mb-3'>
					  <label class='col-sm-3 col-form-label'>Tự Động Kết Nối Lại
						<i class='bi bi-question-circle-fill' onclick=\"show_message('Cho phép WebSocket XiaoZhi tự kết nối lại sau khi mất kết nối, Nên tắt để tránh spam hoặc tránh bị máy chủ chặn, làm nghẽn Máy chủ. Hệ toohoogns tự động kết nối lại khi được sử dụng')\"></i> :
					  </label>
					  <div class='col-sm-9'><div class='form-switch'>
						<input class='form-check-input border-success' type='checkbox' name='xiaozhi_auto_reconnect' id='xiaozhi_auto_reconnect' " . (!empty($Config['xiaozhi']['auto_reconnect']) ? 'checked' : '') . ">
					  </div></div></div>";
                  echo select_field('xiaozhi_assistant_input_mode', 'Dạng Dữ Liệu Gửi Lên Máy Chủ', ['audio' => 'Audio PCM đã xử lý Gain/Noise', 'text' => 'Văn Bản, Text', 'auto' => 'Tự Động Theo Độ Dài Văn Bản'], $Config['xiaozhi']['assistant_input_mode'] ?? 'audio');
                  echo input_field('xiaozhi_assistant_text_max_length', 'Giới Hạn Ký Tự Khi Gửi Text', $Config['xiaozhi']['assistant_text_max_length'] ?? 12, '', 'number', '1', '1', '10000', 'Ở chế độ tự động, câu dài hơn giới hạn này sẽ dùng âm thanh PCM. Nếu không có PCM hợp lệ, VBot dừng yêu cầu.', 'border-success', '', '', '', '', '');
                  echo input_field('xiaozhi_assistant_pcm_frame_delay_ms', 'Độ Trễ Gửi Mỗi Frame PCM (ms)', $Config['xiaozhi']['assistant_pcm_frame_delay_ms'] ?? 5, '', 'number', '0.1', '0', '60', 'Protocol v1: mỗi frame Opus được gửi riêng; 5ms nhanh và ổn định, 0ms là nhanh nhất', 'border-success', '', '', '', '', '');
                  echo input_field('xiaozhi_version_active', 'Phiên bản Firmware', $Config['xiaozhi']['version_active'] ?? '2.2.3', '', 'text', '', '', '', 'Phiên bản Version khi xác thực đăng ký và hiển thị trên trang chủ của XiaoZhi, Nhập bất kỳ phiên bản, văn bản nào cũng được', 'border-success', 'Lấy Phiên Bản Mới', "xiaozhi_getLatestVersion('')", 'btn btn-success border-success', 'onclick', '');
                  echo input_field('xiaozhi_time_out_output_stream', 'Time Out Audio', $Config['xiaozhi']['time_out_output_stream'] ?? 0.5, '', 'number', '0.1', '', '', 'Nếu Không còn dữ liệu âm thanh Stream trong 1 khoảng thời gian sẽ tự kết thúc TTS', 'border-success', '', '', '', '', '');
                  echo input_field('xiaozhi_pcm_output_gain', 'Hệ số âm lượng PCM', $Config['xiaozhi']['pcm_output_gain'] ?? 1.0, '', 'number', '0.01', '0.05', '4', '1.0 giữ nguyên, 1.5/2.0 khuếch đại, 0.5 giảm còn một nửa', 'border-success', '', '', '', '', '');
                  echo input_field('xiaozhi_tts_time_out', 'Thời Gian Chờ Phản Hồi Tối Đa (Giây)', $Config['xiaozhi']['tts_time_out'] ?? 5, '', 'number', '1', '', '', 'Hết thời gian chờ mà không nhận được dữ liệu phản hồi lại từ Server sẽ đóng phiên kết nối hiện tại', 'border-success', '', '', '', '', '');
                  echo input_field('xiaozhi_reconnection_timeout', 'Thời Gian Chờ Kết Nối Lại Tối Đa (Giây)', $Config['xiaozhi']['reconnection_timeout'] ?? 10, '', 'number', '1', '', '', 'Thời Gian Chờ Kết Nối Lại Tối Đa (giây) khi bị mất kết nối với máy chủ (Sử dụng khi tính năng Tự Động Kết Nối Lại được bật)', 'border-success', '', '', '', '', '');
                  echo input_field('xiaozhi_tts_stream_silence_time', 'Ngưỡng im lặng cho phép tối đa TTS (Giây)', $Config['xiaozhi']['tts_stream_silence_time'] ?? 5, '', 'number', '1', '', '', 'là ngưỡng im lặng tối đa mà hệ thống cho phép trong luồng âm thanh TTS — nếu vượt quá thì coi như TTS kết thúc hoặc bị lỗi im lặng', 'border-success', '', '', '', '', '');
                  $status = $Config['xiaozhi']['activation_status'] ?? false;
                  echo "<div class='row mb-3'><label class='col-sm-3 col-form-label'>Trạng Thái Liên Kết 
						<i class='bi bi-question-circle-fill' onclick=\"show_message('Hiển thị trạng thái đã hoặc chưa liên kết với máy chủ')\"></i>:
					  </label><div class='col-sm-9'>";
                  if ($status === true || $status === "true" || $status === 1 || $status === "1") {
                    echo "<span class='text-success fw-bold'><i class='bi bi-check-lg'></i> Đã được liên kết với máy chủ</span>
						<button type='button' class='btn btn-sm btn-danger ms-2' onclick='xiaozhi_unlink_reset_data()'>
						  <i class='bi bi-link-45deg'></i>Hủy Liên Kết Và Đặt Lại Dữ Liệu</button>
						<button type='button' class='btn btn-sm btn-warning ms-2' onclick='xiaozhi_activation_status_false()'>
						  <i class='bi bi-link-45deg'></i>Liên Kết Xác Thực Lại</button>";
                  } else {
                    echo "<span class='text-danger fw-bold'><i class='bi bi-x-circle'></i> Thiết Bị chưa được liên kết với máy chủ</span>
						<button type='button' class='btn btn-sm btn-success ms-2' onclick='xiaozhi_active_device_info()'>
						  <i class='bi bi-link-45deg'></i> Liên kết và lấy mã xác nhận</button>";
                  }
                  echo "</div></div>";
                  echo input_field('xiaozhi_websocket_url', 'WebSocket Link/URL Server', $Config['xiaozhi']['system_options']['network']['websocket_url'] ?? '', 'disabled', 'text', '', '', '', 'Ví dụ: wss://api.tenclass.net/xiaozhi/v1/', 'border-danger', '', '', '', '', '');
                  echo input_field('xiaozhi_firmware_version', 'Phiên Bản Firmware', $Config['xiaozhi']['system_options']['network']['firmware']['version'] ?? '', 'disabled', 'text', '', '', '', 'Mặc định sẽ lấy theo Phiên Bản Chương Trình VBot', 'border-danger', '', '', '', '', '');
                  echo input_field('xiaozhi_device_id', 'ID Thiết Bị', $Config['xiaozhi']['device_id'] ?? '', 'disabled', 'number', '', '', '', 'Mã ID định danh của thiết bị', 'border-danger', '', '', '', '', '');
                  echo input_field('xiaozhi_serial_number', 'Serial Thiết Bị (SN-****)', $Config['xiaozhi']['serial_number'] ?? '', 'disabled', 'text', '', '', '', 'Serial Thiết Bị (SN-****)', 'border-danger', '', '', '', '', '');
                  echo input_field('xiaozhi_hmac_key', 'HMAC KEY Signature', $Config['xiaozhi']['hmac_key'] ?? '', 'disabled', 'text', '', '', '', 'HMAC KEY Signature', 'border-danger', '', '', '', '', '');
                  echo input_field('xiaozhi_device_activation_code', 'Mã Kích Hoạt Thiết Bị', $Config['xiaozhi']['device_activation_code'] ?? '', 'disabled', 'number', '', '', '', 'Mã Kích Hoạt Thiết Bị Gồm 6 Số Liên Kết Với Server', 'border-danger', '', '', '', '', '');
                  echo input_field('xiaozhi_client_id', 'Client ID', $Config['xiaozhi']['system_options']['client_id'] ?? '', 'disabled', 'text', '', '', '', 'Mã Định Danh Client ID Của Thiết Bị Này', 'border-danger', '', '', '', '', '');
                  echo input_field('xiaozhi_mac_device_id', 'Địa Chỉ MAC', $Config['xiaozhi']['system_options']['device_id'] ?? '', 'disabled', 'text', '', '', '', 'Địa Chỉ Mac Của Thiết Bị Này', 'border-danger', '', '', '', '', '');
                  echo input_field('xiaozhi_websocket_access_token', 'WebSocket Token', $Config['xiaozhi']['system_options']['network']['websocket_access_token'] ?? '', 'disabled', 'text', '', '', '', 'Mặc định là: test-token', 'border-danger', '', '', '', '', '');
                  echo input_field('xiaozhi_mqtt_endpoint', 'MQTT Link/URL Server', $Config['xiaozhi']['system_options']['network']['mqtt_info']['endpoint'] ?? '', 'disabled', 'text', '', '', '', 'Máy Chủ MQTT', 'border-danger', '', '', '', '', '');
                  echo input_field('xiaozhi_mqtt_client_id', 'MQTT Client ID', $Config['xiaozhi']['system_options']['network']['mqtt_info']['client_id'] ?? '', 'disabled', 'text', '', '', '', '', 'border-danger', '', '', '', '', '');
                  echo input_field('xiaozhi_mqtt_username', 'MQTT Tài Khoản', $Config['xiaozhi']['system_options']['network']['mqtt_info']['username'] ?? '', 'disabled', 'text', '', '', '', 'Tài Khoản MQTT', 'border-danger', '', '', '', '', '');
                  echo input_field('xiaozhi_mqtt_password', 'MQTT Mật Khẩu', $Config['xiaozhi']['system_options']['network']['mqtt_info']['password'] ?? '', 'disabled', 'text', '', '', '', 'Mật Khẩu MQTT', 'border-danger', '', '', '', '', '');
                  echo input_field('xiaozhi_mqtt_publish_topic', 'MQTT Publish Topic', $Config['xiaozhi']['system_options']['network']['mqtt_info']['publish_topic'] ?? '', 'disabled', 'text', '', '', '', '', 'border-danger', '', '', '', '', '');
                  echo input_field('xiaozhi_mqtt_subscribe_topic', 'MQTT Subscribe Topic', $Config['xiaozhi']['system_options']['network']['mqtt_info']['subscribe_topic'] ?? '', 'disabled', 'text', '', '', '', '', 'border-danger', '', '', '', '', '');
                  ?>
                </div>
				<div class="alert alert-primary">
				<div class='row mb-3'>
				<label class='col-sm-3 col-form-label'>Fake Mac Verification <i class='bi bi-question-circle-fill' onclick="show_message('Bật hoặc tắt để kích hoạt sử dụng địa chỉ Mac giả, để Kích hoạt xác thực với Server Xiaozhi khi bạn quên tài khoản đăng nhập liên kết thiết bị này trên server của Xiaozhi')"></i> :</label>
				<div class='col-sm-9'>
				<div class='form-switch'>
				<input class='form-check-input border-success' type='checkbox' name='xiaozhi_fakemac_active' id='xiaozhi_fakemac_active' <?php echo $Config['xiaozhi']['fake_mac']['active'] ? 'checked' : ''; ?>>
				</div></div></div>
				<?php
				echo input_field('xiaozhi_mac_fake', 'Địa Chỉ MAC Giả ', htmlspecialchars((string)($Config['xiaozhi']['fake_mac']['address'] ?? '')), 'readonly', 'text', '', '', '', '', 'border-danger', 'Tạo MAC Giả', "random_mac_address('xiaozhi_mac_fake')", 'btn btn-danger border-danger', 'onclick', '_blank');
				?>
				- Lưu Ý: Khi Chức Năng Này Được Bật Bạn Cần: <b>Hủy Liên Kết Và Đặt Lại Dữ Liệu</b> Ở Bên Trên Để Tiến Hành Xác Thực Lại Với Server Xiaozhi Bằng Địa Chỉ MAC Giả Này Nhé
				</div>
              </div>
            </div>
            </div>

            <div class="card accordion" id="accordion_button_collapse_button_developer_customization">
              <div class="card-body">
                <h5 class="card-title accordion-button collapsed" title="chế độ tùy chỉnh cho các lập trình viên, DEV" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_developer_customization" aria-expanded="false" aria-controls="collapse_button_developer_customization">
                  DEV Customization: Custom Skill, Dev_Customization.py <font color=red>(Người Dùng Tự Code)</font> <i class="bi bi-question-circle-fill" onclick="show_message('Cơ chế hoạt động:<br/>- Chế độ được kích hoạt, khi được đánh thức Wake UP, chương trình sẽ truyền dữ liệu văn bản được chuyển đổi từ Speak to Text vào File Dev_Customization.py để cho các bạn tự lập trình và xử lý dữ liệu, Khi kết thúc xử lý sẽ cần phải có return để trả về true hoặc false')"></i> : <?php echo $Config['developer_customization']['active'] ? '<font color=green>&nbsp;Đang Bật</font>' : '<font color=red>&nbsp;Đang Tắt</font>'; ?>
                </h5>
                <div id="collapse_button_developer_customization" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_developer_customization">
                  <div class="alert alert-success" role="alert"> <div class="row mb-3">
                    <label class="col-sm-3 col-form-label">Chế độ DEV: Dev_Customization.py (Custom Skill) <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc Tắt chế độ để vào và sử dụng chế độ Custom Skill cho các bạn Dev thoải mái xử lý dữ liệu lập trình và tùy biến')"></i> :</label>
                    <div class="col-sm-9">
                      <div class="form-switch">
                        <input class="form-check-input border-success" type="checkbox" name="developer_customization_active" id="developer_customization_active" <?php echo $Config['developer_customization']['active'] ? 'checked' : ''; ?>>
                      </div>
                    </div>
                  </div>
                  <div class="card">
                    <div class="card-body">
                      <h5 class="card-title">Nếu Custom Skill: Dev_Customization.py không thể xử lý:</h5>
					  <div class="alert alert-primary" role="alert">
                      <div class="row mb-3">
                        <label class="col-sm-3 col-form-label">Tiếp tục sử dụng VBot xử lý <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc Tắt để sử dụng VBot xử lý dữ liệu khi mà Custom Skill không xử lý được')"></i> :</label>
                        <div class="col-sm-9">
                          <div class="form-switch">
                            <input class="form-check-input border-success" type="checkbox" name="developer_customization_vbot_processing" id="developer_customization_vbot_processing" <?php echo $Config['developer_customization']['if_custom_skill_can_not_handle']['vbot_processing'] ? 'checked' : ''; ?>>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                  </div>
                </div>
              </div>
            </div>
            </div>

		  <div class="card accordion" id="accordion_button_broadlink">
		  <div class="card-body">
		  <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_broadlink" aria-expanded="false" aria-controls="collapse_button_broadlink">
		  Liên Kết Broadlink Control, Remote Send IR/RF: <?php echo $Config['broadlink']['remote']['active'] ? '<font color=green>&nbsp;Đang Bật</font>' : '<font color=red>&nbsp;Đang Tắt</font>'; ?></h5>
		  <div id="collapse_button_broadlink" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_broadlink">
				<div class="alert alert-success" role="alert">
                  <div class="row mb-3">
                    <label class="col-sm-3 col-form-label">Kích Hoạt <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc tắt để sử dụng Broadlink Control Remote, cần liên kết thiết bị Broadlink Remote với VBot và học lệnh trên giao diện WebUI VBot<br/> Truy Cập: <b>Liên Kết Thiết Bị, Dịch Vụ</b> -> <b>Broadlink Remote</b>')"></i> :</label>
                    <div class="col-sm-9">
                      <div class="form-switch">
                        <input class="form-check-input border-success" type="checkbox" name="broadlink_remote_active" id="broadlink_remote_active" <?php echo $Config['broadlink']['remote']['active'] ? 'checked' : ''; ?>>
                      </div>
                    </div>
                  </div>
                  <?php
				  echo input_field('broadlink_remote_minimum_threshold', 'Ngưỡng kết quả tối thiểu', $Config['broadlink']['remote']['minimum_threshold'] ?? 0.85, 'required', 'number', '0.01', '0.5', '1.0', 'Ngưỡng kết quả cho phép từ <b>0.1 -> 0.9</b> ngưỡng càng cao thì yêu cầu độ chính xác câu lệnh thực thi cao', 'border-success', '', '', '', '', '');
                  echo input_field('schedule_data_json_file', 'Tệp Lưu Trữ Dữ Liệu Cấu Hình ', htmlspecialchars((string)($Config['broadlink']['json_file'] ?? '')), 'readonly', 'text', '', '', '', '', 'border-danger', '', '', '', '', '');
				  echo input_field('gcloud_drive_backup_url_ui', 'Trang Cấu Hình Chi tiết', "http://$serverIp/BroadLink_Remote.php", 'disabled', 'text', '', '', '', '', 'border-danger', '<i class="bi bi-arrow-return-right"></i> Đi Tới', "BroadLink_Remote.php", 'btn btn-success border-danger', 'link', '_blank');
                  ?>
                </div>
		  </div>
		  </div>
		  </div>

          <div class="card accordion" id="accordion_internal_ir">
            <div class="card-body">
              <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_internal_ir">
                IR/Remote Nội Bộ (GPIO Raspberry Pi hoặc VBot One Hub - USB)
                <?php
                  $internalIrTxActive = !empty($Config['internal_ir']['tx_active']);
                  $internalIrRxActive = !empty($Config['internal_ir']['rx_active']);
                  $respeakerTxConflict = empty($hub['ir']) && !empty($Config['smart_config']['button_active']['active'])
                    && ($Config['smart_config']['button_active']['button_type'] ?? '') === 'respeaker_2_mic_pi_hat_v1_0'
                    && (int)($Config['internal_ir']['tx_gpio'] ?? 17) === 17 && $internalIrTxActive;
                  if ($respeakerTxConflict) echo '<font color=orange>&nbsp;TX nhường GPIO17 cho nút ReSpeaker</font>';
                  elseif ($internalIrTxActive && $internalIrRxActive) echo '<font color=green>&nbsp;Phát + Thu đang bật</font>';
                  elseif ($internalIrTxActive) echo '<font color=green>&nbsp;Phát đang bật</font>';
                  elseif ($internalIrRxActive) echo '<font color=green>&nbsp;Thu đang bật</font>';
                  else echo '<font color=red>&nbsp;Đang tắt</font>';
                ?>
              </h5>
              <div id="collapse_internal_ir" class="accordion-collapse collapse">
                <div class="alert alert-success" role="alert">
                  <?= select_field('ir_source', 'Nguồn IR',
                    ['gpio'=>'Nội Bộ GPIO Raspberry Pi', 'rp2040'=>'VBot One Hub - USB'],
                    empty($hub['ir']) ? 'gpio' : 'rp2040') ?>
                  <div class="row mb-3"><label class="col-sm-3 col-form-label" for="internal_ir_tx_active">Kích hoạt IR phát (TX):</label>
                    <div class="col-sm-9"><div class="form-switch"><input class="form-check-input border-success" type="checkbox" name="internal_ir_tx_active" id="internal_ir_tx_active" <?php echo !empty($Config['internal_ir']['tx_active']) ? 'checked' : ''; ?> <?php echo $respeakerTxConflict ? 'disabled' : ''; ?>></div></div>
                  </div>
                  <div class="alert alert-warning py-2 <?php echo !empty($Config['smart_config']['button_active']['active']) && ($Config['smart_config']['button_active']['button_type'] ?? '') === 'respeaker_2_mic_pi_hat_v1_0' && (int)($Config['internal_ir']['tx_gpio'] ?? 17) === 17 ? '' : 'd-none'; ?>" id="internal-ir-respeaker-warning" role="alert">
                    <i class="bi bi-exclamation-triangle-fill"></i> Nút ReSpeaker đang dùng GPIO17. IR phát (TX) trên GPIO17 sẽ được VBot bỏ qua và overlay TX động sẽ được gỡ khi VBot khởi chạy để nhường chân cho nút; IR thu (RX) vẫn hoạt động. Nếu đang chuyển từ bản cài IR TX tĩnh cũ, hãy chạy lại <code>resource/internal_ir/install_internal_ir.sh</code> rồi reboot một lần để xóa overlay TX khỏi cấu hình khởi động. Sau đó, đổi/bật/tắt TX chỉ cần khởi động lại VBot; đổi GPIO RX vẫn cần chạy lại installer và reboot.
                  </div>
                  <div class="row mb-3"><label class="col-sm-3 col-form-label">Kích hoạt IR thu (RX):</label>
                    <div class="col-sm-9"><div class="form-switch"><input class="form-check-input border-success" type="checkbox" name="internal_ir_rx_active" id="internal_ir_rx_active" onchange="toggleInternalIrRxControl()" <?php echo !empty($Config['internal_ir']['rx_active']) ? 'checked' : ''; ?>></div></div>
                  </div>
                  <div id="internal_ir_rx_control_options">
                    <div class="row mb-3"><label class="col-sm-3 col-form-label">Dùng IR thu điều khiển loa:</label>
                      <div class="col-sm-9"><div class="form-switch"><input class="form-check-input border-success" type="checkbox" name="internal_ir_rx_control_active" id="internal_ir_rx_control_active" <?php echo !empty($Config['internal_ir']['rx_control_active']) ? 'checked' : ''; ?> <?php echo empty($Config['internal_ir']['rx_active']) ? 'disabled' : ''; ?>></div>
                        <small class="text-muted">Khi bật, VBot chạy luồng thu IR nền để thực hiện chức năng đã chọn cho từng mã lệnh.</small>
                      </div>
                    </div>
                    <?php
echo input_field('internal_ir_receive_match_threshold','Ngưỡng khớp mã IR (0.40–0.99)',($Config['internal_ir']['receive_match_threshold'] ?? 0.92),'required','number','0.01','0.40','0.99','');
echo input_field('internal_ir_receive_match_margin','Khoảng cách phân biệt mã',($Config['internal_ir']['receive_match_margin'] ?? 0.06),'required','number','0.01','0','0.30','Từ chối nếu mã tốt nhất không cao hơn mã đứng thứ hai đủ mức này. Khuyến nghị 0.04–0.08.');
echo input_field('internal_ir_receive_minimum_pulses','Số xung tối thiểu',($Config['internal_ir']['receive_minimum_pulses'] ?? 20),'required','number','1','7','500','Loại bỏ tín hiệu ngắn hoặc frame IR bị thu thiếu. Khuyến nghị từ 15.');
echo input_field('internal_ir_receive_debounce_ms','Chống lặp remote (ms)',($Config['internal_ir']['receive_debounce_ms'] ?? 450),'required','number','50','100','3000','');
echo input_field('internal_ir_tx_rx_guard_ms','Tạm khóa RX sau khi phát (ms)',($Config['internal_ir']['tx_rx_guard_ms'] ?? 500),'required','number','50','0','3000','Ngăn mắt thu tự nhận lại tín hiệu do chính VBot vừa phát. Khuyến nghị 300–700 ms.');
?>
</div>
<div id="ir-gpio-settings">
<?php
echo input_field('internal_ir_tx_gpio','GPIO phát IR (BCM)',($Config['internal_ir']['tx_gpio'] ?? 17),'required','number','','0','27','');
echo input_field('internal_ir_rx_gpio','GPIO thu IR (BCM)',($Config['internal_ir']['rx_gpio'] ?? 4),'required','number','','0','27','');
?>
<p class="small text-danger">IR không dùng GPIO10 (VBot dành cho LED) hoặc GPIO16 (installer giữ lại để tương thích amplifier/Google Voice HAT). GPIO16 vẫn có thể dùng làm nút thường nếu phần cứng không chiếm chân đó, nhưng không dùng chung GPIO giữa IR và nút đang bật. Nếu chọn ReSpeaker 2-Mics Pi HAT v1.0, nút chiếm GPIO17; VBot tự nhường GPIO17 và bỏ qua TX tại runtime, RX vẫn hoạt động. Đổi GPIO TX hoặc bật/tắt TX chỉ cần khởi động lại VBot; đổi GPIO RX cần chạy lại script cài IR rồi reboot để cập nhật overlay RX. Khi chuyển từ cấu hình TX tĩnh cũ sang overlay TX động, chạy script và reboot một lần.</p>
                  <div class="alert alert-warning py-2">
                    <i class="bi bi-exclamation-triangle"></i> Để chức năng hoạt động, cần có <b>module phát IR</b> nối với GPIO TX và <b>module thu IR</b> nối với GPIO RX trên Raspberry Pi. Chỉ bật chức năng tương ứng với module đã kết nối.
                  </div>
                  <div class="alert alert-info py-2">
                    <i class="bi bi-info-circle"></i> Sau khi chọn GPIO, xem
                    <a href="FAQ.php#internal-ir-setup" target="_blank" class="alert-link">hướng dẫn thiết lập IR và chạy file cấu hình bằng ssh: install_internal_ir.sh</a>.
                  </div>
</div>
                  <a class="btn btn-success" id="ir-manage" href="<?= empty($hub['ir']) ? 'Internal_IR.php' : 'VBot_One_Hub_IR.php' ?>" target="_blank"><i class="bi bi-arrow-return-right"></i> Học và quản lý lệnh IR</a>
                  <script>
                    function toggleInternalIrRxControl() {
                      const rx = document.getElementById('internal_ir_rx_active');
                      const control = document.getElementById('internal_ir_rx_control_active');
                      if (!rx || !control) return;
                      control.disabled = !rx.checked;
                      if (!rx.checked) control.checked = false;
                    }
                  </script>
                </div>
              </div>
            </div>
          </div>


			
			
      <div class="card accordion" id="accordion_button_voice_routines">
      <div class="card-body">
      <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_voice_routines" aria-expanded="false" aria-controls="collapse_button_voice_routines">
      Kịch Bản Nhiều Bước (Dùng Câu Lệnh): <?php echo $Config['voice_routines']['active'] ? '<font color=green>&nbsp;Đang Bật</font>' : '<font color=red>&nbsp;Đang Tắt</font>'; ?></h5>
      <div id="collapse_button_voice_routines" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_voice_routines">
				<div class="alert alert-primary" role="alert">
                <input type="hidden" name="voice_routines_setting_present" value="1">
                <div class="form-check form-switch mb-3">
                  <input type="checkbox" class="form-check-input" name="routine_mqtt" id="routine_mqtt" <?= !empty($Config['voice_routines']['mqtt_events'])?'checked':'' ?>>
                  <label for="routine_mqtt">Nhận sự kiện MQTT để chạy kịch bản. Chỉ bật trên broker có kiểm soát quyền gửi.</label>
                </div>
                <div class="row mb-3">
                  <label class="col-sm-3 col-form-label" for="voice_routines_active">Kích hoạt:</label>
                  <div class="col-sm-9"><div class="form-switch">
                    <input class="form-check-input border-success" type="checkbox" name="voice_routines_active" id="voice_routines_active" <?= ($Config['voice_routines']['active']??true)===true?'checked':'' ?>>
                  </div></div>
                </div>
                <div class="row mb-3"><label class="col-sm-3 col-form-label" for="voice_routines_minimum_threshold">Ngưỡng kết quả tối thiểu:</label><div class="col-sm-9"><input class="form-control border-success" type="number" id="voice_routines_minimum_threshold" name="voice_routines_minimum_threshold" min="0.1" max="1" step="0.01" required value="<?= htmlspecialchars((string)($Config['voice_routines']['minimum_threshold']??0.90),ENT_QUOTES,'UTF-8') ?>"><div class="form-text">Mặc định 0.90. Giá trị 1 yêu cầu khớp hoàn toàn; giảm ngưỡng để chấp nhận câu gọi gần khớp. Nếu nhiều kịch bản khớp gần ngang nhau, VBot không tự chọn.</div></div></div>
                <p class="small text-muted">Lưu và khởi động lại VBot để áp dụng. Khi tắt, lệnh giọng nói và API không chạy kịch bản; bạn vẫn có thể chỉnh cấu hình kịch bản.</p>
                <a class="btn btn-primary mb-3" href="Voice_Routines.php">Đi tới cấu hình kịch bản giọng nói</a>

      </div>
      </div>
      </div>
      </div>
			
            <div class="card accordion" id="accordion_button_schedule_lich">
              <div class="card-body">
                <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_schedule_lich" aria-expanded="false" aria-controls="collapse_button_schedule_lich">
                  Cài Đặt Lập Lịch, Lời Nhắc, Thông báo, V..v... (Schedule) <i class="bi bi-question-circle-fill" onclick="show_message('Bạn cần di chuyển tới: <b>Thiết Lập Nâng Cao -> Lên Lịch: Lời Nhắc, Thông Báo (Scheduler)</b> để tiến hành thiết lập thông báo.<br/>Ví Dụ Câu Lệnh Ra lệnh nhanh: <br/>- Nhắc tôi uống thuốc sau 10 phút nữa<br/>- Nhắc tôi thức dạy lúc 6 giờ sáng mai<br/>- Nhắc tôi làm việc lúc 13 giờ 40 phút hôm nay nhé')"></i>:
				  <?php echo $Config['schedule']['active'] ? '<font color=green>&nbsp;Đang Bật</font>' : '<font color=red>&nbsp;Đang Tắt</font>'; ?>
                </h5>
                <div id="collapse_button_schedule_lich" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_schedule_lich">
				<div class="alert alert-success" role="alert">
                  <div class="row mb-3">
                    <label class="col-sm-3 col-form-label">Kích Hoạt <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc tắt để khởi động Phát lời nhắc, Thông báo khi VBot được khởi chạy')"></i> :</label>
                    <div class="col-sm-9">
                      <div class="form-switch">
                        <input class="form-check-input border-success" type="checkbox" name="schedule_active" id="schedule_active" <?php echo $Config['schedule']['active'] ? 'checked' : ''; ?>>
                      </div>
                    </div>
                  </div>
                  <?php
				  $schedule_json_file = htmlspecialchars($VBot_Offline.$Config['schedule']['data_json_file']);
                  echo input_field('schedule_data_json_file', 'Tệp Lưu Trữ Dữ Liệu Cấu Hình', $schedule_json_file, 'readonly', 'text', '', '', '', '', 'border-danger', '<i class="bi bi-eye"></i>', "readJSON_file_path('$schedule_json_file')", 'btn btn-success border-danger', 'onclick', '');
                  echo input_field('schedule_audio_path', 'Thư Mục Chứa Tệp Âm Thanh', htmlspecialchars((string)($Config['schedule']['audio_path'] ?? '')), 'readonly', 'text', '', '', '', '', 'border-danger', '', '', '', '', '');
                  ?>
                  <?php echo switch_field(
                    'schedule_auto_delete_completed_voice_control',
                    'Tự xóa lịch điều khiển do VBot tạo bằng giọng nói sau khi hoàn thành',
                    ($Config['schedule']['auto_delete_completed_voice_control'] ?? false) === true,
                    'Bật: xóa lịch hoàn thành sau khi lưu kết quả vào lịch sử Scheduler. Tắt: giữ lại lịch. Chỉ áp dụng lịch điều khiển bằng giọng nói của VBot; lịch tạo trên WebUI không bị xóa. Lịch lỗi hoặc chưa xác định kết quả được giữ lại để kiểm tra. Lưu cấu hình và khởi động lại VBot để áp dụng.'
                  ); ?>
                  <div class="row mb-3">
                    <b class="text-danger">Yêu Cầu: Cần Nhập Thêm KEY Trợ Lý Gemini Để Có Thể (Hoa Mỹ, Mỹ Miều) Lời Nhắc Khi Lập Lịch</b>
                  </div>
				  <a class="btn btn-primary mb-3" href="Scheduler.php">Đi tới: Lập Lịch, Báo Thức, Lời Nhắc, Thông Báo (Scheduler) </a>
                </div>
              </div>
            </div>
            </div>

      <div class="card accordion" id="accordion_button_calendar_events">
      <div class="card-body">
      <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_calendar_events" aria-expanded="false" aria-controls="collapse_button_calendar_events">
      Cấu Hình Events, Ngày Lễ, Kỉ Kiệm, Sự Kiện Cá Nhân: <?php echo $Config['calendar']['events']['active'] ? '<font color=green>&nbsp;Đang Bật</font>' : '<font color=red>&nbsp;Đang Tắt</font>'; ?></h5>
      <div id="collapse_button_calendar_events" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_calendar_events">
	  <div class="alert alert-primary" role="alert">
	  <div class="row mb-3">
		<label class="col-sm-3 col-form-label" for="calendar_events_active">Kích Hoạt:</label>
		<div class="col-sm-9"><div class="form-switch">
		  <input class="form-check-input border-success" type="checkbox" name="calendar_events_active" id="calendar_events_active" <?php echo ($calendar_events_cfg['active'] ?? true) ? 'checked' : ''; ?>>
		</div></div>
	  </div>
	  <div class="row mb-3"><label class="col-sm-3 col-form-label" for="calendar_events_minimum_threshold">Ngưỡng kết quả tối thiểu:</label><div class="col-sm-9"><input class="form-control border-success" type="number" id="calendar_events_minimum_threshold" name="calendar_events_minimum_threshold" min="0.1" max="1" step="0.01" required value="<?= htmlspecialchars((string)($Config['calendar']['events']['minimum_threshold']??0.90),ENT_QUOTES,'UTF-8') ?>"><div class="form-text">Mặc định 0.90, áp dụng tìm tên Event và Tags trong câu hỏi. Giá trị 1 yêu cầu khớp hoàn toàn; không thay đổi thời điểm tự chạy sự kiện.</div></div></div>
	  <div class="alert alert-light border mb-3" role="note">
		<div class="fw-bold mb-2"><i class="bi bi-chat-dots"></i> Cách hỏi VBot về Events</div>
		<div class="small mb-2">Sau khi bật Events, lưu cấu hình và khởi động lại VBot, người dùng có thể hỏi tự nhiên bằng tên Event hoặc Tags đã khai báo:</div>
		<ul class="small mb-2 ps-3">
		  <li><code>Hôm nay có sự kiện gì?</code></li>
		  <li><code>Ngày mai có sự kiện gì?</code> hoặc <code>Ngày 2 tháng 10 có sự kiện gì?</code></li>
		  <li><code>Tháng này có ngày quan trọng nào?</code></li>
		  <li><code>Đọc các sự kiện sắp tới</code> hoặc <code>Đọc các sự kiện gia đình sắp tới</code></li>
		  <li><code>Còn bao lâu nữa đến Tết Nguyên Đán?</code> hoặc <code>Còn mấy ngày nữa đến sinh nhật mẹ?</code></li>
		</ul>
		<div class="small text-muted">Tên Event và Tags giúp VBot tìm đúng sự kiện. Các câu hỏi chỉ tra cứu; hành động cấu hình của Event chỉ chạy khi đến đúng lịch hoặc khi người dùng chủ động nhấn nút thực thi trong trang quản lý.</div>
	  </div>
	  <a class="btn btn-primary mb-3" href="Calendar_Events.php"><i class="bi bi-calendar-event"></i> Nhấn Để Truy Cập Trang Quản Lý Events</a>
      </div>
      </div>
      </div>
      </div>

			  <div class="card accordion" id="accordion_button_calendar_cfg">
			  <div class="card-body">
			  <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_calendar_cfg" aria-expanded="false" aria-controls="collapse_button_calendar_cfg">
			  Cấu Hình Lịch Âm/Dương, Calendar:</h5>
			  <div id="collapse_button_calendar_cfg" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_calendar_cfg">
			  <div class="alert alert-primary" role="alert">
			  <?php
				$calendar_source = $Config['calendar']['source'] ?? 'system';
				echo select_field('calendar_source', 'Nguồn xử lý dữ liệu lịch âm và dương', [
				  'system' => 'Sử Dụng Hệ Thống VBot',
				  'virtual_assistant_priority' => 'Ưu Tiên Trợ Lý Ảo Assistant',
				  'dev_calendar' => 'Người Dùng Tự Code [Dev_Calendar.py]'
				], $calendar_source, []);
				$calendar_events_cfg = $Config['calendar']['events'] ?? [];
			  ?>
			  <hr>

			  <div class="alert alert-info mt-3 mb-0" role="alert">
				<b>Ghi chú:</b><br>- Hệ thống hỗ trợ hôm nay, hôm qua, ngày mai, ngày kia và ngày cụ thể.<br/>
				- Chế độ <b>Ưu Tiên Trợ Lý Ảo</b> sẽ dùng lịch hệ thống khi trợ lý không phản hồi.<br/>
				- Chế độ <b>Dev_Calendar.py</b> cũng tự quay về lịch hệ thống nếu mã tùy chỉnh lỗi hoặc không có kết quả.<br/>
				- Cần khởi động lại VBot sau khi áp dụng thay đổi
			  </div>
			  </div>
			  </div>
			  </div>
			  </div>

		  <div class="card accordion" id="accordion_button_weather_cfg">
		  <div class="card-body">
		  <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_weather_cfg" aria-expanded="false" aria-controls="collapse_button_weather_cfg">
		  Cấu Hình Thời Tiết, Weather:</h5>
		  <div id="collapse_button_weather_cfg" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_weather_cfg">
		  <div class="alert alert-primary" role="alert">
		  <?php
			echo select_field('weather_source', 'Nguồn xử lý dữ liệu thời tiết', ['virtual_assistant' => 'Sử Dụng Trợ Lý Ảo Assistant', 'vbot_system' => 'Sử Dụng Hệ Thống VBot', 'dev_weather' => 'Người Dùng Tự Code [Dev_Weather.py]'], $Config['weather']['source'], []);
		  ?>
		  <div class="alert alert-info mt-3 mb-0" role="alert">
			<b>Ghi chú:</b> Khi chọn <b>Sử Dụng Hệ Thống VBot</b>, dữ liệu thời tiết sẽ sử dụng
			<b>Vĩ độ (latitude)</b> và <b>Kinh độ (longitude)</b> đã cấu hình trong mục Thông Tin Liên Hệ.
			Nếu chưa có tọa độ hợp lệ, hệ thống sẽ tra cứu vị trí theo Xã/Huyện và Tỉnh đã cấu hình.
		  </div>
		</div>
			  </div>
			  </div>
			  </div>

			  <div class="card accordion" id="accordion_button_sao_luu_cap_nhat">
              <div class="card-body">
                <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_sao_luu_cap_nhat" aria-expanded="false" aria-controls="collapse_button_sao_luu_cap_nhat">
                  Cấu Hình Cài Đặt Sao Lưu/Cập Nhật:
                </h5>
                <div id="collapse_button_sao_luu_cap_nhat" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_sao_luu_cap_nhat">
                  <div class="alert alert-success" role="alert"> <div class="row mb-3">
                    <label class="col-sm-3 col-form-label">Tự Động Kiểm Tra Bản Cập Nhật <i class="bi bi-question-circle-fill" onclick="show_message('Khi được bật sẽ tự động kiểm tra cập nhật mới khi truy cập vào giao diện web ui')"></i> :</label>
                    <div class="col-sm-9">
                      <div class="form-switch">
                        <input class="form-check-input border-success" type="checkbox" name="automatically_check_for_updates" id="automatically_check_for_updates" <?php echo $Config['backup_upgrade']['advanced_settings']['automatically_check_for_updates'] ? 'checked' : ''; ?>>
                      </div>
                    </div>
                  </div>
                  <div class="row mb-3">
                    <label class="col-sm-3 col-form-label">Khởi Động Lại VBot <i class="bi bi-question-circle-fill" onclick="show_message('Nếu được bật, Chương trình sẽ khởi động lại VBot khi quá trình cập nhật Nâng Cấp VBot thành công')"></i> :</label>
                    <div class="col-sm-9">
                      <div class="form-switch">
                        <input class="form-check-input border-success" type="checkbox" name="restart_vbot_upgrade" id="restart_vbot_upgrade" <?php echo $Config['backup_upgrade']['advanced_settings']['restart_vbot'] ? 'checked' : ''; ?>>
                      </div>
                    </div>
                  </div>
                  <div class="row mb-3">
                    <label class="col-sm-3 col-form-label">Tự Động Rollback Khi VBot Lỗi <i class="bi bi-question-circle-fill" onclick="show_message('Khi bật: nếu VBot không duy trì trạng thái active sau khi cập nhật, WebUI sẽ khôi phục mã nguồn và Config.json cũ rồi restart lại phiên bản trước. Khi tắt: WebUI chỉ hiển thị và ghi log lỗi, không tự rollback.')"></i> :</label>
                    <div class="col-sm-9">
                      <div class="form-switch">
                        <input class="form-check-input border-success" type="checkbox" name="rollback_program_on_start_failure" id="rollback_program_on_start_failure" <?php echo ($Config['backup_upgrade']['advanced_settings']['rollback_program_on_start_failure'] ?? true) ? 'checked' : ''; ?>>
                      </div>
                    </div>
                  </div>
                  <div class="row mb-3">
                    <label class="col-sm-3 col-form-label">Thông Báo Âm Thanh <i class="bi bi-question-circle-fill" onclick="show_message('Nếu được bật, sẽ thông báo bằng âm thanh khi quá trình Cập Nhật, Nâng Cấp Giao Diện Web hoặc chương trình VBot thành công')"></i> :</label>
                    <div class="col-sm-9">
                      <div class="form-switch">
                        <input class="form-check-input border-success" type="checkbox" name="sound_notification_backup_upgrade" id="sound_notification_backup_upgrade" <?php echo $Config['backup_upgrade']['advanced_settings']['sound_notification'] ? 'checked' : ''; ?>>
                      </div>
                    </div>
                  </div>
                  <div class="row mb-3">
                    <label class="col-sm-3 col-form-label">Tải Lại Giao Diện Web <i class="bi bi-question-circle-fill" onclick="show_message('Nếu được bật, sẽ tải lại giao diện Web khi Nâng Cấp, Cập Nhật web ui thành công')"></i> :</label>
                    <div class="col-sm-9">
                      <div class="form-switch">
                        <input class="form-check-input border-success" type="checkbox" name="refresh_page_ui_backup_upgrade" id="refresh_page_ui_backup_upgrade" <?php echo $Config['backup_upgrade']['advanced_settings']['refresh_page_ui'] ? 'checked' : ''; ?>>
                      </div>
                    </div>
                  </div>
                  <div class="card">
                    <div class="card-body">
                      <h5 class="card-title">Sao Lưu Config.json</h5>
					  <div class="alert alert-primary" role="alert">
                      <div class="row mb-3">
                        <label class="col-sm-3 col-form-label">Kích hoạt <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc Tắt chức năng sao lưu tệp Config.json mỗi khi lưu hoặc thay đổi cấu hình Config.json')"></i> :</label>
                        <div class="col-sm-9">
                          <div class="form-switch">
                            <input class="form-check-input border-success" type="checkbox" name="backup_config_json_active" id="backup_config_json_active" <?php echo $Config['backup_upgrade']['config_json']['active'] ? 'checked' : ''; ?>>
                          </div>
                        </div>
                      </div>
                      <?php
                      echo input_field('backup_path_config_json', 'Tên Thư Mục Sao Lưu', htmlspecialchars((string)($Config['backup_upgrade']['config_json']['backup_path'] ?? '')), 'readonly', 'text', '', '', '', 'Tên Thư Mục Sao Lưu Tệp Config.json, Nếu thư mục không tồn tại sẽ tự động được tạo mới', 'border-danger', '', '', '', '', '');
                      echo input_field('limit_backup_files_config_json', 'Giới hạn tệp sao lưu tối đa', htmlspecialchars((string)($Config['backup_upgrade']['config_json']['limit_backup_files'] ?? 5)), '', 'number', '1', '1', '20', 'Giới hạn tệp sao lưu tối đa trong thư mục Backup_Config, nếu nhiều hơn giới hạn cho phép sẽ tự động xóa file cũ nhất', 'border-success', '', '', '', '', '');
                      ?>
                    </div>
                  </div>
                  </div>
                  <div class="card">
                    <div class="card-body">
                      <h5 class="card-title">Sao Lưu Custom Home Assistant (Home_Assistant_Custom.json)</h5>
                      <div class="alert alert-primary" role="alert"> <div class="row mb-3">
                        <label class="col-sm-3 col-form-label">Kích hoạt: <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc Tắt chức năng sao lưu tệp Home_Assistant_Custom.json mỗi khi lưu hoặc thay đổi cấu hình Home_Assistant_Custom.json')"></i> :</label>
                        <div class="col-sm-9">
                          <div class="form-switch">
                            <input class="form-check-input border-success" type="checkbox" name="custom_home_assistant_active" id="custom_home_assistant_active" <?php echo $Config['backup_upgrade']['custom_home_assistant']['active'] ? 'checked' : ''; ?>>
                          </div>
                        </div>
                      </div>
                      <?php
                      echo input_field('backup_path_custom_home_assistant', 'Tên Thư Mục Sao Lưu', htmlspecialchars((string)($Config['backup_upgrade']['custom_home_assistant']['backup_path'] ?? '')), 'readonly', 'text', '', '', '', 'Tên Thư Mục Sao Lưu Tệp Home_Assistant_Custom.json, Nếu thư mục không tồn tại sẽ tự động được tạo mới', 'border-danger', '', '', '', '', '');
                      echo input_field('limit_backup_custom_home_assistant', 'Giới hạn tệp sao lưu tối đa', htmlspecialchars((string)($Config['backup_upgrade']['custom_home_assistant']['limit_backup_files'] ?? 5)), '', 'number', '1', '1', '20', 'Giới hạn tệp sao lưu tối đa trong thư mục Backup_Custom_HomeAssistant, nếu nhiều hơn giới hạn cho phép sẽ tự động xóa file cũ nhất', 'border-success', '', '', '', '', '');
                      ?>
                    </div>
                    </div>
                  </div>
                  <div class="card">
                    <div class="card-body">
                      <h5 class="card-title">Sao Lưu Cấu Hình Lời Nhắc, Thông Báo (Scheduler)</h5>
                      <div class="alert alert-primary" role="alert"> <div class="row mb-3">
                        <label class="col-sm-3 col-form-label">Kích hoạt: <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc Tắt chức năng sao lưu tệp Data_Schedule.json mỗi khi lưu hoặc thay đổi lưu cấu hình')"></i> :</label>
                        <div class="col-sm-9">
                          <div class="form-switch">
                            <input class="form-check-input border-success" type="checkbox" name="backup_scheduler_active" id="backup_scheduler_active" <?php echo $Config['backup_upgrade']['scheduler']['active'] ? 'checked' : ''; ?>>
                          </div>
                        </div>
                      </div>
                      <?php
                      echo input_field('backup_path_scheduler', 'Tên Thư Mục Sao Lưu', htmlspecialchars((string)($Config['backup_upgrade']['scheduler']['backup_path'] ?? '')), 'readonly', 'text', '', '', '', 'Tên Thư Mục Sao Lưu Tệp Data_Schedule.json, Nếu thư mục không tồn tại sẽ tự động được tạo mới', 'border-danger', '', '', '', '', '');
                      echo input_field('limit_backup_scheduler', 'Giới hạn tệp sao lưu tối đa', htmlspecialchars((string)($Config['backup_upgrade']['scheduler']['limit_backup_files'] ?? 5)), '', 'number', '1', '1', '20', 'Giới hạn tệp sao lưu tối đa trong thư mục Backup_Scheduler, nếu nhiều hơn giới hạn cho phép sẽ tự động xóa file cũ nhất', 'border-success', '', '', '', '', '');
                      ?>
                    </div>
                  </div>
                  </div>
                  <div class="card">
                    <div class="card-body">
                      <h5 class="card-title">Chương Trình/VBot Program <i class="bi bi-question-circle-fill" onclick="show_message('Cấu hình Cài Đặt khi Sao Lưu và Cập Nhật trương trình')"></i>:</h5>
					  <div class="alert alert-info" role="alert"> 
                      <div class="card accordion" id="accordion_button_cau_hinh_sao_luu_vbot">
                        <div class="card-body">
                          <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_cau_hinh_sao_luu_vbot" aria-expanded="false" aria-controls="collapse_button_cau_hinh_sao_luu_vbot">
                            Sao Lưu Chương Trình VBot:
                          </h5>
                          <div id="collapse_button_cau_hinh_sao_luu_vbot" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_cau_hinh_sao_luu_vbot">
                           <div class="alert alert-primary" role="alert">  <div class="row mb-3">
                              <label class="col-sm-3 col-form-label">Đồng bộ lên Google Drive: <i class="bi bi-question-circle-fill" onclick="show_message('Khi được bật, Bản sao lưu sẽ được tải lên Google Drive')"></i> :</label>
                              <div class="col-sm-9">
                                <div class="form-switch">
                                  <input class="form-check-input border-success" type="checkbox" name="backup_vbot_google_drive" id="backup_vbot_google_drive" <?php echo $Config['backup_upgrade']['vbot_program']['backup']['backup_to_cloud']['google_drive'] ? 'checked' : ''; ?>>
                                </div>
                              </div>
                            </div>
                            <?php
                            echo input_field('backup_upgrade_vbot_backup_path', 'Đường dẫn tệp sao lưu:', htmlspecialchars((string)($Config['backup_upgrade']['vbot_program']['backup']['backup_path'] ?? '')), 'readonly', 'text', '', '', '', 'Tên Thư Mục Sao Lưu Tệp. Nếu thư mục không tồn tại sẽ tự động được tạo mới', 'border-danger', '', '', '', '', '');
                            echo input_field('backup_upgrade_vbot_limit_backup_files', 'Giới hạn tệp sao lưu tối đa', htmlspecialchars((string)($Config['backup_upgrade']['vbot_program']['backup']['limit_backup_files'] ?? 5)), '', 'number', '1', '1', '20', 'Tối đa số lượng tệp tin sao lưu trên hệ thống, nếu nhiều hơn giới hạn cho phép sẽ tự động xóa file cũ nhất', 'border-success', '', '', '', '', '');
                            ?>
                            <div class="row mb-3">
                              <label for="backup_upgrade_vbot_exclude_files_folder" class="col-sm-3 col-form-label">Bỏ qua file, thư mục không sao lưu <font color="blue" size="6" title="Không Bắt Buộc Nhập">*</font> <i class="bi bi-question-circle-fill" onclick="show_message('Mỗi thư mục hoặc file sẽ là 1 dòng, nếu là file sẽ cần có đầy đủ đuôi mở rộng của file, ví dụ: <b>123.mp3</b>')"></i> :</label>
                              <div class="col-sm-9">
                                <textarea class="form-control border-success" rows="5" name="backup_upgrade_vbot_exclude_files_folder" id="backup_upgrade_vbot_exclude_files_folder">
<?php
$excludeFilesFolder_Vbot_backup_upgrade = isset($Config['backup_upgrade']['vbot_program']['backup']['exclude_files_folder']) ? $Config['backup_upgrade']['vbot_program']['backup']['exclude_files_folder'] : [];
if (!empty($excludeFilesFolder_Vbot_backup_upgrade)) {
  foreach ($excludeFilesFolder_Vbot_backup_upgrade as $index_exclude_files_folder => $item_exclude_files_folder) {
    echo htmlspecialchars($item_exclude_files_folder);
    // Không thêm xuống dòng cuối cùng sau phần tử cuối
    if ($index_exclude_files_folder < count($excludeFilesFolder_Vbot_backup_upgrade) - 1) {
      echo "\n";
    }
  }
}
?></textarea>
                              </div>
                            </div>
                            <div class="row mb-3">
                              <label for="backup_upgrade_vbot_exclude_file_format" class="col-sm-3 col-form-label">Bỏ qua định dạng tệp không sao lưu <font color="blue" size="6" title="Không Bắt Buộc Nhập">*</font> <i class="bi bi-question-circle-fill" onclick="show_message('Mỗi định dạng tệp là 1 dòng, cần có dấu <b>.</b> ở trước định dạng tệp ví dụ: <b>.mp3</b> hoặc <b>.mp4</b>')"></i> :</label>
                              <div class="col-sm-9">
                                <textarea class="form-control border-success" rows="5" name="backup_upgrade_vbot_exclude_file_format" id="backup_upgrade_vbot_exclude_file_format">
<?php
$backup_upgrade_vbot_exclude_file = isset($Config['backup_upgrade']['vbot_program']['backup']['exclude_file_format']) ? $Config['backup_upgrade']['vbot_program']['backup']['exclude_file_format'] : [];
if (!empty($backup_upgrade_vbot_exclude_file)) {
  foreach ($backup_upgrade_vbot_exclude_file as $index_exclude_file_format => $item_index_exclude_file_format) {
    echo htmlspecialchars($item_index_exclude_file_format);
    // Không thêm xuống dòng cuối cùng sau phần tử cuối
    if ($index_exclude_file_format < count($backup_upgrade_vbot_exclude_file) - 1) {
      echo "\n";
    }
  }
}
?></textarea>
                              </div>
                            </div>
                            <center>
                              <button type="button" name="show_all_file_in_directoryyyy" class="btn btn-success rounded-pill" onclick="show_all_file_in_directory('<?php echo $HTML_VBot_Offline . '/' . $Backup_Dir_Save_VBot; ?>', 'show_all_file_folder_Backup_Program')">Danh Sách Tệp Sao Lưu VBot</button>
                              <br /><br />
                              <div class="limited-height" id="show_all_file_folder_Backup_Program"></div>
                            </center>
                          </div>
                          </div>
                        </div>
                      </div>
                      <div class="card accordion" id="accordion_button_cau_hinh_Cap_nhat_Vbot">
                        <div class="card-body">
                          <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_cau_hinh_Cap_nhat_Vbot" aria-expanded="false" aria-controls="collapse_button_cau_hinh_Cap_nhat_Vbot">
                            Cập Nhật Chương Trình VBot:
                          </h5>
                          <div id="collapse_button_cau_hinh_Cap_nhat_Vbot" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_cau_hinh_Cap_nhat_Vbot">
                            <div class="alert alert-primary" role="alert"> <div class="row mb-3">
                              <label class="col-sm-3 col-form-label">Tạo Bản Sao Lưu Trước Khi Cập Nhật: <i class="bi bi-question-circle-fill" onclick="show_message('Khi được bật, Bản sao lưu được tạo ra trước khi cập nhật sẽ được tải lên Google Drive')"></i> :</label>
                              <div class="col-sm-9">
                                <div class="form-switch">
                                  <input class="form-check-input border-success" type="checkbox" name="make_a_backup_before_updating_vbot" id="make_a_backup_before_updating_vbot" <?php echo $Config['backup_upgrade']['vbot_program']['upgrade']['backup_before_updating'] ? 'checked' : ''; ?>>
                                </div>
                              </div>
                            </div>
                            <div class="row mb-3">
                              <label for="vbot_program_upgrade_keep_the_file_folder" class="col-sm-3 col-form-label">Giữ lại Tệp, Thư Mục Không Cập Nhật <font color="blue" size="6" title="Không Bắt Buộc Nhập">*</font> <i class="bi bi-question-circle-fill" onclick="show_message('Giữ lại tệp hoặc thư mục không cho phép cập nhật, mỗi tệp hoặc thư mục là 1 dòng, nếu là tệp tin thì cần có đầy đủ tên và đuôi của tệp, ví dụ giữ lại tệp: <b>Config.json</b>, giữ lại thư mục: <b>eng</b>')"></i> :</label>
                              <div class="col-sm-9">
                                <textarea class="form-control border-success" rows="5" name="vbot_program_upgrade_keep_the_file_folder" id="vbot_program_upgrade_keep_the_file_folder">
<?php
$excludeFilesFolder_Vbot_upgrade = isset($Config['backup_upgrade']['vbot_program']['upgrade']['keep_file_directory']) ? $Config['backup_upgrade']['vbot_program']['upgrade']['keep_file_directory'] : [];
if (!empty($excludeFilesFolder_Vbot_upgrade)) {
  foreach ($excludeFilesFolder_Vbot_upgrade as $index_exclude_files_folder_Vbot_UPGRADE => $item_exclude_files_folder_VBot_upgrade) {
    echo htmlspecialchars($item_exclude_files_folder_VBot_upgrade);
    // Không thêm xuống dòng cuối cùng sau phần tử cuối
    if ($index_exclude_files_folder_Vbot_UPGRADE < count($excludeFilesFolder_Vbot_upgrade) - 1) {
      echo "\n";
    }
  }
}
?></textarea>
                              </div>
                            </div>
                          </div>
                          </div>
                        </div>
                      </div>
                    </div>
                    </div>
                  </div>
                  <div class="card">
                    <div class="card-body">
                      <h5 class="card-title">Giao diện Web <i class="bi bi-question-circle-fill" onclick="show_message('Cấu hình Cài Đặt khi Sao Lưu và Cập Nhật Giao diện Web')"></i>:</h5>
                <div class="alert alert-info" role="alert">       <div class="card accordion" id="accordion_button_sao_luu_giao_dien">
					  
                        <div class="card-body">
                          <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_sao_luu_giao_dien" aria-expanded="false" aria-controls="collapse_button_sao_luu_giao_dien">
                            Sao Lưu Giao Diện WebUI VBot:
                          </h5>
                          <div id="collapse_button_sao_luu_giao_dien" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_sao_luu_giao_dien">
                          <div class="alert alert-primary" role="alert">  <div class="row mb-3">
                              <label class="col-sm-3 col-form-label">Đồng bộ lên Google Drive: <i class="bi bi-question-circle-fill" onclick="show_message('Khi được bật, Bản sao lưu sẽ được tải lên Google Drive')"></i> :</label>
                              <div class="col-sm-9">
                                <div class="form-switch">
                                  <input class="form-check-input border-success" type="checkbox" name="backup_web_interface_google_drive" id="backup_web_interface_google_drive" <?php echo $Config['backup_upgrade']['web_interface']['backup']['backup_to_cloud']['google_drive'] ? 'checked' : ''; ?>>
                                </div>
                              </div>
                            </div>
                            <?php
                            echo input_field('backup_web_interface_backup_path', 'Đường dẫn tệp sao lưu:', htmlspecialchars((string)($Config['backup_upgrade']['web_interface']['backup']['backup_path'] ?? '')), 'readonly', 'text', '', '', '', 'Tên Thư Mục Sao Lưu Tệp, Nếu thư mục không tồn tại sẽ tự động được tạo mới', 'border-danger', '', '', '', '', '');
                            echo input_field('backup_web_interface_limit_backup_files', 'Giới hạn tệp sao lưu tối đa', htmlspecialchars((string)($Config['backup_upgrade']['web_interface']['backup']['limit_backup_files'] ?? 5)), '', 'number', '1', '1', '20', 'Tối đa số lượng tệp tin sao lưu trên hệ thống, nếu nhiều hơn giới hạn cho phép sẽ tự động xóa file cũ nhất', 'border-success', '', '', '', '', '');
                            ?>
                            <div class="row mb-3">
                              <label for="backup_upgrade_web_interface_exclude_files_folder" class="col-sm-3 col-form-label">Bỏ qua file, thư mục không sao lưu <font color="blue" size="6" title="Không Bắt Buộc Nhập">*</font> <i class="bi bi-question-circle-fill" onclick="show_message('Mỗi thư mục hoặc file sẽ là 1 dòng, nếu là file sẽ cần có đầy đủ đuôi mở rộng của file, ví dụ: <b>123.mp3</b>')"></i> :</label>
                              <div class="col-sm-9">
                                <textarea class="form-control border-success" rows="5" name="backup_upgrade_web_interface_exclude_files_folder" id="backup_upgrade_web_interface_exclude_files_folder">
<?php
$excludeFilesFolder_Vbot_web_interface = isset($Config['backup_upgrade']['web_interface']['backup']['exclude_files_folder']) ? $Config['backup_upgrade']['web_interface']['backup']['exclude_files_folder'] : [];
if (!empty($excludeFilesFolder_Vbot_web_interface)) {
  foreach ($excludeFilesFolder_Vbot_web_interface as $index_exclude_files_folder_web_interface => $item_exclude_files_folder_web_interface) {
    echo htmlspecialchars($item_exclude_files_folder_web_interface);
    // Không thêm xuống dòng cuối cùng sau phần tử cuối
    if ($index_exclude_files_folder_web_interface < count($excludeFilesFolder_Vbot_web_interface) - 1) {
      echo "\n";
    }
  }
}
?></textarea>
                              </div>
                            </div>
                            <div class="row mb-3">
                              <label for="backup_upgrade_web_interface_exclude_file_format" class="col-sm-3 col-form-label">Bỏ qua định dạng tệp không sao lưu <font color="blue" size="6" title="Bắt Buộc Nhập">*</font> <i class="bi bi-question-circle-fill" onclick="show_message('Mỗi định dạng tệp là 1 dòng, cần có dấu <b>.</b> ở trước định dạng tệp ví dụ: <b>.mp3</b> hoặc <b>.mp4</b>')"></i> :</label>
                              <div class="col-sm-9">
                                <textarea class="form-control border-success" rows="5" name="backup_upgrade_web_interface_exclude_file_format" id="backup_upgrade_web_interface_exclude_file_format">
<?php
$backup_upgrade_web_interface_exclude_file = isset($Config['backup_upgrade']['web_interface']['backup']['exclude_file_format']) ? $Config['backup_upgrade']['web_interface']['backup']['exclude_file_format'] : [];
if (!empty($backup_upgrade_web_interface_exclude_file)) {
  foreach ($backup_upgrade_web_interface_exclude_file as $index_exclude_file_format_web_interface => $exclude_file_format_web_interface) {
    echo htmlspecialchars($exclude_file_format_web_interface);
    // Không thêm xuống dòng cuối cùng sau phần tử cuối
    if ($index_exclude_file_format_web_interface < count($backup_upgrade_web_interface_exclude_file) - 1) {
      echo "\n";
    }
  }
}
?></textarea>
                              </div>
                            </div>
                          </div>
                          </div>
                        </div>
                      </div>
                      <div class="card accordion" id="accordion_button_cap_nhat_giao_dien">
                        <div class="card-body">
                          <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_cap_nhat_giao_dien" aria-expanded="false" aria-controls="collapse_button_cap_nhat_giao_dien">
                            Cập Nhật Giao Diện WebUI VBot:
                          </h5>
                          <div id="collapse_button_cap_nhat_giao_dien" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_cap_nhat_giao_dien">
                          <div class="alert alert-primary" role="alert">  <div class="row mb-3">
                              <label class="col-sm-3 col-form-label">Tạo Bản Sao Lưu Trước Khi Cập Nhật: <i class="bi bi-question-circle-fill" onclick="show_message('Khi được bật, Bản sao lưu được tạo ra trước khi cập nhật sẽ được tải lên Google Drive')"></i> :</label>
                              <div class="col-sm-9">
                                <div class="form-switch">
                                  <input class="form-check-input border-success" type="checkbox" name="make_a_backup_before_updating_interface" id="make_a_backup_before_updating_interface" <?php echo $Config['backup_upgrade']['web_interface']['upgrade']['backup_before_updating'] ? 'checked' : ''; ?>>
                                </div>
                              </div>
                            </div>
                            <div class="row mb-3">
                              <label for="vbot_web_interface_upgrade_keep_the_file_folder" class="col-sm-3 col-form-label">Giữ lại Tệp, Thư Mục Không Cập Nhật <font color="blue" size="6" title="Bắt Buộc Nhập">*</font> <i class="bi bi-question-circle-fill" onclick="show_message('Giữ lại tệp hoặc thư mục không cho phép cập nhật, mỗi tệp hoặc thư mục là 1 dòng, nếu là tệp tin thì cần có đầy đủ tên và đuôi của tệp, ví dụ giữ lại tệp: <b>Config.json</b>, giữ lại thư mục: <b>eng</b>')"></i> :</label>
                              <div class="col-sm-9">
                                <textarea class="form-control border-success" rows="5" name="vbot_web_interface_upgrade_keep_the_file_folder" id="vbot_web_interface_upgrade_keep_the_file_folder">
<?php
$excludeFilesFolder_web_interface_upgrade = isset($Config['backup_upgrade']['web_interface']['upgrade']['keep_file_directory']) ? $Config['backup_upgrade']['web_interface']['upgrade']['keep_file_directory'] : [];
if (!empty($excludeFilesFolder_web_interface_upgrade)) {
  foreach ($excludeFilesFolder_web_interface_upgrade as $index_exclude_files_folder_web_interface_UPGRADE => $item_exclude_files_folder_web_interface_upgrade) {
    echo htmlspecialchars($item_exclude_files_folder_web_interface_upgrade);
    // Không thêm xuống dòng cuối cùng sau phần tử cuối
    if ($index_exclude_files_folder_web_interface_UPGRADE < count($excludeFilesFolder_web_interface_upgrade) - 1) {
      echo "\n";
    }
  }
}
?></textarea>
                              </div>
                            </div>
                          </div>
                        </div>
                      </div>
                      </div>
                    </div>
                  </div>
                  </div>
                </div>
              </div>
              </div>
            </div>
            <div class="card accordion" id="accordion_button_Cloud_backup">
              <div class="card-body">
                <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_Cloud_Backup" aria-expanded="false" aria-controls="collapse_button_Cloud_Backup">
                  Cấu Hình Tải Lên Bản Sao Lưu Dữ Liệu - Cloud Backup&nbsp;<i class="bi bi-cloud-check"></i>&nbsp;:
				  <?php echo $Config['backup_upgrade']['google_cloud_drive']['active'] ? '<font color=green>&nbsp;Đang Bật</font>' : '<font color=red>&nbsp;Đang Tắt</font>'; ?>
                </h5>
                <div id="collapse_button_Cloud_Backup" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_Cloud_Backup">
                 <div class="alert alert-success" role="alert"> <div class="card">
                    <div class="card-body">
                      <h5 class="card-title">Google Cloud Drive <i class="bi bi-question-circle-fill" onclick="show_message('Cấu hình thiết lập đồng bộ dữ liệu lên Google Cloud Drive<br/>- Nếu có nhiều thiết bị cần đồng bộ lên Google Cloud Drive thì cần thay đổi tên của 3 thư mục để tránh bị trùng lặp với dữ liệu của thiết bị khác<br/><a href=\'https://docs.google.com/document/d/1-VTi9MOAgQoR8jZrhN9FlZxjWsq2vDuy/edit?usp=drive_link&ouid=106149318613102395200&rtpof=true&sd=true\' target=\'_blank\'><b>Hướng dẫn tạo file json</b></a>')"></i> | <a href="GCloud_Drive.php" title="Truy Cập"> <i class="bi bi-box-arrow-up-right"></i> Truy Cập</a> :</h5>
					<div class="alert alert-primary" role="alert">
                      <?php
                      echo "
						<div class='row mb-3'>
						  <label class='col-sm-3 col-form-label'>
							Kích hoạt 
							<i class='bi bi-question-circle-fill' onclick=\"show_message('Bật hoặc Tắt chức năng sao lưu dữ liệu lên Google Cloud Drive')\"></i> :
						  </label>
						  <div class='col-sm-9'>
							<div class='form-switch'>
							  <input class='form-check-input border-success' type='checkbox' 
									 name='google_cloud_drive_active' id='google_cloud_drive_active' 
									 " . ($Config['backup_upgrade']['google_cloud_drive']['active'] ? 'checked' : '') . ">
							</div>
						  </div>
						</div>";
                      echo input_field('gcloud_drive_backup_folder_name', "Tên Thư Mục Cha Sao Lưu <font color='red' size='6' title='Bắt Buộc Nhập'>*</font>", $Config['backup_upgrade']['google_cloud_drive']['backup_folder_name'], false, 'text', "Tên Thư Mục Sao Lưu Trên Google Cloud Drive (Thư Mục Cha), Nếu thư mục không tồn tại sẽ tự động được tạo mới");
                      echo input_field('gcloud_drive_backup_folder_vbot_name', "Tên Thư Mục Sao Lưu Chương Trình VBot <font color='red' size='6' title='Bắt Buộc Nhập'>*</font>", $Config['backup_upgrade']['google_cloud_drive']['backup_folder_vbot_name'], false, 'text', "Tên Thư Mục Sao Lưu Chương Trình VBot Trên Google Cloud Drive (Thư Mục Con), Nếu thư mục không tồn tại sẽ tự động được tạo mới");
                      echo input_field('gcloud_drive_backup_folder_interface_name', "Tên Thư Mục Sao Lưu Giao Diện VBot <font color='red' size='6' title='Bắt Buộc Nhập'>*</font>", $Config['backup_upgrade']['google_cloud_drive']['backup_folder_interface_name'], false, 'text', "Tên Thư Mục Sao Lưu Giao Diện VBot Trên Google Cloud Drive (Thư Mục Con), Nếu thư mục không tồn tại sẽ tự động được tạo mới");
                      echo select_field(
                        'gcloud_drive_sharing_permission',
                        "Quyền Truy Cập Bản Sao Lưu <i class='bi bi-question-circle-fill' onclick=\"show_message('Chỉ mình tôi: giữ dữ liệu riêng tư trong tài khoản Google Drive.<br/>Bất kỳ ai có đường liên kết: người có liên kết có thể xem và tải bản sao lưu.')\"></i>",
                        ['private' => 'Chỉ mình tôi - Khuyến nghị', 'anyone_with_link' => 'Bất kỳ ai có đường liên kết'],
                        isset($Config['backup_upgrade']['google_cloud_drive']['sharing_permission']) ? $Config['backup_upgrade']['google_cloud_drive']['sharing_permission'] : 'private', []);
                      echo select_field(
                        'gcloud_drive_setAccessType',
                        "Kiểu Loại Truy Cập <i class='bi bi-question-circle-fill' onclick=\"show_message('- Để giá trị là offline thì sẽ tự động làm mới lại mã token xác thực khi hết hạn<br/>- Để giá trị là online thì mỗi lần mã token xác thực hết hạn bạn cần lấy lại bằng thao tác thủ công')\"></i>",
                        ['offline' => 'Offline (Tự động làm mới Token) - Mặc Định', 'online' => 'Online (Làm mới Token thủ công)'],
                        $Config['backup_upgrade']['google_cloud_drive']['setAccessType'], []);
                      echo select_field(
                        'gcloud_drive_setPrompt',
                        "Đặt Lời Nhắc Khi Xác Thực 
							 <i class='bi bi-question-circle-fill' 
								onclick=\"show_message('- none: Không hiển thị bất kỳ trang yêu cầu quyền nào từ Google.<br/><br/>Nếu người dùng đã đăng nhập và đã cấp quyền, họ sẽ được chuyển hướng ngay lập tức.<br/><br/>Nếu không có quyền hoặc người dùng chưa đăng nhập, yêu cầu sẽ trả về lỗi.<br/><br/>- consent: Luôn yêu cầu người dùng đồng ý cấp quyền.<br/><br/>- select_account: Hiển thị danh sách tài khoản Google để người dùng chọn.<br/><br/>- consent select_account: Hiển thị cả hộp chọn tài khoản và yêu cầu người dùng xác nhận lại quyền.')\"></i>",
                        [
                          'none' => 'None (Không hiển thị)',
                          'consent' => 'Consent (Yêu cầu đồng ý cấp quyền) - Mặc Định',
                          'select_account' => 'Select Account (Chọn tài khoản muốn dùng)',
                          'consent select_account' => 'Consent Select Account (Chọn và Yêu cầu đồng ý cấp quyền)'
                        ], $Config['backup_upgrade']['google_cloud_drive']['setPrompt'], []);

				echo input_field('gcloud_drive_backup_url_ui', 'Giao Diện Cấu Hình Xác Thực', "http://$serverIp/GCloud_Drive.php", 'disabled', 'text', '', '', '', '', 'border-danger', '<i class="bi bi-arrow-return-right"></i> Đi Tới', "GCloud_Drive.php", 'btn btn-success border-danger', 'link', '_blank');

                      ?>
                    </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            </div>

            <div class="card accordion" id="accordion_button_wakeup_reply_source">
              <div class="card-body">
                <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_wakeup_reply_source" aria-expanded="false" aria-controls="collapse_button_wakeup_reply_source">
                  Chế Độ Câu Phản Hồi (Khi Được Đánh Thức) <i class="bi bi-question-circle-fill" onclick="show_message('Khi được bật, Đánh thức Bot bằng giọng nói thì Bot sẽ phản hồi lại bằng file âm thanh Audio khi lần đầu tiên được đánh thức<br/> Chỉ chấp nhận file âm thanh .mp3')"></i> :
				  <?php echo $Config['smart_config']['smart_wakeup']['wakeup_reply']['active'] ? '<font color=green>&nbsp;Đang Bật</font>' : '<font color=red>&nbsp;Đang Tắt</font>'; ?></h5>
                <div id="collapse_button_wakeup_reply_source" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_wakeup_reply_source">
				<div class="alert alert-success" role="alert">
                  <div class="row mb-3">
                    <label class="col-sm-3 col-form-label">Kích hoạt chế độ câu phản hồi <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc Tắt chế độ câu phản hồi')"></i> :</label>
                    <div class="col-sm-9">
                      <div class="form-switch">
                        <input class="form-check-input border-success" type="checkbox" name="wakeup_reply_active" id="wakeup_reply_active" <?php echo $Config['smart_config']['smart_wakeup']['wakeup_reply']['active'] ? 'checked' : ''; ?>>
                      </div>
                    </div>
                  </div>
                  <center>
                    <button type="button" class="btn btn-primary rounded-pill" onclick="loadWakeupReply('<?php echo $VBot_Offline; ?>')" data-bs-toggle="tooltip" data-bs-placement="bottom" data-bs-original-title="Hiển Thị Danh Sách Câu Phản Hồi">Hiển Thị Danh Sách Câu Phản Hồi</button>
                    <button type="button" class="btn btn-success rounded-pill" onclick="show_create_audio_WakeUP_Reply()" data-bs-toggle="tooltip" data-bs-placement="bottom" data-bs-original-title="Tạo File Âm Thanh Câu Phản Hồi">Tạo File Âm Thanh</button>
                    <button type="button" class="btn btn-warning rounded-pill" onclick="reload_hotword_config('wakeup_reply')" data-bs-toggle="tooltip" data-bs-placement="bottom" data-bs-original-title="Tự động tìm scan các file âm thanh .mp3 trong thư mục wakeup_reply để cấu hình trong Config.json">Scan Và Ghi Mới</button>
                  </center><br />
                  <table class="table table-bordered border-primary">
                    <tbody>
                      <tr>
                        <td style="text-align: center; vertical-align: middle;">
                          <label for="upload_files_wakeup_reply">
                            <font color="blue">Tải lên file âm thanh Câu Phản Hồi .mp3</font>
                          </label>
                          <div class="input-group">
                            <input class="form-control border-success" type="file" name="upload_files_wakeup_reply[]" id="upload_files_wakeup_reply" accept=".mp3" multiple>
                            <button class="btn btn-primary border-success" type="button" onclick="uploadFilesWakeUP_Reply()"><i class="bi bi-arrow-bar-up"></i> Tải Lên</button>
                          </div>
                        </td>
                      </tr>
                    </tbody>
                  </table>

                  <div style="display: none;" id="displayResults_create_audio_WakeUP_Reply">
                    <div class="input-group mb-3">
                      <span class="input-group-text border-success text-danger" id="basic-addon1">Nguồn Tạo Tệp Âm Thanh:</span>
                      <select id="audio_reply_type" onchange="handleAudioReplyType()" class="form-select border-success">
                        <option selected>Chọn Nguồn TTS....</option>
                        <option value="wakeup_reply_tts_gcloud">TTS Google Cloud (JSON File)</option>
                        <option value="wakeup_reply_tts_zalo">TTS Zalo (Sử Dụng KEY)</option>
                        <option value="wakeup_reply_tts_edge">TTS Microsoft Edge</option>
                      </select>
                    </div>
                    <div id="tts_audio_reply_options"></div>
                  </div>
                  <div id="displayResults_wakeup_reply"></div>
                </div>
              </div>
            </div>
            </div>

      <div class="card accordion" id="accordion_button_sys_speak_cmd">
      <div class="card-body">
      <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_sys_speak_cmd" aria-expanded="false" aria-controls="collapse_button_sys_speak_cmd">
      Lệnh Điều Khiển Hệ Thống SYSTEM <i class="bi bi-question-circle-fill" onclick="show_message('Sử dụng câu lệnh tương ứng để điều khiển 1 số chức năng trong hệ thống SYSTEM mà chương trình cho phép')"></i>:
	  <?php echo $Config['voice_command_system']['active'] ? '<font color=green>&nbsp;Đang Bật</font>' : '<font color=red>&nbsp;Đang Tắt</font>'; ?></h5>
      <div id="collapse_button_sys_speak_cmd" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_sys_speak_cmd">
<div class="alert alert-success" role="alert">
                <div class="row mb-3">
                  <label class="col-sm-3 col-form-label">Kích hoạt <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc Tắt để sử dụng các lệnh bằng giọng nói để điều khiển, can thiệp vào hệ thống SYSTEM')"></i> :</label>
                  <div class="col-sm-9">
                    <div class="form-switch">
                      <input class="form-check-input border-success" type="checkbox" name="voice_command_system_active" id="voice_command_system_active" <?php echo $Config['voice_command_system']['active'] ? 'checked' : ''; ?>>
                    </div>
                  </div>
                </div>
				<?php
				echo input_field('voice_command_system_threshold', "Ngưỡng Kết Quả Tối Thiểu <font color='red' size='6' title='Bắt Buộc Nhập'>*</font>", htmlspecialchars((string)($Config['voice_command_system']['minimum_result_threshold'] ?? 0.75)), 'required', 'number', '0.01', '0.01', '1.0', 'Ngưỡng so sánh câu lệnh với kết quả tối thiểu', 'border-success', '', '', '', '', '');
				echo input_field('voice_command_file_json', 'Đường Dẫn Tệp Dữ Liệu', htmlspecialchars($VBot_Offline.'resource/SYS_CMD.json'), 'disabled', 'text', '', '', '', '', 'border-danger', '<i class="bi bi-eye"></i> Xem File', 'readJSON_file_path(\'' . $VBot_Offline . '/resource/SYS_CMD.json\')', 'btn btn-success border-danger', 'onclick', '');
				echo input_field('voice_command_url_ui', 'Quản Lý, Cấu Hình Lệnh', "http://$serverIp/Sys_Cmd.php", 'disabled', 'text', '', '', '', '', 'border-danger', '<i class="bi bi-arrow-return-right"></i> Đi Tới', "Sys_Cmd.php", 'btn btn-success border-danger', 'link', '_blank');
				?>
      </div>
      </div>
      </div>
      </div>

            <div class="card">
              <div class="card-body">
                <h5 class="card-title">Chế Độ Hội Thoại/Trò Chuyện Liên Tục <i class="bi bi-question-circle-fill" onclick="show_message('Khi được bật Bạn chỉ cần gọi Bot 1 lần, sau khi bot trả lời xong sẽ tự động lắng nghe tiếp và lặp lại (cho tới khi Bạn không còn yêu cầu nào nữa)')"></i> :</h5>
                <div class="alert alert-success" role="alert"> <div class="row mb-3">
                  <label class="col-sm-3 col-form-label">Kích hoạt chế độ hội thoại <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc Tắt chế độ hội thoại')"></i> :</label>
                  <div class="col-sm-9">
                    <div class="form-switch">
                      <input class="form-check-input border-success" type="checkbox" name="conversation_mode" id="conversation_mode" <?php echo $Config['smart_config']['smart_wakeup']['conversation_mode'] ? 'checked' : ''; ?>>
                    </div>
                  </div>
                </div>
                <?php
                  $dc = $Config['smart_config']['smart_wakeup']['device_context'] ?? [];
                ?>
                <section class="card border-primary mt-2 mb-0">
                  <div class="card-body py-3">
                    <h6 class="card-title text-primary"><i class="bi bi-clock-history me-1"></i> Ghi nhớ thiết bị theo loa và phiên</h6>
                    <input type="hidden" name="device_context_present" value="1">
                    <?php foreach ([
                      ['active','Ghi nhớ thiết bị',true,'Sau khi bật điều hòa, bạn có thể nói Đặt 26 độ. Mỗi loa và mỗi phiên có ngữ cảnh riêng. Tùy chọn này không tự mở mic.'],
                      ['timeout_sec','Thời gian ghi nhớ (giây)',90,'Từ 1 đến 3600 giây. Giới hạn riêng của Home Assistant và TV vẫn được áp dụng nếu ngắn hơn.',3600],
                      ['max_turns','Số lệnh tiếp nối tối đa',6,'Từ 1 đến 30 lệnh cho cùng thiết bị. Sau đó hãy nhắc lại tên thiết bị.',30],
                      ['clear_on_topic_change','Quên khi đổi chủ đề',true,'Xóa mục tiêu trước khi tiếp tục chủ đề khác. Nếu tắt, ngữ cảnh vẫn hết hạn theo thời gian và số lượt.']
                    ] as $dcItem):
                      [$k,$title,$default,$tip] = $dcItem;
                      $v = $dc[$k] ?? $default;
                    ?>
                    <div class="row mb-2 align-items-center">
                      <label class="col-sm-3 col-form-label" for="dc_<?= $k ?>"><?= $title ?>
                        <button type="button" class="btn btn-link p-0" aria-label="Giải thích <?= $title ?>" onclick="event.preventDefault();show_message(this.title)" title="<?= htmlspecialchars($tip, ENT_QUOTES) ?>"><i class="bi bi-question-circle-fill"></i></button>
                      </label>
                      <div class="col-sm-9">
                        <?php if (is_bool($default)): ?>
                        <div class="form-switch"><input type="checkbox" role="switch" class="form-check-input border-success" name="dc_<?= $k ?>" id="dc_<?= $k ?>" <?= $v ? 'checked' : '' ?>></div>
                        <?php else: ?>
                        <input class="form-control border-success" type="number" min="1" max="<?= $dcItem[4] ?>" required name="dc_<?= $k ?>" id="dc_<?= $k ?>" value="<?= (int)$v ?>">
                        <?php endif; ?>
                      </div>
                    </div>
                    <?php endforeach; ?>
                    <div class="form-text">Nói “Quên thiết bị” để xóa mục tiêu hiện tại. Với IR nội bộ, nói “Lặp lại lệnh hồng ngoại”. Assist quản lý hội thoại riêng. Lưu và khởi động lại VBot để áp dụng.</div>
                    <a class="btn btn-outline-primary btn-sm mt-2" href="Runtime_Diagnostics.php#deviceMemory">Xem và xóa ngữ cảnh thiết bị</a>
                  </div>
                </section>
                <?php
                  $sf_cfg = $Config['smart_config']['smart_wakeup']['smart_followup'] ?? [];
                  $sf_active = array_key_exists('active', $sf_cfg) ? !empty($sf_cfg['active']) : true;
                  $sf_mode = $sf_cfg['mode'] ?? 'smart';
                  if (!in_array($sf_mode, ['smart', 'question_only', 'always'], true)) $sf_mode = 'smart';
                  $sf_timeout = floatval($sf_cfg['listen_timeout_sec'] ?? 6.0);
                  $sf_max_turns = intval($sf_cfg['max_turns'] ?? 6);
                  $sf_silent_exit = array_key_exists('silent_exit', $sf_cfg) ? !empty($sf_cfg['silent_exit']) : false;
                  $sf_play_ding = array_key_exists('play_ding', $sf_cfg) ? !empty($sf_cfg['play_ding']) : true;
                ?>
                <div class="card border-primary mt-2 mb-0">
                  <div class="card-body py-3">
                    <input type="hidden" name="smart_followup_present" value="1">
                    <h6 class="card-title mb-2 text-primary"><i class="bi bi-chat-dots-fill me-1"></i> Hội Thoại Nối Tiếp Thông Minh (Smart Follow-up)</h6>
                    <div class="row mb-2">
                      <label class="col-sm-3 col-form-label">Bật Hội thoại nối tiếp thông minh <i class="bi bi-question-circle-fill" onclick="show_message('Tự mở mic lắng nghe tiếp sau khi AI/Trợ lý trả lời xong hoặc hỏi ngược lại mà không cần gọi lại từ đánh thức (hoạt động cả khi tắt Chế độ hội thoại toàn cục). Tự kết thúc khi bạn nói Cảm ơn / Tạm biệt / Thôi được rồi, hoặc khi phát nhạc.')"></i> :</label>
                      <div class="col-sm-9 d-flex align-items-center">
                        <div class="form-switch">
                          <input class="form-check-input border-success" type="checkbox" name="smart_followup_active" id="smart_followup_active" <?php echo $sf_active ? 'checked' : ''; ?>>
                        </div>
                      </div>
                    </div>
                    <div class="row mb-2">
                      <label class="col-sm-3 col-form-label">Chế độ kích hoạt nghe tiếp <i class="bi bi-question-circle-fill" onclick="show_message('Thông minh: tự nghe tiếp sau câu trả lời AI/Trợ lý ảo và câu hỏi làm rõ (không nghe tiếp sau lệnh tắt/mở thiết bị đơn lẻ). Chỉ khi Bot hỏi lại: chỉ mở mic nếu câu trả lời kết thúc bằng câu hỏi. Luôn nghe tiếp: mở mic sau mọi câu trả lời (trừ phát nhạc và câu kết thúc).')"></i> :</label>
                      <div class="col-sm-9">
                        <select class="form-select border-success" name="smart_followup_mode" id="smart_followup_mode">
                          <option value="smart" <?php echo $sf_mode === 'smart' ? 'selected' : ''; ?>>Thông minh (Sau câu trả lời AI / Trợ lý &amp; câu hỏi ngược — Khuyên dùng)</option>
                          <option value="question_only" <?php echo $sf_mode === 'question_only' ? 'selected' : ''; ?>>Chỉ khi Bot hỏi ngược lại để làm rõ</option>
                          <option value="always" <?php echo $sf_mode === 'always' ? 'selected' : ''; ?>>Luôn nghe tiếp sau mọi câu trả lời (trừ phát nhạc)</option>
                        </select>
                      </div>
                    </div>
                    <div class="row mb-2">
                      <label class="col-sm-3 col-form-label">Thời gian chờ câu tiếp theo (giây) <i class="bi bi-question-circle-fill" onclick="show_message('Khoảng thời gian mở mic nghe tiếp ở lượt nối tiếp (2.5–15 giây, mặc định 6 giây). Hết thời gian mà bạn im lặng, hệ thống tự quay về trạng thái chờ.')"></i> :</label>
                      <div class="col-sm-9">
                        <input type="number" class="form-control border-success" name="smart_followup_listen_timeout" id="smart_followup_listen_timeout" min="2.5" max="15" step="0.5" value="<?php echo $sf_timeout; ?>">
                      </div>
                    </div>
                    <div class="row mb-2">
                      <label class="col-sm-3 col-form-label">Số lượt nối tiếp tối đa <i class="bi bi-question-circle-fill" onclick="show_message('Giới hạn số lượt tự nghe tiếp liên tục trong 1 phiên (1–20, mặc định 6) để tránh lặp vô hạn trong môi trường ồn.')"></i> :</label>
                      <div class="col-sm-9">
                        <input type="number" class="form-control border-success" name="smart_followup_max_turns" id="smart_followup_max_turns" min="1" max="20" step="1" value="<?php echo $sf_max_turns; ?>">
                      </div>
                    </div>
                    <div class="row mb-2">
                      <label class="col-sm-3 col-form-label">Khi hết thời gian chờ (im lặng) <i class="bi bi-question-circle-fill" onclick="show_message('Chọn cách VBot kết thúc lượt hội thoại nối tiếp khi hết thời gian chờ mà bạn không nói thêm gì: phát âm báo kết thúc (dong.mp3) theo mặc định, hoặc thoát êm chỉ tắt đèn LED.')"></i> :</label>
                      <div class="col-sm-9">
                        <select class="form-select border-success" name="smart_followup_exit_behavior" id="smart_followup_exit_behavior">
                          <option value="play_sound" <?php echo !$sf_silent_exit ? 'selected' : ''; ?>>Phát âm báo kết thúc (dong.mp3) — Mặc định</option>
                          <option value="silent" <?php echo $sf_silent_exit ? 'selected' : ''; ?>>Thoát êm khi im lặng (không phát âm báo)</option>
                        </select>
                      </div>
                    </div>
                    <div class="row mb-0">
                      <label class="col-sm-3 col-form-label">Phát tiếng báo (ding) đầu lượt nối tiếp <i class="bi bi-question-circle-fill" onclick="show_message('Bật để phát tiếng ding ngắn báo hiệu mic đã mở nghe câu tiếp theo; tắt nếu chỉ muốn báo bằng đèn LED cho yên tĩnh.')"></i> :</label>
                      <div class="col-sm-9 d-flex align-items-center">
                        <div class="form-switch">
                          <input class="form-check-input border-success" type="checkbox" name="smart_followup_play_ding" id="smart_followup_play_ding" <?php echo $sf_play_ding ? 'checked' : ''; ?>>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            </div>

            <div class="card">
              <div class="card-body">
                <h5 class="card-title">Chế Độ Xử Lý Đa Lệnh Trong 1 Câu Lệnh <i class="bi bi-question-circle-fill" onclick="show_message('Khi được Bật, sẽ kích hoạt chế độ xử lý nhiều hành động trong 1 câu lệnh, Ví dụ câu lệnh: <br/>- Bật đèn ngủ và tắt đèn phòng khách<br/> - Bật đèn phòng ngủ sau đó phát danh sách nhạc<br/> Từ khóa phân tách nhiều lệnh nằm trong file locale tại <b>resource/lang_keywords</b>')"></i> :</h5>
               <div class="alert alert-success" role="alert">
			   <div class="row mb-3">
                  <label class="col-sm-3 col-form-label">Kích hoạt chế độ xử lý đa lệnh <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc Tắt chế độ đa lệnh trong 1 câu')"></i> :</label>
                  <div class="col-sm-9">
                    <div class="form-switch">
                      <input class="form-check-input border-success" type="checkbox" name="multiple_command" id="multiple_command" <?php echo $Config['multiple_command']['active'] ? 'checked' : ''; ?>>
                    </div>
                  </div>
                </div>
                <div class="row mb-3">
                  <label class="col-sm-3 col-form-label">Tiếp tục được đánh thức, lắng nghe khi xử lý xong đa lệnh: <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc Tắt để tự động được đánh thức và lắng nghe câu lệnh tiếp theo, khi xử lý xong đa lệnh trong 1 câu<br/> - Yêu cầu Chế Độ Hội Thoại phải được kích hoạt để sử dụng')"></i> :</label>
                 <div class="col-sm-9">
                    <div class="form-switch">
                      <input class="form-check-input border-success" type="checkbox" name="continue_listening_after_commands" id="continue_listening_after_commands" <?php echo $Config['multiple_command']['continue_listening_after_commands'] ? 'checked' : ''; ?>>
                    </div>
                  </div>
                </div>
              </div>
              </div>
            </div>

      <div id="wakeOnLanConfiguration">
        <div class="alert alert-success" role="alert">
        <h5 class="card-title">Wake-on-LAN — Bật máy tính</h5>
        <input type="hidden" name="wol_settings_present" value="1">
        <div class="row mb-3">
          <label class="col-sm-3 col-form-label" for="wol-active">Bật Wake-on-LAN bằng web và giọng nói <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc Tắt chức năng bật máy tính qua Wake-on-LAN bằng WebUI và giọng nói')"></i> :</label>
          <div class="col-sm-9">
            <div class="form-switch">
              <input class="form-check-input border-success" type="checkbox" id="wol-active" name="wol_active" <?= vbotWakeOnLANActive($Config,dirname(__DIR__).'/resource/wake_on_lan/devices.json')?'checked':'' ?>>
            </div>
          </div>
        </div>
        <p class="form-text">Nhấn Lưu Cài Đặt để áp dụng, không cần khởi động lại VBot. Quản lý MAC và bật máy tại <a href="Wake_On_LAN.php">Wake-on-LAN</a>.</p>
        </div>
      </div>
            <div class="card">
              <div class="card-body">
                <h5 class="card-title">Đọc địa chỉ IP khi chương trình VBot khởi chạy:</h5>
               <div class="alert alert-success" role="alert"> <div class="row mb-3">
                  <label class="col-sm-3 col-form-label">Kích Hoạt <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc Tắt đọc thông tin khi Chương trình VBot khởi động như: Địa chỉ ip của thiết bị, v..v...')"></i> :</label>
                  <div class="col-sm-9">
                    <div class="form-switch">
                      <input class="form-check-input border-success" type="checkbox" name="read_information_startup" id="read_information_startup" <?php echo $Config['smart_config']['read_information_startup']['active'] ? 'checked' : ''; ?>>
                    </div>
                  </div>
                </div>
                <?php
                echo input_field('read_information_startup_read_number', 'Số lần đọc:', htmlspecialchars((string)($Config['smart_config']['read_information_startup']['read_number'] ?? 2)), '', 'number', '1', '1', '5', '<font color="red" size="6" title="Bắt Buộc Nhập">*</font>', 'border-success', '', '', '', '', '');
                ?>
              </div>
            </div>
            </div>
			
            <div class="card">
              <div class="card-body">
                <h5 class="card-title text-danger">Xử Lý Lỗi:</h5>
                <div class="alert alert-success" role="alert"> <div class="row mb-3">
                  <label class="col-sm-3 col-form-label text-danger">Khởi động lại hệ thống khi gặp sự cố hoặc lỗi bất ngờ: <i class="bi bi-question-circle-fill" onclick="show_message('Tự động khởi động lại chương trình VBot khi gặp sự cố hoặc có lỗi xảy ra bất ngờ, Sẽ chỉ hoạt động ở chế độ đang chạy Auto')"></i> :</label>
                  <div class="col-sm-9">
                    <div class="form-switch">
                      <input class="form-check-input border-success" type="checkbox" name="auto_restart_program_error" id="auto_restart_program_error" <?php echo $Config['smart_config']['auto_restart_program_error'] ? 'checked' : ''; ?>>
                    </div>
                  </div>
                </div>
                <div class="row mb-3">
                  <label class="col-sm-3 col-form-label text-danger">Tự động sửa lỗi đồng bộ, sai thời gian hệ thống: <i class="bi bi-question-circle-fill" onclick="show_message('Tự động sửa lỗi đồng bộ, sai thời gian trên hệ thống OS khi chương trình VBot khởi chạy')"></i> :</label>
                  <div class="col-sm-9">
                    <div class="form-switch">
                      <input class="form-check-input border-success" type="checkbox" name="fix_time_sync_error" id="fix_time_sync_error" <?php echo $Config['smart_config']['fix_time_sync_error'] ? 'checked' : ''; ?>>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            </div>
			
            <div class="card">
              <div class="card-body">
                <h5 class="card-title">Log Hệ Thống:</h5>
               <div class="alert alert-success" role="alert">  <div class="row mb-3">
                  <label class="col-sm-3 col-form-label">Bật, Tắt Logs Hệ Thống <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc Tắt log của toàn bộ chương trình khi được chạy')"></i> :</label>
                  <div class="col-sm-9">
                    <div class="form-switch">
                      <input class="form-check-input border-success" type="checkbox" name="log_active" id="log_active" <?php echo $Config['smart_config']['show_log']['active'] ? 'checked' : ''; ?>>
                    </div>
                  </div>
                </div>
                <?php
                echo select_field('log_display_style', 'Kiểu hiển Thị Logs',
                  [
                    'console' => 'console (Hiển thị log ra bảng điều khiển đầu cuối)',
                    'api' => 'api (Hiển thị log ra API, Web UI)',
                    'all' => 'all (Hiển thị log ra tất cả các đường trừ Dev_Logs.py)',
                    'dev_custom' => 'dev_custom (Dev_Logs.py Người Dùng Tự Code)'
                  ], $Config['smart_config']['show_log']['log_display_style'], []);
                $log_voice_latency_on = array_key_exists('voice_latency', $Config['smart_config']['show_log'] ?? [])
                  ? !empty($Config['smart_config']['show_log']['voice_latency'])
                  : true;
                ?>
                <div class="row mb-0">
                  <label class="col-sm-3 col-form-label" for="log_voice_latency">Hiển thị Log độ trễ từng chặng (Voice Latency) <i class="bi bi-question-circle-fill" onclick="show_message('Bật hoặc Tắt hiển thị dòng log [Voice Latency] STT | Xử lý/AI | TTS câu đầu | Phản hồi sau mỗi lượt hỏi đáp. Khi tắt sẽ ẩn khỏi dòng log cho gọn, bảng thống kê 10 lượt gần nhất trên trang Chẩn đoán Runtime vẫn hoạt động bình thường.')"></i> :</label>
                  <div class="col-sm-9 d-flex align-items-center">
                    <div class="form-switch">
                      <input class="form-check-input border-success" type="checkbox" name="log_voice_latency" id="log_voice_latency" <?php echo $log_voice_latency_on ? 'checked' : ''; ?>>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            </div>
			
            <div class="card">
              <div class="card-body">
                <h5 class="card-title">Sao lưu và khôi phục từng thành phần</h5>
                <div class="row g-2 mb-3">
                  <div class="col-md-4"><select name="component_key" class="form-select" aria-label="Thành phần">
                  <?php foreach($componentLabels as $ck=>$ct): if (!isset($Config[$ck])) continue; ?>
                    <option value="<?= $ck ?>" <?= ($_POST['component_key']??'')===$ck?'selected':'' ?>><?= $ct ?></option>
                  <?php endforeach; ?></select></div>
                  <div class="col-md-8"><button type="submit" name="component_action" value="save" class="btn btn-outline-primary" formnovalidate>Sao lưu phần đã lưu trên máy</button></div>
                  <div class="col-md-8"><select name="component_file" class="form-select" aria-label="Bản sao thành phần">
                    <option value="">Chọn bản sao đúng thành phần</option>
                    <?php foreach(array_reverse(glob($componentDir.'/*.json')?:[]) as $cf): ?>
                    <option><?= htmlspecialchars(basename($cf),ENT_QUOTES,'UTF-8') ?></option>
                    <?php endforeach; ?></select></div>
                  <div class="col-md-4"><button type="submit" name="component_action" value="restore" formnovalidate class="btn btn-outline-danger" onclick="return confirm('Khôi phục riêng thành phần này từ bản sao đã chọn?')">Khôi phục thành phần</button></div>
                </div>
                <h5 class="card-title">Khôi Phục Config.json <i class="bi bi-question-circle-fill" onclick="show_message('Khôi Phục Config.json từ tệp sao lưu trên hệ thống')"></i>:</h5>
                <div class="alert alert-success" role="alert"> <div class="row mb-3">
                  <label class="col-sm-3 col-form-label"><b>Tải Lên Tệp Và Khôi Phục:</b></label>
                  <div class="col-sm-9">
                    <div class="input-group">
                      <input class="form-control border-success" type="file" name="fileToUpload_configjson_restore" accept=".json">
                      <button class="btn btn-warning border-success" type="submit" name="start_recovery_config_json" value="khoi_phuc_tu_tep_tai_len" onclick="return confirmRestore('Bạn có chắc chắn muốn tải lên tệp để khôi phục dữ liệu Config.json không?')"><i class="bi bi-upload"></i> Tải Lên & Khôi Phục</button>
                    </div>
                  </div>
                </div>
                <div class="row mb-3">
                  <label class="col-sm-3 col-form-label text-primary"><b>Hoặc Chọn Tệp Khôi Phục:</b></label>
                  <div class="col-sm-9">
                    <?php
                    $jsonFiles = (glob($directoryPath_Backup_Config . '/*.json') ?: []);
                    $co_tep_BackUp_ConfigJson = true;
                    if (empty($jsonFiles)) {
                      $co_tep_BackUp_ConfigJson = false;
                      echo '<select class="form-select border-primary" name="backup_config_json_files" id="backup_config_json_files">';
                      echo '<option selected value="">Không có tệp khôi phục dữ liệu Config nào</option>';
                      echo '</select>';
                    } else {
                      $co_tep_BackUp_ConfigJson = true;
                      echo '<div class="input-group"><select class="form-select border-primary" name="backup_config_json_files" id="backup_config_json_files">';
                      echo '<option selected value="">Chọn Tệp Khôi Phục Dữ Liệu Config</option>';
                      usort($jsonFiles, static function($a,$b){ return @filemtime($b) <=> @filemtime($a); });
                      $historyLimit = 10;
                      foreach ($jsonFiles as $file) {
                        $fileName = basename($file);
                        $diffLabel = '';
                        if (--$historyLimit >= 0 && is_file($file) && !is_link($file) && is_readable($file) && filesize($file)<2097152) {
                          $old = json_decode((string)@file_get_contents($file), true);
                          if (is_array($old)) {
                            $changed = array_keys(array_diff_key($old, $Config));
                            foreach ($Config as $group=>$value)
                              if (!array_key_exists($group,$old) || $old[$group] !== $value) $changed[] = $group;
                            $diffLabel = ' · Khác hiện tại ở '.count($changed).' mục '.implode(', ',array_slice($changed,0,4));
                          } else $diffLabel = ' · JSON lỗi';
                        }
                        echo '<option value="' . htmlspecialchars($Config['backup_upgrade']['config_json']['backup_path'] . '/' . $fileName) . '">' . htmlspecialchars($fileName.$diffLabel) . '</option>';
                      }
                      echo '</select>';
                    }
                    if ($co_tep_BackUp_ConfigJson === true) {
                      echo '
                        <button class="btn btn-primary border-primary" name="start_recovery_config_json" value="khoi_phuc_tu_tep_he_thong" type="submit" onclick="return confirmRestore(\'Bạn có chắc chắn muốn khôi phục dữ liệu Config từ tệp sao lưu trên hệ thống\')">Khôi Phục</button>
                        <button type="button" class="btn btn-info border-primary" onclick="readJSON_file_path(\'get_value_backup_config\')"><i class="bi bi-eye"></i></button>
                        <button type="button" class="btn btn-success border-primary" title="Tải Xuống Tệp Sao Lưu Config" onclick="dowlaod_file_backup_json_config(\'get_value_backup_config\')"><i class="bi bi-download"></i></button>
                        <button type="button" class="btn btn-danger border-primary" title="Xóa Tệp Sao Lưu Config" onclick="delete_file_backup_json_config(\'get_value_backup_config\')"><i class="bi bi-trash"></i></button>
                        </div>';
                    }
                    ?>
                  </div>
                </div>
              </div>
            </div>
            </div>
			
            <div class="row mb-3">
              <center>
                <button type="button" class="btn btn-warning rounded-pill" onclick="readJSON_file_path('<?php echo $Config_filePath; ?>')"><i class="bi bi-eye"></i> Xem Tệp Config</button>
                <button type="button" class="btn btn-success rounded-pill" title="Tải Xuống file: Config.json" onclick="downloadFile('<?php echo $Config_filePath; ?>')"><i class="bi bi-download"></i> Tải Xuống</button>
              </center>
              <!-- Modal hiển thị tệp Config.json -->
              <div class="modal fade" id="myModal_Config" tabindex="-1" role="dialog" aria-labelledby="modalLabel_Config" aria-hidden="true">
                <div class="modal-dialog" id="modal_dialog_show_config" role="document">
                  <div class="modal-content">
                    <div class="modal-header">
                      <b>
                        <font color=blue>
                          <div id="name_file_showzz"></div>
                        </font>
                      </b>
                      <button type="button" class="close btn btn-danger" data-dismiss="modal_Config" aria-label="Close" onclick="$('#myModal_Config').modal('hide');">
                        <i class="bi bi-x-circle-fill"></i> Đóng
                      </button>
                    </div>
                    <div class="modal-body">
                      <p id="message_LoadConfigJson"></p>
                      <pre id="data" class="json"><code id="code_config" class="language-json"></code></pre>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>
    </form>
  </main>
  <script>
  (() => {
    // Includes selects generated by PHP helpers and sections loaded later.
    const root = document.getElementById('main');
    let sequence = 0;
    function detach() {
      for (const label of root.querySelectorAll('label[for]')) {
        const select = label.control;
        if (!select || select.tagName !== 'SELECT') continue;
        if (!select.hasAttribute('aria-label') && !select.hasAttribute('aria-labelledby')) {
          if (!label.id) {
            let id;
            do { id = 'vbot-select-label-' + (++sequence); } while (document.getElementById(id));
            label.id = id;
          }
          select.setAttribute('aria-labelledby', label.id);
        }
        label.removeAttribute('for');
      }
    }
    detach();
    new MutationObserver(records => {
      if (records.some(record => Array.from(record.addedNodes).some(node =>
        node.nodeType === 1 && (node.matches('select,label[for]') || node.querySelector('select,label[for]'))
      ))) detach();
    }).observe(root, {childList: true, subtree: true});
  })();
  </script>
  <!-- End #main -->
  <!-- ======= Footer ======= -->
  <?php
  include 'html_footer.php';
  ?>
  <!-- End Footer -->
  <!-- Nút cuộn lên -->
  <a href="#" title="Cuộn lên trên cùng" class="scroll-btn scroll-to-top d-flex align-items-center justify-content-center" onclick="scrollToTop(event)">
    <i class="bi bi-arrow-up-short"></i>
  </a>
  <!-- Nút cuộn xuống -->
  <a href="#" title="Cuộn xuống dưới cùng" class="scroll-btn scroll-to-bottom d-flex align-items-center justify-content-center" onclick="scrollToBottom(event)">
    <i class="bi bi-arrow-down-short"></i>
  </a>
  <!-- Template Main JS File -->
  <script src="assets/vendor/prism/prism.min.js?v=<?php echo $Cache_UI_Ver; ?>"></script>
  <script src="assets/vendor/prism/prism-json.min.js?v=<?php echo $Cache_UI_Ver; ?>"></script>
  <script src="assets/vendor/prism/prism-yaml.min.js?v=<?php echo $Cache_UI_Ver; ?>"></script>
  <?php
  include 'html_js.php';
  ?>
  <script>
    window.VBOT_WEBUI_ROOT_PATH = <?php echo json_encode(
      $directory_path,
      JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    ); ?>;
  </script>
  <script>
    function validateConfigSaveWithLoading() {
      if (!validateFormVBot()) return false;
      loading('show');
      return true;
    }
  </script>
  <script src="assets/js/Config.js?v=<?php echo $Cache_UI_Ver; ?>-assist4-usb1"></script>
<script>
document.getElementById('hass-refresh-registry').addEventListener('click', async function() {
 this.disabled=true; const status=document.getElementById('hass-refresh-status'); status.textContent='Đang đọc lại dữ liệu từ Home Assistant…';
 try {const data=new FormData(); data.set('action','refresh_hass'); data.set('csrf_token',window.VBOT_CSRF_TOKEN||'');
   const response=await fetch('Command_Test.php',{method:'POST',body:data,credentials:'same-origin'}); const result=await response.json();
   status.textContent=result.message||'Không làm mới được dữ liệu.';
 } catch(error) {status.textContent='Kh\u00f4ng l\u00e0m m\u1edbi \u0111\u01b0\u1ee3c d\u1eef li\u1ec7u Home_Assistant.json: '+error.message;}
});
document.getElementById('hass-refresh-states').addEventListener('click', async function() {
 const button=this; const status=document.getElementById('hass-refresh-states-status');
 button.disabled=true; status.textContent='\u0110ang t\u1ea3i danh s\u00e1ch th\u1ef1c th\u1ec3 t\u1eeb Home Assistant\u2026';
 try {
   const body=new URLSearchParams({action:'refresh',csrf_token:window.VBOT_CSRF_TOKEN||''});
   const response=await fetch('includes/php_ajax/Voice_Routines_Hass.php',{method:'POST',body,credentials:'same-origin',headers:{'X-CSRF-Token':window.VBOT_CSRF_TOKEN||''},cache:'no-store'});
   const result=await response.json();
   if(!response.ok||!result.success) throw new Error(result.message||'Kh\u00f4ng \u0111\u1ed3ng b\u1ed9 \u0111\u01b0\u1ee3c d\u1eef li\u1ec7u Home Assistant.');
   const count=Array.isArray(result.data&&result.data.get_hass_all)?result.data.get_hass_all.length:0;
   status.textContent=(result.message||'\u0110\u00e3 \u0111\u1ed3ng b\u1ed9 d\u1eef li\u1ec7u Home Assistant.')+' C\u00f3 '+count+' th\u1ef1c th\u1ec3 trong Home_Assistant.json.';
   window.dispatchEvent(new CustomEvent('vbot:hass-cache-updated'));
 } catch(error) {status.textContent='Kh\u00f4ng l\u00e0m m\u1edbi \u0111\u01b0\u1ee3c d\u1eef li\u1ec7u Home_Assistant.json: '+error.message;}
 finally {button.disabled=false;}
});
</script>
<script>
(() => {
  const initializeKeywordLanguageChecker = () => {
	const select = document.getElementById('keyword_language_check_file');
	const result = document.getElementById('keyword_language_check_result');
	const runButton = document.getElementById('keyword_language_check_run');
	const viewButton = document.getElementById('keyword_language_check_view');
	const downloadButton = document.getElementById('keyword_language_check_download');
	if (!select || !result || !runButton || !viewButton || !downloadButton) return;
	let reports = {};
	let lastCheckedFile = '';
	const escapeHtml = (value) => String(value ?? '').replace(/[&<>'"]/g, character => ({
	  '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;'
	})[character]);
	const renderList = (label, values, cssClass) => {
	  if (!Array.isArray(values) || values.length === 0) return '';
	  const shown = values.slice(0, 20).map(escapeHtml).join(', ');
	  const remaining = values.length > 20 ? ' … và ' + (values.length - 20) + ' mục khác' : '';
	  return '<div class="' + cssClass + '"><strong>' + label + ' (' + values.length + '):</strong> ' + shown + remaining + '</div>';
	};
	const render = (report) => {
	  if (!report) {
		result.className = 'small alert alert-warning mb-0';
		result.textContent = 'Không có dữ liệu kiểm tra cho file đã chọn.';
		return;
	  }
	  const valid = report.valid === true;
	  result.className = 'small alert ' + (valid ? 'alert-success' : 'alert-danger') + ' mb-0';
		result.innerHTML =
			'<div><strong>' + escapeHtml(report.file) + '</strong> — ' + escapeHtml(report.status) + '</div>' +
			'<div>Locale khai báo: <code>' + escapeHtml(report.locale || '(không có)') + '</code>; kích thước: ' + escapeHtml(report.size) + ' byte; kế thừa vi-VN: ' + (report.inherits ? 'Có' : 'Không') + '.</div>' +
			'<div>Nhóm nhận dạng: ' + escapeHtml((report.sections || []).join(', ') || '(không có)') + '.</div>' +
			renderList('Thiếu khóa', report.missing, 'text-warning') +
			renderList('Sai placeholder', report.placeholders, 'text-danger') +
			renderList('Sai kiểu dữ liệu', report.types, 'text-danger') +
			renderList('Keyword trùng nhóm', report.conflicts, 'text-warning');
	};
	select.addEventListener('change', () => {
	  lastCheckedFile = '';
	  downloadButton.disabled = true;
	  result.className = 'small alert alert-secondary mb-0';
	  result.textContent = 'Đã đổi file. Bấm Kiểm Tra để bắt đầu kiểm tra.';
	});
	viewButton.addEventListener('click', () => {
	  const languageDirectory = <?php echo json_encode(dirname(__DIR__) . '/resource/lang_keywords/', JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
	  readJSON_file_path(languageDirectory + select.value);
	});
	runButton.addEventListener('click', async () => {
	  const selectedFile = select.value;
	  runButton.disabled = true;
	  downloadButton.disabled = true;
	  result.className = 'small alert alert-info mb-0';
	  result.textContent = 'Đang đọc và kiểm tra file từ ổ đĩa...';
	  try {
		const url = 'Config.php?keyword_language_check=1&file=' + encodeURIComponent(selectedFile);
		const response = await fetch(url, {
		  method: 'GET',
		  headers: {'Accept': 'application/json'},
		  cache: 'no-store',
		  credentials: 'same-origin'
		});
		const payload = await response.json();
		if (!response.ok || payload.success !== true || !payload.report) {
		  throw new Error(payload.error || 'HTTP ' + response.status);
		}
		reports[selectedFile] = payload.report;
		lastCheckedFile = selectedFile;
		render(payload.report);
		downloadButton.disabled = false;
	  } catch (error) {
		lastCheckedFile = '';
		result.className = 'small alert alert-danger mb-0';
		result.textContent = 'Không thể kiểm tra file: ' + error.message;
	  } finally {
		runButton.disabled = false;
	  }
	});
	downloadButton.addEventListener('click', () => {
	  const report = lastCheckedFile === select.value ? reports[lastCheckedFile] : null;
	  if (!report) {
		result.className = 'small alert alert-warning mb-0';
		result.textContent = 'Không có dữ liệu báo cáo để tải xuống.';
		return;
	  }
	  const exportData = {
		report_schema: 1,
		generated_at: new Date().toISOString(),
		source_directory: 'resource/lang_keywords',
		...report
	  };
	  const blob = new Blob([JSON.stringify(exportData, null, 2) + '\n'], {type: 'application/json;charset=utf-8'});
	  const objectUrl = URL.createObjectURL(blob);
	  const link = document.createElement('a');
	  const baseName = String(report.file || 'language.json')
		.replace(/\.json$/i, '')
		.replace(/[^A-Za-z0-9._-]+/g, '_')
		.slice(0, 80) || 'language';
	  link.href = objectUrl;
	  link.download = baseName + '-lang-vbot-validation-report.json';
	  document.body.appendChild(link);
	  link.click();
	  link.remove();
	  window.setTimeout(() => URL.revokeObjectURL(objectUrl), 0);
	});
  };
  if (document.readyState === 'loading') {
	document.addEventListener('DOMContentLoaded', initializeKeywordLanguageChecker, {once: true});
  } else {
	initializeKeywordLanguageChecker();
  }
})();
</script>

  <script>
    //Xóa file backup Config
    function delete_file_backup_json_config(filePath) {
      if (filePath === "get_value_backup_config") {
        var get_value_backup_config = document.getElementById('backup_config_json_files').value;
        if (get_value_backup_config === "") {
          showMessagePHP("Không có tệp nào được chọn để tải xuống");
        } else {
          filePath = <?php echo json_encode(rtrim($managedConfigBackup ? $VBot_Offline : $directory_path, '/').'/'); ?> + get_value_backup_config;
          deleteFile(filePath);
        }
      } else {
        showMessagePHP("Không có tệp nào được chọn để tải xuống.");
      }
    }

    //Tải xuống file backup Config
    function dowlaod_file_backup_json_config(filePath) {
      if (filePath === "get_value_backup_config") {
        var get_value_backup_config = document.getElementById('backup_config_json_files').value;
        if (get_value_backup_config === "") {
          showMessagePHP("Không có tệp nào được chọn để tải xuống");
        } else {
          filePath = <?php echo json_encode(rtrim($managedConfigBackup ? $VBot_Offline : $directory_path, '/').'/'); ?> + get_value_backup_config;
          downloadFile(filePath);
        }
      } else {
        showMessagePHP("Không có tệp nào được chọn để tải xuống.");
      }
    }

    //xem nội dung file json
    function readJSON_file_path(filePath) {
      if (filePath === "get_value_backup_config") {
        //Lấy giá trị value của id: backup_config_json_files
        var get_value_backup_config = document.getElementById('backup_config_json_files').value;
        if (get_value_backup_config === "") {
          showMessagePHP("Không có tệp nào được chọn để xem nội dung");
        } else {
          filePath = <?php echo json_encode(rtrim($managedConfigBackup ? $VBot_Offline : $directory_path, '/').'/'); ?> + get_value_backup_config;
          read_loadFile(filePath);
          document.getElementById('name_file_showzz').textContent = "Tên File: " + filePath.split('/').pop();
          $('#myModal_Config').modal('show');
        }
      } else {
        read_loadFile(filePath);
        document.getElementById('name_file_showzz').textContent = "Tên File: " + filePath.split('/').pop();
        $('#myModal_Config').modal('show');
      }
    }
    //Thêm mới đài Radio
    let radioIndex = <?php echo count($radio_data); ?>;
    const maxRadios = <?php echo $Max_Radios; ?>;
    function addRadio() {
      if (radioIndex < maxRadios) {
        const table = document.getElementById('radio-table').getElementsByTagName('tbody')[0];
        const newRow = document.createElement('tr');
        newRow.id = 'radio-row-'+radioIndex;
        newRow.innerHTML =
          '<td><input type="text" class="form-control border-success" placeholder="Nhập tên đài" name="radio_name_'+radioIndex+'" id="radio_name_'+radioIndex+'"></td>' +
		  '<td><select class="form-select border-warning" id="radio_select_'+radioIndex+'" style="display:none;" onchange="updateRadioLinkName('+radioIndex+', this)"></select>' +
		  '<div class="input-group mb-3" id="link-group-'+radioIndex+'">' +
          '<input type="text" class="form-control border-success" placeholder="Nhập link đài" name="radio_link_'+radioIndex+'" id="radio_link_'+radioIndex+'">' +
		  '<button type="button" class="btn btn-primary" onclick="showRadioSelect('+radioIndex+', \'' + '<?php echo $HTML_VBot_Offline; ?>' + '\')"><i class="bi bi-list-task"></i></button>' +
          '</div></td>' +
          '<td style="text-align: center; vertical-align: middle;"><center>' +
          '<button type="button" class="btn btn-danger" id="delete-radio-'+radioIndex+'" onclick="delete_Dai_bao_Radio('+radioIndex+', null)"><i class="bi bi-trash"></i></button>' +
        '</center></td>';
        table.appendChild(newRow);
        radioIndex++;
      } else {
        show_message("<center>Bạn chỉ có thể thêm tối đa <b>" + maxRadios + "</b> đài radio</center>");
      }
    }

    //Thêm mới Báo, tin tức
    let newspaperIndex = <?php echo count($newspaper_data); ?>;
    const maxNewsPaper = <?php echo $Max_NewsPaper; ?>;
    function addNewsPaper() {
      if (newspaperIndex < maxNewsPaper) {
        const table = document.getElementById('newspaper-table').getElementsByTagName('tbody')[0];
        const newRow = document.createElement('tr');
        newRow.id = 'newspaper-row-' + newspaperIndex;
        newRow.innerHTML =
          '<td><input type="text" class="form-control border-success" placeholder="Nhập tên Báo, Tin Tức" name="newspaper_name_' + newspaperIndex + '" id="newspaper_name_' + newspaperIndex + '"></td>' +
          '<td><select class="form-select border-warning" id="newspaper_select_'+newspaperIndex+'" style="display:none;" onchange="updateNewsPaperLinkName('+newspaperIndex+', this)"></select>' +
		  '<div class="input-group mb-3" id="newspaper-link-group-'+newspaperIndex+'">' +
          '<input type="text" class="form-control border-success" placeholder="Nhập link/url Báo, Tin Tức" name="newspaper_link_' + newspaperIndex + '" id="newspaper_link_' + newspaperIndex + '">' +
		  '<button type="button" class="btn btn-primary" onclick="showNewsPaperSelect('+newspaperIndex+', \'' + '<?php echo $HTML_VBot_Offline; ?>' + '\')"><i class="bi bi-list-task"></i></button>' +
          '</div></td>' +
          '<td style="text-align: center; vertical-align: middle;"><center>' +
          '<button type="button" class="btn btn-danger" id="delete-newspaper-' + newspaperIndex + '" onclick="delete_NewsPaper(' + newspaperIndex + ', null)"><i class="bi bi-trash"></i></button>' +
        '</center></td>';
        table.appendChild(newRow);
        newspaperIndex++;
      } else {
        show_message("<center>Bạn chỉ có thể thêm tối đa <b>" + maxNewsPaper + "</b> kênh báo, tin tức</center>");
      }
    }

    // Cập nhật giá trị của thuộc tính onclick của nút sound_welcome_file_path vào nút nghe thử play_Audio_Welcome
    function updateButton_Audio_Welcome() {
      const selectElement = document.getElementById('sound_welcome_file_path');
      const filePath = '<?php echo $VBot_Offline; ?>' + selectElement.value;
      const button = document.getElementById('play_Audio_Welcome');
      if (button) {
        button.onclick = function() {
          playAudio(filePath);
        };
      }
    }

    //Dành cho Test LED DOA trực tiếp (gửi thẳng thông số đang chỉnh trên form xuống VBot)
    let ledDoaTestTimer = null;
    let ledDoaTestInFlight = false;
    function stopLedDoaLivePollOnly() {
      if (ledDoaTestTimer !== null) {
        clearInterval(ledDoaTestTimer);
        ledDoaTestTimer = null;
      }
      const btnStop = document.getElementById('btn_test_led_doa_stop');
      const infoEl = document.getElementById('led_doa_test_live_info');
      if (btnStop) btnStop.style.display = 'none';
      if (infoEl) infoEl.textContent = '';
    }
    function pollLedDoaLiveOnce() {
      if (ledDoaTestInFlight) return;
      ledDoaTestInFlight = true;
      fetch('includes/php_ajax/Check_Connection.php?dual_mic_stats=1', { credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          const infoEl = document.getElementById('led_doa_test_live_info');
          if (!infoEl || ledDoaTestTimer === null) return;
          if (d && d.success && d.dual_mic) {
            const dm = d.dual_mic;
            const deg = (Number(dm.doa_deg) || 0).toFixed(1);
            const coh = (Number(dm.coherence) || 0).toFixed(2);
            const dirLabel = Number(dm.doa_deg) < -12 ? '← Trái' : (Number(dm.doa_deg) > 12 ? 'Phải →' : '↑ Chính giữa');
            infoEl.innerHTML = '<span class="badge bg-info text-dark me-1">DOA: ' + deg + '° (' + dirLabel + ')</span> Đồng pha: <b>' + coh + '</b>';
          }
        })
        .catch(function () {})
        .finally(function () { ledDoaTestInFlight = false; });
    }
    function testLedDoaLive(enable) {
      if (<?php echo $Config['smart_config']['led']['active'] ? 'true' : 'false'; ?> === false) {
        show_message("Chế độ sử dụng Led không được kích hoạt");
        return;
      }
      if (!enable) {
        stopLedDoaLivePollOnly();
        const stopBody = new URLSearchParams({
          led_doa_test: '1',
          csrf_token: window.VBOT_CSRF_TOKEN || '',
          payload: JSON.stringify({ action: 'off' })
        });
        fetch('includes/php_ajax/Check_Connection.php', {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'X-CSRF-Token': window.VBOT_CSRF_TOKEN || '' },
          body: stopBody
        }).catch(function () {});
        return;
      }
      const doaCfg = {
        layout: document.getElementById('led_doa_layout')?.value || 'ring',
        offset_deg: parseFloat(document.getElementById('led_doa_offset_deg')?.value || '0') || 0,
        reverse_dir: !!document.getElementById('led_doa_reverse_dir')?.checked,
        pointer_color: (document.getElementById('led_doa_pointer_color')?.value || '00FFFF').replace(/^#/, ''),
        base_dim_pct: parseInt(document.getElementById('led_doa_base_dim_pct')?.value || '22', 10) || 22,
        width_leds: parseInt(document.getElementById('led_doa_width_leds')?.value || '3', 10) || 3
      };
      const thinkColor = (document.getElementById('led_think')?.value || '0000FF').replace(/^#/, '');
      loading("show");
      const body = new URLSearchParams({
        led_doa_test: '1',
        csrf_token: window.VBOT_CSRF_TOKEN || '',
        payload: JSON.stringify({
          action: "doa_test",
          value: thinkColor,
          doa_config: doaCfg
        })
      });
      fetch('includes/php_ajax/Check_Connection.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'X-CSRF-Token': window.VBOT_CSRF_TOKEN || '' },
        body: body
      })
        .then(function (r) { return r.json(); })
        .then(function (response) {
          loading("hide");
          if (response && response.success) {
            showMessagePHP(response.message, 4);
            const btnStop = document.getElementById('btn_test_led_doa_stop');
            if (btnStop) btnStop.style.display = '';
            if (ledDoaTestTimer === null) {
              pollLedDoaLiveOnce();
              ledDoaTestTimer = setInterval(pollLedDoaLiveOnce, 250);
            }
          } else {
            stopLedDoaLivePollOnly();
            show_message("Không thể thử LED DOA: " + ((response && response.message) || "Lỗi không xác định."));
          }
        })
        .catch(function (err) {
          loading("hide");
          stopLedDoaLivePollOnly();
          show_message("Không kết nối được VBot API: " + String(err));
        });
    }
    window.addEventListener('beforeunload', function () {
      if (ledDoaTestTimer !== null) {
        clearInterval(ledDoaTestTimer);
        ledDoaTestTimer = null;
        if (navigator.sendBeacon) {
          const stopBody = new URLSearchParams({
            led_doa_test: '1',
            csrf_token: window.VBOT_CSRF_TOKEN || '',
            payload: JSON.stringify({ action: 'off' })
          });
          navigator.sendBeacon('includes/php_ajax/Check_Connection.php', stopBody);
        }
      }
    });

    //Dành cho Test Led
    function test_led(action) {
      if (<?php echo $Config['smart_config']['led']['active'] ? 'true' : 'false'; ?> === false) {
        show_message("Chế độ sử dụng Led không được kích hoạt");
        return;
      }
      let led_action;
      let led_value = "";
      switch (action) {
        case "speak":
        case "pause":
        case "loading":
        case "startup":
        case "update":
        case "error":
          led_action = action;
          led_value = null;
          break;
        case "led_think":
          led_action = "think";
          led_value = document.getElementById(action)?.value || "";
          break;
        case "led_mute":
          led_action = "mute";
          led_value = document.getElementById(action)?.value || "";
          break;
        case "led_off":
          stopLedDoaLivePollOnly();
          led_action = "off";
          led_value = document.getElementById(action)?.value || "";
          break;
        default:
          show_message("Tham số truyền vào không hợp lệ");
          return;
      }
      loading("show");
      const data = JSON.stringify({
        "type": 2,
        "data": "led",
        "action": led_action,
        "value": led_value
      });
      const xhr = vbotCreateXhr();
      xhr.withCredentials = true;
      xhr.addEventListener("readystatechange", function() {
        if (this.readyState === 4) {
          if (this.status === 200) {
            const response = JSON.parse(this.responseText);
            if (response.success) {
              showMessagePHP(response.message, 3);
            } else {
              show_message("Yêu cầu không thành công: " + (response.message || "Lỗi không xác định."));
            }
            loading("hide");
          } else {
            show_message("Có lỗi xảy ra trong quá trình gửi yêu cầu.");
            loading("hide");
          }
        }
      });
      xhr.onerror = function() {
        show_message("Không thể kết nối tới server. Vui lòng kiểm tra kết nối mạng, Hoặc chương trình chưa được chạy");
        loading("hide");
      };
      xhr.open("POST", "<?php echo $Protocol . $serverIp . ':' . $Port_API; ?>");
      xhr.setRequestHeader("Content-Type", "application/json");
      xhr.send(data);
    }
  </script>
<script>
const gcloudVoices = <?= json_encode($gcloudVoices_TTS, JSON_UNESCAPED_UNICODE); ?>;
window.edgeVoices = <?= json_encode($edgeVoices_TTS, JSON_UNESCAPED_UNICODE); ?>;

function load_list_EdgeVoices_tts(select_tts_edge, notifyUser) {
    let selectVoice, selectLanguage, configuredVoice;
    if (select_tts_edge === "tts_edge") {
        selectVoice = document.getElementById("tts_edge_voice_name");
        selectLanguage = document.getElementById("tts_edge_language_code");
        configuredVoice = <?= json_encode($currentEdgeVoice, JSON_UNESCAPED_UNICODE); ?>;
    } else if (select_tts_edge === "tts_edge_ssml") {
        selectVoice = document.getElementById("tts_edge_ssml_voice_name");
        selectLanguage = document.getElementById("tts_edge_ssml_language_code");
        configuredVoice = <?= json_encode($edgeSsmlVoice, JSON_UNESCAPED_UNICODE); ?>;
    }
    if (!selectVoice || !selectLanguage || !Array.isArray(window.edgeVoices)) {
        return;
    }
    const previousVal = selectVoice.value || configuredVoice;
    let lang = selectLanguage.value;
    if (!notifyUser && lang !== "ALL" && previousVal) {
        const matchedSaved = window.edgeVoices.find(v => v.name === previousVal);
        if (matchedSaved && matchedSaved.language_code && matchedSaved.language_code !== lang) {
            selectLanguage.value = matchedSaved.language_code;
            lang = matchedSaved.language_code;
        }
    }
    const filtered = (lang === "ALL")
        ? window.edgeVoices.slice()
        : window.edgeVoices.filter(v => v.language_code === lang);
    selectVoice.innerHTML = "";
    filtered.forEach(v => {
        const option = document.createElement("option");
        option.value = v.name;
        const genderVi = v.gender === "FEMALE" ? "Nữ" : (v.gender === "MALE" ? "Nam" : v.gender);
        const prefix = (lang === "ALL") ? ("[" + v.language_code + "] ") : "";
        option.textContent = prefix + v.name + " (" + genderVi + (v.display_name ? " - " + v.display_name : "") + ")";
        if (v.name === previousVal) {
            option.selected = true;
        }
        selectVoice.appendChild(option);
    });
    if (selectVoice.options.length === 0 && previousVal) {
        const fallbackOpt = document.createElement("option");
        fallbackOpt.value = previousVal;
        fallbackOpt.textContent = previousVal;
        fallbackOpt.selected = true;
        selectVoice.appendChild(fallbackOpt);
    }
    if (notifyUser && typeof showMessagePHP === "function") {
        showMessagePHP("Đã tải " + selectVoice.options.length + " giọng đọc Microsoft Edge", 3);
    }
}

function load_list_GoogleVoices_tts(select_tts_gcloud) {
    let selectVoice;
    let selectLanguage;
    let currentVoice;
    if (select_tts_gcloud === "tts_ggcloud") {
        selectVoice = document.getElementById("tts_ggcloud_voice_name");
        selectLanguage = document.getElementById("tts_ggcloud_language_code");
        currentVoice = "<?php echo $currentVoice_gTTS; ?>";
    }
	else if (select_tts_gcloud === 'tts_ggcloud_key') {
		selectVoice = document.getElementById('tts_ggcloud_key_voice_name');
		selectLanguage = document.getElementById('tts_ggcloud_key_language_code');
		currentVoice = "<?php echo $Config['smart_config']['smart_answer']['text_to_speak']['tts_ggcloud_key']['voice_name']; ?>";
	}
    const lang = selectLanguage.value;
    selectVoice.innerHTML = "";
    gcloudVoices.filter(v => v.language_code === lang).sort((a, b) => {
            if (a.type !== b.type)
                return a.type.localeCompare(b.type);
            return a.name.localeCompare(b.name);
        }).forEach(v => {
            const option = document.createElement("option");
            option.value = v.name;
			option.textContent = v.name + ' (' + v.type + ' - ' + v.gender + ')';
            if (v.name === currentVoice)
                option.selected = true;
            selectVoice.appendChild(option);
        });
}

document.getElementById("tts_ggcloud_language_code").addEventListener("change", function(){
    load_list_GoogleVoices_tts("tts_ggcloud");
});
document.getElementById("tts_ggcloud_key_language_code").addEventListener("change", function () {
    load_list_GoogleVoices_tts("tts_ggcloud_key");
});
document.getElementById("tts_edge_language_code").addEventListener("change", function () {
    load_list_EdgeVoices_tts("tts_edge", true);
});
document.getElementById("tts_edge_ssml_language_code").addEventListener("change", function () {
    load_list_EdgeVoices_tts("tts_edge_ssml", true);
});

document.getElementById("hotword_select_wakeup").addEventListener("change", function () {
	selectHotwordWakeup();
});
	
document.addEventListener("DOMContentLoaded", function(){
  updateButton_Audio_Welcome();
  document.getElementById('sound_welcome_file_path').addEventListener('change', updateButton_Audio_Welcome)
  selectHotwordWakeup();
  load_list_GoogleVoices_tts("tts_ggcloud");
  load_list_GoogleVoices_tts("tts_ggcloud_key");
  load_list_EdgeVoices_tts("tts_edge", false);
  load_list_EdgeVoices_tts("tts_edge_ssml", false);
});
</script>
<script>
// Ẩn/hiện cả dòng chứa input hotword_engine_key
document.addEventListener('DOMContentLoaded', function () {
    const useKeySelect = document.getElementById('use_the_key_picovoice');
    const hotwordKeyInput = document.getElementById('hotword_engine_key');
    if (!useKeySelect || !hotwordKeyInput) {
        return;
    }
    const hotwordKeyRow = hotwordKeyInput.closest('.row');
    function updateHotwordKeyVisibility() {
        const isUserKey = useKeySelect.value === 'user';

        if (hotwordKeyRow) {
            hotwordKeyRow.style.display = isUserKey ? '' : 'none';
        }
    }
    updateHotwordKeyVisibility();
    useKeySelect.addEventListener('change', updateHotwordKeyVisibility);
});
</script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  const form = document.getElementById('hotwordForm');
  const container = document.getElementById('config-sections');
  const search = document.getElementById('config-section-search');
  const clearButton = document.getElementById('config-search-clear');
  const navigation = document.getElementById('config-quick-navigation');
  const navigationMenu = document.getElementById('config-quick-navigation-menu');
  const emptyState = document.getElementById('config-search-empty');
  if (!form || !container || !search || !clearButton || !navigation || !navigationMenu || !emptyState) return;

  const normalizeText = function (value) {
    return String(value || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '')
      .toLowerCase().replace(/\s+/g, ' ').trim();
  };
  const sections = [];
  const allCards = Array.from(container.querySelectorAll('.card'));
  const topLevelAlerts = Array.from(container.querySelectorAll('.alert')).filter(function (alert) {
    return !alert.parentElement.closest('.card') && !alert.parentElement.closest('.alert');
  });
  const searchableSections = allCards.concat(topLevelAlerts).sort(function (left, right) {
    return left.compareDocumentPosition(right) & Node.DOCUMENT_POSITION_FOLLOWING ? -1 : 1;
  });

  searchableSections.forEach(function (card, index) {
    const heading = card.querySelector(':scope > .card-body > .accordion-button, :scope > .card-body > .card-title, :scope > .card-header, :scope > .card-body > strong, :scope > .card-body > h1, :scope > .card-body > h2, :scope > .card-body > h3, :scope > .card-body > h4, :scope > .card-body > h5, :scope > .card-body > h6')
      || card.querySelector(':scope > .card-body label, :scope > label, :scope > strong')
      || null;
    const collapseSelector = heading && heading.getAttribute ? heading.getAttribute('data-bs-target') : null;
    const collapse = collapseSelector && collapseSelector.charAt(0) === '#'
      ? document.getElementById(collapseSelector.slice(1))
      : null;
    if (collapse && !container.contains(collapse)) return;

    if (!card.id) card.id = 'config-section-' + (index + 1);
    card.dataset.configSearch = normalizeText(card.textContent + (collapse ? ' ' + collapse.textContent : ''));
    const parentCollapses = [];
    let ancestor = heading ? heading.parentElement : card.parentElement;
    while (ancestor && ancestor !== container) {
      if (ancestor.classList && ancestor.classList.contains('accordion-collapse')) parentCollapses.unshift(ancestor);
      ancestor = ancestor.parentElement;
    }
    sections.push({element: card, heading: heading, collapse: collapse, parentCollapses: parentCollapses});

    const menuItem = document.createElement('button');
    menuItem.type = 'button';
    menuItem.className = 'dropdown-item text-wrap';
    menuItem.dataset.sectionId = card.id;
    menuItem.textContent = heading ? heading.textContent.replace(/\s+/g, ' ').trim() : ('Nhóm cấu hình ' + (index + 1));
    navigationMenu.appendChild(menuItem);
  });

  const applySearch = function () {
    const query = normalizeText(search.value);
    let visible = 0;
    sections.forEach(function (item) {
      const matched = !query || item.element.dataset.configSearch.includes(query);
      item.element.classList.toggle('config-section-search-hidden', !matched);
      if (matched) visible += 1;
    });
    emptyState.style.display = visible === 0 ? 'block' : 'none';
  };

  search.addEventListener('input', applySearch);
  clearButton.addEventListener('click', function () {
    search.value = '';
    applySearch();
    search.focus();
  });
  navigationMenu.addEventListener('click', function (event) {
    const menuItem = event.target.closest('[data-section-id]');
    if (!menuItem) return;
    const selected = sections.find(function (item) { return item.element.id === menuItem.dataset.sectionId; });
    if (!selected) return;
    const target = selected.heading;
    search.value = '';
    applySearch();
    if (window.bootstrap && bootstrap.Collapse) {
      const collapses = selected.parentCollapses.slice();
      if (selected.collapse) collapses.push(selected.collapse);
      collapses.forEach(function (collapse) {
        bootstrap.Collapse.getOrCreateInstance(collapse, {toggle: false}).show();
      });
    }
    navigation.textContent = 'Chuyển nhanh tới nhóm cấu hình...';
    if (window.bootstrap && bootstrap.Dropdown) bootstrap.Dropdown.getOrCreateInstance(navigation).hide();
    window.setTimeout(function () {
      (target || selected.element).scrollIntoView({behavior: 'smooth', block: 'start'});
    }, 350);
  });

  search.addEventListener('keydown', function (event) {
    if (event.key === 'Enter') event.preventDefault();
  });

  applySearch();
});
</script>
<script>window.configErrorFocus=<?= json_encode($configErrorFocus??null,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE) ?>;</script>
<script src="assets/js/config-validation-focus.js?v=<?php echo $Cache_UI_Ver; ?>"></script>
<link rel="stylesheet" href="assets/css/searchable-select.css?v=<?php echo $Cache_UI_Ver; ?>-search-menu-2">
<script src="assets/js/searchable-select.js?v=<?php echo $Cache_UI_Ver; ?>-search-menu-4" defer></script>
<script src="assets/js/config-button-actions.js?v=<?php echo $Cache_UI_Ver; ?>-search-menu-4" defer></script>

</body>

</html>
