<?php
require_once __DIR__.'/Api_Helpers.php';
vbotApiInitialize(['GET'],false);
$VBot_Config_Read_Only = true;
require __DIR__.'/../../Configuration.php';
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (!empty($Config['contact_info']['user_login']['active']) && !vbotWebSessionValid())
    vbotApiJsonResponse(['success'=>false,'message'=>'Bạn cần đăng nhập WebUI'],401);

session_write_close();

$mode=$_GET['mode']??'';
if (!in_array($mode,['services','update','runtime'],true)) exit;
header('Content-Type: text/event-stream');
header('Cache-Control: no-store');
header('X-Accel-Buffering: no');
while(ob_get_level() && @ob_end_clean()) {}
echo "retry: 3000\n\n";
function snapshotFile($name) {
    $file=dirname(__DIR__,3).'/'.$name;
    if(is_link($file)||!is_readable($file)) return [];
    $data=json_decode((string)@file_get_contents($file,false,null,0,8192),true);
    return is_array($data)?$data:[];
}
function runtimeSample($config) {
    $c=curl_init('http://127.0.0.1:'.(int)($config['api']['port']??5002).'/runtime/diagnostics');
    curl_setopt_array($c,[CURLOPT_PROXY=>'',CURLOPT_TIMEOUT=>3,CURLOPT_RETURNTRANSFER=>true,
        CURLOPT_HTTPHEADER=>empty($config['api']['auth']['active'])?[]:['VBot-API-Key: '.($config['api']['auth']['api_key']??'')]]);
    $body=curl_exec($c);
    $ok=curl_getinfo($c,CURLINFO_HTTP_CODE)==200;
    curl_close($c);
    return $ok ? json_decode($body,true) : null;
}
$end=microtime(true)+23;
do {
    if($mode==='update'){
        $p=snapshotFile('.vbot_update_progress.json');
        $r=snapshotFile('.vbot_update_result.json');
        $done=($r['finished_at']??0)>=($p['at']??0);
        $out=['stage'=>$done?($r['status']??'idle'):($p['stage']??'idle'),
              'percent'=>$done?null:($p['percent']??null),'at'=>$done?($r['finished_at']??0):$p['at']];
        $delay=1;
        if($out['stage']==='idle'){ $delay=3; }
        elseif($done || in_array($out['stage'],['success','error','restored'],true)){
            $restart=$done?($r['restart_required']??null):($p['restart_required']??null);
            $out['restart_required']=$restart;
            if ($restart === true) {
            $out['api']=false;
            $port=(int)($Config['api']['port']??5002);
            if ($port>0 && $port<=65535) {
                $socket=@fsockopen('127.0.0.1',$port,$code,$message,0.4);
                if($socket){$out['api']=true;fclose($socket);}
            }
            }
            $delay=3;
        }
    } elseif($mode==='services'){
        $out=[];
        $units=['apache2','bluetooth','mosquitto','shairport-sync','bluealsa','vbot-multiroom'];
        $lines=[];
        if(function_exists('exec')) exec('timeout 2 systemctl is-active '.implode(' ',$units).' 2>/dev/null',$lines);
        foreach($units as $i=>$name) $out[$name]=$lines[$i]??'unknown';
        $out['VBot API']=runtimeSample($Config)?'active':'unknown';
        $delay=10;
    } else {
        $out=runtimeSample($Config);
        $delay=5;
    }
    echo 'data: '.json_encode($out,JSON_INVALID_UTF8_SUBSTITUTE)."\n\n";
    flush();
    if(connection_aborted()||microtime(true)+$delay>=$end) break;
    sleep($delay);
} while(true);
