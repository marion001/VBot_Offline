<?php
#Code By: Vũ Tuyển
#Designed by: BootstrapMade
#GitHub VBot: https://github.com/marion001/VBot_Offline.git
#Facebook Group: https://www.facebook.com/groups/1148385343358824
#Facebook: https://www.facebook.com/TWFyaW9uMDAx
#Email: VBot.Assistant@gmail.com

require_once __DIR__.'/Api_Helpers.php';
vbotApiInitialize(['GET', 'POST']);
include '../../Configuration.php';

function vbotMediaCacheDirectory()
{
    $directory = dirname(__DIR__).'/cache';
    if (!is_dir($directory) && !@mkdir($directory, 0775) && !is_dir($directory)) {
        error_log('[VBot Media Cache] Cannot create '.$directory);
        vbotApiJsonResponse(['success' => false, 'message' => 'Không thể tạo thư mục cache media.'], 503);
    }
    if (!is_writable($directory)) {
        error_log('[VBot Media Cache] Directory is not writable: '.$directory);
        vbotApiJsonResponse(['success' => false, 'message' => 'Thư mục cache media chưa có quyền ghi.'], 503);
    }
    return $directory;
}

function vbotMediaCachePath($name)
{
    return vbotMediaCacheDirectory().'/'.$name;
}

$providedApiKey = isset($_SERVER['HTTP_VBOT_API_KEY'])
	? trim((string)$_SERVER['HTTP_VBOT_API_KEY'])
	: '';
$apiAuthEnabled = !empty($Config['api']['auth']['active']) || getenv('VBOT_API_KEY');
$apiKeyAuthorized = $apiAuthEnabled
	&& $API_AUTH_KEY !== ''
	&& $providedApiKey !== ''
	&& hash_equals($API_AUTH_KEY, $providedApiKey);

if ($Config['contact_info']['user_login']['active'] && !$apiKeyAuthorized) {
	session_start();
	if (
		!isset($_SESSION['user_login']) ||
		(isset($_SESSION['user_login']['login_time']) && (time() - $_SESSION['user_login']['login_time'] > 43200))
	) {
		session_unset();
		session_destroy();
		echo json_encode([
			'success' => false,
			'message' => 'Thao tác bị chặn, chỉ cho phép thực hiện thao tác khi được đăng nhập vào WebUI VBot'
		], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		exit;
	}
	session_write_close();
}

if (isset($_GET['Media_Source_Health'])) {
	vbotApiJsonResponse([
		'success' => true,
		'media_api_version' => 2,
		'capabilities' => [
			'local',
			'playlist',
			'playlist_play_all',
			'radio',
			'search',
			'cache',
			'youtube_direct',
		],
	]);
}

$Cover_URL_Local = dirname(dirname(dirname($Current_URL)));

function playlistStorePaths()
{
	$cache = vbotMediaCacheDirectory();
	$directory = $cache.DIRECTORY_SEPARATOR.'playlists';
	if (!is_dir($directory) && !@mkdir($directory, 0775) && !is_dir($directory)) {
		throw new RuntimeException('Không thể tạo thư mục lưu nhiều PlayList');
	}
	return [
		'cache' => $cache,
		'directory' => $directory,
		'manifest' => $cache.DIRECTORY_SEPARATOR.'PlayLists.json',
		'legacy' => $cache.DIRECTORY_SEPARATOR.'PlayList.json',
	];
}

function playlistAtomicWrite($path, $data)
{
	$json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	if ($json === false) return false;
	$temp = $path.'.tmp.'.bin2hex(random_bytes(4));
	if (file_put_contents($temp, $json, LOCK_EX) === false) return false;
	if (!@rename($temp, $path)) {
		@unlink($temp);
		return false;
	}
	return true;
}

function playlistEmptyData($name)
{
	return [
		'success' => true,
		'message' => 'Danh sách phát '.$name,
		'playlist_name' => $name,
		'play_mode' => 'random',
		'loop' => false,
		'data' => [],
	];
}

function playlistNameLength($name)
{
	return function_exists('mb_strlen') ? mb_strlen($name, 'UTF-8') : strlen($name);
}

function playlistNameKey($name)
{
	return function_exists('mb_strtolower') ? mb_strtolower($name, 'UTF-8') : strtolower($name);
}

function playlistInitializeStore()
{
	$paths = playlistStorePaths();
	$defaultPath = $paths['directory'].DIRECTORY_SEPARATOR.'default.json';
	$manifest = file_exists($paths['manifest'])
		? json_decode((string)file_get_contents($paths['manifest']), true)
		: null;
	$manifestValid = is_array($manifest) && !empty($manifest['playlists']) && is_array($manifest['playlists']);
	if (!$manifestValid && file_exists($paths['manifest'].'.bak')) {
		$backup = json_decode((string)file_get_contents($paths['manifest'].'.bak'), true);
		if (is_array($backup) && !empty($backup['playlists']) && is_array($backup['playlists'])) {
			$manifest = $backup;
			$manifestValid = playlistAtomicWrite($paths['manifest'], $manifest);
		}
	}
	if (!$manifestValid) {
		$legacy = null;
		if (file_exists($paths['legacy'])) {
			$legacy = json_decode((string)file_get_contents($paths['legacy']), true);
		}
		if (!is_array($legacy) || !isset($legacy['data']) || !is_array($legacy['data'])) {
			$legacy = playlistEmptyData('Mặc định');
		}
		playlistAtomicWrite($defaultPath, $legacy);
		$now = time();
		$manifest = [
			'success' => true,
			'active_id' => 'default',
			'playlists' => [[
				'id' => 'default', 'name' => 'Mặc định', 'file' => 'default.json',
				'created_at' => $now, 'updated_at' => $now,
			]],
		];
		playlistAtomicWrite($paths['manifest'], $manifest);
		playlistAtomicWrite($paths['legacy'], $legacy);
	}
	if (!is_array($manifest) || empty($manifest['playlists']) || !is_array($manifest['playlists'])) {
		throw new RuntimeException('Dữ liệu quản lý PlayList không hợp lệ');
	}
	$ids = array_column($manifest['playlists'], 'id');
	if (!in_array($manifest['active_id'] ?? '', $ids, true)) {
		$manifest['active_id'] = $manifest['playlists'][0]['id'];
		playlistAtomicWrite($paths['manifest'], $manifest);
	}
	return [$paths, $manifest];
}

function playlistFindMeta($manifest, $playlistId)
{
	foreach ($manifest['playlists'] as $item) {
		if (($item['id'] ?? '') === $playlistId) return $item;
	}
	return null;
}

function playlistResolve($playlistId = null)
{
	[$paths, $manifest] = playlistInitializeStore();
	$id = trim((string)($playlistId ?: $manifest['active_id']));
	$meta = playlistFindMeta($manifest, $id);
	if (!$meta || !preg_match('/^[a-zA-Z0-9_-]{1,64}$/', $id)) {
		throw new InvalidArgumentException('PlayList không tồn tại');
	}
	$path = $paths['directory'].DIRECTORY_SEPARATOR.$meta['file'];
	return [$paths, $manifest, $meta, $path];
}

function playlistReadData($path, $name)
{
	$data = file_exists($path) ? json_decode((string)file_get_contents($path), true) : null;
	if (!is_array($data) || !isset($data['data']) || !is_array($data['data'])) {
		$data = playlistEmptyData($name);
		playlistAtomicWrite($path, $data);
	}
	$data['playlist_name'] = $name;
	$playMode = $data['play_mode'] ?? 'random';
	$data['play_mode'] = in_array($playMode, ['sequential', 'random', 'repeat_one'], true) ? $playMode : 'random';
	$data['loop'] = filter_var($data['loop'] ?? false, FILTER_VALIDATE_BOOLEAN);
	return $data;
}

function playlistSyncLegacyIfActive($paths, $manifest, $playlistId, $data)
{
	if (($manifest['active_id'] ?? '') === $playlistId) {
		return playlistAtomicWrite($paths['legacy'], $data);
	}
	return true;
}

if (isset($_GET['Playlist_Manager'])) {
	try {
		[$paths, $manifest] = playlistInitializeStore();
		foreach ($manifest['playlists'] as &$item) {
			$path = $paths['directory'].DIRECTORY_SEPARATOR.$item['file'];
			$data = playlistReadData($path, $item['name']);
			$item['item_count'] = count($data['data']);
			$item['active'] = $item['id'] === $manifest['active_id'];
			$item['play_mode'] = $data['play_mode'];
			$item['loop'] = $data['loop'];
		}
		unset($item);
		echo json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	} catch (Throwable $error) {
		echo json_encode(['success' => false, 'message' => $error->getMessage()], JSON_UNESCAPED_UNICODE);
	}
	exit();
}

if (isset($_GET['Playlist_Backup'])) {
	try {
		[$paths, $manifest] = playlistInitializeStore();
		$backup = ['format' => 'vbot-playlists-backup-v1', 'created_at' => time(), 'active_id' => $manifest['active_id'], 'playlists' => []];
		foreach ($manifest['playlists'] as $item) {
			$backup['playlists'][] = ['meta' => $item, 'content' => playlistReadData($paths['directory'].DIRECTORY_SEPARATOR.$item['file'], $item['name'])];
		}
		header('Content-Disposition: attachment; filename="VBot_PlayLists_Backup_'.date('Ymd_His').'.json"');
		echo json_encode($backup, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	} catch (Throwable $error) {
		echo json_encode(['success' => false, 'message' => $error->getMessage()], JSON_UNESCAPED_UNICODE);
	}
	exit();
}

if (isset($_POST['playlist_items_action'])) {
	vbotApiVerifyCsrf(!empty($Config['contact_info']['user_login']['active']));
	try {
		[$paths, $manifest, $meta, $sourcePath] = playlistResolve($_POST['playlist_id'] ?? null);
		$action = strtolower(trim((string)$_POST['playlist_items_action']));
		$sourceData = playlistReadData($sourcePath, $meta['name']);
		$ids = json_decode((string)($_POST['item_ids'] ?? '[]'), true);
		$ids = is_array($ids) ? array_values(array_unique(array_filter(array_map('strval', $ids)))) : [];

		if ($action === 'settings') {
			$mode = strtolower(trim((string)($_POST['play_mode'] ?? 'random')));
			if (!in_array($mode, ['sequential', 'random', 'repeat_one'], true)) throw new InvalidArgumentException('Chế độ phát không hợp lệ');
			$sourceData['play_mode'] = $mode;
			$sourceData['loop'] = filter_var($_POST['loop'] ?? false, FILTER_VALIDATE_BOOLEAN);
			if (!playlistAtomicWrite($sourcePath, $sourceData) || !playlistSyncLegacyIfActive($paths, $manifest, $meta['id'], $sourceData)) throw new RuntimeException('Không thể lưu chế độ phát');
			echo json_encode(['success' => true, 'message' => 'Đã lưu chế độ phát cho '.$meta['name']], JSON_UNESCAPED_UNICODE);
			exit();
		}

		if ($action === 'reorder') {
			if (count($ids) !== count($sourceData['data'])) throw new InvalidArgumentException('Danh sách thứ tự bài hát không đầy đủ');
			$byId = [];
			foreach ($sourceData['data'] as $entry) $byId[(string)($entry['ids_list'] ?? '')] = $entry;
			$ordered = [];
			foreach ($ids as $itemId) {
				if (!isset($byId[$itemId])) throw new InvalidArgumentException('Bài hát cần sắp xếp không tồn tại');
				$ordered[] = $byId[$itemId];
			}
			$sourceData['data'] = $ordered;
			if (!playlistAtomicWrite($sourcePath, $sourceData) || !playlistSyncLegacyIfActive($paths, $manifest, $meta['id'], $sourceData)) throw new RuntimeException('Không thể lưu thứ tự bài hát');
			echo json_encode(['success' => true, 'message' => 'Đã lưu thứ tự bài hát'], JSON_UNESCAPED_UNICODE);
			exit();
		}

		if (!in_array($action, ['copy', 'move'], true) || !$ids) throw new InvalidArgumentException('Thao tác bài hát không hợp lệ');
		[$targetPaths, $targetManifest, $targetMeta, $targetPath] = playlistResolve($_POST['target_playlist_id'] ?? null);
		if ($targetMeta['id'] === $meta['id']) throw new InvalidArgumentException('Hãy chọn một PlayList đích khác');
		$selected = [];
		$remaining = [];
		foreach ($sourceData['data'] as $entry) {
			if (in_array((string)($entry['ids_list'] ?? ''), $ids, true)) $selected[] = $entry;
			else $remaining[] = $entry;
		}
		if (!$selected) throw new InvalidArgumentException('Không tìm thấy bài hát đã chọn');
		$targetData = playlistReadData($targetPath, $targetMeta['name']);
		$originalTargetData = $targetData;
		$targetKeys = [];
		foreach ($targetData['data'] as $entry) $targetKeys[(string)($entry['source'] ?? '').'|'.(string)($entry['id'] ?? '').'|'.(string)($entry['audio'] ?? '')] = true;
		$added = 0;
		foreach ($selected as $entry) {
			$key = (string)($entry['source'] ?? '').'|'.(string)($entry['id'] ?? '').'|'.(string)($entry['audio'] ?? '');
			if (isset($targetKeys[$key])) continue;
			$entry['ids_list'] = strtoupper(bin2hex(random_bytes(3)));
			$targetData['data'][] = $entry;
			$targetKeys[$key] = true;
			$added++;
		}
		if ($added === 0) throw new InvalidArgumentException('Các bài đã chọn đều tồn tại trong PlayList đích');
		if (!playlistAtomicWrite($targetPath, $targetData) || !playlistSyncLegacyIfActive($targetPaths, $targetManifest, $targetMeta['id'], $targetData)) throw new RuntimeException('Không thể cập nhật PlayList đích');
		if ($action === 'move') {
			$sourceData['data'] = $remaining;
			if (!playlistAtomicWrite($sourcePath, $sourceData) || !playlistSyncLegacyIfActive($paths, $manifest, $meta['id'], $sourceData)) {
				playlistAtomicWrite($targetPath, $originalTargetData);
				playlistSyncLegacyIfActive($targetPaths, $targetManifest, $targetMeta['id'], $originalTargetData);
				throw new RuntimeException('Không thể hoàn tất di chuyển; thay đổi ở PlayList đích đã được hoàn tác');
			}
		}
		echo json_encode(['success' => true, 'message' => ($action === 'move' ? 'Đã di chuyển ' : 'Đã sao chép ').$added.' bài sang '.$targetMeta['name']], JSON_UNESCAPED_UNICODE);
	} catch (Throwable $error) {
		echo json_encode(['success' => false, 'message' => $error->getMessage()], JSON_UNESCAPED_UNICODE);
	}
	exit();
}

if (isset($_POST['playlist_manager_action'])) {
	vbotApiVerifyCsrf(!empty($Config['contact_info']['user_login']['active']));
	try {
		[$paths, $manifest] = playlistInitializeStore();
		$action = strtolower(trim((string)$_POST['playlist_manager_action']));
		$id = trim((string)($_POST['playlist_id'] ?? ''));
		$name = trim((string)($_POST['playlist_name'] ?? ''));
		$deleteFileAfterSave = null;
		$successMessage = 'Đã cập nhật PlayList';
		if ($action === 'create' || $action === 'clone') {
			if ($name === '' || playlistNameLength($name) > 80) throw new InvalidArgumentException('Tên PlayList phải từ 1 đến 80 ký tự');
			if (count($manifest['playlists']) >= 100) throw new InvalidArgumentException('Chỉ cho phép tối đa 100 PlayList');
			foreach ($manifest['playlists'] as $item) {
				if (playlistNameKey($item['name']) === playlistNameKey($name)) throw new InvalidArgumentException('Tên PlayList đã tồn tại');
			}
			$id = 'pl_'.bin2hex(random_bytes(6));
			$now = time();
			$manifest['playlists'][] = ['id' => $id, 'name' => $name, 'file' => $id.'.json', 'created_at' => $now, 'updated_at' => $now];
			if ($action === 'clone') {
				$sourceMeta = playlistFindMeta($manifest, trim((string)($_POST['source_playlist_id'] ?? '')));
				if (!$sourceMeta || $sourceMeta['id'] === $id) throw new InvalidArgumentException('PlayList nguồn không tồn tại');
				$newData = playlistReadData($paths['directory'].DIRECTORY_SEPARATOR.$sourceMeta['file'], $sourceMeta['name']);
				$newData['playlist_name'] = $name;
				foreach ($newData['data'] as &$entry) $entry['ids_list'] = strtoupper(bin2hex(random_bytes(3)));
				unset($entry);
			} else {
				$newData = playlistEmptyData($name);
			}
			if (!playlistAtomicWrite($paths['directory'].DIRECTORY_SEPARATOR.$id.'.json', $newData)) throw new RuntimeException('Không thể tạo file PlayList');
			$successMessage = ($action === 'clone' ? 'Đã nhân bản PlayList: ' : 'Đã tạo PlayList: ').$name;
		} elseif ($action === 'rename') {
			if ($name === '' || playlistNameLength($name) > 80) throw new InvalidArgumentException('Tên PlayList phải từ 1 đến 80 ký tự');
			$found = false;
			foreach ($manifest['playlists'] as &$item) {
				if ($item['id'] === $id) { $item['name'] = $name; $item['updated_at'] = time(); $found = true; }
				elseif (playlistNameKey($item['name']) === playlistNameKey($name)) throw new InvalidArgumentException('Tên PlayList đã tồn tại');
			}
			unset($item);
			if (!$found) throw new InvalidArgumentException('PlayList không tồn tại');
			$successMessage = 'Đã đổi tên PlayList thành: '.$name;
		} elseif ($action === 'select') {
			$meta = playlistFindMeta($manifest, $id);
			if (!$meta) throw new InvalidArgumentException('PlayList không tồn tại');
			$manifest['active_id'] = $id;
			$data = playlistReadData($paths['directory'].DIRECTORY_SEPARATOR.$meta['file'], $meta['name']);
			if (!playlistAtomicWrite($paths['legacy'], $data)) throw new RuntimeException('Không thể kích hoạt PlayList');
			$successMessage = 'Đã đặt PlayList mặc định: '.$meta['name'];
		} elseif ($action === 'delete') {
			if (count($manifest['playlists']) <= 1) throw new InvalidArgumentException('Phải giữ lại ít nhất một PlayList');
			$meta = playlistFindMeta($manifest, $id);
			if (!$meta) throw new InvalidArgumentException('PlayList không tồn tại');
			$manifest['playlists'] = array_values(array_filter($manifest['playlists'], function ($item) use ($id) { return $item['id'] !== $id; }));
			$deleteFileAfterSave = $paths['directory'].DIRECTORY_SEPARATOR.$meta['file'];
			if ($manifest['active_id'] === $id) {
				$manifest['active_id'] = $manifest['playlists'][0]['id'];
				$newMeta = $manifest['playlists'][0];
				$data = playlistReadData($paths['directory'].DIRECTORY_SEPARATOR.$newMeta['file'], $newMeta['name']);
				if (!playlistAtomicWrite($paths['legacy'], $data)) throw new RuntimeException('Không thể chuyển sang PlayList thay thế');
			}
			$successMessage = 'Đã xóa PlayList: '.$meta['name'];
		} else {
			throw new InvalidArgumentException('Thao tác quản lý PlayList không hợp lệ');
		}
		if (!playlistAtomicWrite($paths['manifest'], $manifest)) throw new RuntimeException('Không thể lưu danh sách PlayList');
		if ($deleteFileAfterSave !== null) @unlink($deleteFileAfterSave);
		echo json_encode(['success' => true, 'message' => $successMessage, 'playlist_id' => $id, 'active_id' => $manifest['active_id']], JSON_UNESCAPED_UNICODE);
	} catch (Throwable $error) {
		echo json_encode(['success' => false, 'message' => $error->getMessage()], JSON_UNESCAPED_UNICODE);
	}
	exit();
}

//Chuyển đổi thời gian
function formatDuration($duration)
{
	if (ctype_digit($duration)) {
		$hours = floor($duration / 3600);
		$minutes = floor(($duration % 3600) / 60);
		$seconds = $duration % 60;
		return sprintf("%02d:%02d:%02d", $hours, $minutes, $seconds);
	}
	return $duration;
}

//Chuyển đổi thời gian Youtube
function formatDuration_youtube($duration)
{
	if (ctype_digit($duration)) {
		$hours = floor($duration / 3600);
		$minutes = floor(($duration % 3600) / 60);
		$seconds = $duration % 60;
		return sprintf("%02d:%02d:%02d", $hours, $minutes, $seconds);
	}
	if (preg_match('/^PT/', $duration)) {
		try {
			$interval = new DateInterval($duration);
			$hours = $interval->h + ($interval->d * 24);
			$minutes = $interval->i;
			$seconds = $interval->s;
			return sprintf("%02d:%02d:%02d", $hours, $minutes, $seconds);
		} catch (Exception $e) {
			return $duration;
		}
	}
	if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $duration)) {
		return $duration;
	}
	return $duration;
}

//Hàm kiểm tra xem token podcast đã hết hạn chưa
function isTokenExpired_podcast($Config)
{
	$expire_time = $Config['media_player']['podcast']['expire_time'];
	if (!is_numeric($expire_time)) {
		return false;
	}
	$current_time = time();
	return $current_time > $expire_time;
}

function refreshToken_podcast($Config, $VBot_Offline, $Protocol, $serverIp, $Port_API)
{
	$url = $Protocol.$serverIp.':'.$Port_API;
	$postData = json_encode([
		"type"  => 3,
		"data"  => "podcast_token",
		"value" => "token"
	], JSON_UNESCAPED_UNICODE);
	$curl = curl_init();
	curl_setopt_array($curl, array(
		CURLOPT_URL => $url,
		CURLOPT_RETURNTRANSFER => true,
		CURLOPT_POST => true,
		CURLOPT_CONNECTTIMEOUT => 3,
		CURLOPT_TIMEOUT => 8,
		CURLOPT_HTTPHEADER => array(
			'Content-Type: application/json',
			'Content-Length: ' . strlen($postData)
		),
		CURLOPT_POSTFIELDS => $postData
	));
	$response = curl_exec($curl);
	curl_close($curl);
	$responseData = json_decode($response, true);
	if (!$responseData || !isset($responseData['success'])) {
		return false;
	}
	if ($responseData['success'] === true) {
		$token = $responseData['message'] ?? null;
		if (!$token) {
			return false;
		}
		$currentTimestamp = time();
		$newTimestamp = $currentTimestamp + (12 * 3600);
		return $token;
	}
	return false;
}

//Get danh sách các bài hát trong Local
if (isset($_GET['Local'])) {
	$directory = $VBot_Offline . 'Media/Music_Local';
	$files_info = [];
	function hasAllowedExtension($filename, $Allowed_Extensions_Audio)
	{
		$extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
		return in_array($extension, $Allowed_Extensions_Audio);
	}
	function bytesToMB($bytes)
	{
		return number_format($bytes / 1048576, 2);
	}
	$items = (scandir($directory) ?: []);
	foreach ($items as $item) {
		if ($item === '.' || $item === '..') {
			continue;
		}
		$path = $directory . '/' . $item;
		if (is_file($path) && hasAllowedExtension($item, $Allowed_Extensions_Audio)) {
			$files_info[] = ['name' => $item, 'cover' => $Cover_URL_Local . '/assets/img/icon_audio_local.png', 'full_path' => $path, 'size' => bytesToMB(filesize($path))];
		}
	}
	echo json_encode($files_info, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	exit();
}

if (isset($_GET['audio_schedule'])) {
	$directory = $VBot_Offline . $Config['schedule']['audio_path'];
	$files_info = [];
	function hasAllowedExtension($filename, $Allowed_Extensions_Audio)
	{
		$extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
		return in_array($extension, $Allowed_Extensions_Audio);
	}
	function bytesToMB($bytes)
	{
		return number_format($bytes / 1048576, 2);
	}
	$items = (scandir($directory) ?: []);
	foreach ($items as $item) {
		if ($item === '.' || $item === '..') {
			continue;
		}
		$path = $directory . '/' . $item;
		if (is_file($path) && hasAllowedExtension($item, $Allowed_Extensions_Audio)) {
			$files_info[] = ['name' => $item, 'cover' => $Cover_URL_Local . '/assets/img/icon_audio_local.png', 'full_path' => $path, 'size' => bytesToMB(filesize($path))];
		}
	}
	echo json_encode($files_info, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	exit();
}

//Lấy Cookie ZingMP3
function getZmp3RqidCookie()
{
	$curl = curl_init();
	curl_setopt_array($curl, array(
		CURLOPT_URL => "https://zingmp3.vn/",
		CURLOPT_RETURNTRANSFER => true,
		CURLOPT_HEADER => true,
		CURLOPT_NOBODY => false,
		CURLOPT_COOKIEJAR => "",
		CURLOPT_COOKIEFILE => "",
		CURLOPT_TIMEOUT => 30,
	));
	$response = curl_exec($curl);
	if (curl_errno($curl)) {
		curl_close($curl);
		return ['error' => 'Lỗi cURL: ' . curl_error($curl)];
	}
	curl_close($curl);
	if (preg_match('/zmp3_rqid=([^;]+)/', $response, $matches)) {
		return ['zmp3_rqid' => $matches[1]];
	} else {
		return ['error' => 'Cookie zmp3_rqid không tìm thấy.'];
	}
}

function getLinkZingMP3($song_id, $Cookie_Zing)
{
	$VERSION = "1.6.34";
	$path = "/api/v2/song/get/streaming";
	$SECRET_KEY = "2aa2d1c561e809b267f3638c4a307aab";
	$API_KEY = "88265e23d4284f25963e6eedac8fbfa3";
	$ctime = strval(time());
	$str_hash = "ctime={$ctime}id={$song_id}version={$VERSION}";
	$hash256 = hash('sha256', $str_hash);
	$hmac_signature = hash_hmac('sha512', $path . $hash256, $SECRET_KEY);
	$url = "https://zingmp3.vn/api/v2/song/get/streaming?id={$song_id}&ctime={$ctime}&version={$VERSION}&sig={$hmac_signature}&apiKey={$API_KEY}";
	$curl = curl_init();
	curl_setopt_array($curl, array(
		CURLOPT_URL => $url,
		CURLOPT_RETURNTRANSFER => true,
		CURLOPT_ENCODING => '',
		CURLOPT_MAXREDIRS => 10,
		CURLOPT_CONNECTTIMEOUT => 5,
		CURLOPT_TIMEOUT => 20,
		CURLOPT_FOLLOWLOCATION => true,
		CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
		CURLOPT_CUSTOMREQUEST => 'GET',
		CURLOPT_HTTPHEADER => array(
			"Cookie: zmp3_rqid=" . $Cookie_Zing
		),
	));
	$response = curl_exec($curl);
	curl_close($curl);
	$response_data = json_decode($response, true);
	if (isset($response_data['err']) && $response_data['err'] == 0 && isset($response_data['data']['128'])) {
		$url_128 = $response_data['data']['128'];
		return ['success' => true, 'url' => $url_128];
	} else {
		return [
			'success' => false,
			'error_message' => print_r($response_data['msg'], true)
		];
	}
}

//Get các đài báo Radio
if (isset($_GET['Radio'])) {
	$radio_info = [];
	if ($Config['media_player']['radio_data'] && isset($Config['media_player']['radio_data'])) {
		foreach ($Config['media_player']['radio_data'] as $radio) {
			$name = $radio['name'];
			$link = $radio['link'];
			$radio_info[] = [
				'name' => $name,
				'cover' => null,
				'full_path' => $link,
				'size' => null
			];
		}
	}
	echo json_encode($radio_info, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	exit();
}

//Get link Zingmp3 thành link player
if (isset($_GET['ZingMP3_GetLink'])) {
	$ZingMP3_id = isset($_GET['Zing_ID']) ? urlencode($_GET['Zing_ID']) : '';
	$result_cookieZINGMP3 = getZmp3RqidCookie();
	if (isset($result_cookieZINGMP3['error'])) {
		echo json_encode(array(
			'success' => false,
			'error' => $result_cookieZINGMP3['error']
		));
		exit();
	} else {
		$Link_Zing_mp3 = getLinkZingMP3($ZingMP3_id, $result_cookieZINGMP3['zmp3_rqid']);
		echo json_encode($Link_Zing_mp3);
	}
}

//tìm kiếm Zingmp3
if (isset($_GET['ZingMP3_Search'])) {
	$Song_Name = isset($_GET['SongName']) ? urlencode($_GET['SongName']) : '';
	if (empty($Song_Name)) {
		$response = array(
			'success' => false,
			'message' => 'Tên bài hát không được cung cấp.'
		);
		echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		exit;
	}
	$zingJsonPath = vbotMediaCachePath('ZingMP3.json');
	if (!file_exists($zingJsonPath)) {
		file_put_contents($zingJsonPath, json_encode([], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);

	}
	$curl = curl_init();
	curl_setopt_array($curl, array(
		CURLOPT_URL => "http://ac.mp3.zing.vn/complete?type=song&num=10&query=" . $Song_Name,
		CURLOPT_RETURNTRANSFER => true,
		CURLOPT_ENCODING => '',
		CURLOPT_MAXREDIRS => 10,
		CURLOPT_TIMEOUT => 30,
		CURLOPT_FOLLOWLOCATION => true,
		CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
		CURLOPT_CUSTOMREQUEST => 'GET',
	));
	$response = curl_exec($curl);
	if (curl_errno($curl)) {
		curl_close($curl);
		echo json_encode(array(
			'success' => false,
			'error' => 'Lỗi cURL: ' . curl_error($curl)
		));
		exit();
	}
	curl_close($curl);
	$data = json_decode($response, true);
	if ($data['result'] && isset($data['data'][0]['song'])) {
		$songs = $data['data'][0]['song'];
		$results = array();
		foreach ($songs as $songData) {
			$ZingMP3_id = $songData['id'];
			$ZingMP3_name = $songData['name'];
			$ZingMP3_artist = $songData['artist'] ?? $songData['artists'] ?? 'N/A';
			$ZingMP3_duration = $songData['duration'];
			$ZingMP3_thumb = 'https://photo-zmp3.zmdcdn.me/' . $songData['thumb'];
			$results[] = array(
				'id' => $ZingMP3_id,
				'name' => str_replace(["'", '"'], '', $ZingMP3_name ?? 'N/A'),
				'artist' => $ZingMP3_artist,
				'duration' => str_pad(floor($ZingMP3_duration / 60), 2, '0', STR_PAD_LEFT) . ':' . str_pad($ZingMP3_duration % 60, 2, '0', STR_PAD_LEFT),
				'thumb' => $ZingMP3_thumb,
				'url' => null,
				'source' => 'ZingMP3'
			);
		}
		$responsez = [
			'success' => true,
			'message' => 'Tìm kiếm thành công',
			'data' => $results
			];
		echo json_encode($responsez, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		file_put_contents($zingJsonPath, json_encode($responsez, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
	} else {
		echo json_encode(array(
			'success' => false,
			'message' => 'Không tìm thấy bài hát.'
		));
	}
	exit();
}

//get dữ liệu cache Zing
if (isset($_GET['Cache_ZingMP3'])) {
	$zingmp3JsonPath = vbotMediaCachePath('ZingMP3.json');
	if (!file_exists($zingmp3JsonPath)) {
		file_put_contents($zingmp3JsonPath, json_encode([], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);

	}
	$jsonData = file_get_contents($zingmp3JsonPath);
	$data = json_decode($jsonData, true);
	if (json_last_error() === JSON_ERROR_NONE) {
		echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	} else {
		echo json_encode(['success' => false, 'message' => 'Lỗi phân tích JSON.'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	}
	exit();
}

//Get dữ liệu Nhạc Của Tui
if (isset($_GET['NhacCuaTui_Search'])) {
    $Song_Name = isset($_GET['SongName']) ? $_GET['SongName'] : '';
	if (empty($Song_Name)) {
		$response = array(
			'success' => false,
			'message' => 'Tên bài hát không được cung cấp.',
			'results' => []
		);
		echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		exit;
	}
	$nhaccuatuiJsonPath = vbotMediaCachePath('NhacCuaTui.json');
	if (!file_exists($nhaccuatuiJsonPath)) {
		file_put_contents($nhaccuatuiJsonPath, json_encode([], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);

	}
    $url = "https://graph.nhaccuatui.com/api/v3/search/all?keyword=".urlencode($Song_Name)."&correct=false&timestamp=".round(microtime(true) * 1000);
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_TIMEOUT, 20);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
    $response = curl_exec($ch);
    if ($response === false) {
        echo json_encode([
            "success" => false,
            "message" => "Lỗi cURL: " . curl_error($ch),
			"data" => []
        ], JSON_UNESCAPED_UNICODE);
    } else {
        $data = json_decode($response, true);
        $songs = isset($data['data']['songs']) ? $data['data']['songs'] : [];
        if (!$songs) {
            echo json_encode([
                "success" => false,
                "message" => "Không tìm thấy bài hát",
				"data" => []
            ], JSON_UNESCAPED_UNICODE);
        } else {
            $results = [];
            $count = 0;
            foreach ($songs as $song) {
                if ($count >= 20) break; // chỉ lấy 20 bài gần nhất
                $name = isset($song['name']) ? $song['name'] : '';
                $image = isset($song['image']) ? $song['image'] : '';
                $duration = isset($song['duration']) ? $song['duration'] : 0;
                $artistName = isset($song['artistName']) ? $song['artistName'] : '';
                $stream = null;
                if (isset($song['streamURL']) && is_array($song['streamURL'])) {
                    $stream_320 = null;
                    $stream_128 = null;
                    foreach ($song['streamURL'] as $s) {
                        if (isset($s['type']) && $s['type'] === '320') {
                            $stream_320 = isset($s['stream']) ? $s['stream'] : null;
                        }
                        if (isset($s['type']) && $s['type'] === '128') {
                            $stream_128 = isset($s['stream']) ? $s['stream'] : null;
                        }
                    }
                    $stream = $stream_320 ? $stream_320 : $stream_128;
                }
                $results[] = [
                    "name" => $name,
                    "thumb" => $image,
                    "duration" => str_pad(floor($duration / 60), 2, '0', STR_PAD_LEFT) . ':' . str_pad($duration % 60, 2, '0', STR_PAD_LEFT),
                    "artist" => $artistName,
                    "url" => $stream,
					"source" => "NhacCuaTui"
                ];
                $count++;
            }
			$responsez = [
				'success' => true,
				'message' => 'Tìm kiếm thành công',
				'data' => $results
				];
			echo json_encode($responsez, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
			file_put_contents($nhaccuatuiJsonPath, json_encode($responsez, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
        }
    }
    curl_close($ch);
	exit();
}

//get dữ liệu cache NhacCuaTui
if (isset($_GET['Cache_NhacCuaTui'])) {
	$nhaccuatuiJsonPath = vbotMediaCachePath('NhacCuaTui.json');
	if (!file_exists($nhaccuatuiJsonPath)) {
		file_put_contents($nhaccuatuiJsonPath, json_encode([], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);

	}
	$jsonData = file_get_contents($nhaccuatuiJsonPath);
	$data = json_decode($jsonData, true);
	if (json_last_error() === JSON_ERROR_NONE) {
		echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	} else {
		echo json_encode(['success' => false, 'message' => 'Lỗi phân tích JSON.'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	}
	exit();
}

//GetLink Các Trang Báo
if (isset($_GET['Get_Link_NewsPaper'])) {
	$URL = isset($_GET['url']) ? $_GET['url'] : '';
	if (empty($URL)) {
		$response = array(
			'success' => false,
			'message' => 'Cần nhập URL,Link Báo',
			'data' => []
		);
		echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		exit;
	}
	$parsedUrl = @parse_url($URL);
	$urlScheme = isset($parsedUrl['scheme']) ? strtolower($parsedUrl['scheme']) : '';
	$urlHost = isset($parsedUrl['host']) ? strtolower($parsedUrl['host']) : '';
	if (($urlScheme === 'http' || $urlScheme === 'https')
		&& ($urlHost === 'vnexpress.net' || substr($urlHost, -strlen('.vnexpress.net')) === '.vnexpress.net')) {
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, $URL);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
		curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
		curl_setopt($ch, CURLOPT_TIMEOUT, 10);
		curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36');
		$html = curl_exec($ch);
		$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
		curl_close($ch);
		if ($html === false || $http_code != 200) {
			echo json_encode([
				'success' => false,
				'message' => 'Lỗi khi lấy dữ liệu từ trang VnExpress (HTTP ' . $http_code . ')',
				'data' => null
			]);
			exit;
		}
		if (preg_match('/<audio[^>]+src="([^"]+\.(?:mp3|m4a|aac|wav))"/i', $html, $matches)) {
			echo json_encode([
				'success' => true,
				'message' => 'Lấy link audio từ VnExpress thành công',
				'data' => [
					'audio_link' => html_entity_decode($matches[1])
				]
			]);
		} else {
			echo json_encode([
				'success' => false,
				'message' => 'Không tìm thấy đường dẫn audio (.mp3, .m4a, .aac, .wav) trong trang',
				'data' => null
			]);
		}
		exit();
	} else if (($urlScheme === 'http' || $urlScheme === 'https') && ($urlHost === 'tienphong.vn' || substr($urlHost, -strlen('.tienphong.vn')) === '.tienphong.vn')) {
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, $URL);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
		curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36'); // giả lập trình duyệt
		curl_setopt($ch, CURLOPT_TIMEOUT, 10);
		curl_setopt($ch, CURLOPT_ENCODING, '');
		$html = curl_exec($ch);
		$err = curl_error($ch);
		$contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
		curl_close($ch);
		if ($html === false || !$html) {
			echo json_encode([
				'success' => false,
				'message' => 'Lỗi khi lấy dữ liệu từ trang Báo Tiền Phong: ' . $err,
				'data' => null
			]);
			exit;
		}
		if (preg_match('/<div[^>]+class=["\']hidden-player["\'][^>]+data-src=["\']([^"\']+)["\']/', $html, $matches)) {
			$audioLink = $matches[1];
			echo json_encode([
				'success' => true,
				'message' => 'Lấy Link Player Từ Báo Tiền Phong Thành Công',
				'data' => [
					'audio_link' => $audioLink
				]
			]);
		} else {
			echo json_encode([
				'success' => false,
				'message' => 'Không tìm thấy thẻ audio chứa đường dẫn phát trên Báo Tiền Phong',
				'data' => null
			]);
		}
		exit();
	} else if (($urlScheme === 'http' || $urlScheme === 'https') && ($urlHost === 'baomoi.com' || substr($urlHost, -strlen('.baomoi.com')) === '.baomoi.com')) {
		if (strpos($URL, '#') !== false) {
			$fragments = explode('#', $URL);
			$last_fragment = end($fragments);
		} else {
			echo json_encode([
				'success' => false,
				'message' => 'Không tìm ID trong URL',
				'data' => null
			]);
			exit;
		}
		$curl = curl_init();
		curl_setopt_array($curl, array(
			CURLOPT_URL => 'https://w-api.baomoi.com/api/v1/page/get/audio-detail?id=' . $last_fragment,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_ENCODING => '',
			CURLOPT_MAXREDIRS => 10,
			CURLOPT_CONNECTTIMEOUT => 5,
			CURLOPT_TIMEOUT => 20,
			CURLOPT_FOLLOWLOCATION => true,
			CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
			CURLOPT_CUSTOMREQUEST => 'GET',
		));
		$response = curl_exec($curl);
		$http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
		curl_close($curl);
		if ($http_code !== 200 || $response === false) {
			echo json_encode([
				'success' => false,
				'message' => 'Không thể kết nối tới API Báo Mới hoặc mã trạng thái HTTP không hợp lệ.',
				'data' => null
			]);
			exit;
		}
		if (preg_match('/"streamingUrl"\s*:\s*"([^"]+)"/', $response, $matches)) {
			$streamingUrl = $matches[1];
			echo json_encode([
				'success' => true,
				'message' => 'Lấy Link Player Từ Báo Mới Thành Công',
				'data' => [
					'audio_link' => $streamingUrl
				]
			]);
		} else {
			echo json_encode([
				'success' => false,
				'message' => 'Không tìm thấy dữ liệu âm thanh trong phản hồi.',
				'data' => null
			]);
		}
		exit();
	}
	else if (($urlScheme === 'http' || $urlScheme === 'https') && ($urlHost === '24h.com.vn' || substr($urlHost, -strlen('.24h.com.vn')) === '.24h.com.vn')) {
		$httpCtx24h = stream_context_create([
			'http' => ['timeout' => 5, 'user_agent' => 'Mozilla/5.0'],
			'ssl' => ['verify_peer' => true, 'verify_peer_name' => true]
		]);
		$html = @file_get_contents($URL, false, $httpCtx24h);
		if ($html) {
			if (preg_match('/<source[^>]+src=["\']([^"\']+\.mp3)[^"\']*["\']/i', $html, $m)) {
				$audio_src = trim($m[1]);
				$audio_final = preg_replace('/\.mp3$/i', '---nu_bac.mp3', $audio_src);
				echo json_encode([
					'success' => true,
					'message' => 'Lấy Link Player Từ Báo 24h.com.vn Thành Công',
					'data' => [
						'audio_link' => $audio_final
					]
				]);
			} else {
				echo json_encode([
					'success' => false,
					'message' => 'Không tìm thấy dữ liệu âm thanh trong phản hồi.',
					'data' => null
				]);
			}
		} else {
			echo json_encode([
				'success' => false,
				'message' => 'Không tải được dữ liệu từ báo 24h.com.vn',
				'data' => null
			]);
		}
	}
	else {
		echo json_encode([
			'success' => false,
			'message' => 'Nguồn Trang Báo, Tin Tức Này Chưa Được Hỗ Trợ',
			'data' => null
		]);
	}
	exit();
}

//Tìm kiếm podcast
if (isset($_GET['podcast_Search'])) {
	$podcast_Name = isset($_GET['PodCastName']) ? trim((string)$_GET['PodCastName']) : '';
	$podcast_Limit = max(1, min(50, intval(isset($_GET['Limit']) ? $_GET['Limit'] : 1)));
	if (empty($podcast_Name)) {
		$response = array(
			'success' => false,
			'message' => 'Cần nhập dữ liệu để tìm kiếm',
			'data' => []
		);
		echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		exit;
	}
	$podcastJsonPath = vbotMediaCachePath('PodCast.json');
	if (!file_exists($podcastJsonPath)) {
		file_put_contents($podcastJsonPath, json_encode([], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);

	}
	if (isTokenExpired_podcast($Config)) {
		refreshToken_podcast($Config, $VBot_Offline, $Protocol, $serverIp, $Port_API);
	}
	$curl = curl_init();
	curl_setopt_array($curl, array(
		CURLOPT_URL => 'https://core.ocs.iviet.com/v1/graphql',
		CURLOPT_RETURNTRANSFER => true,
		CURLOPT_ENCODING => '',
		CURLOPT_MAXREDIRS => 10,
		CURLOPT_CONNECTTIMEOUT => 5,
		CURLOPT_TIMEOUT => 30,
		CURLOPT_FOLLOWLOCATION => true,
		CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
		CURLOPT_CUSTOMREQUEST => 'POST',
		CURLOPT_POSTFIELDS => json_encode([
			'operationName' => 'Search',
			'query' => "query Search(\$keyword: String!, \$category: [String]!, \$offset: Int!, \$limit: Int!) {\n  search(\n    q: \$keyword\n    offset: \$offset\n    limit: \$limit\n    filter: {media: {types: \$category}}\n  ) {\n    __typename\n    episode {\n      __typename\n      audio\n      duration\n      id\n      is_gcs\n      published_at\n      title\n      media {\n        __typename\n        audio\n        cover\n        created_at\n        id\n        slug\n        title\n        total_episode\n        content_type {\n          __typename\n          description\n          value\n        }\n      }\n      authors\n      description\n    }\n    media {\n      __typename\n      cover\n      created_at\n      is_list\n      slug\n      title\n      total_episode\n      type\n      id\n      content_type {\n        __typename\n        description\n        value\n      }\n    }\n  }\n}",
			'variables' => [
				'category' => [],
				'keyword' => $podcast_Name,
				'limit' => $podcast_Limit,
				'offset' => 0
			]
		], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
		CURLOPT_HTTPHEADER => array(
			'Host: core.ocs.iviet.com',
			'content-type: application/json',
			'accept: */*',
			'apollographql-client-version: 3.2.5-401',
			'authorization: Bearer ' . $Config['media_player']['podcast']['access_token'],
			'source: ios',
			'device-type: ios',
			'accept-language: vi-VN,vi;q=0.9',
			'x-apollo-operation-type: query',
			'user-agent: MAIKA/401 CFNetwork/1408.0.4 Darwin/22.5.0',
			'apollographql-client-name: com.olli.omni-apollo-ios',
			'x-apollo-operation-name: Search'
		),
	));
	$response_podcast = curl_exec($curl);
	curl_close($curl);
	$podcast_Data = json_decode($response_podcast, true);
	$result = [
		'success' => false,
		'message' => ' không có dữ liệu',
		'data' => []
	];
	if (isset($podcast_Data['data']['search']) && is_array($podcast_Data['data']['search'])) {
		$baseUrl = "https://cdn-ocs.iviet.com/";
		foreach ($podcast_Data['data']['search'] as $entry) {
			if (isset($entry['episode'])) {
				$audioUrl = $entry['episode']['audio'] ?? 'N/A';
				$coverUrl = $entry['episode']['media']['cover'] ?? 'N/A';
				$duration = $entry['episode']['duration'] ?? 'N/A';
				$description = $entry['episode']['media']['content_type']['description'] ?? 'N/A';
				if ($audioUrl !== 'N/A' && strpos($audioUrl, 'http') !== 0) {
					$audioUrl = $baseUrl . $audioUrl;
				}
				if ($coverUrl !== 'N/A' && strpos($coverUrl, 'http') !== 0) {
					$coverUrl = $baseUrl . $coverUrl;
				}
				$formattedDuration = formatDuration($duration);
				$result['data'][] = [
					'title' => str_replace(["'", '"'], '', $entry['episode']['title'] ?? 'N/A'),
					'cover' => $coverUrl,
					'audio' => $audioUrl,
					'duration' => $formattedDuration,
					'description' => $description
				];
				$result['success'] = true;
			}
		}
		if ($result['success']) {
			$result['message'] = 'Dữ liệu được truy xuất thành công';
		}
		file_put_contents($podcastJsonPath, json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
	}
	echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	exit();
}

//get dữ liệu cache PodCast
if (isset($_GET['Cache_PodCast'])) {
	$podcastJsonPath = vbotMediaCachePath('PodCast.json');
	if (!file_exists($podcastJsonPath)) {
		file_put_contents($podcastJsonPath, json_encode([], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);

	}
	$jsonData = file_get_contents($podcastJsonPath);
	$data = json_decode($jsonData, true);
	if (json_last_error() === JSON_ERROR_NONE) {
		echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	} else {
		echo json_encode(['success' => false, 'message' => 'Lỗi phân tích JSON.'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	}
	exit();
}

//Tìm kiếm Youtube
if (isset($_GET['Youtube_Search'])) {
	$Youtube_Name = $_GET['Name'] ?? '';
	$Youtube_Limit = max(1, min(50, (int)($_GET['Limit'] ?? 20)));
	if (empty($Youtube_Name)) {
		$responseb = [
			'success' => false,
			'message' => 'Cần nhập dữ liệu để tìm kiếm',
			'data' => []
		];
		echo json_encode($responseb, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		exit;
	}
	$youtubeJsonPath = vbotMediaCachePath('Youtube.json');
	if (!file_exists($youtubeJsonPath)) {
		file_put_contents($youtubeJsonPath, json_encode([], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);

	}
	$apiKey = $Config['media_player']['youtube']['google_apis_key'];
	$searchUrlYoutube = "https://www.googleapis.com/youtube/v3/search?part=snippet&type=video&q=" . urlencode($Youtube_Name) . "&maxResults=" . $Youtube_Limit . "&key=" . $apiKey;
	$curlYoutube = curl_init();
	curl_setopt_array($curlYoutube, [
		CURLOPT_URL => $searchUrlYoutube,
		CURLOPT_RETURNTRANSFER => true,
		CURLOPT_FOLLOWLOCATION => true,
		CURLOPT_CONNECTTIMEOUT => 5,
		CURLOPT_TIMEOUT => 20,
		CURLOPT_SSL_VERIFYPEER => true,
		CURLOPT_SSL_VERIFYHOST => 2,
	]);
	$responseYoutube = curl_exec($curlYoutube);
	curl_close($curlYoutube);
	if ($responseYoutube === false) {
		echo json_encode(['error' => 'Yêu cầu cURL không thành công.']);
	} else {
		$dataYoutube = json_decode($responseYoutube, true);
		if (isset($dataYoutube['error'])) {
			echo json_encode(['error' => 'YouTube trả về lỗi: ' . $dataYoutube['error']['message']]);
		} elseif (empty($dataYoutube['items'])) {
			echo json_encode(['error' => 'Không có dữ liệu được tìm thấy.']);
		} else {
			$videoIds = [];
			foreach ($dataYoutube['items'] as $itemYoutube) {
				if (isset($itemYoutube['id']['videoId'])) {
					$videoIds[] = $itemYoutube['id']['videoId'];
				}
			}
			//Gọi API videos để lấy duration
			$durationMap = [];
			if (!empty($videoIds)) {
				$videosUrl = "https://www.googleapis.com/youtube/v3/videos?part=contentDetails&id=" . implode(",", $videoIds) . "&key=" . $apiKey;
				$curlVideos = curl_init();
				curl_setopt_array($curlVideos, [
					CURLOPT_URL => $videosUrl,
					CURLOPT_RETURNTRANSFER => true,
					CURLOPT_FOLLOWLOCATION => true,
					CURLOPT_CONNECTTIMEOUT => 5,
					CURLOPT_TIMEOUT => 20,
					CURLOPT_SSL_VERIFYPEER => true,
					CURLOPT_SSL_VERIFYHOST => 2,
				]);
				$responseVideos = curl_exec($curlVideos);
				curl_close($curlVideos);
				$dataVideos = json_decode($responseVideos, true);
				if (!empty($dataVideos['items'])) {
					foreach ($dataVideos['items'] as $video) {
						$id = $video['id'];
						$duration = $video['contentDetails']['duration'] ?? '';
						$durationMap[$id] = formatDuration_youtube($duration);
					}
				}
			}
			$items = [];
			foreach ($dataYoutube['items'] as $itemYoutube) {
				$vid = $itemYoutube['id']['videoId'] ?? 'N/A';
				$items[] = [
					'title' => str_replace(["'", '"'], '', $itemYoutube['snippet']['title'] ?? 'N/A'),
					'id' => $vid,
					'channelTitle' => $itemYoutube['snippet']['channelTitle'] ?? 'N/A',
					'link' => $vid !== 'N/A' ? "https://www.youtube.com/watch?v=" . $vid : '',
					'cover' => $itemYoutube['snippet']['thumbnails']['high']['url'] ?? '',
					'description' => $itemYoutube['snippet']['description'] ?? '',
					'duration' => $durationMap[$vid] ?? '',
					'source' => 'Youtube'
				];
			}
			$responsez = [
				'success' => true,
				'message' => 'Tìm kiếm thành công',
				'data' => $items
			];
			echo json_encode($responsez, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
			file_put_contents($youtubeJsonPath, json_encode($responsez, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
		}
	}
	exit();
}

if (isset($_GET['Cache_Youtube'])) {
	$youtubeJsonPath = vbotMediaCachePath('Youtube.json');
	if (!file_exists($youtubeJsonPath)) {
		file_put_contents($youtubeJsonPath, json_encode([], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);

	}
	$jsonData = file_get_contents($youtubeJsonPath);
	$data = json_decode($jsonData, true);
	if (json_last_error() === JSON_ERROR_NONE) {
		echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	} else {
		echo json_encode(['success' => false, 'message' => 'Lỗi phân tích JSON.'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	}
	exit();
}

#get Link Youtube
if (isset($_GET['GetLink_Youtube'])) {
	$Youtube_ID = isset($_GET['Youtube_ID']) ? $_GET['Youtube_ID'] : '';
	if (!is_string($Youtube_ID) || !preg_match('/^[A-Za-z0-9_-]{6,32}$/', $Youtube_ID)) {
		$response = array(
			'success' => false,
			'message' => 'Cần nhập ID của video Youtube',
			'data' => []
		);
		echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		exit;
	}
	$title = "N/A (Không Xác Định Được Tên)";
	$thumbnails = "https://img.youtube.com/vi/$Youtube_ID/0.jpg";
	$url_api_ytb = 'https://www.googleapis.com/youtube/v3/videos?part=snippet&id=' . $Youtube_ID . '&key=' . $Config['media_player']['youtube']['google_apis_key'];
	$ch = curl_init();
	curl_setopt($ch, CURLOPT_URL, $url_api_ytb);
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
	curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
	curl_setopt($ch, CURLOPT_TIMEOUT, 20);
	curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
	curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
	$response = curl_exec($ch);
	if (curl_errno($ch)) {
		echo 'Lỗi cURL: ' . curl_error($ch);
		curl_close($ch);
		exit;
	}
	curl_close($ch);
	$data_api_ytb = json_decode($response, true);
	if (isset($data_api_ytb['items'][0]['snippet']['title'])) {
		$title = $data_api_ytb['items'][0]['snippet']['title'];
		$thumbnails = $data_api_ytb['items'][0]['snippet']['thumbnails']['high']['url'];
	}
	$CMD = 'python3 ' . escapeshellarg($directory_path . '/includes/php_ajax/Get_Link_Youtube.py') . ' ' . escapeshellarg($Youtube_ID);
	$connection = ssh2_connect($ssh_host, $ssh_port);
	if (!$connection) {
		$response = array(
			'success' => false,
			'message' => 'Không thể kết nối tới máy chủ SSH.',
			'data' => []
		);
		echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		exit;
	}
	if (!ssh2_auth_password($connection, $ssh_user, $ssh_password)) {
		$response = array(
			'success' => false,
			'message' => 'Xác thực SSH không thành công.',
			'data' => []
		);
		echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		exit;
	}
	$stream = ssh2_exec($connection, $CMD);
	if (!$stream) {
		$response = array(
			'success' => false,
			'message' => 'Không thể thực thi lệnh trên máy chủ SSH.',
			'data' => []
		);
		echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		exit;
	}
	stream_set_blocking($stream, true);
	$stream_out = ssh2_fetch_stream($stream, SSH2_STREAM_STDIO);
	$output = stream_get_contents($stream_out);
	if ($output) {
		$response = array(
			'success' => true,
			'message' => 'Lấy link thành công.',
			'data' => array(
				'dlink' => trim($output),
				'cover' => $thumbnails,
				'title' => $title
			)
		);
	} else {
		$response = array(
			'success' => false,
			'message' => 'Không nhận được dữ liệu trả về từ Python script.',
			'data' => []
		);
	}
	fclose($stream);
	echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	exit;
}

//lấy dữ liệu cache báo, tin tức
if (isset($_GET['Cache_NewsPaper'])) {
	$newspaperJsonPath = vbotMediaCachePath('News_Paper.json');
	if (!file_exists($newspaperJsonPath)) {
		$initialData = [
			'success' => true,
			'message' => 'Danh sách báo, tin tức',
			'data' => []
		];
		file_put_contents($newspaperJsonPath, json_encode($initialData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);

	}
	$jsonData = file_get_contents($newspaperJsonPath);
	$data = json_decode($jsonData, true);
	if (json_last_error() === JSON_ERROR_NONE) {
		echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	} else {
		echo json_encode(['success' => false, 'message' => 'Lỗi phân tích JSON.'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	}
	exit();
}

//Hiển thị dữ liệu playlist
if (isset($_GET['Cache_PlayList'])) {
	try {
		[$paths, $manifest, $meta, $playlistJsonPath] = playlistResolve($_GET['playlist_id'] ?? null);
		$data = playlistReadData($playlistJsonPath, $meta['name']);
		$data['playlist'] = $meta;
		$data['active_id'] = $manifest['active_id'];
		if (isset($_GET['_download'])) {
			header('Content-Disposition: attachment; filename="VBot_PlayList_'.$meta['id'].'.json"');
		}
		echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	} catch (Throwable $error) {
		echo json_encode(['success' => false, 'message' => $error->getMessage()], JSON_UNESCAPED_UNICODE);
	}
	exit();
}

//Thêm bài hát vào playlist
if (isset($_POST['playlist_ADD'])) {
	vbotApiVerifyCsrf(!empty($Config['contact_info']['user_login']['active']));
	try {
		[$playlistPaths, $playlistManifest, $playlistMeta, $filePath] = playlistResolve($_POST['playlist_id'] ?? null);
	} catch (Throwable $error) {
		echo json_encode(['success' => false, 'message' => $error->getMessage()], JSON_UNESCAPED_UNICODE);
		exit();
	}
	$selectedPlaylistId = $playlistMeta['id'];
	$response = [];
	if ($_SERVER['REQUEST_METHOD'] == 'POST') {
		$requiredFields = ['title', 'cover', 'audio', 'duration', 'description', 'source', 'id', 'channelTitle', 'artist'];
		$missingFields = [];
		foreach ($requiredFields as $field) {
			if (!isset($_POST[$field]) || empty($_POST[$field])) {
				$missingFields[] = $field;
			}
		}
		if (!empty($missingFields)) {
			$response['success'] = false;
			$response['message'] = 'Thiếu dữ liệu: ' . implode(', ', $missingFields);
			echo json_encode($response);
			exit;
		}
		function generateRandomId($length = 6)
		{
			return strtoupper(bin2hex(random_bytes($length / 2)));
		}
		function convertToNull($value)
		{
			return $value === 'null' || $value === '' ? null : $value;
		}
		$newEntry = [
			'ids_list' => generateRandomId(),
			'title' => convertToNull($_POST['title']),
			'cover' => convertToNull($_POST['cover']),
			'audio' => convertToNull($_POST['audio']),
			'duration' => convertToNull($_POST['duration']),
			'description' => convertToNull($_POST['description']),
			'source' => convertToNull($_POST['source']),
			'id' => convertToNull($_POST['id']),
			'channelTitle' => convertToNull($_POST['channelTitle']),
			'artist' => convertToNull($_POST['artist'])
		];
		$data = playlistReadData($filePath, $playlistMeta['name']);
		$isDuplicate = false;
		foreach ($data['data'] as $entry) {
			if ($entry['title'] === $newEntry['title'] && $entry['source'] === $newEntry['source'] && $entry['artist'] === $newEntry['artist'] && $entry['cover'] === $newEntry['cover']) {
				$isDuplicate = true;
				break;
			}
		}
		if ($isDuplicate) {
			$response['success'] = false;
			$response['message'] = ' Bài hát ' . $_POST['title'] . ' đã tồn tại trong danh sách phát ở nguồn ' . $_POST['source'];
		} else {
			$data['data'][] = $newEntry;
			if (playlistAtomicWrite($filePath, $data) && playlistSyncLegacyIfActive($playlistPaths, $playlistManifest, $selectedPlaylistId, $data)) {
				$response['success'] = true;
				$response['message'] = 'Dữ liệu đã được ghi vào file JSON thành công.';
			} else {
				$response['success'] = false;
				$response['message'] = 'Lỗi: Không thể ghi dữ liệu vào file JSON.';
			}
		}
	} else {
		$response['success'] = false;
		$response['message'] = 'Chỉ chấp nhận các yêu cầu POST.';
	}
	echo json_encode($response);
	exit();
}

//Xóa playlist hoặc xóa 1 hay nhiều bài hát theo ids_list
if (isset($_POST['playlist_DELETE'])) {
	vbotApiVerifyCsrf(!empty($Config['contact_info']['user_login']['active']));
	try {
		[$playlistPaths, $playlistManifest, $playlistMeta, $filePath] = playlistResolve($_POST['playlist_id'] ?? null);
	} catch (Throwable $error) {
		echo json_encode(['success' => false, 'message' => $error->getMessage()], JSON_UNESCAPED_UNICODE);
		exit();
	}
	$selectedPlaylistId = $playlistMeta['id'];
	if (file_exists($filePath)) {
		$jsonData = file_get_contents($filePath);
		$data = json_decode($jsonData, true);
		if (!isset($data['data']) || !is_array($data['data'])) {
			$data['data'] = [];
		}
		$action = isset($_POST['action']) ? $_POST['action'] : null;
		$idsToDelete = isset($_POST['ids_list']) ? $_POST['ids_list'] : null;
		$updatedData = $data['data'];
		$idsToDelete = $idsToDelete ? explode(',', $idsToDelete) : [];
		$deletedIds = [];
		$idsNotFound = [];
		if ($action === 'delete_all') {
			$updatedData = [];
			$deletedIds = array_column($data['data'], 'ids_list');
		} elseif ($action === 'delete_some' && !empty($idsToDelete)) {
			$existingIds = array_column($updatedData, 'ids_list');
			$idsNotFound = array_diff($idsToDelete, $existingIds);
			foreach ($idsToDelete as $id) {
				if (in_array($id, $existingIds)) {
					$deletedIds[] = $id;
				}
			}
			$updatedData = array_filter($updatedData, function ($entry) use ($idsToDelete) {
				return !in_array($entry['ids_list'], $idsToDelete);
			});
			$updatedData = array_values($updatedData);
		} else {
			$response = [
				'success' => false,
				'message' => 'Yêu cầu không hợp lệ.',
			];
			echo json_encode($response);
			exit;
		}
		$fileContent = [
			'success' => true,
			'message' => "Danh sách phát tổng hợp",
			'data' => $updatedData
		];
		if (playlistAtomicWrite($filePath, $fileContent) && playlistSyncLegacyIfActive($playlistPaths, $playlistManifest, $selectedPlaylistId, $fileContent)) {
			$response = [
				'success' => true,
				'message' => 'Danh sách phát đã được cập nhật.',
				'data' => [
					'ids_deleted' => $deletedIds,
					'ids_not_found' => $idsNotFound
				]
			];
			echo json_encode($response);
		} else {
			$responsexx = [
				'success' => false,
				'message' => 'Lỗi: Không thể ghi dữ liệu vào file JSON.'
			];
			echo json_encode($responsexx);
		}
	} else {
		$responsezz = [
			'success' => false,
			'message' => 'File không tồn tại.'
		];
		echo json_encode($responsezz);
	}
	exit();
}

//Xóa cache dữ liệu bài hát
if (isset($_POST['cache_delete']) && in_array($_POST['cache_delete'], ['ZingMP3', 'Youtube', 'PodCast'], true)) {
	vbotApiVerifyCsrf(!empty($Config['contact_info']['user_login']['active']));
	$response = array('success' => false, 'message' => '');
	$cacheType = $_POST['cache_delete'];
	$jsonFilePath = vbotMediaCachePath($cacheType . '.json');
	if (file_exists($jsonFilePath)) {
		if (file_put_contents($jsonFilePath, '[]', LOCK_EX) !== false) {

			$response['success'] = true;
			$response['message'] = "Đã xóa cache $cacheType";
			echo json_encode($response);
		} else {
			$response['message'] = "Không thể mở file để ghi.";
			echo json_encode($response);
		}
	} else {
		$response['message'] = "File " . $cacheType . ".json không tồn tại.";
		echo json_encode($response);
	}
	exit();
}

#Lấy Dữ liệu Báo, tin tức
if (isset($_GET['newspaper'])) {
	$News_Paper = isset($_GET['link']) ? $_GET['link'] : '';
	$response = [
		'success' => false,
		'message' => 'Lỗi không xác định',
		'data' => []
	];
	if (empty($News_Paper)) {
		$response['message'] = 'Cần nhập dữ liệu để tìm kiếm';
		echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		exit;
	}
	$filePath = vbotMediaCachePath(basename((string)$Config['media_player']['news_paper']['newspaper_file_name']));
	$parsedNewsUrl = @parse_url($News_Paper);
	$newsScheme = isset($parsedNewsUrl['scheme']) ? strtolower($parsedNewsUrl['scheme']) : '';
	$newsHost = isset($parsedNewsUrl['host']) ? strtolower($parsedNewsUrl['host']) : '';
	$isValidHttpNews = ($newsScheme === 'http' || $newsScheme === 'https') && $newsHost !== '';

	//Báo vnexpress
	if ($isValidHttpNews && ($newsHost === 'vnexpress.net' || substr($newsHost, -strlen('.vnexpress.net')) === '.vnexpress.net')) {
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, $News_Paper);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_TIMEOUT, 20);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
		curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
		$html = curl_exec($ch);
		$error = curl_error($ch);
		curl_close($ch);
		$response = ["success" => false, "message" => "", "data" => []];
		if ($html !== false) {
			preg_match_all('/<article\b[^>]*>(.*?)<\/article>/is', $html, $articles);
			$articles_list = array_slice($articles[1], 0, 40); // Giới hạn 40
			$result = ["data" => []];
			foreach ($articles_list as $article_html) {
				if (preg_match('/<a[^>]+href="([^"]+)"[^>]*title="([^"]+)"[^>]*>/i', $article_html, $m_a)) {
					$href = html_entity_decode($m_a[1]);
					$title = html_entity_decode($m_a[2]);
				} else {
					continue;
				}
				$image = "";
				if (preg_match('/<source[^>]+srcset="([^"]+)"/i', $article_html, $m_src)) {
					$image = trim(explode(' ', html_entity_decode($m_src[1]))[0]);
				} elseif (preg_match('/<img[^>]+src="([^"]+)"/i', $article_html, $m_img)) {
					$image = html_entity_decode($m_img[1]);
				}
				$result["data"][] = [
					"title" => $title,
					"href"  => $href,
					"image" => $image,
					"source" => "Báo VnExpress"
				];
			}
			if (!empty($result["data"])) {
				if (file_put_contents($filePath, json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX)) {
					$response['success'] = true;
					$response['message'] = "Đã lưu dữ liệu vào $filePath";
					$response['data'] = $result["data"];
				} else {
					$response['message'] = "Lỗi: Không thể ghi dữ liệu vào file $filePath";
				}
			} else {
				$response['message'] = "Không tìm thấy bài viết nào trong HTML";
			}
		} else {
			$response['message'] = "Lỗi cURL: $error";
		}
		header('Content-Type: application/json; charset=utf-8');
		echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		exit();
	}
	//Báo Thanh Niên
	else if (strpos($News_Paper, "thanhnien.vn") !== false) {
		$response['message'] = "Nguồn dữ liệu Báo Thanh Niên không còn được hỗ trợ";
	}
	//Báo tuổi Trẻ
	else if ($isValidHttpNews && $newsHost === 'podcast.tuoitre.vn') {
		$html = file_get_contents($News_Paper);
		if ($html === false) {
			$response['message'] = "Không thể lấy dữ liệu từ Báo: $News_Paper";
			echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
			exit();
		}
		$pattern = '/<a[^>]*data-file="([^"]+)"[^>]*data-title="([^"]+)"[^>]*data-avatar="([^"]+)"[^>]*>/';
		$result = ["data" => []];
		$titles_seen = [];
		if (preg_match_all($pattern, $html, $matches, PREG_SET_ORDER)) {
			foreach ($matches as $match) {
				$title = html_entity_decode($match[2], ENT_QUOTES, 'UTF-8');
				if (!in_array($title, $titles_seen)) {
					$result["data"][] = [
						"title" => str_replace(["'", "\""], "", $title),
						"audio" => $match[1],
						"cover" => $match[3],
						"duration" => "N/A",
						"publish_time" => "N/A",
						"source" => "Báo Tuổi Trẻ"
					];
					$titles_seen[] = $title;
				}
			}
			if (file_put_contents($filePath, json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX)) {
				$response['success'] = true;
				$response['message'] = "Dữ liệu đã được lưu vào tệp $filePath";
				$response['data'] = $result["data"];
			} else {
				$response['message'] = "Lỗi: Không thể ghi dữ liệu vào tệp $filePath";
			}
		} else {
			$response['message'] = "Không tìm thấy dữ liệu phù hợp";
		}
		echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		exit();
	}
	//Báo Tiền Phong
	else if ($isValidHttpNews && ($newsHost === 'tienphong.vn' || substr($newsHost, -strlen('.tienphong.vn')) === '.tienphong.vn')) {
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, $News_Paper);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
		curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36');
		curl_setopt($ch, CURLOPT_TIMEOUT, 10);
		curl_setopt($ch, CURLOPT_ENCODING, '');
		$html = curl_exec($ch);
		$err = curl_error($ch);
		curl_close($ch);
		$response = ['success' => false, 'message' => '', 'data' => []];
		if ($html === false || !$html) {
			$response['message'] = "Không thể lấy dữ liệu từ báo: " . $News_Paper . " - Lỗi: " . $err;
			echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
			exit();
		}
		$result = ["data" => []];
		$unique_hrefs = [];
		$result_data = [];
		preg_match_all('/<figure[^>]*>.*?<a\s+class="cms-link"[^>]*href="([^"]+)"[^>]*title="([^"]+)"[^>]*>.*?<\/a>/is', $html, $matches);
		if (count($matches) > 2) {
			$links = $matches[1];
			$titles = $matches[2];
			foreach ($links as $index => $href) {
				$href = trim($href);
				$title = isset($titles[$index]) ? trim($titles[$index]) : 'N/A';
				$img_src = 'N/A';
				if (preg_match('/<figure[^>]*>.*?<img[^>]+src=["\']([^"\']+)["\']/is', $matches[0][$index], $img_match)) {
					$img_src = trim($img_match[1]);
				}
				if (!in_array($href, $unique_hrefs)) {
					$unique_hrefs[] = $href;
					$result_data[] = [
						"href" => $href,
						"title" => $title,
						"cover" => $img_src
					];
				}
			}
			foreach (array_slice($result_data, 0, 10) as $data) {
				$link = $data['href'];
				$title = $data['title'];
				$thumb = $data['cover'];
				if ($thumb && $title && $link) {
					$result["data"][] = [
						"cover" => $thumb,
						"title" => str_replace(["'", "\""], "", $title),
						"audio" => $link,
						"source" => "Báo Tiền Phong"
					];
				}
			}
			if (file_put_contents($filePath, json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX)) {
				$response['success'] = true;
				$response['message'] = "Dữ liệu đã được lưu vào tệp $filePath";
				$response['data'] = $result["data"];
			} else {
				$response['message'] = "Lỗi: Không thể ghi dữ liệu vào tệp $filePath";
			}
		} else {
			$response['message'] = "Không tìm thấy liên kết hợp lệ trong trang.";
		}
		echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		exit();
	}
	//Báo Mới
	else if ($isValidHttpNews && ($newsHost === 'baomoi.com' || substr($newsHost, -strlen('.baomoi.com')) === '.baomoi.com') && strpos($News_Paper, "baomoi.com/audio") !== false) {
		$html = file_get_contents($News_Paper);
		if ($html === FALSE) {
			$response['message'] = "Không thể lấy dữ liệu từ báo: " . $News_Paper;
			echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
			exit();
		}
		preg_match('/<script\s+id="__NEXT_DATA__"\s+type="application\/json">(.*?)<\/script>/s', $html, $matches);
		if (!empty($matches[1])) {
			$result = ["data" => []];
			$json_data = json_decode($matches[1], true);
			if (isset($json_data['props']['pageProps']['resp']['data']['content']['items'])) {
				$items = $json_data['props']['pageProps']['resp']['data']['content']['items'];
				foreach (array_slice($items, 0, 20) as $item) {
					$title = isset($item['title']) ? $item['title'] : 'N/A';
					$thumb = isset($item['thumb']) ? $item['thumb'] : 'N/A';
					$duration = isset($item['duration']) ? $item['duration'] : 'N/A';
					$date = isset($item['date']) ? $item['date'] : null;
					$id_name = isset($item['id']) ? $item['id'] : 'N/A';
					$url_item = "https://baomoi.com" . (isset($item['url']) ? $item['url'] : 'N/A');
					$short_name = isset($item['publisher']['shortName']) ? $item['publisher']['shortName'] : 'N/A';
					if ($date) {
						$formatted_date = date("d/m/Y, H:i", $date);
					} else {
						$formatted_date = 'N/A';
					}
					if ($title && $id_name && $thumb) {
						$result["data"][] = [
							"title" => str_replace(["'", "\""], "", $title),
							"id" => $id_name,
							"audio" => $url_item . '#' . $id_name,
							"duration" => $duration,
							"publish_time" => $formatted_date,
							"cover" => $thumb,
							"short_name" => $short_name,
							"source" => "Báo Mới"
						];
					}
				}
				if (file_put_contents($filePath, json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX)) {
					$response['success'] = true;
					$response['message'] = "Dữ liệu đã được lưu vào tệp $filePath";
					$response['data'] = $result["data"];
				} else {
					$response['message'] = "Lỗi: Không thể ghi dữ liệu vào tệp $filePath";
				}
			} else {
				$response['message'] = "Không tìm thấy thông tin về các bài viết.";
			}
		} else {
			$response['message'] = "Không tìm thấy thẻ script chứa dữ liệu JSON.";
		}
		echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		exit();
	}
	//Báo Việt Nam Nét
	else if ($isValidHttpNews && ($newsHost === 'vietnamnet.vn' || substr($newsHost, -strlen('.vietnamnet.vn')) === '.vietnamnet.vn') && strpos($News_Paper, "vietnamnet.vn/podcast") !== false) {
		$html = file_get_contents($News_Paper);
		$printedTitles = [];
		$pattern = '/<div\s+class=["\'][^"\']*horizontalPost__avt[^"\']*["\'].*?>.*?<\/div>/s';
		preg_match_all($pattern, $html, $matches);
		$pattern1 = '/<div\s+class=["\'][^"\']*horizontalPost__main-actions[^"\']*["\'].*?>.*?<\/div>/s';
		preg_match_all($pattern1, $html, $matches1);
		if (!empty($matches[0]) && !empty($matches1[0])) {
			$result = ["data" => []];
			$count = min(count($matches[0]), count($matches1[0]));
			for ($i = 0; $i < $count; $i++) {
				$divAvt = $matches[0][$i];
				preg_match('/<a\s+href=["\'](.*?)["\'].*?title=["\'](.*?)["\']/', $divAvt, $linkMatches);
				preg_match('/<picture.*?>.*?<source[^>]+data-srcset=["\']([^"\']+)["\']/s', $divAvt, $imgMatches);
				$divMain = $matches1[0][$i];
				preg_match('/<span\s+class=["\']total-timer["\']>(.*?)<\/span>/s', $divMain, $timeMatches);
				preg_match('/<span\s+class=["\']public-date["\']>(.*?)<\/span>/s', $divMain, $dateMatches);
				$title = htmlspecialchars(trim($linkMatches[2]));
				if (in_array($title, $printedTitles)) {
					continue;
				}
				$COVER = null;
				if (!empty($imgMatches)) {
					$COVER = trim($imgMatches[1]);
				} else {
					preg_match('/<img\s+[^>]*data-srcset=["\']([^"\']+)["\']/s', $divAvt, $imgFallbackMatches);
					if (!empty($imgFallbackMatches)) {
						$COVER = trim($imgFallbackMatches[1]);
					} else {
						preg_match('/<img\s+[^>]*src=["\']([^"\']+)["\']/s', $divAvt, $imgFallbackMatches);
						if (!empty($imgFallbackMatches)) {
							$COVER = trim($imgFallbackMatches[1]);
						}
					}
				}
				$Link_URL = 'https://vietnamnet.vn' . trim($linkMatches[1]);
				if (isset($timeMatches[1])) {
					$DURATION = trim(str_replace("-", "", $timeMatches[1]));
				} else {
					$DURATION = "N/A";
				}
				$publish_time = trim($dateMatches[1]);
				$result["data"][] = [
					"title" => str_replace(["'", "\""], "", $title),
					"audio" => !empty($Link_URL) ? $Link_URL : "",
					"cover" => !empty($COVER) ? $COVER : "N/A",
					"duration" => !empty($DURATION) ? $DURATION : "N/A",
					"publish_time" => !empty($publish_time) ? $publish_time : "N/A",
					"source" => "Báo VietNamNet"
				];
				$printedTitles[] = $title;
			}
			if (file_put_contents($filePath, json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX)) {
				$response['success'] = true;
				$response['message'] = "Dữ liệu đã được lưu vào tệp $filePath";
				$response['data'] = $result["data"];
			} else {
				$response['message'] = "Lỗi: Không thể ghi dữ liệu vào tệp $filePath";
			}
		} else {
			$response['message'] = "Không tìm thấy thẻ nào với class 'horizontalPost__avt' hoặc 'horizontalPost__main-actions'.\n";
		}
		echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		exit();
	}
	//Báo 24h.com.vn
	else if ($isValidHttpNews && ($newsHost === '24h.com.vn' || substr($newsHost, -strlen('.24h.com.vn')) === '.24h.com.vn')) {
		$html = @file_get_contents($News_Paper);
		if ($html === false) {
			$response['message'] = "Không thể lấy dữ liệu từ báo: " . $News_Paper;
			echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
			exit();
		}
		$html = preg_replace('/\s+/', ' ', $html);
		preg_match_all('/<article.*?>.*?<\/article>/i', $html, $articles);
		$result = ["data" => []];
		//Tối đa số lượng bài báo
		$maxItems = 30;
		$count = 0;
		foreach ($articles[0] as $article) {
			if ($count >= $maxItems) break;
			if (preg_match('/<figure.*?<a[^>]+href="([^"]+)"[^>]*>.*?<img[^>]+>/i', $article, $match)) {
				$href = html_entity_decode($match[1]);
				if (preg_match('/<img[^>]+data-original="([^"]+)"[^>]*alt="([^"]*)"[^>]*>/i', $article, $imgMatch)) {
					$dataOriginal = html_entity_decode($imgMatch[1]);
					$alt = html_entity_decode($imgMatch[2]);
					$alt = preg_replace('/[\'"<>\[\]\{\}\(\)\!\@\#\$\%\^\&\*\=\+\|\~`\/\\\\]/u', '', $alt);
					$alt = trim($alt);
				} else {
					$dataOriginal = '';
					$alt = '';
				}
				if ($href && $dataOriginal && strpos($dataOriginal, 'data:image') === false) {
					$result['data'][] = [
						'audio'  => $href,
						'cover'  => $dataOriginal,
						'title'  => $alt,
						'source' => 'Báo 24h.com.vn'
					];
					$count++;
				}
			}
		}
		if (file_put_contents($filePath, json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX)) {
			$response = [
				'success' => true,
				'message' => "Dữ liệu đã được lưu vào tệp $filePath",
				'data'    => $result['data']
			];
		} else {
			$response = [
				'success' => false,
				'message' => "Lỗi: Không thể ghi dữ liệu vào tệp $filePath"
			];
		}
	}
	else {
		$response['message'] = 'Trang Báo chưa được hỗ trợ';
	}
echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
exit();
}

// Chỉ cho phép URL http/https trỏ tới địa chỉ công cộng, chặn SSRF vào mạng nội bộ
function vbotMp3UrlIsSafe($url)
{
	if (!is_string($url) || $url === '' || strlen($url) > 2048) {
		return false;
	}
	$parsed = @parse_url($url);
	if (!is_array($parsed) || empty($parsed['scheme']) || empty($parsed['host'])) {
		return false;
	}
	$scheme = strtolower($parsed['scheme']);
	if ($scheme !== 'http' && $scheme !== 'https') {
		return false;
	}
	$host = strtolower($parsed['host']);
	if (filter_var($host, FILTER_VALIDATE_IP)) {
		$ips = [$host];
	} else {
		$resolved = @gethostbynamel($host);
		if (!is_array($resolved) || empty($resolved)) {
			return false;
		}
		$ips = $resolved;
	}
	foreach ($ips as $ip) {
		if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
			return false;
		}
	}
	return true;
}

// Kiểm tra dữ liệu POST với key zing_download_mp3_to_local
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	vbotApiVerifyCsrf(!empty($Config['contact_info']['user_login']['active']));
	$input = file_get_contents('php://input');
	$postData = json_decode($input, true);
	if (json_last_error() !== JSON_ERROR_NONE) {
		echo json_encode([
			'success' => false,
			'message' => 'Lỗi phân tích JSON POST: ' . json_last_error_msg()
		], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		exit;
	}
	if (isset($postData['zing_download_mp3_to_local']) && is_array($postData['zing_download_mp3_to_local'])) {
		$response = ['success' => false, 'message' => 'Dữ liệu POST không hợp lệ hoặc thiếu zing_download_mp3_to_local.'];
		$data = $postData['zing_download_mp3_to_local'];
		$mp3Url = isset($data['url']) ? trim((string)$data['url']) : '';
		$songName = isset($data['name']) ? trim((string)$data['name']) : '';
		if (empty($mp3Url) || empty($songName) || !vbotMp3UrlIsSafe($mp3Url)) {
			$response = [
				'success' => false,
				'message' => 'URL hoặc tên bài hát không hợp lệ.'
			];
		} else {
			if (!preg_match('/\.mp3$/i', $songName)) {
				$songName .= '.mp3';
			}
			$savePath = $VBot_Offline . $Config['media_player']['music_local']['path'] . '/';
			$fullPath = $savePath . basename($songName);
			if (!is_dir($savePath)) {
				if (!mkdir($savePath, 0777, true)) {
					$response = [
						'success' => false,
						'message' => "Không thể tạo thư mục $savePath."
					];
				} else {
					@chmod($savePath, 0777);
				}
			} elseif (!is_writable($savePath)) {
				$response = [
					'success' => false,
					'message' => "Thư mục $savePath không có quyền ghi."
				];
			} else {
				$currentUrl = $mp3Url;
				$fileContent = false;
				$curlError = '';
				$httpCode = 0;
				for ($hop = 0; $hop <= 3; $hop++) {
					$ch = curl_init($currentUrl);
					curl_setopt_array($ch, [
						CURLOPT_RETURNTRANSFER => true,
						CURLOPT_FOLLOWLOCATION => false,
						CURLOPT_TIMEOUT => 90,
						CURLOPT_FAILONERROR => true,
						CURLOPT_CONNECTTIMEOUT => 8,
						CURLOPT_SSL_VERIFYPEER => true,
						CURLOPT_SSL_VERIFYHOST => 2,
						CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/121.0.0.0 Safari/537.36'
					]);
					$fileContent = curl_exec($ch);
					if (curl_errno($ch)) {
						$curlError = curl_error($ch);
						curl_close($ch);
						break;
					}
					$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
					if (in_array($httpCode, [301, 302, 303, 307, 308], true)) {
						$redirectUrl = curl_getinfo($ch, CURLINFO_REDIRECT_URL);
						curl_close($ch);
						if (!is_string($redirectUrl) || $redirectUrl === '' || !vbotMp3UrlIsSafe($redirectUrl)) {
							$curlError = 'URL chuyển hướng không hợp lệ';
							break;
						}
						$currentUrl = $redirectUrl;
						continue;
					}
					curl_close($ch);
					break;
				}
				if ($curlError !== '') {
					$response = [
						'success' => false,
						'message' => 'Lỗi cURL: ' . $curlError
					];
				} else {
					if ($httpCode !== 200) {
						$response = [
							'success' => false,
							'message' => "Không thể tải file. Mã trạng thái HTTP: $httpCode"
						];
					} else {
						if (file_put_contents($fullPath, $fileContent, LOCK_EX) !== false) {
							@chmod($fullPath, 0777);
							$response = [
								'success' => true,
								'message' => "Đã tải: " . basename($songName) . " vào thư mục nhạc Local"
							];
						} else {
							$response = [
								'success' => false,
								'message' => "Không thể lưu file tải xuống vào thư mục Local Kiểm tra quyền ghi."
							];
						}
					}
				}
			}
		}
		echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		exit;
	}
	echo json_encode([
		'success' => false,
		'message' => 'Yêu cầu POST thiếu dữ liệu hoặc định dạng sai.'
	], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	exit;
}
?>
