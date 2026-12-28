<?php
#Code By: Vũ Tuyển
#Designed by: BootstrapMade
#GitHub VBot: https://github.com/marion001/VBot_Offline.git
#Facebook Group: https://www.facebook.com/groups/1148385343358824
#Facebook: https://www.facebook.com/TWFyaW9uMDAx
#Email: VBot.Assistant@gmail.com

date_default_timezone_set('Asia/Ho_Chi_Minh');
require_once __DIR__ . '/includes/Google_Drive_Token.php';
require_once __DIR__ . '/includes/OwnerJsonWrite.php';

//Khóa liên tiến trình dùng chung với Lib_System.py và ghi file bằng rename nguyên tử.
if (!function_exists('vbotAtomicWriteFile')) {
function vbotAtomicWriteFile($filePath, $content, $label = 'file', $alreadyLocked = false)
{
    if (!is_string($filePath) || $filePath === '' || !is_string($content)) {
        error_log('[PHP FILE ERROR] Dữ liệu ghi không hợp lệ: '.$label);
        return false;
    }
    $directory = dirname($filePath);
    if (!is_dir($directory)) {
        error_log('[PHP FILE ERROR] Thư mục không tồn tại: '.$directory);
        return false;
    }
    $root = dirname(__DIR__);
    if (in_array($filePath, [$root.'/resource/hass/Home_Assistant_Custom.json', $root.'/resource/hass/Home_Assistant.json'], true)
        && is_file($root.'/.vbot-managed-permissions')) {
        return vbotOwnerJsonWrite($filePath, $content);
    }
    if (!is_writable($directory) && ($alreadyLocked || in_array(basename($filePath), ['stt_token_google_cloud.json', 'tts_token_google_cloud.json'], true))) {
        return vbotOwnerJsonWrite($filePath, $content);
    }
    $lockHandle = $alreadyLocked ? null : @fopen($filePath.'.lock', 'c+');
    if (!$alreadyLocked && is_resource($lockHandle)) @chmod($filePath.'.lock',0777);
    if (!$alreadyLocked && ($lockHandle === false || !@flock($lockHandle, LOCK_EX))) {
        if (is_resource($lockHandle)) fclose($lockHandle);
        error_log('[PHP FILE ERROR] Không thể khóa file: '.$filePath);
        return false;
    }
    $tempPath = @tempnam($directory, '.vbot-json-');
    $success = false;
    try {
        if ($tempPath === false) throw new RuntimeException('Không thể tạo file tạm');
        $handle = @fopen($tempPath, 'wb');
        if ($handle === false) throw new RuntimeException('Không thể mở file tạm');
        $length = strlen($content);
        $written = 0;
        while ($written < $length) {
            $count = fwrite($handle, substr($content, $written));
            if ($count === false || $count === 0) {
                fclose($handle);
                throw new RuntimeException('Không thể ghi đủ nội dung');
            }
            $written += $count;
        }
        fflush($handle);
        if (function_exists('fsync')) @fsync($handle);
        fclose($handle);
        @chmod($tempPath, 0777);
        if (!@rename($tempPath, $filePath)) throw new RuntimeException('Không thể thay thế file đích');
        @chmod($filePath, 0777);
        $success = true;
    } catch (Throwable $error) {
        error_log('[PHP FILE ERROR] '.$label.': '.$error->getMessage());
    } finally {
        if (!$success && is_string($tempPath) && is_file($tempPath)) @unlink($tempPath);
        if (!$alreadyLocked) {
            flock($lockHandle, LOCK_UN);
            fclose($lockHandle);
        }
    }
    return $success;
}
}
require_once __DIR__ . '/includes/Config_Storage.php';

// Luôn ghi mọi lỗi PHP vào log chung, kể cả lỗi xảy ra khi đang nạp Config.json.
$phpErrorLog = __DIR__ . '/../resource/log/Vbot_error.log';
ini_set('log_errors', 1);
ini_set('error_log', $phpErrorLog);
error_reporting(E_ALL);

#tăng giới hạn bộ nhớ cho PHP
ini_set('memory_limit', '1G');
ini_set('upload_max_filesize', '300M');
ini_set('post_max_size', '300M');

//Thay đổi để trình duyệt tải lại dữ liệu cache js, css đã lưu trước đó
$Cache_UI_Ver = '1.3.6';

//Lấy đường dẫn đầy đủ tới tệp PHP hiện tại
//$current_file_path = __FILE__;

//Lấy đường dẫn thư mục chứa tệp PHP
$directory_path = dirname(__FILE__);

//Lấy HostName
$HostName = gethostname();

//Lấy User sở hữu thư mục VBot (tự nhận trên mọi OS/user, fallback 'pi')
$VBot_Root_Resolved = realpath(dirname(__DIR__));
$VBot_Offline = rtrim(
    $VBot_Root_Resolved !== false ? $VBot_Root_Resolved : dirname(__DIR__),
    '/\\'
) . DIRECTORY_SEPARATOR;

//Thư mục cha chứa VBot_Offline (vd: /home/pi, /home/tuyen, /opt)
$VBot_Base_Dir = rtrim(dirname(rtrim($VBot_Offline, '/\\')), '/\\');
if (!function_exists('vbotBaseDir')) {
    function vbotBaseDir() {
        global $VBot_Base_Dir;
        if (is_string($VBot_Base_Dir) && $VBot_Base_Dir !== '') {
            return $VBot_Base_Dir;
        }
        $root = realpath(dirname(__DIR__));
        return rtrim(dirname($root !== false ? $root : dirname(__DIR__)), '/\\');
    }
}

$GET_current_USER = "pi";
if (function_exists('posix_getpwuid')) {
    $vbotOwnerUid = @fileowner(rtrim($VBot_Offline, '/\\'));
    if (is_int($vbotOwnerUid)) {
        $vbotOwnerInfo = @posix_getpwuid($vbotOwnerUid);
        if (is_array($vbotOwnerInfo) && !empty($vbotOwnerInfo['name']) && $vbotOwnerInfo['name'] !== 'www-data') {
            $GET_current_USER = (string) $vbotOwnerInfo['name'];
        }
    }
}

//Lấy địa chỉ IP của máy chủ
$serverIp = isset($_SERVER['SERVER_ADDR']) ? $_SERVER['SERVER_ADDR'] : '127.0.0.1';

//Lấy địa chỉ IP của người dùng khi truy cập
$userIp = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '127.0.0.1';

//Đường dẫn ui html (tự động theo thư mục đặt WebUI, không cứng /home/pi/VBot_Offline/html)
$HTML_VBot_Offline = __DIR__;

$Backup_dir = $HTML_VBot_Offline . '/Backup_Upgrade/Backup_Config/';

//Đường dẫn đến tệp JSON
$Config_filePath = $VBot_Offline . 'Config.json';

//địa chỉ URL Repo Github, địa chỉ này sẽ dùng cho cập nhật, không được chỉnh sửa
$Github_Repo_Vbot = "https://github.com/marion001/VBot_Offline";

//Danh sách các file, thư mục cần loại trừ không cần scan và chmod 777
$excluded_items_chmod = ['.', '..', '__pycache__', '.git', 'venv', '.venv', 'node_modules', 'backup_so', 'Music_Local', 'TTS_Audio', 'robotx.txt', 'cpu_info', 'cpu_serial', '*.lock', '*.bak'];

//Đọc và giải mã dữ liệu JSON
$Config = null;

//biến lưu trữ thông báo php
$messages = [];
$Configuration_Load_Status = [
    'recovered' => false,
    'backup_file' => null,
    'error' => null
];

//Danh sách các đuôi file không cho phép tải xuống
$Restricted_Extensions = ['html', 'py', 'php', 'so', 'json', 'sh', 'key', 'pem'];

//Danh sách các định dạng hình ảnh hợp lệ
$allowed_image_types = ["jpg", "png", "jpeg", "gif"];

//Tối đa số lượng kênh đài báo radio được cho phép
$Max_Radios = 30;

//Tối đa số lượng trang báo, tin tức
$Max_NewsPaper = 50;

//Các định dạng file âm thanh cho phép tìm kiếm, tải lên và lựa chọn khi khởi động
$Allowed_Extensions_Audio = ['mp3', 'wav', 'ogg', 'aac'];

//Lấy giao thức (http hoặc https)
$serverPort = isset($_SERVER['SERVER_PORT']) ? (int)$_SERVER['SERVER_PORT'] : 80;
$Protocol = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || $serverPort === 443) ? "https://" : "http://";

//Lấy tên miền (ví dụ: 192.168.14.113)
$Domain = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : $serverIp;

//Lấy đường dẫn tới file hiện tại (ví dụ: /html/includes/php_ajax/Media_Player_Search.php)
$Path = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/';

//Kết hợp thành URL đầy đủ
$Current_URL = $Protocol . $Domain . $Path;

//ĐƯờng dẫn thư mục file backup Config
$Backup_dir = $HTML_VBot_Offline . '/Backup_Upgrade/Backup_Config/';

// Kiểm tra file không tồn tại hoặc rỗng
if (is_file($VBot_Offline . '.vbot-managed-permissions')) {
    $Backup_dir = $VBot_Offline . 'Backup_Upgrade/Backup_Config/';
}
$Config = vbotConfigLoadRecover($Config_filePath, $Backup_dir, $Configuration_Load_Status, !empty($VBot_Config_Read_Only));
if (!is_array($Config)) {
    error_log('[PHP Config ERROR] '.$Config_filePath.' | '.($Configuration_Load_Status['error'] ?? 'Không đọc được cấu hình.'));
    http_response_code(503);
    header('Cache-Control: no-store');
    header('Retry-After: 15');
    $message = 'Tạm thời không đọc được cấu hình VBot. Hãy tải lại trang sau khi quá trình cập nhật hoàn tất.';
    if ((defined('VBOT_JSON_API') && VBOT_JSON_API === true)
        || stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false
        || strcasecmp($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '', 'XMLHttpRequest') === 0) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => $message], JSON_UNESCAPED_UNICODE);
    } elseif (PHP_SAPI === 'cli') {
        header('Content-Type: text/plain; charset=utf-8');
        echo $message;
    } else {
        header('Content-Type: text/html; charset=utf-8');
        $isPageRead = in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true);
        ?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>VBot Assistant · Chưa đọc được cấu hình</title>
  <link rel="stylesheet" href="assets/vendor/bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="assets/vendor/bootstrap-icons/bootstrap-icons.css">
  <style>
    body { margin:0; background:#f5f7fb; color:#172d51; font-family:system-ui,sans-serif }
    .vbot-notice { max-width:34rem; margin:auto; background:white; border-top:4px solid #0d6efd }
    .vbot-notice summary { cursor:pointer }
    .vbot-notice a { text-decoration:none }
  </style>
</head>
<body>
  <main class="container min-vh-100 d-flex p-3">
    <section class="vbot-notice w-100 rounded-4 shadow-sm p-4 p-sm-5" aria-labelledby="notice-title">
      <div class="d-flex align-items-center justify-content-between mb-4">
        <span class="fw-semibold text-primary"><i class="bi bi-soundwave me-2" aria-hidden="true"></i>VBot Assistant</span>
        <span class="badge rounded-pill text-bg-light border text-secondary">HTTP 503</span>
      </div>
      <h1 class="h4 fw-bold mb-3" id="notice-title">Tạm thời không đọc được cấu hình VBot</h1>
      <p class="text-secondary">Nếu bạn đang cập nhật VBot, hãy chờ quá trình cập nhật hoàn tất rồi tải lại trang.</p>
      <div class="alert alert-warning d-flex gap-2 align-items-start mb-4">
        <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
        <span>Trong lúc cập nhật, hãy giữ nguồn điện và tránh chạy lại lệnh cập nhật.</span>
      </div>
      <a class="btn btn-primary w-100 py-2" href="<?= $isPageRead ? '' : '?' ?>">
        <i class="bi bi-arrow-clockwise me-1" aria-hidden="true"></i>Tải lại trang
      </a>
      <details class="mt-4 small text-secondary">
        <summary class="fw-semibold">Nếu vẫn không mở được trang</summary>
        <p class="mt-2 mb-0">Kiểm tra tệp <code>Config.json</code> có tồn tại, đúng định dạng JSON và tài khoản chạy WebUI có quyền đọc tệp. Xem nhật ký PHP để biết nguyên nhân cụ thể.</p>
      </details>
    </section>
  </main>
</body>
</html>
        <?php
    }
    exit;
}
$VBot_Config_Load_Snapshot = $Config;
//CSRF độc lập với đăng nhập: WebUI không yêu cầu mật khẩu vẫn phải có session/token hợp lệ.
$requestMethod = isset($_SERVER['REQUEST_METHOD']) ? strtoupper($_SERVER['REQUEST_METHOD']) : '';
$requestScript = basename(isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '');
function vbotWebSessionValid(): bool {
    $login = $_SESSION['user_login'] ?? null;
    $now = time();
    return is_array($login) && ($login['logged_in'] ?? false) === true
        && is_int($login['login_time'] ?? null)
        && $login['login_time'] <= $now && $now - $login['login_time'] < 43200;
}
$loginActive = !empty($Config['contact_info']['user_login']['active']);
$csrfProtectedPost = $requestMethod === 'POST' && $requestScript !== 'Login.php';
$needsAnonymousCsrfSession = !$loginActive && $requestMethod !== '' && $requestScript !== 'Login.php';

if ($csrfProtectedPost || $needsAnonymousCsrfSession) {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_set_cookie_params([
            'httponly' => true,
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'samesite' => 'Lax',
        ]);
        session_start();
    }
    if (
        !isset($_SESSION['vbot_csrf_token'])
        || !is_string($_SESSION['vbot_csrf_token'])
        || strlen($_SESSION['vbot_csrf_token']) < 64
    ) {
        $_SESSION['vbot_csrf_token'] = bin2hex(random_bytes(32));
    }
    if (!$csrfProtectedPost && defined('VBOT_JSON_API') && VBOT_JSON_API === true && session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
}

if ($csrfProtectedPost) {
    $sessionToken = isset($_SESSION['vbot_csrf_token']) ? $_SESSION['vbot_csrf_token'] : '';
    $requestToken = isset($_SERVER['HTTP_X_CSRF_TOKEN'])
        ? $_SERVER['HTTP_X_CSRF_TOKEN']
        : (isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '');
    if (!is_string($sessionToken) || $sessionToken === '' || !is_string($requestToken) || !hash_equals($sessionToken, $requestToken)) {
        error_log('[PHP SECURITY] Đã chặn POST thiếu hoặc sai CSRF token: '.$requestScript);
        http_response_code(403);
        if (defined('VBOT_JSON_API') && VBOT_JSON_API === true) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'status' => 'error', 'message' => 'CSRF token không hợp lệ hoặc đã hết hạn.']);
        } else {
            //Form POST thường (không phải AJAX): thay vì trả về câu chữ trơn khiến
            //trình duyệt kẹt trên trang trắng, trả về trang thông báo ngắn rồi tự
            //quay lại đúng trang vừa gửi bằng GET để nhận CSRF token mới.
            header('Content-Type: text/html; charset=utf-8');
            header('Cache-Control: no-store');
            $csrfBackUrl = (isset($_SERVER['REQUEST_URI']) && is_string($_SERVER['REQUEST_URI']) && $_SERVER['REQUEST_URI'] !== '')
                ? $_SERVER['REQUEST_URI']
                : '/';
            $csrfBackUrlJs = json_encode($csrfBackUrl, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT);
            if (!is_string($csrfBackUrlJs) || $csrfBackUrlJs === '') {
                $csrfBackUrlJs = "'/'";
            }
            echo '<!DOCTYPE html><html lang="vi"><head><meta charset="utf-8">'
                . '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
                . '<title>Yêu cầu bị từ chối</title>'
                . '<style>html,body{height:100%;margin:0}body{font-family:system-ui,-apple-system,"Segoe UI",sans-serif;display:flex;align-items:center;justify-content:center;background:#f6f8fa;color:#24292f}'
                . '.vbot-csrf-box{max-width:460px;text-align:center;padding:28px 32px;border:1px solid #d0d7de;border-radius:12px;background:#fff;box-sizing:border-box}'
                . '.vbot-csrf-box h1{font-size:1.15rem;margin:0 0 10px;color:#cf222e}.vbot-csrf-box p{margin:6px 0;color:#57606a}.vbot-csrf-box a{color:#0969da}</style></head><body>'
                . '<div class="vbot-csrf-box"><h1>Yêu cầu bị từ chối</h1>'
                . '<p>CSRF token không hợp lệ hoặc đã hết hạn.</p>'
                . '<p>Phiên làm việc đã hết hạn, trang sẽ tự tải lại sau <b id="vbot_csrf_countdown">3</b> giây...</p>'
                . '<p><a href="' . htmlspecialchars($csrfBackUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">Bấm vào đây nếu trang không tự tải lại</a></p></div>'
                . '<script>(function(){var s=3,e=document.getElementById("vbot_csrf_countdown");'
                . 'var t=setInterval(function(){s--;if(e)e.textContent=Math.max(s,0);if(s<=0){clearInterval(t);location.replace('
                . $csrfBackUrlJs
                . ');}},1000);})();</script>'
                . '</body></html>';
        }
        exit;
    }
    //Khi login bật (hoặc là JSON API không render html_head.php), đóng khóa session ngay sau khi kiểm tra CSRF.
    //Khi login tắt trên trang HTML, giữ session mở tới html_head.php để xuất token cho giao diện rồi đóng.
    if (($loginActive || (defined('VBOT_JSON_API') && VBOT_JSON_API === true)) && session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
}

if (defined('VBOT_JSON_API') && VBOT_JSON_API === true) {
    // API luôn ghi lỗi vào log nhưng không đưa Warning/Notice/HTML vào phản hồi JSON.
    ini_set('display_errors', 0);
    ini_set('display_startup_errors', 0);
    ini_set('html_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', $phpErrorLog);
    error_reporting(E_ALL);
} elseif (isset($Config['web_interface']['errors_display']) && $Config['web_interface']['errors_display'] === true) {
    //Bật hiển thị và ghi toàn bộ lỗi PHP vào log chung của VBot.
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    ini_set('log_errors', 1);
    ini_set('error_log', $phpErrorLog);
    error_reporting(E_ALL);
} else {
    // Chỉ tắt hiển thị trên giao diện; mọi lỗi vẫn luôn được ghi vào Vbot_error.log.
    ini_set('display_errors', 0);
    ini_set('display_startup_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', $phpErrorLog);
    error_reporting(E_ALL);
}

$stt_token_google_cloud = $VBot_Offline . $Config['smart_config']['smart_wakeup']['speak_to_text']['stt_ggcloud']['authentication_json_file'];
$tts_token_google_cloud = $VBot_Offline . $Config['smart_config']['smart_answer']['text_to_speak']['tts_ggcloud']['authentication_json_file'];

//Bảo đảm các tệp xác thực Google Cloud luôn tồn tại và là JSON hợp lệ.
//Chỉ khởi tạo khi thiếu, tuyệt đối không ghi đè thông tin xác thực đã có.
foreach ([$stt_token_google_cloud, $tts_token_google_cloud] as $googleCloudTokenFile) {
    if (!file_exists($googleCloudTokenFile)) {
        if (vbotAtomicWriteFile($googleCloudTokenFile, '{}', basename($googleCloudTokenFile))) {
            if (!@chmod($googleCloudTokenFile, 0777)) {
                error_log('[PHP FILE ERROR] Không thể đặt quyền 0777 cho: '.$googleCloudTokenFile);
            }
        } else {
            error_log('[PHP FILE ERROR] Không thể khởi tạo tệp Google Cloud: '.$googleCloudTokenFile);
        }
    }
}
$Backlist_File_Name = $VBot_Offline . $Config['smart_config']['backlist_file_name'];

#ĐƯờng dẫn lưu file backup Vbot
$Backup_Dir_Save_VBot = $Config['backup_upgrade']['vbot_program']['backup']['backup_path'];

#Đường dẫn lưu file backup Web UI
$Backup_Dir_Save_Web = $Config['backup_upgrade']['web_interface']['backup']['backup_path'];

$Download_Path = $Config['backup_upgrade']['download_path'];

$Extract_Path = $Config['backup_upgrade']['extract_path'];

//Thông tin kết nối SSH
#sudo apt-get install php-ssh2
#$ssh_host = $Config['ssh_server']['ssh_host'];
$ssh_host = $serverIp;
$ssh_port = $Config['ssh_server']['ssh_port'];
$ssh_user = $Config['ssh_server']['ssh_username'];
$ssh_password = $Config['ssh_server']['ssh_password'];

if (!function_exists('vbotSetFullPermissions')) {
    function vbotSetFullPermissions($path, $label = 'tệp/thư mục')
    {
        global $ssh_host, $ssh_port, $ssh_user, $ssh_password;
        clearstatcache(true, $path);
        $currentPermissions = @fileperms($path);
        if ($currentPermissions !== false && (($currentPermissions & 0777) === 0777)) {
            return true;
        }
        if (@chmod($path, 0777)) {
            return true;
        }
        if (
            function_exists('ssh2_connect') &&
            function_exists('ssh2_sftp') &&
            function_exists('ssh2_sftp_chmod')
        ) {
            $connection = @ssh2_connect($ssh_host, intval($ssh_port));
            if ($connection && @ssh2_auth_password($connection, $ssh_user, $ssh_password)) {
                $sftp = @ssh2_sftp($connection);
                if ($sftp && @ssh2_sftp_chmod($sftp, $path, 0777)) {
                    return true;
                }
            }
        }
        error_log('Không thể đặt quyền 0777 cho ' . $label . ': ' . $path);
        return false;
    }
}

// Ghi lỗi nâng cấp theo một định dạng chung. error_log đã được trỏ tới
// resource/log/Vbot_error.log ở đầu tệp này.
if (!function_exists('vbotUpgradeReportError')) {
    function vbotUpgradeReportError(&$messages, $component, $step, $detail)
    {
        $component = strtoupper((string) $component);
        $step = trim((string) $step);
        $detail = trim((string) $detail);
        $logMessage = '[UPGRADE ' . $component . ' ERROR] [' . $step . '] ' . $detail;
        error_log($logMessage);
        $messages[] = "<font color=red><b>- Lỗi tại bước " . htmlspecialchars($step, ENT_QUOTES, 'UTF-8') . ":</b> "
            . htmlspecialchars($detail, ENT_QUOTES, 'UTF-8') . "</font><br/>";
        return false;
    }
}

// Khóa dùng chung cho cập nhật chương trình và WebUI. flock được hệ điều hành
// tự giải phóng nếu PHP bị dừng đột ngột; marker chỉ bảo vệ Config.json và
// cung cấp thời gian bắt đầu để hiển thị trạng thái.
if (!function_exists('vbotAcquireUpgradeLock')) {
    function vbotAcquireUpgradeLock($rootPath, &$messages, $component, &$lockHandle, &$markerPath)
    {
        $rootPath = rtrim((string) $rootPath, '/\\') . DIRECTORY_SEPARATOR;
        $lockPath = $rootPath . '.vbot_upgrade.lock';
        $markerPath = $rootPath . '.program_upgrade_in_progress';
        $lockHandle = @fopen($lockPath, 'c+');
        if ($lockHandle === false || !@flock($lockHandle, LOCK_EX | LOCK_NB)) {
            if (is_resource($lockHandle)) fclose($lockHandle);
            $lockHandle = null;
            clearstatcache(true, $markerPath);
            $markerAge = is_file($markerPath) ? max(0, time() - (int) @filemtime($markerPath)) : 0;
            $remaining = max(1, 1800 - min(1799, $markerAge));
            vbotUpgradeReportError($messages, $component, 'khóa cập nhật', 'Một tiến trình cập nhật khác đang hoạt động');
            $messages[] = "<font color=orange><b>- Thời gian dự kiến còn lại: "
                . sprintf('%02d phút %02d giây', intdiv($remaining, 60), $remaining % 60)
                . ". Khóa hệ thống sẽ chỉ được mở khi tiến trình hiện tại kết thúc.</b></font>";
            return false;
        }

        // Lấy được flock nghĩa là không còn updater thật; marker hiện có chỉ là cờ bị sót.
        @unlink($markerPath);
        if (@file_put_contents($markerPath, date('c') . "\n", LOCK_EX) === false) {
            @flock($lockHandle, LOCK_UN);
            fclose($lockHandle);
            $lockHandle = null;
            return vbotUpgradeReportError($messages, $component, 'tạo cờ cập nhật', 'Không thể tạo cờ bảo vệ Config.json');
        }
        vbotSetFullPermissions($lockPath, 'khóa cập nhật dùng chung');
        vbotSetFullPermissions($markerPath, 'cờ bảo vệ Config khi nâng cấp');
        register_shutdown_function(function () use (&$lockHandle, $markerPath) {
            @unlink($markerPath);
            if (is_resource($lockHandle)) {
                @flock($lockHandle, LOCK_UN);
                @fclose($lockHandle);
            }
            $lockHandle = null;
        });
        return true;
    }
}

if (!function_exists('vbotUpgradeValidatePackage')) {
    function vbotUpgradeValidatePackage($root, array $requiredPaths, &$messages, $component)
    {
        $root = rtrim($root, '/\\');
        if (!is_dir($root)) {
            return vbotUpgradeReportError($messages, $component, 'kiểm tra gói', 'Thư mục gói cập nhật không tồn tại: ' . $root);
        }
        if ($component === 'INTERFACE' && is_file(__DIR__.'/includes/OwnerJsonWrite.php')) {
            $requiredPaths[] = (in_array('html/Configuration.php', $requiredPaths, true) ? 'html/' : '').'includes/OwnerJsonWrite.php';
        }
        if ($component === 'PROGRAM' && is_file(dirname(__DIR__).'/Audio_Devices.py') && !glob($root.'/Audio_Devices*.so')) {
            $requiredPaths[] = 'Audio_Devices.py';
        }
        foreach ($requiredPaths as $relativePath) {
            $path = $root . '/' . ltrim($relativePath, '/\\');
            if (!is_file($path) || !is_readable($path) || filesize($path) <= 0) {
                return vbotUpgradeReportError($messages, $component, 'kiểm tra gói', 'Thiếu hoặc không đọc được tệp bắt buộc: ' . $relativePath);
            }
        }
        return true;
    }
}

if (!function_exists('vbotUpgradeValidateAlternativeFiles')) {
    function vbotUpgradeValidateAlternativeFiles($root, array $requiredGroups, &$messages, $component)
    {
        $root = rtrim($root, '/\\');
        foreach ($requiredGroups as $label => $patterns) {
            $found = false;
            foreach ((array) $patterns as $pattern) {
                foreach ((array) glob($root . '/' . ltrim($pattern, '/\\'), GLOB_NOSORT) as $path) {
                    if (is_file($path) && is_readable($path) && filesize($path) > 0) {
                        $found = true;
                        break 2;
                    }
                }
            }
            if (!$found) {
                return vbotUpgradeReportError(
                    $messages,
                    $component,
                    'kiểm tra gói',
                    'Thiếu mô-đun bắt buộc ' . $label . ' (chấp nhận: ' . implode(', ', (array) $patterns) . ')'
                );
            }
        }
        return true;
    }
}

if (!function_exists('vbotUpgradeValidateJson')) {
    function vbotUpgradeValidateJson($path, &$messages, $component, $label)
    {
        $content = @file_get_contents($path);
        if ($content === false) {
            return vbotUpgradeReportError($messages, $component, 'kiểm tra JSON', 'Không thể đọc ' . $label);
        }
        json_decode($content, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return vbotUpgradeReportError($messages, $component, 'kiểm tra JSON', $label . ' không hợp lệ: ' . json_last_error_msg());
        }
        return true;
    }
}

if (!function_exists('vbotUpgradeLintPhpTree')) {
    function vbotUpgradeFindPhpCli()
    {
        $candidates = [];
        if (defined('PHP_BINARY') && is_string(PHP_BINARY) && PHP_BINARY !== '') {
            $candidates[] = PHP_BINARY;
        }
        if (defined('PHP_BINDIR') && is_string(PHP_BINDIR) && PHP_BINDIR !== '') {
            $candidates[] = rtrim(PHP_BINDIR, '/\\') . '/php';
        }
        $candidates[] = '/usr/bin/php';
        $candidates[] = '/usr/local/bin/php';

        if (DIRECTORY_SEPARATOR === '/') {
            $commandOutput = [];
            $commandCode = 1;
            @exec('command -v php 2>/dev/null', $commandOutput, $commandCode);
            if ($commandCode === 0 && !empty($commandOutput[0])) {
                $candidates[] = trim($commandOutput[0]);
            }
        }

        foreach (array_unique($candidates) as $candidate) {
            $resolved = @realpath($candidate);
            if ($resolved === false || !is_file($resolved) || !is_executable($resolved)) continue;
            $binaryName = basename($resolved);
            if (preg_match('/^php(?:[0-9]+(?:\.[0-9]+)*)?(?:\.exe)?$/i', $binaryName)) {
                return $resolved;
            }
        }
        return null;
    }

    function vbotUpgradeLintPhpTree($root, &$messages, $component)
    {
        if (!is_dir($root)) {
            return vbotUpgradeReportError($messages, $component, 'kiểm tra PHP', 'Thư mục PHP không tồn tại: ' . $root);
        }
        $phpCli = vbotUpgradeFindPhpCli();
        if ($phpCli === null) {
            return vbotUpgradeReportError(
                $messages,
                $component,
                'kiểm tra môi trường PHP',
                'Không tìm thấy PHP CLI có quyền thực thi (thường là /usr/bin/php)'
            );
        }
        $checked = 0;
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
        );
        foreach ($iterator as $item) {
            if (!$item->isFile() || strtolower($item->getExtension()) !== 'php') continue;
            $output = [];
            $exitCode = 0;
            exec(escapeshellarg($phpCli) . ' -l ' . escapeshellarg($item->getPathname()) . ' 2>&1', $output, $exitCode);
            if ($exitCode !== 0) {
                return vbotUpgradeReportError(
                    $messages,
                    $component,
                    'kiểm tra cú pháp PHP',
                    $item->getFilename() . ': ' . implode(' ', $output)
                );
            }
            $checked++;
        }
        if ($checked === 0) {
            return vbotUpgradeReportError($messages, $component, 'kiểm tra PHP', 'Không tìm thấy tệp PHP trong gói giao diện');
        }
        $messages[] = "<font color=green>- Đã kiểm tra cú pháp <b>$checked</b> tệp PHP.</font><br/>";
        return true;
    }
}

if (!function_exists('vbotUpgradeTransactionalCopy')) {
    function vbotUpgradeTransactionalCopy($source, $destination, array $keepList, $rollbackRoot, &$messages, $component)
    {
        // Keep device-local CPU identity out of program updates, including
        // files that do not exist on the destination yet.
        if ($component === 'PROGRAM') {
            $keepList = array_values(array_unique(array_merge($keepList, ['cpu_info', 'cpu_serial'])));
        }
        $source = rtrim($source, '/\\');
        $destination = rtrim($destination, '/\\');
        $rollbackRoot = rtrim($rollbackRoot, '/\\');
        if (!is_dir($source)) {
            return vbotUpgradeReportError($messages, $component, 'sao chép', 'Thư mục nguồn không tồn tại: ' . $source);
        }
        if ((!is_dir($destination) && !mkdir($destination, 0777, true)) ||
            (!is_dir($rollbackRoot) && !mkdir($rollbackRoot, 0777, true))) {
            return vbotUpgradeReportError($messages, $component, 'chuẩn bị rollback', 'Không thể tạo thư mục đích hoặc rollback');
        }

        $files = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::LEAVES_ONLY
        );
        $normalizedKeep = [];
        foreach ($keepList as $keepEntry) {
            $keepEntry = trim(str_replace('\\', '/', (string) $keepEntry), '/');
            if ($keepEntry !== '') $normalizedKeep[] = $keepEntry;
        }
        foreach ($iterator as $item) {
            if (!$item->isFile()) continue;
            $relative = str_replace('\\', '/', substr($item->getPathname(), strlen($source) + 1));
            if ($relative === '' || strpos($relative, '../') !== false) {
                return vbotUpgradeReportError($messages, $component, 'kiểm tra đường dẫn', 'Đường dẫn không an toàn: ' . $relative);
            }
            $keepItem = false;
            $relativeParts = explode('/', $relative);
            foreach ($normalizedKeep as $keepEntry) {
                if (
                    $relative === $keepEntry
                    || strpos($relative, $keepEntry . '/') === 0
                    || (strpos($keepEntry, '/') === false && in_array($keepEntry, $relativeParts, true))
                ) {
                    $keepItem = true;
                    break;
                }
            }
            if ($keepItem) continue;
            $files[] = [$item->getPathname(), $relative];
        }
        if (empty($files)) {
            return vbotUpgradeReportError($messages, $component, 'kiểm tra gói', 'Không tìm thấy tệp nào để cập nhật');
        }

        $processed = [];
        $manifest = [];
        foreach ($files as [$srcPath, $relative]) {
            $destPath = $destination . '/' . $relative;
            if (vbotGoogleDrivePreserveCredential($destPath)) continue;
            $backupPath = $rollbackRoot . '/' . $relative;
            $existed = is_file($destPath);
            if ($existed) {
                if (!is_dir(dirname($backupPath)) && !mkdir(dirname($backupPath), 0777, true)) {
                    $failure = 'Không thể tạo thư mục rollback cho: ' . $relative;
                    break;
                }
                if (!copy($destPath, $backupPath)) {
                    $failure = 'Không thể sao lưu tệp hiện tại để rollback: ' . $relative;
                    break;
                }
            }
            if (!is_dir(dirname($destPath)) && !mkdir(dirname($destPath), 0777, true)) {
                $failure = 'Không thể tạo thư mục đích cho: ' . $relative;
                break;
            }
            // Đăng ký rollback trước khi copy vì copy() có thể tạo/ghi dở tệp đích.
            $processed[] = [$destPath, $backupPath, $existed];
            $manifest[] = ['relative' => $relative, 'existed' => $existed];
            $temporaryPath = @tempnam(dirname($destPath), '.vbot-update-');
            if ($temporaryPath !== false) @chmod($temporaryPath, 0777);
            if ($temporaryPath === false || !copy($srcPath, $temporaryPath) || !@rename($temporaryPath, $destPath)) {
                if (is_string($temporaryPath) && is_file($temporaryPath)) @unlink($temporaryPath);
                $failure = 'Không thể thay tệp nguyên tử: ' . $relative;
                break;
            }
            @chmod($destPath, 0777);
            @chmod(dirname($destPath), 0777);
            clearstatcache(true, $destPath);
            $sourceHash = @hash_file('sha256', $srcPath);
            $destinationHash = @hash_file('sha256', $destPath);
            if ($sourceHash === false || !hash_equals($sourceHash, (string) $destinationHash)) {
                $failure = 'SHA-256 không khớp sau khi sao chép: ' . $relative;
                break;
            }
            @chmod($destPath, 0777);
        }

        if (isset($failure)) {
            foreach (array_reverse($processed) as [$destPath, $backupPath, $existed]) {
                if ($existed && is_file($backupPath)) {
                    @copy($backupPath, $destPath);
                } elseif (!$existed && is_file($destPath)) {
                    @unlink($destPath);
                }
            }
            return vbotUpgradeReportError($messages, $component, 'sao chép/rollback', $failure . '. Đã rollback các tệp đã thay đổi.');
        }
        if (file_put_contents(
            $rollbackRoot . '/manifest.json',
            json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            LOCK_EX
        ) === false) {
            foreach (array_reverse($processed) as [$destPath, $backupPath, $existed]) {
                if ($existed && is_file($backupPath)) @copy($backupPath, $destPath);
                elseif (!$existed && is_file($destPath)) @unlink($destPath);
            }
            return vbotUpgradeReportError($messages, $component, 'tạo manifest', 'Không thể lưu manifest rollback; đã phục hồi dữ liệu cũ');
        }
        $messages[] = "<font color=green>- Đã sao chép và xác minh SHA-256 <b>" . count($processed) . "</b> tệp.</font><br/>";
        return true;
    }
}

if (!function_exists('vbotUpgradeRollbackTransaction')) {
    function vbotUpgradeRollbackTransaction($rollbackRoot, $destination, &$messages, $component)
    {
        $rollbackRoot = rtrim($rollbackRoot, '/\\');
        $destination = rtrim($destination, '/\\');
        $manifestPath = $rollbackRoot . '/manifest.json';
        $manifest = json_decode((string) @file_get_contents($manifestPath), true);
        if (!is_array($manifest)) {
            return vbotUpgradeReportError($messages, $component, 'rollback', 'Không đọc được manifest rollback');
        }
        $rollbackOk = true;
        foreach (array_reverse($manifest) as $entry) {
            $relative = $entry['relative'] ?? '';
            if ($relative === '' || strpos($relative, '../') !== false) {
                $rollbackOk = false;
                continue;
            }
            $destPath = $destination . '/' . $relative;
            $backupPath = $rollbackRoot . '/' . $relative;
            if (!empty($entry['existed'])) {
                if (!is_file($backupPath) || !@copy($backupPath, $destPath)) $rollbackOk = false;
            } elseif (is_file($destPath) && !@unlink($destPath)) {
                $rollbackOk = false;
            }
        }
        if (!$rollbackOk) {
            return vbotUpgradeReportError($messages, $component, 'rollback', 'Rollback không hoàn tất; cần khôi phục từ bản sao lưu hệ thống');
        }
        error_log('[UPGRADE ' . strtoupper($component) . ' WARNING] Đã rollback toàn bộ tệp cập nhật');
        $messages[] = "<font color=orange><b>- Đã rollback toàn bộ tệp về phiên bản trước.</b></font><br/>";
        return true;
    }
}

if (!function_exists('vbotBackupPrepareExclusions')) {
    function vbotBackupPrepareExclusions(array $folderEntries, array $formatEntries, &$messages, $component)
    {
        $folders = [];
        foreach ($folderEntries as $value) {
            if (!is_string($value)) {
                vbotUpgradeReportError($messages, $component, 'cấu hình sao lưu', 'Tên tệp/thư mục loại trừ phải là chuỗi');
                return null;
            }
            $value = trim(str_replace('\\', '/', $value), '/');
            if ($value === '') continue;
            if (preg_match('/(^|\/)\.\.($|\/)|[*?\[\]]/', $value)) {
                vbotUpgradeReportError($messages, $component, 'cấu hình sao lưu', 'Tên tệp/thư mục loại trừ không hợp lệ: ' . $value);
                return null;
            }
            if (!in_array($value, $folders, true)) $folders[] = $value;
        }

        $formats = [];
        $formatPatterns = [];
        foreach ($formatEntries as $value) {
            if (!is_string($value)) {
                vbotUpgradeReportError($messages, $component, 'cấu hình sao lưu', 'Định dạng tệp loại trừ phải là chuỗi');
                return null;
            }
            $extension = ltrim(trim($value), '*.');
            if ($extension === '') continue;
            if (!preg_match('/^[A-Za-z0-9._+-]+$/', $extension)) {
                vbotUpgradeReportError($messages, $component, 'cấu hình sao lưu', 'Định dạng tệp loại trừ không hợp lệ: ' . $value);
                return null;
            }
            $extension = strtolower($extension);
            if (in_array($extension, $formats, true)) continue;
            $formats[] = $extension;
            $pattern = '*.';
            foreach (str_split($extension) as $character) {
                if ($character >= 'a' && $character <= 'z') {
                    $pattern .= '[' . $character . strtoupper($character) . ']';
                } else {
                    $pattern .= $character;
                }
            }
            $formatPatterns[] = $pattern;
        }
        return ['folders' => $folders, 'formats' => $formats, 'format_patterns' => $formatPatterns];
    }
}

if (!function_exists('vbotBackupValidateArchiveExclusions')) {
    function vbotBackupValidateArchiveExclusions($archivePath, array $rules, &$messages, $component)
    {
        exec('tar -tzf ' . escapeshellarg($archivePath) . ' 2>&1', $entries, $returnCode);
        if ($returnCode !== 0 || empty($entries)) {
            return vbotUpgradeReportError($messages, $component, 'hậu kiểm sao lưu', 'Tệp backup không đọc được hoặc không chứa dữ liệu');
        }
        foreach ($entries as $rawEntry) {
            $entry = trim(str_replace('\\', '/', (string) $rawEntry));
            $entry = preg_replace('#^\./#', '', $entry);
            $entry = rtrim($entry, '/');
            if ($entry === '') continue;
            $parts = explode('/', $entry);
            foreach ($rules['folders'] as $folder) {
                $excluded = strpos($folder, '/') === false
                    ? in_array($folder, $parts, true)
                    : ($entry === $folder || strpos($entry, $folder . '/') === 0);
                if ($excluded) {
                    return vbotUpgradeReportError($messages, $component, 'hậu kiểm sao lưu', 'Archive vẫn chứa mục đã yêu cầu loại trừ: ' . $entry);
                }
            }
            $lowerEntry = strtolower($entry);
            foreach ($rules['formats'] as $extension) {
                $suffix = '.' . $extension;
                if (strlen($lowerEntry) >= strlen($suffix) && substr($lowerEntry, -strlen($suffix)) === $suffix) {
                    return vbotUpgradeReportError($messages, $component, 'hậu kiểm sao lưu', 'Archive vẫn chứa định dạng đã yêu cầu loại trừ: ' . $entry);
                }
            }
        }
        return true;
    }
}

//Kiểm tra xem google cloud backup có được bật hay không:
$google_cloud_drive_active = $Config['backup_upgrade']['google_cloud_drive']['active'];
$google_cloud_drive_sharing_permission = isset($Config['backup_upgrade']['google_cloud_drive']['sharing_permission'])
    && $Config['backup_upgrade']['google_cloud_drive']['sharing_permission'] === 'anyone_with_link'
    ? 'anyone_with_link'
    : 'private';

if (!function_exists('vbotGoogleDriveRemovePublicAccess')) {
    function vbotGoogleDriveRemovePublicAccess($service, $fileId)
    {
        try {
            $permissions = $service->permissions->listPermissions($fileId, ['fields' => 'permissions(id,type)']);
            foreach ($permissions->getPermissions() as $permission) {
                if ($permission->getType() === 'anyone') {
                    $service->permissions->delete($fileId, $permission->getId());
                }
            }
            return true;
        } catch (Throwable $error) {
            error_log('[Google Drive ERROR] Không thể gỡ quyền công khai của ' . $fileId . ': ' . $error->getMessage());
            return false;
        }
    }
}

if (!function_exists('vbotGoogleDriveApplySharing')) {
    function vbotGoogleDriveApplySharing($service, $fileId, $sharingPermission)
    {
        try {
            $permissions = $service->permissions->listPermissions($fileId, ['fields' => 'permissions(id,type)']);
            $publicPermissions = [];
            foreach ($permissions->getPermissions() as $permission) {
                if ($permission->getType() === 'anyone') $publicPermissions[] = $permission;
            }
            if ($sharingPermission === 'anyone_with_link') {
                if (empty($publicPermissions)) {
                    $permission = new \Google\Service\Drive\Permission(['role' => 'reader', 'type' => 'anyone']);
                    $service->permissions->create($fileId, $permission, ['fields' => 'id']);
                }
            } else {
                foreach ($publicPermissions as $permission) $service->permissions->delete($fileId, $permission->getId());
            }
            return true;
        } catch (Throwable $error) {
            error_log('[Google Drive ERROR] Không thể đồng bộ quyền chia sẻ của ' . $fileId . ': ' . $error->getMessage());
            return false;
        }
    }
}

//Cổng port của đường API
$Port_API = $Config['api']['port'];
//$Port_Server_Streaming_Audio_UDP = null;
$Port_Server_Streaming_Audio_Socket = $Config['api']['streaming_server']['protocol']['socket']['port'];

$API_AUTH_KEY = getenv('VBOT_API_KEY') ?: trim((string)$Config['api']['auth']['api_key']);

// EventSource cannot send an API-key header. A logged-in WebUI receives a
// signed, HttpOnly cookie scoped to the reverse proxy instead of trusting XFF.
if ((!empty($Config['api']['auth']['active']) || getenv('VBOT_API_KEY')) && $API_AUTH_KEY !== ''
    && $loginActive && $requestScript !== 'Login.php' && !headers_sent()) {
    $apiSessionOpened = false;
    if (session_status() !== PHP_SESSION_ACTIVE && isset($_COOKIE[session_name()])) {
        session_start();
        $apiSessionOpened = true;
    }
    if (session_status() === PHP_SESSION_ACTIVE
        && vbotWebSessionValid()) {
        $apiCookieExpires = $_SESSION['user_login']['login_time'] + 43200;
        $apiCookieValue = $apiCookieExpires.'.'.hash_hmac(
            'sha256', 'vbot-webui:'.$apiCookieExpires, $API_AUTH_KEY
        );
        setcookie('vbot_api_session', $apiCookieValue, [
            'expires' => $apiCookieExpires,
            'path' => '/vbot_api_external/',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
    }
    if ($apiSessionOpened) session_write_close();
}

//Tìm tất cả các tệp có tên bắt đầu bằng 'avata_user'
$files = glob('assets/img/avata_user.*') ?: [];
//Kiểm tra xem có tệp nào không
if (count($files) > 0) {
    foreach ($files as $file_path) {
        $file_name = basename($file_path);
        $Avata_File = "assets/img/" . htmlspecialchars($file_name);
    }
} else {
    $Avata_File = "assets/img/no-face.png";
}

if (!function_exists('vbotHostArch')) {
    function vbotHostArch() {
        $m = strtolower(trim((string) php_uname('m')));
        if (PHP_INT_SIZE === 4 && in_array($m, ['arm64','aarch64'], true)) $m = 'armv7l';
        if ($m === 'aarch64' || $m === 'arm64') return 'aarch64';
        if ($m === 'armv7l' || $m === 'armv6l' || $m === 'armhf' || $m === 'arm') return 'armhf';
        return $m;
    }
}

if (!function_exists('vbotIsArm64')) {
    function vbotIsArm64() {
        return vbotHostArch() === 'aarch64';
    }
}

if (!function_exists('vbotDefaultUpdateBranch')) {
    function vbotDefaultUpdateBranch($config = null) {
        if (is_array($config)) {
            $override = $config['backup_upgrade']['advanced_settings']['update_branch'] ?? null;
            if (is_string($override)) {
                $override = trim($override);
                if ($override !== '' && preg_match('/^[A-Za-z0-9._\/-]+$/', $override)) {
                    return $override;
                }
            }
        }
        return vbotIsArm64() ? 'main-arm64' : 'main';
    }
}

if (!function_exists('vbotIsSnowboySupported')) {
    function vbotIsSnowboySupported($vbotRoot = null) {
        if (PHP_INT_SIZE >= 8 || vbotIsArm64()) {
            return false;
        }
        $root = is_string($vbotRoot) && $vbotRoot !== '' ? rtrim($vbotRoot, '/\\') : dirname(__DIR__);
        $soPath = $root . '/resource/snowboy/_snowboydetect.so';
        if (!is_file($soPath)) {
            return false;
        }
        $fh = @fopen($soPath, 'rb');
        if (!$fh) return false;
        $hdr = fread($fh, 20);
        fclose($fh);
        if (!is_string($hdr) || strlen($hdr) < 20 || substr($hdr, 0, 4) !== "\x7fELF") {
            return false;
        }
        return ord($hdr[4]) === 1;
    }
}

if (!function_exists('vbotFindExtractedZipRoot')) {
    function vbotFindExtractedZipRoot($destinationDir, $preferredNames = []) {
        $base = rtrim((string) $destinationDir, '/\\');
        foreach ($preferredNames as $name) {
            $candidate = $base . '/' . ltrim((string) $name, '/\\');
            if (is_dir($candidate)) {
                return $candidate;
            }
        }
        $dirs = glob($base . '/*', GLOB_ONLYDIR) ?: [];
        if (count($dirs) === 1) {
            return $dirs[0];
        }
        return $base . '/' . ($preferredNames[0] ?? 'VBot_Offline-main');
    }
}

if (!function_exists('vbotValidatePackageElfAbi')) {
    function vbotValidatePackageElfAbi($sourceDir, &$messages, $contextLabel = 'PROGRAM') {
        $hostArch = vbotHostArch();
        $expectedMap = [
            'aarch64' => ['class' => 2, 'machine' => 183, 'label' => 'ELF64 aarch64'],
            'armhf'   => ['class' => 1, 'machine' => 40,  'label' => 'ELF32 armhf'],
        ];
        if (!isset($expectedMap[$hostArch])) {
            return true;
        }
        $expected = $expectedMap[$hostArch];
        $versionFile = rtrim((string) $sourceDir, '/\\') . '/Version.json';
        if (is_file($versionFile)) {
            $verData = json_decode((string) @file_get_contents($versionFile), true);
            if (is_array($verData) && !empty($verData['target_arch']) && is_string($verData['target_arch'])) {
                $pkgArchRaw = strtolower(trim($verData['target_arch']));
                $pkgArch = ($pkgArchRaw === 'arm64' || $pkgArchRaw === 'aarch64')
                    ? 'aarch64'
                    : (in_array($pkgArchRaw, ['armv7l', 'armv6l', 'armhf', 'arm'], true) ? 'armhf' : $pkgArchRaw);
                if ($pkgArch !== $hostArch) {
                    $err = "Sai kiến trúc gói cập nhật: gói dành cho '{$verData['target_arch']}' nhưng thiết bị đang chạy '{$hostArch}'";
                    $messages[] = "<font color=red>- {$err}</font>";
                    error_log("[UPGRADE {$contextLabel} ERROR] [kiểm tra ELF/ABI] {$err}");
                    return false;
                }
            }
        }
        $hostSoabi = trim((string) @shell_exec('python3 -c "import sysconfig; print(sysconfig.get_config_var(\'SOABI\') or \'\')" 2>/dev/null'));
        $elfMismatches = [];
        $soabiMismatches = [];
        $rootLen = strlen(rtrim((string) $sourceDir, '/\\')) + 1;
        try {
            $it = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($sourceDir, FilesystemIterator::SKIP_DOTS)
            );
            foreach ($it as $fileInfo) {
                if (!$fileInfo->isFile() || $fileInfo->isLink()) continue;
                $fullPath = $fileInfo->getPathname();
                $rel = str_replace('\\', '/', substr($fullPath, $rootLen));
                if (strpos($rel, 'html/') === 0 || $fileInfo->getFilename() === '_snowboydetect.so') {
                    continue;
                }
                $relParts = explode('/', strtolower($rel));
                if ((in_array('arm64', $relParts, true) || in_array('linux_arm64', $relParts, true)) && $hostArch !== 'aarch64') {
                    continue;
                }
                if ((in_array('armhf', $relParts, true) || in_array('linux_armv7l', $relParts, true)) && $hostArch !== 'armhf') {
                    continue;
                }
                if ($hostSoabi !== '' && preg_match('/^([^.]+)\.(cpython-\d+[^.]*)\.so$/', $fileInfo->getFilename(), $m)) {
                    if ($m[2] !== $hostSoabi) {
                        $matchingSo = dirname($fullPath) . '/' . $m[1] . '.' . $hostSoabi . '.so';
                        if (is_file($matchingSo)) {
                            continue;
                        }
                        $soabiMismatches[] = "{$rel} (có {$m[2]}, cần {$hostSoabi})";
                    }
                }
                $fh = @fopen($fullPath, 'rb');
                if (!$fh) continue;
                $hdr = fread($fh, 20);
                fclose($fh);
                if (!is_string($hdr) || strlen($hdr) < 20 || substr($hdr, 0, 4) !== "\x7fELF") {
                    continue;
                }
                $eiClass = ord($hdr[4]);
                $eiData = ord($hdr[5]);
                $u = ($eiData === 1) ? @unpack('v', substr($hdr, 18, 2)) : @unpack('n', substr($hdr, 18, 2));
                $eMachine = is_array($u) ? (int) reset($u) : -1;
                if ($eiClass !== $expected['class'] || $eMachine !== $expected['machine']) {
                    if ($hostArch === 'aarch64') {
                        $arm64Sibling = dirname($fullPath) . '/arm64/' . $fileInfo->getFilename();
                        if (is_file($arm64Sibling)) {
                            continue;
                        }
                    }
                    $clsLabel = ($eiClass === 2) ? 'ELF64' : (($eiClass === 1) ? 'ELF32' : "ELF({$eiClass})");
                    $elfMismatches[] = "{$rel} ({$clsLabel}/machine={$eMachine}, cần {$expected['label']})";
                }
            }
        } catch (Throwable $e) {
            error_log("[UPGRADE {$contextLabel} ERROR] [kiểm tra ELF/ABI] " . $e->getMessage());
            $messages[] = "<font color=red>- Lỗi khi kiểm tra tương thích ELF/SOABI gói cập nhật.</font>";
            return false;
        }
        if (!empty($soabiMismatches)) {
            $sample = implode('; ', array_slice($soabiMismatches, 0, 5));
            $err = 'Phát hiện ' . count($soabiMismatches) . " tệp Cython .so sai Python SOABI ({$sample})";
            $messages[] = "<font color=red>- {$err}</font>";
            error_log("[UPGRADE {$contextLabel} ERROR] [kiểm tra ELF/ABI] {$err}");
            return false;
        }
        if (!empty($elfMismatches)) {
            $sample = implode('; ', array_slice($elfMismatches, 0, 5));
            $err = 'Phát hiện ' . count($elfMismatches) . " tệp nhị phân/thư viện sai kiến trúc CPU ({$sample})";
            $messages[] = "<font color=red>- {$err}</font>";
            error_log("[UPGRADE {$contextLabel} ERROR] [kiểm tra ELF/ABI] {$err}");
            return false;
        }
        return true;
    }
}

if ($Config['web_interface']['external']['active'] === true) {
    $URL_API_VBOT = "/vbot_api_external/";
} else {
    $URL_API_VBOT = $Protocol . $serverIp . ':' . $Port_API . '/';
}
?>
