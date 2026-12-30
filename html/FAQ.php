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
// Fixed download names only; reuse the FAQ login check above.
if (isset($_GET['audio_native_download'])) {
  $audioNativeRoot = dirname(__DIR__);
  $isArm64Host = in_array(strtolower(php_uname('m')), ['aarch64', 'arm64'], true);
  $audioZipName = $isArm64Host ? 'vbot_audio_runtime_arm64_py311.zip' : 'vbot_audio_runtime_armhf_py39.zip';
  if (!is_file($audioNativeRoot . '/resource/vbot_aec3/' . $audioZipName) && is_file($audioNativeRoot . '/resource/vbot_aec3/vbot_audio_runtime_armhf_py39.zip')) {
    $audioZipName = 'vbot_audio_runtime_armhf_py39.zip';
  }
  $audioNativeFiles = [
    'zip' => [$audioNativeRoot . '/resource/vbot_aec3/' . $audioZipName, 'application/zip'],
    'checksum' => [$audioNativeRoot . '/resource/vbot_aec3/' . $audioZipName . '.sha256', 'text/plain; charset=utf-8'],
    'manual' => [$audioNativeRoot . '/resource/tools/README_INSTALL_WEBRTC21_PJSIP_MANUAL.md', 'text/plain; charset=utf-8'],
    'prebuilt' => [$audioNativeRoot . '/resource/tools/README_INSTALL_WEBRTC21_PJSIP_PREBUILT.md', 'text/plain; charset=utf-8'],
    'mww_colab_ipynb' => [$audioNativeRoot . '/resource/microwakeword/train_vietnamese_colab.ipynb', 'application/x-ipynb+json; charset=utf-8'],
  ];
  $audioNativeKey = $_GET['audio_native_download'];
  if (!is_string($audioNativeKey) || !isset($audioNativeFiles[$audioNativeKey])) {
    http_response_code(404);
    exit('Không tìm thấy tài liệu hoặc gói thư viện.');
  }
  [$audioNativeFile, $audioNativeType] = $audioNativeFiles[$audioNativeKey];
  if (!is_file($audioNativeFile) || !is_readable($audioNativeFile)) {
    http_response_code(404);
    exit('File chưa có trong bản cài này.');
  }
  if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
  header('Content-Type: ' . $audioNativeType);
  header('Content-Disposition: attachment; filename="' . basename($audioNativeFile) . '"');
  header('Content-Length: ' . filesize($audioNativeFile));
  header('X-Content-Type-Options: nosniff');
  readfile($audioNativeFile);
  exit;
}
?>
<!DOCTYPE html>
<html lang="vi">
<?php
include 'html_head.php';
?>
<style>
        .code-block, .output-block {
            font-family: 'JetBrains Mono', Consolas, monospace;
            font-size: 0.94rem;
        }
        .cmd { color: #28a745; font-weight: 500; }
        .path { color: #dc3545; }
        .faq-search-toolbar {
            position: sticky;
            top: 65px;
            z-index: 20;
            padding: 12px;
            margin-bottom: 16px;
            border: 1px solid rgba(13, 110, 253, 0.25);
            border-radius: 10px;
            background: rgba(248, 249, 250, 0.96);
            backdrop-filter: blur(5px);
        }
        .faq-search-results {
            position: absolute;
            top: calc(100% + 4px);
            right: 0;
            left: 0;
            z-index: 1050;
            max-height: 320px;
            overflow-y: auto;
        }
        [data-theme="dark"] .faq-search-toolbar {
            background: rgba(33, 37, 41, 0.96);
        }
        .faq-search-results .list-group-item {
            cursor: pointer;
        }
        .faq-search-result-title {
            font-weight: 600;
        }
        .faq-search-result-preview {
            display: block;
            margin-top: 2px;
            overflow: hidden;
            color: var(--bs-secondary-color);
            font-size: .82rem;
            line-height: 1.35;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .faq-search-hidden {
            display: none !important;
        }
        .faq-search-focus {
            outline: 2px solid rgba(13, 110, 253, .55);
            outline-offset: 3px;
            border-radius: .5rem;
        }
    </style>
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
      <h1>Hướng dẫn, Hỗ Trợ</h1>
      <nav>
        <ol class="breadcrumb">
          <li class="breadcrumb-item" onclick="loading('show')"><a href="index.php">Trang chủ</a></li>
          <li class="breadcrumb-item active">FAQ</li>
        </ol>
      </nav>
    </div>
    <!-- End Page Title -->
    <section class="section">
      <div class="faq-search-toolbar" aria-label="Tìm kiếm nhanh nội dung FAQ">
        <div class="row g-2 align-items-center">
          <div class="col-12 col-md">
            <span id="faq-search-status" class="small text-muted d-block mb-1" aria-live="polite">Nhập nội dung để tìm kiếm nhanh</span>
            <div class="position-relative">
              <div class="input-group">
                <span class="input-group-text border-primary"><i class="bi bi-search text-primary"></i></span>
                <input type="search" id="faq-quick-search" class="form-control border-primary" placeholder="Tìm hướng dẫn, lỗi, lệnh hoặc nội dung FAQ..." autocomplete="off">
                <button type="button" id="faq-search-clear" class="btn btn-outline-secondary" title="Xóa nội dung tìm kiếm" aria-label="Xóa nội dung tìm kiếm">
                  <i class="bi bi-x-lg"></i>
                </button>
              </div>
              <div id="faq-search-results" class="list-group faq-search-results d-none" role="listbox" aria-label="Kết quả tìm kiếm FAQ"></div>
            </div>
          </div>
        </div>
      </div>
              <div class="alert alert-success" role="alert">
                Link Tải Xuống IMG: <a href="https://drive.google.com/drive/folders/1rB3P8rev2byxgRsXS7mAdkKRj7j0M4xZ" target="_blank">https://drive.google.com/drive/folders/1rB3P8rev2byxgRsXS7mAdkKRj7j0M4xZ</a>
<hr/>Hướng Dẫn Flash Chương Trình Vào Thẻ Nhớ: <a href="https://docs.google.com/document/d/1hCE1206JfP0bvoL7BKOAPvLkTM5JrrfS/edit" target="_blank">https://docs.google.com/document/d/1hCE1206JfP0bvoL7BKOAPvLkTM5JrrfS</a>
<hr/>Hướng Dẫn Tháo Lắp Mạch VBot AIO: <a href="https://docs.google.com/document/d/1X_xGqGQt0HfPNDXM6c_joUwHxwr-mGiS/edit" target="_blank">https://docs.google.com/document/d/1X_xGqGQt0HfPNDXM6c_joUwHxwr-mGiS</a>
<hr/>Hướng Dẫn Cấu Hình Ban Đầu: <a href="https://docs.google.com/document/d/1Dc0OvvrF0cLz5gsKXaaSCFvK7AUqY75M/edit" target="_blank">https://docs.google.com/document/d/1Dc0OvvrF0cLz5gsKXaaSCFvK7AUqY75M</a>
              </div>
      <div class="row">
        <div id="accordion">
          <div class="card accordion" id="faq-client-groups">
            <div class="card-body">
              <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqClientGroups" aria-expanded="false" aria-controls="faqClientGroups">VBot Client · Nhóm loa, chuyển nhạc và thông báo</h5>
              <div class="collapse" id="faqClientGroups">
                <p>Trong Config.php, gán tên phòng riêng cho mỗi loa. Vào VBot Client, chọn loa nguồn đang phát rồi bấm Chuyển nhạc tới đây trên loa đích đang rảnh. Thanh âm lượng của từng thẻ chỉ điều khiển loa đó. Số liệu Wi-Fi, bộ nhớ và tiến trình tùy phiên bản client. Thẻ mất kết nối được giữ tối đa 5 phút khi còn nhận danh sách từ máy chủ.</p><ul><li>“Phòng nào đang phát nhạc?” liệt kê loa đang phát.</li><li>“Mang nhạc theo tôi sang phòng ngủ” cần đúng một nguồn nhạc VBot.</li><li>“Mở nhạc ở tất cả các phòng” phát cùng bài từ đầu trên các loa rảnh, không đồng bộ thời gian.</li><li>“Giảm âm lượng tất cả các loa một nửa” tính riêng theo mức hiện tại từng loa.</li><li>“Tắt tất cả loa trừ phòng ngủ” dừng phát nhạc, vẫn giữ nguồn điện.</li><li>“Hẹn 30 phút nữa tắt nhạc toàn nhà” nhận từ 1 đến 1440 phút. Lịch mất khi kết nối bị ngắt hoặc máy chủ khởi động lại. Nói “Hủy hẹn tắt nhạc toàn nhà” để hủy.</li></ul>
                <ol>
                  <li>Trỏ từng client tới địa chỉ máy chủ VBot và cổng WebSocket đã cấu hình (mặc định 5003). Bật phát nhạc trên client.</li>
                  <li>Vào <a href="Config.php#speaker-groups-settings">Gán phòng và nhóm loa</a>, lấy danh sách, đặt tên phòng riêng, thêm nhóm và chọn thành viên. Lưu rồi khởi động lại VBot.</li>
                  <li>Mở <a href="VBot_Client.php">VBot Client</a>. Chọn nơi nhận trước khi chỉnh âm lượng hoặc gửi thông báo tối đa 400 ký tự. Thử với âm lượng thấp.</li>
                  <li>Chọn loa đang phát và một loa đích đang rảnh rồi bấm chuyển bài. Vị trí có thể lệch vài giây. ESP32 cần FFmpeg trên máy chủ và bài nội bộ để phát tiếp. Nguồn không hỗ trợ sẽ phát từ đầu.</li>
                </ol>
                <p>Thử nói “Loa nào đang phát nhạc?”, “Tắt nhạc tầng một”, “Thông báo riêng cho phòng ngủ rằng đến giờ đi học” hoặc “Chuyển nhạc từ phòng khách sang phòng ngủ”.</p>
                <p>Thông báo trên nền nhạc cần client mới. ESP32-S3 dùng PSRAM, cần truy cập HTTP tới máy chủ và hỗ trợ đoạn đọc tối đa 45 giây. R1 hạ nhạc nền xuống 25% và tự khôi phục. Client cũ đang phát sẽ được bỏ qua. Mức phần cứng của Android có thể khác phần trăm đã đặt.</p>
                <p>Nếu chưa có trạng thái, kiểm tra kết nối WebSocket, API và phiên đăng nhập WebUI. Dòng đã nhận lệnh chỉ xác nhận client tiếp nhận yêu cầu.</p>
              </div>
            </div>
          </div>
              <div class="card accordion mb-3" id="television">
                <div class="card-body">
                  <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_television" aria-expanded="false" aria-controls="collapse_television">VBot Smart TV · Cài đặt và điều khiển</h5>
                  <div id="collapse_television" class="accordion-collapse collapse">
                <ol>
                  <li>Đặt TV và loa trong cùng mạng LAN. Bật điều khiển từ xa trên TV. Trong <a href="Config.php#accordion_television">Cấu hình</a>, bật Television, lưu và khởi động lại VBot.</li>
                  <li>Qua SSH bằng tài khoản chạy VBot, kiểm tra thư viện bằng <code>bash ~/VBot_Offline/resource/television/install_television.sh --check</code>. Thay <code>--check</code> bằng <code>android_tv</code>, <code>lg_webos</code>, <code>samsung</code>, <code>google_cast</code> hoặc <code>discovery</code> để cài riêng khi thiếu.</li>
                  <li>Vào <a href="Television.php">VBot Smart TV</a>, chọn Quét TV hoặc thêm IP. Xác nhận đúng thiết bị, đặt tên “Tivi phòng ngủ”, thêm tên khác nếu cần và lưu. Một TV có thể chọn nhiều giao thức.</li>
                  <li>Chọn TV và từng giao thức để ghép đôi. Android TV cần nhập mã khi VBot đang chạy. LG và Samsung cần chấp nhận trên TV. Sony cần bật IP Control và nhập PSK. Cast và DLNA không dùng nút ghép đôi.</li>
                  <li>Thử trạng thái và điều khiển. Để tìm theo tên, thiết lập khóa YouTube trong VBot. Ví dụ “Mở nhạc trẻ remix lên tivi phòng ngủ”. Đã gửi lệnh chưa đảm bảo TV đã phát.</li>
                </ol>
                <p>Nếu VBot dừng, WebUI dùng SSH nội bộ chạy CLI. Ghép đôi Android TV và hẹn giờ cần VBot đang chạy.</p>
                <h6 class="fw-bold">Kịch bản, lịch, nút nhấn và remote IR</h6>
                <p>Bật API VBot để tải tên từng TV. Trong danh sách thao tác VBot, tìm “TV mặc định” hoặc chọn TV theo phòng và tên. TV mặc định dùng thiết bị trong Config, hoặc TV duy nhất đã lưu. Chọn TV cụ thể để giữ đúng thiết bị khi thay đổi mặc định.</p>
                <p>Ví dụ tạo kịch bản “Xem phim” gồm bật TV, chờ TV khởi động rồi mở Netflix. Gán kịch bản cho nút nhấn hoặc phím IR đã học. Tránh gán một phím thu IR trùng tín hiệu dự phòng mà Hub phát lại.</p>
                <h6 class="fw-bold">HTTP API và MQTT</h6>
                <p>Gửi POST JSON tới <code>/television</code> trên cổng API của loa. Từ máy khác cần bật xác thực API và gửi header <code>VBot-API-Key</code>. Với MQTT, gửi cùng JSON đến <code>&lt;client_name&gt;/script/television/set</code>, đọc phản hồi tại <code>&lt;client_name&gt;/script/television/state</code>. Tắt Retain. Mỗi lần chỉ gửi một dòng JSON dưới đây.</p>
                <pre class="bg-dark text-light p-3 rounded"><code>{"action":"list","request_id":"tv-01"}
{"action":"control","target":"tivi phòng khách","command":"status","request_id":"tv-02"}
{"action":"control","id":"THAY_ID_TV","command":"open_app","value":"netflix"}
{"action":"control","target":"tivi phòng khách","command":"youtube","value":"phim tài liệu"}
{"action":"control","target":"tivi phòng khách","command":"set_volume","value":25}
{"action":"control","target":"tivi phòng khách","command":"sleep","value":30}
{"action":"control","target":"tivi phòng khách","command":"sleep","value":0}</code></pre>
                <p>Dùng <code>id</code> từ lệnh list hoặc <code>target</code> theo tên. <code>request_id</code> chỉ dùng đối chiếu phản hồi. Hẹn giờ tính bằng phút, 0 là hủy. Kiểm tra trạng thái trước khi gửi lại nếu mất phản hồi.</p>
                  </div>
                </div>
              </div>
              <div class="card accordion mb-3 border-success" id="install-respeaker-lite">
                <div class="card-body">
                  <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_respeaker_lite" aria-expanded="false" aria-controls="collapse_respeaker_lite">
                    Cài đặt ReSpeaker Lite USB Microphone trên Raspberry Pi và Armbian
                  </h5>
                  <div id="collapse_respeaker_lite" class="accordion-collapse collapse">
                    <p>Cắm một ReSpeaker Lite vào cổng USB dữ liệu. Chạy <code>lsusb</code> qua SSH và kiểm tra mã <code>2886:0019</code>.</p>
                    <p><strong>1. Cài và kiểm tra</strong> bằng tài khoản chạy VBot. Bộ cài tự cài <code>alsa-utils</code> nếu thiếu, chỉ thêm tệp riêng trong <code>/etc/alsa/conf.d/</code> và giữ nguyên cấu hình ALSA cũ.</p>
                    <pre class="bg-light border rounded p-3"><code>cd ~/VBot_Offline/resource/respeaker_lite
sudo bash install_respeaker_lite.sh --install
bash install_respeaker_lite.sh --verify</code></pre>
                    <p>Nếu thiếu mixer do mic hoặc loa đang bận, dừng ứng dụng đang dùng thiết bị rồi chạy lại hai lệnh cài và kiểm tra.</p>
                    <p><strong>2. Chọn thiết bị</strong> trong <a href="Config.php">Cấu hình</a>. Tải lại trang, chọn <strong>ReSpeaker Lite • ALSA Mixer (Khuyên dùng)</strong> ở Thiết bị thu âm (mic). VBot sẽ bỏ qua ID Mic. Nếu muốn dùng cả loa Lite, chọn cùng mục ở Thiết bị phát (loa). Bạn có thể giữ loa hiện tại. Lưu và khởi động lại VBot.</p>
                    <p><strong>3. Gỡ khi cần.</strong> Chuyển mic và loa sang thiết bị khác, lưu và khởi động lại VBot trước khi chạy lệnh sau. Bộ gỡ giữ nguyên tệp nếu phát hiện nội dung đã sửa.</p>
                    <pre class="bg-light border rounded p-3"><code>sudo bash ~/VBot_Offline/resource/respeaker_lite/install_respeaker_lite.sh --remove</code></pre>
                  </div>
                </div>
              </div>
              <div class="card accordion mb-3 border-success" id="install-vbot-one-hub">
                <div class="card-body">
                  <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_install_hub" aria-expanded="false" aria-controls="collapse_install_hub">
                    Cài đặt VBot One Hub - USB trên Raspberry Pi và Armbian
                  </h5>
                  <div id="collapse_install_hub" class="accordion-collapse collapse">
                    <h6 class="fw-bold mt-3">1. Nạp firmware VBot One Hub - USB cho RP2040 bằng BOOTSEL</h6>
                    <p><a class="" href="https://github.com/marion001/RP2040-VBot-One-Hub-USB" target="_blank" rel="noopener noreferrer"><i class="bi bi-github me-1" aria-hidden="true"></i>VBot One Hub trên GitHub</a> · <a href="https://github.com/marion001/RP2040-VBot-One-Hub-USB/blob/main/README.vi.md" target="_blank" rel="noopener noreferrer">Hướng dẫn tiếng Việt, sơ đồ đấu nối và ví dụ Python</a></p>
                    <p>Bo dùng trong hướng dẫn là <strong>RP2040 Type-C 16MB</strong> (bộ nhớ flash 16 MB), có <strong>1 LED RGB WS2812 tích hợp trên mạch</strong> và nối sẵn với <strong>GP23</strong>. Sau khi nạp và kết nối Hub, chọn GP23 trong mục Thử LED để kiểm tra ngay. <strong>GP19</strong> dành cho vòng LED WS2812B ngoài, nếu có.</p>
                    <p>Nếu bo đã chạy đúng firmware, chuyển sang bước 2. Với bo mới, bạn có thể nạp trực tiếp trên máy tính trước khi cắm vào Pi hoặc TV Box.</p>
                    <ol>
                      <li>Mở thư mục <a href="https://github.com/marion001/VBot_Offline/tree/main/resource/vbot_one_hub" target="_blank" rel="noopener">resource/vbot_one_hub trên GitHub</a> hoặc dùng bản VBot đã tải. Tải tệp gốc <code>VBot_Assistant_One_Hub.uf2</code> bằng nút Download raw file. Dùng đúng firmware cho RP2040.</li>
                      <li>Đối chiếu SHA256 với trường <code>sha256</code> trong <code>hub-release.json</code> cùng bản. Trong thư mục đã tải, trên Windows PowerShell chạy <code>Get-FileHash .\VBot_Assistant_One_Hub.uf2 -Algorithm SHA256</code>. Trên Linux chạy <code>sha256sum VBot_Assistant_One_Hub.uf2</code>. Nếu khác mã, dừng nạp và tải lại.</li>
                      <li>Nếu đang nâng cấp, vào <a href="VBot_One_Hub.php">Quản lý VBot One Hub - USB</a> và chọn <strong>Tải bản sao</strong> để lưu cấu hình bo. Dừng thu và phát âm thanh, tháo USB và ngắt nguồn ngoài của bo nếu có.</li>
                      <li>Giữ nút <strong>BOOT hoặc BOOTSEL</strong>, cắm cáp USB dữ liệu vào máy tính rồi thả nút khi thấy ổ <code>RPI-RP2</code>. Nếu chưa thấy ổ, thử lại bằng cáp dữ liệu khác.</li>
                      <li>Chép duy nhất tệp <code>VBot_Assistant_One_Hub.uf2</code> vào thư mục gốc của <code>RPI-RP2</code>. Giữ nguyên tên, không chép ZIP hay Config.json. Không rút cáp trong khi ghi. Ổ tự biến mất khi bo khởi động lại.</li>
                      <li>Chờ máy tính nhận VBot One Hub rồi chuyển bo sang Pi hoặc TV Box, không giữ BOOT. Sau khi cài xong, vào trang quản lý và chọn <strong>So sánh với firmware đi kèm VBot</strong> để đối chiếu phiên bản. Nếu nạp gián đoạn, vào lại BOOTSEL và chép lại tệp đã kiểm tra.</li>
                    </ol>
                    <h6 class="fw-bold mt-3">2. Cài đặt và kết nối Hub với VBot</h6>
                    <p>Cắm một Hub đã nạp firmware bằng cáp USB dữ liệu, không giữ BOOT. Đăng nhập SSH và chạy lệnh sau. Nếu dùng tài khoản khác, sửa cả đường dẫn và tên <code>pi</code> cuối lệnh.</p>
                    <div class="input-group mb-3">
                      <input type="text" class="form-control font-monospace bg-dark text-light code-block" id="faq_cmd_install_hub" value="sudo bash /home/pi/VBot_Offline/resource/vbot_one_hub/install_hub.sh pi" readonly onclick="this.select()">
                      <button class="btn btn-primary" type="button" onclick="(function(btn){var el=document.getElementById('faq_cmd_install_hub');if(!el)return;el.select();el.setSelectionRange(0,99999);var done=function(){var old=btn.innerHTML;btn.innerHTML='<i class=\'bi bi-check-lg\'></i> Đã chép';setTimeout(function(){btn.innerHTML=old;},1800);};if(navigator.clipboard&&window.isSecureContext){navigator.clipboard.writeText(el.value).then(done);}else{document.execCommand('copy');done();}})(this)"><i class="bi bi-clipboard"></i> Sao chép</button>
                    </div>
                    <p>Bộ cài bổ sung gói còn thiếu, quyền nhóm audio và dialout, kiểm tra USB Serial rồi gọi <code>install_vbot_one_hub_speaker.sh</code>. Bộ cài thêm riêng PCM loa và mic còn thiếu trong <code>/etc/alsa/conf.d/</code>. Mic qua mixer có tên <code>VBot One Hub USB Microphone</code>. ID số có thể thay đổi sau khi cài. Cấu hình WM8960, DAC và /etc/asound.conf được giữ nguyên.</p>
                    <p>Đăng nhập lại nếu vừa thêm nhóm. Chạy các lệnh kiểm tra bằng tài khoản VBot.</p>
                    <p><b>Quản lý độc lập khi VBot dừng.</b> Bộ cài bật dịch vụ USB Rust và dịch vụ WebUI nội bộ. Mở <a href="VBot_One_Hub.php">VBot One Hub - USB</a> để xem trạng thái, thử LED, nút và IR ngay cả khi <code>Start.py</code> đã dừng. DOA cần VBot xử lý hai mic. Khi đo mức mic cần có luồng thu đang mở.</p>
                    <pre class="bg-dark text-light p-3 rounded"><code>systemctl is-active vbot-one-hub vbot-one-hub-web
journalctl -u vbot-one-hub -u vbot-one-hub-web -n 30 --no-pager</code></pre>
                    <pre class="bg-dark text-light p-3 rounded"><code>bash ~/VBot_Offline/resource/vbot_one_hub/install_hub.sh --check
lsusb -d cafe:40a3
aplay -l
arecord -l</code></pre>
                    <p>Trong <a href="Config.php">Cấu hình</a>, chọn <b>VBot One Hub - USB • Loa qua ALSA Mixer</b> ở thiết bị phát. Giữ nguyên thiết bị thu nếu dùng mic WM8960. Để dùng hai mic, chọn <b>VBot One Hub - USB • Mic qua ALSA Mixer</b> ở thiết bị thu. VBot sẽ bỏ qua ID Mic khi đã chọn đường thu này. Lưu và khởi động lại VBot. Đổi đầu phát có thể ảnh hưởng ứng dụng dùng ALSA mặc định cùng tài khoản.</p>
                    <p>Chọn riêng kiểu LED, nút nhấn và nguồn IR trong Cấu hình nếu cần. Mở <a href="VBot_One_Hub.php">VBot One Hub - USB</a> để kiểm tra kết nối và thử LED.</p>
                    <p>Nếu gặp <code>Errno 19</code>, kiểm tra cáp, nguồn và kết quả lsusb. Nếu bộ cài trả mã 3, chờ loa rảnh rồi chạy lại lệnh cài. Nếu báo xung đột PCM, kiểm tra tệp được nêu trước khi thay đổi.</p>
                  </div>
                </div>
              </div>
              <div class="card accordion mb-3 border-success" id="fix-verify-audio-webrtc">
                <div class="card-body">
                  <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_fix_verify_audio_webrtc" aria-expanded="false" aria-controls="collapse_fix_verify_audio_webrtc">
                    Tự Động Cài Đặt, Sửa Lỗi &amp; Kiểm Tra Âm Thanh WebRTC 2.1, AEC3, PJSIP &amp; ALSA (I2S / WM8960)
                  </h5>
                  <div id="collapse_fix_verify_audio_webrtc" class="accordion-collapse collapse">
                    <div class="alert alert-success mt-2">
                      <b>Khuyên dùng sau khi Flash OS Image mới hoặc cập nhật chương trình VBot:</b> Công cụ tự động nhận diện loại mạch qua <code>/os_image_created.txt</code> (<b>VBot AIO I2S</b> hoặc <b>VBot AIO WM8960</b>), cài đặt gói thư viện native <code>/home/pi/VBot_AEC3</code>, đồng bộ <code>/etc/asound.conf</code>, đường âm thanh chung <code>vbot_aec_media</code> (AirPlay / Bluetooth / Multiroom), cân chỉnh mức Mixer chống vỡ tiếng clipping ADC, nâng cấp cấu hình WebRTC + AEC3 + PJSIP trong <code>Config.json</code> và kiểm tra đối chiếu toàn diện <b>24 hạng mục</b>.
                    </div>
                    <p class="mb-1"><b>1. Chạy tự động sửa lỗi, đồng bộ và kiểm tra toàn diện (SSH tài khoản <code>pi</code>):</b></p>
                    <div class="input-group mb-3">
                      <input type="text" class="form-control font-monospace bg-dark text-light code-block" id="faq_cmd_fix_audio_webrtc" value="sudo bash /home/pi/VBot_Offline/resource/tools/fix_and_verify_audio_webrtc.sh" readonly onclick="this.select()">
                      <button class="btn btn-primary" type="button" onclick="(function(btn){var el=document.getElementById('faq_cmd_fix_audio_webrtc');if(!el)return;el.select();el.setSelectionRange(0,99999);var done=function(){var old=btn.innerHTML;btn.innerHTML='<i class=\'bi bi-check-lg\'></i> Đã chép';setTimeout(function(){btn.innerHTML=old;},1800);};if(navigator.clipboard&&window.isSecureContext){navigator.clipboard.writeText(el.value).then(done);}else{document.execCommand('copy');done();}})(this)"><i class="bi bi-clipboard"></i> Sao chép</button>
                    </div>
                    <p class="mb-1"><b>2. Chỉ kiểm tra đối chiếu 24 hạng mục (không sửa đổi bất kỳ file nào):</b></p>
                    <pre class="bg-dark text-light p-3 rounded overflow-auto code-block"><code>bash /home/pi/VBot_Offline/resource/tools/fix_and_verify_audio_webrtc.sh --check-only</code></pre>
                    <p class="mb-1"><b>3. Chạy đồng bộ nhưng giữ nguyên mức Gain Mic hiện tại của người dùng:</b></p>
                    <pre class="bg-dark text-light p-3 rounded overflow-auto code-block mb-0"><code>sudo bash /home/pi/VBot_Offline/resource/tools/fix_and_verify_audio_webrtc.sh --keep-mic-gain</code></pre>
                  </div>
                </div>
              </div>

              <?php include __DIR__ . '/includes/FAQAudioNativeSection.php'; ?>
              <?php include __DIR__ . '/includes/FAQBluetoothPANSection.php'; ?>

              <div class="card accordion mb-3" id="internal-ir-setup">
                <div class="card-body">
                  <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_internal_ir_setup" aria-expanded="false" aria-controls="collapse_internal_ir_setup">
                    Hướng dẫn thiết lập IR nội bộ Raspberry Pi
                  </h5>
                  <div id="collapse_internal_ir_setup" class="accordion-collapse collapse">
                    <div class="alert alert-info">
                      Trước tiên hãy chọn GPIO phát/thu và bật chức năng tương ứng tại <b>Cấu hình → IR Nội Bộ Raspberry Pi</b>, sau đó lưu cấu hình.
                    </div>
                    <div class="alert alert-warning">
                      <i class="bi bi-exclamation-triangle"></i> Cần kết nối <b>module phát IR</b> với GPIO TX và <b>module thu IR</b> với GPIO RX trên Raspberry Pi để sử dụng chức năng tương ứng.
                    </div>
                    <p><b>Chạy lần lượt các lệnh sau:</b></p>
                    <pre class="bg-light border rounded p-2"><code>cd /home/pi/VBot_Offline/resource/internal_ir
chmod 0777 install_internal_ir.sh
./install_internal_ir.sh</code></pre>
                    <p><b>Lưu ý trước khi chạy:</b> installer sẽ dừng và vô hiệu hóa dịch vụ <code>pigpiod</code> vì không dùng pigpio cho IR. Nếu hệ thống đang cần <code>pigpiod</code> cho chức năng khác, hãy cân nhắc trước khi tiếp tục. VBot cần quyền chạy <code>sudo -n dtoverlay</code> không hỏi mật khẩu để tự nạp/gỡ TX; installer không tự cấu hình quyền sudo này. Có thể kiểm tra bằng <code>sudo -n dtoverlay -l</code> dưới đúng user chạy VBot.</p>
                    <p>Overlay RX được đặt trong cấu hình boot, còn overlay TX được VBot nạp/gỡ động theo <code>Config.json</code>. Sau khi cài lần đầu/chuyển từ cấu hình TX tĩnh cũ, cần reboot để áp dụng RX và loại bỏ TX tĩnh. Khi đổi <b>GPIO RX</b>, lưu cấu hình, chạy lại installer rồi reboot để cập nhật overlay RX. Khi chỉ đổi <b>GPIO TX</b> hoặc bật/tắt TX, chỉ cần khởi động lại VBot; không cần chạy lại installer hoặc reboot.</p>
                    <pre class="bg-light border rounded p-2"><code>sudo reboot</code></pre>
                    <p><b>Kiểm tra thiết bị sau khi khởi động:</b></p>
                    <pre class="bg-light border rounded p-2"><code>for dev in /dev/lirc[0-9]*; do
  [ -e "$dev" ] || continue
  echo "=== $dev ==="
  ir-ctl --features -d "$dev"
done</code></pre>
                    <p>Số thứ tự <code>/dev/lircN</code> có thể khác nhau giữa các lần khởi động/phần cứng. Hãy nhận diện TX bằng dòng <code>Device can send raw IR</code> và RX bằng <code>Device can receive raw IR</code>; không mặc định TX luôn là <code>/dev/lirc0</code>.</p>
                    <div class="alert alert-warning mb-0">
                      IR không dùng GPIO10 (VBot dành cho LED) hoặc GPIO16 (installer giữ lại để tương thích amplifier/Google Voice HAT). GPIO16 vẫn có thể dùng làm nút thường nếu phần cứng không chiếm chân đó. Không cấu hình IR dùng chung GPIO với nút đang bật, ngoại trừ trường hợp TX GPIO17 + nút ReSpeaker: VBot tự nhường GPIO17 và bỏ qua TX tại runtime, còn RX vẫn hoạt động.
                    </div>
                  </div>
                </div>
              </div>

              <div class="card accordion mb-3" id="accordion_manual_update_ssh">
                <div class="card-body">
                  <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse"
                      data-bs-target="#collapse_manual_update_ssh" aria-expanded="false"
                      aria-controls="collapse_manual_update_ssh">
                    Cập Nhật Thủ Công Chương Trình Và Giao Diện Qua SSH Khi WebUI Bị Lỗi
                  </h5>
                  <div id="collapse_manual_update_ssh" class="accordion-collapse collapse"
                       data-bs-parent="#accordion_manual_update_ssh">
                    <div class="card-body">
                      <p><a href="Update.php">Cập nhật chương trình VBot</a> chọn sẵn chương trình và WebUI.
                        VBot tải một lần và cập nhật chương trình trước. Tắt một công tắc nếu chỉ muốn cập nhật phần còn lại.
                        Chọn thẻ tương ứng để sao lưu hoặc khôi phục riêng. Chỉ cần SSH khi cập nhật thủ công.</p>
                      <div class="alert alert-danger">
                        <b>Yêu cầu bắt buộc:</b> cần đăng nhập SSH vào Raspberry Pi bằng tài khoản đang chạy VBot
                        (thông thường là <code>pi</code>) để thực thi các lệnh. Hai file
                        <code>Manual_Update_Program.py</code> và <code>Manual_Update_WebUI.py</code> phải tồn tại trong
                        <code>/home/pi/VBot_Offline</code>.
                      </div>
                      <div class="alert alert-warning">
                        Nên chạy bằng tài khoản <b>pi</b>, không thêm <code>sudo</code> trước lệnh Python. Service
                        <code>VBot_Offline.service</code> là user service và được điều khiển bằng
                        <code>systemctl --user</code>.
                      </div>

                      <h5 class="border-bottom border-primary pb-2 mt-3">1. Đăng nhập vào thiết bị bằng SSH</h5>
                      <p>Tìm địa chỉ IP của VBot trong WebUI, modem/router hoặc màn hình thiết bị. Trên Windows mở
                        PowerShell/Terminal; trên Linux hoặc macOS mở Terminal, sau đó chạy:</p>
                      <pre class="bg-dark text-light p-3 rounded"><code>$:> ssh pi@DIA_CHI_IP_VBOT</code></pre>
                      <p>Ví dụ:</p>
                      <pre class="bg-dark text-light p-3 rounded"><code>$:> ssh pi@192.168.1.50</code></pre>
                      <ul>
                        <li>Lần đầu kết nối, nhập <code>yes</code> để xác nhận khóa máy chủ.</li>
                        <li>Nhập mật khẩu SSH của tài khoản <code>pi</code>. Khi gõ mật khẩu sẽ không hiện ký tự.</li>
                        <li>Nếu báo <code>Connection refused</code>, cần bật dịch vụ SSH trên Raspberry Pi trước.</li>
                      </ul>

                      <h5 class="border-bottom border-primary pb-2 mt-4">2. Đi tới thư mục VBot và kiểm tra công cụ</h5>
                      <pre class="bg-dark text-light p-3 rounded"><code>$:> cd /home/pi/VBot_Offline
$:> pwd
$:> ls -l Manual_Update_Program.py Manual_Update_WebUI.py
$:> python3 Manual_Update_Program.py --help
$:> python3 Manual_Update_WebUI.py --help</code></pre>

                      <h5 class="border-bottom border-success pb-2 mt-4">3. Cập nhật thủ công chương trình VBot</h5>
                      <p><b>Chỉ tải và kiểm tra gói, chưa ghi dữ liệu:</b></p>
                      <pre class="bg-dark text-light p-3 rounded"><code>$:> python3 Manual_Update_Program.py --check-only</code></pre>
                      <p>Lệnh trên chỉ kiểm tra ZIP, file bắt buộc, JSON và cú pháp Python rồi tự dọn dữ liệu tạm.</p>
                      <p><b>Thực hiện cập nhật chương trình:</b></p>
                      <pre class="bg-dark text-light p-3 rounded"><code>$:> python3 Manual_Update_Program.py</code></pre>
                      <div class="alert alert-info">
                        Công cụ sẽ tải và kiểm tra gói, merge giá trị Config cũ vào mẫu Config mới, tạo rollback,
                        sao chép chương trình, ghi Config nguyên tử, sau đó tự chạy
                        <code>systemctl --user restart VBot_Offline.service</code>. Sau 3 giây công cụ kiểm tra service
                        phải ở trạng thái <code>active</code> mới báo thành công. Nếu service lỗi, mã nguồn và
                        Config.json cũ được tự động rollback rồi phiên bản cũ được restart lại.
                      </div>
                      <div class="alert alert-success">
                        <b>Bảo vệ dữ liệu JSON:</b> mọi file <code>*.json</code> đã tồn tại trên thiết bị đều được giữ lại mặc định,
                        bao gồm <code>BackList.json</code>, <code>stt_token_google_cloud.json</code>,
                        <code>tts_token_google_cloud.json</code>, <code>Home_Assistant.json</code>,
                        <code>Home_Assistant_Custom.json</code> và các JSON dữ liệu người dùng khác. JSON chỉ có trong gói mới
                        vẫn được cài đặt. Các JSON lõi <code>Version.json</code>, <code>resource/lang_keywords/vi-VN.json</code>
                        và một số JSON hệ thống trong
                        <code>resource</code> vẫn được nâng cấp vì chúng thuộc mã nguồn.
                      </div>
                      <div class="alert alert-warning">
                        Sau khi sao chép thành công, trình cập nhật chương trình đặt quyền <code>0777</code> cho phần chương trình
                        trong <code>/home/pi/VBot_Offline</code>, nhưng loại trừ hoàn toàn <code>TTS_Audio</code>,
                        <code>Media</code> và toàn bộ cây <code>html</code>. Trình cập nhật WebUI chịu trách nhiệm chmod riêng
                        cây <code>html</code> và loại trừ <code>html/Backup_Upgrade</code>. Cả hai không đi theo liên kết mềm.
                        Các file khóa tạm thời <code>*.lock</code> cũng được bỏ qua vì có thể đang được VBot hoặc WebUI sử dụng.
                        Nếu một mục khác không thể chmod, lỗi được ghi vào <code>Vbot_error.log</code> nhưng không làm rollback
                        toàn bộ bản cập nhật chỉ vì metadata quyền của mục đó.
                      </div>
                      <p>Chỉ khi thực sự muốn thay một JSON dữ liệu hiện có bằng bản trong gói cập nhật, chỉ rõ đường dẫn bằng
                        <code>--replace-json</code> (có thể dùng nhiều lần):</p>
                      <pre class="bg-dark text-light p-3 rounded"><code>$:> python3 Manual_Update_Program.py \
    --replace-json Home_Assistant.json</code></pre>
                      <p><b>Cập nhật nhưng tạm thời không restart:</b></p>
                      <pre class="bg-dark text-light p-3 rounded"><code>$:> python3 Manual_Update_Program.py --no-restart</code></pre>
                      <p>Sau đó có thể restart và kiểm tra thủ công:</p>
                      <pre class="bg-dark text-light p-3 rounded"><code>$:> systemctl --user restart VBot_Offline.service
$:> systemctl --user is-active VBot_Offline.service
$:> systemctl --user status VBot_Offline.service --no-pager</code></pre>

                      <h5 class="border-bottom border-success pb-2 mt-4">4. Cập nhật thủ công giao diện WebUI</h5>
                      <p><b>Chỉ tải, kiểm tra gói và lint toàn bộ PHP:</b></p>
                      <pre class="bg-dark text-light p-3 rounded"><code>$:> python3 Manual_Update_WebUI.py --check-only</code></pre>
                      <p><b>Thực hiện cập nhật WebUI:</b></p>
                      <pre class="bg-dark text-light p-3 rounded"><code>$:> python3 Manual_Update_WebUI.py</code></pre>
                      <p>Mặc định công cụ giữ lại <code>html/includes/other_data</code>. Có thể giữ thêm cache hoặc thư
                        mục tùy chỉnh bằng cách dùng <code>--keep</code> nhiều lần:</p>
                      <pre class="bg-dark text-light p-3 rounded"><code>$:> python3 Manual_Update_WebUI.py \
    --keep includes/other_data \
    --keep includes/cache</code></pre>
                      <p>Các JSON dữ liệu đã tồn tại trong <code>html</code> cũng được giữ mặc định; <code>html/Version.json</code>
                        và JSON thư viện trong <code>assets/vendor</code> vẫn được cập nhật. Có thể cho phép thay một file cụ thể:</p>
                      <pre class="bg-dark text-light p-3 rounded"><code>$:> python3 Manual_Update_WebUI.py \
    --replace-json PlayList.json</code></pre>
                      <div class="alert alert-info">
                        Cập nhật WebUI không restart service VBot. Sau khi hoàn tất, tải lại hoàn toàn trang bằng
                        <code>Ctrl + F5</code> hoặc xóa cache trình duyệt nếu giao diện vẫn hiển thị bản cũ.
                      </div>

                      <h5 class="border-bottom border-primary pb-2 mt-4">5. Cập nhật từ repository hoặc nhánh khác</h5>
                      <pre class="bg-dark text-light p-3 rounded"><code>$:> python3 Manual_Update_Program.py --repo https://github.com/USER/REPOSITORY --branch main
$:> python3 Manual_Update_WebUI.py --repo https://github.com/USER/REPOSITORY --branch main</code></pre>

                      <h5 class="border-bottom border-primary pb-2 mt-4">6. Cập nhật bằng file ZIP local</h5>
                      <p>Dùng cách này khi Raspberry Pi không tải trực tiếp được từ GitHub. Chép ZIP vào thiết bị bằng
                        SCP, USB hoặc công cụ truyền file, sau đó chạy:</p>
                      <pre class="bg-dark text-light p-3 rounded"><code>$:> python3 Manual_Update_Program.py --zip /home/pi/VBot_Offline-main.zip
$:> python3 Manual_Update_WebUI.py --zip /home/pi/VBot_Offline-main.zip</code></pre>

                      <h5 class="border-bottom border-primary pb-2 mt-4">7. Theo dõi tiến trình và kiểm tra lỗi</h5>
                      <p>Tất cả các bước, phần trăm tải, dung lượng và tốc độ được in trực tiếp trên console SSH. Chỉ
                        lỗi phát sinh mới được ghi vào log chung:</p>
                      <div class="alert alert-info">
                        Có thể nhấn <code>Ctrl+C</code> để dừng. Nếu chưa ghi mã nguồn, công cụ dọn gói tải và thư mục tạm.
                        Nếu đã bắt đầu sao chép, công cụ rollback file đã thay đổi, khôi phục Config, xóa marker cập nhật
                        rồi thoát với mã <code>130</code>. Hãy chờ thông báo dọn dẹp/rollback hoàn tất và dấu nhắc SSH xuất hiện
                        trước khi chạy lại hoặc reboot; không nhấn <code>Ctrl+C</code> lần thứ hai trong lúc đang rollback.
                      </div>
                      <pre class="bg-dark text-light p-3 rounded"><code>$:> tail -n 100 /home/pi/VBot_Offline/resource/log/Vbot_error.log
$:> tail -f /home/pi/VBot_Offline/resource/log/Vbot_error.log</code></pre>
                      <p>Xem log service VBot sau cập nhật:</p>
                      <pre class="bg-dark text-light p-3 rounded"><code>$:> journalctl --user -u VBot_Offline.service -n 100 --no-pager
$:> journalctl --user -u VBot_Offline.service -f</code></pre>

                      <h5 class="border-bottom border-primary pb-2 mt-4">8. Vị trí dữ liệu rollback</h5>
                      <pre class="bg-dark text-light p-3 rounded"><code>$:> ls -lah /home/pi/VBot_Offline/Backup_Upgrade/Manual_Program/
$:> ls -lah /home/pi/VBot_Offline/Backup_Upgrade/Manual_WebUI/</code></pre>
                      <p>Mỗi lần cập nhật tạo một tệp rollback nén tương thích cách đặt tên của WebUI:</p>
                      <pre class="bg-dark text-light p-3 rounded"><code>VBot_Program_DDMMYYYY_HHMMSS_releaseDate_version.tar.gz
VBot_Interface_DDMMYYYY_HHMMSS_releaseDate_version.tar.gz</code></pre>
                      <p>Ví dụ: <code>VBot_Program_07082026_221844_05-08-2026_1.2.0.tar.gz</code>. Thông tin
                        <code>releaseDate</code> và <code>version</code> thuộc phiên bản cũ được sao lưu. Thư mục rollback chỉ bị
                        xóa sau khi file nén đã tạo và kiểm tra thành công; nếu nén lỗi, thư mục được giữ nguyên.</p>

                      <h5 class="border-bottom border-danger pb-2 mt-4">9. Khôi phục bản backup mới nhất</h5>
                      <p>Khôi phục chương trình mới nhất và tự restart <code>VBot_Offline.service</code>:</p>
                      <pre class="bg-dark text-light p-3 rounded"><code>$:> python3 Manual_Update_Program.py --rollback</code></pre>
                      <p>Hoặc chỉ định chính xác một file backup chương trình:</p>
                      <pre class="bg-dark text-light p-3 rounded"><code>$:> python3 Manual_Update_Program.py --rollback /home/pi/VBot_Offline/Backup_Upgrade/Manual_Program/VBot_Program_09082026_131844_05-08-2026_1.2.0.tar.gz</code></pre>
                      <p>Công cụ tìm file <code>VBot_Program_*.tar.gz</code> có thời gian sửa đổi mới nhất trong cả hai thư mục:</p>
                      <pre class="bg-dark text-light p-3 rounded"><code>/home/pi/VBot_Offline/Backup_Upgrade/Manual_Program
/home/pi/VBot_Offline/html/Backup_Upgrade/Backup_Program</code></pre>
                      <p>Khôi phục giao diện WebUI mới nhất:</p>
                      <pre class="bg-dark text-light p-3 rounded"><code>$:> python3 Manual_Update_WebUI.py --rollback</code></pre>
                      <p>Hoặc chỉ định chính xác một file backup giao diện:</p>
                      <pre class="bg-dark text-light p-3 rounded"><code>$:> python3 Manual_Update_WebUI.py --rollback /home/pi/VBot_Offline/Backup_Upgrade/Manual_WebUI/VBot_Interface_09082026_131844_05-08-2026_1.2.0.tar.gz</code></pre>
                      <p>Công cụ tìm file <code>VBot_Interface_*.tar.gz</code> mới nhất trong:</p>
                      <pre class="bg-dark text-light p-3 rounded"><code>/home/pi/VBot_Offline/Backup_Upgrade/Manual_WebUI
/home/pi/VBot_Offline/html/Backup_Upgrade/Backup_Interface</code></pre>
                      <div class="alert alert-warning">
                        Chế độ <code>--rollback</code> không tải GitHub. File tar.gz được kiểm tra chống đường dẫn vượt thư mục,
                        symlink, hardlink và file thiết bị trước khi giải nén. Không ngắt nguồn hoặc nhấn <code>Ctrl+C</code>
                        trong lúc đang khôi phục.
                      </div>

                      <h5 class="border-bottom border-danger pb-2 mt-4">10. Xử lý thông báo cập nhật và restart lặp đi lặp lại</h5>
                      <p>Nếu log liên tục báo <code>Updater chương trình đã kết thúc nhưng không ghi kết quả cập nhật</code>
                        rồi restart <code>VBot_Offline.service</code>, file đánh dấu cập nhật có thể còn sót lại:
                        <code>/home/pi/VBot_Offline/.program_upgrade_in_progress</code>.
                        Đây là file ẩn, có dấu chấm ở đầu tên.</p>
                      <div class="alert alert-warning">
                        Chỉ xóa file này khi tác vụ cập nhật đã kết thúc. Không xóa khi công cụ đang tải, sao chép
                        hoặc rollback. Nếu vừa chạy cập nhật qua SSH, hãy chờ lệnh trả về dấu nhắc trước khi xử lý.
                      </div>
                      <p>Đăng nhập SSH bằng tài khoản chạy VBot, dừng service, xóa marker còn sót rồi khởi động lại:</p>
                      <pre class="bg-dark text-light p-3 rounded"><code>$:> systemctl --user stop VBot_Offline.service
$:> sudo rm -f /home/pi/VBot_Offline/.program_upgrade_in_progress
$:> systemctl --user start VBot_Offline.service
$:> systemctl --user status VBot_Offline.service --no-pager</code></pre>
                      <p>Cần dùng bản <code>Update_Manager.py</code> đã sửa lỗi dọn marker để tránh tái diễn.
                        Nếu chương trình nạp <code>Update_Manager.so</code>, cần build lại module tương ứng.</p>

                      <div class="alert alert-secondary mt-4">
                        <b>Lưu ý:</b> không đóng cửa sổ SSH, ngắt nguồn hoặc reboot thiết bị khi công cụ đang tải,
                        giải nén, merge Config, sao chép hoặc rollback. Chỉ thao tác lại khi lệnh đã kết thúc và trả
                        về dấu nhắc <code>pi@VBot-Assistant:~ $</code>.
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <div class="card accordion" id="accordion_button_mic_tetser">
                <div class="card-body">
                  <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_mic_tetser" aria-expanded="false" aria-controls="collapse_button_mic_tetser">
                    Cách Cài Đặt Kiểm Tra Mic Và Scan Lấy ID Mic:
                  </h5>
                  <div id="collapse_button_mic_tetser" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_mic_tetser">
  <div class="card-body">

    <h5 class="border-bottom border-primary pb-2 mt-3">Bước 1: Di chuyển tới thư mục test_device</h5>
    <div class="code-block">
      <span class="cmd">$</span> cd /home/pi/VBot_Offline/resource/test_device
    </div>

    <h5 class="border-bottom border-primary pb-2 mt-4">Bước 2: Scan danh sách Microphone</h5>
    <div class="code-block">
      <span class="cmd">$</span> python3 Scan_Mic.py
    </div>
    <div class="alert alert-info mt-2 small">
      Terminal sẽ hiển thị danh sách các thiết bị âm thanh kèm <strong>ID</strong> và <strong>tên thiết bị</strong>
    </div>

    <h5 class="border-bottom border-primary pb-2 mt-4">Bước 3: Kiểm tra Mic theo ID</h5>
    <div class="code-block">
      <span class="cmd">$</span> nano Test_Mic.py<br>
      <small class="text-muted"># Tìm dòng device_index = 14 → thay 14 bằng ID mic vừa scan được</small><br><br>
      <span class="cmd">$</span> python3 Test_Mic.py
    </div>

    <div class="alert alert-success mt-3">
      <strong>Thao tác:</strong> Nói to và rõ vào mic trong vòng <strong>6 giây</strong><br>
      → File <code>Test_Microphone.wav</code> sẽ được tạo ra trong thư mục hiện tại
    </div>

    <h5 class="border-bottom border-primary pb-2 mt-4">Bước 4: Nghe lại file thu âm</h5>
    <div class="code-block">
      <span class="cmd">$</span> vlc Test_Microphone.wav
    </div>
    <p>Nếu nghe rõ tiếng nói → Mic đã hoạt động tốt!</p>

    <div class="alert alert-warning">
      <strong>Nếu không nghe được gì:</strong><br>
      → Thử lần lượt các ID khác từ kết quả scan<br>
      → Kiểm tra driver mic đã được cài đúng chưa (AIO, USB, ReSpeaker, v.v.)
    </div>

    <div class="alert alert-success mt-3">
      <strong>Thành công?</strong><br>
      → Vào <strong>WebUI → Cấu hình Config → Microphone → ID Mic</strong><br>
      → Điền đúng ID vừa kiểm tra xong → <strong>Lưu Config</strong>
    </div>

    <!-- PHẦN ĐIỀU CHỈNH ÂM LƯỢNG MIC -->
    <h5 class="border-bottom border-primary pb-2 mt-5">Điều Chỉnh Âm Lượng Microphone</h5>

    <div class="row">
      <div class="col-lg-6">
        <h6 class="text-success fw-bold">Cách 1: Dùng giao diện WebUI (khuyên dùng)</h6>
        <p>→ Vào tab <strong>Command/Terminal</strong><br>
        → Chọn <strong>VM8960-SoundCard</strong> → <strong>Save Alsamixer To VM8960 SoundCard Driver</strong></p>
      </div>
      <div class="col-lg-6">
        <h6 class="text-primary fw-bold">Cách 2: Điều chỉnh thủ công qua Terminal</h6>
        <div class="code-block">
          <span class="cmd">$</span> alsamixer
        </div>
        <ul class="mt-2">
          <li>Nhấn <kbd>F4</kbd> để vào chế độ <strong>Capture</strong></li>
          <li>Tìm cột có tên <strong>Capture</strong> hoặc tên driver mic</li>
          <li>Dùng phím mũi tên ↑↓ để chỉnh mức ~<strong>30–40</strong> (tránh nhạy quá)</li>
        </ul>
      </div>
    </div>

    <h6 class="mt-4 fw-bold">Lưu cấu hình thủ công (nếu dùng driver WM8960/AIO)</h6>
    <div class="code-block">
      <span class="cmd">$</span> sudo alsactl store<br>
      <span class="cmd">$</span> sudo mv /etc/wm8960-soundcard/wm8960_asound.state /etc/wm8960-soundcard/wm8960_asound_default.state<br>
      <span class="cmd">$</span> sudo cp /var/lib/alsa/asound.state /etc/wm8960-soundcard/wm8960_asound.state
    </div>

    <!-- LƯU Ý MIC I2S -->
    <div class="alert alert-danger mt-4 text-center fw-bold">
      <u>ĐẶC BIỆT CHÚ Ý</u><br><br>
      Nếu dùng <strong>Mic I2S INMP441 + MAX9857</strong>:<br>
      → Phải flash đúng <strong>IMG VBot I2S</strong><br>
      → Bắt buộc đặt <strong>ID Mic = -1</strong> trong Config
    </div>

  </div>
                  </div>
                </div>
              </div>
              <div class="card accordion" id="accordion_button_media_player_source">
                <div class="card-body">
                  <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_media_player_source" aria-expanded="false" aria-controls="collapse_button_media_player_source">
                    Hướng Dẫn Cài Đặt, Kiểm Tra Loa, Âm Thanh Đầu Ra:
                  </h5>
                  <div id="collapse_button_media_player_source" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_media_player_source">


            <h1 class="text-center text-primary mb-5">
                <i class="bi bi-volume-up-fill me-2"></i>Hướng dẫn cấu hình âm thanh DAC I2S cho VBot
            </h1>

            <!-- Bước 1 -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-primary text-white fs-5">
                    <i class="bi bi-1-circle-fill me-2"></i>Bước 1: Cài driver cho mạch DAC I2S
                </div>
                <div class="card-body">
                    <p>Nếu chưa cài driver, tải tại link Google Drive sau:</p>
                    <a href="https://drive.google.com/drive/folders/1KJIuovEbRGv82uc5FCfi5p0sY1o5W5vU" 
                       target="_blank" class="btn btn-success btn-lg">
                        <i class="bi bi-download"></i> Tải driver DAC I2S ngay
                    </a>
                </div>
            </div>

            <!-- Bước 2 -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-primary text-white fs-5">
                    <i class="bi bi-2-circle-fill me-2"></i>Bước 2: Kiểm tra phát nhạc bằng VLC
                </div>
                <div class="card-body">
                    <p>Copy file nhạc bất kỳ vào thư mục <code>/home/pi</code>:</p>
                    <pre class="bg-dark text-white p-3 rounded"><code>cp /đường_dẫn/nhac_test.mp3 /home/pi/</code></pre>

                    <p>Phát thử bằng lệnh:</p>
                    <pre class="bg-dark text-white p-3 rounded"><code>vlc /home/pi/nhac_test.mp3</code></pre>
                </div>
            </div>

            <!-- Có tiếng → Xong -->
            <div class="card border-success shadow-sm mb-4">
                <div class="card-header bg-success text-white fs-5">
                    <i class="bi bi-check2-all me-2"></i>Nếu CÓ TIẾNG → HOÀN TẤT!
                </div>
                <div class="card-body text-success">
                    <h4 class="fw-bold"><i class="bi bi-emoji-laughing-fill"></i> Không cần làm gì thêm!</h4>
                    <p class="lead">VBot sẽ hoạt động ngay lập tức.</p>
                </div>
            </div>

            <!-- Không có tiếng → Tiếp tục -->
            <div class="card border-danger shadow-sm mb-4">
                <div class="card-header bg-danger text-white fs-5">
                    <i class="bi bi-x-octagon-fill me-2"></i>Nếu KHÔNG có tiếng → Làm tiếp các bước dưới
                </div>
            </div>

            <!-- Bước 3 -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-primary text-white fs-5">
                    <i class="bi bi-3-circle-fill me-2"></i>Bước 3: Cấu hình alsamixer
                </div>
                <div class="card-body">
                    <pre class="bg-dark text-white p-3 rounded"><code>alsamixer</code></pre>
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item"><kbd>F6</kbd> → Chọn đúng card DAC I2S</li>
                        <li class="list-group-item"><kbd>F4</kbd> → Xem các kênh Playback</li>
                        <li class="list-group-item">Chọn <code>Master</code> hoặc <code>PCM</code> → nhấn <kbd>M</kbd> để bật (<code>OO</code>)</li>
                        <li class="list-group-item">Dùng phím ↑ để tăng âm lượng</li>
                        <li class="list-group-item">Nhấn <kbd>Esc</kbd> để thoát</li>
                    </ul>
                </div>
            </div>

            <!-- Bước 4 -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-primary text-white fs-5">
                    <i class="bi bi-4-circle-fill me-2"></i>Bước 4: Xác định tên card âm thanh
                </div>
                <div class="card-body">
                    <pre class="bg-dark text-white p-3 rounded mb-2"><code>aplay -l</code></pre>
                    <pre class="bg-dark text-white p-3 rounded"><code>cat /proc/asound/cards</code></pre>

                    <div class="alert alert-info mt-3">
                        <strong>Tên thường gặp:</strong> sndrpihifiberry, IQaudIO, hifiberrydac, Generic, AudioInjecter...
                    </div>
                </div>
            </div>

            <!-- Bước 5 -->
            <div class="card shadow-sm mb-5">
                <div class="card-header bg-primary text-white fs-5">
                    <i class="bi bi-5-circle-fill me-2"></i>Bước 5: Điền tên vào VBot
                </div>
                <div class="card-body">
                    <ol class="list-group list-group-numbered">
                        <li class="list-group-item">Mở VBot → Tab <strong>Cấu hình</strong></li>
                        <li class="list-group-item">Tìm mục <strong>Tên thiết bị (alsamixer)</strong></li>
                        <li class="list-group-item">Điền đúng tên card vừa tìm được</li>
                        <li class="list-group-item">Nhấn <strong>Lưu</strong></li>
                    </ol>
                    <div class="alert alert-warning mt-3">
                        <i class="bi bi-info-circle-fill"></i>
                        Tên này chỉ dùng để set âm lượng lúc khởi động.<br>
                        Khi chạy, VBot <strong>chỉ điều chỉnh âm lượng VLC</strong>, không ảnh hưởng hệ thống.
                    </div>
                </div>
            </div>

                  </div>
                </div>
              </div>
              <div class="card accordion" id="accordion_button_1">
                <div class="card-body">
                  <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_1" aria-expanded="false">
                    Nâng Cấp Full Dung Lượng Cho Thẻ Nhớ:
                  </h5>
                  <div id="collapse_button_1" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#accordion_button_1">

            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white fs-5">
                    <i class="bi bi-terminal-fill me-2"></i> Các bước thực hiện
                </div>
                <div class="card-body">

                    <ol class="list-group list-group-numbered">

                        <li class="list-group-item py-3">
                            <strong>Đăng nhập vào Raspberry Pi qua SSH</strong><br>
                            (hoặc mở Terminal trực tiếp trên Pi)
                        </li>

                        <li class="list-group-item py-3">
                            <strong>Chạy lệnh cấu hình</strong>
                            <pre class="bg-dark text-white p-3 rounded mt-2 mb-0"><code>sudo raspi-config</code></pre>
                        </li>

                        <li class="list-group-item py-3">
                            <div class="row">
                                <div class="col-md-1 text-center">
                                    <span class="badge bg-primary fs-6">1</span>
                                </div>
                                <div class="col-md-11">
                                    Chọn <strong>6 Advanced Options</strong> → nhấn <kbd>Enter</kbd>
                                </div>
                            </div>
                        </li>

                        <li class="list-group-item py-3">
                            <div class="row">
                                <div class="col-md-1 text-center">
                                    <span class="badge bg-primary fs-6">2</span>
                                </div>
                                <div class="col-md-11">
                                    Chọn <strong>A1 Expand Filesystem</strong> → nhấn <kbd>Enter</kbd>
                                </div>
                            </div>
                        </li>

                        <li class="list-group-item py-3">
                            <div class="row align-items-center">
                                <div class="col-md-1 text-center">
                                    <span class="badge bg-success fs-6">3</span>
                                </div>
                                <div class="col-md-11">
                                    Xuất hiện thông báo <strong>“Root partition has been resized...”</strong><br>
                                    → Chọn <strong>OK</strong>
                                </div>
                            </div>
                        </li>

                        <li class="list-group-item py-3">
                            <div class="row">
                                <div class="col-md-1 text-center">
                                    <span class="badge bg-warning fs-6">4</span>
                                </div>
                                <div class="col-md-11">
                                    Nhấn phím <kbd>Tab</kbd> để di chuyển đến <strong>< Finish ></strong> → nhấn <kbd>Enter</kbd>
                                </div>
                            </div>
                        </li>

                        <li class="list-group-item py-3">
                            <div class="row">
                                <div class="col-md-1 text-center">
                                    <span class="badge bg-danger text-white fs-6">5</span>
                                </div>
                                <div class="col-md-11">
                                    Khi hỏi <strong>“Would you like to reboot now?”</strong><br>
                                    → Chọn <strong>< Yes ></strong> và nhấn <kbd>Enter</kbd>
                                </div>
                            </div>
                        </li>

                    </ol>

                    <div class="alert alert-success mt-4">
                        <i class="bi bi-check-circle-fill me-2"></i>
                        <strong>Xong!</strong> Sau khi khởi động lại, toàn bộ dung lượng thẻ nhớ sẽ được sử dụng.
                    </div>

                    <div class="alert alert-info">
                        <i class="bi bi-info-circle-fill me-2"></i>
                        Để kiểm tra dung lượng mới, sau khi reboot xong bạn gõ lệnh:
                        <pre class="bg-dark text-white p-2 rounded d-inline ms-2"><code>df -h</code></pre>
                    </div>

                </div>
            </div>

                  </div>
                </div>
              </div>
              <div class="card accordion" id="accordion_button_2">
                <div class="card-body">
                  <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_2" aria-expanded="false">
                    Thay Đổi Đường Dẫn (Path) Của Apache2:
                  </h5>
                  <div id="collapse_button_2" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#accordion_button_2">

            <!-- Cách 1: Tự động (khuyên dùng) -->
            <div class="card shadow-sm mb-4 border-success">
                <div class="card-header bg-success text-white fs-5">
                    <i class="bi bi-magic me-2"></i> Cách 1 – THAY ĐỔI TỰ ĐỘNG (chỉ 1 lệnh + 1 dòng nhập)
                </div>
                <div class="card-body">

                    <ol class="list-group list-group-numbered">
                        <li class="list-group-item py-3">
                            Di chuyển vào thư mục script:
                            <pre class="bg-dark text-white p-3 rounded mt-2 mb-0"><code>cd /home/pi/VBot_Offline/resource/test_device/</code></pre>
                        </li>
                        <li class="list-group-item py-3">
                            Chạy script thay đổi tự động:
                            <pre class="bg-dark text-white p-3 rounded mt-2 mb-0"><code>sudo python3 Change_Path_Apache2.py</code></pre>
                        </li>
                        <li class="list-group-item py-3">
                            Khi được hỏi, nhập đường dẫn mới rồi nhấn <kbd>Enter</kbd><br>
                            <strong>Ví dụ (đường dẫn mặc định của VBot):</strong>
                            <pre class="bg-dark text-white p-3 rounded mt-2 mb-0"><code>/home/pi/VBot_Offline/html</code></pre>
                        </li>
                    </ol>

                    <div class="alert alert-success mt-4">
                        <i class="bi bi-check2-all me-2"></i>
                        Xong! Script sẽ tự động sửa 2 file cấu hình và restart Apache2 cho bạn.
                    </div>
                </div>
            </div>

            <hr class="my-5">

            <!-- Cách 2: Thay đổi thủ công -->
            <div class="card shadow-sm">
                <div class="card-header bg-warning text-dark fs-5">
                    <i class="bi bi-wrench-adjustable-circle me-2"></i> Cách 2 – THAY ĐỔI THỦ CÔNG (nếu muốn tự làm từng bước)
                </div>
                <div class="card-body">

                    <ol class="list-group list-group-numbered">

                        <li class="list-group-item py-3">
                            Mở file cấu hình site:
                            <pre class="bg-dark text-white p-3 rounded mt-2 mb-0"><code>sudo nano /etc/apache2/sites-available/000-default.conf</code></pre>
                            Tìm và sửa dòng:<br>
                            <code>DocumentRoot /home/pi/VBot_Offline/html</code><br>
                            → thành đường dẫn bạn muốn, ví dụ:<br>
                            <code class="text-success">DocumentRoot /var/www/html</code>
                        </li>

                        <li class="list-group-item py-3">
                            Lưu file: <kbd>Ctrl</kbd> + <kbd>X</kbd> → <kbd>Y</kbd> → <kbd>Enter</kbd>
                        </li>

                        <li class="list-group-item py-3">
                            Mở file cấu hình Apache2:
                            <pre class="bg-dark text-white p-3 rounded mt-2 mb-0"><code>sudo nano /etc/apache2/apache2.conf</code></pre>
                            Tìm khối <code>&lt;Directory /home/pi/VBot_Offline/&gt;</code><br>
                            → sửa thành:<br>
                            <code class="text-success">&lt;Directory /var/www/html/&gt;</code><br>
                            (sửa cả 3 dòng bên trong khối nếu có)
                        </li>

                        <li class="list-group-item py-3">
                            Lưu lại: <kbd>Ctrl</kbd> + <kbd>X</kbd> → <kbd>Y</kbd> → <kbd>Enter</kbd>
                        </li>

                        <li class="list-group-item py-3">
                            Restart Apache2:
                            <pre class="bg-dark text-white p-3 rounded mt-2 mb-0"><code>sudo systemctl restart apache2</code></pre>
                        </li>

                    </ol>

                    <div class="alert alert-info mt-4">
                        <i class="bi bi-check-circle-fill me-2"></i>
                        Hoàn tất! Truy cập lại địa chỉ IP của Pi để kiểm tra WebUI ở vị trí mới.
                    </div>
                </div>
            </div>

                  </div>
                </div>
              </div>
            <div class="card accordion" id="accordion_button_Cloudflare_Tunnel">
            <div class="card-body">
            <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_Cloudflare_Tunnel" aria-expanded="false" aria-controls="collapse_button_Cloudflare_Tunnel">
            Truy Cập bằng Domain, Tên Miền: (DNS, NAT & Forwarding - Cloudflare Tunnel)</h5>
            <div id="collapse_button_Cloudflare_Tunnel" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_Cloudflare_Tunnel">
    <div class="card shadow">
        <div class="card-header bg-primary text-white text-center">
            <h3 class="mb-0">HƯỚNG DẪN CÀI CLOUDFLARED TUNNEL TRÊN RASPBERRY PI ZERO 2W 32BIT (ARM)</h3>
        </div>
		
        <div class="card-body">
			<div class="alert alert-primary d-flex flex-wrap align-items-center gap-2">
				<div class="flex-grow-1"><strong>Đã cài Cloudflared?</strong> Bạn có thể tạo hồ sơ Quick Tunnel hoặc Domain riêng, kiểm tra và điều khiển service trực tiếp trên WebUI.</div>
				<a href="Cloudflare_Tunnel.php" class="btn btn-primary" onclick="loading('show')"><i class="bi bi-cloud-check"></i> Mở Trang Quản Lý Cloudflare Tunnel</a>
			</div>
			<h5 class="border-bottom border-primary pb-2 mt-4">0. Yêu Cầu: Cần Truy Cập Login SSH Để Thực Thi Các Lệnh</h5>
            <h5 class="border-bottom border-primary pb-2 mt-4">1. Tải và cài đặt Cloudflared cho Raspberry Pi (32-bit ARMhf &amp; 64-bit ARM64)</h5>
            <p class="mb-1"><strong>Bản 32-bit (ARMhf — Bullseye):</strong></p>
            <div class="bg-dark rounded p-3 code-block text-light mb-3">
                <span class="cmd">$</span> wget -O /tmp/cloudflared.deb https://github.com/cloudflare/cloudflared/releases/latest/download/cloudflared-linux-armhf.deb<br><br>
                <span class="cmd">$</span> sudo dpkg -i /tmp/cloudflared.deb
            </div>
            <p class="mb-1"><strong>Bản 64-bit (ARM64 / aarch64 — Bookworm, Pi Zero 2 W → Pi 5):</strong></p>
            <div class="bg-dark rounded p-3 code-block text-light">
                <span class="cmd">$</span> wget -O /tmp/cloudflared.deb https://github.com/cloudflare/cloudflared/releases/latest/download/cloudflared-linux-arm64.deb<br><br>
                <span class="cmd">$</span> sudo dpkg -i /tmp/cloudflared.deb
            </div>
            <small class="text-muted">Output mẫu:</small>
            <div class="bg-black rounded p-3 output-block text-light small">
                Selecting previously unselected package cloudflared...<br>
                Unpacking cloudflared (2025.11.1) ...<br>
                Setting up cloudflared (2025.11.1) ...
            </div>
            <h5 class="border-bottom border-primary pb-2 mt-4">2. Kiểm tra phiên bản Cloudflare Tunnel </h5>
            <div class="bg-dark rounded p-3 code-block text-light">
                <span class="cmd">$</span> cloudflared --version
            </div>
            <div class="bg-black rounded p-3 output-block text-light small">
                cloudflared version 2025.11.1 (built 2025-11-07-16:59 UTC)
            </div>
            <h5 class="border-bottom border-primary pb-2 mt-4">3. Đăng nhập Cloudflare (lấy cert)</h5>
            <div class="bg-dark rounded p-3 code-block text-light">
                <span class="cmd">$</span> cloudflared tunnel login
            </div>
            <div class="alert alert-info small mt-2">
                Mở link hiện ra trên trình duyệt → đăng nhập Cloudflare → chọn domain đã được liên kết với cloudflared (ví dụ domain của mình đã liên kết là: vutuyen.com)
            </div>
            <h5 class="border-bottom border-primary pb-2 mt-4">4. Tạo tunnel (ví dụ tên: vbot_domain_tunnel)</h5>
            <div class="bg-dark rounded p-3 code-block text-light">
                <span class="cmd">$</span> cloudflared tunnel create vbot_domain_tunnel
            </div>
            <h5 class="border-bottom border-primary pb-2 mt-4">5. Gắn subdomain vào tunnel</h5>
            <div class="bg-dark rounded p-3 code-block text-light">
                <span class="cmd">$</span> cloudflared tunnel route dns vbot_domain_tunnel vbot.vutuyen.com
            </div>
            <h5 class="border-bottom border-primary pb-2 mt-4">6. Tạo thư mục và file config</h5>
            <div class="bg-dark rounded p-3 code-block text-light mb-2">
                <span class="cmd">$</span> mkdir -p /home/pi/Cloud_Flare<br>
                <span class="cmd">$</span> chmod 0777 /home/pi/Cloud_Flare<br>
                <span class="cmd">$</span> nano /home/pi/Cloud_Flare/config.yml<br/>
            </div>
			<small class="text-muted">Nội Dung File config.yml Bên Dưới, Thay Đổi Giá Trị Cho Phù Hợp:</small>
			<small class="text-muted">Cần thay đổi giá trị của: <b>hostname</b> và <b>credentials-file</b> :</small>
            <div class="bg-secondary rounded p-3 text-light small">
                tunnel: vbot_domain_tunnel<br>
                credentials-file: /home/pi/.cloudflared/000f2d49-5f13-449d-bd50-b1692156562c.json<br><br>
                ingress:<br>
                &nbsp;&nbsp;- hostname: vbot.vutuyen.com<br>
                &nbsp;&nbsp;&nbsp;&nbsp;service: http://localhost:80<br>
                &nbsp;&nbsp;- service: http_status:404
            </div>
            <h5 class="border-bottom border-primary pb-2 mt-4">7. Chạy thử thủ công</h5>
            <div class="bg-dark rounded p-3 code-block text-light">
                <span class="cmd">$</span> cloudflared tunnel --config /home/pi/Cloud_Flare/config.yml run vbot_domain_tunnel
            </div>
            <h5 class="border-bottom border-primary pb-2 mt-4">8. Cài đặt chạy tự động (systemd service)</h5>
            <div class="bg-dark rounded p-3 code-block text-light">
                <span class="cmd">$</span> sudo mkdir -p /etc/cloudflared<br>
                <span class="cmd">$</span> sudo ln -s /home/pi/Cloud_Flare/config.yml /etc/cloudflared/config.yml<br>
                <span class="cmd">$</span> sudo cloudflared service install<br>
                <span class="cmd">$</span> sudo systemctl enable cloudflared<br>
                <span class="cmd">$</span> sudo systemctl start cloudflared
            </div>
            <h5 class="border-bottom border-primary pb-2 mt-4">9. Quản lý service</h5>
            <div class="row row-cols-1 row-cols-md-2 g-3">
                <div class="col">
                    <div class="bg-dark rounded p-3 code-block text-light small">
                        <span class="cmd">$</span> sudo systemctl stop cloudflared
                    </div>
                    <small class="text-muted">Dừng tạm thời</small>
                </div>
                <div class="col">
                    <div class="bg-dark rounded p-3 code-block text-light small">
                        <span class="cmd">$</span> sudo systemctl disable cloudflared
                    </div>
                    <small class="text-muted">Tắt khởi động cùng hệ thống</small>
                </div>
                <div class="col">
                    <div class="bg-dark rounded p-3 code-block text-light small">
                        <span class="cmd">$</span> systemctl status cloudflared
                    </div>
                    <small>Kiểm tra trạng thái</small>
                </div>
				<!-- 
                <div class="col">
                    <div class="bg-dark rounded p-3 code-block text-light small">
                        <span class="cmd">$</span> sudo cloudflared service install --config /home/pi/Cloud_Flare/config.yml
                    </div>
                    <small>Cài lại service có config</small>
                </div>
				-->
                <div class="col">
                    <div class="bg-dark rounded p-3 code-block text-light small">
                        <span class="cmd">$</span> sudo systemctl enable cloudflared
                    </div>
                    <small>Bật khởi động cùng hệ thống</small>
                </div>
				
            </div>
            <h5 class="border-bottom border-primary pb-2 mt-4">10. Xóa hoàn toàn service</h5>
            <div class="bg-dark rounded p-3 code-block text-light">
                <span class="cmd">$</span> sudo systemctl stop cloudflared<br>
                <span class="cmd">$</span> sudo systemctl disable cloudflared<br>
                <span class="cmd">$</span> sudo rm /etc/systemd/system/cloudflared.service<br>
                <span class="cmd">$</span> sudo systemctl daemon-reload
            </div>
            <h5 class="border-bottom border-primary pb-2 mt-4">11. Xem danh sách & thông tin tunnel</h5>
            <div class="bg-dark rounded p-3 code-block text-light mb-2">
                <span class="cmd">$</span> cloudflared tunnel list<br>
                <span class="cmd">$</span> cloudflared tunnel info vbot_domain_tunnel
            </div>
            <h5 class="border-bottom border-primary pb-2 mt-4">12. Xóa tunnel hoàn toàn trên Cloudflare</h5>
            <div class="bg-dark rounded p-3 code-block text-light mb-2">
                <span class="cmd">$</span> cloudflared tunnel list<br>
                <span class="cmd">$</span> cloudflared tunnel delete "tunnel_name"
            </div>
            <div class="alert alert-warning mt-4">
                <strong>Lưu ý quan trọng:</strong> Giữ bí mật file <code class="path">~/.cloudflared/*.json</code> – nếu lộ sẽ bị chiếm quyền điều khiển tunnel!
            </div>
        </div>
    </div>
            </div>
            </div>
            </div>
            <div class="card accordion" id="accordion_button_Tailscale_Funnel">
              <div class="card-body">
                <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_Tailscale_Funnel" aria-expanded="false" aria-controls="collapse_button_Tailscale_Funnel">
                  Truy Cập WebUI Qua Tailscale Funnel / Serve
                </h5>
                <div id="collapse_button_Tailscale_Funnel" class="accordion-collapse collapse" data-bs-parent="#accordion_button_Tailscale_Funnel">
                  <div class="card shadow">
                    <div class="card-body">
                      <div class="alert alert-primary d-flex flex-wrap align-items-center gap-2 mt-3">
                        <div class="flex-grow-1"><strong>Đã cài Tailscale?</strong> Mở trang quản lý để kiểm tra, bật, dừng Funnel hoặc xóa cấu hình Funnel/Serve.</div>
                        <a href="Tailscale_Funnel.php" class="btn btn-primary" onclick="loading('show')"><i class="bi bi-diagram-3"></i> Mở Trang Quản Lý Tailscale Funnel</a>
                      </div>

                      <div class="alert alert-warning d-flex gap-2 align-items-start">
                        <i class="bi bi-terminal-fill mt-1"></i>
                        <div><strong>Yêu cầu truy cập SSH:</strong> Trước khi thực hiện các bước cài đặt bên dưới, cần đăng nhập SSH vào Raspberry Pi/VBot bằng tài khoản có quyền chạy <code>sudo</code>. Các lệnh cài đặt, <code>tailscale up</code> và xác thực lần đầu phải được chạy trong cửa sổ SSH.</div>
                      </div>

                      <h5 class="border-bottom border-primary pb-2 mt-4">1. Cài đặt Tailscale</h5>
                      <div class="bg-dark rounded p-3 code-block text-light"><span class="cmd">$</span> curl -fsSL https://tailscale.com/install.sh | sh</div>
                      <div class="alert alert-secondary small mt-2 mb-0">Lệnh cài đặt sẽ tự nhận diện Raspberry Pi OS/Raspbian và thêm kho gói phù hợp. Chỉ chạy script từ tên miền chính thức <code>tailscale.com</code>.</div>

                      <h5 class="border-bottom border-primary pb-2 mt-4">2. Đăng nhập thiết bị vào Tailscale</h5>
                      <div class="bg-dark rounded p-3 code-block text-light"><span class="cmd">$</span> sudo tailscale up</div>
                      <div class="alert alert-info small mt-2">Mở URL <code>https://login.tailscale.com/a/...</code> được in ra, đăng nhập và cấp quyền cho thiết bị. Không chia sẻ URL đăng nhập này cho người khác.</div>

                      <h5 class="border-bottom border-primary pb-2 mt-4">3. Kiểm tra kết nối và phiên bản</h5>
                      <div class="bg-dark rounded p-3 code-block text-light">
                        <span class="cmd">$</span> tailscale version<br>
                        <span class="cmd">$</span> tailscale status<br>
                        <span class="cmd">$</span> systemctl is-active tailscaled
                      </div>

                      <h5 class="border-bottom border-primary pb-2 mt-4">4. Bật Funnel cho WebUI VBot</h5>
                      <div class="bg-dark rounded p-3 code-block text-light"><span class="cmd">$</span> sudo tailscale funnel --bg --https=443 http://127.0.0.1:80</div>
                      <div class="alert alert-warning small mt-2">Lần đầu bật Funnel, Tailscale có thể in URL <code>https://login.tailscale.com/f/funnel?node=...</code>. Hãy mở URL đó bằng tài khoản quản trị tailnet để cho phép Funnel. Sau khi được duyệt, chạy lại lệnh nếu cần.</div>
                      <div class="alert alert-info small">Funnel chỉ cho phép cổng HTTPS công khai <code>443</code>, <code>8443</code> hoặc <code>10000</code>. Đích WebUI mặc định là <code>http://127.0.0.1:80</code>.</div>

                      <h5 class="border-bottom border-primary pb-2 mt-4">5. Kiểm tra Funnel và Serve</h5>
                      <div class="bg-dark rounded p-3 code-block text-light">
                        <span class="cmd">$</span> sudo tailscale funnel status<br>
                        <span class="cmd">$</span> sudo tailscale funnel status --json<br>
                        <span class="cmd">$</span> sudo tailscale serve status
                      </div>

                      <h5 class="border-bottom border-primary pb-2 mt-4">6. Chỉ dừng Funnel, giữ nguyên Serve</h5>
                      <div class="bg-dark rounded p-3 code-block text-light"><span class="cmd">$</span> sudo tailscale funnel --https=443 off</div>
                      <p class="small text-muted mt-2">Cổng phải trùng với cổng HTTPS đã dùng khi bật Funnel. Thao tác này không logout và không xóa cấu hình Serve.</p>

                      <h5 class="border-bottom border-danger pb-2 mt-4">7. Xóa toàn bộ cấu hình Funnel và Serve</h5>
                      <div class="bg-dark rounded p-3 code-block text-light">
                        <span class="cmd">$</span> sudo tailscale funnel reset<br>
                        <span class="cmd">$</span> sudo tailscale serve reset
                      </div>
                      <div class="alert alert-danger small mt-2">Hai lệnh này xóa cấu hình chia sẻ Funnel/Serve nhưng không chạy <code>tailscale down</code>, không logout và không gỡ Tailscale.</div>

                      <h5 class="border-bottom border-primary pb-2 mt-4">8. Truy cập và lưu ý bảo mật</h5>
                      <div class="alert alert-success d-flex gap-2 align-items-start"><i class="bi bi-link-45deg fs-5"></i><div><strong>URL Funnel là địa chỉ duy nhất của thiết bị:</strong> Sau khi Funnel được kích hoạt, URL dạng <code>https://ten-thiet-bi.ten-tailnet.ts.net/</code> được gắn với DNS của thiết bị và không thay đổi khi dừng/bật lại Funnel, restart Tailscale hoặc khởi động lại Raspberry Pi. URL chỉ thay đổi khi thiết bị bị xóa rồi đăng ký lại, đổi tên thiết bị/DNS hoặc thay đổi tên tailnet.</div></div>
                      <ul>
                        <li>URL công khai có dạng <code>https://ten-thiet-bi.ten-tailnet.ts.net/</code>.</li>
                        <li>Trong VBot, bật mục <strong>Cho Phép Truy Cập Bên Ngoài Internet</strong> và nên bật đăng nhập WebUI.</li>
                        <li>Không công khai dịch vụ khác ngoài loopback nếu chưa hiểu rõ rủi ro.</li>
                        <li>Dùng nút <strong>Kiểm tra hệ thống</strong> trên trang quản lý để xem trạng thái thực tế trước và sau mỗi thao tác.</li>
                      </ul>

                      <h5 class="border-bottom border-primary pb-2 mt-4">9. Dừng hẳn hoặc bật lại dịch vụ Tailscale</h5>
                      <div class="bg-dark rounded p-3 code-block text-light">
                        <span class="cmd">$</span> sudo systemctl stop tailscaled<br>
                        <span class="cmd">$</span> sudo systemctl disable tailscaled<br>
                        <span class="cmd">$</span> sudo systemctl enable --now tailscaled
                      </div>
                      <p class="small text-muted mt-2">Dừng service vẫn giữ phần mềm và dữ liệu để sử dụng lại. Sau khi bật lại, nếu thiết bị chưa kết nối thì chạy <code>sudo tailscale up</code>.</p>

                      <h5 class="border-bottom border-warning pb-2 mt-4">10. Đăng xuất thiết bị khỏi Tailscale</h5>
                      <div class="bg-dark rounded p-3 code-block text-light">
                        <span class="cmd">$</span> sudo tailscale logout<br>
                        <span class="cmd">$</span> sudo tailscale up
                      </div>
                      <div class="alert alert-warning small mt-2">Sau khi logout, Raspberry Pi rời tài khoản/tailnet hiện tại. Muốn dùng lại phải chạy <code>tailscale up</code> và đăng nhập lại.</div>

                      <h5 class="border-bottom border-danger pb-2 mt-4">11. Gỡ Tailscale hoàn toàn</h5>
                      <div class="bg-dark rounded p-3 code-block text-light">
                        <span class="cmd">$</span> sudo tailscale funnel reset<br>
                        <span class="cmd">$</span> sudo tailscale serve reset<br>
                        <span class="cmd">$</span> sudo tailscale logout<br>
                        <span class="cmd">$</span> sudo apt remove --purge tailscale tailscale-archive-keyring<br>
                        <span class="cmd">$</span> sudo rm -f /etc/apt/sources.list.d/tailscale.list<br>
                        <span class="cmd">$</span> sudo rm -f /usr/share/keyrings/tailscale-archive-keyring.gpg<br>
                        <span class="cmd">$</span> sudo apt update
                      </div>
                      <div class="alert alert-danger small mt-2"><strong>Tùy chọn dọn dữ liệu trạng thái:</strong> chỉ chạy <code>sudo rm -rf /var/lib/tailscale</code> khi chắc chắn không cần giữ nhận dạng và trạng thái cũ. Trang quản lý yêu cầu xác nhận riêng trước khi thực hiện.</div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
              <div class="card accordion" id="accordion_button_3">
                <div class="card-body">
                  <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_3" aria-expanded="false">
                    Tăng Giới Hạn Tải Lên File Trên WebUI:
                  </h5>
                  <div id="collapse_button_3" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#accordion_button_3">
<div class="card shadow-sm">
                <div class="card-header bg-primary text-white fs-5">
                    <i class="bi bi-rocket-takeoff-fill me-2"></i> Cách nhanh nhất – Chỉ 3 lệnh (khuyên dùng)
                </div>
                <div class="card-body">

                    <div class="alert alert-warning">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        <strong>Trước tiên kiểm tra đúng đường dẫn php.ini của bạn:</strong>
                        <pre class="bg-dark text-white p-3 rounded mt-2 mb-0"><code>php -i | grep "Loaded Configuration File"</code></pre>
                        Kết quả sẽ hiện ra đường dẫn chính xác, ví dụ:<br>
                        <code>/etc/php/8.2/apache2/php.ini</code> (64-bit Bookworm) hoặc <code>/etc/php/7.4/apache2/php.ini</code> (32-bit Bullseye). Lưu ý: sửa đúng file của <code>apache2</code> chứ không phải <code>cli</code>.
                    </div>

                    <p>Sau khi đã biết đúng đường dẫn, chạy 2 lệnh dưới đây (thay <mark>/đường/dẫn/của/bạn/php.ini</mark> cho phù hợp):</p>

                    <pre class="bg-dark text-white p-3 rounded"><code>sudo sed -i 's/upload_max_filesize = .*/upload_max_filesize = 300M/' /đường/dẫn/của/bạn/php.ini
sudo sed -i 's/post_max_size = .*/post_max_size = 350M/' /đường/dẫn/của/bạn/php.ini</code></pre>

                    <p>Và cuối cùng restart Apache2:</p>
                    <pre class="bg-dark text-white p-3 rounded"><code>sudo systemctl restart apache2</code></pre>

                    <div class="alert alert-success mt-4">
                        <i class="bi bi-check2-all me-2"></i>
                        Xong! Giờ bạn có thể upload file lớn tới ~300 MB thoải mái.
                    </div>
                </div>
            </div>

            <hr class="my-5">

            <div class="card shadow-sm">
                <div class="card-header bg-secondary text-white fs-5">
                    <i class="bi bi-pencil-square me-2"></i> Cách thủ công (nếu thích sửa tay)
                </div>
                <div class="card-body">
                    <ol class="list-group list-group-numbered">
                        <li class="list-group-item">Mở file php.ini:
                            <pre class="bg-dark text-white p-3 rounded mt-2 mb-0"><code>sudo nano /đường/dẫn/của/bạn/php.ini</code></pre>
                        </li>
                        <li class="list-group-item">Tìm và sửa 2 dòng:
                            <code>upload_max_filesize = 300M</code><br>
                            <code>post_max_size = 350M</code>
                        </li>
                        <li class="list-group-item">Lưu: <kbd>Ctrl</kbd>+<kbd>X</kbd> → <kbd>Y</kbd> → <kbd>Enter</kbd></li>
                        <li class="list-group-item">Restart Apache2:
                            <pre class="bg-dark text-white p-3 rounded mt-2 mb-0"><code>sudo systemctl restart apache2</code></pre>
                        </li>
                    </ol>
                </div>
            </div>

                  </div>
                </div>
              </div>
              <div class="card accordion" id="accordion_button_4">
                <div class="card-body">
                  <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_4" aria-expanded="false">
                    Đăng Nhập, Đặt Mật Khẩu, Quên Mật Khẩu WebUI:
                  </h5>
                  <div id="collapse_button_4" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#accordion_button_4">
<div class="card shadow-sm mb-4">
                <div class="card-header bg-success text-white fs-5">
                    <i class="bi bi-toggle-on me-2"></i> Bật tính năng đăng nhập WebUI
                </div>
                <div class="card-body">
                    <ol class="list-group list-group-numbered">
                        <li class="list-group-item py-3">
                            Nhấn vào <strong>Avatar</strong> ở góc trên bên phải
                        </li>
                        <li class="list-group-item py-3">
                            Chọn <strong>Cá nhân</strong> → <strong>Cài đặt</strong>
                        </li>
                        <li class="list-group-item py-3">
                            Tìm mục <strong>Đăng nhập Web UI</strong> → <strong>Bật lên</strong>
                            <div class="text-center mt-3">
                                <i class="bi bi-toggle-on text-success fs-1"></i>
                            </div>
                        </li>
                    </ol>
                    <div class="alert alert-success mt-3">
                        <i class="bi bi-check2-all"></i> Xong! Lần sau truy cập WebUI sẽ yêu cầu đăng nhập.
                    </div>
                </div>
            </div>

            <!-- Đặt mật khẩu -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-primary text-white fs-5">
                    <i class="bi bi-key-fill me-2"></i> Đặt mật khẩu đăng nhập WebUI
                </div>
                <div class="card-body">
                    <ol class="list-group list-group-numbered">
                        <li class="list-group-item py-3">
                            Nhấn vào <strong>Avatar</strong> góc trên bên phải
                        </li>
                        <li class="list-group-item py-3">
                            Chọn <strong>Cá nhân</strong> → <strong>Chỉnh sửa hồ sơ</strong>
                        </li>
                        <li class="list-group-item py-3">
                            Tìm mục <strong>Mật khẩu Web UI</strong> → nhập mật khẩu mới của bạn
                        </li>
                        <li class="list-group-item py-3">
                            <strong>Bắt buộc</strong> phải nhập <strong>địa chỉ Email</strong> (dùng để lấy lại mật khẩu nếu quên)
                        </li>
                        <li class="list-group-item py-3 text-success fw-bold">
                            Nhấn <strong>Lưu</strong>
                        </li>
                    </ol>
                </div>
            </div>

            <!-- Quên / Đổi mật khẩu -->
            <div class="card shadow-sm">
                <div class="card-header bg-info text-white fs-5">
                    <i class="bi bi-arrow-repeat me-2"></i> Quên mật khẩu hoặc muốn đổi mật khẩu mới
                </div>
                <div class="card-body">
                    <p class="lead text-center">Chỉ cần làm tương tự như trên:</p>
                    <div class="row text-center">
                        <div class="col-md-6">
                            <div class="card border-primary h-100">
                                <div class="card-body">
                                    <i class="bi bi-shield-exclamation fs-1 text-primary"></i>
                                    <h5 class="mt-3">Quên mật khẩu</h5>
                                    <p>Avatar → Cá nhân → <strong>Quên mật khẩu</strong><br>
                                    Nhập Email đã khai báo → hệ thống sẽ hiển thị mật khẩu</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card border-success h-100">
                                <div class="card-body">
                                    <i class="bi bi-shield-check fs-1 text-success"></i>
                                    <h5 class="mt-3">Đổi mật khẩu</h5>
                                    <p>Avatar → Cá nhân → <strong>Chỉnh sửa hồ sơ</strong><br>
                                    → Nhập mật khẩu mới → Lưu</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
                  </div>
                </div>
              </div>
              <div class="card accordion" id="accordion_button_5">
                <div class="card-body">
                  <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_5" aria-expanded="false">
                    Nút Nhấn và Hành Động Của Nút:
                  </h5>
                  <div id="collapse_button_5" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#accordion_button_5">

                    <div class="card accordion" id="accordion_button_faq_nut_nhan_thuong">
                      <div class="card-body">
                        <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_faq_nut_nhan_thuong" aria-expanded="false" aria-controls="collapse_button_faq_nut_nhan_thuong">
                          Nút Nhấn Thường (Nhấn Nhả):</h5>
                        <div id="collapse_button_faq_nut_nhan_thuong" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_faq_nut_nhan_thuong">

<!-- Nút UP -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-primary text-white fs-5">
                    <i class="bi bi-volume-up-fill me-2"></i> Nút UP (Tăng âm lượng)
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-md-6">
                            <div class="border rounded p-4 bg-light">
                                <h5 class="text-primary"><i class="bi bi-hand-index"></i> Nhấn – Nhả</h5>
                                <p class="lead fw-bold">Tăng âm lượng từng bước</p>
                                <small class="text-muted">(bước tăng được thiết lập trong Config.json)</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="border rounded p-4 bg-light">
                                <h5 class="text-danger"><i class="bi bi-hand-index-fill"></i> Nhấn Giữ</h5>
                                <p class="lead fw-bold">Tăng âm lượng lên tối đa ngay lập tức</p>
                                <small class="text-muted">(giá trị max trong Config.json)</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Nút DOWN -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-primary text-white fs-5">
                    <i class="bi bi-volume-down-fill me-2"></i> Nút DOWN (Giảm âm lượng)
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-md-6">
                            <div class="border rounded p-4 bg-light">
                                <h5 class="text-primary"><i class="bi bi-hand-index"></i> Nhấn – Nhả</h5>
                                <p class="lead fw-bold">Giảm âm lượng từng bước</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="border rounded p-4 bg-light">
                                <h5 class="text-danger"><i class="bi bi-hand-index-fill"></i> Nhấn Giữ</h5>
                                <p class="lead fw-bold">Giảm âm lượng xuống thấp nhất ngay</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Nút MIC -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-success text-white fs-5">
                    <i class="bi bi-mic-fill me-2"></i> Nút MIC
                </div>
                <div class="card-body">

                    <div class="accordion" id="accordionMic">
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#micStandby">
                                    <strong>Trạng thái chờ được đánh thức</strong>
                                </button>
                            </h2>
                            <div id="micStandby" class="accordion-collapse collapse show" data-bs-parent="#accordionMic">
                                <div class="accordion-body">
                                    <strong>Nhấn – Nhả:</strong> Bật/Tắt Microphone<br>
                                    <strong>Nhấn Giữ:</strong> Bật/Tắt chế độ câu phản hồi (feedback)
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#micMusic">
                                    Đang phát nhạc (Media Player)
                                </button>
                            </h2>
                            <div id="micMusic" class="accordion-collapse collapse" data-bs-parent="#accordionMic">
                                <div class="accordion-body">
                                    <strong>Nhấn – Nhả:</strong> Tạm dừng / Tiếp tục phát nhạc<br>
                                    <strong>Nhấn Giữ:</strong> Dừng phát nhạc hoàn toàn
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#micTTS">
                                    Đang phát câu trả lời (TTS)
                                </button>
                            </h2>
                            <div id="micTTS" class="accordion-collapse collapse" data-bs-parent="#accordionMic">
                                <div class="accordion-body">
                                    <strong>Nhấn Nhả hoặc Nhấn Giữ:</strong> Dừng ngay câu trả lời đang phát
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>

            <!-- Nút WAKE UP -->
            <div class="card shadow-sm mb-5">
                <div class="card-header bg-warning text-dark fs-5">
                    <i class="bi bi-chat-dots-fill me-2"></i> Nút WAKE UP (Đánh thức Bot)
                </div>
                <div class="card-body">

                    <div class="accordion" id="accordionWake">
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#wakeStandby">
                                    <strong>Trạng thái chờ được đánh thức</strong>
                                </button>
                            </h2>
                            <div id="wakeStandby" class="accordion-collapse collapse show" data-bs-parent="#accordionWake">
                                <div class="accordion-body">
                                    <strong>Nhấn – Nhả:</strong> Đánh thức Bot (Wake Up)<br>
                                    <strong>Nhấn Giữ:</strong> Bật/Tắt chế độ hội thoại liên tục
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#wakeMusic">
                                    Đang phát nhạc
                                </button>
                            </h2>
                            <div id="wakeMusic" class="accordion-collapse collapse" data-bs-parent="#accordionWake">
                                <div class="accordion-body">
                                    <strong>Nhấn – Nhả:</strong> Tạm dừng nhạc + Đánh thức Bot để nghe lệnh<br>
                                    <strong>Nhấn Giữ:</strong> Dừng nhạc hoàn toàn
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#wakeTTS">
                                    Đang phát câu trả lời (TTS)
                                </button>
                            </h2>
                            <div id="wakeTTS" class="accordion-collapse collapse" data-bs-parent="#accordionWake">
                                <div class="accordion-body">
                                    <strong>Nhấn Nhả hoặc Nhấn Giữ:</strong> Dừng ngay câu trả lời
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
                  <div class="row mb-3">
                    <b class="text-danger">Sơ Đồ 4 Nút Nhấn Nhả: <a href="https://github.com/user-attachments/assets/8c43d1fd-bf39-47db-a939-052e6540e074" target="_blank">Nhấn Vào Đây Để Xem Sơ Đồ</a></b>
                  </div>
                        </div>
                      </div>
                    </div>


                    <div class="card accordion" id="accordion_button_faq_nut_nhan_encoder">
                      <div class="card-body">
                        <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_faq_nut_nhan_encoder" aria-expanded="false" aria-controls="collapse_button_faq_nut_nhan_encoder">
                          Nút Nhấn Xoay Encoder:</h5>
                        <div id="collapse_button_faq_nut_nhan_encoder" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_faq_nut_nhan_encoder">
                          Chức năng được lựa chọn trong Phần: Cấu Hình Config -> Cấu Hình Nút Nhấn
                        </div>
                      </div>
                    </div>
<div class="alert alert-primary mt-3">
Ghi Chú: <br/> - Nhấn giữ bất kỳ nút nhấn nào trong khoảng 20 giây rồi nhả ra để đặt lại toàn bộ cấu hình Wi-Fi. VBot sẽ sao lưu và cập nhật <code>resource/set_wifi_via_ble/btwifiset.py</code> vào <code>/usr/local/btwifiset/btwifiset.py</code>, rồi khởi động lại riêng dịch vụ BLE để cấu hình Wi-Fi. Không xóa profile Bluetooth PAN hoặc Ethernet. Nếu chưa cài BLE, hệ thống vẫn reset Wi-Fi và dùng AP cấu hình.<br/>
- Nhấn giữ bất kỳ nút nhấn nào trong khoảng 15 giây rồi nhả ra để bật Bluetooth cấu hình Wifi (Khi đã được cấu hình Xem Chi Tiết Bên Dưới: <b>Cài Đặt Cấu Hình Wifi Qua Bluetooth</b>)<br/>
- Nhấn giữ bất kỳ nút nhấn nào trong khoảng 10 giây rồi nhả ra để đọc địa chỉ ip hiện tại<br/>
- Nhấn giữ bất kỳ nút nhấn nào trong khoảng 6 giây rồi nhả ra để ngắt kết nối bluetooth với thiết bị đang được kết nối (Khi đã được cài trên hệ thống <a href='FAQ.php' target='_blank'>Nhấn Để Xem Chi Tiết</a>)
                    </div>
                  </div>
                </div>
              </div>

              <div class="card accordion" id="accordion_button_6">
                <div class="card-body">
                  <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_6" aria-expanded="false">
                    Cấu Hình Auto/Tự Động Chạy VBot Cùng Hệ Thống:
                  </h5>
                  <div id="collapse_button_6" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#accordion_button_6">
                    - Di chuyển tới Tab: <b>Command/Terminal</b><br />
                    - Chọn vào: <b>VBot Auto Run => Cài đặt cấu hình Auto</b> (Hệ thống sẽ tự động tạo và cài đặt file cấu hình VBot để khởi động cùng hệ thống)<br /><br />
                    - Cài đặt xong, tiếp tục chọn vào: <b>VBot Auto Run => Kích Hoạt</b> (Hệ thống sẽ tự động khởi chạy Chương Trình VBot khi thiết bị khởi động xong)<br /><br />
                    - Các tùy chọn điều khiển khác liên quan tới Auto khởi động cũng sẽ nằm trong: <b>Command/Terminal => VBot Auto Run</b>
                  </div>
                </div>
              </div>
              <div class="card accordion" id="accordion_button_7">
                <div class="card-body">
                  <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_7" aria-expanded="false">
                    Cấu Hình Auto Kết Nối Wifi hoặc Tạo Điểm Truy Cập AP:
                  </h5>
                  <div id="collapse_button_7" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#accordion_button_7">
                    - Truy Cập Tab: <b>Command/Terminal</b> -> <b>OS Wifi</b>
                    <br />
                    <b>- Restart Auto Wifi Manager:</b> Khởi động lại Services Auto Wifi Manaager đang chạy trên hệ thống<br />
                    <b>- Enable Auto Wifi Manager:</b> Kích Hoạt Services Auto Wifi Manaager trên hệ thống (Mặc định là đã kích hoạt từ trước rồi)<br />
                    <b>- Install Auto Wifi Manager:</b> Chỉ Cài Đặt Auto Wifi Manager Và Tạo Điểm truy Cập AP, Tự động kết nối lại khi mất mạng hoặc hệ thống mạng khởi động sau VBot<br />
                    <b>- Install Auto Wifi Manager + Đọc IP:</b> Cài Đặt Auto Wifi Manager + Đọc Địa Chỉ IP Ra Loa Và Tạo Điểm truy Cập AP,
                    Tự động kết nối lại khi mất mạng hoặc hệ thống mạng khởi động sau VBot,
                    Nếu phát hiện địa chỉ IP Local bị thay đổi hoặc mạng wifi trước đo bị thay đổi sẽ tự đọc địa chỉ ip local mới<br />
                    <b>- Logs Auto Wifi Manager:</b> Kiểm Tra Logs Quá Trình Hoạt Động<br />
                    <b>- Status Auto Wifi Manager:</b> Kiểm tra trạng thái xem là: đang hoạt động hay không<br />
                    <p class="mt-2">Khi chưa kết nối Wi-Fi router, VBot phát AP <b>VBot_Assistant</b>; kết nối AP rồi mở <b>http://192.168.4.1</b> để cấu hình. Bluetooth PAN có Internet vẫn không chặn AP. Phiên bản mới giữ AP khi có thiết bị đang cấu hình, không tự tắt theo chu kỳ 2 phút. Khi AP rảnh, hệ thống định kỳ thử lại một mạng đã lưu đang nhìn thấy; thời gian xuất hiện AP còn tùy NetworkManager và driver.</p>
                    <p>Nếu AP chưa xuất hiện, xem <code>journalctl -u wifi-connect.service -n 80 --no-pager</code>. Dòng <b>AP đã hoạt động</b> cho biết NetworkManager đã kích hoạt profile AP; dòng <b>Tiến hành phát</b> chỉ là bắt đầu khởi tạo. Khi đang thử IP/DNS mới trong WebUI, hệ thống chờ xác nhận/khôi phục trước khi chuyển sang AP.</p>
                  </div>
                </div>
              </div>
            <div class="card accordion" id="accordion_button_wifi_via_ble">
            <div class="card-body">
            <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_wifi_via_ble" aria-expanded="false" aria-controls="collapse_button_wifi_via_ble">
            Cài Đặt Cấu Hình Wifi Qua Bluetooth:</h5>
            <div id="collapse_button_wifi_via_ble" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_wifi_via_ble">

  <div class="alert alert-info">
    <strong>Hướng dẫn:</strong> Cấu hình Bluetooth & cài đặt <b>Rpi-SetWiFi-viaBluetooth</b> trên Raspberry Pi<br/>
<br/>
<b>Hướng Dẫn Sử Dụng APP BTBerryWifi Cấu Hình Wifi Cho Loa VBot: <a href="https://docs.google.com/document/d/1qX4mNQAQWzEbEEpk4AWL95_nlinlArLg/edit" target="_blank">https://docs.google.com/document/d/1qX4mNQAQWzEbEEpk4AWL95_nlinlArLg</a></b>
<p class="mt-3"><b>Tự phục hồi liên kết BLE bị lỗi xác thực:</b> Khi dịch vụ BT WiFi Set đang chạy, VBot theo dõi tín hiệu lỗi xác thực của thiết bị vừa đọc/ghi dữ liệu cấu hình Wi-Fi trong 5 phút gần nhất. Nếu có ít nhất 3 lỗi trong 3 phút, thiết bị đã ngắt kết nối và không có PCM âm thanh hoặc Bluetooth PAN đang hoạt động, hệ thống sao lưu rồi xóa riêng liên kết ghép đôi cũ trên loa. Sau một lần phục hồi, hệ thống chờ app kết nối ổn định 13 giây mới cho phép tự phục hồi tiếp. Nếu chưa kết nối lại được, reboot loa sẽ xóa trạng thái chờ để thử lại từ đầu; restart riêng dịch vụ BLE không xóa trạng thái này. Mất sóng, chủ động ngắt kết nối hoặc lỗi không rõ nguyên nhân không làm xóa ghép đôi. BlueZ cũ không cung cấp tín hiệu lý do ngắt thì cần xử lý thủ công.</p>
<p>Backup liên kết và dữ liệu giới hạn phục hồi nằm tại <code>/var/lib/vbot-ble-recovery/</code>, chỉ root được đọc vì có khóa ghép đôi; không đưa thư mục này vào bản phát hành. Xem log: <code>journalctl -u btwifiset.service -n 100 --no-pager</code>, tìm <code>[BLE Recovery]</code>. Sau phục hồi, kết nối lại app; nếu điện thoại còn lưu khóa cũ, cần chọn <b>Quên thiết bị</b> trên điện thoại. Loa không thể tự xóa khóa lưu trên điện thoại.</p>
<p>Cập nhật bản BLE đã cài bằng mã nguồn đi kèm VBot (có backup, chỉ restart BT WiFi Set):</p>
<pre class="bg-dark text-light p-3 rounded"><code>cd /home/pi/VBot_Offline
sudo python3 resource/set_wifi_via_ble/fix_ble_startup.py --root /home/pi/VBot_Offline --apply --sync-source --restart</code></pre>
	
  </div>

<div class="card shadow-sm mb-4">
  <div class="card-header bg-primary text-white">
    <i class="bi bi-shield-lock"></i> Mật khẩu BTwifiSet và xác thực quản trị
  </div>
  <div class="card-body">
    <p><b>Mật khẩu BTwifiSet</b> là mật khẩu riêng bảo vệ dịch vụ cấu hình Bluetooth trên loa. Mật khẩu này lưu tại <code>/usr/local/btwifiset/crypto</code>, không nằm trong <code>Config.json</code>; đây không phải mật khẩu Wi-Fi, SSH hoặc mã ghép đôi Bluetooth.</p>
    <ol>
      <li class="mb-3">SSH vào loa, mở hoặc tạo file mật khẩu:
        <pre class="bg-dark text-light p-3 rounded mt-2"><code>sudo nano /usr/local/btwifiset/crypto</code></pre>
        Nhập mật khẩu bạn tự chọn vào <b>dòng đầu tiên</b>. Nhấn <code>Ctrl+O</code>, <code>Enter</code> để lưu, rồi <code>Ctrl+X</code> để thoát.
      </li>
      <li class="mb-3">Đặt quyền đọc file và khởi động lại dịch vụ để nhận mật khẩu mới:
        <pre class="bg-dark text-light p-3 rounded mt-2"><code>sudo chmod 600 /usr/local/btwifiset/crypto
sudo systemctl restart btwifiset.service</code></pre>
        Phiên cấu hình Bluetooth đang mở có thể bị ngắt; kết nối lại sau khi dịch vụ khởi động.
      </li>
      <li>Trong <b>VBotScanDevice / VBot Device Manager</b>, chọn loa ở tab <b>Bluetooth / Wi-Fi</b>, nhập cùng mật khẩu vào ô <b>Mật khẩu BTwifiSet</b> và kết nối Bluetooth. Mở <b>Quản trị VBot</b>, nhập lại mật khẩu nếu ô đã được xóa sau kết nối, rồi nhấn <b>Xác thực quản trị</b> và xác nhận.</li>
    </ol>
    <p class="mb-0">Xác thực quản trị sẽ khóa BTwifiSet và bật kết nối mã hóa cho các thao tác quản trị. Những lần kết nối sau cần nhập mật khẩu này. Mỗi loa lưu mật khẩu riêng; không đưa file <code>crypto</code> chứa mật khẩu vào bộ phát hành dùng chung.</p>
  </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-primary text-white">
        <i class="bi bi-terminal"></i> Hướng dẫn cài đặt WiFi qua Bluetooth (Tự động)
    </div>

    <div class="card-body">
        <div class="alert alert-warning">
            <i class="bi bi-shield-lock-fill"></i>
            <b>Yêu cầu bắt buộc:</b>  
            Cần <b>truy cập SSH</b> vào Raspberry Pi để thực hiện các lệnh cài đặt bên dưới.
        </div>

        <p class="mb-3">
            Hệ thống hỗ trợ <b>cấu hình WiFi qua Bluetooth hoàn toàn tự động</b>.  
            Sau khi đăng nhập SSH vào thiết bị, thực hiện các bước sau:
        </p>

        <ol class="mb-4">
            <li class="mb-3">
                <b>Bước 1:</b> Di chuyển đến thư mục cài đặt
                <pre class="bg-dark text-light p-3 rounded mt-2"><code>$:> cd /home/pi/VBot_Offline/resource/set_wifi_via_ble</code></pre>
            </li>

            <li class="mb-3">
                <b>Bước 2:</b> Chạy script cài đặt
                <pre class="bg-dark text-light p-3 rounded mt-2"><code>$:> bash btwifisetInstall.sh</code></pre>
            </li>

            <li class="mb-3">
                <b>Bước 3:</b> Khởi động lại hệ thống sau khi cài đặt thành công
                <pre class="bg-dark text-light p-3 rounded mt-2"><code>$:> sudo reboot</code></pre>
            </li>
        </ol>

        <div class="alert alert-success mb-0">
            <i class="bi bi-check-circle-fill"></i>
            Sau khi khởi động lại, hệ thống sẵn sàng cấu hình WiFi qua Bluetooth.
        </div>
    </div>
</div>



  <!-- BƯỚC 1 -->
  <div class="card mb-4 shadow-sm">
    <div class="card-header bg-primary text-white">
        <i class="bi bi-terminal"></i> Hướng dẫn cài đặt WiFi qua Bluetooth (Thủ Công)
    </div>
    <div class="card-header bg-primary text-white">
      🔧 Bước 1: Sửa file <code>/etc/apt/sources.list</code>
    </div>
    <div class="card-body">
      <p><b>1. Mở file cấu hình:</b></p>
      <pre class="bg-dark text-light p-3 rounded"><code>sudo nano /etc/apt/sources.list</code></pre>
      <p><b>2. Chú thích dòng sau (thêm <code>#</code> phía trước):</b></p>
      <pre class="bg-dark text-light p-3 rounded"><code>#deb http://raspbian.raspberrypi.org/raspbian/ bullseye main contrib non-free rpi</code></pre>
      <p><b>3. Thêm dòng mới:</b></p>
      <pre class="bg-dark text-light p-3 rounded"><code>deb http://archive.raspbian.org/raspbian bullseye main contrib non-free</code></pre>
      <p class="text-muted">
        Nhấn <kbd>Ctrl</kbd> + <kbd>X</kbd> → <kbd>Y</kbd> → <kbd>Enter</kbd> để lưu
      </p>
      <p><b>4. Áp dụng thay đổi:</b></p>
      <pre class="bg-dark text-light p-3 rounded"><code>
sudo apt clean
sudo apt update
      </code></pre>
    </div>
  </div>
  <!-- BƯỚC 2 -->
  <div class="card mb-4 shadow-sm">
    <div class="card-header bg-success text-white">
      📡 Bước 2: Bật & kiểm tra Bluetooth
    </div>
    <div class="card-body">
      <p><b>1. Kích hoạt dịch vụ Bluetooth:</b></p>
      <pre class="bg-dark text-light p-3 rounded"><code>
sudo systemctl enable bluetooth.service
sudo systemctl enable hciuart.service
sudo reboot
      </code></pre>
      <span class="badge bg-warning text-dark mb-3">Hệ thống sẽ tự khởi động lại</span>
      <p class="mt-3"><b>2. Kiểm tra Bluetooth đã hoạt động:</b></p>
      <pre class="bg-dark text-light p-3 rounded"><code>hciconfig</code></pre>
      <p><b>Kết quả đúng sẽ giống như:</b></p>
      <pre class="bg-dark text-light p-3 rounded"><code>
hci0:   Type: Primary  Bus: UART
        UP RUNNING PSCAN ISCAN
      </code></pre>
      <hr>
      <p><b>3. Kiểm tra chi tiết dịch vụ:</b></p>
      <pre class="bg-dark text-light p-3 rounded"><code>systemctl status hciuart</code></pre>
      <pre class="bg-dark text-light p-3 rounded"><code>systemctl status bluetooth</code></pre>
    </div>
  </div>
  <!-- BƯỚC 3 -->
  <div class="card mb-4 shadow-sm">
    <div class="card-header bg-dark text-white">
      📶 Bước 3: Cài Rpi-SetWiFi-viaBluetooth
    </div>
    <div class="card-body">
      <p><b>1. Chạy lệnh cài đặt:</b></p>
      <pre class="bg-dark text-light p-3 rounded"><code>
curl  -L https://raw.githubusercontent.com/marion001/Rpi-SetWiFi-viaBluetooth/main/btwifisetInstall.sh | bash
      </code></pre>
<div class="alert alert-secondary mt-3">
  <b>📌 Trong quá trình cài đặt, chương trình sẽ lần lượt hỏi:</b>
</div>

<div class="table-responsive">
  <table class="table table-bordered align-middle">
    <thead class="table-light">
      <tr>
        <th style="width:50%">Câu hỏi</th>
        <th>Giá trị cần nhập</th>
      </tr>
    </thead>
    <tbody>
      <tr>
        <td>
          Specify <b>btwifiset</b> service install location
        </td>
        <td>
          <span class="badge bg-info text-dark">Nhấn Enter</span>
          <div class="text-muted small">
            (Sử dụng thư mục mặc định)
          </div>
        </td>
      </tr>
      <tr>
        <td>
          Bluetooth password (encryption key)
          <br>
          <span class="text-muted small">
            [Default: VBot-Assistant]
          </span>
        </td>
        <td>
          <code class="text-danger fw-bold">vbot123</code>
        </td>
      </tr>
      <tr>
        <td>
          btwifiset needs your WiFi Country code
        </td>
        <td>
          <code class="fw-bold">vn</code>
        </td>
      </tr>
    </tbody>
  </table>
</div>
<div class="alert alert-success mt-3 mb-0">
  ✔ Sau khi nhập xong các thông tin trên, chương trình sẽ tự động cài đặt
  <b>Rpi-SetWiFi-viaBluetooth</b>
</div><br/>
      <p class="text-success">
        ✔ Sau khi cài đặt hoàn tất, khởi động lại hệ thống bằng lệnh
      </p>
      <pre class="bg-dark text-light p-3 rounded"><code>sudo reboot</code></pre>
    </div>
<!-- APP KẾT NỐI BLUETOOTH -->
<div class="card mb-4 shadow-sm">
  <div class="card-header bg-warning text-dark">
    📱 APP Kết Nối Bluetooth Với Loa VBot
  </div>
  <div class="card-body">
    <p class="text-center">
      Tên ứng dụng:
      <span class="fw-bold text-danger">BTBerryWifi</span>
    </p>
    <div class="row">
      <div class="col-md-6 mb-2">
        <div class="border rounded p-3 h-100">
          <h6 class="text-primary mb-2">🍎 IOS</h6>
          <a href="https://apps.apple.com/us/app/btberrywifi/id1596978011" target="_blank" class="btn btn-outline-primary btn-sm">Mở App Store</a>
          <div class="small text-muted mt-2">
            https://apps.apple.com/us/app/btberrywifi/id1596978011
          </div>
        </div>
      </div>
      <div class="col-md-6 mb-2">
        <div class="border rounded p-3 h-100">
          <h6 class="text-success mb-2">🤖 Android</h6>
          <a href="https://play.google.com/store/apps/details?id=com.bluepieapps.btberrywifi" target="_blank" class="btn btn-outline-success btn-sm">
            Mở Google Play
          </a>
          <div class="small text-muted mt-2">
            https://play.google.com/store/apps/details?id=com.bluepieapps.btberrywifi
          </div>
        </div>
      </div>
    </div>
    <div class="alert alert-info mt-3 mb-0">
      📌 Dùng ứng dụng <b>BTBerryWifi</b> để kết nối Bluetooth và cấu hình WiFi cho <b>Loa VBot</b>
    </div>
  </div>
</div>
<div class="alert alert-warning mt-3">
  ⏱️ <b>Lưu ý:</b> Bluetooth sẽ tự động bật trong khoảng
  <b>15 – 20 phút</b> kể từ khi loa được cấp nguồn,
  sau đó sẽ <b>tự tắt</b>.
  <br>
  <span class="text-muted">
    (Khoảng thời gian này đủ để cấu hình WiFi cho loa)
  </span>
</div>
  </div>
            </div>
            </div>
            </div>
			
			  
              <div class="card accordion" id="accordion_button_oled_i2c">
                <div class="card-body">
                  <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_oled_i2c" aria-expanded="false" aria-controls="collapse_button_oled_i2c">
                    Kết Nối Màn Hình I2C (<font color=red>Không còn được hỗ trợ</font>):
                  </h5>
                  <div id="collapse_button_oled_i2c" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_oled_i2c">
                    Loại Màn Hình Đang Được Hỗ Trợ: <b>OLED 128X64 0.96 INCH 1306 giao tiếp I2C</b><br />
                    Sơ Đồ Kết Nối Chân Pin Với GPIO (Loại Giao Tiếp i2c 4 chân Pin):<br />
                    <b>
                      - SDA ==> GPIO2 (Pin 3)<br />
                      - SCL ==> GPIO3 (Pin 5)<br />
                      - VCC ==> 3.3V (Pin 1)<br />
                      - GND ==> GND(Pin 14)<br />
                    </b>
                    Hình Ảnh Sơ Đồ Chân Kết Nối: <a href="https://github.com/user-attachments/assets/655e0b0a-4891-4a6f-aab8-19c5feb139ed" target="_blank"> Xem Ảnh Kết Nối</a><br />
                    Khi kết nối xong các chân cần chạy lệnh sau để kiểm tra xem màn hình đã được nhận diện với địa chỉ 3c chưa:<br />
                    <b>$:> sudo i2cdetect -y 1</b><br />
                    Nếu nhận diện thành công sẽ có địa chỉ 3c như ảnh: <a href="https://github.com/user-attachments/assets/7aa88c10-7763-422d-ac48-1ad31339fe6f" target="_blank">Xem Ảnh</a>
                    <br />
                    Tài Liệu Tham Khảo:<br />
                    - <a href="https://github.com/adafruit/Adafruit_Python_SSD1306" target="_blank">https://github.com/adafruit/Adafruit_Python_SSD1306</a><br />
                    - <a href="https://www.the-diy-life.com/add-an-oled-stats-display-to-raspberry-pi-os-bullseye/" target="_blank">https://www.the-diy-life.com/add-an-oled-stats-display-to-raspberry-pi-os-bullseye/</a>
                    - <a href="https://www.instructables.com/Raspberry-Pi-Monitoring-System-Via-OLED-Display-Mo/" target="_blank">https://www.instructables.com/Raspberry-Pi-Monitoring-System-Via-OLED-Display-Mo/</a>
                  </div>
                </div>
              </div>
              <div class="card accordion" id="accordion_button_tao_gcloud_driver_json">
                <div class="card-body">
                  <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_tao_gcloud_driver_json" aria-expanded="false" aria-controls="collapse_button_tao_gcloud_driver_json">
                    Tạo Tệp Json Google Driver Backup:
                  </h5>
                  <div id="collapse_button_tao_gcloud_driver_json" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_tao_gcloud_driver_json">
                    <a href="https://docs.google.com/document/d/1-VTi9MOAgQoR8jZrhN9FlZxjWsq2vDuy/edit?usp=drive_link&ouid=106149318613102395200&rtpof=true&sd=true" target="_blank">Nhấn Để Mở File Hướng Dẫn Tạo Json GDriver</a>
                  </div>
                </div>
              </div>
              <div class="card accordion" id="accordion_button_add_vbot_assist_hass">
                <div class="card-body">
                  <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_add_vbot_assist_hass" aria-expanded="false" aria-controls="collapse_button_add_vbot_assist_hass">
                    Liên Kết VBot Vào Hass - Home Assistant:
                  </h5>
                  <div id="collapse_button_add_vbot_assist_hass" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_add_vbot_assist_hass">
                    <h6 class="fw-bold">Chọn nơi xử lý câu lệnh nhà thông minh</h6>
                    <ol>
                      <li>Mở <a href="Config.php">Cấu hình</a> → Cấu Hình Kết Nối Tới Home Assistant (HASS). Bật kết nối và kiểm tra URL, token.</li>
                      <li>Ở <b>Nguồn xử lý dữ liệu Home Assistant</b>, chọn <b>Hệ thống VBot Xử Lý</b> để dùng bộ lọc, tên thiết bị và lệnh tùy chỉnh của VBot như trước.</li>
                      <li>Chọn <b>Assist Home Assistant xử lý</b> để gửi câu lệnh qua WebSocket đang kết nối. Trong Home Assistant, chỉ cho Assist truy cập các thiết bị bạn muốn điều khiển. Bộ lọc của VBot không giới hạn thiết bị mà Assist có thể điều khiển.</li>
                      <li>Trong chế độ Assist, có thể để trống mã tác nhân và ngôn ngữ để dùng mặc định. Nếu cần ngữ cảnh phòng, nhập <code>device_id</code> của thiết bị đã gán phòng trong Home Assistant. Bật ghi nhớ hội thoại để hỏi tiếp trong 60 giây từ cùng nguồn.</li>
                      <li>Lưu, khởi động lại VBot và thử hỏi “Đèn phòng khách đang bật chưa?”. Dùng đúng tên hoặc tên gọi khác đã đặt trong Home Assistant.</li>
                      <li>Nút thử Assist gửi lệnh thật qua kết nối đang chạy. Hãy bắt đầu bằng câu hỏi trạng thái và kiểm tra phản hồi trước khi thử điều khiển.</li>
                    </ol>
                    <p>Nếu mất kết nối khi gửi lệnh, hãy kiểm tra trạng thái thiết bị trước khi nói lại. VBot không tự gửi lại lệnh qua HTTP hoặc chuyển sang điều khiển cục bộ.</p>
                    Truy Cập Tài Liệu: <a href="https://github.com/marion001/VBot_Offline_Custom_Component" target="_blank">https://github.com/marion001/VBot_Offline_Custom_Component</a>
                  </div>
                </div>
              </div>
              <div class="card accordion" id="accordion_button_train_hotword_snowboy">
                <div class="card-body">
                  <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_train_hotword_snowboy" aria-expanded="false" aria-controls="collapse_button_train_hotword_snowboy">
                    Hướng Dẫn Train Hotword Snowboy, Cài Thư Viện Snowboy:
                  </h5>
                  <div id="collapse_button_train_hotword_snowboy" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_train_hotword_snowboy">
                    <div class="alert alert-warning mt-2">
                      <strong>Lưu ý kiến trúc 32-bit / 64-bit:</strong> Thư viện <b>Snowboy</b> chỉ hỗ trợ hệ điều hành <b>32-bit (ARMhf / Bullseye, Python 3.9)</b>. Trên hệ điều hành <b>64-bit (ARM64 / Bookworm, Python 3.11)</b>, Snowboy được tự động ẩn — hãy dùng <b>microWakeWord v2</b> (nhận diện 100% offline, lõi Rust 64-bit, không cần API Key) hoặc <b>Porcupine v3</b>.
                    </div>
                    <b>- Cài Thư Viện Snowboy (chỉ 32-bit):</b> <br />
                    <b>- Auto Tự Động Cài Đặt:</b> Truy Cập Vào SSH Và Chạy Lệnh Sau Trong Console<br />
                    <b>$:> sudo python3 /home/pi/VBot_Offline/resource/snowboy/Auto_install.py</b><br /><br />
                    <b>- Nếu Cài Đặt Thủ Công:</b>
                    Chạy Lần Lượt Các Lệnh Sau<br />
                    <b>
                      $:> cd ~<br />
                      $:> sudo apt update<br />
                      $:> sudo apt install -y swig<br />
                      $:> sudo apt install -y libatlas-base-dev liblapack-dev libblas-dev libopenblas-dev<br />
                      $:> wget https://www.piwheels.org/simple/scipy/scipy-1.13.1-cp39-cp39-linux_armv7l.whl<br />
                      $:> pip install scipy-1.13.1-cp39-cp39-linux_armv7l.whl<br />
                      $:> git clone https://github.com/seasalt-ai/snowboy.git<br />
                      $:> cd ~/snowboy<br />
                      $:> cd /home/pi/snowboy/swig/Python3<br />
                      $:> make</br>
                      $:> sudo python3 /home/pi/snowboy/setup.py install<br />
                      $:> sudo cp /home/pi/VBot_Offline/resource/snowboy/snowboydetect.py /usr/local/lib/python3.9/dist-packages/snowboy-1.3.0-py3.9.egg/snowboy/<br />
                      $:> sudo cp /home/pi/VBot_Offline/resource/snowboy/_snowboydetect.so /usr/local/lib/python3.9/dist-packages/snowboy-1.3.0-py3.9.egg/snowboy/<br />
                      $:> sudo cp /home/pi/VBot_Offline/resource/snowboy/common.res /usr/local/lib/python3.9/dist-packages/snowboy-1.3.0-py3.9.egg/snowboy/</b>
                    <hr />
                    <b>- Train Hotword:</b> Lần Lượt Các Bước Sau<br />
                    - <b>Lưu Ý: Cần Sử dụng 1 thiết bị khác không chạy VBot để Train</b><br /><br>
                    B1: <b>Cài Docker trên thiết bị (Cách cài các bạn tham khảo trên google nhé)</b><br /><br />
                    B2: Chạy lệnh sau: <b>$:> sudo docker pull rhasspy/snowboy-seasalt</b><br /><br />
                    B3: Chạy tiếp lệnh sau: <b>$:> docker run -it -p 8899:8000 rhasspy/snowboy-seasalt</b><br /><br />
                    B4: Docker sẽ khởi chạy rhasspy/snowboy-seasalt, hãy kiểm tra xem đã chạy thành công chưa bằng cách truy cập: http://ip:8899<br />
                    nếu cập được vào và hiển thị giao diện để Train là OK<br /><br />
                    B5: Cần Stop, không cho chạy VBot. Sau đó Truy cập vào SHH với thiết bị chạy VBot rồi chạy lệnh sau:<br />
                    - <b>$:> cd /home/pi/VBot_Offline/resource/test_device</b><br /><br />
                    B6: Mở file <b>Trail_Hotword_Snowboy.py</b> điền địa chỉ ip của thiết bị chạy Docker rhasspy/snowboy-seasalt là dòng số 14 là: <b>server_url = "http://192.168.14.17:8899"</b> thay địa chỉ ip vào, xong lưu lại file<br /><br />
                    B7: Chạy file <b>Trail_Hotword_Snowboy.py</b> bằng lệnh: <b>$:> python3 Trail_Hotword_Snowboy.py</b> nhập tên file hotword cần tạo và nói vào Microphone lần lượt 7 lần<br /><br />
                    - Hoàn tất Train sẽ xuất hiện file <b>.pmdl</b> với tên bạn tạo. Sao chép file đó vào đường dẫn: <b>/home/pi/VBot_Offline/resource/snowboy/hotword</b> hoặc sử dụng Giao Diện để tải lên file<br />
                    Nguồn Tham khảo: <a href="https://github.com/rhasspy/snowboy-seasalt" target="_blank">https://github.com/rhasspy/snowboy-seasalt</a>
                  </div>
                </div>
              </div>

              <div class="card accordion" id="accordion_button_socket_streaming_audio_server">
                <div class="card-body">
                  <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_socket_streaming_audio_server" aria-expanded="false" aria-controls="collapse_button_socket_streaming_audio_server">
                    Socket Server Streaming Audio:</h5>
                  <div id="collapse_button_socket_streaming_audio_server" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_socket_streaming_audio_server">
                    - Bạn có thể dùng các thiết bị để làm Client như ESP32, Raspberry Pi, Máy Tính, V..v....<br />
                    - Client Cần Đọc Dữ Liệu Âm Thanh Từ Microphone Và Streaming Trực Tiếp Tới Server Chạy VBot<br /><br /><br />
                    <hr />
                    <h5>Nếu Lựa CHọn ESP32, ESP32s3, ESP32 D1 Mini</h5>
                    - Truy Cập Vào Github Sau: <a href="https://github.com/marion001/VBot_Client_Offline" target="_blank">https://github.com/marion001/VBot_Client_Offline</a>
                    Hỗ trợ phát âm thanh .mp3 qua api (Chỉ dùng với cùng lớp mạng nội bộ Local, URL là dạng http, không hỗ trợ https):<br /><br />
                    - Demo CURL phát âm thanh:<br />
                    <pre class="text-danger">
	curl -X POST http://192.168.14.80/play_audio -d "url=http://192.168.14.17/1.mp3"
	</pre>
                    - DEMO CURL dừng phát âm thanh:<br />
                    <pre class="text-danger">
	curl http://192.168.14.80/stop_audio
	</pre>
                    - DEMO CURL Restart ESP:<br />
                    <pre class="text-danger">
	curl -X POST http://192.168.14.80/restart
		</pre>
                    - DEMO CURL Reset Wifi:<br />
                    <pre class="text-danger">
	curl -X POST http://192.168.14.80/resetwifi
	</pre>
                    - DEMO CURL xóa, đặt lại toàn bộ dữ liệu về mặc định:<br />
                    <pre class="text-danger">
	curl -X POST http://192.168.14.80/cleanNVS
	</pre>
                  </div>
                </div>
              </div>

              <div class="card accordion" id="accordion_button_socket_streaming_audio_server">
                <div class="card-body">
                  <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#OK_webui_external" aria-expanded="false" aria-controls="OK_webui_external">
                    Cho Phép Truy Cập Giao Diện WebUI Bên Ngoài Internet:</h5>
                  <div id="OK_webui_external" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#OK_webui_external">
                    - B1: Cần Bật trong tab: <b>Cấu Hình Config -> Web Interface (Giao Diện) -> Cho Phép Truy Cập Bên Ngoài Internet -> Lưu Cấu Hình</b><br />
                    - B2: Cần kích hoạt lần đầu trong Tab: <b>Command/Terminal -> WebUI External -> Kích Hoạt WebUI Ra Internet</b><br />
                    - B3: Sau đó Reboot lại hệ thống hoặc Restart lại Apache2 để áp dụng thay đổi<br /><br />
                    - Bạn có thể trỏ Tên Miền, Domain, DNS, thông qua Modem, Route, VPN, V..v... về địa chỉ ip Local của thiết bị này<br /><br />
                    - Để đảm bảo an toàn khi truy cập bên ngoài Internet bạn nên kích hoạt mật khẩu đăng nhập WebUI và đổi mật khẩu mặc định: <b>Cá Nhân -> Cài Đặt -> Bật Đăng Nhập WebUI</b>
                  </div>
                </div>
              </div>

              <div class="card accordion" id="accordion_button_socket_streaming_audio_server">
                <div class="card-body">
                  <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#vbot_on_speaker_guide" aria-expanded="false" aria-controls="vbot_on_speaker_guide">
                    Ra lệnh điều khiển, tương tác giữa các loa chạy VBot trong cùng lớp mạng Lan:</h5>
                  <div id="vbot_on_speaker_guide" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#vbot_on_speaker_guide">
                    - B1: Trong Giao Diện WebUI Cần <b>Quét Để Tìm Kiếm Các Thiết Bị Chạy VBot Trong Cùng Lớp Mạng Lan</b><br />
                    - B2: Đặt tên định danh (là duy nhất) cho Loa của bạn: <b>Cá Nhân -> Chỉnh Sửa Hồ Sơ -> Tên</b> Ví dụ đặt là: (<b>Loa Phòng Ngủ</b> hoặc <b>Phòng Ngủ</b>)<br /><br />
                    - B3: Câu lệnh để từ Loa VBot1 thực thi trên loa VBot2 nằm tại: <b>resource/lang_keywords/vi-VN.json -> adverbs -> on_speaker</b><br /><br />
                    - B4:<br />
                    Ví Dụ Câu Lệnh 1: Phát danh sách nhạc trên loa phòng ngủ<br />
                    Ví Dụ Câu Lệnh 2: Bật/Tắt Mic trên loa phòng ngủ<br />
                    Ví Dụ Câu Lệnh 3: Bật/Tắt chế độ hội thoại ở loa phòng ngủ<br />
                    Ví Dụ Câu Lệnh 4: phát bài hát [Tên Bài Hát] trên loa phòng ngủ<br />
                    Ví Dụ Câu Lệnh 5: [kể truyện, đọc báo, tin tức] [Tên Truyện, Tên Báo, Tin tức] trên loa phòng ngủ<br />
                    Ví Dụ Câu Lệnh 6: [dừng nhạc, tiếp tục, tạm dừng] trên loa phòng ngủ<br />
                  </div>
                </div>
              </div>

            <div class="card accordion" id="accordion_button_airport">
            <div class="card-body">
            <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_airport" aria-expanded="false" aria-controls="collapse_button_airport">
            Cài Đặt, Nâng Cấp, Thiết Lập AirPlay - shairport-sync:</h5>
            <div id="collapse_button_airport" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_airport">


      <!-- Card chính -->
      <div class="card shadow-lg border-primary mb-4">
        <div class="card-header bg-primary text-white fs-5">
          <i class="bi bi-gear-fill me-2"></i>Cài đặt mới Shairport
        </div>
        <div class="card-body">

          <h5 class="mt-4 mb-3 text-success">
            Cần truy cập vào giao diện SSH của PI để chạy các lệnh cài đặt bên dưới
          </h5>

          <h5 class="mt-4 mb-3 text-success">
            <i class="bi bi-1-circle-fill me-2"></i>Di chuyển đến thư mục cài đặt
          </h5>
          <div class="terminal">
            <span class="prompt">$:&gt;</span> <b>cd /home/pi/VBot_Offline/resource/airplay</b>
          </div>

          <h5 class="mt-4 mb-3 text-success">
            <i class="bi bi-2-circle-fill me-2"></i>Kiểm tra điều kiện cài đặt
          </h5>
          <div class="terminal">
            <span class="prompt">$:&gt;</span> <b>./pre_check_airplay_on_pi.sh</b>
            <br><span class="code-comment"># Mặc định tự cài các gói còn thiếu trước khi kiểm tra hệ thống.</span><br><span class="code-comment"># Cả hai script hỗ trợ --check (chỉ kiểm tra thư viện) và --deps-only (chỉ bổ sung thư viện). Giữ airplay_dependencies.sh cùng thư mục.</span>
          </div>

          <div class="alert alert-info mt-3">
            <i class="bi bi-info-circle-fill me-2"></i>
            Nếu script báo <strong>OK / đủ điều kiện</strong> → tiếp tục bước tiếp theo.<br>
            Nếu thiếu gói → cài bổ sung theo hướng dẫn của script (thường là sudo apt install …).
          </div>

          <h5 class="mt-5 mb-3 text-success">
            <i class="bi bi-3-circle-fill me-2"></i>Chạy lệnh cài đặt chính
          </h5>
          <div class="terminal">
            <span class="prompt">$:&gt;</span> <b>./install_airplay_v3.sh</b>
          </div>

          <div class="alert alert-warning mt-3">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <strong>Trong quá trình cài đặt:</strong><br>
            • Làm theo hướng dẫn trên màn hình<br>
            • Có thể mất 5–15 phút tùy tốc độ Pi và mạng<br>
            • Không tắt máy hoặc Ctrl+C giữa chừng
          </div>

          <h5 class="mt-5 mb-3 text-success">
            <i class="bi bi-check2-circle me-2"></i>Sau khi cài xong
          </h5>
          <ul class="list-group list-group-flush">
            <li class="list-group-item">→ Khởi động lại Raspberry Pi: <code>sudo reboot</code></li>
            <li class="list-group-item">→ Vào Settings trên iPhone/iPad/Mac → AirPlay → chọn thiết bị mới xuất hiện (thường tên máy Pi hoặc tên bạn đặt)</li>
            <li class="list-group-item">→ Phát nhạc thử → âm thanh phải ra loa ngay</li>
          </ul>

        </div> <!-- card-body -->
      </div> <!-- card -->

<!-- Card nâng cấp -->
<div class="card shadow-lg border-warning mb-4">
  <div class="card-header bg-warning text-dark fs-5">
    <i class="bi bi-arrow-up-circle-fill me-2"></i>Nâng cấp Shairport Sync
  </div>

  <div class="card-body">

    <div class="alert alert-info">
      <i class="bi bi-info-circle-fill me-2"></i>
      Chức năng này dùng để nâng cấp <strong>Shairport Sync</strong> lên phiên bản mới nhất mà không cần cài đặt, chạy lại toàn bộ
    </div>

    <h5 class="mt-4 mb-3 text-success">
      <i class="bi bi-terminal-fill me-2"></i>Nâng cấp tự động (Khuyến nghị)
    </h5>

    <p>
      Trên Raspberry Pi hoặc Armbian, mở SSH và chạy các lệnh sau. Dùng <code>--check</code> để kiểm tra thư viện hoặc <code>--deps-only</code> để chỉ bổ sung gói thiếu, kể cả <code>libpopt-dev</code>.
    </p>
    <div class="terminal">
      <span class="prompt">$:&gt;</span>
      <b>cd ~/VBot_Offline/resource/airplay</b>
      <br>
      <span class="prompt">$:&gt;</span>
      <b>./start_auto_airplay_upgrade.sh</b>
    </div>

    <div class="alert alert-success mt-3">
      <i class="bi bi-check-circle-fill me-2"></i>
      Script sẽ tự động:
      <ul class="mb-0 mt-2">
        <li>Kiểm tra và cài các gói biên dịch còn thiếu.</li>
        <li>Tải source mới nhất từ GitHub vào thư mục tạm.</li>
        <li>Build Shairport Sync và NQPTP trước khi dừng dịch vụ. Chỉ reboot khi chạy thêm <code>--reboot</code>.</li>
        <li>Cài đặt phiên bản mới</li>
        <li>Khởi động lại dịch vụ</li>
        <li>Hiển thị phiên bản sau khi nâng cấp</li>
      </ul>
    </div>

    <hr class="my-5">

    <h5 class="mb-3 text-success">
      <i class="bi bi-tools me-2"></i>Nâng cấp thủ công
    </h5>

    <p>Nếu muốn thực hiện từng bước, chạy lần lượt các lệnh sau:</p>

    <div class="terminal">
<span class="prompt">$:&gt;</span> <b>cd ~</b><br>
<span class="prompt">$:&gt;</span> <b>sudo rm -rf shairport-sync</b><br>
<span class="prompt">$:&gt;</span> <b>git clone https://github.com/marion001/shairport-sync</b><br>
<span class="prompt">$:&gt;</span> <b>cd shairport-sync</b><br>
<span class="prompt">$:&gt;</span> <b>chmod +x verify-gitversion</b><br>
<span class="prompt">$:&gt;</span> <b>dos2unix verify-gitversion</b><br>
<span class="prompt">$:&gt;</span> <b>make clean</b><br>
<span class="prompt">$:&gt;</span> <b>autoreconf -fi</b><br>
<span class="prompt">$:&gt;</span> <b>./configure --with-mqtt-client --sysconfdir=/etc --with-alsa --with-soxr --with-avahi --with-dbus-interface --with-ssl=openssl --with-systemd-startup --with-airplay-2</b><br>
<span class="prompt">$:&gt;</span> <b>make</b><br>
<span class="prompt">$:&gt;</span> <b>sudo make install</b><br><br>

<span class="prompt">$:&gt;</span> <b>sudo systemctl daemon-reload</b><br>
<span class="prompt">$:&gt;</span> <b>sudo systemctl restart shairport-sync</b><br>
<span class="prompt">$:&gt;</span> <b>sudo systemctl status shairport-sync</b><br>
<span class="prompt">$:&gt;</span> <b>shairport-sync -V</b>
    </div>



    <div class="alert alert-warning mt-4">
      <i class="bi bi-exclamation-triangle-fill me-2"></i>
      <strong>Lưu ý:</strong>
      <ul class="mb-0 mt-2">
        <li>Quá trình build có thể mất từ 5–15 phút.</li>
        <li>Không tắt Raspberry Pi hoặc nhấn <code>Ctrl + C</code> khi đang biên dịch.</li>
        <li>Sau khi hoàn tất, kiểm tra phiên bản bằng lệnh <code>shairport-sync -V</code>.</li>
      </ul>
    </div>

  </div>
</div>

      <div class="card shadow border-info">
        <div class="card-header bg-info text-white">
          <i class="bi bi-lightbulb-fill me-2"></i> Phần Mềm Trên Máy Tính Để Truyền Âm Thanh Airplay Qua Mạng Lan, Local
        </div>
        <div class="card-body">
          <ul class="mb-0">
            <li>Tải TuneBlade Truyền Âm Thanh Tới Các Loa VBot: <a href="http://www.tuneblade.com" target="_blank">http://www.tuneblade.com</a></li>
          </ul>
        </div>
      </div>

      <!-- Card lưu ý cuối -->
      <div class="card shadow border-info">
        <div class="card-header bg-info text-white">
          <i class="bi bi-lightbulb-fill me-2"></i>Lưu ý quan trọng
        </div>
        <div class="card-body">
          <ul class="mb-0">
            <li>Đảm bảo Raspberry Pi kết nối mạng ổn định (WiFi hoặc LAN)</li>
            <li>Nên dùng nguồn 5V/3A trở lên để tránh lỗi âm thanh rè</li>
            <li>Nếu muốn đổi tên thiết bị Airplay → chỉnh trong file config (thường là /etc/shairport-sync.conf)<br/> hoặc di chuyển tới: <b>Command/Terminal</b> => <b>AirPlay</b> => <b>Đổi Tên AirPlay</b></li>
            <li>Chạy <code>sudo systemctl status shairport-sync</code> để kiểm tra dịch vụ có chạy không</li>
          </ul>
        </div>
      </div>
            </div>
            </div>
            </div>


<div class="card accordion" id="accordion_button_zram">
<div class="card-body">
<h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_zram" aria-expanded="false" aria-controls="collapse_button_zram">
Tối Ưu Ram zram-tools:</h5>
<div id="collapse_button_zram" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_zram">
  <div class="card shadow-sm">
    <div class="card-header bg-primary text-white">
      <h5 class="mb-0">🚀 Hướng dẫn cài đặt & cấu hình ZRAM, Tối Ưu Ram</h5>
    </div>
    <div class="card-body">
      <!-- Cài đặt -->
      <h6 class="mt-2">
        <span class="badge bg-success">Bước 1</span> Cài đặt ZRAM
      </h6>
      <pre class="bg-dark text-light p-3 rounded">
<code>$:> sudo apt update
$:> sudo apt install zram-tools -y</code>
      </pre>
      <!-- Tự động -->
      <h6 class="mt-4">
        <span class="badge bg-info">Bước 2</span> Cấu hình ZRAM tự động (Nếu cấu hình tự động thì bỏ qua bước 3)
      </h6>
      <pre class="bg-dark text-light p-3 rounded">
<code>$:> sudo sed -i 's/^[[:space:]]*#?[[:space:]]*PERCENT=.*/PERCENT=40/' /etc/default/zramswap
$:> sudo sed -i 's/^[[:space:]]*#?[[:space:]]*ALGO=.*/ALGO=lz4/' /etc/default/zramswap</code>
      </pre>
      <!-- Thủ công -->
      <h6 class="mt-4">
        <span class="badge bg-warning text-dark">Bước 3</span>Hoặc cấu hình ZRAM thủ công (nếu làm thủ công thì bỏ qua bước 2)
      </h6>
      <pre class="bg-dark text-light p-3 rounded">
<code>$:> sudo nano /etc/default/zramswap</code>
      </pre>
      <div class="alert alert-warning">
        ✏️ Sửa <strong>2 tham số sau</strong> (nhớ bỏ dấu <code>#</code> phía trước):
        <pre class="mt-2 mb-0 bg-light text-dark p-2 rounded">
PERCENT=40
ALGO=lz4
        </pre>
      </div>
      <!-- Restart -->
      <h6 class="mt-4">
        <span class="badge bg-secondary">Bước 4</span> Khởi động lại ZRAM và kiểm tra trạng thái đang chạy
      </h6>
      <pre class="bg-dark text-light p-3 rounded">
<code>$:> sudo systemctl restart zramswap</code>
<code>$:> sudo systemctl status zramswap</code>
      </pre>
      <!-- Check -->
      <h6 class="mt-4">
        <span class="badge bg-primary">Bước 5</span> Kiểm tra Priority
      </h6>
      <pre class="bg-dark text-light p-3 rounded">
<code>$:> swapon --show</code>
      </pre>
<pre class="bg-dark text-light p-3 rounded">
<code>pi@VBot-Assistant:~ $ swapon --show
NAME       TYPE        SIZE USED PRIO
/var/swap  file        1.2G   0B   -2
/dev/zram0 partition 189.7M   0B  100</code>
</pre>
      <div class="alert alert-info">
        ℹ️ <strong>ZRAM phải có Priority cao hơn Swap SD (cột PRIO có tham số càng cao sẽ được dùng trước)</strong><br>
        Nếu không, kernel sẽ swap xuống SD trước → ZRAM không được sử dụng.
      </div>
      <!-- Disable swap SD -->
      <h6 class="mt-4">
        <span class="badge bg-danger">Tuỳ chọn</span> Tắt Swap SD (chỉ khi cần, cột PRIO có tham số càng cao sẽ được dùng trước)
      </h6>
      <pre class="bg-dark text-light p-3 rounded">
<code>$:> sudo systemctl stop dphys-swapfile
$:> sudo systemctl disable dphys-swapfile</code>
      </pre>
      <div class="alert alert-danger">
        ⚠️ Chỉ tắt Swap SD khi bạn đã xác nhận ZRAM hoạt động ổn định
      </div>
    </div>
  </div>
</div>
</div>
</div>

<div class="card accordion" id="accordion_button_logs2ram">
<div class="card-body">
<h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_logs2ram" aria-expanded="false" aria-controls="collapse_button_logs2ram">
log2ram Ghi Logs vào Ram, Giảm ghi thẻ nhớ, tăng độ bền, hệ thống chạy ổn định 24/7:</h5>
<div id="collapse_button_logs2ram" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_logs2ram">

    <!-- STEP 2 -->
    <div class="card mb-3">
        <div class="card-header fw-bold">
            1: Xác nhận thư mục đang chứa log
        </div>
        <div class="card-body">
            <pre><code>$:> sudo du -sh /var/hdd.log /var/log</code></pre>
            <p class="text-muted mb-0">
                Nếu log quá lớn (vài trăm MB hoặc GB), cần xóa trước khi bật log2ram.
            </p>
        </div>
    </div>

    <!-- STEP 3 -->
    <div class="card mb-3">
        <div class="card-header fw-bold text-danger">
            2: Xóa toàn bộ log cũ trên thẻ nhớ
        </div>
        <div class="card-body">
            <pre><code>$:> sudo rm -rf /var/hdd.log/*
$:> sudo rm -rf /var/log/journal/*</code></pre>
            <p class="text-warning mb-0">
                ⚠️ Chỉ xóa log, không ảnh hưởng hệ thống.
            </p>
        </div>
    </div>

    <!-- STEP 4 -->
    <div class="card mb-3">
        <div class="card-header fw-bold">
            3: Cài đặt log2ram (chuẩn & gọn)
        </div>
        <div class="card-body">
            <pre><code>$:> sudo apt update
$:> sudo apt install rsync -y
$:> git clone https://github.com/azlux/log2ram.git
$:> cd log2ram
$:> sudo ./install.sh
$:> sudo reboot</code></pre>
        </div>
    </div>

    <!-- STEP 5 -->
    <div class="card mb-3">
        <div class="card-header fw-bold">
            4: Cấu hình log2ram (RẤT QUAN TRỌNG)
        </div>
        <div class="card-body">
            <p>Mở file cấu hình:</p>
            <pre><code>$:> sudo nano /etc/log2ram.conf</code></pre>
            <p class="mt-3 mb-1 fw-bold">Cấu hình khuyến nghị cho Pi Zero 2W:</p>
            <pre><code>SIZE=32M
USE_RSYNC=false
ZL2R=false
COMP_ALG=lz4
LOG_DISK_SIZE=80M</code></pre>
        </div>
    </div>

    <!-- STEP 6 -->
    <div class="card mb-3">
        <div class="card-header fw-bold">
            5: Kiểm tra sau khi reboot
        </div>
        <div class="card-body">
            <pre><code>$:> df -h /var/log
$:> free -h</code></pre>
        </div>
    </div>

    <!-- STEP 7 -->
    <div class="card mb-3">
        <div class="card-header fw-bold text-success">
            6: Gợi ý tối ưu thêm (rất nên làm)
        </div>
        <div class="card-body">
            <p class="fw-bold">Giảm log journald:</p>
            <pre><code>$:> sudo nano /etc/systemd/journald.conf</code></pre>
            <pre><code>Storage=volatile
RuntimeMaxUse=20M
RuntimeKeepFree=10M
SystemMaxUse=20M
SystemKeepFree=50M</code></pre>
            <pre><code>$:> sudo systemctl restart systemd-journald
$:> sudo systemctl restart log2ram</code></pre>
        </div>
    </div>

    <!-- STEP 8 -->
    <div class="card mb-4">
        <div class="card-header fw-bold">
            7: Kiểm tra cuối cùng
        </div>
        <div class="card-body">
            <pre><code>$:> journalctl --disk-usage
$:> df -h /var/log</code></pre>
        </div>
    </div>

</div>
</div>
</div>


<div class="card accordion" id="accordion_button_NoiseSuppression">
<div class="card-body">
<h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_NoiseSuppression" aria-expanded="false" aria-controls="collapse_button_NoiseSuppression">
Cài Đặt NoiseSuppression Giảm Nhiễu Nền Ở Mic Thu Âm (Noise Suppression SpeexDSP):</h5>
<div id="collapse_button_NoiseSuppression" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_NoiseSuppression">

      <div class="alert alert-info mb-3">
        <strong>Lưu ý cho bản 64-bit (Bookworm):</strong> Gói <b>WebRTC 2.1</b> (khử vọng AEC3 + giảm nhiễu NS + cân bằng AGC2) đã được tích hợp sẵn và tốt hơn SpeexDSP. Nếu vẫn muốn cài SpeexDSP trên 64-bit, dùng <b>Cách 1 (biên dịch thủ công)</b> bên dưới kèm cờ <code>--break-system-packages</code> (không dùng file <code>.whl</code> <code>cp39-armv7l</code> của 32-bit).
      </div>
      <div class="d-flex align-items-start mb-4">
        <span class="badge bg-primary rounded-pill fs-5 me-3" style="min-width: 2.5rem; height: 2.5rem; line-height: 2.5rem; padding: 0;">0</span>
        <div class="flex-grow-1">
          <h5 class="mb-3 text-success">Nếu Cài Tự Động (chỉ dành cho 32-bit ARMhf / Python 3.9)</h5>
          <pre class="bg-dark text-white p-3 rounded"><code>$:> sudo python3 -m pip install /home/pi/VBot_Offline/resource/whl_build_file/speexdsp_ns-0.1.2-cp39-cp39-linux_armv7l.whl --force-reinstall</code></pre>
        </div>
      </div>
<hr/>
      <div class="d-flex align-items-start mb-4">
        <span class="badge bg-primary rounded-pill fs-5 me-3" style="min-width: 2.5rem; height: 2.5rem; line-height: 2.5rem; padding: 0;">1</span>
        <div class="flex-grow-1">
          <h5 class="mb-3">Nếu Cài Thủ Công: Clone repository về máy</h5>
          <pre class="bg-dark text-white p-3 rounded"><code>$:> git clone https://github.com/TeaPoly/speexdsp-ns-python.git</code></pre>
        </div>
      </div>
      <div class="d-flex align-items-start mb-4">
        <span class="badge bg-primary rounded-pill fs-5 me-3" style="min-width: 2.5rem; height: 2.5rem; line-height: 2.5rem; padding: 0;">2</span>
        <div class="flex-grow-1">
          <h5 class="mb-3">Di chuyển vào thư mục vừa clone</h5>
          <pre class="bg-dark text-white p-3 rounded"><code>$:> cd speexdsp-ns-python</code></pre>
        </div>
      </div>
      <div class="d-flex align-items-start mb-4">
        <span class="badge bg-primary rounded-pill fs-5 me-3" style="min-width: 2.5rem; height: 2.5rem; line-height: 2.5rem; padding: 0;">3</span>
        <div class="flex-grow-1">
          <h5 class="mb-3">Cài đặt thư viện</h5>
          <pre class="bg-dark text-white p-3 rounded"><code>
$:> sudo apt update
$:> sudo apt install libspeexdsp-dev -y
$:> sudo apt install swig -y
# Trên 32-bit Bullseye:
$:> sudo python3 -m pip install .
# Trên 64-bit Bookworm (Python 3.11 PEP 668):
$:> sudo python3 -m pip install --break-system-packages .</code></pre>
        </div>
      </div>
      <div class="d-flex align-items-start mb-3">
        <span class="badge bg-primary rounded-pill fs-5 me-3" style="min-width: 2.5rem; height: 2.5rem; line-height: 2.5rem; padding: 0;">4</span>
        <div class="flex-grow-1">
          <h5 class="mb-3">Kiểm tra cài đặt thành công</h5>
          <pre class="bg-dark text-white p-3 rounded"><code>python3 - << 'EOF'
from speexdsp_ns import NoiseSuppression
print("SpeexDSP NS READY")
EOF</code></pre>
          <div class="alert alert-success mt-3">
            <strong>Thành công nếu thấy dòng:</strong><br>
            <code>SpeexDSP NS READY</code>
          </div>
        </div>
      </div>
</div>
</div>
</div>

<div class="card accordion" id="accordion_button_webrtc_noise_gain">
<div class="card-body">
<h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_webrtc_noise_gain" aria-expanded="false" aria-controls="collapse_button_webrtc_noise_gain">
Cài Đặt Webrtc Noise Gain (webrtc_noise_gain) tự động điều chỉnh âm thanh mic thu được khi ở xa hoặc gần mic (nói to hoặc nói nhỏ):</h5>
<div id="collapse_button_webrtc_noise_gain" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_webrtc_noise_gain">
          <!-- Cách 1: Cài tự động (khuyên dùng nếu có file .whl sẵn) -->
          <div class="alert alert-warning mb-3">
            <strong>Lưu ý cho bản 64-bit (Bookworm):</strong> Gói <b>WebRTC 2.1</b> (AEC3 + NS + AGC2) đã thay thế hoàn toàn <code>webrtc_noise_gain</code>. File <code>.whl</code> ở Cách 1 chỉ dành cho <b>32-bit (cp39-armv7l)</b>; trên <b>64-bit (aarch64, Python 3.11)</b> nếu cần cài thủ công hãy dùng <b>Cách 2</b> kèm cờ <code>--break-system-packages</code>.
          </div>
          <h5 class="mt-2 mb-3 text-primary">Cách 1: Cài nhanh (tự động) – chỉ dành cho 32-bit (cp39 armv7l)</h5>
          <div class="alert alert-info mb-4">
            Dùng khi bạn đang chạy 32-bit Bullseye (Python 3.9, <code>cp39-armv7l</code>)
          </div>
          <pre class="bg-dark text-light p-3 rounded mb-4"><code>$:> sudo python3 -m pip install /home/pi/VBot_Offline/resource/whl_build_file/webrtc_noise_gain-1.2.5-cp39-cp39-linux_armv7l.whl --force-reinstall</code></pre>
          <!-- Cách 2: Cài thủ công (build từ source) -->
          <h5 class="mt-5 mb-3 text-primary">Cách 2: Cài thủ công (build từ mã nguồn)</h5>
          <div class="accordion" id="installManual">
            <div class="accordion-item">
              <h2 class="accordion-header">
                <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#step1">
                  Bước 1: Cập nhật hệ thống & cài công cụ cần thiết
                </button>
              </h2>
              <div id="step1" class="accordion-collapse collapse show" data-bs-parent="#installManual">
                <div class="accordion-body">
                  <pre class="bg-dark text-light p-3 rounded mb-0"><code>$:> sudo apt update
$:> sudo apt install -y python3 python3-dev python3-pip build-essential</code></pre>
                </div>
              </div>
            </div>
            <div class="accordion-item">
              <h2 class="accordion-header">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#step2">
                  Bước 2: Tải source code từ GitHub
                </button>
              </h2>
              <div id="step2" class="accordion-collapse collapse" data-bs-parent="#installManual">
                <div class="accordion-body">
                  <pre class="bg-dark text-light p-3 rounded mb-0"><code>$:> git clone https://github.com/rhasspy/webrtc-noise-gain.git
$:> cd webrtc-noise-gain</code></pre>
                </div>
              </div>
            </div>
            <div class="accordion-item">
              <h2 class="accordion-header">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#step3">
                  Bước 3: Cài công cụ build wheel
                </button>
              </h2>
              <div id="step3" class="accordion-collapse collapse" data-bs-parent="#installManual">
                <div class="accordion-body">
                  <pre class="bg-dark text-light p-3 rounded mb-0"><code># 32-bit Bullseye:
$:> sudo python3 -m pip install wheel build
# 64-bit Bookworm (Python 3.11):
$:> sudo python3 -m pip install --break-system-packages wheel build</code></pre>
                </div>
              </div>
            </div>
            <div class="accordion-item">
              <h2 class="accordion-header">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#step4">
                  Bước 4: Build wheel
                </button>
              </h2>
              <div id="step4" class="accordion-collapse collapse" data-bs-parent="#installManual">
                <div class="accordion-body">
                  <pre class="bg-dark text-light p-3 rounded mb-0"><code>$:> sudo python3 -m build --wheel</code></pre>
                </div>
              </div>
            </div>
            <div class="accordion-item">
              <h2 class="accordion-header">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#step5">
                  Bước 5: Cài đặt wheel vừa build
                </button>
              </h2>
              <div id="step5" class="accordion-collapse collapse" data-bs-parent="#installManual">
                <div class="accordion-body">
                  <pre class="bg-dark text-light p-3 rounded mb-0"><code># 32-bit Bullseye:
$:> sudo python3 -m pip install dist/*.whl
# 64-bit Bookworm (Python 3.11):
$:> sudo python3 -m pip install --break-system-packages dist/*.whl</code></pre>
                </div>
              </div>
            </div>
          </div> <!-- end accordion -->
          <!-- Kiểm tra cài đặt thành công -->
          <h5 class="mt-5 mb-3 text-success">Kiểm tra xem đã cài thành công chưa</h5>
          <pre class="bg-dark text-light p-3 rounded"><code>python3 - <<'EOF'
from webrtc_noise_gain import AudioProcessor
print("OK")
EOF</code></pre>
          <div class="alert alert-success mt-4">
            Nếu thấy dòng <strong>OK</strong> hiện ra → cài đặt thành công!
          </div>
</div>
</div>
</div>


<div class="card accordion" id="accordion_wifi_bluetooth_coexistence">
  <div class="card-body">
    <h5 class="card-title accordion-button collapsed" role="button" data-bs-toggle="collapse" data-bs-target="#collapse_wifi_bluetooth_coexistence" aria-expanded="false" aria-controls="collapse_wifi_bluetooth_coexistence">Sửa Wi-Fi/Bluetooth — Nhạc ra loa Bluetooth bị giật trên Pi Zero 2 W</h5>
    <div id="collapse_wifi_bluetooth_coexistence" class="accordion-collapse collapse">
      <p>Pi Zero 2 W có thể bị mất đoạn nhạc khi Wi-Fi và Bluetooth cùng hoạt động. Bộ sửa nhận diện model, chip BCM43430/1 hoặc /2 và firmware đang nạp, chỉ chỉnh đúng file NVRAM tương ứng. Không phụ thuộc IMG I2S/WM8960; không sửa mic, mixer hay ALSA. Phần cứng không xác định được sẽ được bỏ qua.</p>
      <div class="alert alert-warning">Tham số có thể giảm tốc độ Wi-Fi khi phát Bluetooth và không bảo đảm phù hợp mọi firmware. Hãy thử bằng nhạc thật. Luôn backup trước; sau khi sửa hoặc khôi phục cần reboot. Công cụ không tự ngắt Wi-Fi hoặc reboot.</div>
<div class="accordion mb-3" id="faq-coexistence-methods">
<div class="accordion-item">
  <h2 class="accordion-header" id="faq-coexistence-methods-auto-heading">
    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq-coexistence-methods-auto" aria-expanded="false" aria-controls="faq-coexistence-methods-auto">Chạy file tự động</button>
  </h2>
  <div id="faq-coexistence-methods-auto" class="accordion-collapse collapse" aria-labelledby="faq-coexistence-methods-auto-heading" data-bs-parent="#faq-coexistence-methods">
    <div class="accordion-body"><pre class="bg-dark text-light p-3 rounded"><code>cd /home/pi/VBot_Offline
# Kiểm tra phần cứng, chưa thay đổi cấu hình
sudo python3 resource/bluetooth/fix_wifi_bluetooth.py --check
# Tự nhận diện, backup rồi sửa đúng firmware; đã phù hợp thì không ghi lại
sudo python3 resource/bluetooth/fix_wifi_bluetooth.py --apply
# Chủ động khởi động lại khi thuận tiện
sudo reboot</code></pre>
      <p>Backup nằm trong <code>/home/pi/VBot_AEC3/bluetooth_coexistence_backups/</code>. Lệnh sẽ in đường dẫn cụ thể. Khôi phục bằng thư mục backup đó:</p>
      <pre class="bg-dark text-light p-3 rounded"><code>sudo python3 resource/bluetooth/fix_wifi_bluetooth.py --restore /home/pi/VBot_AEC3/bluetooth_coexistence_backups/coexistence_THU_MUC_BACKUP
sudo reboot</code></pre>
      <p>Trên WebUI, nút <b>Cài đặt / Bật A2DP Source</b> trong <a href="Bluetooth_Source.php">Quản Lý Thiết Bị Bluetooth</a> và nút <b>Fix Bluetooth Về Cấu Hình Mặc Định</b> trong <a href="Command.php">Lệnh hệ thống</a> đều thực hiện bước kiểm tra/sửa này. Nút sửa mặc định cũng backup cấu hình dịch vụ Bluetooth trước khi ghi lại. Không cần chạy lại lệnh riêng nếu thao tác WebUI đã báo thành công.</p>
      <p>Nếu chỉ muốn cài Source, không sửa firmware:</p>
      <pre class="bg-dark text-light p-3 rounded"><code>sudo python3 resource/bluetooth/source_manager.py install --skip-coexistence</code></pre></div>
  </div>
</div>
<div class="accordion-item">
  <h2 class="accordion-header" id="faq-coexistence-methods-manual-heading">
    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq-coexistence-methods-manual" aria-expanded="false" aria-controls="faq-coexistence-methods-manual">Chạy lệnh thủ công</button>
  </h2>
  <div id="faq-coexistence-methods-manual" class="accordion-collapse collapse" aria-labelledby="faq-coexistence-methods-manual-heading" data-bs-parent="#faq-coexistence-methods">
    <div class="accordion-body"><p>Kiểm tra đúng chip trước. Nếu log không có dòng tương ứng thì dùng công cụ tự động để kiểm tra, không đoán theo tên IMG.</p>
      <pre class="bg-dark text-light p-3 rounded"><code>sudo dmesg | grep -E 'brcmfmac.*using.*BCM43430'
# Nếu dmesg không còn log khởi động:
sudo journalctl -k -b --no-pager | grep -E 'brcmfmac.*using.*BCM43430'</code></pre>
      <p>BCM43430/1 dùng <code>brcmfmac43436s-sdio</code>; BCM43430/2 dùng <code>brcmfmac43436-sdio</code>. Ví dụ dưới dành cho <b>/1</b>; với <b>/2</b> đổi tên file bỏ chữ <code>s</code> sau <code>43436</code>.</p>
      <pre class="bg-dark text-light p-3 rounded"><code>FW=$(readlink -f /lib/firmware/brcm/brcmfmac43436s-sdio.raspberrypi,model-zero-2-w.txt)
BACKUP=/home/pi/VBot_AEC3/bluetooth_coexistence_backups/manual_$(date +%Y%m%d_%H%M%S)
sudo install -d -m 0700 "$BACKUP"
sudo cp -p -- "$FW" "$BACKUP/firmware.txt"
printf '%s\n' "$FW" | sudo tee "$BACKUP/original_path.txt" &gt; /dev/null
sudo sha256sum "$BACKUP/firmware.txt"
sudo nano "$FW"</code></pre>
      <p>Thay các dòng cùng tên nếu đã có; mỗi tham số chỉ để một dòng:</p>
      <pre class="bg-dark text-light p-3 rounded"><code>btc_mode=1
btc_params8=0x4e20
btc_params1=0x7530</code></pre>
      <p>Lưu rồi chạy <code>sudo reboot</code>. Khi hoàn tác thủ công, đặt lại <code>FW</code> và <code>BACKUP</code> theo đường dẫn đã ghi, sau đó:</p>
      <pre class="bg-dark text-light p-3 rounded"><code>sudo cp -p -- "$FW" "$BACKUP/before_restore.txt"
sudo cp -p -- "$BACKUP/firmware.txt" "$FW"
sudo reboot</code></pre>
      <p>Backup thủ công không có manifest nên không dùng với <code>--restore</code>. Không xóa backup cho đến khi kiểm tra ổn định sau reboot. Tham khảo <a href="https://github.com/RPi-Distro/firmware-nonfree/issues/33" target="_blank" rel="noopener noreferrer">báo cáo của Raspberry Pi về Wi-Fi/Bluetooth coexistence</a>.</p></div>
  </div>
</div>
</div>
    </div>
  </div>
</div>

<div class="card accordion" id="accordion_button_bluetooth_guide">
<div class="card-body">
<h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_bluetooth_guide" aria-expanded="false" aria-controls="collapse_button_bluetooth_guide">
Hướng Dẫn Cài Đặt Bluetooth Audio:</h5>
<div id="collapse_button_bluetooth_guide" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#collapse_button_bluetooth_guide">

<div class="card shadow-sm">
        <div class="accordion" id="bluetoothGuide">
            <!-- BƯỚC 1 -->
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#step1">
                        Bước 1: Nâng cấp Bluetooth và các thư viện cần thiết
                    </button>
                </h2>
                <div id="step1" class="accordion-collapse collapse show">
                    <div class="accordion-body">
                        <p>Chạy lệnh nâng cấp Bluetooth và các thư viện cần thiết trước khi build BlueALSA:</p>
<pre class="bg-dark text-light p-3 rounded">
<code>$:> sudo apt-get update
$:> sudo apt-get install -y autoconf automake libtool
$:> sudo apt update
$:> sudo apt install --reinstall raspberrypi-bootloader raspberrypi-kernel bluez-firmware
$:> sudo reboot</code></pre>
                    </div>
                </div>
            </div>

            <!-- BƯỚC 2 -->
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#step2">
                        Bước 2: Cài đặt thư viện âm thanh FDK-AAC
                    </button>
                </h2>

                <div id="step2" class="accordion-collapse collapse">
                    <div class="accordion-body">
                        <div class="alert alert-warning">
                            Cần cài thủ công thư viện FDK-AAC từ source trước khi build BlueALSA.
                        </div>
<pre class="bg-dark text-light p-3 rounded">
<code>$:> git clone https://github.com/mstorsjo/fdk-aac.git
$:> cd fdk-aac
$:> autoreconf -fiv
$:> ./configure --prefix=/usr
$:> make -j2
$:> sudo make install
$:> sudo ldconfig</code></pre>
<h6>Kiểm tra cài đặt thành công:</h6>

<pre class="bg-dark text-light p-3 rounded"><code>$:> pkg-config --modversion fdk-aac</code></pre>

                        <p>Hoặc Lệnh:</p>

<pre class="bg-dark text-light p-3 rounded"><code>$:> ls /usr/lib*/pkgconfig/fdk-aac.pc</code></pre>

                    </div>
                </div>
            </div>

            <!-- BƯỚC 3 -->
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#step3">
                        Bước 3: Build và cài đặt BlueALSA
                    </button>
                </h2>

                <div id="step3" class="accordion-collapse collapse">
                    <div class="accordion-body">

<pre class="bg-dark text-light p-3 rounded"><code>$:> cd ~
$:> git clone https://github.com/arkq/bluez-alsa.git
$:> cd ~/bluez-alsa
$:> sudo apt update && sudo apt install -y \
	git build-essential automake autoconf libtool pkg-config \
	libasound2-dev libbluetooth-dev libglib2.0-dev \
	libsbc-dev libreadline-dev libsystemd-dev
$:> autoreconf --install
$:> ./configure \
	--enable-aac \
	--enable-cli \
	--enable-rfcomm \
	--enable-systemd
$:> make -j2
$:> sudo make install
$:> sudo ldconfig</code></pre>
<h6>Kiểm tra build thành công:</h6>
<pre class="bg-dark text-light p-3 rounded"><code>$:> bluealsad -V
$:> bluealsad --help</code></pre>

                    </div>
                </div>
            </div>

            <!-- BƯỚC 4 -->
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#step4">
                        Bước 4: Cấu hình Service
                    </button>
                </h2>

                <div id="step4" class="accordion-collapse collapse">
                    <div class="accordion-body">

                        <h5>Cấu hình file xử lý Bluetooth</h5>

<pre class="bg-dark text-light p-3 rounded"><code>$:> sudo cp /home/pi/VBot_Offline/resource/bluetooth/bluetooth_agent.py /usr/local/bin/bluetooth_agent.py
$:> sudo chmod 0777 /usr/local/bin/bluetooth_agent.py
$:> sudo cp /home/pi/VBot_Offline/resource/bluetooth/bthelper /usr/bin/bthelper</code></pre><hr>
<h5>Cấu hình bluealsa.service</h5><p>Sao chép file service:</p>
<pre class="bg-dark text-light p-3 rounded"><code>$:> sudo cp /home/pi/VBot_Offline/resource/bluetooth/bluealsa.service /etc/systemd/system/bluealsa.service</code></pre>
<p>Hoặc bạn muốn tạo thủ công bằng tay:</p>
<pre class="bg-secondary text-light p-3 rounded"><code>$:> sudo nano /etc/systemd/system/bluealsa.service</code></pre>

<pre class="bg-secondary text-light p-3 rounded"><code>[Unit]
Description=BlueALSA daemon
Wants=bluetooth.service
After=bluetooth.service dbus.service systemd-udevd.service

[Service]
Type=simple
ExecStart=/usr/bin/bluealsad -p a2dp-sink --keep-alive=5
Restart=on-failure
RestartSec=3
StartLimitIntervalSec=0

[Install]
WantedBy=multi-user.target</code></pre>
<hr><h5>Cấu hình vbot-bluetooth-agent.service</h5><p>Sao chép file service:</p>
<pre class="bg-dark text-light p-3 rounded"><code>$:> sudo cp /home/pi/VBot_Offline/resource/bluetooth/vbot-bluetooth-agent.service /etc/systemd/system/vbot-bluetooth-agent.service</code></pre>
<p>Hoặc bạn muốn tạo thủ công bằng tay:</p>
<pre class="bg-secondary text-light p-3 rounded"><code>$:> sudo nano /etc/systemd/system/vbot-bluetooth-agent.service</code></pre>
<pre class="bg-secondary text-light p-3 rounded"><code>[Unit]
Description=VBot Bluetooth DBus Agent
Documentation=https://github.com/marion001/VBot_Offline

Wants=bluetooth.service dbus.service bluealsa.service
After=bluetooth.service dbus.service bluealsa.service systemd-udevd.service

Requires=bluetooth.service

[Service]
Type=simple

ExecStart=/usr/bin/python3 /usr/local/bin/bluetooth_agent.py

Restart=always
RestartSec=2

Environment=PYTHONUNBUFFERED=1
Environment=DBUS_SYSTEM_BUS_ADDRESS=unix:path=/var/run/dbus/system_bus_socket

User=root
Group=root

KillMode=process
TimeoutStopSec=10

[Install]
WantedBy=multi-user.target</code></pre>
<hr><h5>Tải lại Systemd</h5>
<pre class="bg-dark text-light p-3 rounded"><code>$:> sudo systemctl daemon-reload</code></pre>
<h5>Bật tự khởi động cùng hệ thống</h5>
<pre class="bg-dark text-light p-3 rounded"><code>$:> sudo systemctl enable bluealsa.service
$:> sudo systemctl enable vbot-bluetooth-agent.service</code></pre>
<h5>Khởi động Service</h5>
<pre class="bg-dark text-light p-3 rounded"><code>$:> sudo systemctl start bluealsa.service
$:> sudo systemctl start vbot-bluetooth-agent.service</code></pre>
<h5>Kiểm tra trạng thái</h5>
<pre class="bg-dark text-light p-3 rounded"><code>$:> systemctl status bluealsa.service
$:> sudo systemctl status vbot-bluetooth-agent.service</code></pre>
</div></div></div>

<!-- BƯỚC 5 -->
<div class="accordion-item">
    <h2 class="accordion-header">
        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#step5">
            Bước 5: nâng cấp BlueZ lên phiên bản 5.86
        </button>
    </h2>

    <div id="step5" class="accordion-collapse collapse">
        <div class="accordion-body">

            <p><strong>Cài đặt các gói phụ thuộc:</strong></p>
            <pre class="bg-dark text-light p-3 rounded">
<code>$:> sudo apt update
$:> sudo apt install -y \
	build-essential \
	libdbus-1-dev \
	libglib2.0-dev \
	libudev-dev \
	libical-dev \
	libreadline-dev \
	libasound2-dev \
	libjson-c-dev \
	wget
$:> sudo apt install libsystemd-dev
$:> sudo apt install -y autoconf automake libtool</code></pre>
            <p><strong>Tải và giải nén BlueZ 5.86:</strong></p>
            <pre class="bg-dark text-light p-3 rounded"><code>$:> cd /usr/src
$:> sudo wget https://www.kernel.org/pub/linux/bluetooth/bluez-5.86.tar.xz
$:> sudo tar xf bluez-5.86.tar.xz
$:> cd bluez-5.86</code></pre>

            <p><strong>Cấu hình và build:</strong></p>
            <pre class="bg-dark text-light p-3 rounded">
<code>$:> sudo ./configure \
	--prefix=/usr \
	--sysconfdir=/etc \
	--localstatedir=/var \
	--enable-library \
	--enable-experimental
$:> sudo make -j$(nproc)</code></pre>

            <p><strong>Kiểm tra binary sau khi build:</strong></p>
            <pre class="bg-dark text-light p-3 rounded"><code>$:> ./src/bluetoothd -v</code></pre>
            <p>Kỳ vọng hiển thị phiên bản: <code>5.86</code></p>
            <p><strong>Cài đặt BlueZ 5.86 vào hệ thống:</strong></p>
            <pre class="bg-dark text-light p-3 rounded"><code>$:> sudo systemctl stop bluetooth
$:> sudo make install</code></pre>

            <p><strong>Kiểm tra sau khi cài:</strong></p>
            <pre class="bg-dark text-light p-3 rounded"><code>$:> bluetoothd -v</code></pre>
            <p>Kỳ vọng hiển thị phiên bản: <code>5.86</code></p>
            <p><strong>Khởi động lại hệ thống:</strong></p>
            <pre class="bg-dark text-light p-3 rounded"><code>$:> sudo reboot</code></pre>
            <p><strong>Kiểm tra service:</strong></p>
            <pre class="bg-dark text-light p-3 rounded"><code>$:> systemctl status bluetooth
$:> systemctl status bluealsa</code></pre>
            <p><strong>Kiểm tra sau khi kết nối thiết bị (iPhone):</strong></p>
            <pre class="bg-dark text-light p-3 rounded"><code>$:> busctl tree org.bluez | grep player</code></pre>

        </div>
    </div>
	
</div>

<!-- BƯỚC 6 -->
<div class="accordion-item">
    <h2 class="accordion-header">
        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#step6">
            Bước 6: cấu hình BlueZ main.conf (Khuyên dùng)
        </button>
    </h2>

    <div id="step6" class="accordion-collapse collapse">
        <div class="accordion-body">
            <p><strong>Lệnh tự động:</strong></p>
            <pre class="bg-dark text-light p-3 rounded"><code>$:> sudo cp /home/pi/VBot_Offline/resource/bluetooth/main.conf /etc/bluetooth/main.conf</code></pre>
            <p><strong>Hoặc cấu hình thủ công:</strong></p>
            <p><strong>Mở file cấu hình BlueZ:</strong></p>
            <pre class="bg-dark text-light p-3 rounded"><code>$:> sudo nano /etc/bluetooth/main.conf</code></pre>
            <p><strong>Chỉnh lại các thông số trong file thành như sau:</strong></p>
            <pre class="bg-dark text-light p-3 rounded"><code>[General]
ControllerMode = dual

FastConnectable = true

JustWorksRepairing = confirm

RefreshDiscovery = true

SecureConnections = on


[Policy]
ReconnectAttempts = 20

ReconnectIntervals = 1,2,3,5,8

AutoEnable = true</code></pre>

            <p><strong>Lưu và thoát Nano:</strong></p>
            <pre class="bg-dark text-light p-3 rounded"><code>Ctrl + O
Enter
Ctrl + X</code></pre>

            <p><strong>Khởi động lại Raspberry Pi:</strong></p>
            <pre class="bg-dark text-light p-3 rounded"><code>$:> sudo reboot</code></pre>

        </div>
    </div>
</div>

<!-- FIX TREO -->
<div class="accordion-item border-danger">
<h2 class="accordion-header">
<button class="accordion-button collapsed text-danger" type="button" data-bs-toggle="collapse" data-bs-target="#fixBluetooth">Fix Bluetooth bị treo (Mục này bỏ qua, Mặc định khi cài Bluetooth sao chép các file đã Fix sẵn rồi)</button></h2>
<div id="fixBluetooth" class="accordion-collapse collapse">
<div class="accordion-body">
<div class="alert alert-danger">Nếu Bluetooth hoạt động không ổn định hoặc bị treo, hãy chỉnh sửa file bthelper.</div>
<pre class="bg-dark text-light p-3 rounded"><code>$:> sudo nano /usr/bin/bthelper</code></pre>
<p>Tìm dòng sau:</p><pre class="bg-dark text-light p-3 rounded"><code>/usr/bin/hcitool -i $dev cmd 0x3f 0x1c 0x01 0x02 0x00 0x01 0x01 > /dev/null</code></pre>
<p>Thêm dấu <strong>#</strong> ở đầu dòng để comment lại:</p>
<pre class="bg-dark text-light p-3 rounded"><code># /usr/bin/hcitool -i $dev cmd 0x3f 0x1c 0x01 0x02 0x00 0x01 0x01 > /dev/null</code></pre>
<p>Sau đó thực hiện:</p><pre class="bg-dark text-light p-3 rounded"><code>$:> sudo reboot</code></pre>
</div></div></div></div>

<div class="accordion-item">
    <h2 class="accordion-header">
        <button class="accordion-button collapsed" type="button"
                data-bs-toggle="collapse"
                data-bs-target="#bluetoothCommands">
            Các Lệnh Điều Khiển Bluetooth (Command) Tương tác với hệ thống SYSTEM
        </button>
</h2>
<div id="bluetoothCommands" class="accordion-collapse collapse">
<div class="accordion-body">
<div class="alert alert-info">
Thay địa chỉ <strong>dev_08_87_C7_DB_05_5C</strong> bằng địa chỉ thiết bị Bluetooth thực tế đang kết nối.
</div><h5>Xem Logs thời gian thực</h5>
<pre class="bg-dark text-light p-3 rounded"><code>$:> sudo journalctl -u vbot-bluetooth-agent.service -f</code></pre>
<h5>Xem đường dẫn Path các thiết bị đã kết nối</h5>
<pre class="bg-dark text-light p-3 rounded"><code>$:> busctl tree org.bluealsa</code></pre>
<h5>Lấy thiết bị đang phát hiện tại</h5>
<pre class="bg-dark text-light p-3 rounded"><code>$:> busctl tree org.bluealsa | grep a2dpsnk/source</code></pre>
<hr><h5>Tắt SoftVolume</h5>
<pre class="bg-dark text-light p-3 rounded"><code>$:> busctl set-property org.bluealsa \
/org/bluealsa/hci0/dev_08_87_C7_DB_05_5C/a2dpsnk/source \
org.bluealsa.PCM1 SoftVolume b false</code></pre>
<h5>Bật SoftVolume</h5>
<pre class="bg-dark text-light p-3 rounded"><code>$:> busctl set-property org.bluealsa \
/org/bluealsa/hci0/dev_08_87_C7_DB_05_5C/a2dpsnk/source \
org.bluealsa.PCM1 SoftVolume b true</code></pre>
<h5>Kiểm tra SoftVolume</h5>
<pre class="bg-dark text-light p-3 rounded"><code>$:> busctl get-property org.bluealsa \
/org/bluealsa/hci0/dev_08_87_C7_DB_05_5C/a2dpsnk/source \
org.bluealsa.PCM1 SoftVolume</code></pre><hr>
<h5>Mute</h5>
<pre class="bg-dark text-light p-3 rounded"><code>$:> busctl set-property org.bluealsa \
/org/bluealsa/hci0/dev_08_87_C7_DB_05_5C/a2dpsnk/source \
org.bluealsa.PCM1 Volume ay 2 0 0</code></pre>
<h5>Thay đổi âm lượng</h5>
<pre class="bg-dark text-light p-3 rounded"><code>$:> busctl set-property org.bluealsa \
/org/bluealsa/hci0/dev_08_87_C7_DB_05_5C/a2dpsnk/source \
org.bluealsa.PCM1 Volume ay 2 127 127</code></pre>
<h5>Kiểm tra mức Volume hiện tại</h5>
<pre class="bg-dark text-light p-3 rounded"><code>$:> busctl get-property org.bluealsa \
/org/bluealsa/hci0/dev_08_87_C7_DB_05_5C/a2dpsnk/source \
org.bluealsa.PCM1 Volume</code></pre>
<hr><h5>Play</h5>
<pre class="bg-dark text-light p-3 rounded"><code>$:> busctl call org.bluez \
/org/bluez/hci0/dev_08_87_C7_DB_05_5C \
org.bluez.MediaControl1 Play</code></pre>
<h5>Pause</h5>
<pre class="bg-dark text-light p-3 rounded"><code>$:> busctl call org.bluez \
/org/bluez/hci0/dev_08_87_C7_DB_05_5C \
org.bluez.MediaControl1 Pause</code></pre>
<h5>Stop</h5>
<pre class="bg-dark text-light p-3 rounded"><code>$:> busctl call org.bluez \
/org/bluez/hci0/dev_08_87_C7_DB_05_5C \
org.bluez.MediaControl1 Stop</code></pre>
<h5>Next</h5>
<pre class="bg-dark text-light p-3 rounded"><code>$:> busctl call org.bluez \
/org/bluez/hci0/dev_08_87_C7_DB_05_5C \
org.bluez.MediaControl1 Next</code></pre>
<h5>Previous</h5>
<pre class="bg-dark text-light p-3 rounded"><code>$:> busctl call org.bluez \
/org/bluez/hci0/dev_08_87_C7_DB_05_5C \
org.bluez.MediaControl1 Previous</code></pre>
<hr><div class="alert alert-warning">
Hai lệnh dưới đây không được VBot sử dụng. Nên điều chỉnh âm lượng thông qua API VBot Assistant.
</div>
<h5>Volume Up (Không dùng)</h5>
<pre class="bg-dark text-light p-3 rounded"><code>$:> busctl call org.bluez \
/org/bluez/hci0/dev_08_87_C7_DB_05_5C \
org.bluez.MediaControl1 VolumeUp</code></pre>
<h5>Volume Down (Không dùng)</h5>
<pre class="bg-dark text-light p-3 rounded"><code>$:> busctl call org.bluez \
/org/bluez/hci0/dev_08_87_C7_DB_05_5C \
org.bluez.MediaControl1 VolumeDown</code></pre>
<hr><h5>Ngắt kết nối Bluetooth</h5>
<pre class="bg-dark text-light p-3 rounded"><code>$:> busctl call org.bluez \
/org/bluez/hci0/dev_08_87_C7_DB_05_5C \
org.bluez.Device1 Disconnect</code></pre>
<h5>Kết nối lại (Không dùng)</h5>
<pre class="bg-dark text-light p-3 rounded"><code>$:> busctl call org.bluez \
/org/bluez/hci0/dev_08_87_C7_DB_05_5C \
org.bluez.Device1 Connect</code></pre></div></div></div>

</div>

</div>
</div>
</div>


<div class="card accordion" id="accordion_fix_youtube_link">
    <div class="card-body">

        <h5 class="card-title accordion-button collapsed"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#collapse_fix_youtube_link"
            aria-expanded="false"
            aria-controls="collapse_fix_youtube_link">
            <i class="bi bi-youtube me-2 text-danger"></i>
            Hướng dẫn Fix tìm kiếm và lấy Link YouTube
        </h5>

        <div id="collapse_fix_youtube_link"
             class="accordion-collapse collapse">

            <div class="pt-3">

                <p>
                    Nếu chức năng tìm kiếm hoặc lấy link phát âm thanh YouTube bị lỗi
                    <b>BotDetection</b>, <b>PO Token</b> hoặc không lấy được URL Audio,
                    hãy chạy file cài đặt và sửa lỗi tự động bên dưới.
                </p>

                <p class="mb-1"><b>File cài đặt nằm tại:</b></p>

                <pre class="bg-light border rounded p-2"><code>/home/pi/VBot_Offline/resource/test_device/Install_Pytubefix_10_11_0_Node.sh</code></pre>

                <div class="alert alert-warning" role="alert">
                    <b>Yêu cầu:</b> Phải dừng chương trình VBot nếu đang chạy trước khi tiến hành cài đặt.
                </div>

                <p class="mb-1"><b>Bước 1: Dừng chương trình VBot đang chạy (nếu có)</b></p>

                <pre class="bg-light border rounded p-2"><code>systemctl --user stop VBot_Offline.service</code></pre>

                <p class="mb-1"><b>Bước 2: Lệnh di chuyển tới thư mục chứa file thực thi</b></p>

                <pre class="bg-light border rounded p-2"><code>cd /home/pi/VBot_Offline/resource/test_device/</code></pre>


                <p class="mb-1"><b>Bước 3: Lệnh cấp quyền thực thi</b></p>

                <pre class="bg-light border rounded p-2"><code>sudo chmod +x Install_Pytubefix_10_11_0_Node.sh</code></pre>

                <p class="mb-1"><b>Bước 4: Lệnh Chạy file Fix</b></p>

                <pre class="bg-light border rounded p-2"><code>./Install_Pytubefix_10_11_0_Node.sh</code></pre>

                <p class="mb-1"><b>File sẽ tự động thực hiện:</b></p>

                <ul>
                    <li>Cài đúng phiên bản <b>pytubefix 11.2.2</b>.</li>
                    <li>Giữ nguyên phiên bản <b>aiohttp</b> đang có trên hệ thống.</li>
                    <li>Cài Node.js phù hợp với kiến trúc Raspberry Pi.</li>
                    <li>Tạo và kiểm tra <b>nodejs_wheel</b>.</li>
                    <li>Thiết lập <code>ROOT_DIR = "/usr/local"</code>.</li>
                    <li>Kiểm tra Node tại <code>/usr/local/bin/node</code>.</li>
                    <li>Kiểm tra lại toàn bộ dependency sau khi cài.</li>
                </ul>

                <p class="mb-1"><b>Bước 3: Kiểm tra kết quả</b></p>

                <pre class="bg-light border rounded p-2"><code>python3 -c "import pytubefix; print(pytubefix.__version__)"
node --version</code></pre>

                <p class="mb-1"><b>Kết quả mong đợi:</b></p>

                <pre class="bg-light border rounded p-2"><code>11.2.2
v22.22.3</code></pre>

                <div class="alert alert-info mb-0">
                    <i class="bi bi-info-circle"></i>
                    Sau khi Fix hoàn tất, hãy thử lại chức năng tìm kiếm và lấy link phát âm thanh YouTube trên VBot.
                </div>

            </div>

        </div>
    </div>
</div>
            <div class="card accordion mt-3" id="accordion_button_tuya_local_install">
              <div class="card-body">
                <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_tuya_local_install" aria-expanded="false" aria-controls="collapse_button_tuya_local_install">
                  <i class="bi bi-lightbulb me-2"></i>Hướng dẫn cài đặt ban đầu Tuya Local
                </h5>
                <div id="collapse_button_tuya_local_install" class="accordion-collapse collapse" data-bs-parent="#accordion_button_tuya_local_install">
                  <?php
                  $tuyaIsArm64 = function_exists('vbotIsArm64') ? vbotIsArm64() : in_array(strtolower((string)php_uname('m')), ['aarch64', 'arm64'], true);
                  $tuyaArmbian = is_file('/etc/armbian-release') || is_file('/var/lib/vbot-armbian/python-requirements.txt');
                  $tuyaIsPep668 = !empty(glob('/usr/lib/python3.*/EXTERNALLY-MANAGED') ?: []);
                  $tuyaPillowPin = '';
                  $tuyaLock = '/var/lib/vbot-armbian/python-requirements.txt';
                  if ($tuyaArmbian && is_readable($tuyaLock)) {
                    foreach (file($tuyaLock, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
                      if (preg_match('/^pillow==([0-9]+(?:\.[0-9]+){1,3})$/iD', trim($line), $pin)) {
                        $tuyaPillowPin = '=='.$pin[1];
                      }
                    }
                  }
                  $tuyaPipCmd = 'python3 -m pip install --user'.($tuyaIsPep668 ? ' --break-system-packages' : '');
                  $tuyaRootEsc = htmlspecialchars(rtrim((string)$VBot_Offline, '/\\'), ENT_QUOTES, 'UTF-8');
                  $tuyaUserEsc = htmlspecialchars((string)$GET_current_USER, ENT_QUOTES, 'UTF-8');
                  ?>
                  <div class="alert alert-info">Đăng nhập SSH bằng tài khoản chạy VBot trên <b><?php echo $tuyaArmbian ? 'Armbian' : 'Raspberry Pi OS'; ?> · <?php echo $tuyaIsArm64 ? 'ARM64' : 'ARMhf'; ?></b>. Kiểm tra bằng <code>dpkg --print-architecture</code> và <code>python3 --version</code>.</div>
                  <p><strong>Bước 1: Cập nhật hệ thống và cài các gói phụ thuộc</strong></p>
                  <pre class="bg-dark text-light p-3 rounded"><code>sudo apt update
sudo apt install -y git python3-pip <?php echo $tuyaIsArm64 ? 'python3-pil ' : ''; ?>libjpeg-dev zlib1g-dev libfreetype6-dev liblcms2-dev libopenjp2-7-dev libtiff-dev libwebp-dev libharfbuzz-dev libfribidi-dev build-essential python3-dev</code></pre>
                  <p><strong>Bước 2: Cài TinyTuya</strong></p>
                  <p>Chạy bằng tài khoản chạy VBot. Nếu gặp <code>externally-managed-environment</code> trên Debian hoặc Armbian, dùng <code>python3 -m pip install --user --break-system-packages tinytuya==1.20.0</code>. Kiểm tra bằng <code>python3 -m pip show tinytuya</code>.</p>
                  <pre class="bg-dark text-light p-3 rounded"><code><?php echo $tuyaPipCmd; ?> tinytuya==1.20.0</code></pre>
                  <p><strong>Bước 3: Tải mã nguồn Tuya Local</strong></p>
                  <div class="alert alert-warning">Lệnh xóa bên dưới sẽ xóa thư mục mã nguồn <code>tuya-local-key</code> hiện có trước khi tải bản mới. Các file JSON cấu hình thiết bị nằm ngoài thư mục này.</div>
                  <pre class="bg-dark text-light p-3 rounded"><code># Xóa mã nguồn cũ (chỉ chạy khi muốn thay mã nguồn)
sudo rm -rf <?php echo $tuyaRootEsc; ?>/resource/tuya_local/tuya-local-key

# Tải mã nguồn mới
git clone https://github.com/vineetchoudhary/tuya-local-key.git <?php echo $tuyaRootEsc; ?>/resource/tuya_local/tuya-local-key

# Cấp quyền sở hữu cho user hiện tại
sudo chown -R <?php echo $tuyaUserEsc; ?>:<?php echo $tuyaUserEsc; ?> <?php echo $tuyaRootEsc; ?>/resource/tuya_local/tuya-local-key</code></pre>
                  <p><strong>Bước 4: Kiểm tra Pillow</strong></p>
                  <pre class="bg-dark text-light p-3 rounded"><code>python3 -c "from PIL import Image; print(Image.__version__)"</code></pre>
                  <p>Nếu lệnh in ra phiên bản, chuyển sang bước 5. Chỉ cài khi chưa có Pillow.</p>
                  <?php if ($tuyaIsArm64 || $tuyaArmbian) : ?>
                  <p>Trên Armbian hoặc ARM64, pip tự chọn wheel theo Python và kiến trúc máy. Nếu bộ cài đã lưu phiên bản Pillow, lệnh bên dưới dùng phiên bản đó.</p>
                  <pre class="bg-dark text-light p-3 rounded"><code><?php echo $tuyaPipCmd; ?> --only-binary=:all: Pillow<?php echo $tuyaPillowPin; ?></code></pre>
                  <p>Nếu không có wheel phù hợp và máy không yêu cầu phiên bản cụ thể, dùng <code>sudo apt install -y python3-pil</code>. Sau đó kiểm tra lại.</p>
                  <?php else : ?>
                  <p>Chỉ dùng wheel này cho ARMhf 32-bit với Python 3.9. Với Python khác, dùng <code>sudo apt install -y python3-pil</code>.</p>
                  <pre class="bg-dark text-light p-3 rounded"><code>python3 -m pip install --user <?php echo $tuyaRootEsc; ?>/resource/whl_build_file/pillow-11.3.0-cp39-cp39-linux_armv7l.whl</code></pre>
                  <?php endif; ?>
                  <p><strong>Bước 5: Cài các thư viện của dự án</strong></p>
                  <pre class="bg-dark text-light p-3 rounded"><code><?php echo $tuyaPipCmd; ?> -r <?php echo $tuyaRootEsc; ?>/resource/tuya_local/tuya-local-key/requirements.txt

# requirements.txt có thể nâng TinyTuya; ghim lại đúng phiên bản VBot dùng (nếu cần)
<?php echo $tuyaPipCmd; ?> --force-reinstall tinytuya==1.20.0</code></pre>
                  <p class="mb-0"><strong>Bước 6:</strong> Mở trang <code>Tuya Local</code> trên WebUI, nhập Smart Life User Code và quét mã QR để lấy thông tin thiết bị.</p>
                </div>
              </div>
            </div>

            <div class="card accordion mt-3" id="accordion_button_homekit_install">
              <div class="card-body">
                <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_homekit_install" aria-expanded="false" aria-controls="collapse_button_homekit_install">
                  <i class="bi bi-apple"></i> Hướng Dẫn Thiết Lập VBot HomeKit Lần Đầu
                </h5>
                <div id="collapse_button_homekit_install" class="accordion-collapse collapse" data-bs-parent="#accordion_button_homekit_install">
                  <div class="alert alert-warning">
                    Chỉ thực hiện một lần trên thiết bị chạy chương trình VBot
                  </div>

                  <p><strong>Bước 1: Mở Terminal hoặc đăng nhập vào SSH của hệ thống VBot</strong></p>

                  <p><strong>Bước 2: Đi tới thư mục HomeKit</strong></p>
                  <pre class="bg-dark text-light p-3 rounded"><code>cd /home/pi/VBot_Offline/resource/HomeKit</code></pre>

                  <p><strong>Bước 3:Lần lượt cấp quyền chạy và thực hiện cài đặt</strong></p>
                  <pre class="bg-dark text-light p-3 rounded"><code>sudo chmod +x install.sh
./install.sh</code></pre>

                  <p><strong>Bước 4: Bật HomeKit trong trang Cấu hình Config -> Lưu và khởi động lại chương trình VBot</strong></p>

                  <p><strong>Bước 5: Kiểm tra dịch vụ</strong></p>
                  <pre class="bg-dark text-light p-3 rounded"><code>systemctl --user status vbot-homekit.service --no-pager -l
avahi-browse -rt _hap._tcp</code></pre>

                  <div class="alert alert-info">
                    Khi log báo đã kết nối SSE và đã quảng bá qua mDNS, trở lại trang Cấu hình và bấm <b>Mã QR</b> cạnh ô <b>Mã Ghép Đôi, Pairing</b>. Mở ứng dụng Nhà trên iPhone, chọn thêm phụ kiện rồi quét mã QR; bạn vẫn có thể nhập mã ghép đôi thủ công.
                  </div>

                  <hr>
                  <h6><strong>Sửa lỗi “Phụ kiện đã ở trong một Nhà khác”</strong></h6>
                  <p>
                    Lỗi này thường do dữ liệu ghép đôi HAP cũ còn nằm trong
                    <code>/home/pi/VBot_Node/HomeKit/persist</code>, đặc biệt sau khi clone thẻ nhớ,
                    phục hồi hệ thống hoặc sao chép dữ liệu từ một loa VBot khác. Chỉ thực hiện các
                    lệnh dưới đây trên <strong>loa đang báo lỗi</strong>; không đặt lại loa đã ghép đôi
                    và đang hoạt động bình thường.
                  </p>

                  <p><strong>Bước 1: Kiểm tra hai loa có HomeKit ID khác nhau</strong></p>
                  <pre class="bg-dark text-light p-3 rounded"><code>systemctl --user status vbot-homekit.service --no-pager -l -n 100 | grep -E 'ID |cổng|Bridge'</code></pre>
                  <p>
                    Dòng <code>ID XX:XX:XX:XX:XX:XX</code> của mỗi loa phải khác nhau.
                    Hai loa cùng dùng cổng <code>51826</code> là bình thường vì chúng có địa chỉ IP riêng.
                    Trong <code>Config.json</code> nên giữ <code>homekit.username</code> là <code>auto</code>.
                  </p>

                  <p><strong>Bước 2: Sao lưu và tạo lại dữ liệu pairing trên loa bị lỗi</strong></p>
                  <pre class="bg-dark text-light p-3 rounded"><code>systemctl --user stop vbot-homekit.service
mv /home/pi/VBot_Node/HomeKit/persist /home/pi/VBot_Node/HomeKit/persist.old
mkdir -p /home/pi/VBot_Node/HomeKit/persist
chmod 0777 /home/pi/VBot_Node/HomeKit/persist
systemctl --user restart VBot_Offline.service</code></pre>

                  <div class="alert alert-warning">
                    Nếu lệnh <code>mv</code> báo thư mục không tồn tại, hãy bỏ qua dòng đó rồi tiếp tục
                    tạo thư mục <code>persist</code>. Thao tác này xóa trạng thái ghép đôi của riêng loa
                    đang sửa, vì vậy loa đó phải được quét mã QR và thêm lại vào ứng dụng Nhà.
                  </div>

                  <p><strong>Bước 3: Mở lại WebUI, lấy mã QR mới và thêm phụ kiện vào ứng dụng Nhà.</strong></p>
                  <p>Sau khi ghép đôi thành công và kiểm tra loa hoạt động ổn định, có thể xóa bản sao:</p>
                  <pre class="bg-dark text-light p-3 rounded"><code>rm -rf /home/pi/VBot_Node/HomeKit/persist.old</code></pre>

                  <div class="alert alert-danger mb-0">
                    Không chạy lệnh xóa hoặc đổi tên <code>persist</code> trên loa đang ghép đôi bình
                    thường, nếu không loa đó cũng sẽ bị mất pairing và phải thêm lại vào Apple Home.
                  </div>
                </div>
              </div>
            </div>

            <div class="card accordion mt-3" id="accordion_button_mww_train_hotword">
              <div class="card-body">
                <h5 class="card-title accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_button_mww_train_hotword" aria-expanded="false" aria-controls="collapse_button_mww_train_hotword">
                  <i class="bi bi-mic-fill"></i> Hướng Dẫn Tự Huấn Luyện (Train) Hotword microWakeWord v2 Bằng Google Colab
                </h5>
                <div id="collapse_button_mww_train_hotword" class="accordion-collapse collapse" data-bs-parent="#accordion_button_mww_train_hotword">
                  <div class="alert alert-info">
                    <b>microWakeWord v2</b> hoạt động <b>100% Offline</b>, cực nhẹ cho cả Raspberry Pi Zero, không cần AccessKey và cho phép bạn tự tạo bất kỳ từ đánh thức tiếng Việt nào theo ý thích (ví dụ: <i>"Hey VBot"</i> / <i>"Hây Vê Bót"</i>, <i>"Em ơi"</i>, <i>"Vê Bót ơi"</i>, <i>"Chào bạn"</i>, <i>"Ê cu"</i>...).<br />
                    Toàn bộ quá trình gồm <b>3 phần</b> (mất khoảng <b>25 – 30 phút</b>, dùng <b>Google Colab T4 GPU miễn phí</b>):
                    <ol class="mb-0 mt-1">
                      <li>Thu mẫu giọng thật &amp; mẫu nhiễu nền trực tiếp trên micro của Raspberry Pi (lưu gọn trong <code>/tmp/</code> cho sạch thẻ nhớ).</li>
                      <li>Tải dữ liệu lên <b>Google Colab</b> và chạy file notebook có sẵn của VBot (<code>train_vietnamese_colab.ipynb</code>) <a href="FAQ.php?audio_native_download=mww_colab_ipynb" class="btn btn-sm btn-success rounded-pill ms-1 py-0 px-2" download="train_vietnamese_colab.ipynb"><i class="bi bi-download"></i> Tải xuống</a>.</li>
                      <li>Nạp file <code>.tflite</code> vào WebUI VBot và tinh chỉnh ngưỡng nhạy.</li>
                    </ol>
                  </div>

                  <hr />
                  <h6><strong>Phần 1: Thu mẫu giọng thật &amp; nhiễu nền trực tiếp trên Raspberry Pi (lưu sạch tại <code>/tmp</code>)</strong></h6>
                  <p>
                    Thu âm trực tiếp bằng chính micro gắn trên loa VBot giúp model khớp đặc tuyến micro và tiếng ồn thực tế trong phòng bạn,
                    cho độ nhạy cao (<code>96% – 100%</code>) và gần như <b>0% báo nhầm</b>. Toàn bộ file thu được lưu trong <code>/tmp/mww_train</code>
                    (nằm trên vùng tạm nên <b>không làm rác thẻ nhớ</b> và tự sạch khi khởi động lại Pi).
                  </p>

                  <p><strong>Bước 1.1: SSH vào Raspberry Pi và tạm dừng VBot để nhả micro</strong></p>
                  <pre class="bg-dark text-light p-3 rounded"><code>systemctl --user stop VBot_Offline.service
cd /home/pi/VBot_Offline/resource/microwakeword</code></pre>
                  <div class="alert alert-secondary py-2">
                    <small>Nếu bạn đang chạy VBot thủ công trong terminal bằng <code>python3 Start.py</code>, hãy nhấn <code>Ctrl + C</code> để dừng trước khi thu âm.</small>
                  </div>

                  <p><strong>Bước 1.2: Thu 30 – 50 mẫu lệnh giọng thật (Positive) vào <code>/tmp/mww_train/positive</code></strong></p>
                  <p class="mb-2">Thay <code>hey_vbot</code> bằng tên từ khóa không dấu của bạn (ví dụ: <code>hey_vbot</code>, <code>em_oi</code>, <code>chao_ban</code>, <code>vbot_oi</code>, <code>e_cu</code>):</p>
                  <pre class="bg-dark text-light p-3 rounded"><code>python3 record_samples.py --prefix hey_vbot --out /tmp/mww_train/positive</code></pre>
                  <ul>
                    <li>Nhấn <b><code>Enter</code> lần 1</b>: Bắt đầu thu &rarr; đọc rõ từ đánh thức &rarr; nhấn <b><code>Enter</code> lần 2</b> để dừng và lưu file WAV (chuẩn <code>16kHz, 16-bit, Mono</code>).</li>
                    <li>Gõ <b><code>p</code> + <code>Enter</code></b>: Nghe lại file vừa thu qua loa.</li>
                    <li>Gõ <b><code>r</code> + <code>Enter</code></b>: Xóa file vừa thu để thu lại (nếu đọc nhầm hoặc bị rè).</li>
                    <li>Gõ <b><code>q</code> + <code>Enter</code></b>: Thoát khi đã thu đủ số mẫu.</li>
                  </ul>
                  <div class="alert alert-success py-2">
                    <b>Mẹo thu để model siêu nhạy ở mọi khoảng cách:</b>
                    <ul class="mb-0 mt-1">
                      <li>Đa dạng khoảng cách: gần loa <code>0.5 m</code>, vừa <code>1.5 m</code>, xa <code>3 m</code>.</li>
                      <li>Đa dạng sắc thái: nói nhanh / vừa / chậm, giọng nhỏ nhẹ / bình thường / hơi to; nếu có thể nên nhờ thêm 1–2 người nhà (nam/nữ) đọc thêm vài mẫu.</li>
                      <li>Quan sát chỉ số <code>peak</code> hiện trên màn hình: đẹp nhất từ <code>2.000 – 28.000</code> (nếu <code>&lt; 400</code> là mic hơi nhỏ; <code>&gt;= 32.700</code> là quá sát gây rè).</li>
                      <li>Nếu gặp lỗi không mở được <code>PvRecorder</code> trên một số mạch âm thanh, thêm cờ: <code>python3 record_samples.py --prefix hey_vbot --out /tmp/mww_train/positive --arecord --alsa-device default</code>.</li>
                    </ul>
                  </div>

                  <p><strong>Bước 1.3: Thu 40 – 60 mẫu nhiễu nền &amp; hội thoại phòng thật (Negative) vào <code>/tmp/mww_train/negative</code></strong></p>
                  <p class="mb-2">
                    Mẫu nhiễu nền giúp model học cách <b>bỏ qua tiếng quạt, TV, nhạc và lời nói bình thường</b> để không tự đánh thức nhầm.
                    Bạn <b>chỉ cần thu 1 lần duy nhất</b> và có thể tái sử dụng cho mọi từ đánh thức khác về sau:
                  </p>
                  <pre class="bg-dark text-light p-3 rounded"><code>python3 auto_record_negatives.py --count 40 --duration 3 --prefix neg_room --out /tmp/mww_train/negative</code></pre>
                  <p class="mb-2">Script sẽ tự động ghi liên tiếp <b>40 file &times; 3 giây</b> (~2 phút). Trong lúc máy đang tự thu, hãy chia làm 3 giai đoạn (<b>TUYỆT ĐỐI KHÔNG đọc từ đánh thức!</b>):</p>
                  <ul>
                    <li><b>1/3 đầu (~13 file đầu):</b> Để phòng yên tĩnh hoặc bật quạt / điều hòa bình thường.</li>
                    <li><b>1/3 giữa (~13 file giữa):</b> Mở TV, YouTube hoặc nhạc có lời tiếng Việt ở mức âm lượng sinh hoạt hằng ngày.</li>
                    <li><b>1/3 cuối (~14 file cuối):</b> Nói chuyện tự nhiên các câu &amp; từ phát âm gần giống từ đánh thức (ví dụ khi train <i>"Hây Vê Bót"</i> thì đọc <i>"hây bạn"</i>, <i>"về bến"</i>, <i>"bót quá"</i>, <i>"rô bốt"</i>, <i>"về nhà"</i>...).</li>
                  </ul>
                  <div class="alert alert-secondary py-2">
                    <small>Nếu cần dùng ALSA trực tiếp thay cho PvRecorder, thêm cờ: <code>--arecord --alsa-device default</code>.</small>
                  </div>

                  <p><strong>Bước 1.4: Kiểm tra số lượng file, bật lại VBot và lấy dữ liệu về máy tính</strong></p>
                  <pre class="bg-dark text-light p-3 rounded"><code># Kiểm tra số file WAV đã thu trong /tmp
ls -1 /tmp/mww_train/positive/*.wav | wc -l
ls -1 /tmp/mww_train/negative/*.wav | wc -l

# Bật lại VBot hoạt động bình thường
systemctl --user start VBot_Offline.service</code></pre>
                  <p class="mb-2">Dùng <b>WinSCP</b>, <b>FileZilla</b> hoặc lệnh <code>scp</code> để tải <b>3 mục</b> sau từ Pi về máy tính:</p>
                  <ol>
                    <li>Thư mục mẫu lệnh giọng thật: <code>/tmp/mww_train/positive/</code></li>
                    <li>Thư mục mẫu nhiễu nền phòng thật: <code>/tmp/mww_train/negative/</code></li>
                    <li>File notebook Google Colab có sẵn của VBot: <code>/home/pi/VBot_Offline/resource/microwakeword/train_vietnamese_colab.ipynb</code> <a href="FAQ.php?audio_native_download=mww_colab_ipynb" class="btn btn-sm btn-success rounded-pill ms-1 py-0 px-2" download="train_vietnamese_colab.ipynb"><i class="bi bi-download"></i> Tải xuống</a></li>
                  </ol>
                  <p class="mb-2">Sau khi đã copy xong về máy tính, bạn có thể xóa ngay thư mục tạm cho gọn (hoặc để Pi tự xóa khi khởi động lại):</p>
                  <pre class="bg-dark text-light p-3 rounded"><code>rm -rf /tmp/mww_train</code></pre>

                  <hr />
                  <h6><strong>Phần 2: Huấn luyện model trên Google Colab (T4 GPU miễn phí)</strong></h6>
                  <ol>
                    <li class="mb-2">
                      <b>Mở Google Colab &amp; chọn GPU T4:</b><br />
                      Truy cập <a href="https://colab.research.google.com/" target="_blank" rel="noopener noreferrer">colab.research.google.com</a> &rarr; chọn <b>File &rarr; Upload notebook</b> &rarr; chọn file <code>train_vietnamese_colab.ipynb</code> <a href="FAQ.php?audio_native_download=mww_colab_ipynb" class="btn btn-sm btn-success rounded-pill ms-1 py-0 px-2" download="train_vietnamese_colab.ipynb"><i class="bi bi-download"></i> Tải xuống</a> vừa tải về máy.<br />
                      Sau đó vào menu <b>Runtime &rarr; Change runtime type &rarr; Hardware accelerator: <code>T4 GPU</code></b> &rarr; bấm <b>Save</b>.
                    </li>
                    <li class="mb-2">
                      <b>Bước 1 trên Colab (Cài đặt thư viện &amp; kiểm tra GPU):</b><br />
                      Bấm nút chạy (&#9654;) ô <b>Bước 1</b> để tự động cài thư viện và kiểm tra GPU T4. Khi chạy xong, <b>bắt buộc</b> chọn menu <b>Runtime &rarr; Restart session</b> (chỉ cần làm 1 lần đầu).
                    </li>
                    <li class="mb-2">
                      <b>Bước 2 trên Colab (Cấu hình từ đánh thức tiếng Việt):</b><br />
                      Chỉnh 4 mục chính ngay đầu ô Bước 2 rồi bấm chạy:
                      <ul>
                        <li><code>MODEL_ID</code>: tên file không dấu, viết thường, nối bằng gạch dưới (vd <code>"hey_vbot"</code>, <code>"em_oi"</code>, <code>"chao_ban"</code>).</li>
                        <li><code>WAKE_WORD_NAME</code>: tên hiển thị (vd <code>"Hey VBot"</code>).</li>
                        <li><code>POSITIVE_PHRASES</code>: 5–6 biến thể phiên âm tiếng Việt / dấu câu để TTS đọc đúng âm (vd <code>["Hây Vê Bót", "hây vê bót", "Hây Vê Bót!", "Hây vi bót", "Hây vê bốt"]</code>).</li>
                        <li><code>HARD_NEGATIVE_PHRASES</code>: 30–50 câu tiếng Việt phát âm gần giống, câu TV hay nói, và <b>tên các từ đánh thức khác</b> để chống nhận nhầm chéo.</li>
                      </ul>
                      <div class="alert alert-danger py-2 mt-1 mb-1">
                        <b>QUAN TRỌNG (tránh xung đột nhãn):</b> Tuyệt đối <b>KHÔNG</b> đưa câu chứa nguyên vẹn từ đánh thức vào <code>HARD_NEGATIVE_PHRASES</code>
                        (ví dụ: khi train <code>"Hây Vê Bót"</code> thì không được viết <code>"Hây Vê Bót ơi"</code> hay <code>"Hây Vê Bót bật đèn"</code> trong danh sách này).
                      </div>
                    </li>
                    <li class="mb-2">
                      <b>Bước 3 trên Colab (Sinh mẫu TTS tiếng Việt 4 nguồn):</b><br />
                      Chạy để Colab tự động tạo hàng trăm biến thể giọng Bắc / Trung / Nam từ <code>Edge-TTS</code>, <code>gTTS</code>, <code>TTS Mặc Định Free</code> và <code>Google Cloud TTS</code>.
                      Khi có hộp thoại chọn file, bạn có thể chọn file <code>tts_token_google_cloud.json</code> (lấy từ thư mục VBot) để tăng thêm 10 giọng Google Cloud chất lượng cao (miễn phí trong Free Tier), hoặc bấm hủy/bỏ qua nếu chỉ cần 3 nguồn TTS miễn phí còn lại.
                    </li>
                    <li class="mb-2">
                      <b>Bước 4 trên Colab (Tải lên mẫu giọng thật):</b><br />
                      Chạy ô Bước 4 &rarr; bấm <b>Choose Files</b> &rarr; chọn toàn bộ <code>30 – 50</code> file <code>.wav</code> trong thư mục <code>positive</code> bạn đã thu trên Pi (Colab tự động nhân bản <code>&times;3</code>).
                    </li>
                    <li class="mb-2">
                      <b>Bước 5 &amp; Bước 5b trên Colab (Hard Negative &amp; nhiễu nền phòng thật):</b><br />
                      Chạy <b>Bước 5</b> để sinh mẫu câu gần âm tiếng Việt. Sau đó chạy <b>Bước 5b</b> &rarr; bấm <b>Choose Files</b> &rarr; chọn toàn bộ <code>40</code> file <code>.wav</code> trong thư mục <code>negative</code> đã thu từ Pi.
                    </li>
                    <li class="mb-2">
                      <b>Bước 6 &amp; Bước 7 trên Colab (Tải dữ liệu nền quốc tế &amp; tạo Spectrogram):</b><br />
                      Chạy lần lượt <b>Bước 6</b> (tải tiếng vang phòng MIT RIR, nhiễu AudioSet/FMA và tập Negative chuẩn, mất ~3–5 phút) rồi chạy <b>Bước 7</b> (trộn nhiễu + trích xuất đặc trưng Spectrogram <code>10ms</code>).
                    </li>
                    <li class="mb-2">
                      <b>Bước 8 trên Colab (Huấn luyện MixedNet streaming):</b><br />
                      Chạy ô Bước 8. Colab tự train <b>15.000 bước chia 2 chặng</b> (<code>12.000</code> bước <code>lr = 0.001</code> + <code>3.000</code> bước cuối hạ <code>lr = 0.0002</code> để tinh chỉnh mịn trọng số), mất khoảng <b>15 – 22 phút</b> trên GPU T4.
                    </li>
                    <li class="mb-2">
                      <b>Bước 9 trên Colab (Xuất 2 bản model &amp; chấm điểm tự động):</b><br />
                      Chạy ô Bước 9. Colab tự xuất ra <b>3 file</b> và tự động tải về máy tính của bạn:
                      <ul>
                        <li><code>{MODEL_ID}_best.tflite</code> (bản điểm AUC cao nhất)</li>
                        <li><code>{MODEL_ID}_last.tflite</code> (bản cuối sau khi hạ learning rate — thường rất sạch, ít báo nhầm)</li>
                        <li><code>{MODEL_ID}.json</code> (file cấu hình dùng kèm nếu nạp cho ESPHome/VBot)</li>
                      </ul>
                      Hãy xem bảng <b>chấm điểm trực tiếp trên giọng thật + nhiễu phòng thật</b> ngay cuối Bước 9 để biết Colab gợi ý chọn bản <code>_best</code> hay <code>_last</code>.
                    </li>
                  </ol>
                  <div class="alert alert-warning py-2">
                    <b>Mẹo tiết kiệm hạn mức GPU T4 miễn phí trên Colab:</b>
                    <ul class="mb-0 mt-1">
                      <li>Nếu muốn train tiếp từ khóa thứ 2 ngay trên cùng tab Colab: quay lên <b>Bước 2</b> đổi <code>MODEL_ID</code> &rarr; chạy <code>Bước 2 &rarr; 3 &rarr; 4 &rarr; 5 &rarr; 5b</code> &rarr; <b>bỏ qua Bước 6</b> (vì dữ liệu nền vẫn còn sẵn) &rarr; chạy <code>7 &rarr; 8 &rarr; 9</code> (chỉ mất ~15 phút/từ).</li>
                      <li>Tải model xong nhớ vào <b>Runtime &rarr; Disconnect and delete runtime</b> để Google không trừ tiếp thời gian GPU nhàn rỗi.</li>
                    </ul>
                  </div>

                  <hr />
                  <h6><strong>Phần 3: Nạp model đã train vào VBot và tinh chỉnh ngưỡng chuẩn</strong></h6>
                  <ol class="mb-2">
                    <li class="mb-1">
                      Chọn bản thắng cuộc từ Bước 9 (<code>{MODEL_ID}_best.tflite</code> hoặc <code>{MODEL_ID}_last.tflite</code>) rồi <b>đổi tên gọn lại thành <code>{MODEL_ID}.tflite</code></b> (viết thường, không dấu, không khoảng trắng — ví dụ: <code>hey_vbot.tflite</code>).
                    </li>
                    <li class="mb-1">
                      Mở <b>WebUI VBot &rarr; Cấu hình (Config) &rarr; Cấu Hình WakeUP Hotword Engine &rarr; chọn <code>microWakeWord (Offline, Không Cần Key)</code></b>.
                    </li>
                    <li class="mb-1">
                      Bấm <b>Danh Sách Model microWakeWord</b> &rarr; chọn file <code>.tflite</code> để tải lên (hoặc chép trực tiếp vào <code>/home/pi/VBot_Offline/resource/microwakeword/models/</code> rồi bấm <b>Scan Và Ghi Mới</b>).
                    </li>
                    <li class="mb-1">
                      Bật công tắc <b>Kích Hoạt</b> cho từ khóa mới và đặt thông số khuyến nghị:
                      <ul>
                        <li><b>Ngưỡng (<code>Cutoff</code>):</b> Mặc định nên đặt <b><code>0.92 – 0.95</code></b>. Nếu mở TV/nhạc lớn vẫn thỉnh thoảng nhận nhầm &rarr; tăng lên <code>0.96 – 0.97</code>; nếu gọi từ xa hơi khó nhận &rarr; giảm xuống <code>0.85 – 0.90</code>.</li>
                        <li><b>Cửa sổ trượt (<code>sliding_window_size</code>):</b> Khuyến nghị <b><code>5</code></b> để phản hồi nhanh và ổn định.</li>
                      </ul>
                    </li>
                    <li class="mb-0">
                      Bấm <b>Lưu Cài Đặt</b> và khởi động lại VBot để bắt đầu sử dụng từ đánh thức mới.
                    </li>
                  </ol>
                  <div class="alert alert-info mb-0">
                    <b>Dùng chung cho ESPHome / Home Assistant:</b> Bạn có thể dùng cặp file <code>{MODEL_ID}.tflite</code> + <code>{MODEL_ID}.json</code> vừa tải từ Bước 9 (nhớ kiểm tra trường <code>"model"</code> trong file <code>.json</code> khớp đúng tên file <code>.tflite</code>).
                  </div>
                </div>
              </div>
            </div>

        </div>
      </div>
    </section>
  </main>
  <!-- ======= Footer ======= -->
  <?php
  include 'html_footer.php';
  ?>
  <!-- End Footer -->
  <a href="#" class="back-to-top d-flex align-items-center justify-content-center"><i class="bi bi-arrow-up-short"></i></a>
  <!-- Nghe thử file âm thanh 
      <audio id="audioPlayer" style="display: none;" controls></audio>-->
  <!-- Template Main JS File -->
  <?php
  include 'html_js.php';
  ?>
  <script>
    function normalizeFaqSearchText(value) {
      return String(value || '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/đ/g, 'd')
        .replace(/Đ/g, 'D')
        .toLocaleLowerCase('vi')
        .replace(/\s+/g, ' ')
        .trim();
    }

    function initializeFaqQuickSearch() {
      const searchInput = document.getElementById('faq-quick-search');
      const clearButton = document.getElementById('faq-search-clear');
      const resultsBox = document.getElementById('faq-search-results');
      const statusBox = document.getElementById('faq-search-status');
      const accordionRoot = document.getElementById('accordion');

      if (!searchInput || !clearButton || !resultsBox || !statusBox || !accordionRoot) {
        return;
      }

      const MAX_RESULTS = 15;

      const cleanText = function(value) {
        return String(value || '').replace(/\s+/g, ' ').trim();
      };

      const findLocalCollapse = function(button, container) {
        const selector = button.getAttribute('data-bs-target');
        if (!selector || selector.charAt(0) !== '#') {
          return null;
        }

        const targetId = selector.slice(1);
        if (!targetId) {
          return null;
        }

        // Tìm trong chính mục FAQ trước để không bị nhầm khi file cũ có ID trùng nhau.
        const localTargets = Array.from(container.querySelectorAll('.accordion-collapse[id]'));
        const localTarget = localTargets.find(function(element) {
          return element.id === targetId;
        });
        return localTarget || document.getElementById(targetId);
      };

      const buildSearchText = function(container, title) {
        const clone = container.cloneNode(true);

        // Nội dung accordion con sẽ được lập chỉ mục riêng, tránh một từ khóa trả về quá nhiều mục cha.
        clone.querySelectorAll('.card.accordion, .accordion-item').forEach(function(child) {
          child.remove();
        });

        return normalizeFaqSearchText(title + ' ' + clone.textContent);
      };

      const buildPreview = function(container, title) {
        const clone = container.cloneNode(true);
        clone.querySelectorAll('.card.accordion, .accordion-item, script, style').forEach(function(child) {
          child.remove();
        });

        let text = cleanText(clone.textContent);
        if (title && text.toLocaleLowerCase('vi').startsWith(title.toLocaleLowerCase('vi'))) {
          text = cleanText(text.slice(title.length));
        }
        return text.length > 150 ? text.slice(0, 147) + '...' : text;
      };

      const entries = Array.from(accordionRoot.querySelectorAll('.accordion-button[data-bs-target]'))
        .map(function(button, index) {
          const container = button.closest('.accordion-item, .card.accordion');
          if (!container) {
            return null;
          }

          const title = cleanText(button.textContent) || 'Mục FAQ ' + (index + 1);
          const titleSearch = normalizeFaqSearchText(title);
          return {
            button: button,
            container: container,
            collapse: findLocalCollapse(button, container),
            title: title,
            titleSearch: titleSearch,
            searchText: buildSearchText(container, title),
            preview: buildPreview(container, title)
          };
        })
        .filter(Boolean);

      const entryByContainer = new Map();
      entries.forEach(function(entry) {
        entryByContainer.set(entry.container, entry);
      });

      const resetEntryVisibility = function() {
        entries.forEach(function(entry) {
          entry.container.classList.remove('faq-search-hidden');
        });
      };

      const applyEntryVisibility = function(ranked, normalizedQuery) {
        if (!normalizedQuery) {
          resetEntryVisibility();
          return;
        }

        const visibleContainers = new Set();

        ranked.forEach(function(result) {
          const entry = result.entry;
          visibleContainers.add(entry.container);

          // Nếu mục khớp nằm trong accordion khác thì giữ toàn bộ các mục cha hiển thị.
          let parent = entry.container.parentElement;
          while (parent && parent !== accordionRoot) {
            if (entryByContainer.has(parent)) {
              visibleContainers.add(parent);
            }
            parent = parent.parentElement;
          }
        });

        entries.forEach(function(entry) {
          entry.container.classList.toggle(
            'faq-search-hidden',
            !visibleContainers.has(entry.container)
          );
        });
      };

      const hideResults = function() {
        resultsBox.classList.add('d-none');
      };

      const showCollapse = function(element) {
        if (!element) {
          return;
        }

        const BootstrapCollapse = window.bootstrap && window.bootstrap.Collapse;
        if (BootstrapCollapse) {
          let instance = typeof BootstrapCollapse.getOrCreateInstance === 'function'
            ? BootstrapCollapse.getOrCreateInstance(element, {toggle: false})
            : (typeof BootstrapCollapse.getInstance === 'function' ? BootstrapCollapse.getInstance(element) : null);

          if (!instance) {
            instance = new BootstrapCollapse(element, {toggle: false});
          }
          instance.show();
          return;
        }

        element.classList.add('show');
      };

      const openEntry = function(entry) {
        const parentCollapses = [];
        let parent = entry.container.parentElement;

        while (parent && parent !== accordionRoot) {
          if (parent.classList && parent.classList.contains('accordion-collapse')) {
            parentCollapses.unshift(parent);
          }
          parent = parent.parentElement;
        }

        parentCollapses.forEach(showCollapse);
        showCollapse(entry.collapse);

        hideResults();
        statusBox.textContent = 'Đã mở: ' + entry.title;

        window.setTimeout(function() {
          entry.button.scrollIntoView({behavior: 'smooth', block: 'center'});
          entry.container.classList.add('faq-search-focus');
          window.setTimeout(function() {
            entry.container.classList.remove('faq-search-focus');
          }, 1800);
        }, 180);
      };

      const rankEntries = function(query) {
        const normalizedQuery = normalizeFaqSearchText(query);
        const terms = normalizedQuery.split(' ').filter(Boolean);

        if (!normalizedQuery || terms.length === 0) {
          return [];
        }

        return entries
          .map(function(entry) {
            if (!terms.every(function(term) { return entry.searchText.includes(term); })) {
              return null;
            }

            let score = 0;
            if (entry.titleSearch === normalizedQuery) score += 500;
            if (entry.titleSearch.startsWith(normalizedQuery)) score += 250;
            if (entry.titleSearch.includes(normalizedQuery)) score += 150;
            terms.forEach(function(term) {
              if (entry.titleSearch.includes(term)) score += 30;
            });

            return {entry: entry, score: score};
          })
          .filter(Boolean)
          .sort(function(a, b) {
            return b.score - a.score || a.entry.title.localeCompare(b.entry.title, 'vi');
          });
      };

      const renderResults = function() {
        const query = searchInput.value;
        const normalizedQuery = normalizeFaqSearchText(query);
        resultsBox.replaceChildren();
        clearButton.disabled = normalizedQuery === '';

        if (normalizedQuery === '') {
          resetEntryVisibility();
          hideResults();
          statusBox.textContent = 'Nhập nội dung để tìm kiếm nhanh';
          return;
        }

        const ranked = rankEntries(query);
        applyEntryVisibility(ranked, normalizedQuery);
        const visible = ranked.slice(0, MAX_RESULTS);

        if (ranked.length === 0) {
          const emptyItem = document.createElement('div');
          emptyItem.className = 'list-group-item text-muted';
          emptyItem.innerHTML = '<i class="bi bi-info-circle me-1"></i> Không tìm thấy nội dung FAQ phù hợp.';
          resultsBox.appendChild(emptyItem);
          resultsBox.classList.remove('d-none');
          statusBox.textContent = 'Không tìm thấy kết quả';
          return;
        }

        visible.forEach(function(result, resultIndex) {
          const entry = result.entry;
          const item = document.createElement('button');
          item.type = 'button';
          item.className = 'list-group-item list-group-item-action text-start';
          item.setAttribute('role', 'option');
          item.dataset.resultIndex = String(resultIndex);

          const title = document.createElement('span');
          title.className = 'faq-search-result-title';
          title.textContent = entry.title;
          item.appendChild(title);

          if (entry.preview) {
            const preview = document.createElement('span');
            preview.className = 'faq-search-result-preview';
            preview.textContent = entry.preview;
            item.appendChild(preview);
          }

          item.addEventListener('click', function() {
            openEntry(entry);
          });
          resultsBox.appendChild(item);
        });

        resultsBox.classList.remove('d-none');
        statusBox.textContent = ranked.length > MAX_RESULTS
          ? 'Tìm thấy ' + ranked.length + ' mục, đang hiển thị ' + MAX_RESULTS + ' kết quả đầu'
          : 'Tìm thấy ' + ranked.length + ' mục phù hợp';
      };

      searchInput.addEventListener('input', renderResults);
      searchInput.addEventListener('focus', function() {
        if (normalizeFaqSearchText(searchInput.value) !== '') {
          renderResults();
        }
      });

      searchInput.addEventListener('keydown', function(event) {
        const resultButtons = Array.from(resultsBox.querySelectorAll('button.list-group-item-action'));

        if (event.key === 'ArrowDown' && resultButtons.length > 0) {
          event.preventDefault();
          resultButtons[0].focus();
        } else if (event.key === 'Enter' && resultButtons.length > 0) {
          event.preventDefault();
          resultButtons[0].click();
        } else if (event.key === 'Escape') {
          hideResults();
        }
      });

      resultsBox.addEventListener('keydown', function(event) {
        const resultButtons = Array.from(resultsBox.querySelectorAll('button.list-group-item-action'));
        const currentIndex = resultButtons.indexOf(document.activeElement);

        if (event.key === 'ArrowDown' && currentIndex >= 0) {
          event.preventDefault();
          resultButtons[Math.min(currentIndex + 1, resultButtons.length - 1)].focus();
        } else if (event.key === 'ArrowUp' && currentIndex >= 0) {
          event.preventDefault();
          if (currentIndex === 0) {
            searchInput.focus();
          } else {
            resultButtons[currentIndex - 1].focus();
          }
        } else if (event.key === 'Escape') {
          hideResults();
          searchInput.focus();
        }
      });

      clearButton.addEventListener('click', function() {
        searchInput.value = '';
        renderResults();
        searchInput.focus();
      });

      document.addEventListener('click', function(event) {
        if (!event.target.closest('.faq-search-toolbar')) {
          hideResults();
        }
      });

      clearButton.disabled = true;
    }

    function openFaqSectionFromHash() {
      const hash = window.location.hash;
      if (!hash || hash.length < 2) return;
      const target = document.getElementById(hash.slice(1));
      if (!target) return;
      const collapse = target.querySelector('.accordion-collapse');
      if (window.bootstrap && bootstrap.Collapse) {
        const parents = [];
        let parent = target.parentElement;
        while (parent) {
          if (parent.classList.contains('accordion-collapse')) parents.unshift(parent);
          parent = parent.parentElement;
        }
        parents.forEach(function(element) {
          bootstrap.Collapse.getOrCreateInstance(element, {toggle: false}).show();
        });
        if (collapse) bootstrap.Collapse.getOrCreateInstance(collapse, {toggle: false}).show();
      }
      window.setTimeout(function() {
        target.scrollIntoView({behavior: 'smooth', block: 'start'});
      }, 200);
    }

    document.addEventListener('DOMContentLoaded', function() {
      initializeFaqQuickSearch();
      openFaqSectionFromHash();
    });
    window.addEventListener('hashchange', openFaqSectionFromHash);
  </script>
</body>

</html>
