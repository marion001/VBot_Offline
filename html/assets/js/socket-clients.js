(() => {
 const get = id => document.getElementById('sc'+id);
 const target=get('Target'), vol=get('Volume'), status=get('State'), controls=get('Controls');
 let rows=[], busy=false, dirty=false;
 vol.oninput=()=>{ dirty=true; get('Apply').textContent='Đặt '+vol.value+'%'; };
 function show(){
   const row=rows.find(r=>r.id===target.value);
   controls.disabled=busy||!row?.control||row.busy===true;
   get('Media').disabled=!row?.media;
   const checked=new Set(selected());
   get('Others').replaceChildren(...rows.filter(r=>r.media&&r.id!==target.value).map(r=>{
     const l=document.createElement('label'),c=document.createElement('input');
     l.className='d-block';c.type='checkbox';c.value=r.id;c.checked=checked.has(r.id);
     l.append(c,' '+r.name+' · '+(r.volume??'—')+'%');return l;
   }));
   get('Move').disabled=!row?.transferable;
   if(!row?.media&&row?.control){status.textContent='Bật phát nhạc trên loa để điều khiển nhạc. Âm lượng '+(row.volume??'—')+'%';return;}
   if(!row){status.textContent=rows.length?'Chọn lại loa sau khi kết nối thay đổi.':'Chưa có loa kết nối WebSocket.';return;}
   const state={playing:'Đang phát',paused:'Tạm dừng',idle:'Đang nghỉ'};
   status.textContent=[row.build,!row.control?'Cần cập nhật client để điều khiển':row.busy?'Loa đang bận hoặc chưa phản hồi':state[row.playback]+' · Âm lượng '+row.volume+'%'].filter(Boolean).join(' · ');
   if(!dirty && Number.isInteger(row.volume)){vol.value=row.volume;get('Apply').textContent='Đặt '+row.volume+'%';}
 }
 const selected=()=>Array.from(get('Others').querySelectorAll('input:checked'),c=>c.value);
 get('Group').onclick=()=>send('group_play',get('Song').value.trim());
 get('Move').onclick=()=>selected().length===1?send('transfer',selected()[0]):(get('Result').textContent='Chọn đúng một loa đích.');
 async function send(action='list',value){
   if(busy)return;
   busy=true;controls.disabled=target.disabled=get('Refresh').disabled=true;
   const id=target.value;
   try{
     const response=await fetch('includes/php_ajax/Client_Control.php',{method:'POST',
       headers:{'X-CSRF-Token':window.VBOT_CSRF_TOKEN},body:new URLSearchParams({payload:JSON.stringify({action,id,value,others:selected()})})});
     const data=await response.json();
     if(['transfer','group_play'].includes(action)){
       get('Result').textContent=data.message;
       setTimeout(()=>send(),800);return;
     }
     if(!data.success)throw Error(data.message||'Không nhận được phản hồi.');
     if(action==='list'){
       rows=data.clients;
       target.replaceChildren(...rows.map(r=>new Option(r.name+' · '+r.id.slice(0,5),r.id)));
       if(rows.some(r=>r.id===id))target.value=id;
       else if(id)target.selectedIndex=-1;
       if(target.value!==id)dirty=false;
     }else{
       Object.assign(rows.find(r=>r.id===id),{volume:data.volume,playback:data.playback});
       if(action==='volume')dirty=false;
     }
     busy=false;show();
   }catch(e){status.textContent=e.message;}
   finally{busy=false;target.disabled=get('Refresh').disabled=false;const r=rows.find(x=>x.id===target.value);controls.disabled=!r?.control||!!r.busy;}
 }
 target.onchange=()=>{get('Others').replaceChildren();get('Result').textContent='';dirty=false;show();};
 get('Refresh').onclick=()=>send();
 get('Apply').onclick=()=>send('volume',Number(vol.value));
 controls.querySelectorAll('[data-sc]').forEach(b=>b.onclick=()=>send(b.dataset.sc,get('Song').value.trim()));
 send();
 setInterval(()=>{if(!document.hidden&&!busy&&!dirty&&document.activeElement!==target&&!get('Others').contains(document.activeElement))send();},5000);
})();