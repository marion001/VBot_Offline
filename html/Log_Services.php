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

<body>
  <?php
  include 'html_header_bar.php';
  include 'html_sidebar.php';
  ?>
  <main id="main" class="main">
    <div class="pagetitle">
      <h1>Logs Service VBot</h1>
      <nav>
        <ol class="breadcrumb">
          <li class="breadcrumb-item" onclick="loading('show')"><a href="index.php">Trang Chủ</a></li>
          <li class="breadcrumb-item active">Logs Service VBot</li>
        </ol>
      </nav>
    </div>
    <section class="section">
      <div class="row">
        <div class="card">
          <div class="card-body">
            <br />
            <center>
              <?php
              $logDirectory = $VBot_Offline . 'resource/log';
              $logFiles = (glob($logDirectory . '/*.log') ?: []);
              if (!empty($logFiles)) {
                echo '<div class="input-group">';
                echo '<select class="form-select border-success" name="logFileSelect" id="logFileSelect">';
                echo '<option value="">-- Chọn một file log --</option>';
				foreach ($logFiles as $file) {
					$fileName = basename($file);
					$selected = ($fileName === 'Vbot_error.log') ? ' selected' : '';
					echo '<option value="' . htmlspecialchars($file) . '"' . $selected . '>' 
						. htmlspecialchars($fileName) . 
						'</option>';
				}
                echo '</select><button class="btn btn-success border-success" type="button" name="select_log_file_red" id="select_log_file_red"><i class="bi bi-eye"></i> Xem</button>';
				echo '<button class="btn btn-warning border-success" type="button" name="select_log_download" id="select_log_download" onclick="select_download_logs()"><i class="bi bi-download"></i></button>';
				echo '<button class="btn btn-danger border-success" type="button" onclick="delete_logs()"><i class="bi bi-trash"></i> Xóa Logs</button></div>';
                echo '<br/><textarea class="form-control border-success text-info bg-dark" name="logsOutput" id="logsOutput" rows="17" readonly></textarea>';
              } else {
                echo '<p>Chưa Có File Log Nào Được Sinh Ra</p>';
              }
              ?>
            </center>
          </div>
        </div>
      </div>
    </section>
  </main>
  <?php
  include 'html_footer.php';
  ?>
  <a href="#" class="back-to-top d-flex align-items-center justify-content-center"><i class="bi bi-arrow-up-short"></i></a>
<script>
  //Hàm xử lý load log file
  function loadLogFile() {
    var selectedFile = document.getElementById('logFileSelect').value;
    if (selectedFile) {
      var fileName = selectedFile.split('/').pop();
      var xhr = vbotCreateXhr();
      xhr.open('GET', 'includes/php_ajax/Show_file_path.php?read_file_path&file=' + encodeURIComponent(selectedFile), true);
      xhr.onload = function() {
        if (xhr.status === 200) {
          var response = JSON.parse(xhr.responseText);
          if (response.success) {
            showMessagePHP("Đã tải dữ liệu log", 3);
            if (response.data.trim() !== "") {
              document.getElementById('logsOutput').value = response.data;
            } else {
              document.getElementById('logsOutput').value = 'Không có dữ liệu trong file log: ' + fileName;
            }
          }
        } else {
          document.getElementById('logsOutput').value = 'Không thể tải dữ liệu từ server.';
        }
      };
      xhr.send();
    } else {
      document.getElementById('logsOutput').value = 'Vui lòng chọn file Logs để xem';
      show_message('Vui lòng chọn file Logs để xem');
    }
  }
  // Gán event click cho button
  var selectLogBtn = document.getElementById('select_log_file_red');
  if (selectLogBtn) {
    selectLogBtn.addEventListener('click', loadLogFile);
  }
  // Hàm xóa logs
  function delete_logs() {
    var selectElement = document.getElementById('logFileSelect');
    var selectedValue = selectElement.value;
    if (!selectedValue) {
      show_message('Vui Lòng Chọn File Logs để xóa dữ liệu');
      return;
    }
    var xhr = vbotCreateXhr();
    var url = "includes/php_ajax/Show_file_path.php";
    xhr.open("POST", url);
    xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded; charset=UTF-8");
    xhr.setRequestHeader("X-CSRF-Token", window.VBOT_CSRF_TOKEN || "");
    xhr.onreadystatechange = function() {
      if (xhr.readyState === 4 && xhr.status === 200) {
        try {
          var response = JSON.parse(xhr.responseText);
          if (response.success) {
            showMessagePHP(response.message, 3);
          } else {
            showMessagePHP(response.message, 3);
          }
          loadLogFile();
        } catch (e) {
          show_message('Lỗi khi phân tích JSON!' + e);
        }
      }
    };
    xhr.send("empty_the_file=1&file_path=" + encodeURIComponent(selectedValue));
  }

  //Tải file Logs được chọn
function select_download_logs() {
    const selectElement = document.getElementById("logFileSelect");
    if (!selectElement) {
		show_message("Không tìm thấy phần tử có id: #logFileSelect");
        return;
    }
    const value = selectElement.value;
	const text = selectElement.options[selectElement.selectedIndex]?.text;
    if (value && value !== "None") {
        downloadFile(value);
		showMessagePHP('Đã thao tác tải xuống tệp: '+text, 3);
    } else {
		show_message("Giá trị chọn không hợp lệ: " +value);
    }
}
</script>

  <?php
  include 'html_js.php';
  ?>
</body>

</html>
