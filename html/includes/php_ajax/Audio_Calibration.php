<?php
require_once __DIR__.'/Api_Helpers.php';
vbotApiInitialize(['POST']);
$VBot_Config_Read_Only = true;
require __DIR__.'/../../Configuration.php';
require_once __DIR__.'/../AudioDevices.php';
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (!empty($Config['contact_info']['user_login']['active']) && (empty($_SESSION['user_login']) ||
    (isset($_SESSION['user_login']['login_time']) && time()-$_SESSION['user_login']['login_time']>43200)))
    vbotApiJsonResponse(['success'=>false,'message'=>'Bạn cần đăng nhập WebUI'],401);
vbotApiVerifyCsrf();
session_write_close();
try {
    $mode = $_POST['mode'] ?? '';
    if (!in_array($mode,['measure','reset'],true)) throw new RuntimeException('Thao tác không hợp lệ.');
    $args = ['/usr/bin/timeout','15','/usr/bin/python3','-B',dirname(__DIR__,3).'/resource/tools/audio_calibration.py',$mode];
    foreach (['capture','playback'] as $dir) {
        $name = $_POST[$dir] ?? '';
        if (!is_string($name) || ($name !== '' && !isset(vbotAudioChoices($dir)[$name])))
            throw new RuntimeException('Thiết bị đã thay đổi. Hãy tải lại trang.');
        $args[] = $name;
    }
    $ssh = function_exists('ssh2_connect') ? @ssh2_connect('127.0.0.1',(int)$ssh_port) : false;
    if (!$ssh || !@ssh2_auth_password($ssh,$ssh_user,$ssh_password))
        throw new RuntimeException('Không đăng nhập được SSH nội bộ.');
    $stream = @ssh2_exec($ssh,implode(' ',array_map('escapeshellarg',$args)));
    if (!$stream) throw new RuntimeException('Không chạy được công cụ âm thanh.');
    // Nonblocking ssh2 can return false before the first sample is available.
    // The remote timeout bounds the measurement even if ALSA stalls.
    stream_set_blocking($stream,true);
    stream_set_timeout($stream,18);
    $raw = stream_get_contents($stream,8192);
    fclose($stream);
    $result = json_decode($raw,true);
    if (!isset($result['success'])) throw new RuntimeException('Không nhận được kết quả. Kiểm tra ALSA và quyền truy cập.');
    vbotApiJsonResponse($result);
} catch (Throwable $error) {
    vbotApiJsonResponse(['success'=>false,'message'=>$error->getMessage()],502);
}
