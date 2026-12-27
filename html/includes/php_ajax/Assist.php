<?php
require_once __DIR__.'/Api_Helpers.php';
vbotApiInitialize(['POST']);
$VBot_Config_Read_Only = true;
require __DIR__.'/../../Configuration.php';
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (!empty($Config['contact_info']['user_login']['active']) && (empty($_SESSION['user_login']) ||
    (isset($_SESSION['user_login']['login_time']) && time()-$_SESSION['user_login']['login_time']>43200)))
    vbotApiJsonResponse(['success'=>false,'message'=>'Bạn cần đăng nhập WebUI'],401);
vbotApiVerifyCsrf();
session_write_close();
$agents = isset($_POST['agents']);
$test = $agents || isset($_POST['text']);
$route = $test ? 'assist-test' : 'ws-diagnostics';
$headers = ['VBot-API-Key: '.($Config['api']['auth']['api_key'] ?? '')];
$ch = curl_init('http://127.0.0.1:'.intval($Config['api']['port']).'/home-assistant/'.$route);
if ($test) {
    $key = trim((string)($Config['home_assistant']['long_token'] ?? ''));
    if (!$key || (!$agents && (!is_string($_POST['text']) || strlen($_POST['text'])>2000)))
        vbotApiJsonResponse(['success'=>false,'message'=>'Kiểm tra token Home Assistant và câu lệnh.'],400);
    $payload = $agents ? ['op'=>'agents'] : ['text'=>$_POST['text']];
    if (!$agents && is_string($_POST['chat'] ?? null) && preg_match('/^[a-f0-9]{32}$/D', $_POST['chat']))
        $payload['chat'] = $_POST['chat'];
    $body = json_encode($payload,JSON_UNESCAPED_UNICODE);
    $stamp = time();
    $headers[] = 'Content-Type: application/json';
    $headers[] = 'X-Assist-Time: '.$stamp;
    $headers[] = 'X-Assist-Signature: '.hash_hmac('sha256',$stamp.'.'.$body,$key);
    curl_setopt($ch,CURLOPT_POSTFIELDS,$body);
}
curl_setopt_array($ch,[CURLOPT_HTTPHEADER=>$headers,CURLOPT_RETURNTRANSFER=>true,
    CURLOPT_CONNECTTIMEOUT=>2,CURLOPT_TIMEOUT=>$test ? 21 : 4,CURLOPT_PROXY=>'']);
$reply = json_decode((string)curl_exec($ch),true);
curl_close($ch);
if (empty($reply['success']) || !is_array($reply['data'] ?? null))
    vbotApiJsonResponse(['success'=>false,'message'=>$reply['message'] ?? 'Không xác nhận được kết quả. Kiểm tra VBot và WebSocket.'],502);
$fields = $agents ? ['agents'] : ($test ? ['message','status','latency_ms'] : ['connected','enabled','assist']);
vbotApiJsonResponse(['success'=>true,'data'=>array_intersect_key($reply['data'],array_flip($fields))]);
