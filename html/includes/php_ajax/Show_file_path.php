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
$allowedFileRoots = vbotApiAllowedRoots([$VBot_Offline, $directory_path]);
$loginActive = !empty($Config['contact_info']['user_login']['active']);
$fileAccessSecurity = !array_key_exists('file_access_security', $Config['web_interface'])
  || !empty($Config['web_interface']['file_access_security']);
$anonymousReadableRoots = vbotApiAllowedRoots([
  $VBot_Offline.'resource/log',
  $VBot_Offline.'resource/schedule',
  $VBot_Offline.'resource/broadlink',
  $VBot_Offline.'resource/internal_ir',
  $VBot_Offline.'Media',
  $VBot_Offline.'TTS_Audio',
  $directory_path.'/includes/other_data',
  $directory_path.'/Backup_Upgrade',
]);
$publicReadableFiles = array_values(array_filter([
  realpath($VBot_Offline.'resource/VietNam_Localtion.json'),
]));

$isLoggedInUser = false;
if ($Config['contact_info']['user_login']['active']) {
  session_start();
  $isLoggedInUser = vbotWebSessionValid();
  if (!$isLoggedInUser) {
    $isLoggedInUser = false;
    $isReadOnlyPublicFile = ($_SERVER['REQUEST_METHOD'] === 'GET')
      && isset($_GET['file']) && is_string($_GET['file'])
      && count($_GET) === 1
      && empty($_POST);
    $allowedPublic = false;
    if ($isReadOnlyPublicFile) {
      $resolvedRequest = vbotApiResolveExistingPath($_GET['file'], $allowedFileRoots, 'file');
      if ($resolvedRequest !== false && in_array($resolvedRequest, $publicReadableFiles, true)) {
        $allowedPublic = true;
      }
    }
    if (!$allowedPublic) {
      session_unset();
      session_destroy();
      vbotApiJsonResponse([
        'success' => false,
        'message' => 'Thao tác bị chặn, chỉ cho phép xem tệp khi đã đăng nhập WebUI hoặc tệp thuộc vùng được công khai.'
      ], 401);
    }
  }
  if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
  }
}

//Hàm để quy đổi kích thước file
function formatSize($size)
{
  if ($size >= 1073741824) {
    return round($size / 1073741824, 2) . ' GB';
  } elseif ($size >= 1048576) {
    return round($size / 1048576, 2) . ' MB';
  } elseif ($size >= 1024) {
    return round($size / 1024, 2) . ' KB';
  } else {
    return $size . ' bytes';
  }
}

//Hàm đệ quy để tìm tất cả các file trong thư mục
function get_all_file_directory($dir, $loginActive, array $anonymousRoots, $vbotRoot, $securityEnabled)
{
  $files = [];
  $items = (scandir($dir) ?: []);

  foreach ($items as $item) {
    // Bỏ qua các thư mục . và ..
    if ($item === '.' || $item === '..') {
      continue;
    }
    $path = $dir . '/' . $item;
    if (is_link($path)) {
      continue;
    }
    if (is_dir($path)) {
      $files = array_merge($files, get_all_file_directory($path, $loginActive, $anonymousRoots, $vbotRoot, $securityEnabled));
    } else {
      $resolvedFile = realpath($path);
      if (!vbotApiCanExposeFile($resolvedFile, $loginActive, $anonymousRoots, $vbotRoot, $securityEnabled)) {
        continue;
      }
      $files[] = [
        'name' => $item,
        'path' => $path,
        'size' => formatSize(filesize($path)),
        'created_at' => date("d-m-Y H:i:s", filectime($path)),
      ];
    }
  }
  return $files;
}

function encodeFileToBase64($filePath)
{
  if (file_exists($filePath)) {
    $fileContent = file_get_contents($filePath);
    $base64Content = base64_encode($fileContent);
    $fileExtension = pathinfo($filePath, PATHINFO_EXTENSION);
    $response = ['success' => true, 'data' => ['fileName' => basename($filePath), 'base64Content' => $base64Content, 'fileExtension' => $fileExtension]];
    return json_encode($response);
  } else {
    return json_encode(['success' => false, 'error' => 'File not found']);
  }
}

//Tìm Kiếm Âm Thanh Trong Thư Mục Music_Local
if (isset($_GET['scan_Music_Local'])) {
  $directory = $VBot_Offline . 'Media/Music_Local';
  $searchPattern = $directory . '/*{' . implode(',', $Allowed_Extensions_Audio) . '}';
  $allFiles = (glob($searchPattern, GLOB_BRACE) ?: []);
  echo json_encode($allFiles);
  exit();
}

//TÌm Kiếm Âm Thanh Trong Thư Mục welcome
if (isset($_GET['scan_Audio_Startup'])) {
  $directory = $VBot_Offline . 'resource/sound/welcome';
  $searchPattern = $directory . '/*{' . implode(',', $Allowed_Extensions_Audio) . '}';
  $allFiles = (glob($searchPattern, GLOB_BRACE) ?: []);
  echo json_encode($allFiles);
  exit();
}

//Chuyển Âm Thanh Thành Base64
if (isset($_GET['audio_b64'])) {
  $requestedPath = isset($_GET['path']) ? $_GET['path'] : '';
  $filePath = vbotApiResolveExistingPath($requestedPath, $allowedFileRoots, 'file');
  $audioExtension = $filePath !== false ? strtolower(pathinfo($filePath, PATHINFO_EXTENSION)) : '';
  echo $filePath !== false && in_array($audioExtension, $Allowed_Extensions_Audio, true)
    ? encodeFileToBase64($filePath)
    : json_encode(['success' => false, 'error' => 'Đường dẫn file không hợp lệ']);
  exit();
}

//Tìm Kiếm Âm Thanh Trong Thư Mục TTS_Audio
if (isset($_GET['TTS_Audio'])) {
  $file = $_GET['TTS_Audio'];
  $filePath = vbotApiResolveExistingPath($VBot_Offline.$file, $allowedFileRoots, 'file');
  $audioExtension = $filePath !== false ? strtolower(pathinfo($filePath, PATHINFO_EXTENSION)) : '';
  if ($filePath !== false && in_array($audioExtension, $Allowed_Extensions_Audio, true)) {
    $fileInfo = pathinfo($filePath);
    $fileExtension = strtolower($fileInfo['extension']);
    $mimeType = 'audio/' . $fileExtension;
    header('Content-Type: ' . $mimeType);
    header('Content-Length: ' . filesize($filePath));
    readfile($filePath);
  } else {
    http_response_code(404);
    echo 'Tệp không tồn tại.';
  }
  exit();
}

if (isset($_POST['empty_the_file'])) {
  vbotApiVerifyCsrf(!empty($Config['contact_info']['user_login']['active']));
  $requestedPath = isset($_POST['file_path']) ? $_POST['file_path'] : '';
  $logRoots = vbotApiAllowedRoots([$VBot_Offline.'resource/log']);
  $file_path = vbotApiResolveExistingPath($requestedPath, $logRoots, 'file');
  $response = [];
  if ($file_path !== false && strtolower(pathinfo($file_path, PATHINFO_EXTENSION)) === 'log') {
    file_put_contents($file_path, '', LOCK_EX);
    $response['success'] = true;
    $response['message'] = "Đã Xóa Dữ Liệu File: " . basename($file_path) . " Thành Công";
  } else {
    $response['success'] = false;
    $response['message'] = "File không tồn tại hoặc đường dẫn nằm ngoài thư mục VBot";
  }
  echo json_encode($response);
  exit();
}

//dùng cho delete_data_backlist Hàm để xóa giá trị từ đường dẫn bằng cách thay thế nó với giá trị được chỉ định
function updateValueByPath(&$data, $path, $newValue)
{
  $keys = explode('->', $path);
  $lastKey = array_pop($keys);
  $array = &$data;
  foreach ($keys as $key) {
    if (!isset($array[$key])) {
      return false;
    }
    $array = &$array[$key];
  }
  $array[$lastKey] = $newValue;
  return true;
}

// Kiểm tra và xử lý xóa giá trị nếu tham số 'delete_data_backlist' và 'path' được truyền
if (isset($_POST['delete_data_backlist']) && isset($_POST['path'])) {
  vbotApiVerifyCsrf(!empty($Config['contact_info']['user_login']['active']));
  $response = [
    'success' => false,
    'message' => '',
    'data' => null
  ];
  $path_to_update = $_POST['path'];
  $value_type = isset($_POST['value_type']) ? $_POST['value_type'] : null;
  if ($value_type === 'null') {
    $newValue = null;
  } elseif ($value_type === '{}') {
    $newValue = [];
  } elseif ($value_type === '[]') {
    $newValue = [];
  } else {
    $newValue = isset($_POST['value_type']) ? $_POST['value_type'] : null;
  }
  if (file_exists($Backlist_File_Name)) {
    $fileContents = file_get_contents($Backlist_File_Name);
    if ($fileContents !== false) {
      $data = json_decode($fileContents, true);
      if ($data !== null) {
        if (updateValueByPath($data, $path_to_update, $newValue)) {
          if (file_put_contents($Backlist_File_Name, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX) !== false) {
            $response['success'] = true;
            $response['message'] = 'Giá trị đã được cập nhật thành công.';
            $response['data'] = $data;
          } else {
            $response['message'] = 'Lỗi: Không thể lưu nội dung vào file ' . $Backlist_File_Name . '.';
          }
        } else {
          $response['message'] = 'Lỗi: Đường dẫn không hợp lệ hoặc giá trị không tồn tại.';
        }
      } else {
        $response['message'] = 'Lỗi: Dữ liệu JSON không hợp lệ trong file ' . $Backlist_File_Name . '.';
      }
    } else {
      $response['message'] = 'Lỗi: Không thể đọc nội dung của file ' . $Backlist_File_Name . '.';
    }
  } else {
    $response['message'] = 'Lỗi: File ' . $Backlist_File_Name . ' không tồn tại.';
  }
  echo json_encode($response);
  exit();
}

// hiển thị toàn bộ dữ liệu trong file backlist.json
if (isset($_GET['data_backlist'])) {
  $response = ['success' => false, 'message' => '', 'data' => null];
  if (file_exists($Backlist_File_Name)) {
    $fileContents = file_get_contents($Backlist_File_Name);
    if ($fileContents !== false) {
      $response['success'] = true;
      $response['message'] = 'Tải dữ liệu thành công.';
      $response['data'] = json_decode($fileContents, true);
    } else {
      $response['message'] = 'Lỗi: Không thể đọc nội dung của file ' . $Backlist_File_Name . '.';
    }
  } else {
    $response['message'] = 'Lỗi: File ' . $Backlist_File_Name . ' không tồn tại.';
  }
  echo json_encode($response);
  exit();
}

if (isset($_GET['read_file_path']) && isset($_GET['file']) && !empty($_GET['file'])) {
  $response = [
    'success' => false,
    'message' => '',
    'data' => null
  ];
  $file_path = vbotApiResolveExistingPath($_GET['file'], $allowedFileRoots, 'file');
  // A fresh installation has no discovery cache until the first LAN scan.
  $networkDir = $directory_path.'/includes/other_data/VBot_Server_Data';
  $networkFile = $networkDir.'/VBot_Devices_Network.json';
  // A new installation may have no saved clients yet. Never treat an unreadable file as empty.
  if ($file_path === false) {
    require_once dirname(__DIR__).'/Client_Data_Helpers.php';
    $clientFile = vbotClientDataFilePath($Config, $directory_path);
    if ($_GET['file'] === $clientFile) {
      $networkFile = $clientFile;
      $networkDir = dirname($clientFile);
    }
  }
  if ($file_path === false && $_GET['file'] === $networkFile && !is_link($networkDir) && !is_link($networkFile)) {
    $parent = is_dir($networkDir) ? $networkDir : dirname($networkDir);
    $entries = @scandir($parent);
    $missing = is_dir($networkDir) ? basename($networkFile) : basename($networkDir);
    if (is_array($entries) && !in_array($missing, $entries, true)) {
      header('Cache-Control: no-store');
      vbotApiJsonResponse(['success'=>true,'message'=>'Chưa có dữ liệu quét mạng.','data'=>[]]);
    }
  }
  // Config.json is intentionally excluded from the generic sensitive-file
  // helper. Still allow its in-WebUI viewer when the explicit file-access
  // security switch is off; the download endpoint remains independently gated.
  $configJsonPath = realpath($VBot_Offline.'Config.json');
  $isConfigJsonViewerRequest = $file_path !== false
    && $configJsonPath !== false
    && $file_path === $configJsonPath
    && (!$fileAccessSecurity || ($loginActive && $isLoggedInUser));
  $isPublicReadableFile = $file_path !== false
    && in_array($file_path, $publicReadableFiles, true)
    && !vbotApiIsSensitiveFilePath($file_path);
  if (
    ($isConfigJsonViewerRequest
      || $isPublicReadableFile
      || vbotApiCanExposeFile($file_path, $loginActive, $anonymousReadableRoots, $VBot_Offline, $fileAccessSecurity))
    && is_readable($file_path)
  ) {
    $file_extension = pathinfo($file_path, PATHINFO_EXTENSION);
    if ($file_extension === 'json' || $file_extension === 'txt' || $file_extension === 'log' || $file_extension === 'logs') {
      $content = @file_get_contents($file_path);
      if ($content === false) {
        $response['message'] = 'Không thể đọc nội dung tệp. Kiểm tra quyền đọc của tài khoản WebUI.';
      } elseif ($file_extension === 'json') {
        $decoded = json_decode($content, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
          $response['message'] = 'Tệp JSON không hợp lệ: ' . json_last_error_msg();
        } else {
          $response['success'] = true;
          $response['message'] = 'Tệp đã được đọc thành công.';
          $response['data'] = $decoded;
          header('Content-Type: application/json');
        }
      } else {
        $response['success'] = true;
        $response['message'] = 'Tệp đã được đọc thành công.';
        header('Content-Type: application/json; charset=utf-8');
        if (in_array(strtolower($file_extension), ['log', 'logs'], true)) {
          require_once __DIR__ . '/../Log_Display.php';
          $content = vbotFormatLogTimestamps($content);
        }
        $response['data'] = nl2br(htmlspecialchars($content));
      }
    } else {
      $response['message'] = 'Loại tệp không được phép.';
    }
  } else {
    $response['message'] = 'Tệp không tồn tại hoặc không có quyền đọc.';
  }
  echo json_encode($response);
  exit();
}

//Hiển thị toàn bộ file trong thư mục
if (isset($_GET['show_all_file'])) {
  $directory = vbotApiResolveExistingPath(
    isset($_GET['directory_path']) ? $_GET['directory_path'] : '',
    $allowedFileRoots,
    'directory'
  );
  if ($directory === false) {
    echo json_encode([
      'success' => false,
      'message' => "Thư mục không tồn tại hoặc nằm ngoài thư mục VBot.",
      'data' => []
    ]);
    exit;
  }
  if ($fileAccessSecurity && !$loginActive && !vbotApiAnonymousReadablePath($directory, $anonymousReadableRoots, $VBot_Offline)) {
    echo json_encode([
      'success' => false,
      'message' => 'Thư mục không thuộc vùng dữ liệu công khai.',
      'data' => []
    ]);
    exit;
  }
  $fileList = get_all_file_directory($directory, $loginActive, $anonymousReadableRoots, $VBot_Offline, $fileAccessSecurity);
  if (empty($fileList)) {
    echo json_encode([
      'success' => false,
      'message' => 'Không có tệp nào trong thư mục.',
      'data' => []
    ]);
    exit;
  }
  echo json_encode([
    'success' => true,
    'message' => 'Danh sách file đã được tìm thấy.',
    'data' => $fileList
  ]);
  exit();
}

//Xem cấu trúc tệp backup tar.gz
if (isset($_GET['read_file_backup']) && isset($_GET['file']) && !empty($_GET['file'])) {
  $resolvedBackup = vbotApiResolveExistingPath($_GET['file'], $allowedFileRoots, 'file');
  if (
    !vbotApiCanExposeFile($resolvedBackup, $loginActive, $anonymousReadableRoots, $VBot_Offline, $fileAccessSecurity)
    || !preg_match('/\.tar\.gz$/i', $resolvedBackup)
  ) {
    vbotApiJsonResponse([
      'success' => false,
      'message' => 'Đường dẫn file backup không hợp lệ.',
      'data' => []
    ], 400);
  }
  $filePath = escapeshellarg($resolvedBackup);
  $command = "tar -tzf $filePath";
  $output = shell_exec($command);
  if ($output) {
    $fileList = explode("\n", trim($output));
    $response = [
      "success" => true,
      "message" => "Đọc nội dung tệp thành công.",
      "data" => $fileList
    ];
  } else {
    $response = [
      "success" => false,
      "message" => "Không thể đọc nội dung của tệp .tar.gz.",
      "data" => []
    ];
  }
  header('Content-Type: application/json');
  echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  exit();
}

# Xem nội dung file bên trong cấu trúc tệp .tar.gz
if (isset($_GET['read_files_in_backup']) && isset($_GET['file_path']) && !empty($_GET['file_path']) && isset($_GET['file_name']) && !empty($_GET['file_name'])) {
  $file_path = vbotApiResolveExistingPath($_GET['file_path'], $allowedFileRoots, 'file');
  $file_name = $_GET['file_name'];
  $normalizedMemberName = str_replace('\\', '/', $file_name);
  if (
    (!$fileAccessSecurity || $loginActive)
    && $file_path !== false
    && vbotApiCanExposeFile($file_path, true, $anonymousReadableRoots, $VBot_Offline, $fileAccessSecurity)
    && preg_match('/\.tar\.gz$/i', $file_path)
    && strpos($file_name, "\0") === false
    && strpos($normalizedMemberName, '../') === false
    && substr($normalizedMemberName, 0, 1) !== '/'
    && substr($normalizedMemberName, 0, 1) !== '-'
    && !vbotApiIsSensitiveFilePath('/'.$normalizedMemberName)
  ) {
    $command = "tar -O -xzf " . escapeshellarg($file_path) . " -- " . escapeshellarg($file_name);
    $file_content = shell_exec($command);
    if ($file_content !== null) {
      if (substr($file_name, -5) === '.json') {
        $decoded_data = json_decode($file_content, true);
        if (json_last_error() === JSON_ERROR_NONE) {
          $response = [
            "success" => true,
            "message" => "Đọc nội dung tệp thành công.",
            "data" => $decoded_data
          ];
        } else {
          $response = [
            "success" => false,
            "message" => "Nội dung tệp JSON không hợp lệ."
          ];
        }
      } else {
        $response = [
          "success" => true,
          "message" => "Đọc nội dung tệp thành công.",
          "data" => $file_content
        ];
      }
    } else {
      $response = [
        "success" => false,
        "message" => "Không thể đọc nội dung tệp."
      ];
    }
  } else {
    $response = [
      "success" => false,
      "message" => "Tệp không tồn tại."
    ];
  }
  echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  exit;
}
?>
