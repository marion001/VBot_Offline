(() => {
 const get = id => document.getElementById('sc'+id);
 const target=get('Target'), vol=get('Volume'), status=get('State'), controls=get('Controls');
 let rows=[], busy=false, dirty=false;
 vol.oninput=()=>{ dirty=true; get('Apply').textContent='Đặt '+vol.value+'%'; };
 const rooms=JSON.parse(get('Rooms').dataset.rooms), groups=JSON.parse(get('Rooms').dataset.groups);
 const clock=ms=>Math.floor(ms/60000)+':'+String(Math.floor(ms/1000)%60).padStart(2,'0');
 const operation=()=>Array.from(crypto.getRandomValues(new Uint32Array(4))).join('-');
 const actionLabel=ev=>({volume:'Âm lượng '+ev.volume+'%',play:'Phát',pause:'Tạm dừng',resume:'Tiếp tục',stop:'Dừng',announce:'Thông báo'})[ev.command]||ev.command;
 const cards=new Map();
 const received=new WeakMap();
 let tick;
 function countdown(){
   clearTimeout(tick);
   if(document.hidden)return;
   let pending=false;
   const upcoming=[];
   for(const r of rows){
     const box=cards.get(r.id)?.querySelector('.sc-due');
     if(!box)continue;
     const lines=[];
     for(const [kind,label] of [['play','Phát '+(r.play_title||'nhạc')],['sleep','Dừng nhạc']]){
       const seconds=r[kind+'_seconds'];
       if(!Number.isFinite(seconds))continue;
       const left=Math.ceil(seconds-(performance.now()-received.get(r))/1000);
       if(left>0)pending=true;
       lines.push(label+(left>0?' sau '+clock(left*1000):' · chờ xác nhận'));
     }
     if(lines.length)upcoming.push(r.name+' · '+lines.join(' · '));
     box.textContent=lines.join(' · ');
   }
   const list=get('Upcoming');
   if(list)list.replaceChildren(...(upcoming.length?upcoming:[rows.length?'Không có lịch hẹn.':'Chưa có dữ liệu loa.']).map(text=>{
     const li=document.createElement('li');li.className='list-group-item px-0';li.textContent=text;return li;
   }));
   if(pending)tick=setTimeout(countdown,1000);
 }
 window.addEventListener('pagehide',()=>clearTimeout(tick));
 document.addEventListener('visibilitychange',countdown);
 function paint(){
   const box=get('Cards');
   const alive=new Set(rows.map(r=>r.id));
   for(const [id,c] of cards){
     if(alive.has(id))continue;
     if(rows.some(r=>r.name===c.dataset.name)||Date.now()-Number(c.dataset.last)>300000){
       c.remove();cards.delete(id);continue;
     }
     c.querySelector('.sc-due')?.replaceChildren();
     c.querySelector('small').textContent='Mất kết nối · Đang chờ loa';
     c.querySelectorAll('button,input').forEach(el=>el.disabled=true);
     c.querySelector('progress').hidden=true;
   }
   for(const r of rows){
     let c=cards.get(r.id);
     if(!c){
       c=document.createElement('div'); c.className='col-12 col-lg-6';
       c.innerHTML='<section class="border rounded p-3 h-100 text-break"><div class="d-flex gap-2 align-items-center"><img hidden width="48" height="48" class="rounded" alt="" referrerpolicy="no-referrer"><strong></strong></div><small class="d-block my-2"></small><progress class="w-100"></progress><div class="d-flex gap-2 align-items-center"><input type="range" class="form-range" min="0" max="100"><output></output></div><button type="button" class="btn btn-outline-primary btn-sm">Chọn loa</button> <button type="button" class="btn btn-outline-success btn-sm">Chuyển nhạc tới đây</button></section>';
       c.firstElementChild.insertAdjacentHTML('beforeend','<label class="d-block small mt-2"><input type="checkbox" class="sc-resume"> Tự phát tiếp sau mất mạng dưới 25 giây</label><details class="mt-2 small"><summary>Gần đây</summary><ol class="mb-0"></ol></details>');
       c.firstElementChild.insertAdjacentHTML('beforeend','<details class="sc-events mt-2 small"><summary>Hoạt động trong phiên</summary><ul class="ps-3 mb-0"></ul></details>');
       box.append(c);cards.set(r.id,c);
       const input=c.querySelector('input'),[pick,move]=c.querySelectorAll('button');
       const choose=()=>{target.value=r.id;target.onchange();};
       pick.onclick=choose;
       pick.ondragstart=e=>{e.dataTransfer.setData('application/x-vbot-speaker',r.id);e.dataTransfer.effectAllowed='move';};
       c.ondragover=e=>{if(!busy&&e.dataTransfer.types.includes('application/x-vbot-speaker'))e.preventDefault();};
       c.ondrop=e=>{
         e.preventDefault();
         const id=e.dataTransfer.getData('application/x-vbot-speaker');
         if(!busy&&rows.some(s=>s.id===id&&s.transferable&&!s.busy)&&rows.some(s=>s.id===r.id&&s.media&&!s.busy&&s.playback==='idle')){
           target.value=id;target.onchange();send('transfer',r.id);
         }
       };
       c.querySelector('.sc-resume').onchange=async e=>{
         const input=e.target;input.disabled=true;
         try{
           const response=await fetch('includes/php_ajax/Client_Control.php',headers({action:'auto_resume',id:r.id,value:input.checked}));
           const data=await response.json();
           if(!data.success)throw Error(data.message);
           await send();
         }catch(error){window.reportClientError?.('auto_resume',error);input.checked=!input.checked;status.textContent=error.message;}
         finally{input.disabled=false;}
       };
       move.onclick=()=>send('transfer',r.id);
       input.oninput=()=>c.querySelector('output').textContent=input.value+'%';
       input.onchange=()=>{if(!busy){const level=Number(input.value);choose();send('volume',level);}};
     }
     c.dataset.name=r.name;c.dataset.last=Date.now();
     const el=q=>c.querySelector(q),img=el('img'),input=el('input'),p=el('progress');
     el('strong').textContent=[rooms[r.name],r.name].filter(Boolean).join(' · ');
     el('section').classList.toggle('border-primary',r.id===target.value);
     img.hidden=!/^https:\/\//i.test(r.cover||'');
     if(!img.hidden&&img.src!==r.cover){img.onerror=()=>img.hidden=true;img.src=r.cover;}
     const info=[r.stale?'Trạng thái cũ'+(Number.isFinite(r.state_age_s)?' · '+r.state_age_s+' giây trước':''):r.busy?'Đang bận':({idle:'Sẵn sàng',playing:'Đang phát',paused:'Tạm dừng'})[r.playback]||'Đã kết nối',r.title,r.source];
     if(r.playback!=='idle'&&Number.isFinite(r.position_ms))info.push(clock(r.position_ms)+(r.duration_ms?' / '+clock(r.duration_ms):''));
     let echo=el('.sc-echo');
     if(!echo){
       echo=document.createElement('div');echo.className='sc-echo d-flex flex-wrap gap-2 my-2';
       c.firstElementChild.append(echo);
     }
     echo.replaceChildren();
     if(r.build?.startsWith('echo-')&&typeof r.mic_enabled==='boolean'){
       for(const [label,field,op] of [['Mic','mic_enabled','echo_mic'],['Hội thoại','conversation_mode','echo_conversation']]){
         if(typeof r[field]!=='boolean')continue;
         const btn=document.createElement('button');
         btn.type='button';btn.className='btn btn-sm border-success '+(r[field]?'btn-success':'btn-outline-success');
         btn.textContent=label+(r[field]?' đang bật':' đang tắt');
         btn.setAttribute('aria-pressed',String(r[field]));btn.disabled=!!r.busy||!!r.stale;
         btn.onclick=()=>send(op,!r[field],r.id);echo.append(btn)
       }
     }
     const resume=el('.sc-resume');
     if(!resume.disabled)resume.checked=!!r.resume_enabled;
     resume.disabled=!r.media||busy;
     el('ol').replaceChildren(...(r.history||[]).map(title=>{const li=document.createElement('li');li.textContent=title;return li;}));
     el('details').hidden=!r.history?.length;
     const activity=el('.sc-events');

     activity.hidden=!r.events?.length;
     activity.querySelector('ul').replaceChildren(...(r.events||[]).map(event=>{
       const li=document.createElement('li');
       li.textContent=event.at+' · '+actionLabel(event);
       return li;
     }));
     if(!received.has(r))received.set(r,performance.now());
     if(!el('.sc-due')){
       const due=document.createElement('div');
       due.className='sc-due text-primary small text-break';
       el('small').after(due);
     }

     if(Number.isInteger(r.latency_ms))info.push('WebSocket '+r.latency_ms+' ms · '+(r.timeouts||0)+' lần quá hạn');
     if(r.rssi)info.push('Wi-Fi '+r.rssi+' dBm');
     if(r.uptime_ms)info.push('Đã chạy '+Math.floor(r.uptime_ms/60000)+' phút');
     for(const [k,label] of [['heap_free','Heap'],['java_free','Heap Java'],['psram_free','PSRAM']])if(Number.isFinite(r[k]))info.push(label+' trống '+Math.round(r[k]/1024)+' KiB');
     el('small').textContent=info.filter(Boolean).join(' · ');
     p.hidden=!(r.duration_ms>0&&Number.isFinite(r.position_ms));p.max=r.duration_ms||1;p.value=r.position_ms||0;
     p.setAttribute('aria-label','Tiến trình '+r.name);
     input.setAttribute('aria-label','Âm lượng '+r.name);
     input.disabled=busy||r.busy||!r.control||!Number.isInteger(r.volume);
     if(document.activeElement!==input){input.value=r.volume??0;el('output').textContent=Number.isInteger(r.volume)?r.volume+'%':'—';}
     const [pick,move]=c.querySelectorAll('button');
     pick.draggable=!!r.transferable&&!busy;pick.disabled=busy;move.disabled=busy||r.busy||!r.media||r.playback!=='idle'||!rows.some(s=>s.id===target.value&&s.transferable&&!s.busy);
   }
 }
 let weekKey;
 function weekly(data){
   intercomState(data.intercom,data.callHistory);
   const key=JSON.stringify([data.weekly,data.weekly_error]);
   if(weekKey===key)return;
   weekKey=key;
   const list=get('WeeklyList');
   list.replaceChildren();
   if(data.weekly_error){list.textContent='Không đọc được lịch tuần.';return;}
   for(const [room,row] of Object.entries(data.weekly||{})){
     const li=document.createElement('li'),button=document.createElement('button');
     li.className='list-group-item text-break';
     li.textContent=room+' · '+({music:'Nhạc',radio:'Radio',tts:'TTS'}[row.mode]||'Nhạc')+' · '+row.days.map(d=>['T2','T3','T4','T5','T6','T7','CN'][d]).join(', ')+' · '+row.at+' · '+row.song+(row.volume==null?'':' · '+row.volume+'%');
     button.type='button';button.className='btn btn-sm btn-outline-danger ms-2';button.textContent='Xóa';
     button.onclick=()=>saveWeek(button,{action:'weekly_remove',room});
     if(row.snooze>Date.now()/1000)li.append(' · Hoãn đến '+new Date(row.snooze*1000).toLocaleString('vi-VN'));
     const later=document.createElement('button');
     later.type='button';later.className='btn btn-sm btn-outline-primary ms-2';later.textContent='Hoãn 5 phút';
     later.onclick=()=>saveWeek(later,{action:'weekly_snooze',room,minutes:5});
     li.append(later,button);list.append(li);
   }
   if(!list.children.length)list.textContent='Chưa hẹn phát hằng tuần.';
 }
 async function saveWeek(button,data){
   button.disabled=true;
   try{
     const resp=await fetch('includes/php_ajax/Client_Control.php',headers({...data,operation_id:operation()}));
     const value=await resp.json();
     get('TimerNotice').textContent=value.message;
     if(value.success)weekly(value);else window.reportClientError?.('weekly','rejected','',resp.status);
   }catch(e){window.reportClientError?.('weekly',e);get('TimerNotice').textContent='Chưa xác nhận lịch tuần.';}
   finally{button.disabled=false;}
 }
 get('Weekly').onclick=e=>saveWeek(e.currentTarget,{action:'weekly_save',volume:get('AlarmVolume').value===''?null:get('AlarmVolume').valueAsNumber,mode:get('AlarmMode').value,room:get('Room').value,
   days:Array.from(document.querySelectorAll('.sc-day:checked'),x=>Number(x.value)),at:get('At').value,song:get('LaterSong').value.trim()});
 const defaults={quiet:false,quietNight:false,repeat:'none',shuffle:false,night:false,restore:false,day:35,low:15,limit:100,start:'22:00',end:'07:00'};
 const field=k=>get(k[0].toUpperCase()+k.slice(1));
 get('Policy').onclick=()=>{
   const value={};
   for(const k of Object.keys(defaults)){
     const f=field(k);
     value[k]=f.type==='checkbox'?f.checked:f.type==='number'?f.valueAsNumber:f.value;
   }
   queueAction(target.value,{action:'queue_policy',value});
 };
 get('Star').onclick=()=>queueAction(target.value,{action:'queue_favorite',value:get('Song').value.trim()});
 get('Fav').onchange=e=>{if(e.target.value)get('Song').value=e.target.value;};
 let queueKey,policyKey,favKey;
 function renderQueue(){
   const id=target.value, queue=rows.find(r=>r.id===id)?.queue||[];
   const row=rows.find(r=>r.id===id);
   const pk=JSON.stringify([id,row?.policy]),fk=JSON.stringify([id,row?.favorites]);
   if(pk!==policyKey){
     policyKey=pk;
     for(const [k,v] of Object.entries(defaults)){
       const f=field(k);
       f[f.type==='checkbox'?'checked':'value']=row?.policy?.[k]??v;
     }
   }
   if(fk!==favKey){
     favKey=fk;
     get('Fav').replaceChildren(new Option('Chọn bài yêu thích',''),...(row?.favorites||[]).map(x=>new Option(x,x)));
   }
   const key=JSON.stringify([id,queue]);
   if(key===queueKey)return;
   queueKey=key;
   get('Queue').replaceChildren(...queue.map((song,i)=>{
     const li=document.createElement('li');li.className='mb-2 text-break';li.textContent=song+' ';
     for(const [op,label,disabled] of [['up','Lên',!i],['down','Xuống',i===queue.length-1],['remove','Xóa',false]]){
       const b=document.createElement('button');b.type='button';b.className='btn btn-sm btn-outline-secondary me-1';b.textContent=label;b.disabled=disabled;
       b.onclick=()=>queueAction(id,{action:'queue_'+op,index:i,queue});li.append(b);
     }
     return li;
   }));
   get('RunQueue').disabled=!queue.length;
 }
 async function queueAction(id,payload){
   if(busy||id!==target.value)return;
   busy=true;controls.disabled=target.disabled=true;
   try{
     const res=await fetch('includes/php_ajax/Client_Control.php',headers({...payload,id,operation_id:operation()}));
     const reply=await res.json();
     if(!reply.success)window.reportClientError?.('queue','rejected','',res.status);
     get('QueueNote').textContent=reply.message;
     if(reply.success&&Array.isArray(reply.queue)){
       const row=rows.find(r=>r.id===id);if(row){
         row.queue=reply.queue;
         if(reply.policy)row.policy=reply.policy;
         if(reply.favorites)row.favorites=reply.favorites;
       }
       renderQueue();
     }
   }catch(e){window.reportClientError?.('queue',e);get('QueueNote').textContent='Chưa xác nhận được thao tác.';}
   finally{busy=false;target.disabled=false;show();}
 }
 get('Enqueue').onclick=()=>queueAction(target.value,{action:'queue_add',value:get('Song').value.trim()});
 get('RunQueue').onclick=()=>queueAction(target.value,{action:'queue_play'});
 let incomingId;
 function intercomState(call,history){
   if(Array.isArray(history)) get('CallLog').replaceChildren(...history.map(row=>{
     const item=document.createElement('li');
     item.textContent=new Date(row.at*1000).toLocaleString('vi-VN')+' · '+row.names.join(' ↔ ')+' · '+row.reason+' · '+row.seconds+' giây';
     return item;
   }));
   incomingId=call?.ringing?call.callee:null;
   get('Incoming').hidden=!incomingId;
   get('Line').textContent=call?.names ? (incomingId?'Đang gọi · ':'')+call.names.join(' ↔ ')+' · '+call.seconds+' giây'+(call.talking?' · Đang nói từ '+call.talking:'') : 'Chưa mở phiên';
   get('Call').disabled=!!call?.names;
 }
 async function intercom(action){
   get('CallError').textContent='';
   try{
     const res=await fetch('includes/php_ajax/Client_Control.php',headers({action,id:['intercom_accept','intercom_reject'].includes(action)?incomingId:target.value,peer:get('Peer').value,operation_id:operation()}));
     const data=await res.json();
     if(!data.success)throw Error(data.message||'Chưa xác nhận được lệnh.');
     intercomState(data.intercom,data.callHistory);
   }catch(e){window.reportClientError?.('intercom',e);get('CallError').textContent=e.message;}
 }
 get('Call').onclick=()=>intercom('intercom_start');
 get('Accept').onclick=()=>intercom('intercom_accept');
 get('Reject').onclick=()=>intercom('intercom_reject');
 get('Hang').onclick=()=>intercom('intercom_stop');
 let peerKey;
 function show(){
   {const peer=get('Peer'),saved=peer.value;
   const choices=rows.filter(r=>r.id!==target.value&&r.control).map(r=>[r.name,r.id]);
   const key=JSON.stringify(choices);
   if(key!==peerKey){
     peerKey=key;
     peer.replaceChildren(new Option('Loa chủ','@master'),...choices.map(([name,id])=>new Option(name,id)));
     if([...peer.options].some(x=>x.value===saved))peer.value=saved;
   }
   }
   renderQueue();
   get('Counts').textContent=rows.length+' loa Client kết nối · '+rows.filter(r=>r.playback==='playing').length+' đang phát';
   const timeline=rows.flatMap(r=>(r.events||[]).map(ev=>({...ev,name:r.name}))).sort((a,b)=>b.ts-a.ts).slice(0,30);
   get('Timeline').replaceChildren(...timeline.map(ev=>{
     const item=document.createElement('li');
     item.textContent=[ev.at,ev.name,actionLabel(ev)].join(' · ');return item;
   }));
   queueMicrotask(countdown);
   paint();
   const pick=get('Room'), old=pick.value;
   const choices=[new Option('Chọn loa hoặc nhóm',''),new Option('Toàn nhà','toàn nhà')];
   for(const name of Object.keys(groups)) choices.push(new Option('Nhóm · '+name,name));
   for(const speaker of rows) choices.push(new Option([rooms[speaker.name],speaker.name].filter(Boolean).join(' · '),speaker.name));
   if(document.activeElement!==pick){
     pick.replaceChildren(...choices);
     pick.value=old;
   }
   get('Playing').textContent='';
   const row=rows.find(r=>r.id===target.value);
   controls.disabled=busy||!row?.control||row.busy===true;
   get('Media').disabled=!row?.media;
   const checked=new Set(selected());
   if(!get('Others').contains(document.activeElement))get('Others').replaceChildren(...rows.filter(r=>r.media&&r.id!==target.value).map(r=>{
     const l=document.createElement('label'),c=document.createElement('input');
     l.className='d-block';c.type='checkbox';c.value=r.id;c.checked=checked.has(r.id);
     l.append(c,' '+r.name+' · '+(r.volume??'—')+'%');return l;
   }));
   get('Move').disabled=!row?.transferable;
   if(!row?.media&&row?.control){status.textContent='Bật phát nhạc trên loa để điều khiển nhạc. Âm lượng '+(row.volume??'—')+'%';return;}
   if(!row){status.textContent=rows.length?'Chọn lại loa sau khi kết nối thay đổi.':'Chưa có loa kết nối WebSocket.';return;}
   const state={playing:'Đang phát',paused:'Tạm dừng',idle:'Đang nghỉ'};
   status.textContent=[row.build,!row.control?'Cần cập nhật client để điều khiển':row.busy?'Loa đang bận hoặc chưa phản hồi':state[row.playback]+' · Âm lượng '+row.volume+'%',Number.isInteger(row.hardware_volume)&&row.hardware_volume!==row.volume?'Phần cứng '+row.hardware_volume+'%':'',(row.overlay||row.pcm_overlay)?'Thông báo trên nền nhạc':'',row.seek?'Hỗ trợ tua':''].filter(Boolean).join(' · ');
   const metrics=[];
   if(row.playback && row.playback!=='idle'){
     metrics.push(row.title||'Âm thanh đang mở');
     if(Number.isInteger(row.position_ms))metrics.push(clock(row.position_ms)+(row.duration_ms?' / '+clock(row.duration_ms):''));
   }
   for(const [key,label] of [['heap_free','Heap trống'],['psram_free','PSRAM trống']])
     if(Number.isInteger(row[key]))metrics.push(label+' '+Math.round(row[key]/1024)+' KiB');
   get('Playing').textContent=metrics.join(' · ');
   if(!dirty && Number.isInteger(row.volume)){vol.value=row.volume;get('Apply').textContent='Đặt '+row.volume+'%';}
 }
 const selected=()=>Array.from(get('Others').querySelectorAll('input:checked'),c=>c.value);
 get('Group').onclick=()=>send('group_play',get('Song').value.trim());
 get('ToMaster').onclick=()=>send('transfer','@master');
 get('FromMaster').onclick=()=>send('transfer',target.value,'@master');
 get('Move').onclick=()=>selected().length===1?send('transfer',selected()[0]):(get('Result').textContent='Chọn đúng một loa đích.');
 let selectionLost=false;
 function refreshClients(data){
   const id=target.value;
   if(data.success)weekly(data);
   rows=data.clients;
   if(id)selectionLost=!rows.some(r=>r.id===id);
   if(selectionLost){
     dirty=false;
     get('Others').replaceChildren();
   }
   const labels=rows.map(r=>(rooms[r.name]?rooms[r.name]+' · ':'')+r.name+' · '+r.id.slice(0,5));
   if(target.options.length!==rows.length||rows.some((r,i)=>target.options[i].value!==r.id||target.options[i].text!==labels[i])){
     target.replaceChildren(...rows.map((r,i)=>new Option(labels[i],r.id)));
   }
   if(selectionLost)target.selectedIndex=-1;
   else if(id)target.value=id;
 }
 async function send(action='list',value,source){
   if(busy)return;
   busy=true;controls.disabled=target.disabled=get('Refresh').disabled=true;
   const id=target.value;
   const ctrl=new AbortController(), limit=setTimeout(()=>ctrl.abort(),action==='list'?8000:45000);
   try{
     const response=await fetch('includes/php_ajax/Client_Control.php',{method:'POST',signal:ctrl.signal,
       headers:{'X-CSRF-Token':window.VBOT_CSRF_TOKEN},body:new URLSearchParams({payload:JSON.stringify({action,id:source||id,value,others:selected(),operation_id:operation()})})});
     const data=await response.json();
     if(['transfer','group_play'].includes(action)){
       if(!data.success)window.reportClientError?.('group','rejected','',response.status);
       get('Result').textContent=data.message;
       setTimeout(()=>send(),800);return;
     }
     if(!data.success)throw Error(data.message||'Không nhận được phản hồi.');
     if(action==='list'){
       refreshClients(data);
     }else{
       const row=rows.find(r=>r.id===(source||id));
       if(row){
         Object.assign(row,{volume:data.volume,playback:data.playback,hardware_volume:data.hardware_volume});
         for(const k of ['mic_enabled','conversation_mode'])if(typeof data[k]==='boolean')row[k]=data[k];
       }
       if(action==='echo_conversation')setTimeout(()=>send(),4500);
       if(action==='volume')dirty=false;
     }
     busy=false;show();
   }catch(e){window.reportClientError?.('control',e);status.textContent=e.message;}
   finally{clearTimeout(limit);busy=false;target.disabled=get('Refresh').disabled=false;const r=rows.find(x=>x.id===target.value);controls.disabled=!r?.control||!!r.busy;}
 }
 target.onchange=()=>{get('Others').replaceChildren();get('Result').textContent='';dirty=false;show();};
 get('Refresh').onclick=()=>send();
 get('Apply').onclick=()=>send('volume',Number(vol.value));
 controls.querySelectorAll('[data-sc]').forEach(b=>b.onclick=()=>send(b.dataset.sc,get('Song').value.trim()));
 let stream, timer;
 function abortStream(){clearTimeout(timer);stream?.abort();}
 function headers(payload,signal){
   return {method:'POST', signal, headers:{'X-CSRF-Token':window.VBOT_CSRF_TOKEN},
     body:new URLSearchParams({payload:JSON.stringify(payload)})};
 }
 async function monitor(){
   if(document.hidden)return;
   const ctrl=stream=new AbortController();
   let retry=700;
   try{
     const res=await fetch('includes/php_ajax/Client_Control.php',headers({action:'stream'},ctrl.signal));
     if(!res.ok||!res.headers.get('content-type')?.includes('text/event-stream'))throw Error('Không mở được luồng trạng thái');
     const reader=res.body.getReader(), dec=new TextDecoder();
     let buf='';
     while(true){
       const {done,value}=await reader.read();
       if(done)break;
       buf+=dec.decode(value,{stream:true});
       const messages=buf.split('\n\n');buf=messages.pop();
       for(const frame of messages){
         if(!frame.startsWith('data: ')||busy)continue;
         const data=JSON.parse(frame.slice(6));
         if(ctrl!==stream||ctrl.signal.aborted)return;
         if(!data.success){
           window.reportClientError?.('stream','rejected');
           refreshClients({clients:[]});show();
           status.textContent=data.message||'Đang kết nối lại…';
           continue;
         }
         refreshClients(data);
         show();
       }
     }
   }catch(e){
     if(!ctrl.signal.aborted&&ctrl===stream){
       window.reportClientError?.('stream',e);
       if(!busy){refreshClients({clients:[]});show();}
       status.textContent='Đang kết nối lại…';retry=5000;await send();
     }
   }finally{if(!ctrl.signal.aborted&&ctrl===stream)timer=setTimeout(monitor,retry);}
 }
 get('Level').oninput=()=>get('SetRoom').textContent='Đặt '+get('Level').value+'%';
 async function roomAction(say){
   const room=get('Room').value, text=get('Announcement').value.trim(), notice=get('Notice');
   if(!room||say&&!text){notice.textContent='Chọn nơi nhận và nhập đủ nội dung.';return;}
   const payload=say?{action:'say',room,text}:{action:'room_control',command:'volume',room,value:Number(get('Level').value)};
   const ctrl=new AbortController(), timeout=setTimeout(()=>ctrl.abort(),40000);
   get('Say').disabled=get('SetRoom').disabled=true;
   notice.textContent='Đang gửi…';
   try{
     const res=await fetch('includes/php_ajax/Client_Control.php',headers(payload,ctrl.signal));
     const data=await res.json();
     if(!data.success)window.reportClientError?.('group','rejected','',res.status);
     notice.textContent=data.message||'Chưa xác nhận được lệnh.';
   }catch(e){window.reportClientError?.('group',e);notice.textContent='Chưa có xác nhận. Kiểm tra loa trước khi gửi lại.';}
   finally{clearTimeout(timeout);get('Say').disabled=get('SetRoom').disabled=false;}
 }
 get('Schedule').onclick=async e=>{
   const command=e.target.dataset.op;
   if(!command)return;
   const room=get('Room').value,minutes=Number(get('Minutes').value),song=get('LaterSong').value.trim(),notice=get('TimerNotice');
   if(!room || (command==='schedule_play'&&!song)||(!command.startsWith('cancel')&&(!Number.isInteger(minutes)||minutes<1||minutes>1440))){
     notice.textContent='Chọn nơi nhận, nhập số phút hợp lệ và tên bài nếu hẹn phát.';return;
   }
   e.target.disabled=true;
   try{
     const res=await fetch('includes/php_ajax/Client_Control.php',headers({action:'room_control',operation_id:operation(),command,room,minutes,fade:get('Fade').checked,value:command==='schedule_play'?song:minutes}));
     const reply=await res.json();
     if(!reply.success)window.reportClientError?.('room','rejected','',res.status);
     notice.textContent=reply.message;
   }catch(error){window.reportClientError?.('room',error);notice.textContent='Chưa xác nhận được lịch hẹn.';}
   finally{e.target.disabled=false;}
 };
 get('Say').onclick=()=>roomAction(true);
 get('SetRoom').onclick=()=>roomAction(false);
 document.addEventListener('visibilitychange',()=>{abortStream();if(!document.hidden)monitor();});
 window.addEventListener('pagehide',abortStream);
 window.addEventListener('pageshow',e=>{if(e.persisted)monitor();});
 monitor();
})();
