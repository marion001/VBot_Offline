<?php
#Code By: Vũ Tuyển
#Designed by: BootstrapMade
#GitHub VBot: https://github.com/marion001/VBot_Offline.git
#Facebook Group: https://www.facebook.com/groups/1148385343358824
#Facebook: https://www.facebook.com/TWFyaW9uMDAx
#Email: VBot.Assistant@gmail.com

include 'Configuration.php';
require_once __DIR__ . '/includes/Combined_Upgrade.php';

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}
if ($Config['contact_info']['user_login']['active']) {
    if (
        !isset($_SESSION['user_login']) ||
        (isset($_SESSION['user_login']['login_time']) && (time() - $_SESSION['user_login']['login_time'] > 43200))
    ) {
        session_unset();
        session_destroy();
        header('Location: Login.php');
        exit;
    }
}

$messages = [];
$bothUpdatesAvailable = vbotIsBothUpdatesSessionAvailable();
$Version_VBot_Program = null;
$Version_VBot_Program_filePath = $VBot_Offline . 'Version.json';
$backupFolderName = $Config['backup_upgrade']['google_cloud_drive']['backup_folder_vbot_name'];
$directoriessss = [$Download_Path, $Extract_Path];

function vbotProgramWriteJson($filePath, array $data, $label)
{
    $encoded = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($encoded === false) {
        error_log('[PHP Program ERROR] Không thể mã hóa ' . $label . ': ' . json_last_error_msg());
        return false;
    }
    if (!vbotAtomicWriteFile($filePath, $encoded, $label)) {
        error_log('[PHP Program ERROR] Không thể ghi ' . $label . ': ' . $filePath);
        return false;
    }
    if (!vbotSetFullPermissions($filePath, $label)) {
        error_log('[PHP Program ERROR] Không thể đặt quyền 0777 cho ' . $label . ': ' . $filePath);
    }
    return true;
}

// Chạy lệnh SSH đồng bộ và lấy đúng mã thoát. Phải chờ VBot dừng hẳn
// trước khi thay Config.json để tiến trình cũ không ghi dữ liệu từ RAM.
function vbotProgramRunSshCommand($connection, $command, &$output = null)
{
    $output = '';
    if (!$connection || !function_exists('ssh2_exec')) {
        return false;
    }
    $marker = '__VBOT_SSH_EXIT_' . bin2hex(random_bytes(8)) . '__';
    $wrappedCommand = '( ' . $command . ' ); vbot_exit_code=$?; printf "\\n' . $marker . '%s\\n" "$vbot_exit_code"';
    $stream = @ssh2_exec($connection, $wrappedCommand);
    if ($stream === false) {
        return false;
    }
    $errorStream = @ssh2_fetch_stream($stream, SSH2_STREAM_STDERR);
    stream_set_blocking($stream, true);
    if (is_resource($errorStream)) stream_set_blocking($errorStream, true);
    $stdout = stream_get_contents($stream);
    $stderr = is_resource($errorStream) ? stream_get_contents($errorStream) : '';
    if (is_resource($errorStream)) fclose($errorStream);
    fclose($stream);
    $output = trim($stdout . ($stderr !== '' ? "\n" . $stderr : ''));
    if (!preg_match('/' . preg_quote($marker, '/') . '(\\d+)/', $stdout, $matches)) {
        return false;
    }
    $output = trim(str_replace($matches[0], '', $output));
    return intval($matches[1]) === 0;
}

function vbotProgramNormalizePath($path)
{
    $path = str_replace('\\', '/', (string) $path);
    if ($path === '') {
        return '';
    }
    if ($path[0] !== '/' && !preg_match('/^[A-Za-z]:\//', $path)) {
        $path = str_replace('\\', '/', getcwd()) . '/' . $path;
    }
    $parts = [];
    foreach (explode('/', $path) as $part) {
        if ($part === '' || $part === '.') continue;
        if ($part === '..') {
            array_pop($parts);
        } else {
            $parts[] = $part;
        }
    }
    $prefix = preg_match('/^[A-Za-z]:/', $path) ? '' : '/';
    return rtrim($prefix . implode('/', $parts), '/');
}

function vbotProgramIsTemporaryPath($path)
{
    global $Download_Path, $Extract_Path;
    $target = vbotProgramNormalizePath($path);
    foreach ([$Download_Path, $Extract_Path] as $allowedPath) {
        $allowed = vbotProgramNormalizePath($allowedPath);
        if ($allowed !== '' && ($target === $allowed || strpos($target, $allowed . '/') === 0)) {
            return true;
        }
    }
    error_log('[PHP Program ERROR] Từ chối xóa đường dẫn ngoài thư mục tạm: ' . $path);
    return false;
}

#Đọc nội dung file Version.json
if (file_exists($Version_VBot_Program_filePath)) {
    $Version_VBot_Program = json_decode(file_get_contents($Version_VBot_Program_filePath), true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        $messages[] = 'Có lỗi xảy ra khi giải mã JSON: ' . json_last_error_msg();
        $Version_VBot_Program = null;
    }
} else {
    $messages[] = 'Tệp JSON không tồn tại tại đường dẫn: ' . $Version_VBot_Program_filePath;
    $Version_VBot_Program = null;
}
if (!is_array($Version_VBot_Program)) {
    $Version_VBot_Program = [
        'version' => 'Không xác định',
        'releaseDate' => 'Không xác định',
        'description' => ''
    ];
}

?>
<!DOCTYPE html>
<html lang="vi">
<?php
include 'html_head.php';
?>

<head>
    <style>
        .limited-height {
            max-height: 350px;
            overflow-y: auto;
            padding: 10px;
        }
    </style>
    <link rel="stylesheet" href="assets/vendor/prism/prism-tomorrow.min.css?v=<?php echo $Cache_UI_Ver; ?>">
</head>

<body>
    <?php
    include 'html_header_bar.php';
    include 'html_sidebar.php';
    $Limit_Backup_Files = $Config['backup_upgrade']['vbot_program']['backup']['limit_backup_files'];
    function replace_values_json_file($configNewPath, $configOldPath)
    {
        global $messages;
        $configNewContent = file_get_contents($configNewPath);
        $configOldContent = file_get_contents($configOldPath);
        if ($configNewContent === false || $configOldContent === false) {
            $messages[] = "<font color=red>- Lỗi khi đọc nội dung JSON từ một trong các tệp <b>$configNewPath</b> hoặc <b>$configOldPath</b> để chuyển dữ liệu</font>";
            error_log('[PHP Program ERROR] Không thể đọc dữ liệu chuyển cấu hình: ' . $configNewPath . ' | ' . $configOldPath);
            return false;
        }
        $configNewData = json_decode($configNewContent, true);
        $configOldData = json_decode($configOldContent, true);
        if ($configNewData === null || $configOldData === null) {
            $messages[] = "<font color=red>- Lỗi khi giải mã nội dung JSON từ một trong các tệp <b>$configNewPath</b> hoặc <b>$configOldPath</b> để chuyển dữ liệu</font>";
            return false;
        }
        $missingKeys = [];
        $unchangedKeys = [];
		#Thay thế giá trị Config.json
        function replace_recursive(&$newData, $oldData, &$missingKeys, &$unchangedKeys, $path = ''){
            global $messages;
            foreach ($oldData as $key => $oldValue) {
                $currentPath = $path ? $path . '=>' . $key : $key;
                if (array_key_exists($key, $newData)) {
                    if (is_array($oldValue) && is_array($newData[$key])) {
                        if (
                            array_keys($oldValue) === range(0, count($oldValue) - 1) &&
                            array_keys($newData[$key]) === range(0, count($newData[$key]) - 1)
                        ) {
                            if ($newData[$key] !== $oldValue) {
                                $newData[$key] = $oldValue;
                                #$messages[] = "<font color=green>- Đã thay thế toàn bộ mảng của: <b>'$currentPath'</b></font>";
                            } else {
                                $unchangedKeys[] = $currentPath;
                            }
                        } else {
                            replace_recursive($newData[$key], $oldValue, $missingKeys, $unchangedKeys, $currentPath);
                        }
                    } else {
                        if ($newData[$key] !== $oldValue) {
                            $newData[$key] = $oldValue;
                            $displayValue = is_bool($oldValue) ? ($oldValue ? 'true' : 'false') : ($oldValue === null ? 'null' : $oldValue);
                            #$messages[] = "<font color=green>- Đã thay thế giá trị của: </font> <font color=blue>'$currentPath'</font> thành: <font color=blue>$displayValue</font>";
                        } else {
                            $unchangedKeys[] = $currentPath;
                        }
                    }
                } else {
                    $missingKeys[] = $currentPath;
                    #$messages[] = "<font color=red>- Khóa '$currentPath' không tồn tại trong dữ liệu mới</font><br/>";
                }
            }
        }
        replace_recursive($configNewData, $configOldData, $missingKeys, $unchangedKeys);
        if (!empty($unchangedKeys)) {
            #$messages[] = "<font color=green>- Các khóa có giá trị không thay đổi:</font> <font color=blue>" . implode(', ', $unchangedKeys) . "</font><br/>";
        }
        if (!empty($missingKeys)) {
            $messages[] = "<font color=red>- Các khóa không tồn tại trong dữ liệu mới: <b>" . implode(', ', $missingKeys) . "</b></font><br/>";
        }
        if (!vbotProgramWriteJson($configNewPath, $configNewData, 'Config.json sau nâng cấp')) {
            $messages[] = "<font color=red>- Lỗi khi lưu dữ liệu vào tệp <b>'$configNewPath'</b></font><br/>";
            return false;
        }
        $messages[] = "<font color=green>- Các giá trị đã được thay thế và lưu vào tệp: <b>'$configNewPath'</b></font><br/>";
        return true;
    }

    #Hàm xóa thư mục và các file, thư mục con bên trong
    function deleteDirectory($dir){
        global $messages;
        if (!vbotProgramIsTemporaryPath($dir)) {
            $messages[] = "<font color=red>Từ chối xóa đường dẫn ngoài thư mục tạm: $dir</font>";
            return false;
        }
        if (!file_exists($dir)) {
            $messages[] = "<font color=red>Thư mục hoặc tệp $dir không tồn tại để xóa dữ liệu</font>";
            return false;
        }
        if (is_file($dir) || is_link($dir)) {
            return @unlink($dir);
        }
        $files = (scandir($dir) ?: []);
        foreach ($files as $file) {
            if ($file == '.' || $file == '..') {
                continue;
            }
            $filePath = rtrim($dir, '/') . '/' . $file;
            deleteDirectory($filePath);
        }
        return @rmdir($dir);
    }

    #Sao chép tệp có lựa chọn giữ lại file hoặc thư mục
    function copyFiles($source, $destination, $keepList = []){
        global $messages;
        if (!is_dir($source)) {
            $messages[] = "<font color=red>- Thư mục nguồn '$source' không tồn tại</font>";
            return false;
        }
        if (!is_dir($destination)) {
            if (!mkdir($destination, 0777, true) && !is_dir($destination)) {
                $messages[] = "<font color=red>- Không thể tạo thư mục đích '$destination'</font>";
                error_log('[PHP Program ERROR] Không thể tạo thư mục sao chép: ' . $destination);
                return false;
            }
            @chmod($destination, 0777);
        }
        $dir = opendir($source);
        if ($dir === false) {
            $messages[] = "<font color=red>- Không thể mở thư mục nguồn '$source'</font>";
            return false;
        }
        $copySucceeded = true;
        while (($file = readdir($dir)) !== false) {
            // Bỏ qua các thư mục hiện tại (.) và thư mục cha (..)
            if ($file != '.' && $file != '..') {
                $srcPath = rtrim($source, '/') . '/' . $file;
                $destPath = rtrim($destination, '/') . '/' . $file;
                if (vbotGoogleDrivePreserveCredential($destPath)) continue;
                if (in_array($file, $keepList)) {
                    $messages[] = "<font color=orange>- Bỏ qua tệp/thư mục: </font><font color=blue><b>$file</b></font>";
                    continue;
                }
                if (is_dir($srcPath)) {
                    if (!copyFiles($srcPath, $destPath, $keepList)) {
                        $copySucceeded = false;
                    }
                } else {
                    if (copy($srcPath, $destPath)) {
                        if (!vbotSetFullPermissions($destPath, 'tệp sao chép khi cập nhật VBot')) {
                            error_log('[PHP Program ERROR] Không thể đặt quyền 0777 cho tệp: ' . $destPath);
                        }
                        $messages[] = "<font color=green>- Đã sao chép tệp: </font><font color=blue><b>" . basename($srcPath) . "</b></font>";
                    } else {
                        $messages[] = "<font color=red>- Không thể sao chép tệp <b>'$srcPath'</b> đến <b>'$destPath'</b></font>";
                        error_log('[PHP Program ERROR] Sao chép thất bại: ' . $srcPath . ' -> ' . $destPath);
                        $copySucceeded = false;
                    }
                }
            }
        }
        closedir($dir);
        return $copySucceeded;
    }

    #Chỉ sao chép các tệp cần thiết từ thư mục nguồn sang thư mục đích
    //$files = ["Config.json", "resource/lang_keywords/vi-VN.json"];
    function copyFilesToDestination($sourceDir, $destinationDir, $files){
        global $messages;
        if (!is_dir($destinationDir)) {
            mkdir($destinationDir, 0777, true);
        }
        foreach ($files as $file) {
            $sourceFile = $sourceDir . $file;
            $destinationFile = $destinationDir . $file;
            if (file_exists($sourceFile)) {
                if (!copy($sourceFile, $destinationFile)) {
                    $messages[] = "<font color=red>- Không thể sao lưu <b>$file</b> vào bộ nhớ tạm</font><br>";
                    error_log('[PHP Program ERROR] Không thể sao lưu tệp trước nâng cấp: ' . $sourceFile . ' -> ' . $destinationFile);
                    return false;
                }
                vbotSetFullPermissions($destinationFile, 'tệp tạm khi cập nhật VBot');
                $messages[] = "<br/><font color=green>- Đã sao chép <b>$file</b> thành công vào bộ nhớ tạm để chuẩn bị di chuyển dữ liệu</font><br>";
            } else {
                $messages[] = "<font color=red>- Không tìm thấy tệp <b>$file</b> trong thư mục nguồn: <b>$sourceDir</b></font><br>";
            }
        }
        return true;
    }

    //Hàm xóa thư mục và nội dung bên trong chỉ dùng cho lúc cập nhật, không để Logs
    function deleteDir($dirPath){
        if (!vbotProgramIsTemporaryPath($dirPath)) return false;
        if (!is_dir($dirPath)) return;
        $files = (scandir($dirPath) ?: []);
        foreach ($files as $file) {
            if ($file == '.' || $file == '..') continue;
            $filePath = $dirPath . "/" . $file;
            if (is_dir($filePath)) {
                deleteDir($filePath);
            } else {
                unlink($filePath);
            }
        }
        rmdir($dirPath);
    }

    #Xóa nội dungtrong thư mục, không xóa thư mục cha
    function delete_in_Dir($dirPath){
        if (!vbotProgramIsTemporaryPath($dirPath)) return false;
        if (!is_dir($dirPath)) return;
        $files = (scandir($dirPath) ?: []);
        foreach ($files as $file) {
            if ($file == '.' || $file == '..') continue;
            $filePath = $dirPath . "/" . $file;
            if (is_dir($filePath)) {
                delete_in_Dir($filePath);
            } else {
                unlink($filePath);
            }
        }
    }

    #Tạo Thư mục
    function createDirectory($directory){
        global $messages;
        if (!is_dir($directory)) {
            if (mkdir($directory, 0777, true)) {
                vbotSetFullPermissions($directory, 'thư mục tạm VBot');
                $messages[] = "<font color=green>- Thư mục <b>'$directory'</b> đã được tạo thành công và quyền truy cập đã được đặt là 0777</font>";
            } else {
                $messages[] = "<font color=red>- Không thể tạo thư mục <b>'$directory'</b></font>";
            }
        }
    }

    #Giải nén tệp .tar.gz
    function extractTarGz($tarFilePath, $extractTo){
        global $messages;
        if (!is_file($tarFilePath) || !preg_match('/\.tar\.gz$/i', $tarFilePath)) {
            $messages[] = "<font color=red>- Tệp Sao Lưu: <b>'$tarFilePath'</b> không tồn tại</font>";
            return false;
        }
        if (!vbotProgramIsTemporaryPath($extractTo)) {
            $messages[] = "<font color=red>- Thư mục giải nén không hợp lệ</font>";
            return false;
        }
        if (!is_dir($extractTo) && !mkdir($extractTo, 0777, true) && !is_dir($extractTo)) {
            $messages[] = "<font color=red>- Không thể tạo thư mục giải nén</font>";
            return false;
        }
        $listCommand = "tar -tzf " . escapeshellarg($tarFilePath) . " 2>&1";
        exec($listCommand, $archiveEntries, $listResult);
        if ($listResult !== 0 || empty($archiveEntries)) {
            $messages[] = "<font color=red>- Tệp sao lưu bị lỗi hoặc không đọc được danh sách nội dung</font>";
            error_log('[PHP Program ERROR] Không thể đọc archive: ' . $tarFilePath . ' | ' . implode(' ', $archiveEntries));
            return false;
        }
        foreach ($archiveEntries as $entry) {
            $entry = str_replace('\\', '/', trim($entry));
            if ($entry === '' || $entry[0] === '/' || preg_match('/(^|\/)\.\.($|\/)/', $entry)) {
                $messages[] = "<font color=red>- Tệp sao lưu chứa đường dẫn không an toàn, đã hủy giải nén</font>";
                error_log('[PHP Program ERROR] Archive chứa đường dẫn không an toàn: ' . $entry);
                return false;
            }
        }
        exec("tar -tvzf " . escapeshellarg($tarFilePath) . " 2>&1", $archiveDetails, $detailResult);
        if ($detailResult !== 0 || empty($archiveDetails)) return false;
        foreach ($archiveDetails as $detail) {
            $type = substr(ltrim((string) $detail), 0, 1);
            if (in_array($type, ['l', 'h', 'b', 'c', 'p'], true)) {
                error_log('[PHP Program ERROR] Archive chứa liên kết hoặc entry đặc biệt không an toàn: ' . $detail);
                return false;
            }
        }
        $command = "tar -xzf " . escapeshellarg($tarFilePath) . " -C " . escapeshellarg($extractTo);
        exec($command, $output, $returnVar);
        if ($returnVar === 0) {
            return true;
        } else {
            error_log('[PHP Program ERROR] Giải nén thất bại (' . $returnVar . '): ' . $tarFilePath . ' | ' . implode(' ', $output));
            return false;
        }
    }

    #Tải xuống repo git, không dùng lệnh git clone
    function downloadGitRepoAsNamedZip($repoUrl, $destinationDir){
        global $messages, $Config;
        $updateBranch = vbotDefaultUpdateBranch($Config ?? null);
        $messages[] = "<font color=green>- Đang tiến hành tải xuống bản cập nhật (nhánh: <b>" . htmlspecialchars($updateBranch, ENT_QUOTES, 'UTF-8') . "</b>)...</font>";
        $repoName = basename(parse_url($repoUrl, PHP_URL_PATH));
        $zipFile = $destinationDir . "/" . $repoName . ".zip";
        $partialFile = $zipFile . '.part';
        $zipUrl = rtrim($repoUrl, '/') . "/archive/refs/heads/" . rawurlencode($updateBranch) . ".zip";
        if (!is_dir($destinationDir)) {
            if (!mkdir($destinationDir, 0777, true) && !is_dir($destinationDir)) {
                $messages[] = "<font color=red>- Không thể tạo thư mục tải bản cập nhật</font>";
                return null;
            }
        }
        if (!function_exists('curl_init')) {
            $messages[] = "<font color=red>- PHP chưa cài extension cURL để tải bản cập nhật</font>";
            error_log('[UPGRADE PROGRAM ERROR] [kiểm tra môi trường] PHP thiếu cURL');
            return null;
        }

        ignore_user_abort(true);
        @set_time_limit(600);
        @unlink($partialFile);
        @unlink($zipFile);
        $downloaded = false;
        $retryDelays = [2, 5];
        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $output = @fopen($partialFile, 'wb');
            if ($output === false) {
                $lastError = error_get_last();
                error_log('[UPGRADE PROGRAM ERROR] [ghi tệp] Không thể mở tệp tạm: ' . $partialFile
                    . ' | ' . ($lastError['message'] ?? 'không rõ nguyên nhân'));
                break;
            }

            $curl = curl_init($zipUrl);
            $curlOptions = [
                CURLOPT_FILE => $output,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_CONNECTTIMEOUT => 15,
                CURLOPT_TIMEOUT => 300,
                CURLOPT_USERAGENT => 'VBot-Program-Updater/1.0',
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_FAILONERROR => false,
            ];
            // Lần cuối dùng IPv4 để vượt qua mạng có IPv6 chập chờn.
            if ($attempt === 3 && defined('CURLOPT_IPRESOLVE') && defined('CURL_IPRESOLVE_V4')) {
                $curlOptions[CURLOPT_IPRESOLVE] = CURL_IPRESOLVE_V4;
            }
            curl_setopt_array($curl, $curlOptions);
            $curlResult = curl_exec($curl);
            $curlErrorNumber = curl_errno($curl);
            $curlError = curl_error($curl);
            $httpCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
            curl_close($curl);
            fflush($output);
            fclose($output);
            clearstatcache(true, $partialFile);
            $downloadSize = is_file($partialFile) ? (int) filesize($partialFile) : 0;

            if ($curlResult !== false && $curlErrorNumber === 0 && $httpCode === 200 && $downloadSize >= 1024) {
                $downloaded = true;
                break;
            }

            error_log('[UPGRADE PROGRAM ERROR] [tải xuống] Lần ' . $attempt
                . ' thất bại | HTTP ' . $httpCode . ' | cURL ' . $curlErrorNumber . ': '
                . ($curlError !== '' ? $curlError : 'không có thông báo') . ' | bytes=' . $downloadSize);
            @unlink($partialFile);
            if ($attempt < 3) {
                sleep($retryDelays[$attempt - 1]);
            }
        }

        if (!$downloaded || !@rename($partialFile, $zipFile)) {
            $lastError = error_get_last();
            @unlink($partialFile);
            @unlink($zipFile);
            $messages[] = "<font color=red>- Không thể tải dữ liệu cập nhật từ GitHub sau 3 lần thử</font>";
            error_log('[PHP Program ERROR] Không thể hoàn tất tệp tải về: ' . $zipUrl
                . ' | ' . ($lastError['message'] ?? 'xem các lỗi tải xuống phía trước'));
            return null;
        }

        clearstatcache(true, $zipFile);
        if (!is_file($zipFile) || filesize($zipFile) < 1024) {
            $messages[] = "<font color=red>- Gói ZIP tải về bị rỗng hoặc quá nhỏ</font>";
            error_log('[UPGRADE PROGRAM ERROR] [kiểm tra tải xuống] ZIP không hợp lệ: ' . $zipFile);
            @unlink($zipFile);
            return null;
        }
        error_log('[UPGRADE PROGRAM INFO] SHA-256 gói tải về: ' . hash_file('sha256', $zipFile));
        if (!vbotSetFullPermissions($zipFile, 'tệp ZIP cập nhật VBot')) {
            error_log('[PHP Program ERROR] Không thể đặt quyền 0777 cho: ' . $zipFile);
        }
        if (!class_exists('ZipArchive')) {
            $messages[] = "<font color=red>- PHP chưa cài extension ZipArchive</font>";
            error_log('[UPGRADE PROGRAM ERROR] [kiểm tra môi trường] PHP thiếu ZipArchive');
            @unlink($zipFile);
            return null;
        }
        $zip = new ZipArchive;
        $messages[] = "<font color=green>- Tải xuống thành công, đang tiến hành giải nén dữ liệu...</font>";
        if ($zip->open($zipFile, ZipArchive::CHECKCONS) === TRUE) {
            for ($zipIndex = 0; $zipIndex < $zip->numFiles; $zipIndex++) {
                $entryName = str_replace('\\', '/', $zip->getNameIndex($zipIndex));
                if ($entryName === '' || $entryName[0] === '/' || preg_match('/(^|\/)\.\.($|\/)/', $entryName)) {
                    $zip->close();
                    @unlink($zipFile);
                    $messages[] = "<font color=red>- Tệp cập nhật chứa đường dẫn không an toàn</font>";
                    error_log('[PHP Program ERROR] ZIP chứa đường dẫn không an toàn: ' . $entryName);
                    return null;
                }
                $zipOpsys = 0;
                $zipAttributes = 0;
                if ($zip->getExternalAttributesIndex($zipIndex, $zipOpsys, $zipAttributes)) {
                    $entryType = ($zipAttributes >> 16) & 0170000;
                    if ($entryType === 0120000) {
                        $zip->close();
                        @unlink($zipFile);
                        $messages[] = "<font color=red>- Tệp cập nhật chứa symbolic link không an toàn</font>";
                        error_log('[PHP Program ERROR] ZIP chứa symbolic link: ' . $entryName);
                        return null;
                    }
                }
            }
            if (!$zip->extractTo($destinationDir)) {
                $zip->close();
                @unlink($zipFile);
                $messages[] = "<font color=red>- Không thể giải nén dữ liệu cập nhật</font>";
                error_log('[UPGRADE PROGRAM ERROR] [giải nén] ZipArchive::extractTo thất bại');
                return null;
            }
            $zip->close();
            $extractedFolder = vbotFindExtractedZipRoot($destinationDir, [$repoName . '-' . $updateBranch, $repoName . '-main']);
            if (!unlink($zipFile)) {
                error_log('[PHP Program ERROR] Không thể xóa tệp ZIP tạm: ' . $zipFile);
            }
            $htmlFolder = $extractedFolder . "/html";
            if (is_dir($htmlFolder)) {
                deleteDir($htmlFolder);
            }
            vbotSetFullPermissions($extractedFolder, 'thư mục giải nén cập nhật VBot');
            //$messages[] = "Giải nén dữ liệu thành công, tiến hành nâng cấp...";
            return $extractedFolder;
        } else {
            $messages[] = "Có Lỗi Xảy Ra, không thể giải nén được giữ liệu đã tải xuống, đã dừng tiến trình";
            error_log('[UPGRADE PROGRAM ERROR] [kiểm tra ZIP] Gói ZIP hỏng hoặc không nhất quán');
            @unlink($zipFile);
            return null;
        }
    }

    #function Backup Chương trình VBot
    function backup_data($Exclude_Files_Folder, $Exclude_File_Format){
        global $VBot_Offline, $Config, $messages, $HTML_VBot_Offline, $Limit_Backup_Files, $Backup_Dir_Save_VBot, $Version_VBot_Program;
        if (!is_dir($Backup_Dir_Save_VBot)) {
            if (mkdir($Backup_Dir_Save_VBot, 0777, true)) {
                $messages[] = "<font color=blue>- Thư mục đã được tạo: <b>$Backup_Dir_Save_VBot</b></font>";
                vbotSetFullPermissions($Backup_Dir_Save_VBot, 'thư mục backup VBot');
            } else {
                $messages[] = "<font color=red>- Lỗi, Không thể tạo thư mục: <b>$Backup_Dir_Save_VBot</b></font>";
                return null;
            }
        }
        $excludeRules = vbotBackupPrepareExclusions($Exclude_Files_Folder, $Exclude_File_Format, $messages, 'PROGRAM BACKUP');
        if ($excludeRules === null) return null;
        $Version_VBot_Program_releaseDate = preg_replace('/[^0-9A-Za-z._-]/', '-', (string) ($Version_VBot_Program['releaseDate'] ?? 'unknown-date'));
        $Version_VBot_Program_version = preg_replace('/[^0-9A-Za-z._-]/', '-', (string) ($Version_VBot_Program['version'] ?? 'unknown-version'));
        $Backup_File_Name = $Backup_Dir_Save_VBot . '/VBot_Program_' . date('dmY_His') . '_' . $Version_VBot_Program_releaseDate . '_' . $Version_VBot_Program_version . '.tar.gz';
        $tarCommand = "tar -czvf " . escapeshellarg($Backup_File_Name) . " -C " . escapeshellarg($VBot_Offline);
        foreach ($excludeRules['folders'] as $item) {
            $tarCommand .= " --exclude=" . escapeshellarg($item);
        }
        foreach ($excludeRules['format_patterns'] as $pattern) {
            $tarCommand .= " --exclude=" . escapeshellarg($pattern);
        }
        $tarCommand .= " . --warning=all 2>&1";
        exec($tarCommand, $output, $returnCode);
        if ($returnCode === 0) {
            if (!vbotBackupValidateArchiveExclusions($Backup_File_Name, $excludeRules, $messages, 'PROGRAM BACKUP')) {
                @unlink($Backup_File_Name);
                return null;
            }
            if (!vbotSetFullPermissions($Backup_File_Name, 'tệp backup VBot')) {
                error_log('[PHP Program ERROR] Không thể đặt quyền 0777 cho backup: ' . $Backup_File_Name);
            }
            $messages[] = "<font color=green>- Tạo bản sao lưu chương trình VBot thành công:</font> <font color=blue><a title='Tải Xuống file backup: " . basename($Backup_File_Name) . "' onclick=\"downloadFile('" . $HTML_VBot_Offline . "/" . $Backup_File_Name . "')\">" . basename($Backup_File_Name) . "</a></font> <a title='Tải Xuống file backup: " . basename($Backup_File_Name) . "' onclick=\"downloadFile('" . $HTML_VBot_Offline . "/" . $Backup_File_Name . "')\"><font color=green>Tải Xuống</font></a>";
            /*
          // Hiển thị các file và thư mục đã nén
          $messages[] = "<br/>- Các file và thư mục đã được sao lưu và đóng gói vào tệp <b>".basename($Backup_File_Name)."</b>";
          foreach ($output as $line) {
              $messages[] = "<font color=blue>".$line."</font>";
          }
          // Kiểm tra và hiển thị các file và thư mục bị bỏ qua
          $messages[] = "<br/><font color=red><b>- Các file và thư mục không được sao lưu:</b></font>";
          foreach ($Exclude_Files_Folder as $item) {
              $messages[] = "<font color=red>- Thư mục: <b>".$item."</b> không được sao lưu</font>";
          }
          foreach ($Exclude_File_Format as $ext) {
              $messages[] = "<font color=red>- Tệp có phần mở rộng: <b>'$ext'</b> không được sao lưu</font>";
          }
			*/
            $Backup_File_Names = (glob($Backup_Dir_Save_VBot . '/*.tar.gz') ?: []);
            $numBackupFiles = count($Backup_File_Names);
            $Limit_Backup_Files = max(1, intval($Limit_Backup_Files));
            if ($numBackupFiles > $Limit_Backup_Files) {
                usort($Backup_File_Names, function ($a, $b) {
                    return filemtime($a) - filemtime($b);
                });
                $filesToDelete = array_slice($Backup_File_Names, 0, $numBackupFiles - $Limit_Backup_Files);
                foreach ($filesToDelete as $file) {
                    if (unlink($file)) {
                        $messages[] = "<br/>- Số lượng tệp tin sao lưu trên hệ thống vượt quá giới hạn là: <b>$Limit_Backup_Files</b>, đã xóa file cũ nhất: <font color=red><b>" . basename($file) . "</b></font>";
                    } else {
                        error_log('[PHP Program ERROR] Không thể xóa backup cũ: ' . $file);
                    }
                }
            }
            return $Backup_File_Name;
        } else {
            $messages[] = '<br/></font color=red>- Lỗi khi nén thư mục. Mã lỗi: ' . $returnCode . '</font>';
            $messages[] = implode('<br>', $output);
            return null;
        }
    }

    #Biến toàn cục $libPath_exist kiểm tra xem thư viện google Cloud Drive có tồn tại hay không
    $libPath_exist = false;
    if ($google_cloud_drive_active === true) {
        $libPath = '/home/' . $GET_current_USER . '/_VBot_Library/google-api-php-client/vendor/autoload.php';
        if (file_exists($libPath)) {
            require $libPath;
            $libPath_exist = true;
        } else {
            $libPath_exist = false;
            $messages[] = "<font color=red>Thư viện <b>Google API PHP Client</b> chưa được cấu hình</font>";
            $messages[] = "<br/><font color=red><a href='GCloud_Drive.php'>Nhấn Vào Đây Để Tới Trang  <button class='btn btn-primary rounded-pill' type='button'>Cấu Hình</button></a></font>";
        }
    }
    use Google\Client;
    use Google\Service\Drive;
    use Google\Service\Drive\DriveFile;

    #Nếu có thư viện tồn tại là true, kiểm tra tiếp
    if ($libPath_exist === true) {
        $authConfigPath = 'includes/other_data/Google_Driver_PHP/client_secret.json';
        $tokenPath = 'includes/other_data/Google_Driver_PHP/verify_token.json';
        $accessToken = json_decode(file_get_contents($tokenPath), true);
        if (!isset($accessToken['access_token'])) {
            $libPath_exist = false;
            $messages[] = "<font color=red>Google Cloud Drive chưa được cấu hình Để Lấy Mã Truy Cập Xác Thực Token, hãy nhấn vào nút bên dưới để chuyển sang tab Cấu Hình</font>";
            $messages[] = '<br/><a href="GCloud_Drive.php"><button type="button" class="btn btn-primary rounded-pill">Cấu Hình Google Cloud Drive</button></a>';
        } else {
            $libPath_exist = true;
            $client = new Client();
            $client->setAuthConfig($authConfigPath);
            $client->addScope(Drive::DRIVE_FILE);
            $client->setAccessToken($accessToken);
            if ($client->isAccessTokenExpired()) {
                if ($client->getRefreshToken()) {
                    $token = vbotGoogleDriveRefreshToken($client, $tokenPath, $accessToken);
                    if (isset($token['access_token'])) {
                        $accessToken = array_merge($accessToken, $token);
                        $client->setAccessToken($accessToken);
                        $libPath_exist = true;
                        $messages[] = '<font color=green>- Tự động làm mới và cập nhật Token Google Cloud Drive Thành Công</font>';
                    } else {
                        $libPath_exist = false;
                        $messages[] = '<font color=green>- Xảy ra lỗi, Token Làm Mới Không Tồn Tại Để Xác Thực</font>';
                        $messages[] = '<br/><a href="GCloud_Drive.php"><button type="button" class="btn btn-primary rounded-pill">Cấu Hình Google Cloud Drive</button></a>';
                    }
                } else {
                    $libPath_exist = false;
                    $messages[] = "<font color=red>- Không có Token Làm Mới, Hãy kiểm tra lại cấu hình Google Cloud Drive</font>";
                    $messages[] = '<br/><a href="GCloud_Drive.php"><button type="button" class="btn btn-primary rounded-pill">Cấu Hình Google Cloud Drive</button></a>';
                }
            }
        }
    }

    // Chương trình không được tự ghi đè Python/Cython trong khi VBot
    // đang chạy. WebUI chỉ yêu cầu Update_Manager; transient updater sẽ phát
    // xong âm báo, dừng service, thay tệp và restart đúng một lần.
    function vbotProgramUploadBackupToGoogleDrive($backupPath, &$errorMessage)
    {
        global $Config, $authConfigPath, $tokenPath, $accessToken, $google_cloud_drive_sharing_permission;
        try {
            if (!is_file($backupPath) || filesize($backupPath) <= 0) throw new RuntimeException('Tệp backup cục bộ không tồn tại hoặc rỗng');
            $client = new Client();
            $client->setAuthConfig($authConfigPath);
            $client->addScope(Drive::DRIVE_FILE);
            $client->setAccessToken($accessToken);
            if ($client->isAccessTokenExpired()) {
                if (!$client->getRefreshToken()) throw new RuntimeException('Không có refresh token Google Drive');
                $refreshed = vbotGoogleDriveRefreshToken($client, $tokenPath, $accessToken);
                if (empty($refreshed['access_token'])) throw new RuntimeException('Không thể làm mới token Google Drive');
                $accessToken = array_merge($accessToken, $refreshed);
                $client->setAccessToken($accessToken);
            }
            $service = new Drive($client);
            $escapeName = static function ($name) { return str_replace(["\\", "'"], ["\\\\", "\\'"], (string) $name); };
            $parentName = (string) $Config['backup_upgrade']['google_cloud_drive']['backup_folder_name'];
            $childName = (string) $Config['backup_upgrade']['google_cloud_drive']['backup_folder_vbot_name'];
            $findFolder = static function ($service, $name, $parentId = null) use ($escapeName) {
                $query = "mimeType='application/vnd.google-apps.folder' and name='" . $escapeName($name) . "' and trashed=false";
                if ($parentId !== null) $query .= " and '" . $parentId . "' in parents";
                $response = $service->files->listFiles(['q' => $query, 'fields' => 'files(id,name)', 'pageSize' => 1]);
                return count($response->files) > 0 ? $response->files[0]->id : null;
            };
            $parentId = $findFolder($service, $parentName);
            if ($parentId === null) {
                $folder = $service->files->create(new DriveFile(['name' => $parentName, 'mimeType' => 'application/vnd.google-apps.folder']), ['fields' => 'id']);
                $parentId = $folder->id;
            }
            $childId = $findFolder($service, $childName, $parentId);
            if ($childId === null) {
                $folder = $service->files->create(new DriveFile(['name' => $childName, 'mimeType' => 'application/vnd.google-apps.folder', 'parents' => [$parentId]]), ['fields' => 'id']);
                $childId = $folder->id;
            }
            $uploaded = $service->files->create(
                new DriveFile(['name' => basename($backupPath), 'parents' => [$childId]]),
                ['data' => file_get_contents($backupPath), 'mimeType' => mime_content_type($backupPath) ?: 'application/gzip', 'uploadType' => 'multipart', 'fields' => 'id,name,createdTime']
            );
            if (empty($uploaded->id)) throw new RuntimeException('Google Drive không trả về ID tệp đã tải lên');
            foreach ([$parentId, $childId, $uploaded->id] as $driveId) {
                if (!vbotGoogleDriveApplySharing($service, $driveId, $google_cloud_drive_sharing_permission)) {
                    throw new RuntimeException('Không thể áp dụng quyền chia sẻ Google Drive');
                }
            }
            $response = $service->files->listFiles(['q' => "mimeType != 'application/vnd.google-apps.folder' and '" . $childId . "' in parents and trashed=false", 'fields' => 'files(id,name,createdTime)', 'pageSize' => 1000]);
            $files = $response->files;
            foreach ($files as $driveFile) vbotGoogleDriveApplySharing($service, $driveFile->id, $google_cloud_drive_sharing_permission);
            usort($files, static function ($left, $right) { return strtotime((string) $left->createdTime) <=> strtotime((string) $right->createdTime); });
            $limit = max(1, (int) $Config['backup_upgrade']['google_cloud_drive']['limit_backup_files']);
            while (count($files) > $limit) $service->files->delete(array_shift($files)->id);
            return true;
        } catch (Throwable $error) {
            $errorMessage = $error->getMessage();
            error_log('[PHP Program ERROR] Tải backup cập nhật lên Google Drive thất bại: ' . $errorMessage);
            return false;
        }
    }

    function vbotStartManagedProgramUpdate($port, $apiKey, $restartRequired, $soundNotification, array $keepEntries,
                                           $backupBeforeUpdate, array $backupExcludes, array $backupExcludeFormats,
                                           &$errorMessage, &$apiUnavailable)
    {
        $apiUnavailable = false;
        if (!function_exists('curl_init')) {
            $errorMessage = 'PHP thiếu extension cURL';
            $apiUnavailable = true;
            return false;
        }
        $payload = json_encode([
            'type' => 3,
            'data' => 'update',
            'action' => !empty($_POST['update_both_program_and_webui']) ? 'both' : 'program',
            'restart_required' => (bool) $restartRequired,
            'sound_notification' => (bool) $soundNotification,
            'keep_entries' => array_values($keepEntries),
            'backup_before_update' => (bool) $backupBeforeUpdate,
            'backup_excludes' => array_values($backupExcludes),
            'backup_exclude_formats' => array_values($backupExcludeFormats),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($payload === false) {
            $errorMessage = 'Không thể mã hóa yêu cầu cập nhật';
            return false;
        }
        $headers = ['Content-Type: application/json'];
        if (is_string($apiKey) && trim($apiKey) !== '') {
            $headers[] = 'VBot-API-Key: ' . trim($apiKey);
        }
        $curl = curl_init('http://127.0.0.1:' . intval($port) . '/');
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
        ]);
        $response = curl_exec($curl);
        $curlError = curl_error($curl);
        $httpCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        $apiUnavailable = ($response === false || $httpCode === 0);
        $decoded = is_string($response) ? json_decode($response, true) : null;
        if ($httpCode === 202 && is_array($decoded) && !empty($decoded['success'])) {
            return true;
        }
        $errorMessage = is_array($decoded) && !empty($decoded['message'])
            ? (string) $decoded['message']
            : ($curlError !== '' ? $curlError : 'VBot API trả HTTP ' . $httpCode);
        error_log('[PHP Program ERROR] Không thể bắt đầu updater độc lập: ' . $errorMessage);
        return false;
    }

    // Khi VBot/API không chạy, WebUI khởi động updater trong systemd user unit
    // của tài khoản SSH. Unit này độc lập với PHP/Apache và tiếp tục chạy sau
    // khi request WebUI kết thúc.
    function vbotStartStandaloneProgramUpdate(
        $sshHost,
        $sshPort,
        $sshUser,
        $sshPassword,
        $vbotRoot,
        $restartRequired,
        $soundNotification,
        array $keepEntries,
        $backupBeforeUpdate,
        array $backupExcludes,
        array $backupExcludeFormats,
        &$errorMessage
    ) {
        if (!function_exists('ssh2_connect') || !function_exists('ssh2_auth_password')) {
            $errorMessage = 'PHP thiếu extension SSH2 để chạy updater dự phòng';
            return false;
        }
        $root = realpath(rtrim((string) $vbotRoot, '/\\'));
        $script = $root !== false ? realpath($root . DIRECTORY_SEPARATOR . 'Manual_Update_Program.py') : false;
        if ($root === false || $script === false || dirname($script) !== $root || !is_file($script)) {
            $errorMessage = 'Không tìm thấy Manual_Update_Program.py hợp lệ trong thư mục VBot';
            return false;
        }
        $connection = @ssh2_connect((string) $sshHost, intval($sshPort));
        if (!$connection || !@ssh2_auth_password($connection, (string) $sshUser, (string) $sshPassword)) {
            $errorMessage = 'Không thể xác thực SSH để chạy updater dự phòng';
            return false;
        }
        $unit = 'vbot-webui-update-program-' . time() . '-' . bin2hex(random_bytes(3));
        $arguments = ['python3', $script, '--branch', vbotDefaultUpdateBranch($GLOBALS['Config'] ?? null)];
        if (!empty($_POST['update_both_program_and_webui'])) $arguments[] = '--both';
        if ($soundNotification) {
            $arguments[] = '--start-sound';
        } else {
            $arguments[] = '--no-result-sound';
        }
        if (!$restartRequired) {
            $arguments[] = '--no-restart';
        }
        $arguments[] = '--no-configured-keep';
        foreach ($keepEntries as $keepEntry) {
            $arguments[] = '--keep';
            $arguments[] = (string) $keepEntry;
        }
        $arguments[] = $backupBeforeUpdate ? '--backup-before-update' : '--no-backup-before-update';
        $arguments[] = '--no-configured-backup-excludes';
        foreach ($backupExcludes as $backupExclude) {
            $arguments[] = '--backup-exclude';
            $arguments[] = (string) $backupExclude;
        }
        foreach ($backupExcludeFormats as $backupFormat) {
            $arguments[] = '--backup-exclude-format';
            $arguments[] = (string) $backupFormat;
        }
        $command = 'systemd-run --user --collect --quiet --no-block'
            . ' --unit=' . escapeshellarg($unit)
            . ' --working-directory=' . escapeshellarg($root)
            . ' -- ' . implode(' ', array_map('escapeshellarg', $arguments));
        $output = '';
        if (!vbotProgramRunSshCommand($connection, $command, $output)) {
            $errorMessage = 'systemd không nhận updater dự phòng'
                . ($output !== '' ? ': ' . $output : '');
            error_log('[PHP Program ERROR] ' . $errorMessage);
            return false;
        }
        return true;
    }

    #Sao Lưu chương trình VBot
    if (isset($_POST['Backup_Upgrade_Program'])) {
        $messages = [];
        $Backup_Upgrade_Program = $_POST['Backup_Upgrade_Program'];
        $Exclude_Files_Folder = isset($_POST['exclude_files_folder']) ? $_POST['exclude_files_folder'] : [];
        $Exclude_File_Format = isset($_POST['exclude_file_format']) ? $_POST['exclude_file_format'] : [];
        $Exclude_Files_Folder = is_array($Exclude_Files_Folder) ? $Exclude_Files_Folder : [];
        $Exclude_File_Format = is_array($Exclude_File_Format) ? $Exclude_File_Format : [];
        $Backup_To_Cloud = $_POST['vbot_program_cloud_backup'] ?? '';
        $upgradeLockHandle = null;
        $upgradeMarkerPath = null;
        $programUpgradeAllowed = true;
        $programResultPublished = false;
        if ($Backup_Upgrade_Program === "yes_vbot_upgrade") {
            $managedUpdateError = '';
            $vbotApiUnavailable = false;
            $managedRestart = isset($_POST['auto_restart_vbot']);
            $managedSound = isset($_POST['sound_updated_the_program_successfully']);
            $managedBackup = isset($_POST['make_a_backup_before_updating']);
            $managedKeepEntries = isset($_POST['keep_the_file_folder']) && is_array($_POST['keep_the_file_folder'])
                ? array_values(array_filter($_POST['keep_the_file_folder'], 'is_string'))
                : [];
            $managedBackupForUpdater = $managedBackup;
            $managedPreflightReady = true;
            $managedCloudRequested = $managedBackup
                && (($_POST['vbot_program_cloud_backup_khi_cap_nhat'] ?? '') === 'gdrive');
            if ($managedCloudRequested) {
                if (!$google_cloud_drive_active || !$libPath_exist) {
                    $managedPreflightReady = false;
                    $managedUpdateError = 'Google Drive chưa được kích hoạt hoặc chưa xác thực đầy đủ';
                } else {
                    $messages[] = '<font color=blue>- WebUI đang tạo backup trước khi bàn giao cập nhật cho Python.</font><br/>';
                    $managedBackupPath = backup_data($Exclude_Files_Folder, $Exclude_File_Format);
                    if ($managedBackupPath === null) {
                        $managedPreflightReady = false;
                        $managedUpdateError = 'Không thể tạo backup trước khi cập nhật';
                    } else {
                        // Backup local đã hoàn tất nên Python không tạo thêm bản trùng lặp.
                        $managedBackupForUpdater = false;
                        $cloudError = '';
                        if (!vbotProgramUploadBackupToGoogleDrive($managedBackupPath, $cloudError)) {
                            // Google Drive chỉ là bản dự phòng phụ; lỗi Cloud không được chặn cập nhật.
                            $messages[] = '<font color=orange>- Cảnh báo: backup local đã an toàn nhưng không thể tải lên Google Drive: '
                                . htmlspecialchars($cloudError, ENT_QUOTES, 'UTF-8')
                                . '. Quá trình cập nhật vẫn tiếp tục.</font><br/>';
                        } else {
                            $messages[] = '<font color=green>- Backup trước cập nhật đã được tải lên Google Drive; Python sẽ không tạo backup trùng lặp.</font><br/>';
                        }
                    }
                }
            }
            if ($managedPreflightReady && vbotStartManagedProgramUpdate(
                $Port_API,
                $API_AUTH_KEY,
                $managedRestart,
                $managedSound,
                $managedKeepEntries,
                $managedBackupForUpdater,
                $Exclude_Files_Folder,
                $Exclude_File_Format,
                $managedUpdateError,
                $vbotApiUnavailable
            )) {
                $messages[] = "<font color=green><b>- Đã bàn giao cập nhật cho VBot Update Manager. Âm báo sẽ phát xong trước khi service dừng và thay tệp.</b></font><br/>";
                $Backup_Upgrade_Program = "managed_update_started";
            } else {
                $standaloneUpdateError = '';
                if ($managedPreflightReady && $vbotApiUnavailable && vbotStartStandaloneProgramUpdate(
                    $ssh_host,
                    $ssh_port,
                    $ssh_user,
                    $ssh_password,
                    $VBot_Offline,
                    $managedRestart,
                    $managedSound,
                    $managedKeepEntries,
                    $managedBackupForUpdater,
                    $Exclude_Files_Folder,
                    $Exclude_File_Format,
                    $standaloneUpdateError
                )) {
                    $messages[] = "<font color=green><b>- VBot API không hoạt động; WebUI đã tự khởi động updater độc lập qua systemd.</b></font><br/>";
                    $Backup_Upgrade_Program = "standalone_update_started";
                } else {
                    if (!$vbotApiUnavailable) {
                        $standaloneUpdateError = 'không chạy fallback vì API vẫn hoạt động và đã từ chối yêu cầu';
                    }
                    $messages[] = "<font color=red><b>- Không thể bắt đầu cập nhật an toàn.</b> API: "
                        . htmlspecialchars($managedUpdateError, ENT_QUOTES, 'UTF-8')
                        . "; updater dự phòng: "
                        . htmlspecialchars($standaloneUpdateError, ENT_QUOTES, 'UTF-8') . "</font><br/>";
                    // Tuyệt đối không fallback sang ghi đè module trong tiến trình PHP.
                    $Backup_Upgrade_Program = "managed_update_failed";
                }
            }
        }
        if (in_array($Backup_Upgrade_Program, ['managed_update_started', 'standalone_update_started'], true)) {
            if (!empty($_POST['update_both_program_and_webui'])) {
                $messages[] = "Đã chọn cập nhật chung từ một gói ZIP. Chương trình trước, WebUI sau.";
            }
            vbotClearBothUpdatesSessionCache();
            $bothUpdatesAvailable = false;
        }
        if ($Backup_Upgrade_Program === "yes_vbot_upgrade") {
            $programUpgradeAllowed = vbotAcquireUpgradeLock(
                $VBot_Offline,
                $messages,
                'PROGRAM',
                $upgradeLockHandle,
                $upgradeMarkerPath
            );
            if ($programUpgradeAllowed) {
                // Registered after lock cleanup: publish failures only after the
                // update has stopped writing files and released its lock.
                register_shutdown_function(function () use (&$programResultPublished, $VBot_Offline) {
                    if (!$programResultPublished) {
                        vbotProgramWriteJson($VBot_Offline . '.vbot_update_result.json', [
                            'target' => 'program',
                            'status' => 'error',
                            'message' => 'Cập nhật chương trình VBot thất bại; xem nhật ký cập nhật để biết chi tiết',
                            'finished_at' => time(),
                            'restart_required' => true,
                            'service' => 'VBot_Offline.service',
                        ], 'kết quả cập nhật chương trình thất bại');
                    }
                });
            }
        }
        if (!in_array($Backup_Upgrade_Program, ['managed_update_started', 'standalone_update_started', 'managed_update_failed'], true)) {
            foreach ($directoriessss as $directory) {
                createDirectory($directory);
            }
        }
        $connection = false;
        if (function_exists('ssh2_connect')) {
            $connection = @ssh2_connect($ssh_host, $ssh_port);
            if ($connection && !@ssh2_auth_password($connection, $ssh_user, $ssh_password)) {
                $connection = false;
                error_log('[PHP Program ERROR] Xác thực SSH thất bại khi xử lý backup/nâng cấp');
            }
        }
        //Kiểm tra xem nút nhấn nào được submit
        if ($Backup_Upgrade_Program === "upload_and_restore") {
            $messages[] =  "<font color=green>- Đang tiến hành tải lên bản khôi phục dữ liệu</font>";
            $uploadOk = 1;
            if (isset($_FILES["fileToUpload"]) && $_FILES["fileToUpload"]["error"] !== UPLOAD_ERR_NO_FILE) {
                $targetFile = $Download_Path . '/' . basename($_FILES["fileToUpload"]["name"]);
                $fileName = basename($_FILES["fileToUpload"]["name"]);
                if ($_FILES["fileToUpload"]["error"] !== UPLOAD_ERR_OK) {
                    $messages[] = "<font color=red>- Tệp tải lên gặp lỗi, mã lỗi: " . intval($_FILES["fileToUpload"]["error"]) . "</font>";
                    $uploadOk = 0;
                } elseif (!is_uploaded_file($_FILES["fileToUpload"]["tmp_name"]) || (int)($_FILES["fileToUpload"]["size"] ?? 0) <= 0) {
                    $messages[] = "<font color=red>- Tệp sao lưu tải lên không hợp lệ hoặc trống</font>";
                    $uploadOk = 0;
                } elseif (!preg_match('/\.tar\.gz$/i', $fileName) || !preg_match('/^VBot_Program/i', $fileName)) {
                    $messages[] = "<font color=red>- Chỉ chấp nhận tệp .tar.gz, dành cho VBot_Program, và được Giao Diện tạo ra bản sao lưu đó</font>";
                    $uploadOk = 0;
                }
                if ($uploadOk == 0) {
                    deleteDirectory($Extract_Path);
                    deleteDirectory($Download_Path);
                    $messages[] = "<font color=red>- Tệp sao lưu không được tải lên</font>";
                } else {
                    if (move_uploaded_file($_FILES["fileToUpload"]["tmp_name"], $targetFile)) {
                        if (!vbotSetFullPermissions($targetFile, 'tệp upload backup VBot')) {
                            error_log('[PHP Program ERROR] Không thể đặt quyền 0777 cho tệp upload: ' . $targetFile);
                        }
                        $messages[] = "<font color=green>- Tệp <b>" . htmlspecialchars($fileName) . "</b> đã được tải lên thành công</font>";
                        if (extractTarGz(vbotProgramNormalizePath($targetFile), $Extract_Path)) {
                            $Extract_Path_OK = $directory_path . '/' . $Extract_Path . '/';
                            $messages[] = "<font color=green>- Giải nén thành công vào đường dẫn: <b>$Extract_Path/</b> </font><br/>";
                            if (copyFiles($Extract_Path_OK, $VBot_Offline)) {
                                $messages[] = "<font color=green><b>- Sao chép toàn bộ tệp và thư mục thành công!</b></font><br/>";
                                deleteDirectory($Extract_Path);
                                deleteDirectory($Download_Path);
                                $messages[] = "<br/><font color=green><b>- Đã hoàn tất khôi phục dữ liệu từ bản sao lưu: " . $fileName . "</b></font>";
                                $messages[] = "<br/><font color=green><b>- Bạn cần khởi động lại chương trình VBot để áp dụng các thay đổi từ bản sao lưu</b></font>";
                            } else {
                                $messages[] = "<font color=red>- Sao chép tệp thất bại</font>";
                            }
                        } else {
                            $messages[] = "<font color=red>- Lỗi khi giải nén tệp</font>";
                        }
                    } else {
                        $messages[] = "<font color=red>- Có lỗi xảy ra khi tải lên tệp sao lưu của bạn</font>";
                    }
                }
            } else {
                deleteDirectory($Extract_Path);
                deleteDirectory($Download_Path);
                $messages[] = "<font color=red>- Không có tệp sao lưu nào được tải lên</font>";
            }
        } elseif ($Backup_Upgrade_Program === "yes_vbot_upgrade" || $Backup_Upgrade_Program === "no_vbot_upgrade") {
            if ($Backup_Upgrade_Program === "no_vbot_upgrade") {
                $messages[] =  "- Đang tiến hành sao lưu dữ liệu";
                $FileName_Backup_VBot = backup_data($Exclude_Files_Folder, $Exclude_File_Format);
                if (!is_null($FileName_Backup_VBot)) {
                    $messages[] = "<font color=green>- Hoàn thành Sao Lưu Chương Trình VBot Trên Hệ Thống: <b>" . $FileName_Backup_VBot . "</b></font>";
                    #Nếu Kích hoạt sao lưu dữ liệu lên Google Drive
                    if ($Backup_To_Cloud === "gdrive") {
                        if ($google_cloud_drive_active === true) {
                            if ($libPath_exist === true) {
                                $messages[] = '<br/><font color=blue>- Tiến Hành Sao Lưu Dữ Liệu Lên Google Cloud Drive</font>';
                                $client = new Client();
                                $client->setAuthConfig($authConfigPath);
                                $client->addScope(Drive::DRIVE_FILE);
                                $client->setAccessToken($accessToken);
                                if ($client->isAccessTokenExpired()) {
                                    if ($client->getRefreshToken()) {
                                        $token = vbotGoogleDriveRefreshToken($client, $tokenPath, $accessToken);
                                        if (isset($token['access_token'])) {
                                            $accessToken = array_merge($accessToken, $token);
                                            $client->setAccessToken($accessToken);
                                            $libPath_exist = true;
                                            $messages[] = '<font color=green>- Tự động làm mới và cập nhật Token Google Cloud Drive Thành Công</font>';
                                        } else {
                                            $libPath_exist = false;
                                            $messages[] = '<font color=green>- Xảy ra lỗi, Token Làm Mới Không Tồn Tại Để Xác Thực</font>';
                                        }
                                    } else {
                                        $libPath_exist = false;
                                        $messages[] = "<font color=red>- Không có Token Làm Mới, Hãy kiểm tra lại cấu hình Google Cloud Drive</font>";
                                    }
                                }
                                $service = new Drive($client);
                                $folderName = $Config['backup_upgrade']['google_cloud_drive']['backup_folder_name'];
                                $permission = new Google\Service\Drive\Permission();
                                $permission->setType('anyone');
                                $permission->setRole('reader');
                                $query = "mimeType='application/vnd.google-apps.folder' and name='$folderName' and trashed=false";
                                $response = $service->files->listFiles(array('q' => $query, 'fields' => 'files(id, name)'));
                                if (count($response->files) > 0) {
                                    $folderId = $response->files[0]->id;
                                    $backupQuery = "mimeType='application/vnd.google-apps.folder' and name='$backupFolderName' and trashed=false and '$folderId' in parents";
                                    $backupResponse = $service->files->listFiles(array('q' => $backupQuery, 'fields' => 'files(id, name)'));
                                    if (count($backupResponse->files) > 0) {
                                        $backupFolderId = $backupResponse->files[0]->id;
                                        //$messages[] = "Thư mục $backupFolderName đã tồn tại bên trong thư mục $folderName với ID: " . $backupFolderId . ".\n";
                                    } else {
                                        $backupFolderMetadata = new DriveFile(array('name' => $backupFolderName, 'mimeType' => 'application/vnd.google-apps.folder', 'parents' => array($folderId)));
                                        $backupFolder = $service->files->create($backupFolderMetadata, array('fields' => 'id'));
                                        $backupFolderId = $backupFolder->id;
                                        $messages[] = "<font color=green>- Thư mục $backupFolderName đã được tạo với ID: " . $backupFolderId . "</font>";
                                        if ($google_cloud_drive_sharing_permission === 'anyone_with_link') {
                                            $service->permissions->create($backupFolderId, $permission, ['fields' => 'id']);
                                            $messages[] = "<font color=green>- Quyền truy cập bằng đường liên kết đã được cấp cho thư mục <b>$backupFolderName</b></font>";
                                        }
                                    }
                                } else {
                                    $folderMetadata = new DriveFile(array('name' => $folderName, 'mimeType' => 'application/vnd.google-apps.folder'));
                                    $folder = $service->files->create($folderMetadata, array('fields' => 'id'));
                                    $folderId = $folder->id;
                                    $messages[] = "<font color=green>- Thư mục <b>" . $folderName . "</b> đã được tạo với ID: " . $folderId . "</font>";
                                    if ($google_cloud_drive_sharing_permission === 'anyone_with_link') {
                                        $service->permissions->create($folderId, $permission, ['fields' => 'id']);
                                        $messages[] = "<font color=green>- Quyền truy cập bằng đường liên kết đã được cấp cho thư mục <b>$folderName</b></font>";
                                    }
                                    $backupFolderMetadata = new DriveFile(array('name' => $backupFolderName, 'mimeType' => 'application/vnd.google-apps.folder', 'parents' => array($folderId)));
                                    $backupFolder = $service->files->create($backupFolderMetadata, array('fields' => 'id'));
                                    $backupFolderId = $backupFolder->id;
                                    $messages[] = "<br/><font color=green>- Thư mục con: <b>$backupFolderName</b> đã được tạo bên trong thư mục <b>$folderName</b> với ID: " . $backupFolderId . "</font>";
                                    if ($google_cloud_drive_sharing_permission === 'anyone_with_link') {
                                        $service->permissions->create($backupFolderId, $permission, ['fields' => 'id']);
                                        $messages[] = "<font color=green>- Quyền truy cập bằng đường liên kết đã được cấp cho thư mục <b>$backupFolderName</b></font>";
                                    }
                                }
                                //Kiểm tra số lượng tệp trong thư mục Backup_Program
                                if ($google_cloud_drive_sharing_permission === 'private') {
                                    vbotGoogleDriveRemovePublicAccess($service, $folderId);
                                    vbotGoogleDriveRemovePublicAccess($service, $backupFolderId);
                                }
                                $fileQuery = "mimeType != 'application/vnd.google-apps.folder' and '$backupFolderId' in parents and trashed = false";
                                $fileResponse = $service->files->listFiles(array('q' => $fileQuery, 'fields' => 'files(id, name, createdTime)'));
                                if ($google_cloud_drive_sharing_permission === 'private') {
                                    foreach ($fileResponse->files as $existingDriveFile) vbotGoogleDriveRemovePublicAccess($service, $existingDriveFile->id);
                                }
                                $fileCount = count($fileResponse->files);
                                $messages[] = "<font color=green>- Số tệp hiện tại trên Google Drive <b>$backupFolderName: $fileCount</b></font>";
                                if ($fileCount >= $Config['backup_upgrade']['google_cloud_drive']['limit_backup_files']) {
                                    $messages[] = "<br/><font color=red>- Số lượng tệp tin sao lưu trên Google Drive vượt quá: <b>$Limit_Backup_Files</b> file</font>";
                                    $oldestFile = null;
                                    foreach ($fileResponse->files as $file) {
                                        if ($oldestFile === null || strtotime($file->createdTime) < strtotime($oldestFile->createdTime)) {
                                            $oldestFile = $file;
                                        }
                                    }
                                    if ($oldestFile) {
                                        $service->files->delete($oldestFile->id);
                                        $messages[] = "<font color=red>- Đã xóa tệp cũ nhất: <b>" . $oldestFile->name . " với ID: " . $oldestFile->id . "</b></font>";
                                    }
                                }
                                $fileName = basename($FileName_Backup_VBot);
                                $fileMetadata = new DriveFile(array('name' => $fileName, 'parents' => array($backupFolderId)));
                                try {
                                    $content = file_get_contents($FileName_Backup_VBot);
                                    $file = $service->files->create($fileMetadata, array('data' => $content, 'mimeType' => mime_content_type($FileName_Backup_VBot), 'uploadType' => 'multipart', 'fields' => 'id'));
                                    $messages[] = "<br/><font color=green>- Tệp <b>" . $fileName . "</b> đã được tải lên với ID: <b>" . $file->id . "</b></font>";
                                    if ($google_cloud_drive_sharing_permission === 'anyone_with_link') {
                                        $permission = new \Google\Service\Drive\Permission(array('role' => 'reader', 'type' => 'anyone'));
                                        $service->permissions->create($file->id, $permission);
                                        $messages[] = "<font color=green>- Người có đường liên kết có thể xem và tải tệp: <b>" . $fileName . "</b></font>";
                                    } else {
                                        $messages[] = "<font color=green>- Tệp <b>" . $fileName . "</b> chỉ tài khoản Google Drive của bạn có thể truy cập</font>";
                                    }
                                    $messages[] = "<br/><font color=green>- Google Cloud Drive: <a href='https://drive.google.com/file/d/" . $file->id . "/view?usp=drive_link' target='_bank' title='Xem, Tải xuống file " . $fileName . "'><b>Tải Xuống File " . $fileName . "</b></a></font>";
                                } catch (Exception $e) {
                                    $messages[] = '<font color=red>- Có lỗi xảy ra khi tải tệp lên: ' . $e->getMessage() . '</font>';
                                }
                            } else {
                                $messages[] =  "<br/><font color=red>- <b>Google Cloud Drive chưa được cấu hình, sẽ không có tệp sao lưu nào được tải lên</b></font>";
                            }
                        } else {
                            $messages[] = "<font color=red>- <b>Cloud Backup -> Google Cloud Drive Không được Kích Hoạt Trong Config.json (backup_upgrade->google_cloud_drive->active), Sẽ không có file Backup nào được tải lên Google Cloud Drive</font>";
                        }
                    } else {
                        $messages[] =  "<font color=red>- <b>Tải dữ liệu Backup Lên Google Cloud Drive không được kích hoạt</b></font>";
                    }
                } else {
                    $messages[] =  "<font color=red>- <b>Lỗi: Không thấy tệp sao lưu để tải lên Google Drive</b></font>";
                }
            }
            //Xử lý nếu dữ liệu là nút nhấn cập nhật
            elseif ($Backup_Upgrade_Program === "yes_vbot_upgrade" && !$programUpgradeAllowed) {
                $messages[] = "<font color=red><b>- Đã hủy cập nhật chương trình để tránh chạy đồng thời.</b></font>";
            }
            elseif ($Backup_Upgrade_Program === "yes_vbot_upgrade") {
                delete_in_Dir($Download_Path);
                $rollbackProgramOnStartFailure = (bool) (
                    $Config['backup_upgrade']['advanced_settings']['rollback_program_on_start_failure'] ?? true
                );
                $vbot_program_cloud_backup_khi_cap_nhat = isset($_POST['vbot_program_cloud_backup_khi_cap_nhat']) ? $_POST['vbot_program_cloud_backup_khi_cap_nhat'] : null;
                $Keep_The_File_Folder_POST = isset($_POST['keep_the_file_folder']) ? $_POST['keep_the_file_folder'] : [];
                $updateBothWithWebui = !empty($_POST['update_both_program_and_webui']);
                $messages[] = "<font color=green><b>- Đang tiến hành cập nhật phiên bản chương trình VBot mới" . ($updateBothWithWebui ? " (kèm đồng thời Giao Diện WebUI — tải 1 lần, Chương Trình trước → WebUI sau)" : "") . "</b></font><br/>";
                $make_a_backup_before_updating = isset($_POST['make_a_backup_before_updating']) ? true : false;
                $download_Git_Repo_As_Named_Zip = downloadGitRepoAsNamedZip($Github_Repo_Vbot, $Download_Path);

                if (!is_null($download_Git_Repo_As_Named_Zip)) {
                    $messages[] = "<font color=green>- Tải dữ liệu và giải nén thành công vào đường dẫn: <b>" . $download_Git_Repo_As_Named_Zip . "/</b></font><br/>";
                    if (!vbotUpgradeValidatePackage(
                        $download_Git_Repo_As_Named_Zip,
                        ['Config.json', 'Version.json', 'Start.py'],
                        $messages,
                        'PROGRAM'
                    )) {
                        deleteDirectory($Download_Path);
                        $download_Git_Repo_As_Named_Zip = null;
                    }
                    if (!is_null($download_Git_Repo_As_Named_Zip) && !vbotUpgradeValidateAlternativeFiles(
                        $download_Git_Repo_As_Named_Zip,
                        [
                            'Lib' => ['Lib.py', 'Lib.cpython-*.so'],
                            'VBot' => ['VBot.py', 'VBot.cpython-*.so'],
                        ],
                        $messages,
                        'PROGRAM'
                    )) {
                        deleteDirectory($Download_Path);
                        $download_Git_Repo_As_Named_Zip = null;
                    }
                    if (!is_null($download_Git_Repo_As_Named_Zip) &&
                        (!vbotUpgradeValidateJson($download_Git_Repo_As_Named_Zip . '/Config.json', $messages, 'PROGRAM', 'Config.json') ||
                         !vbotUpgradeValidateJson($download_Git_Repo_As_Named_Zip . '/Version.json', $messages, 'PROGRAM', 'Version.json'))) {
                        deleteDirectory($Download_Path);
                        $download_Git_Repo_As_Named_Zip = null;
                    }
                    if (!is_null($download_Git_Repo_As_Named_Zip) &&
                        !vbotValidatePackageElfAbi($download_Git_Repo_As_Named_Zip, $messages, 'PROGRAM')) {
                        deleteDirectory($Download_Path);
                        $download_Git_Repo_As_Named_Zip = null;
                    }
                    if (!is_null($download_Git_Repo_As_Named_Zip)) {
                        $pythonLintOutput = '';
                        $pythonCachePath = $Download_Path . '/python_lint_cache';
                        $pythonLintCommand = 'PYTHONPYCACHEPREFIX=' . escapeshellarg($pythonCachePath)
                            . ' python3 -m compileall -q ' . escapeshellarg($download_Git_Repo_As_Named_Zip);
                        if (!vbotProgramRunSshCommand($connection, $pythonLintCommand, $pythonLintOutput)) {
                            vbotUpgradeReportError(
                                $messages,
                                'PROGRAM',
                                'kiểm tra cú pháp Python',
                                $pythonLintOutput !== '' ? $pythonLintOutput : 'Không thể chạy python3 -m compileall'
                            );
                            deleteDirectory($Download_Path);
                            $download_Git_Repo_As_Named_Zip = null;
                        } else {
                            $messages[] = "<font color=green>- Cú pháp Python trong gói cập nhật hợp lệ.</font><br/>";
                        }
                    }
                    if (!is_null($download_Git_Repo_As_Named_Zip) && $updateBothWithWebui) {
                        if (!vbotCombinedValidateWebuiPackage($download_Git_Repo_As_Named_Zip, $messages)) {
                            deleteDirectory($Download_Path);
                            $download_Git_Repo_As_Named_Zip = null;
                        }
                    }
                    if (is_null($download_Git_Repo_As_Named_Zip)) {
                        $messages[] = "<font color=red><b>- Gói chương trình không đạt kiểm tra tiền cập nhật.</b></font>";
                    } else {
                    if ($make_a_backup_before_updating === true) {
                        $messages[] = "- Đang tiến hành sao lưu dữ liệu trước khi cập nhật...";
                        $FileName_Backup_VBot = backup_data($Exclude_Files_Folder, $Exclude_File_Format);
                        if (!is_null($FileName_Backup_VBot)) {
                            $messages[] = "<font color=green>- Hoàn thành Sao Lưu Chương Trình VBot Trên Hệ Thống: <b>" . $FileName_Backup_VBot . "</b></font>";
                            #Nếu sao lưu cloud được bật sẽ tải bản sao lưu lên drive
                            if ($vbot_program_cloud_backup_khi_cap_nhat === "gdrive") {
                                if ($google_cloud_drive_active === true) {
                                    if ($libPath_exist === true) {
                                        $messages[] = '<br/><font color=blue>- Tiến Hành Sao Lưu Dữ Liệu Lên Google Cloud Drive</font>';
                                        $client = new Client();
                                        $client->setAuthConfig($authConfigPath);
                                        $client->addScope(Drive::DRIVE_FILE);
                                        $client->setAccessToken($accessToken);
                                        if ($client->isAccessTokenExpired()) {
                                            if ($client->getRefreshToken()) {
                                                $token = vbotGoogleDriveRefreshToken($client, $tokenPath, $accessToken);
                                                if (isset($token['access_token'])) {
                                                    $accessToken = array_merge($accessToken, $token);
                                                    $client->setAccessToken($accessToken);
                                                    $libPath_exist = true;
                                                    $messages[] = '<font color=green>- Tự động làm mới và cập nhật Token Google Cloud Drive Thành Công</font>';
                                                } else {
                                                    $libPath_exist = false;
                                                    $messages[] = '<font color=green>- Xảy ra lỗi, Token Làm Mới Không Tồn Tại Để Xác Thực</font>';
                                                }
                                            } else {
                                                $libPath_exist = false;
                                                $messages[] = "<font color=red>- Không có Token Làm Mới, Hãy kiểm tra lại cấu hình Google Cloud Drive</font>";
                                            }
                                        }
                                        $service = new Drive($client);
                                        $folderName = $Config['backup_upgrade']['google_cloud_drive']['backup_folder_name'];
                                        $permission = new Google\Service\Drive\Permission();
                                        $permission->setType('anyone');
                                        $permission->setRole('reader');
                                        $query = "mimeType='application/vnd.google-apps.folder' and name='$folderName' and trashed=false";
                                        $response = $service->files->listFiles(array('q' => $query, 'fields' => 'files(id, name)'));
                                        if (count($response->files) > 0) {
                                            $folderId = $response->files[0]->id;
                                            //$messages[] = "Thư mục đã tồn tại với ID: " . $folderId . "\n";
                                            $backupQuery = "mimeType='application/vnd.google-apps.folder' and name='$backupFolderName' and trashed=false and '$folderId' in parents";
                                            $backupResponse = $service->files->listFiles(array('q' => $backupQuery, 'fields' => 'files(id, name)'));
                                            if (count($backupResponse->files) > 0) {
                                                $backupFolderId = $backupResponse->files[0]->id;
                                                //$messages[] = "Thư mục $backupFolderName đã tồn tại bên trong thư mục $folderName với ID: " . $backupFolderId . ".\n";
                                            } else {
                                                $backupFolderMetadata = new DriveFile(array('name' => $backupFolderName, 'mimeType' => 'application/vnd.google-apps.folder', 'parents' => array($folderId)));
                                                $backupFolder = $service->files->create($backupFolderMetadata, array('fields' => 'id'));
                                                $backupFolderId = $backupFolder->id;
                                                $messages[] = "<font color=green>- Thư mục $backupFolderName đã được tạo với ID: " . $backupFolderId . "</font>";
                                                if ($google_cloud_drive_sharing_permission === 'anyone_with_link') $service->permissions->create($backupFolderId, $permission, ['fields' => 'id']);
                                                $messages[] = "<font color=green>- Quyền truy cập công khai đã được cấp cho thư mục <b>$backupFolderName</b></font>";
                                            }
                                        } else {
                                            $folderMetadata = new DriveFile(array('name' => $folderName, 'mimeType' => 'application/vnd.google-apps.folder'));
                                            $folder = $service->files->create($folderMetadata, array('fields' => 'id'));
                                            $folderId = $folder->id;
                                            $messages[] = "<font color=green>- Thư mục <b>" . $folderName . "</b> đã được tạo với ID: " . $folderId . "</font>";
                                            if ($google_cloud_drive_sharing_permission === 'anyone_with_link') $service->permissions->create($folderId, $permission, ['fields' => 'id']);
                                            $messages[] = "<font color=green>- Quyền truy cập công khai đã được cấp cho thư mục <b>$folderName</b></font>";
                                            $backupFolderMetadata = new DriveFile(array('name' => $backupFolderName, 'mimeType' => 'application/vnd.google-apps.folder', 'parents' => array($folderId)));
                                            $backupFolder = $service->files->create($backupFolderMetadata, array('fields' => 'id'));
                                            $backupFolderId = $backupFolder->id;
                                            $messages[] = "<br/><font color=green>- Thư mục con: <b>$backupFolderName</b> đã được tạo bên trong thư mục <b>$folderName</b> với ID: " . $backupFolderId . "</font>";
                                            if ($google_cloud_drive_sharing_permission === 'anyone_with_link') $service->permissions->create($backupFolderId, $permission, ['fields' => 'id']);
                                            $messages[] = "<font color=green>- Quyền truy cập công khai đã được cấp cho thư mục <b>$backupFolderName</b></font>";
                                        }
                                        if ($google_cloud_drive_sharing_permission === 'private') {
                                            vbotGoogleDriveRemovePublicAccess($service, $folderId);
                                            vbotGoogleDriveRemovePublicAccess($service, $backupFolderId);
                                        }
                                        $fileQuery = "mimeType != 'application/vnd.google-apps.folder' and '$backupFolderId' in parents and trashed = false";
                                        $fileResponse = $service->files->listFiles(array('q' => $fileQuery, 'fields' => 'files(id, name, createdTime)'));
                                        if ($google_cloud_drive_sharing_permission === 'private') {
                                            foreach ($fileResponse->files as $existingDriveFile) vbotGoogleDriveRemovePublicAccess($service, $existingDriveFile->id);
                                        }
                                        $fileCount = count($fileResponse->files);
                                        $messages[] = "<font color=green>- Số tệp hiện tại trên Google Drive <b>$backupFolderName: $fileCount</b></font>";
										//Nếu có 5 tệp, xóa tệp cũ nhất
                                        if ($fileCount >= $Config['backup_upgrade']['google_cloud_drive']['limit_backup_files']) {
                                            $messages[] = "<br/><font color=red>- Số lượng tệp tin sao lưu trên Google Drive vượt quá: <b>$Limit_Backup_Files</b> file</font>";
                                            $oldestFile = null;
                                            foreach ($fileResponse->files as $file) {
                                                if ($oldestFile === null || strtotime($file->createdTime) < strtotime($oldestFile->createdTime)) {
                                                    $oldestFile = $file;
                                                }
                                            }
                                            if ($oldestFile) {
                                                $service->files->delete($oldestFile->id);
                                                $messages[] = "<font color=red>- Đã xóa tệp cũ nhất: <b>" . $oldestFile->name . " với ID: " . $oldestFile->id . "</b></font>";
                                            }
                                        }
                                        $fileName = basename($FileName_Backup_VBot);
                                        $fileMetadata = new DriveFile(array('name' => $fileName, 'parents' => array($backupFolderId)));
                                        try {
                                            $content = file_get_contents($FileName_Backup_VBot);
                                            $file = $service->files->create($fileMetadata, array('data' => $content, 'mimeType' => mime_content_type($FileName_Backup_VBot), 'uploadType' => 'multipart', 'fields' => 'id'));
                                            $messages[] = "<br/><font color=green>- Tệp <b>" . $fileName . "</b> đã được tải lên với ID: <b>" . $file->id . "</b></font>";
                                            if ($google_cloud_drive_sharing_permission === 'anyone_with_link') {
                                                $permission = new \Google\Service\Drive\Permission(array('role' => 'reader', 'type' => 'anyone'));
                                                $service->permissions->create($file->id, $permission);
                                                $messages[] = "<font color=green>- Người có đường liên kết có thể xem và tải tệp: <b>" . $fileName . "</b></font>";
                                            } else {
                                                $messages[] = "<font color=green>- Tệp <b>" . $fileName . "</b> chỉ tài khoản Google Drive của bạn có thể truy cập</font>";
                                            }
                                            $messages[] = "<br/><font color=green>- Google Cloud Drive: <a href='https://drive.google.com/file/d/" . $file->id . "/view?usp=drive_link' target='_bank' title='Xem, Tải xuống file " . $fileName . "'><b>Tải Xuống File " . $fileName . "</b></a></font>";
                                        } catch (Exception $e) {
                                            $messages[] = '<font color=red>- Có lỗi xảy ra khi tải tệp lên: ' . $e->getMessage() . '</font>';
                                        }
                                    } else {
                                        $messages[] =  "<br/><font color=red>- <b>Google Cloud Drive chưa được cấu hình, sẽ không có tệp sao lưu nào được tải lên</b></font>";
                                    }
                                } else {
                                    $messages[] = "<font color=red>- <b>Cloud Backup -> Google Cloud Drive</b> Không được Kích Hoạt Trong Config.json <b>(backup_upgrade->google_cloud_drive->active)</b>, Sẽ không có file Backup nào được tải lên Google Cloud Drive</font>";
                                }
                            } else {
                                $messages[] =  "<font color=red>- <b>Tải dữ liệu Backup Lên Google Cloud Drive không được kích hoạt</b></font>";
                            }
                        } else {
                            $messages[] = "Có lỗi xảy ra trong quá trình tạo bản sao lưu dữ liệu chương trình VBot";
                        }
                    } else {
                        $messages[] = "- Sao lưu dữ liệu trước khi cập nhật bị tắt, sẽ không có bản sao lưu nào được tạo ra";
                    }
                    // Khóa flock và marker đã được tạo trước bước tải xuống.
                    $upgradeMarkerCreated = $programUpgradeAllowed && is_resource($upgradeLockHandle);
                    if (!$upgradeMarkerCreated) {
                        $messages[] = "<font color=red><b>- Không thể tạo cờ bảo vệ Config.json; đã hủy cập nhật.</b></font>";
                        error_log('[PHP Program ERROR] Không thể tạo cờ nâng cấp: ' . $upgradeMarkerPath);
                    } else {
                        vbotSetFullPermissions($upgradeMarkerPath, 'cờ bảo vệ Config khi nâng cấp');
                        $messages[] = "<font color=green>- VBot vẫn đang hoạt động; đã bật khóa chống ghi đè Config.json.</font><br/>";

                        $config_old_path = $Download_Path . '/Config.json';
                        $config_template_path = rtrim($download_Git_Repo_As_Named_Zip, '/') . '/Config.json';
                        $config_upgrade_temp = $VBot_Offline . 'Config.json.upgrade.tmp';
                        $config_backup_path = $VBot_Offline . 'Config.json.bak';

                        $oldConfigSaved = copyFilesToDestination(
                            $VBot_Offline,
                            $Download_Path . '/',
                            ["Config.json"]
                        );
                        $newTemplateValid = false;
                        if (is_file($config_template_path)) {
                            $templateData = json_decode(file_get_contents($config_template_path), true);
                            $newTemplateValid = is_array($templateData) && json_last_error() === JSON_ERROR_NONE;
                        }

                        if (!$oldConfigSaved || !$newTemplateValid || !copy($config_template_path, $config_upgrade_temp)) {
                            @unlink($config_upgrade_temp);
                            $messages[] = "<font color=red><b>- Config cũ hoặc mẫu Config mới không hợp lệ; đã hủy cập nhật.</b></font>";
                            error_log('[PHP Program ERROR] Không thể chuẩn bị hai tệp Config để merge khi nâng cấp');
                        } elseif (!replace_values_json_file($config_upgrade_temp, $config_old_path)) {
                            @unlink($config_upgrade_temp);
                            $messages[] = "<font color=red><b>- Merge Config backup vào Config mới thất bại; đã hủy cập nhật.</b></font>";
                        } else {
                            // Không bao giờ chép Config.json/.bak từ GitHub trực tiếp vào hệ thống.
                            $Keep_The_File_Folder_POST[] = 'Config.json';
                            $Keep_The_File_Folder_POST[] = 'Config.json.bak';
                            $Keep_The_File_Folder_POST = array_values(array_unique($Keep_The_File_Folder_POST));
                            $messages[] = "<font color=green><b>- Đang tiến hành cập nhật dữ liệu mới...</b></font>";

                            $programRollbackPath = $Download_Path . '/rollback_program';
                            if (vbotUpgradeTransactionalCopy(
                                $download_Git_Repo_As_Named_Zip . '/',
                                $VBot_Offline,
                                $Keep_The_File_Folder_POST,
                                $programRollbackPath,
                                $messages,
                                'PROGRAM'
                            )) {
                                // Lưu Config cũ thành .bak rồi cài bản merge dưới khóa dùng chung PHP/Python.
                                $mergedConfigContent = @file_get_contents($config_upgrade_temp);
                                if (!is_string($mergedConfigContent) || trim($mergedConfigContent) === '' ||
                                    !copy($config_old_path, $config_backup_path) ||
                                    !vbotSetFullPermissions($config_backup_path, 'Config.json.bak trước nâng cấp') ||
                                    !vbotAtomicWriteFile(
                                        $VBot_Offline . 'Config.json',
                                        $mergedConfigContent,
                                        'Config.json đã merge'
                                    )) {
                                    @unlink($config_upgrade_temp);
                                    vbotUpgradeRollbackTransaction($programRollbackPath, $VBot_Offline, $messages, 'PROGRAM');
                                    $messages[] = "<font color=red><b>- Không thể cài đặt Config.json đã merge; VBot vẫn chạy phiên bản hiện tại.</b></font>";
                                    error_log('[PHP Program ERROR] Không thể thay Config.json đã merge');
                                } else {
                                    @unlink($config_upgrade_temp);
                                    vbotSetFullPermissions($VBot_Offline . 'Config.json', 'Config.json sau nâng cấp');
                                    $messages[] = "<font color=green><b>- Đã merge Config backup vào mẫu Config mới và cài đặt thành công.</b></font><br/>";

                                    // Nếu bật cập nhật đồng thời: LUÔN sao chép Chương Trình trước (đã xong ở trên), sau đó mới tới WebUI
                                    if ($updateBothWithWebui) {
                                        $keepWebuiList = $Config['backup_upgrade']['web_interface']['upgrade']['keep_file_directory'] ?? [];
                                        vbotCombinedApplyWebui(
                                            $download_Git_Repo_As_Named_Zip,
                                            $directory_path,
                                            $Download_Path,
                                            $keepWebuiList,
                                            $messages
                                        );
                                        if ($connection) {
                                            @ssh2_exec($connection, "sudo chmod -R 0777 -- " . escapeshellarg($directory_path));
                                        }
                                    }
                                    vbotClearBothUpdatesSessionCache();
                                    $bothUpdatesAvailable = false;

                                    // Bàn giao kết quả cho Update_Manager của VBot. Trình quản lý sẽ
                                    // phát hết âm báo thành công rồi mới restart service. Phải nhả
                                    // marker/flock trước khi ghi result, nếu không service mới có thể
                                    // hiểu nhầm marker còn sót là một lần cập nhật bị thất bại.
                                    $programUpdateHealthy = false;
                                    @unlink($upgradeMarkerPath);
                                    if (is_resource($upgradeLockHandle)) {
                                        @flock($upgradeLockHandle, LOCK_UN);
                                        @fclose($upgradeLockHandle);
                                    }
                                    $upgradeLockHandle = null;
                                    $updateResult = [
                                        'target' => 'program',
                                        'status' => 'success',
                                        'message' => 'Cập nhật chương trình VBot thành công',
                                        'started_at' => time(),
                                        'finished_at' => time(),
                                        'restart_required' => true,
                                        'service' => 'VBot_Offline.service',
                                    ];
                                    if (vbotProgramWriteJson($VBot_Offline . '.vbot_update_result.json', $updateResult, 'kết quả cập nhật chương trình')) {
                                        $programResultPublished = true;
                                        deleteDirectory($Extract_Path);
                                        deleteDirectory($Download_Path);
                                        $programUpdateHealthy = true;
                                        $messages[] = "<font color=green><br/>- Cập nhật hoàn tất; loa sẽ phát âm báo thành công rồi mới restart VBot.</font><br/>";
                                    } else {
                                        if ($rollbackProgramOnStartFailure) {
                                            vbotUpgradeRollbackTransaction($programRollbackPath, $VBot_Offline, $messages, 'PROGRAM');
                                            $rollbackConfigContent = @file_get_contents($config_old_path);
                                            if (is_string($rollbackConfigContent) && vbotAtomicWriteFile($VBot_Offline . 'Config.json', $rollbackConfigContent, 'Config.json rollback')) {
                                                vbotSetFullPermissions($VBot_Offline . 'Config.json', 'Config.json rollback');
                                            } else {
                                                vbotUpgradeReportError($messages, 'PROGRAM', 'rollback Config', 'Không thể phục hồi Config.json cũ');
                                            }
                                        } else {
                                            $messages[] = "<font color=orange>- Tự động rollback đang tắt; giữ nguyên phiên bản vừa cập nhật để kiểm tra thủ công.</font><br/>";
                                            error_log('[UPGRADE PROGRAM WARNING] VBot lỗi sau cập nhật nhưng rollback tự động đang tắt trong Config.json');
                                        }
                                        vbotUpgradeReportError($messages, 'PROGRAM', 'bàn giao kết quả', 'Không thể ghi kết quả để phát âm báo và restart VBot');
                                        error_log('[PHP Program ERROR] Không thể bàn giao kết quả cập nhật cho Update_Manager');
                                    }

                                    if ($programUpdateHealthy) {
                                        $messages[] = "<br/><font color=green><b>- Cập nhật dữ liệu hoàn tất</b></font>";
                                    } elseif ($rollbackProgramOnStartFailure) {
                                        $messages[] = "<br/><font color=orange><b>- Bản cập nhật lỗi đã được rollback.</b></font>";
                                    } else {
                                        $messages[] = "<br/><font color=orange><b>- Bản cập nhật lỗi được giữ lại vì chức năng rollback đang tắt.</b></font>";
                                    }
                                }
                            } else {
                                @unlink($config_upgrade_temp);
                                $messages[] = "<font color=red>- Lỗi sao chép chương trình mới; Config.json cũ vẫn được giữ nguyên.</font>";
                            }
                        }
                    }
                    }
                } else {
                    vbotUpgradeReportError($messages, 'PROGRAM', 'tải/giải nén', 'Không thể tải hoặc giải nén gói cập nhật chương trình');
                }
            }
        }
    }

    //Tải xuống tệp từ google cloud drive
    function downloadFileFromDrive($fileId, $destinationDirectory){
        global $messages, $client, $tokenPath, $accessToken;
        $messages[] = "<font color=green>- Đang tiến hành tải xuống tệp sao lưu có ID là: <b>$fileId</b>";
        if ($client->isAccessTokenExpired()) {
            if ($client->getRefreshToken()) {
                $token = vbotGoogleDriveRefreshToken($client, $tokenPath, $accessToken);
                if (isset($token['access_token'])) {
                    $accessToken = array_merge($accessToken, $token);
                    $client->setAccessToken($accessToken);
                    $messages[] = '<font color=green>- Tự động làm mới và cập nhật Token Google Cloud Drive Thành Công</font>';
                } else {
                    $messages[] = '<font color=green>- Xảy ra lỗi, Token Làm Mới Không Tồn Tại Để Xác Thực</font>';
                    return false;
                }
            } else {
                $messages[] = "<font color=red>- Không có Token Làm Mới, Hãy kiểm tra lại cấu hình Google Cloud Drive</font>";
                return false;
            }
        }
        $service = new Drive($client);
        try {
            $file = $service->files->get($fileId, ['fields' => 'name']);
            $fileName = basename($file->getName());
            if (!preg_match('/^VBot_Program_.*\.tar\.gz$/i', $fileName)) {
                $messages[] = "<font color='red'>- Tệp Google Drive không đúng định dạng backup VBot.</font>";
                error_log('[PHP Program ERROR] Từ chối tên tệp Google Drive: ' . $file->getName());
                return false;
            }
            $destinationPath = rtrim($destinationDirectory, '/') . '/' . $fileName;
            $content = $service->files->get($fileId, ['alt' => 'media']);
            $outFile = fopen($destinationPath, 'wb');
            if ($outFile === false) {
                $messages[] = "<font color='red'>- Không thể mở tệp đích để lưu backup.</font>";
                error_log('[PHP Program ERROR] Không thể mở tệp tải từ Drive: ' . $destinationPath);
                return false;
            }
            if (!flock($outFile, LOCK_EX)) {
                fclose($outFile);
                $messages[] = "<font color='red'>- Không thể khóa tệp đích để tải backup.</font>";
                return false;
            }
            while (!$content->getBody()->eof()) {
                if (fwrite($outFile, $content->getBody()->read(8192)) === false) {
                    flock($outFile, LOCK_UN);
                    fclose($outFile);
                    @unlink($destinationPath);
                    $messages[] = "<font color='red'>- Lỗi khi ghi tệp backup tải từ Google Drive.</font>";
                    return false;
                }
            }
            fflush($outFile);
            flock($outFile, LOCK_UN);
            fclose($outFile);
            if (file_exists($destinationPath)) {
                $messages[] = "<font color='green'>- Tải xuống tệp <b>'$fileName'</b> thành công</font>";
                vbotSetFullPermissions($destinationPath, 'tệp tải từ Google Drive');
                return $destinationPath;
            } else {
                $messages[] = "<font color='red'>- Không thể lưu tệp '$fileName'.</font>";
                return false;
            }
        } catch (Exception $e) {
            $messages[] = "<font color='red'>- Lỗi khi tải tệp: " . $e->getMessage() . "</font>";
            return false;
        }
    }

    #Khôi phục dữ liệu VBot từ file bAckup
    if (isset($_POST['Restore_Backup'])) {
        $messages = [];
        foreach ($directoriessss as $directory) {
            createDirectory($directory);
        }
        if (!empty($_POST['Restore_Backup'])) {
            $data_restore_file = $_POST['Restore_Backup'];
            //Khôi phục dữ liệu trên google cloud nếu data_restore_file bắt đầu bằng link http
            if (strpos($data_restore_file, 'http') === 0) {
                if ($google_cloud_drive_active === true) {
                    if ($libPath_exist === true) {
                        $messages[] = "<font color=green>- Tiến hành khôi phục dữ liệu từ tệp sao lưu trên Google Cloud Drive</font>";
                        if (preg_match('/\/d\/([^\/]+)\/view/', $data_restore_file, $matches)) {
                            $fileId = $matches[1];
                            $downloadedFileName = downloadFileFromDrive($fileId, $Download_Path);
                            if ($downloadedFileName) {
                                $messages[] = "<font color=green>- Tiến hành khôi phục dữ liệu từ tệp sao lưu trên Google Cloud Drive</font>";
                                if (extractTarGz($downloadedFileName, $Extract_Path)) {
                                    $Extract_Path_OK = $directory_path . '/' . $Extract_Path . '/';
                                    $messages[] = "<font color=green>- Giải nén thành công vào đường dẫn: <b>$Extract_Path/</b> </font><br/>";
                                    if (copyFiles($Extract_Path_OK, $VBot_Offline)) {
                                        $messages[] = "<font color=green><b>- Sao chép toàn bộ tệp và thư mục thành công!</b></font><br/>";
                                        deleteDirectory($Extract_Path);
                                        deleteDirectory($Download_Path);
                                        $messages[] = "<br/><font color=green><b>- Đã hoàn tất khôi phục dữ liệu từ bản sao lưu: " . basename($downloadedFileName) . "</b></font>";
                                        $messages[] = "<br/><font color=green><b>- Bạn cần khởi động lại chương trình VBot để áp dụng các thay đổi từ bản sao lưu</b></font>";
                                    } else {
                                        $messages[] = "<font color=red>- Sao chép tệp thất bại</font>";
                                    }
                                } else {
                                    $messages[] = "<font color=red>- Lỗi khi giải nén tệp</font>";
                                }
                            } else {
                                $messages[] = "<font color=red>- Lỗi khi tải tệp từ Google Drive có ID: <b>$fileId</b></font>";
                            }
                        } else {
                            $messages[] = "Không tìm thấy ID tệp trong URL $data_restore_file";
                        }
                    } else {
                        $messages[] =  "<br/><font color=red>- <b>Google Cloud Drive chưa được cấu hình, quá trình khôi phục dữ liệu đã được hủy<</b></font>";
                    }
                } else {
                    $messages[] = "<font color=red>- <b>Cloud Backup -> Google Cloud Drive Không được Kích Hoạt Trong Config.json (backup_upgrade->google_cloud_drive->active), quá trình khôi phục dữ liệu đã được hủy</font>";
                }
            }
            //Chỉ cho phép khôi phục tệp local nằm trong đúng thư mục backup VBot.
            elseif (
                preg_match('/^VBot_Program_.*\.tar\.gz$/i', basename($data_restore_file)) &&
                strpos(
                    vbotProgramNormalizePath($data_restore_file),
                    vbotProgramNormalizePath($Backup_Dir_Save_VBot) . '/'
                ) === 0
            ) {
                $data_restore_file = vbotProgramNormalizePath($data_restore_file);
                $messages[] = "<font color=green>- Tiến hành khôi phục dữ liệu từ tệp sao lưu trên hệ thống</font>";
                if (extractTarGz($data_restore_file, $Extract_Path)) {
                    $Extract_Path_OK = $directory_path . '/' . $Extract_Path . '/';
                    $messages[] = "<font color=green>- Giải nén thành công vào đường dẫn: <b>$Extract_Path/</b> </font><br/>";
                    if (copyFiles($Extract_Path_OK, $VBot_Offline)) {
                        $messages[] = "<font color=green><b>- Sao chép toàn bộ tệp và thư mục thành công!</b></font><br/>";
                        deleteDirectory($Extract_Path);
                        deleteDirectory($Download_Path);
                        $messages[] = "<br/><font color=green><b>- Đã hoàn tất khôi phục dữ liệu từ bản sao lưu: " . basename($data_restore_file) . "</b></font>";
                        $messages[] = "<br/><font color=green><b>- Bạn cần khởi động lại chương trình VBot để áp dụng các thay đổi từ bản sao lưu</b></font>";
                    } else {
                        $messages[] = "<font color=red>- Sao chép tệp thất bại</font>";
                    }
                } else {
                    $messages[] = "<font color=red>- Lỗi khi giải nén tệp</font>";
                }
            } else {
                $messages[] = "<font color=red>- Tệp khôi phục không thuộc thư mục backup VBot hoặc không đúng định dạng</font>";
                error_log('[PHP Program ERROR] Từ chối đường dẫn khôi phục: ' . $data_restore_file);
            }
        } else {
            $messages[] = "<font color=red>- Dữ liệu Restore_Backup là rỗng.</font>";
        }
    }

#Kiểm tra cập nhật
if (isset($_POST['Check_For_Upgrade'])) {
    $parsedUrl = parse_url($Github_Repo_Vbot);
    $pathParts = explode('/', trim($parsedUrl['path'], '/'));
    if (count($pathParts) >= 2) {
        $git_username   = $pathParts[0];
        $git_repository = $pathParts[1];
        $localFile = $VBot_Offline . 'Version.json';
        $updateBranch = vbotDefaultUpdateBranch($Config ?? null);
        $apiUrl = "https://api.github.com/repos/$git_username/$git_repository/contents/Version.json?ref=" . rawurlencode($updateBranch);
        if (file_exists($localFile)) {
            $localContent = file_get_contents($localFile);
            $localData    = json_decode($localContent, true);
            if (!is_array($localData)) {
                $localData = [];
                $messages[] = "<font color=red>Version.json local không hợp lệ</font>";
                error_log('[PHP Program ERROR] Version.json local không hợp lệ: ' . $localFile);
            }
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $apiUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_USERAGENT, 'VBot-Updater');
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/vnd.github.v3+json']);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
            curl_setopt($ch, CURLOPT_TIMEOUT, 20);
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($httpCode === 200 && $response !== false) {
                $apiData = json_decode($response, true);
                if (isset($apiData['content'])) {
                    $remoteContent = base64_decode($apiData['content'], true);
                    $remoteData    = json_decode($remoteContent, true);
                    if (isset($localData['releaseDate']) && isset($remoteData['releaseDate'])) {
                        $localChangeFeature = $localData['changes'][0]['description'] ?? '';
                        $remoteChangeFeature = $remoteData['changes'][0]['description'] ?? '';
						if ($localChangeFeature !== $remoteChangeFeature) {
							$check_lib_noti = '<font color=blue><b>' . htmlspecialchars($remoteChangeFeature) . '</b></font>';
						} else {
							$check_lib_noti = null;
						}
                        if (vbotReleaseHasUpdate($localData, $remoteData)) {
                            $messages[] = "<font color=green><b>- Có bản cập nhật chương trình VBot mới:</b></font>";
                            $messages[] = "<font color=green><ul>
											<li>Phiên Bản Mới:
											  <ul>
												<li>Ngày Phát Hành: <font color=red><b>{$remoteData['releaseDate']}</b></font></li>
												<li>Phiên Bản: <font color=red><b>{$remoteData['version']}</b></font></li>
												<li>Mô Tả: <font color=red><b>{$remoteData['description']}</b></font></li>
											  <li>Nội Dung Thay Đổi:
											  <ul>
											   <li>Tính Năng: {$check_lib_noti} <marquee>{$check_lib_noti}</marquee></li>
											   <li>Sửa Lỗi: <font color=red><b>" . htmlspecialchars((string)($remoteData['changes'][1]['description'] ?? 'Không có thông tin'), ENT_QUOTES, 'UTF-8') . "</b></font></li>
											   <li>Cải Tiến: <font color=red><b>" . htmlspecialchars((string)($remoteData['changes'][2]['description'] ?? 'Không có thông tin'), ENT_QUOTES, 'UTF-8') . "</b></font></li>
											  </ul>
											  </li>
											  </ul>
											</li>
										  </ul></font>
										  
										  <font color=blue><ul>
											<li>Phiên Bản Hiện Tại:
											  <ul>
												<li>Ngày Phát Hành: <b>{$localData['releaseDate']}</b></li>
												<li>Phiên Bản: <b>{$localData['version']}</b></li>
											  <li>Mô Tả: <b>{$localData['description']}</b></li>
											  </ul>
											</li>
										  </ul></font>";
                            $messages[] = "<font color=green><b>- Hãy cập nhật lên phiên bản mới để được hỗ trợ tốt nhất.</b></font>";
                            $bothCheck = vbotDetectBothUpdates($Github_Repo_Vbot, $VBot_Offline, $directory_path, $updateBranch, true, null);
                            $bothUpdatesAvailable = !empty($bothCheck['both_available']);
                            if ($bothUpdatesAvailable) {
                                $webRemoteVer = htmlspecialchars((string)($bothCheck['interface_remote']['version'] ?? ''), ENT_QUOTES, 'UTF-8');
                                $webRemoteDate = htmlspecialchars((string)($bothCheck['interface_remote']['releaseDate'] ?? ''), ENT_QUOTES, 'UTF-8');
                                $messages[] = "<font color=blue><b>- Phát hiện có cả bản cập nhật Giao Diện WebUI mới ({$webRemoteVer} - {$webRemoteDate})! Tùy chọn <u>Đồng thời cập nhật cả WebUI / Giao Diện</u> đã được bật sẵn (chỉ tải 1 lần, cập nhật Chương Trình trước rồi mới tới WebUI).</b></font>";
                            }
                        } else {
                            vbotDetectBothUpdates($Github_Repo_Vbot, $VBot_Offline, $directory_path, $updateBranch, false, null);
                            $bothUpdatesAvailable = false;
                            $messages[] = "<font color=red><b>- Không có bản cập nhật chương trình mới nào</b></font>";
                            $messages[] = "<font color=blue><ul>
											<li>Phiên Bản Hiện Tại:
											  <ul>
												<li>Cập Nhật Thư Viện pip: <b>{$check_lib_noti}</b></li>
												<li>Ngày Phát Hành: <b>{$localData['releaseDate']}</b></li>
												<li>Phiên Bản: <b>{$localData['version']}</b></li>
											  <li>Mô Tả: <b>{$localData['description']}</b></li>
											  </ul>
											</li>
										  </ul></font>";
                        }
                    } else {
                        $messages[] = "<font color=red>Không tìm thấy trường 'releaseDate'</font>";
                    }

                } else {
                    $messages[] = "<font color=red>GitHub API không trả về nội dung file</font>";
                }

            } else {
                $messages[] = "<font color=red>GitHub API lỗi HTTP: $httpCode</font>";
            }

        } else {
            $messages[] = "<font color=red>Không tìm thấy tệp local</font>";
        }

    } else {
        $messages[] = "<font color=red>Không thể lấy username và repository từ URL</font>";
    }
}
    ?>
    <main id="main" class="main">
        <div class="pagetitle">
            <h1>Quản Lý Trương Trình (Phiên bản: <?php echo '<b class="text-danger">' . $Version_VBot_Program['version'] . '</b> Ngày phát hành: <b class="text-danger">' . $Version_VBot_Program['releaseDate'] . '</b>)'; ?></h1>
            <nav>
                <ol class="breadcrumb">
                    <li class="breadcrumb-item" onclick="loading('show')"><a href="index.php">Trang chủ</a></li>
                    <li class="breadcrumb-item active">Trương Trình</li>
                </ol>
            </nav>
        </div>
        <section class="section">
            <div class="row">
                <?php
                //Kiểm tra và hiển thị thông báo
                if (!empty($messages)) {
                    echo '<div class="card"><div class="card-body"><h5 class="card-title">Thông Báo Tiến Trình:</h5><div class="limited-height">';
                    //$allMessages = implode("<br>", array_map('htmlspecialchars', $messages));
                    $allMessages = implode("<br>", $messages);
                    echo "<p>$allMessages</p>";
                    echo "</div></div></div>";
                }
                ?>
                <form method="POST" action="" enctype="multipart/form-data">
                    <div class="card">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title">Cấu Hình Cập Nhật VBot:</h5>
                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">Tạo Bản Sao Lưu Trước Khi Cập Nhật:</label>
                                    <div class="col-sm-9">
                                        <div class="form-switch">
                                            <input class="form-check-input border-success" type="checkbox" name="make_a_backup_before_updating" id="make_a_backup_before_updating" <?php if ($Config['backup_upgrade']['vbot_program']['upgrade']['backup_before_updating']) echo 'checked'; ?>>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <label for="google_gemini_time_out" class="col-sm-3 col-form-label">Thông Báo Âm Thanh <i class="bi bi-question-circle-fill" onclick="show_message('Thông báo bằng âm thanh khi chương trình được cập nhật thành công')"></i>:</label>
                                    <div class="col-sm-9">
                                        <div class="form-switch">
                                            <input class="form-check-input border-success" type="checkbox" name="sound_updated_the_program_successfully" id="sound_updated_the_program_successfully" <?php if ($Config['backup_upgrade']['advanced_settings']['sound_notification']) echo 'checked'; ?>>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <label for="google_gemini_time_out" class="col-sm-3 col-form-label">Tự động khởi động lại chương trình <i class="bi bi-question-circle-fill" onclick="show_message('Tự động khởi động lại chương trình VBot khi cập nhật thành công')"></i>:</label>
                                    <div class="col-sm-9">
                                        <div class="form-switch">
                                            <input class="form-check-input border-success" type="checkbox" name="auto_restart_vbot" id="auto_restart_vbot" <?php if ($Config['backup_upgrade']['advanced_settings']['restart_vbot']) echo 'checked'; ?>>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <label for="google_gemini_time_out" class="col-sm-3 col-form-label">Tải Bản Sao Lưu Lên Cloud <i class="bi bi-question-circle-fill" onclick="show_message('Tải bản sao lưu giữ liệu trong quá trình cập nhật lên Cloud')"></i>:</label>
                                    <div class="col-sm-9">
                                        <div class="input-group mb-3">
                                            <input <?php echo $google_cloud_drive_active ? '' : 'disabled'; ?> class="form-check-input border-success" type="checkbox" name="vbot_program_cloud_backup_khi_cap_nhat" id="vbot_program_cloud_backup_khi_cap_nhat" value="gdrive" <?php if ($Config['backup_upgrade']['vbot_program']['backup']['backup_to_cloud']['google_drive']) echo 'checked'; ?>>&nbsp;<label for="vbot_program_cloud_backup_khi_cap_nhat">Google Drive</label>&emsp;&emsp;
                                        </div>
                                    </div>
                                </div>

<div class="row mb-3">
    <label for="loai_tru_file_thu_muc" class="col-sm-3 col-form-label">
        Giữ lại tệp, thư mục
        <i class="bi bi-question-circle-fill" onclick="show_message('Giữ lại tệp, thư mục không cho cập nhật, ghi đè. <b>Áp dụng cho những tệp, thư mục lưu trữ cấu hình, thông tin Cá Nhân (Có tính chất Riêng Tư)</b><br/><br/>- Thiết lập thêm bớt file và thư mục trong tab: <b>Cấu Hình Config</b>')"></i> :
    </label>
    <div class="col-sm-9">
        <div class="input-group mb-2">
            <input type="checkbox" class="form-check-input border-primary" id="check_all_keep_folder_vbot" checked>
            &nbsp;
            <label for="check_all_keep_folder_vbot" class="text-danger">
                <b>Chọn / Bỏ chọn tất cả</b>
            </label>
        </div>
        <div class="input-group mb-3">
            <?php
            foreach ($Config['backup_upgrade']['vbot_program']['upgrade']['keep_file_directory'] as $keep_the_file_folder_tuyen) {
                echo '<input type="checkbox"
                        class="form-check-input border-success keep-folder-vbot"
                        name="keep_the_file_folder[]"
                        id="vbot_' . htmlspecialchars($keep_the_file_folder_tuyen) . '"
                        value="' . htmlspecialchars($keep_the_file_folder_tuyen) . '"
                        checked>
                      &nbsp;
                      <label for="vbot_' . htmlspecialchars($keep_the_file_folder_tuyen) . '">'
                        . htmlspecialchars($keep_the_file_folder_tuyen) .
                      '</label>&emsp;&emsp;';
            }
            ?>
        </div>
    </div>
</div>
                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label text-primary fw-bold" for="update_both_program_and_webui">
                                        Đồng thời cập nhật cả WebUI / Giao Diện
                                        <i class="bi bi-question-circle-fill" onclick="event.preventDefault(); show_message('Bạn có thể cập nhật ngay mà không cần kiểm tra phiên bản trước. Khi bật, VBot tải một gói ZIP và cập nhật chương trình trước, WebUI sau. Tắt để chỉ cập nhật chương trình VBot.')"></i>:
                                    </label>
                                    <div class="col-sm-9">
                                        <div class="form-switch">
                                            <input class="form-check-input border-primary" type="checkbox" name="update_both_program_and_webui" id="update_both_program_and_webui" value="1" checked>
                                            <label class="form-check-label text-success fw-semibold" for="update_both_program_and_webui">&nbsp;Bật mặc định (chỉ tải 1 lần: Chương Trình trước → WebUI sau)</label>
                                        </div>
                                    </div>
                                </div>
                                <center>
                                    <button type="submit" name="Check_For_Upgrade" class="btn btn-primary rounded-pill" onclick="loading('show')">Kiểm Tra Bản Cập Nhật</button>
                                    <button type="submit" name="Backup_Upgrade_Program" value="yes_vbot_upgrade" class="btn btn-success rounded-pill" onclick="return confirmRestore(document.getElementById('update_both_program_and_webui').checked ? 'Bạn muốn cập nhật chương trình VBot trước rồi cập nhật WebUI từ cùng một gói ZIP?' : 'Bạn muốn chỉ cập nhật chương trình VBot?')">Cập Nhật Chương Trình</button>
                                    <a href="FAQ.php#accordion_manual_update_ssh" class="btn btn-outline-warning rounded-pill" title="Hướng dẫn cập nhật thủ công qua SSH khi WebUI bị lỗi"><i class="bi bi-terminal"></i> Hướng Dẫn Cập Nhật Thủ Công</a>
                                </center>
                            </div>
                        </div>
                        <hr />
                        <div class="card-body">
                            <h5 class="card-title">Cấu Hình Sao Lưu VBot:</h5>
                            <div class="row mb-3">
                                <label for="vbot_program_backup_path" class="col-sm-3 col-form-label">Đường dẫn tệp sao lưu:</label>
                                <div class="col-sm-9">
                                    <div class="input-group mb-3">
                                        <input disabled class="form-control border-danger" type="text" name="vbot_program_backup_path" id="vbot_program_backup_path" placeholder="<?php echo $Config['backup_upgrade']['vbot_program']['backup']['backup_path']; ?>" value="<?php echo $Config['backup_upgrade']['vbot_program']['backup']['backup_path']; ?>">
                                    </div>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <label for="vbot_program_limit_backup_files" class="col-sm-3 col-form-label">Giới hạn tối đa tệp tin sao lưu <i class="bi bi-question-circle-fill" onclick="show_message('Cần chỉnh sửa trong <b>Config.json</b> hoặc tab <b>Cấu Hình Config</b>')"></i> :</label>
                                <div class="col-sm-9">
                                    <div class="input-group mb-3">
                                        <input disabled class="form-control border-danger" type="number" min="2" step="1" max="10" name="vbot_program_limit_backup_files" id="vbot_program_limit_backup_files" placeholder="<?php echo $Config['backup_upgrade']['vbot_program']['backup']['limit_backup_files']; ?>" value="<?php echo $Config['backup_upgrade']['vbot_program']['backup']['limit_backup_files']; ?>">
                                    </div>
                                </div>
                            </div>

<div class="row mb-3">
    <label for="loai_tru_file_thu_muc" class="col-sm-3 col-form-label">
        Loại Trừ File/Thư Mục Không Sao Lưu
        <i class="bi bi-question-circle-fill" onclick="show_message('thêm hoặc loại bỏ file, thư mục sẽ được cấu hình trong <b>Config.json</b> hoặc chỉnh sửa trong tab <b>Cấu Hình Config</b>')"></i> :
    </label>
    <div class="col-sm-9">
        <div class="input-group mb-2">
            <input type="checkbox" class="form-check-input border-primary" id="check_all_exclude_backup" checked>
            &nbsp;<label for="check_all_exclude_backup" class="text-danger"><b>Chọn / Bỏ chọn tất cả</b></label>
        </div>
        <div class="input-group mb-3">
            <?php
            foreach ($Config['backup_upgrade']['vbot_program']['backup']['exclude_files_folder'] as $exclude_files_folderr) {
                echo '<input type="checkbox"
                        class="form-check-input border-success exclude-backup-item"
                        name="exclude_files_folder[]"
                        id="exclude_' . htmlspecialchars($exclude_files_folderr) . '"
                        value="' . htmlspecialchars($exclude_files_folderr) . '"
                        checked>
                      &nbsp;
                      <label for="exclude_' . htmlspecialchars($exclude_files_folderr) . '">'
                        . htmlspecialchars($exclude_files_folderr) .
                      '</label>&emsp;&emsp;';
            }
            ?>
        </div>
    </div>
</div>

<div class="row mb-3">
    <label for="loai_tru_dinh_dang_file" class="col-sm-3 col-form-label">
        Loại Trừ Định Dạng File Không Sao Lưu
        <i class="bi bi-question-circle-fill" onclick="show_message('thêm hoặc loại bỏ định dạng file sẽ được cấu hình trong <b>Config.json</b> hoặc chỉnh sửa trong tab <b>Cấu Hình Config</b>')"></i> :
    </label>
    <div class="col-sm-9">
        <div class="input-group mb-2">
            <input type="checkbox" class="form-check-input border-primary" id="check_all_exclude_format" checked>
            &nbsp;
            <label for="check_all_exclude_format" class="text-danger"><b>Chọn / Bỏ chọn tất cả</b></label>
        </div>
        <div class="input-group mb-3">
            <?php
            foreach ($Config['backup_upgrade']['vbot_program']['backup']['exclude_file_format'] as $exclude_file_formatt) {
                echo '<input type="checkbox" class="form-check-input border-success exclude-format-item" name="exclude_file_format[]"
                        id="format_' . htmlspecialchars($exclude_file_formatt) . '" value="' . htmlspecialchars($exclude_file_formatt) . '" checked>
                      &nbsp;
                      <label for="format_' . htmlspecialchars($exclude_file_formatt) . '">'
                        . htmlspecialchars($exclude_file_formatt) .
                      '</label>&emsp;&emsp;';
            }
            ?>
        </div>
    </div>
</div>
                            <h5 class="card-title">Tải File Sao Lưu Lên Drive:</h5>
                            <div class="row mb-3">
                                <label for="google_gemini_time_out" class="col-sm-3 col-form-label">Nguồn:</label>
                                <div class="col-sm-9">
                                    <div class="input-group mb-3">
                                        <input <?php echo $google_cloud_drive_active ? '' : 'disabled'; ?> class="form-check-input border-success" type="checkbox" name="vbot_program_cloud_backup" id="vbot_program_cloud_backup" placeholder="<?php echo $Config['backup_upgrade']['vbot_program']['backup']['backup_to_cloud']['google_drive']; ?>" value="<?php echo $Config['backup_upgrade']['vbot_program']['backup']['backup_to_cloud']['google_drive'] ? 'gdrive' : ''; ?>" <?php if ($Config['backup_upgrade']['vbot_program']['backup']['backup_to_cloud']['google_drive']) echo 'checked'; ?>>&nbsp;<label for="vbot_program_cloud_backup">Google Drive</label>&emsp;&emsp;
                                    </div>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <label for="limit_backup_files_cloud_backup" class="col-sm-3 col-form-label">Tối Đa Tệp Sao Lưu:</label>
                                <div class="col-sm-9">
                                    <div class="input-group mb-3">
                                        <input disabled class="form-control border-danger" type="number" name="limit_backup_files_cloud_backup" id="limit_backup_files_cloud_backup" placeholder="<?php echo $Config['backup_upgrade']['google_cloud_drive']['limit_backup_files']; ?>" value="<?php echo $Config['backup_upgrade']['google_cloud_drive']['limit_backup_files']; ?>">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <hr />
                        <div class="card-body">
                            <h5 class="card-title">Khôi Phục Dữ Liệu:</h5>
                            <div class="row mb-3">
                                <label class="col-sm-3 col-form-label"><b>Tải Lên Tệp Khôi Phục:</b></label>
                                <div class="col-sm-9">
                                    <div class="input-group">
                                        <input class="form-control border-success" type="file" name="fileToUpload" accept=".tar.gz">
                                        <button class="btn btn-warning border-success" type="submit" name="Backup_Upgrade_Program" value="upload_and_restore" onclick="return confirmRestore('Bạn có chắc chắn muốn tải lên tệp để khôi phục dữ liệu chương trình VBot không?')">Khôi Phục Dữ Liệu</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <hr />
                        <center>
                            <button type="submit" name="Backup_Upgrade_Program" value="no_vbot_upgrade" class="btn btn-primary rounded-pill" onclick="return confirmRestore('Bạn có chắc chắn muốn tạo bản sao lưu VBot với Cấu Hình Sao Lưu bên trên?')">Tạo Bản Sao Lưu VBot</button>
                            <button type="button" name="show_all_file_in_directoryyyy" class="btn btn-success rounded-pill" onclick="show_all_file_in_directory('<?php echo $HTML_VBot_Offline . '/' . $Backup_Dir_Save_VBot; ?>', 'Tệp Sao Lưu Chương Trình Trên Hệ Thống', 'show_all_file_folder_Backup_Program')">Tệp Sao Lưu Hệ Thống</button>
                            <button type="button" name="show_all_file_in_directory_gcloud" class="btn btn-info rounded-pill" onclick='gcloud_scan(<?php echo json_encode($backupFolderName, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>, "Tệp Sao Lưu Chương Trình Trên Google Cloud Drive", "show_all_file_folder_Backup_Program", <?php echo json_encode($Config["backup_upgrade"]["google_cloud_drive"]["backup_folder_name"], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>)'>Tệp Sao Lưu Google Cloud Drive</button>
                            <div class="limited-height" id="show_all_file_folder_Backup_Program"></div>
                        </center>
                        <!-- Bootstrap Modal -->
                        <div class="modal fade" id="responseModal_read_files_in_backup" tabindex="-1" role="dialog" aria-labelledby="responseModalLabel" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-scrollable modal-fullscreen" role="document">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title" id="responseModalLabel">Nội dung xem trước tệp tin sao lưu </h5>
                                        <button type="button" class="btn btn-danger" onclick="closeModal_read_files_in_backup()"><i class="bi bi-x-circle"></i> Đóng</button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="card-body">
                                            <pre id="data" class="json"><code id="modal-body-content" class="language-json"></code></pre>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <center> <button type="button" class="btn btn-danger" onclick="closeModal_read_files_in_backup()"><i class="bi bi-x-circle"></i> Đóng</button></center>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </section>
    </main>

    <?php
    include 'html_footer.php';
    ?>

    <a href="#" class="back-to-top d-flex align-items-center justify-content-center"><i class="bi bi-arrow-up-short"></i></a>

    <script>
        function closeModal_read_files_in_backup() {
            $('#responseModal_read_files_in_backup').modal('hide');
        }
    </script>
    <script src="assets/vendor/prism/prism.min.js?v=<?php echo $Cache_UI_Ver; ?>"></script>
    <script src="assets/vendor/prism/prism-json.min.js?v=<?php echo $Cache_UI_Ver; ?>"></script>
    <script src="assets/vendor/prism/prism-yaml.min.js?v=<?php echo $Cache_UI_Ver; ?>"></script>
    <?php
    include 'html_js.php';
    ?>
	<script>
	//Giữ lại tệp, thư mục
	document.addEventListener("DOMContentLoaded", function () {
		const checkAllVbot = document.getElementById("check_all_keep_folder_vbot");
		const checkboxesVbot = document.querySelectorAll(".keep-folder-vbot");
		checkAllVbot.addEventListener("change", function () {
			checkboxesVbot.forEach(function (checkbox) {
				checkbox.checked = checkAllVbot.checked;
			});
		});
		checkboxesVbot.forEach(function (checkbox) {
			checkbox.addEventListener("change", function () {
				if (!this.checked) {
					checkAllVbot.checked = false;
				} else {
					const allChecked = Array.from(checkboxesVbot).every(cb => cb.checked);
					checkAllVbot.checked = allChecked;
				}
			});
		});

	});
	</script>
	<script>
	//Loại Trừ File/Thư Mục Không Sao Lưu
	document.addEventListener("DOMContentLoaded", function () {
		const checkAllExclude = document.getElementById("check_all_exclude_backup");
		const excludeItems = document.querySelectorAll(".exclude-backup-item");
		if (!checkAllExclude) return;
		checkAllExclude.addEventListener("change", function () {
			excludeItems.forEach(function (item) {
				item.checked = checkAllExclude.checked;
			});
		});
		excludeItems.forEach(function (item) {
			item.addEventListener("change", function () {

				if (!this.checked) {
					checkAllExclude.checked = false;
					return;
				}
				const allChecked = Array.from(excludeItems).every(cb => cb.checked);
				checkAllExclude.checked = allChecked;
			});
		});

	});
	</script>
	<script>
	//Loại Trừ Định Dạng File Không Sao Lưu
	document.addEventListener("DOMContentLoaded", function () {
		const checkAllFormat = document.getElementById("check_all_exclude_format");
		const formatItems = document.querySelectorAll(".exclude-format-item");
		if (!checkAllFormat) return;
		checkAllFormat.addEventListener("change", function () {
			formatItems.forEach(function (item) {
				item.checked = checkAllFormat.checked;
			});
		});
		formatItems.forEach(function (item) {
			item.addEventListener("change", function () {
				if (!this.checked) {
					checkAllFormat.checked = false;
					return;
				}
				const allChecked = Array.from(formatItems).every(cb => cb.checked);
				checkAllFormat.checked = allChecked;
			});
		});

	});
	</script>
</body>

</html>
