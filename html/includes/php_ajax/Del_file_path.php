<?php
#Code By: Vũ Tuyển
#Designed by: BootstrapMade
#GitHub VBot: https://github.com/marion001/VBot_Offline.git
#Facebook Group: https://www.facebook.com/groups/1148385343358824
#Facebook: https://www.facebook.com/TWFyaW9uMDAx
#Email: VBot.Assistant@gmail.com

require_once __DIR__.'/Api_Helpers.php';
vbotApiInitialize(['POST']);
include '../../Configuration.php';
$allowedFileRoots = vbotApiAllowedRoots([$VBot_Offline, $directory_path]);

// Preserve UTF-8 file names regardless of the operating system locale.
function vbotUtf8Basename($path)
{
    $path = str_replace('\\', '/', (string) $path);
    $parts = explode('/', $path);
    return end($parts);
}

if ($Config['contact_info']['user_login']['active']) {
    session_start();
    if (
        !isset($_SESSION['user_login']) ||
        (isset($_SESSION['user_login']['login_time']) && (time() - $_SESSION['user_login']['login_time'] > 43200))
    ) {
        session_unset();
        session_destroy();
        vbotApiJsonResponse([
            'success' => false,
            'message' => 'Thao tác bị chặn, chỉ cho phép thực hiện thao tác khi được đăng nhập vào WebUI VBot'
        ], 401);
    }
}
vbotApiVerifyCsrf(!empty($Config['contact_info']['user_login']['active']));
if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }

$requestedFilePath = isset($_POST['filePath']) ? $_POST['filePath'] : '';

if (empty($requestedFilePath)) {
    vbotApiJsonResponse([
        'success' => false,
        'status' => 'error',
        'message' => 'Đường dẫn file không được cung cấp.'
    ], 400);
}

$filePath = vbotApiResolveExistingPath($requestedFilePath, $allowedFileRoots, 'file');
if ($filePath === false) {
    vbotApiJsonResponse([
        'success' => false,
        'status' => 'error',
        'message' => 'Đường dẫn file không hợp lệ hoặc nằm ngoài thư mục VBot.'
    ], 400);
}

$forbiddenDeleteExtensions = ['py', 'php', 'sh', 'service', 'so', 'js', 'css', 'html'];
$resolvedExt = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
if (vbotApiIsSensitiveFilePath($filePath) || in_array($resolvedExt, $forbiddenDeleteExtensions, true)) {
    vbotApiJsonResponse([
        'success' => false,
        'status' => 'error',
        'message' => 'Không được phép xóa tệp hệ thống hoặc tệp cấu hình bảo mật.'
    ], 403);
}

if (file_exists($filePath)) {
    $fileExtension = pathinfo($filePath, PATHINFO_EXTENSION);
    $fileName = vbotUtf8Basename($filePath);
    if (unlink($filePath)) {
        $message = 'File: ' . vbotUtf8Basename($filePath) . ' đã được xóa thành công.';
        $saveDelConfig = function () use ($Config_filePath, &$Config, &$VBot_Config_Load_Snapshot) {
            $savedConfig = null;
            if (function_exists('vbotConfigWriteChanges') && is_array($VBot_Config_Load_Snapshot ?? null) && $VBot_Config_Load_Snapshot !== []) {
                if (vbotConfigWriteChanges($Config_filePath, $VBot_Config_Load_Snapshot, $Config, $savedConfig)) {
                    $VBot_Config_Load_Snapshot = $savedConfig;
                    return true;
                }
                return false;
            }
            return vbotAtomicWriteFile($Config_filePath, json_encode($Config, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'Config.json');
        };
        $configUpdated = false;
        #Nếu là file hotword Picovoice
        if ($resolvedExt === 'ppn') {
            $message = 'File .ppn: ' . vbotUtf8Basename($filePath) . ' đã được xóa thành công.';
            foreach (['vi', 'eng'] as $lang) {
                foreach ($Config['smart_config']['smart_wakeup']['hotword']['porcupine'][$lang] as $key => $item) {
                    if ($item['file_name'] === $fileName) {
                        unset($Config['smart_config']['smart_wakeup']['hotword']['porcupine'][$lang][$key]);
                    }
                }
                $Config['smart_config']['smart_wakeup']['hotword']['porcupine'][$lang] = array_values($Config['smart_config']['smart_wakeup']['hotword']['porcupine'][$lang]);
            }
            $configUpdated = true;
        } elseif ($resolvedExt === 'pv') {
            $message = 'File .pv: ' . vbotUtf8Basename($filePath) . ' đã được xóa thành công.';
        }
        #Nếu là file Hotwor Snowboy
        elseif ($resolvedExt === 'pmdl' || $resolvedExt === 'umdl') {
            foreach ($Config['smart_config']['smart_wakeup']['hotword']['snowboy'] as $key => $item) {
                if ($item['file_name'] === $fileName) {
                    unset($Config['smart_config']['smart_wakeup']['hotword']['snowboy'][$key]);
                }
            }
            $Config['smart_config']['smart_wakeup']['hotword']['snowboy'] = array_values($Config['smart_config']['smart_wakeup']['hotword']['snowboy']);
            $configUpdated = true;
        }
        #Nếu là file model microWakeWord (.tflite)
        elseif (strpos(str_replace('\\', '/', $filePath), 'resource/microwakeword/models/') !== false && $resolvedExt === 'tflite') {
            if (isset($Config['smart_config']['smart_wakeup']['hotword']['microwakeword']) && is_array($Config['smart_config']['smart_wakeup']['hotword']['microwakeword'])) {
                $targetNorm = preg_replace('/\.tflite$/i', '.tflite', $fileName);
                foreach ($Config['smart_config']['smart_wakeup']['hotword']['microwakeword'] as $key => $item) {
                    $itemNorm = preg_replace('/\.(json|tflite)$/i', '.tflite', (string)($item['file_name'] ?? ''));
                    if ($itemNorm === $targetNorm) {
                        unset($Config['smart_config']['smart_wakeup']['hotword']['microwakeword'][$key]);
                    }
                }
                $Config['smart_config']['smart_wakeup']['hotword']['microwakeword'] = array_values($Config['smart_config']['smart_wakeup']['hotword']['microwakeword']);
                $configUpdated = true;
            }
        }
        #Nếu là các file âm thanh trong câu phản hồi
        elseif (strpos($filePath, 'sound/wakeup_reply') !== false) {
            foreach ($Config['smart_config']['smart_wakeup']['wakeup_reply']['sound_file'] as $key => $item) {
                if (vbotUtf8Basename($item['file_name']) === $fileName) {
                    unset($Config['smart_config']['smart_wakeup']['wakeup_reply']['sound_file'][$key]);
                }
            }
            $Config['smart_config']['smart_wakeup']['wakeup_reply']['sound_file'] = array_values($Config['smart_config']['smart_wakeup']['wakeup_reply']['sound_file']);
            $configUpdated = true;
        }
        if ($configUpdated && !$saveDelConfig()) {
            vbotApiJsonResponse([
                'success' => false,
                'status' => 'error',
                'message' => 'Đã xóa file nhưng không thể cập nhật Config.json.'
            ], 500);
        }
        vbotApiJsonResponse([
            'success' => true,
            'status' => 'success',
            'message' => $message
        ]);
    } else {
        vbotApiJsonResponse([
            'success' => false,
            'status' => 'error',
            'message' => 'Lỗi, không thể xóa file: ' . vbotUtf8Basename($filePath) . ' vui lòng kiểm tra quyền truy cập.'
        ], 500);
    }
} else {
    vbotApiJsonResponse([
        'success' => false,
        'status' => 'error',
        'message' => 'File: ' . vbotUtf8Basename($filePath) . ' không tồn tại.'
    ], 404);
}
?>
