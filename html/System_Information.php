<?php
#Code By: Vũ Tuyển
#Designed by: BootstrapMade
#GitHub VBot: https://github.com/marion001/VBot_Offline.git
#Facebook Group: https://www.facebook.com/groups/1148385343358824
#Facebook: https://www.facebook.com/TWFyaW9uMDAx
#Email: VBot.Assistant@gmail.com

include 'Configuration.php';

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
<?php
// Chuyển đổi từ chuỗi sang số và đơn vị GB
function convertToGB($value)
{
  $number = floatval($value);
  if (strpos($value, 'T') !== false) {
    return $number * 1024;
  } elseif (strpos($value, 'G') !== false) {
    return $number;
  } elseif (strpos($value, 'M') !== false) {
    return $number / 1024;
  } elseif (strpos($value, 'K') !== false) {
    return $number / (1024 * 1024);
  } else {
    return 0;
  }
}

function read_partition_size($path)
{
  if (!file_exists($path)) return 0;
  $blocks = (int)trim(file_get_contents($path));
  return $blocks * 512; // mỗi block = 512 byte
}

function format_bytes($bytes)
{
  $units = ['B', 'KB', 'MB', 'GB', 'TB'];
  $i = 0;
  while ($bytes >= 1024 && $i < count($units) - 1) {
    $bytes /= 1024;
    $i++;
  }
  return round($bytes, 2) . ' ' . $units[$i];
}

// Đường dẫn hệ thống
$root_partition_path = '/sys/class/block/mmcblk0p2/size'; // phân vùng root (thường là mmcblk0p2)
$sd_card_path = '/sys/block/mmcblk0/size'; // toàn bộ thẻ nhớ

// Đọc dung lượng
$root_size = read_partition_size($root_partition_path);
$card_size = read_partition_size($sd_card_path);

?>
<!DOCTYPE html>
<html lang="vi">
<?php
include 'html_head.php';
?>

<body>
  <?php
  include 'html_header_bar.php';
  include 'html_sidebar.php';
  ?>
  <main id="main" class="main">
    <div class="pagetitle">
      <h1>Thông tin hệ thống</h1>
      <nav>
        <ol class="breadcrumb">
          <li class="breadcrumb-item"><a href="index.php">Trang chủ</a></li>
          <li class="breadcrumb-item active">Thông tin OS</li>
        </ol>
      </nav>
    </div>

    <?php
    if ($card_size > 0 && ($card_size - $root_size) > 500 * 1024 * 1024) {
      echo '<div class="alert alert-danger" role="alert">
  ⚠️  Hệ thống **chưa mở rộng hết dung lượng thẻ nhớ<br/>
- Đăng nhập vào ssh rồi gõ lệnh sau:<br/>
$: <b>sudo raspi-config</b><br/>
- Chọn: <b>(6)Advance Options</b> -> <b>(A1)Expand File System</b> đợi vài giây -> <b>OK</b> -> <b>Fish</b> -> <b>Yes</b> để rebot
  
</div>';
      echo "➡  Hãy chạy: sudo raspi-config → Advanced Options → Expand Filesystem\n";
    }
    ?>

    <section class="section dashboard">
      <div class="row">
        <div class="col-lg-8">
          <div class="row">
            <?php
            $diskInfo = shell_exec('df -h');
            $lines_disk = explode("\n", trim($diskInfo));
            $totalSize = 0;
            $totalUsed = 0;
            $totalAvail = 0;
            foreach ($lines_disk as $index => $line) {
              if ($index === 0) continue;
              $columns = preg_split('/\s+/', $line);
              $sizeGB = convertToGB($columns[1]);
              $usedGB = convertToGB($columns[2]);
              $availGB = convertToGB($columns[3]);
              $totalSize += convertToGB($columns[1]);
              $totalUsed += convertToGB($columns[2]);
              $totalAvail += convertToGB($columns[3]);
            }
            ?>
            <!-- Sales Card -->
            <div class="col-xxl-4 col-md-6">
              <div class="card info-card sales-card">
                <div class="card-body">
                  <h5 class="card-title">Bộ nhớ</span></h5>
                  <div class="d-flex align-items-center">
                    <div class="card-icon rounded-circle d-flex align-items-center justify-content-center">
                      <i class="bi bi-device-hdd-fill"></i>
                    </div>
                    <div class="ps-3">
                      <h6><?php echo number_format($totalSize, 1); ?>GB</h6>
                      <span class="text-success small pt-1 fw-bold">Đã dùng: </span> <span class="text-danger small pt-2 ps-1"><?php echo number_format($totalUsed, 1); ?>GB</span>
                      <br /><span class="text-success small pt-1 fw-bold">Còn lại: </span> <span class="text-danger small pt-2 ps-1"><?php echo number_format($totalAvail, 1); ?>GB</span>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <?php
            // Hàm chuyển đổi đơn vị từ KB sang GB
            function convertKBToGB($kb)
            {
              //1 GB = 1048576 KB
              return $kb / 1048576;
            }
            $ramInfo = shell_exec('free -k');
            $lines = explode("\n", trim($ramInfo));
            $columns = preg_split('/\s+/', $lines[1]);
            // Lấy các giá trị RAM
            $totalRAM = convertKBToGB($columns[1]);
            $usedRAM = convertKBToGB($columns[2]);
            $freeRAM = convertKBToGB($columns[3]);
            ?>
            <!-- Revenue Card -->
            <div class="col-xxl-4 col-md-6">
              <div class="card info-card revenue-card">
                <div class="card-body">
                  <h5 class="card-title">RAM</span></h5>
                  <div class="d-flex align-items-center">
                    <div class="card-icon rounded-circle d-flex align-items-center justify-content-center">
                      <i class="bi bi-memory"></i>
                    </div>
                    <div class="ps-3">
                      <h6><?php echo number_format($totalRAM, 2); ?>GB</h6>
                      <span class="text-success small pt-1 fw-bold">Đã dùng: </span> <span class="text-danger small pt-2 ps-1"><?php echo number_format($usedRAM, 2); ?>GB</span>
                      <br /><span class="text-success small pt-1 fw-bold">Còn lại: </span> <span class="text-danger small pt-2 ps-1"><?php echo number_format($freeRAM, 2); ?>GB</span>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <?php
            // Lấy thông tin tiến trình CPU từ lệnh ps
            $processes = shell_exec('ps aux --sort=-%cpu');
            $lines = explode("\n", trim($processes));
            $totalCpuUsage = 0;
            foreach ($lines as $index => $line) {
              if ($index == 0) {
                continue;
              }
              $fields = preg_split('/\s+/', $line, -1, PREG_SPLIT_NO_EMPTY);
              if (count($fields) >= 11) {
                $totalCpuUsage += floatval($fields[2]);
              }
            }
            // Lấy thông tin CPU trực tiếp từ tệp /proc/cpuinfo (không fork shell)
            $cpuInfo = (string)@file_get_contents('/proc/cpuinfo');
            // Chuyển đổi kết quả thành mảng dòng
            $lines = explode("\n", trim($cpuInfo));
            $modelName = '';
            $cpuCores = 0;
            $cpuMHz = 0;
            $cpuSerial = '';
            foreach ($lines as $line) {
              if (strpos($line, 'model name') !== false) {
                $parts_line = explode(':', $line, 2);
                $modelName = trim($parts_line[1] ?? '');
              }
              if (strpos($line, 'processor') !== false) {
                $cpuCores++;
              }
              if (strpos($line, 'BogoMIPS') !== false) {
                $parts_line = explode(':', $line, 2);
                $cpuMHz = trim($parts_line[1] ?? '');
              }
              if (strpos($line, 'Serial') !== false && $cpuSerial === '') {
                $parts_line = explode(':', $line, 2);
                $cpuSerial = trim($parts_line[1] ?? '');
              }
            }
            // Đọc nhiệt độ trực tiếp từ sysfs (không fork shell)
            $temperature = (string)@file_get_contents("/sys/class/thermal/thermal_zone0/temp");
            // Chuyển đổi từ mili độ C sang độ C
            $temperatureCelsius = intval($temperature) / 1000;
			//Xử lý trạng thái nhiệt độ theo thực tế Raspberry Pi Zero 2W
			if ($temperatureCelsius < 45) {
				$status = '<span class="text-success">Mát Mẻ</span>';
				$icon = '<i class="bi bi-thermometer-half text-success"></i>';
			} elseif ($temperatureCelsius < 64) {
				$status = '<span class="text-primary">Ổn Định</span>';
				$icon = '<i class="bi bi-thermometer text-primary"></i>';
			} elseif ($temperatureCelsius < 70) {
				$status = '<span class="text-warning">Cảnh Báo Nhiệt</span>';
				$icon = '<i class="bi bi-exclamation-triangle-fill text-warning"></i>';
			} elseif ($temperatureCelsius < 80) {
				$status = '<span class="text-danger">Nhiệt Độ Quá Cao</span>';
				$icon = '<i class="bi bi-fire text-danger"></i>';
			} else {
				$status = '<span class="text-danger fw-bold">CPU Quá Nóng (Throttling)</span>';
				$icon = '<i class="bi bi-thermometer-high text-danger"></i>';
			}
            ?>
            <div class="col-xxl-4 col-xl-12">
              <div class="card info-card customers-card">
                <div class="card-body">
                  <h5 class="card-title">CPU</span></h5>
                  <div class="d-flex align-items-center">
                    <div class="card-icon rounded-circle d-flex align-items-center justify-content-center">
                      <i class="bi bi-cpu-fill"></i>
                    </div>
                    <div class="ps-3">
                      <h6><?php echo $totalCpuUsage; ?>%</h6>
                      <span class="text-success small pt-1 fw-bold">Số lõi: </span> <span class="text-danger small pt-2 ps-1"><?php echo $cpuCores; ?></span>
                      <br /><span class="text-success small pt-1 fw-bold">Tần số: </span> <span class="text-danger small pt-2 ps-1"><?php echo $cpuMHz; ?>MHz</span>
                      <br />
					  <span class="text-success small pt-1 fw-bold">Nhiệt độ: </span>
						<span class="small pt-2 ps-1">
							<span class="fw-bold text-danger"><?php echo $temperatureCelsius; ?>°C</span>
							<?php echo $icon; ?>
							- <?php echo $status; ?>
						</span>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <div class="col-12">
              <div class="card">
                <div class="card-body">
                  <h5 class="card-title">Thông tin ổ đĩa:</span></h5>
                  <table class='table table-bordered border-primary'>
                    <tr>
                      <th>Tệp tin hệ thống</th>
                      <th>Kích thước</th>
                      <th>Đã dùng</th>
                      <th>Còn lại</th>
                      <th>Sử dụng %</th>
                      <th>Gắn trên</th>
                    </tr>
                    <?php
                    foreach ($lines_disk as $index => $line) {
                      if ($index === 0) continue;
                      $columns = preg_split('/\s+/', $line);
                      echo "<tr>";
                      echo "<td>{$columns[0]}</td>"; // Filesystem
                      echo "<td>{$columns[1]}</td>"; // Size
                      echo "<td>{$columns[2]}</td>"; // Used
                      echo "<td>{$columns[3]}</td>"; // Avail
                      echo "<td>{$columns[4]}</td>"; // Use%
                      echo "<td>{$columns[5]}</td>"; // Mounted on
                      echo "</tr>";
                    }
                    ?>
                  </table>
                </div>
              </div>
            </div>
            <div class="col-12">
              <div class="card recent-sales overflow-auto">
                <div class="card-body">
                  <h5 class="card-title">Thông tin RAM</h5>
                  <table class='table table-bordered border-primary'>
                    <tr>
                      <th></th>
                      <!-- Ô trống cho nhãn hàng đầu tiên -->
                      <th>total</th>
                      <th>used</th>
                      <th>free</th>
                      <th>shared</th>
                      <th>buff/cache</th>
                      <th>available</th>
                    </tr>
                    <?php
                    // Tái sử dụng dữ liệu $ramInfo từ 'free -k' (không gọi lại shell_exec('free -h'))
                    $formatKbHuman = function ($kbVal) {
                      $kb = (float)$kbVal;
                      if ($kb >= 1048576) { return number_format($kb / 1048576, 1) . 'Gi'; }
                      if ($kb >= 1024) { return number_format($kb / 1024, 0) . 'Mi'; }
                      return number_format($kb, 0) . 'Ki';
                    };
                    $ramLines1 = explode("\n", trim((string)$ramInfo));

                    // Hiển thị các dòng thông tin RAM (Mem và Swap)
                    for ($i = 1; $i < count($ramLines1); $i++) {
                      echo '<tr>';
                      $columns1 = preg_split('/\s+/', trim($ramLines1[$i]));
                      echo '<td>' . ($columns1[0] ?? '') . '</td>';
                      for ($j = 1; $j < count($columns1); $j++) {
                        echo '<td>' . (is_numeric($columns1[$j]) ? $formatKbHuman($columns1[$j]) : $columns1[$j]) . '</td>';
                      }
                      if (($columns1[0] ?? '') === "Swap:") {
                        echo '<td colspan="3"></td>';
                      }
                      echo '</tr>';
                    }
                    ?>
                  </table>
                </div>
              </div>
            </div>
          </div>
        </div>
        <?php
        function convertUptimeToVietnamese($uptime)
        {
          // Xóa từ "up" và cắt chuỗi ở các dấu phẩy
          $uptime = str_replace('up ', '', $uptime);
          $uptimeParts = explode(', ', $uptime);
          $translations = [
            'days' => 'ngày',
            'hours' => 'giờ',
            'minutes' => 'phút'
          ];
          $result = [];
          // Duyệt qua từng phần của thời gian khởi động
          foreach ($uptimeParts as $part) {
            list($value, $unit) = explode(' ', $part);
            if (isset($translations[$unit])) {
              $result[] = "$value " . $translations[$unit];
            }
          }
          return implode(', ', $result);
        }
        // Đọc uptime trực tiếp từ /proc/uptime (không fork shell)
        $uptimeRaw = @file_get_contents('/proc/uptime');
        if (is_string($uptimeRaw) && trim($uptimeRaw) !== '') {
          $upSec = (int)floor((float)explode(' ', trim($uptimeRaw))[0]);
          $upDays = intdiv($upSec, 86400);
          $upHours = intdiv($upSec % 86400, 3600);
          $upMins = intdiv($upSec % 3600, 60);
          $upParts = [];
          if ($upDays > 0) { $upParts[] = $upDays . ' ngày'; }
          if ($upHours > 0) { $upParts[] = $upHours . ' giờ'; }
          $upParts[] = $upMins . ' phút';
          $uptimeVietnamese = implode(', ', $upParts);
        } else {
          $uptime = shell_exec('uptime -p');
          $uptimeVietnamese = convertUptimeToVietnamese(trim((string)$uptime));
        }
        // Đọc thông tin bo mạch trực tiếp (không fork shell)
        $boardInfo = trim((string)str_replace("\0", '', (string)@file_get_contents('/proc/device-tree/model')));
        // Lấy phiên bản PHP
        $phpVersion = phpversion();
        // Cache thông tin tĩnh (Python, Apache, lscpu) trong /tmp (TTL 1 giờ) để tránh boot Python mỗi lần mở trang
        $sysStaticCacheFile = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'vbot_sysinfo_static.json';
        $sysStatic = null;
        if (is_file($sysStaticCacheFile) && (time() - (int)@filemtime($sysStaticCacheFile)) < 3600) {
          $decodedStatic = json_decode((string)@file_get_contents($sysStaticCacheFile), true);
          if (is_array($decodedStatic) && isset($decodedStatic['python'], $decodedStatic['apache'], $decodedStatic['lscpu'])) {
            $sysStatic = $decodedStatic;
          }
        }
        if ($sysStatic === null) {
          $sysStatic = [
            'python' => trim((string)shell_exec('python3 --version 2>&1')),
            'apache' => trim((string)shell_exec('apache2 -v | grep "Server version"')),
            'lscpu'  => (string)shell_exec('lscpu'),
          ];
          $encodedStatic = json_encode($sysStatic, JSON_UNESCAPED_UNICODE);
          if (is_string($encodedStatic)) {
            @file_put_contents($sysStaticCacheFile, $encodedStatic, LOCK_EX);
            @chmod($sysStaticCacheFile, 0666);
          }
        }
        $pythonVersion = $sysStatic['python'];
        $apacheVersion = $sysStatic['apache'];
        $os_img_Version = @trim((string)file_get_contents('/os_image_created.txt')) ?: 'N/A';
        ?>
        <div class="col-lg-4">
          <div class="card">
            <div class="card-body">
              <h5 class="card-title"><?php echo $boardInfo; ?></span></h5>
              <div class="activity">
                <div class="activity-item d-flex">
                  <div class="activite-label text-success">Tên máy chủ:</div>
                  <div class="activity-content text-danger">
                    <?php echo $HostName; ?>
                  </div>
                </div>
                <div class="activity-item d-flex">
                  <div class="activite-label text-success">Tên người dùng:</div>
                  <div class="activity-content text-danger">
                    <?php echo $GET_current_USER; ?>
                  </div>
                </div>
                <div class="activity-item d-flex">
                  <div class="activite-label text-success">IP máy chủ:</div>
                  <div class="activity-content text-danger">
                    <?php echo $serverIp; ?>
                  </div>
                </div>
                <div class="activity-item d-flex">
                  <div class="activite-label text-success">IP người truy cập:</div>
                  <div class="activity-content text-danger">
                    <?php echo $userIp; ?>
                  </div>
                </div>
                <div class="activity-item d-flex">
                  <div class="activite-label text-success">Phiên bản PHP:</div>
                  <div class="activity-content text-danger">
                    <?php echo $phpVersion; ?>
                  </div>
                </div>
                <div class="activity-item d-flex">
                  <div class="activite-label text-success">Phiên bản Python:</div>
                  <div class="activity-content text-danger">
                    <?php echo $pythonVersion; ?>
                  </div>
                </div>
                <div class="activity-item d-flex">
                  <div class="activite-label text-success">Phiên bản Apache:</div>
                  <div class="activity-content text-danger">
                    <?php echo $apacheVersion; ?>
                  </div>
                </div>
                <div class="activity-item d-flex">
                  <div class="activite-label text-success">Phiên Bản OS IMG:</div>
                  <div class="activity-content text-danger">
                    <?php echo $os_img_Version; ?>
                  </div>
                </div>

                <div class="activity-item d-flex">
                  <div class="activite-label text-success">Thời gian khởi động:</div>
                  <div class="activity-content text-danger">
                    <?php echo $uptimeVietnamese; ?>
                  </div>
                </div>
              </div>
            </div>
          </div>
          <div class="card">
            <div class="card-body">
              <h5 class="card-title">Thông tin CPU</span></h5>
              <div class="activity">
                <?php
                // Dùng kết quả lscpu đã cache (tránh fork mỗi lần tải trang)
                $cpuInfo1 = (string)($sysStatic['lscpu'] ?? '');
                // Chuyển đổi dữ liệu thành mảng các dòng
                $cpuLines1 = explode("\n", trim($cpuInfo1));
                // Danh sách các thông tin cần hiển thị
                $desiredKeys = [
                  'Architecture',
                  'Byte Order',
                  'CPU(s)',
                  'On-line CPU(s) list',
                  'Thread(s) per core',
                  'Core(s) per socket',
                  'Socket(s)',
                  'Vendor ID',
                  'Model',
                  'Model name',
                  'Stepping',
                  'CPU max MHz',
                  'CPU min MHz',
                  'BogoMIPS',
                  'Flags'
                ];
                foreach ($cpuLines1 as $line) {
                  // Chia dòng thành cặp "tên thuộc tính : giá trị"
                  $parts = explode(':', $line, 2);
                  if (count($parts) == 2) {
                    $key = trim($parts[0]);
                    $value = trim($parts[1]);
                    // Kiểm tra xem thuộc tính có trong danh sách cần hiển thị không
                    if (in_array($key, $desiredKeys)) {
                      echo '<div class="activity-item d-flex">';
                      echo '<div class="activite-label text-success">' . $key . ':</div>';
                      echo '<div class="activity-content text-danger">' . $value . '</div></div>';
                    }
                  }
                }
                ?>
                <div class="activity-item d-flex">
                  <div class="activite-label text-success">Seri CPU:</div>
                  <div class="activity-content text-danger">
                    <?php echo $cpuSerial; ?>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
  </main>
  <?php
  include 'html_footer.php';
  ?>
  <a href="#" class="back-to-top d-flex align-items-center justify-content-center"><i class="bi bi-arrow-up-short"></i></a>
  <?php
  include 'html_js.php';
  ?>
</body>

</html>