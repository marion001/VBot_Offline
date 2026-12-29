<?php
$VBot_Config_Read_Only=true;
include 'Configuration.php';
if (session_status()!==PHP_SESSION_ACTIVE) session_start();
if (!empty($Config['contact_info']['user_login']['active']) &&
    (empty($_SESSION['user_login']) || time()-($_SESSION['user_login']['login_time']??time())>43200)) {
    header('Location: Login.php'); exit;
}
// html_head.php creates the shared token and releases the session lock.
header('Cache-Control: no-store');
?>
<!DOCTYPE html><html lang="vi"><?php include 'html_head.php'; ?><body>
<?php include 'html_header_bar.php';include 'html_sidebar.php'; ?>
<main id="main" class="main">
<div class="pagetitle"><h1>VBot Smart TV</h1></div>
<section class="section">
<div class="d-flex flex-wrap gap-2 my-3">
<button id="tvScan" class="btn btn-primary"><i class="bi bi-radar"></i> Quét TV</button>
<button id="tvNew" class="btn btn-outline-primary">Thêm thủ công</button>
<a class="btn btn-outline-secondary" href="Config.php#accordion_television">Cấu hình</a>
<a class="btn btn-outline-secondary" href="FAQ.php#television">Hướng dẫn</a>
</div>
<div id="tvMessage" role="status" class="alert alert-info">Đang đọc danh sách…</div>
<div class="row">
<div class="col-xl-7">
<div class="card"><div class="card-body">
<h5 class="card-title">TV đã lưu <span id="tvMode"></span></h5>
<div id="tvSaved"></div>
<div id="tvFound"></div>
</div></div>
<div class="card"><div class="card-body">
<h5 class="card-title">Điều khiển và ghép đôi</h5>
<label class="form-label" for="tvTarget">Thiết bị</label>
<select class="form-select mb-3" id="tvTarget"></select>
<label class="form-label" for="tvProtocol">Giao thức</label>
<select class="form-select mb-3" id="tvProtocol"></select>
<button id="tvPair" class="btn btn-outline-primary mb-2">Ghép đôi</button>
<button id="tvPin" hidden class="btn btn-primary mb-2">Nhập PIN đang hiện trên TV</button>
<button id="tvClose" class="btn btn-outline-secondary mb-2">Đóng kết nối</button>
<div class="form-text mb-3" id="tvPairHint" role="status"></div>
<style>
#tvKeys{box-sizing:border-box;max-width:330px;margin:1rem auto 1.5rem;padding:16px 12px;border-radius:32px;background:linear-gradient(155deg,#243856,#101b30 75%);color:#fff;box-shadow:0 8px 18px #10244930,inset 0 1px 2px #ffffff45}
#tvKeys:empty{display:none}
#tvKeys .remote-row{display:flex;justify-content:center;gap:4px}
#tvKeys .remote-result:not(:empty){margin:10px 0;padding:9px;background:#09162b;border-radius:12px;color:#a7e6ff;text-align:center;overflow-wrap:anywhere;font-size:14px}
#tvKeys .remote-result.error{color:#ffb5b5}
#tvKeys button{display:flex;flex:1;flex-direction:column;align-items:center;justify-content:center;min-width:0;min-height:48px;border:0;border-radius:16px;padding:4px 0;background:#ffffff0e;color:inherit;font-family:inherit;font-weight:500;touch-action:manipulation}
#tvKeys button{font-size:12px;line-height:1.3}
#tvKeys i{font-size:21px}
#tvKeys [data-key=power_on]{color:#76efc1}
#tvKeys [data-key=power_off]{color:#ff939c}
#tvKeys .remote-pad{display:grid;margin:14px auto;width:min(100%,192px);aspect-ratio:1;grid-template-columns:repeat(3,1fr);grid-template-rows:repeat(3,1fr);grid-template-areas:". up ." "left ok right" ". down .";border-radius:50%;background:#304560;box-shadow:inset 0 1px 2px #ffffff40,0 4px 8px #0003}
#tvKeys .remote-pad button{border-radius:50%;background:transparent;font-size:17px;font-weight:700}
#tvKeys .remote-pad [data-key=ok]{background:#2668eb;box-shadow:0 2px 8px #0004}
#tvKeys .remote-audio{margin-top:12px;border-top:1px solid #ffffff26;padding-top:12px}
#tvKeys .remote-media{margin-top:8px}
#tvKeys .remote-media button{font-size:11px}
#tvKeys button:hover{background:#ffffff25}
#tvKeys button:focus-visible{outline:3px solid #95dbff}
#tvKeys button:active{transform:scale(.94);background:#2765c5}
</style>
<style>
#tvConsole:fullscreen{width:100%;height:100%;padding-bottom:env(safe-area-inset-bottom)}
#tvConsole.expanded{position:fixed;inset:0;z-index:1060;background:#eef3fa;overflow:auto;padding:1rem;overscroll-behavior:contain}
#tvConsole.expanded>div:not(#tvKeys){max-width:420px;margin:auto}
#tvKeys details{margin-top:12px;text-align:center}
#tvVoiceGuide summary{display:flex;cursor:pointer;list-style:none}
#tvVoiceGuide summary::-webkit-details-marker{display:none}
#tvVoiceGuide .badge{flex-shrink:0}
#tvVoiceGuide li{padding:.25rem 0;overflow-wrap:anywhere}
#tvKeys summary{padding:8px;color:#b5d7ff}
#tvKeys .tv-numbers{display:grid;grid-template-columns:repeat(3,1fr);gap:5px}
#tvKeys [data-key^=volume]{touch-action:none;user-select:none}
</style>
<div class="form-text mb-2">Khi nói “bật tivi”, VBot ưu tiên phòng đã gán cho loa. Nếu phòng có nhiều TV, chọn một TV mặc định trong phòng hoặc nói rõ tên TV.</div>
<div id="tvConsole">
<div class="d-flex flex-wrap gap-2 align-items-center justify-content-between">
<label class="form-check form-switch mb-0"><input type="checkbox" class="form-check-input" id="tvLive"> Theo dõi trực tiếp</label>
<button type="button" class="btn btn-sm btn-outline-primary" id="tvExpand">Toàn màn hình</button></div>
<details class="small my-2" id="tvSupport"><summary>Khả năng điều khiển của TV</summary><div class="mt-2"></div></details>
<div class="text-center small py-2" id="tvLiveInfo" role="status"></div>
<section hidden id="tvSnapshot" class="border rounded-3 p-3 mb-3 text-break" aria-label="Thông tin TV">
<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2"><strong id="tvSnapshotName"></strong><span id="tvConnection" class="badge"></span></div>
<dl class="row small mb-0" id="tvFacts"></dl><small id="tvUpdated" class="text-muted"></small>
</section>
<div id="tvKeys" role="group" aria-label="Điều khiển TV"></div>
<div class="form-text mb-3">Giữ phím âm lượng để chỉnh liên tục. Dùng phím mũi tên, Enter, số và +/− khi remote ở toàn màn hình. Esc để thoát.</div>
</div>
<details class="mb-3"><summary class="fw-bold">Hẹn giờ và nguồn</summary>
<p class="form-text">Hẹn giờ cần VBot đang chạy. VBot khôi phục lịch còn hạn khi khởi động. Sửa hoặc xóa thiết bị sẽ hủy lịch.</p>
<div class="input-group mb-2"><input type="number" class="form-control" id="tvMinutes" aria-label="Số phút" min="1" max="1440" value="30"><span class="input-group-text">phút</span>
<button class="btn btn-primary" id="tvSleep">Hẹn tắt</button><button class="btn btn-outline-secondary" id="tvCancelSleep">Hủy hẹn tắt</button></div>
<div class="input-group mb-2"><input type="time" class="form-control" id="tvClock" value="22:00" aria-label="Giờ bật hoặc tắt theo đồng hồ loa">
<button class="btn btn-outline-primary" id="tvAt">Hẹn theo giờ loa</button>
<button class="btn btn-outline-secondary" id="tvRemaining">Còn bao lâu?</button></div>
<div class="d-flex gap-2 flex-wrap mb-2">
<button type="button" class="btn btn-outline-success" id="tvWake">Hẹn bật sau số phút trên</button>
<button type="button" class="btn btn-outline-success" id="tvWakeAt">Hẹn bật theo giờ loa</button>
<label class="input-group-text"><input class="form-check-input me-2 mt-0" type="checkbox" id="tvDaily">Bật mỗi ngày</label>
<button type="button" class="btn btn-outline-secondary" id="tvWakeQuery">Còn bao lâu nữa bật?</button>
<button type="button" class="btn btn-outline-secondary" id="tvCancelWake">Hủy hẹn bật</button>
</div>
<div id="tvWakeDeadline" class="form-text" role="status"></div>

<div id="tvSleepNotice" class="alert alert-warning" role="alert" hidden></div>
<div id="tvDeadline" class="form-text" role="status"></div>
<button class="btn btn-outline-danger mt-2" id="tvAllOff">Tắt tất cả TV</button></details>
<details class="mb-3"><summary>Ứng dụng và kênh yêu thích</summary>
<div id="tvFavorites" class="d-flex gap-2 flex-wrap my-2"></div>
<select id="tvFavoriteChoice" class="form-select mb-2" aria-label="Chọn ứng dụng hoặc kênh đã cấu hình"></select>
<button type="button" class="btn btn-outline-primary btn-sm" id="tvFavoriteToggle">Thêm / bỏ yêu thích</button>
<p class="form-text">Lưu riêng cho từng TV trên trình duyệt này. Thêm kênh trong cấu hình TV.</p></details>
<div id="tvAppPanel" class="mb-3" hidden>
<h6 class="fw-bold">Mở ứng dụng trên TV</h6>
<div id="tvApps" class="d-flex gap-2 flex-wrap"></div>
<div class="form-text">TV cần cài ứng dụng và hỗ trợ mở bằng liên kết. Bấm Trạng thái để kiểm tra ứng dụng đang mở.</div>
</div>
<label class="form-label fw-bold" for="tvVolume">Âm lượng tivi</label>
<div class="d-flex gap-2 align-items-center mb-3"><input class="form-range" id="tvVolume" type="range" min="0" max="100" value="25" aria-label="Âm lượng tivi"><button class="btn btn-outline-primary text-nowrap" id="tvSet">Đặt 25%</button></div>
<div class="d-flex flex-wrap gap-2 mb-3" id="tvDelta">
<button class="btn btn-outline-primary" id="tvQuieter">−5%</button>
<button class="btn btn-outline-primary" id="tvLouder">+5%</button>
<button class="btn btn-outline-secondary" id="tvPlaying">Đang phát gì?</button></div>
<div id="tvTyping" class="mb-3">
<label for="tvText" class="form-label">Nhập vào ô đang chọn trên Android TV</label>
<div class="input-group"><input class="form-control" id="tvText" autocomplete="off" maxlength="64" placeholder="nhac tre"><button class="btn btn-outline-primary" id="tvType">Gửi phím</button></div>
<div id="tvTypingHint" class="form-text text-primary text-break" aria-live="polite"></div>
<details class="border rounded mt-2 p-2">
<summary class="text-primary">Bàn phím ảo</summary>
<div id="tvKeyboard" class="mx-auto mt-2" style="max-width:31rem" role="group" aria-label="Soạn văn bản cho TV"></div>
<small class="text-muted">Các phím chỉ sửa nội dung trên trang này. Nhấn Gửi phím để nhập lên TV.</small>
</details>
<div class="form-text">Chọn ô nhập trên TV trước. Dùng chữ thường không dấu, số, khoảng trắng, dấu chấm hoặc gạch ngang. Không nhập mật khẩu. Để tìm tiếng Việt có dấu, dùng ô YouTube bên dưới.</div></div>
<label for="tvMedia" class="form-label">Tên video, ID YouTube hoặc liên kết MP3</label>
<input class="form-control mb-2" id="tvMedia" maxlength="250" placeholder="Nhạc trẻ remix">
<button type="button" id="tvMaster" class="btn btn-outline-danger">Tìm bài loa chủ đang phát trên YouTube</button>
<button id="tvYoutube" class="btn btn-danger"><i class="bi bi-youtube"></i> Phát YouTube</button>
<button id="tvSearch" class="btn btn-outline-danger">Tìm trên YouTube</button>
<button id="tvURL" class="btn btn-outline-primary">Phát MP3</button>
</div></div>
</div>
<div class="col-xl-5"><div class="card"><div class="card-body">
<h5 class="card-title" id="tvTitle">Thêm TV</h5>
<form id="tvEditor">
<label class="form-check mb-3"><input class="form-check-input" type="checkbox" id="tvRoomDefault"> TV ưu tiên khi gọi tên phòng</label>
<details class="mb-3"><summary>Ánh xạ kênh VTV</summary>
<label for="tvStations" class="form-text">Nhập từng dòng theo số kênh đã dò trên TV. Ví dụ VTV3 = 8. TV cần hỗ trợ chuyển kênh bằng số.</label>
<textarea class="form-control" rows="3" id="tvStations" placeholder="VTV3 = 8"></textarea></details>
<details class="mb-3"><summary>Ứng dụng Android TV tùy chỉnh</summary>
<label class="form-text" for="tvCustom">Mỗi dòng nhập tên, các tên khác ngăn bằng | và liên kết HTTPS. Ví dụ “Mở ứng dụng Tin tức trên tivi phòng khách”.</label>
<textarea class="form-control" rows="3" id="tvCustom" placeholder="Tin tức|Thời sự = https://example.org/"></textarea></details>
<?php foreach (['name'=>'Tên TV','room'=>'Phòng','aliases'=>'Tên khác, cách nhau bằng dấu phẩy','ip'=>'IPv4 trong LAN','mac'=>'MAC cho Wake-on-LAN (tùy chọn)'] as $field=>$label): ?>
<label class="form-label" for="tv_<?=$field?>"><?=$label?></label>
<input class="form-control mb-3" id="tv_<?=$field?>" name="<?=$field?>" <?=$field==='name'?'required':''?>>
<?php endforeach;?>
<fieldset><legend class="fs-6">Giao thức theo thứ tự ưu tiên</legend>
<div id="tvChecks" class="mb-3"></div></fieldset>
<details class="mb-3"><summary>Ánh xạ IR qua VBot One Hub</summary>
<label for="tvIR" class="form-text">Nhập tên các lệnh đã học ở IR nội bộ theo mẫu JSON.</label>
<textarea class="form-control" rows="3" id="tvIR" placeholder='{"volume_up":"TV tăng âm lượng"}'></textarea></details>
<button class="btn btn-success" type="submit">Lưu thiết bị</button>
<button type="button" class="btn btn-light" id="tvReset">Nhập lại</button>
</form>
</div></div>
<div class="card"><div class="card-body">
<h5 class="card-title"><i class="bi bi-mic"></i> Hướng dẫn điều khiển TV bằng giọng nói</h5>
<p>Chọn thiết bị ở mục Điều khiển và ghép đôi. Gọi VBot rồi nói một trong các câu sau.</p>
<div id="tvVoiceGuide" class="accordion accordion-flush"></div>
<div class="alert alert-info mt-3 mb-0">Sau một lệnh thành công, bạn có thể gọi VBot và nói ngắn gọn “Tăng âm lượng”, “Tua tiến 30 giây”, “Đang phát bài gì?”, “Hẹn 30 phút nữa tắt”, “Hủy hẹn tắt” hoặc “Phát tiếp” trong thời gian ghi nhớ TV (mặc định 90 giây). Bạn cũng có thể nói “Mở YouTube”, “Tắt đi” hoặc “Quên tivi”. Mỗi loa nhớ riêng. Dừng hoặc tắt TV sẽ kết thúc lượt ghi nhớ.</div>
<p class="form-text mb-0">Nếu nhiều TV cùng phòng, hãy đặt tên riêng như “Tivi cạnh cửa”. VBot ưu tiên tên bắt đầu bằng “Tivi”, sau đó đến tên khác đầu tiên, phòng và cuối cùng là tên thiết bị.</p>
</div></div></div>
</div></section><details class="card card-body py-3 mb-3">
<summary class="fw-bold text-primary">Lịch sử điều khiển TV</summary>
<p class="form-text">Giữ tối đa 80 lượt trong bộ nhớ khi bật ghi nhật ký TV. Tự xóa khi VBot dừng. Không ghi lần đọc trạng thái thành công.</p>
<div><button type="button" class="btn btn-outline-primary btn-sm" id="tvHistory">Tải lịch sử</button>
<button type="button" class="btn btn-outline-danger btn-sm" id="tvClearHistory">Xóa lịch sử</button></div>
<div id="tvEvents" class="mt-2 overflow-auto" style="max-height:22rem" role="status"></div>
</details>
</main>
<?php include 'html_footer.php';include 'html_js.php'; ?>
<script>
(()=>{
const el=id=>document.getElementById(id), form=el('tvEditor'), target=el('tvTarget'), proto=el('tvProtocol');
const protocols={android_tv:'Android TV / Google TV',google_cast:'Google Cast',samsung:'Samsung Tizen',lg_webos:'LG webOS',sony:'Sony BRAVIA IP',dlna:'DLNA',ir:'IR qua One Hub'};
const labels={status:'Trạng thái',power_on:'Bật',power_off:'Tắt',volume_down:'Giảm âm',volume_up:'Tăng âm',mute:'Tắt tiếng',play:'Phát',pause:'Tạm dừng',stop:'Dừng',next:'Bài sau',previous:'Bài trước',home:'Trang chủ',back:'Quay lại',left:'←',up:'↑',ok:'OK',down:'↓',right:'→'};
 const supportLabels={...labels,youtube:'YouTube',open_app:'Mở ứng dụng',channel_up:'Kênh sau',channel_down:'Kênh trước',
  adjust_volume:'Chỉnh âm lượng tương đối',set_volume:'Đặt mức âm lượng',text:'Nhập chữ',search:'Tìm kiếm',digit:'Phím số',
  channel:'Chọn kênh',input:'Nguồn vào',hdmi:'HDMI',forward:'Tua tiến',rewind:'Tua lùi',play_url:'Phát liên kết',seek:'Tua theo thời gian'};
let devices=[],caps={},appsAvailable={},nativeApps={},editing='',identity='',busy=false;
let stream,hold,volumeEdited=false;
function snapshot(d){
 const device=devices.find(x=>x.id===target.value);
 if(!device||d.device_id&&d.device_id!==device.id)return;
 const s=d.status||{},v=s.volume,ok=d.success&&d.verified!==false;
 const percent=Number.isFinite(v?.level)&&v.max>0?Math.min(100,Math.max(0,Math.round(v.level*100/v.max))):null;
 const apps={'com.google.android.tv.remote.service':'Dịch vụ điều khiển Android TV','com.google.android.youtube.tv':'YouTube','youtube.leanback.v4':'YouTube','com.netflix.ninja':'Netflix','com.google.android.tvlauncher':'Trang chủ Android TV','com.webos.app.livetv':'Truyền hình'};
 const states={PLAYING:'Đang phát',PAUSED:'Tạm dừng',BUFFERING:'Đang tải',IDLE:'Đang chờ'};
 const timer=t=>t>Date.now()/1000?'Còn '+Math.ceil((t-Date.now()/1000)/60)+' phút':'Chưa đặt';
 el('tvSnapshot').hidden=false;
 el('tvSnapshotName').textContent=device.spoken_name||device.name;
 el('tvConnection').textContent=ok?'Trực tuyến':d.success===false?'Không kết nối được':'Chưa xác nhận';
 el('tvConnection').className='badge '+(ok?'bg-success':'bg-secondary');
 const facts=el('tvFacts');facts.replaceChildren();
 const rows=[['Thiết bị',device.name],['Giao thức',protocols[d.protocol]||d.protocol]];
 if(ok){
  rows.push(['Nguồn',s.power===true?'Đang bật':s.power===false?'Đang tắt':null]);
  if(s.power!==false){
   rows.push(['Ứng dụng',apps[s.app]||s.app],['Phát lại',states[s.state]],['Nội dung',s.state==='IDLE'?null:[s.title,s.artist].filter(Boolean).join(' · ')],['Âm lượng',percent===null?null:percent+'%'],['Tắt tiếng',typeof v?.muted==='boolean'?(v.muted?'Có':'Không'):null]);
   if(percent!==null&&!volumeEdited&&document.activeElement!==el('tvVolume')){
    el('tvVolume').value=percent;el('tvSet').textContent='Đặt '+percent+'%';
   }
  }
  for(const [key,label] of [['sleep_until','Hẹn tắt'],['wake_until','Hẹn bật']]){
   if(key in d)device[key]=d[key];
   rows.push([label,timer(device[key])]);
  }
 }
 for(const [label,value] of rows){
  const dt=document.createElement('dt'),dd=document.createElement('dd');
  dt.className='col-5';dd.className='col-7 mb-1';dt.textContent=label;dd.textContent=value||'Chưa có dữ liệu';facts.append(dt,dd);
 }
 el('tvUpdated').textContent='Kiểm tra lúc '+new Date().toLocaleTimeString('vi-VN');
}
function stopHold(){clearTimeout(hold);hold=null}
function watch(){
 stream?.abort();stream=null;
 const info=el('tvLiveInfo'), id=target.value, protocol=proto.value;
 info.textContent='';
 if(!el('tvLive').checked||document.hidden||!id||el('tvLive').disabled)return;
 stream=new AbortController();
 const signal=stream.signal;
 info.textContent='Đang kết nối…';
 async function read(){
  let delay=1200, received=false;
  const attempt=new AbortController();
  const stop=()=>attempt.abort();
  signal.addEventListener('abort',stop,{once:true});
  let timer=setTimeout(stop,20000);
  try{
   const response=await fetch('includes/php_ajax/Television_Control.php',{method:'POST',signal:attempt.signal,
    headers:{'X-CSRF-Token':window.VBOT_CSRF_TOKEN},body:new URLSearchParams({payload:JSON.stringify({action:'watch',id,protocol})})});
   if(response.status===503)throw Error('API VBot đang tạm ngừng');
   if(!response.headers.get('Content-Type')?.includes('text/event-stream'))throw Error((await response.json()).message);
   const reader=response.body.getReader(), decoder=new TextDecoder();let buffer='';
   while(!signal.aborted){
    const {value,done}=await reader.read();if(done)break;
    buffer+=decoder.decode(value,{stream:true});
    const blocks=buffer.split('\n\n');buffer=blocks.pop();
    for(const block of blocks){
     if(!block.startsWith('data: ')||signal.aborted)continue;
     const d=JSON.parse(block.slice(6));
     received=true;
     clearTimeout(timer);
     timer=setTimeout(stop,20000);
     const confirmed=d.success&&d.verified!==false;
     delay=confirmed?1200:15000;
     snapshot(d);
     info.textContent=confirmed?'':'Chưa xác nhận kết nối · '+(d.message||'Kiểm tra TV');
     info.className='text-center small py-2 '+(confirmed?'text-success':'text-warning');

    }
   }
   if(!received)throw Error('Chưa nhận được trạng thái TV');
  }catch(e){
   if(!signal.aborted){
    snapshot({success:false});
    info.className='text-center small py-2 text-warning';
    info.textContent=(attempt.signal.aborted?'TV hết thời gian chờ':'Mất kết nối theo dõi TV')+' · Thử lại sau 15 giây';
    delay=15000;
   }
  }finally{
   clearTimeout(timer);
   signal.removeEventListener('abort',stop);
   stop();
  }
  if(!signal.aborted)setTimeout(()=>{if(!signal.aborted)read()},delay);
 }
 read();
}
function message(text,error=false){
 const box=el('tvMessage');box.textContent=text;box.className='alert alert-'+(error?'danger':'info');
}
async function send(payload){
 const display=payload.action==='control'?el('tvRemoteResult'):null;
 if(busy){
  if(display)display.textContent='Đang xử lý lệnh trước, vui lòng chờ.';
  return null;
 }
 if(display){
  display.classList.remove('error');
  display.textContent=payload.command==='status'?'Đang đọc trạng thái TV…':'Đang gửi lệnh…';
 }
 busy=true;
 try{
  if(display && !payload.request_id && window.crypto?.getRandomValues){
   payload={...payload,request_id:Array.from(crypto.getRandomValues(new Uint8Array(16)),x=>x.toString(16).padStart(2,'0')).join('')};
  }
  if(!display&&typeof loading==='function')loading('show');
  const r=await fetch('includes/php_ajax/Television_Control.php',{method:'POST',headers:{'X-CSRF-Token':window.VBOT_CSRF_TOKEN},body:new URLSearchParams({payload:JSON.stringify(payload)})});
  if(r.status===503)throw Error('Dịch vụ VBot chưa sẵn sàng. Hãy kiểm tra trạng thái TV trước khi gửi lại.');
  const d=await r.json().catch(()=>{throw Error('Không đọc được phản hồi điều khiển TV. Hãy kiểm tra kết nối.')});
  if(payload.id===target.value&&payload.protocol===proto.value){
   if(['status','now_playing'].includes(payload.command) ||
      (payload.command==='power_off' && d.verified && d.status?.power===false))snapshot(d);
   if(payload.command==='set_volume'&&d.success&&payload.value===el('tvVolume').valueAsNumber)volumeEdited=false;
  }
  if(!d.success)throw Error(d.message||'Lệnh TV thất bại.');
  const detail=['status','now_playing'].includes(payload.command)?(d.verified===false?d.message:'Đã đọc trạng thái TV'):d.message;
  const result=(detail||'Đã gửi lệnh')+(d.protocol?' · '+(protocols[d.protocol]||d.protocol):'');
  if(display)display.textContent=result;
  if(payload.command==='power_off'||payload.command==='all_off'){
   for(const device of devices)if(payload.command==='all_off'||device.id===payload.id)device.sleep_until=null;
   if(payload.id===target.value||payload.command==='all_off')el('tvDeadline').textContent='';
  }
  if(detail&&(!display||display.isConnected))message(result);
  el('tvMode').textContent='· '+d.transport;
  return d;
 }catch(e){
  if(display){display.classList.add('error');display.textContent=e.message}
  if(!display||display.isConnected)message(e.message,true);
  return null
 }
 finally{busy=false;if(!display&&typeof loading==='function')loading('hide')}
}
function button(parent,label,fn){
 const b=document.createElement('button');b.type='button';b.className='btn btn-sm btn-outline-primary';b.textContent=label;b.onclick=fn;parent.append(b);
}
function renderFavorites(d,available,apps){
 const list=el('tvFavorites'),choice=el('tvFavoriteChoice'),toggle=el('tvFavoriteToggle');
 list.replaceChildren();choice.replaceChildren();toggle.disabled=true;
 if(!d)return;
 const storage='vbot.tv.favorites.'+d.id;
 const options=[];
 if(available.has('open_app'))for(const [key,title] of apps)options.push(['open_app',key,title]);
 if(available.has('channel'))for(const [name,n] of Object.entries(d.stations||{}))options.push(['channel',n,name+' · '+n]);
 let saved=[];
 try{const raw=JSON.parse(localStorage.getItem(storage)||'[]');if(Array.isArray(raw))saved=raw;}catch(e){}
 for(const [cmd,value,title] of options){
   const id=JSON.stringify([cmd,value]);
   choice.add(new Option((saved.includes(id)?'★ ':'')+title,id));
   if(saved.includes(id))button(list,title,()=>control(cmd,value));
 }
 toggle.disabled=!options.length;
 toggle.onclick=()=>{
   const id=choice.value;
   if(!id)return;
   try{
     localStorage.setItem(storage,JSON.stringify(saved.includes(id)?saved.filter(k=>k!==id):[...saved,id]));
     renderFavorites(d,available,apps);choice.value=id;
   }catch(e){el('tvMessage').textContent='Trình duyệt không cho lưu mục yêu thích.'}
 };
}
function updateSleepNotice(){
 const d=devices.find(x=>x.id===target.value),box=el('tvSleepNotice');
 const seconds=Math.ceil((d?.sleep_until||0)-Date.now()/1000);
 box.hidden=seconds<=0||seconds>60;
 if(!box.hidden)box.textContent='TV sẽ tắt sau '+seconds+' giây. Hủy hẹn nếu muốn tiếp tục xem.';
}
setInterval(updateSleepNotice,1000);
function renderRemote(available){
 const remote=el('tvKeys');
 remote.replaceChildren();
 const icons={status:'info-circle',power_on:'power',power_off:'power',back:'arrow-return-left',home:'house-door',
  volume_down:'volume-down-fill',mute:'volume-mute-fill',volume_up:'volume-up-fill',
  previous:'skip-start-fill',play:'play-fill',pause:'pause-fill',stop:'stop-fill',next:'skip-end-fill',
  up:'chevron-up',down:'chevron-down',left:'chevron-left',right:'chevron-right'};
 const directions={up:'Lên',down:'Xuống',left:'Trái',right:'Phải'};
 function group(name,keys,style=''){
  const row=document.createElement('div'),pad=style==='remote-pad';
  row.className=pad?style:'remote-row '+style;
  row.setAttribute('role','group');row.setAttribute('aria-label',name);
  for(const key of keys){
   if(!available.has(key))continue;
   const b=document.createElement('button');
   b.type='button';b.dataset.key=key;b.onclick=()=>control(key);
   if(key==='volume_up'||key==='volume_down'){
    let repeated=false;
    b.onpointerdown=e=>{
     if(!e.isPrimary||e.button!==0)return;
     stopHold();repeated=false;b.setPointerCapture(e.pointerId);
     const end=Date.now()+6000;
     function repeat(){
      if(Date.now()>end||!b.isConnected)return stopHold();
      if(!busy){repeated=true;control(key)}
      hold=setTimeout(repeat,350);
     }
     hold=setTimeout(repeat,480);
    };
    b.onpointerup=b.onpointercancel=b.onlostpointercapture=stopHold;
    b.oncontextmenu=e=>e.preventDefault();
    b.onclick=e=>{if(!repeated||!e.detail)control(key);repeated=false};
   }
   b.title=directions[key]||labels[key];b.setAttribute('aria-label',b.title);
   if(pad)b.style.gridArea=key;
   if(icons[key]){
    const i=document.createElement('i');i.className='bi bi-'+icons[key];i.setAttribute('aria-hidden','true');b.append(i);
   }
   if(!directions[key])b.append(labels[key]);
   row.append(b);
  }
  if(row.childElementCount)remote.append(row);
 }
 group('Nguồn và trạng thái',['power_on','status','power_off']);
 if(Object.keys(labels).some(key=>available.has(key))){
  const result=document.createElement('div');
  result.id='tvRemoteResult';result.className='remote-result';
  remote.append(result);
 }
 group('Điều hướng',['up','left','ok','right','down'],'remote-pad');
 group('Điều hướng ứng dụng',['back','home'],'remote-media');
 group('Âm lượng',['volume_down','mute','volume_up'],'remote-audio');
 group('Phát nội dung',['previous','play','pause','stop','next'],'remote-media');
 function extra(title,items,grid=false){
  const row=document.createElement('div');row.className=grid?'tv-numbers':'remote-row remote-media';
  for(const [key,label,value] of items)if(available.has(key))button(row,label,()=>control(key,value));
  if(!row.childElementCount)return;
  const panel=document.createElement('details'),summary=document.createElement('summary');
  summary.textContent=title;panel.append(summary,row);remote.append(panel);
 }
 extra('Kênh và phím số',[...Array.from('123456789',n=>['digit',n,+n]),['channel_down','Kênh −'],['digit','0',0],['channel_up','Kênh +']],true);
 extra('Nguồn vào',[['input','Nguồn'],...[1,2,3,4].map(n=>['hdmi','HDMI '+n,n])]);
 extra('Tua video',[['rewind','Tua lùi'],['forward','Tua tiến'],['seek','−30 giây',-30],['seek','+30 giây',30]]);
}
function edit(d={}){
 form.reset();editing=d.id||'';identity=d.identity||'';
 el('tvRoomDefault').checked=!!d.room_default;
 el('tvCustom').value=Object.entries(d.apps||{}).map(([k,v])=>k+' = '+v).join('\n');
 for(const k of ['name','room','aliases','ip','mac'])form.elements[k].value=k==='aliases'?(d[k]||[]).join(', '):d[k]||'';
 el('tvIR').value=JSON.stringify(d.ir||{});
 el('tvTitle').textContent=editing?'Sửa '+d.name:'Thêm TV';
 el('tvStations').value=Object.entries(d.stations||{}).map(([k,v])=>k.toUpperCase()+' = '+v).join('\n');
 for(const b of el('tvChecks').querySelectorAll('input'))b.checked=(d.protocols||[]).includes(b.value);
 el('tv_name').focus();
}
for(const [id,label] of Object.entries(protocols)){
 const row=document.createElement('label'),box=document.createElement('input');
 row.className='d-block mb-2';box.type='checkbox';box.value=id;box.className='form-check-input me-2';row.append(box,label);el('tvChecks').append(row);
}
function row(parent,d,saved){
 const div=document.createElement('div');div.className='border-bottom py-3 d-flex flex-wrap align-items-center gap-2';
 const name=document.createElement('strong');name.textContent=(d.brand?d.brand+' · ':'')+d.name+' · '+d.ip;div.append(name);
 const line=document.createElement('small');line.className='w-100 text-secondary text-break';
 line.textContent=d.protocols.map(x=>protocols[x]).join(' / ')+(saved?' · ID '+d.id:'');div.append(line);
 button(div,saved?'Sửa':'Chọn',()=>edit(d));
 if(saved){
  button(div,'Điều khiển',()=>{target.value=d.id;refresh();target.focus()});
  button(div,'Quên TV',async()=>{if(confirm('Xóa TV và khóa ghép đôi?')&&await send({action:'delete',id:d.id})){edit();await load()}});
 }
 parent.append(div);
}
async function load(){
 const data=await send({action:'list'});if(!data)return;
 devices=data.devices;caps=data.caps;appsAvailable=data.apps||{};nativeApps=data.native_apps||{};
 const box=el('tvSaved');box.replaceChildren();target.replaceChildren();
 for(const d of devices){row(box,d,true);target.add(new Option([d.name,d.room,d.ip].filter(Boolean).join(' · '),d.id))}
 if(!devices.length)box.textContent='Chưa lưu TV nào.';
 if(devices.some(d=>d.id===data.default_device))target.value=data.default_device;
 refresh();message(data.active?'Chọn TV đã lưu hoặc quét khi TV và loa cùng mạng.':'Television đang tắt. Hãy bật trong Cấu hình, lưu và khởi động lại VBot.');
}
function refresh(){
 proto.replaceChildren(new Option('Tự chọn',''));
 const d=devices.find(x=>x.id===target.value);
 if(d)for(const p of d.protocols)proto.add(new Option(protocols[p],p));
 render();
}
function render(){
 el('tvDaily').checked=false;volumeEdited=false;el('tvSnapshot').hidden=true;
 const d=devices.find(x=>x.id===target.value),available=new Set();
 if(d){
  for(const p of (proto.value?[proto.value]:d.protocols))for(const k of (p==='ir'?Object.keys(d.ir):caps[p]||[]))available.add(k);
  if(d.mac&&!proto.value)available.add('power_on');
 }
 const support=el('tvSupport');
 support.hidden=!d;
 const list=support.querySelector('div');
 list.replaceChildren();
 for(const p of d?(proto.value?[proto.value]:d.protocols):[]){
  const row=document.createElement('p');
  row.className='mb-1';
  const keys=p==='ir'?Object.keys(d.ir||{}):caps[p]||[];
  row.textContent=(protocols[p]||p)+' · '+keys.map(k=>supportLabels[k]||k).join(', ');
  list.append(row);
 }
 renderRemote(available);
 el('tvTyping').hidden=!available.has('text');
 el('tvText').value='';
 updateTyping();
 el('tvSearch').hidden=!available.has('search');
 el('tvQuieter').hidden=el('tvLouder').hidden=!available.has('adjust_volume');
 el('tvPlaying').hidden=!available.has('status');
 stopHold();el('tvLive').disabled=!available.has('status')||!!d?.pin_pending;
 el('tvLive').checked=false;watch();
 for(const id of ['tvWake','tvWakeAt','tvWakeQuery','tvCancelWake','tvDaily'])el(id).disabled=!(d?.mac&&d?.ip);
 el('tvWakeDeadline').textContent=d?.wake_until>Date.now()/1000?'Hẹn gửi Wake-on-LAN lúc '+new Date(d.wake_until*1000).toLocaleString('vi-VN'):'Hẹn bật cần lưu IP, MAC và bật Wake-on-LAN trên TV.';
 el('tvDeadline').textContent=d?.sleep_until>Date.now()/1000?'Hẹn tắt lúc '+new Date(d.sleep_until*1000).toLocaleString('vi-VN'):'';
 const drivers=proto.value?[proto.value]:(d?.protocols||[]);
 const appList=Object.entries(appsAvailable).filter(([key])=>drivers.some(p=>p==='android_tv'||nativeApps[p]?.includes(key)));
 const customApps=drivers.includes('android_tv')?d?.apps||{}:{};
 renderFavorites(d,available,[...appList,...Object.keys(customApps).map(key=>[key.split('|')[0].trim(),key.split('|')[0].trim()])]);
 const shortcuts=el('tvApps');shortcuts.replaceChildren();
 if(available.has('open_app')){
  for(const [key,title] of appList){
   button(shortcuts,title,()=>control('open_app',key));
   shortcuts.lastElementChild.className='btn rounded-pill '+(key==='youtube'?'btn-danger':'btn-outline-primary');
  }
  for(const name of Object.keys(customApps)){
   const title=name.split('|')[0].trim();
   button(shortcuts,title,()=>control('open_app',title));
  }
 }
 el('tvAppPanel').hidden=!shortcuts.childElementCount;
 const guide=el('tvVoiceGuide'), tv=d?.spoken_name||'tivi phòng khách';
 guide.replaceChildren();
 const examples=[
  ['Hẹn bật bằng Wake-on-LAN',d?.mac?[['power_on','Bật',' sau 15 phút'],['power_on','Hẹn bật',' lúc 7 giờ sáng'],['power_on','Bật',' lúc 7 giờ sáng mỗi ngày'],['power_on','Hủy hẹn bật']]:[]],
  ['Hẹn giờ tắt',[['power_off','Tắt',' sau 30 phút'],['power_off','Tắt',' lúc 10 giờ tối'],['power_off','Bao lâu nữa',' tắt?'],['power_off','Hủy hẹn tắt']]],
  ['Lệnh liên tiếp',[['youtube','Mở nhạc trên',' và đặt âm lượng 30 phần trăm'],['power_on','Bật',' rồi mở Netflix']]],
  ['Trạng thái và nguồn',[['status','Kiểm tra'],['power_on','Bật'],['power_off','Tắt']]],
  ['Tìm kiếm và phát nội dung',[['youtube','Mở nhạc trẻ remix lên'],['youtube','Phát phim hoạt hình trên'],['search','Tìm phim hành động trên'],['status','', ' đang phát bài gì?']]],
  ['Mở ứng dụng',[...appList.map(([,title])=>['open_app','Mở '+title+' trên']),
   ...Object.keys(customApps).flatMap(names=>names.split('|').map(name=>['open_app','Mở ứng dụng '+name.trim()+' trên']))]],
  ['Kênh và nguồn vào',[...Object.keys(d?.stations||{}).map(k=>['channel','Mở '+k.toUpperCase()+' trên']),['hdmi','Chuyển',' sang HDMI 2'],['input','Chuyển nguồn trên'],['channel','Chuyển',' sang kênh 5'],['channel_up','Kênh tiếp theo trên'],['channel_down','Kênh trước trên']]],
  ['Âm lượng',[['volume_up','Tăng âm lượng'],['volume_down','Giảm âm lượng'],['mute','Tắt tiếng'],['set_volume','Đặt âm lượng',' 50 phần trăm'],['adjust_volume','Tăng âm lượng',' thêm 10 phần trăm'],['adjust_volume','Giảm âm lượng',' đi 5 phần trăm']]],
  ['Tua video',[['forward','Tua tiến trên'],['rewind','Tua lùi trên'],['seek','Tua tiến 30 giây trên'],['seek','Tua lùi 30 giây trên']]],
  ['Điều khiển phát',[['pause','Tạm dừng'],['play','Phát tiếp'],['next','Chuyển bài'],['previous','Bài trước'],['stop','Dừng']]],
  ['Điều hướng',[['home','Về trang chủ'],['back','Quay lại'],['left','Sang trái trên'],['right','Sang phải trên'],['up','Di chuyển lên trên'],['down','Di chuyển xuống trên'],['ok','Chọn OK trên']]]
 ];
 for(const [heading,commands] of examples){
  const list=document.createElement('ul');
  for(const [key,phrase,end=''] of commands){
   if(d&&!available.has(key))continue;
   const item=document.createElement('li');
   const sentence=(phrase+' '+tv+end).trim();
   item.textContent=sentence.charAt(0).toUpperCase()+sentence.slice(1)+(end.endsWith('?')?'':'.');list.append(item);
  }
  if(list.childElementCount){
   const group=document.createElement('details');
   group.className='accordion-item';
   const title=document.createElement('summary');
   title.className='accordion-button collapsed fw-semibold gap-2 py-3 px-2';
   title.textContent=heading;
   const count=document.createElement('span');
   count.className='badge rounded-pill bg-secondary';
   count.textContent=list.childElementCount+' câu';
   title.append(count);
   group.addEventListener('toggle',()=>title.classList.toggle('collapsed',!group.open));
   list.className='mb-0 py-2 ps-4 pe-2 text-break';
   group.append(title,list);
   guide.append(group);
  }
 }
 if(devices.length>1){
  const note=document.createElement('p');note.className='text-danger';
  note.textContent='“Tắt tất cả tivi” gửi lệnh tắt tới mọi TV đã lưu, kể cả TV ở phòng khác.';
  guide.append(note);
 }
 el('tvPair').disabled=!d||!['android_tv','samsung','lg_webos','sony'].includes(proto.value);
 const android=d&&d.protocols.includes('android_tv');
 el('tvPin').hidden=!(android&&d.pin_pending);
 el('tvPairHint').textContent=!d?'Chọn một TV đã lưu.':
  ['lg_webos','samsung'].includes(proto.value)?
   ((d.paired||[]).includes(proto.value)?'Đã lưu khóa trên loa. Nếu TV đã xóa quyền, hãy ghép đôi lại.':
    'Bật TV, nhấn Ghép đôi rồi chọn Cho phép trên màn hình TV. Chỉ ghép đôi từng TV một.'):
  android&&(!proto.value||proto.value==='android_tv')?
   (d.android_paired?'Đã lưu ghép đôi Android TV. Chế độ Tự chọn ưu tiên mở YouTube trực tiếp trên TV.':
    'Để phát YouTube trực tiếp, chọn Android TV / Google TV, nhấn Ghép đôi và nhập mã trên TV trong 90 giây. Nếu Cast chỉ hiện Ready to cast, hãy thử cách này.'):
   'Chọn từng giao thức để ghép đôi. Với LG và Samsung, xác nhận trên TV.';
 el('tvVolume').disabled=el('tvSet').disabled=!available.has('set_volume');el('tvMaster').disabled=el('tvYoutube').disabled=!available.has('youtube');el('tvURL').disabled=!available.has('play_url');
 el('tvClose').disabled=!d;
}
function control(command,value){if(target.value)return send({action:'control',id:target.value,protocol:proto.value,command,value})}
target.onchange=refresh;proto.onchange=render;
el('tvLive').onchange=watch;
el('tvVolume').oninput=e=>{volumeEdited=true;el('tvSet').textContent='Đặt '+e.target.value+'%'};
el('tvExpand').onclick=()=>{
 const panel=el('tvConsole'),big=panel.classList.toggle('expanded');
 el('tvExpand').textContent=big?'Thu nhỏ':'Toàn màn hình';
 el('tvExpand').setAttribute('aria-expanded',String(big));
 if(big&&panel.requestFullscreen)panel.requestFullscreen().catch(()=>{});
 else if(!big&&document.fullscreenElement===panel)document.exitFullscreen().catch(()=>{});
 el('tvExpand').blur();
};
document.addEventListener('fullscreenchange',()=>{
 if(!document.fullscreenElement&&el('tvConsole').classList.contains('expanded'))el('tvExpand').click();
});
window.addEventListener('blur',stopHold);
window.addEventListener('pagehide',()=>{stopHold();stream?.abort()});
document.addEventListener('visibilitychange',()=>{stopHold();watch()});
document.addEventListener('keydown',e=>{
 if(!el('tvConsole').classList.contains('expanded')||e.altKey||e.metaKey||e.ctrlKey)return;
 if(e.key==='Escape')return el('tvExpand').click();
 if(e.target.closest('button,input,textarea,select,summary'))return;
 const key=({ArrowUp:'up',ArrowDown:'down',ArrowLeft:'left',ArrowRight:'right',Enter:'ok','+':'volume_up','-':'volume_down'})[e.key];
 if(key){e.preventDefault();if(!busy)el('tvKeys').querySelector('[data-key="'+key+'"]')?.click()}
 else if(/^\d$/.test(e.key)&&!e.repeat&&el('tvKeys').querySelector('.tv-numbers'))control('digit',+e.key);
});
async function sleepTimer(n){
 const d=devices.find(x=>x.id===target.value);
 if(!d||!Number.isInteger(n))return;
 const result=await control('sleep',n);
 if(result?.success){d.sleep_until=result.sleep_until;if(target.value===d.id)el('tvDeadline').textContent=result.message}
}
el('tvSleep').onclick=()=>{if(el('tvMinutes').reportValidity())sleepTimer(el('tvMinutes').valueAsNumber)};
el('tvCancelSleep').onclick=()=>sleepTimer(0);
async function clockAction(command,value){
 const d=devices.find(x=>x.id===target.value);if(!d)return;
 const result=command==='wake_at'?await send({action:'control',id:d.id,protocol:proto.value,command,value,daily:el('tvDaily').checked}):await control(command,value);
 if(result?.success&&command.startsWith('wake')){
  d.wake_until=result.wake_until;
  if(target.value===d.id)el('tvWakeDeadline').textContent=result.message;
  return;
 }
 if(result?.success){d.sleep_until=result.sleep_until;if(target.value===d.id)el('tvDeadline').textContent=result.message}
}
el('tvWake').onclick=()=>{if(el('tvMinutes').reportValidity())clockAction('wake',el('tvMinutes').valueAsNumber)};
el('tvWakeAt').onclick=()=>clockAction('wake_at',el('tvClock').value);
el('tvWakeQuery').onclick=()=>clockAction('wake_query');
el('tvCancelWake').onclick=()=>clockAction('wake',0);
el('tvAt').onclick=()=>clockAction('sleep_at',el('tvClock').value);
el('tvRemaining').onclick=()=>clockAction('sleep_query');
el('tvSearch').onclick=()=>control('search',el('tvMedia').value.trim());
el('tvPlaying').onclick=()=>control('now_playing');
el('tvQuieter').onclick=()=>control('adjust_volume',-5);
el('tvLouder').onclick=()=>control('adjust_volume',5);
function tvPlainKeys(value){
 return value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/đ/g,'d');
}
function updateTyping(){
 const input=el('tvText'), text=tvPlainKeys(input.value);
 const valid=/^[a-z0-9 .-]{1,64}$/.test(text);
 el('tvTypingHint').textContent=!input.value?'':!valid?'Có ký tự không hỗ trợ. Hãy sửa trước khi gửi.':
   (text===input.value?'':'Sẽ gửi “'+text+'” · ')+text.length+'/64';
 return valid?text:'';
}
el('tvText').oninput=updateTyping;
el('tvType').onclick=()=>{
 const text=updateTyping();
 if(text) return control('text',text);
 el('tvText').focus();
};
el('tvText').onkeydown=e=>{
 if(e.key==='Enter'&&!e.isComposing&&!e.repeat){e.preventDefault();el('tvType').click();}
};
for(const keys of ['1234567890','qwertyuiop','asdfghjkl','zxcvbnm.-',['Xóa hết','Khoảng trắng','Xóa ký tự']]){
 const row=document.createElement('div');
 row.className='d-flex gap-1 mb-1 justify-content-center';
 for(const key of keys){
  const btn=document.createElement('button');
  btn.type='button';btn.className='btn btn-sm btn-outline-secondary flex-fill px-0';
  btn.style.minHeight='40px';btn.textContent=key;
  btn.onclick=()=>{
   const input=el('tvText');
   let a=input.selectionStart,b=input.selectionEnd;
   let insert=key.length===1?key:key==='Khoảng trắng'?' ':'';
   if(key==='Xóa hết'){a=0;b=input.value.length;}
   if(key==='Xóa ký tự'&&a===b&&a>0)a-=Array.from(input.value.slice(0,a)).pop().length;
   if(input.value.length-b+a+insert.length<=64)input.setRangeText(insert,a,b,'end');
   updateTyping();
  };
  row.append(btn);
 }
 el('tvKeyboard').append(row);
}
async function showHistory(clear){
 if(clear&&!confirm('Xóa lịch sử điều khiển tất cả TV?'))return;
 const box=el('tvEvents');
 box.textContent='Đang tải…';
 const data=await send({action:clear?'history_clear':'history'});
 if(!data?.events){box.textContent='Chưa đọc được lịch sử. Kiểm tra VBot và API.';return;}
 box.textContent=!data.enabled?'Đang tắt ghi nhật ký TV.':data.events.length?'':'Chưa có lệnh.';
 for(const e of data.events){
  const line=document.createElement('div'),tv=devices.find(d=>d.id===e.id);
  line.className='border-bottom py-2 '+(e.success?'':'text-danger');
  line.textContent=[new Date(e.at*1000).toLocaleString('vi-VN'),tv?.spoken_name||tv?.name||e.id||'TV',
   supportLabels[e.command]||e.command,e.protocol,e.ms+' ms',e.success?'Đã gửi':'Chưa xác nhận'].filter(Boolean).join(' · ');
  box.append(line);
 }
}
el('tvHistory').onclick=()=>showHistory(false);
el('tvClearHistory').onclick=()=>showHistory(true);
el('tvAllOff').onclick=()=>{if(confirm('Tắt tất cả TV đã lưu?'))control('all_off')};
el('tvClose').onclick=async()=>{
 el('tvLive').checked=false;watch();
 const id=target.value;
 if(await send({action:'cancel',id})){
  const saved=devices.find(x=>x.id===id);
  if(saved)saved.pin_pending=false;
  render();
 }
};
async function finishPair(id, hint){
 const saved=devices.find(x=>x.id===id);
 if(!saved)return;
 saved.pin_pending=true;
 render();
 const pin=prompt(hint);
 if(!pin)return;
 if(!/^[a-f0-9]{6}$/i.test(pin.trim()))return message('Nhập đủ sáu ký tự PIN trên TV.',true);
 const result=await send({action:'pin',id,value:pin.trim().toUpperCase()});
 saved.pin_pending=false;
 if(result?.success)saved.android_paired=result.android_paired===true;
 render();
}
el('tvPin').onclick=()=>finishPair(target.value,'Nhập PIN sáu ký tự đang hiển thị trên TV.');
el('tvPair').onclick=async()=>{
 const id=target.value,protocol=proto.value;
 const value=protocol==='sony'?prompt('PSK đã thiết lập trên TV Sony'):'';
 if(value===null)return;
 const d=await send({action:'pair',id,protocol,value});
 if(d&&d.pin_required)await finishPair(id,d.message);
 else if(d?.success&&['samsung','lg_webos'].includes(protocol)){
  const saved=devices.find(x=>x.id===id);
  if(saved){saved.paired=d.paired||[];render()}
 }
};
el('tvScan').onclick=async()=>{
 const box=el('tvFound');box.replaceChildren();
 const d=await send({action:'scan'});if(!d)return;
 message('Tìm thấy '+d.devices.length+' thiết bị. '+(d.warning||''));
 for(const item of d.devices){
  const old=devices.find(x=>x.identity&&x.identity===item.identity)||
    devices.find(x=>x.ip===item.ip&&(!x.identity||!item.identity));
  row(box,old?{...old,ip:item.ip,identity:item.identity||old.identity,protocols:[...new Set([...old.protocols,...item.protocols])]}:item,false);
 }
};
form.onsubmit=async e=>{
 e.preventDefault();let ir;
 try{ir=JSON.parse(el('tvIR').value||'{}')}catch(e){return message('JSON ánh xạ IR không hợp lệ.',true)}
 const selected=Array.from(el('tvChecks').querySelectorAll('input:checked'),x=>x.value);
 const stations=Object.create(null);
 for(const line of el('tvStations').value.split('\n').filter(x=>x.trim())){
  const match=line.trim().match(/^(vtv[0-9]{1,2})\s*=\s*([1-9][0-9]{0,3})$/i);
  if(!match)return message('Nhập kênh theo mẫu VTV3 = 8.',true);
  stations[match[1].toLowerCase()]=Number(match[2]);
 }
 const apps=Object.create(null);
 for(const line of el('tvCustom').value.split('\n').filter(x=>x.trim())){
  const pos=line.indexOf('=');if(pos<1)return message('Nhập ứng dụng theo mẫu Tên = https://…',true);
  apps[line.slice(0,pos).trim()]=line.slice(pos+1).trim();
 }
 if(await send({...Object.fromEntries(new FormData(form)),action:'save',id:editing,identity,protocols:selected,ir,apps,stations,room_default:el('tvRoomDefault').checked})){edit();await load()}
};
el('tvNew').onclick=el('tvReset').onclick=()=>edit();
el('tvMaster').onclick=async()=>{
 const id=target.value,button=el('tvMaster');
 if(!id||busy)return;
 button.disabled=true;
 try{
  const response=await fetch('includes/php_ajax/Client_Control.php',{method:'POST',headers:{'X-CSRF-Token':window.VBOT_CSRF_TOKEN},body:new URLSearchParams({payload:JSON.stringify({action:'master_title'})})});
  const data=await response.json();
  if(!data.success||!data.title)throw Error(data.message||'Chưa đọc được tên bài.');
  if(id!==target.value||busy)return;
  if(data.video_id){
    el('tvMedia').value=data.video_id;
    if(confirm('Phát đúng video “'+data.title+'” trên TV từ đầu? Loa chủ vẫn tiếp tục phát.'))await control('youtube',data.video_id);
    return;
  }
  el('tvMedia').value=data.title;
  if(confirm('Tìm và phát “'+data.title+'” trên YouTube của TV? Video có thể khác bản đang nghe. Loa chủ vẫn tiếp tục phát.'))await control('youtube',data.title);
 }catch(err){el('tvMessage').textContent=err.message;}
 finally{render();}
};
el('tvYoutube').onclick=()=>control('youtube',el('tvMedia').value);
el('tvURL').onclick=()=>control('play_url',el('tvMedia').value);
el('tvSet').onclick=()=>control('set_volume',el('tvVolume').valueAsNumber);
load();
})();
</script></body></html>
