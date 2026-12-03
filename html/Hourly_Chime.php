<?php
include __DIR__ . '/Configuration.php';
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (!empty($Config['contact_info']['user_login']['active']) &&
    (empty($_SESSION['user_login']) || (isset($_SESSION['user_login']['login_time']) && time() - $_SESSION['user_login']['login_time'] > 43200))) {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['ajax_action'] ?? '') !== '') {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Bạn cần đăng nhập lại.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    header('Location: Login.php');
    exit;
}

$chimeBaseDir = rtrim((string)($VBot_Offline ?? dirname(__DIR__)), '/\\');
$chimeScheduleDir = $chimeBaseDir . '/resource/schedule';
$chimeJsonPath = $chimeScheduleDir . '/Hourly_Chime.json';
$chimeDefaultBellDir = $chimeBaseDir . '/resource/sound/bell_sound';
$chimeUploadBellDir = $chimeBaseDir . '/Media/Bell_Sound';
$chimeAllowedExts = ['mp3', 'wav', 'ogg'];

if (!is_dir($chimeScheduleDir)) {
    @mkdir($chimeScheduleDir, 0777, true);
    @chmod($chimeScheduleDir, 0777);
}
if (!is_dir($chimeDefaultBellDir)) {
    @mkdir($chimeDefaultBellDir, 0777, true);
    @chmod($chimeDefaultBellDir, 0777);
}
if (!is_dir($chimeUploadBellDir)) {
    @mkdir($chimeUploadBellDir, 0777, true);
    @chmod($chimeUploadBellDir, 0777);
}

function vbotHourlyChimeResolveFile(string $fileName, string $uploadDir, string $defaultDir, array $allowedExts): ?string {
    $safe = basename(trim($fileName));
    $ext = strtolower(pathinfo($safe, PATHINFO_EXTENSION));
    if ($safe === '' || !in_array($ext, $allowedExts, true)) return null;
    foreach ([$uploadDir, $defaultDir] as $dir) {
        $realDir = realpath($dir);
        if ($realDir === false) continue;
        $realTarget = realpath($realDir . DIRECTORY_SEPARATOR . $safe);
        if ($realTarget !== false && strpos($realTarget, $realDir . DIRECTORY_SEPARATOR) === 0 && is_file($realTarget)) {
            return $realTarget;
        }
    }
    return null;
}

// Tải xuống file âm thanh an toàn từ Media/Bell_Sound/ hoặc resource/sound/bell_sound/
if (isset($_GET['download_sound'])) {
    $reqName = basename((string)$_GET['download_sound']);
    $ext = strtolower(pathinfo($reqName, PATHINFO_EXTENSION));
    $realTarget = vbotHourlyChimeResolveFile($reqName, $chimeUploadBellDir, $chimeDefaultBellDir, $chimeAllowedExts);
    if ($realTarget === null) {
        http_response_code(404);
        exit('Không tìm thấy tệp âm thanh để tải xuống.');
    }
    $mimeMap = ['mp3' => 'audio/mpeg', 'wav' => 'audio/wav', 'ogg' => 'audio/ogg'];
    $safeDownloadName = preg_replace('/[^a-zA-Z0-9._-]+/', '_', basename($realTarget));
    if ($safeDownloadName === '') $safeDownloadName = 'bell_sound.' . $ext;
    header('Content-Type: ' . ($mimeMap[$ext] ?? 'application/octet-stream'));
    header('Content-Disposition: attachment; filename="' . $safeDownloadName . '"');
    header('Content-Length: ' . filesize($realTarget));
    header('Cache-Control: private, no-store, max-age=0');
    session_write_close();
    readfile($realTarget);
    exit;
}

// Stream nghe thử file âm thanh an toàn từ Media/Bell_Sound/ hoặc resource/sound/bell_sound/
if (isset($_GET['preview_sound'])) {
    $reqName = basename((string)$_GET['preview_sound']);
    $ext = strtolower(pathinfo($reqName, PATHINFO_EXTENSION));
    $realTarget = vbotHourlyChimeResolveFile($reqName, $chimeUploadBellDir, $chimeDefaultBellDir, $chimeAllowedExts);
    if ($realTarget === null) {
        http_response_code(404);
        exit('Không tìm thấy tệp âm thanh.');
    }
    $mimeMap = ['mp3' => 'audio/mpeg', 'wav' => 'audio/wav', 'ogg' => 'audio/ogg'];
    $fileSize = filesize($realTarget);
    $start = 0;
    $end = $fileSize - 1;
    header('Content-Type: ' . ($mimeMap[$ext] ?? 'application/octet-stream'));
    header('Accept-Ranges: bytes');
    header('Cache-Control: public, max-age=3600');
    if (isset($_SERVER['HTTP_RANGE']) && preg_match('/bytes=(\d*)-(\d*)/i', (string)$_SERVER['HTTP_RANGE'], $m)) {
        if ($m[1] !== '') $start = intval($m[1]);
        if ($m[2] !== '') $end = min($fileSize - 1, intval($m[2]));
        if ($start > $end || $start >= $fileSize) {
            http_response_code(416);
            header('Content-Range: bytes */' . $fileSize);
            exit;
        }
        http_response_code(206);
        header('Content-Range: bytes ' . $start . '-' . $end . '/' . $fileSize);
    }
    $length = ($end - $start) + 1;
    header('Content-Length: ' . $length);
    $fp = @fopen($realTarget, 'rb');
    if ($fp !== false) {
        if ($start > 0) fseek($fp, $start);
        $remaining = $length;
        while ($remaining > 0 && !feof($fp)) {
            $chunk = fread($fp, min(16384, $remaining));
            if ($chunk === false || $chunk === '') break;
            echo $chunk;
            $remaining -= strlen($chunk);
        }
        fclose($fp);
    }
    exit;
}

function vbotHourlyChimeListSounds(string $defaultDir, string $uploadDir, array $allowedExts): array {
    $items = [];
    $seen = [];
    foreach ([['dir' => $defaultDir, 'is_default' => true], ['dir' => $uploadDir, 'is_default' => false]] as $src) {
        if (!is_dir($src['dir'])) continue;
        $entries = @scandir($src['dir']);
        if (!is_array($entries)) continue;
        foreach ($entries as $fn) {
            if ($fn === '.' || $fn === '..') continue;
            $ext = strtolower(pathinfo($fn, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedExts, true)) continue;
            $full = $src['dir'] . DIRECTORY_SEPARATOR . $fn;
            if (!is_file($full)) continue;
            $key = strtolower($fn);
            if (isset($seen[$key])) continue;
            $seen[$key] = true;
            $items[] = [
                'name' => $fn,
                'size_kb' => round(filesize($full) / 1024, 1),
                'mtime' => date('d/m/Y H:i', filemtime($full)),
                'is_default' => $src['is_default'],
            ];
        }
    }
    usort($items, function ($a, $b) {
        if ($a['is_default'] !== $b['is_default']) return $a['is_default'] ? -1 : 1;
        return strcasecmp($a['name'], $b['name']);
    });
    return $items;
}

function vbotHourlyChimeGoogleTtsLanguages(): array {
    return [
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
}

function vbotHourlyChimeNormalizeTtsMode(string $val): string {
    $val = strtolower(trim($val));
    return in_array($val, ['google_translate', 'tts_ggtranslate'], true) ? 'google_translate' : 'system';
}

function vbotHourlyChimeNormalizeGoogleLang(string $val): string {
    $val = trim($val);
    $shortMap = ['vi'=>'vi-VN','en'=>'en-US','zh'=>'zh-CN','ja'=>'ja-JP','ko'=>'ko-KR','fr'=>'fr-FR','de'=>'de-DE','es'=>'es-ES','th'=>'th-TH','ru'=>'ru-RU','id'=>'id-ID','it'=>'it-IT','pt'=>'pt-BR','ms'=>'ms-MY'];
    if (isset($shortMap[strtolower($val)])) return $shortMap[strtolower($val)];
    $langs = vbotHourlyChimeGoogleTtsLanguages();
    if (isset($langs[$val])) return $val;
    return preg_match('/^[A-Za-z]{2,3}(?:-[A-Za-z]{2,4})?$/', $val) ? $val : 'vi-VN';
}

function vbotHourlyChimeDefaults(): array {
    $hours = [];
    for ($h = 0; $h < 24; $h++) {
        $hours[sprintf('%02d', $h)] = ($h >= 6 && $h <= 22);
    }
    return [
        'active' => false,
        'bell_active' => true,
        'bell_sound' => 'diem_gio_co_dien.mp3',
        'speak_time_active' => false,
        'speak_template' => 'Bây giờ là {hour} giờ',
        'tts_mode' => 'system',
        'google_tts_lang' => 'vi-VN',
        'hours' => $hours,
    ];
}

function vbotHourlyChimeLoad(string $path): array {
    $cfg = vbotHourlyChimeDefaults();
    if (!is_file($path)) return $cfg;
    $raw = @file_get_contents($path);
    $decoded = is_string($raw) ? json_decode($raw, true) : null;
    if (!is_array($decoded)) return $cfg;
    $cfg['active'] = !empty($decoded['active']);
    $cfg['bell_active'] = array_key_exists('bell_active', $decoded) ? !empty($decoded['bell_active']) : true;
    $sound = basename(trim((string)($decoded['bell_sound'] ?? '')));
    if ($sound !== '') $cfg['bell_sound'] = $sound;
    $cfg['speak_time_active'] = array_key_exists('speak_time_active', $decoded) ? !empty($decoded['speak_time_active']) : false;
    $tpl = trim((string)($decoded['speak_template'] ?? ''));
    if ($tpl !== '') $cfg['speak_template'] = mb_substr($tpl, 0, 200, 'UTF-8');
    $cfg['tts_mode'] = vbotHourlyChimeNormalizeTtsMode((string)($decoded['tts_mode'] ?? 'system'));
    $cfg['google_tts_lang'] = vbotHourlyChimeNormalizeGoogleLang((string)($decoded['google_tts_lang'] ?? 'vi'));
    if (isset($decoded['hours']) && is_array($decoded['hours'])) {
        for ($h = 0; $h < 24; $h++) {
            $hk = sprintf('%02d', $h);
            $cfg['hours'][$hk] = !empty($decoded['hours'][$hk] ?? ($decoded['hours'][(string)$h] ?? false));
        }
    }
    return $cfg;
}

function vbotHourlyChimeSave(string $path, array $cfg): bool {
    $json = json_encode($cfg, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) return false;
    $tmp = $path . '.tmp.' . bin2hex(random_bytes(4));
    if (@file_put_contents($tmp, $json . "\n", LOCK_EX) === false) return false;
    @chmod($tmp, 0777);
    if (!@rename($tmp, $path)) {
        @unlink($tmp);
        return false;
    }
    @chmod($path, 0777);
    return true;
}

if (!is_file($chimeJsonPath)) {
    vbotHourlyChimeSave($chimeJsonPath, vbotHourlyChimeDefaults());
}

// AJAX phát thử điểm giờ trực tiếp trên loa VBot
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['ajax_action'] ?? '') === 'test_chime_speaker') {
    require_once __DIR__ . '/includes/php_ajax/Api_Helpers.php';
    vbotApiInitialize(['POST']);
    vbotApiVerifyCsrf();
    $hourVal = isset($_POST['test_hour']) && is_numeric($_POST['test_hour']) ? max(0, min(23, intval($_POST['test_hour']))) : null;
    $testPayload = [];
    if ($hourVal !== null) $testPayload['hour'] = $hourVal;
    if (isset($_POST['tts_mode'])) $testPayload['tts_mode'] = vbotHourlyChimeNormalizeTtsMode((string)$_POST['tts_mode']);
    if (isset($_POST['google_tts_lang'])) $testPayload['google_tts_lang'] = vbotHourlyChimeNormalizeGoogleLang((string)$_POST['google_tts_lang']);
    $url = 'http://127.0.0.1:' . intval($Port_API) . '/scheduler/hourly-chime/test';
    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 45,
        CURLOPT_NOSIGNAL => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'VBot-API-Key: ' . $API_AUTH_KEY],
        CURLOPT_POSTFIELDS => json_encode($testPayload, JSON_UNESCAPED_UNICODE),
    ]);
    session_write_close();
    $body = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    if ($body === false || $status === 0) {
        vbotApiJsonResponse(['success' => false, 'message' => 'Không kết nối được API VBot. Hãy kiểm tra VBot đang chạy.'], 503);
    }
    $result = json_decode($body, true);
    vbotApiJsonResponse(is_array($result) ? $result : ['success' => false, 'message' => 'Phản hồi API không hợp lệ.'], $status);
}

$chimeConfig = vbotHourlyChimeLoad($chimeJsonPath);
$chimeNotice = '';
$chimeNoticeType = 'success';
$isAjaxForm = (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && (($_POST['ajax_mode'] ?? '') === '1' || strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'));

if ($isAjaxForm) {
    require_once __DIR__ . '/includes/php_ajax/Api_Helpers.php';
    vbotApiInitialize(['POST']);
    vbotApiVerifyCsrf();
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!$isAjaxForm) {
        $sessionCsrf = (string)($_SESSION['vbot_csrf_token'] ?? '');
        $postedCsrf = (string)($_POST['csrf_token'] ?? '');
        if ($sessionCsrf !== '' && !hash_equals($sessionCsrf, $postedCsrf)) {
            http_response_code(403);
            exit('Phiên CSRF không hợp lệ; hãy tải lại trang.');
        }
    }
    $postedAction = (string)($_POST['form_action'] ?? '');
    if ($postedAction === 'save_config') {
        $chimeConfig['active'] = isset($_POST['chime_active']);
        $chimeConfig['bell_active'] = isset($_POST['chime_bell_active']);
        $selectedSound = basename(trim((string)($_POST['chime_bell_sound'] ?? '')));
        if ($selectedSound !== '' && vbotHourlyChimeResolveFile($selectedSound, $chimeUploadBellDir, $chimeDefaultBellDir, $chimeAllowedExts) !== null) {
            $chimeConfig['bell_sound'] = $selectedSound;
        }
        $chimeConfig['speak_time_active'] = isset($_POST['chime_speak_time_active']);
        $tpl = trim((string)($_POST['chime_speak_template'] ?? ''));
        $chimeConfig['speak_template'] = $tpl !== '' ? mb_substr($tpl, 0, 200, 'UTF-8') : 'Bây giờ là {hour} giờ';
        $chimeConfig['tts_mode'] = vbotHourlyChimeNormalizeTtsMode((string)($_POST['chime_tts_mode'] ?? 'system'));
        $chimeConfig['google_tts_lang'] = vbotHourlyChimeNormalizeGoogleLang((string)($_POST['chime_google_tts_lang'] ?? 'vi'));
        $postedHours = is_array($_POST['chime_hours'] ?? null) ? $_POST['chime_hours'] : [];
        for ($h = 0; $h < 24; $h++) {
            $hk = sprintf('%02d', $h);
            $chimeConfig['hours'][$hk] = in_array($hk, $postedHours, true);
        }
        if (vbotHourlyChimeSave($chimeJsonPath, $chimeConfig)) {
            if (!empty($chimeConfig['active'])) {
                // Đảm bảo luồng Điểm Giờ chạy ngay lập tức kể cả khi Scheduler đang tắt lúc khởi động
                $ensureCurl = @curl_init('http://127.0.0.1:' . intval($Port_API) . '/scheduler/hourly-chime/ensure');
                if ($ensureCurl) {
                    curl_setopt_array($ensureCurl, [
                        CURLOPT_POST => true,
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_CONNECTTIMEOUT => 1,
                        CURLOPT_TIMEOUT => 3,
                        CURLOPT_NOSIGNAL => true,
                        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'VBot-API-Key: ' . $API_AUTH_KEY],
                        CURLOPT_POSTFIELDS => '{}',
                    ]);
                    session_write_close();
                    @curl_exec($ensureCurl);
                    @curl_close($ensureCurl);
                }
            }
            $chimeNotice = 'Đã lưu cấu hình thành công';
            $chimeNoticeType = 'success';
        } else {
            $chimeNotice = 'Không thể lưu file cấu hình Hourly_Chime.json. Hãy kiểm tra quyền ghi thư mục resource/schedule/.';
            $chimeNoticeType = 'danger';
        }
    } elseif ($postedAction === 'upload_sound') {
        if (!isset($_FILES['bell_sound_file']) || !is_array($_FILES['bell_sound_file'])) {
            $chimeNotice = 'Chưa chọn tệp âm thanh để tải lên.';
            $chimeNoticeType = 'warning';
        } else {
            $f = $_FILES['bell_sound_file'];
            $err = intval($f['error'] ?? UPLOAD_ERR_NO_FILE);
            if ($err !== UPLOAD_ERR_OK) {
                $chimeNotice = 'Tải tệp lên thất bại (mã lỗi upload: ' . $err . ').';
                $chimeNoticeType = 'danger';
            } elseif (intval($f['size'] ?? 0) <= 0 || intval($f['size'] ?? 0) > 10 * 1024 * 1024) {
                $chimeNotice = 'Kích thước tệp âm thanh phải nhỏ hơn 10 MB.';
                $chimeNoticeType = 'danger';
            } else {
                $origName = (string)($f['name'] ?? '');
                $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
                if (!in_array($ext, $chimeAllowedExts, true)) {
                    $chimeNotice = 'Chỉ hỗ trợ định dạng âm thanh: .mp3, .wav, .ogg.';
                    $chimeNoticeType = 'danger';
                } else {
                    $base = pathinfo($origName, PATHINFO_FILENAME);
                    $safeBase = preg_replace('/[^a-zA-Z0-9_-]+/', '_', $base);
                    $safeBase = trim((string)$safeBase, '_');
                    if ($safeBase === '') $safeBase = 'bell_' . date('Ymd_His');
                    $finalName = substr($safeBase, 0, 80) . '.' . $ext;
                    // Tránh trùng tên với file mặc định trong resource/sound/bell_sound/
                    if (is_file($chimeDefaultBellDir . DIRECTORY_SEPARATOR . $finalName)) {
                        $finalName = substr($safeBase, 0, 64) . '_custom_' . date('His') . '.' . $ext;
                    }
                    $destPath = $chimeUploadBellDir . DIRECTORY_SEPARATOR . $finalName;
                    if (@move_uploaded_file($f['tmp_name'], $destPath)) {
                        @chmod($destPath, 0777);
                        $chimeNotice = 'Đã tải lên nhạc chuông "' . $finalName . '" thành công';
                        $chimeNoticeType = 'success';
                    } else {
                        $chimeNotice = 'Không thể lưu tệp âm thanh vào Media/Bell_Sound/. Hãy kiểm tra quyền ghi.';
                        $chimeNoticeType = 'danger';
                    }
                }
            }
        }
    } elseif ($postedAction === 'delete_sound') {
        $delName = basename(trim((string)($_POST['delete_sound_name'] ?? '')));
        if ($delName !== '' && in_array(strtolower(pathinfo($delName, PATHINFO_EXTENSION)), $chimeAllowedExts, true)) {
            $delPath = $chimeUploadBellDir . DIRECTORY_SEPARATOR . $delName;
            if (is_file($delPath) && @unlink($delPath)) {
                if ($chimeConfig['bell_sound'] === $delName) {
                    $chimeConfig['bell_sound'] = 'diem_gio_co_dien.mp3';
                    vbotHourlyChimeSave($chimeJsonPath, $chimeConfig);
                }
                $chimeNotice = 'Đã xóa nhạc chuông "' . $delName . '" thành công';
                $chimeNoticeType = 'success';
            } else {
                $chimeNotice = 'Chỉ có thể xóa tệp tải lên trong Media/Bell_Sound/ (không xóa nhạc chuông mặc định).';
                $chimeNoticeType = 'warning';
            }
        }
    }
    if ($isAjaxForm) {
        $latestSounds = vbotHourlyChimeListSounds($chimeDefaultBellDir, $chimeUploadBellDir, $chimeAllowedExts);
        vbotApiJsonResponse([
            'success' => ($chimeNoticeType === 'success'),
            'type' => $chimeNoticeType,
            'message' => $chimeNotice,
            'config' => $chimeConfig,
            'sounds' => $latestSounds,
            'enabled_count' => count(array_filter($chimeConfig['hours'])),
        ], $chimeNoticeType === 'success' ? 200 : 400);
    }
}

$bellSounds = vbotHourlyChimeListSounds($chimeDefaultBellDir, $chimeUploadBellDir, $chimeAllowedExts);
$enabledCount = count(array_filter($chimeConfig['hours']));
?>
<!DOCTYPE html>
<html lang="vi">
<?php include 'html_head.php'; ?>
<?php if ($chimeNotice !== '') { ?>
<script>
window.addEventListener('DOMContentLoaded', function () {
  if (typeof showMessagePHP === 'function') {
    showMessagePHP(<?php echo json_encode($chimeNotice, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>, <?php echo $chimeNoticeType === 'success' ? 4 : 6; ?>);
  }
}, {once: true});
</script>
<?php } ?>
<body>
<?php include 'html_header_bar.php'; include 'html_sidebar.php'; ?>
<main id="main" class="main">
  <div class="pagetitle">
    <h1>Điểm Giờ (Đọc Giờ Chẵn 00h–23h)</h1>
    <nav>
      <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="index.php">Trang chủ</a></li>
        <li class="breadcrumb-item"><a href="Scheduler.php">Lập lịch</a></li>
        <li class="breadcrumb-item active">Điểm Giờ</li>
      </ol>
    </nav>
  </div>

  <section class="section">
    <div class="row g-3">
      <!-- Cột chính: Cấu hình Điểm Giờ & 24 khung giờ -->
      <div class="col-lg-8">
        <div class="card">
          <div class="card-body pt-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
              <h5 class="card-title p-0 mb-0"><i class="bi bi-clock-fill text-primary me-1"></i>Cấu hình Điểm Giờ chẵn</h5>
              <span id="chime-status-badge" class="badge <?php echo $chimeConfig['active'] ? 'bg-success' : 'bg-secondary'; ?>">
                <?php echo $chimeConfig['active'] ? ('Đang bật • ' . $enabledCount . '/24 khung giờ') : 'Đang tắt'; ?>
              </span>
            </div>

            <form method="post" action="Hourly_Chime.php" id="chime-config-form">
              <input type="hidden" name="form_action" value="save_config">
              <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars((string)($_SESSION['vbot_csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">

              <div class="border rounded p-3 mb-3 bg-light">
                <div class="form-check form-switch mb-3">
                  <input class="form-check-input border-success" type="checkbox" name="chime_active" id="chime_active" <?php echo $chimeConfig['active'] ? 'checked' : ''; ?>>
                  <label class="form-check-label fw-bold" for="chime_active">Kích hoạt tính năng Điểm Giờ chẵn</label>
                </div>

                <div class="form-check form-switch mb-2">
                  <input class="form-check-input border-success" type="checkbox" name="chime_bell_active" id="chime_bell_active" <?php echo $chimeConfig['bell_active'] ? 'checked' : ''; ?>>
                  <label class="form-check-label fw-semibold" for="chime_bell_active">Phát chuông báo khi điểm giờ</label>
                </div>

                <div class="row g-2 align-items-center mb-3 ps-4">
                  <div class="col-md-6">
                    <label class="form-label small mb-1" for="chime_bell_sound">Nhạc chuông điểm giờ (Mặc định &amp; <code>Media/Bell_Sound/</code>)</label>
                    <select class="form-select form-select-sm border-success" name="chime_bell_sound" id="chime_bell_sound">
                      <?php foreach ($bellSounds as $item) { ?>
                        <option value="<?php echo htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8'); ?>" <?php echo $chimeConfig['bell_sound'] === $item['name'] ? 'selected' : ''; ?>>
                          <?php echo htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8'); ?> (<?php echo $item['is_default'] ? 'Mặc định' : 'Tải lên'; ?>, <?php echo $item['size_kb']; ?> KB)
                        </option>
                      <?php } ?>
                    </select>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label small mb-1 d-block">Nghe thử trên trình duyệt</label>
                    <audio id="chime-audio-preview" controls preload="none" class="w-100" style="height: 32px;"></audio>
                  </div>
                </div>

                <div class="form-check form-switch mb-2">
                  <input class="form-check-input border-success" type="checkbox" name="chime_speak_time_active" id="chime_speak_time_active" <?php echo $chimeConfig['speak_time_active'] ? 'checked' : ''; ?>>
                  <label class="form-check-label fw-semibold" for="chime_speak_time_active">Kèm đọc giờ bằng giọng nói sau khi điểm chuông</label>
                </div>

                <div class="ps-4">
                  <label class="form-label small mb-1" for="chime_speak_template">Mẫu câu đọc giờ (dùng <code>{hour}</code> để tự thay bằng số giờ 0–23)</label>
                  <input type="text" class="form-control form-control-sm border-success mb-2" name="chime_speak_template" id="chime_speak_template" maxlength="200" value="<?php echo htmlspecialchars($chimeConfig['speak_template'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="Bây giờ là {hour} giờ">
                  <div class="row g-2 align-items-end">
                    <div class="col-md-7">
                      <label class="form-label small mb-1" for="chime_tts_mode">Cấu hình giọng đọc TTS</label>
                      <select class="form-select form-select-sm border-success" name="chime_tts_mode" id="chime_tts_mode">
                        <option value="system" <?php echo $chimeConfig['tts_mode'] !== 'google_translate' ? 'selected' : ''; ?>>Sử Dụng Mặc Định Theo Hệ Thống</option>
                        <option value="google_translate" <?php echo $chimeConfig['tts_mode'] === 'google_translate' ? 'selected' : ''; ?>>Sử Dụng Google Translate TTS (Tiêu chuẩn)</option>
                      </select>
                    </div>
                    <div class="col-md-5" id="chime_google_tts_lang_wrap" style="<?php echo $chimeConfig['tts_mode'] === 'google_translate' ? '' : 'display:none;'; ?>">
                      <label class="form-label small mb-1" for="chime_google_tts_lang">Ngôn ngữ Google TTS</label>
                      <select class="form-select form-select-sm border-success" name="chime_google_tts_lang" id="chime_google_tts_lang">
                        <?php foreach (vbotHourlyChimeGoogleTtsLanguages() as $langCode => $langLabel) { ?>
                          <option value="<?php echo htmlspecialchars($langCode, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $chimeConfig['google_tts_lang'] === $langCode ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($langLabel, ENT_QUOTES, 'UTF-8'); ?>
                          </option>
                        <?php } ?>
                      </select>
                    </div>
                  </div>
                </div>
              </div>

              <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <h6 class="fw-bold mb-0"><i class="bi bi-calendar2-check me-1"></i>Khung giờ điểm giờ chẵn (00h – 23h)</h6>
                <div class="btn-group btn-group-sm" role="group">
                  <button type="button" class="btn btn-outline-success" id="btn-hours-all">Chọn tất cả</button>
                  <button type="button" class="btn btn-outline-primary" id="btn-hours-day">Ban ngày (06h–22h)</button>
                  <button type="button" class="btn btn-outline-secondary" id="btn-hours-none">Bỏ chọn hết</button>
                </div>
              </div>

              <div class="row g-2 mb-3">
                <?php for ($h = 0; $h < 24; $h++) {
                  $hk = sprintf('%02d', $h);
                  $checked = !empty($chimeConfig['hours'][$hk]);
                ?>
                  <div class="col-4 col-sm-3 col-md-2">
                    <label class="border rounded px-2 py-2 d-flex align-items-center gap-2 w-100 <?php echo $checked ? 'border-success bg-success-subtle' : 'bg-white'; ?>" style="cursor:pointer;">
                      <input class="form-check-input mt-0 chime-hour-cb" type="checkbox" name="chime_hours[]" value="<?php echo $hk; ?>" <?php echo $checked ? 'checked' : ''; ?>>
                      <span class="fw-semibold"><?php echo $hk; ?>h</span>
                    </label>
                  </div>
                <?php } ?>
              </div>

              <div class="d-flex flex-wrap gap-2 align-items-center">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Lưu cấu hình Điểm Giờ</button>
                <button type="button" class="btn btn-outline-success" id="btn-test-speaker"><i class="bi bi-volume-up"></i> Phát thử trên loa VBot ngay</button>
                <span id="test-speaker-status" class="small text-muted"></span>
              </div>
            </form>
          </div>
        </div>
      </div>

      <!-- Cột phụ: Tải lên & Quản lý nhạc chuông trong Media/Bell_Sound/ -->
      <div class="col-lg-4">
        <div class="card">
          <div class="card-body pt-3">
            <h5 class="card-title p-0 mb-2"><i class="bi bi-music-note-beamed text-success me-1"></i>Kho nhạc chuông điểm giờ</h5>
            <p class="small text-muted mb-2">Mặc định: <code>resource/sound/bell_sound/</code> • Tải lên lưu tại: <code>Media/Bell_Sound/</code> (hỗ trợ <code>.mp3</code>, <code>.wav</code>, <code>.ogg</code>, tối đa 10 MB).</p>

            <form method="post" action="Hourly_Chime.php" enctype="multipart/form-data" class="mb-3" id="chime-upload-form">
              <input type="hidden" name="form_action" value="upload_sound">
              <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars((string)($_SESSION['vbot_csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
              <div class="input-group input-group-sm">
                <input type="file" class="form-control border-success" name="bell_sound_file" id="chime-upload-input" accept=".mp3,.wav,.ogg,audio/*" required>
                <button type="submit" class="btn btn-success" id="chime-upload-btn"><i class="bi bi-upload"></i> Tải lên</button>
              </div>
            </form>

            <div class="list-group list-group-flush border rounded" id="chime-sound-list">
              <?php if (empty($bellSounds)) { ?>
                <div class="list-group-item small text-muted">Chưa có tệp nhạc chuông nào.</div>
              <?php } else { ?>
                <?php foreach ($bellSounds as $item) {
                  $isDefault = !empty($item['is_default']);
                  $isSelected = ($chimeConfig['bell_sound'] === $item['name']);
                ?>
                  <div class="list-group-item d-flex justify-content-between align-items-center gap-2 py-2">
                    <div class="text-truncate">
                      <div class="small fw-semibold text-truncate" title="<?php echo htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8'); ?>">
                        <?php echo htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8'); ?>
                        <?php if ($isSelected) { ?><span class="badge bg-success ms-1">Đang dùng</span><?php } ?>
                      </div>
                      <div class="text-muted" style="font-size:11px;">
                        <?php echo $item['size_kb']; ?> KB • <span class="chime-duration" data-sound="<?php echo htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8'); ?>">--:--</span> • <?php echo $isDefault ? 'Mặc định' : $item['mtime']; ?>
                      </div>
                    </div>
                    <div class="d-flex gap-1 flex-shrink-0">
                      <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2 btn-preview-item" data-sound="<?php echo htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8'); ?>" title="Nghe thử">
                        <i class="bi bi-play-fill"></i>
                      </button>
                      <a href="Hourly_Chime.php?download_sound=<?php echo rawurlencode($item['name']); ?>" class="btn btn-outline-success btn-sm py-0 px-2" title="Tải xuống">
                        <i class="bi bi-download"></i>
                      </a>
                      <?php if (!$isDefault) { ?>
                        <button type="button" class="btn btn-outline-danger btn-sm py-0 px-2 btn-delete-sound" data-sound="<?php echo htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8'); ?>" title="Xóa tệp"><i class="bi bi-trash"></i></button>
                      <?php } ?>
                    </div>
                  </div>
                <?php } ?>
              <?php } ?>
            </div>
          </div>
        </div>

        <div class="card mt-3">
          <div class="card-body pt-3">
            <h5 class="card-title p-0 mb-2">
              <i class="bi bi-info-circle text-primary me-1"></i>Ghi chú hoạt động
            </h5>
            <ul class="small text-muted ps-3 mb-0">
              <li class="mb-2">Thay đổi có hiệu lực <strong>ngay lập tức</strong> sau khi lưu, không cần khởi động lại chương trình VBot.</li>
              <li class="mb-2">Hoạt động <strong>độc lập</strong> ngay cả khi tắt chức năng Lập Lịch (Scheduler) chính trong Cấu hình.</li>
              <li class="mb-2">Tự động chờ hoặc bỏ qua khi đang có báo thức khác / cuộc gọi LAN để tránh phát âm thanh chồng chéo.</li>
              <li class="mb-2">Tệp cấu hình <code>resource/schedule/Hourly_Chime.json</code> tự động khởi tạo với quyền <code>0777</code> nếu chưa tồn tại.</li>
              <li>Nhạc chuông tải lên được lưu riêng tại <code>Media/Bell_Sound/</code> (quyền <code>0777</code>), không ghi đè nhạc chuông mặc định.</li>
            </ul>
          </div>
        </div>
      </div>
    </div>
  </section>
</main>
<?php include 'html_footer.php'; ?>
<?php include 'html_js.php'; ?>
<script>
(() => {
  const selectEl = document.getElementById('chime_bell_sound');
  const audioEl = document.getElementById('chime-audio-preview');
  const soundListEl = document.getElementById('chime-sound-list');
  const statusBadgeEl = document.getElementById('chime-status-badge');
  const configFormEl = document.getElementById('chime-config-form');
  const uploadFormEl = document.getElementById('chime-upload-form');
  const uploadInputEl = document.getElementById('chime-upload-input');
  const uploadBtnEl = document.getElementById('chime-upload-btn');

  const esc = (v) => String(v ?? '').replace(/[&<>'"]/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#39;','"':'&quot;'}[c]));
  const showNotice = (message, type = 'success') => {
    if (!message) return;
    if (typeof showMessagePHP === 'function') {
      showMessagePHP(esc(message), type === 'success' ? 4 : 6);
    }
  };

  const updatePreviewSrc = (fileName, autoPlay) => {
    if (!audioEl || !fileName) return;
    audioEl.src = 'Hourly_Chime.php?preview_sound=' + encodeURIComponent(fileName);
    if (autoPlay) {
      audioEl.play().catch(() => {});
    }
  };
  if (selectEl && audioEl) {
    updatePreviewSrc(selectEl.value, false);
    selectEl.addEventListener('change', () => updatePreviewSrc(selectEl.value, false));
  }

  // Đọc thời lượng từng file âm thanh ở phía trình duyệt (preload=metadata, không tốn CPU Pi)
  const durationCache = {};
  const formatDuration = (sec) => {
    if (!Number.isFinite(sec) || sec < 0) return '--:--';
    const total = Math.round(sec);
    const m = Math.floor(total / 60);
    const s = total % 60;
    return String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
  };
  const probeDurations = () => {
    document.querySelectorAll('.chime-duration').forEach((el) => {
      const soundName = el.getAttribute('data-sound');
      if (!soundName) return;
      if (durationCache[soundName]) {
        el.textContent = durationCache[soundName];
        return;
      }
      const probe = new Audio();
      probe.preload = 'metadata';
      probe.addEventListener('loadedmetadata', () => {
        const text = formatDuration(probe.duration);
        durationCache[soundName] = text;
        el.textContent = text;
        probe.src = '';
      }, {once: true});
      probe.src = 'Hourly_Chime.php?preview_sound=' + encodeURIComponent(soundName);
    });
  };
  probeDurations();

  const renderSoundsUI = (sounds, savedBellSound) => {
    if (!Array.isArray(sounds)) return;
    const currentSelected = selectEl ? selectEl.value : savedBellSound;
    if (selectEl) {
      selectEl.innerHTML = sounds.map((item) => {
        const label = item.is_default ? 'Mặc định' : 'Tải lên';
        const sel = (item.name === currentSelected || (!sounds.some((s) => s.name === currentSelected) && item.name === savedBellSound)) ? ' selected' : '';
        return '<option value="' + esc(item.name) + '"' + sel + '>' + esc(item.name) + ' (' + label + ', ' + esc(item.size_kb) + ' KB)</option>';
      }).join('');
      if (selectEl.value) updatePreviewSrc(selectEl.value, false);
    }
    if (soundListEl) {
      if (!sounds.length) {
        soundListEl.innerHTML = '<div class="list-group-item small text-muted">Chưa có tệp nhạc chuông nào.</div>';
      } else {
        soundListEl.innerHTML = sounds.map((item) => {
          const isDef = !!item.is_default;
          const isSel = (item.name === savedBellSound);
          const delBtn = isDef ? '' : '<button type="button" class="btn btn-outline-danger btn-sm py-0 px-2 btn-delete-sound" data-sound="' + esc(item.name) + '" title="Xóa tệp"><i class="bi bi-trash"></i></button>';
          return '<div class="list-group-item d-flex justify-content-between align-items-center gap-2 py-2">'
            + '<div class="text-truncate">'
            + '<div class="small fw-semibold text-truncate" title="' + esc(item.name) + '">' + esc(item.name) + (isSel ? '<span class="badge bg-success ms-1">Đang dùng</span>' : '') + '</div>'
            + '<div class="text-muted" style="font-size:11px;">' + esc(item.size_kb) + ' KB • <span class="chime-duration" data-sound="' + esc(item.name) + '">--:--</span> • ' + (isDef ? 'Mặc định' : esc(item.mtime || '')) + '</div>'
            + '</div>'
            + '<div class="d-flex gap-1 flex-shrink-0">'
            + '<button type="button" class="btn btn-outline-primary btn-sm py-0 px-2 btn-preview-item" data-sound="' + esc(item.name) + '" title="Nghe thử"><i class="bi bi-play-fill"></i></button>'
            + '<a href="Hourly_Chime.php?download_sound=' + encodeURIComponent(item.name) + '" class="btn btn-outline-success btn-sm py-0 px-2" title="Tải xuống"><i class="bi bi-download"></i></a>'
            + delBtn
            + '</div></div>';
        }).join('');
      }
      probeDurations();
    }
  };

  const updateStatusBadge = (cfg, enabledCount) => {
    if (!statusBadgeEl || !cfg) return;
    if (cfg.active) {
      statusBadgeEl.className = 'badge bg-success';
      statusBadgeEl.textContent = 'Đang bật • ' + enabledCount + '/24 khung giờ';
    } else {
      statusBadgeEl.className = 'badge bg-secondary';
      statusBadgeEl.textContent = 'Đang tắt';
    }
  };

  // Event delegation cho nút Nghe thử và nút Xóa (AJAX không tải lại trang)
  if (soundListEl) {
    soundListEl.addEventListener('click', async (ev) => {
      const previewBtn = ev.target.closest('.btn-preview-item');
      if (previewBtn) {
        const name = previewBtn.getAttribute('data-sound');
        if (selectEl && name) selectEl.value = name;
        updatePreviewSrc(name, true);
        return;
      }
      const delBtn = ev.target.closest('.btn-delete-sound');
      if (delBtn) {
        const name = delBtn.getAttribute('data-sound');
        if (!name || !confirm('Xóa tệp nhạc chuông "' + name + '"?')) return;
        delBtn.disabled = true;
        try {
          const form = new FormData();
          form.set('ajax_mode', '1');
          form.set('form_action', 'delete_sound');
          form.set('delete_sound_name', name);
          form.set('csrf_token', window.VBOT_CSRF_TOKEN || '');
          const resp = await fetch('Hourly_Chime.php', {method: 'POST', body: form, credentials: 'same-origin', cache: 'no-store'});
          const result = await resp.json();
          delete durationCache[name];
          showNotice(result.message || 'Đã xử lý xóa tệp.', result.type || (result.success ? 'success' : 'danger'));
          if (result.sounds && result.config) {
            renderSoundsUI(result.sounds, result.config.bell_sound);
          }
        } catch (err) {
          showNotice('Lỗi khi xóa tệp: ' + (err.message || err), 'danger');
          delBtn.disabled = false;
        }
      }
    });
  }

  // AJAX Lưu cấu hình Điểm Giờ
  if (configFormEl) {
    configFormEl.addEventListener('submit', async (ev) => {
      ev.preventDefault();
      const submitBtn = configFormEl.querySelector('button[type="submit"]');
      if (submitBtn) submitBtn.disabled = true;
      try {
        const form = new FormData(configFormEl);
        form.set('ajax_mode', '1');
        form.set('csrf_token', window.VBOT_CSRF_TOKEN || '');
        const resp = await fetch('Hourly_Chime.php', {method: 'POST', body: form, credentials: 'same-origin', cache: 'no-store'});
        const result = await resp.json();
        showNotice(result.message || 'Đã lưu cấu hình.', result.type || (result.success ? 'success' : 'danger'));
        if (result.config) {
          updateStatusBadge(result.config, result.enabled_count ?? 0);
          if (result.sounds) renderSoundsUI(result.sounds, result.config.bell_sound);
        }
      } catch (err) {
        showNotice('Lỗi khi lưu cấu hình: ' + (err.message || err), 'danger');
      } finally {
        if (submitBtn) submitBtn.disabled = false;
      }
    });
  }

  // AJAX Tải lên nhạc chuông (chỉ tải lên, không tự đổi chuông đang chọn)
  if (uploadFormEl) {
    uploadFormEl.addEventListener('submit', async (ev) => {
      ev.preventDefault();
      if (!uploadInputEl || !uploadInputEl.files || !uploadInputEl.files.length) return;
      if (uploadBtnEl) uploadBtnEl.disabled = true;
      try {
        const form = new FormData(uploadFormEl);
        form.set('ajax_mode', '1');
        form.set('csrf_token', window.VBOT_CSRF_TOKEN || '');
        const resp = await fetch('Hourly_Chime.php', {method: 'POST', body: form, credentials: 'same-origin', cache: 'no-store'});
        const result = await resp.json();
        showNotice(result.message || 'Đã tải tệp lên.', result.type || (result.success ? 'success' : 'danger'));
        if (result.success) {
          uploadFormEl.reset();
        }
        if (result.sounds && result.config) {
          renderSoundsUI(result.sounds, result.config.bell_sound);
        }
      } catch (err) {
        showNotice('Lỗi khi tải tệp lên: ' + (err.message || err), 'danger');
      } finally {
        if (uploadBtnEl) uploadBtnEl.disabled = false;
      }
    });
  }

  const cbs = Array.from(document.querySelectorAll('.chime-hour-cb'));
  const syncLabelStyle = (cb) => {
    const lbl = cb.closest('label');
    if (!lbl) return;
    lbl.classList.toggle('border-success', cb.checked);
    lbl.classList.toggle('bg-success-subtle', cb.checked);
    lbl.classList.toggle('bg-white', !cb.checked);
  };
  cbs.forEach((cb) => cb.addEventListener('change', () => syncLabelStyle(cb)));
  const setHours = (predicate) => cbs.forEach((cb) => { cb.checked = predicate(parseInt(cb.value, 10)); syncLabelStyle(cb); });
  document.getElementById('btn-hours-all')?.addEventListener('click', () => setHours(() => true));
  document.getElementById('btn-hours-day')?.addEventListener('click', () => setHours((h) => h >= 6 && h <= 22));
  document.getElementById('btn-hours-none')?.addEventListener('click', () => setHours(() => false));

  const ttsModeEl = document.getElementById('chime_tts_mode');
  const googleLangWrapEl = document.getElementById('chime_google_tts_lang_wrap');
  const googleLangEl = document.getElementById('chime_google_tts_lang');
  const syncChimeTtsLang = () => {
    if (!googleLangWrapEl || !ttsModeEl) return;
    googleLangWrapEl.style.display = (ttsModeEl.value === 'google_translate') ? '' : 'none';
  };
  ttsModeEl?.addEventListener('change', syncChimeTtsLang);
  syncChimeTtsLang();

  const testBtn = document.getElementById('btn-test-speaker');
  const testStatus = document.getElementById('test-speaker-status');
  if (testBtn && testStatus) {
    testBtn.addEventListener('click', async () => {
      testBtn.disabled = true;
      testStatus.textContent = 'Đang gửi lệnh phát thử tới loa VBot…';
      try {
        const form = new FormData();
        form.set('ajax_action', 'test_chime_speaker');
        if (ttsModeEl) form.set('tts_mode', ttsModeEl.value);
        if (googleLangEl) form.set('google_tts_lang', googleLangEl.value);
        form.set('csrf_token', window.VBOT_CSRF_TOKEN || '');
        const resp = await fetch('Hourly_Chime.php', {method: 'POST', body: form, credentials: 'same-origin', cache: 'no-store'});
        const result = await resp.json();
        const msg = (result && result.message) || (resp.ok ? 'Đã phát thử điểm giờ thành công' : 'Phát thử thất bại');
        testStatus.textContent = '';
        showNotice(msg, (resp.ok && (!result || result.success !== false)) ? 'success' : 'danger');
      } catch (err) {
        testStatus.textContent = '';
        showNotice('Không kết nối được API VBot: ' + (err.message || err), 'danger');
      } finally {
        testBtn.disabled = false;
      }
    });
  }
})();
</script>
</body>
</html>
