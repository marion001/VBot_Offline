<?php
function vbotTvPresets(): array {
  static $presets;
  if ($presets===null) {
    $file=dirname(__DIR__,2).'/resource/television/actions.json';
    $presets=is_readable($file)?json_decode((string)file_get_contents($file),true):[];
    if (!is_array($presets)) $presets=[];
  }
  return $presets;
}

function vbotTvActionValid(string $value): bool {
  if (!preg_match('/^tv:(?:default|[0-9a-f]{32}):([a-z0-9_]{1,32})(?::([^:]*))?$/D',$value,$m)) return false;
  $entry=vbotTvPresets()[$m[1]]??null;
  if (!$entry) return false;
  if (!isset($entry[3])) return !isset($m[2]);
  $arg=$m[2]??'';
  $spec=$entry[3];
  if ($spec==='text') return trim($arg)!=='' && preg_match('/^[\p{L}\p{N}_ .,+!?()-]{1,120}$/uD',$arg);
  return preg_match('/^-?[0-9]{1,4}$/D',$arg) && (int)$arg >= $spec[0] && (int)$arg <= $spec[1]
    && ($spec[0]>=0 || (int)$arg!==0);
}

function vbotTvActionOptions(array $config, bool $withInputs=false): array {
  if (empty($config['television']['active'])) return [];
  $options=[];
  $presets=array_filter(vbotTvPresets(),static function($row) use ($withInputs){return $withInputs || !isset($row[3]);});
  if (!$withInputs) {
    foreach (['volume'=>[10,25,50,75],'delta'=>[-10,10],'seek'=>[-30,30],'timer'=>[15,90],'wake'=>[15,30,60]] as $code=>$values) {
      $row=vbotTvPresets()[$code]??null;
      if (!isset($row[3])) continue;
      foreach ($values as $value) $presets[$code.':'.$value]=[$row[0].' · '.$value,$row[1]];
    }
  }
  foreach ($presets as $key=>$item) $options['tv:default:'.$key]='TV mặc định · '.$item[0];
  $port=(int)($config['api']['port']??0);
  if (empty($config['api']['active']) || !$port || !function_exists('curl_init')) return $options;
  $headers=['Content-Type: application/json'];
  if (!empty($config['api']['auth']['active'])) $headers[]='VBot-API-Key: '.($config['api']['auth']['api_key']??'');
  $ch=curl_init('http://127.0.0.1:'.$port.'/television');
  curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>'{"action":"list"}',
    CURLOPT_HTTPHEADER=>$headers,CURLOPT_RETURNTRANSFER=>true,CURLOPT_PROXY=>'',
    CURLOPT_CONNECTTIMEOUT_MS=>250,CURLOPT_TIMEOUT_MS=>1200]);
  $data=json_decode((string)curl_exec($ch),true);
  curl_close($ch);
  if (empty($data['success'])) return $options;
  foreach ($data['devices']??[] as $device) {
    $id=$device['id']??'';
    if (!preg_match('/^[0-9a-f]{32}$/D',$id)) continue;
    $label=(!empty($device['room'])?$device['room'].' · ':'').($device['name']??$id);
    $available=[];
    foreach ($device['protocols']??[] as $protocol) {
      $keys=$protocol==='ir'?array_keys($device['ir']??[]):($data['caps'][$protocol]??[]);
      foreach ($keys as $key) $available[$key]=true;
    }
    if (!empty($device['mac'])) $available['power_on']=$available['wake']=true;
    if (isset($available['power_off'])) $available['sleep']=true;
    foreach ($presets as $key=>$item) {
      if ($item[1]==='open_app' && !in_array('android_tv',$device['protocols']??[],true)) {
        $supported=false;
        foreach ($device['protocols']??[] as $proto) {
          if (in_array($item[2],$data['native_apps'][$proto]??[],true)) $supported=true;
        }
        if (!$supported) continue;
      }
      if (isset($available[$item[1]])) $options['tv:'.$id.':'.$key]='TV · '.$label.' · '.$item[0];
    }
  }
  return $options;
}

function vbotActionRegistryStatic(): array
{
  static $actions = null;
  if ($actions !== null) return $actions;
  $path = dirname(__DIR__, 2).'/resource/action_registry.json';
  $data = is_file($path) ? json_decode((string)file_get_contents($path), true) : [];
  $actions = [];
  foreach (($data['actions'] ?? []) as $item) {
    $id = trim((string)($item['id'] ?? ''));
    if ($id !== '') $actions[$id] = (string)($item['label'] ?? $id);
  }
  if (!$actions) $actions = ['none'=>'Không thực hiện'];
  return $actions;
}

function vbotActionRegistryStates(): array
{
  $path = dirname(__DIR__, 2).'/resource/action_registry.json';
  $data = is_file($path) ? json_decode((string)file_get_contents($path), true) : [];
  $states = [];
  foreach (($data['button_states'] ?? []) as $item) {
    $id = trim((string)($item['id'] ?? ''));
    if ($id !== '') $states[$id] = (string)($item['label'] ?? $id);
  }
  return $states;
}

function vbotActionRegistryOptions(array $Config, bool $includeDeviceActions=false, bool $withInputs=false): array
{
  static $requestCache = [];
  $root = dirname(__DIR__, 2);
  $btStatusPath = '/run/vbot-bt-source-status.json';
  $btVoicePath = $root.'/resource/bluetooth/voice_commands.json';
  $cacheKey = hash('sha256', serialize([
    $includeDeviceActions, $withInputs,
    $Config['television']['active'] ?? false,
    $Config['api']['port'] ?? null,
    $Config['smart_config']['led']['led_type'] ?? '',
    $Config['media_player']['radio_data'] ?? [],
    $Config['wake_on_lan']['active'] ?? null,
    $Config['internal_ir']['json_file'] ?? 'resource/internal_ir/commands.json',
    is_file($btStatusPath) ? @filemtime($btStatusPath) : 0,
    is_file($btVoicePath) ? @filemtime($btVoicePath) : 0,
  ]));
  if (array_key_exists($cacheKey, $requestCache)) return $requestCache[$cacheKey];

  $options = vbotActionRegistryStatic();
  $manifestPath = __DIR__.'/cache/PlayLists.json';
  $manifest = is_file($manifestPath) ? json_decode((string)file_get_contents($manifestPath), true) : [];
  if (!isset($options['playlist:default'])) $options['playlist:default'] = 'Phát Playlist: Mặc định';
  foreach (($manifest['playlists'] ?? []) as $playlist) {
    $id = trim((string)($playlist['id'] ?? ''));
    if (preg_match('/^[A-Za-z0-9_-]{1,64}$/', $id)) $options['playlist:'.$id] = 'Phát Playlist: '.($playlist['name'] ?? $id);
  }
  foreach (($Config['media_player']['radio_data'] ?? []) as $radio) {
    $name = trim((string)($radio['name'] ?? '')); $link = trim((string)($radio['link'] ?? ''));
    if ($name !== '' && $link !== '') $options['radio:'.substr(sha1($name."\n".$link), 0, 12)] = 'Phát Radio: '.$name;
  }
  $ledType = strtolower(trim((string)($Config['smart_config']['led']['led_type'] ?? '')));
  $ledTypeBackends = [
    'ws281x'=>'ws281x', 'ws2811'=>'ws281x', 'ws2812'=>'ws281x', 'ws2815'=>'ws281x',
    'apa102'=>'apa102', 'respeaker_2_mics_pi_hat_v1.0'=>'apa102',
    'respeaker_mic_array_v2.0'=>'respeaker_mic_array', 'dev_custom_led'=>'custom',
  ];
  $ledBackend = $ledTypeBackends[$ledType] ?? '';
  $ledEffectsPath = dirname(__DIR__, 2).'/resource/led_effects_registry.json';
  $ledEffects = is_file($ledEffectsPath) && (@filesize($ledEffectsPath) ?: 0) <= 1048576
    ? json_decode((string)@file_get_contents($ledEffectsPath), true) : [];
  foreach (is_array($ledEffects[$ledBackend] ?? null) ? $ledEffects[$ledBackend] : [] as $id => $label) {
    if (is_string($id) && preg_match('/^[a-z][a-z0-9_]{0,63}$/D', $id) && is_string($label) && $label !== '') {
      $options['led_effect:'.$id] = 'LED Effects Control: '.$label;
    }
  }
  if (!$includeDeviceActions) return $options;
  $options+=vbotTvActionOptions($Config,$withInputs);
  $btVoiceCfg = is_file($btVoicePath) && (@filesize($btVoicePath) ?: 0) <= 262144
    ? json_decode((string)@file_get_contents($btVoicePath), true) : [];
  $btSavedEntries = [];
  if (is_array($btVoiceCfg)) {
    if (isset($btVoiceCfg['devices']) && is_array($btVoiceCfg['devices'])) {
      foreach ($btVoiceCfg['devices'] as $entry) {
        if (!is_array($entry)) continue;
        $mac = strtoupper(trim((string)($entry['mac'] ?? '')));
        if (!preg_match('/^(?:[0-9A-F]{2}:){5}[0-9A-F]{2}$/D', $mac)) continue;
        $btSavedEntries[$mac] = $entry;
      }
    } else {
      foreach (['connect', 'disconnect'] as $btSide) {
        $entry = is_array($btVoiceCfg[$btSide] ?? null) ? $btVoiceCfg[$btSide] : [];
        $mac = strtoupper(trim((string)($entry['mac'] ?? '')));
        if ($mac === '' || !preg_match('/^(?:[0-9A-F]{2}:){5}[0-9A-F]{2}$/D', $mac)) continue;
        if (!isset($btSavedEntries[$mac])) {
          $btSavedEntries[$mac] = ['mac'=>$mac, 'name'=>trim((string)($entry['name'] ?? $mac)), 'role'=>(string)($entry['role'] ?? ''),
            'connect_active'=>false, 'connect_phrase'=>'', 'disconnect_active'=>false, 'disconnect_phrase'=>''];
        }
        $btSavedEntries[$mac][$btSide.'_active'] = !empty($entry['active']);
        $btSavedEntries[$mac][$btSide.'_phrase'] = trim((string)($entry['phrase'] ?? ''));
      }
    }
  }
  $btDevices = [];
  $btStatus = is_file($btStatusPath) && (@filesize($btStatusPath) ?: 0) <= 1048576
    ? json_decode((string)@file_get_contents($btStatusPath), true) : [];
  foreach (is_array($btStatus['devices'] ?? null) ? $btStatus['devices'] : [] as $btDev) {
    if (!is_array($btDev) || (empty($btDev['paired']) && empty($btDev['connected']))) continue;
    $mac = strtoupper(trim((string)($btDev['mac'] ?? '')));
    if (!preg_match('/^(?:[0-9A-F]{2}:){5}[0-9A-F]{2}$/D', $mac)) continue;
    $btDevices[$mac] = [
      'mac' => $mac,
      'name' => trim((string)($btDev['name'] ?? $mac)) ?: $mac,
      'sink' => !empty($btDev['audio_sink']),
      'source' => !empty($btDev['audio_source']),
      'available' => true,
    ];
  }
  foreach ($btSavedEntries as $mac => $entry) {
    if (!isset($btDevices[$mac])) {
      $btDevices[$mac] = [
        'mac' => $mac,
        'name' => trim((string)($entry['name'] ?? $mac)) ?: $mac,
        'sink' => ($entry['role'] ?? '') === 'output',
        'source' => ($entry['role'] ?? '') === 'input',
        'available' => false,
      ];
    }
  }
  $activeConnectEntries = array_values(array_filter($btSavedEntries, static function ($e) { return !empty($e['connect_active']); }));
  $activeDisconnectEntries = array_values(array_filter($btSavedEntries, static function ($e) { return !empty($e['disconnect_active']); }));
  if (count($activeConnectEntries) === 1) {
    $onlyConn = $activeConnectEntries[0];
    $cLabel = trim((string)($onlyConn['name'] ?? '')) ?: (string)$onlyConn['mac'];
    $cAvail = !empty($btDevices[$onlyConn['mac']]['available']) ? '' : ' — Thiết Bị Không Khả Dụng';
    $options['bt_connect'] = 'Bluetooth: Kết nối thiết bị mặc định ('.$cLabel.$cAvail.')';
  }
  if (count($activeDisconnectEntries) === 1) {
    $onlyDisc = $activeDisconnectEntries[0];
    $dLabel = trim((string)($onlyDisc['name'] ?? '')) ?: (string)$onlyDisc['mac'];
    $dAvail = !empty($btDevices[$onlyDisc['mac']]['available']) ? '' : ' — Thiết Bị Không Khả Dụng';
    $options['bt_disconnect'] = 'Bluetooth: Ngắt kết nối thiết bị mặc định ('.$dLabel.$dAvail.')';
  }
  foreach ($btDevices as $btInfo) {
    $hexToken = str_replace(':', '', $btInfo['mac']);
    $roleSuffix = $btInfo['sink'] ? ' [Loa/Tai nghe]' : ($btInfo['source'] ? ' [Điện thoại]' : '');
    $availSuffix = !empty($btInfo['available']) ? '' : ' [Thiết Bị Không Khả Dụng]';
    $options['bt_connect:'.$hexToken] = 'Bluetooth: Kết nối tới '.$btInfo['name'].' ('.$btInfo['mac'].')'.$roleSuffix.$availSuffix;
    $options['bt_disconnect:'.$hexToken] = 'Bluetooth: Ngắt kết nối '.$btInfo['name'].' ('.$btInfo['mac'].')'.$roleSuffix.$availSuffix;
  }
  $routinePath = $root.'/resource/voice_routines/voice_routines.json';
  if (!is_file($routinePath)) $routinePath = $root.'/resource/voice_routines.json';
  $routines = is_file($routinePath) && (@filesize($routinePath) ?: 0) <= 1048576
    ? json_decode((string)@file_get_contents($routinePath), true) : [];
  foreach (is_array($routines['routines'] ?? null) ? $routines['routines'] : [] as $routine) {
    if (!is_array($routine)) continue;
    $id = $routine['id'] ?? '';
    if (is_string($id) && preg_match('/^[A-Za-z0-9_-]{1,64}$/D', $id)) {
      $options['routine:'.$id] = 'Chạy kịch bản: '.($routine['name'] ?? $id)
        .(($routine['enabled'] ?? false) ? '' : ' (đang tắt)');
    }
  }
  $wolPath = $root.'/resource/wake_on_lan/devices.json';
  $wolData = is_file($wolPath) && (@filesize($wolPath) ?: 0) <= 1048576
    ? json_decode((string)@file_get_contents($wolPath), true) : [];
  foreach (is_array($wolData['devices'] ?? null) ? $wolData['devices'] : [] as $device) {
    if (!is_array($device)) continue;
    $id=$device['id']??'';
    if (is_string($id) && preg_match('/^[A-Za-z0-9_-]{1,64}$/D',$id)) {
      $enabled=($Config['wake_on_lan']['active']??$wolData['active']??false) && ($device['enabled']??false);
      $options['wol:'.$id]='Bật máy tính (Wake-on-LAN): '.($device['name']??$id).($enabled?'':' (đang tắt)');
    }
  }
  $configuredIrPath = trim((string)($Config['internal_ir']['json_file'] ?? 'resource/internal_ir/commands.json'));
  $irPath = preg_match('~^(?:[A-Za-z]:[\\\\/]|/)~', $configuredIrPath)
    ? $configuredIrPath : $root.'/'.ltrim($configuredIrPath, '/\\');
  $ir = is_file($irPath) && (@filesize($irPath) ?: 0) <= 20971520
    ? json_decode((string)@file_get_contents($irPath), true) : [];
  foreach (is_array($ir['commands'] ?? null) ? $ir['commands'] : [] as $command) {
    if (!is_array($command) || ($command['active'] ?? true) !== true) continue;
    $name = trim((string)($command['name'] ?? ''));
    if ($name !== '' && strlen($name) <= 100) {
      $token = sha1($name);
      $options['ir:'.$token] = 'Phát lệnh IR: '.$name;
    }
  }
  $routineHelper = __DIR__.'/VoiceRoutines.php';
  if (!function_exists('vbotRoutineTuyaEntries') && is_file($routineHelper)) require_once $routineHelper;
  if (function_exists('vbotRoutineTuyaEntries')) foreach (vbotRoutineTuyaEntries($root) as $entry) {
    $token = rtrim(strtr(base64_encode(json_encode([$entry['device_id'], $entry['entry_key']], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)), '+/', '-_'), '=');
    $options['tuya:'.$token.':on'] = 'Tuya: '.$entry['label'].' - Bật';
    $options['tuya:'.$token.':off'] = 'Tuya: '.$entry['label'].' - Tắt';
  }
  $hassPath = $root.'/resource/hass/Home_Assistant.json';
  $hass = is_file($hassPath) && (@filesize($hassPath) ?: 0) <= 20971520
    ? json_decode((string)@file_get_contents($hassPath), true) : [];
  $hassActions = ['light'=>['turn_on','turn_off'],'fan'=>['turn_on','turn_off'],'switch'=>['turn_on','turn_off'],
    'input_boolean'=>['turn_on','turn_off'],'climate'=>['turn_on','turn_off'],'cover'=>['turn_open','turn_close','turn_stop'],
    'script'=>['turn_on'],'scene'=>['turn_on']];
  foreach (is_array($hass['get_hass_all'] ?? null) ? $hass['get_hass_all'] : [] as $entity) {
    if (!is_array($entity)) continue;
    $entityId = (string)($entity['entity_id'] ?? '');
    if (!preg_match('/^[a-z0-9_]+\.[a-z0-9_]+$/D', $entityId)) continue;
    $domain = strstr($entityId, '.', true);
    foreach ($hassActions[$domain] ?? [] as $service) {
      $token = rtrim(strtr(base64_encode(json_encode([$entityId, $service])), '+/', '-_'), '=');
      $serviceLabels = ['turn_on'=>'Bật - turn_on', 'turn_off'=>'Tắt - turn_off',
        'turn_open'=>'Mở - turn_open', 'turn_close'=>'Đóng - turn_close', 'turn_stop'=>'Dừng - turn_stop'];
      $options['hass:'.$token] = 'Home Assistant: '.($entity['attributes']['friendly_name'] ?? $entityId).' — '.($serviceLabels[$service] ?? $service);
    }
    if (in_array($domain, ['light','fan','switch','input_boolean','climate'], true)) {
      $toggleToken = rtrim(strtr(base64_encode(json_encode([$entityId, 'toggle'])), '+/', '-_'), '=');
      $options['toggle:hass:'.$toggleToken] = 'Home Assistant: '.($entity['attributes']['friendly_name'] ?? $entityId).' — Đảo bật/tắt';
    }
  }
  foreach ($options as $id => $label) {
    if (preg_match('/^tuya:/', $id)) {
      $toggleLabel = preg_replace('/^Tuya: (.*) - (?:Bật|Tắt)$/u', 'Tuya: $1', $label);
      $options['toggle:'.$id] = 'Đảo bật/tắt: '.$toggleLabel;
    }
  }
  $requestCache[$cacheKey] = $options;
  return $options;
}

function vbotActionRegistryNormalize(array $Config, $action): string
{
  $action = trim((string)$action);
  if (strpos($action, 'vbot_action:') === 0) $action = substr($action, 12);
  if (vbotTvActionValid($action)) return $action;
  if (array_key_exists($action, vbotActionRegistryOptions($Config, true))) return $action;
  if (array_key_exists($action, vbotActionRegistryOptions($Config))) return $action;
  if (preg_match('/^(?:toggle:)?(?:(?:routine|wol):[A-Za-z0-9_-]{1,64}|playlist:[A-Za-z0-9_-]{1,64}|radio:[0-9a-f]{12}|ir:[0-9a-f]{40}|tuya:[A-Za-z0-9_-]{1,260}:(?:on|off)|hass:[A-Za-z0-9_-]{1,220})$/D', $action)
      || preg_match('/^(?:led_effect:[a-z][a-z0-9_]{0,63}|bt_(?:connect|disconnect):[0-9A-Fa-f]{12})$/D', $action)) return $action;
  return 'none';
}

function vbotActionRegistryRender(array $Config, $selected, string $prefix='', bool $includeDeviceActions=true): string
{
  $selected = trim((string)$selected);
  if (strpos($selected, 'vbot_action:') === 0) $selected = substr($selected, 12);
  $options = vbotActionRegistryOptions($Config, $includeDeviceActions);
  if ($selected !== '' && !array_key_exists($selected, $options)) {
    $options[$selected] = 'Thao tác đã lưu (chưa có trong danh sách tải nhanh)';
  }
  $html = '';
  foreach ($options as $value => $label) {
    $stored = $prefix.$value;
    $html .= '<option value="'.htmlspecialchars($stored, ENT_QUOTES, 'UTF-8').'"'.($value === $selected ? ' selected' : '').'>'.htmlspecialchars($label, ENT_QUOTES, 'UTF-8').'</option>';
  }
  return $html;
}
