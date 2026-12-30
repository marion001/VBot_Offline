<?php
#Code By: Vũ Tuyển
#Designed by: BootstrapMade
#GitHub VBot: https://github.com/marion001/VBot_Offline.git
#Facebook Group: https://www.facebook.com/groups/1148385343358824
#Facebook: https://www.facebook.com/TWFyaW9uMDAx
#Email: VBot.Assistant@gmail.com

require_once __DIR__.'/Api_Helpers.php';
require_once __DIR__.'/Home_Assistant_Helpers.php';
vbotApiInitialize(['GET', 'POST']);
include '../../Configuration.php';
if ($Config['contact_info']['user_login']['active']) {
    session_start();
    if (
        !isset($_SESSION['user_login']) ||
        (isset($_SESSION['user_login']['login_time']) && (time() - $_SESSION['user_login']['login_time'] > 43200))
    ) {
        session_unset();
        session_destroy();
        vbotApiJsonResponse([
            'success' => false,
            'message' => 'Thao tác bị chặn, chỉ cho phép thực hiện thao tác khi được đăng nhập vào WebUI VBot'
        ], 401);
    }
    session_write_close();
}

function vbotCheckIsPrivateLanIpv4($ipAddress)
{
    if (!filter_var($ipAddress, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
        return false;
    }
    $ip = ip2long($ipAddress);
    return ($ip >= ip2long('10.0.0.0') && $ip <= ip2long('10.255.255.255'))
        || ($ip >= ip2long('172.16.0.0') && $ip <= ip2long('172.31.255.255'))
        || ($ip >= ip2long('192.168.0.0') && $ip <= ip2long('192.168.255.255'));
}

function vbotIsExcludedChmodItem($item, array $excludedItems)
{
    foreach ($excludedItems as $excluded) {
        if ($excluded === '') {continue;}
        if (fnmatch($excluded, $item)) {return true;}
    }
    return false;
}

function vbotCollectChmodPermissionIssues($dir, array $excludedItems, array &$issues)
{
    $items = @scandir($dir);
    if ($items === false) {
        $issues[] = ['path' => $dir, 'mode' => 'không thể đọc',
            'kind' => $dir === realpath(dirname(__DIR__, 3)) ? 'root_access' : 'access'];
        return;
    }
    foreach ($items as $item) {
        if ($item === '.' || $item === '..' || vbotIsExcludedChmodItem($item, $excludedItems)) {continue;}
        $path = $dir . DIRECTORY_SEPARATOR . $item;
        clearstatcache(true, $path);
        if (is_link($path) || in_array(@filetype($path), ["fifo", "socket", "char", "block"], true)) {continue;}
        $filePermissions = @fileperms($path);
        $permissions = ($filePermissions === false) ? 'không xác định' : substr(sprintf('%o', $filePermissions), -3);
        if ($permissions !== '777') {
            $issues[] = ['path' => $path, 'mode' => $permissions];
        }
        if (is_dir($path) && !is_link($path)) {
            vbotCollectChmodPermissionIssues($path, $excludedItems, $issues);
        }
    }
}

if (isset($_GET['dual_mic_stats'])) {
    $apiPort = (int)($Config['api']['port'] ?? 5002);
    if ($apiPort < 1 || $apiPort > 65535) {
        $apiPort = 5002;
    }
    $apiUrl = 'http://127.0.0.1:' . $apiPort . '/?type=1&data=dual_mic_stats';
    $headers = ['Accept: application/json'];
    if (!empty($Config['api']['auth']['active']) && !empty($Config['api']['auth']['api_key'])) {
        $headers[] = 'VBot-API-Key: ' . (string)$Config['api']['auth']['api_key'];
    }
    $ch = curl_init($apiUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 1,
        CURLOPT_TIMEOUT => 2,
        CURLOPT_HTTPHEADER => $headers,
    ]);
    $resp = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);
    if ($resp === false || $httpCode < 200 || $httpCode >= 300) {
        vbotApiJsonResponse([
            'success' => false,
            'message' => 'Không kết nối được VBot API (hãy chắc chắn chương trình VBot đang chạy).' . ($curlErr ? ' ' . $curlErr : ''),
        ]);
    }
    $decoded = json_decode($resp, true);
    if (!is_array($decoded) || empty($decoded['success'])) {
        vbotApiJsonResponse([
            'success' => false,
            'message' => is_array($decoded) && !empty($decoded['message']) ? (string)$decoded['message'] : 'Phản hồi VBot API không hợp lệ.',
        ]);
    }
    vbotApiJsonResponse($decoded);
}

if (isset($_GET['runtime_diagnostics'])) {
    $apiPort = (int)($Config['api']['port'] ?? 5002);
    if ($apiPort < 1 || $apiPort > 65535) {
        $apiPort = 5002;
    }
    $apiUrl = 'http://127.0.0.1:' . $apiPort . '/runtime/diagnostics';
    $headers = ['Accept: application/json'];
    if (!empty($Config['api']['auth']['active']) && !empty($Config['api']['auth']['api_key'])) {
        $headers[] = 'VBot-API-Key: ' . (string)$Config['api']['auth']['api_key'];
    }
    $ch = curl_init($apiUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 2,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_HTTPHEADER => $headers,
    ]);
    $resp = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);
    if ($resp === false) {
        vbotApiJsonResponse([
            'success' => false,
            'message' => 'Không kết nối được VBot API (chương trình VBot có thể đang dừng).' . ($curlErr ? ' ' . $curlErr : ''),
        ], 502);
    }
    $decoded = json_decode($resp, true);
    if (!is_array($decoded)) {
        vbotApiJsonResponse([
            'success' => false,
            'message' => 'Dữ liệu chẩn đoán từ VBot không đúng định dạng JSON (HTTP ' . $httpCode . ').',
        ], $httpCode >= 400 ? $httpCode : 502);
    }
    vbotApiJsonResponse($decoded, $httpCode >= 200 && $httpCode < 600 ? $httpCode : 200);
}

if (isset($_POST['led_doa_test'])) {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        @session_start();
    }
    vbotApiVerifyCsrf(true);
    session_write_close();
    $apiPort = (int)($Config['api']['port'] ?? 5002);
    if ($apiPort < 1 || $apiPort > 65535) {
        $apiPort = 5002;
    }
    $rawBody = isset($_POST['payload']) ? (string)$_POST['payload'] : '';
    $decodedReq = json_decode($rawBody, true);
    if (!is_array($decodedReq)) {
        vbotApiJsonResponse(['success' => false, 'message' => 'Payload thử LED DOA không hợp lệ.'], 400);
    }
    $act = (string)($decodedReq['action'] ?? 'doa_test');
    if (!in_array($act, ['doa_test', 'off'], true)) {
        vbotApiJsonResponse(['success' => false, 'message' => 'Action LED DOA không hợp lệ.'], 400);
    }
    $forward = [
        'type' => 2,
        'data' => 'led',
        'action' => $act,
    ];
    if ($act === 'doa_test') {
        $forward['value'] = (string)($decodedReq['value'] ?? '0000FF');
        $forward['doa_config'] = is_array($decodedReq['doa_config'] ?? null) ? $decodedReq['doa_config'] : [];
    }
    $apiUrl = 'http://127.0.0.1:' . $apiPort . '/';
    $headers = ['Accept: application/json', 'Content-Type: application/json'];
    if (!empty($Config['api']['auth']['active']) && !empty($Config['api']['auth']['api_key'])) {
        $headers[] = 'VBot-API-Key: ' . (string)$Config['api']['auth']['api_key'];
    }
    $ch = curl_init($apiUrl);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($forward, JSON_UNESCAPED_UNICODE),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 2,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_HTTPHEADER => $headers,
    ]);
    $resp = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);
    if ($resp === false) {
        vbotApiJsonResponse([
            'success' => false,
            'message' => 'Không kết nối được VBot API (hãy chắc chắn VBot đang chạy).' . ($curlErr ? ' ' . $curlErr : ''),
        ], 502);
    }
    $decoded = json_decode($resp, true);
    if (!is_array($decoded)) {
        vbotApiJsonResponse([
            'success' => false,
            'message' => 'Phản hồi VBot API không hợp lệ (HTTP ' . $httpCode . ').',
        ], 502);
    }
    vbotApiJsonResponse($decoded, $httpCode >= 200 && $httpCode < 600 ? $httpCode : 200);
}

if (isset($_POST['mic_ab_record']) || isset($_GET['mic_ab_record'])) {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        vbotApiJsonResponse([
            'success' => false,
            'message' => 'Yêu cầu thu thử Micro phải dùng phương thức POST kèm CSRF token.',
        ], 405);
    }
    if (session_status() !== PHP_SESSION_ACTIVE) {
        @session_start();
    }
    vbotApiVerifyCsrf(true);
    session_write_close();
    $apiPort = (int)($Config['api']['port'] ?? 5002);
    if ($apiPort < 1 || $apiPort > 65535) {
        $apiPort = 5002;
    }
    $mode = isset($_POST['mode']) ? trim((string)$_POST['mode']) : (isset($_GET['mode']) ? trim((string)$_GET['mode']) : 'processed');
    if (!in_array($mode, ['processed', 'raw_lr'], true)) {
        $mode = 'processed';
    }
    $duration = isset($_POST['duration']) ? (float)$_POST['duration'] : (isset($_GET['duration']) ? (float)$_GET['duration'] : 5.0);
    $duration = max(2.0, min(8.0, $duration));
    $apiUrl = 'http://127.0.0.1:' . $apiPort . '/mic/ab-test/record?mode=' . rawurlencode($mode) . '&duration=' . rawurlencode((string)$duration);
    $headers = ['Accept: application/json'];
    if (!empty($Config['api']['auth']['active']) && !empty($Config['api']['auth']['api_key'])) {
        $headers[] = 'VBot-API-Key: ' . (string)$Config['api']['auth']['api_key'];
    }
    $ch = curl_init($apiUrl);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => '',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 2,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => $headers,
    ]);
    $resp = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);
    if ($resp === false) {
        vbotApiJsonResponse([
            'success' => false,
            'message' => 'Không kết nối được VBot API (hãy chắc chắn VBot đang chạy).' . ($curlErr ? ' ' . $curlErr : ''),
        ]);
    }
    $decoded = json_decode($resp, true);
    if (!is_array($decoded)) {
        vbotApiJsonResponse([
            'success' => false,
            'message' => 'Phản hồi VBot API không hợp lệ (HTTP ' . $httpCode . ').',
        ]);
    }
    vbotApiJsonResponse($decoded);
}

if (isset($_GET['mic_ab_audio'])) {
    $track = trim((string)$_GET['mic_ab_audio']);
    if (!in_array($track, ['processed', 'left', 'right'], true)) {
        http_response_code(400);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Invalid track';
        exit;
    }
    $apiPort = (int)($Config['api']['port'] ?? 5002);
    if ($apiPort < 1 || $apiPort > 65535) {
        $apiPort = 5002;
    }
    $apiUrl = 'http://127.0.0.1:' . $apiPort . '/mic/ab-test/audio?track=' . rawurlencode($track);
    $headers = ['Accept: audio/wav'];
    if (!empty($Config['api']['auth']['active']) && !empty($Config['api']['auth']['api_key'])) {
        $headers[] = 'VBot-API-Key: ' . (string)$Config['api']['auth']['api_key'];
    }
    $ch = curl_init($apiUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 2,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_HTTPHEADER => $headers,
    ]);
    $resp = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($resp === false || $httpCode !== 200) {
        http_response_code($httpCode > 0 ? $httpCode : 502);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Audio unavailable';
        exit;
    }
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    unset($GLOBALS['vbot_api_buffer_level']);
    header('Content-Type: audio/wav');
    header('Content-Length: ' . strlen($resp));
    header('Cache-Control: no-store');
    echo $resp;
    exit;
}

if (isset($_GET['check_chmod_permissions'])) {
    if (is_file(rtrim($VBot_Offline, '/').'/.vbot-managed-permissions')) {
        vbotApiJsonResponse(['success' => true, 'count' => 0, 'issues' => []]);
    }
    $cacheFile = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'vbot_chmod_scan_cache.json';
    $forceScan = isset($_GET['force']) && (string)$_GET['force'] !== '0';
    $cacheTtl = 180;
    if (!$forceScan && is_file($cacheFile)) {
        $age = time() - (int)@filemtime($cacheFile);
        if ($age >= 0 && $age < $cacheTtl) {
            $cachedRaw = @file_get_contents($cacheFile);
            $cachedData = is_string($cachedRaw) ? json_decode($cachedRaw, true) : null;
            if (($cachedData['scan_version'] ?? 0) === 3 && is_array($cachedData['issues'] ?? null)) {
                vbotApiJsonResponse([
                    'success' => true,
                    'cached'  => true,
                    'count'   => count($cachedData['issues']),
                    'issues'  => $cachedData['issues'],
                ]);
            }
        }
    }
    $effectiveExcluded = array_values(array_unique(array_merge(
        is_array($excluded_items_chmod ?? null) ? $excluded_items_chmod : [],
        ['tests', '.pytest_cache', '.ruff_cache', '__pycache__', '.git']
    )));
    $issues = [];
    $realHtmlPath = realpath($directory_path);
    $realBasePath = realpath($VBot_Offline);
    if (
        $realHtmlPath !== false &&
        $realBasePath !== false &&
        strpos($realHtmlPath, rtrim($realBasePath, '/\\') . DIRECTORY_SEPARATOR) === 0
    ) {
        vbotCollectChmodPermissionIssues($realBasePath, $effectiveExcluded, $issues);
    } else {
        if ($realHtmlPath !== false) {
			vbotCollectChmodPermissionIssues($realHtmlPath, $effectiveExcluded, $issues);
        }
        if ($realBasePath !== false) {vbotCollectChmodPermissionIssues($realBasePath, $effectiveExcluded, $issues);
        }
    }
    $payloadJson = json_encode(['scan_version' => 3, 'ts' => time(), 'issues' => $issues], JSON_UNESCAPED_UNICODE);
    if (is_string($payloadJson)) {
        @file_put_contents($cacheFile, $payloadJson, LOCK_EX);
        @chmod($cacheFile, 0666);
    }
    vbotApiJsonResponse(['success' => true, 'cached' => false, 'count' => count($issues), 'issues' => $issues]);
}

function vbotHassConfiguredUrl($requestedUrl, array $config)
{
    $requestedUrl = rtrim(trim((string)$requestedUrl), '/');
    foreach (['internal_url', 'external_url'] as $key) {
        $configuredUrl = rtrim(trim((string)($config[$key] ?? '')), '/');
        if ($configuredUrl !== '' && hash_equals($configuredUrl, $requestedUrl)) {
            return $configuredUrl;
        }
    }
    return false;
}

//Tets Code Yaml Hass
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['yaml_test_control_homeassistant'])) {
    vbotApiVerifyCsrf(!empty($Config['contact_info']['user_login']['active']));
    $yamlError = null;
    $parsedYaml = vbotHassParseActionYaml($_POST['yaml_test_control_homeassistant'], $yamlError);
    $actionData = is_array($parsedYaml) ? vbotHassValidateAction($parsedYaml, $yamlError) : null;
    if ($actionData === null) vbotApiJsonResponse(['success' => false, 'message' => $yamlError], 400);
    $action = $actionData['action'];
    $target = $actionData['target'];
    list($domain, $service) = explode('.', $action);
    $data = (array)$actionData['data'];
    $payload = array_merge($data, (array)$target);
    $headers = [
        "Authorization: Bearer " . $Config['home_assistant']['long_token'],
        "Content-Type: application/json"
    ];
    function sendRequest($url, $headers, $payload)
    {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_TIMEOUT, 20);
        $response = curl_exec($ch);
        if ($response === false) {
            $error = curl_error($ch);
            curl_close($ch);
            return ['success' => false, 'message' => $error];
        }
        $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        switch ($statusCode) {
            case 200:
                return ['success' => true, 'message' => 'Thao tác thành công'];
            case 400:
                return ['success' => false, 'message' => 'Lỗi: 400 - Yêu cầu không hợp lệ'];
            case 401:
                return ['success' => false, 'message' => 'Lỗi: 401 - Không được phép'];
            case 404:
                return ['success' => false, 'message' => 'Lỗi: 404 - Không tìm thấy'];
            case 405:
                return ['success' => false, 'message' => 'Lỗi: 405 - Phương pháp không được phép'];
            default:
                return ['success' => false, 'message' => 'Lỗi: ' . $statusCode];
        }
    }
    $internalHassUrl = rtrim((string)$Config['home_assistant']['internal_url'], '/');
    $externalHassUrl = rtrim((string)$Config['home_assistant']['external_url'], '/');
    $response = sendRequest($internalHassUrl . '/api/services/' . $domain . '/' . $service, $headers, $payload);
    if (!$response['success']) {
        $response = sendRequest($externalHassUrl . '/api/services/' . $domain . '/' . $service, $headers, $payload);
    }
    vbotApiJsonResponse($response, $response['success'] ? 200 : 502);
}

function vbotLocalParallelPing(array $ipList, $retryCount = 2, $timeoutSec = 1)
{
    if (!function_exists('proc_open')) {
        return null;
    }
    $pingBin = is_executable('/usr/bin/ping') ? '/usr/bin/ping' : (is_executable('/bin/ping') ? '/bin/ping' : '');
    if ($pingBin === '') {
        return null;
    }
    $results = [];
    $pending = [];
    foreach ($ipList as $rawIp) {
        $ip = trim((string)$rawIp);
        if ($ip === '') {
            continue;
        }
        $validIp = filter_var($ip, FILTER_VALIDATE_IP) !== false;
        $validHost = !$validIp && strlen($ip) <= 253 && preg_match('/^[A-Za-z0-9](?:[A-Za-z0-9.-]*[A-Za-z0-9])?$/D', $ip);
        if (!$validIp && !$validHost) {
            $results[$ip] = ['success' => false, 'message' => 'offline'];
            continue;
        }
        $pending[$ip] = 0;
    }
    if (empty($pending)) {
        return ['success' => true, 'data' => $results];
    }
    $maxWorkers = 20;
    $nullDev = ['/dev/null', 'w'];
    $descriptors = [0 => ['file', '/dev/null', 'r'], 1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']];
    for ($attempt = 1; $attempt <= max(1, (int)$retryCount) && !empty($pending); $attempt++) {
        $queue = array_keys($pending);
        $nextPending = [];
        $running = [];
        $idx = 0;
        $total = count($queue);
        while ($idx < $total || !empty($running)) {
            while ($idx < $total && count($running) < $maxWorkers) {
                $ip = $queue[$idx++];
                $cmd = [$pingBin, '-c', '1', '-W', (string)max(1, (int)$timeoutSec), $ip];
                $proc = @proc_open($cmd, $descriptors, $pipes);
                if (!is_resource($proc)) {
                    return null;
                }
                $running[$ip] = $proc;
            }
            $progressed = false;
            foreach ($running as $ip => $proc) {
                $status = proc_get_status($proc);
                if (!$status['running']) {
                    $exitCode = isset($status['exitcode']) ? (int)$status['exitcode'] : -1;
                    $closeCode = proc_close($proc);
                    if ($exitCode < 0) {
                        $exitCode = (int)$closeCode;
                    }
                    unset($running[$ip]);
                    $progressed = true;
                    if ($exitCode === 0) {
                        $results[$ip] = ['success' => true, 'message' => 'online'];
                    } else {
                        $nextPending[$ip] = $attempt;
                    }
                }
            }
            if (!$progressed && !empty($running)) {
                usleep(15000);
            }
        }
        $pending = $nextPending;
    }
    foreach ($pending as $ip => $_) {
        $results[$ip] = ['success' => false, 'message' => 'offline'];
    }
    return ['success' => true, 'data' => $results];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ping_status'])) {
    if (!isset($_POST['ip']) || empty($_POST['ip'])) {
        vbotApiJsonResponse([
            "success" => false,
            "message" => "Không có IP nào được cung cấp",
            "data" => []
        ], 400);
    }
    $ip_input = $_POST['ip'];
    $ipList = [];
    if (is_array($ip_input)) {
        foreach ($ip_input as $entry) {
            foreach (explode(',', (string)$entry) as $part) {
                $part = trim($part);
                if ($part !== '') {
                    $ipList[] = $part;
                }
            }
        }
        $ip_input = implode(",", $ipList);
    } else {
        foreach (explode(',', (string)$ip_input) as $part) {
            $part = trim($part);
            if ($part !== '') {
                $ipList[] = $part;
            }
        }
    }
    $localPing = vbotLocalParallelPing($ipList, 2, 1);
    if (is_array($localPing)) {
        vbotApiJsonResponse($localPing);
    }
    $ip_input = escapeshellarg($ip_input);
    $pingScript = escapeshellarg($Config['web_interface']['path'].'/includes/php_ajax/Ping.py');
    $CMD = 'python3 '.$pingScript.' '.$ip_input;
    $result = [
        'success' => false,
        'message' => '',
        'data' => []
    ];
    $connection = ssh2_connect($ssh_host, $ssh_port);
    if (!$connection) {
        $result['message'] = "Kết nối SSH không thành công";
        vbotApiJsonResponse($result, 502);
    }
    if (!@ssh2_auth_password($connection, $ssh_user, $ssh_password)) {
        $result['message'] = "Xác thực SSH không thành công";
        vbotApiJsonResponse($result, 502);
    }
    $stream = ssh2_exec($connection, $CMD);
    if (!$stream) {
        $result['message'] = "Không thể thực thi lệnh.";
        vbotApiJsonResponse($result, 502);
    }
    stream_set_blocking($stream, true);
    $output = stream_get_contents($stream);
    fclose($stream);
    if (!$output) {
        $result['message'] = "Phản hồi trống từ Python";
        vbotApiJsonResponse($result, 502);
    }
    $decoded = json_decode($output, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        $result['message'] = "JSON không hợp lệ từ Python";
        $result['raw'] = $output;
        error_log('Ping script returned invalid JSON: '.substr(trim($output), 0, 2000));
        vbotApiJsonResponse($result, 502);
    }
    vbotApiJsonResponse($decoded);
}

#Kiểm tra trạng thái các thiết bị chạy Vbot Server trong mạng lan
if (isset($_GET['check_status_vbot_server_in_lan'])) {
    $ip = isset($_GET['ip']) ? $_GET['ip'] : '';
    $port = isset($_GET['port']) ? $_GET['port'] : '';
    $deviceType = isset($_GET['device_type']) ? strtolower(trim((string)$_GET['device_type'])) : 'vbot_server';
    if (empty($ip) || empty($port)) {
        vbotApiJsonResponse(['success' => false, 'message' => 'Thiếu IP hoặc cổng PORT'], 400);
    }
    if (!vbotCheckIsPrivateLanIpv4($ip) || !ctype_digit((string)$port) || (int)$port < 1 || (int)$port > 65535) {
        vbotApiJsonResponse(['success' => false, 'message' => 'IP hoặc cổng PORT không hợp lệ'], 400);
    }
    if (!in_array($deviceType, ['vbot_server', 'esp32_client', 'android_client'], true)) {
        vbotApiJsonResponse(['success' => false, 'message' => 'Loại thiết bị không hợp lệ'], 400);
    }
    $statusPath = in_array($deviceType, ['esp32_client', 'android_client'], true) ? '/VBot_Client_Info' : '';
    $url = "http://" . $ip . ":" . $port . $statusPath;
    $curl = curl_init();
    curl_setopt_array($curl, array(
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'GET',
    ));
    $response = curl_exec($curl);
    $curlError = curl_errno($curl);
    if ($curlError) {
        // LAN probes: unreachable, timeout, empty reply and dropped connections are normal offline states.
        if (!in_array($curlError, [CURLE_COULDNT_CONNECT, CURLE_OPERATION_TIMEOUTED, CURLE_GOT_NOTHING, CURLE_SEND_ERROR, CURLE_RECV_ERROR], true)) {
            error_log('VBot device status cURL failed for '.$ip.':'.$port.' ('.$deviceType.'): '.curl_error($curl));
        }
        curl_close($curl);
        vbotApiJsonResponse(['success' => false, 'message' => 'Không thể kết nối tới thiết bị'], 502);
    }
    curl_close($curl);
    $success = false;
    $message = "";
    if ($response) {
        $json_response = json_decode($response, true);
        if (isset($json_response['success']) && $json_response['success'] === true) {
            $success = true;
            $message = "Thiết bị đang trực tuyến";
        } else {
            vbotApiJsonResponse(['success' => false, 'message' => 'Thiết bị ngoại tuyến, hoặc chương trình VBot chưa được khởi chạy'], 502);
        }
    } else {
        vbotApiJsonResponse(['success' => false, 'message' => 'Không nhận được phản hồi'], 502);
    }
    vbotApiJsonResponse(['success' => $success, 'message' => $message, 'ip_address' => $ip, 'port_api' => $port]);
}

//Thêm thiết bị chạy Vbot Server thủ công bằng IP
if (isset($_POST['add_ip_vbot_server'])) {
    vbotApiVerifyCsrf(!empty($Config['contact_info']['user_login']['active']));
    $ip = isset($_POST['ip']) ? trim((string)($_POST['ip'] ?? '')) : '';
    if (empty($ip)) {
        vbotApiJsonResponse(['success' => false, 'error' => 'Thiếu địa chỉ IP'], 400);
    }
    if (!vbotCheckIsPrivateLanIpv4($ip)) {
        vbotApiJsonResponse(['success' => false, 'error' => 'Chỉ cho phép địa chỉ IPv4 thuộc mạng LAN riêng'], 400);
    }
    $url = "http://$ip/VBot_API.php";
    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'GET'
    ]);
    $response = curl_exec($curl);
    curl_close($curl);
    if (!$response) {
        vbotApiJsonResponse(['success' => false, 'error' => 'Không thể kết nối đến IP'], 502);
    }
    $json = json_decode($response, true);
    if (!isset($json['success']) || $json['success'] !== true) {
        vbotApiJsonResponse(['success' => false, 'error' => 'API thiết bị trả về dữ liệu không hợp lệ'], 502);
    }
    $device = [
        'ip_address' => $json['ip_address'] ?? $ip,
        'port_api' => $json['port_api'] ?? 5002,
        'host_name' => $json['host_name'] ?? '',
        'user_name' => $json['user_name'] ?? ''
    ];
    $json_path = $directory_path . '/includes/other_data/VBot_Server_Data/VBot_Devices_Network.json';
    $dir_path = dirname($json_path);
    if (!is_dir($dir_path)) {
        mkdir($dir_path, 0777, true);
        @chmod($dir_path, 0777);
    }
    if (!file_exists($json_path)) {
        file_put_contents($json_path, "[]", LOCK_EX);
        @chmod($json_path, 0777);
    }
    $devices = [];
    if (file_exists($json_path)) {
        $content = file_get_contents($json_path);
        $devices = json_decode($content, true);
        if (!is_array($devices)) {
            $devices = [];
        }
    }
    $updated = false;
    foreach ($devices as &$d) {
        if ($d['ip_address'] === $device['ip_address']) {
            $d = $device;
            $updated = true;
            break;
        }
    }
    unset($d);
    if (!$updated) {
        $devices[] = $device;
    }
    file_put_contents($json_path, json_encode($devices, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
    @chmod($json_path, 0777);
    vbotApiJsonResponse(['success' => true, 'device' => $device]);
}

//Xóa thiết bị chạy Vbot Server thủ công bằng IP
if (isset($_POST['delete_ip_vbot_server'])) {
    vbotApiVerifyCsrf(!empty($Config['contact_info']['user_login']['active']));
    $ip = isset($_POST['ip']) ? trim((string)($_POST['ip'] ?? '')) : '';
    if (empty($ip)) {
        vbotApiJsonResponse(['success' => false, 'error' => 'Thiếu địa chỉ IP'], 400);
    }
    if (!vbotCheckIsPrivateLanIpv4($ip)) {
        vbotApiJsonResponse(['success' => false, 'error' => 'Địa chỉ IPv4 không hợp lệ'], 400);
    }
    $json_path = $directory_path . '/includes/other_data/VBot_Server_Data/VBot_Devices_Network.json';
    $dir_path = dirname($json_path);
    if (!is_dir($dir_path)) {
        mkdir($dir_path, 0777, true);
        @chmod($dir_path, 0777);
    }
    if (!file_exists($json_path)) {
        file_put_contents($json_path, "[]", LOCK_EX);
        @chmod($json_path, 0777);
    }
    $devices = [];
    if (file_exists($json_path)) {
        $content = file_get_contents($json_path);
        $devices = json_decode($content, true);
        if (!is_array($devices)) {
            $devices = [];
        }
    }
    $original_count = count($devices);
    $devices = array_filter($devices, function ($device) use ($ip) {
        return $device['ip_address'] !== $ip;
    });
    $devices = array_values($devices);
    if (count($devices) < $original_count) {
        file_put_contents($json_path, json_encode($devices, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
        @chmod($json_path, 0777);
        vbotApiJsonResponse(['success' => true, 'message' => 'Xóa thiết bị thành công', 'ip_address' => $ip]);
    } else {
        vbotApiJsonResponse(['success' => false, 'error' => 'Không tìm thấy dữ liệu IP tương ứng để xóa'], 404);
    }
}

#kiểm tra kết nối tới SSH Server
if (isset($_GET['check_ssh'])) {
    vbotApiVerifyCsrf(!empty($Config['contact_info']['user_login']['active']));
    $ssh_host = $_GET['host'];
    $ssh_port = $_GET['port'];
    $ssh_user = $_GET['user'];
    $ssh_pass = $_GET['pass'];
    $response = [
        'success' => false,
        'message' => '',
    ];
    if (empty($ssh_host) || empty($ssh_user) || empty($ssh_pass) || empty($ssh_port)) {
        $response['message'] = 'Vui lòng cung cấp đầy đủ ssh_host, ssh_port, ssh_user và ssh_pass.';
        vbotApiJsonResponse($response, 400);
    }
    if (!function_exists('ssh2_connect')) {
        $response['message'] = 'Tiện ích mở rộng PHP SSH2 chưa được cài đặt: sudo apt-get install php-ssh2';
        vbotApiJsonResponse($response, 500);
    }
    $connection = @ssh2_connect($ssh_host, $ssh_port);
    if (!$connection) {
        $response['message'] = 'Không thể kết nối tới máy chủ SSH, Kiểm tra lại địa chỉ máy chủ hoặc port, hoặc SSH chưa được kích hoạt trên máy chủ';
        vbotApiJsonResponse($response, 502);
    }
    if (!ssh2_auth_password($connection, $ssh_user, $ssh_pass)) {
        $response['message'] = 'Xác thực SSH thất bại, Kiểm tra lại Tên Đăng Nhập hoặc Mật Khẩu';
        vbotApiJsonResponse($response, 401);
    }
    $response['success'] = true;
    $response['message'] = 'Kết nối SSH thành công!';
    ssh2_disconnect($connection);
    gc_collect_cycles();
    vbotApiJsonResponse($response);
}

#Lệnh Command SSH (chỉ cho phép thao tác quản lý gói pip từ Lib_pip.php)
if (isset($_POST['VBot_CMD'])) {
    vbotApiVerifyCsrf(true);
    $Command = isset($_POST['Command']) ? $_POST['Command'] : '';
    if (empty($Command) || !is_string($Command)) {
        vbotApiJsonResponse([
            'success' => false,
            'message' => 'Không có dữ liệu câu lệnh đầu vào',
            'data' => null
        ], 400);
    }
    $Command_decode = base64_decode($Command, true);
    if (!is_string($Command_decode) || trim($Command_decode) === '') {
        vbotApiJsonResponse(['success' => false, 'message' => 'Câu lệnh không hợp lệ', 'data' => null], 400);
    }
    $trimmedCmd = trim($Command_decode);
    if (
        !preg_match('/^(?:pip3?|python3(?:\.\d+)? +\-m +pip) +install +(?:--user +)?(?:--break-system-packages +)?[A-Za-z0-9][A-Za-z0-9_.-]*==[A-Za-z0-9][A-Za-z0-9_.!+-]*$/D', $trimmedCmd)
    ) {
        vbotApiJsonResponse([
            'success' => false,
            'message' => 'Chỉ cho phép thực thi lệnh quản lý thư viện pip hợp lệ trên endpoint này.',
            'data' => null
        ], 403);
    }
    $python = dirname(rtrim($VBot_Offline, '/')).'/VBot_venv/bin/python';
    $venvArg = escapeshellarg($python);
    $pipArgs = preg_replace('/^(?:sudo\s+)?(?:pip3?|python3(?:\.\d+)?\s+-m\s+pip)\s+/i', '', $trimmedCmd, 1);
    $pipArgs = preg_replace('/(?:^|\s)--(?:user|break-system-packages)(?=\s|$)/', '', $pipArgs);
    $pipCommand = 'if [ -x '.$venvArg.' ]; then exec '.$venvArg.' -m pip '.$pipArgs
        .'; fi; '.$trimmedCmd;
    $connection = ssh2_connect($ssh_host, $ssh_port);
    $result = [
        'success' => false,
        'message' => '',
        'data' => null,
    ];
    if ($connection) {
        if (@ssh2_auth_password($connection, $ssh_user, $ssh_password)) {
            $stream = ssh2_exec($connection, $pipCommand);
            if ($stream) {
                stream_set_blocking($stream, true);
                $output = stream_get_contents($stream);
                $result['success'] = true;
                $result['message'] = 'Lệnh: "' . $Command_decode . '" đã được thực thi.';
                $result['data'] = $output;
            } else {
                $result['message'] = 'Không thể thực thi lệnh trên SSH.';
            }
        } else {
            $result['message'] = 'Xác thực SSH không thành công.';
        }
    } else {
        $result['message'] = 'Không thể kết nối tới máy chủ SSH.';
    }
    vbotApiJsonResponse($result, $result['success'] ? 200 : 502);
}

//Kiểm tra phiên bản AirPlay
if (isset($_GET['check_version_airplay'])) {
    $result = [
        'success' => false,
        'current_version' => '',
        'latest_version'  => '',
        'description'     => '',
        'update'          => false,
        'message'         => 'Không có bản cập nhật mới nào'
    ];
    require_once dirname(__DIR__).'/MediaServiceVersion.php';
    try {
        $current = vbotMediaServiceVersion('airplay');
    } catch (RuntimeException $error) {
        $current = '';
    }
    if ($current === '') {
        $connection = ssh2_connect($ssh_host, $ssh_port);
        if (!$connection) {
            $result['message'] = 'Không thể kết nối SSH.';
            vbotApiJsonResponse($result, 502);
        }
        if (!@ssh2_auth_password($connection, $ssh_user, $ssh_password)) {
            $result['message'] = 'Xác thực SSH thất bại.';
            vbotApiJsonResponse($result, 401);
        }
        $stream = ssh2_exec($connection, "shairport-sync -V");
        stream_set_blocking($stream, true);
        $current = trim(stream_get_contents($stream));
    }
    // shairport-sync -V includes the git revision and build features, e.g.
    // "5.6.1-1-g...-AirPlay2...".  The WebUI should expose only the
    // semantic release version and ignore the packaging/revision suffix.
    if (preg_match('/\b(\d+\.\d+\.\d+)\b/', $current, $match)) {
        $current_version = $match[1];
    } else {
        $current_version = $current;
    }
    $result['current_version'] = $current_version;
    $url = "https://api.github.com/repos/marion001/shairport-sync/contents/Version.json";
    $context = stream_context_create([
        "http" => [
            "timeout" => 8,
            "header" =>
                "User-Agent: VBot\r\n" .
                "Accept: application/vnd.github+json\r\n"
        ]
    ]);
    $response = @file_get_contents($url, false, $context);
    if ($response === false) {
        $result['message'] = 'Không lấy được dữ liệu từ GitHub.';
        vbotApiJsonResponse($result, 502);
    }
    $github = json_decode($response, true);
    if (!isset($github['content'])) {
        $result['message'] = 'Version.json không hợp lệ.';
        vbotApiJsonResponse($result, 502);
    }
    $json = base64_decode(str_replace("\n", "", $github['content']));
    $version = json_decode($json, true);
    if (!$version) {
        $result['message'] = 'Không đọc được Version.json.';
        vbotApiJsonResponse($result, 502);
    }
    // Version.json may use a build label such as
    // VBot_22_10_2026-5.6.1. Compare/display the semantic release only.
    $release_label = (string)($version['build_date'] ?? '');
    $latest_version = $release_label;
    if (preg_match('/\b(\d+\.\d+\.\d+)\b/', $release_label, $release_match)) {
        $latest_version = $release_match[1];
    }
    $result['latest_version'] = $latest_version;
    $result['description'] = $version['description'];
    $result['update'] = ($current_version !== $latest_version);
    $result['success'] = true;
    vbotApiJsonResponse($result);
}

#Chạy Chương trình VBot
if (isset($_POST['start_vbot_service'])) {
    vbotApiVerifyCsrf(!empty($Config['contact_info']['user_login']['active']));
    $CMD = "systemctl --user start VBot_Offline.service";
    $connection = ssh2_connect($ssh_host, $ssh_port);
    $result = [
        'success' => false,
        'message' => ''
    ];
    if ($connection) {
        if (@ssh2_auth_password($connection, $ssh_user, $ssh_password)) {
            $stream = ssh2_exec($connection, $CMD);
            stream_set_blocking($stream, true);
            $output = stream_get_contents(ssh2_fetch_stream($stream, SSH2_STREAM_STDIO));
            $result['success'] = true;
            $result['message'] = 'Dịch vụ VBot đã được khởi chạy thành công.';
        } else {
            $result['message'] = 'Xác thực SSH không thành công.';
        }
    } else {
        $result['message'] = 'Không thể kết nối tới máy chủ SSH.';
    }
    vbotApiJsonResponse($result, $result['success'] ? 200 : 502);
}

#Dừng Chương trình VBot
if (isset($_POST['stop_vbot_service'])) {
    vbotApiVerifyCsrf(!empty($Config['contact_info']['user_login']['active']));
    $CMD = "systemctl --user stop VBot_Offline.service";
    $connection = ssh2_connect($ssh_host, $ssh_port);
    $result = [
        'success' => false,
        'message' => ''
    ];
    if ($connection) {
        if (@ssh2_auth_password($connection, $ssh_user, $ssh_password)) {
            $stream = ssh2_exec($connection, $CMD);
            stream_set_blocking($stream, true);
            $output = stream_get_contents(ssh2_fetch_stream($stream, SSH2_STREAM_STDIO));
            $result['success'] = true;
            $result['message'] = 'Dịch vụ VBot đã được dừng thành công.';
        } else {
            $result['message'] = 'Xác thực SSH không thành công.';
        }
    } else {
        $result['message'] = 'Không thể kết nối tới máy chủ SSH.';
    }
    vbotApiJsonResponse($result, $result['success'] ? 200 : 502);
}

#Khởi động lại Chương trình VBot
if (isset($_POST['restart_vbot_service'])) {
    vbotApiVerifyCsrf(!empty($Config['contact_info']['user_login']['active']));
    $CMD = "systemctl --user restart VBot_Offline.service";
    $connection = ssh2_connect($ssh_host, $ssh_port);
    $result = [
        'success' => false,
        'message' => ''
    ];
    if ($connection) {
        if (@ssh2_auth_password($connection, $ssh_user, $ssh_password)) {
            $stream = ssh2_exec($connection, $CMD);
            stream_set_blocking($stream, true);
            $output = stream_get_contents(ssh2_fetch_stream($stream, SSH2_STREAM_STDIO));
            $result['success'] = true;
            $result['message'] = 'Dịch vụ VBot đã được khởi động lại thành công.';
        } else {
            $result['message'] = 'Xác thực SSH không thành công.';
        }
    } else {
        $result['message'] = 'Không thể kết nối tới máy chủ SSH.';
    }
    vbotApiJsonResponse($result, $result['success'] ? 200 : 502);
}

#Khởi động lại toàn bộ hệ thống
if (isset($_POST['reboot_os'])) {
    vbotApiVerifyCsrf(!empty($Config['contact_info']['user_login']['active']));
    $CMD = "sudo reboot";
    $connection = ssh2_connect($ssh_host, $ssh_port);
    $result = [
        'success' => false,
        'message' => ''
    ];
    if ($connection) {
        if (ssh2_auth_password($connection, $ssh_user, $ssh_password)) {
            #$stream = ssh2_exec($connection, $CMD);
            #stream_set_blocking($stream, true);
            #$output = stream_get_contents(ssh2_fetch_stream($stream, SSH2_STREAM_STDIO));
			ssh2_exec($connection, $CMD);
            $result['success'] = true;
            $result['message'] = 'Đang khởi động lại toàn bộ hệ thống';
        } else {
            $result['message'] = 'Xác thực SSH không thành công.';
        }
    } else {
        $result['message'] = 'Không thể kết nối tới máy chủ SSH.';
    }
    vbotApiJsonResponse($result, $result['success'] ? 200 : 502);
}

#Kiểm tra kết nối HASS bằng URL/token đã lưu; không đưa token vào query string.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['check_hass'])) {
    $url = vbotHassConfiguredUrl($_POST['url_hass'] ?? '', $Config['home_assistant']);
    $token = (string)($Config['home_assistant']['long_token'] ?? '');
    if ($url !== false && $token !== '') {
        $ch = curl_init($url . '/api/config');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $token, 'Content-Type: application/json']);
        $response = curl_exec($ch);
        if (curl_errno($ch)) {
            $curlError = curl_error($ch);
            error_log('Home Assistant connection check failed: '.$curlError);
            curl_close($ch);
            vbotApiJsonResponse(['success' => false, 'message' => 'Không thể kết nối tới Home Assistant'], 502);
        } else {
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($httpCode >= 200 && $httpCode < 300) {
                vbotApiJsonResponse(['success' => true, 'message' => 'Kết nối thành công', 'response' => json_decode($response)]);
            } else if ($httpCode === 401) {
                vbotApiJsonResponse(['success' => false, 'message' => 'Kết nối thất bại, Mã token không đúng', 'response' => json_decode($response)], 401);
            } else {
                error_log('Home Assistant check returned HTTP '.$httpCode);
                vbotApiJsonResponse(['success' => false, 'message' => 'Home Assistant trả về lỗi HTTP '.$httpCode], 502);
            }
        }
    } else {
        vbotApiJsonResponse(['success' => false, 'message' => 'URL/token không hợp lệ hoặc chưa được lưu trong Config'], 400);
    }
}

#Lấy dữ liệu HASS bằng POST + CSRF và chỉ kết nối URL đã lưu trong Config.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['get_hass_all'])) {
    vbotApiVerifyCsrf(!empty($Config['contact_info']['user_login']['active']));
    $url = vbotHassConfiguredUrl($_POST['url_hass'] ?? '', $Config['home_assistant']);
    $token = (string)($Config['home_assistant']['long_token'] ?? '');
    if ($url !== false && $token !== '') {
        $ch = curl_init($url . '/api/states');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $token, 'Content-Type: application/json']);
        $response = curl_exec($ch);
        if (curl_errno($ch)) {
            $curlError = curl_error($ch);
            error_log('Home Assistant state download failed: '.$curlError);
            curl_close($ch);
            vbotApiJsonResponse(['success' => false, 'message' => 'Không thể lấy dữ liệu Home Assistant'], 502);
        } else {
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            if ($httpCode >= 200 && $httpCode < 300) {
                $filePath_HASS = $VBot_Offline . 'resource/hass/Home_Assistant.json';
                $existingData = file_exists($filePath_HASS)
                    ? json_decode((string)file_get_contents($filePath_HASS), true)
                    : ['get_hass_all' => []];
                if (!is_array($existingData)) {
                    $existingData = [];
                }
                $existingData['get_hass_all'] = json_decode($response);
                $jsonData = json_encode($existingData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                if ($jsonData === false || !vbotAtomicWriteFile($filePath_HASS, $jsonData, 'danh sách thiết bị Home Assistant')) {
                    curl_close($ch);
                    vbotApiJsonResponse(['success' => false, 'message' => 'Không thể lưu dữ liệu Home Assistant'], 500);
                }
                if (!is_file($VBot_Offline.'.vbot-managed-permissions')) @chmod($filePath_HASS, 0777);
                curl_close($ch);
                vbotApiJsonResponse(['success' => true, 'message' => 'Kết nối thành công', 'response' => json_decode($response)]);
            } else if ($httpCode === 401) {
                curl_close($ch);
                vbotApiJsonResponse(['success' => false, 'message' => 'Kết nối thất bại, Mã token không đúng', 'response' => json_decode($response)], 401);
            } else {
                curl_close($ch);
                error_log('Home Assistant states returned HTTP '.$httpCode);
                vbotApiJsonResponse(['success' => false, 'message' => 'Home Assistant trả về lỗi HTTP '.$httpCode], 502);
            }
        }
    } else {
        vbotApiJsonResponse(['success' => false, 'message' => 'URL/token không hợp lệ hoặc chưa được lưu trong Config'], 400);
    }
}

#Xóa dữ liệu Hass đã lấy
if (isset($_POST['del_get_hass_all'])) {
    vbotApiVerifyCsrf(!empty($Config['contact_info']['user_login']['active']));
    $response = [
        'success' => false,
        'message' => 'Đã có lỗi xảy ra.'
    ];
    $filePath_HASS = $VBot_Offline . 'resource/hass/Home_Assistant.json';
    $existingData = file_exists($filePath_HASS)
        ? json_decode((string)file_get_contents($filePath_HASS), true)
        : ['get_hass_all' => []];
    if ($existingData === null) {
        $existingData = [];
    }
    $existingData['get_hass_all'] = [];
    $jsonData = json_encode($existingData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($jsonData !== false) {
        if (vbotAtomicWriteFile($filePath_HASS, $jsonData, 'xóa danh sách thiết bị Home Assistant')) {
            if (!is_file($VBot_Offline.'.vbot-managed-permissions')) @chmod($filePath_HASS, 0777);
            $response['success'] = true;
            $response['message'] = 'Dữ Liệu Đồng Bộ trước đó đã được xóa thành công.';
        } else {
            $response['message'] = 'Lỗi: Không thể lưu dữ liệu rỗng vào file.';
        }
    } else {
        $response['message'] = 'Lỗi: Không thể chuyển đổi dữ liệu thành JSON.';
    }
    vbotApiJsonResponse($response, $response['success'] ? 200 : 500);
}

#Kiểm tra key Picovoice
if (isset($_GET['check_key_picovoice'])) {
    $key =  str_replace(' ', '+', @$_GET['key']);
    $lang_code = @$_GET['lang'];
    $response = [
        'success' => false,
        'message' => '',
    ];
    if (empty($_GET['lang']) || empty($_GET['key'])) {
        $response['message'] = 'Vui lòng cung cấp đầy đủ key, lang';
        vbotApiJsonResponse($response, 400);
    }
	if (!in_array($lang_code, ['vi', 'eng', 'customize'], true)) {
		$response['message'] = 'Chỉ hỗ trợ kiểm tra key với ngôn ngữ vi, eng hoặc customize';
		vbotApiJsonResponse($response, 400);
	}
    $lang_path = $VBot_Offline . 'resource/hotword/' . $lang_code;
    if ($lang_code === 'customize') {
        //Script Python sẽ đọc keyword_paths và model_file_path từ Dev_Picovoice.py.
        $modelFilePath = '';
    } else {
        $modelFilePath = $VBot_Offline . 'resource/picovoice/library/' .
            $Config['smart_config']['smart_wakeup']['hotword']['library'][$lang_code]['modelFilePath'];
    }
    $CMD = 'python3 ' .
        escapeshellarg($directory_path . '/includes/php_ajax/Check_Key_Picovoice.py') . ' ' .
        escapeshellarg($key) . ' ' .
        escapeshellarg($lang_path) . ' ' .
        escapeshellarg($modelFilePath);
    $connection = ssh2_connect($ssh_host, $ssh_port);
    if (!$connection) {
        $response['message'] = 'Không thể kết nối tới máy chủ SSH';
        vbotApiJsonResponse($response, 502);
    }
    if (!ssh2_auth_password($connection, $ssh_user, $ssh_password)) {
        $response['message'] = 'Xác thực SSH không thành công.';
        vbotApiJsonResponse($response, 401);
    }
    $stream = ssh2_exec($connection, $CMD);
    if (!$stream) {
        $response['message'] = 'Không thể thực thi lệnh trên máy chủ SSH.';
        vbotApiJsonResponse($response, 502);
    }
    stream_set_blocking($stream, true);
    $stream_out = ssh2_fetch_stream($stream, SSH2_STREAM_STDIO);
    $output = stream_get_contents($stream_out);
    $picovoiceResult = json_decode(trim($output), true);
    if (!is_array($picovoiceResult)) {
        error_log('Picovoice key checker returned invalid JSON: '.substr(trim($output), 0, 2000));
        vbotApiJsonResponse(['success' => false, 'message' => 'Trình kiểm tra Picovoice trả về dữ liệu không hợp lệ'], 502);
    }
    vbotApiJsonResponse($picovoiceResult);
}

#Kiểm tra Kết Nối MQTT
if (isset($_GET['check_mqtt'])) {
    if (isset($_GET['host'], $_GET['port'], $_GET['user'], $_GET['pass'])) {
        require('./phpMQTT.php');
        $server = $_GET['host'];
        $port = (int)$_GET['port'];
        $username = $_GET['user'];
        $password = $_GET['pass'];
        if ($server === '' || $port < 1 || $port > 65535) {
            vbotApiJsonResponse(['success' => false, 'message' => 'Máy chủ hoặc cổng MQTT không hợp lệ'], 400);
        }
        $client_id = 'VBot_TEST_CONNECT_MQTT_client_' . uniqid();
        $mqtt = new Bluerhinos\phpMQTT($server, $port, $client_id);
        if ($mqtt->connect(true, NULL, $username, $password)) {
            $response = [
                'success' => true,
                'message' => 'Kết nối tới máy chủ MQTT thành công: ' . $server . ':' . $port
            ];
            $mqtt->close();
        } else {
            $response = [
                'success' => false,
                'message' => 'Không thể kết nối tới máy chủ MQTT: ' . $server . ':' . $port . ' hãy kiểm tra lại Cổng Port, Tài Khoản,, Mật Khẩu'
            ];
        }
    } else {
        $response = [
            'success' => false,
            'message' => 'Thiếu thông tin kết nối MQTT, cần nhập đủ thông tin: Máy Chủ MQTT, Cổng PORT, Tài Khoản, Mật Khẩu, Hoặc máy chủ MQTT có lỗi, không hoạt động'
        ];
    }
    vbotApiJsonResponse($response, $response['success'] ? 200 : 502);
}

#Lấy Phiên Bản Picovoice
if (isset($_GET['Picovoice_Version'])) {
    $url = 'https://pypi.org/rss/project/picovoice/releases.xml';
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 30);
    curl_setopt($ch, CURLOPT_TIMEOUT, 60);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($response === false || $http_code !== 200) {
        error_log('Picovoice RSS request failed: '.curl_error($ch).' (HTTP '.$http_code.')');
        curl_close($ch);
        vbotApiJsonResponse([
            'success' => false,
            'message' => 'Không thể kết nối tới RSS feed.',
        ], 502);
    } else {
        header('Content-Type: application/xml');
        echo $response;
    }
    curl_close($ch);
    exit();
}

#Chatbox: dùng POST để nội dung trò chuyện không xuất hiện trong URL và access log.
if (isset($_POST['vbot_chatbox'])) {
    vbotApiVerifyCsrf();
    if (!isset($_POST['ip_port']) || !isset($_POST['text'])) {
        vbotApiJsonResponse([
            'success' => false,
            'message' => 'Thiếu một hoặc nhiều tham số: ip:port, text'
        ], 400);
    }
    $ip_port = trim((string)$_POST['ip_port']);
    $text = trim((string)$_POST['text']);
    if ($text === '' || strlen($text) > 10000) {
        vbotApiJsonResponse(['success' => false, 'message' => 'Nội dung Chatbox trống hoặc vượt quá giới hạn cho phép'], 400);
    }
    $chatHost = parse_url($ip_port, PHP_URL_HOST);
    if (
        !filter_var($ip_port, FILTER_VALIDATE_URL)
        || strtolower((string)parse_url($ip_port, PHP_URL_SCHEME)) !== 'http'
        || !vbotCheckIsPrivateLanIpv4($chatHost)
    ) {
        vbotApiJsonResponse(['success' => false, 'message' => 'Địa chỉ Chatbox không hợp lệ hoặc không thuộc mạng LAN riêng'], 400);
    }
    $curl = curl_init();
    $postData = json_encode([
        'type' => 3,
        'data' => 'main_processing',
        'action' => 'chatbot',
        'session_id' => is_string($_POST['session_id'] ?? null) && preg_match('/^webui-[0-9-]{7,48}$/D', $_POST['session_id'])
            ? $_POST['session_id'] : null,
        'value' => $text
    ]);
    curl_setopt_array($curl, array(
        CURLOPT_URL => $ip_port,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 0,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS => $postData,
        CURLOPT_HTTPHEADER => array(
            'Content-Type: application/json'
        ),
    ));
    $response = curl_exec($curl);
    if ($response === false) {
        $curlError = curl_error($curl);
        $curlErrno = curl_errno($curl);
        curl_close($curl);
        error_log('VBot chatbox cURL failed: '.$curlError.' ('.$curlErrno.')');
        vbotApiJsonResponse([
            'success' => false,
            'message' => 'Không thể kết nối tới Chatbox',
            'error_code' => $curlErrno
        ], 502);
    }
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    if ($httpCode !== 200) {
        error_log('VBot chatbox returned HTTP '.$httpCode);
        vbotApiJsonResponse([
            'success' => false,
            'message' => 'Yêu cầu thất bại với mã HTTP: ' . $httpCode,
        ], 502);
    }
    $jsonResponse = json_decode($response, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        error_log('VBot chatbox returned invalid JSON: '.substr(trim($response), 0, 2000));
        vbotApiJsonResponse([
            'success' => false,
            'message' => 'Chatbox trả về dữ liệu JSON không hợp lệ'
        ], 502);
    }
    if (!isset($jsonResponse['success']) || !isset($jsonResponse['message'])) {
        vbotApiJsonResponse([
            'success' => false,
            'message' => 'Dữ liệu JSON trả về không đúng định dạng'
        ], 502);
    }
    vbotApiJsonResponse($jsonResponse);
}

//Lấy token zai_did tts_default
if (isset($_GET['get_token_tts_default_zai_did'])) {
    $ch = curl_init(base64_decode('aHR0cHM6Ly9haS56YWxvLnNvbHV0aW9ucw'));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0');
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
    $response = curl_exec($ch);
    if (curl_errno($ch)) {
        $error = curl_error($ch);
        curl_close($ch);
        error_log('Zalo token request failed: '.$error);
        vbotApiJsonResponse([
            'success' => false,
            'message' => 'Không thể kết nối tới dịch vụ lấy token Zalo'
        ], 502);
    }
    $header_size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $header = substr($response, 0, $header_size);
    curl_close($ch);
    preg_match_all('/Set-Cookie:\s*(zai_did=[^;]+);.*?Expires=([^;]+);?/i', $header, $matches);
    if (!empty($matches[1]) && !empty($matches[2])) {
        $cookie_value = $matches[1][0];
        $expires_raw = $matches[2][0];
        try {
            $dt = new DateTime($expires_raw, new DateTimeZone('GMT'));
            $dt->modify('-10 days');
            $expires_iso = $dt->format('Y-m-d\TH:i:sP');
            $zai_did_value = explode('=', $cookie_value)[1];
            vbotApiJsonResponse([
                'success' => true,
                'message' => 'Lấy Token zai_did thành công, hãy Lưu Cài Đặt Cấu Hình Config để áp dụng',
                'zai_did' => $zai_did_value,
                'expires_zai_did' => $expires_iso
            ]);
        } catch (Exception $e) {
            error_log('Zalo token expiry parse failed: '.$e->getMessage());
            vbotApiJsonResponse([
                'success' => false,
                'message' => 'Không thể xử lý thời hạn token Zalo'
            ], 502);
        }
    } else {
        vbotApiJsonResponse([
            'success' => false,
            'message' => 'Không tìm thấy zai_did hoặc thời gian hết hạn. Vui lòng thử lại'
        ], 502);
    }
}

//Lấy danh sách giọng đọc của google cloud
if (isset($_GET['get_ggcloud_voice_name'])) {
    $voiceScript = rtrim((string)$Config['web_interface']['path'], '/\\') . '/includes/php_ajax/Get_Voice_Name_GCloud.py';
    $CMD = 'python3 ' . escapeshellarg($voiceScript);
    $connection = ssh2_connect($ssh_host, $ssh_port);
    if (!$connection) {
        vbotApiJsonResponse([
            'success' => false,
            'message' => 'Không thể kết nối SSH'
        ], 502);
    }
    if (!ssh2_auth_password($connection, $ssh_user, $ssh_password)) {
        vbotApiJsonResponse([
            'success' => false,
            'message' => 'Xác thực SSH thất bại'
        ], 401);
    }
    $stream = ssh2_exec($connection, $CMD);
    stream_set_blocking($stream, true);
    $output = stream_get_contents(
        ssh2_fetch_stream($stream, SSH2_STREAM_STDIO)
    );
    $voiceData = json_decode(trim($output), true);
    if (!is_array($voiceData)) {
        error_log('Google Cloud voice script returned invalid JSON: '.substr(trim($output), 0, 2000));
        vbotApiJsonResponse(['success' => false, 'message' => 'Danh sách giọng Google Cloud không hợp lệ'], 502);
    }
    vbotApiJsonResponse($voiceData);
}

//Lấy danh sách giọng đọc của Microsoft Edge TTS
if (isset($_GET['get_edge_voice_name'])) {
    $voiceScript = rtrim((string)$Config['web_interface']['path'], '/\\') . '/includes/php_ajax/Get_Voice_Name_Edge.py';
    $CMD = 'python3 ' . escapeshellarg($voiceScript);
    $connection = ssh2_connect($ssh_host, $ssh_port);
    if (!$connection) {
        vbotApiJsonResponse([
            'success' => false,
            'message' => 'Không thể kết nối SSH'
        ], 502);
    }
    if (!ssh2_auth_password($connection, $ssh_user, $ssh_password)) {
        vbotApiJsonResponse([
            'success' => false,
            'message' => 'Xác thực SSH thất bại'
        ], 401);
    }
    $stream = ssh2_exec($connection, $CMD);
    stream_set_blocking($stream, true);
    $output = stream_get_contents(
        ssh2_fetch_stream($stream, SSH2_STREAM_STDIO)
    );
    $voiceData = json_decode(trim($output), true);
    if (!is_array($voiceData)) {
        error_log('Edge TTS voice script returned invalid JSON: '.substr(trim($output), 0, 2000));
        vbotApiJsonResponse(['success' => false, 'message' => 'Danh sách giọng Microsoft Edge không hợp lệ'], 502);
    }
    if (!empty($voiceData['success'])) {
        $edgeJsonFile = rtrim((string)$Config['web_interface']['path'], '/\\') . '/includes/other_data/list_voices_tts_edge.json';
        if (!is_file($edgeJsonFile)) {
            $edgeJsonFile = __DIR__ . '/../other_data/list_voices_tts_edge.json';
        }
        if (is_file($edgeJsonFile)) {
            $freshEdgeVoices = json_decode((string)file_get_contents($edgeJsonFile), true);
            if (is_array($freshEdgeVoices)) {
                $voiceData['voices'] = $freshEdgeVoices;
            }
        }
    }
    vbotApiJsonResponse($voiceData);
}

//Lấy danh sách model trợ lý Google Gemini. API key chỉ nhận qua POST để
//không xuất hiện trong URL, lịch sử trình duyệt hoặc access log của WebUI.
if (isset($_POST['get_model_gemini'])) {
    vbotApiVerifyCsrf(true);
    $apiKey     = trim((string)($_POST['apikey'] ?? ''));
    $versionAPI = (string)($_POST['version_api'] ?? 'v1beta');
    if (empty($apiKey)) {
        vbotApiJsonResponse([
            "success" => false,
            "message" => "Thiếu tham số apikey"
        ], 400);
    }
    if (!in_array($versionAPI, ['v1', 'v1beta'], true)) {
        vbotApiJsonResponse([
            "success" => false,
            "message" => "version_api không hợp lệ (chỉ v1 hoặc v1beta)"
        ], 400);
    }
    $url = "https://generativelanguage.googleapis.com/{$versionAPI}/models?key={$apiKey}";
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => "GET",
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);
    $response  = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error     = curl_error($ch);
    curl_close($ch);
    if ($response === false) {
        error_log('Gemini model request failed: '.$error);
        vbotApiJsonResponse([
            "success" => false,
            "message" => 'Không thể kết nối tới API Gemini'
        ], 502);
    }
    if ($http_code !== 200) {
        error_log('Gemini model API returned HTTP '.$http_code.': '.substr(trim($response), 0, 2000));
        $remoteError = json_decode($response, true);
        $remoteMessage = isset($remoteError['error']['message'])
            ? $remoteError['error']['message']
            : 'API Gemini trả về lỗi HTTP '.$http_code;
        vbotApiJsonResponse(['success' => false, 'message' => $remoteMessage], 502);
    }
    $json = json_decode($response, true);
    if (!isset($json['models']) || !is_array($json['models'])) {
        vbotApiJsonResponse([
            "success" => false,
            "message" => "Dữ liệu Gemini không hợp lệ"
        ], 502);
    }
    $modelList = [];
	foreach ($json['models'] as $model) {
		if (empty($model['name'])) {
			continue;
		}
		$name = preg_replace('#^models/#', '', $model['name']);
		//CHỈ LẤY GEMINI CHAT
		if (strpos($name, 'gemini-') !== 0) {
			continue;
		}
		//loại embedding / image / video / robotics / exp
		if (
			strpos($name, 'embedding') !== false ||
			strpos($name, 'image') !== false ||
			strpos($name, 'video') !== false ||
			strpos($name, 'robotics') !== false ||
			strpos($name, 'exp') !== false
		) {
			continue;
		}
		$modelList[] = $name;
	}
    $modelList = array_values(array_unique($modelList));
    sort($modelList);
	$outputFile = $directory_path . '/includes/other_data/gemini_model_list.json';
	$existingData = [];
	if (file_exists($outputFile)) {
		$existingData = json_decode(file_get_contents($outputFile), true);
		if (!is_array($existingData)) {
			$existingData = [];
		}
	}
	$existingData['gemini_models'] = $modelList;
	$encodedModelList = json_encode($existingData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
	if ($encodedModelList === false || !vbotAtomicWriteFile($outputFile, $encodedModelList, 'danh sách Gemini Model')) {
		vbotApiJsonResponse([
			"success" => false,
			"message" => "Không ghi được file JSON"
		], 500);
	}
	@chmod($outputFile, 0777);
    vbotApiJsonResponse([
        "success" => true,
        "count" => count($modelList),
		"message" => "Lấy dữ liệu Model Gemini thành công"
        #"output_file" => $outputFile
    ]);
}

if (isset($_POST['get_model_groq'])) {
    vbotApiVerifyCsrf(true);
    $rawKeyInput = trim((string)($_POST['apikey'] ?? ''));
    $keyLines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $rawKeyInput))));
    $apiKey = $keyLines[0] ?? '';
    if (empty($apiKey)) {
        vbotApiJsonResponse([
            "success" => false,
            "message" => "Chưa nhập API Key Groq!"
        ], 400);
    }
    $url = "https://api.groq.com/openai/v1/models";
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => "GET",
        CURLOPT_HTTPHEADER => [
            "Authorization: Bearer " . $apiKey,
            "Content-Type: application/json"
        ],
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);
    $response  = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error     = curl_error($ch);
    curl_close($ch);
    if ($response === false) {
        error_log('Groq model request failed: ' . $error);
        vbotApiJsonResponse([
            "success" => false,
            "message" => 'Không thể kết nối tới API Groq'
        ], 502);
    }
    if ($http_code !== 200) {
        error_log('Groq model API returned HTTP ' . $http_code . ': ' . substr(trim($response), 0, 2000));
        $remoteError = json_decode($response, true);
        $remoteMessage = isset($remoteError['error']['message'])
            ? $remoteError['error']['message']
            : 'API Groq trả về lỗi HTTP ' . $http_code;
        vbotApiJsonResponse(['success' => false, 'message' => $remoteMessage], 502);
    }
    $json = json_decode($response, true);
    if (!isset($json['data']) || !is_array($json['data'])) {
        vbotApiJsonResponse([
            "success" => false,
            "message" => "Dữ liệu Groq trả về không hợp lệ"
        ], 502);
    }
    $modelList = [];
    foreach ($json['data'] as $model) {
        if (empty($model['id']) || (isset($model['active']) && $model['active'] === false)) {
            continue;
        }
        $id = trim((string)$model['id']);
        $lower = strtolower($id);
        // Loại bỏ model âm thanh (whisper/tts/orpheus) và kiểm duyệt (guard)
        if (
            strpos($lower, 'whisper') !== false ||
            strpos($lower, 'tts') !== false ||
            strpos($lower, 'guard') !== false ||
            strpos($lower, 'orpheus') !== false ||
            strpos($lower, 'distil-whisper') !== false
        ) {
            continue;
        }
        $modelList[] = $id;
    }
    $modelList = array_values(array_unique($modelList));
    sort($modelList);
    $outputFile = $directory_path . '/includes/other_data/groq_model_list.json';
    $existingData = [];
    if (file_exists($outputFile)) {
        $existingData = json_decode(file_get_contents($outputFile), true);
        if (!is_array($existingData)) {
            $existingData = [];
        }
    }
    $existingData['groq_models'] = $modelList;
    $encodedModelList = json_encode($existingData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if ($encodedModelList === false || !vbotAtomicWriteFile($outputFile, $encodedModelList, 'danh sách Groq Model')) {
        vbotApiJsonResponse([
            "success" => false,
            "message" => "Không ghi được file JSON groq_model_list.json"
        ], 500);
    }
    @chmod($outputFile, 0777);
    vbotApiJsonResponse([
        "success" => true,
        "count" => count($modelList),
        "models" => $modelList,
        "message" => "Cập nhật thành công " . count($modelList) . " Model Groq AI"
    ]);
}

if (isset($_POST['check_groq_quota'])) {
    vbotApiVerifyCsrf(true);
    $rawKeyInput = trim((string)($_POST['apikeys'] ?? ''));
    $groqCfg = (isset($Config['virtual_assistant']['groq_ai']) && is_array($Config['virtual_assistant']['groq_ai'])) ? $Config['virtual_assistant']['groq_ai'] : [];
    if ($rawKeyInput === '' && !empty($_POST['use_config_keys'])) {
        $cfgKeys = $groqCfg['api_key'] ?? [];
        if (is_array($cfgKeys)) {
            $rawKeyInput = implode("\n", array_map('strval', $cfgKeys));
        } else {
            $rawKeyInput = trim((string)$cfgKeys);
        }
    }
    $defaultModel = trim((string)($groqCfg['model_name'] ?? 'openai/gpt-oss-20b')) ?: 'openai/gpt-oss-20b';
    $defaultUrl = trim((string)($groqCfg['api_url'] ?? 'https://api.groq.com/openai/v1/chat/completions')) ?: 'https://api.groq.com/openai/v1/chat/completions';
    $modelName = trim((string)($_POST['model_name'] ?? '')) ?: $defaultModel;
    $apiUrl = trim((string)($_POST['api_url'] ?? '')) ?: $defaultUrl;
    $keys = array_values(array_unique(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $rawKeyInput)))));
    if (empty($keys)) {
        vbotApiJsonResponse([
            "success" => false,
            "message" => "Chưa nhập API Key Groq nào để kiểm tra!"
        ], 400);
    }
    $results = [];
    $payload = json_encode([
        "model" => $modelName,
        "messages" => [["role" => "user", "content" => "hi"]],
        "max_tokens" => 1,
        "temperature" => 0
    ]);
    foreach ($keys as $idx => $apiKey) {
        $masked = (strlen($apiKey) > 12) ? (substr($apiKey, 0, 6) . '...' . substr($apiKey, -4)) : '***';
        $respHeaders = [];
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $apiUrl,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => [
                "Authorization: Bearer " . $apiKey,
                "Content-Type: application/json"
            ],
            CURLOPT_HEADERFUNCTION => function ($curl, $headerLine) use (&$respHeaders) {
                $len = strlen($headerLine);
                $parts = explode(':', $headerLine, 2);
                if (count($parts) === 2) {
                    $respHeaders[strtolower(trim($parts[0]))] = trim($parts[1]);
                }
                return $len;
            },
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        $body = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        $remReq = $respHeaders['x-ratelimit-remaining-requests'] ?? null;
        $limReq = $respHeaders['x-ratelimit-limit-requests'] ?? null;
        $remTok = $respHeaders['x-ratelimit-remaining-tokens'] ?? null;
        $limTok = $respHeaders['x-ratelimit-limit-tokens'] ?? null;
        $resetReq = $respHeaders['x-ratelimit-reset-requests'] ?? ($respHeaders['retry-after'] ?? '');

        $statusLabel = 'Lỗi HTTP ' . $httpCode;
        $ok = false;
        if ($body === false) {
            $statusLabel = 'Lỗi kết nối: ' . $curlErr;
        } elseif ($httpCode === 200) {
            $ok = true;
            $statusLabel = 'Hoạt động tốt';
        } elseif ($httpCode === 429) {
            $statusLabel = 'Hết hạn mức (429)';
        } elseif ($httpCode === 401) {
            $statusLabel = 'Key không hợp lệ (401)';
        } elseif ($httpCode === 404) {
            $statusLabel = 'Model không hỗ trợ (404)';
        } else {
            $dec = json_decode((string)$body, true);
            if (!empty($dec['error']['message'])) {
                $statusLabel = substr((string)$dec['error']['message'], 0, 120);
            }
        }

        $results[] = [
            "index" => $idx + 1,
            "key" => $masked,
            "ok" => $ok,
            "http_code" => $httpCode,
            "status" => $statusLabel,
            "remaining_requests" => $remReq,
            "limit_requests" => $limReq,
            "remaining_tokens" => $remTok,
            "limit_tokens" => $limTok,
            "reset_requests" => $resetReq,
        ];
    }
    vbotApiJsonResponse([
        "success" => true,
        "model" => $modelName,
        "results" => $results,
        "message" => "Đã kiểm tra xong " . count($results) . " API Key Groq"
    ]);
}

if (isset($_POST['clear_ai_memory'])) {
    vbotApiVerifyCsrf(true);
    $aiEngineDir = rtrim((string)$VBot_Offline, '/\\') . '/resource/ai_engine';
    $aiMemoryFile = $aiEngineDir . '/ai_memory.json';
    if (!is_dir($aiEngineDir)) {
        @mkdir($aiEngineDir, 0777, true);
        @chmod($aiEngineDir, 0777);
    }
    $emptyData = json_encode(["memories" => [], "shopping_list" => [], "device_aliases" => new stdClass()], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if ($emptyData === false || !vbotAtomicWriteFile($aiMemoryFile, $emptyData, 'AI Memory')) {
        vbotApiJsonResponse([
            "success" => false,
            "message" => "Không thể xóa dữ liệu file resource/ai_engine/ai_memory.json"
        ], 500);
    }
    @chmod($aiMemoryFile, 0777);
    vbotApiJsonResponse([
        "success" => true,
        "message" => "Đã xóa sạch toàn bộ Trí Nhớ AI & Danh Sách Mua Sắm!"
    ]);
}

if (isset($_POST['clear_ai_intent_cache'])) {
    vbotApiVerifyCsrf(true);
    $aiEngineDir = rtrim((string)$VBot_Offline, '/\\') . '/resource/ai_engine';
    $aiCacheFile = $aiEngineDir . '/ai_intent_cache.json';
    if (!is_dir($aiEngineDir)) {
        @mkdir($aiEngineDir, 0777, true);
        @chmod($aiEngineDir, 0777);
    }
    if (!vbotAtomicWriteFile($aiCacheFile, "{}", 'AI Intent Cache')) {
        vbotApiJsonResponse([
            "success" => false,
            "message" => "Không thể xóa dữ liệu file resource/ai_engine/ai_intent_cache.json"
        ], 500);
    }
    @chmod($aiCacheFile, 0777);
    vbotApiJsonResponse([
        "success" => true,
        "message" => "Đã xóa sạch Bộ Đệm Lệnh AI Cục Bộ (ai_intent_cache.json)!"
    ]);
}

if (isset($_POST['clear_ai_telemetry'])) {
    vbotApiVerifyCsrf(true);
    $aiEngineDir = rtrim((string)$VBot_Offline, '/\\') . '/resource/ai_engine';
    $aiTelFile = $aiEngineDir . '/ai_telemetry.json';
    if (!is_dir($aiEngineDir)) {
        @mkdir($aiEngineDir, 0777, true);
        @chmod($aiEngineDir, 0777);
    }
    if (!vbotAtomicWriteFile($aiTelFile, "{}", 'AI Telemetry')) {
        vbotApiJsonResponse([
            "success" => false,
            "message" => "Không thể reset file resource/ai_engine/ai_telemetry.json"
        ], 500);
    }
    @chmod($aiTelFile, 0777);
    vbotApiJsonResponse([
        "success" => true,
        "message" => "Đã đặt lại toàn bộ Thống Kê Hiệu Năng AI!"
    ]);
}

if (isset($_POST['clear_voice_journal'])) {
    vbotApiVerifyCsrf(true);
    $aiEngineDir = rtrim((string)$VBot_Offline, '/\\') . '/resource/ai_engine';
    $journalFile = $aiEngineDir . '/voice_journal.json';
    if (!is_dir($aiEngineDir)) {
        @mkdir($aiEngineDir, 0777, true);
        @chmod($aiEngineDir, 0777);
    }
    $emptyJournal = json_encode(["entries" => []], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if ($emptyJournal === false || !vbotAtomicWriteFile($journalFile, $emptyJournal, 'Voice Journal')) {
        vbotApiJsonResponse([
            "success" => false,
            "message" => "Không thể xóa dữ liệu file resource/ai_engine/voice_journal.json"
        ], 500);
    }
    @chmod($journalFile, 0777);
    vbotApiJsonResponse([
        "success" => true,
        "message" => "Đã xóa sạch toàn bộ Nhật Ký Giọng Nói!"
    ]);
}

?>
