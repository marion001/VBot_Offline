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
$diagnosticsUrl = 'includes/php_ajax/Check_Connection.php?runtime_diagnostics=1';
?>
<!DOCTYPE html><html lang="vi">
<?php include 'html_head.php'; ?>
<body>
<?php include 'html_header_bar.php'; include 'html_sidebar.php'; ?>
<main id="main" class="main">
  <div class="pagetitle"><h1>Chẩn đoán Runtime</h1><nav><ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="index.php">Trang chủ</a></li>
    <li class="breadcrumb-item active">Audio, LED, luồng và kết nối</li>
  </ol></nav></div>
  <section class="section dashboard">
    <div class="card"><div class="card-body pt-3"><div class="d-flex flex-wrap align-items-center gap-2">
      <button id="diag-refresh" class="btn btn-primary" type="button"><i class="bi bi-arrow-clockwise"></i> Làm mới</button>
      <div class="form-check form-switch ms-2"><input id="diag-auto" class="form-check-input" type="checkbox" checked>
        <label class="form-check-label" for="diag-auto">Tự cập nhật trạng thái</label></div>
      <span id="diag-loading" class="spinner-border spinner-border-sm text-primary d-none"></span>
      <details class="w-100"><summary>Thời gian nạp module và xu hướng tài nguyên</summary><pre id="diag-profile"></pre></details>
      <span id="diag-updated"  class="text-muted ms-auto">Chưa có dữ liệu</span>
    </div><div id="diag-error" class="alert alert-danger mt-3 d-none"></div></div></div>

    <div class="row">
      <div class="col-lg-3 col-md-6"><div class="card"><div class="card-body pt-3"><h5>Audio</h5><div id="diag-audio">--</div></div></div></div>
      <div class="col-lg-3 col-md-6"><div class="card"><div class="card-body pt-3"><h5>LED</h5><div id="diag-led">--</div></div></div></div>
      <div class="col-lg-3 col-md-6"><div class="card"><div class="card-body pt-3"><h5>Kết nối</h5><div id="diag-connections">--</div></div></div></div>
      <div class="col-lg-3 col-md-6"><div class="card"><div class="card-body pt-3"><h5>Watchdog</h5><div id="diag-watchdog">--</div></div></div></div>
    </div>

    <div class="row">
      <div class="col-lg-6"><div class="card"><div class="card-body pt-3"><h5><i class="bi bi-lightning-charge-fill text-warning me-1"></i>Phần cứng &amp; Nguồn Pi</h5><div id="diag-power">--</div></div></div></div>
      <div class="col-lg-6"><div class="card"><div class="card-body pt-3"><h5><i class="bi bi-mic-fill text-primary me-1"></i>Đường ống Giọng nói &amp; 2 Mic</h5><div id="diag-voice">--</div></div></div></div>
    </div>

    <div class="card"><div class="card-body pt-3">
      <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
        <h5 class="card-title mb-0 p-0"><i class="bi bi-stopwatch-fill text-info me-1"></i>Lịch sử câu lệnh và thời gian phản hồi (10 lượt gần nhất)</h5>
        <span id="diag-latency-avg" class="badge bg-info text-dark">Chưa có lượt hỏi đáp</span>
      </div>
      <details class="mb-3" open><summary>Trung tâm thông báo</summary><ul id="diag-alerts" class="mb-1 text-break" role="status"></ul></details>
      <div class="d-flex flex-wrap gap-2 mb-2">
        <input type="search" id="diag-query" class="form-control w-auto" aria-label="Tìm câu lệnh" placeholder="Tìm câu lệnh, nguồn STT…">
        <select id="diag-filter" class="form-select w-auto" aria-label="Lọc phản hồi"><option value="">Tất cả</option><option value="yes">Có phản hồi</option><option value="no">Chưa có phản hồi</option></select>
        <button type="button" id="diag-export" class="btn btn-outline-primary">Xuất JSON đã lọc</button>
      </div>
      <div class="table-responsive">
        <table class="table table-sm table-bordered align-middle mb-0">
          <thead><tr><th class="text-nowrap">Ngày Giờ</th><th>Câu nói</th><th>Wake → STT</th><th>STT (gồm thu âm)</th><th>Xử lý / AI</th><th>TTS câu đầu</th><th>Sau STT</th><th>Wake → phát</th><th>Kiểu phát / trạng thái</th><th>Phân tích thời gian</th></tr></thead>
          <tbody id="diag-latency-table"><tr><td colspan="10">Chưa có lượt hỏi đáp nào kể từ lúc khởi động</td></tr></tbody>
        </table>
      </div>
    </div></div>

    <div class="card"><div class="card-body pt-3"><h5 class="card-title">Watchdog</h5><div class="table-responsive">
      <table class="table table-sm table-bordered align-middle"><thead><tr><th>Dịch vụ</th><th>Trạng thái</th><th>Kiểm tra</th><th>Phục hồi</th><th>Lỗi gần nhất</th></tr></thead>
      <tbody id="diag-watchdog-table"><tr><td colspan="5">Chưa có dữ liệu</td></tr></tbody></table>
    </div></div></div>

    <div class="row"><div class="col-lg-7"><div class="card"><div class="card-body pt-3"><h5 class="card-title">Các luồng quan trọng</h5><div class="table-responsive">
      <table class="table table-sm table-bordered align-middle"><thead><tr><th>Tên luồng</th><th>Alive</th><th>Daemon</th></tr></thead>
      <tbody id="diag-thread-table"><tr><td colspan="3">Chưa có dữ liệu</td></tr></tbody></table>
    </div></div></div></div><div class="col-lg-5"><div class="card"><div class="card-body pt-3"><h5 class="card-title">Hàng đợi</h5><div class="table-responsive">
      <table class="table table-sm table-bordered align-middle"><thead><tr><th>Hàng đợi</th><th>Đang chờ</th><th>Sức chứa</th></tr></thead>
      <tbody id="diag-queue-table"><tr><td colspan="3">Chưa có dữ liệu</td></tr></tbody></table>
    </div></div></div></div></div>

    <div class="card"><div class="card-body pt-3"><h5 class="card-title">Tất cả dữ liệu Runtime</h5>
      <div id="diag-all-sections" class="row g-3"><div class="col-12">Chưa có dữ liệu</div></div>
    </div></div>

    <div class="card"><div class="card-body pt-3"><h5 class="card-title">JSON đầy đủ</h5>
      <pre id="diag-json" class="border rounded p-3 mb-0" style="max-height:460px;overflow:auto;white-space:pre-wrap">--</pre>
    </div></div>
  </section>
<section class="card card-body pt-3">
<h5 class="card-title" id="deviceMemory">Ngữ cảnh thiết bị theo phiên</h5>
<p class="form-text">Chỉ lưu trong RAM. Xóa tại đây không xóa lịch sử AI hay thay đổi trạng thái thiết bị.</p>
<button type="button" class="btn btn-outline-primary align-self-start" id="dcRefresh">Xem ngữ cảnh thiết bị</button>
<div id="dcRows" aria-live="polite"></div>
</section>
<section class="card card-body pt-3">
<h5 class="card-title">Bộ nhớ hội thoại AI theo loa</h5>
<button type="button" class="btn btn-outline-primary align-self-start" id="memoryRefresh">Xem hội thoại còn hiệu lực</button>
<div id="memoryRows" aria-live="polite"></div>
</section>
<script>
(()=>{
async function send(payload){
 const res=await fetch('includes/php_ajax/Client_Control.php',{method:'POST',headers:{'X-CSRF-Token':window.VBOT_CSRF_TOKEN},body:new URLSearchParams({payload:JSON.stringify(payload)}),signal:AbortSignal.timeout(15000)});
 const result=await res.json();
 if(!result.success)throw Error(result.message||'Không đọc được dữ liệu.');
 return result.rows||[];
}

 const box=document.getElementById('memoryRows'),btn=document.getElementById('memoryRefresh');
 let timer;
 async function refresh(id){
   btn.disabled=true; box.replaceChildren(); clearTimeout(timer);
   try{
     const rows=await send({action:id?'memory_clear':'memory_list',id});
     if(!rows.length)box.textContent='Chưa có hội thoại.';
     for(const row of rows){
       const block=document.createElement('details'),title=document.createElement('summary'),del=document.createElement('button');
       title.textContent=row.name+' · còn '+row.remaining+' giây';
       block.className='my-2';block.append(title);
       row.turns.forEach((x,i)=>{const p=document.createElement('p');p.textContent=(i%2?'VBot · ':'Bạn · ')+x;block.append(p);});
       del.type='button';del.className='btn btn-sm btn-outline-danger';del.textContent='Xóa hội thoại';
       del.onclick=()=>{if(confirm('Xóa hội thoại AI này?'))refresh(row.id);};
       block.append(del);box.append(block);
     }
     timer=setTimeout(()=>box.replaceChildren(),Math.min(60,...rows.map(r=>r.remaining+1))*1000);
   }catch(e){box.textContent=e.message;}finally{btn.disabled=false;}
 }
 btn.onclick=()=>refresh();
 const dcBox=document.getElementById('dcRows'),dcButton=document.getElementById('dcRefresh');
 let dcTimer;
 async function deviceMemory(id){
   dcButton.disabled=true;
   clearTimeout(dcTimer);
   dcBox.replaceChildren();
   try{
     const rows=await send({action:id?'device_context_clear':'device_context_list',id});
     if(!rows.length)dcBox.textContent='Chưa có ngữ cảnh thiết bị.';
     for(const row of rows){
       const line=document.createElement('div'), del=document.createElement('button');
       line.className='d-flex flex-wrap gap-2 align-items-center mt-2';
       line.textContent=[row.source,row.kind,row.name,row.count+' lệnh tiếp nối','còn '+row.remaining+' giây'].join(' · ');
       del.type='button';del.className='btn btn-sm btn-outline-danger';del.textContent='Xóa';
       del.onclick=()=>deviceMemory(row.id);
       line.append(del);dcBox.append(line);
     }
     if(rows.length)dcTimer=setTimeout(()=>dcBox.replaceChildren(),Math.min(...rows.map(r=>r.remaining+1))*1000);
   }catch(e){dcBox.textContent=e.message;}finally{dcButton.disabled=false;}
 }
 dcButton.onclick=()=>deviceMemory();
})();
</script>
</main>
<?php include 'html_footer.php'; ?>
<a href="#" class="back-to-top d-flex align-items-center justify-content-center"><i class="bi bi-arrow-up-short"></i></a>
<?php include 'html_js.php'; ?>
<script>
(() => {
  'use strict';
  const endpoint = <?php echo json_encode($diagnosticsUrl, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
  const el = id => document.getElementById(id);
  const show = value => value === null || value === undefined || value === '' ? '--' : String(value);
  const yesNo = value => value ? 'Có' : 'Không';
  let busy = false, timer = null, activeRequest = null, retryMs = 5000, paused = false;

  function badge(ok, label) {
    const node = document.createElement('span');
    node.className = `badge ${ok ? 'bg-success' : 'bg-danger'}`;
    node.textContent = label;
    return node;
  }
  function lines(id, values) {
    const root = el(id); root.replaceChildren();
    values.forEach(([name, value]) => {
      const row = document.createElement('div'), strong = document.createElement('strong');
      strong.textContent = `${name}: `; row.append(strong, document.createTextNode(show(value))); root.appendChild(row);
    });
  }
  function table(id, rows, count) {
    const body = el(id); body.replaceChildren();
    if (!rows.length) { const cell = body.insertRow().insertCell(); cell.colSpan = count; cell.textContent = 'Không có dữ liệu'; return; }
    rows.forEach(values => { const row = body.insertRow(); values.forEach(value => {
      const cell = row.insertCell(); value instanceof Node ? cell.appendChild(value) : cell.textContent = show(value);
    }); });
  }
  function flattenRuntime(value, prefix = '', rows = []) {
    if (value === null || value === undefined || typeof value !== 'object') {
      rows.push([prefix || 'value', value]); return rows;
    }
    if (Array.isArray(value)) {
      if (!value.length) rows.push([prefix || 'value', '[]']);
      value.forEach((item, index) => flattenRuntime(item, `${prefix}[${index}]`, rows));
      return rows;
    }
    const entries = Object.entries(value);
    if (!entries.length) rows.push([prefix || 'value', '{}']);
    entries.forEach(([key, item]) => flattenRuntime(item, prefix ? `${prefix}.${key}` : key, rows));
    return rows;
  }
  function renderAllSections(data) {
    const root = el('diag-all-sections'); root.replaceChildren();
    Object.entries(data).forEach(([section, value]) => {
      const column = document.createElement('div'); column.className = 'col-xl-4 col-lg-6 col-12';
      const card = document.createElement('div'); card.className = 'border rounded h-100 p-3';
      const title = document.createElement('h6'); title.className = 'text-primary'; title.textContent = section;
      const tableWrap = document.createElement('div'); tableWrap.className = 'table-responsive';
      const runtimeTable = document.createElement('table'); runtimeTable.className = 'table table-sm table-striped mb-0';
      const body = document.createElement('tbody');
      flattenRuntime(value).forEach(([path, item]) => {
        const row = body.insertRow(), keyCell = row.insertCell(), valueCell = row.insertCell();
        keyCell.className = 'fw-semibold text-break'; keyCell.textContent = path;
        valueCell.className = 'text-break'; valueCell.textContent = show(item);
      });
      runtimeTable.appendChild(body); tableWrap.appendChild(runtimeTable); card.append(title, tableWrap); column.appendChild(card); root.appendChild(column);
    });
  }
  function render(data) {
    const perf=data.performance;
    el('diag-profile').textContent=perf?['Số mẫu '+perf.samples+' · Tăng kéo dài: '+(perf.rising.join(', ')||'chưa phát hiện'),
      'Khâu lâu nhất lượt vừa rồi: '+(perf.longest_stage||'chưa đo'),
      'Luồng cần kiểm tra: '+(perf.stale?.join(', ')||'không có'),
      ...Object.entries(perf.startup_ms).sort((a,b)=>b[1]-a[1]).map(([name,ms])=>name+'  '+ms+' ms')].join('\n'):'Chưa có số liệu';
    const audio = data.audio || {}, output = audio.output || {}, local = audio.local || {}, airplay = audio.airplay || {}, bluetooth = audio.bluetooth || {};
    const led = data.led || {}, connections = data.connections || {}, mqtt = connections.mqtt || {}, ws = connections.websocket || {};
    const watchdog = data.watchdog || {};
    lines('diag-audio', [['Nguồn', output.source || audio.source], ['Trạng thái', output.playback_state], ['Mic owner', audio.mic_capture_owner], ['Âm lượng', output.volume === undefined ? '--' : `${output.volume}%`], ['Mute', yesNo(output.muted)], ['Có tiếng', yesNo(output.audible)], ['Local', local.paused ? 'Tạm dừng' : yesNo(local.playing)], ['AirPlay', yesNo(airplay.playing)], ['Bluetooth', yesNo(bluetooth.playing)]]);
    lines('diag-led', [['Hiệu ứng', led.effect], ['Độ sáng', led.brightness], ['Mic bật', yesNo(led.mic_enabled)], ['LED bật', yesNo(led.enabled)]]);
    const wsStatus = ws.loop_stalled ? 'Vòng lặp chưa phản hồi trong '+ws.loop_age_s+' giây' : ws.porcupine_retry_s ? 'Chờ Porcupine · thử lại sau ' + ws.porcupine_retry_s + ' giây'
      : ws.server_ready ? 'Sẵn sàng' : ws.server_running ? 'Đang khởi tạo' : 'Đã dừng';
    lines('diag-connections', [['MQTT', mqtt.enabled === false ? 'Đã tắt' : mqtt.connected ? 'Đã kết nối' : mqtt.worker_alive ? 'Đang kết nối' : 'Mất kết nối'], ['WebSocket', wsStatus], ['WS clients', ws.connected_clients], ['SSE clients', connections.sse_clients]]);
    lines('diag-watchdog', [['Đang chạy', yesNo(watchdog.running)], ['Chu kỳ', `${show(watchdog.interval_seconds)} giây`], ['Cooldown', `${show(watchdog.restart_cooldown_seconds)} giây`]]);
    const power = data.power_health || {};
    const usage = data.process_usage || {};
    const results = backend => {
      const counts = (backend || {}).counts || {};
      const total = Object.values(counts).reduce((n, value) => n + Number(value), 0);
      const percent = total ? (100 * (counts.success || 0) / total).toLocaleString('vi-VN',{maximumFractionDigits:1}) : '';
      return total ? `${percent}% · ${counts.success || 0}/${total} thành công · ${counts.timeout || 0} hết giờ · ${counts.cancelled || 0} đã hủy` : 'Chưa có lượt hoàn tất';
    };
    const pStatusMap = { ok: 'Ổn định (0x0)', warning: 'Cảnh báo lịch sử nguồn/nhiệt', critical: 'CẢNH BÁO ĐANG SỤT ÁP / QUÁ NHIỆT!', unavailable: 'Không khả dụng' };
    const pFlagsTxt = Array.isArray(power.throttled_flags) && power.throttled_flags.length ? power.throttled_flags.join('; ') : 'Không có cảnh báo';
    lines('diag-power', [
      ['CPU VBot (100% mỗi lõi)', usage.cpu_one_core_pct == null ? 'Chờ mẫu tiếp theo' : `${usage.cpu_one_core_pct}%`],
      ['Tác vụ asyncio · API', show(usage.api_tasks)],
      ['Luồng Python / FD / Socket', [data.threads?.total, usage.fd_count, usage.socket_count].map(v => show(v)).join(' / ')],
      ['Nguồn điện Pi', `${pStatusMap[power.power_status] || show(power.power_status)}${power.throttled_raw ? ' (' + power.throttled_raw + ')' : ''}`],
      ['Chi tiết nguồn/nhiệt', pFlagsTxt],
      ['Nhiệt độ CPU / Load 1m', `${power.cpu_temp_c !== null && power.cpu_temp_c !== undefined ? power.cpu_temp_c + ' °C' : '--'} / ${show(power.load_1m)}`],
      ['RAM tiến trình VBot', power.process_rss_mb !== null && power.process_rss_mb !== undefined ? `${power.process_rss_mb} MB` : '--'],
      ['RAM trống / Tổng', power.ram_total_mb ? `${power.ram_avail_mb} MB / ${power.ram_total_mb} MB` : '--'],
      ['Swap đang dùng / Tổng', power.swap_total_mb !== null && power.swap_total_mb !== undefined ? `${power.swap_used_mb} MB / ${power.swap_total_mb} MB` : '--'],
      ['Thẻ nhớ trống / RAM /dev/shm', `${power.disk_free_gb !== null && power.disk_free_gb !== undefined ? power.disk_free_gb + ' GB' : '--'} / ${power.shm_free_mb !== null && power.shm_free_mb !== undefined ? power.shm_free_mb + ' MB' : '--'}`],
    ]);
    const vp = data.voice_pipeline || {}, dm = vp.dual_mic || {}, eos = vp.smart_eos || {}, sf = vp.smart_followup || {}, ldoa = vp.led_doa || {};
    const dmState = dm.fallback_active
      ? `Fail-Safe 1 Mic (${show(dm.fallback_reason)})`
      : (dm.dual_mic_enabled ? `2 Mic Hoạt Động (${show(dm.hw_mode)} · ${show(dm.effective_mode)})` : `1 Mic mặc định (${show(dm.hw_mode)})`);
    lines('diag-voice', [
      ['STT từ lúc khởi động', results(audio.stt)],
      ['TTS từ lúc khởi động', results(audio.tts)],
      ...['stt','tts'].flatMap(key => {
        const item=audio[key]||{};
        const reason={connection_error:'Mất kết nối',timeout:'Hết thời gian chờ',backend_error:'Lỗi dịch vụ',config_error:'Cấu hình chưa hợp lệ',no_audio:'Không có âm thanh',circuit_open:'Tạm ngừng sau nhiều lần lỗi'}[item.status];
        const fallback=/dự phòng|fallback/i.test(item.detail||'');
        return [[key.toUpperCase()+' · Lần gần nhất', [fallback?'⚠ Dùng dự phòng':'',item.backend||'--',reason,item.updated_at].filter(Boolean).join(' · ')]];
      }),
      ['Micro (Dual-Mic)', dmState],
      ['DOA / Coherence / Gain R→L', dm.dual_mic_enabled ? `${Number(dm.doa_deg || 0).toFixed(1)}° / ${Number(dm.coherence || 0).toFixed(2)} / ${Number(dm.gain_ratio_db || 0).toFixed(2)} dB` : '--'],
      ['Chốt câu Smart EOS', eos.active ? `Bật (im lặng ${eos.silence_ms}ms · chờ ${eos.no_speech_timeout}s · VAD=${eos.vad_aggressiveness})` : 'Tắt'],
      ['TTS nối câu Zero-gap', vp.gapless_tts_enabled ? 'Bật (Rust ALSA + libmpg123)' : 'Tắt (VLC)'],
      ['Ngắt lời khi đọc TTS (Barge-in)', vp.tts_barge_in_ready ? 'Sẵn sàng (theo wake_up_in_media_player + AEC3)' : 'Tắt (cần bật đánh thức khi phát nhạc + AEC3)'],
      ['Hội thoại Smart Follow-up', sf.active ? `Bật (chế độ=${sf.mode} · chờ ${sf.listen_timeout_sec}s · tối đa ${sf.max_turns} lượt)` : 'Tắt'],
      ['LED chỉ hướng DOA', ldoa.active ? `Bật (${ldoa.layout} · lệch ${ldoa.offset_deg}° · màu #${ldoa.pointer_color})` : 'Tắt'],
    ]);
    const vl = data.voice_latency || {};
    const vlHist = Array.isArray(vl.history) ? vl.history : [];
    const fmtMs = v => (v === null || v === undefined) ? '--' : `${v} ms`;
    const times=vlHist.map(x=>x.response_ms).filter(x=>Number.isFinite(x)&&x>=0).sort((a,b)=>a-b);
    const pct=p=>times[Math.ceil(times.length*p)-1];
    const avgEl = el('diag-latency-avg');
    if (avgEl) {
      avgEl.textContent = vl.avg_response_ms !== null && vl.avg_response_ms !== undefined
        ? `Trung bình ${vl.avg_response_ms} ms · Chậm nhất ${vl.max_response_ms ?? '--'} ms (${vl.responses ?? vlHist.length} phản hồi / ${vlHist.length} lượt)`
        : vlHist.length ? 'Chưa có lượt phát phản hồi' : 'Chưa có lượt hỏi đáp';
      if(times.length)avgEl.textContent+=' · '+times.length+' mẫu gần nhất · Trung vị '+fmtMs(pct(.5))+' · P95 '+fmtMs(pct(.95));
    }

    const warnings=[];
    if(ws.loop_stalled)warnings.push(wsStatus);
    if(ws.control_timeouts)warnings.push('WebSocket · '+ws.control_timeouts+' lượt quá hạn trong các phiên đang kết nối');
    if(mqtt.enabled&& !mqtt.connected)warnings.push('MQTT chưa kết nối');
    for(const [name,item] of Object.entries(watchdog.targets||{}))if(item.healthy===false)warnings.push(name+' · '+(item.status||'Chưa sẵn sàng'));
    for(const kind of ['stt','tts']){
      const item=audio[kind]||{};
      if(/dự phòng|fallback/i.test(item.detail||''))warnings.push(kind.toUpperCase()+' đang dùng dự phòng');
      if(['timeout','connection_error','backend_error','config_error'].includes(item.status))warnings.push(kind.toUpperCase()+' · '+item.status);
    }
    const notices=el('diag-alerts');
    const messages=warnings.length?warnings:['Không có cảnh báo mới.'];
    if(notices.dataset.key!==JSON.stringify(messages)){
      notices.dataset.key=JSON.stringify(messages);
      notices.replaceChildren(...messages.map(t=>{const li=document.createElement('li');li.textContent=t;return li;}));
    }
    const filtered=()=>vlHist.filter(item=>{
      const query=el('diag-query').value.trim().toLowerCase(),mode=el('diag-filter').value;
      return (!mode||mode===(Number.isFinite(item.response_ms)?'yes':'no'))&&[item.text,item.ts,item.provider,item.stt_backend,item.outcome].join(' ').toLowerCase().includes(query);
    });
    el('diag-export').onclick=()=>{
      const a=document.createElement('a');
      a.href=URL.createObjectURL(new Blob([JSON.stringify(filtered(),null,2)],{type:'application/json'}));
      a.download='vbot-history.json';a.click();setTimeout(()=>URL.revokeObjectURL(a.href),1500);
    };
    function latencyDetail(item) {
      const notes = [];
      if (item.source === 'followup') notes.push('Hội thoại tiếp');
      if (String(item.provider || '').includes(' → ')) notes.push('Đã chuyển AI dự phòng');
      if (item.outcome === 'no_speech') notes.push('Không có lời nói');
      const stages = [['Chuẩn bị mic', item.wake_ms], ['Thu âm và STT', item.stt_ms],
        ['Xử lý / AI', item.process_ms], ['TTS câu đầu', item.tts_first_ms]]
        .filter(([, ms]) => Number.isFinite(ms) && ms >= 0);
      if (stages.length && Number.isFinite(item.response_ms)) {
        const [label, ms] = stages.reduce((a,b) => a[1] >= b[1] ? a : b);
        notes.push('Lâu nhất · ' + label + ' (' + fmtMs(ms) + ')');
      }
      return notes.join(' · ') || '--';
    }
    const drawHistory=()=>table('diag-latency-table', filtered().map(item => [
      item.ts || '--',
      [item.text, item.stt_backend, item.provider].filter(Boolean).join(' · ') || '--',
      fmtMs(item.wake_ms),
      fmtMs(item.stt_ms),
      fmtMs(item.process_ms),
      fmtMs(item.tts_first_ms),
      fmtMs(item.response_ms),
      fmtMs(item.wake_to_play_ms),
      item.tts_mode || ({no_speech:'Không nhận được lời nói',cancelled:'Đã hủy',timeout:'Hết thời gian',connection_error:'Lỗi kết nối',backend_error:'Lỗi STT'})[item.outcome] || item.outcome || '--',
      latencyDetail(item),
    ]), 10);
    el('diag-query').oninput=el('diag-filter').onchange=drawHistory;drawHistory();
    table('diag-watchdog-table', Object.entries(watchdog.targets || {}).map(([name, item]) => [name, badge(Boolean(item.healthy), item.status || 'unknown'), item.checks, item.restart_count, item.last_error]), 5);
    table('diag-thread-table', ((data.threads || {}).important || []).map(item => [item.name, badge(Boolean(item.alive), yesNo(item.alive)), yesNo(item.daemon)]), 3);
    table('diag-queue-table', Object.entries(data.queues || {}).map(([name, item]) => [name, item && item.size, item && item.capacity]), 3);
    renderAllSections(data);
    el('diag-json').textContent = JSON.stringify(data, null, 2);
    const date = new Date((Number(data.timestamp) || Date.now() / 1000) * 1000);
    el('diag-updated').textContent = `Cập nhật: ${date.toLocaleString('vi-VN')}`;
  }
  async function refresh() {
    if (busy || paused || document.hidden) return;
    clearTimeout(timer);
    busy = true;
    el('diag-loading').classList.remove('d-none'); el('diag-error').classList.add('d-none');
    try {
      const headers = {'Accept': 'application/json'};
      const controller = activeRequest = new AbortController();
      const timeout = setTimeout(() => controller.abort(), 5000);
      let response, responseText;
      try {
        response = await fetch(endpoint, {headers, cache: 'no-store', signal: controller.signal});
        responseText = await response.text();
      } finally {
        clearTimeout(timeout);
      }
      const contentType = (response.headers.get('content-type') || '').toLowerCase();
      if (!response.ok) {
        throw new Error(`VBot API không hoạt động hoặc không truy cập được (HTTP ${response.status})`);
      }
      if (!contentType.includes('application/json')) {
        throw new Error('VBot API không trả về JSON. Chương trình VBot có thể đang dừng');
      }
      let data;
      try {
        data = JSON.parse(responseText);
      } catch (_) {
        throw new Error('Dữ liệu chẩn đoán từ VBot không đúng định dạng JSON');
      }
      if (!data || typeof data !== 'object') {
        throw new Error('VBot API trả về dữ liệu chẩn đoán rỗng');
      }
      if (data.success === false) {
        throw new Error(data.message || 'VBot API báo lỗi khi lấy dữ liệu chẩn đoán');
      }
      if (activeRequest !== controller || paused) return;
      render(data);
      retryMs = 5000;
    } catch (error) {
      if (document.hidden || activeRequest === null) return;
      retryMs = Math.min(30000, retryMs * 2);
      let message = error.message || 'Không xác định';
      if (error.name === 'AbortError') message = 'VBot API không phản hồi sau 5 giây';
      else if (message === 'Failed to fetch' || message.includes('NetworkError')) {
        message = 'Không thể kết nối tới VBot API. Hãy kiểm tra chương trình VBot và cổng API';
      }
      el('diag-error').textContent = `Không lấy được dữ liệu chẩn đoán: ${message}`;
      el('diag-error').classList.remove('d-none');
      el('diag-updated').textContent = 'API chưa sẵn sàng. Dữ liệu đang hiển thị có thể đã cũ.' +
        (el('diag-auto').checked ? ' Thử lại sau ' + retryMs / 1000 + ' giây.' : '');
    } finally {
      activeRequest = null;
      busy = false;
      el('diag-loading').classList.add('d-none');
      schedule();
    }
  }
  let feed;
  function schedule() {
    if(window.EventSource){
      clearTimeout(timer);
      if(paused||document.hidden||!el('diag-auto').checked){feed?.close();feed=null;return;}
      if(feed)return;
      feed=new EventSource('includes/php_ajax/RuntimeStream.php?mode=runtime');
      const source=feed;
      feed.onmessage=e=>{
        if(feed!==source || paused || document.hidden)return;
        let data;
        try {data=JSON.parse(e.data);} catch {data=null;}
        if(!data){el('diag-updated').textContent='Đang chờ VBot kết nối lại…';return;}
        el('diag-error').classList.add('d-none');
        render(data);
      };
      feed.onerror=()=>{
        if(feed!==source)return;
        el('diag-updated').textContent='Đang kết nối lại · Dữ liệu hiển thị có thể đã cũ.';
        if(source.readyState===2){source.close();feed=null;timer=setTimeout(schedule,5000);}
      };
      return;
    }
    clearTimeout(timer);
    timer = !paused && !busy && !document.hidden && el('diag-auto').checked ? setTimeout(refresh, retryMs) : null;
  }
  el('diag-refresh').addEventListener('click', refresh); el('diag-auto').addEventListener('change', schedule);
  function pause() {
    feed?.close();feed=null;
    paused = true;
    clearTimeout(timer);
    timer = null;
    if (activeRequest) activeRequest.abort();
    activeRequest = null;
  }
  function resume() { paused = false; if (el('diag-auto').checked) schedule(); }
  document.addEventListener('visibilitychange', () => document.hidden ? pause() : resume());
  window.addEventListener('pagehide', pause);
  window.addEventListener('pageshow', event => { if (event.persisted) resume(); });
  schedule(); if(!window.EventSource) refresh();
})();
</script>
</body></html>
