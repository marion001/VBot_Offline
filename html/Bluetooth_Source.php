<?php
include 'Configuration.php';
if (session_status()!==PHP_SESSION_ACTIVE) session_start();
if (!empty($Config['contact_info']['user_login']['active']) && (empty($_SESSION['user_login']) || (isset($_SESSION['user_login']['login_time']) && time()-$_SESSION['user_login']['login_time']>43200))) { header('Location: Login.php'); exit; }
if (empty($_SESSION['vbot_csrf_token']) || !is_string($_SESSION['vbot_csrf_token']) || strlen($_SESSION['vbot_csrf_token'])<64) $_SESSION['vbot_csrf_token']=bin2hex(random_bytes(32));
$sourceCsrf=$_SESSION['vbot_csrf_token'];
?>
<!DOCTYPE html><html lang="vi">
<?php include 'html_head.php'; session_write_close(); ?>
<body>
<?php include 'html_header_bar.php'; include 'html_sidebar.php'; ?>
<main id="main" class="main">
  <div class="pagetitle"><h1>Quản Lý Thiết Bị Bluetooth — A2DP Sink / Source</h1><nav><ol class="breadcrumb"><li class="breadcrumb-item"><a href="index.php">Trang chủ</a></li><li class="breadcrumb-item active">Quản Lý Thiết Bị Bluetooth</li></ol></nav></div>
  <section class="section">
    <div class="page-search-toolbar mb-3" data-search-items="#bt-voice-list-body tr, #source-input-devices tr, #source-devices tr, #source-other-devices tr" data-search-watch="#bt-voice-list-body, #source-input-devices, #source-devices, #source-other-devices" data-search-sections=".section .card" aria-label="Tìm kiếm và điều hướng thiết bị Bluetooth"><div class="row g-2 align-items-center"><div class="col-12 col-lg"><div class="input-group"><span class="input-group-text border-primary"><i class="bi bi-search text-primary"></i></span><input type="search" class="form-control border-primary page-search-input" placeholder="Tìm tên thiết bị, địa chỉ MAC hoặc trạng thái..." autocomplete="off"><button type="button" class="btn btn-outline-secondary page-search-clear" title="Xóa nội dung tìm kiếm"><i class="bi bi-x-lg"></i></button></div></div><div class="col-12 col-lg-auto"><select class="form-select border-primary page-search-navigation" aria-label="Đi tới thiết bị Bluetooth hoặc khu vực"><option value="">Đi tới thiết bị hoặc khu vực...</option></select></div></div><div class="alert alert-info py-2 mt-2 mb-0 page-search-empty" role="status" style="display:none"><i class="bi bi-info-circle"></i> Không tìm thấy thiết bị Bluetooth phù hợp.</div></div>
    <div class="card"><div class="card-body pt-3">
      <h2 class="h5">Thiết lập nâng cao</h2>
      <div class="row align-items-center g-2 mb-3">
        <label class="col-sm-5 col-form-label" for="source-input-limit">Giới hạn Điện thoại → VBot <i class="bi bi-question-circle" onclick="show_message('Mặc định 2 điện thoại kết nối đồng thời; có thể chọn từ 1 đến 7. Giữ nhiều kết nối nhưng chỉ chọn một điện thoại phát nhạc vào VBot. Không giới hạn số thiết bị đã ghép đôi. Khả năng kết nối thực tế tùy phần cứng. Nếu đang có nhiều điện thoại hơn mức muốn đặt, hãy ngắt bớt trước khi lưu. Agent tự dùng mức 2 khi chưa có cấu hình hợp lệ.')"></i></label>
        <div class="col-sm-3"><input type="number" class="form-control border-success" id="source-input-limit" min="1" max="7" step="1" value="2" required></div>
        <div class="col-sm-4"><button type="button" class="btn btn-success" id="source-input-limit-save">Lưu giới hạn điện thoại</button></div>
      </div>
      <div class="row align-items-center g-2 mb-3">
        <label class="col-sm-5 col-form-label" for="source-connection-limit">Giới hạn VBot → loa / tai nghe <i class="bi bi-question-circle" onclick="show_message('Mặc định 5 loa/tai nghe Bluetooth kết nối đồng thời, chọn từ 1 đến 7. Không giới hạn số thiết bị đã lưu ghép đôi. Khả năng kết nối thực tế tùy phần cứng; vẫn chỉ chọn một đầu ra phát nhạc. Khi vượt giới hạn, dịch vụ tự ngắt thiết bị mới và ưu tiên giữ đầu ra đang chọn.')"></i></label>
        <div class="col-sm-3"><input type="number" class="form-control border-success" id="source-connection-limit" min="1" max="7" step="1" value="5" required></div>
        <div class="col-sm-4"><button type="button" class="btn btn-success" id="source-limit-save">Lưu giới hạn thiết bị</button></div>
      </div>

            <p>Cài dịch vụ phát ra loa Bluetooth và kiểm tra sửa Wi-Fi/Bluetooth theo phần cứng, có backup. Có thể ngắt nhạc Bluetooth khi khởi động lại dịch vụ</p>
            <button type="button" class="btn btn-primary" id="source-install"><i class="bi bi-tools"></i> Cài đặt, Bật A2DP Source</button>
            <a class="btn btn-link" href="FAQ.php#accordion_wifi_bluetooth_coexistence">Hướng dẫn sửa Wi-Fi/Bluetooth</a>
    </div></div>
    <div class="card"><div class="card-body pt-3">
      <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center"><h2 class="h5 mb-0">Quản lý âm thanh Bluetooth</h2><div class="d-flex flex-wrap gap-2"><button class="btn btn-primary" id="source-refresh"><i class="bi bi-arrow-clockwise"></i> Làm mới</button><button class="btn btn-primary" id="source-scan"><i class="bi bi-search"></i> Quét thiết bị</button></div></div>
      <div class="alert alert-info mt-3" id="source-notice" role="status">Đang tải trạng thái…</div>
      <div class="border rounded p-3 mb-3">
        <h2 class="h5"><i class="bi bi-speaker"></i> Đầu ra đang chọn</h2>
        <p class="fw-bold text-success mb-2" id="source-current">—</p>
        <button type="button" class="btn btn-success" id="source-local"><i class="bi bi-house-door"></i> Phát về loa VBot</button>
      </div>
      <dl class="row mb-0"><dt class="col-sm-3">Tên Bluetooth VBot</dt><dd class="col-sm-9" id="source-alias">—</dd><dt class="col-sm-3">Loa Bluetooth đã chọn</dt><dd class="col-sm-9" id="source-selected">—</dd></dl>
      <p class="small text-muted mt-3 mb-0">Dùng chung tên Bluetooth, giữ chức năng nhận nhạc và Bluetooth PAN. Đầu ra áp dụng cho nhạc qua đường âm thanh chung, kể cả AirPlay/Bluetooth khi VBot dừng. Cuộc gọi và các âm thanh phát trực tiếp ngoài đường chung vẫn dùng loa VBot. Khi mất kết nối đầu ra sẽ quay về loa VBot. Bluetooth có độ trễ riêng; cần kiểm thử wake word với loa ngoài.</p>
    </div></div>
    <div class="card border border-primary shadow-sm" id="bt-voice-card" style="overflow:hidden">
      <div class="card-header py-3" style="background:linear-gradient(90deg,#e9f2ff 0%,#f4f9ff 100%);border-bottom:1px solid #cfe2ff">
        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center">
          <h2 class="h5 mb-0 fw-bold" style="color:#084298"><i class="bi bi-mic-fill me-1"></i> Gán câu lệnh điều khiển thiết bị Bluetooth <i class="bi bi-question-circle text-primary" style="cursor:pointer" onclick="show_message('Chỉ kết nối được với thiết bị Bluetooth đã ghép đôi / kết nối trước đó. Bạn có thể chọn từng thiết bị Bluetooth để gán riêng câu lệnh kết nối và câu lệnh ngắt kết nối (mỗi câu lệnh có nút Kích hoạt độc lập). Sau khi nhấn Lưu, thiết bị sẽ xuất hiện trong danh sách bên dưới để chỉnh sửa hoặc xóa. Nếu thiết bị bị xóa khỏi hệ thống Bluetooth, danh sách vẫn giữ lại và báo Thiết Bị Không Khả Dụng. Toàn bộ thiết bị và lệnh được đồng bộ tự động với Lập lịch (Scheduler) và Kịch bản giọng nói (Voice Routines).')"></i></h2>
          <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-primary btn-sm bg-white" href="Scheduler.php"><i class="bi bi-calendar-event"></i> Lập lịch</a>
            <a class="btn btn-outline-primary btn-sm bg-white" href="Voice_Routines.php"><i class="bi bi-list-task"></i> Kịch bản giọng nói</a>
            <a class="btn btn-outline-primary btn-sm bg-white" href="XiaoZhi_MCP.php#mcp-builtin-section"><i class="bi bi-plug"></i> XiaoZhi MCP</a>
          </div>
        </div>
      </div>
      <div class="card-body pt-3" style="background:#fcfdff">
      <p class="small text-muted mb-3">Chọn thiết bị Bluetooth đã kết nối trước đó, nhập các câu lệnh <strong>kết nối</strong> và <strong>ngắt kết nối</strong> (mỗi câu lệnh <strong>1 dòng</strong>, có thể nhập nhiều cách gọi khác nhau) kèm trạng thái kích hoạt tương ứng rồi nhấn <strong>Lưu</strong>. Hỗ trợ nhiều thiết bị với các câu lệnh riêng biệt, đồng bộ với <strong>Scheduler</strong>, <strong>Voice Routines</strong>, <strong>Trợ lý ảo AI</strong> và <strong>XiaoZhi MCP</strong>. Độ chính xác khi khớp câu lệnh được tùy chỉnh tại <a href="Config.php#bluetooth_voice_command_threshold" class="fw-semibold text-decoration-none">Cấu Hình Config → Bluetooth → Ngưỡng Khớp Điều Khiển Câu Lệnh Bluetooth</a> (mặc định <code>0.95</code>).</p>
      <div class="rounded p-3 mb-3" style="background:#f2f7ff;border:1px solid #b6d4fe">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
          <strong style="color:#0a58ca"><i class="bi bi-sliders me-1"></i> Thiết lập câu lệnh cho thiết bị</strong>
          <span class="badge bg-warning text-dark d-none" id="bt-voice-edit-badge"></span>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold mb-1" for="bt-voice-device-mac" style="color:#084298">Chọn thiết bị Bluetooth (đã kết nối trước đó)</label>
          <select class="form-select border-primary bg-white" id="bt-voice-device-mac">
            <option value="">-- Chọn thiết bị Bluetooth đã ghép đôi --</option>
          </select>
        </div>
        <div class="row g-3">
          <div class="col-12 col-lg-6">
            <div class="rounded p-3 h-100" style="background:#edf9f2;border:1px solid #a3cfbb">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <label class="form-label fw-semibold text-success mb-0" for="bt-voice-connect-phrase"><i class="bi bi-bluetooth"></i> Câu lệnh kết nối</label>
                <div class="form-check form-switch mb-0 d-flex align-items-center gap-2">
                  <input type="checkbox" class="form-check-input border-success mt-0" role="switch" id="bt-voice-connect-active" checked>
                  <label class="form-check-label small fw-semibold text-success" for="bt-voice-connect-active">Kích hoạt</label>
                </div>
              </div>
              <textarea class="form-control border-success bg-white" id="bt-voice-connect-phrase" rows="3" maxlength="500" placeholder="Mỗi câu lệnh 1 dòng, ví dụ:&#10;kết nối loa phòng khách&#10;mở loa phòng khách"></textarea>
              <div class="form-text text-muted mb-0">Mỗi câu lệnh 1 dòng (tối đa 500 ký tự).</div>
            </div>
          </div>
          <div class="col-12 col-lg-6">
            <div class="rounded p-3 h-100" style="background:#fff2f3;border:1px solid #f1aeb5">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <label class="form-label fw-semibold text-danger mb-0" for="bt-voice-disconnect-phrase"><i class="bi bi-plug"></i> Câu lệnh ngắt kết nối</label>
                <div class="form-check form-switch mb-0 d-flex align-items-center gap-2">
                  <input type="checkbox" class="form-check-input border-danger mt-0" role="switch" id="bt-voice-disconnect-active" checked>
                  <label class="form-check-label small fw-semibold text-danger" for="bt-voice-disconnect-active">Kích hoạt</label>
                </div>
              </div>
              <textarea class="form-control border-danger bg-white" id="bt-voice-disconnect-phrase" rows="3" maxlength="500" placeholder="Mỗi câu lệnh 1 dòng, ví dụ:&#10;ngắt kết nối loa phòng khách&#10;tắt loa phòng khách"></textarea>
              <div class="form-text text-muted mb-0">Mỗi câu lệnh 1 dòng (tối đa 500 ký tự).</div>
            </div>
          </div>
        </div>
        <div class="mt-3 d-flex flex-wrap align-items-center gap-2">
          <button type="button" class="btn btn-success" id="bt-voice-save"><i class="bi bi-save"></i> Lưu gán câu lệnh</button>
          <button type="button" class="btn btn-outline-secondary bg-white d-none" id="bt-voice-cancel-edit"><i class="bi bi-x-circle"></i> Hủy chỉnh sửa</button>
          <span class="small text-muted" id="bt-voice-summary"></span>
        </div>
      </div>
      <div class="rounded p-3 mb-3" style="background:#f5fbff;border:1px solid #b6effb">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
          <h3 class="h6 mb-0 fw-bold" style="color:#055160"><i class="bi bi-list-check me-1"></i> Danh sách thiết bị đã gán câu lệnh (<span id="bt-voice-count">0</span>)</h3>
          <button type="button" class="btn btn-outline-primary btn-sm bg-white" id="bt-voice-json-view-quick"><i class="bi bi-filetype-json"></i> Xem toàn bộ JSON</button>
        </div>
        <div class="table-responsive">
          <table class="table table-bordered table-hover table-striped align-middle mb-0 bg-white" style="--bs-table-border-color:#cfe2ff">
            <thead style="background:#e7f1ff;color:#084298">
              <tr>
                <th>Thiết bị / MAC</th>
                <th>Câu lệnh kết nối</th>
                <th>Câu lệnh ngắt kết nối</th>
                <th style="width:150px">Thao tác</th>
              </tr>
            </thead>
            <tbody id="bt-voice-list-body">
              <tr><td colspan="4" class="text-muted text-center py-3">Đang tải danh sách câu lệnh đã lưu…</td></tr>
            </tbody>
          </table>
        </div>
      </div>
      <div class="rounded p-3" id="bt-voice-backup-section" style="background:#fffbf0;border:1px solid #ffe69c">
        <h3 class="h6 fw-bold mb-1" style="color:#664d03"><i class="bi bi-hdd-stack me-1"></i> Xem dữ liệu JSON, tải lên, sao lưu và khôi phục</h3>
        <p class="small text-muted mb-3">Tệp dữ liệu: <code>resource/bluetooth/voice_commands.json</code>. Giữ tối đa 5 bản sao lưu trong <code>html/Backup_Upgrade/Backup_Bluetooth_Voice</code>. Tự động sao lưu trước khi khôi phục hoặc tải lên tệp mới.</p>
        <div class="d-flex flex-wrap gap-2 mb-3">
          <button type="button" class="btn btn-outline-primary btn-sm bg-white" id="bt-voice-json-view"><i class="bi bi-code-square"></i> Xem JSON đã lưu</button>
          <button type="button" class="btn btn-primary btn-sm" id="bt-voice-json-download"><i class="bi bi-download"></i> Tải xuống JSON</button>
          <button type="button" class="btn btn-success btn-sm" id="bt-voice-backup-create"><i class="bi bi-cloud-arrow-up"></i> Tạo bản sao lưu</button>
          <button type="button" class="btn btn-outline-secondary btn-sm bg-white" id="bt-voice-backup-refresh"><i class="bi bi-arrow-clockwise"></i> Tải lại danh sách</button>
        </div>
        <div class="row g-3">
          <div class="col-12 col-lg-6">
            <div class="rounded p-3 bg-white h-100" style="border:1px solid #f1dca7">
              <label for="bt-voice-backup-select" class="form-label small fw-semibold mb-1" style="color:#664d03">Bản sao lưu trên thiết bị</label>
              <select id="bt-voice-backup-select" class="form-select border-warning mb-2">
                <option value="">-- Chưa có bản sao lưu --</option>
              </select>
              <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-outline-primary btn-sm" id="bt-voice-backup-view"><i class="bi bi-eye"></i> Xem JSON</button>
                <button type="button" class="btn btn-primary btn-sm" id="bt-voice-backup-download"><i class="bi bi-download"></i> Tải xuống</button>
                <button type="button" class="btn btn-warning btn-sm" id="bt-voice-backup-restore"><i class="bi bi-arrow-counterclockwise"></i> Khôi phục bản này</button>
                <button type="button" class="btn btn-outline-danger btn-sm" id="bt-voice-backup-delete"><i class="bi bi-trash"></i> Xóa</button>
              </div>
            </div>
          </div>
          <div class="col-12 col-lg-6">
            <div class="rounded p-3 bg-white h-100" style="border:1px solid #f1dca7">
              <label for="bt-voice-import-file" class="form-label small fw-semibold mb-1" style="color:#664d03">Tải lên file JSON để thay thế / khôi phục (tối đa 80 KB)</label>
              <input type="file" id="bt-voice-import-file" accept=".json,application/json" class="form-control border-warning mb-2">
              <button type="button" class="btn btn-success btn-sm" id="bt-voice-import-btn"><i class="bi bi-upload"></i> Tải lên và khôi phục</button>
            </div>
          </div>
        </div>
      </div>
    </div></div>
    <div class="card"><div class="card-body pt-3">
      <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
        <h2 class="h5 mb-0"><b>Điện thoại, loa và tai nghe — A2DP Sink / Source</b></h2>
        <button type="button" class="btn btn-primary" id="source-devices-scan"><i class="bi bi-search"></i> Quét thiết bị</button>
      </div>
      <p class="small text-muted">Sink: điện thoại gửi nhạc vào VBot. Source: VBot gửi nhạc ra loa/tai nghe. Nút Ngắt nhạc đầu vào chỉ ngắt âm thanh, giữ PAN nếu có. Trạng thái kết nối Bluetooth không đồng nghĩa đang phát nhạc. Quên thiết bị sẽ xóa ghép đôi của cả âm thanh và PAN.</p>
      <p class="small text-muted">Bật chế độ ghép đôi trên loa/tai nghe rồi nhấn Quét thiết bị. Ghép đôi → Kết nối và phát. Tự kết nối chỉ áp dụng cho một thiết bị đã chọn; nhấn Ngắt sẽ tắt tự kết nối để không nối lại ngay. Không tự quét hoặc tự tải lại trang.</p>
      <h3 class="h5 mt-4"><i class="bi bi-phone"></i> Điện thoại → VBot <small class="text-muted">Nhận nhạc</small></h3>
      <div class="table-responsive"><table class="table table-bordered align-middle border-danger" style="--bs-table-border-color:#dc3545"><thead class="table-light"><tr><th class="text-danger border-danger" style="border:2px solid #dc3545">Thiết bị / MAC</th><th class="text-danger border-danger" style="border:2px solid #dc3545">Ghép đôi</th><th class="text-danger border-danger" style="border:2px solid #dc3545">Bluetooth</th><th class="text-danger border-danger" style="border:2px solid #dc3545">Âm thanh</th><th class="text-danger border-danger" style="border:2px solid #dc3545">Thao tác</th></tr></thead><tbody id="source-input-devices"></tbody></table></div>
      <h3 class="h5 mt-4"><i class="bi bi-speaker"></i> VBot → Loa / tai nghe <small class="text-muted">Phát nhạc</small></h3>
      <div class="table-responsive"><table class="table table-bordered align-middle border-danger" style="--bs-table-border-color:#dc3545"><thead class="table-light"><tr><th class="text-danger border-danger" style="border:2px solid #dc3545">Thiết bị / MAC</th><th class="text-danger border-danger" style="border:2px solid #dc3545">Ghép đôi</th><th class="text-danger border-danger" style="border:2px solid #dc3545">Bluetooth</th><th class="text-danger border-danger" style="border:2px solid #dc3545">Âm thanh / Đầu ra</th><th class="text-danger border-danger" style="border:2px solid #dc3545">Tự kết nối</th><th class="text-danger border-danger" style="border:2px solid #dc3545">Thao tác</th></tr></thead><tbody id="source-devices"></tbody></table></div>
      <h3 class="h5 mt-4">Thiết bị chưa rõ chức năng âm thanh</h3>
      <p class="small text-muted">Thiết bị mới tìm thấy qua quét nằm ở đây dù đã công bố chức năng âm thanh. Sau khi ghép đôi hoặc kết nối, thiết bị được đưa vào nhóm nhận/phát phù hợp; thiết bị hỗ trợ hai chiều có thể xuất hiện ở cả hai nhóm. Thiết bị đã ghép đôi nhưng chưa xác định chức năng vẫn ở đây. Các dòng của cùng một thiết bị dùng chung màu nền.</p>
      <div class="table-responsive"><table class="table table-striped table-bordered align-middle border-danger" style="--bs-table-border-color:#dc3545"><thead class="table-light"><tr><th class="text-danger border-danger" style="border:2px solid #dc3545">Thiết bị / MAC</th><th class="text-danger border-danger" style="border:2px solid #dc3545">Ghép đôi</th><th class="text-danger border-danger" style="border:2px solid #dc3545">Bluetooth</th><th class="text-danger border-danger" style="border:2px solid #dc3545">Âm thanh</th><th class="text-danger border-danger" style="border:2px solid #dc3545">Thao tác</th></tr></thead><tbody id="source-other-devices"></tbody></table></div>
    </div></div>
  </section>
</main>
<div class="modal fade" id="bt-voice-json-modal" tabindex="-1" aria-labelledby="bt-voice-json-title" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-scrollable"><div class="modal-content">
    <div class="modal-header">
      <h5 class="modal-title" id="bt-voice-json-title"><i class="bi bi-filetype-json"></i> Xem JSON câu lệnh Bluetooth</h5>
      <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
    </div>
    <div class="modal-body">
      <pre id="bt-voice-json-content" class="bg-light border rounded p-3 mb-0" style="white-space:pre-wrap;overflow-wrap:anywhere;max-height:65vh"></pre>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-outline-primary" id="bt-voice-json-copy"><i class="bi bi-clipboard"></i> Sao chép JSON</button>
      <button type="button" class="btn btn-primary" id="bt-voice-json-modal-download"><i class="bi bi-download"></i> Tải xuống</button>
      <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
    </div>
  </div></div>
</div>
<div class="modal fade" id="bt-key-modal" tabindex="-1" aria-labelledby="bt-key-modal-title" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
  <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
    <form id="bt-key-form">
      <div class="modal-header"><h5 class="modal-title" id="bt-key-modal-title">Học / sửa nút Bluetooth</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button></div>
      <div class="modal-body">
        <p class="small text-muted" id="bt-key-modal-device"></p>
        <p class="small text-muted">Nhấn nút trên thiết bị trong 15 giây. Chỉ học được nút gửi về Pi. Trong lúc học, VBot tạm ngừng hành động nút đã gán; nút trên loa vẫn có thể có tác dụng riêng. Chọn kịch bản đã lưu để thực hiện nhiều bước. VBot cần chạy để thực hiện hành động.</p>
        <div id="bt-key-modal-status" class="small mb-3" role="status"></div>
        <div class="d-flex justify-content-between align-items-center mb-3"><label class="mb-0">Kích hoạt nút</label><div class="form-check form-switch mb-0"><input type="checkbox" class="form-check-input border-success" id="bt-key-enabled" checked></div></div>
        <div class="mb-3"><label class="form-label" for="bt-key-name">Tên nút</label><input class="form-control border-success" id="bt-key-name" maxlength="80" required></div>
        <div class="mb-3"><label class="form-label" for="bt-key-action-trigger">Chức năng</label><select data-searchable-select data-search-container="#bt-key-modal" data-search-placeholder="Tìm chức năng hoặc thao tác..." class="form-select border-success" id="bt-key-action"></select><div id="bt-key-toggle-fallback-wrap" class="mt-2"></div></div>
        <div class="mb-3"><label class="form-label" for="bt-key-code">Mã nút</label><input class="form-control border-danger" id="bt-key-code" readonly placeholder="Đang chờ nhận mã nút"></div>
      </div>
      <div class="modal-footer d-flex flex-wrap justify-content-center align-items-center gap-2"><button type="button" class="btn btn-primary me-auto" id="bt-key-relearn"><i class="bi bi-arrow-repeat"></i> Học lại</button> <button class="btn btn-success" id="bt-key-save" type="submit" disabled>Lưu nút</button> <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button></div>

    </form>
  </div></div>
</div>
<?php include 'html_footer.php'; include 'html_js.php'; ?>
<script>window.vbotSourceCsrf=<?= json_encode($sourceCsrf,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;</script>
<link rel="stylesheet" href="assets/css/searchable-select.css?v=<?php echo $Cache_UI_Ver; ?>-search-menu-4">
<script src="assets/js/searchable-select.js?v=<?php echo $Cache_UI_Ver; ?>-search-menu-4"></script>
<script src="assets/js/bluetooth-source.js?v=<?php echo $Cache_UI_Ver; ?>-voice-7"></script>
<script src="assets/js/bluetooth-keys.js?v=<?php echo $Cache_UI_Ver; ?>-search-menu-5"></script>
<script src="assets/js/page-search-navigation.js?v=<?php echo $Cache_UI_Ver; ?>"></script>
</body></html>
