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

date_default_timezone_set('Asia/Ho_Chi_Minh');

$lunarBaseDir = rtrim((string)($VBot_Offline ?? dirname(__DIR__)), '/\\');
$lunarScheduleDir = $lunarBaseDir . '/resource/schedule';
$lunarJsonPath = $lunarScheduleDir . '/Lunar_Calendar.json';

if (!is_dir($lunarScheduleDir)) {
    @mkdir($lunarScheduleDir, 0777, true);
    @chmod($lunarScheduleDir, 0777);
}

function vbotLunarGoogleTtsLanguages(): array {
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

function vbotLunarNormalizeTtsMode(string $val): string {
    $val = strtolower(trim($val));
    return in_array($val, ['google_translate', 'tts_ggtranslate'], true) ? 'google_translate' : 'system';
}

function vbotLunarNormalizeGoogleLang(string $val): string {
    $val = trim($val);
    $shortMap = ['vi'=>'vi-VN','en'=>'en-US','zh'=>'zh-CN','ja'=>'ja-JP','ko'=>'ko-KR','fr'=>'fr-FR','de'=>'de-DE','es'=>'es-ES','th'=>'th-TH','ru'=>'ru-RU','id'=>'id-ID','it'=>'it-IT','pt'=>'pt-BR','ms'=>'ms-MY'];
    if (isset($shortMap[strtolower($val)])) return $shortMap[strtolower($val)];
    $langs = vbotLunarGoogleTtsLanguages();
    if (isset($langs[$val])) return $val;
    return preg_match('/^[A-Za-z]{2,3}(?:-[A-Za-z]{2,4})?$/', $val) ? $val : 'vi-VN';
}

function vbotLunarDefaults(): array {
    return [
        'active' => false,
        'daily_read_active' => false,
        'daily_read_mode' => 'both',
        'daily_read_time' => '07:00',
        'include_hoang_dao' => true,
        'remind_before_active' => true,
        'remind_before_time' => '19:30',
        'remind_on_day_active' => true,
        'remind_on_day_time' => '06:45',
        'tts_mode' => 'system',
        'google_tts_lang' => 'vi-VN',
    ];
}

function vbotLunarNormalizeTime(string $val, string $fallback): string {
    $val = trim($val);
    return preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $val) ? $val : $fallback;
}

function vbotLunarNormalizeReadMode(string $val): string {
    $val = strtolower(trim($val));
    return in_array($val, ['solar', 'lunar', 'both'], true) ? $val : 'both';
}

function vbotLunarLoadConfig(string $path): array {
    $cfg = vbotLunarDefaults();
    if (!is_file($path)) return $cfg;
    $raw = @file_get_contents($path);
    $decoded = is_string($raw) ? json_decode($raw, true) : null;
    if (!is_array($decoded)) return $cfg;
    $cfg['active'] = !empty($decoded['active']);
    $cfg['daily_read_active'] = !empty($decoded['daily_read_active']);
    $cfg['daily_read_mode'] = vbotLunarNormalizeReadMode((string)($decoded['daily_read_mode'] ?? 'both'));
    $cfg['daily_read_time'] = vbotLunarNormalizeTime((string)($decoded['daily_read_time'] ?? ''), '07:00');
    $cfg['include_hoang_dao'] = array_key_exists('include_hoang_dao', $decoded) ? !empty($decoded['include_hoang_dao']) : true;
    $cfg['remind_before_active'] = array_key_exists('remind_before_active', $decoded) ? !empty($decoded['remind_before_active']) : true;
    $cfg['remind_before_time'] = vbotLunarNormalizeTime((string)($decoded['remind_before_time'] ?? ''), '19:30');
    $cfg['remind_on_day_active'] = array_key_exists('remind_on_day_active', $decoded) ? !empty($decoded['remind_on_day_active']) : true;
    $cfg['remind_on_day_time'] = vbotLunarNormalizeTime((string)($decoded['remind_on_day_time'] ?? ''), '06:45');
    $cfg['tts_mode'] = vbotLunarNormalizeTtsMode((string)($decoded['tts_mode'] ?? 'system'));
    $cfg['google_tts_lang'] = vbotLunarNormalizeGoogleLang((string)($decoded['google_tts_lang'] ?? 'vi'));
    return $cfg;
}

function vbotLunarSaveConfig(string $path, array $cfg): bool {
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

if (!is_file($lunarJsonPath)) {
    vbotLunarSaveConfig($lunarJsonPath, vbotLunarDefaults());
}

// =========================================================================
// Tính toán Lịch Âm - Dương Việt Nam (Thuật toán Hồ Ngọc Đức, UTC+7)
// Dùng trực tiếp trong PHP để hiển thị tức thì kể cả khi API VBot chưa chạy
// =========================================================================
function vbotLunarJdFromDate(int $dd, int $mm, int $yy): int {
    $a = intdiv(14 - $mm, 12);
    $y = $yy + 4800 - $a;
    $m = $mm + 12 * $a - 3;
    $jd = $dd + intdiv(153 * $m + 2, 5) + 365 * $y + intdiv($y, 4) - intdiv($y, 100) + intdiv($y, 400) - 32045;
    if ($jd < 2299161) {
        $jd = $dd + intdiv(153 * $m + 2, 5) + 365 * $y + intdiv($y, 4) - 32083;
    }
    return $jd;
}

function vbotLunarNewMoon(int $k): float {
    $t = $k / 1236.85;
    $t2 = $t * $t;
    $t3 = $t2 * $t;
    $dr = M_PI / 180.0;
    $jd1 = 2415020.75933 + 29.53058868 * $k + 0.0001178 * $t2 - 0.000000155 * $t3;
    $jd1 += 0.00033 * sin((166.56 + 132.87 * $t - 0.009173 * $t2) * $dr);
    $m = 359.2242 + 29.10535608 * $k - 0.0000333 * $t2 - 0.00000347 * $t3;
    $mpr = 306.0253 + 385.81691806 * $k + 0.0107306 * $t2 + 0.00001236 * $t3;
    $f = 21.2964 + 390.67050646 * $k - 0.0016528 * $t2 - 0.00000239 * $t3;
    $c1 = (0.1734 - 0.000393 * $t) * sin($m * $dr) + 0.0021 * sin(2 * $dr * $m);
    $c1 = $c1 - 0.4068 * sin($mpr * $dr) + 0.0161 * sin(2 * $dr * $mpr) - 0.0004 * sin(3 * $dr * $mpr);
    $c1 = $c1 + 0.0104 * sin(2 * $dr * $f) - 0.0051 * sin(($m + $mpr) * $dr) - 0.0074 * sin(($m - $mpr) * $dr);
    $c1 = $c1 + 0.0004 * sin((2 * $f + $m) * $dr) - 0.0004 * sin((2 * $f - $m) * $dr);
    $c1 = $c1 - 0.0006 * sin((2 * $f + $mpr) * $dr) + 0.0010 * sin((2 * $f - $mpr) * $dr) + 0.0005 * sin((2 * $mpr + $m) * $dr);
    if ($t < -11) {
        $deltat = 0.001 + 0.000839 * $t + 0.0002261 * $t2 - 0.00000845 * $t3 - 0.000000081 * $t * $t3;
    } else {
        $deltat = -0.000278 + 0.000265 * $t + 0.000262 * $t2;
    }
    return $jd1 + $c1 - $deltat;
}

function vbotLunarNewMoonDay(int $k, float $tz = 7.0): int {
    return (int)floor(vbotLunarNewMoon($k) + 0.5 + $tz / 24.0);
}

function vbotLunarSunLongitudeRad(float $jdn, float $tz = 7.0): float {
    $t = ($jdn - 2451545.5 - $tz / 24.0) / 36525.0;
    $t2 = $t * $t;
    $dr = M_PI / 180.0;
    $m = 357.52910 + 35999.05030 * $t - 0.0001559 * $t2 - 0.00000048 * $t * $t2;
    $l0 = 280.46645 + 36000.76983 * $t + 0.0003032 * $t2;
    $dl = (1.914600 - 0.004817 * $t - 0.000014 * $t2) * sin($dr * $m);
    $dl += (0.019993 - 0.000101 * $t) * sin(2 * $dr * $m) + 0.000290 * sin(3 * $dr * $m);
    $l = ($l0 + $dl) * $dr;
    $l -= M_PI * 2.0 * floor($l / (M_PI * 2.0));
    return $l;
}

function vbotLunarSunLongitude12(int $jdn, float $tz = 7.0): int {
    return (int)floor(vbotLunarSunLongitudeRad((float)$jdn, $tz) / M_PI * 6.0);
}

function vbotLunarMonth11(int $yy, float $tz = 7.0): int {
    $off = vbotLunarJdFromDate(31, 12, $yy) - 2415021;
    $k = (int)floor($off / 29.530588853);
    $nm = vbotLunarNewMoonDay($k, $tz);
    if (vbotLunarSunLongitude12($nm, $tz) >= 9) {
        $nm = vbotLunarNewMoonDay($k - 1, $tz);
    }
    return $nm;
}

function vbotLunarLeapMonthOffset(int $a11, float $tz = 7.0): int {
    $k = (int)floor(($a11 - 2415021.076998695) / 29.530588853 + 0.5);
    $last = vbotLunarSunLongitude12(vbotLunarNewMoonDay($k + 1, $tz), $tz);
    $i = 2;
    $arc = vbotLunarSunLongitude12(vbotLunarNewMoonDay($k + $i, $tz), $tz);
    while ($arc !== $last && $i < 14) {
        $last = $arc;
        $i++;
        $arc = vbotLunarSunLongitude12(vbotLunarNewMoonDay($k + $i, $tz), $tz);
    }
    return $i - 1;
}

function vbotSolarToLunar(int $dd, int $mm, int $yy, float $tz = 7.0): array {
    $can = ['Giáp', 'Ất', 'Bính', 'Đinh', 'Mậu', 'Kỷ', 'Canh', 'Tân', 'Nhâm', 'Quý'];
    $chi = ['Tý', 'Sửu', 'Dần', 'Mão', 'Thìn', 'Tỵ', 'Ngọ', 'Mùi', 'Thân', 'Dậu', 'Tuất', 'Hợi'];
    $dayNumber = vbotLunarJdFromDate($dd, $mm, $yy);
    $k = (int)floor(($dayNumber - 2415021.076998695) / 29.530588853);
    $monthStart = vbotLunarNewMoonDay($k + 1, $tz);
    if ($monthStart > $dayNumber) {
        $monthStart = vbotLunarNewMoonDay($k, $tz);
    }
    $a11 = vbotLunarMonth11($yy, $tz);
    $b11 = $a11;
    if ($a11 >= $monthStart) {
        $lunarYear = $yy;
        $a11 = vbotLunarMonth11($yy - 1, $tz);
    } else {
        $lunarYear = $yy + 1;
        $b11 = vbotLunarMonth11($yy + 1, $tz);
    }
    $lunarDay = $dayNumber - $monthStart + 1;
    $diff = (int)floor(($monthStart - $a11) / 29);
    $lunarLeap = false;
    $lunarMonth = $diff + 11;
    if ($b11 - $a11 > 365) {
        $leapDiff = vbotLunarLeapMonthOffset($a11, $tz);
        if ($diff >= $leapDiff) {
            $lunarMonth = $diff + 10;
            if ($diff === $leapDiff) {
                $lunarLeap = true;
            }
        }
    }
    if ($lunarMonth > 12) $lunarMonth -= 12;
    if ($lunarMonth >= 11 && $diff < 4) $lunarYear -= 1;
    return [
        'day' => $lunarDay,
        'month' => $lunarMonth,
        'year' => $lunarYear,
        'leap' => $lunarLeap,
        'year_name' => $can[($lunarYear + 6) % 10] . ' ' . $chi[($lunarYear + 8) % 12],
    ];
}

function vbotBuildVietnamLunarDetails(?DateTimeImmutable $now = null): array {
    $can = ['Giáp', 'Ất', 'Bính', 'Đinh', 'Mậu', 'Kỷ', 'Canh', 'Tân', 'Nhâm', 'Quý'];
    $chi = ['Tý', 'Sửu', 'Dần', 'Mão', 'Thìn', 'Tỵ', 'Ngọ', 'Mùi', 'Thân', 'Dậu', 'Tuất', 'Hợi'];
    $weekdays = [1 => 'Thứ Hai', 2 => 'Thứ Ba', 3 => 'Thứ Tư', 4 => 'Thứ Năm', 5 => 'Thứ Sáu', 6 => 'Thứ Bảy', 7 => 'Chủ Nhật'];
    $solarTerms = [
        'Xuân Phân', 'Thanh Minh', 'Cốc Vũ', 'Lập Hạ',
        'Tiểu Mãn', 'Mang Chủng', 'Hạ Chí', 'Tiểu Thử',
        'Đại Thử', 'Lập Thu', 'Xử Thử', 'Bạch Lộ',
        'Thu Phân', 'Hàn Lộ', 'Sương Giáng', 'Lập Đông',
        'Tiểu Tuyết', 'Đại Tuyết', 'Đông Chí', 'Tiểu Hàn',
        'Đại Hàn', 'Lập Xuân', 'Vũ Thủy', 'Kinh Trập',
    ];
    $chiHours = [
        ['Tý', '23h-1h', 23, 1], ['Sửu', '1h-3h', 1, 3], ['Dần', '3h-5h', 3, 5], ['Mão', '5h-7h', 5, 7],
        ['Thìn', '7h-9h', 7, 9], ['Tỵ', '9h-11h', 9, 11], ['Ngọ', '11h-13h', 11, 13], ['Mùi', '13h-15h', 13, 15],
        ['Thân', '15h-17h', 15, 17], ['Dậu', '17h-19h', 17, 19], ['Tuất', '19h-21h', 19, 21], ['Hợi', '21h-23h', 21, 23],
    ];
    $hoangDaoMap = [
        [0, 1, 3, 6, 8, 9],
        [2, 3, 5, 8, 10, 11],
        [0, 1, 4, 5, 7, 10],
        [0, 2, 3, 6, 7, 9],
        [2, 4, 5, 8, 9, 11],
        [1, 4, 6, 7, 10, 11],
    ];

    $now = $now ?? new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh'));
    $dd = (int)$now->format('j');
    $mm = (int)$now->format('n');
    $yy = (int)$now->format('Y');
    $curHour = (int)$now->format('G');
    $jdn = vbotLunarJdFromDate($dd, $mm, $yy);
    $lunar = vbotSolarToLunar($dd, $mm, $yy, 7.0);

    $dayCanChi = $can[($jdn + 9) % 10] . ' ' . $chi[($jdn + 1) % 12];
    $dayChiIdx = ($jdn + 1) % 12;
    $monthCanChi = $can[($lunar['year'] * 12 + $lunar['month'] + 3) % 10] . ' ' . $chi[($lunar['month'] + 1) % 12];
    $termIdx = ((int)floor(vbotLunarSunLongitudeRad($jdn + 0.5, 7.0) / M_PI * 12.0)) % 24;
    if ($termIdx < 0) $termIdx += 24;
    $solarTerm = $solarTerms[$termIdx];
    $weekday = $weekdays[(int)$now->format('N')] ?? 'Thứ Hai';

    $hoangDao = [];
    foreach ($hoangDaoMap[$dayChiIdx % 6] as $idx) {
        $startH = $chiHours[$idx][2];
        $endH = $chiHours[$idx][3];
        $isNow = ($startH === 23) ? ($curHour === 23 || $curHour === 0) : ($curHour >= $startH && $curHour < $endH);
        $hoangDao[] = [
            'chi' => $chiHours[$idx][0],
            'range' => $chiHours[$idx][1],
            'label' => $chiHours[$idx][0] . ' (' . $chiHours[$idx][1] . ')',
            'is_now' => $isNow,
        ];
    }

    $upcoming = null;
    $upcomingList = [];
    for ($offset = 0; $offset < 70 && count($upcomingList) < 4; $offset++) {
        $cand = $offset === 0 ? $now : $now->modify('+' . $offset . ' days');
        $cLunar = $offset === 0 ? $lunar : vbotSolarToLunar((int)$cand->format('j'), (int)$cand->format('n'), (int)$cand->format('Y'), 7.0);
        if ($cLunar['day'] === 1 || $cLunar['day'] === 15) {
            $eventName = $cLunar['day'] === 1 ? 'Mùng 1' : 'Ngày Rằm';
            $leapTxt = $cLunar['leap'] ? ' nhuận' : '';
            $badgeText = $offset === 0
                ? ('Hôm nay là ' . $eventName . ' tháng ' . $cLunar['month'] . $leapTxt . ' Âm lịch')
                : ('Còn ' . $offset . ' ngày nữa tới ' . $eventName . ' tháng ' . $cLunar['month'] . $leapTxt . ' (' . (int)$cand->format('j') . '/' . (int)$cand->format('n') . ' DL)');
            $entry = [
                'days_left' => $offset,
                'type' => $cLunar['day'] === 1 ? 'mung_1' : 'ram',
                'event_name' => $eventName,
                'lunar_label' => $eventName . ' tháng ' . $cLunar['month'] . $leapTxt . ' ÂL',
                'solar_date' => $cand->format('d/m/Y'),
                'weekday' => $weekdays[(int)$cand->format('N')] ?? '',
                'badge_text' => $badgeText,
            ];
            if ($upcoming === null) {
                $upcoming = $entry;
            }
            $upcomingList[] = $entry;
        }
    }

    $leapStr = $lunar['leap'] ? ' nhuận' : '';
    $solarFormatted = sprintf('%02d/%02d/%04d', $dd, $mm, $yy);
    $lunarFormatted = sprintf('%02d/%02d/%04d%s', $lunar['day'], $lunar['month'], $lunar['year'], $leapStr);

    return [
        'weekday' => $weekday,
        'solar' => [
            'day' => $dd,
            'month' => $mm,
            'year' => $yy,
            'formatted' => $solarFormatted,
            'badge_text' => $weekday . ' · ' . $solarFormatted,
        ],
        'lunar' => [
            'day' => $lunar['day'],
            'month' => $lunar['month'],
            'year' => $lunar['year'],
            'leap' => $lunar['leap'],
            'year_name' => $lunar['year_name'],
            'formatted' => $lunarFormatted,
            'full_text' => 'Âm lịch: ' . $lunarFormatted . ' (' . $lunar['year_name'] . ')',
        ],
        'can_chi' => [
            'day' => $dayCanChi,
            'month' => $monthCanChi,
            'year' => $lunar['year_name'],
        ],
        'solar_term' => $solarTerm,
        'hoang_dao' => $hoangDao,
        'upcoming' => $upcoming,
        'upcoming_list' => $upcomingList,
    ];
}

// =========================================================================
// AJAX handlers (100% không tải lại trang, có xác thực CSRF)
// =========================================================================
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['ajax_action'] ?? '') !== '') {
    require_once __DIR__ . '/includes/php_ajax/Api_Helpers.php';
    vbotApiInitialize(['POST']);
    vbotApiVerifyCsrf();
    $action = (string)$_POST['ajax_action'];

    if ($action === 'save_config') {
        $cfg = vbotLunarDefaults();
        $cfg['active'] = !empty($_POST['active']) && $_POST['active'] !== '0' && $_POST['active'] !== 'false';
        $cfg['daily_read_active'] = !empty($_POST['daily_read_active']) && $_POST['daily_read_active'] !== '0' && $_POST['daily_read_active'] !== 'false';
        $cfg['daily_read_mode'] = vbotLunarNormalizeReadMode((string)($_POST['daily_read_mode'] ?? 'both'));
        $cfg['daily_read_time'] = vbotLunarNormalizeTime((string)($_POST['daily_read_time'] ?? ''), '07:00');
        $cfg['include_hoang_dao'] = !empty($_POST['include_hoang_dao']) && $_POST['include_hoang_dao'] !== '0' && $_POST['include_hoang_dao'] !== 'false';
        $cfg['remind_before_active'] = !empty($_POST['remind_before_active']) && $_POST['remind_before_active'] !== '0' && $_POST['remind_before_active'] !== 'false';
        $cfg['remind_before_time'] = vbotLunarNormalizeTime((string)($_POST['remind_before_time'] ?? ''), '19:30');
        $cfg['remind_on_day_active'] = !empty($_POST['remind_on_day_active']) && $_POST['remind_on_day_active'] !== '0' && $_POST['remind_on_day_active'] !== 'false';
        $cfg['remind_on_day_time'] = vbotLunarNormalizeTime((string)($_POST['remind_on_day_time'] ?? ''), '06:45');
        $cfg['tts_mode'] = vbotLunarNormalizeTtsMode((string)($_POST['tts_mode'] ?? 'system'));
        $cfg['google_tts_lang'] = vbotLunarNormalizeGoogleLang((string)($_POST['google_tts_lang'] ?? 'vi'));

        if (!vbotLunarSaveConfig($lunarJsonPath, $cfg)) {
            vbotApiJsonResponse(['success' => false, 'message' => 'Không ghi được tệp resource/schedule/Lunar_Calendar.json. Kiểm tra quyền ghi thư mục.'], 500);
        }

        if ($cfg['active'] && ($cfg['daily_read_active'] || $cfg['remind_before_active'] || $cfg['remind_on_day_active'])) {
            $ensureCurl = @curl_init('http://127.0.0.1:' . intval($Port_API) . '/scheduler/lunar-calendar/ensure');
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
        $activeJobs = ($cfg['daily_read_active'] ? 1 : 0) + ($cfg['remind_before_active'] ? 1 : 0) + ($cfg['remind_on_day_active'] ? 1 : 0);
        vbotApiJsonResponse([
            'success' => true,
            'message' => 'Đã lưu cấu hình thành công',
            'config' => $cfg,
            'active_jobs' => $activeJobs,
        ], 200);
    }

    if ($action === 'speak_lunar') {
        $mode = strtolower(trim((string)($_POST['mode'] ?? 'full')));
        if (!in_array($mode, ['full', 'hoang_dao'], true)) $mode = 'full';
        $payload = ['mode' => $mode];
        if (isset($_POST['include_hoang_dao'])) {
            $payload['include_hoang_dao'] = (!empty($_POST['include_hoang_dao']) && $_POST['include_hoang_dao'] !== '0' && $_POST['include_hoang_dao'] !== 'false');
        }
        if (isset($_POST['calendar_mode'])) {
            $payload['calendar_mode'] = vbotLunarNormalizeReadMode((string)$_POST['calendar_mode']);
        }
        if (isset($_POST['tts_mode'])) {
            $payload['tts_mode'] = vbotLunarNormalizeTtsMode((string)$_POST['tts_mode']);
        }
        if (isset($_POST['google_tts_lang'])) {
            $payload['google_tts_lang'] = vbotLunarNormalizeGoogleLang((string)$_POST['google_tts_lang']);
        }
        $url = 'http://127.0.0.1:' . intval($Port_API) . '/scheduler/lunar-calendar/speak';
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_NOSIGNAL => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'VBot-API-Key: ' . $API_AUTH_KEY],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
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

    vbotApiJsonResponse(['success' => false, 'message' => 'Hành động không hợp lệ.'], 400);
}

$lunarConfig = vbotLunarLoadConfig($lunarJsonPath);
$lunarInfo = vbotBuildVietnamLunarDetails();
$activeJobCount = ($lunarConfig['daily_read_active'] ? 1 : 0) + ($lunarConfig['remind_before_active'] ? 1 : 0) + ($lunarConfig['remind_on_day_active'] ? 1 : 0);
?>
<!DOCTYPE html>
<html lang="vi">
<?php include 'html_head.php'; ?>
<style>
  .lunar-panel {
    background-color: #f8f9fa;
    border: 1px solid #dee2e6;
    border-radius: 0.5rem;
  }
  .lunar-date-tile {
    background-color: #ffffff;
    border: 1px solid #e3e8ef;
    border-radius: 0.5rem;
    padding: 0.9rem 1rem;
    height: 100%;
  }
  .lunar-date-tile.is-lunar {
    border-left: 4px solid #198754;
  }
  .lunar-date-tile.is-solar {
    border-left: 4px solid #4154f1;
  }
  .lunar-big-date {
    font-size: 1.45rem;
    font-weight: 700;
    line-height: 1.25;
    color: #012970;
  }
  .lunar-date-tile.is-lunar .lunar-big-date {
    color: #146c43;
  }
  .lunar-hd-pill {
    background-color: #ffffff;
    border: 1px solid #dee2e6;
    border-radius: 0.45rem;
    padding: 0.45rem 0.6rem;
    text-align: center;
    transition: border-color 0.15s ease, background-color 0.15s ease;
  }
  .lunar-hd-pill.is-now {
    border-color: #198754;
    background-color: #e8f7ee;
  }
  .lunar-hd-chi {
    font-weight: 700;
    font-size: 0.9rem;
    color: #012970;
  }
  .lunar-hd-range {
    font-size: 0.78rem;
    color: #6c757d;
  }
  .lunar-schedule-item {
    background-color: #ffffff;
    border: 1px solid #e3e8ef;
    border-radius: 0.5rem;
    padding: 0.75rem 0.9rem;
  }
  .lunar-upcoming-badge {
    background-color: #fff3cd;
    color: #664d03;
    border: 1px solid #ffecb5;
    font-weight: 600;
  }
  .lunar-upcoming-item {
    border-bottom: 1px solid #edf0f5;
    padding: 0.65rem 0;
  }
  .lunar-upcoming-item:last-child {
    border-bottom: none;
    padding-bottom: 0;
  }
  .lunar-upcoming-item:first-child {
    padding-top: 0;
  }
  /* Đồng bộ hoàn toàn với dark_mode.css của VBot */
  [data-theme="dark"] .lunar-panel {
    background-color: #252525;
    border-color: #3a3a3a;
  }
  [data-theme="dark"] .lunar-date-tile,
  [data-theme="dark"] .lunar-hd-pill,
  [data-theme="dark"] .lunar-schedule-item {
    background-color: #1e1e1e;
    border-color: #383838;
    color: #e0e0e0;
  }
  [data-theme="dark"] .lunar-date-tile.is-solar {
    border-left-color: #bb86fc;
  }
  [data-theme="dark"] .lunar-date-tile.is-lunar {
    border-left-color: #03dac6;
  }
  [data-theme="dark"] .lunar-big-date,
  [data-theme="dark"] .lunar-hd-chi {
    color: #f1f3f5;
  }
  [data-theme="dark"] .lunar-date-tile.is-lunar .lunar-big-date {
    color: #03dac6;
  }
  [data-theme="dark"] .lunar-hd-range {
    color: #adb5bd;
  }
  [data-theme="dark"] .lunar-hd-pill.is-now {
    background-color: rgba(3, 218, 198, 0.14);
    border-color: #03dac6;
  }
  [data-theme="dark"] .lunar-upcoming-badge {
    background-color: rgba(255, 193, 7, 0.16);
    color: #ffd54f;
    border-color: rgba(255, 193, 7, 0.45);
  }
  [data-theme="dark"] .lunar-upcoming-item {
    border-bottom-color: #333;
  }
</style>
<body>
<?php include 'html_header_bar.php'; include 'html_sidebar.php'; ?>
<main id="main" class="main">
  <div class="pagetitle">
    <h1>Lịch Âm - Dương Việt Nam &amp; Giờ Hoàng Đạo</h1>
    <nav>
      <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="index.php">Trang chủ</a></li>
        <li class="breadcrumb-item"><a href="Scheduler.php">Lập lịch</a></li>
        <li class="breadcrumb-item active">Lịch Âm - Dương</li>
      </ol>
    </nav>
  </div>

  <section class="section">
    <div class="row g-3">
      <!-- Cột chính: Thông tin hôm nay + Cấu hình tự động -->
      <div class="col-lg-8">
        <!-- Thẻ 1: Tổng quan Lịch Âm - Dương & Giờ Hoàng Đạo hôm nay -->
        <div class="card mb-3">
          <div class="card-body pt-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
              <h5 class="card-title p-0 mb-0">
                <i class="bi bi-calendar2-week-fill text-primary me-1"></i>Lịch Âm - Dương hôm nay
              </h5>
              <span class="badge lunar-upcoming-badge px-2 py-2" id="lunarUpcomingBadge">
                <i class="bi bi-moon-stars-fill me-1"></i><?php echo htmlspecialchars((string)($lunarInfo['upcoming']['badge_text'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
              </span>
            </div>

            <div class="row g-3 mb-3">
              <div class="col-md-6">
                <div class="lunar-date-tile is-solar">
                  <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="small text-muted fw-semibold text-uppercase">Dương lịch</span>
                    <span class="badge bg-primary" id="lunarWeekdayBadge"><?php echo htmlspecialchars($lunarInfo['weekday'], ENT_QUOTES, 'UTF-8'); ?></span>
                  </div>
                  <div class="lunar-big-date mb-1"><?php echo htmlspecialchars($lunarInfo['solar']['formatted'], ENT_QUOTES, 'UTF-8'); ?></div>
                  <div class="small text-muted">
                    Tiết khí: <strong class="text-primary"><?php echo htmlspecialchars($lunarInfo['solar_term'], ENT_QUOTES, 'UTF-8'); ?></strong>
                  </div>
                </div>
              </div>
              <div class="col-md-6">
                <div class="lunar-date-tile is-lunar">
                  <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="small text-muted fw-semibold text-uppercase">Âm lịch Việt Nam</span>
                    <span class="badge bg-success"><?php echo htmlspecialchars($lunarInfo['lunar']['year_name'], ENT_QUOTES, 'UTF-8'); ?></span>
                  </div>
                  <div class="lunar-big-date mb-1" id="lunarDateFullText"><?php echo htmlspecialchars($lunarInfo['lunar']['formatted'], ENT_QUOTES, 'UTF-8'); ?></div>
                  <div class="small text-muted" id="lunarCanChiText">
                    Ngày <strong><?php echo htmlspecialchars($lunarInfo['can_chi']['day'], ENT_QUOTES, 'UTF-8'); ?></strong>
                    · Tháng <strong><?php echo htmlspecialchars($lunarInfo['can_chi']['month'], ENT_QUOTES, 'UTF-8'); ?></strong>
                  </div>
                </div>
              </div>
            </div>

            <div class="lunar-panel p-3 mb-3">
              <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                <span class="small fw-bold"><i class="bi bi-stars text-warning me-1"></i>6 khung Giờ Hoàng Đạo hôm nay</span>
                <span class="small text-muted">Múi giờ Việt Nam (UTC+7)</span>
              </div>
              <div id="lunarHoangDaoBox" class="row g-2">
                <?php foreach ($lunarInfo['hoang_dao'] as $slot) { ?>
                  <div class="col-6 col-sm-4 col-md-2">
                    <div class="lunar-hd-pill <?php echo !empty($slot['is_now']) ? 'is-now' : ''; ?>">
                      <div class="lunar-hd-chi"><?php echo htmlspecialchars($slot['chi'], ENT_QUOTES, 'UTF-8'); ?></div>
                      <div class="lunar-hd-range"><?php echo htmlspecialchars($slot['range'], ENT_QUOTES, 'UTF-8'); ?></div>
                      <?php if (!empty($slot['is_now'])) { ?>
                        <span class="badge bg-success mt-1" style="font-size:10px;">Hiện tại</span>
                      <?php } ?>
                    </div>
                  </div>
                <?php } ?>
              </div>
            </div>

            <div class="d-flex flex-wrap gap-2 align-items-center">
              <button type="button" id="btnLunarReadFull" class="btn btn-primary btn-sm">
                <i class="bi bi-volume-up-fill me-1"></i>Đọc Lịch Âm - Dương hôm nay
              </button>
              <button type="button" id="btnLunarReadHoangDao" class="btn btn-outline-success btn-sm">
                <i class="bi bi-stars me-1"></i>Chỉ đọc Giờ Hoàng Đạo
              </button>
              <span id="lunarSpeakStatus" class="small text-muted ms-1"></span>
            </div>
          </div>
        </div>

        <!-- Thẻ 2: Cấu hình hẹn giờ tự động & nhắc Mùng 1 / Ngày Rằm -->
        <div class="card">
          <div class="card-body pt-3" id="lunarCardBody">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
              <h5 class="card-title p-0 mb-0">
                <i class="bi bi-bell-fill text-success me-1"></i>Hẹn giờ tự động đọc &amp; nhắc Mùng 1 / Ngày Rằm
              </h5>
              <span id="lunarStatusBadge" class="badge <?php echo $lunarConfig['active'] ? 'bg-success' : 'bg-secondary'; ?>">
                <?php echo $lunarConfig['active'] ? ('Đang bật • ' . $activeJobCount . '/3 lịch') : 'Đang tắt'; ?>
              </span>
            </div>

            <div class="lunar-panel p-3 mb-3">
              <div class="form-check form-switch mb-0">
                <input class="form-check-input border-success" type="checkbox" id="lunarFeatureSwitch" <?php echo $lunarConfig['active'] ? 'checked' : ''; ?>>
                <label class="form-check-label fw-bold">
                  Kích hoạt tính năng tự động Lịch Âm - Dương &amp; Nhắc Rằm / Mùng 1 (Sử dụng riêng)
                </label>
              </div>
              <div class="small text-muted mt-1 ps-4">
                Bật để VBot tự động đọc lịch và nhắc ngày Rằm / Mùng 1 theo khung giờ bên dưới (mỗi mục có công tắc bật/tắt riêng).
              </div>
            </div>

            <div id="lunarScheduleFields" class="d-flex flex-column gap-2 mb-3">
              <!-- Mục 1: Tự đọc mỗi sáng -->
              <div class="lunar-schedule-item">
                <div class="row g-2 align-items-center">
                  <div class="col-12 col-sm-7 col-md-8">
                    <div class="form-check form-switch mb-0">
                      <input class="form-check-input border-success" type="checkbox" id="lunarDailyReadSwitch" <?php echo $lunarConfig['daily_read_active'] ? 'checked' : ''; ?>>
                      <label class="form-check-label fw-semibold">Tự đọc Lịch mỗi sáng</label>
                    </div>
                  </div>
                  <div class="col-7 col-sm-5 col-md-4">
                    <div class="input-group input-group-sm">
                      <span class="input-group-text">Lúc</span>
                      <input type="time" id="lunarDailyTimeInput" class="form-control border-success" value="<?php echo htmlspecialchars($lunarConfig['daily_read_time'], ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                  </div>
                  <div class="col-12 col-sm-8 col-md-7 ps-sm-4">
                    <div class="input-group input-group-sm mt-1">
                      <span class="input-group-text">Chế độ đọc</span>
                      <select id="lunarDailyModeSelect" class="form-select border-success">
                        <option value="solar" <?php echo $lunarConfig['daily_read_mode'] === 'solar' ? 'selected' : ''; ?>>Chỉ Đọc Lịch Dương</option>
                        <option value="lunar" <?php echo $lunarConfig['daily_read_mode'] === 'lunar' ? 'selected' : ''; ?>>Chỉ Đọc Lịch Âm</option>
                        <option value="both" <?php echo $lunarConfig['daily_read_mode'] === 'both' ? 'selected' : ''; ?>>Đọc Cả Lịch Âm Và Lịch Dương</option>
                      </select>
                    </div>
                  </div>
                  <div class="col-12">
                    <div class="form-check ms-4 mt-1 mb-0">
                      <input class="form-check-input border-success" type="checkbox" id="lunarHoangDaoSwitch" <?php echo $lunarConfig['include_hoang_dao'] ? 'checked' : ''; ?>>
                      <label class="form-check-label small text-muted" for="lunarHoangDaoSwitch">
                        Đọc kèm danh sách 6 khung Giờ Hoàng Đạo khi đọc lịch
                      </label>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Mục 2: Nhắc trước 1 ngày -->
              <div class="lunar-schedule-item">
                <div class="row g-2 align-items-center">
                  <div class="col-12 col-sm-7 col-md-8">
                    <div class="form-check form-switch mb-0">
                      <input class="form-check-input border-success" type="checkbox" id="lunarBeforeSwitch" <?php echo $lunarConfig['remind_before_active'] ? 'checked' : ''; ?>>
                      <label class="form-check-label fw-semibold">
                        Tự nhắc <strong>trước 1 ngày</strong> Mùng 1 &amp; Ngày Rằm
                      </label>
                    </div>
                  </div>
                  <div class="col-7 col-sm-5 col-md-4">
                    <div class="input-group input-group-sm">
                      <span class="input-group-text">Lúc</span>
                      <input type="time" id="lunarBeforeTimeInput" class="form-control border-success" value="<?php echo htmlspecialchars($lunarConfig['remind_before_time'], ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                  </div>
                </div>
              </div>

              <!-- Mục 3: Nhắc đúng sáng -->
              <div class="lunar-schedule-item">
                <div class="row g-2 align-items-center">
                  <div class="col-12 col-sm-7 col-md-8">
                    <div class="form-check form-switch mb-0">
                      <input class="form-check-input border-success" type="checkbox" id="lunarOnDaySwitch" <?php echo $lunarConfig['remind_on_day_active'] ? 'checked' : ''; ?>>
                      <label class="form-check-label fw-semibold">
                        Tự nhắc <strong>đúng sáng</strong> Mùng 1 &amp; Ngày Rằm
                      </label>
                    </div>
                  </div>
                  <div class="col-7 col-sm-5 col-md-4">
                    <div class="input-group input-group-sm">
                      <span class="input-group-text">Lúc</span>
                      <input type="time" id="lunarOnDayTimeInput" class="form-control border-success" value="<?php echo htmlspecialchars($lunarConfig['remind_on_day_time'], ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                  </div>
                </div>
              </div>

              <!-- Cấu hình TTS -->
              <div class="lunar-panel p-3 mt-1">
                <div class="row g-2 align-items-end">
                  <div class="col-md-7">
                    <label class="form-label small fw-bold mb-1" for="lunarTtsModeSelect">
                      <i class="bi bi-soundwave me-1 text-primary"></i>Cấu hình giọng đọc TTS
                    </label>
                    <select id="lunarTtsModeSelect" class="form-select form-select-sm border-success">
                      <option value="system" <?php echo $lunarConfig['tts_mode'] !== 'google_translate' ? 'selected' : ''; ?>>Sử Dụng Mặc Định Theo Hệ Thống</option>
                      <option value="google_translate" <?php echo $lunarConfig['tts_mode'] === 'google_translate' ? 'selected' : ''; ?>>Sử Dụng Google Translate TTS (Tiêu chuẩn)</option>
                    </select>
                  </div>
                  <div class="col-md-5" id="lunarGoogleTtsLangWrap" style="<?php echo $lunarConfig['tts_mode'] === 'google_translate' ? '' : 'display:none;'; ?>">
                    <label class="form-label small fw-bold mb-1" for="lunarGoogleTtsLangSelect">Ngôn ngữ Google TTS</label>
                    <select id="lunarGoogleTtsLangSelect" class="form-select form-select-sm border-success">
                      <?php foreach (vbotLunarGoogleTtsLanguages() as $langCode => $langLabel) { ?>
                        <option value="<?php echo htmlspecialchars($langCode, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $lunarConfig['google_tts_lang'] === $langCode ? 'selected' : ''; ?>>
                          <?php echo htmlspecialchars($langLabel, ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                      <?php } ?>
                    </select>
                  </div>
                </div>
              </div>
            </div>

            <div class="d-flex flex-wrap gap-2 align-items-center">
              <button type="button" id="btnSaveLunarConfig" class="btn btn-primary">
                <i class="bi bi-save me-1"></i>Lưu cài đặt Lịch Âm
              </button>
              <span class="small text-muted">Cấu hình lưu tại <code>resource/schedule/Lunar_Calendar.json</code></span>
            </div>
          </div>
        </div>
      </div>

      <!-- Cột phụ: Lịch Mùng 1 & Ngày Rằm sắp tới + Ghi chú -->
      <div class="col-lg-4">
        <div class="card mb-3">
          <div class="card-body pt-3">
            <h5 class="card-title p-0 mb-3">
              <i class="bi bi-moon-stars text-warning me-1"></i>Mùng 1 &amp; Ngày Rằm sắp tới
            </h5>
            <?php if (!empty($lunarInfo['upcoming_list'])) { ?>
              <div>
                <?php foreach ($lunarInfo['upcoming_list'] as $item) { ?>
                  <div class="lunar-upcoming-item d-flex justify-content-between align-items-center gap-2">
                    <div>
                      <div class="fw-semibold small">
                        <?php if ($item['type'] === 'mung_1') { ?>
                          <span class="badge bg-primary me-1">Mùng 1</span>
                        <?php } else { ?>
                          <span class="badge bg-warning text-dark me-1">Rằm</span>
                        <?php } ?>
                        <?php echo htmlspecialchars($item['lunar_label'], ENT_QUOTES, 'UTF-8'); ?>
                      </div>
                      <div class="small text-muted mt-1">
                        <?php echo htmlspecialchars($item['weekday'] . ' · ' . $item['solar_date'] . ' DL', ENT_QUOTES, 'UTF-8'); ?>
                      </div>
                    </div>
                    <span class="badge <?php echo $item['days_left'] === 0 ? 'bg-success' : 'bg-light text-dark border'; ?> flex-shrink-0">
                      <?php echo $item['days_left'] === 0 ? 'Hôm nay' : ('Còn ' . intval($item['days_left']) . ' ngày'); ?>
                    </span>
                  </div>
                <?php } ?>
              </div>
            <?php } ?>
          </div>
        </div>

        <div class="card">
          <div class="card-body pt-3">
            <h5 class="card-title p-0 mb-2">
              <i class="bi bi-info-circle text-primary me-1"></i>Ghi chú hoạt động
            </h5>
            <ul class="small text-muted ps-3 mb-0">
              <li class="mb-2">Thay đổi có hiệu lực <strong>ngay lập tức</strong>, không cần khởi động lại chương trình VBot.</li>
              <li class="mb-2">Hoạt động <strong>độc lập</strong> ngay cả khi tắt chức năng Lập Lịch (Scheduler) chính trong Cấu hình.</li>
              <li class="mb-2">Tự động chờ hoặc bỏ qua khi đang có báo thức khác / cuộc gọi LAN để tránh phát âm thanh chồng chéo.</li>
              <li>Tệp <code>Lunar_Calendar.json</code> tự động khởi tạo với quyền <code>0777</code> nếu chưa tồn tại.</li>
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
  const statusBadge = document.getElementById('lunarStatusBadge');
  const featureSwitch = document.getElementById('lunarFeatureSwitch');
  const dailySwitch = document.getElementById('lunarDailyReadSwitch');
  const dailyModeSelect = document.getElementById('lunarDailyModeSelect');
  const dailyTime = document.getElementById('lunarDailyTimeInput');
  const hoangDaoSwitch = document.getElementById('lunarHoangDaoSwitch');
  const beforeSwitch = document.getElementById('lunarBeforeSwitch');
  const beforeTime = document.getElementById('lunarBeforeTimeInput');
  const onDaySwitch = document.getElementById('lunarOnDaySwitch');
  const onDayTime = document.getElementById('lunarOnDayTimeInput');
  const ttsModeSelect = document.getElementById('lunarTtsModeSelect');
  const googleLangWrap = document.getElementById('lunarGoogleTtsLangWrap');
  const googleLangSelect = document.getElementById('lunarGoogleTtsLangSelect');
  const btnSave = document.getElementById('btnSaveLunarConfig');
  const btnReadFull = document.getElementById('btnLunarReadFull');
  const btnReadHD = document.getElementById('btnLunarReadHoangDao');
  const speakStatus = document.getElementById('lunarSpeakStatus');

  const escapeHtml = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

  const showNotice = (msg, type = 'success') => {
    if (!msg) return;
    if (typeof showMessagePHP === 'function') {
      showMessagePHP(escapeHtml(msg), type === 'success' ? 4 : 6);
    }
  };

  // Chỉ cập nhật badge trạng thái thực tế sau khi đã lưu thành công qua AJAX
  const updateSavedStatusBadge = (isActive, activeJobs) => {
    if (!statusBadge) return;
    statusBadge.className = 'badge ' + (isActive ? 'bg-success' : 'bg-secondary');
    statusBadge.textContent = isActive ? `Đang bật • ${activeJobs}/3 lịch` : 'Đang tắt';
  };

  const syncGoogleTtsLang = () => {
    if (!googleLangWrap || !ttsModeSelect) return;
    googleLangWrap.style.display = (ttsModeSelect.value === 'google_translate') ? '' : 'none';
  };
  ttsModeSelect?.addEventListener('change', syncGoogleTtsLang);
  syncGoogleTtsLang();

  const postLunarAjax = async (params) => {
    const form = new FormData();
    Object.entries(params).forEach(([k, v]) => form.set(k, v));
    form.set('csrf_token', window.VBOT_CSRF_TOKEN || '');
    const resp = await fetch('Lunar_Calendar.php', {
      method: 'POST',
      body: form,
      credentials: 'same-origin',
      cache: 'no-store',
    });
    let result = null;
    try {
      result = await resp.json();
    } catch (_) {
      result = {success: false, message: 'Phản hồi máy chủ không hợp lệ.'};
    }
    return {resp, result};
  };

  btnSave?.addEventListener('click', async () => {
    btnSave.disabled = true;
    const origHtml = btnSave.innerHTML;
    btnSave.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Đang lưu…';
    try {
      const {resp, result} = await postLunarAjax({
        ajax_action: 'save_config',
        active: featureSwitch?.checked ? '1' : '0',
        daily_read_active: dailySwitch?.checked ? '1' : '0',
        daily_read_mode: dailyModeSelect?.value || 'both',
        daily_read_time: dailyTime?.value || '07:00',
        include_hoang_dao: hoangDaoSwitch?.checked ? '1' : '0',
        remind_before_active: beforeSwitch?.checked ? '1' : '0',
        remind_before_time: beforeTime?.value || '19:30',
        remind_on_day_active: onDaySwitch?.checked ? '1' : '0',
        remind_on_day_time: onDayTime?.value || '06:45',
        tts_mode: ttsModeSelect?.value || 'system',
        google_tts_lang: googleLangSelect?.value || 'vi-VN',
      });
      showNotice(result.message || (resp.ok ? 'Đã lưu cấu hình thành công' : 'Lưu cấu hình thất bại'), result.success ? 'success' : 'danger');
      if (result.success && result.config) {
        updateSavedStatusBadge(!!result.config.active, Number(result.active_jobs || 0));
      }
    } catch (err) {
      showNotice('Lỗi lưu cấu hình: ' + (err.message || err), 'danger');
    } finally {
      btnSave.disabled = false;
      btnSave.innerHTML = origHtml;
    }
  });

  const triggerSpeak = async (mode, btn) => {
    if (!btn) return;
    btnReadFull.disabled = true;
    btnReadHD.disabled = true;
    if (speakStatus) speakStatus.textContent = 'Đang gửi lệnh đọc lên loa VBot…';
    try {
      const payload = {
        ajax_action: 'speak_lunar',
        mode,
        tts_mode: ttsModeSelect?.value || 'system',
        google_tts_lang: googleLangSelect?.value || 'vi-VN',
      };
      if (mode === 'full') {
        payload.include_hoang_dao = hoangDaoSwitch?.checked ? '1' : '0';
        payload.calendar_mode = dailyModeSelect?.value || 'both';
      }
      const {result} = await postLunarAjax(payload);
      if (speakStatus) speakStatus.textContent = '';
      if (result.success) {
        showNotice('Đã gửi lệnh đọc thành công trên loa VBot', 'success');
      } else {
        showNotice(result.message || 'Không thể gửi lệnh đọc Lịch Âm', 'warning');
      }
    } catch (err) {
      if (speakStatus) speakStatus.textContent = '';
      showNotice('Không kết nối được API VBot: ' + (err.message || err), 'danger');
    } finally {
      btnReadFull.disabled = false;
      btnReadHD.disabled = false;
    }
  };

  btnReadFull?.addEventListener('click', () => triggerSpeak('full', btnReadFull));
  btnReadHD?.addEventListener('click', () => triggerSpeak('hoang_dao', btnReadHD));
})();
</script>
</body>
</html>
