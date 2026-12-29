(() => {
  'use strict';
  const byId = id => document.getElementById(id);
  const room = byId('speaker_rooms'), group = byId('speaker_groups');
  if (!room || !group) return;
  const available = new Set();
  const notice = message => { byId('speakerFeedback').textContent = message; };
  function read(field) {
    const data = JSON.parse(field.value);
    if (!data || Array.isArray(data) || typeof data !== 'object') throw Error('Cần nhập đối tượng JSON.');
    return new Map(Object.entries(data));
  }
  function change(fn) {
    try {
      const rooms = read(room), groups = read(group);
      if ([...groups.values()].some(a => !Array.isArray(a))) throw Error('Kiểm tra danh sách thành viên.');
      fn(rooms, groups);
      room.value = JSON.stringify(Object.fromEntries(rooms), null, 2);
      group.value = JSON.stringify(Object.fromEntries(groups), null, 2);
      room.dispatchEvent(new Event('input', {bubbles:true}));
      notice('Đã sửa bản nháp. Nhấn Lưu cấu hình để ghi lại.');
      paint();
    } catch (e) { notice(e.message); }
  }
  function node(tag, cls, text) {
    const el = document.createElement(tag);
    el.className = cls;
    if (text) el.textContent = text;
    return el;
  }
  function removeButton(fn) {
    const b = node('button','btn btn-outline-danger btn-sm','Xóa');
    b.type = 'button';
    b.onclick = fn;
    return b;
  }
  function paint() {
    try {
      const rooms = read(room), groups = read(group);
      const names = new Set([...rooms.keys(), ...available]);
      const rows = byId('speakerRows'), list = byId('speakerGroupRows');
      rows.replaceChildren();
      list.replaceChildren();
      for (const name of names) {
        const row = node('div','row g-2 mb-2 align-items-center');
        const label = node('label','col-sm-5 text-break',name);
        const cell = node('div','col'), input = node('input','form-control');
        label.htmlFor = input.id = 'roomName'+rows.childElementCount;
        input.placeholder = 'Tên phòng';
        input.value = rooms.get(name) || '';
        input.onchange = () => change((r,g) => {
          const alias = input.value.trim(), old = r.get(name);
          if (alias && [...r].some(([n,v]) => n!==name && v.toLowerCase()===alias.toLowerCase()))
            throw Error('Tên phòng đã có loa khác. Hãy dùng nhóm loa.');
          if (old) for (const [key,values] of g)
            g.set(key,values.map(v => v===old ? name : v));
          if (alias) r.set(name,alias); else r.delete(name);
        });
        cell.append(input);
        row.append(label,cell);
        rows.append(row);
      }
      for (const [name, members] of groups) {
        const card = node('div','border rounded p-2 mb-2');
        const head = node('div','d-flex justify-content-between align-items-center mb-2');
        head.append(node('strong','text-break',name),removeButton(()=>change((r,g)=>g.delete(name))));
        card.append(head);
        const choices = new Set([...names,...members.filter(v=>![...rooms.values()].includes(v))]);
        for (const speaker of choices) {
          const label=node('label','me-3 mb-2 text-break'), check=node('input','form-check-input me-1');
          check.type='checkbox';
          const matches = v => v===speaker || v===rooms.get(speaker);
          check.checked=members.some(matches);
          check.onchange=()=>change((r,g)=>{
            const next=g.get(name).filter(v=>!matches(v));
            if (check.checked) next.push(speaker);
            if (!next.length) {check.checked=true;throw Error('Nhóm cần ít nhất một loa. Dùng Xóa nếu muốn bỏ nhóm.');}
            g.set(name,next);
          });
          label.append(check,document.createTextNode(speaker));
          card.append(label);
        }
        list.append(card);
      }
    } catch (e) { notice(e.message); }
  }
  byId('speakerAdd').onclick=()=>{
    const name=prompt('Tên client đúng như trên loa')?.trim();
    if (name) {available.add(name);paint();}
  };
  byId('speakerGroupAdd').onclick=()=>{
    const name=prompt('Tên nhóm mới')?.trim();
    if (name) change((r,g)=>{
      const first=[...r.keys(),...available][0];
      if (!first) throw Error('Hãy thêm loa trước.');
      if ([...g.keys()].some(v=>v.toLowerCase()===name.toLowerCase())) throw Error('Nhóm đã tồn tại.');
      g.set(name,[first]);
    });
  };
  byId('speakerDiscover').onclick=async function(){
    this.disabled=true;
    const controller=new AbortController(), timer=setTimeout(()=>controller.abort(),12000);
    try {
      const response=await fetch('includes/php_ajax/Client_Control.php',{
        method:'POST', signal:controller.signal, headers:{'X-CSRF-Token':window.VBOT_CSRF_TOKEN||''},
        body:new URLSearchParams({payload:JSON.stringify({action:'list'})})
      });
      const data=await response.json();
      if (!data.success) throw Error(data.message||'Không lấy được danh sách loa.');
      for (const client of data.clients) available.add(client.name);
      notice('Đã tìm thấy '+data.clients.length+' loa kết nối.');
      paint();
    } catch (e) {notice(e.message);}
    finally {clearTimeout(timer);this.disabled=false;}
  };
  for (const field of [room,group]) field.addEventListener('change',paint);
  paint();
})();
