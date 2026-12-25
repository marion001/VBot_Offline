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
  if (!isset($_SESSION['user_login']) || (isset($_SESSION['user_login']['login_time']) && time() - $_SESSION['user_login']['login_time'] > 43200)) {
    session_unset(); session_destroy(); header('Location: Login.php'); exit;
  }
  $_SESSION['user_login']['login_time'] = time();
}
require __DIR__.'/includes/SystemChecks.php';
$checks = vbotSystemChecks(dirname(__DIR__));
if (isset($_GET['report'])) {
    header('Content-Type: application/json');
    header('Content-Disposition: attachment; filename="vbot-system.json"');
    header('Cache-Control: no-store');
    echo json_encode($checks, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}
?>
<!DOCTYPE html><html lang="vi">
<?php include 'html_head.php'; ?>
<body>
<?php include 'html_header_bar.php'; include 'html_sidebar.php'; ?>
<main id="main" class="main">
  <div class="card"><div class="card-body">
    <h5 class="card-title">Chẩn đoán hệ thống</h5>
    <p>Kết quả tại thời điểm mở trang. Thiết bị và dịch vụ tùy chọn có thể đang tắt.</p>
    <a class="btn btn-primary mb-2" href="System_Diagnostics.php">Kiểm tra lại</a>
    <a class="btn btn-outline-primary mb-2" href="?report=1">Xuất báo cáo JSON</a>
    <a class="btn btn-outline-secondary mb-2" href="Runtime_Diagnostics.php">Chẩn đoán Runtime</a>
    <div class="table-responsive"><table class="table table-striped">
    <thead><tr><th>Hạng mục</th><th>Kết quả</th></tr></thead><tbody>
    <?php foreach ($checks as $row): ?>
      <tr><th scope="row"><?=htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8')?></th>
      <td class="<?= $row['ok']===null ? '' : ($row['ok'] ? 'text-success' : 'text-danger') ?>">
        <?=htmlspecialchars($row['value'], ENT_QUOTES, 'UTF-8')?></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
  </div></div>
</main>
<?php include 'html_footer.php'; include 'html_js.php'; ?>
</body></html>
