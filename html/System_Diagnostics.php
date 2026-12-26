<?php
#Code By: Vũ Tuyển
#Designed by: BootstrapMade
#GitHub VBot: https://github.com/marion001/VBot_Offline.git
#Facebook Group: https://www.facebook.com/groups/1148385343358824
#Facebook: https://www.facebook.com/TWFyaW9uMDAx
#Email: VBot.Assistant@gmail.com

$VBot_Config_Read_Only = true;
include 'Configuration.php';
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (!empty($Config['contact_info']['user_login']['active'])) {
  if (!isset($_SESSION['user_login']) || (isset($_SESSION['user_login']['login_time']) && time() - $_SESSION['user_login']['login_time'] > 43200)) {
    session_unset(); session_destroy(); header('Location: Login.php'); exit;
  }
  $_SESSION['user_login']['login_time'] = time();
}
require __DIR__.'/includes/SystemChecks.php';
header('Cache-Control: no-store');
$operation = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' ? ($_POST['operation'] ?? '') : '';
if ($operation === 'repair_dirs') {
    // Configuration.php enforces the session CSRF token for all POST requests.
    $_SESSION['diagnostic_created'] = vbotRepairDiagnosticDirs(dirname(__DIR__));
    session_write_close();
    header('Location: System_Diagnostics.php', true, 303);
    exit;
}
if (!in_array($operation, ['', 'pip'], true)) { http_response_code(400); exit; }
$created = $_SESSION['diagnostic_created'] ?? null;
unset($_SESSION['diagnostic_created']);
if (empty($_SESSION['vbot_csrf_token'])) $_SESSION['vbot_csrf_token'] = bin2hex(random_bytes(32));
$diagnosticToken = $_SESSION['vbot_csrf_token'];
$snapshot = $_SESSION['vbot_diagnostic_snapshot'] ?? null;
session_write_close();
$inventory = $operation === 'pip' ? vbotDiagnosticPipList((int)$ssh_port, $ssh_user, $ssh_password) : null;
$checks = isset($_GET['report']) && is_array($snapshot) ? $snapshot : vbotSystemChecks(dirname(__DIR__), $inventory);
if ($operation === 'pip') {
    $checks[] = ['name'=>'Kiểm tra pip qua SSH nội bộ', 'value'=>$inventory === null ?
        'Không lấy được danh sách. Kiểm tra SSH và tài khoản VBot.' : 'Đã nhận danh sách từ tài khoản VBot',
        'ok'=>$inventory !== null];
}
$failed = count(array_filter($checks, static function ($row) { return $row['ok'] === false; }));
if (isset($_GET['report'])) {
    header('Content-Type: application/json');
    header('Content-Disposition: attachment; filename="vbot-system.json"');
    echo json_encode($checks, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
session_start();
$_SESSION['vbot_diagnostic_snapshot'] = $checks;
$history = $_SESSION['vbot_diagnostic_history'] ?? [];
array_unshift($history, ['time'=>date('H:i:s d/m/Y'), 'failed'=>array_column(array_filter(
    $checks, static function ($row) { return $row['ok'] === false; }), 'name')]);
$history = $_SESSION['vbot_diagnostic_history'] = array_slice($history, 0, 10);
session_write_close();
?>
<!DOCTYPE html><html lang="vi">
<?php include 'html_head.php'; ?>
<body>
<?php include 'html_header_bar.php'; include 'html_sidebar.php'; ?>
<main id="main" class="main">
  <div class="card"><div class="card-body">
    <h5 class="card-title">Chẩn đoán hệ thống</h5>
    <details class="mb-3"><summary>Lịch sử 10 lần kiểm tra gần nhất trong phiên</summary>
      <ul class="mt-2"><?php foreach ($history as $entry): ?>
        <li><?=htmlspecialchars($entry['time'].' · '.(implode(', ', $entry['failed']) ?: 'Không phát hiện lỗi'), ENT_QUOTES, 'UTF-8')?></li>
      <?php endforeach; ?></ul>
    </details>
    <details class="mb-3"><summary>Khôi phục dịch vụ âm thanh bị lỗi qua SSH</summary>
      <p>Chạy từ thư mục VBot sau khi kiểm tra nguyên nhân. Công cụ chỉ thử khởi động một lần với dịch vụ Hub, Multiroom, AirPlay hoặc BlueALSA đang bật tự khởi động và có trạng thái failed.</p>
      <code>sudo python3 -I -S resource/tools/system_diagnostics.py --recover-failed</code>
    </details>
    <p><?=count($checks)?> mục đã kiểm tra · <strong><?=$failed?> mục cần xem lại</strong>. Thiết bị và dịch vụ tùy chọn có thể đang tắt.</p>
    <?php if ($created !== null): ?>
      <div class="alert alert-info">Đã tạo <?=count($created)?> thư mục. Xem các mục quyền ghi bên dưới để kiểm tra lại.</div>
    <?php endif; ?>
    <a class="btn btn-primary mb-2" href="System_Diagnostics.php">Kiểm tra lại</a>
    <a class="btn btn-outline-primary mb-2" href="?report=1">Xuất báo cáo JSON gần nhất</a>
    <a class="btn btn-outline-secondary mb-2" href="Runtime_Diagnostics.php">Chẩn đoán Runtime</a>
    <a class="btn btn-outline-secondary mb-2" href="Lib_pip.php">Đối chiếu thư viện pip</a>
    <form method="post" action="System_Diagnostics.php" class="mb-3" onsubmit="loading('show')">
      <input type="hidden" name="csrf_token" value="<?=htmlspecialchars($diagnosticToken, ENT_QUOTES, 'UTF-8')?>">
      <button class="btn btn-primary" type="submit" name="operation" value="pip">Kiểm tra pip bằng tài khoản VBot</button>
      <button class="btn btn-outline-warning" type="submit" name="operation" value="repair_dirs">Tự sửa thư mục thiếu</button>
      <div class="form-text">Chỉ tạo thư mục cache, dữ liệu WebUI, dữ liệu quét và Home Assistant nếu còn thiếu. Giữ nguyên tệp, quyền hiện có và cấu hình.</div>
    </form>
    <p class="small">Bảng dùng Python hệ thống và thông tin gói mà Apache đọc được. Nếu dùng môi trường riêng, hãy đối chiếu tại Lib_pip.php. Kiểm tra ALSA và ABI không mở mic, loa hoặc nạp module.</p>
    <label class="mb-3"><input type="checkbox" id="diagnosticIssues"> Chỉ hiện mục cần xem lại</label>
    <div class="table-responsive"><table class="table table-striped">
    <thead><tr><th>Hạng mục</th><th>Kết quả</th></tr></thead><tbody>
    <?php foreach ($checks as $row): ?>
      <tr data-issue="<?= $row['ok']===false ? '1' : '0' ?>"><th scope="row"><?=htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8')?></th>
      <td class="text-break <?= $row['ok']===null ? '' : ($row['ok'] ? 'text-success' : 'text-danger') ?>">
        <?=htmlspecialchars($row['value'], ENT_QUOTES, 'UTF-8')?></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
  </div></div>
</main>
<script>
document.getElementById('diagnosticIssues').addEventListener('change', function () {
  document.querySelectorAll('main tr[data-issue="0"]').forEach(row => { row.hidden = this.checked; });
});
</script>
<?php include 'html_footer.php'; include 'html_js.php'; ?>
</body></html>
