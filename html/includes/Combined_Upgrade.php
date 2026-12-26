<?php
/**
 * VBot Combined Program + WebUI Upgrade Helper (Single Download).
 *
 * Khi cả Chương Trình và Giao Diện WebUI đều có bản cập nhật mới,
 * cho phép tải gói GitHub 1 lần duy nhất và luôn cập nhật:
 *   1) Chương Trình VBot trước (kèm ELF/SOABI Guard + merge Config.json)
 *   2) Giao Diện WebUI sau (kèm PHP lint + giữ keep_file_directory của WebUI)
 */

function vbotReleaseHasUpdate($local, $remote)
{
    $old = trim((string)($local['version'] ?? ''));
    $new = trim((string)($remote['version'] ?? ''));
    if (preg_match('/^\d+(\.\d+)+$/D', $old) && preg_match('/^\d+(\.\d+)+$/D', $new)) {
        $comparison = version_compare($new, $old);
        if ($comparison !== 0) return $comparison > 0;
    }
    $before = DateTimeImmutable::createFromFormat('!d/m/Y', (string)($local['releaseDate'] ?? ''));
    $after = DateTimeImmutable::createFromFormat('!d/m/Y', (string)($remote['releaseDate'] ?? ''));
    return $before && $after && $after > $before;
}

function vbotRollbackCombinedProgram($download, $root, &$messages)
{
    $dir = rtrim($download, '/\\');
    vbotUpgradeRollbackTransaction($dir.'/rollback_program_combined', $root, $messages, 'PROGRAM');
    if (!@copy($dir.'/Config_combined_old.json', rtrim($root, '/\\').'/Config.json')) {
        vbotUpgradeReportError($messages, 'PROGRAM', 'rollback', 'Không thể khôi phục Config.json cũ');
    }
}

if (!function_exists('vbotFetchGithubVersionJson')) {
    function vbotFetchGithubVersionJson($git_username, $git_repository, $relativePath, $updateBranch)
    {
        $apiUrl = "https://api.github.com/repos/$git_username/$git_repository/contents/"
            . ltrim((string)$relativePath, '/')
            . "?ref=" . rawurlencode((string)$updateBranch);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $apiUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_USERAGENT, 'VBot-Updater');
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/vnd.github.v3+json']);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_TIMEOUT, 20);
        $response = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200 || $response === false) {
            return ['ok' => false, 'http_code' => $httpCode, 'data' => null, 'error' => "GitHub API lỗi HTTP: $httpCode"];
        }
        $apiData = json_decode($response, true);
        if (!is_array($apiData) || !isset($apiData['content'])) {
            return ['ok' => false, 'http_code' => $httpCode, 'data' => null, 'error' => 'GitHub API không trả về nội dung file'];
        }
        $remoteContent = base64_decode((string)$apiData['content'], true);
        $remoteData = is_string($remoteContent) ? json_decode($remoteContent, true) : null;
        if (!is_array($remoteData) || !isset($remoteData['releaseDate'])) {
            return ['ok' => false, 'http_code' => $httpCode, 'data' => null, 'error' => "Không tìm thấy trường 'releaseDate'"];
        }
        return ['ok' => true, 'http_code' => $httpCode, 'data' => $remoteData, 'error' => ''];
    }
}

if (!function_exists('vbotDetectBothUpdates')) {
    function vbotDetectBothUpdates($Github_Repo_Vbot, $VBot_Offline, $directory_path, $updateBranch, $knownProgramHasUpdate = null, $knownInterfaceHasUpdate = null)
    {
        $result = [
            'program_has_update' => (bool)$knownProgramHasUpdate,
            'interface_has_update' => (bool)$knownInterfaceHasUpdate,
            'both_available' => false,
            'program_remote' => null,
            'interface_remote' => null,
        ];

        $parsedUrl = parse_url((string)$Github_Repo_Vbot);
        $pathParts = explode('/', trim((string)($parsedUrl['path'] ?? ''), '/'));
        if (count($pathParts) < 2) {
            return $result;
        }
        $git_username = $pathParts[0];
        $git_repository = $pathParts[1];

        if ($knownProgramHasUpdate === null) {
            $localProgFile = rtrim((string)$VBot_Offline, '/\\') . '/Version.json';
            $localProg = is_file($localProgFile) ? json_decode((string)@file_get_contents($localProgFile), true) : null;
            if (is_array($localProg) && isset($localProg['releaseDate'])) {
                $remoteProg = vbotFetchGithubVersionJson($git_username, $git_repository, 'Version.json', $updateBranch);
                if ($remoteProg['ok'] && is_array($remoteProg['data'])) {
                    $result['program_remote'] = $remoteProg['data'];
                    $result['program_has_update'] = vbotReleaseHasUpdate($localProg, $remoteProg['data']);
                }
            }
        }

        if ($knownInterfaceHasUpdate === null) {
            $localWebFile = rtrim((string)$directory_path, '/\\') . '/Version.json';
            $localWeb = is_file($localWebFile) ? json_decode((string)@file_get_contents($localWebFile), true) : null;
            if (is_array($localWeb) && isset($localWeb['releaseDate'])) {
                $remoteWeb = vbotFetchGithubVersionJson($git_username, $git_repository, 'html/Version.json', $updateBranch);
                if ($remoteWeb['ok'] && is_array($remoteWeb['data'])) {
                    $result['interface_remote'] = $remoteWeb['data'];
                    $result['interface_has_update'] = vbotReleaseHasUpdate($localWeb, $remoteWeb['data']);
                }
            }
        }

        $result['both_available'] = ($result['program_has_update'] && $result['interface_has_update']);

        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['vbot_both_updates_cache'] = [
                'both_available' => $result['both_available'],
                'program_has_update' => $result['program_has_update'],
                'interface_has_update' => $result['interface_has_update'],
                'checked_at' => time(),
            ];
        }
        return $result;
    }
}

if (!function_exists('vbotIsBothUpdatesSessionAvailable')) {
    function vbotIsBothUpdatesSessionAvailable($ttlSeconds = 900)
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return false;
        }
        $cache = $_SESSION['vbot_both_updates_cache'] ?? null;
        if (!is_array($cache)) {
            return false;
        }
        $checkedAt = (int)($cache['checked_at'] ?? 0);
        if ($checkedAt <= 0 || (time() - $checkedAt) > $ttlSeconds) {
            return false;
        }
        return !empty($cache['both_available']);
    }
}

if (!function_exists('vbotClearBothUpdatesSessionCache')) {
    function vbotClearBothUpdatesSessionCache()
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            unset($_SESSION['vbot_both_updates_cache']);
        }
    }
}

if (!function_exists('vbotCombinedValidateWebuiPackage')) {
    function vbotCombinedValidateWebuiPackage($extractedRoot, &$messages)
    {
        $ok = vbotUpgradeValidatePackage(
            $extractedRoot,
            ['html/Version.json', 'html/Configuration.php', 'html/_Dashboard.php', 'html/_Program.php'],
            $messages,
            'INTERFACE'
        );
        if ($ok) {
            $ok = vbotUpgradeValidateJson(
                rtrim($extractedRoot, '/\\') . '/html/Version.json',
                $messages,
                'INTERFACE',
                'html/Version.json'
            );
        }
        if ($ok) {
            $ok = vbotUpgradeLintPhpTree(
                rtrim($extractedRoot, '/\\') . '/html',
                $messages,
                'INTERFACE'
            );
        }
        return $ok;
    }
}

if (!function_exists('vbotCombinedApplyWebui')) {
    function vbotCombinedApplyWebui($extractedRoot, $directory_path, $Download_Path, $keepWebuiList, &$messages)
    {
        $messages[] = "<br/><font color=blue><b>- [Bước 2/2] Đang tiến hành cập nhật đồng thời Giao Diện WebUI từ cùng gói đã tải...</b></font>";
        $interfaceRollbackPath = rtrim($Download_Path, '/\\') . '/rollback_interface_combined';
        $keepList = is_array($keepWebuiList) ? $keepWebuiList : [];
        if (!vbotUpgradeTransactionalCopy(
            rtrim($extractedRoot, '/\\') . '/html/',
            rtrim($directory_path, '/\\') . '/',
            $keepList,
            $interfaceRollbackPath,
            $messages,
            'INTERFACE'
        )) {
            vbotUpgradeReportError($messages, 'INTERFACE', 'cập nhật đồng thời', 'Sao chép hoặc xác minh giao diện thất bại');
            return false;
        }
        if (!vbotUpgradeValidatePackage(
            $directory_path,
            ['Version.json', 'Configuration.php', '_Dashboard.php', '_Program.php'],
            $messages,
            'INTERFACE'
        ) || !vbotUpgradeValidateJson(rtrim($directory_path, '/\\') . '/Version.json', $messages, 'INTERFACE', 'Version.json sau cập nhật')) {
            vbotUpgradeReportError($messages, 'INTERFACE', 'hậu kiểm', 'Giao diện sau cập nhật không đạt kiểm tra bắt buộc');
            vbotUpgradeRollbackTransaction($interfaceRollbackPath, $directory_path, $messages, 'INTERFACE');
            return false;
        }
        $messages[] = "<font color=green><b>- [Bước 2/2] Đã hoàn tất cập nhật Giao Diện WebUI thành công!</b></font>";
        return true;
    }
}

if (!function_exists('vbotCombinedValidateProgramPackage')) {
    function vbotCombinedValidateProgramPackage($extractedRoot, $Download_Path, $connection, &$messages)
    {
        if (!vbotUpgradeValidatePackage(
            $extractedRoot,
            ['Config.json', 'Version.json', 'Start.py'],
            $messages,
            'PROGRAM'
        )) {
            return false;
        }
        if (!vbotUpgradeValidateAlternativeFiles(
            $extractedRoot,
            [
                'Lib' => ['Lib.py', 'Lib.cpython-*.so'],
                'VBot' => ['VBot.py', 'VBot.cpython-*.so'],
            ],
            $messages,
            'PROGRAM'
        )) {
            return false;
        }
        if (!vbotUpgradeValidateJson(rtrim($extractedRoot, '/\\') . '/Config.json', $messages, 'PROGRAM', 'Config.json') ||
            !vbotUpgradeValidateJson(rtrim($extractedRoot, '/\\') . '/Version.json', $messages, 'PROGRAM', 'Version.json')) {
            return false;
        }
        if (!vbotValidatePackageElfAbi($extractedRoot, $messages, 'PROGRAM')) {
            return false;
        }
        if ($connection) {
            $pythonCachePath = rtrim($Download_Path, '/\\') . '/python_lint_cache';
            $cmd = 'PYTHONPYCACHEPREFIX=' . escapeshellarg($pythonCachePath)
                . ' python3 -m compileall -q ' . escapeshellarg($extractedRoot) . ' 2>&1; echo "__VBOT_RC__:$?"';
            $stream = @ssh2_exec($connection, $cmd);
            if ($stream) {
                stream_set_blocking($stream, true);
                $raw = (string)stream_get_contents($stream);
                $rc = 1;
                if (preg_match('/__VBOT_RC__:(\d+)/', $raw, $m)) {
                    $rc = (int)$m[1];
                }
                if ($rc !== 0) {
                    vbotUpgradeReportError($messages, 'PROGRAM', 'kiểm tra cú pháp Python', trim(preg_replace('/__VBOT_RC__:\d+/', '', $raw)));
                    return false;
                }
                $messages[] = "<font color=green>- Cú pháp Python trong gói cập nhật hợp lệ.</font><br/>";
            }
        }
        return true;
    }
}

if (!function_exists('vbotCombinedMergeConfigValues')) {
    function vbotCombinedMergeConfigValues($targetTemplatePath, $oldConfigPath)
    {
        $newData = json_decode((string)@file_get_contents($targetTemplatePath), true);
        $oldData = json_decode((string)@file_get_contents($oldConfigPath), true);
        if (!is_array($newData) || !is_array($oldData)) {
            return false;
        }
        $isAssoc = function ($arr) {
            if (!is_array($arr) || empty($arr)) {
                return false;
            }
            return array_keys($arr) !== range(0, count($arr) - 1);
        };
        $mergeFn = function (&$newArr, $oldArr) use (&$mergeFn, $isAssoc) {
            foreach ($oldArr as $k => $v) {
                if (array_key_exists($k, $newArr)) {
                    if ($isAssoc($v) && $isAssoc($newArr[$k])) {
                        $mergeFn($newArr[$k], $v);
                    } else {
                        $newArr[$k] = $v;
                    }
                }
            }
        };
        $mergeFn($newData, $oldData);
        if (is_array($oldData['smart_config']['audio_devices'] ?? null) && is_array($newData['smart_config'] ?? null)) {
            $newData['smart_config']['audio_devices'] ??= [];
            foreach (['capture', 'playback', 'previous_mixer'] as $field) {
                $saved = $oldData['smart_config']['audio_devices'][$field] ?? null;
                if (is_string($saved) && is_array($newData['smart_config']['audio_devices'])) {
                    $newData['smart_config']['audio_devices'][$field] = $saved;
                }
            }
        }
        $encoded = json_encode($newData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($encoded === false) {
            return false;
        }
        return file_put_contents($targetTemplatePath, $encoded . "\n") !== false;
    }
}

if (!function_exists('vbotCombinedApplyProgramFirst')) {
    function vbotCombinedApplyProgramFirst($extractedRoot, $VBot_Offline, $Download_Path, $keepProgramList, &$messages)
    {
        $vbotRoot = rtrim((string)$VBot_Offline, '/\\') . '/';
        $messages[] = "<br/><font color=blue><b>- [Bước 1/2] Đang tiến hành cập nhật Chương Trình VBot trước...</b></font>";

        $upgradeMarkerPath = $vbotRoot . '.vbot_upgrading';
        $lockHandle = @fopen($upgradeMarkerPath, 'c+');
        if (!is_resource($lockHandle) || !@flock($lockHandle, LOCK_EX | LOCK_NB)) {
            if (is_resource($lockHandle)) {
                @fclose($lockHandle);
            }
            $messages[] = "<font color=red><b>- Không thể tạo cờ bảo vệ Config.json; đã hủy cập nhật chương trình.</b></font>";
            return false;
        }
        @fwrite($lockHandle, json_encode(['started_at' => time(), 'pid' => getmypid(), 'mode' => 'combined_from_dashboard']));
        @fflush($lockHandle);
        @chmod($upgradeMarkerPath, 0777);

        $configOldPath = rtrim($Download_Path, '/\\') . '/Config_combined_old.json';
        $configTemplatePath = rtrim($extractedRoot, '/\\') . '/Config.json';
        $configUpgradeTemp = $vbotRoot . 'Config.json.upgrade.tmp';
        $configBackupPath = $vbotRoot . 'Config.json.bak';

        $ok = false;
        try {
            if (!@copy($vbotRoot . 'Config.json', $configOldPath) || !@copy($configTemplatePath, $configUpgradeTemp)) {
                $messages[] = "<font color=red><b>- Không thể chuẩn bị tệp Config.json để merge.</b></font>";
                return false;
            }
            if (!vbotCombinedMergeConfigValues($configUpgradeTemp, $configOldPath)) {
                @unlink($configUpgradeTemp);
                $messages[] = "<font color=red><b>- Merge Config backup vào Config mới thất bại.</b></font>";
                return false;
            }

            $keepList = is_array($keepProgramList) ? $keepProgramList : [];
            $keepList[] = 'html';
            $keepList[] = 'Config.json';
            $keepList[] = 'Config.json.bak';
            $keepList = array_values(array_unique($keepList));

            $programRollbackPath = rtrim($Download_Path, '/\\') . '/rollback_program_combined';
            if (!vbotUpgradeTransactionalCopy(
                rtrim($extractedRoot, '/\\') . '/',
                $vbotRoot,
                $keepList,
                $programRollbackPath,
                $messages,
                'PROGRAM'
            )) {
                @unlink($configUpgradeTemp);
                $messages[] = "<font color=red><b>- Lỗi sao chép chương trình mới; Config.json cũ được giữ nguyên.</b></font>";
                return false;
            }

            $mergedContent = @file_get_contents($configUpgradeTemp);
            if (!is_string($mergedContent) || trim($mergedContent) === '' ||
                !@copy($configOldPath, $configBackupPath) ||
                @file_put_contents($vbotRoot . 'Config.json', $mergedContent) === false) {
                @unlink($configUpgradeTemp);
                vbotUpgradeRollbackTransaction($programRollbackPath, $vbotRoot, $messages, 'PROGRAM');
                $messages[] = "<font color=red><b>- Không thể cài đặt Config.json đã merge; đã rollback chương trình.</b></font>";
                return false;
            }
            @unlink($configUpgradeTemp);
            @chmod($vbotRoot . 'Config.json', 0777);
            @chmod($configBackupPath, 0777);
            $messages[] = "<font color=green><b>- [Bước 1/2] Đã cập nhật Chương Trình VBot và merge Config.json thành công!</b></font>";
            $ok = true;
            return true;
        } finally {
            @unlink($upgradeMarkerPath);
            if (is_resource($lockHandle)) {
                @flock($lockHandle, LOCK_UN);
                @fclose($lockHandle);
            }
        }
    }
}
