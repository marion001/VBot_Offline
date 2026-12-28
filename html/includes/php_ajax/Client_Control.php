<?php
require_once __DIR__.'/Api_Helpers.php';
vbotApiInitialize(['POST']);
$VBot_Config_Read_Only=true;
include __DIR__.'/../../Configuration.php';
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (!empty($Config['contact_info']['user_login']['active']) &&
    !vbotWebSessionValid())
    vbotApiJsonResponse(['success'=>false,'message'=>'Bạn cần đăng nhập WebUI.'],401);
vbotApiVerifyCsrf();
session_write_close();
header('Cache-Control: no-store');
try {
    $raw=$_POST['payload']??'';
    if (!is_string($raw) || strlen($raw)>8000) throw new RuntimeException('Yêu cầu quá dài.');
    $data=json_decode($raw,true);
    if (!is_array($data) || !is_string($data['action']??null)) throw new RuntimeException('Yêu cầu không hợp lệ.');
    if(empty($Config['api']['active'])) throw new RuntimeException('Hãy bật API VBot.');
    $port=(int)$Port_API;
    if ($port<1 || $port>65535) throw new RuntimeException('Kiểm tra cổng API.');
    $headers=['Content-Type: application/json'];
    if (!empty($Config['api']['auth']['active'])) $headers[]='VBot-API-Key: '.($Config['api']['auth']['api_key']??'');
    $curl=curl_init('http://127.0.0.1:'.$port.'/socket_clients');
    curl_setopt_array($curl,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$raw,CURLOPT_HTTPHEADER=>$headers,
        CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>2,CURLOPT_TIMEOUT=>33,CURLOPT_PROXY=>'']);
    $result=json_decode((string)curl_exec($curl),true);
    curl_close($curl);
    if(!is_array($result)) throw new RuntimeException('Chưa kết nối được API điều khiển loa.');
    vbotApiJsonResponse($result);
} catch(Throwable $e) {
    vbotApiJsonResponse(['success'=>false,'message'=>$e instanceof RuntimeException?$e->getMessage():'Không điều khiển được loa.'],409);
}
