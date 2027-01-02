<?php
#Code By: Vũ Tuyển
#Designed by: BootstrapMade
#GitHub VBot: https://github.com/marion001/VBot_Offline.git
#Facebook Group: https://www.facebook.com/groups/1148385343358824
#Facebook: https://www.facebook.com/TWFyaW9uMDAx
#Email: VBot.Assistant@gmail.com

$clientLogRequest = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['vbot_client_error']);
if ($clientLogRequest && !defined('VBOT_JSON_API')) define('VBOT_JSON_API', true);
include 'Configuration.php';
require_once __DIR__.'/includes/Client_Data_Helpers.php';
$vbotClientDataPath = vbotClientDataFilePath($Config, $directory_path);
?>

<?php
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
// Configuration.php validates the POST CSRF token and selects Vbot_error.log.
if ($clientLogRequest) {
    if (!empty($Config['contact_info']['user_login']['active']) && !vbotWebSessionValid()) {
        http_response_code(401);
        exit;
    }
    $operation = $_POST['vbot_client_error'];
    $reason = $_POST['reason'] ?? '';
    $allowed = ['version','scan','load','save','refresh','ping','details','delete','firmware','littlefs','javascript','stream','control','auto_resume','weekly','queue','intercom','group','room'];
    $messages = [
        'html'=>'Nhận HTML thay vì JSON (Unexpected token <)',
        'json'=>'Dữ liệu JSON không hợp lệ', 'url'=>'URL phiên bản không hợp lệ',
        'missing'=>'Version.json thiếu build_date', 'limit'=>'GitHub giới hạn lượt kiểm tra',
        'timeout'=>'Hết thời gian chờ', 'network'=>'Lỗi kết nối mạng',
        'http'=>'Phản hồi HTTP lỗi', 'rejected'=>'Thao tác không thành công',
        'offline'=>'Thiết bị ngoại tuyến', 'runtime'=>'Lỗi JavaScript chưa xử lý',
        'promise'=>'Tác vụ bất đồng bộ thất bại'
    ];
    if (!in_array($operation, $allowed, true) || !is_string($reason) || !isset($messages[$reason])) {
        http_response_code(400);
        exit;
    }
    $ip = filter_var($_POST['ip'] ?? '', FILTER_VALIDATE_IP) ?: '-';
    $status = filter_var($_POST['status'] ?? '', FILTER_VALIDATE_INT, ['options'=>['min_range'=>100,'max_range'=>599]]);
    $line = filter_var($_POST['line'] ?? '', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>999999]]);
    $entry = '[VBot_Client.php] ['.$operation.'] IP='.$ip.($status ? ' HTTP='.$status : '')
        .($line ? ' line='.$line : '').' '.$messages[$reason];
    error_log($entry);
    http_response_code(204);
    exit;
}
?>

<!DOCTYPE html>
<html lang="vi">
<?php include 'html_head.php'; ?>
<link rel="stylesheet" href="assets/vendor/prism/prism-tomorrow.min.css?v=<?php echo $Cache_UI_Ver; ?>">
<style>
    #vbot_Client_Scan_devices {
        width: 100%;
        overflow-x: auto;
    }

    .modal-xl {
        max-width: 90%;
    }

    .modal-lg {
        max-width: 70%;
    }

    .fullscreen-toggle,
    .refresh-btn {
        cursor: pointer;
        margin-right: 10px;
    }

    .latest-version {
        background-color: green;
        color: white;
        padding: 3px 8px;
        border-radius: 4px;
        font-weight: bold;
        font-size: 12px;
    }

    .update-link {
        background-color: #ff9800;
        color: white;
        padding: 3px 8px;
        border-radius: 4px;
        font-weight: bold;
        font-size: 12px;
        display: inline-block;
        word-break: break-word;
        white-space: normal;
        text-align: center;
    }

    .update-link_upgrade {
        background-color: #8e30c9;
        color: white;
        padding: 3px 8px;
        border-radius: 4px;
        font-weight: bold;
        font-size: 12px;
        display: inline-block;
        word-break: break-word;
        white-space: normal;
        text-align: center;
    }

    .status-dot {
        display: inline-block;
        width: 12px;
        height: 12px;
        border-radius: 50%;
        margin-right: 5px;
        vertical-align: middle;
    }

    .online {
        background-color: #28a745;
    }

    .offline {
        background-color: #dc3545;
    }

    .client_music_player {
        max-height: 200px;
        overflow-y: auto;
    }

    .vbot-client-toolbar {
        position: sticky;
        top: 64px;
        z-index: 900;
        padding: .75rem;
        margin-bottom: 1rem;
        border: 1px solid rgba(13, 110, 253, .22);
        border-radius: .75rem;
        background: rgba(244, 248, 255, .96);
        box-shadow: 0 .25rem .75rem rgba(18, 38, 63, .08);
        backdrop-filter: blur(6px);
    }

    .vbot-client-search-hidden {
        display: none !important;
    }

    #vbot-client-empty-filter {
        display: none;
    }

    @media (max-width: 991.98px) {
        .vbot-client-toolbar {
            top: 60px;
        }

        .modal-xl,
        .modal-lg {
            max-width: calc(100vw - 1rem);
            margin-left: auto;
            margin-right: auto;
        }
    }
</style>

<body>
    <?php include 'html_header_bar.php'; ?>
    <?php include 'html_sidebar.php'; ?>
    <main id="main" class="main">
        <div class="pagetitle">
            <h1>VBot Client Management <a title="Truy Cập" href="https://github.com/marion001/VBot_Client_Offline" target="_blank"><i class="bi bi-github"></i></a></h1>
            <nav>
                <ol class="breadcrumb">
                    <li class="breadcrumb-item" onclick="loading('show')"><a href="index.php">Trang Chủ</a></li>
                    <li class="breadcrumb-item">VBot Client</li>
                    | Trạng Thái Kích Hoạt VBot Server: <?php echo $Config['api']['streaming_server']['active'] ? '<p class="text-success" title="VBot Server đang được kích hoạt"> Đang Bật</p>' : '<p class="text-danger" title="VBot Server không được kích hoạt"> Đang Tắt</p>'; ?>
                </ol>
            </nav>
        </div>

        <section class="card"><div class="card-body">
          <h5 class="card-title">Điều khiển loa đang kết nối</h5>
          <div class="d-flex gap-2 flex-wrap mb-2">
            <select class="form-select w-auto mw-100" aria-label="Loa WebSocket" id="scTarget"></select>
            <button type="button" class="btn btn-outline-primary" id="scRefresh">Làm mới</button>
          </div>
          <div class="form-text mb-2">Kéo nút Chọn loa từ loa đang phát sang loa rảnh để chuyển nhạc. Trên điện thoại, chọn loa nguồn rồi nhấn Chuyển nhạc tới đây.</div>
          <div class="d-flex flex-wrap gap-2 mb-3"><span class="badge bg-primary p-2" id="scCounts"></span><a href="Runtime_Diagnostics.php" class="btn btn-outline-secondary btn-sm">Thời gian STT, AI và TTS</a></div>
          <details class="mb-3"><summary>Lệnh giọng nói có điều kiện</summary>
            <ul><li>Nếu loa Khu Bếp đang rảnh thì mở nhạc bolero.</li><li>Nếu loa Khu Bếp đang phát nhạc thì tạm dừng.</li><li>Nếu loa Khu Bếp đang phát nhạc thì dừng nhạc.</li></ul>
            <p class="form-text">Thay Khu Bếp bằng tên loa hoặc nhóm. Với nhóm, mọi loa phải thỏa điều kiện.</p></details>
          <details class="mb-3"><summary>Hoạt động gần đây của các loa</summary><ul id="scTimeline" class="small mt-2"></ul></details>
          <div class="row g-2 mb-3" id="scCards"></div>
          <p id="scState" role="status"></p>
          <div class="mb-3 text-break" id="scPlaying" aria-live="off"></div>
          <div class="border rounded p-3 mb-3" id="scRooms" data-rooms="<?= htmlspecialchars(json_encode((object)($Config['speaker_rooms']??[])),ENT_QUOTES,'UTF-8') ?>" data-groups="<?= htmlspecialchars(json_encode((object)($Config['speaker_groups']??[])),ENT_QUOTES,'UTF-8') ?>">
            <h6>Điều khiển theo phòng và nhóm</h6>
            <label for="scRoom">Nơi nhận</label>
            <select id="scRoom" class="form-select my-2"></select>
            <div class="d-flex flex-wrap align-items-center gap-2">
              <label for="scLevel">Âm lượng</label>
              <input class="form-range w-50" type="range" id="scLevel" min="0" max="100" value="30">
              <button class="btn btn-outline-primary" type="button" id="scSetRoom">Đặt 30%</button>
            </div>
            <label for="scAnnouncement">Thông báo bằng giọng nói</label>
            <textarea class="form-control my-2" maxlength="400" rows="2" id="scAnnouncement"></textarea>
            <button class="btn btn-primary" type="button" id="scSay">Gửi thông báo</button>
            <div id="scNotice" role="status" class="mt-2 text-break"></div>
          </div>
          <details class="mb-3"><summary>Điều khiển loa theo phòng bằng giọng nói</summary>
            <ul class="mt-2">
              <li>Mở nhạc bolero trên nhóm loa tầng một.</li>
              <li>Đặt âm lượng tất cả các loa 30 phần trăm.</li>
              <li>Chuyển nhạc từ loa bếp sang loa phòng ngủ.</li>
              <li>Loa nào đang phát nhạc?</li>
              <li>Tắt nhạc tầng một.</li>
              <li>Thông báo riêng cho phòng ngủ đến giờ đi học.</li>
              <li>Đặt âm lượng tất cả các loa bằng 40%.</li>
              <li>Thông báo toàn nhà Mời mọi người ăn cơm.</li>
              <li>Phát nhạc đang nghe trên nhóm Multiroom phòng khách.</li>
            </ul>
            <p>“Toàn nhà” gồm các client WebSocket đang kết nối. Loa hỗ trợ trộn thông báo vẫn phát nhạc nền. Loa bận hoặc đang phát nhạc mà thiếu tính năng này sẽ được bỏ qua. Multiroom Linux dùng tên nhóm riêng.</p>
            <a href="FAQ.php#faq-client-groups">Hướng dẫn sử dụng</a> · <a href="Config.php#speaker-groups-settings">Cấu hình phòng và nhóm loa</a>
          </details>
          <div class="border rounded p-3 mb-3">
            <h6>Hẹn giờ cho phòng hoặc nhóm đã chọn</h6>
            <div class="row g-2 mb-2"><div class="col-12 col-sm-4"><div class="input-group"><input type="number" id="scMinutes" class="form-control" min="1" max="1440" value="30" aria-label="Số phút"><span class="input-group-text">phút</span></div></div>
            <div class="col-12 col-sm-8"><input id="scLaterSong" maxlength="160" class="form-control" placeholder="Tên bài, đài hoặc lời nhắc" aria-label="Nội dung báo thức"></div></div>
            <label class="mb-2"><input type="checkbox" id="scFade"> Giảm dần âm lượng trong 30 giây cuối trước khi dừng</label>
            <div class="d-grid d-sm-flex flex-wrap gap-2" id="scSchedule">
              <button type="button" data-op="schedule_play" class="btn btn-sm btn-primary">Hẹn phát</button>
              <button type="button" data-op="sleep" class="btn btn-sm btn-outline-primary">Hẹn dừng</button>
              <button type="button" data-op="cancel_play" class="btn btn-sm btn-outline-secondary">Hủy phát</button>
              <button type="button" data-op="cancel_sleep" class="btn btn-sm btn-outline-secondary">Hủy dừng</button>
            </div>
            <div class="form-text">Mỗi loa giữ một lịch phát và một lịch dừng. Ngắt kết nối hoặc khởi động lại sẽ xóa lịch.</div>
            <details class="my-3">
              <summary>Báo thức và lịch phát hằng tuần</summary>
              <p class="form-text">Chọn nơi nhận và tên bài ở trên. Mỗi nơi nhận có một lịch tuần theo giờ loa chủ. Lịch được lưu sau khi khởi động lại. Nếu loa bận hoặc mất kết nối, VBot bỏ qua lượt đó.</p>
              <label for="scAlarmMode">Nguồn báo thức</label>
              <select id="scAlarmMode" class="form-select"><option value="music">Nhạc</option><option value="radio">Radio</option><option value="tts">Đọc lời nhắc (TTS)</option></select>
              <p class="form-text">Nhập tên bài, tên đài hoặc lời nhắc vào ô nội dung. Trong 10 phút sau khi phát, nói “Hoãn báo thức loa Khu Bếp 5 phút”. Dùng đúng tên nơi nhận.</p>
              <div class="d-flex gap-3 flex-wrap my-2">
                <?php foreach (['T2','T3','T4','T5','T6','T7','CN'] as $weekday=>$dayLabel): ?>
                  <label><input type="checkbox" class="sc-day" value="<?= $weekday ?>"> <?= $dayLabel ?></label>
                <?php endforeach; ?>
              </div>
              <label class="form-label">Âm lượng lịch (%) <input type="number" id="scAlarmVolume" class="form-control" min="0" max="100" placeholder="Giữ nguyên"></label>
              <div class="input-group"><input type="time" class="form-control" id="scAt" value="07:00" aria-label="Giờ phát"><button type="button" class="btn btn-primary" id="scWeekly">Lưu lịch tuần</button></div>
              <ul class="list-group mt-2" id="scWeeklyList"></ul>
            </details>
            <div role="status" id="scTimerNotice"></div>
            <h6 class="mt-3">Lịch đang chờ trên các loa</h6>
            <ul id="scUpcoming" class="list-group list-group-flush small text-break"></ul>
          </div>
          <details class="border rounded p-3 my-3">
            <summary class="fw-bold text-primary"><i class="bi bi-telephone"></i> Liên phòng (Beta)</summary>
            <p class="mt-2">Chọn loa Client ở trên và loa thứ hai bên dưới. Dừng nhạc, bật phát PCM trên Client và báo cho cả hai phòng trước khi mở phiên.</p>
            <div class="d-flex flex-wrap gap-2">
              <select class="form-select w-auto" id="scPeer" aria-label="Loa thứ hai"></select>
              <button type="button" id="scCall" class="btn btn-success">Mở phiên 2 phút</button>
              <button type="button" id="scHang" class="btn btn-outline-danger">Kết thúc</button>
            </div>
            <div class="my-2 fw-bold" role="status" id="scLine"></div>
            <div id="scIncoming" hidden><button type="button" class="btn btn-success" id="scAccept">Nhận cuộc gọi</button> <button type="button" class="btn btn-outline-danger" id="scReject">Từ chối</button></div>
            <p class="form-text">Nói “Gọi loa Khu Bếp”, “Gọi phòng ngủ” hoặc “Gọi loa chủ”. Trong 25 giây, loa đích có thể trả lời “Nhận cuộc gọi” hoặc “Từ chối cuộc gọi”. Trên Client đã cập nhật, nhấn ngắn nút đánh thức để nhận hoặc giữ để từ chối.</p>
            <details><summary>Lịch sử 30 cuộc gần nhất</summary><ol id="scCallLog"></ol></details>
            <div class="form-text">Đánh thức VBot tại loa muốn nói, ra lệnh “Nói liên phòng”, đợi nhận dạng xong rồi nói tối đa 6 giây. Bên kia làm tương tự để trả lời. Dùng “Kết thúc liên phòng” hoặc nút Kết thúc để ngắt.</div>
            <div class="text-danger" role="alert" id="scCallError"></div>
          </details>
          <fieldset id="scControls" disabled>
            <div class="d-flex align-items-center gap-2 flex-wrap mb-3">
              <label for="scVolume">Âm lượng</label>
              <input class="form-range w-50" id="scVolume" type="range" min="0" max="100">
              <button type="button" class="btn btn-outline-primary" id="scApply">Đặt</button>
            </div>
            <fieldset id="scMedia" disabled>
              <div class="input-group mb-2"><input class="form-control" id="scSong" maxlength="160" placeholder="Tên bài hát" aria-label="Tên bài hát">
              <button type="button" class="btn btn-primary" data-sc="play">Phát</button></div>
              <div class="d-flex gap-2 flex-wrap">
                <button type="button" class="btn btn-outline-primary" data-sc="pause">Tạm dừng</button>
                <button type="button" class="btn btn-outline-primary" data-sc="resume">Phát tiếp</button>
                <button type="button" class="btn btn-outline-danger" data-sc="stop">Dừng</button>
              </div>
              <details class="mt-3"><summary>Hàng đợi của loa đang chọn</summary>
                <p class="form-text">Nhập tên bài ở trên. Tối đa 50 bài, lưu theo IP và tên loa. Sau khi kết nối lại, nhấn phát khi loa rảnh.</p>
                <button type="button" class="btn btn-outline-primary" id="scEnqueue">Thêm vào hàng đợi</button>
                <button type="button" class="btn btn-primary" id="scRunQueue">Phát hàng đợi</button>
                <details class="mt-3">
                  <summary class="text-primary">Tùy chọn loa và hàng đợi</summary>
                  <div class="d-flex flex-wrap gap-3 my-2">
                    <label>Lặp <select class="form-select" id="scRepeat"><option value="none">Không lặp</option><option value="one">Bài đầu</option><option value="all">Tất cả</option></select></label>
                    <label><input type="checkbox" id="scShuffle"> Ngẫu nhiên (trừ lặp bài đầu)</label>
                    <label><input type="checkbox" id="scQuietNight"> Không làm phiền theo giờ bắt đầu và kết thúc đêm</label>
                    <label><input type="checkbox" id="scQuiet"> Không làm phiền · Bỏ qua thông báo gửi theo phòng, nhóm hoặc toàn nhà. Báo thức vẫn hoạt động.</label>
                    <label><input type="checkbox" id="scRestore"> Phát tiếp trong 6 giờ sau mất điện (loa hỗ trợ tua)</label>
                    <label>Giới hạn (%)<input type="number" class="form-control" min="0" max="100" id="scLimit"></label>
                    <label><input type="checkbox" id="scNight"> Đặt âm lượng theo giờ</label>
                    <label>Ngày (%)<input type="number" class="form-control" min="0" max="100" id="scDay"></label>
                    <label>Đêm tối đa (%)<input type="number" class="form-control" min="0" max="100" id="scLow"></label>
                    <label>Bắt đầu đêm<input class="form-control" type="time" id="scStart"></label>
                    <label>Kết thúc đêm<input class="form-control" type="time" id="scEnd"></label>
                  </div>
                  <button type="button" class="btn btn-primary" id="scPolicy">Lưu cho loa này</button>
                </details>
                <div class="d-flex flex-wrap gap-2 my-2">
                  <button type="button" class="btn btn-outline-primary" id="scStar">Thêm / bỏ yêu thích theo phòng</button>
                  <select id="scFav" class="form-select" aria-label="Bài yêu thích"></select>
                </div>
                <ol id="scQueue" class="mt-2 ps-3"></ol><div id="scQueueNote" role="status"></div>
              </details>
              <details class="mt-3"><summary>Phát nhóm và chuyển bài</summary>
                <div class="d-grid d-sm-flex gap-2 mb-2">
                  <button type="button" class="btn btn-outline-primary" id="scToMaster">Chuyển tới loa chủ</button>
                  <button type="button" class="btn btn-outline-primary" id="scFromMaster">Nhận từ loa chủ</button>
                </div>
                <p class="form-text">Chuyển bài giữa loa đã chọn và loa chủ hỗ trợ Music_Local và liên kết HTTPS trực tiếp từ YouTube, Zing MP3 khi loa đọc được định dạng. Loa nhận cần ở trạng thái rảnh.</p>
                <div id="scOthers" class="my-2"></div>
                <button type="button" class="btn btn-outline-primary" id="scGroup">Phát cùng loa đã chọn</button>
                <button type="button" class="btn btn-outline-primary" id="scMove">Chuyển bài sang một loa</button>
                <p class="form-text">Phát nhóm dùng tên bài bên trên và có thể lệch nhịp giữa các loa. Khi chuyển, VBot giữ vị trí nếu loa nguồn báo thời gian và loa đích hỗ trợ tua. Nếu thiếu một trong hai, loa đích phát từ đầu. Loa hỗ trợ trộn thông báo sẽ tự hạ nhạc rồi khôi phục. Các loa còn lại chỉ nhận thông báo khi rảnh.</p>
                <div id="scResult" role="status"></div>
              </details>
            </fieldset>
          </fieldset>
        </div></section>
        <script defer src="assets/js/socket-clients.js?v=169e"></script>
        <div class="vbot-client-toolbar" id="vbot-client-toolbar" aria-label="Tìm kiếm và lọc VBot Client">
            <div class="row g-2 align-items-center">
                <div class="col-12 col-lg">
                    <div class="input-group">
                        <span class="input-group-text border-primary"><i class="bi bi-search text-primary"></i></span>
                        <input type="search" id="vbot-client-search" class="form-control border-primary"
                            placeholder="Tìm tên Client, IP, server, firmware hoặc chip..." autocomplete="off">
                        <button type="button" id="vbot-client-search-clear" class="btn btn-outline-secondary" title="Xóa nội dung tìm kiếm">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>
                </div>
                <div class="col-12 col-lg-auto">
                    <select id="vbot-client-status-filter" class="form-select border-primary" aria-label="Lọc trạng thái Client">
                        <option value="">Tất cả trạng thái</option>
                        <option value="online">Trực tuyến</option>
                        <option value="offline">Ngoại tuyến</option>
                        <option value="unknown">Đang kiểm tra</option>
                    </select>
                </div>
            </div>
            <div id="vbot-client-status-summary" class="small text-primary mt-2">Chưa có dữ liệu Client.</div>
            <div id="vbot-client-empty-filter" class="alert alert-info py-2 mt-2 mb-0" role="status">
                <i class="bi bi-info-circle"></i> Không tìm thấy Client phù hợp.
            </div>
        </div>

        <div class="input-group mb-3">
            <span class="input-group-text border-danger" id="basic-addon2">Hướng Dẫn:</span>
            <input type="text" disabled class="form-control border-danger" name="guide_client" id="guide_client" value="https://github.com/marion001/VBot_Client_Offline">
            <button class="btn btn-success border-success" type="button"><a style="color: white;" href="https://github.com/marion001/VBot_Client_Offline" target="_blank">Truy Cập</a></button>
        </div>

        <section class="section">
            <center>
                <button type="button" class="btn btn-primary" onclick="scan_VBot_Client_Device()"><i class="bi bi-radar"></i> Quét Thiết Bị Client</button>
                <button type="button" class="btn btn-success" onclick="reloadClients()" title="Tải lại toàn bộ dữ liệu Client hiện có"> Tải lại Dữ Liệu Client</button>
                <button type="button" class="btn btn-danger" onclick="clearServerData()"><i class="bi bi-x-circle"></i> Xóa Dữ Liệu Quét Trước Đó</button>
            </center>
            <br />
            <div class="input-group mb-3">
                <span class="input-group-text border-success" id="basic-addon1">Thêm Client Thủ Công</span>
                <input type="text" class="form-control border-success" name="add_client_manual_ip" id="add_client_manual_ip" placeholder="Nhập địa chỉ IP Của Client, VD: 192.168.1.199">
                <button type="button" class="btn btn-primary border-success" onclick="bat_dau_them_client_thu_cong()">Thêm</button>
            </div>
            <hr />
            <div class="row">
                <div id="vbot_Client_Scan_devices"></div>
            </div>
<div class="alert alert-primary" role="alert">
Để Bật Tắt Sử Dụng Chức Năng Này Hãy Đi Tới: <b>Cấu Hình Config</b> -> <b>Streming Audio Server (VBot Client, Client - Server)</b> -> <b>Kích Hoạt</b>
</div>
        </section>
    </main>

    <!-- Modal hiển thị JSON -->
    <div class="modal fade" id="jsonDisplayModal" tabindex="-1" aria-labelledby="jsonDisplayModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable modal-xl">
            <div class="modal-content">
                <div class="modal-header d-flex justify-content-between align-items-center w-100">
                    <h5 class="modal-title" id="jsonDisplayModalLabel"> Dữ liệu cấu hình từ Client</h5>
                    <div class="d-flex align-items-center">
                        <i class="bi bi-x-lg text-danger" title="Đóng" data-bs-dismiss="modal"></i>
                    </div>
                </div>
                <div class="modal-body">
                    <pre id="jsonContent" style="white-space: pre-wrap; word-wrap: break-word;"></pre>
                </div>
                <div class="modal-footer d-flex justify-content-center">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal">Đóng</button>
                </div>
            </div>
        </div>
    </div>

    <?php include 'html_footer.php'; ?>
    <a href="#" class="back-to-top d-flex align-items-center justify-content-center"><i class="bi bi-arrow-up-short"></i></a>

    <script>
        // Only send fixed reason codes. Never include raw exceptions, URLs, credentials or device JSON.
        const clientErrorTimes = new Map();
        function reportClientError(operation, error, ip = '', status = 0, line = 0) {
            const token = window.VBOT_CSRF_TOKEN;
            if (!token) return;
            status = status || error?.httpStatus || 0;
            let reason = typeof error === 'string' ? error : error?.clientReason;
            const message = String(error?.message || '');
            if (!reason) {
                if (error?.name === 'AbortError') reason = 'timeout';
                else if (/Unexpected token.*<|HTML/i.test(message)) reason = 'html';
                else if (error instanceof SyntaxError || /JSON/i.test(message)) reason = 'json';
                else if (/ngoại tuyến/i.test(message)) reason = 'offline';
                else if (error instanceof TypeError) reason = 'network';
                else reason = 'rejected';
            }
            const key = [operation, reason, ip, status, line].join('|');
            const now = Date.now();
            if (now - (clientErrorTimes.get(key) || 0) < 30000) return;
            if (clientErrorTimes.size >= 256) clientErrorTimes.clear();
            clientErrorTimes.set(key, now);
            const body = new URLSearchParams({vbot_client_error: operation, reason, ip, status, line, csrf_token: token});
            try {
                if (navigator.sendBeacon?.('VBot_Client.php', body)) return;
            } catch {}
            fetch('VBot_Client.php', {method:'POST', body, keepalive:true, redirect:'error'}).catch(()=>{});
        }
        window.addEventListener('error', e => reportClientError('javascript', 'runtime', '', 0, e.lineno));
        window.addEventListener('unhandledrejection', () => reportClientError('javascript', 'promise'));

        async function clientJson(response) {
            try {
                const data = await response.json();
                if (!response.ok) throw Object.assign(Error('HTTP ' + response.status), {clientReason:'http'});
                return data;
            } catch (error) {
                error.httpStatus = response.status;
                throw error;
            }
        }

        function vbotParseApiResponse(xhr) {
            try {
                return JSON.parse(xhr.responseText);
            } catch (error) {
                return null;
            }
        }

        //Hàm lưu dữ liệu Client vào Server
        function saveToServer(data) {
            return vbotFetchWithTimeout('includes/php_ajax/VBot_Client_Upgrade_Firmware.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                        'X-CSRF-Token': window.VBOT_CSRF_TOKEN || ''
                    },
                    body: new URLSearchParams({
                        action: 'save_data_vbot_client',
                        json_data: JSON.stringify(data)
                    })
                })
                .then(async response => {
                    const responseText = await response.text();
                    let result;
                    try {
                        result = JSON.parse(responseText);
                    } catch (error) {
                        throw Object.assign(Error('Server trả về dữ liệu không phải JSON (HTTP ' + response.status + ')'), {httpStatus:response.status,clientReason:/^\s*</.test(responseText)?'html':'json'});
                    }
                    if (!response.ok) {
                        throw Object.assign(Error(result.message || ('HTTP ' + response.status)), {httpStatus:response.status,clientReason:'http'});
                    }
                    return result;
                })
                .then(result => {
                    if (!result.success) {
                        reportClientError('save', 'rejected', '', 0);
                        show_message('Lỗi khi lưu dữ liệu: ' + result.message);
                    } else {
                        showMessagePHP(result.message, 5);
                    }
                    return result;
                })
                .catch(error => {
                    reportClientError('save', error, '', 0);
                    show_message('Lỗi kết nối khi lưu dữ liệu: ' + error);
                    return {success:false, message:'Không lưu được dữ liệu Client.'};
                });
        }

        //Hàm đọc dữ liệu từ server
        function loadFromServer() {
            const url = 'includes/php_ajax/Show_file_path.php?read_file_path&file=<?php echo rawurlencode($vbotClientDataPath); ?>';
            return vbotFetchWithTimeout(url)
                .then(clientJson)
                .then(response => {
                    if (!response?.success || !Array.isArray(response.data)) throw Error('Không đọc được danh sách Client.');
                    return response.data;
                })
                .catch(error => {
                    reportClientError('load', error, '', 0);
                    showMessagePHP('Không thể tải dữ liệu từ server', 5);
                    throw error;
                });
        }

        //So sánh phiên bản cập nhật
        function compareVersions(currentVersion, latestVersion) {
            if (!currentVersion || !latestVersion) return false;
            // So sánh trực tiếp hai chuỗi
            return currentVersion === latestVersion;
        }

        function scan_VBot_Client_Device() {
            showMessagePHP('Đang tìm kiếm các thiết bị chạy VBot Client trong mạng', 5);
            loading('show');
            const url = 'includes/php_ajax/Scanner.php?VBot_Client_Device_Scaner';
            const xhr = vbotCreateXhr();
            xhr.open('GET', url, true);
            xhr.setRequestHeader('X-CSRF-Token', window.VBOT_CSRF_TOKEN || '');
            xhr.onreadystatechange = function() {
                if (xhr.readyState === 4) {
                    loading('hide');
                    if (xhr.status === 200) {
                        try {
                            const response = JSON.parse(xhr.responseText);
                            if (response.success) {
                                const data = response.data;
                                if (Array.isArray(data) && data.length > 0) {
                                    displayDeviceData(data);
                                    saveToServer(data);
                                } else {
                                    document.getElementById('vbot_Client_Scan_devices').innerHTML = 'Không tìm thấy thiết bị VBot Client nào';
                                }
                            } else {
                                reportClientError('scan', 'rejected', '', xhr.status);
                                show_message('Lỗi: <font color="red">' + (response.message || response.messager || response.error || 'Không rõ lỗi') + '</font>');
                            }
                        } catch (error) {
                            reportClientError('scan', error, '', xhr.status);
                            document.getElementById('vbot_Client_Scan_devices').innerHTML = 'Lỗi xử lý dữ liệu.';
                        }
                    } else {
                        const response = vbotParseApiResponse(xhr);
                        reportClientError('scan', 'http', '', xhr.status);
                        show_message((response && (response.message || response.messager || response.error)) || ('Lỗi HTTP: ' + xhr.status));
                    }
                }
            };
            xhr.send();
        }

		function escapeVBotClientHtml(value) {
			return String(value == null ? '' : value).replace(/[&<>"']/g, character => ({
				'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
			})[character]);
		}

		function vbotClientJsArgument(value) {
			return escapeVBotClientHtml(JSON.stringify(String(value == null ? '' : value)));
		}

        function normalizeVBotClientSearchText(value) {
            return String(value || '')
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .toLocaleLowerCase('vi')
                .trim();
        }

        function applyVBotClientFilters() {
            const searchInput = document.getElementById('vbot-client-search');
            const statusFilter = document.getElementById('vbot-client-status-filter');
            const emptyState = document.getElementById('vbot-client-empty-filter');
            const summary = document.getElementById('vbot-client-status-summary');
            if (!searchInput || !statusFilter || !emptyState || !summary) {
                return;
            }
            const rows = Array.from(document.querySelectorAll('#vbot-client-table tbody tr'));
            const query = normalizeVBotClientSearchText(searchInput.value);
            const selectedStatus = statusFilter.value;
            let visibleCount = 0;
            const statusCounts = {online: 0, offline: 0, unknown: 0};

            rows.forEach(function(row) {
                const status = row.dataset.clientStatus || 'unknown';
                statusCounts[status] = (statusCounts[status] || 0) + 1;
                const matchesSearch = query === '' || (row.dataset.clientSearch || '').includes(query);
                const matchesStatus = selectedStatus === '' || status === selectedStatus;
                const visible = matchesSearch && matchesStatus;
                row.classList.toggle('vbot-client-search-hidden', !visible);
                if (visible) {
                    visibleCount += 1;
                }
            });

            summary.textContent = rows.length === 0
                ? 'Chưa có dữ liệu Client.'
                : 'Tổng: ' + rows.length + ' | Trực tuyến: ' + statusCounts.online
                    + ' | Ngoại tuyến: ' + statusCounts.offline + ' | Đang kiểm tra: ' + statusCounts.unknown;
            emptyState.style.display = rows.length > 0 && visibleCount === 0 ? 'block' : 'none';
        }

		//Hiển thị thông in các thiết bị VBot client
        function clientVersionUrl(value) {
            if (typeof value !== 'string' || !value.trim()) return '';
            try {
                const url = new URL(value.trim());
                if (!['http:', 'https:'].includes(url.protocol) || url.username || url.password) return '';
                if (url.origin === location.origin && url.pathname === location.pathname) return '';
                return url.href;
            } catch { return ''; }
        }

        async function checkClientVersion(device, cell) {
            // Echo manages OTA in its own WebUI. An empty fetch URL reloads this PHP page.
            const url = clientVersionUrl(device.VBOT_CHECK_API_VERSION) || clientVersionUrl(device.update?.version_url);
            const ip = device.ip_address || device.ip || '';
            if (!cell || !url) {
                if (!url && (device.VBOT_CHECK_API_VERSION || device.update?.version_url)) reportClientError('version', 'url', ip);
                return;
            }
            let status = 0, reason = '';
            const current = String(device.version || '').trim();
            const firmware = clientVersionUrl(device.firmware_url) || clientVersionUrl(device.update?.bin_url);
            try {
                const response = await vbotFetchWithTimeout(url, {credentials: 'omit'});
                status = response.status;
                const raw = await response.text();
                if (!response.ok) {
                    reason = 'http';
                    if (response.status === 429 || (response.status === 403 && /API rate limit exceeded/i.test(raw))) {
                        reason = 'limit';
                        throw Error('GitHub đã giới hạn lượt kiểm tra. Vui lòng thử lại sau.');
                    }
                    throw Error('HTTP ' + response.status);
                }
                if (/^\s*</.test(raw)) throw Error('Máy chủ trả về HTML. Kiểm tra đường dẫn Version.json.');
                reason = 'json';
                let meta;
                try {
                    meta = JSON.parse(raw);
                    if (typeof meta?.content === 'string') {
                        const bytes = Uint8Array.from(atob(meta.content), c => c.charCodeAt(0));
                        meta = JSON.parse(new TextDecoder().decode(bytes));
                    }
                } catch { throw Error('Dữ liệu phiên bản không phải JSON hợp lệ.'); }
                const latest = String(meta?.build_date || '').trim();
                reason = 'missing';
                if (!latest) throw Error('Thiếu trường build_date trong Version.json.');
                if (!cell.isConnected) return;
                reason = 'runtime';
                const label = document.createElement('span');
                if (compareVersions(current, latest)) {
                    label.className = 'latest-version';
                    label.textContent = ' Đã cập nhật';
                    cell.append(label);
                    return;
                }
                label.className = 'update-link';
                label.textContent = ' | Phiên bản trên máy chủ: ' + latest;
                cell.append(label);
                if (!firmware) return;
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'btn btn-primary update-link_upgrade';
                button.textContent = 'Nâng Cấp ';
                button.addEventListener('click', () => start_upgrade_firmware(device.ip_address || device.ip || '', firmware));
                button.insertAdjacentHTML('beforeend', '<i class="bi bi-arrow-up-circle"></i>');
                cell.append(document.createElement('br'), button);
            } catch (error) {
                reportClientError('version', reason || error, ip, status);
                if (!cell.isConnected) return;
                const warning = document.createElement('small');
                warning.className = 'd-block text-warning';
                warning.textContent = 'Không kiểm tra được phiên bản. ' + error.message;
                cell.append(warning);
            }
        }

        function displayDeviceData(data) {
            if (!Array.isArray(data)) {
                document.getElementById('vbot_Client_Scan_devices').innerHTML = '<center>Dữ liệu không hợp lệ</center>';
                return;
            }
            // Hàm so sánh để sắp xếp IP từ nhỏ đến lớn
            function compareIPs(a, b) {
			const ipA = (a.ip_address || a.ip || '').split('.').map(Number);
			const ipB = (b.ip_address || b.ip || '').split('.').map(Number);
                for (let i = 0; i < 4; i++) {
                    if (ipA[i] !== ipB[i]) {
                        return ipA[i] - ipB[i];
                    }
                }
                return 0;
            }
            // Sắp xếp mảng data theo IP
            data.sort(compareIPs);
            let tableHTML =
                '<table class="table table-bordered border-primary" id="vbot-client-table">' +
                '<thead>' +
                '<tr>' +
                '<th style="text-align: center; vertical-align: middle;">Tên Client</th>' +
                '<th style="text-align: center; vertical-align: middle;">Địa Chỉ IP</th>' +
                '<th style="text-align: center; vertical-align: middle;">Client Đang Kết Nối Tới Server</th>' +
                '<th style="text-align: center; vertical-align: middle;">Phiên Bản Firmware</th>' +
                '<th style="text-align: center; vertical-align: middle;">Chip Model</th>' +
                '<th style="text-align: center; vertical-align: middle;">Hành Động</th>' +
                '</tr>' +
                '</thead>' +
                '<tbody>';
            data.forEach(function(device, index) {
                const deviceIpRaw = device.ip_address || device.ip || '';
                const serverIpRaw = device.server?.vbot_server_ip || device.server?.host || '';
                const isEcho = [device.chip?.build_target, device.chip?.update_family].some(v => String(v).toUpperCase() === 'ECHO');
                const clientPort = (isEcho || String(device.chip?.manufacturer).toLowerCase() === 'phicomm') ? ':8081' : '';
                const deviceIp = escapeVBotClientHtml(deviceIpRaw);
                const serverIp = escapeVBotClientHtml(serverIpRaw);
                const clientSearchText = normalizeVBotClientSearchText([
                    device.client_name, deviceIpRaw, serverIpRaw, device.version,
                    device.chip_model || device.chip?.model, device.chip_suffix,
                    device.chip?.manufacturer
                ].join(' '));
                tableHTML +=
                    '<tr data-client-status="unknown" data-client-search="' + escapeVBotClientHtml(clientSearchText) + '">' +
                    '<td style="text-align: center; vertical-align: middle;"><span class="status-dot" id="status-' + index + '"></span>' + escapeVBotClientHtml(device.client_name) + '</td>' +

					'<td style="text-align: center; vertical-align: middle;">' +
					'<a href="' +
					'http://' + deviceIp +
					clientPort +
					'" target="_blank">' +
					deviceIp +
					' <i class="bi bi-box-arrow-up-right"></i></a></td>' +

					'<td style="text-align: center; vertical-align: middle;"><a href="http://' + serverIp + '" target="_blank" rel="noopener noreferrer">' + escapeVBotClientHtml(device.server?.vbot_server_ip || device.server?.socket) + ' <i class="bi bi-box-arrow-up-right"></i></a></td>' +
                    '<td style="text-align: center; vertical-align: middle;" id="device-version-' + index + '">' + escapeVBotClientHtml(device.version) + '</td>' +
                    '<td style="text-align: center; vertical-align: middle;">' + escapeVBotClientHtml(device.chip_model || device.chip?.model) + ' ' + escapeVBotClientHtml(device.chip_suffix) + '</td>' +
                    '<td style="text-align: center; vertical-align: middle;">' +
                    '<button class="btn btn-info ping-btn" data-ip="' + deviceIp + '" data-index="' + index + '" title="Kiểm tra trạng thái"><i class="bi bi-wifi"></i></button> ' +
                    '<button type="button" class="btn btn-warning" onclick="showJsonData(' + vbotClientJsArgument(deviceIpRaw) + ')" title="Xem dữ liệu cấu hình json"><i class="bi bi-filetype-json"></i></button> ' +
                    '<button class="btn btn-danger delete-btn" data-ip="' + deviceIp + '" title="Xóa Client: ' + deviceIp + '"><i class="bi bi-trash"></i></button> ' +
                    '</td>' +
                    '</tr>';
                // Ping device initially
                pingDevice(device.ip_address || device.ip || '', index);
            });
            tableHTML += '</tbody></table>';
            document.getElementById('vbot_Client_Scan_devices').innerHTML = tableHTML;
            data.forEach((device, index) => checkClientVersion(device, document.getElementById('device-version-' + index)));
            applyVBotClientFilters();

            // Gắn sự kiện cho các nút "Xóa"
            document.querySelectorAll('.delete-btn').forEach(function(button) {
                button.addEventListener('click', function() {
                    const ip = this.getAttribute('data-ip');
                    deleteClient(ip);
                });
            });
            // Gắn sự kiện cho các nút "Ping"
            document.querySelectorAll('.ping-btn').forEach(function(button) {
                button.addEventListener('click', function() {
                    const ip = this.getAttribute('data-ip');
                    const index = this.getAttribute('data-index');
                    pingDevice(ip, index, true);
                });
            });
        }

        //Tải lại dữ liệu cho Client riêng lẻ
        async function loading_data_client(ip_address, delay_ms = 0, manage_loading = true) {
            if (manage_loading) loading('show');
            if (delay_ms > 0) await sleep(delay_ms);
            const controller = new AbortController();
            const timeoutId = setTimeout(function() { controller.abort(); }, 12000);
            try {
                const phpUrl = 'includes/php_ajax/Scanner.php';
                const formData = new FormData();
                formData.append('showJsonData_Client', ip_address);
                const responseObject = await fetch(phpUrl, {
                        method: 'POST',
                        headers: {'X-CSRF-Token': window.VBOT_CSRF_TOKEN || ''},
                        body: formData,
                        signal: controller.signal
                    });
                const response = await clientJson(responseObject);
                if (!response.success) throw new Error(response.error || 'Tải lại dữ liệu thất bại');
                const devices = await loadFromServer();
                const deviceIndex = devices.findIndex(d => (d.ip_address || d.ip) === ip_address);
                if (deviceIndex !== -1) devices[deviceIndex] = response;
                else devices.push(response);
                if (!(await saveToServer(devices)).success) return null;
                displayDeviceData(devices);
                showMessageText('Đã tải lại dữ liệu cho ' + ip_address, 5);
                return response;
            } catch (error) {
                reportClientError('refresh', error, ip_address, 0);
                const message = error && error.name === 'AbortError'
                    ? 'Client ' + ip_address + ' không phản hồi trong 12 giây'
                    : 'Lỗi: ' + error.message;
                showMessageText(message, 5);
                return null;
            } finally {
                clearTimeout(timeoutId);
                if (manage_loading) loading('hide');
            }
        }

		//Xóa dữ liệu đã tìm kiếm trước đó
        function clearServerData() {
            var confirmUpgrade = confirm("Bạn có chắc chắn muốn xóa dữ liệu được tìm kiếm trước đó");
            if (!confirmUpgrade) {
                return;
            }
            loading('show');
            saveToServer([]).then(result => {
                if (!result.success) { loading("hide"); return; }
                showMessagePHP('Đã xóa dữ liệu được tìm kiếm trước đó', 5);
                document.getElementById('vbot_Client_Scan_devices').innerHTML = '<center>Không có dữ liệu lưu trữ</center>';
                loading('hide');
            });
        }

		//đổi tên file .bin để nâng cấp littlefs
		function get_littlefs_url(url_firmware) {
			return url_firmware.replace(/\/[^\/]+\.bin$/i, '/littlefs.bin');
		}

		//kiểm tra URL littlefs.bin có tồn tại
		function check_file_exists(url, callback) {
			var xhr = vbotCreateXhr();
			xhr.open('HEAD', url, true);
			xhr.onload = function() {
				callback(xhr.status >= 200 && xhr.status < 300);
			};
			xhr.onerror = function() {
				callback(false);
			};
			xhr.send();
		}

		//Delay sleep
		function sleep(ms) {
			return new Promise(resolve => setTimeout(resolve, ms));
		}

        //Tiến hành cập nhật Firmware tự động
        function start_upgrade_firmware(ip_address, url_firmware) {
            var confirmUpgrade = confirm("Bạn có chắc chắn muốn nâng cấp Firmware mới nhất không?");
            if (!confirmUpgrade) {
                showMessagePHP("Đã hủy nâng cấp Firmware", 5);
                return;
            }

		// Nếu file cập nhật là APK thì hướng dẫn cập nhật qua ADB
		if ((url_firmware || '').toLowerCase().split('?')[0].endsWith('.apk')) {
			show_message(
				'<div style="text-align:left; line-height:1.6;">' +
					'<b>Có phiên bản mới.</b><br><br>' +
					'<a href="https://github.com/marion001/VBot_Client_Offline/tree/main/SOCKET_CONNECTION/Phicomm_R1" target="_blank">Hướng Dẫn Cập Nhật Đầy Đủ -> Github</a><br><br>' +
					'<b>Tải công cụ ADB:</b><br>' +
					'<a href="https://github.com/marion001/VBot_Client_Offline/blob/main/SOCKET_CONNECTION/Phicomm_R1/adb_tools.zip" target="_blank">adb_tools.zip</a><br><br>' +
					'<b>Hướng dẫn cập nhật qua ADB:</b><br>' +
					'Bật ADB trên loa Phicomm R1 (Đã được bật sẵn).<br><br>' +
					'<b>Kết nối tới thiết bị:</b><br>' +
					'<code>adb connect ' + ip_address + ':5555</code><br><br>' +
					'<b>Tải xuống file .apk mới tại đây:</b><br>' +
					'<b>APK:</b> <a href="' + url_firmware + '" target="_blank">PhicommR1_VBotClient.apk</a><br><br>' +
					'<b>Đẩy APK vào thiết bị (điền đầy đủ đường dẫn file .apk đã tải xuống):</b><br>' +
					'<code>adb -s ' + ip_address + ':5555 push PhicommR1_VBotClient.apk /data/local/tmp/vbot.apk</code><br><br>' +
					'<b>Cài đặt, cập nhật ứng dụng app:</b><br>' +
					'<code>adb -s ' + ip_address + ':5555 shell pm install -r /data/local/tmp/vbot.apk</code><br><br>' +
					'<b>Xóa file .apk tạm trước đó:</b><br>' +
					'<code>adb -s ' + ip_address + ':5555 shell rm /data/local/tmp/vbot.apk</code><br><br>' +
					'<b>Khởi động lại ứng dụng, App:</b><br>' +
					'<code>adb -s ' + ip_address + ':5555 shell am start -n com.vbot_client.phicommr1/.MainActivity</code><br><br>' +
					'<b>Lưu ý:</b><br>' +
					'Thay <code>&lt;ip&gt;</code> bằng địa chỉ IP của loa Phicomm R1 tương ứng của bạn.<br>' +
					'Đảm bảo các thiết bị kết nối cùng một mạng LAN.<br>' +
					'Nếu lỗi kết nối, hãy khởi động lại ADB hoặc khởi động lại loa.' +
				'</div>'
			);
			return;
		}

            loading('show');
            //Kiểm tra định dạng IP (ví dụ: 192.168.x.x)
            var ipRegex = /^192\.168\.\d{1,3}\.\d{1,3}$/;
            if (!ipRegex.test(ip_address)) {
                loading('hide');
                show_message("Định dạng địa chỉ IP không hợp lệ. Phải là dạng: 192.168.x.x");
                return;
            }
            //Kiểm tra URL firmware phải bắt đầu bằng http/https và kết thúc bằng .bin
            var urlRegex = /^https?:\/\/.*\.bin$/i;
            if (!urlRegex.test(url_firmware)) {
                loading('hide');
                show_message("URL của Firmware cũ không hợp lệ<br/>Phải bắt đầu bằng http:// hoặc https:// và kết thúc bằng .bin.<br/>Cần được nâng cấp thủ công");
                return;
            }
            showMessagePHP("Bắt đầu nâng cấp Firmware", 5);
            //Thiết lập timeout cho toàn bộ quá trình (4 phút)
            var totalTimeout = 240000;
            var startTime = Date.now();
            //Timeout cho bypass_upgrade_firmware (90 giây)
            var bypassTimeout = 90000;
            var bypassTimer = setTimeout(function() {
                loading('hide');
                reportClientError('firmware', 'timeout', ip_address, 0);
                show_message("Gián Đoạn, hết thời gian chờ nhận phản hồi bỏ qua xác thực OTA khi nâng cấp Firmware, Bạn cần nâng cấp thủ công");
            }, bypassTimeout);
            bypass_upgrade_firmware(ip_address, function(result) {
                //Hủy timeout của bypass nếu hoàn thành
                clearTimeout(bypassTimer);
                //Kiểm tra thời gian đã trôi qua
                var elapsedTime = Date.now() - startTime;
                if (elapsedTime >= totalTimeout) {
                    loading('hide');
                    reportClientError('firmware', 'timeout', ip_address, 0);
                    show_message("Gián Đoạn, hết thời gian chờ nhận phản hồi khi nâng cấp Firmware, Bạn cần nâng cấp thủ công");
                    return;
                }
                if (result.toLowerCase().includes("bypass_fr_ok")) {
                    showMessagePHP("Bỏ qua xác thực OTA thành công, đang tiến hành cập nhật Firmware....", 5);
                    var xhr = vbotCreateXhr();
                    var url = 'includes/php_ajax/VBot_Client_Upgrade_Firmware.php';
                    xhr.open('POST', url, true);
                    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');
                    xhr.setRequestHeader('X-CSRF-Token', window.VBOT_CSRF_TOKEN || '');
                    //Timeout cho XMLHttpRequest (còn lại từ 180 giây)
                    var remainingTime = totalTimeout - elapsedTime;
                    var xhrTimeout = setTimeout(function() {
                        xhr.abort();
                        loading('hide');
                        reportClientError('firmware', 'timeout', ip_address, xhr.status);
                        show_message("Gián Đoạn, hết thời gian chờ nhận phản hồi khi nâng cấp Firmware, Bạn cần nâng cấp thủ công");
                    }, remainingTime);
                    xhr.onload = function() {
                        //Hủy timeout nếu request hoàn thành
                        clearTimeout(xhrTimeout);
                        if (xhr.status >= 200 && xhr.status < 300) {
                            var data = JSON.parse(xhr.responseText);
							if (data.success) {
								showMessagePHP("Thành Công Firmware: " + data.message, 5);
								showMessagePHP("Đang chờ thiết bị khởi động lại...", 5);
								//Đợi 10 giây chờ client reboot
								sleep(10000).then(function() {
									showMessagePHP("Thiết bị đã khởi động lại, tiếp tục nâng cấp giao diện cấu hình trong bộ nhớ LittleFS...", 5);
									var url_littlefs = get_littlefs_url(url_firmware);
									check_file_exists(url_littlefs, function(exists) {
										if (!exists) {
											loading('hide');
											showMessagePHP("Đã nâng cấp Firmware thành công (không có littlefs.bin)", 5);
											loading_data_client(ip_address, 5000);
											return;
										}
										//Nâng cấp littlefs Nếu có
										bypass_upgrade_littlefs(ip_address, function(resultLittlefs) {
											if (resultLittlefs.toLowerCase().includes("bypass_fs_ok")) {
												var xhrLittlefs = vbotCreateXhr();
												var urlLittlefs = 'includes/php_ajax/VBot_Client_Upgrade_Firmware.php';
												xhrLittlefs.open('POST', urlLittlefs, true);
												xhrLittlefs.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');
												xhrLittlefs.setRequestHeader('X-CSRF-Token', window.VBOT_CSRF_TOKEN || '');
												xhrLittlefs.onload = function() {
													loading('hide');
													if (xhrLittlefs.status >= 200 && xhrLittlefs.status < 300) {
														var dataLittlefs = JSON.parse(xhrLittlefs.responseText);
														if (dataLittlefs.success) {
															showMessagePHP("Đã nâng cấp Firmware và giao diện cấu hình trong LittleFS thành công", 5);
															loading_data_client(ip_address, 5000);
														} else {
															reportClientError('littlefs', 'rejected', ip_address, xhrLittlefs.status);
															show_message("Nâng cấp Firmware thành công, nhưng nâng cấp LittleFS thất bại: " + dataLittlefs.message);
														}
													} else {
														var littlefsError = vbotParseApiResponse(xhrLittlefs);
														reportClientError('littlefs', 'rejected', ip_address, xhrLittlefs.status);
														show_message((littlefsError && littlefsError.message) || ("Nâng cấp Firmware thành công, nhưng nâng cấp giao diện trong LittleFS lỗi HTTP: " + xhrLittlefs.status));
													}
												};
												xhrLittlefs.onerror = function() {
													loading('hide');
													reportClientError('littlefs', 'network', ip_address, xhrLittlefs.status);
													show_message("Nâng cấp Firmware thành công nhưng lỗi mạng khi nâng cấp giao diện trong LittleFS");
												};
												xhrLittlefs.send('start_upgrade_littlefs=1&ip=' + encodeURIComponent(ip_address) + '&url_littlefs=' + encodeURIComponent(url_littlefs));
											} else {
												loading('hide');
												reportClientError('littlefs', 'rejected', ip_address, 0);
												show_message("Nâng cấp Firmware thành công nhưng bypass LittleFS thất bại: " + resultLittlefs);
											}
										});
									});
								});
							}
							else {
                                loading('hide');
                                reportClientError('firmware', 'rejected', ip_address, xhr.status);
                                show_message("Thất Bại: " + data.message);
                            }
                        } else {
                            loading('hide');
                            try {
                                var errorData = JSON.parse(xhr.responseText);
                                reportClientError('firmware', 'rejected', ip_address, xhr.status);
                                show_message("Tải lên không thành công với trạng thái: " + xhr.status + " - " + errorData.message);
                            } catch (e) {
                                reportClientError('firmware', 'json', ip_address, xhr.status);
                                show_message("Tải lên không thành công với trạng thái: " + xhr.status + " - Không thể phân tích phản hồi từ server");
                            }
                        }
                    };
                    xhr.onerror = function() {
                        //Hủy timeout nếu có lỗi mạng
                        clearTimeout(xhrTimeout);
                        loading('hide');
                        reportClientError('firmware', 'network', ip_address, xhr.status);
                        show_message("Lỗi mạng trong quá trình cập nhật Firmware");
                    };
                    xhr.send('start_upgrade_firmware=1&ip=' + encodeURIComponent(ip_address) + '&url_firmware=' + encodeURIComponent(url_firmware));
                } else {
                    loading('hide');
                    reportClientError('firmware', 'rejected', ip_address, 0);
                    show_message('-Lỗi xảy ra trong quá trình bỏ qua xác thực OTA<br/>- Thiết Bị Không Trực Tuyến: ' + result);
                }
            });
        }

        //Hàm bypass firmware (giữ nguyên)
        function bypass_upgrade_firmware(ip_address, callback) {
            var xhr = vbotCreateXhr();
            var url = 'includes/php_ajax/VBot_Client_Upgrade_Firmware.php';
            xhr.open('POST', url, true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');
            xhr.setRequestHeader('X-CSRF-Token', window.VBOT_CSRF_TOKEN || '');
            xhr.onload = function() {
                if (xhr.status >= 200 && xhr.status < 300) {
                    var data = JSON.parse(xhr.responseText);
                    if (data.success) {
                        callback(data.message);
                    } else {
                        reportClientError('firmware', 'rejected', ip_address, xhr.status);
                        show_message("Bỏ qua xác thực OTA thất bại: " + data.message);
                        callback('Error');
                    }
                } else {
                    var errorData = vbotParseApiResponse(xhr);
                    reportClientError('firmware', 'rejected', ip_address, xhr.status);
                    show_message((errorData && errorData.message) || ("Yêu cầu bỏ qua xác thực OTA không thành công với trạng thái: " + xhr.status));
                    callback('Error');
                }
            };
            xhr.onerror = function() {
                reportClientError('firmware', 'network', ip_address, xhr.status);
                show_message("Lỗi mạng khi bỏ qua xác thực OTA");
                callback('Error');
            };
            xhr.send('bypass_upgrade_firmware=1&ip=' + encodeURIComponent(ip_address));
        }

        //Hàm bypass LittleFS (giữ nguyên)
        function bypass_upgrade_littlefs(ip_address, callback) {
            var xhr = vbotCreateXhr();
            var url = 'includes/php_ajax/VBot_Client_Upgrade_Firmware.php';
            xhr.open('POST', url, true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');
            xhr.setRequestHeader('X-CSRF-Token', window.VBOT_CSRF_TOKEN || '');
            xhr.onload = function() {
                if (xhr.status >= 200 && xhr.status < 300) {
                    var data = JSON.parse(xhr.responseText);
                    if (data.success) {
                        callback(data.message);
                    } else {
                        reportClientError('littlefs', 'rejected', ip_address, xhr.status);
                        show_message("Bỏ qua xác thực OTA thất bại: " + data.message);
                        callback('Error');
                    }
                } else {
                    var errorData = vbotParseApiResponse(xhr);
                    reportClientError('littlefs', 'rejected', ip_address, xhr.status);
                    show_message((errorData && errorData.message) || ("Yêu cầu bỏ qua xác thực OTA không thành công với trạng thái: " + xhr.status));
                    callback('Error');
                }
            };
            xhr.onerror = function() {
                reportClientError('littlefs', 'network', ip_address, xhr.status);
                show_message("Lỗi mạng khi bỏ qua xác thực OTA");
                callback('Error');
            };
            xhr.send('bypass_upgrade_littlefs=1&ip=' + encodeURIComponent(ip_address));
        }

        //Nâng cấp FW Thủ Công, chọn file .bin
        function start_upgrade_firmware_manual(ip_address) {
            var fileInput = document.getElementById("manual_upgrade_firmware");
            if (fileInput.files.length === 0) {
                show_message("Vui lòng chọn file .bin để nâng cấp firmware!");
                return;
            }
            var file = fileInput.files[0];
            var formData = new FormData();
            formData.append("firmware", file);
            formData.append("ip_address", ip_address);
            var confirmUpgrade = confirm("Bạn có chắc chắn muốn nâng cấp thủ công từ Firmware này?");
            if (!confirmUpgrade) {
                showMessagePHP("Đã hủy nâng cấp.", 3);
                return;
            }
            loading('show');
            showMessagePHP("Đang gửi Firmware .bin tới Client để nâng cấp Thủ Công...", 5);
            var xhr = vbotCreateXhr();
            xhr.open("POST", 'includes/php_ajax/VBot_Client_Upgrade_Firmware.php', true);
            xhr.setRequestHeader("X-CSRF-Token", window.VBOT_CSRF_TOKEN || "");
            //Thiết lập tổng timeout 3 phút (180 giây)
            var timeoutDuration = 180000;
            var timeoutId = setTimeout(function() {
                xhr.abort();
                loading('hide');
                reportClientError('firmware', 'timeout', ip_address, xhr.status);
                showMessagePHP("Gián Đoạn, hết thời gian chờ nhận phản hồi khi nâng cấp Firmware, Bạn cần nâng cấp thủ công", 5);
            }, timeoutDuration);
            xhr.onload = function() {
                clearTimeout(timeoutId);
                try {
                    var response = JSON.parse(xhr.responseText);
                    if (xhr.status === 200 && response.success) {
                        loading('hide');
                        showMessagePHP("Thành công: " + response.message, 5);
                        loading_data_client(ip_address, 5000);
                    } else {
                        loading('hide');
                        reportClientError('firmware', 'rejected', ip_address, xhr.status);
                        showMessagePHP("Lỗi: " + response.message, 5);
                    }
                } catch (e) {
                    loading('hide');
                    reportClientError('firmware', 'json', ip_address, xhr.status);
                    showMessagePHP("Lỗi phân tích phản hồi dữ liệu từ Server", 5);
                }
            };
            xhr.onerror = function() {
                clearTimeout(timeoutId);
                loading('hide');
                reportClientError('firmware', 'network', ip_address, xhr.status);
                showMessagePHP("Lỗi kết nối trong quá trình nâng cấp firmware", 5);
            };
            xhr.send(formData);
        }

        //Thêm Client thủ công bằng IP
        function bat_dau_them_client_thu_cong() {
            var inputElement = document.getElementById("add_client_manual_ip");
            var input_value = inputElement.value.trim();
            input_value = input_value.replace(/^https?:\/\//, '');
            input_value = input_value.split('/')[0];
            var ip_pattern = /^(\d{1,3}\.){3}\d{1,3}$/;
            if (!ip_pattern.test(input_value)) {
                show_message("Địa chỉ IP không hợp lệ! Vui lòng nhập lại.");
                return;
            }
            loading_data_client(input_value);
            inputElement.value = "";
        }

        // Tải lại các client có trong bộ nhớ server
        async function reloadClients() {
            try {
                const clients = await loadFromServer();
                if (!clients || clients.length === 0) {
                    show_message("Không có Client nào trong dữ liệu.");
                    return;
                }
                loading('show');
                const jobs = clients.map((client, index) => loading_data_client(
                    client.ip_address || client.ip,
                    index * 250,
                    false
                ));
                const results = await Promise.allSettled(jobs);
                const successCount = results.filter(result => result.status === 'fulfilled' && result.value).length;
                loading('hide');
                showMessageText('Đã tải lại ' + successCount + '/' + clients.length + ' Client');
            } catch (error) {
                reportClientError('refresh', error, '', 0);
                loading('hide');
                showMessageText('Không thể tải lại danh sách Client: ' + error.message, 5);
            }
        }

        //Check Online, Offline
        async function pingDevice(ip, index, showNotification = false) {
            loading('show');
            try {
                const phpUrl = 'includes/php_ajax/Scanner.php';
                const formData = new FormData();
                formData.append('showJsonData_Client', ip);
                const controller = new AbortController();
                const timeoutId = setTimeout(() => controller.abort(), 3000);
                const response = await fetch(phpUrl, {
                    method: 'POST',
                    headers: {'X-CSRF-Token': window.VBOT_CSRF_TOKEN || ''},
                    body: formData,
                    signal: controller.signal
                });
                clearTimeout(timeoutId);
                const data = await clientJson(response);
                const statusDot = document.getElementById('status-' + index);
                if (data.success) {
                    if (statusDot) {
                        statusDot.classList.remove('offline');
                        statusDot.classList.add('online');
                        statusDot.title = 'Trực Tuyến';
                        const row = statusDot.closest('tr');
                        if (row) {
                            row.dataset.clientStatus = 'online';
                        }
                    }
                    applyVBotClientFilters();
                    if (showNotification) {
                        showMessagePHP('<p class="text-success"><b>Thiết bị ' + ip + ' đang Trực Tuyến</b></p>', 3);
                    }
                } else {
                    throw new Error(data.error || 'Thiết bị ngoại tuyến');
                }
                loading('hide');
            } catch (error) {
                reportClientError('ping', error, ip, 0);
                const statusDot = document.getElementById('status-' + index);
                if (statusDot) {
                    statusDot.classList.remove('online');
                    statusDot.classList.add('offline');
                    statusDot.title = 'Ngoại Tuyến';
                    const row = statusDot.closest('tr');
                    if (row) {
                        row.dataset.clientStatus = 'offline';
                    }
                }
                applyVBotClientFilters();
                if (showNotification) {
                    showMessagePHP('<p class="text-danger"><b>Thiết bị ' + ip + ' đang Ngoại Tuyến</b></p>', 3);
                }
                loading('hide');
            }
        }

        //Xóa Client Theo IP
        function deleteClient(ip) {
            if (!confirm('Bạn có chắc chắn muốn xóa Client với IP: ' + ip)) {
                return;
            }
            loading('show');
            loadFromServer()
                .then(devices => {
                    const updatedDevices = devices.filter(device => (device.ip_address || device.ip || '') !== ip);
                    return saveToServer(updatedDevices)
                        .then(result => {
                            if (result.success) {
                                displayDeviceData(updatedDevices);
                                showMessagePHP('Đã xóa Client ' + ip + ' thành công', 5);
                            } else {
                                reportClientError('delete', 'rejected', ip, 0);
                                showMessagePHP('Lỗi khi xóa Client ' + ip + ': ' + result.message, 5);
                            }
                            loading('hide');
                        });
                })
                .catch(error => {
                    loading('hide');
                    reportClientError('delete', error, ip, 0);
                    showMessagePHP('Lỗi khi xử lý xóa Client ' + ip + ': ' + error, 5);
                });
        }

        //Hàm hiển thị dữ liệu JSON trong modal
        function showJsonData(ip_address) {
            loading('show');
            const phpUrl = 'includes/php_ajax/Scanner.php';
            const formData = new FormData();
            formData.append('showJsonData_Client', ip_address);
            const controller = new AbortController();
            const timeoutId = setTimeout(function() { controller.abort(); }, 12000);
            fetch(phpUrl, {
                    method: 'POST',
                    headers: {'X-CSRF-Token': window.VBOT_CSRF_TOKEN || ''},
                    body: formData,
                    signal: controller.signal
                })
                .then(response => {
                    return clientJson(response);
                })
                .then(data => {
                    clearTimeout(timeoutId);
                    loading('hide');
                    if (!data.success) {
                        throw new Error(data.error || 'Không thể lấy dữ liệu từ client');
                    }
                    const formattedJson = JSON.stringify(data, null, 2);
                    const jsonCode = document.createElement('code');
                    jsonCode.className = 'language-json';
                    jsonCode.textContent = formattedJson;
                    document.getElementById('jsonContent').replaceChildren(jsonCode);
                    Prism.highlightAllUnder(document.getElementById('jsonContent'));
                    const jsonModal = new bootstrap.Modal(document.getElementById('jsonDisplayModal'));
                    jsonModal.show();
                })
                .catch(error => {
                    clearTimeout(timeoutId);
                    loading('hide');
                    reportClientError('details', error, ip_address, 0);
                    const message = error && error.name === 'AbortError'
                        ? 'Client không phản hồi trong 12 giây'
                        : 'Lỗi khi lấy dữ liệu JSON: ' + error.message;
                    showMessageText(message, 5);
                    document.getElementById('jsonContent').innerHTML = '<code class="language-json">Không thể tải dữ liệu JSON.</code>';
                    Prism.highlightAllUnder(document.getElementById('jsonContent'));
                    const jsonModal = new bootstrap.Modal(document.getElementById('jsonDisplayModal'));
                    jsonModal.show();
                });
        }

        //Hiển thị dữ liệu khi trang được tải
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('vbot-client-search');
            const clearButton = document.getElementById('vbot-client-search-clear');
            const statusFilter = document.getElementById('vbot-client-status-filter');
            if (searchInput) {
                searchInput.addEventListener('input', applyVBotClientFilters);
            }
            if (statusFilter) {
                statusFilter.addEventListener('change', applyVBotClientFilters);
            }
            if (clearButton && searchInput && statusFilter) {
                clearButton.addEventListener('click', function() {
                    searchInput.value = '';
                    statusFilter.value = '';
                    applyVBotClientFilters();
                    searchInput.focus();
                });
            }
            const manualIpInput = document.getElementById('add_client_manual_ip');
            if (manualIpInput) {
                manualIpInput.addEventListener('keydown', function(event) {
                    if (event.key === 'Enter') {
                        event.preventDefault();
                        bat_dau_them_client_thu_cong();
                    }
                });
            }

            loading('show');
            loadFromServer()
                .then(devices => {
                    loading('hide');
                    if (Array.isArray(devices) && devices.length > 0) {
                        displayDeviceData(devices);
                        showMessagePHP('Đã tải dữ liệu VBot Client được lưu từ Server', 5);
                    } else {
                        document.getElementById('vbot_Client_Scan_devices').innerHTML = '<center>Không có dữ liệu thiết bị nào được lưu trữ trên server.</center>';
                    }
                })
                .catch(error => {
                    loading('hide');
                    document.getElementById('vbot_Client_Scan_devices').textContent = 'Lỗi khi tải dữ liệu từ server: ' + error.message;
                });
        });
    </script>
    <script src="assets/vendor/prism/prism.min.js?v=<?php echo $Cache_UI_Ver; ?>"></script>
    <script src="assets/vendor/prism/prism-json.min.js?v=<?php echo $Cache_UI_Ver; ?>"></script>
    <?php include 'html_js.php'; ?>
</body>

</html>
