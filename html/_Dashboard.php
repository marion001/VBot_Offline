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
$messages = [];
$bothUpdatesAvailable = vbotIsBothUpdatesSessionAvailable();

function vbotDashboardWriteJson($filePath, array $data, $label)
{
    $encoded = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($encoded === false) {
        error_log('[PHP Dashboard ERROR] Không thể mã hóa ' . $label . ': ' . json_last_error_msg());
        return false;
    }
    if (!vbotAtomicWriteFile($filePath, $encoded, $label)) {
        error_log('[PHP Dashboard ERROR] Không thể ghi ' . $label . ': ' . $filePath);
        return false;
    }
    if (!vbotSetFullPermissions($filePath, $label)) {
        error_log('[PHP Dashboard ERROR] Không thể đặt quyền 0777 cho ' . $label . ': ' . $filePath);
    }
    return true;
}

function vbotDashboardNormalizePath($path)
{
    $path = str_replace('\\', '/', (string) $path);
    if ($path === '') return '';
    if ($path[0] !== '/' && !preg_match('/^[A-Za-z]:\//', $path)) {
        $path = str_replace('\\', '/', getcwd()) . '/' . $path;
    }
    $parts = [];
    foreach (explode('/', $path) as $part) {
        if ($part === '' || $part === '.') continue;
        if ($part === '..') array_pop($parts); else $parts[] = $part;
    }
    $prefix = preg_match('/^[A-Za-z]:/', $path) ? '' : '/';
    return rtrim($prefix . implode('/', $parts), '/');
}

function vbotDashboardIsTemporaryPath($path)
{
    global $Download_Path, $Extract_Path;
    $target = vbotDashboardNormalizePath($path);
    foreach ([$Download_Path, $Extract_Path] as $allowedPath) {
        $allowed = vbotDashboardNormalizePath($allowedPath);
        if ($allowed !== '' && ($target === $allowed || strpos($target, $allowed . '/') === 0)) return true;
    }
    error_log('[PHP Dashboard ERROR] Từ chối xóa đường dẫn ngoài thư mục tạm: ' . $path);
    return false;
}

if ($Config['contact_info']['user_login']['active']) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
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

$Version_VBot_Interface_filePath = 'Version.json';
#Đọc nội dung file Version.json
if (file_exists($Version_VBot_Interface_filePath)) {
    $Version_VBot_Interface = json_decode(file_get_contents($Version_VBot_Interface_filePath), true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        $messages[] = 'Có lỗi xảy ra khi giải mã Version.json: ' . json_last_error_msg();
        error_log('[PHP Dashboard ERROR] Version.json không hợp lệ: ' . json_last_error_msg());
        $Version_VBot_Interface = null;
    }
} else {
    $messages[] = 'Tệp JSON không tồn tại tại đường dẫn: ' . $Version_VBot_Interface_filePath;
    $Version_VBot_Interface = null;
}
if (!is_array($Version_VBot_Interface)) {
    $Version_VBot_Interface = ['version' => 'Không xác định', 'releaseDate' => 'Không xác định', 'description' => ''];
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
    $Limit_Backup_Files_Web = $Config['backup_upgrade']['web_interface']['backup']['limit_backup_files'];
    $backupFolderName = $Config['backup_upgrade']['google_cloud_drive']['backup_folder_interface_name'];
    $directoriessss = [$Download_Path, $Extract_Path];

    #Tạo Thư mục
    function createDirectory($directory){
        global $messages;
        if (!is_dir($directory)) {
            if (mkdir($directory, 0777, true)) {
                vbotSetFullPermissions($directory, 'thư mục tạm giao diện');
                $messages[] = "<font color=green>- Thư mục '$directory' đã được tạo thành công và quyền truy cập đã được đặt là 0777</font>";
            } else {
                $messages[] = "<font color=red>- Không thể tạo thư mục '$directory'.</font>";
            }
        }
    }

    //Hàm xóa thư mục và nội dung bên trong chỉ dùng cho lúc cập nhật, không để Logs
    function deleteDir($dirPath){
        if (!vbotDashboardIsTemporaryPath($dirPath)) return false;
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

    #Chỉ xóa file ,thư mục bên trong, không xóa thư mục cha
    function delete_in_Dir($dirPath){
        if (!vbotDashboardIsTemporaryPath($dirPath)) return false;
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
            error_log('[UPGRADE INTERFACE ERROR] [kiểm tra môi trường] PHP thiếu cURL');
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
                error_log('[UPGRADE INTERFACE ERROR] [ghi tệp] Không thể mở tệp tạm: ' . $partialFile
                    . ' | ' . ($lastError['message'] ?? 'không rõ nguyên nhân'));
                break;
            }

            $curl = curl_init($zipUrl);
            $curlOptions = [
                CURLOPT_FILE => $output,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_CONNECTTIMEOUT => 15,
                CURLOPT_TIMEOUT => 300,
                CURLOPT_USERAGENT => 'VBot-WebUI-Updater/1.0',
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

            error_log('[UPGRADE INTERFACE ERROR] [tải xuống] Lần ' . $attempt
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
            error_log('[PHP Dashboard ERROR] Không thể hoàn tất tệp tải về: ' . $zipUrl
                . ' | ' . ($lastError['message'] ?? 'xem các lỗi tải xuống phía trước'));
            return null;
        }

        clearstatcache(true, $zipFile);
        if (!is_file($zipFile) || filesize($zipFile) < 1024) {
            $messages[] = "<font color=red>- Gói ZIP tải về bị rỗng hoặc quá nhỏ</font>";
            error_log('[UPGRADE INTERFACE ERROR] [kiểm tra tải xuống] ZIP không hợp lệ: ' . $zipFile);
            @unlink($zipFile);
            return null;
        }
        error_log('[UPGRADE INTERFACE INFO] SHA-256 gói tải về: ' . hash_file('sha256', $zipFile));
        @chmod($zipFile, 0777);
        if (!class_exists('ZipArchive')) {
            $messages[] = "<font color=red>- PHP chưa cài extension ZipArchive</font>";
            error_log('[UPGRADE INTERFACE ERROR] [kiểm tra môi trường] PHP thiếu ZipArchive');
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
                    error_log('[PHP Dashboard ERROR] ZIP chứa đường dẫn không an toàn: ' . $entryName);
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
                        error_log('[PHP Dashboard ERROR] ZIP chứa symbolic link: ' . $entryName);
                        return null;
                    }
                }
            }
            if (!$zip->extractTo($destinationDir)) {
                $zip->close();
                @unlink($zipFile);
                error_log('[UPGRADE INTERFACE ERROR] [giải nén] ZipArchive::extractTo thất bại');
                return null;
            }
            $zip->close();
            $extractedFolder = vbotFindExtractedZipRoot($destinationDir, [$repoName . '-' . $updateBranch, $repoName . '-main']);
            unlink($zipFile);
            vbotSetFullPermissions($extractedFolder, 'thư mục giải nén giao diện');
            //$messages[] = "Giải nén dữ liệu thành công, tiến hành nâng cấp...";
            return $extractedFolder;
        } else {
            $messages[] = "Có Lỗi Xảy Ra, không thể giải nén được giữ liệu đã tải xuống, đã dừng tiến trình";
            error_log('[UPGRADE INTERFACE ERROR] [kiểm tra ZIP] Gói ZIP hỏng hoặc không nhất quán');
            @unlink($zipFile);
            return null;
        }
    }

    #Giải nén tệp .tar.gz
    function extractTarGz($tarFilePath, $extractTo){
        global $messages;
        if (!is_file($tarFilePath) || !preg_match('/\.tar\.gz$/i', $tarFilePath)) {
            $messages[] = "<font color=red>- Tệp Sao Lưu: '$tarFilePath' không tồn tại</font>";
            return false;
        }
        if (!vbotDashboardIsTemporaryPath($extractTo)) return false;
        if (!is_dir($extractTo) && !mkdir($extractTo, 0777, true) && !is_dir($extractTo)) return false;
        exec("tar -tzf " . escapeshellarg($tarFilePath) . " 2>&1", $archiveEntries, $listResult);
        if ($listResult !== 0 || empty($archiveEntries)) return false;
        foreach ($archiveEntries as $entry) {
            $entry = str_replace('\\', '/', trim($entry));
            if ($entry === '' || $entry[0] === '/' || preg_match('/(^|\/)\.\.($|\/)/', $entry)) {
                error_log('[PHP Dashboard ERROR] Archive chứa đường dẫn không an toàn: ' . $entry);
                return false;
            }
        }
        exec("tar -tvzf " . escapeshellarg($tarFilePath) . " 2>&1", $archiveDetails, $detailResult);
        if ($detailResult !== 0 || empty($archiveDetails)) return false;
        foreach ($archiveDetails as $detail) {
            $type = substr(ltrim((string) $detail), 0, 1);
            if (in_array($type, ['l', 'h', 'b', 'c', 'p'], true)) {
                error_log('[PHP Dashboard ERROR] Archive chứa liên kết hoặc entry đặc biệt không an toàn: ' . $detail);
                return false;
            }
        }
        $command = "tar -xzf " . escapeshellarg($tarFilePath) . " -C " . escapeshellarg($extractTo);
        exec($command, $output, $returnVar);
        if ($returnVar === 0) {
            return true;
        } else {
            error_log('[PHP Dashboard ERROR] Giải nén thất bại: ' . $tarFilePath . ' | ' . implode(' ', $output));
            return false;
        }
    }

    #hàm coppy file, thư mục, có lựa chọn giữ lại tệp , thư mục không cho sao chép
    function copyFiles($source, $destination, $keepList = []){
        global $messages;
        if (!is_dir($source)) {
            $messages[] = "<font color=red>- Thư mục nguồn '$source' không tồn tại</font>";
            return false;
        }
        if (!is_dir($destination)) {
            if (!mkdir($destination, 0777, true) && !is_dir($destination)) {
                $messages[] = "<font color=red>- Không thể tạo thư mục đích '$destination'</font>";
                return false;
            }
            @chmod($destination, 0777);
        }
        $dir = opendir($source);
        if ($dir === false) return false;
        $copySucceeded = true;
        while (($file = readdir($dir)) !== false) {
            //Bỏ qua các thư mục hiện tại (.) và thư mục cha (..)
            if ($file != '.' && $file != '..') {
                $srcPath = rtrim($source, '/') . '/' . $file;
                $destPath = rtrim($destination, '/') . '/' . $file;
                if (vbotGoogleDrivePreserveCredential($destPath)) continue;
                if (in_array($file, $keepList)) {
                    $messages[] = "<font color=orange>- Bỏ qua tệp/thư mục: </font><font color=blue><b>$file</b></font>";
                    continue;
                }
                if (is_dir($srcPath)) {
                    if (!copyFiles($srcPath, $destPath, $keepList)) $copySucceeded = false;
                } else {
                    if (copy($srcPath, $destPath)) {
                        @chmod($destPath, 0777);
                        $messages[] = "<font color=blue>- Đã sao chép tệp: </font><font color=blue><b>" . basename($srcPath) . "</b></font>";
                    } else {
                        $messages[] = "<font color=red>- Không thể sao chép tệp <b>'$srcPath'</b> đến <b>'$destPath'</b></font>";
                        error_log('[PHP Dashboard ERROR] Sao chép thất bại: ' . $srcPath . ' -> ' . $destPath);
                        $copySucceeded = false;
                    }
                }
            }
        }
        closedir($dir);
        return $copySucceeded;
    }

	#Xóa thư mục và file bên trong
    function deleteDirectory($dir){
        global $messages;
        if (!vbotDashboardIsTemporaryPath($dir)) {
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

    #function Sao lưu Giao diện Web UI
    function backup_interface($Exclude_Files_Folder, $Exclude_File_Format){
        global $Config, $messages, $HTML_VBot_Offline, $Limit_Backup_Files_Web, $Backup_Dir_Save_Web, $Version_VBot_Interface;
        if (!is_dir($Backup_Dir_Save_Web)) {
            if (mkdir($Backup_Dir_Save_Web, 0777, true)) {
                $messages[] = "Thư mục đã được tạo: $Backup_Dir_Save_Web";
                vbotSetFullPermissions($Backup_Dir_Save_Web, 'thư mục backup giao diện');
            } else {
                $messages[] = "Lỗi, Không thể tạo thư mục: $Backup_Dir_Save_Web";
                return null;
            }
        }
        $excludeRules = vbotBackupPrepareExclusions($Exclude_Files_Folder, $Exclude_File_Format, $messages, 'INTERFACE BACKUP');
        if ($excludeRules === null) return null;
        $Version_VBot_Interface_releaseDate = preg_replace('/[^0-9A-Za-z._-]/', '-', (string) ($Version_VBot_Interface['releaseDate'] ?? 'unknown-date'));
        $Version_VBot_Interface_version = preg_replace('/[^0-9A-Za-z._-]/', '-', (string) ($Version_VBot_Interface['version'] ?? 'unknown-version'));
        $Backup_File_Name_Web = $Backup_Dir_Save_Web . '/VBot_Interface_' . date('dmY_His') . '_' . $Version_VBot_Interface_releaseDate . '_' . $Version_VBot_Interface_version . '.tar.gz'; // Đường dẫn file backup
        $tarCommand = "tar -czvf " . escapeshellarg($Backup_File_Name_Web) . " -C " . escapeshellarg($HTML_VBot_Offline);
        foreach ($excludeRules['folders'] as $item) {
            $tarCommand .= " --exclude=" . escapeshellarg($item);
        }
        foreach ($excludeRules['format_patterns'] as $pattern) {
            $tarCommand .= " --exclude=" . escapeshellarg($pattern);
        }
        $tarCommand .= " . --warning=all 2>&1";
        exec($tarCommand, $output, $returnCode);
        if ($returnCode === 0) {
            if (!vbotBackupValidateArchiveExclusions($Backup_File_Name_Web, $excludeRules, $messages, 'INTERFACE BACKUP')) {
                @unlink($Backup_File_Name_Web);
                return null;
            }
            if (!vbotSetFullPermissions($Backup_File_Name_Web, 'tệp backup giao diện')) error_log('[PHP Dashboard ERROR] Không thể đặt quyền backup: ' . $Backup_File_Name_Web);
            $messages[] = "Tạo bản sao lưu giao diện thành công: <font color=blue><a title='Tải Xuống file backup: " . basename($Backup_File_Name_Web) . "' onclick=\"downloadFile('" . $HTML_VBot_Offline . "/" . $Backup_File_Name_Web . "')\">" . basename($Backup_File_Name_Web) . "</a></font> <a title='Tải Xuống file backup: " . basename($Backup_File_Name_Web) . "' onclick=\"downloadFile('" . $HTML_VBot_Offline . "/" . $Backup_File_Name_Web . "')\"><font color=green>Tải Xuống</font></a>";
            /*
          // Hiển thị các file và thư mục đã nén
          $messages[] = "<br/>Các file và thư mục đã được nén:";
          foreach ($output as $line) {
              $messages[] = "<font color=green>".$line."</font>";
          }
          // Kiểm tra và hiển thị các file và thư mục bị bỏ qua
          $messages[] = "<br/><font color=red>Các file và thư mục không được nén:</font>";
          foreach ($Exclude_Files_Folder as $item) {
              $messages[] = "<font color=red>".$item."</font>";
          }
          foreach ($Exclude_File_Format as $ext) {
              $messages[] = "<font color=red>Các file có đuôi '$ext' không được nén</font>";
          }
			*/
            $Backup_File_Name_Webs = (glob($Backup_Dir_Save_Web . '/*.tar.gz') ?: []);
            $numBackupFiles_Web = count($Backup_File_Name_Webs);
            $Limit_Backup_Files_Web = max(1, intval($Limit_Backup_Files_Web));
            if ($numBackupFiles_Web > $Limit_Backup_Files_Web) {
                usort($Backup_File_Name_Webs, function ($a, $b) {
                    return filemtime($a) - filemtime($b);
                });
                $filesToDelete = array_slice($Backup_File_Name_Webs, 0, $numBackupFiles_Web - $Limit_Backup_Files_Web);
                foreach ($filesToDelete as $file) {
                    if (unlink($file)) {
                        $messages[] = "<br/>Số lượng tệp tin sao lưu vượt quá giới hạn là: $Limit_Backup_Files_Web, đã xóa file cũ nhất: <font color=red>" . basename($file) . "</font>";
                    } else {
                        error_log('[PHP Dashboard ERROR] Không thể xóa backup cũ: ' . $file);
                    }
                }
            }
            return $Backup_File_Name_Web;
        } else {
            //$messages[] = '<br/></font color=red>Lỗi khi nén thư mục. Mã lỗi: ' . $returnCode . ', ' . $output . '</font>';
			$messages[] = "<pre>$tarCommand</pre>";
			$messages[] = '<br/><font color=red>Lỗi khi nén thư mục. Mã lỗi: ' 
              . $returnCode . ', ' 
              . implode("<br>", $output)
              . '</font>';
            return null;
        }
    }

    #Biến toàn cục $libPath_exist kiểm tra xem thư viện google Cloud Drive có tồn tại hay không
    $libPath_exist = false;
    if ($Config['backup_upgrade']['google_cloud_drive']['active'] === true) {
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

    #Chỉ Sao Lưu Giao Diện
    if (isset($_POST['Backup_Upgrade_Interface'])) {
        $messages = [];
        $Backup_Upgrade_Interface = $_POST['Backup_Upgrade_Interface'];
        $Exclude_Files_Folder = isset($_POST['exclude_files_folder']) ? $_POST['exclude_files_folder'] : [];
        $Exclude_File_Format = isset($_POST['exclude_file_format']) ? $_POST['exclude_file_format'] : [];
        $Exclude_Files_Folder = is_array($Exclude_Files_Folder) ? $Exclude_Files_Folder : [];
        $Exclude_File_Format = is_array($Exclude_File_Format) ? $Exclude_File_Format : [];
        $Backup_To_Cloud = $_POST['web_interface_cloud_backup'] ?? '';
        $upgradeLockHandle = null;
        $programUpgradeMarker = null;
        $interfaceUpgradeAllowed = true;
        if ($Backup_Upgrade_Interface === "yes_interface_upgrade") {
            if (is_file(rtrim($VBot_Offline, '/') . '/.vbot-managed-permissions') || !is_writable($VBot_Offline)) {
                $interfaceUpgradeAllowed = false;
                $Backup_Upgrade_Interface = "owner_job";
                try {
                    if (!empty($_POST['web_interface_cloud_backup_khi_cap_nhat'])) {
                        throw new RuntimeException("Hãy sao lưu lên Drive riêng trước khi cập nhật bằng tài khoản chủ dự án.");
                    }
                    $project = realpath($VBot_Offline);
                    if (!$project || !is_file($project.'/Update_Owner.py') || !function_exists('ssh2_connect')) {
                        throw new RuntimeException("Thiếu Update_Owner.py hoặc PHP SSH2.");
                    }
                    $local = @ssh2_connect('127.0.0.1', (int)$ssh_port);
                    if (!$local || !@ssh2_auth_password($local, $ssh_user, $ssh_password)) {
                        throw new RuntimeException("Không đăng nhập được SSH nội bộ.");
                    }
                    $python = dirname($project).'/VBot_venv/bin/python';
                    $args = ['systemd-run','--user','--collect','--no-block','--unit=vbot-dashboard-ota',
                        '--working-directory='.$project, is_executable($python) ? $python : '/usr/bin/python3',
                        $project.'/Update_Owner.py'];
                    if (!empty($_POST['update_both_program_and_webui'])) $args[] = '--both';
                    foreach (['keep_the_file_folder'=>'--keep=', 'exclude_files_folder'=>'--backup-exclude=',
                              'exclude_file_format'=>'--backup-exclude-format='] as $field=>$prefix) {
                        foreach ((array)($_POST[$field] ?? []) as $value) {
                            if (is_string($value) && trim($value) !== '') $args[] = $prefix.$value;
                        }
                    }
                    $cmd = implode(' ', array_map('escapeshellarg', $args));
                    $stream = @ssh2_exec($local, $cmd.' 2>&1 && echo VBOT_JOB_OK');
                    if (!$stream) throw new RuntimeException("Không gửi được lệnh cập nhật.");
                    stream_set_blocking($stream, true);
                    $reply = stream_get_contents($stream);
                    fclose($stream);
                    if (strpos($reply, 'VBOT_JOB_OK') === false) {
                        throw new RuntimeException("Không tạo được tác vụ hoặc đã có cập nhật đang chạy.");
                    }
                    $messages[] = !empty($_POST['update_both_program_and_webui'])
                        ? "Đã giao tác vụ tải một gói, kiểm tra cả hai phần, cập nhật chương trình trước rồi WebUI. Xem journalctl --user -u vbot-dashboard-ota."
                        : "Đã gửi yêu cầu kiểm tra và cập nhật kèm sao lưu cục bộ. Xem journalctl --user -u vbot-dashboard-ota.";
                    vbotClearBothUpdatesSessionCache();
                    $bothUpdatesAvailable = false;
                } catch (Throwable $e) {
                    $messages[] = htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
                }
            } else {
            $interfaceUpgradeAllowed = vbotAcquireUpgradeLock(
                $VBot_Offline,
                $messages,
                'INTERFACE',
                $upgradeLockHandle,
                $programUpgradeMarker
            );
            }
        }
        if ($Backup_Upgrade_Interface !== "owner_job") {
            foreach ($directoriessss as $directory) {
                createDirectory($directory);
            }
        }
        $connection = false;
        if (function_exists('ssh2_connect')) {
            $connection = @ssh2_connect($ssh_host, $ssh_port);
            if ($connection && !@ssh2_auth_password($connection, $ssh_user, $ssh_password)) {
                $connection = false;
                error_log('[PHP Dashboard ERROR] Xác thực SSH thất bại');
            }
        }
        //Kiểm tra xem nút nhấn nào được submit
        if ($Backup_Upgrade_Interface === "upload_and_restore") {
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
                } elseif (!preg_match('/\.tar\.gz$/i', $fileName) || !preg_match('/^VBot_Interface/i', $fileName)) {
                    $messages[] = "<font color=red>- Chỉ chấp nhận tệp .tar.gz, dành cho VBot_Interface, và được Giao Diện tạo ra bản sao lưu đó</font>";
                    $uploadOk = 0;
                }
                if ($uploadOk == 0) {
                    deleteDirectory($Extract_Path);
                    deleteDirectory($Download_Path);
                    $messages[] = "<font color=red>- Tệp sao lưu không được tải lên</font>";
                } else {
                    if (move_uploaded_file($_FILES["fileToUpload"]["tmp_name"], $targetFile)) {
                        @chmod($targetFile, 0777);
                        $messages[] = "<font color=green>- Tệp <b>" . htmlspecialchars($fileName) . "</b> đã được tải lên thành công</font>";
                        if (extractTarGz(vbotDashboardNormalizePath($targetFile), $Extract_Path)) {
                            $Extract_Path_OK = $directory_path . '/' . $Extract_Path . '/';
                            $messages[] = "<font color=green>- Giải nén thành công vào đường dẫn: <b>$Extract_Path/</b> </font><br/>";
                            // Gọi hàm để sao chép các tệp
                            if (copyFiles($Extract_Path_OK, $directory_path . '/')) {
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
                        deleteDirectory($Extract_Path);
                        deleteDirectory($Download_Path);
                        $messages[] = "<font color=red>- Có lỗi xảy ra khi tải lên tệp sao lưu của bạn</font>";
                    }
                }
            } else {
                deleteDirectory($Extract_Path);
                deleteDirectory($Download_Path);
                $messages[] = "<font color=red>- Không có tệp sao lưu nào được tải lên</font>";
            }
        }

        #Sao Lưu dữ liệu, hoặc cập nhật Giao Diện VBot
        elseif ($Backup_Upgrade_Interface === "yes_interface_upgrade" || $Backup_Upgrade_Interface === "no_interface_upgrade") {
            if ($Backup_Upgrade_Interface === "no_interface_upgrade") {
                $messages[] =  "<font color=green>- Đang tiến hành sao lưu Giao Diện Web UI</font>";
                $FileName_Backup_VBot = backup_interface($Exclude_Files_Folder, $Exclude_File_Format);
                if (!is_null($FileName_Backup_VBot)) {
                    $messages[] = "<font color=green>- Hoàn thành Sao Lưu Giao Diện Trên Hệ Thống: <b>" . $FileName_Backup_VBot . "</b></font>";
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
                                    //$messages[] = "Thư mục đã tồn tại với ID: " . $folderId . "\n";
                                    $backupQuery = "mimeType='application/vnd.google-apps.folder' and name='$backupFolderName' and trashed=false and '$folderId' in parents";
                                    $backupResponse = $service->files->listFiles(array('q' => $backupQuery, 'fields' => 'files(id, name)'));
                                    if (count($backupResponse->files) > 0) {
                                        $backupFolderId = $backupResponse->files[0]->id;
                                        //$messages[] = "Thư mục $backupFolderName đã tồn tại bên trong thư mục $folderName với ID: " . $backupFolderId . ".\n";
                                    } else {
                                        //Nếu không tồn tại, tạo thư mục Backup_Interface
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
                                    //Tạo thư mục Backup_Interface bên trong
                                    $backupFolderMetadata = new DriveFile(array('name' => $backupFolderName, 'mimeType' => 'application/vnd.google-apps.folder', 'parents' => array($folderId)));
                                    $backupFolder = $service->files->create($backupFolderMetadata, array('fields' => 'id'));
                                    $backupFolderId = $backupFolder->id;
                                    $messages[] = "<br/><font color=green>- Thư mục con: <b>$backupFolderName</b> đã được tạo bên trong thư mục <b>$folderName</b> với ID: " . $backupFolderId . "</font>";
                                    if ($google_cloud_drive_sharing_permission === 'anyone_with_link') $service->permissions->create($backupFolderId, $permission, ['fields' => 'id']);
                                    $messages[] = "<font color=green>- Quyền truy cập công khai đã được cấp cho thư mục <b>$backupFolderName</b></font>";
                                }
                                //Kiểm tra số lượng tệp trong thư mục Backup_Interface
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
                                    $gdriveLimit = intval($Config['backup_upgrade']['google_cloud_drive']['limit_backup_files']);
                                    $messages[] = "<br/><font color=red>- Số lượng tệp tin sao lưu trên Google Drive vượt quá: <b>$gdriveLimit</b> file</font>";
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
                        $messages[] =  "<font color=red>- Sao lưu dữ liệu lên Google Cloud Drive chưa được kích hoạt, Không có dữ liệu nào được tải lên</font>";
                    }
                } else {
                    $messages[] =  "<font color=red>-Lỗi xảy ra trong quá trình tạo bản sao lưu dữ liệu</font>";
                }
            } elseif ($Backup_Upgrade_Interface === "yes_interface_upgrade" && !$interfaceUpgradeAllowed) {
                $messages[] = "<font color=red><b>- Đã hủy cập nhật WebUI để tránh chạy đồng thời.</b></font>";
            } elseif ($Backup_Upgrade_Interface === "yes_interface_upgrade") {
                delete_in_Dir($Download_Path);
                $web_interface_cloud_backup_khi_cap_nhat = isset($_POST['web_interface_cloud_backup_khi_cap_nhat']) ? $_POST['web_interface_cloud_backup_khi_cap_nhat'] : null;
                $make_a_backup_before_updating = isset($_POST['make_a_backup_before_updating']) ? true : false;
                $Keep_The_File_Folder_POST = isset($_POST['keep_the_file_folder']) ? $_POST['keep_the_file_folder'] : [];
                $updateBothWithProgram = !empty($_POST['update_both_program_and_webui']);
                $messages[] = "Đang Tiến Hành Cập Nhật Giao Diện Web UI" . ($updateBothWithProgram ? " (kèm đồng thời Chương Trình VBot — tải 1 lần, Chương Trình trước → WebUI sau)" : "");
                $download_Git_Repo_As_Named_Zip = downloadGitRepoAsNamedZip($Github_Repo_Vbot, $Download_Path);
                if (!is_null($download_Git_Repo_As_Named_Zip)) {
                    $messages[] = "<font color=green>- Tải dữ liệu và giải nén thành công vào đường dẫn: <b>" . $download_Git_Repo_As_Named_Zip . "/</b></font><br/>";
                    $interfacePackageValid = vbotUpgradeValidatePackage(
                        $download_Git_Repo_As_Named_Zip,
                        ['html/Version.json', 'html/Configuration.php', 'html/_Dashboard.php', 'html/_Program.php'],
                        $messages,
                        'INTERFACE'
                    );
                    if ($interfacePackageValid) {
                        $interfacePackageValid = vbotUpgradeValidateJson(
                            $download_Git_Repo_As_Named_Zip . '/html/Version.json',
                            $messages,
                            'INTERFACE',
                            'html/Version.json'
                        );
                    }
                    if ($interfacePackageValid) {
                        $interfacePackageValid = vbotUpgradeLintPhpTree(
                            $download_Git_Repo_As_Named_Zip . '/html',
                            $messages,
                            'INTERFACE'
                        );
                    }
                    if ($interfacePackageValid && $updateBothWithProgram) {
                        $interfacePackageValid = vbotCombinedValidateProgramPackage(
                            $download_Git_Repo_As_Named_Zip,
                            $Download_Path,
                            $connection,
                            $messages
                        );
                    }
                    if (!$interfacePackageValid) {
                        deleteDirectory($Download_Path);
                        $download_Git_Repo_As_Named_Zip = null;
                    }
                    if (is_null($download_Git_Repo_As_Named_Zip)) {
                        $messages[] = "<font color=red><b>- Gói giao diện không đạt kiểm tra tiền cập nhật.</b></font>";
                    } else {
                    #lựa chọn có tạo bản sao lưu trước khi cập nhật không
                    if ($make_a_backup_before_updating === true) {
                        $messages[] =  "- Đang tạo bản sao lưu giao diện trước khi cập nhật";
                        $FileName_Backup_VBot = backup_interface($Exclude_Files_Folder, $Exclude_File_Format);
                        if (!is_null($FileName_Backup_VBot)) {
                            $messages[] = "<font color=green>- Hoàn thành Sao Lưu Giao Diện Trên Hệ Thống: <b>" . $FileName_Backup_VBot . "</b></font>";
                            if ($web_interface_cloud_backup_khi_cap_nhat === "gdrive") {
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
                                                //Nếu không tồn tại, tạo thư mục Backup_Interface
                                                $backupFolderMetadata = new DriveFile(array('name' => $backupFolderName, 'mimeType' => 'application/vnd.google-apps.folder', 'parents' => array($folderId)));
                                                $backupFolder = $service->files->create($backupFolderMetadata, array('fields' => 'id'));
                                                $backupFolderId = $backupFolder->id;
                                                $messages[] = "<font color=green>- Thư mục $backupFolderName đã được tạo với ID: " . $backupFolderId . "</font>";
                                                if ($google_cloud_drive_sharing_permission === 'anyone_with_link') $service->permissions->create($backupFolderId, $permission, ['fields' => 'id']);
                                                $messages[] = "<font color=green>- Quyền truy cập công khai đã được cấp cho thư mục <b>$backupFolderName</b></font>";
                                            }
                                        } else {
                                            //Nếu không tồn tại, tạo thư mục chính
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
                                        //Kiểm tra số lượng tệp trong thư mục Backup_Interface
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
                                        $limitBackupFiles = (int) $Config['backup_upgrade']['google_cloud_drive']['limit_backup_files'];
                                        if ($fileCount >= $limitBackupFiles) {
                                            $messages[] = "<br/><font color=red>- Số lượng tệp tin sao lưu trên Google Drive vượt quá: <b>$limitBackupFiles</b> file</font>";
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
                                $messages[] =  "<font color=red>- Sao lưu dữ liệu lên Google Cloud Drive chưa được kích hoạt, Không có dữ liệu nào được tải lên</font>";
                            }
                        } else {
                            $messages[] =  "<font color=red>-Lỗi xảy ra trong quá trình tạo bản sao lưu dữ liệu</font>";
                        }
                    } else {
                        $messages[] = "<font color=red>- Sao lưu dữ liệu trước khi cập nhật bị tắt, sẽ không có bản sao lưu nào được tạo ra</font>";
                    }
                    $programStepOk = true;
                    if ($updateBothWithProgram) {
                        $keepProgramList = $Config['backup_upgrade']['vbot_program']['upgrade']['keep_file_directory'] ?? [];
                        $programStepOk = vbotCombinedApplyProgramFirst(
                            $download_Git_Repo_As_Named_Zip,
                            $VBot_Offline,
                            $Download_Path,
                            $keepProgramList,
                            $messages
                        );
                    }
                    if (!$programStepOk) {
                        deleteDirectory($Extract_Path);
                        deleteDirectory($Download_Path);
                        $messages[] = "<font color=red><b>- Đã dừng cập nhật Giao Diện WebUI vì bước cập nhật Chương Trình trước đó không thành công.</b></font>";
                    } else {
                    $messages[] = "<font color=green><b>- " . ($updateBothWithProgram ? "[Bước 2/2] " : "") . "Đang tiến hành cập nhật dữ liệu Giao Diện WebUI mới...</b></font>";
                    #Tiến hành Sao chép ghi đè dữ liệu mới và bỏ qua file được chọn
                    $interfaceRollbackPath = $Download_Path . '/rollback_interface';
                    if (vbotUpgradeTransactionalCopy(
                        $download_Git_Repo_As_Named_Zip . '/html/',
                        $directory_path . '/',
                        $Keep_The_File_Folder_POST,
                        $interfaceRollbackPath,
                        $messages,
                        'INTERFACE'
                    )) {
                        $messages[] = "<font color=green><b>- Đã hoàn tất cập nhật dữ liệu mới</b></font><br/>";
                        if (!vbotUpgradeValidatePackage(
                            $directory_path,
                            ['Version.json', 'Configuration.php', '_Dashboard.php', '_Program.php'],
                            $messages,
                            'INTERFACE'
                        ) || !vbotUpgradeValidateJson($directory_path . '/Version.json', $messages, 'INTERFACE', 'Version.json sau cập nhật')) {
                            vbotUpgradeReportError($messages, 'INTERFACE', 'hậu kiểm', 'Giao diện sau cập nhật không đạt kiểm tra bắt buộc');
                            vbotUpgradeRollbackTransaction($interfaceRollbackPath, $directory_path, $messages, 'INTERFACE');
                            if ($updateBothWithProgram) vbotRollbackCombinedProgram($Download_Path, $VBot_Offline, $messages);
                        } else {
                        deleteDirectory($Extract_Path);
                        deleteDirectory($Download_Path);
                        if ($connection) {
                            @ssh2_exec($connection, "sudo chmod -R 0777 -- " . escapeshellarg($VBot_Offline));
                            @ssh2_exec($connection, "sudo chmod -R 0777 -- " . escapeshellarg($directory_path));
                        } else {
                            error_log('[PHP Dashboard ERROR] Không thể đồng bộ quyền 0777 sau cập nhật do SSH không khả dụng');
                        }
                        $Sound_updated_the_interface_successfully_OK = isset($_POST['sound_updated_the_interface_successfully']) ? true : false;
                        if ($Sound_updated_the_interface_successfully_OK === true) {
                            $sound_updated_the_interface_successfully = $VBot_Offline . $Config['smart_config']['smart_wakeup']['sound']['default']['interface_updated_successfully'];
                            echo "<script>playAudio_upgrade('$sound_updated_the_interface_successfully');</script>";
                            $messages[] = "<br/><font color=green><b>- Cập nhật hoàn tất, hãy tải lại trang để áp dụng dữ liệu mới</b></font>";
                        }
                        if ($updateBothWithProgram) {
                            $combinedResult = [
                                'target' => 'program',
                                'status' => 'success',
                                'message' => 'Cập nhật đồng thời Chương Trình VBot và Giao Diện WebUI thành công',
                                'started_at' => time(),
                                'finished_at' => time(),
                                'restart_required' => true,
                                'service' => 'VBot_Offline.service',
                            ];
                            vbotDashboardWriteJson(rtrim($VBot_Offline, '/\\') . '/.vbot_update_result.json', $combinedResult, 'kết quả cập nhật đồng thời');
                            $messages[] = "<font color=green><b>- Đã cập nhật xong cả Chương Trình & Giao Diện WebUI; loa sẽ phát âm báo và tự khởi động lại VBot.</b></font>";
                        }
                        vbotClearBothUpdatesSessionCache();
                        $bothUpdatesAvailable = false;
                        }
                    } else {
                        vbotUpgradeReportError($messages, 'INTERFACE', 'cập nhật', 'Sao chép hoặc xác minh giao diện thất bại');
                        if ($updateBothWithProgram) vbotRollbackCombinedProgram($Download_Path, $VBot_Offline, $messages);
                    }
                    }
                    }
                } else {
                    vbotUpgradeReportError($messages, 'INTERFACE', 'tải/giải nén', 'Không thể tải hoặc giải nén gói cập nhật giao diện');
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
            if (!preg_match('/^VBot_Interface_.*\.tar\.gz$/i', $fileName)) {
                $messages[] = "<font color='red'>- Tệp Google Drive không đúng định dạng backup giao diện.</font>";
                error_log('[PHP Dashboard ERROR] Từ chối tên tệp Google Drive: ' . $file->getName());
                return false;
            }
            $destinationPath = rtrim($destinationDirectory, '/') . '/' . $fileName;
            $content = $service->files->get($fileId, ['alt' => 'media']);
            $outFile = fopen($destinationPath, 'wb');
            if ($outFile === false || !flock($outFile, LOCK_EX)) {
                if (is_resource($outFile)) fclose($outFile);
                $messages[] = "<font color='red'>- Không thể mở hoặc khóa tệp đích.</font>";
                return false;
            }
            while (!$content->getBody()->eof()) {
                if (fwrite($outFile, $content->getBody()->read(8192)) === false) {
                    flock($outFile, LOCK_UN);
                    fclose($outFile);
                    @unlink($destinationPath);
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
        $messages[] = "Khôi Phục Giao Diện";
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
                                    if (copyFiles($Extract_Path_OK, $directory_path . '/')) {
                                        $messages[] = "<font color=green><b>- Sao chép toàn bộ tệp và thư mục thành công!</b></font><br/>";
                                        deleteDirectory($Extract_Path);
                                        deleteDirectory($Download_Path);
                                        $messages[] = "<br/><font color=green><b>- Đã hoàn tất khôi phục dữ liệu từ bản sao lưu: " . basename($downloadedFileName) . "</b></font>";
                                        $messages[] = "<br/><font color=green><b>- Bạn cần tải lại trang để áp dụng thay đổi Giao Diện từ bản sao lưu</b></font>";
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
            //Chỉ cho phép khôi phục tệp local trong đúng thư mục backup giao diện.
            elseif (
                preg_match('/^VBot_Interface_.*\.tar\.gz$/i', basename($data_restore_file)) &&
                strpos(
                    vbotDashboardNormalizePath($data_restore_file),
                    vbotDashboardNormalizePath($Backup_Dir_Save_Web) . '/'
                ) === 0
            ) {
                $data_restore_file = vbotDashboardNormalizePath($data_restore_file);
                $messages[] = "<font color=green>- Tiến hành khôi phục dữ liệu từ tệp sao lưu trên hệ thống</font>";
                if (extractTarGz($data_restore_file, $Extract_Path)) {
                    $Extract_Path_OK = $directory_path . '/' . $Extract_Path . '/';
                    $messages[] = "<font color=green>- Giải nén thành công vào đường dẫn: <b>$Extract_Path/</b> </font><br/>";
                    if (copyFiles($Extract_Path_OK, $directory_path . '/')) {
                        $messages[] = "<font color=green><b>- Sao chép toàn bộ tệp và thư mục thành công!</b></font><br/>";
                        deleteDirectory($Extract_Path);
                        deleteDirectory($Download_Path);
                        $messages[] = "<br/><font color=green><b>- Đã hoàn tất khôi phục dữ liệu từ bản sao lưu: " . basename($data_restore_file) . "</b></font>";
                        $messages[] = "<br/><font color=green><b>- Bạn cần tải lại trang để áp dụng thay đổi Giao Diện từ bản sao lưu</b></font>";
                    } else {
                        $messages[] = "<font color=red>- Sao chép tệp thất bại</font>";
                    }
                } else {
                    $messages[] = "<font color=red>- Lỗi khi giải nén tệp</font>";
                }
            } else {
                $messages[] = "<font color=red>- Tệp khôi phục không thuộc thư mục backup giao diện hoặc không đúng định dạng</font>";
                error_log('[PHP Dashboard ERROR] Từ chối đường dẫn khôi phục: ' . $data_restore_file);
            }
        } else {
            $messages[] = "<font color=red>- Dữ liệu Restore_Backup là rỗng.</font>";
        }
    }

#Kiểm tra bản cập nhật mới
if (isset($_POST['Check_For_Upgrade'])) {
    $parsedUrl = parse_url($Github_Repo_Vbot);
    $pathParts = explode('/', trim($parsedUrl['path'], '/'));
    if (count($pathParts) >= 2) {
        $git_username   = $pathParts[0];
        $git_repository = $pathParts[1];
        $localFile = $directory_path . '/Version.json';
        $updateBranch = vbotDefaultUpdateBranch($Config ?? null);
        $apiUrl = "https://api.github.com/repos/$git_username/$git_repository/contents/html/Version.json?ref=" . rawurlencode($updateBranch);
        if (file_exists($localFile)) {
            $localContent = file_get_contents($localFile);
            $localData    = json_decode($localContent, true);
            if (!is_array($localData)) {
                $localData = [];
                $messages[] = "<font color=red>Version.json local không hợp lệ</font>";
                error_log('[PHP Dashboard ERROR] Version.json local không hợp lệ: ' . $localFile);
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
                        $localFeature = $localData['changes'][0]['description'] ?? '';
                        $remoteFeature = $remoteData['changes'][0]['description'] ?? '';
                        $remoteFixDescription = htmlspecialchars($remoteData['changes'][1]['description'] ?? 'Không có thông tin');
                        $remoteImprovementDescription = htmlspecialchars($remoteData['changes'][2]['description'] ?? 'Không có thông tin');
						if ($localFeature !== $remoteFeature) {
							$check_lib_noti = '<font color=blue><b>' . htmlspecialchars($remoteFeature) . '</b></font>';
						} else {
							$check_lib_noti = null;
						}
                        if (vbotReleaseHasUpdate($localData, $remoteData)) {
                            $messages[] = "<font color=green><b>- Có bản cập nhật giao diện VBot mới:</b></font>";
                            $messages[] = "
							  <font color=green><ul>
								<li>Phiên Bản Mới:
								  <ul>
									<li>Ngày Phát Hành: <font color=red><b>{$remoteData['releaseDate']}</b></font></li>
									<li>Phiên Bản: <font color=red><b>{$remoteData['version']}</b></font></li>
									<li>Mô Tả: <font color=red><b>{$remoteData['description']}</b></font></li>
								  <li>Nội Dung Thay Đổi:
								  <ul>
								   <li>Tính Năng: {$check_lib_noti} <marquee>{$check_lib_noti}</marquee></li>
											   <li>Sửa Lỗi: <font color=red><b>{$remoteFixDescription}</b></font></li>
											   <li>Cải tiến: <font color=red><b>{$remoteImprovementDescription}</b></font></li>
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
                            $bothCheck = vbotDetectBothUpdates($Github_Repo_Vbot, $VBot_Offline, $directory_path, $updateBranch, null, true);
                            $bothUpdatesAvailable = !empty($bothCheck['both_available']);
                            if ($bothUpdatesAvailable) {
                                $progRemoteVer = htmlspecialchars((string)($bothCheck['program_remote']['version'] ?? ''), ENT_QUOTES, 'UTF-8');
                                $progRemoteDate = htmlspecialchars((string)($bothCheck['program_remote']['releaseDate'] ?? ''), ENT_QUOTES, 'UTF-8');
                                $messages[] = "<font color=blue><b>- Phát hiện có cả bản cập nhật Chương Trình VBot mới ({$progRemoteVer} - {$progRemoteDate})! Tùy chọn <u>Đồng thời cập nhật cả WebUI / Giao Diện</u> đã được bật sẵn (chỉ tải 1 lần, luôn cập nhật Chương Trình trước rồi mới tới WebUI).</b></font>";
                            }
                        } else {
                            vbotDetectBothUpdates($Github_Repo_Vbot, $VBot_Offline, $directory_path, $updateBranch, null, false);
                            $bothUpdatesAvailable = false;
                            $messages[] = "<font color=red><b>- Không có bản cập nhật giao diện mới nào</b></font>";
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
                        $messages[] = "<font color=red>Không tìm thấy releaseDate</font>";
                    }
                } else {
                    $messages[] = "<font color=red>API không trả về nội dung file</font>";
                }
            } else {
                $messages[] = "<font color=red>GitHub API lỗi HTTP: $httpCode</font>";
            }
        } else {
            $messages[] = "<font color=red>Không tìm thấy file local</font>";
        }
    } else {
        $messages[] = "<font color=red>URL repo không hợp lệ</font>";
    }
}

    ?>
    <main id="main" class="main">
        <div class="pagetitle">
            <h1>Quản Lý Giao Diện (Phiên bản: <?php echo '<b class="text-danger">' . $Version_VBot_Interface['version'] . '</b> Ngày phát hành: <b class="text-danger">' . $Version_VBot_Interface['releaseDate'] . '</b>)'; ?></h1>
            <nav>
                <ol class="breadcrumb">
                    <li class="breadcrumb-item" onclick="loading('show')"><a href="index.php">Trang chủ</a></li>
                    <li class="breadcrumb-item active">Giao diện</li>
                </ol>
            </nav>
        </div>
        <section class="section">
            <div class="row">
                <form method="POST" action="" enctype="multipart/form-data">
                    <?php
                    // Kiểm tra và hiển thị thông báo
                    if (!empty($messages)) {
                        echo '<div class="card"><div class="card-body">
              <h5 class="card-title">Thông Báo Tiến Trình:</h5>
              <div class="limited-height">';
                        //$allMessages = implode("<br>", array_map('htmlspecialchars', $messages));
                        $allMessages = implode("<br>", $messages);
                        echo "<p>$allMessages</p>";
                        echo "</div></div></div>";
                    }
                    ?>
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title">Cấu Hình Cập Nhật Giao Diện:</h5>
                            <div class="row mb-3">
                                <label class="col-sm-3 col-form-label">Tạo Bản Sao Lưu Trước Khi Cập Nhật:</label>
                                <div class="col-sm-9">
                                    <div class="form-switch">
                                        <input class="form-check-input border-success" type="checkbox" name="make_a_backup_before_updating" id="make_a_backup_before_updating" <?php if ($Config['backup_upgrade']['web_interface']['upgrade']['backup_before_updating']) echo 'checked'; ?>>
                                    </div>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <label for="google_gemini_time_out" class="col-sm-3 col-form-label">Thông Báo Âm Thanh <i class="bi bi-question-circle-fill" onclick="show_message('Thông báo bằng âm thanh khi chương trình được cập nhật thành công')"></i>:</label>
                                <div class="col-sm-9">
                                    <div class="form-switch">
                                        <input class="form-check-input border-success" type="checkbox" name="sound_updated_the_interface_successfully" id="sound_updated_the_interface_successfully" <?php if ($Config['backup_upgrade']['advanced_settings']['sound_notification']) echo 'checked'; ?>>
                                    </div>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <label for="google_gemini_time_out" class="col-sm-3 col-form-label">Tải Bản Sao Lưu Lên Cloud:</label>
                                <div class="col-sm-9">
                                    <div class="input-group mb-3">
                                        <input <?php echo $google_cloud_drive_active ? '' : 'disabled'; ?> class="form-check-input border-success" type="checkbox" name="web_interface_cloud_backup_khi_cap_nhat" id="web_interface_cloud_backup_khi_cap_nhat" value="<?php echo $Config['backup_upgrade']['web_interface']['backup']['backup_to_cloud']['google_drive'] ? 'gdrive' : ''; ?>" <?php if ($Config['backup_upgrade']['web_interface']['backup']['backup_to_cloud']['google_drive']) echo 'checked'; ?>>&nbsp;<label for="web_interface_cloud_backup_khi_cap_nhat">Google Drive</label>&emsp;&emsp;
                                    </div>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <label for="loai_tru_file_thu_muc" class="col-sm-3 col-form-label">Giữ lại tệp, thư mục <i class="bi bi-question-circle-fill" onclick="show_message('Giữ lại tệp, thư mục không cho cập nhật, ghi đè. <b>Áp dụng cho những tệp, thư mục lưu trữ cấu hình, thông tin Cá Nhân (Có tính chất Riêng Tư)</b><br/><br/>- Thiết lập thêm bớt file và thư mục trong tab: <b>Cấu Hình Config</b>')"></i> :</label>

<div class="col-sm-9">
    <div class="input-group mb-2">
        <!-- Checkbox chọn tất cả -->
        <input type="checkbox" class="form-check-input border-primary" id="check_all_keep_folder" checked>&nbsp;
        <label for="check_all_keep_folder" class="text-danger"><b>Chọn / Bỏ chọn tất cả</b></label>
    </div>
    <div class="input-group mb-3">
        <?php
        foreach ($Config['backup_upgrade']['web_interface']['upgrade']['keep_file_directory'] as $keep_the_file_folder_tuyen) {
            echo '<input type="checkbox"
                    class="form-check-input border-success keep-folder"
                    name="keep_the_file_folder[]"
                    id="' . htmlspecialchars($keep_the_file_folder_tuyen) . '"
                    value="' . htmlspecialchars($keep_the_file_folder_tuyen) . '"
                    checked>
                  &nbsp;
                  <label for="' . htmlspecialchars($keep_the_file_folder_tuyen) . '">'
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
                                    <i class="bi bi-question-circle-fill" onclick="event.preventDefault(); show_message('Bạn có thể cập nhật ngay mà không cần kiểm tra phiên bản trước. Khi bật, VBot tải một gói ZIP và cập nhật chương trình trước, WebUI sau. Tắt để chỉ cập nhật giao diện.')"></i>:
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
                                <button type="submit" name="Backup_Upgrade_Interface" value="yes_interface_upgrade" class="btn btn-success rounded-pill" onclick="return confirmRestore(document.getElementById('update_both_program_and_webui').checked ? 'Bạn muốn cập nhật chương trình VBot trước rồi cập nhật WebUI từ cùng một gói ZIP?' : 'Bạn muốn chỉ cập nhật giao diện?')">Cập Nhật Giao Diện</button>
                                <a href="FAQ.php#accordion_manual_update_ssh" class="btn btn-outline-warning rounded-pill" title="Hướng dẫn cập nhật thủ công qua SSH khi WebUI bị lỗi"><i class="bi bi-terminal"></i> Hướng Dẫn Cập Nhật Thủ Công</a>
                            </center>
                        </div>
                    </div>
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title">Cấu Hình Sao Lưu Giao Diện:</h5>
                            <div class="row mb-3">
                                <label for="google_gemini_time_out" class="col-sm-3 col-form-label">Đường dẫn tệp sao lưu:</label>
                                <div class="col-sm-9">
                                    <div class="input-group mb-3">
                                        <input disabled class="form-control border-danger" type="text" name="vbot_program_backup_path" id="vbot_program_backup_path" placeholder="<?php echo $Config['backup_upgrade']['web_interface']['backup']['backup_path']; ?>" value="<?php echo $Config['backup_upgrade']['web_interface']['backup']['backup_path']; ?>">
                                    </div>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <label for="google_gemini_time_out" class="col-sm-3 col-form-label">Giới hạn tối đa tệp tin sao lưu <i class="bi bi-question-circle-fill" onclick="show_message('Cần chỉnh sửa trong <b>Config.json</b> hoặc tab <b>Cấu Hình Config</b>')"></i> :</label>
                                <div class="col-sm-9">
                                    <div class="input-group mb-3">
                                        <input disabled class="form-control border-danger" type="number" min="2" step="1" max="10" name="vbot_program_limit_backup_files" id="vbot_program_limit_backup_files" placeholder="<?php echo $Config['backup_upgrade']['web_interface']['backup']['limit_backup_files']; ?>" value="<?php echo $Config['backup_upgrade']['web_interface']['backup']['limit_backup_files']; ?>">
                                    </div>
                                </div>
                            </div>

<div class="row mb-3">
    <label for="google_gemini_time_out" class="col-sm-3 col-form-label">
        Loại Trừ File/Thư Mục Không Sao Lưu <i class="bi bi-question-circle-fill" onclick="show_message('thêm hoặc loại bỏ file, thư mục sẽ được cấu hình trong <b>Config.json</b> hoặc chỉnh sửa trong tab <b>Cấu Hình Config</b>')"></i> :
    </label>
    <div class="col-sm-9">
        <div class="input-group mb-2">
            <input type="checkbox" class="form-check-input border-primary" id="check_all_exclude_web_backup" checked>
            &nbsp;
            <label for="check_all_exclude_web_backup" class="text-danger"><b>Chọn / Bỏ chọn tất cả</b></label>
        </div>
        <div class="input-group mb-3">
            <?php
            foreach ($Config['backup_upgrade']['web_interface']['backup']['exclude_files_folder'] as $exclude_files_folderr) {
                echo '<input type="checkbox"
                        class="form-check-input border-success exclude-web-backup-item"
                        name="exclude_files_folder[]"
                        id="web_exclude_' . htmlspecialchars($exclude_files_folderr) . '"
                        value="' . htmlspecialchars($exclude_files_folderr) . '"
                        checked>
                      &nbsp;
                      <label for="web_exclude_' . htmlspecialchars($exclude_files_folderr) . '">'
                        . htmlspecialchars($exclude_files_folderr) .
                      '</label>&emsp;&emsp;';
            }
            ?>
        </div>
    </div>
</div>

<div class="row mb-3">
    <label for="google_gemini_time_out" class="col-sm-3 col-form-label">Loại Trừ Định Dạng File Không Sao Lưu
        <i class="bi bi-question-circle-fill" onclick="show_message('thêm hoặc loại bỏ định dạng file sẽ được cấu hình trong <b>Config.json</b> hoặc chỉnh sửa trong tab <b>Cấu Hình Config</b>')"></i> :
    </label>
    <div class="col-sm-9">
        <div class="input-group mb-2">
            <input type="checkbox" class="form-check-input border-primary" id="check_all_web_exclude_format" checked>
            &nbsp;
            <label for="check_all_web_exclude_format" class="text-danger"><b>Chọn / Bỏ chọn tất cả</b></label>
        </div>
        <div class="input-group mb-3">
            <?php
            foreach ($Config['backup_upgrade']['web_interface']['backup']['exclude_file_format'] as $exclude_file_formatt) {
                echo '<input type="checkbox"
                        class="form-check-input border-success web-exclude-format-item"
                        name="exclude_file_format[]"
                        id="web_format_' . htmlspecialchars($exclude_file_formatt) . '"
                        value="' . htmlspecialchars($exclude_file_formatt) . '"
                        checked>
                      &nbsp;
                      <label for="web_format_' . htmlspecialchars($exclude_file_formatt) . '">'
                        . htmlspecialchars($exclude_file_formatt) .
                      '</label>&emsp;&emsp;';
            }
            ?>
        </div>
    </div>
</div>
                            <h5 class="card-title">Tải file sao lưu lên Drive:</h5>
                            <div class="row mb-3">
                                <label for="google_gemini_time_out" class="col-sm-3 col-form-label">Nguồn:</label>
                                <div class="col-sm-9">
                                    <div class="input-group mb-3">
                                        <input <?php echo $google_cloud_drive_active ? '' : 'disabled'; ?> class="form-check-input border-success" type="checkbox" name="web_interface_cloud_backup" id="web_interface_gdrive_backup" placeholder="<?php echo $Config['backup_upgrade']['web_interface']['backup']['backup_to_cloud']['google_drive']; ?>" value="<?php echo $Config['backup_upgrade']['web_interface']['backup']['backup_to_cloud']['google_drive'] ? 'gdrive' : ''; ?>" <?php if ($Config['backup_upgrade']['web_interface']['backup']['backup_to_cloud']['google_drive']) echo 'checked'; ?>>&nbsp;<label for="web_interface_gdrive_backup">Google Drive</label>&emsp;&emsp;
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
                            <div class="row mb-3">
                                <label class="col-sm-3 col-form-label"><b>Tải Lên Tệp Khôi Phục:</b></label>
                                <div class="col-sm-9">
                                    <div class="input-group">
                                        <input class="form-control border-success" type="file" name="fileToUpload" accept=".tar.gz">
                                        <button class="btn btn-warning border-success" type="submit" name="Backup_Upgrade_Interface" value="upload_and_restore" onclick="return confirmRestore('Bạn có chắc chắn muốn tải lên tệp để khôi phục dữ liệu giao diện VBot không?')">Khôi Phục Dữ Liệu</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <center>
                            <button type="submit" name="Backup_Upgrade_Interface" value="no_interface_upgrade" class="btn btn-primary rounded-pill" onclick="return confirmRestore('Bạn có chắc chắn muốn tạo bản sao lưu giao diện với Cấu Hình Sao Lưu bên trên?')">Tạo Bản Sao Lưu Giao Diện</button>
                            <button type="button" name="show_all_file_in_directoryyyy" class="btn btn-success rounded-pill" onclick="show_all_file_in_directory('<?php echo $HTML_VBot_Offline . '/' . $Backup_Dir_Save_Web; ?>', 'Tệp Sao Lưu Giao Diện Trên Hệ Thống', 'show_all_file_folder_Backup_web_interface')">Tệp Sao Lưu Hệ Thống</button>
                            <button type="button" name="show_all_file_in_directory_gcloud" class="btn btn-info rounded-pill" onclick='gcloud_scan(<?php echo json_encode($backupFolderName, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>, "Tệp Sao Lưu Giao Diện Trên Google Cloud Drive", "show_all_file_folder_Backup_web_interface", <?php echo json_encode($Config["backup_upgrade"]["google_cloud_drive"]["backup_folder_name"], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>)'>Tệp Sao Lưu Google Cloud Drive</button>
                            <div class="limited-height" id="show_all_file_folder_Backup_web_interface"></div>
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
                                            <pre><code id="modal-body-content"></code></pre>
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
		const checkAll = document.getElementById("check_all_keep_folder");
		const checkboxes = document.querySelectorAll(".keep-folder");
		checkAll.addEventListener("change", function () {
			checkboxes.forEach(function (checkbox) {
				checkbox.checked = checkAll.checked;
			});
		});
		checkboxes.forEach(function (checkbox) {
			checkbox.addEventListener("change", function () {
				if (!this.checked) {
					checkAll.checked = false;
				} else {
					const allChecked = Array.from(checkboxes).every(cb => cb.checked);
					checkAll.checked = allChecked;
				}
			});
		});

	});
	</script>
	<script>
	//Loại Trừ File/Thư Mục Không Sao Lưu
	document.addEventListener("DOMContentLoaded", function () {
		const checkAllWebExclude = document.getElementById("check_all_exclude_web_backup");
		const webExcludeItems = document.querySelectorAll(".exclude-web-backup-item");
		if (!checkAllWebExclude) return;
		checkAllWebExclude.addEventListener("change", function () {
			webExcludeItems.forEach(function (item) {
				item.checked = checkAllWebExclude.checked;
			});
		});
		webExcludeItems.forEach(function (item) {
			item.addEventListener("change", function () {
				if (!this.checked) {
					checkAllWebExclude.checked = false;
					return;
				}
				const allChecked = Array.from(webExcludeItems).every(cb => cb.checked);
				checkAllWebExclude.checked = allChecked;
			});
		});
	});
	</script>
	<script>
	//Loại Trừ Định Dạng File Không Sao Lưu
	document.addEventListener("DOMContentLoaded", function () {
		const checkAllWebFormat = document.getElementById("check_all_web_exclude_format");
		const webFormatItems = document.querySelectorAll(".web-exclude-format-item");
		if (!checkAllWebFormat) return;
		checkAllWebFormat.addEventListener("change", function () {
			webFormatItems.forEach(function (item) {
				item.checked = checkAllWebFormat.checked;
			});
		});
		webFormatItems.forEach(function (item) {
			item.addEventListener("change", function () {
				if (!this.checked) {
					checkAllWebFormat.checked = false;
					return;
				}
				const allChecked = Array.from(webFormatItems).every(cb => cb.checked);
				checkAllWebFormat.checked = allChecked;
			});
		});

	});
	</script>
</body>

</html>
