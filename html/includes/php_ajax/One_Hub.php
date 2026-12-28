<?php
require_once __DIR__.'/Api_Helpers.php';
vbotApiInitialize(['POST']);
$VBot_Config_Read_Only=true;
include __DIR__.'/../../Configuration.php';
if (session_status()!==PHP_SESSION_ACTIVE) session_start();
if (!empty($Config['contact_info']['user_login']['active']) && (empty($_SESSION['user_login']) || (isset($_SESSION['user_login']['login_time']) && time()-$_SESSION['user_login']['login_time']>43200)))
    vbotApiJsonResponse(['success'=>false,'message'=>'Bạn cần đăng nhập WebUI'],401);
vbotApiVerifyCsrf();
session_write_close();
header('Cache-Control: no-store');
try {
    $payload=$_POST['payload']??'';
    if (!is_string($payload) || strlen($payload)>12000) throw new RuntimeException('Dữ liệu không hợp lệ');
    $data=json_decode($payload,true);
    if (!is_array($data) || !is_string($data['action']??null)) throw new RuntimeException('Invalid request');
    if ($data['action']==='bundled_version') {
        $path=dirname(__DIR__,3).'/resource/vbot_one_hub/hub-release.json';
        $raw=is_readable($path) ? file_get_contents($path,false,null,0,4097) : false;
        if ($raw===false) throw new RuntimeException('Không đọc được resource/vbot_one_hub/hub-release.json');
        $manifest=strlen($raw)<=4096 ? json_decode($raw,true) : null;
        if (($manifest['product']??null)!=='VBot One Hub' ||
            !is_string($manifest['version']??null) || trim($manifest['version'])==='' ||
            !is_string($manifest['release']??null) || trim($manifest['release'])==='' ||
            !is_string($manifest['sha256']??null) || !preg_match('/^[a-f0-9]{64}$/D',$manifest['sha256']))
            throw new RuntimeException('Thông tin firmware Hub không hợp lệ.');
        vbotApiJsonResponse(['success'=>true,'data'=>$manifest]);
    }
    if (in_array($data['action'], ['check_release','install_release'], true)) {
        // Resolve on both requests. Never accept a tag or download URL from the browser.
        $repo='marion001/RP2040-VBot-One-Hub-USB';
        $github=curl_init('https://api.github.com/repos/'.$repo.'/releases/latest');
        curl_setopt_array($github,[CURLOPT_RETURNTRANSFER=>true, CURLOPT_CONNECTTIMEOUT=>25,
            CURLOPT_TIMEOUT=>32, CURLOPT_USERAGENT=>'VBot-One-Hub-WebUI',
            CURLOPT_HTTPHEADER=>['Accept: application/vnd.github+json','Cache-Control: no-cache']]);
        $release=json_decode((string)curl_exec($github),true);
        $code=curl_getinfo($github,CURLINFO_HTTP_CODE);
        $networkError=curl_errno($github);
        curl_close($github);
        if ($networkError===CURLE_COULDNT_RESOLVE_HOST)
            throw new RuntimeException('Không phân giải được api.github.com. Kiểm tra DNS trên loa.');
        if ($networkError===CURLE_OPERATION_TIMEDOUT)
            throw new RuntimeException('Quá thời gian kết nối GitHub. Kiểm tra DNS và Internet trên loa rồi thử lại.');
        $tag=$release['tag_name']??'';
        if ($code!==200 || !is_string($tag) || $tag==='local' ||
            !preg_match('~^(?:[a-zA-Z0-9][a-zA-Z0-9_.-]{0,63}|[0-9]{2}/[0-9]{2}/[0-9]{4})$~D',$tag))
            throw new RuntimeException('Không lấy được bản phát hành GitHub mới nhất (HTTP '.$code.').');
        $assets=array_column($release['assets']??[], 'name');
        $missing=array_diff(['hub-release.json','hub-release.sig','VBot_Assistant_One_Hub.uf2'],$assets);
        $issues=[];
        // Missing release assets: verify the files from the exact Git tag instead.
        if (!is_readable('/etc/vbot-one-hub/release.pub'))
            $issues[]='Chưa đọc được khóa công khai /etc/vbot-one-hub/release.pub.';
        if ($issues) {
            if ($data['action']==='install_release') throw new RuntimeException(implode(' ', $issues));
            // Read-only preview. Never give older clients a digest they can submit for installation.
            $url=in_array('hub-release.json',$assets,true)
                ? 'https://github.com/'.$repo.'/releases/download/'.rawurlencode($tag).'/hub-release.json'
                : 'https://raw.githubusercontent.com/'.$repo.'/refs/tags/'.$tag.'/hub-release.json';
            $preview=curl_init($url);
            curl_setopt_array($preview,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>25,
                CURLOPT_TIMEOUT=>32,CURLOPT_FOLLOWLOCATION=>true,CURLOPT_MAXREDIRS=>3,
                CURLOPT_REDIR_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_USERAGENT=>'VBot-One-Hub-WebUI']);
            $raw=curl_exec($preview);
            $code=curl_getinfo($preview,CURLINFO_HTTP_CODE);
            curl_close($preview);
            $meta=is_string($raw) && strlen($raw)<=4096 ? json_decode($raw,true) : null;
            if ($code!==200 || ($meta['product']??null)!=='VBot One Hub' ||
                !is_string($meta['version']??null) || !trim($meta['version']) ||
                !is_string($meta['release']??null) || !trim($meta['release']) ||
                !is_string($meta['sha256']??null) || !preg_match('/^[a-f0-9]{64}$/D',$meta['sha256']))
                throw new RuntimeException('Không đọc được thông tin firmware từ tag GitHub '.$tag.' (HTTP '.$code.').');
            vbotApiJsonResponse(['success'=>true,'data'=>['github_tag'=>$tag,'version'=>$meta['version'],
                'release'=>$meta['release'],'verified'=>false,'notice'=>implode(' ', $issues)]]);
        }
        if ($data['action']==='install_release' && ($data['checked_tag']??null)!==$tag)
            throw new RuntimeException('Bản GitHub đã thay đổi. Hãy kiểm tra lại.');
        $data['tag']=($missing?'hub-tag:':'hub:').$tag;
    }
    if (in_array($data['action'], ['watch','status'], true)) $data['levels']=($data['levels']??false)===true;
    // Decide before sending the request. Never replay a write after a timeout.
    $socket='/run/vbot-one-hub/control.sock';
    $standalone=false;
    if (file_exists($socket)) {
        $lease=@fopen('/run/vbot-one-hub/runtime.lock','r');
        $standalone=empty($Config['api']['active']) || ($lease && flock($lease,LOCK_SH|LOCK_NB));
        if ($lease) fclose($lease);
        if ($data['action']==='install_release' && ($data['pause_vbot']??false)===true) $standalone=true;
    }
    $port=$standalone ? 80 : (int)$Port_API;
    if ($port<1 || $port>65535) throw new RuntimeException('Cổng API không hợp lệ');
    $headers=['Content-Type: application/json'];
    if (!$standalone && !empty($Config['api']['auth']['active'])) $headers[]='VBot-API-Key: '.($Config['api']['auth']['api_key']??'');
    $curl=curl_init('http://127.0.0.1:'.$port.'/one-hub');
    if ($standalone && !curl_setopt($curl,CURLOPT_UNIX_SOCKET_PATH,$socket)) throw new RuntimeException('Hub socket unavailable');
    curl_setopt_array($curl,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode($data),CURLOPT_HTTPHEADER=>$headers,
        CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>2,CURLOPT_TIMEOUT=>$data['action']==='install_release'?180:100,CURLOPT_PROXY=>'',CURLOPT_FOLLOWLOCATION=>false]);
    if ($data['action']==='watch') {
        // Relay only a successful SSE response. Release the PHP session for commands.
        $started=false;
        curl_setopt_array($curl, [
            CURLOPT_TIMEOUT=>55,
            CURLOPT_RETURNTRANSFER=>false,
            CURLOPT_WRITEFUNCTION=>static function($ch,$chunk) use (&$started) {
                if (!$started) {
                    if (curl_getinfo($ch,CURLINFO_HTTP_CODE)!==200 ||
                        stripos((string)curl_getinfo($ch,CURLINFO_CONTENT_TYPE),'text/event-stream')!==0) return 0;
                    @ini_set('zlib.output_compression','0');
                    while (ob_get_level()>0 && @ob_end_clean()) {}
                    header('Content-Type: text/event-stream');
                    header('X-Accel-Buffering: no');
                    header('Cache-Control: no-store, no-transform');
                    $started=true;
                }
                echo $chunk;
                flush();
                return connection_aborted() ? 0 : strlen($chunk);
            }
        ]);
        curl_exec($curl);
        curl_close($curl);
        if (!$started) vbotApiJsonResponse(['success'=>false,'message'=>'Hub stream unavailable'],502);
        exit;
    }
    $body=curl_exec($curl);
    $status=curl_getinfo($curl,CURLINFO_HTTP_CODE);
    curl_close($curl);
    $result=is_string($body)?json_decode($body,true):null;
    if (!is_array($result) || !isset($result['success'])) throw new RuntimeException($standalone
        ? 'Không kết nối được dịch vụ vbot-one-hub-web. Kiểm tra trạng thái dịch vụ trong FAQ.'
        : 'API VBot chưa hoạt động. Cài dịch vụ VBot One Hub - USB theo FAQ để dùng khi VBot dừng.');
    if (($result['message']??'')==='Missing /etc/vbot-one-hub/release.pub')
        $result['message']='VBot không đọc được khóa công khai /etc/vbot-one-hub/release.pub. Kiểm tra tệp và quyền đọc của tài khoản chạy VBot.';
    if ($data['action']==='check_release' && $result['success']) {
        $result['data']['github_tag']=$tag;
        $result['data']['verified']=true;
        $result['data']['github_source']=$missing?'tag':'assets';
    }
    vbotApiJsonResponse($result,$status>=200 && $status<=599?$status:502);
} catch (Throwable $error) {
    vbotApiJsonResponse(['success'=>false,'message'=>$error->getMessage()],502);
}
