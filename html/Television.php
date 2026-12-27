<?php
$VBot_Config_Read_Only=true;
include 'Configuration.php';
if (session_status()!==PHP_SESSION_ACTIVE) session_start();
if (!empty($Config['contact_info']['user_login']['active']) &&
    (empty($_SESSION['user_login']) || time()-($_SESSION['user_login']['login_time']??time())>43200)) {
    header('Location: Login.php'); exit;
}
if (empty($_SESSION['vbot_csrf_token'])) $_SESSION['vbot_csrf_token']=bin2hex(random_bytes(32));
$tvToken=$_SESSION['vbot_csrf_token'];
session_write_close();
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
<button id="tvClose" class="btn btn-outline-secondary mb-2">Đóng kết nối</button>
<div class="form-text mb-3">Chọn từng giao thức để ghép đôi. Với LG và Samsung, xác nhận trên TV. Các nút là lệnh có thể thử, tùy model.</div>
<div class="d-flex gap-2 flex-wrap mb-3" id="tvKeys"></div>
<div class="input-group mb-3"><input class="form-control" id="tvVolume" type="number" min="0" max="100" value="25" aria-label="Âm lượng"><button class="btn btn-outline-primary" id="tvSet">Đặt âm lượng %</button></div>
<label for="tvMedia" class="form-label">Tên video, ID YouTube hoặc liên kết MP3</label>
<input class="form-control mb-2" id="tvMedia" maxlength="250" placeholder="Nhạc trẻ remix">
<button id="tvYoutube" class="btn btn-danger"><i class="bi bi-youtube"></i> Phát YouTube</button>
<button id="tvURL" class="btn btn-outline-primary">Phát MP3</button>
</div></div>
</div>
<div class="col-xl-5"><div class="card"><div class="card-body">
<h5 class="card-title" id="tvTitle">Thêm TV</h5>
<form id="tvEditor">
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
</div></div></div>
</div></section></main>
<?php include 'html_footer.php';include 'html_js.php'; ?>
<script>
(()=>{
const el=id=>document.getElementById(id), form=el('tvEditor'), target=el('tvTarget'), proto=el('tvProtocol');
const protocols={android_tv:'Android TV / Google TV',google_cast:'Google Cast',samsung:'Samsung Tizen',lg_webos:'LG webOS',sony:'Sony BRAVIA IP',dlna:'DLNA',ir:'IR qua One Hub'};
const labels={status:'Trạng thái',power_on:'Bật',power_off:'Tắt',volume_down:'Giảm âm',volume_up:'Tăng âm',mute:'Tắt tiếng',play:'Phát',pause:'Tạm dừng',stop:'Dừng',next:'Bài sau',previous:'Bài trước',home:'Trang chủ',back:'Quay lại',left:'←',up:'↑',ok:'OK',down:'↓',right:'→'};
let devices=[],caps={},editing='',identity='',busy=false;
function message(text,error=false){
 const box=el('tvMessage');box.textContent=text;box.className='alert alert-'+(error?'danger':'info');
}
async function send(payload){
 if(busy)return null;
 busy=true;
 try{
  if(typeof loading==='function')loading('show');
  const r=await fetch('includes/php_ajax/Television_Control.php',{method:'POST',headers:{'X-CSRF-Token':<?=json_encode($tvToken)?>},body:new URLSearchParams({payload:JSON.stringify(payload)})});
  const d=await r.json();
  if(!d.success)throw Error(d.message||'Lệnh TV thất bại.');
  if(d.message)message(d.message);
  el('tvMode').textContent='· '+d.transport;
  return d;
 }catch(e){message(e.message,true);return null}
 finally{busy=false;if(typeof loading==='function')loading('hide')}
}
function button(parent,label,fn){
 const b=document.createElement('button');b.type='button';b.className='btn btn-sm btn-outline-primary';b.textContent=label;b.onclick=fn;parent.append(b);
}
function edit(d={}){
 form.reset();editing=d.id||'';identity=d.identity||'';
 for(const k of ['name','room','aliases','ip','mac'])form.elements[k].value=k==='aliases'?(d[k]||[]).join(', '):d[k]||'';
 el('tvIR').value=JSON.stringify(d.ir||{});
 el('tvTitle').textContent=editing?'Sửa '+d.name:'Thêm TV';
 for(const b of el('tvChecks').querySelectorAll('input'))b.checked=(d.protocols||[]).includes(b.value);
 el('tv_name').focus();
}
for(const [id,label] of Object.entries(protocols)){
 const row=document.createElement('label'),box=document.createElement('input');
 row.className='d-block mb-2';box.type='checkbox';box.value=id;box.className='form-check-input me-2';row.append(box,label);el('tvChecks').append(row);
}
function row(parent,d,saved){
 const div=document.createElement('div');div.className='border-bottom py-3 d-flex flex-wrap align-items-center gap-2';
 const name=document.createElement('strong');name.textContent=d.name+' · '+d.ip;div.append(name);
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
 devices=data.devices;caps=data.caps;
 const box=el('tvSaved');box.replaceChildren();target.replaceChildren();
 for(const d of devices){row(box,d,true);target.add(new Option(d.name,d.id))}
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
 const d=devices.find(x=>x.id===target.value),available=new Set();
 if(d){
  for(const p of (proto.value?[proto.value]:d.protocols))for(const k of (p==='ir'?Object.keys(d.ir):caps[p]||[]))available.add(k);
  if(d.mac&&!proto.value)available.add('power_on');
 }
 el('tvKeys').replaceChildren();
 for(const [key,label] of Object.entries(labels))if(available.has(key))button(el('tvKeys'),label,()=>control(key));
 el('tvPair').disabled=!['android_tv','samsung','lg_webos','sony'].includes(proto.value);
 el('tvSet').disabled=!available.has('set_volume');el('tvYoutube').disabled=!available.has('youtube');el('tvURL').disabled=!available.has('play_url');
 el('tvClose').disabled=!d;
}
function control(command,value){if(target.value)return send({action:'control',id:target.value,protocol:proto.value,command,value})}
target.onchange=refresh;proto.onchange=render;
el('tvClose').onclick=()=>send({action:'cancel',id:target.value});
el('tvPair').onclick=async()=>{
 const id=target.value,protocol=proto.value;
 const value=protocol==='sony'?prompt('PSK đã thiết lập trên TV Sony'):'';
 if(value===null)return;
 const d=await send({action:'pair',id,protocol,value});
 if(d&&d.pin_required){
  const pin=prompt(d.message);
  await send(pin?{action:'pin',id,value:pin.trim()}:{action:'cancel',id});
 }
};
el('tvScan').onclick=async()=>{
 const box=el('tvFound');box.replaceChildren();
 const d=await send({action:'scan'});if(!d)return;
 message('Tìm thấy '+d.devices.length+' thiết bị. '+(d.warning||''));
 for(const item of d.devices){
  const old=devices.find(x=>x.identity&&x.identity===item.identity)||devices.find(x=>x.ip===item.ip);
  row(box,old?{...old,ip:item.ip,identity:item.identity,protocols:[...new Set([...old.protocols,...item.protocols])]}:item,false);
 }
};
form.onsubmit=async e=>{
 e.preventDefault();let ir;
 try{ir=JSON.parse(el('tvIR').value||'{}')}catch(e){return message('JSON ánh xạ IR không hợp lệ.',true)}
 const selected=Array.from(el('tvChecks').querySelectorAll('input:checked'),x=>x.value);
 if(await send({...Object.fromEntries(new FormData(form)),action:'save',id:editing,identity,protocols:selected,ir})){edit();await load()}
};
el('tvNew').onclick=el('tvReset').onclick=()=>edit();
el('tvYoutube').onclick=()=>control('youtube',el('tvMedia').value);
el('tvURL').onclick=()=>control('play_url',el('tvMedia').value);
el('tvSet').onclick=()=>control('set_volume',el('tvVolume').valueAsNumber);
load();
})();
</script></body></html>
