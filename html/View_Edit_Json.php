<?php
#Code By: Vũ Tuyển
#Designed by: BootstrapMade
#GitHub VBot: https://github.com/marion001/VBot_Offline.git
#Facebook Group: https://www.facebook.com/groups/1148385343358824
#Facebook: https://www.facebook.com/TWFyaW9uMDAx
#Email: VBot.Assistant@gmail.com

include 'Configuration.php';
require_once __DIR__.'/includes/php_ajax/Api_Helpers.php';

if ($Config['contact_info']['user_login']['active']) {
  session_start();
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

if (isset($_POST['file_path']) && isset($_POST['code'])) {
  $allowedJsonRoots = vbotApiAllowedRoots([$VBot_Offline, $directory_path]);
  $file_path = vbotApiResolveExistingPath($_POST['file_path'], $allowedJsonRoots, 'file');
  $json_code = $_POST['code'];
  // Nếu file_path trống thì bỏ qua xử lý
  if ($file_path === false || strtolower(pathinfo($file_path, PATHINFO_EXTENSION)) !== 'json' || vbotApiIsSensitiveFilePath($file_path)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Chỉ được sửa file JSON không nhạy cảm bên trong thư mục VBot.']);
    exit;
  }
  // Kiểm tra JSON có hợp lệ không
  json_decode($json_code);
  if (json_last_error() !== JSON_ERROR_NONE) {
    echo json_encode(["success" => false, "message" => "JSON không hợp lệ."]);
    exit;
  }
  if (vbotAtomicWriteFile($file_path, $json_code, 'JSON Editor '.basename($file_path))) {
    echo json_encode(["success" => true, "message" => "Đã lưu file thành công: " . basename($file_path)]);
  } else {
    echo json_encode(["success" => false, "message" => "Không thể ghi vào file:" . basename($file_path)]);
  }
  exit;
}
?>

<!DOCTYPE html>
<html lang="vi">
<?php
include 'html_head.php';
?>

<head>
  <!-- Thêm CSS của Prism -->
  <link rel="stylesheet" href="assets/vendor/prism/prism-tomorrow.min.css?v=<?php echo $Cache_UI_Ver; ?>">
  <link rel="stylesheet" href="assets/vendor/codemirror/codemirror.min.css?v=<?php echo $Cache_UI_Ver; ?>">
  <link rel="stylesheet" href="assets/vendor/codemirror/dracula.min.css?v=<?php echo $Cache_UI_Ver; ?>">
  <style>
    .editor {
      width: 100% !important;
      margin: 10px auto;
      box-sizing: border-box;
    }

    .output {
      width: 100%;
      margin-top: 10px;
      padding: 10px;
      max-height: 90%;
      overflow-y: auto;
      border: 1px solid #ddd;
      background: #000;
      color: #00ff00;
      box-sizing: border-box;
      border-radius: 10px;
    }
  </style>
</head>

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
      <h1>Đọc, Chỉnh Sửa File JSON</h1>
      <nav>
        <ol class="breadcrumb">
          <li class="breadcrumb-item" onclick="loading('show')"><a href="index.php">Trang Chủ</a></li>
          <li class="breadcrumb-item">Chỉnh sửa JSON</li>
        </ol>
      </nav>
    </div><!-- End Page Title -->
    <section class="section">
      <div class="row" style="width: 100%;">
        <div style="width: 100%;">
<select class="form-select border-success" id="file_selector">
    <option value="" selected>Chọn File JSON Cần Sửa, Đọc</option>
    <?php
    $excludeDirs  = ['vendor', '.git', 'node_modules']; // các thư mục muốn bỏ qua
    $excludeFiles = ['composer.json', 'ignore.json'];  // các file muốn bỏ qua
    //Hàm đệ quy lấy tất cả file JSON, loại trừ theo mảng
    function getJsonFiles($dir, $excludeDirs = [], $excludeFiles = []) {
        $files = [];
        $items = (scandir($dir) ?: []);
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') continue;
            $path = $dir . DIRECTORY_SEPARATOR . $item;
            //Loại trừ thư mục
            if (is_dir($path) && in_array(strtolower($item), array_map('strtolower', $excludeDirs))) {
                continue;
            }
            if (is_dir($path)) {
                //Đệ quy vào thư mục con
                $files = array_merge($files, getJsonFiles($path, $excludeDirs, $excludeFiles));
            } elseif (is_file($path)
                && pathinfo($path, PATHINFO_EXTENSION) === 'json'
                && !in_array(strtolower($item), array_map('strtolower', $excludeFiles))) {
                $files[] = $path;
            }
        }
        return $files;
    }
    $jsonFiles = getJsonFiles($VBot_Offline, $excludeDirs, $excludeFiles);
    foreach ($jsonFiles as $file) {
        $relativePath = str_replace($VBot_Offline, '', $file);
        echo '<option value="' . htmlspecialchars($file, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars(ltrim($relativePath, DIRECTORY_SEPARATOR), ENT_QUOTES, 'UTF-8') . '</option>';
    }
    ?>
</select>
          <div class="editor" id="editor"></div>
        </div>
      </div>
      <center>
        <button class="btn btn-primary rounded-pill" id="save_btn_json_file" title="Lưu dữ liệu"><i class="bi bi-save2"></i> Lưu file</button>
        <button class="btn btn-warning rounded-pill" title="Tải Xuống" onclick="downloadFile_View_Edit_Json()"><i class="bi bi-download"></i> Tải Xuống</button>
      </center>
    </section>
  </main>
  <!-- ======= Footer ======= -->
  <?php
  include 'html_footer.php';
  ?>
  <!-- End Footer -->
  <a href="#" class="back-to-top d-flex align-items-center justify-content-center"><i class="bi bi-arrow-up-short"></i></a>
  <script src="assets/vendor/codemirror/codemirror.min.js?v=<?php echo $Cache_UI_Ver; ?>"></script>
  <script src="assets/vendor/codemirror/javascript.min.js?v=<?php echo $Cache_UI_Ver; ?>"></script>
  <script src="assets/vendor/prism/prism.min.js?v=<?php echo $Cache_UI_Ver; ?>"></script>
  <script>
    var currentFile = document.getElementById("file_selector").value;
    var editor = CodeMirror(document.getElementById("editor"), {
      mode: "application/json", // Cú pháp JSON 
      theme: "dracula", // Theme của CodeMirror
      lineNumbers: true, // Hiển thị số dòng
      matchBrackets: true, // Giao diện gợi ý khi chọn dấu ngoặc
      indentUnit: 2, // Thụt lề 2 ký tự
      tabSize: 2, // Kích thước tab là 2 ký tự
    });
    // Hàm tải nội dung JSON
    function loadJsonFile(filePath) {
      loading('show');
      if (!filePath || filePath.trim() === "") {
        editor.setValue("");
        loading('hide');
        return;
      }
      editor.setSize("100%", "70vh");
      var xhr = vbotCreateXhr();
      xhr.open("GET", "includes/php_ajax/Show_file_path.php?read_file_path&file=" + encodeURIComponent(filePath), true);
      xhr.onreadystatechange = function() {
        if (xhr.readyState === 4) {
          if (xhr.status === 200) {
            try {
              var json = JSON.parse(xhr.responseText);
              if (!json.success || json.data === null || typeof json.data === 'undefined') {
                editor.setValue("");
                loading('hide');
                show_message(json.message || 'Không có dữ liệu');
                return;
              }
              editor.setValue(JSON.stringify(json.data, null, 4));
              loading('hide');
              //showMessagePHP('Đã tải nội dung File JSON', 5);
            } catch (e) {
              loading('hide');
              show_message('Định dạng JSON lỗi, không hợp lệ:<br/>' + e.message);
            }
          } else {
            loading('hide');
            try {
              var errorResponse = JSON.parse(xhr.responseText);
              show_message(errorResponse.message || 'Không thể tải nội dung file JSON');
            } catch (e) {
              show_message('Không thể tải nội dung file JSON');
            }
          }
        }
      };
      xhr.send();
    }
    // Thay đổi file khi chọn
    document.getElementById("file_selector").addEventListener("change", function() {
      currentFile = this.value;
      loadJsonFile(currentFile);
    });
    // Lưu nội dung JSON khi nhấn nút
    document.getElementById("save_btn_json_file").onclick = function() {
      loading('show');
      if (!currentFile) {
        show_message('Không tìm thấy File JSON được chọn để lưu dữ liệu');
        loading('hide');
        return;
      }
      var content = editor.getValue();
      try {
        // kiểm tra json hợp lệ trước khi lưu
        var parsed = JSON.parse(content);
      } catch (e) {
        loading('hide');
        show_message('Có lỗi trong cấu trúc, cú pháp JSON được chỉnh sửa:<br/><font color=red>' + e.message + '</font>');
        return;
      }
      var xhr = vbotCreateXhr();
      xhr.open("POST", window.location.href, true);
      xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
      xhr.setRequestHeader("X-CSRF-Token", window.VBOT_CSRF_TOKEN || "");
      var body = "file_path=" + encodeURIComponent(currentFile) + "&save_code=true&code=" + encodeURIComponent(JSON.stringify(parsed, null, 4));
      xhr.onreadystatechange = function() {
        if (xhr.readyState === 4) {
          try {
            var res = JSON.parse(xhr.responseText);
            if (res.success) {
              loading('hide');
              showMessagePHP(res.message);
            } else {
              loading('hide');
              show_message(res.message);
            }
          } catch (e) {
            loading('hide');
            show_message('Lỗi phản hồi từ máy chủ');
          }
        }
      };
      xhr.send(body);
    };

    //Tải xuống File Json
    function downloadFile_View_Edit_Json() {
      const fileSelector = document.getElementById("file_selector");
      const selectedFile = fileSelector.value;
      if (!selectedFile) {
        show_message('Không có File nào được chọn để tải xuống');
        return;
      }
      downloadFile(selectedFile);
    }
  </script>

  <!-- Template Main JS File -->
  <?php
  include 'html_js.php';
  ?>

</body>

</html>
