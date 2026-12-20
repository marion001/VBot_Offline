<?php
#Code By: Vũ Tuyển
#Designed by: BootstrapMade
#GitHub VBot: https://github.com/marion001/VBot_Offline.git
#Facebook Group: https://www.facebook.com/groups/1148385343358824
#Facebook: https://www.facebook.com/TWFyaW9uMDAx
#Email: VBot.Assistant@gmail.com

include 'Configuration.php';
if ($Config['contact_info']['user_login']['active']) {
  if (session_status() !== PHP_SESSION_ACTIVE) session_start();
  // Kiểm tra xem người dùng đã đăng nhập chưa và thời gian đăng nhập
  if (
    !isset($_SESSION['user_login']) ||
    (isset($_SESSION['user_login']['login_time']) && (time() - $_SESSION['user_login']['login_time'] > 43200))
  ) {

    // Nếu chưa đăng nhập hoặc đã quá 12 tiếng, hủy session và chuyển hướng đến trang đăng nhập
    session_unset();
    session_destroy();
    header('Location: Login.php');
    exit;
  }
  // Cập nhật lại thời gian đăng nhập để kéo dài thời gian session
  //$_SESSION['user_login']['login_time'] = time();
}
// Đường dẫn tới thư mục
$directory = $VBot_Offline . "__pycache__";
$cacheMessage = '';
$cacheOk = false;
$cachePattern = '/\A[a-zA-Z0-9_.-]+\.pyc\z/';
$managedCache = is_file($VBot_Offline.'.vbot-managed-permissions');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && (isset($_POST['delete_all_file']) || isset($_POST['delete_cache_file']))) {
  $all = isset($_POST['delete_all_file']);
  $file = $_POST['delete_cache_file'] ?? '';
  if (!$all && (!is_string($file) || !preg_match($cachePattern, $file))) {
    $cacheMessage = 'Tên tệp cache không hợp lệ.';
  } elseif (is_link($directory)) {
    $cacheMessage = 'Đường dẫn cache không hợp lệ.';
  } elseif (!is_dir($directory)) {
    $cacheOk = true;
  } elseif ($managedCache || !is_writable($directory)) {
    $ssh = function_exists('ssh2_connect') ? @ssh2_connect('127.0.0.1', (int)$ssh_port) : false;
    if (!$ssh) {
      $cacheMessage = 'Không kết nối được SSH nội bộ. Kiểm tra dịch vụ SSH, cổng và extension PHP SSH2.';
    } elseif (!@ssh2_auth_password($ssh, $ssh_user, $ssh_password)) {
      $cacheMessage = 'Không đăng nhập được SSH nội bộ. Kiểm tra tài khoản và mật khẩu SSH trong Cấu Hình.';
    } else {
      $path = escapeshellarg($directory);
      $name = escapeshellarg($all ? '*.pyc' : $file);
      $command = "test ! -L $path || exit 1; ";
      if ($managedCache) {
        $project = escapeshellarg(rtrim($VBot_Offline, '/'));
        $command .= "/usr/bin/test -O $project || { printf VBOT_OWNER; exit 1; }; ";
        $command .= "/usr/bin/test -O $path || { sudo -n chown --no-dereference \"\$(id -u)\" -- $path || { printf VBOT_PERMISSIONS; exit 1; }; }; ";
      }
      $command .= "find -P $path -maxdepth 1 -type f -name $name -delete && printf VBOT_OK";
      $stream = @ssh2_exec($ssh, $command);
      if ($stream) {
        stream_set_blocking($stream, true);
        stream_set_timeout($stream, 10);
        $result = trim((string)stream_get_contents($stream));
        $cacheOk = $result === 'VBOT_OK';
        if ($result === 'VBOT_OWNER') {
          $cacheMessage = 'Tài khoản SSH trong Cấu Hình phải là tài khoản sở hữu thư mục VBot.';
        } elseif ($result === 'VBOT_PERMISSIONS') {
          $cacheMessage = 'Thư mục __pycache__ thuộc tài khoản khác và SSH không có sudo không mật khẩu để tự sửa quyền.';
        }
        fclose($stream);
      }
    }
  } else {
    $cacheOk = true;
    foreach ($all ? (@scandir($directory) ?: []) : [$file] as $entry) {
      if (!preg_match($cachePattern, $entry)) continue;
      $path = $directory.'/'.$entry;
      if (is_file($path) && !is_link($path) && !@unlink($path) && is_file($path)) $cacheOk = false;
    }
  }
  if ($cacheMessage === '') {
    $cacheMessage = $cacheOk ? 'Đã dọn tệp cache Python.' : 'Không thể xóa cache Python. Kiểm tra tài khoản SSH và quyền thư mục __pycache__.';
  }
}

// Hàm chuyển đổi kích thước file sang KB, MB, GB
function formatSizeUnits($bytes)
{
  if ($bytes >= 1073741824) {
    $bytes = number_format($bytes / 1073741824, 2) . ' GB';
  } elseif ($bytes >= 1048576) {
    $bytes = number_format($bytes / 1048576, 2) . ' MB';
  } elseif ($bytes >= 1024) {
    $bytes = number_format($bytes / 1024, 2) . ' KB';
  } elseif ($bytes > 1) {
    $bytes = $bytes . ' bytes';
  } elseif ($bytes == 1) {
    $bytes = $bytes . ' byte';
  } else {
    $bytes = '0 bytes';
  }

  return $bytes;
}
?>
<!DOCTYPE html>
<html lang="vi">
<?php
include 'html_head.php';
?>

<body>
  <!-- ======= Header ======= -->
  <?php
  include 'html_header_bar.php';
  ?>
  <!-- End Header -->
  <!-- ======= Sidebar ======= -->
  <?php
  include 'html_sidebar.php';
  ?>
  <!-- End Sidebar-->
  <main id="main" class="main">
    <div class="pagetitle">
      <h1>Logs __pycache__</h1>
      <nav>
        <ol class="breadcrumb">
          <li class="breadcrumb-item"><a href="index.php">Trang chủ</a></li>
          <li class="breadcrumb-item active">__pycache__</li>
        </ol>
      </nav>
    </div>
    <!-- End Page Title -->
    <section class="section">
      <div class="row">
        <div class="col-lg-12">
          <div class="card">
            <div class="card-body">
              <h5 class="card-title">Bảng dữ liệu Logs __pycache__</h5>
              <!-- Table with stripped rows -->
              <?php
              if ($cacheMessage !== '') {
                echo '<div class="alert alert-'.($cacheOk ? 'success' : 'danger').'">'.htmlspecialchars($cacheMessage, ENT_QUOTES, 'UTF-8').'</div>';
              }
              if (is_dir($directory) && !is_link($directory) && is_readable($directory)) {


                echo '<table class="table datatable">
                  <thead>
                  <tr>
                  <th>STT</th>
                  <th>Tên</th>
                  <th>Thời Gian Tạo</th>
                  <th>Kích Thước</th>
                  <th>Hành Động</th>
                  </tr>
                  </thead>
                  <tbody>';
                // Mở thư mục và đọc các file
                $files = (scandir($directory) ?: []);
                $i = 0;
                $size_all = 0;
                // Lọc bỏ các thư mục đặc biệt '.' và '..'
                $files = array_diff($files, array('.', '..'));
                // Hiển thị từng tệp dưới dạng dòng trong bảng
                foreach ($files as $file) {
                  $filePath = $directory . '/' . $file;
                  if (!preg_match($cachePattern, $file) || !is_file($filePath) || is_link($filePath)) continue;
                  // Lấy kích thước file
                  $size = formatSizeUnits(filesize($filePath));
                  // Lấy thời gian tạo file và định dạng lại
                  $date = date("d-m-Y H:i:s", filemtime($filePath));
                  $i++;
                  $size_all += filesize($filePath);
                  echo "<tr>
                  					<td>$i</td>
                                      <td>$file</td>
                                      <td>$date</td>
                                      <td>$size</td>
                                      <td>
                  				<button type=\"submit\" form=\"pycache-delete-form\" name=\"delete_cache_file\" value=\"$file\" class=\"btn btn-danger\" title=\"Xóa file: $file\"><i class=\"bi bi-trash\"></i></button>
                  					<button type=\"button\" class=\"btn btn-success\" title=\"Tải xuống file: $file\" onclick=\"downloadFile('$filePath')\"><i class=\"bi bi-download\"></i></button>
                  					</td>
                                    </tr>";
                }
                echo '</tbody>
                        </table>
                        <form id="pycache-delete-form" method="post" action="">
                            <input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['vbot_csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') . '">
                            <center>
                                <button type="submit" onclick="loading(\'show\')" name="delete_all_file" class="btn btn-danger rounded-pill">
                                    Xóa tất cả dữ liệu: ' . $i . ' Tệp, ' . formatSizeUnits($size_all) . '
                                </button>
                            </center>
                        </form>';
              } else {
                echo "- Không có dữ liệu cho Logs <b>__pycache__</b>";
              }
              ?>
            </div>
          </div>
        </div>
      </div>
    </section>
  </main>
  <!-- End #main -->
  <!-- End #main -->
  <!-- ======= Footer ======= -->
  <?php
  include 'html_footer.php';
  ?>
  <!-- End Footer -->
  <a href="#" class="back-to-top d-flex align-items-center justify-content-center"><i class="bi bi-arrow-up-short"></i></a>
  <!-- Nghe thử file âm thanh -->
  <!-- <audio id="audioPlayer" style="display: none;" controls></audio> -->
  <!-- Template Main JS File -->
  <?php
  include 'html_js.php';
  ?>
</body>

</html>
