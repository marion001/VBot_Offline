<?php
require_once __DIR__.'/Api_Helpers.php'; @setlocale(LC_CTYPE, 'C.UTF-8', 'en_US.UTF-8', 'vi_VN.UTF-8');
vbotApiInitialize(['POST']);
include __DIR__.'/../../Configuration.php';
if (session_status()!==PHP_SESSION_ACTIVE) session_start();
if (!empty($Config['contact_info']['user_login']['active']) && (empty($_SESSION['user_login']) || (isset($_SESSION['user_login']['login_time']) && time()-$_SESSION['user_login']['login_time']>43200)))
    vbotApiJsonResponse(['success'=>false,'message'=>'Bạn cần đăng nhập WebUI'],401);
vbotApiVerifyCsrf(true);
session_write_close();
try {
    $action=$_POST['action']??'';
    if (!is_string($action) || !in_array($action,['input_connection_limit','connection_limit','key_list','key_learn','key_save','key_delete','voice_bindings_get','voice_binding_save','voice_binding_delete','voice_backup_list','voice_backup_create','voice_backup_read','voice_backup_restore','voice_backup_delete','voice_import_json','status','scan','install','pair','connect','select','disconnect','device_disconnect','sink_connect','sink_disconnect','forget','local','autoconnect'],true)) throw new InvalidArgumentException('Thao tác không hợp lệ');
    $vbotRoot=rtrim($VBot_Offline,'/\\');
    $isArm64=vbotIsArm64();
    $arm64BtBin=$vbotRoot.'/resource/bluetooth/bin/arm64/vbot-bt-source-watch';
    $rustBtBin=($isArm64 && is_file($arm64BtBin)) ? $arm64BtBin : ($vbotRoot.'/resource/bluetooth/bin/vbot-bt-source-watch');
    if ($action === 'status') {
        $command=['/usr/bin/python3',$vbotRoot.'/resource/bluetooth/source_manager.py','status'];
    } elseif (in_array($action,['connect','select','disconnect','device_disconnect','sink_connect','sink_disconnect','local','autoconnect'],true) && is_file($rustBtBin) && is_executable($rustBtBin)) {
        $command=['sudo','-n',$rustBtBin,$action,'--root='.$vbotRoot];
    } else {
        $command=['sudo','-n','python3',$vbotRoot.'/resource/bluetooth/source_manager.py',$action];
    }
    if (in_array($action,['voice_bindings_get','voice_binding_save','voice_binding_delete','voice_backup_list','voice_backup_create','voice_backup_read','voice_backup_restore','voice_backup_delete','voice_import_json'],true)) {
        $subMap=[
            'voice_bindings_get'=>'get_bindings',
            'voice_binding_save'=>'save_device',
            'voice_binding_delete'=>'delete_device',
            'voice_backup_list'=>'backup_list',
            'voice_backup_create'=>'backup_create',
            'voice_backup_read'=>'backup_read',
            'voice_backup_restore'=>'backup_restore',
            'voice_backup_delete'=>'backup_delete',
            'voice_import_json'=>'import_json',
        ];
        $command=['sudo','-n','python3',rtrim($VBot_Offline,'/\\').'/resource/bluetooth/voice_control.py',$subMap[$action]];
        if ($action==='voice_binding_save') {
            $rawPayload=$_POST['payload']??'';
            if (!is_string($rawPayload) || strlen($rawPayload)>8192) throw new InvalidArgumentException('Dữ liệu cấu hình câu lệnh Bluetooth không hợp lệ');
            $decoded=json_decode($rawPayload,true);
            if (!is_array($decoded)) throw new InvalidArgumentException('JSON cấu hình câu lệnh Bluetooth không hợp lệ');
            $mac=strtoupper(trim((string)($decoded['mac']??'')));
            if (!preg_match('/^(?:[0-9A-F]{2}:){5}[0-9A-F]{2}$/D',$mac)) throw new InvalidArgumentException('Vui lòng chọn thiết bị Bluetooth hợp lệ');
            $name=trim((string)($decoded['name']??''));
            if (function_exists('mb_substr')) $name=mb_substr($name,0,120,'UTF-8');
            elseif (strlen($name)>240) $name=substr($name,0,240);
            $role=strtolower(trim((string)($decoded['role']??'')));
            if (!in_array($role,['','output','input','auto'],true)) $role='auto';
            $cleanMultilinePhrase=static function(string $raw): string {
                $lines=preg_split('/\r\n|\r|\n/',$raw);
                $out=[];
                foreach (is_array($lines)?$lines:[] as $line) {
                    $norm=preg_replace('/[ \t]+/u',' ',$line);
                    $trimmed=trim($norm===null?$line:$norm);
                    if ($trimmed!=='') $out[]=$trimmed;
                }
                return implode("\n",$out);
            };
            $connPhrase=$cleanMultilinePhrase((string)($decoded['connect_phrase']??''));
            $discPhrase=$cleanMultilinePhrase((string)($decoded['disconnect_phrase']??''));
            $connLen=function_exists('mb_strlen')?mb_strlen($connPhrase,'UTF-8'):strlen($connPhrase);
            $discLen=function_exists('mb_strlen')?mb_strlen($discPhrase,'UTF-8'):strlen($discPhrase);
            if ($connLen>500 || $discLen>500) throw new InvalidArgumentException('Câu lệnh Bluetooth tối đa 500 ký tự');
            $connActive=!empty($decoded['connect_active']);
            $discActive=!empty($decoded['disconnect_active']);
            if ($connActive && $connPhrase==='') throw new InvalidArgumentException('Vui lòng nhập câu lệnh kết nối khi bật Kích hoạt');
            if ($discActive && $discPhrase==='') throw new InvalidArgumentException('Vui lòng nhập câu lệnh ngắt kết nối khi bật Kích hoạt');
            if ($connPhrase==='' && $discPhrase==='') throw new InvalidArgumentException('Vui lòng nhập ít nhất một câu lệnh kết nối hoặc ngắt kết nối');
            $clean=[
                'mac'=>$mac,
                'name'=>$name,
                'role'=>$role,
                'connect_active'=>$connActive,
                'connect_phrase'=>$connPhrase,
                'disconnect_active'=>$discActive,
                'disconnect_phrase'=>$discPhrase,
            ];
            $encodedClean=json_encode($clean,JSON_UNESCAPED_UNICODE);
            if ($encodedClean===false) throw new InvalidArgumentException('Không thể mã hóa dữ liệu câu lệnh Bluetooth UTF-8');
            $command[]='--payload-b64='.base64_encode($encodedClean);
            $origMac=strtoupper(trim((string)($_POST['original_mac']??'')));
            if ($origMac!=='' && preg_match('/^(?:[0-9A-F]{2}:){5}[0-9A-F]{2}$/D',$origMac)) {
                $command[]='--original-mac='.$origMac;
            }
        } elseif ($action==='voice_binding_delete') {
            $mac=strtoupper(trim((string)($_POST['mac']??'')));
            if (!preg_match('/^(?:[0-9A-F]{2}:){5}[0-9A-F]{2}$/D',$mac)) throw new InvalidArgumentException('Địa chỉ MAC Bluetooth không hợp lệ');
            $command[]='--mac='.$mac;
        } elseif (in_array($action,['voice_backup_read','voice_backup_restore','voice_backup_delete'],true)) {
            $bname=trim((string)($_POST['name']??''));
            if ($action!=='voice_backup_read' && $bname==='') throw new InvalidArgumentException('Vui lòng chọn một bản sao lưu');
            if ($bname!=='' && !preg_match('/^bt_voice_[0-9]{8}_[0-9]{6}_[a-f0-9]{8}\.json$/D',$bname)) throw new InvalidArgumentException('Tên bản sao lưu không hợp lệ');
            if ($bname!=='') $command[]='--name='.$bname;
        } elseif ($action==='voice_import_json') {
            $rawJson=$_POST['payload']??'';
            if (!is_string($rawJson) || strlen($rawJson)>81920) throw new InvalidArgumentException('File JSON không hợp lệ hoặc vượt quá giới hạn 80 KB');
            if (strncmp($rawJson,"\xEF\xBB\xBF",3)===0) $rawJson=substr($rawJson,3);
            if (trim($rawJson)==='') throw new InvalidArgumentException('File JSON tải lên đang trống');
            $decoded=json_decode($rawJson,true);
            if (!is_array($decoded)) throw new InvalidArgumentException('File tải lên không phải JSON hợp lệ');
            $b64=base64_encode($rawJson);
            if (strlen($b64)>115000) throw new InvalidArgumentException('Dữ liệu JSON quá lớn');
            $command[]='--payload-b64='.$b64;
        }
    } elseif (strpos($action,'key_')===0) {
        $command=['sudo','-n','python3',rtrim($VBot_Offline,'/\\').'/resource/bluetooth/button_keys.py',substr($action,4)];
        if ($action!=='key_list') {
            $mac=$_POST['mac']??'';
            if (!is_string($mac) || !preg_match('/^(?:[0-9a-f]{2}:){5}[0-9a-f]{2}$/iD',$mac)) throw new InvalidArgumentException('MAC Bluetooth không hợp lệ');
            $command[]='--mac='.$mac;
        }
        if (in_array($action,['key_save','key_delete'],true)) {
            $code=$_POST['code']??'';
            if (!is_string($code) || !ctype_digit($code) || (int)$code<1 || (int)$code>767) throw new InvalidArgumentException('Mã nút không hợp lệ');
            $command[]='--code='.$code;
        }
        if ($action==='key_save') {
            $name=$_POST['name']??''; $function=$_POST['function']??'';
            if (!is_string($name) || trim($name)==='' || strlen($name)>320 || !is_string($function) || strlen($function)>150) throw new InvalidArgumentException('Tên nút hoặc chức năng không hợp lệ');
            $command[]='--name='.$name;
            $command[]='--action='.$function;
            $toggleFallback=$_POST['toggle_fallback']??'error';
            if (!is_string($toggleFallback) || !in_array($toggleFallback,['error','on','off'],true)) throw new InvalidArgumentException('Lựa chọn dự phòng không hợp lệ');
            $command[]='--toggle-fallback='.$toggleFallback;
            $enabled=$_POST['enabled']??'1';
            if (!is_string($enabled) || !in_array($enabled,['0','1'],true)) throw new InvalidArgumentException('Trạng thái kích hoạt nút không hợp lệ');
            $command[]='--enabled='.$enabled;
            $previousCode=$_POST['previous_code']??'0';
            if (!is_string($previousCode) || !ctype_digit($previousCode) || (int)$previousCode>767) throw new InvalidArgumentException('Mã nút cũ không hợp lệ');
            $command[]='--previous-code='.$previousCode;
        }
    } elseif (in_array($action,['connection_limit','input_connection_limit'],true)) {
        $maximum=$_POST['max_connections']??'';
        if (!is_string($maximum) || !preg_match('/^[1-7]$/D',$maximum)) throw new InvalidArgumentException('Giới hạn kết nối phải từ 1 đến 7');
        $command[]='--max-connections='.$maximum;
    } elseif (!in_array($action,['status','scan','install','local'],true)) {
        $mac=$_POST['mac']??''; $enabled=$_POST['enabled']??'0';
        if (!is_string($mac) || !preg_match('/^(?:[0-9a-f]{2}:){5}[0-9a-f]{2}$/iD',$mac)) throw new InvalidArgumentException('MAC Bluetooth không hợp lệ');
        if (!is_string($enabled) || !in_array($enabled,['0','1'],true)) throw new InvalidArgumentException('Giá trị tự kết nối không hợp lệ');
        $command[]='--mac='.$mac;
        $command[]='--enabled='.$enabled;
    }
    // Use the same configured SSH account as Wifi.php; Apache needs no sudo grant.
    if (!function_exists('ssh2_connect')) throw new RuntimeException('Thiếu PHP SSH2');
    $connection=@ssh2_connect($ssh_host,(int)$ssh_port);
    if (!$connection || !@ssh2_auth_password($connection,$ssh_user,$ssh_password)) throw new RuntimeException('Không xác thực được SSH cấu hình trong VBot.');
    $stream=@ssh2_exec($connection,implode(' ',array_map('escapeshellarg',$command)));
    if (!$stream) throw new RuntimeException('Không mở được kênh SSH để quản lý A2DP Source.');
    $errors=ssh2_fetch_stream($stream,SSH2_STREAM_STDERR);
    stream_set_blocking($stream,false); stream_set_blocking($errors,false);
    $timeout=$action==='install'?330:45;
    set_time_limit($timeout+10);
    $output=''; $stderr=''; $deadline=microtime(true)+$timeout;
    try {
        do {
            $output.=stream_get_contents($stream); $stderr.=stream_get_contents($errors);
            if (strlen($output)+strlen($stderr)>2097152) throw new RuntimeException('Phản hồi A2DP Source vượt giới hạn.');
            if (feof($stream) && feof($errors)) break;
            if (microtime(true)>$deadline) throw new RuntimeException('Hết thời gian chờ A2DP Source; hãy làm mới trạng thái.');
            usleep(20000);
        } while (true);
    } finally { fclose($errors); fclose($stream); }
    $data=json_decode($output,true);
    if (!is_array($data) || !isset($data['success'])) {
        error_log('Bluetooth Source: '.$stderr);
        throw new RuntimeException('Không chạy được bộ quản lý A2DP Source. Kiểm tra NetworkManager, python3-dbus và quyền sudo của tài khoản SSH.');
    }
    if ($action==='key_list' && !empty($data['success'])) {
        require_once __DIR__.'/../ActionRegistry.php';
        // Keep Bluetooth actions in sync with the complete canonical registry.
        $data['actions']=vbotActionRegistryOptions($Config, true);
    }
    if ($action==='status' && !empty($data['success'])) {
        $voiceFile=rtrim($VBot_Offline,'/\\').'/resource/bluetooth/voice_commands.json';
        $cfgBtTh=isset($Config['bluetooth']['voice_command_threshold']) && is_numeric($Config['bluetooth']['voice_command_threshold'])
            ? round(max(0.50, min(1.00, (float)$Config['bluetooth']['voice_command_threshold'])), 2)
            : 0.95;
        $voiceBindings=['version'=>2,'minimum_threshold'=>$cfgBtTh,'devices'=>[]];
        if (is_file($voiceFile) && is_readable($voiceFile)) {
            $rawVoiceJson=(string)file_get_contents($voiceFile);
            if (strncmp($rawVoiceJson,"\xEF\xBB\xBF",3)===0) $rawVoiceJson=substr($rawVoiceJson,3);
            $parsedVoice=json_decode($rawVoiceJson,true);
            if (is_array($parsedVoice)) {
                if (isset($parsedVoice['devices']) && is_array($parsedVoice['devices'])) {
                    $voiceBindings['devices']=array_values($parsedVoice['devices']);
                } else {
                    $byMac=[];
                    foreach (['connect','disconnect'] as $side) {
                        $item=isset($parsedVoice[$side]) && is_array($parsedVoice[$side]) ? $parsedVoice[$side] : [];
                        $m=strtoupper(trim((string)($item['mac']??'')));
                        if ($m==='') continue;
                        if (!isset($byMac[$m])) {
                            $byMac[$m]=['mac'=>$m,'name'=>trim((string)($item['name']??$m)),'role'=>(string)($item['role']??''),
                                'connect_active'=>false,'connect_phrase'=>'','disconnect_active'=>false,'disconnect_phrase'=>''];
                        }
                        $byMac[$m][$side.'_active']=!empty($item['active']);
                        $byMac[$m][$side.'_phrase']=trim((string)($item['phrase']??''));
                    }
                    $voiceBindings['devices']=array_values($byMac);
                }
            }
        }
        $data['voice_bindings']=$voiceBindings;
        $btBackupDir=rtrim($VBot_Offline,'/\\').'/html/Backup_Upgrade/Backup_Bluetooth_Voice';
        $btBackups=[];
        if (is_dir($btBackupDir)) {
            foreach (@scandir($btBackupDir) ?: [] as $bf) {
                if (!preg_match('/^bt_voice_[0-9]{8}_[0-9]{6}_[a-f0-9]{8}\.json$/D',$bf)) continue;
                $bp=$btBackupDir.'/'.$bf;
                if (!is_file($bp) || is_link($bp)) continue;
                $bCount=0;
                $rawBJson=(string)@file_get_contents($bp);
                if (strncmp($rawBJson,"\xEF\xBB\xBF",3)===0) $rawBJson=substr($rawBJson,3);
                $bDoc=json_decode($rawBJson,true);
                if (is_array($bDoc) && isset($bDoc['devices']) && is_array($bDoc['devices'])) $bCount=count($bDoc['devices']);
                $btBackups[]=['name'=>$bf,'size'=>(int)@filesize($bp),'mtime'=>(int)@filemtime($bp),'count'=>$bCount];
            }
            usort($btBackups,static function($a,$b){ return ($b['mtime']<=>$a['mtime']) ?: strcmp($b['name'],$a['name']); });
        }
        $data['voice_backups']=$btBackups;
    }
    vbotApiJsonResponse($data,$data['success']?200:400);
} catch (Throwable $error) {
    vbotApiJsonResponse(['success'=>false,'message'=>$error->getMessage()],400);
}
