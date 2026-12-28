document.querySelectorAll('[data-vbot-stream]').forEach(box=>{
  const mode=box.dataset.vbotStream;
  let stream;
  function close(){stream?.close();stream=null;}
  function start(){
    if(document.hidden||stream)return;
    if(!window.EventSource){box.hidden=true;return;}
    stream=new EventSource('includes/php_ajax/RuntimeStream.php?mode='+mode);
    stream.onmessage=e=>{
      const data=JSON.parse(e.data);
      if(!data)return;
      if(mode==='services'){
        box.replaceChildren();
        for(const [name,state] of Object.entries(data)){
          const tag=document.createElement('span');
          tag.className='badge m-1 bg-'+(state==='active'?'success':state==='failed'?'danger':'secondary');
          tag.textContent=name+' · '+state;
          box.append(tag);
        }
      }else{
        box.hidden = !data.stage || data.stage === 'idle';
        if (box.hidden) { box.textContent = ''; return; }
        const stages={restored:'Đã khôi phục bản trước',download:'Đang tải',Program:'Đang cập nhật chương trình',WebUI:'Đang cập nhật giao diện',success:'Đã cập nhật tệp',error:'Cập nhật lỗi, hãy kiểm tra nhật ký'};
        const waiting=data.api===false&&data.restart_required===true&&Date.now()/1000-data.at<120;
        const spinning=['download','Program','WebUI'].includes(data.stage)||(waiting&&data.stage==='success');
        const text=(stages[data.stage]||data.stage)+(Number.isFinite(data.percent)?' '+data.percent+'%':'')+
          (data.at?' · '+new Date(data.at*1000).toLocaleString():'')+
          (data.restart_required===false?' · Không tự khởi động lại VBot theo cấu hình':
           data.api===true?' · Cổng API đã mở':
           data.api===false&&data.restart_required===true?
             (waiting?' · Đang chờ cổng API':' · API chưa mở, hãy kiểm tra dịch vụ VBot'):'');
        if(box.textContent!==text||!!box.querySelector('.spinner-border')!==spinning){
          box.textContent=text;
          if(spinning){
            const spin=document.createElement('span');
            spin.className='spinner-border spinner-border-sm text-primary me-2 align-middle';
            spin.setAttribute('aria-hidden','true');
            box.prepend(spin);
          }
        }
      }
    };
    stream.onerror=()=>{if(stream?.readyState===2){close();setTimeout(start,5000);}};
  }
  document.addEventListener('visibilitychange',()=>document.hidden?close():start());
  window.addEventListener('pagehide',close);
  window.addEventListener('pageshow',start);
  start();
});
