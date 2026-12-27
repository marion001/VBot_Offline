<?php
#Code By: Vũ Tuyển
#Designed by: BootstrapMade
#GitHub VBot: https://github.com/marion001/VBot_Offline.git
#Facebook Group: https://www.facebook.com/groups/1148385343358824
#Facebook: https://www.facebook.com/TWFyaW9uMDAx
#Email: VBot.Assistant@gmail.com

include 'Configuration.php';
?>
<?php
if ($Config['contact_info']['user_login']['active']) {
  session_start();
  // Kiểm tra xem người dùng đã đăng nhập chưa và thời gian đăng nhập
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
?>
<!DOCTYPE html>
<html lang="vi">
<?php
include 'html_head.php';
?>
<style>
  .header {
    text-align: center;
    margin-bottom: 20px;
  }

  .message {
    color: #f00;
    font-weight: bold;
  }
</style>

<body>
  <?php
  include 'html_header_bar.php';
  include 'html_sidebar.php';
  ?>
  <main id="main" class="main">
    <div class="pagetitle">
      <h1>Thư Viện Python pip</h1>
      <nav>
        <ol class="breadcrumb">
          <li class="breadcrumb-item" onclick="loading('show')"><a href="index.php">Trang Chủ</a></li>
          <li class="breadcrumb-item active">lib python pip</li>
        </ol>
      </nav>
    </div>
    <section class="section">
      <div class="row">
        <form method="post">
          <center><button type="submit" class="btn btn-primary rounded-pill" onclick="loading('show')" name="check_versions">Kiểm tra danh sách thư viện python pip Còn Thiếu</button></center>
        </form>
        <?php
        // Hàm đọc và phân tích file thành mảng File Local
        function parsePipFile($filename)
        {
          if (!file_exists($filename)) {
            throw new RuntimeException("Thiếu danh sách phiên bản pip: ".basename($filename));
          }
          $lines = file($filename, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
          $startIndex = 0;
          foreach ($lines as $index => $line) {
            if (strpos($line, 'Package') !== false && strpos($line, 'Version') !== false) {
              $startIndex = $index + 2;
              break;
            }
          }
          $packages = [];
          for ($i = $startIndex; $i < count($lines); $i++) {
            $parts = preg_split('/\s{2,}/', $lines[$i]);
            if (count($parts) === 2) {
              $packages[trim($parts[0])] = trim($parts[1]);
            }
          }
          return $packages;
        }
        // Hàm đọc và phân tích chuỗi dữ liệu thành mảng URL
        function parsePipString($data)
        {
          // Tách chuỗi thành các dòng
          $lines = explode("\n", $data);
          $startIndex = 0;
          foreach ($lines as $index => $line) {
            // Tìm dòng bắt đầu có tiêu đề
            if (strpos($line, 'Package') !== false && strpos($line, 'Version') !== false) {
              $startIndex = $index + 2; // Bỏ qua tiêu đề và dòng gạch ngang
              break;
            }
          }
          // Khởi tạo mảng lưu gói cài đặt
          $packages = [];
          for ($i = $startIndex; $i < count($lines); $i++) {
            $parts = preg_split('/\s{2,}/', $lines[$i]);
            if (count($parts) === 2) {
              // Lưu gói và phiên bản vào mảng
              $packages[trim($parts[0])] = trim($parts[1]);
            }
          }
          return $packages;
        }
        ?>
        <?php
        if (isset($_POST['check_versions'])) {
          try {
          //Chạy lệnh lấy dữu liệu pip của user
          $python = dirname(rtrim($VBot_Offline, '/')).'/VBot_venv/bin/python';
          $venvArg = escapeshellarg($python);
          $CMD = 'if [ -x '.$venvArg.' ]; then printf "VBOT_VENV\\n"; exec '.$venvArg
               .' -m pip list --format=json --disable-pip-version-check; fi; exec python3 -m pip list --format=json --disable-pip-version-check';
          if (!function_exists('ssh2_connect')) {
            throw new RuntimeException('PHP chưa có extension SSH2.');
          }
          $connection = @ssh2_connect($ssh_host, $ssh_port);
          if (!$connection || !@ssh2_auth_password($connection, $ssh_user, $ssh_password)) {
            throw new RuntimeException('Không thể đăng nhập SSH. Kiểm tra thông tin SSH trong cấu hình VBot.');
          }
          $stream = @ssh2_exec($connection, $CMD);
          if (!$stream) throw new RuntimeException('Không thể chạy lệnh kiểm tra pip qua SSH.');
          stream_set_blocking($stream, true);
          $stream_out = ssh2_fetch_stream($stream, SSH2_STREAM_STDIO);
          $output = stream_get_contents($stream_out);
          $venvMode = strpos($output, "VBOT_VENV\n") === 0;
          $packageRows = json_decode($venvMode ? substr($output, strlen("VBOT_VENV\n")) : $output, true);
          $userPackages = [];
          foreach (is_array($packageRows) ? $packageRows : [] as $row) {
            if (is_string($row['name'] ?? null) && is_string($row['version'] ?? null)) {
              $userPackages[$row['name']] = $row['version'];
            }
          }
          if (!$userPackages) {
            throw new RuntimeException('Không đọc được danh sách pip từ môi trường Python của VBot.');
          }
          $urlParts = parse_url($Github_Repo_Vbot);
          $pathParts = explode('/', trim($urlParts['path'], '/'));
          $userName = $pathParts[0];
          $repoName = $pathParts[1];
          $pipHttpCtx = stream_context_create([
            'http' => ['timeout' => 5],
            'ssl' => ['verify_peer' => true, 'verify_peer_name' => true]
          ]);
          $updateBranch = vbotDefaultUpdateBranch($Config ?? null);
          $isArm64 = vbotIsArm64();
          $isPep668 = !empty(glob('/usr/lib/python3.*/EXTERNALLY-MANAGED') ?: []);
          $pipInstallPrefix = (!$venvMode && $isPep668) ? 'python3 -m pip install --break-system-packages ' : 'python3 -m pip install ';
          $remotePipListPath = $isArm64 ? 'resource/pip_list_lib_arm64.txt' : 'resource/pip_list_lib.txt';
          $localPipListPath = $VBot_Offline . $remotePipListPath;
          if (!file_exists($localPipListPath)) {
            $localPipListPath = $VBot_Offline . 'resource/pip_list_lib.txt';
          }
          $boxManifest = rtrim($VBot_Offline, '/').'/resource/pip_list_lib_armbian_bookworm_aarch64.txt';
          $boxLock = '/var/lib/vbot-armbian/python-requirements.txt';
          $hasBoxLock = is_file(rtrim($VBot_Offline, '/').'/.vbot-managed-permissions')
            && is_readable($boxLock) && @fileowner($boxLock) === 0;
          $osRelease = (string) @file_get_contents('/etc/os-release');
          $isVBotBox = $isArm64 && PHP_INT_SIZE === 8
            && preg_match('/^VERSION_CODENAME="?bookworm"?$/m', $osRelease)
            && is_file('/os_image_created.txt')
            && strpos((string) @file_get_contents('/os_image_created.txt'), 'Armbian-Bookworm-aarch64') !== false;
          if (($isVBotBox || $hasBoxLock) && !$venvMode) {
            $pipInstallPrefix = 'python3 -m pip install --user --break-system-packages ';
          }
          if ($hasBoxLock) {
            $mainPackages = [];
            foreach (@file($boxLock, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
              if (preg_match('/^([A-Za-z0-9][A-Za-z0-9_.-]*)==([A-Za-z0-9][A-Za-z0-9.!+_-]*)$/D', $line, $match)) {
                $mainPackages[$match[1]] = $match[2];
              }
            }
            if (!$mainPackages) throw new RuntimeException('Không đọc được danh sách phiên bản của bộ cài Armbian.');
          } elseif ($isVBotBox) {
            $mainPackages = parsePipFile($boxManifest);
          } else {
            $mainPackages_git = @file_get_contents("https://raw.githubusercontent.com/$userName/$repoName/refs/heads/" . rawurlencode($updateBranch) . "/$remotePipListPath", false, $pipHttpCtx);
            $mainPackages = $mainPackages_git === false ? parsePipFile($localPipListPath) : parsePipString($mainPackages_git);
          }
          $normalize = static function ($packages) {
            $result = [];
            foreach ($packages as $name => $version) {
              $result[preg_replace('/[-_.]+/', '-', strtolower($name))] = $version;
            }
            return $result;
          };
          $mainPackages = $normalize($mainPackages);
          $userPackages = $normalize($userPackages);
          // Keep the tested Google stack together while GitHub and local versions differ.
          $googleKeys = ['protobuf','google-cloud-core','google-cloud-translate','google-api-core',
                         'grpcio-status','googleapis-common-protos','proto-plus','google-cloud-speech',
                         'google-cloud-texttospeech','grpc-google-iam-v1','grpcio'];
          $googleSource = $mainPackages;
          if (!$hasBoxLock && !$isVBotBox && is_readable($localPipListPath)
              && (!$isArm64 || basename($localPipListPath) === 'pip_list_lib_arm64.txt')) {
            $googleSource = $normalize(parsePipFile($localPipListPath));
          }
          $googleGroup = [];
          foreach ($googleKeys as $key) {
            $pin = $googleSource[$key] ?? '';
            if (preg_match('/^[0-9][A-Za-z0-9.!+_-]*$/D', $pin)) {
              $mainPackages[$key] = $pin;
              $googleGroup[$key] = $key.'=='.$pin;
            }
          }
          $pipCommand = static function ($name, $version) use ($pipInstallPrefix, $googleGroup) {
            return $pipInstallPrefix . (isset($googleGroup[$name])
              ? implode(' ', $googleGroup) : $name.'=='.$version);
          };
          if ($isArm64) unset($mainPackages['snowboy']);
          // Kiểm tra thư viện thiếu
          $missingPackages = array_diff_key($mainPackages, $userPackages);
          // Kiểm tra thư viện sai phiên bản
          $wrongVersionPackages = [];
          foreach ($mainPackages as $name => $version) {
            if (isset($userPackages[$name]) && $userPackages[$name] !== $version) {
              $wrongVersionPackages[$name] = [
                'mainVersion' => $version,
                'userVersion' => $userPackages[$name],
              ];
            }
          }
          // Hiển thị thư viện thiếu
          if (!empty($missingPackages)) {
			$manualBuildPackages = [
				'speexdsp-ns' => [
					'url' => 'FAQ.php'
				],
				'snowboy' => [
					'url' => 'FAQ.php'
				],
				// thêm thư viện khác ở đây nếu cần
			];

            echo "<h5 class='card-title text-danger'>Thư Viện Còn Thiếu:</h5>";
            echo "<table class='table table-bordered border-primary'><thead>
            		<tr>
            		<th style='text-align: center; vertical-align: middle;'>Tên Thư Viện</th>
            		<th style='text-align: center; vertical-align: middle;'>Phiên Bản Yêu Cầu (Main)</th>
            		<th style='text-align: center; vertical-align: middle;'>Lệnh Cài Đặt</th>
            		<th style='text-align: center; vertical-align: middle;'>Hành Động</th>
            		</tr>
            		</thead><tbody>";

			foreach ($missingPackages as $name => $version) {
				$isManual = isset($manualBuildPackages[$name]);
				if ($isManual) {
					// Thư viện build thủ công
					$guideUrl = $manualBuildPackages[$name]['url'];
					$installCmd = "<span class='text-danger'>Cần Build Thủ Công</span>";
					$actionBtn = "<a href='{$guideUrl}' target='_blank' class='btn btn-warning rounded-pill'>Xem hướng dẫn</a>";
				} else {
					//Thư viện cài bằng pip
					$Command_pip = base64_encode($pipCommand($name, $version));
					$installCmd = "<font color='blue'>" . htmlspecialchars($pipCommand($name, $version), ENT_QUOTES, 'UTF-8') . "</font>";
					$actionBtn = "
						<button type='button'
								class='btn btn-success rounded-pill'
								onclick='VBot_Command(" . json_encode($Command_pip) . ")'>
							Cài Đặt
						</button>";
				}
				echo "<tr>
					<td style='text-align: center; vertical-align: middle;'>
						{$name}
						<a href='https://pypi.org/project/{$name}/'
						   target='_blank'
						   title='Kiểm tra thư viện: {$name}'>
						   <i class='bi bi-box-arrow-up-right'></i>
						</a>
					</td>
					<td style='text-align: center; vertical-align: middle;'>{$version}</td>
					<td style='text-align: center; vertical-align: middle;'>{$installCmd}</td>
					<td style='text-align: center; vertical-align: middle;'>{$actionBtn}</td>
				</tr>";
			}


            echo "</tbody></table>";
          } else {
            echo "<h4 class='card-title text-success'><center>Tất cả các thư viện python pip cần thiết đều đã được cài đặt</center></h4>";
          }
          // Hiển thị thư viện sai phiên bản
          if (!empty($wrongVersionPackages)) {
            echo "<h5 class='card-title text-danger'>Thư Viện Bị Sai Phiên Bản:</h5>";
            echo "<table class='table table-bordered border-primary'>
            		<thead><tr>
            		<th style='text-align: center; vertical-align: middle;'>Tên Thư Viện</th>
            		<th style='text-align: center; vertical-align: middle;'>Phiên Bản Yêu Cầu (Main)</th>
            		<th style='text-align: center; vertical-align: middle;'>Phiên Bản Hiện Tại Của Bạn (User)</th>
            		<th style='text-align: center; vertical-align: middle;'>Lệnh Cài Đặt</th>
            		<th style='text-align: center; vertical-align: middle;'>Hành Động</th>
            		</tr></thead><tbody>";
            foreach ($wrongVersionPackages as $name => $versions) {
              if (strtolower($name) === 'pytubefix') {
                $installCmd = "<span class='text-danger'>Vui lòng xem hướng dẫn cài đặt tại <a href='FAQ.php#accordion_fix_youtube_link' target='_blank' class='fw-bold text-decoration-underline'>FAQ.php</a> mục <b>Hướng dẫn Fix tìm kiếm và lấy Link YouTube</b></span>";
                $actionBtn = "<a href='FAQ.php#accordion_fix_youtube_link' target='_blank' class='btn btn-warning rounded-pill'>Xem hướng dẫn</a>";
              } else {
                $Command_pip = base64_encode($pipCommand($name, $versions['mainVersion']));
                $installCmd = "<font color=blue>" . htmlspecialchars($pipCommand($name, $versions['mainVersion']), ENT_QUOTES, 'UTF-8') . "</font>";
                $actionBtn = "<button type='button' class='btn btn-success rounded-pill' onclick='VBot_Command(" . json_encode($Command_pip) . ")'>Cài Đặt</button>";
              }
              echo "<tr>
            			<td style='text-align: center; vertical-align: middle;'>$name <a href='https://pypi.org/project/$name/' target='_blank' title='Kiểm tra $name'><i class='bi bi-box-arrow-up-right'></i></a></td>
            			<td style='text-align: center; vertical-align: middle;'><font color=green>{$versions['mainVersion']}</font></td>
            			<td style='text-align: center; vertical-align: middle;'><font color=red>{$versions['userVersion']}</font></td>
            			<td style='text-align: center; vertical-align: middle;'>{$installCmd}</td>
            			<td style='text-align: center; vertical-align: middle;'>{$actionBtn}</td>
            			</tr>";
            }
            echo "</tbody></table>";
          } else {
            echo "<h4 class='card-title text-success'><center>Tất cả các thư viện python pip đều đúng phiên bản</center></h4>";

$packages = $userPackages;

echo '<table class="table table-striped table-hover table-bordered border-primary">
    <tr>
        <th colspan="3" class="text-danger" style="text-align: center; vertical-align: middle;">Danh Sách Thư Viện Python pip</th>
    </tr>
    <tr>
        <th style="text-align: center; vertical-align: middle;">STT</th>
        <th style="text-align: center; vertical-align: middle;">Tên thư viện</th>
        <th style="text-align: center; vertical-align: middle;">Phiên bản hiện tại</th>
    </tr>
';

$stt = 1;
foreach ($packages as $name => $version) {
    echo '
    <tr>
        <td class="lib_pip" style="text-align: center; vertical-align: middle;">'.$stt.'</td>
        <td class="lib_pip" style="text-align: center; vertical-align: middle;">'.$name.'</td>
        <td class="lib_pip" style="text-align: center; vertical-align: middle;">'.$version.'</td>
    </tr>
    ';
    $stt++;
}

echo "</table>";
          }
          } catch (Throwable $error) {
            echo '<p class="text-danger">'.htmlspecialchars($error->getMessage(), ENT_QUOTES, 'UTF-8').'</p>';
          }
        }
        ?>
      </div>
    </section>
  </main>
  <!-- ======= Footer ======= -->
  <?php
  include 'html_footer.php';
  ?>
  <a href="#" class="back-to-top d-flex align-items-center justify-content-center"><i class="bi bi-arrow-up-short"></i></a>
  <?php
  include 'html_js.php';
  ?>
</body>

</html>
