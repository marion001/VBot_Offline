<?php
#Code By: Vũ Tuyển
#GitHub VBot: https://github.com/marion001/VBot_Offline.git
#Facebook Group: https://www.facebook.com/groups/1148385343358824
#Facebook: https://www.facebook.com/TWFyaW9uMDAx
#Email: VBot.Assistant@gmail.com

require_once __DIR__.'/Api_Helpers.php';
vbotApiInitialize(['GET', 'POST']);
include '../../Configuration.php';
putenv("LANG=C.UTF-8");
putenv("LC_ALL=C.UTF-8");
setlocale(LC_CTYPE, 'C.UTF-8', 'en_US.UTF-8', 'UTF-8');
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

function vbotWifiValidName($value)
{
    return is_string($value)
        && $value !== ''
        && strlen($value) <= 100
        && !preg_match('/[\x00-\x1F\x7F]/', $value);
}

function vbotWifiValidUuid($value)
{
    return is_string($value)
        && preg_match('/^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$/', $value);
}

function vbotNmcliSplitTerseLine($line)
{
    $parts = preg_split('/(?<!\\\\):/', rtrim($line, "\r\n"));
    return array_map(function ($part) {
        return str_replace(['\\:', '\\\\'], [':', '\\'], $part);
    }, $parts ?: []);
}

//Kiểm tra thông tin mạng
function networkInfo($connectionName = null) {
    putenv("LANG=C.UTF-8");
    putenv("LC_ALL=C.UTF-8");
    if (empty($connectionName)) {
        return [
            "ssid" => "",
            "ipMode" => "N/A",
            "ip" => "N/A",
            "dns" => "N/A",
            "dnsSource" => "N/A",
            "gateway" => "N/A",
            "gatewaySource" => "N/A"
        ];
    }
    $raw = (string)shell_exec('LC_ALL=C.UTF-8 nmcli connection show uuid '.escapeshellarg($connectionName));
    $ssid = "";
    $method = "";
    $ip = "";
    $gateway = "";
    $dnsList = [];
    $ignoreAutoDNS = "";
    foreach (explode("\n", $raw) as $line) {
        $line = trim($line);
        if (strpos($line, "802-11-wireless.ssid:") === 0) {
            $ssid = trim(substr($line, strlen("802-11-wireless.ssid:")));
        }
        if (strpos($line, "ipv4.method:") === 0) {
            $method = trim(substr($line, strlen("ipv4.method:")));
        }
        if (strpos($line, "IP4.ADDRESS[1]:") === 0) {
            $ip = trim(substr($line, strlen("IP4.ADDRESS[1]:")));
        }
        if (strpos($line, "IP4.GATEWAY:") === 0) {
            $gateway = trim(substr($line, strlen("IP4.GATEWAY:")));
        }
        if (strpos($line, "IP4.DNS[") === 0) {
            $dns = trim(substr($line, strpos($line, ":") + 1));
            if (!empty($dns)) $dnsList[] = $dns;
        }
        if (strpos($line, "ipv4.ignore-auto-dns:") === 0) {
            $ignoreAutoDNS = trim(substr($line, strlen("ipv4.ignore-auto-dns:")));
        }
    }
	$ipMode = ($method === "manual") ? "Đang Dùng IP Tĩnh" : "IP Động Được DHCP Modem, Route Cấp Phát";
	$ipDisplay = !empty($ip) ? $ip : "N/A";                     // IP
	$dnsDisplay = !empty($dnsList) ? implode(", ", $dnsList) : "N/A";  // DNS
	$dnsSource = !empty($dnsList) ? (($ignoreAutoDNS === "yes") ? "DNS Được Cấu Hình Thủ Công" : "DNS Được Route, Modem Cấp Phát") : "N/A"; // nguồn DNS
	$gatewayDisplay = !empty($gateway) ? $gateway : "N/A";     // Gateway
	$gatewaySource = !empty($gateway) ? (($method === "manual") ? "Gateway Được Cấu Hình Thủ Công" : "Gateway Được Route, Modem Cấp Phát") : "N/A"; // nguồn Gateway
    return [
        "ssid" => $ssid,
        "ipMode" => $ipMode,
        "ip" => $ipDisplay,
        "dns" => $dnsDisplay,
        "dnsSource" => $dnsSource,
        "gateway" => $gatewayDisplay,
        "gatewaySource" => $gatewaySource
    ];
}

//Xóa Wifi
define('VBOT_WIFI_PROFILE_CONTEXT', true);
require __DIR__.'/Wifi_Profile.php';

function vbotWifiRequireProfileType($uuid) {
    $type=trim((string)shell_exec('LC_ALL=C.UTF-8 nmcli -g connection.type connection show uuid '.escapeshellarg($uuid)));
    if (!in_array($type,['wifi','802-11-wireless'],true)) vbotApiJsonResponse(['success'=>false,'message'=>'Hồ sơ không phải Wi-Fi. PAN/Ethernet/VPN được giữ nguyên.'],400);
}

if (isset($_POST['Connect_Wifi'])) {
    vbotApiVerifyCsrf(true);
    putenv("LANG=C.UTF-8");
    putenv("LC_ALL=C.UTF-8");
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        if (isset($_POST['ssid']) && isset($_POST['password'])) {
                $ssid = $_POST['ssid'];
                $wifiUuid = trim($_POST['uuid'] ?? '');
            $password = $_POST['password'];
            if (!vbotWifiValidName($ssid) || !is_string($password) || (strlen($password)>63 && !preg_match('/^[0-9a-f]{64}$/iD',$password)) || preg_match('/[\x00-\x1F\x7F]/', $password) || ($action==='connect_and_save_wifi' && strlen($ssid)>32)) {
                vbotApiJsonResponse(['success' => false, 'message' => 'SSID hoặc mật khẩu WiFi không hợp lệ.'], 400);
            }
            $connection = ssh2_connect($ssh_host, $ssh_port);
            if (!$connection) {
                vbotApiJsonResponse(['success' => false, 'message' => 'Không thể kết nối tới máy chủ SSH.'], 502);
            }
            if (!ssh2_auth_password($connection, $ssh_user, $ssh_password)) {
                vbotApiJsonResponse(['success' => false, 'message' => 'Xác thực SSH thất bại.'], 401);
            }
            if ($action == 'connect_wifi') {
                if (!vbotWifiValidUuid($wifiUuid)) {
                    vbotApiJsonResponse(['success' => false, 'message' => 'UUID kết nối WiFi không hợp lệ.'], 400);
                }
                vbotWifiRequireProfileType($wifiUuid);
                $command = 'sudo nmcli --wait 60 connection up uuid ' . escapeshellarg($wifiUuid);
            } elseif ($action == 'connect_and_save_wifi') {
                if ($password !== '') {
                    $command = 'sudo nmcli --wait 60 device wifi connect ' . escapeshellarg($ssid) . ' password ' . escapeshellarg($password);
                } else {
                    $command = 'sudo nmcli --wait 60 device wifi connect ' . escapeshellarg($ssid);
                }
            } else {
                vbotApiJsonResponse(['success' => false, 'message' => 'Hành động không hợp lệ.'], 400);
            }
            if ($action==='connect_and_save_wifi' && !empty($_POST['hidden'])) $command .= ' hidden yes';
            $stream = ssh2_exec($connection, $command);
            if (!$stream) {
                vbotApiJsonResponse(['success' => false, 'message' => 'Không thể thực thi lệnh kết nối WiFi.'], 502);
            }
            stream_set_blocking($stream, true);
            $stream_out = ssh2_fetch_stream($stream, SSH2_STREAM_STDIO);
            $stream_err = ssh2_fetch_stream($stream, SSH2_STREAM_STDERR);
            $result = stream_get_contents($stream_out);
            $resultError = trim(stream_get_contents($stream_err));
            if ($resultError !== '') {
                error_log('Connect WiFi failed: '.$resultError);
                $errMsg = stripos($resultError, 'Timeout') !== false
                    ? 'Kết nối WiFi quá thời gian chờ (60 giây). Vui lòng thử lại hoặc kiểm tra tín hiệu/mật khẩu.'
                    : 'Không thể kết nối tới WiFi đã chọn.';
                vbotApiJsonResponse(['success' => false, 'message' => $errMsg], 502);
            }
            vbotApiJsonResponse(['success' => true, 'message' => htmlspecialchars(trim($result), ENT_QUOTES, 'UTF-8')]);
        } else {
            vbotApiJsonResponse(['success' => false, 'message' => 'SSID hoặc mật khẩu không được cung cấp.'], 400);
        }
    } else {
        vbotApiJsonResponse(['success' => false, 'message' => 'Yêu cầu không hợp lệ.'], 400);
    }
}

//Đặt lại cấu hình Wifi
if (isset($_POST['Reset_Wifi'])) {
    vbotApiVerifyCsrf(true);
    putenv("LANG=C.UTF-8");
    putenv("LC_ALL=C.UTF-8");
    $connection = ssh2_connect($ssh_host, $ssh_port);
    if (!$connection) {
        vbotApiJsonResponse([
            'success' => false,
            'message' => 'Không thể kết nối đến server SSH.',
            'data' => null
        ], 502);
    }
    if (!ssh2_auth_password($connection, $ssh_user, $ssh_password)) {
        vbotApiJsonResponse([
            'success' => false,
            'message' => 'Xác thực SSH thất bại.',
            'data' => null
        ], 401);
    }
    $resetWifiScript = rtrim($VBot_Offline, '/\\') . '/resource/wifi_manager/reset_wifi.sh';
    $command = 'sudo bash ' . escapeshellarg($resetWifiScript);
    $stream = ssh2_exec($connection, $command);
    if (!$stream) {
        vbotApiJsonResponse(['success' => false, 'message' => 'Không thể thực thi chương trình đặt lại WiFi.', 'data' => null], 502);
    }
    stream_set_blocking($stream, true);
    $stream_out = ssh2_fetch_stream($stream, SSH2_STREAM_STDIO);
    $stream_err = ssh2_fetch_stream($stream, SSH2_STREAM_STDERR);
    $result = stream_get_contents($stream_out);
    $resultError = trim(stream_get_contents($stream_err));
    if ($resultError !== '') {
        error_log('Reset WiFi failed: '.$resultError);
        vbotApiJsonResponse(['success' => false, 'message' => 'Không thể đặt lại cấu hình WiFi.', 'data' => null], 502);
    }
    vbotApiJsonResponse([
        'success' => true,
        'message' => 'Đã đặt lại hồ sơ Wi-Fi; giữ nguyên PAN/Ethernet/VPN. Nếu không còn đường mạng khác, loa sẽ phát AP VBot_Assistant để cấu hình lại.',
        'data' => null
    ]);
}

#Quét các mạng wifi xung quanh
if (isset($_GET['Scan_Wifi_List'])) {
	putenv("LANG=C.UTF-8");
    putenv("LC_ALL=C.UTF-8");
    $connection = ssh2_connect($ssh_host, $ssh_port);
    if (!$connection) {
        vbotApiJsonResponse([
            'success' => false,
            'message' => 'Không thể kết nối đến server SSH.',
            'data' => null
        ], 502);
    }
    if (!ssh2_auth_password($connection, $ssh_user, $ssh_password)) {
        vbotApiJsonResponse([
            'success' => false,
            'message' => 'Xác thực SSH thất bại.',
            'data' => null
        ], 401);
    }
    $scanCmd = '/usr/bin/nmcli --wait 15 --escape yes -t -f SSID,BSSID,MODE,CHAN,RATE,SIGNAL,BARS,SECURITY device wifi list --rescan yes';
    $stream = @ssh2_exec($connection, 'LC_ALL=C.UTF-8 '.$scanCmd." 2>&1; printf '\\nVBOT_WIFI_EXIT:%s\\n' $?");
    if (!$stream) {
        vbotApiJsonResponse(['success' => false, 'message' => 'Không thể thực thi lệnh quét WiFi.', 'data' => null], 502);
    }
    stream_set_blocking($stream, true);
    stream_set_timeout($stream, 20);
    $result = (string) stream_get_contents($stream);
    fclose($stream);
    if (!preg_match('/\\nVBOT_WIFI_EXIT:(\\d+)\\s*$/D', $result, $scanExit, PREG_OFFSET_CAPTURE)) {
        vbotApiJsonResponse(['success'=>false, 'message'=>'Quét WiFi không trả về trạng thái qua SSH.', 'data'=>null], 502);
    }
    $result = substr($result, 0, $scanExit[0][1]);
    if ((int)$scanExit[1][0] !== 0) {
        vbotApiJsonResponse([
            'success' => false,
            'message' => 'Quét WiFi thất bại. '.trim($result),
            'data' => null
        ], 502);
    }
    $lines = explode("\n", $result);
    $wifi_data = [];
    foreach ($lines as $line) {
        if (!empty($line)) {
            $parts = vbotNmcliSplitTerseLine($line);
            if (count($parts) < 8) continue;
            $bssid = $parts[1];
            $chan = $parts[3];
            $rate = $parts[4];
            $signal = $parts[5];
            $bars = $parts[6];
            $securityy = empty($parts[7]) ? "" : $parts[7];
            $Check_ssid_hidee = empty($parts[0]) ? "wifi_hidden" : $parts[0];
            $Check_ssid_hide = empty($parts[0]) ? "Mạng ẩn" : $parts[0];
            $security = empty($parts[7]) ? "Không mật khẩu" : $parts[7];
            $wifi_data[] = [
                'SSID' => $Check_ssid_hide,
                'BSSID' => $bssid,
                'Channel' => $chan,
                'Rate' => $rate,
                'Signal' => $signal,
                'Bars' => $bars,
                'Security' => $security
            ];
        }
    }
    vbotApiJsonResponse([
        'success' => true,
        'message' => 'Quét WiFi thành công.',
        'data' => $wifi_data
    ]);
}

#Lấy Mật Khẩu Wifi Đã Kết Nối
if (isset($_GET['Get_Password_Wifi'])) {
    putenv("LANG=C.UTF-8");
    putenv("LC_ALL=C.UTF-8");
    $response = ['success' => false, 'message' => '', 'data' => []];
    $connection = ssh2_connect($ssh_host, $ssh_port);
    if (!$connection) {
        $response['message'] = "Không thể kết nối đến server SSH.";
        vbotApiJsonResponse($response, 502);
    }
    if (!ssh2_auth_password($connection, $ssh_user, $ssh_password)) {
        $response['message'] = "Xác thực SSH thất bại.";
        vbotApiJsonResponse($response, 401);
    }
    $desiredSSID = isset($_GET['ssid']) ? trim((string)($_GET['ssid'] ?? '')) : '';
    $desiredUuid = isset($_GET['uuid']) ? trim((string)($_GET['uuid'] ?? '')) : '';
    if (!vbotWifiValidName($desiredSSID) || !vbotWifiValidUuid($desiredUuid)) {
        $response['message'] = "Tên hoặc UUID WiFi không hợp lệ.";
        vbotApiJsonResponse($response, 400);
    }
    $configFilePath = '/etc/NetworkManager/system-connections/';
    // Gộp tìm file khớp UUID và đọc nội dung trong đúng 1 lệnh SSH (bỏ vòng lặp N+1 sudo cat)
    $singleCmd = 'f=$(sudo grep -rlFi -- ' . escapeshellarg('uuid=' . $desiredUuid) . ' ' . escapeshellarg($configFilePath) . ' 2>/dev/null | head -n 1); '
        . 'if [ -n "$f" ]; then printf "VBOT_NM_FILE:%s\n" "$(basename -- "$f")"; sudo cat -- "$f"; fi';
    $stream = ssh2_exec($connection, $singleCmd);
    if ($stream) {
        stream_set_blocking($stream, true);
        $rawOut = (string)stream_get_contents($stream);
        fclose($stream);
        if (strncmp($rawOut, 'VBOT_NM_FILE:', 13) === 0) {
            $nlPos = strpos($rawOut, "\n");
            $matchedFile = $nlPos === false ? trim(substr($rawOut, 13)) : trim(substr($rawOut, 13, $nlPos - 13));
            $configContent = $nlPos === false ? '' : substr($rawOut, $nlPos + 1);
            preg_match('/^ssid=(.*)$/m', $configContent, $ssidMatches);
            preg_match('/^psk=(.*)$/m', $configContent, $passwordMatches);
            preg_match('/^uuid=(.*)$/m', $configContent, $uuidMatches);
            preg_match('/^timestamp=(.*)$/m', $configContent, $timestampMatches);
            preg_match('/^seen-bssids=(.*)$/m', $configContent, $bssidMatches);
            $formattedTimestamp = !empty($timestampMatches[1]) ? date("H:i:s d-m-Y", (int)$timestampMatches[1]) : null;
            if (!empty($uuidMatches[1]) && strcasecmp(trim($uuidMatches[1]), $desiredUuid) === 0) {
                $response['data'][] = [
                    'file' => $matchedFile,
                    'ssid' => isset($ssidMatches[1]) ? trim($ssidMatches[1]) : $desiredSSID,
                    'uuid' => trim($uuidMatches[1]),
                    'timestamp' => $formattedTimestamp,
                    'seen_bssids' => !empty($bssidMatches[1]) ? rtrim(trim($bssidMatches[1]), ';') : null,
                    'password' => !empty($passwordMatches[1]) ? trim($passwordMatches[1]) : 'Không có mật khẩu'
                ];
            }
        }
    }
    if (!empty($response['data'])) {
        $response['success'] = true;
        $response['message'] = "Tìm thấy thông tin WiFi.";
    } else {
        $response['message'] = "Không tìm thấy WiFi phù hợp.";
    }
    vbotApiJsonResponse($response, $response['success'] ? 200 : 404);
}

#Hiển thị các mạng wifi đã kết nối
if (isset($_GET['Show_Wifi_List'])) {
    putenv("LANG=C.UTF-8");
    putenv("LC_ALL=C.UTF-8");
    // Lấy toàn bộ cột trong 1 lệnh nmcli duy nhất (tránh N+1 subprocess fork)
    $result = shell_exec("LANG=C.UTF-8 LC_ALL=C.UTF-8 nmcli --escape yes -t -f NAME,UUID,TYPE,DEVICE,AUTOCONNECT,AUTOCONNECT-PRIORITY con show");
    if ($result === null || trim($result) === '') {
        $result = shell_exec("LANG=C.UTF-8 LC_ALL=C.UTF-8 nmcli --escape yes -t -f NAME,UUID,TYPE,DEVICE con show");
    }
    if ($result !== null) {
        //Nếu chuỗi không phải UTF-8 thì chuyển sang UTF-8
        if (!mb_check_encoding($result, "UTF-8")) {
            $result = mb_convert_encoding($result, "UTF-8");
        }
        $savedWifiInfo = array_filter(explode("\n", trim($result)));
        $formattedWifiInfo = array_values(array_filter(array_map(function ($item) {
            $parts = vbotNmcliSplitTerseLine($item);
            $uuid = $parts[1] ?? '';
            $type = $parts[2] ?? '';
            if (!vbotWifiValidUuid($uuid) || !in_array($type, ['802-11-wireless', 'wifi'], true)) return null;
            $hasInlineMeta = count($parts) >= 6;
            $autoconnect = $hasInlineMeta
                ? (strtolower(trim((string)$parts[4])) === 'yes')
                : (trim((string)shell_exec('LC_ALL=C.UTF-8 nmcli -g connection.autoconnect connection show uuid '.escapeshellarg($uuid))) === 'yes');
            $priority = $hasInlineMeta
                ? (int)trim((string)$parts[5])
                : (int)trim((string)shell_exec('LC_ALL=C.UTF-8 nmcli -g connection.autoconnect-priority connection show uuid '.escapeshellarg($uuid)));
            return [
                "ssid"        => $parts[0] ?? "",
                "uuid"        => $uuid,
                "interface"   => $parts[3] ?? "",
                "autoconnect" => $autoconnect,
                "priority"    => $priority
            ];
        }, $savedWifiInfo)));
        vbotApiJsonResponse([
            "success" => true,
            "message" => "Lấy danh sách WiFi thành công.",
            "data"    => $formattedWifiInfo
        ]);
    } else {

        vbotApiJsonResponse([
            "success" => false,
            "message" => "Không thể lấy danh sách WiFi.",
            "data"    => []
        ], 502);
    }
}

#kiểm tra thông tin mạng wifi đang kết nối
if (isset($_GET['Wifi_Network_Information'])) {
    $dashboardFallback = static function ($wifiConnected) {
        if (!isset($_GET['dashboard'])) return;
        if ($wifiConnected) {
            vbotApiJsonResponse(['success'=>true, 'data'=>['connected'=>true, 'ESSID'=>'Wi-Fi']]);
        }
        $links = json_decode((string) @shell_exec('ip -j addr show up scope global 2>/dev/null'), true);
        foreach (is_array($links) ? $links : [] as $link) {
            $iface = $link['ifname'] ?? '';
            if (!preg_match('/^[a-zA-Z0-9_.-]+$/D', $iface)) continue;
            $base = '/sys/class/net/'.$iface;
            if (!is_link($base.'/device') || is_dir($base.'/wireless') || is_link($base.'/phy80211') ||
                trim((string) @file_get_contents($base.'/type')) !== '1' ||
                trim((string) @file_get_contents($base.'/carrier')) !== '1') continue;
            $ip = '';
            foreach ($link['addr_info'] ?? [] as $addr) {
                if (($addr['scope'] ?? '') !== 'global') continue;
                $ip = $addr['local'] ?? '';
                if (($addr['family'] ?? '') === 'inet') break;
            }
            if (!$ip) continue;
            $speed = (int) @file_get_contents($base.'/speed');
            vbotApiJsonResponse(['success'=>true, 'data'=>[
                'type'=>'ethernet', 'interface'=>$iface, 'ip'=>$ip,
                'speed'=>$speed > 0 ? $speed.' Mb/s' : 'Đã kết nối',
                'duplex'=>trim((string) @file_get_contents($base.'/duplex'))
            ]]);
        }
        vbotApiJsonResponse(['success'=>true, 'data'=>['type'=>'offline']]);
    };
    putenv("LANG=C.UTF-8");
    putenv("LC_ALL=C.UTF-8");
	// Lấy cả interface Wi-Fi lẫn UUID đang kích hoạt trong 1 lệnh nmcli duy nhất (giảm từ 5 xuống 3 fork)
	$wifiInterface = '';
	$activeUuid = '';
	$activeProfiles = (string) shell_exec('LANG=C.UTF-8 LC_ALL=C.UTF-8 nmcli --escape yes -t -f UUID,TYPE,DEVICE connection show --active 2>/dev/null');
	foreach (array_filter(explode("\n", trim($activeProfiles))) as $line) {
		$parts = vbotNmcliSplitTerseLine($line);
		if (in_array($parts[1] ?? '', ['wifi', '802-11-wireless'], true) && !empty($parts[2])) {
			$wifiInterface = $parts[2];
			if (vbotWifiValidUuid($parts[0] ?? '')) {
				$activeUuid = $parts[0];
			}
			break;
		}
	}
	if ($wifiInterface === '') {
		$deviceStatus = (string) shell_exec('LANG=C.UTF-8 LC_ALL=C.UTF-8 nmcli --escape yes -t -f DEVICE,TYPE,STATE device status 2>/dev/null');
		foreach (array_filter(explode("\n", trim($deviceStatus))) as $deviceLine) {
			$deviceParts = vbotNmcliSplitTerseLine($deviceLine);
			if (($deviceParts[1] ?? '') === 'wifi' && ($deviceParts[2] ?? '') === 'connected') {
				$wifiInterface = $deviceParts[0] ?? '';
				break;
			}
		}
	}
	if ($wifiInterface === '') {
		$iwOutput = (string) shell_exec('iw dev 2>/dev/null');
		if (preg_match('/^\s*Interface\s+([^\s]+)\s*$/m', $iwOutput, $interfaceMatch)) {
			$wifiInterface = $interfaceMatch[1];
		}
	}
	if ($wifiInterface === '' || !preg_match('/^[a-zA-Z0-9_.:-]+$/', $wifiInterface)) {
        $dashboardFallback($activeUuid !== '');
		vbotApiJsonResponse([
			'success' => false,
			'message' => 'Không tìm thấy interface Wi-Fi đang hoạt động.',
			'data' => null
		], 404);
	}
	$wifiInfo = (string) @shell_exec('LANG=C.UTF-8 LC_ALL=C.UTF-8 iwconfig ' . escapeshellarg($wifiInterface) . ' 2>&1');
	$iwconfigAvailable = ($wifiInfo !== '' && stripos($wifiInfo, 'not found') === false && stripos($wifiInfo, 'no wireless extensions') === false);
	if (!$iwconfigAvailable) {
		$iwLink = (string) @shell_exec('LANG=C.UTF-8 LC_ALL=C.UTF-8 iw dev ' . escapeshellarg($wifiInterface) . ' link 2>&1');
		if (trim($iwLink) === '' || stripos($iwLink, 'not found') !== false) {
            $dashboardFallback($activeUuid !== '');
			vbotApiJsonResponse([
				'success' => false,
				'message' => 'Không thể đọc thông tin Wi-Fi bằng iwconfig hoặc iw.',
				'data' => null
			], 502);
		}
		$wifiData = ['interface' => $wifiInterface];
		preg_match('/SSID:\s*(.+)/', $iwLink, $essidM);
		preg_match('/freq:\s*(\d+)/', $iwLink, $freqM);
		preg_match('/Connected to\s+([0-9a-fA-F:]{17})/', $iwLink, $apM);
		preg_match('/tx bitrate:\s*([\d.]+)\s*MBit\/s/i', $iwLink, $bitM);
		preg_match('/signal:\s*(-?\d+)\s*dBm/i', $iwLink, $sigM);
		$wifiData['ESSID'] = isset($essidM[1]) ? trim($essidM[1]) : 'N/A';
		$wifiData['Frequency'] = isset($freqM[1]) ? round(((float)$freqM[1]) / 1000.0, 3) . ' GHz' : 'N/A';
		$wifiData['Access_Point'] = isset($apM[1]) ? strtoupper($apM[1]) : 'N/A';
		$wifiData['Bit_Rate'] = isset($bitM[1]) ? $bitM[1] . ' Mb/s' : 'N/A';
		$wifiData['Tx_Power'] = 'N/A';
		$wifiData['Retry_Short_Limit'] = 'N/A';
		$wifiData['RTS_Threshold'] = 'N/A';
		$wifiData['Fragment_Threshold'] = 'N/A';
		$wifiData['Power_Management'] = 'N/A';
		$wifiData['Link_Quality'] = 'N/A';
		$wifiData['Signal_Level'] = isset($sigM[1]) ? $sigM[1] . ' dBm' : 'N/A';
		$wifiData['Rx_Invalid_Nwid'] = '0';
		$wifiData['Rx_Invalid_Crypt'] = '0';
		$wifiData['Rx_Invalid_Frag'] = '0';
		$wifiData['Tx_Excessive_Retries'] = '0';
		$wifiData['Invalid_Misc'] = '0';
		$wifiData['Missed_Beacon'] = '0';
	} else {
    $wifiData = [];
	$wifiData['interface'] = $wifiInterface;
    preg_match('/ESSID:"([^"]+)"/', $wifiInfo, $essidMatches);
    preg_match('/Frequency:([\d\.]+)\sGHz/', $wifiInfo, $frequencyMatches);
    preg_match('/Access Point: ([0-9A-Fa-f:]{17})/', $wifiInfo, $accessPointMatches);
    preg_match('/Bit Rate=([\d.]+) Mb\/s/', $wifiInfo, $bitRateMatches);
    preg_match('/Tx-Power=([\d.]+) dBm/', $wifiInfo, $txPowerMatches);
    preg_match('/Retry short limit:(\d+)/', $wifiInfo, $retryLimitMatches);
    preg_match('/RTS thr:(\S+)/', $wifiInfo, $rtsThrMatches);
    preg_match('/Fragment thr:(\S+)/', $wifiInfo, $fragThrMatches);
    preg_match('/Power Management:(\S+)/', $wifiInfo, $powerMgmtMatches);
    preg_match('/Link Quality=(\d+\/\d+)/', $wifiInfo, $linkQualityMatches);
    preg_match('/Signal level=(-?\d+) dBm/', $wifiInfo, $signalLevelMatches);
    preg_match('/Rx invalid nwid:(\d+)/', $wifiInfo, $rxInvalidNwidMatches);
    preg_match('/Rx invalid crypt:(\d+)/', $wifiInfo, $rxInvalidCryptMatches);
    preg_match('/Rx invalid frag:(\d+)/', $wifiInfo, $rxInvalidFragMatches);
    preg_match('/Tx excessive retries:(\d+)/', $wifiInfo, $txExcessiveRetriesMatches);
    preg_match('/Invalid misc:(\d+)/', $wifiInfo, $invalidMiscMatches);
    preg_match('/Missed beacon:(\d+)/', $wifiInfo, $missedBeaconMatches);
    //Lưu kết quả vào mảng
    $wifiData['ESSID'] = isset($essidMatches[1]) ? $essidMatches[1] : 'N/A';
    $wifiData['Frequency'] = isset($frequencyMatches[1]) ? $frequencyMatches[1] . ' GHz' : 'N/A';
    $wifiData['Access_Point'] = isset($accessPointMatches[1]) ? $accessPointMatches[1] : 'N/A';
    $wifiData['Bit_Rate'] = isset($bitRateMatches[1]) ? $bitRateMatches[1] . ' Mb/s' : 'N/A';
    $wifiData['Tx_Power'] = isset($txPowerMatches[1]) ? $txPowerMatches[1] . ' dBm' : 'N/A';
    $wifiData['Retry_Short_Limit'] = isset($retryLimitMatches[1]) ? $retryLimitMatches[1] : 'N/A';
    $wifiData['RTS_Threshold'] = isset($rtsThrMatches[1]) ? $rtsThrMatches[1] : 'N/A';
    $wifiData['Fragment_Threshold'] = isset($fragThrMatches[1]) ? $fragThrMatches[1] : 'N/A';
    $wifiData['Power_Management'] = isset($powerMgmtMatches[1]) ? $powerMgmtMatches[1] : 'N/A';
    $wifiData['Link_Quality'] = isset($linkQualityMatches[1]) ? $linkQualityMatches[1] : 'N/A';
    $wifiData['Signal_Level'] = isset($signalLevelMatches[1]) ? $signalLevelMatches[1] . ' dBm' : 'N/A';
    $wifiData['Rx_Invalid_Nwid'] = isset($rxInvalidNwidMatches[1]) ? $rxInvalidNwidMatches[1] : 'N/A';
    $wifiData['Rx_Invalid_Crypt'] = isset($rxInvalidCryptMatches[1]) ? $rxInvalidCryptMatches[1] : 'N/A';
    $wifiData['Rx_Invalid_Frag'] = isset($rxInvalidFragMatches[1]) ? $rxInvalidFragMatches[1] : 'N/A';
    $wifiData['Tx_Excessive_Retries'] = isset($txExcessiveRetriesMatches[1]) ? $txExcessiveRetriesMatches[1] : 'N/A';
    $wifiData['Invalid_Misc'] = isset($invalidMiscMatches[1]) ? $invalidMiscMatches[1] : 'N/A';
    $wifiData['Missed_Beacon'] = isset($missedBeaconMatches[1]) ? $missedBeaconMatches[1] : 'N/A';
    }
    $wifiData['uuid'] = $activeUuid;
    $wifiData['connected'] = $activeUuid !== '' ||
        (bool)preg_match('/^[0-9a-f]{2}(:[0-9a-f]{2}){5}$/i', $wifiData['Access_Point'] ?? '');
    if (!$wifiData['connected']) $dashboardFallback(false);
    $net = networkInfo($activeUuid ?: null);
    if ($activeUuid !== '' && !empty($net['ssid'])) {
        $wifiData['ESSID'] = $net['ssid'];
    }
	$wifiData['DHCP_Mode'] = $net['ipMode'];
	$wifiData['IP'] = $net['ip'];
	$wifiData['DNS'] =  $net['dns'];
	$wifiData['DNS_Mode'] =  $net['dnsSource'];
	$wifiData['Gateway'] = $net['gateway'];
	$wifiData['Gateway_Mode'] = $net['gatewaySource'];
    vbotApiJsonResponse([
        'success' => true,
        'message' => 'Dữ liệu đã được lấy thành công.',
        'data' => $wifiData
    ]);
}

#Đặt IP Tĩnh
// IP/DNS/preferences/apply handled by Wifi_Profile.php.
