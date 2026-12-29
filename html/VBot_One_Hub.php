<?php
$VBot_Config_Read_Only=true;
include 'Configuration.php';
if(session_status()!==PHP_SESSION_ACTIVE) session_start();
if (!empty($Config['contact_info']['user_login']['active']) && (empty($_SESSION['user_login']) || (isset($_SESSION['user_login']['login_time']) && time()-$_SESSION['user_login']['login_time']>43200))) {header('Location: Login.php');exit;}
header('Cache-Control: no-store');
?>
<!DOCTYPE html><html lang="vi"><?php include 'html_head.php'; ?><body>
<?php include 'html_header_bar.php';include 'html_sidebar.php'; ?>
<main id="main" class="main">
<div class="pagetitle"><h1>VBot One Hub - USB</h1></div>
<section id="hub" class="section">
<div class="d-flex flex-wrap gap-2 align-items-center mb-3">
<button data-op="status">Kiểm tra USB</button>
<a class="btn btn-outline-success btn-sm m-1" href="FAQ.php#install-vbot-one-hub" target="_blank" rel="noopener"><i class="bi bi-book me-1" aria-hidden="true"></i>Hướng dẫn VBot One Hub - USB</a>
<a class="btn btn-outline-secondary btn-sm m-1" href="https://github.com/marion001/RP2040-VBot-One-Hub-USB" target="_blank" rel="noopener noreferrer"><i class="bi bi-github me-1" aria-hidden="true"></i>VBot One Hub trên GitHub</a>
<div class="form-check form-switch mb-0"><input class="form-check-input border-success" type="checkbox" id="watchHub" checked><label class="form-check-label" for="watchHub">Theo dõi trực tiếp</label></div>
<a href="Config.php">Thiết lập kết nối trong Config</a></div>
<div role="status" class="alert alert-secondary" id="hubMsg">Đang kiểm tra thiết bị…</div>
<div class="row">
<div class="col-xl-6">
<div class="card"><div class="card-body pt-3">
<h2 class="card-title pt-0" id="hubName">Thiết bị</h2><p id="hubId"></p>
<div class="mb-2">
<button type="button" data-op="speaker_left" class="btn btn-outline-primary btn-sm">Thử loa trái</button>
<button type="button" data-op="speaker_right" class="btn btn-outline-primary btn-sm">Thử loa phải</button>
<small>Phát 0,6 giây. Ampli trộn mono có thể phát cả hai kênh.</small></div>
<div class="mb-2"><span id="hubOnline"  class="badge bg-secondary">Đang kết nối</span> <span id="hubUptime"></span></div>
<p id="hubAudio"></p>
<div class="form-check form-switch mb-3">
  <input class="form-check-input border-success" type="checkbox" id="hubMeasure" autocomplete="off" aria-controls="hubMeters">
  <label class="form-check-label" for="hubMeasure">Đo mức mic trái/phải</label>
  <div class="form-text">Hiển thị đỉnh và RMS theo dBFS. Tắt đo vẫn cho phép VBot thu âm.</div>
</div>
<div id="hubMeters" class="row g-2 mb-3" hidden>
<?php foreach (['left'=>'Mic trái','right'=>'Mic phải'] as $ch=>$title): ?>
<div class="col-6"><label for="vu-<?= $ch ?>"><?= $title ?></label>
<output id="level-<?= $ch ?>">—</output>
<meter class="w-100" id="vu-<?= $ch ?>" min="0" max="100" value="0"></meter>
<div class="small text-muted" id="rms-<?= $ch ?>"></div></div>
<?php endforeach; ?>
</div>
<div class="mb-3">
  <div class="d-flex justify-content-between"><strong>Hướng âm thanh</strong><output id="hubDirection"></output></div>
  <div class="position-relative border rounded bg-light my-1" style="height:12px">
    <span id="hubPointer" hidden class="position-absolute bg-primary rounded-circle top-50 translate-middle" style="height:16px;width:16px"></span>
  </div>
  <div class="d-flex justify-content-between small"><span>−90°</span><span>0°</span><span>+90°</span></div>
  <div class="form-text">USB stereo cố định. Để chỉ hướng, cần hai mic, chọn Hub làm nguồn thu và bật xử lý hai mic trong Config. Hai mic không phân biệt được trước và sau.</div>
</div>
<div id="hubPipeline" class="small mb-2"></div>
<details class="border rounded p-3 mb-3">
  <summary class="fw-bold">Hiệu chuẩn hai mic INMP441</summary>
  <p class="small my-2">Bật thu stereo từ Hub trong VBot, tắt nhạc và đặt loa cố định. Giữ yên lặng trong 5 mẫu đầu. Khi được nhắc, nói liên tục từ chính giữa, cách đều hai mic. Giữ trang này mở trong lúc đo.</p>
  <label class="form-check mb-2"><input type="checkbox" class="form-check-input" id="hubAutoTrim"> Tự điền gain sau khi đo đạt yêu cầu</label>
  <div class="form-text mb-2">Chỉ giảm kênh lớn hơn, tối đa 6 dB mỗi lượt. Kiểm tra và nhấn Lưu để ghi vào bo.</div>
  <button type="button" id="hubCalibrate" class="btn btn-sm btn-outline-primary">Bắt đầu đo</button>
  <div id="hubCalResult" class="mt-2 small" role="status" aria-live="polite"></div>
  <p class="form-text mb-0">Chỉ dùng số đo RMS, không lưu giọng nói. Kết quả là gợi ý, không tự ghi gain vào bo. Khoảng cách giữa hai lỗ mic và chiều trái/phải được đặt ở Config → 2 Micro.</p>
</details>
<div id="hubKeys" class="d-flex flex-wrap gap-2 mb-2"></div>
<p id="hubButton"></p>
<p id="irMonitor" role="status"></p>
<div id="hubResources" class="small text-muted mb-2" hidden></div>
<h2 class="card-title pb-1">Tình trạng hoạt động VBot One Hub - USB</h2>
<div class="d-flex flex-wrap gap-2 mb-2">
  <span id="hubStream" class="badge bg-secondary">Đang kết nối</span>
  <span id="hubLatency" class="badge bg-secondary"></span>
</div>
<div class="small mb-2" id="hubTransport"></div>
<button type="button" id="hubDiagnostic" class="btn btn-outline-secondary btn-sm mb-2" disabled>Tải báo cáo chẩn đoán</button>
<div id="hubHealth" class="small mb-2"></div>
<div id="hubFaults" class="small mb-2" aria-live="polite"></div>
<button type="button" id="hubResetCounters" data-op="reset_counters" class="btn btn-outline-warning btn-sm mb-2" disabled>Đặt lại bộ đếm lỗi</button>
<div class="form-text mb-2">Từ RC11.5. Chỉ xóa bộ đếm lỗi trên bo, giữ cấu hình, số lệnh IR và lịch sử kết nối trên máy chủ.</div>
<details><summary>Thông tin bo và bộ đếm lỗi</summary><pre id="hubStatus" style="max-height:20rem"></pre></details>
</div></div>
<div class="card"><div class="card-body pt-3">
<h2 class="card-title pt-0">Âm thanh tạm thời</h2>
<div class="row mb-3" id="gainRow">
  <label class="col-sm-3 col-form-label" for="gain">Gain cả hai mic (dB)</label>
  <div class="col-sm-9"><div class="input-group"><input class="form-control border-success" type="number" min="-12" max="24" id="gain" value="0"><button class="btn btn-outline-primary" data-op="gain">Đặt gain</button></div><div class="form-text">Từ −12 đến 24 dB</div></div>
</div>
<p id="hubAudioState" class="small"></p>
<div class="row mb-3" id="mixerRow" hidden>
  <label class="col-sm-3 col-form-label" for="hubMixer">ALSA Mixer (%)</label>
  <div class="col-sm-9"><div class="input-group"><input class="form-control border-success" type="number" min="0" max="100" id="hubMixer"><button class="btn btn-outline-primary" data-op="mixer">Đặt âm lượng ALSA</button></div>
  <div class="form-text">Áp dụng cho đường loa Hub qua ALSA. Âm lượng trên bo là một mức riêng.</div></div>
</div>
<div class="row mb-3" id="volumeRow">
  <label class="col-sm-3 col-form-label" for="volume">Loa trên bo (%)</label>
  <div class="col-sm-9"><div class="input-group"><input class="form-control border-success" type="number" min="0" max="100" id="volume" value="50"><button class="btn btn-outline-primary" data-op="volume">Đặt âm lượng</button></div></div>
</div>
<button data-op="mic_mute" data-value="1">Tắt mic</button><button data-op="mic_mute" data-value="0">Bật mic</button>
<button data-op="speaker_mute" data-value="1">Tắt loa</button><button data-op="speaker_mute" data-value="0">Bật loa</button>
</div></div>
<div class="card"><div class="card-body pt-3">
<h2 class="card-title pt-0">Thử LED</h2>
<canvas id="ring" style="width:100%;max-width:250px" class="d-block mx-auto" width="500" height="500" aria-label="Khung màu vòng LED trên bo"></canvas>
<div class="row mb-3" id="hubTargetRow">
  <label class="col-sm-3 col-form-label" for="hubTarget">Đầu LED</label>
  <div class="col-sm-9"><select class="form-select border-success" id="hubTarget"><option value="external">Vòng GP19</option><option value="onboard">LED trên bo GP23</option></select></div>
</div>
<div class="row mb-3" id="hubEffectRow">
  <label class="col-sm-3 col-form-label" for="hubEffect">Hiệu ứng</label>
  <div class="col-sm-9"><select class="form-select border-success" id="hubEffect">
    <option value="rgb">Màu RGB</option>
    <option value="pixel">Từng bóng GP19</option>
    <option value="rainbow">Cầu vồng</option>
    <option value="split">Chia đôi vòng LED</option>
    <option value="mic_vu">Theo âm lượng mic</option>
    <option value="auto">Tự động</option>
    <option value="off">Tắt LED</option>
  </select></div>
</div>
<div class="row mb-3" id="hubColorRow">
  <label class="col-sm-3 col-form-label" for="hubColor">Màu LED</label>
  <div class="col-sm-9"><input class="form-control form-control-color border-success" type="color" id="hubColor" value="#0088ff" aria-describedby="hubColorHelp"><div class="form-text" id="hubColorHelp">Kéo để thử màu trực tiếp, tối đa một lần mỗi giây.</div></div>
</div>
<div class="row mb-3" id="hubBrightnessRow">
  <label class="col-sm-3 col-form-label" for="hubBrightness">Độ sáng (%)</label>
  <div class="col-sm-9"><input class="form-control border-success" type="number" id="hubBrightness" min="0" max="100" value="20"></div>
</div>
<div class="row mb-3" id="hubIndexRow">
  <label class="col-sm-3 col-form-label" for="hubIndex">Bóng GP19</label>
  <div class="col-sm-9"><input class="form-control border-success" type="number" id="hubIndex" min="0" max="99" value="0"><div class="form-text">Bóng đầu tiên có số 0.</div></div>
</div>
<div class="mt-2">
<button type="button" data-op="led">Áp dụng</button>
<button type="button" data-op="led" data-effect="off" class="btn btn-danger btn-sm m-1"><i class="bi bi-power"></i> Tắt LED</button>
<button type="button" data-op="led" data-effect="auto">Về tự động</button>
</div>
<p class="small text-muted mb-1">Áp dụng cho GP19 hoặc GP23 đang chọn. Nếu VBot đang điều khiển LED, hiệu ứng có thể chạy lại sau khoảng 3 giây.</p>
<div id="hubLedResult" role="status" class="small"></div></div></div>
</div>
<div class="col-xl-6">
<div class="card"><div class="card-body pt-3"><h2 class="card-title pt-0">Cấu hình trên bo</h2>
<p>Dừng luồng thu và phát trước khi ghi. Sao lưu trước khi thay đổi chân GPIO.</p>
<div id="hubFields" class="mb-2"></div>
<label for="hubFile" class="form-label">Khôi phục từ Config.json</label>
<input id="hubFile" class="form-control mb-2" type="file" accept=".json,application/json">
<p class="small">Đọc từ bo trước khi nhập bản sao. Kiểm tra các giá trị, sau đó chọn Lưu vào bo.</p>
<div id="hubValidation" role="alert" class="text-danger mb-2"></div>
<label for="hubConfig" class="form-label">Config.json</label>
<textarea class="form-control border-success font-monospace mb-2" rows="12" id="hubConfig" aria-label="Config.json"></textarea>
<button data-op="config">Đọc từ bo</button><button data-op="backup">Tải bản sao</button><button data-op="save">Lưu vào bo</button><button data-op="reset">Khôi phục mặc định</button>
</div></div>
<div class="card"><div class="card-body pt-3"><h2 class="card-title pt-0">IR 38 kHz</h2><a href="VBot_One_Hub_IR.php">Học, phát và quản lý lệnh IR</a>
<textarea id="hubIR" rows="3" class="form-control border-success font-monospace my-2" aria-label="Xung IR"></textarea>
<button data-op="learn">Học lệnh trong 15 giây</button><button data-op="send">Phát lại một lần</button></div></div>
<div class="card"><div class="card-body pt-3"><h2 class="card-title pt-0">Firmware</h2>
<p id="hubVersion" class="small"></p>
<button type="button" class="btn btn-outline-primary btn-sm mb-3" id="hubCompare">So sánh với firmware đi kèm VBot</button>
<p class="small">So sánh bản trên bo với <a href="https://github.com/marion001/RP2040-VBot-One-Hub-USB/releases/latest" target="_blank" rel="noopener">firmware VBot One Hub trên GitHub</a>. Bạn có thể xem phiên bản khi chưa có khóa. Nút nạp chỉ bật sau khi xác minh chữ ký và tệp UF2, kể cả khi nạp lại cùng phiên bản.</p>
<p class="small">Nạp thủ công bằng BOOTSEL? Xem <a class="" href="https://github.com/marion001/RP2040-VBot-One-Hub-USB" target="_blank" rel="noopener noreferrer"><i class="bi bi-github me-1" aria-hidden="true"></i>firmware và sơ đồ đấu nối RP2040</a>.</p>
<button data-op="check_release">Kiểm tra firmware trên GitHub</button>
<pre id="hubRelease" style="white-space:pre-wrap;overflow-wrap:anywhere"></pre>
<button data-op="install_release" id="hubInstall" disabled>Nạp bản đã kiểm tra</button>
<p class="small">Cần khóa công khai đã cài trên Raspberry Pi hoặc Armbian và quyền gắn ổ USB. Tải bản sao cấu hình trước. Không ngắt nguồn trong khi nạp.</p>
<p class="text-break">BOOTSEL ngắt âm thanh USB. Khi ổ RPI-RP2 xuất hiện trên máy đang cắm bo, chép VBot_Assistant_One_Hub.uf2 vào ổ đó.</p>
<button data-op="restart">Khởi động lại bo</button><button data-op="bootloader">Vào BOOTSEL</button>
</div></div></div></div></section></main>
<?php include 'html_footer.php';include 'html_js.php'; ?>
<script src="assets/js/one-hub.js?v=34"></script></body></html>
