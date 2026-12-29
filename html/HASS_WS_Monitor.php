<?php
$isDiagPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
if ($isDiagPost) {
    require_once __DIR__ . '/includes/php_ajax/Api_Helpers.php';
    vbotApiInitialize(['POST']);
}
include __DIR__ . '/Configuration.php';
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (!empty($Config['contact_info']['user_login']['active']) &&
    (empty($_SESSION['user_login']) || (isset($_SESSION['user_login']['login_time']) && time() - $_SESSION['user_login']['login_time'] > 43200))) {
    if ($isDiagPost) vbotApiJsonResponse(['success' => false, 'message' => 'Bạn cần đăng nhập lại.'], 401);
    header('Location: Login.php');
    exit;
}
if ($isDiagPost) {
    vbotApiVerifyCsrf();
    $url = 'http://127.0.0.1:' . intval($Port_API) . '/home-assistant/ws-diagnostics';
    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'VBot-API-Key: ' . $API_AUTH_KEY],
        CURLOPT_POSTFIELDS => '{}',
    ]);
    session_write_close();
    $body = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $error = curl_error($curl);
    curl_close($curl);
    if ($body === false || $status === 0) {
        error_log('HASS WS Monitor API: ' . $error);
        vbotApiJsonResponse(['success' => false, 'message' => 'Không kết nối được API VBot. Hãy kiểm tra VBot đang chạy.'], 503);
    }
    $result = json_decode($body, true);
    if (!is_array($result)) {
        vbotApiJsonResponse(['success' => false, 'message' => 'API VBot trả dữ liệu không hợp lệ.'], 502);
    }
    vbotApiJsonResponse($result, $status);
}
?>
<!DOCTYPE html>
<html lang="vi">
<?php include 'html_head.php'; ?>
<body>
<?php include 'html_header_bar.php'; include 'html_sidebar.php'; ?>
<main id="main" class="main">
  <div class="pagetitle">
    <h1>Theo dõi Home Assistant WS &amp; Độ trễ</h1>
    <nav>
      <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="index.php">Trang chủ</a></li>
        <li class="breadcrumb-item"><a href="Config.php">Cấu hình</a></li>
        <li class="breadcrumb-item active">Home Assistant WS</li>
      </ol>
    </nav>
  </div>

  <section class="section">
    <div class="card">
      <div class="card-body pt-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
          <div>
            <h5 class="card-title p-0 mb-1"><i class="bi bi-activity text-success me-1"></i>Trạng thái kết nối Home Assistant WebSocket</h5>
            <div class="small text-muted">Hiển thị trạng thái socket thời gian thực, dữ liệu RAM cache và độ trễ 15 lệnh điều khiển gần nhất.</div>
          </div>
          <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="form-check form-switch mb-0">
              <input class="form-check-input border-success" type="checkbox" id="hass-ws-auto-refresh">
              <label class="form-check-label small" for="hass-ws-auto-refresh">Tự làm mới (5s)</label>
            </div>
            <button type="button" class="btn btn-success btn-sm" id="hass-ws-diag-refresh">
              <i class="bi bi-arrow-clockwise"></i> Làm mới
            </button>
            <a class="btn btn-outline-primary btn-sm" href="Config.php">
              <i class="bi bi-gear"></i> Cấu hình HASS
            </a>
          </div>
        </div>

        <div id="hass-ws-diag-body">
          <div class="text-muted small">Đang tải trạng thái Home Assistant WS…</div>
        </div>
      </div>
    </div>
  </section>
<section class="card card-body pt-3">
<h5 class="card-title">Điều khiển nhanh Home Assistant</h5>
<input class="form-control" id="haFind" type="search" placeholder="Tìm theo tên hoặc mã thiết bị" aria-label="Tìm thiết bị">
<div id="haNotice" role="status"></div><div id="haQuick"></div>
</section>
<script>
(()=>{
async function send(payload){
 const res=await fetch('includes/php_ajax/Client_Control.php',{method:'POST',headers:{'X-CSRF-Token':window.VBOT_CSRF_TOKEN},body:new URLSearchParams({payload:JSON.stringify(payload)}),signal:AbortSignal.timeout(15000)});
 const result=await res.json();
 if(!result.success)throw Error(result.message||'Không đọc được dữ liệu.');
 return result.rows||[];
}

 const list=document.getElementById('haQuick'),msg=document.getElementById('haNotice'),find=document.getElementById('haFind');
 let rows=[],busy=false,stars=new Set(),last='';
 try{stars=new Set(JSON.parse(localStorage.getItem('vbot.hass.stars')||'[]'));}catch{}
 function draw(){
   const counts=new Map(),q=find.value.trim().toLowerCase();
   for(const r of rows)counts.set(r.name,(counts.get(r.name)||0)+1);
   list.replaceChildren();
   for(const r of rows.filter(r=>(r.name+' '+r.id).toLowerCase().includes(q)).sort((a,b)=>Number(stars.has(b.id))-Number(stars.has(a.id))).slice(0,50)){
     const div=document.createElement('div'),star=document.createElement('button'),toggle=document.createElement('button');
     div.className='d-flex align-items-center gap-2 border-bottom py-2 flex-wrap';
     star.type=toggle.type='button';star.className='btn btn-outline-secondary';star.textContent=stars.has(r.id)?'★':'☆';star.title='Yêu thích';
     star.onclick=()=>{if(!stars.delete(r.id))stars.add(r.id);draw();try{localStorage.setItem('vbot.hass.stars',JSON.stringify([...stars]));}catch{}};
     toggle.disabled=!['on','off'].includes(r.state);
     toggle.className='btn ms-auto '+(toggle.disabled?'btn-outline-danger':'btn-outline-primary');
     toggle.textContent=toggle.disabled?'Mất kết nối':r.state==='on'?'Đang bật · Tắt':'Đang tắt · Bật';
     toggle.onclick=()=>load(r);
     div.append(star,r.name+' · '+r.id+(counts.get(r.name)>1?' · Trùng tên, hãy thêm tên phòng':''),toggle);
     list.append(div);
   }
 }
 async function load(r){
   if(busy)return;
   busy=true;
   try{
     if(r){
       const start=performance.now();
       await send({action:'hass_switch',id:r.id,value:r.state==='on'?'off':'on'});
       last=r.name+' · '+Math.round(performance.now()-start)+' ms';
     }
     const next=await send({action:'hass_live'});
     if(JSON.stringify(next)!==JSON.stringify(rows)){rows=next;draw();}
     msg.textContent=rows.length+' thiết bị · '+rows.filter(x=>!['on','off'].includes(x.state)).length+' chưa sẵn sàng · Tối đa 50 kết quả · '+last;
   }catch(e){msg.textContent=e.message;rows=[];draw();}finally{busy=false;}
 }
 find.oninput=draw;
 document.addEventListener('hassRefresh',()=>load());
})();
</script>
</main>
<?php include 'html_footer.php'; ?>
<?php include 'html_js.php'; ?>
<script>
(() => {
  const bodyEl = document.getElementById('hass-ws-diag-body');
  const btnEl = document.getElementById('hass-ws-diag-refresh');
  const autoEl = document.getElementById('hass-ws-auto-refresh');
  if (!bodyEl || !btnEl) return;

  let timer = null;
  const esc = (v) => String(v ?? '').replace(/[&<>'"]/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#39;','"':'&quot;'}[c]));
  const modeLabel = (m) => m === 'internal' ? 'Chỉ kết nối URL nội bộ Local' : (m === 'external' ? 'Chỉ kết nối URL bên ngoài' : 'Tự động (Ưu tiên nội bộ)');
  const transportBadge = (t) => {
    if (t === 'ws') return '<span class="badge bg-success">WS</span>';
    if (t === 'cache_before') return '<span class="badge bg-info text-dark">RAM sẵn</span>';
    return '<span class="badge bg-warning text-dark">HTTP</span>';
  };

  const renderDiag = (d) => {
    let statusBadge = '<span class="badge bg-secondary fs-6">Đã tắt</span>';
    if (!d.home_assistant_active) {
      statusBadge = '<span class="badge bg-secondary fs-6">Home Assistant đang tắt</span>';
    } else if (!d.enabled) {
      statusBadge = '<span class="badge bg-secondary fs-6">WS đang tắt (đang dùng HTTP)</span>';
    } else if (d.connected) {
      statusBadge = '<span class="badge bg-success fs-6"><i class="bi bi-wifi me-1"></i>Đang kết nối WS</span>';
    } else {
      statusBadge = '<span class="badge bg-warning text-dark fs-6"><i class="bi bi-exclamation-triangle me-1"></i>Mất kết nối — Đang dùng HTTP dự phòng</span>';
    }

    const urlHtml = d.ws_url ? '<code class="ms-2">' + esc(d.ws_url) + '</code>' : '<span class="text-muted ms-2">Chưa có kết nối WebSocket</span>';
    const sinceHtml = d.connected_since_str ? ' <span class="text-muted small">(kết nối từ ' + esc(d.connected_since_str) + ')</span>' : '';
    const errHtml = d.last_error ? '<div class="alert alert-warning py-2 px-3 mt-2 mb-0 small"><i class="bi bi-exclamation-triangle me-1"></i>' + esc(d.last_error) + '</div>' : '';
    const avgMs = d.avg_latency_ms !== null && d.avg_latency_ms !== undefined ? (esc(d.avg_latency_ms) + ' ms') : '—';
    const lastEv = d.last_event_str ? esc(d.last_event_str) : '—';

    let html = '<div class="p-3 border rounded bg-light mb-3">'
      + '<div class="d-flex flex-wrap align-items-center gap-2">' + statusBadge + urlHtml + sinceHtml + '</div>'
      + '<div class="small text-muted mt-2">Chế độ chọn URL WS: <strong>' + esc(modeLabel(d.url_mode)) + '</strong></div>'
      + errHtml
      + '</div>';

    html += '<div class="row g-3 mb-4 text-center">'
      + '<div class="col-6 col-md-3"><div class="border rounded p-3 bg-white shadow-sm"><div class="text-muted small">Thực thể trong RAM</div><div class="fs-4 fw-bold text-primary">' + esc(d.entities_count ?? 0) + '</div></div></div>'
      + '<div class="col-6 col-md-3"><div class="border rounded p-3 bg-white shadow-sm"><div class="text-muted small">Area trong RAM</div><div class="fs-4 fw-bold text-primary">' + esc(d.areas_count ?? 0) + '</div></div></div>'
      + '<div class="col-6 col-md-3"><div class="border rounded p-3 bg-white shadow-sm"><div class="text-muted small">Sự kiện state_changed</div><div class="fs-4 fw-bold">' + esc(d.event_count ?? 0) + '</div><div class="text-muted" style="font-size:12px">Gần nhất: ' + lastEv + '</div></div></div>'
      + '<div class="col-6 col-md-3"><div class="border rounded p-3 bg-white shadow-sm"><div class="text-muted small">Độ trễ trung bình</div><div class="fs-4 fw-bold text-success">' + avgMs + '</div></div></div>'
      + '</div>';

    html += '<h6 class="fw-bold mb-2"><i class="bi bi-clock-history me-1"></i>15 lệnh điều khiển Home Assistant gần nhất</h6>';
    const rows = Array.isArray(d.recent_controls) ? d.recent_controls : [];
    if (!rows.length) {
      html += '<div class="alert alert-light border text-muted mb-0">Chưa có lệnh điều khiển Home Assistant nào được thực thi trong phiên chạy này.</div>';
    } else {
      html += '<div class="table-responsive"><table class="table table-sm table-hover table-bordered align-middle mb-0">'
        + '<thead class="table-light"><tr><th>Giờ</th><th>Thiết bị / Thực thể</th><th>Dịch vụ</th><th class="text-center">Kênh gửi</th><th class="text-end">Độ trễ</th><th class="text-center">Kết quả</th></tr></thead><tbody>';
      for (const r of rows) {
        const stBadge = r.status === 'already_set'
          ? '<span class="badge bg-info text-dark">Đã sẵn sàng</span>'
          : (r.ok ? '<span class="badge bg-success">Thành công</span>' : '<span class="badge bg-danger">Thất bại</span>');
        html += '<tr>'
          + '<td class="text-nowrap">' + esc(r.time_str || '') + '</td>'
          + '<td><div class="fw-semibold">' + esc(r.friendly_name || r.entity_id || '') + '</div><div class="text-muted small"><code>' + esc(r.entity_id || '') + '</code></div></td>'
          + '<td><code>' + esc(r.service || '') + '</code></td>'
          + '<td class="text-center">' + transportBadge(r.transport) + '</td>'
          + '<td class="text-end text-nowrap fw-semibold">' + esc(r.latency_ms ?? 0) + ' ms</td>'
          + '<td class="text-center">' + stBadge + '</td>'
          + '</tr>';
      }
      html += '</tbody></table></div>';
    }
    bodyEl.innerHTML = html;
  };

  const loadDiag = async () => {
    document.dispatchEvent(new Event('hassRefresh'));
    btnEl.disabled = true;
    try {
      const form = new FormData();
      form.set('csrf_token', window.VBOT_CSRF_TOKEN || '');
      const resp = await fetch('HASS_WS_Monitor.php', {method: 'POST', body: form, credentials: 'same-origin', cache: 'no-store'});
      const result = await resp.json();
      if (!resp.ok || !result.success || !result.data) {
        throw new Error((result && result.message) || 'Không đọc được trạng thái Home Assistant WS.');
      }
      renderDiag(result.data);
    } catch (err) {
      bodyEl.innerHTML = '<div class="alert alert-warning mb-0"><i class="bi bi-info-circle me-1"></i>' + esc(err.message || 'Không kết nối được API VBot.') + '</div>';
    } finally {
      btnEl.disabled = false;
    }
  };

  btnEl.addEventListener('click', loadDiag);
  if (autoEl) {
    autoEl.addEventListener('change', () => {
      if (timer) { clearInterval(timer); timer = null; }
      if (autoEl.checked) {
        loadDiag();
        timer = setInterval(() => { if (!document.hidden) loadDiag(); }, 5000);
      }
    });
  }
  loadDiag();
})();
</script>
</body>
</html>
