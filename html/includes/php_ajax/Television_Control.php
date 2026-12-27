<?php
require_once __DIR__.'/Api_Helpers.php';
vbotApiInitialize(['POST']);
$VBot_Config_Read_Only=true;
include __DIR__.'/../../Configuration.php';
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (!empty($Config['contact_info']['user_login']['active']) &&
    (empty($_SESSION['user_login']) || time()-($_SESSION['user_login']['login_time']??time())>43200))
    vbotApiJsonResponse(['success'=>false,'message'=>'Bạn cần đăng nhập WebUI.'],401);
vbotApiVerifyCsrf();
session_write_close();
header('Cache-Control: no-store');
try {
    $raw=$_POST['payload']??'';
    if (!is_string($raw) || strlen($raw)>8000) throw new RuntimeException('Yêu cầu quá dài.');
    $data=json_decode($raw,true);
    if (!is_array($data) || !is_string($data['action']??null)) throw new RuntimeException('Yêu cầu không hợp lệ.');
    $fallback=empty($Config['api']['active']);
    if (!$fallback) {
        $port=(int)$Port_API;
        if ($port<1 || $port>65535) throw new RuntimeException('Kiểm tra cổng API.');
        $headers=['Content-Type: application/json'];
        if (!empty($Config['api']['auth']['active'])) $headers[]='VBot-API-Key: '.($Config['api']['auth']['api_key']??'');
        $curl=curl_init('http://127.0.0.1:'.$port.'/television');
        curl_setopt_array($curl,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$raw,CURLOPT_HTTPHEADER=>$headers,
            CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>2,CURLOPT_TIMEOUT=>60,CURLOPT_PROXY=>'']);
        $result=curl_exec($curl);
        $fallback=curl_errno($curl)===CURLE_COULDNT_CONNECT;
        curl_close($curl);
    }
    // Chỉ chạy CLI nếu chưa gửi được yêu cầu. Không lặp lệnh khi API bị timeout.
    if ($fallback) {
        if ($data['action']==='pin' || ($data['action']==='pair' && ($data['protocol']??'')==='android_tv'))
            throw new RuntimeException('Bật VBot và API để ghép mã Android TV. Lệnh thông thường vẫn dùng được qua CLI.');
        if (!function_exists('ssh2_connect')) throw new RuntimeException('Cần PHP SSH2 khi VBot dừng.');
        $ssh=@ssh2_connect('127.0.0.1',(int)$ssh_port);
        if (!$ssh || !@ssh2_auth_password($ssh,$ssh_user,$ssh_password)) throw new RuntimeException('Kiểm tra SSH nội bộ trong cấu hình VBot.');
        $file=dirname(__DIR__,3).'/resource/television/television_cli.py';
        $stream=@ssh2_exec($ssh,'timeout 65 python3 -B '.escapeshellarg($file));
        if (!$stream) throw new RuntimeException('Không mở được CLI.');
        stream_set_blocking($stream,true);
        stream_set_timeout($stream,66);
        $line=json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)."\n";
        if (fwrite($stream,$line)!==strlen($line)) throw new RuntimeException('Không gửi được yêu cầu CLI.');
        $result=stream_get_contents($stream,524288);
        fclose($stream);
    }
    $reply=json_decode((string)$result,true);
    if (!is_array($reply) || !isset($reply['success'])) throw new RuntimeException('Không xác nhận được phản hồi TV. Kiểm tra trước khi gửi lại.');
    $reply['transport']=$fallback?'CLI':'API';
    vbotApiJsonResponse($reply);
} catch (Throwable $e) {
    vbotApiJsonResponse(['success'=>false,'message'=>$e instanceof RuntimeException?$e->getMessage():'Không kết nối được Television.'],409);
}
