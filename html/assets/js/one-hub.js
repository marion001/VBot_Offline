(() => {
  const el = id => document.getElementById(id);
  const panel = el('hub'), msg = el('hubMsg');
  let serial = '', busy = false, source = '';
  let digest = '', checkedTag='';
  let polling=false, afterPoll=null;
  // Share the WebUI overlay across overlapping manual actions only.
  function hubNotice(text,detail=false){
    // Both shared helpers render HTML. Keep device and server strings as text.
    const span=document.createElement('span');
    span.textContent=String(text);
    if(detail) show_message(span.innerHTML);
    else showMessagePHP(span.innerHTML,4);
  }
  const loadingJobs=new Set();
  function showHubLoading(){
    const token=Symbol();
    if(!loadingJobs.size) loading('show');
    loadingJobs.add(token);
    const started=performance.now();
    return ()=>{
      const hide=()=>{
        if(loadingJobs.delete(token) && !loadingJobs.size) loading('hide');
      };
      const remaining=150-(performance.now()-started);
      if(remaining>0) setTimeout(hide,remaining);
      else hide();
    };
  }
  function withHubLoading(handler){
    return async function(...args){
      const done=showHubLoading();
      try { return await handler.apply(this,args); }
      catch(error){ hubNotice(error.message,true); }
      finally { done(); }
    };
  }
  window.addEventListener('pagehide',()=>{
    if(loadingJobs.size){
      loadingJobs.clear();
      loading('hide');
    }
  });
  function invalidateConnection(){
    pendingLed=null;
    cancelPreview();
    afterPoll=null;
    serial=source=digest='';
    el('hubInstall').disabled=true;
    el('hubVersion').textContent='';
  }
  // Keep only the latest preview while USB is busy or the picker is moving.
  let pendingLed=null, previewTimer=0, nextPreview=0, lastColor='';
  function cancelPreview() {
    clearTimeout(previewTimer);
    previewTimer=0;
    if (pendingLed?.preview) pendingLed=null;
    lastColor='';
  }
  function flushLed() {
    if (busy || !pendingLed || previewTimer) return;
    const delay=pendingLed.preview ? nextPreview-performance.now() : 0;
    if (delay>0) {
      previewTimer=setTimeout(()=>{previewTimer=0; flushLed();},delay);
      return;
    }
    const job=pendingLed;
    pendingLed=null;
    if (job.preview) nextPreview=performance.now()+1000;
    run('led',job);
  }
  function queueLed(effect,preview=false) {
    if (!preview) cancelPreview();
    const target=el('hubTarget').value;
    const color=el('hubColor').value;
    if (preview) {
      if (!['rgb','pixel'].includes(effect) || color===lastColor || (pendingLed && !pendingLed.preview)) return;
      lastColor=color;
    }
    pendingLed={effect,target,color,preview};
    flushLed();
  }
  for (const event of ['input','change']) {
    el('hubColor').addEventListener(event,()=>queueLed(el('hubEffect').value,true));
  }
  window.addEventListener('pagehide',cancelPreview);
  el('hubIndex').addEventListener('input',cancelPreview);
  const syncLedFields=()=>{
    cancelPreview();
    const effect=el('hubEffect');
    const external=el('hubTarget').value==='external';
    effect.querySelector('option[value="pixel"]').disabled=!external;
    if (!external && effect.value==='pixel') effect.value='rgb';
    const color=['rgb','pixel'].includes(effect.value);
    el('hubColorRow').hidden=!color;
    el('hubBrightnessRow').hidden=!color;
    el('hubIndexRow').hidden=effect.value!=='pixel';
    el('hubLedResult').textContent='';
  };
  for (const id of ['hubTarget','hubEffect']) el(id).addEventListener('change',syncLedFields);
  syncLedFields();
  const pretty = obj => JSON.stringify(obj, null, 2);
  const number = id => {
    if (!el(id).checkValidity() || !Number.isInteger(el(id).valueAsNumber)) throw Error('Kiểm tra giá trị số.');
    return el(id).valueAsNumber;
  };
  const keyNames={up:'Tăng âm',down:'Giảm âm',mic:'Mic',wakeup:'Đánh thức'};
  let previousIr=null, firmware=null;
  el('hubCompare').onclick=async()=>{
    const result=el('hubVersion');
    try {
      if(!serial || !firmware) throw Error('Hãy kiểm tra USB trước.');
      const current=serial;
      const meta=await request('bundled_version');
      if(current!==serial) throw Error('Kết nối đã thay đổi, vui lòng kiểm tra USB lại.');
      if(meta.product!=='VBot One Hub') throw Error('Sai loại bo.');
      const identity=info=>[info.version,info.release].join(' ');
      const message=identity(firmware)===identity(meta)?'Trùng phiên bản. Vẫn có thể kiểm tra và nạp lại từ GitHub.':'Khác phiên bản. Kiểm tra chữ ký trước khi nạp.';
      result.textContent='Trên bo '+identity(firmware)+' · Gói VBot '+identity(meta)+' · '+message;
      hubNotice(result.textContent,true);
    }catch(e){result.textContent=e.message;hubNotice(e.message,true);}
  };
  const calibrationButton=el('hubCalibrate'), calibrationResult=el('hubCalResult');
  let calibration=null;
  function finishCalibration(message){
    if(!calibration) return;
    el('watchHub').checked=calibration.previous;
    syncWatch();
    calibration=null;
    calibrationButton.textContent='Bắt đầu đo';
    calibrationResult.textContent=message;
    if(!document.hidden) hubNotice(message);
  }
  function median(items){
    const a=items.slice().sort((a,b)=>a-b), mid=Math.floor(a.length/2);
    return a.length%2?a[mid]:(a[mid-1]+a[mid])/2;
  }
  function calibrationStep(data){
    const c=calibration;
    if(!c) return;
    const m=data.audio.mic, s=data.status;
    if(c.serial!==serial || !s.recording || m.mute || s.playing || data.direction?.channels!==2)
      return finishCalibration('Cần Hub đang thu hai kênh, bật mic và tắt phát nhạc.');
    const pair=[m.left_rms_raw,m.right_rms_raw], gains=[m.gain_db,m.gain_right_db];
    if(!pair.every(v=>Number.isFinite(v)&&v>=0)||!gains.every(Number.isFinite))
      return finishCalibration('Firmware chưa trả đủ RMS và gain cho hai kênh.');
    if(m.clipping||m.limiting) return finishCalibration('Tín hiệu chạm ngưỡng hoặc bị giới hạn. Giảm mức âm rồi đo lại.');
    if(!c.gains) c.gains=gains;
    if(gains.some((v,i)=>v!==c.gains[i])) return finishCalibration('Gain thay đổi trong lúc đo. Hãy đo lại.');
    if(c.noise.length<5){
      c.noise.push(pair);
      calibrationResult.textContent='Giữ yên lặng · '+c.noise.length+'/5';
      if(c.noise.length===5){
        c.floor=[0,1].map(i=>median(c.noise.map(a=>a[i])));
        calibrationResult.textContent='Bắt đầu nói liên tục từ chính giữa hai mic.';
      }
      return;
    }
    ++c.attempts;
    if(pair.every((v,i)=>v>=Math.max(40,c.floor[i]*3)))
      c.deltas.push(20*Math.log10(pair[0]/pair[1]));
    calibrationResult.textContent='Tiếp tục nói · '+c.deltas.length+'/8 mẫu rõ · '+c.attempts+'/20';
    const floor='Nền RMS L/R '+c.floor.join(' / ')+'. ';
    if(c.deltas.length<8){
      if(c.attempts>=20) finishCalibration(floor+'Chưa đủ mẫu rõ ở cả hai kênh. Kiểm tra dây, giảm tiếng nền và thử lại.');
      return;
    }
    const delta=median(c.deltas);
    if(Math.abs(delta)>12 || median(c.deltas.map(v=>Math.abs(v-delta)))>2)
      return finishCalibration(floor+'Chênh lệch lớn hoặc không ổn định. Kiểm tra vị trí nguồn âm và hai mic.');
    const trim=Math.round(Math.abs(delta));
    const target=gains.slice(), loud=delta>0?0:1;
    target[loud]=Math.max(-12,target[loud]-Math.min(6,trim));
    finishCalibration(floor+'L trừ R '+delta.toFixed(1)+' dB. '+(trim<1?'Hai kênh đã cân bằng.':
      'Gain gợi ý L/R '+target.join(' / ')+' dB. Đo lại sau khi chỉnh.'));
    if(trim>=1){
      const apply=document.createElement('button');
      apply.type='button';
      apply.className='btn btn-outline-primary btn-sm ms-2';
      apply.textContent='Điền gain gợi ý';
      apply.onclick=()=>{
        if(source!==serial || serial!==c.serial || !schema || !serial)
          return hubNotice('Đọc cấu hình của đúng bo trước khi điền gain.');
        try{
          const cfg=validate(JSON.parse(el('hubConfig').value));
          if(cfg.mic_i2s.gain_db!==gains[0] || cfg.mic_i2s.gain_right_db!==gains[1])
            throw Error('Gain đã thay đổi. Đọc cấu hình và đo lại.');
          [cfg.mic_i2s.gain_db,cfg.mic_i2s.gain_right_db]=target;
          loadConfig(cfg);
          apply.disabled=true;
          hubNotice('Đã điền gain. Kiểm tra và lưu cấu hình để áp dụng.');
        }catch(e){hubNotice(e.message);}
      };
      calibrationResult.append(apply);
      if(el('hubAutoTrim')?.checked)apply.click();
    }
  }
  const measure=el('hubMeasure');
  measure.checked=false;
  function changeMeasure(){
    stopWatch();
    el('hubMeters').hidden=!measure.checked;
    if(measure.checked) el('watchHub').checked=true;
    else {
      finishCalibration('Đã dừng đo.');
      lastSample=diagnostic=null;
      el('hubDiagnostic').disabled=true;
      renderDetails();
    }
    for(const ch of ['left','right']){
      vu(ch,0);
      el('level-'+ch).textContent='—';
      el('rms-'+ch).textContent='';
    }
    syncWatch();
  }
  measure.addEventListener('change',changeMeasure);
  calibrationButton.onclick=()=>{
    if(!measure.checked){
      calibrationResult.textContent='Bật Đo mức mic trái/phải trước khi hiệu chuẩn.';
      hubNotice(calibrationResult.textContent,true);
      return;
    }
    if(calibration) return finishCalibration('Đã dừng đo.');
    if(!serial){calibrationResult.textContent='Chờ Hub kết nối trước khi đo.';hubNotice(calibrationResult.textContent,true);return;}
    calibration={serial,noise:[],deltas:[],attempts:0,previous:el('watchHub').checked};
    el('watchHub').checked=true;
    syncWatch();
    calibrationButton.textContent='Dừng đo';
    calibrationResult.textContent='Giữ yên lặng để đo nền.';
    hubNotice(calibrationResult.textContent);
  };
  document.addEventListener('visibilitychange',()=>{if(document.hidden) finishCalibration('Đã dừng vì trang bị ẩn.');});
  el('watchHub').addEventListener('change',()=>{if(!el('watchHub').checked) finishCalibration('Đã dừng theo dõi.');});
  let diagnostic=null;
  el('hubDiagnostic').onclick=()=>{
    if(!diagnostic)return;
    const a=document.createElement('a');
    a.href=URL.createObjectURL(new Blob([pretty(diagnostic)],{type:'application/json'}));
    a.download='VBot-One-Hub-diagnostics.json';
    a.click();
    hubNotice('Đã yêu cầu trình duyệt tải báo cáo chẩn đoán.');
    setTimeout(()=>URL.revokeObjectURL(a.href),1000);
  };
  let lastRing=null, lastSample=null, counters=null;
  function monitorCounters(s){
    const supported=Number.isInteger(s.counter_epoch);
    el('hubResetCounters').disabled=!supported;
    const fields=['mic_overruns','audio_underruns','ir_errors','command_errors','button_dropped','speaker_replaced'];
    if(!counters || counters.serial!==serial || counters.epoch!==s.counter_epoch ||
       s.uptime_ms<counters.uptime || fields.some(k=>s[k]<counters.base[k])){
      counters={serial,epoch:s.counter_epoch,uptime:s.uptime_ms,base:{...s}};
    }
    counters.uptime=s.uptime_ms;
    const delta=fields.map(k=>(s[k]??0)-(counters.base[k]??0));
    const lines=['Tăng từ đầu lượt đo · Mic '+delta[0]+' · Loa '+delta[1]+' · IR '+delta[2]+
      ' · Lệnh '+delta[3]+' · Nút '+delta[4]+' · Gói loa bị thay '+delta[5]];
    if(supported){
      lines.push('IR thu lỗi '+s.ir_rx_errors+' · Phát lỗi '+s.ir_tx_errors+' · Xung bị lọc '+s.ir_glitches,
        'Lỗi lúc mở luồng / đang chạy · Mic '+s.mic_start_overruns+' / '+s.mic_run_overruns+
        ' · Loa '+s.speaker_start_underruns+' / '+s.speaker_run_underruns+
        ' · Căn lại mic khi mở '+s.mic_start_realigns);
      if(s.last_error && s.last_error!=='none') lines.push('Lỗi gần nhất trên bo · '+s.last_error+
        ' tại '+(s.last_error_ms/1000).toFixed(2)+' giây sau khởi động');
    }
    const box=el('hubFaults'), text=lines.join('\n');
    box.style.whiteSpace='pre-line';
    if(box.textContent!==text) box.textContent=text;
  }
  const details=el('hubStatus').closest('details');
  function renderDetails(){
    el('hubStatus').textContent=details.open && lastSample ? pretty(lastSample) : '';
  }
  details.addEventListener('toggle',renderDetails);
  function streamLabel(text,ok=false){
    el('hubStream').className='badge '+(ok?'bg-success':'bg-secondary');
    el('hubStream').textContent=text;
  }
  function vu(ch,target){
    const bar=el('vu-'+ch);
    cancelAnimationFrame(bar.anim);
    if(!target || window.matchMedia('(prefers-reduced-motion: reduce)').matches){
      bar.value=target; return;
    }
    const from=bar.value, start=performance.now();
    function tick(t){
      const progress=Math.min(1,Math.max(0,(t-start)/240));
      bar.value=from+(target-from)*progress;
      if(progress<1) bar.anim=requestAnimationFrame(tick);
    }
    bar.anim=requestAnimationFrame(tick);
  }
  for(const id of ['volume','hubMixer']){
    el(id).oninput=()=>{el(id).dataset.edited='1';};
  }
  const lostSince={};
  let healthTick=0, lastHub='', bearing;
  const angles=[];
  function monitor(data) {
    const now=performance.now();
    if(now-healthTick>4000 || lastHub!==serial || !measure.checked){
      lostSince.left=lostSince.right=0;
      bearing=undefined;angles.length=0;
    }
    healthTick=now;
    lastHub=serial;
    const link=data.transport;
    const late=link?.worker_age_s>10;
    el('hubLatency').className='badge '+(late?'bg-warning text-dark':'bg-secondary');
    el('hubLatency').textContent=(late?'Luồng USB chậm · ':'')+'USB '+(link?.status_ms??'—')+' ms';
    const speaker=data.audio.speaker||{}, levels=data.audio.mixer;
    el('mixerRow').hidden=!levels?.length;
    el('hubAudioState').textContent=(typeof data.audio.mic.mute==='boolean'?'Mic '+(data.audio.mic.mute?'đã tắt tiếng':'bật')+
      ' · Loa trên bo '+(speaker.mute?'đã tắt tiếng':(speaker.volume??'—')+'%'):'')+
      (levels?.length?' · ALSA '+levels.join('% / ')+'%':'');
    for(const [id,value] of [['volume',speaker.volume],['hubMixer',levels?.[0]]]){
      if(Number.isFinite(value) && !el(id).dataset.edited && document.activeElement!==el(id)) el(id).value=value;
    }
    diagnostic={time:new Date().toISOString(),release:data.info.release,version:data.info.version,
      status:data.status,audio:data.audio,direction:data.direction,transport:link,buttons:data.buttons};
    el('hubDiagnostic').disabled=false;
    el('hubTransport').textContent=link?(link.standalone?'Quản lý độc lập · ':link.service?'Qua dịch vụ One Hub · ':'')+'USB Serial · '+(link.backend==='rust'?'Rust':'Python')+' · Mất kết nối '+link.disconnects+
      ' · Mở lại '+link.reconnects+' · Bỏ sự kiện '+link.event_losses+
      (link.worker||link.standalone?'':' · Luồng điều khiển chưa chạy'):'';

    const dir=data.direction||{};
    const reasons={frozen:'Tạm ngừng cập nhật hướng khi xử lý tiếng vọng',idle:'Chưa thu',disabled:'Chưa bật hai mic',other_source:'Nguồn thu khác',mono:'Đang thu mono',weak_channel:'Thiếu tín hiệu một kênh',quiet:'Chưa đủ tín hiệu'};
    reasons.standalone='Chạy VBot với hai mic để dùng DOA';
    calibrationStep(data);
    el('hubPipeline').textContent=dir.channels?[
      dir.channels+' kênh',dir.rate?dir.rate+' Hz':'',dir.mode||'',
      dir.distance_mm?dir.distance_mm+' mm':'',
      dir.dual_ready?'AEC3 hai kênh đã khởi tạo':dir.aec_ready?'AEC3 đã nạp, chưa xác nhận hai kênh':'AEC3 chưa nạp'
    ].filter(Boolean).join(' · '):'';
    const valid=dir.reason==='ok' && Number.isFinite(dir.angle);
    el('hubPointer').hidden=!valid;
    if(!valid){angles.length=0;bearing=undefined;}
    else{
      angles.push(dir.angle);
      if(angles.length>3)angles.shift();
      const angle=angles.length===3?[...angles].sort((a,b)=>a-b)[1]:dir.angle;
      bearing=Number.isFinite(bearing)?bearing+0.55*(angle-bearing):angle;
    }
    if(valid) el('hubPointer').style.left=((bearing+90)/1.8)+'%';
    el('hubDirection').textContent=valid?dir.angle+'° · Tương quan '+dir.coherence:(reasons[dir.reason]||'Chưa có dữ liệu');
    firmware=data.info;
    const s=data.status;
    monitorCounters(s);
    const mic=data.audio.mic;
    el('hubOnline').textContent='USB đã kết nối';
    el('hubOnline').className='badge bg-success';
    el('hubUptime').textContent='Hoạt động '+Math.floor(s.uptime_ms/3600000)+' giờ '+Math.floor(s.uptime_ms/60000)%60+' phút';
    if(measure.checked) for(const ch of ['left','right']){
      const peak=mic[ch+'_raw'];
      const db=peak>0?20*Math.log10(peak/32768):-Infinity;
      vu(ch,s.recording&&Number.isFinite(peak)?Math.max(0,Math.min(100,(db+80)*1.25)):0);
      const rms=mic[ch+'_rms_raw'], detail=el('rms-'+ch);
      if(detail){
        const clipped=mic[ch+'_clipping'], limited=mic[ch+'_limiting'];
        detail.textContent=!s.recording||!Number.isFinite(rms)?'':
          'RMS '+(rms>0?(20*Math.log10(rms/32768)).toFixed(1):'−∞')+' dBFS'+
          (clipped?' · Clipping':'')+(limited?' · Đang giới hạn gain':'');
        const silent=s.recording&&!mic.mute&&Number.isFinite(rms)&&rms<=2&&mic[(ch==='left'?'right':'left')+'_rms_raw']>100;
        lostSince[ch]=silent?(lostSince[ch]||now):0;
        const missing=silent&&now-lostSince[ch]>=2500;
        if(missing)detail.textContent+=' · Nghi mất tín hiệu, kiểm tra dây và gain';
        detail.className='small '+(missing||s.recording&&clipped?'text-danger':s.recording&&limited?'text-warning':'text-muted');
      }
      el('level-'+ch).textContent=!s.recording?'Nghỉ':!Number.isFinite(peak)?'—':peak?db.toFixed(1)+' dBFS':'−∞ dBFS';
    }
    for(const [key,title] of Object.entries(keyNames)){
      const state=data.buttons?.[key];
      const badge=el('key-'+key)||document.createElement('span');
      badge.id='key-'+key;
      badge.className='badge '+(state?.pressed?'bg-success':'bg-secondary');
      badge.textContent=title+' · '+(!s.buttons[key]?'Tắt':!state?'Chờ':(state.pressed?'Nhấn':'Thả')+' '+(state.duration_ms??0)+' ms · '+state.count+' lần');
      if(!badge.isConnected) el('hubKeys').append(badge);
    }
    if (previousIr!==null && s.ir_received>previousIr) {
      el('irMonitor').classList.add('text-success');
      setTimeout(()=>el('irMonitor').classList.remove('text-success'),1500);
    }
    previousIr=s.ir_received;
    el('irMonitor').textContent='IR · Thu '+s.ir_received+' · Phát '+s.ir_sent+' · Lỗi '+s.ir_errors+(s.ir_busy?' · Đang phát':'');
    el('hubHealth').textContent='Nút bị bỏ qua '+(s.button_dropped??'—')+' · Mic tràn '+s.mic_overruns+' · Loa thiếu mẫu '+s.audio_underruns+' · Lỗi lệnh '+s.command_errors+
      (mic.limiting?' · Đang giới hạn gain mic':'')+(mic.clipping?' · Mic bị clipping':'')+
      (s.restart_required?' · Cần khởi động lại bo':'')+
      (s.disk_error==='disk.busy'?' · Chờ dừng âm thanh hoặc IR để lưu':
       s.disk_error==='disk.revision_conflict'?' · Cấu hình trên ổ cũ hơn cấu hình USB Serial':
       s.disk_error?' · Lỗi ổ cấu hình '+s.disk_error:s.disk_pending?' · Đang chờ lưu cấu hình':'')+
      (s.config_error?' · Kiểm tra '+s.config_error:'')+
      (s.disk_stale?' · Cấu hình ổ USB đã cũ. Khởi động lại bo trước khi sửa trên ổ.':'');
    const resources=el('hubResources');
    if(resources){
      resources.hidden=!Number.isFinite(s.heap_capacity);
      resources.textContent=resources.hidden?'':[
        'RAM chính sau cấp phát tĩnh '+(s.heap_capacity/1024).toFixed(2)+' KiB',
        'Stack còn tại điểm đo '+s.stack0_sample+' B',
        'Vòng lặp nhân 0 TB/đỉnh '+s.loop_avg_us+'/'+s.loop_peak_us+' µs',
        'Tác vụ loa đỉnh '+s.audio_peak_us+' µs',
        'Nhân 1 '+(s.core1_active?'đang chạy':'nghỉ'),
        'DMA trống '+s.dma_free+'/12','PIO SM trống '+s.pio_free+'/8'
      ].join(' · ');
    }
    const signature=[s.ws2812,s.count,data.pixels].join('/');
    if(lastRing===signature) return;
    lastRing=signature;
    const ctx=el('ring').getContext('2d');
    ctx.clearRect(0,0,500,500);
    const n=s.ws2812?s.count:0;
    for(let i=0;i<n;i++){
      const angle=2*Math.PI*i/n;
      ctx.beginPath();
      ctx.arc(250+205*Math.sin(angle),250-205*Math.cos(angle),Math.min(30,560/n),0,Math.PI*2);
      ctx.fillStyle='#'+(data.pixels?.slice(i*6,i*6+6)||'000000');
      ctx.fill();
      ctx.strokeStyle='#9ba7b5';ctx.stroke();
    }
    ctx.fillStyle='#64748b';ctx.font='bold 30px sans-serif';ctx.textAlign='center';
    ctx.fillText(n?n+' LED':'Vòng đã tắt',250,260);
    el('hubIndex').max=Math.max(0,n-1);
  }

  const labels={mic_i2s:'Mic I²S',speaker_i2s:'Loa I²S',led_onboard:'LED trên bo',ws2812:'Vòng WS2812',
    receiver_rx:'IR thu',transmitter_tx:'IR phát',active:'Kích hoạt',mute:'Tắt âm',gain_db:'Gain trái (dB)',
    gain_right_db:'Gain phải (dB)',volume:'Âm lượng (%)',swap_lr:'Đảo trái/phải',mode:'Nguồn mic',
    offset:'Dịch vòng (bóng)',color_order:'Thứ tự màu',show_volume:'Báo âm lượng Hub',
    mono:'Trộn hai kênh loa (mono)',dc_block:'Lọc DC từng mic',
    debounce_ms:'Chống dội (ms)',reverse:'Đảo chiều',brightness:'Độ sáng (%)',led_count:'Số bóng',...keyNames};
  const orders=Object.fromEntries(['GRB','RGB','BRG','RBG','GBR','BGR'].map(k=>[k,k]));
  const modes={stereo:'Stereo L/R cố định'};
  const limits={offset:[0,99],brightness:[0,100],led_count:[1,100],debounce_ms:[0,999],volume:[0,100],gain_db:[-12,24],gain_right_db:[-12,24]};
  const groups=['mic_i2s','speaker_i2s','led.led_onboard','led.ws2812','button.up','button.down','button.wakeup','button.mic','ir_control.receiver_rx','ir_control.transmitter_tx'];
  const group=(config,path)=>path.split('.').reduce((o,k)=>o?.[k],config);
  let schema=null;
  function validate(config) {
    const pins=new Map();
    if(!schema) throw Error('Đọc cấu hình từ bo trước.');
    for(const path of groups) {
      const values=group(config,path);
      const title=labels[path.split('.').pop()];
      const expected=group(schema,path);
      if(!values||!expected||Object.keys(values).length!==Object.keys(expected).length) throw Error('Kiểm tra nhóm '+title);
      for(const [key,original] of Object.entries(expected)){
        const value=values[key];
        const field=title+' · '+(labels[key]||key);
        if(typeof value!==typeof original) throw Error('Thiếu hoặc sai kiểu '+field);
        if(key==='color_order'&&!Object.keys(orders).includes(value)) throw Error('Sai thứ tự màu');
        if(key==='mode'&&!Object.keys(modes).includes(value)) throw Error('Sai nguồn mic');
        if(typeof original!=='number') continue;
        const [min,max]=limits[key]||[0,29];
        if(!Number.isInteger(value)||value<min||value>max) throw Error(field+' cần từ '+min+' đến '+max);
        if(key.startsWith('gp_')&&values.active) {
          if(pins.has(value)) throw Error('GP'+value+' trùng giữa '+pins.get(value)+' và '+field);
          pins.set(value,field);
        }
      }
      if(values.active && (path==='mic_i2s'&&values.gp_ws!==values.gp_sck+1 || path==='speaker_i2s'&&values.gp_lrc!==values.gp_bclk+1))
        throw Error(title+' cần hai chân clock liên tiếp theo thứ tự.');
    }
    return config;
  }
  function renderFields(config) {
    const fields=el('hubFields');
    fields.replaceChildren();
    for(const path of groups){
      const details=document.createElement('details');
      details.className='border rounded p-2 mb-1';
      const title=document.createElement('summary');
      title.textContent=labels[path.split('.').pop()];
      details.append(title);
      const values=group(config,path);
      for(const key of Object.keys(group(schema,path))){
        const original=group(schema,path)[key];
        const row=document.createElement('label');
        row.className='d-flex align-items-center justify-content-between gap-2 my-2';
        row.textContent=labels[key]||key;
        const choices=key==='mode'?modes:key==='color_order'?orders:null;
        const input=document.createElement(choices?'select':'input');
        input.style.maxWidth='52%';
        const toggle=typeof original==='boolean';
        input.className=toggle?'form-check-input':choices?'form-select border-success':'form-control border-success';
        if(key==='mode') input.disabled=true;
        if(choices) for(const [val,label] of Object.entries(choices)) input.add(new Option(label,val));
        else if(toggle) input.type='checkbox';
        else {input.type='number';[input.min,input.max]=limits[key]||[0,29];}
        if(toggle) input.checked=values[key]; else input.value=values[key];
        input.oninput=()=>{
          values[key]=toggle?input.checked:choices?input.value:input.valueAsNumber;
          el('hubConfig').value=pretty(config);
          try {validate(config); el('hubValidation').textContent='';}
          catch(e){el('hubValidation').textContent=e.message;}
        };
        row.append(input); details.append(row);
      }
      fields.append(details);
    }
  }
  function loadConfig(config){
    schema=JSON.parse(pretty(config));
    el('hubConfig').value=pretty(config);
    renderFields(config);
    el('hubValidation').textContent='';
  }
  el('hubConfig').oninput=()=>{
    try {
      const config=validate(JSON.parse(el('hubConfig').value));
      renderFields(config); el('hubValidation').textContent='';
    } catch(e){el('hubFields').replaceChildren();el('hubValidation').textContent=e.message;}
  };
  el('hubFile').onchange=async()=>{
    const file=el('hubFile').files[0];
    if(!file)return;
    try {
      if(!schema||!source||source!==serial) throw Error('Cần đọc từ bo trước.');
      if(file.size>16384) throw Error('Tệp cấu hình quá lớn.');
      const config=JSON.parse(await file.text());
      // Migrate backups taken before per-channel routing.
      config.mic_i2s.gain_right_db??=config.mic_i2s.gain_db;
      config.mic_i2s.mode='stereo';
      config.speaker_i2s.swap_lr??=false;
      if('dc_block' in schema.mic_i2s){
        config.mic_i2s.dc_block??=false;
        config.speaker_i2s.mono??=false;
        config.led.ws2812.offset??=0;
        config.led.ws2812.color_order??='GRB';
        config.led.ws2812.show_volume??=false;
      }
      validate(config);
      el('hubConfig').value=pretty(config);
      el('hubConfig').oninput();
      el('hubValidation').textContent='Đã nhập bản sao. Chưa ghi vào bo.';
      hubNotice(el('hubValidation').textContent);
    }catch(e){el('hubValidation').textContent=e.message;hubNotice(e.message,true);}
    finally{el('hubFile').value='';}
  };
  async function request(action, extra={}) {
    const body = new URLSearchParams({csrf_token:window.VBOT_CSRF_TOKEN, payload:JSON.stringify({action,serial,...extra})});
    const controller=new AbortController();
    const timeout=setTimeout(()=>controller.abort(),action==='status'?12000:action.endsWith('_release')?155000:120000);
    let result;
    try {
      const response = await fetch('includes/php_ajax/One_Hub.php',{method:'POST',body,signal:controller.signal});
      result=await response.json();
    } catch(error) {
      if (controller.signal.aborted) throw Error('Hết thời gian chờ USB. Kiểm tra trạng thái trước khi thử lại.');
      throw error;
    } finally { clearTimeout(timeout); }
    if (!result.success) throw Error(result.message);
    return result.data;
  }
  async function run(action, button, sample) {
    if(['speaker_left','speaker_right'].includes(action)&&!confirm('Phát âm thử qua loa Hub?'))return;
    if (busy) {
      if (button && polling && !afterPoll) afterPoll={action,button};
      else if (button && !button.preview) hubNotice('Đang xử lý thao tác trước. Vui lòng đợi.');
      return;
    }
    busy = true;
    polling = action==='status';
    let done;
    try {
      const extra = {};
      if(action==='status'){ extra.preview=true; extra.levels=measure.checked; }
      if (['reset_counters','reset','save','restart','bootloader','send','install_release'].includes(action)) {
        if (!serial) throw Error('Kiểm tra USB trước.');
        const warn=action==='install_release'?' Nếu Hub đang thu hoặc phát, dịch vụ WebUI độc lập sẽ tạm dừng VBot và khởi động lại sau khi nạp.':'';
        if (!confirm(button.textContent+' · '+serial+'?'+warn)) return;
        if(action==='install_release') extra.pause_vbot=true;
      }
      if(button && !button.preview) done=showHubLoading();
      if (action.endsWith('_release')) {
        extra.checked_tag=checkedTag;
        checkedTag='';
        extra.sha256=digest;
        digest='';
        el('hubInstall').disabled=true;
      }
      if (action==='save') {
        if (source!==serial) throw Error('Cần đọc cấu hình của đúng bo trước.');
        extra.config = validate(JSON.parse(el('hubConfig').value));
      }
      if(action==='mixer') extra.value=number('hubMixer');
      if (action==='gain'||action==='volume') extra.value = number(action);
      if (action.endsWith('_mute')) extra.value = button.dataset.value==='1';
      if (action==='send') extra.pulses = JSON.parse(el('hubIR').value);
      if (action==='led') {
        extra.effect=button.effect;
        extra.target=button.target;
        el('hubLedResult').textContent='';
        if (extra.effect==='pixel' || extra.effect==='rgb') {
          extra.rgb=button.color.slice(1).match(/../g).map(x=>parseInt(x,16));
          extra.brightness=number('hubBrightness');
        }
        if (extra.effect==='pixel') {
          if(extra.target!=='external') throw Error('Chọn GP19 để điều khiển từng bóng.');
          extra.index=number('hubIndex');
        }
      }
      if (action!=='status' && !button?.preview) msg.textContent=action==='learn'?'Hướng remote vào GP6 và nhấn nút…':'Đang giao tiếp với bo…';
      if (sample && !sample.success) throw Error(sample.message);
      const data=sample ? sample.data : await request(action==='backup'?'config':action,extra);
      if(action==='status' && extra.levels!==measure.checked) return;
      if(action==='mixer'||action==='volume') delete el(action==='mixer'?'hubMixer':'volume').dataset.edited;
      if(action==='led') {
        const pin=extra.target==='external'?'GP19':'GP23';
        const result=extra.effect==='off'?'Đã gửi lệnh tắt LED':extra.effect==='auto'?'Đã chọn chế độ tự động':'Đã áp dụng '+extra.effect;
        el('hubLedResult').textContent=result+' trên '+pin+'.';
      } else if(action==='status') {
        if (serial && serial!==data.info.serial_number) invalidateConnection();
        serial=data.info.serial_number;
        monitor(data);
        el('hubName').textContent=[data.info.name,data.info.version,data.info.release].filter(Boolean).join(' · ');
        el('hubId').textContent=serial+' · '+data.port;
        lastSample=data; if(details.open) renderDetails();
        el('hubAudio').textContent='Mic '+(data.status.recording?'đang thu':'nghỉ')+' · Loa '+(data.status.playing?'đang phát':'nghỉ')+' · '+data.status.count+' LED';
        el('hubButton').textContent=data.button.name?'Nút '+data.button.name+' · '+(data.button.pressed?'nhấn':'thả')+' · '+data.button.time+' ms':'Chưa có sự kiện nút';
      } else if(action.endsWith('_release')) {
        el('hubRelease').textContent=pretty(data);
        if(action==='check_release') {
          if(data.verified===false) {
            const same=firmware?.version===data.version && firmware?.release===data.release;
            const details='GitHub · '+data.version+' '+data.release+
              (firmware ? (same?' · Trùng phiên bản trên bo.':' · Khác phiên bản trên bo.') : '');
            el('hubRelease').textContent=details+'\nChưa xác minh chữ ký. '+data.notice;
            el('hubInstall').textContent='Nạp bản đã kiểm tra';
            msg.textContent=details+' Chỉ xem phiên bản. '+data.notice;
            hubNotice(msg.textContent,true);
            return;
          }
          if(data.verified!==true || !data.github_tag || !/^[a-f0-9]{64}$/.test(data.sha256)) throw Error('Chưa xác nhận bản GitHub.');
          checkedTag=data.github_tag;
          digest=data.sha256;
          const same=firmware?.version===data.version && firmware?.release===data.release;
          el('hubInstall').textContent=(same?'Nạp lại ':'Nạp ')+data.version+' '+data.release+' từ GitHub';
          el('hubRelease').textContent='GitHub '+(data.github_source==='tag'?'(tag)':'(Release)')+' · '+data.version+' '+data.release+
            (same?' · Trùng phiên bản trên bo.':'')+'\nĐã xác minh chữ ký và firmware UF2.';
          el('hubInstall').disabled=false;
        }
      } else if(action==='reset_counters'){
        counters=null;
        monitorCounters(data);
        el('hubHealth').textContent='Đã đặt lại các bộ đếm trên bo.';
        el('irMonitor').textContent='IR · Thu '+data.ir_received+' · Phát '+data.ir_sent+' · Lỗi '+data.ir_errors;
        lastSample=diagnostic=null;
        el('hubDiagnostic').disabled=true;
        renderDetails();
      } else if(action==='config') {
        source=serial; loadConfig(data);
      } else if(action==='save'){
        loadConfig(data);
      } else if(action==='reset'){
        source=''; schema=null;
        el('hubFields').replaceChildren(); el('hubConfig').value='';
      } else if(action==='backup') {
        const a=document.createElement('a');
        a.href=URL.createObjectURL(new Blob([pretty(data)],{type:'application/json'}));
        a.download='Config-'+serial+'.json'; a.click(); setTimeout(()=>URL.revokeObjectURL(a.href),1000);
      } else if(action==='learn') el('hubIR').value=JSON.stringify(data);
      if (['restart','bootloader','install_release'].includes(action)) invalidateConnection();
      if (button?.preview || (action==='status' && !button && !msg.dataset.disconnected && msg.className!=='alert alert-secondary')) return;
      if (action==='status') delete msg.dataset.disconnected;
      msg.className='alert alert-success';
      const notices={
        reset_counters:'Đã đặt lại bộ đếm lỗi trên bo.',status:'Đã kết nối VBot One Hub với cổng USB',gain:'Đã đặt gain mic.',volume:'Đã đặt âm lượng loa trên bo.',
        speaker_left:'Đã gửi âm thử kênh trái.',speaker_right:'Đã gửi âm thử kênh phải.',mixer:'Đã đặt âm lượng ALSA.',mic_mute:extra.value?'Đã tắt mic.':'Đã bật mic.',
        speaker_mute:extra.value?'Đã tắt loa.':'Đã bật loa.',led:el('hubLedResult').textContent,
        config:'Đã đọc cấu hình từ bo.',backup:'Đã yêu cầu trình duyệt tải bản sao cấu hình.',
        save:'Đã gửi cấu hình và đọc lại từ bo.',reset:'Đã gửi lệnh khôi phục mặc định.',
        learn:'Đã học lệnh IR.',send:'Đã gửi lệnh phát IR.',
        check_release:'Đã xác minh chữ ký và firmware UF2. Có thể nạp lại cùng phiên bản.',
        install_release:'Đã nạp và xác minh firmware.',restart:'Đã gửi lệnh khởi động lại bo.',
        bootloader:'Đã yêu cầu vào BOOTSEL. Kiểm tra ổ RPI-RP2.'
      };
      if(action==='install_release'){
        if(data.service_restarted===true) notices.install_release+=' Đã chạy lại dịch vụ VBot.';
        if(data.service_restarted===false) notices.install_release+=' Cần khởi động VBot thủ công.';
        const state = {preserved:'Cấu hình được giữ nguyên.', restored:'Đã khôi phục và đọc lại cấu hình.',
          schema_changed:'Cấu trúc cấu hình đã thay đổi. Hãy kiểm tra và khôi phục thủ công.'};
        notices.install_release+=' '+(state[data.config_state]||'Cần kiểm tra lại cấu hình thủ công.')+
          (data.backup?' Bản sao lưu trên máy VBot: '+data.backup:'');
      }
      msg.textContent=notices[action]||'Đã nhận phản hồi từ bo.';
      if(button) hubNotice(msg.textContent,action.endsWith('_release')||action==='bootloader');
    } catch(e) {
      if (button?.preview) {
        lastColor='';
        el('hubLedResult').textContent=e.message;
        return;
      }
      if(action==='status') {
        invalidateConnection();
        el('hubAudio').textContent=el('hubButton').textContent=el('hubHealth').textContent='';
        el('irMonitor').textContent=el('hubUptime').textContent=el('hubId').textContent='';
        lastSample=lastRing=null;
        el('hubResetCounters').disabled=true;
        el('hubFaults').textContent='';
        el('hubStatus').textContent=el('hubLatency').textContent=el('hubAudioState').textContent='';
        el('mixerRow').hidden=true;
        previousIr=null;
        finishCalibration('Đã dừng đo vì mất kết nối.');
        el('hubPipeline').textContent='';
        el('hubTransport').textContent='Báo cáo giữ mẫu cuối trước khi mất kết nối.';
        msg.dataset.disconnected='1';
        el('hubOnline').className='badge bg-danger';
        el('hubOnline').textContent='Mất kết nối USB';
        el('hubPointer').hidden=true; el('hubDirection').textContent='—';
        el('hubKeys').replaceChildren();
        for(const ch of ['left','right']){vu(ch,0);el('level-'+ch).textContent='—';if(el('rms-'+ch)) el('rms-'+ch).textContent='';}
        el('ring').getContext('2d').clearRect(0,0,500,500);
      }
      if(action==='install_release' && /Stop audio and IR before updating|Chưa nạp firmware\./i.test(e.message)){
        const reason = /Stop audio and IR before updating/i.test(e.message)
          ? 'Hub đang bận. Kiểm tra mic, loa, IR và việc lưu cấu hình.' : e.message;
        e = new Error(reason+' Nếu mic đang thu, dừng VBot. Nếu loa vẫn báo đang phát dù đã dừng nhạc, kiểm tra Multiroom Bridge. Giữ dịch vụ WebUI Hub chạy. Sau khi nạp, bật lại các dịch vụ đã dừng.');
      }
      msg.className='alert alert-danger'; msg.textContent=e.message;
      if(button) hubNotice(e.message,true);
    } finally {
      done?.();
      busy=polling=false;
      const next=afterPoll;
      afterPoll=null;
      if(next) run(next.action,next.button);
      else flushLed();
    }
  }
  // Calibration continues over SSE. Keep the stop button accessible between samples.
  for(const button of [calibrationButton,el('hubCompare'),el('hubDiagnostic')]){
    button.onclick=withHubLoading(button.onclick);
  }
  el('hubFile').onchange=withHubLoading(el('hubFile').onchange);
  panel.querySelectorAll('button[data-op]').forEach(b=>{
    if (!b.className) b.className='btn btn-outline-primary btn-sm m-1';
    b.onclick=()=>{
      if (b.dataset.op==='led') return queueLed(b.dataset.effect || el('hubEffect').value);
      if (b.dataset.op!=='status') cancelPreview();
      run(b.dataset.op,b);
    };
  });
  // POST keeps CSRF out of the URL. Only status uses SSE, never replay commands.
  let watcher=null, retryTimer=0, retryDelay=3000;
  const watching=()=>!document.hidden && el('watchHub').checked;
  function stopWatch(){
    clearTimeout(retryTimer);
    retryTimer=0;
    watcher?.abort();
    watcher=null;
    streamLabel('Đã dừng theo dõi');
  }
  function syncWatch(){
    if(!watching()) return stopWatch();
    if(!watcher && !retryTimer) watch();
  }
  async function watch(){
    streamLabel('Đang kết nối SSE');
    const controller=watcher=new AbortController();
    const body=new URLSearchParams({csrf_token:window.VBOT_CSRF_TOKEN,payload:JSON.stringify({action:'watch',levels:measure.checked})});
    let timer, delay=100, received=false;
    const opened=performance.now();
    const reset=()=>{
      clearTimeout(timer);
      timer=setTimeout(()=>controller.abort(),10000);
    };
    try {
      reset();
      const response=await fetch('includes/php_ajax/One_Hub.php',{method:'POST',body,signal:controller.signal});
      if(!response.ok || !response.headers.get('content-type')?.startsWith('text/event-stream') || !response.body)
        throw Error('SSE unavailable');
      const reader=response.body.getReader(), decoder=new TextDecoder();
      let buffer='';
      while(watcher===controller){
        const {done,value}=await reader.read();
        if(watcher!==controller) return;
        if(done){
          if(!received) throw Error('Empty stream');
          // A buffering proxy may close after just one sample. Avoid rapid reconnects.
          if(performance.now()-opened<2000){
            delay=retryDelay;
            retryDelay=Math.min(30000,retryDelay*2);
          }
          break;
        }
        buffer+=decoder.decode(value,{stream:true});
        const frames=buffer.split(/\r?\n\r?\n/);
        buffer=frames.pop();
        if(buffer.length>262144) throw Error('Incomplete SSE frame');
        for(const frame of frames){
          if(!frame.startsWith('data:')) continue;
          const sample=JSON.parse(frame.slice(5));
          if(!received) streamLabel('SSE đang hoạt động',true);
          received=true;
          if(performance.now()-opened>=2000) retryDelay=3000;
          reset();
          await run('status',null,sample);
          if(watcher!==controller) return;
        }
      }
    } catch(error){
      if(watcher!==controller) return;
      controller.abort();
      streamLabel('Đang kết nối lại SSE · Kiểm tra dự phòng');
      delay=retryDelay;
      retryDelay=Math.min(30000,retryDelay*2);
      // Older API or buffered proxy: check once per retry, without a tight loop.
      if(watching()) await run('status');
    } finally {
      clearTimeout(timer);
      controller.abort();
      if(watcher===controller){
        watcher=null;
        if(watching()) retryTimer=setTimeout(()=>{retryTimer=0;syncWatch();},delay);
      }
    }
  }
  document.addEventListener('visibilitychange',syncWatch);
  el('watchHub').addEventListener('change',()=>{counters=null;syncWatch();});
  window.addEventListener('pagehide',stopWatch);
  window.addEventListener('pageshow',event=>{
    if(event.persisted || measure.checked){measure.checked=false;changeMeasure();}
    else syncWatch();
  });
  if(watching()) syncWatch();
  else if(!document.hidden) run('status');
})();
