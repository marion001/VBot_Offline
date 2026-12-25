<!--
  #Code By: Vũ Tuyển
  #Designed by: BootstrapMade
  #GitHub VBot: https://github.com/marion001/VBot_Offline.git
  #Facebook Group: https://www.facebook.com/groups/1148385343358824
  #Facebook: https://www.facebook.com/TWFyaW9uMDAx
  #Email: VBot.Assistant@gmail.com
  -->
<!-- Loading Mesage-->
<div id="loadingOverlay" class="overlay_loading">
  <div class="spinner-border spinner-border-sm" role="status">
    <span class="visually-hidden">Loading...</span>
  </div>
  <div class="spinner-border text-info" style="width: 3rem; height: 3rem;" role="status">
    <span class="sr-only">________</span>
  </div>
  <div class="spinner-grow text-primary" style="width: 3rem; height: 3rem;" role="status"></div>
</div>
<!--Kết thúc Loading Mesage-->
<!--Play nghe thử âm thanh html_sidebar.php-->
<audio id="audioPlayer" style="display: none;" controls></audio>
<video id="videoPlayer" style="display: none;" controls></video>
<!--Kết thúc nghe thử âm thanh html_sidebar.php-->
<aside id="sidebar" class="sidebar">
  <ul class="sidebar-nav" id="sidebar-nav">
    <li class="nav-item" onclick="loading('show')">
      <a class="nav-link " href="index.php">
        <i class="bi bi-grid"></i>
        <span>Bảng điều Khiển</span>
      </a>
    </li>
    <li class="nav-item" onclick="loading('show')">
      <a class="nav-link collapsed" href="Config.php">
        <i class="bi bi-gear-fill"></i>
        <span>Cấu hình Config</span>
      </a>
    </li>
    <li class="nav-item" onclick="loading('show')">
      <a class="nav-link collapsed" href="Command.php">
        <i class="bi bi-terminal-fill"></i>
        <span>Command/Terminal</span>
      </a>
    </li>
    <li class="nav-item" onclick="loading('show')">
      <a class="nav-link collapsed" href="Command_Test.php">
        <i class="bi bi-search"></i><span>Kiểm tra câu lệnh</span>
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link collapsed" data-bs-target="#hass-nav" data-bs-toggle="collapse" href="#" title="Tùy chỉnh thiết lập nâng cao">
        <i class="bi bi-code-slash"></i><span>Thiết Lập Nâng Cao </span><i class="bi bi-chevron-down ms-auto"></i>
      </a>
      <ul id="hass-nav" class="nav-content collapse " data-bs-parent="#sidebar-nav">
        <li title="Thiết lập đa lệnh tùy chỉnh cho Home Assistant để điều khiển thiết bị">
          <a href="HASS_Customize.php">
            <i class="bi bi-circle"></i><span>Home Assistant Customize Command</span>
          </a>
        </li>
        <li title="Theo dõi trạng thái kết nối Home Assistant WebSocket và độ trễ lệnh điều khiển" onclick="loading('show')">
          <a href="HASS_WS_Monitor.php">
            <i class="bi bi-circle"></i><span>Theo dõi HomeAssistant Socket</span>
          </a>
        </li>


<li class="nav-item" onclick="loading('show')" title="Gọi điện giữa các loa VBot trong LAN">
  <a class="nav-link collapsed text-danger" href="LAN_Calls.php">
    <i class="bi bi-telephone"></i>
    <span>Gọi điện LAN</span>
  </a>
</li>


        <li title="Danh Sách API VBot">
          <a href="API_List.php">
            <i class="bi bi-circle"></i><span>Giao Tiếp API (API REST)</span>
          </a>
        </li>
        <li title="Danh Sách Thư Viện pip">
          <a href="Lib_pip.php">
            <i class="bi bi-circle"></i><span>Kiểm Tra Thư Viện python pip</span>
          </a>
        </li>
        <li title="Chỉnh sửa nội dung các tệp Json">
          <a href="View_Edit_Json.php">
            <i class="bi bi-circle"></i><span>Chỉnh Sửa Tệp JSON</span>
          </a>
        </li>
        <li title="Câu Lệnh Điều Khiển Hệ Thống SYSTEM">
          <a href="Sys_Cmd.php">
            <i class="bi bi-circle"></i><span>Câu Lệnh Điều Khiển Hệ Thống SYSTEM</span>
          </a>
        </li>
      </ul>
    </li>
    <li class="nav-item">
      <a class="nav-link collapsed" data-bs-target="#charts-nav" data-bs-toggle="collapse" href="#">
        <i class="bi bi-arrow-repeat"></i><span>Sao Lưu, Cập nhật</span><i class="bi bi-chevron-down ms-auto"></i>
      </a>
      <ul id="charts-nav" class="nav-content collapse " data-bs-parent="#sidebar-nav">
        <li onclick="loading('show')">
          <a href="_Program.php">
            <i class="bi bi-circle"></i><span>Chương Trình</span>
          </a>
        </li onclick="loading('show')">
        <li>
          <a href="_Dashboard.php">
            <i class="bi bi-circle"></i><span>Giao Diện</span>
          </a>
        </li>
    </li>
  </ul>
  </li>

    <li class="nav-item">
      <a class="nav-link collapsed" data-bs-target="#calendar-nav" data-bs-toggle="collapse" href="#" title="Tùy chỉnh thiết lập nâng cao">
        <i class="bi bi-calendar-check"></i> Tác Vụ Lịch, Calendar, Kịch Bản, Sự Kiện, Lời Nhắc<i class="bi bi-chevron-down ms-auto"></i>
      </a>
      <ul id="calendar-nav" class="nav-content collapse " data-bs-parent="#calendar-nav">
  <li class="nav-item" onclick="loading('show')" title="Lập Lịch, Lên Tác Vụ, Báo Thức, Thông Báo (Scheduler)">
    <a class="nav-link collapsed" href="Scheduler.php">
      <i class="bi bi-circle"></i>
      <span>Tạo Lịch: Báo Thức, Lời Nhắc, Thông Báo, Tác Vụ Hệ Thống</span>
    </a>
  </li>
  <li class="nav-item" onclick="loading('show')" title="Điểm giờ chẵn 00h-23h kèm chuông báo và đọc giờ">
    <a class="nav-link collapsed" href="Hourly_Chime.php">
      <i class="bi bi-circle"></i>
      <span>Điểm Giờ: Chuông Báo &amp; Đọc Giờ Chẵn (00h–23h)</span>
    </a>
  </li>
  <li class="nav-item" onclick="loading('show')" title="Lịch Âm - Dương Việt Nam, Giờ Hoàng Đạo &amp; Nhắc Rằm / Mùng 1">
    <a class="nav-link collapsed" href="Lunar_Calendar.php">
      <i class="bi bi-circle"></i>
      <span>Lịch Âm - Dương, Giờ Hoàng Đạo &amp; Nhắc Rằm / Mùng 1</span>
    </a>
  </li>

  <li class="nav-item" onclick="loading('show')" title="Quản lý lịch Sự Kiện, Events, Ngày Lễ, Kỉ Niệm">
    <a class="nav-link collapsed" href="Calendar_Events.php">
      <i class="bi bi-circle"></i>
      <span>Tạo Lịch: Sự Kiện, Events, Ngày Lễ, Kỉ Niệm</span>
    </a>
  </li>
    <li class="nav-item" onclick="loading('show')" title="Kịch bản nhiều bước bằng giọng nói">
    <a class="nav-link collapsed" href="Voice_Routines.php">
      <i class="bi bi-circle"></i><span>Thiết Lập: Kịch Bản Nhiều Bước</span>
    </a>
  </li>
      </ul>
    </li>
  
  <li class="nav-item">
    <a class="nav-link collapsed" data-bs-target="#icons-nav" data-bs-toggle="collapse" href="#">
      <i class="bi bi-journal-code"></i><span>Log, Cache</span><i class="bi bi-chevron-down ms-auto"></i>
    </a>
    <ul id="icons-nav" class="nav-content collapse " data-bs-parent="#sidebar-nav">
      <li>
        <a href="Log_Services.php">
          <i class="bi bi-circle"></i><span>Log Chương Trình VBot</span>
        </a>
      </li>
      <li>
        <a href="Log_TTS.php">
          <i class="bi bi-circle"></i><span>Log TTS</span>
        </a>
      </li>
      <li>
        <a href="Log_API.php">
          <i class="bi bi-circle"></i><span>Log Hệ Thống (API)</span>
        </a>
      </li>
      <li>
        <a href="Log_pycache.php">
          <i class="bi bi-circle"></i><span>__pycache__</span>
        </a>
      </li>
    </ul>
  </li>

  <li class="nav-heading"><i class="bi bi-usb-symbol"></i> Quản lý VBot One Hub - USB</li>
    <li class="nav-item" onclick="loading('show')">
      <a class="nav-link collapsed" href="VBot_One_Hub.php">
        <i class="bi bi-usb-symbol"></i><span>VBot One Hub - USB</span>
      </a>
    </li>
    <li class="nav-item" onclick="loading('show')">
      <a class="nav-link collapsed" href="VBot_One_Hub_IR.php">
        <i class="bi bi-broadcast"></i><span>IR · VBot One Hub - USB</span>
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link collapsed" href="https://github.com/marion001/RP2040-VBot-One-Hub-USB" target="_blank" rel="noopener noreferrer"><i class="bi bi-github me-1" aria-hidden="true"></i><span>GitHub VBot One Hub</span></a>
    </li>

  <li class="nav-heading"><i class="bi bi-globe"></i> Client / Server</li>
  <li class="nav-item">

  <li class="nav-item" onclick="loading('show')">
    <a class="nav-link collapsed" href="VBot_Client.php">
      <i class="bi bi-globe-central-south-asia"></i>
      <span>Quản Lý VBot Client</span>
    </a>
  </li>

  <li class="nav-item" onclick="loading('show')">
    <a class="nav-link collapsed" href="Client_Testing.php">
      <i class="bi bi-bezier2"></i>
      <span>Client Socket Tester</span>
    </a>
  </li>

  <li class="nav-item" onclick="loading('show')">
    <a class="nav-link collapsed" href="XiaoZhi_MCP.php">
      <i class="bi bi-server"></i>
      <span>XiaoAI MCP Tools</span>
    </a>
  </li>
  </li>

  <li class="nav-heading"><i class="bi bi-hdd-network"></i> Mạng, Network, Internet</li>
  <li class="nav-item">

  <li class="nav-item" onclick="loading('show')">
    <a class="nav-link collapsed" href="Wifi.php">
      <i class="bi bi-wifi"></i>
      <span>Wifi Network</span>
    </a>
  </li>
  <li class="nav-item" onclick="loading('show')">
    <a class="nav-link collapsed" href="Bluetooth_PAN.php">
      <i class="bi bi-bluetooth"></i>
      <span>Bluetooth Network</span>
    </a>
  </li>
  </li>

  <li class="nav-item" onclick="loading('show')"><a class="nav-link collapsed" href="Bluetooth_Source.php"><i class="bi bi-speaker"></i><span>Quản Lý Thiết Bị Bluetooth</span></a></li>

<li class="nav-heading"><i class="bi bi-perplexity"></i> AI Assistant</li>
  <li class="nav-item" onclick="loading('show')">
    <a class="nav-link collapsed" href="AI_Stats.php">
      <i class="bi bi-bar-chart-line-fill"></i>
      <span>Thống Kê Sử Dụng AI</span>
    </a>
  </li>
  <li class="nav-item" onclick="loading('show')">
    <a class="nav-link collapsed" href="AI_Knowledge.php">
      <i class="bi bi-journal-bookmark-fill"></i>
      <span>Kho Tri Thức AI Knowledge</span>
    </a>
  </li>

  <li class="nav-heading"><i class="bi bi-gear-wide-connected"></i> Cài Đặt Khác</li>
  <li class="nav-item">
    <a class="nav-link collapsed" data-bs-target="#icons-tbdv" data-bs-toggle="collapse" href="#">
      <i class="bi bi-share-fill"></i><span>Liên Kết Thiết Bị, Dịch Vụ</span><i class="bi bi-chevron-down ms-auto"></i>
    </a>
    <ul id="icons-tbdv" class="nav-content collapse " data-bs-parent="#sidebar-tbdv">


      <li>
        <a href="Tuya_Local.php">
          <i class="bi bi-lightbulb"></i><span>Liên Kết, Cấu Hình Thiết Bị Tuya Smart/Smart Life</span>
        </a>
      </li>

      <li>
        <a href="BroadLink_Remote.php">
          <i class="bi bi-circle"></i><span>BroadLink Remote</span>
        </a>
      </li>
      <li>
        <a href="Internal_IR.php">
          <i class="bi bi-circle"></i><span>IR, Remote GPIO Nội Bộ</span>
        </a>
      </li>
      <li onclick="loading('show')">
        <a href="Wake_On_LAN.php">
          <i class="bi bi-circle"></i><span>Wake-on-LAN — Bật máy tính</span>
        </a>
      </li>
      <li title="Quản lý Quick Tunnel và domain riêng qua Cloudflare" onclick="loading('show')">
        <a href="Cloudflare_Tunnel.php">
          <i class="bi bi-circle"></i><span>[Public WebUI] Cloudflare Tunnel</span>
        </a>
      </li>
      <li title="Quản lý Tailscale Funnel và Serve" onclick="loading('show')">
        <a href="Tailscale_Funnel.php">
          <i class="bi bi-circle"></i><span>[Public WebUI] Tailscale Funnel</span>
        </a>
      </li>
    </ul>
  </li>
  <li class="nav-item">
    <a class="nav-link collapsed" data-bs-target="#setting-dev-nav" data-bs-toggle="collapse" href="#" title="Nâng Cao Dành Cho Người Dùng Cá Nhân Tự Code Và Phát Triển Theo Ý Muốn">
      <i class="bi bi-file-code-fill"></i><span>DEV Customize VBot</span><i class="bi bi-chevron-down ms-auto"></i>
    </a>
    <ul id="setting-dev-nav" class="nav-content collapse " data-bs-parent="#sidebar-nav">
      <li title="Tùy chỉnh nâng cao cho DEV tự code Customize Skill">
        <a href="DEV_Customization.php">
          <i class="bi bi-circle"></i><span>DEV Customize Skill (Customize Skill)</span>
        </a>
      </li>
      <li title="Tùy chỉnh nâng cao cho DEV tự code Customize Assistant">
        <a href="DEV_Assistant.php">
          <i class="bi bi-circle"></i><span>DEV Assistant (Customize Assistant)</span>
        </a>
      </li>
      <li title="Tùy chỉnh nâng cao cho DEV tự code Customize Text To Speak">
        <a href="DEV_TTS.php">
          <i class="bi bi-circle"></i><span>DEV Text To Speak (Customize TTS)</span>
        </a>
      </li>
      <li title="Tùy chỉnh nâng cao cho DEV tự code Customize Speak To Text">
        <a href="DEV_STT.php">
          <i class="bi bi-circle"></i><span>DEV Speak To Text (Customize STT)</span>
        </a>
      </li>
      <li title="Tùy chỉnh nâng cao cho DEV tự code Customize LED">
        <a href="DEV_Led.php">
          <i class="bi bi-circle"></i><span>DEV LED (Customize LED)</span>
        </a>
      </li>
      <li title="Tùy chỉnh nâng cao cho DEV tự viết thêm hiệu ứng LED">
        <a href="DEV_Led_Effects.php">
          <i class="bi bi-circle"></i><span>DEV LED Effects (Hiệu Ứng LED)</span>
        </a>
      </li>
      <li title="Tùy chỉnh nâng cao cho DEV tự code AI Engine">
        <a href="DEV_AI_Engine.php">
          <i class="bi bi-circle"></i><span>DEV AI Engine (Customize AI)</span>
        </a>
      </li>
      <li title="Tùy chỉnh nâng cao cho DEV tự code Customize Music">
        <a href="DEV_Music.php">
          <i class="bi bi-circle"></i><span>DEV Music (Customize Music)</span>
        </a>
      </li>
      <li title="Tùy chỉnh nâng cao cho DEV tự code lấy Link Youtube">
        <a href="DEV_Youtube_GetLink.php">
          <i class="bi bi-circle"></i><span>DEV Youtube GetLink (Customize Youtube)</span>
        </a>
      </li>
      <li title="Tùy chỉnh nâng cao cho DEV tự code Customize Processing - Xử Lý Chính">
        <a href="DEV_Processing.php">
          <i class="bi bi-circle"></i><span>DEV Processing (Customize Xử Lý Chính)</span>
        </a>
      </li>
      <li title="Tùy chỉnh nâng cao cho DEV tự code Customize Weather">
        <a href="DEV_Weather.php">
          <i class="bi bi-circle"></i><span>DEV Weather (Customize Xử Lý Thời Tiết)</span>
        </a>
      </li>
      <li title="Tùy chỉnh nâng cao cho DEV tự code Customize Picovoice Hotword WakeUP">
        <a href="DEV_Picovoice.php">
          <i class="bi bi-circle"></i><span>DEV Picovoice (Customize Xử Lý Picovoice Hotword WakeUP)</span>
        </a>
      </li>
      <li title="Tùy chỉnh nâng cao cho DEV tự code Customize Logs">
        <a href="DEV_Logs.php">
          <i class="bi bi-circle"></i><span>DEV Logs (Customize Xử Lý Logs)</span>
        </a>
      </li>
      <li title="Tùy chỉnh nâng cao cho DEV tự code Customize Lịch Âm Dương">
        <a href="DEV_Calendar.php">
          <i class="bi bi-circle"></i><span>DEV Lịch Âm/Dương (Customize Lunisolar Calendar)</span>
        </a>
      </li>
    </ul>
  </li>

  <li class="nav-item">
    <a class="nav-link collapsed" data-bs-target="#cloud-nav" data-bs-toggle="collapse" href="#" title="Tùy chỉnh thiết lập nâng cao">
      <i class="bi bi-cloud-check"></i><span>Cloud Data BackUp</span><i class="bi bi-chevron-down ms-auto"></i>
    </a>
    <ul id="cloud-nav" class="nav-content collapse " data-bs-parent="#sidebar-nav">
      <li title="Thiết lập đa lệnh tùy chỉnh cho Home Assistant để điều khiển thiết bị" onclick="loading('show')">
        <a href="GCloud_Drive.php">
          <i class="bi bi-circle"></i><span>Google Drive</span>
        </a>
      </li>
    </ul>
  </li>


  <li class="nav-item" onclick="loading('show')">
    <a class="nav-link collapsed" href="System_Information.php">
      <i class="bi bi-info-circle-fill"></i>
      <span>Thông tin hệ thống</span>
    </a>
  </li>
  <li class="nav-item" onclick="loading('show')">
    <a class="nav-link collapsed" href="System_Diagnostics.php"><i class="bi bi-clipboard2-pulse"></i><span>Chẩn đoán hệ thống</span></a>
  </li>
  <li class="nav-item" onclick="loading('show')">
    <a class="nav-link collapsed" href="Runtime_Diagnostics.php">
      <i class="bi bi-activity"></i>
      <span>Chẩn đoán Runtime</span>
    </a>
  </li>

  <li class="nav-item">
    <a class="nav-link collapsed" href="Face.php">
      <i class="bi bi-emoji-smile-fill"></i>
      <span>Màn Hình Biểu Cảm</span>
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link collapsed" href="VBot_Processing_Flow.php">
      <i class="bi bi-diagram-3"></i>
      <span>Sơ Đồ Xử Lý VBot</span>
    </a>
  </li>
  <li class="nav-item" onclick="loading('show')">
    <a class="nav-link collapsed" href="FAQ.php">
      <i class="bi bi-question-circle"></i>
      <span>Hướng Dẫn</span>
    </a>
  </li>
  <li class="nav-item" onclick="loading('show')">
    <a class="nav-link collapsed" href="README.php">
      <i class="bi bi-filetype-md"></i>
      <span>README.md</span>
    </a>
  </li>
  </ul>
</aside>
