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

// Đường dẫn thiết bị lưu trữ động (hỗ trợ cả thẻ nhớ mmcblk0, USB sda và NVMe nvme0n1 trên Pi 5)
$root_partition_path = '/sys/class/block/mmcblk0p2/size';
$sd_card_path = '/sys/block/mmcblk0/size';
$rootDev = trim((string) @shell_exec('findmnt -n -o SOURCE / 2>/dev/null'));
if ($rootDev !== '' && strpos($rootDev, '/dev/') === 0) {
  $partName = basename($rootDev);
  $candidatePart = '/sys/class/block/' . $partName . '/size';
  if (is_readable($candidatePart)) {
    $root_partition_path = $candidatePart;
    $parentDev = preg_replace('/p?\d+$/', '', $partName);
    if (is_string($parentDev) && $parentDev !== '' && is_readable('/sys/block/' . $parentDev . '/size')) {
      $sd_card_path = '/sys/block/' . $parentDev . '/size';
    }
  }
}

// Đọc dung lượng (cộng tổng tất cả các phân vùng trên ổ gốc gồm cả /boot 256MB Bullseye hoặc /boot/firmware 512MB Bookworm)
$root_size = read_partition_size($root_partition_path);
$card_size = read_partition_size($sd_card_path);
$allocated_size = $root_size;
$cardDevName = basename(dirname($sd_card_path));
if ($cardDevName !== '' && is_dir('/sys/block/' . $cardDevName)) {
  $partSizeFiles = glob('/sys/block/' . $cardDevName . '/' . $cardDevName . '*/size') ?: [];
  if (!empty($partSizeFiles)) {
    $sumParts = 0;
    foreach ($partSizeFiles as $pf) {
      $sumParts += read_partition_size($pf);
    }
    if ($sumParts > $allocated_size) {
      $allocated_size = $sumParts;
    }
  }
}
$unallocated_size = max(0, $card_size - $allocated_size);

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
    if ($card_size > 0 && $unallocated_size > 500 * 1024 * 1024) {
      $unallocGb = round($unallocated_size / 1073741824, 2);
      echo '<div class="alert alert-danger" role="alert">
  <div class="fw-bold mb-1">⚠️ Hệ thống chưa mở rộng hết dung lượng thẻ nhớ (còn khoảng ' . htmlspecialchars((string)$unallocGb, ENT_QUOTES, 'UTF-8') . ' GB chưa sử dụng)</div>
  - Nhấn nút bên dưới để hệ thống tự động chạy mở rộng phân vùng (<code>sudo raspi-config --expand-rootfs</code>) và khởi động lại ngay.<br/>
  - Hoặc chạy thủ công qua SSH: <b>sudo raspi-config</b> → <b>(6) Advanced Options</b> → <b>(A1) Expand Filesystem</b> → <b>OK</b> → <b>Finish</b> → <b>Yes</b> để reboot.
  <div class="mt-3 d-flex flex-wrap gap-2">
    <button type="button" class="btn btn-danger" onclick="command_php(\'expand_rootfs_reboot\')">
      <i class="bi bi-arrows-fullscreen"></i> Tự Động Mở Rộng Thẻ Nhớ &amp; Reboot Ngay
    </button>
    <a href="Command.php" class="btn btn-outline-danger">
      <i class="bi bi-terminal"></i> Mở trang Command
    </a>
  </div>
</div>';
    }
    ?>

    <section class="section dashboard">
      <div class="row">
        <div class="col-lg-8">
          <div class="row">
            <?php
            // Đọc trực tiếp dung lượng phân vùng gốc bằng PHP native (0 fork df -h, không cộng nhầm tmpfs/devtmpfs)
            $rootDiskTotalBytes = @disk_total_space('/');
            $rootDiskFreeBytes = @disk_free_space('/');
            if (is_numeric($rootDiskTotalBytes) && $rootDiskTotalBytes > 0 && is_numeric($rootDiskFreeBytes)) {
              $totalSize = $rootDiskTotalBytes / 1073741824;
              $totalAvail = $rootDiskFreeBytes / 1073741824;
              $totalUsed = max(0, $totalSize - $totalAvail);
            } else {
              $totalSize = 0;
              $totalUsed = 0;
              $totalAvail = 0;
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
              return $kb / 1048576;
            }
            // Đọc RAM trực tiếp từ /proc/meminfo (0 fork free -k)
            $totalRAM = 0;
            $usedRAM = 0;
            $freeRAM = 0;
            $meminfoRaw = (string)@file_get_contents('/proc/meminfo');
            if ($meminfoRaw !== '') {
              $memTotalKb = 0;
              $memAvailKb = 0;
              $memFreeKb = 0;
              if (preg_match('/^MemTotal:\s+(\d+)\s+kB/m', $meminfoRaw, $m)) $memTotalKb = (int)$m[1];
              if (preg_match('/^MemAvailable:\s+(\d+)\s+kB/m', $meminfoRaw, $m)) $memAvailKb = (int)$m[1];
              if (preg_match('/^MemFree:\s+(\d+)\s+kB/m', $meminfoRaw, $m)) $memFreeKb = (int)$m[1];
              $availOrFree = $memAvailKb > 0 ? $memAvailKb : $memFreeKb;
              $totalRAM = convertKBToGB($memTotalKb);
              $freeRAM = convertKBToGB($availOrFree);
              $usedRAM = max(0, $totalRAM - $freeRAM);
            }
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
            $readCpu = static function () {
              $lines = @file('/proc/stat');
              if (!$lines || !preg_match('/^cpu\s+(.+)$/', trim($lines[0]), $match)) return null;
              $ticks = array_map('floatval', preg_split('/\s+/', $match[1]));
              $ticks = array_pad($ticks, 8, 0);
              return [array_sum(array_slice($ticks, 0, 8)), $ticks[3] + $ticks[4]];
            };
            $before = $readCpu();
            usleep(150000);
            $after = $readCpu();
            $totalCpuUsage = 'N/A';
            if ($before && $after && $after[0] > $before[0]) {
              $totalCpuUsage = round(max(0, min(100, 100 * (1 - ($after[1] - $before[1]) / ($after[0] - $before[0])))), 1) . '%';
            }
            // Lấy thông tin CPU trực tiếp từ tệp /proc/cpuinfo & device-tree (tương thích 64-bit / Pi 5)
            $cpuInfo = (string)@file_get_contents('/proc/cpuinfo');
            $lines = explode("\n", trim($cpuInfo));
            $modelName = '';
            $cpuCores = 0;
            $cpuMHz = 0;
            $cpuSerial = '';
            foreach ($lines as $line) {
              if (strpos($line, 'model name') !== false || strpos($line, 'Model') === 0) {
                $parts_line = explode(':', $line, 2);
                if ($modelName === '') $modelName = trim($parts_line[1] ?? '');
              }
              if (strpos($line, 'processor') !== false) {
                $cpuCores++;
              }
              if (strpos($line, 'Serial') !== false && $cpuSerial === '') {
                $parts_line = explode(':', $line, 2);
                $cpuSerial = trim($parts_line[1] ?? '');
              }
            }
            // Trên kernel 64-bit (aarch64), đọc model/serial từ /proc/device-tree và xung nhịp thật từ cpufreq
            if ($modelName === '' && is_readable('/proc/device-tree/model')) {
              $modelName = trim(str_replace("\0", '', (string)@file_get_contents('/proc/device-tree/model')));
            }
            if ($cpuSerial === '' && is_readable('/proc/device-tree/serial-number')) {
              $cpuSerial = trim(str_replace("\0", '', (string)@file_get_contents('/proc/device-tree/serial-number')));
            }
            foreach (['/sys/devices/system/cpu/cpu0/cpufreq/scaling_cur_freq', '/sys/devices/system/cpu/cpufreq/policy0/scaling_cur_freq'] as $freqPath) {
              if (is_readable($freqPath)) {
                $freqKhz = intval(trim((string)@file_get_contents($freqPath)));
                if ($freqKhz > 0) {
                  $cpuMHz = round($freqKhz / 1000, 1);
                  break;
                }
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
                      <h6><?php echo $totalCpuUsage; ?></h6>
                      <span class="text-success small pt-1 fw-bold">Số lõi: </span> <span class="text-danger small pt-2 ps-1"><?php echo $cpuCores; ?></span>
                      <br /><span class="text-success small pt-1 fw-bold">Tần số: </span> <span class="text-danger small pt-2 ps-1"><?php echo $cpuMHz > 0 ? $cpuMHz . ' MHz' : 'N/A'; ?></span>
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
                    $diskOutput = (string)@shell_exec('df -hP 2>/dev/null');
                    $lines_disk = $diskOutput !== '' ? explode("\n", trim($diskOutput)) : [];
                    foreach ($lines_disk as $index => $line) {
                      if ($index === 0) continue;
                      $columns = preg_split('/\s+/', trim($line), 6);
                      if (!is_array($columns) || count($columns) < 6) continue;
                      echo "<tr>";
                      echo "<td>" . htmlspecialchars($columns[0]) . "</td>"; // Filesystem
                      echo "<td>" . htmlspecialchars($columns[1]) . "</td>"; // Size
                      echo "<td>" . htmlspecialchars($columns[2]) . "</td>"; // Used
                      echo "<td>" . htmlspecialchars($columns[3]) . "</td>"; // Avail
                      echo "<td>" . htmlspecialchars($columns[4]) . "</td>"; // Use%
                      echo "<td>" . htmlspecialchars($columns[5]) . "</td>"; // Mounted on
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
                    // Tái sử dụng dữ liệu $meminfoRaw từ /proc/meminfo (0 fork 'free -h')
                    $formatKbHuman = function ($kbVal) {
                      $kb = (float)$kbVal;
                      if ($kb >= 1048576) { return number_format($kb / 1048576, 1) . 'Gi'; }
                      if ($kb >= 1024) { return number_format($kb / 1024, 0) . 'Mi'; }
                      return number_format($kb, 0) . 'Ki';
                    };
                    $memMap = [];
                    if (!empty($meminfoRaw)) {
                      foreach (explode("\n", $meminfoRaw) as $mLine) {
                        if (preg_match('/^([A-Za-z0-9_()]+):\s+(\d+)\s*kB/i', $mLine, $mm)) {
                          $memMap[$mm[1]] = (int)$mm[2];
                        }
                      }
                    }
                    $mTotal = $memMap['MemTotal'] ?? 0;
                    $mFree = $memMap['MemFree'] ?? 0;
                    $mAvail = $memMap['MemAvailable'] ?? $mFree;
                    $mShared = $memMap['Shmem'] ?? 0;
                    $mBuffCache = ($memMap['Buffers'] ?? 0) + ($memMap['Cached'] ?? 0) + ($memMap['SReclaimable'] ?? 0);
                    $mUsed = max(0, $mTotal - $mFree - $mBuffCache);
                    $sTotal = $memMap['SwapTotal'] ?? 0;
                    $sFree = $memMap['SwapFree'] ?? 0;
                    $sUsed = max(0, $sTotal - $sFree);

                    echo '<tr>';
                    echo '<td>Mem:</td>';
                    echo '<td>' . $formatKbHuman($mTotal) . '</td>';
                    echo '<td>' . $formatKbHuman($mUsed) . '</td>';
                    echo '<td>' . $formatKbHuman($mFree) . '</td>';
                    echo '<td>' . $formatKbHuman($mShared) . '</td>';
                    echo '<td>' . $formatKbHuman($mBuffCache) . '</td>';
                    echo '<td>' . $formatKbHuman($mAvail) . '</td>';
                    echo '</tr>';

                    echo '<tr>';
                    echo '<td>Swap:</td>';
                    echo '<td>' . $formatKbHuman($sTotal) . '</td>';
                    echo '<td>' . $formatKbHuman($sUsed) . '</td>';
                    echo '<td>' . $formatKbHuman($sFree) . '</td>';
                    echo '<td colspan="3"></td>';
                    echo '</tr>';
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
        // Cache thông tin tĩnh (Python, Apache, lscpu) TTL 1 giờ (kiểm tra symlink, quyền an toàn, tránh cache rỗng)
        $sysStaticCacheDir = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'vbot_sysinfo_cache_' . (function_exists('posix_geteuid') ? posix_geteuid() : 'php');
        if (!is_dir($sysStaticCacheDir)) {
          @mkdir($sysStaticCacheDir, 0700, true);
        }
        $sysStaticCacheFile = $sysStaticCacheDir . DIRECTORY_SEPARATOR . 'static.json';
        $sysStatic = null;
        if (is_file($sysStaticCacheFile) && !is_link($sysStaticCacheFile) && (time() - (int)@filemtime($sysStaticCacheFile)) < 3600) {
          $decodedStatic = json_decode((string)@file_get_contents($sysStaticCacheFile), true);
          if (
            is_array($decodedStatic)
            && !empty($decodedStatic['python'])
            && !empty($decodedStatic['apache'])
            && !empty($decodedStatic['lscpu'])
          ) {
            $sysStatic = $decodedStatic;
          }
        }
        if ($sysStatic === null) {
          $apacheCmd = is_executable('/usr/sbin/apache2') ? '/usr/sbin/apache2 -v' : 'apache2 -v';
          $apacheRaw = (string)shell_exec($apacheCmd . ' 2>/dev/null | grep "Server version"');
          $sysStatic = [
            'python' => trim((string)shell_exec('python3 --version 2>&1')),
            'apache' => trim($apacheRaw),
            'lscpu'  => (string)shell_exec('lscpu 2>/dev/null'),
          ];
          if ($sysStatic['python'] !== '' && $sysStatic['apache'] !== '' && $sysStatic['lscpu'] !== '') {
            $encodedStatic = json_encode($sysStatic, JSON_UNESCAPED_UNICODE);
            if (is_string($encodedStatic) && is_dir($sysStaticCacheDir) && !is_link($sysStaticCacheDir)) {
              $tmpStatic = @tempnam($sysStaticCacheDir, 'st_');
              if (is_string($tmpStatic)) {
                @file_put_contents($tmpStatic, $encodedStatic);
                @chmod($tmpStatic, 0600);
                @rename($tmpStatic, $sysStaticCacheFile);
              }
            }
          }
        }
        $pythonVersion = $sysStatic['python'];
        $apacheVersion = $sysStatic['apache'];
        $os_img_Version = trim((string)@file_get_contents('/os_image_created.txt')) ?: 'N/A';
        ?>
        <div class="col-lg-4">
          <div class="card">
            <div class="card-body">
              <h5 class="card-title"><?php echo htmlspecialchars($boardInfo, ENT_QUOTES, 'UTF-8'); ?></span></h5>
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
                    <?php echo htmlspecialchars($pythonVersion, ENT_QUOTES, 'UTF-8'); ?>
                  </div>
                </div>
                <div class="activity-item d-flex">
                  <div class="activite-label text-success">Phiên bản Apache:</div>
                  <div class="activity-content text-danger">
                    <?php echo htmlspecialchars($apacheVersion, ENT_QUOTES, 'UTF-8'); ?>
                  </div>
                </div>
                <div class="activity-item d-flex">
                  <div class="activite-label text-success">Phiên Bản OS IMG:</div>
                  <div class="activity-content text-danger">
                    <?php echo htmlspecialchars($os_img_Version, ENT_QUOTES, 'UTF-8'); ?>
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
                      echo '<div class="activite-label text-success">' . htmlspecialchars($key, ENT_QUOTES, 'UTF-8') . ':</div>';
                      echo '<div class="activity-content text-danger">' . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . '</div></div>';
                    }
                  }
                }
                // Display only. Keep the board revision separate from the CPU stepping.
                $revisionRows = [];
                if (preg_match('/^Revision[ 	]*:[ 	]*([0-9a-fA-F]+)[ 	]*$/m', $cpuInfo, $revisionMatch)) {
                  $revisionRows['Revision'] = $revisionMatch[1];
                } elseif ($boardInfo === 'Amlogic Meson GXL (S905X) P212 Development Board') {
                  $revisionRows['Revision (tùy chỉnh)'] = '902120';
                }
                $socRevision = trim((string)@file_get_contents('/sys/devices/soc0/revision'));
                if ($socRevision !== '') $revisionRows['SoC Revision'] = $socRevision;
                foreach ($revisionRows as $revisionLabel => $revisionValue):
                ?>
                <div class="activity-item d-flex">
                  <div class="activite-label text-success"><?= $revisionLabel ?>:</div>
                  <div class="activity-content text-danger"><?= htmlspecialchars($revisionValue, ENT_QUOTES, 'UTF-8') ?></div>
                </div>
                <?php endforeach; ?>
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
