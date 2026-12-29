(() => {
    'use strict';
    const options = window.voiceRoutineOptions;
    const byId = id => document.getElementById(id);
    const beginLoading=()=>typeof window.vbotBeginLoading==='function'?window.vbotBeginLoading():()=>{};
    let data = {version: 1, routines: []}, revision = '', dirty = false, ready = false, busy = false, runningTest = false;
    let hassEntities = [], hassById = new Map(), hassLoading = false, hassMessage = 'Đang đọc dữ liệu Home Assistant đã lưu…';
    let localFiles = [], localLoaded = false, localLoading = false, localMessage = 'Chưa đọc danh sách nhạc Local.';
    const urlActions = ['play_url','play_youtube','play_zingmp3','play_nhaccuatui'];
    const toggleActions = new Set(['media_toggle','conversation_toggle','wakeup_reply_toggle']);
    function isToggleAction(step) {
        if (!step || typeof step.action !== 'string') return false;
        if (step.type === 'home_assistant' || step.type === 'tuya_local') return step.action === 'toggle';
        return step.type === 'action' && (step.action.startsWith('toggle:') || toggleActions.has(step.action));
    }
    const types = {home_assistant: 'Home Assistant', tuya_local: 'Tuya Local', action: 'Thao tác thiết bị, VBot hoặc media', volume: 'Đặt âm lượng', led_brightness: 'Đặt độ sáng LED ở loa', speak: 'Đọc thông báo', wait: 'Chờ'};
    const hassLabels = {turn_on:'Bật / kích hoạt', turn_off:'Tắt', toggle:'Đảo bật/tắt theo trạng thái hiện tại', turn_setup:'Đặt giá trị', turn_open:'Mở rèm', turn_close:'Đóng rèm', turn_stop:'Dừng rèm', turn_cool:'Làm lạnh', turn_auto:'Tự động', turn_heat:'Sưởi', turn_dry:'Hút ẩm', turn_fan_only:'Chỉ quạt'};
    const escape = value => String(value ?? '').replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));
    const selectOptions = (values, selected) => Object.entries(values).map(([value, label]) => `<option value="${escape(value)}" ${value===selected?'selected':''}>${escape(label)}</option>`).join('');
    const searchableActionSelect = (values, selected, field='action', label='Tìm thao tác...') => {
        return `<div class="routine-action-search-wrap"><select data-searchable-select data-search-placeholder="${escape(label)}" class="form-select border-success" data-field="${escape(field)}">${selectOptions(values,selected)}</select></div>`;
    };
    const notice = (message, ok=true, popup=true) => {
        byId('routineNotice').className = `alert ${ok?'alert-info':'alert-danger'} mt-3 mb-0`;
        byId('routineNotice').textContent = message;
        if (popup && typeof window.showMessagePHP === 'function') window.showMessagePHP(escape(message));
        if (popup && !ok && typeof window.show_message === 'function') window.show_message(escape(message));
    };
    function setDirty() {
        const wasDirty=dirty;
        dirty = true;
        if (!wasDirty) notice('Có thay đổi chưa lưu. Lưu toàn bộ trước khi chạy thử.');
    }
    async function post(action, extra={}) {
        const body = new URLSearchParams({action, csrf_token:window.VBOT_CSRF_TOKEN || '', ...extra});
        const response = await fetch(options.endpoint, {method:'POST', credentials:'same-origin', headers:{'X-CSRF-Token':window.VBOT_CSRF_TOKEN || ''}, body});
        const result = await response.json();
        if (!response.ok || !result.success) throw new Error(result.message || 'Không hoàn tất yêu cầu');
        return result;
    }
    async function api(payload) {
        const headers = {};
        if (options.apiKey) headers['VBot-API-Key'] = options.apiKey;
        if (payload) headers['Content-Type'] = 'application/json';
        const response = await fetch(options.api, {method:payload?'POST':'GET', credentials:'same-origin', headers, ...(payload?{body:JSON.stringify(payload)}:{})});
        const result = await response.json();
        if (result.state) renderStatus(result.enabled===false?{...result.state,message:'Kịch bản giọng nói đang tắt theo cấu hình khi khởi động. Bật voice_routines.active và khởi động lại VBot để sử dụng.'}:result.state);
        if (!response.ok || !result.success) throw new Error(result.message || 'Không hoàn tất yêu cầu');
        return result;
    }
    function defaults(type) {
        return {home_assistant:{type,entity_id:'',action:'turn_off',value:null,toggle_fallback:'error'}, tuya_local:{type,device_id:'',entry_key:'',action:'turn_off',toggle_fallback:'error'}, action:{type,action:'media_stop',toggle_fallback:'error'},
            volume:{type,value:25}, led_brightness:{type,value:50}, speak:{type,text:''}, wait:{type,seconds:1}}[type];
    }
    const searchText = value => String(value || '').normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/[đĐ]/g,'d').toLowerCase().replace(/\s+/g,' ').trim();
    function updateHassUi() {
        document.querySelectorAll('.hass-cache-info').forEach(node => { node.textContent = hassMessage; });
        document.querySelectorAll('[data-command="fetch-hass"]').forEach(button => {
            button.disabled = hassLoading;
            button.textContent = hassLoading ? 'Đang tải…' : 'Tải dữ liệu Home Assistant';
        });
        document.querySelectorAll('[data-field="entity_id"]').forEach((input,index) => {
            input.id='routine-hass-entity-'+index;
            const picker=input.closest('.hass-picker');
            picker.querySelector('label').htmlFor=input.id;
            picker.querySelector('.hass-results').id='routine-hass-results-'+index;
            input.setAttribute('aria-controls','routine-hass-results-'+index);
            const label = input.closest('.hass-picker').querySelector('.hass-entity-name');
            const entity = hassById.get(input.value.trim());
            label.textContent = entity ? entity.name + ' — ' + entity.state : '';
            if (input.getAttribute('aria-expanded')==='true') showHassResults(input);
        });
    }
    async function loadHassCache(refresh=false) {
        if (hassLoading) return;
        hassLoading = true;
        const endLoading=beginLoading();
        hassMessage = refresh ? 'Đang tải toàn bộ thực thể từ Home Assistant…' : 'Đang đọc dữ liệu Home Assistant đã lưu…';
        updateHassUi();
        try {
            const settings = {credentials:'same-origin',cache:'no-store'};
            if (refresh) {
                settings.method='POST';
                settings.headers={'X-CSRF-Token':window.VBOT_CSRF_TOKEN || ''};
                settings.body=new URLSearchParams({action:'refresh',csrf_token:window.VBOT_CSRF_TOKEN || ''});
            }
            const response=await fetch(options.hassCache,settings);
            const result=await response.json();
            if (!response.ok || !result.success || !Array.isArray(result.data?.get_hass_all))
                throw new Error(result.message || 'Dữ liệu Home Assistant không hợp lệ');
            hassEntities=result.data.get_hass_all.map(entity => {
                const name=typeof entity.attributes?.friendly_name==='string'?entity.attributes.friendly_name:entity.entity_id;
                return {entity_id:entity.entity_id,name,state:entity.state,
                    supported:Object.hasOwn ? Object.hasOwn(options.hassActions,entity.entity_id.split('.')[0]) : Object.prototype.hasOwnProperty.call(options.hassActions,entity.entity_id.split('.')[0]),
                    search:searchText(name+' '+entity.entity_id)};
            }).sort((a,b)=>Number(b.supported)-Number(a.supported) || a.name.localeCompare(b.name,'vi'));
            hassById=new Map(hassEntities.map(entity=>[entity.entity_id,entity]));
            const time=result.data.updated_at?new Date(result.data.updated_at).toLocaleString('vi-VN'):'';
            hassMessage=hassEntities.length?`Đã có ${hassEntities.length} thực thể${time?' — cập nhật '+time:''}. Tìm theo tên hoặc Entity ID.`:'Chưa có thực thể đã lưu. Nhấn “Tải dữ liệu Home Assistant” hoặc nhập Entity ID trực tiếp.';
            if (refresh) notice(hassMessage);
        } catch (error) {
            hassMessage=error.message+(hassEntities.length?' Danh sách đang có vẫn được giữ.':' Bạn vẫn có thể nhập Entity ID trực tiếp.');
            notice(hassMessage,false);
        } finally { hassLoading=false; updateHassUi(); endLoading(); }
    }
    function showHassResults(input) {
        const picker=input.closest('.hass-picker'), results=picker.querySelector('.hass-results');
        const query=searchText(input.value), words=query.split(' ').filter(Boolean);
        const matches=hassEntities.filter(entity=>words.every(word=>entity.search.includes(word)))
            .sort((a,b)=>Number(searchText(b.entity_id)===query)-Number(searchText(a.entity_id)===query));
        results.innerHTML=matches.slice(0,40).map(entity=>`<button type="button" role="option" aria-selected="false" class="list-group-item list-group-item-action" data-command="select-hass" data-entity-id="${escape(entity.entity_id)}" ${entity.supported?'':'disabled'}>
            <strong>${escape(entity.name)}</strong><br><span class="small">${escape(entity.entity_id)} — ${escape(entity.state)}${entity.supported?'':' — loại thực thể chưa hỗ trợ trong kịch bản'}</span></button>`).join('')+
            (matches.length>40?'<div class="list-group-item small text-muted">Hiển thị 40 kết quả đầu. Nhập thêm tên hoặc Entity ID để thu hẹp.</div>':'')+
            (matches.length?'':'<div class="list-group-item small text-muted">Không có kết quả. Bạn vẫn có thể nhập Entity ID trực tiếp.</div>');
        results.classList.remove('d-none'); input.setAttribute('aria-expanded','true');
        const entity=hassById.get(input.value.trim());
        picker.querySelector('.hass-entity-name').textContent=entity?entity.name+' — '+entity.state:'';
    }
    function hideHassResults(picker) {
        picker.querySelector('.hass-results').classList.add('d-none');
        picker.querySelector('[data-field="entity_id"]').setAttribute('aria-expanded','false');
    }
    function syncHassControls(container,step) {
        const allowed=options.hassActions[step.entity_id.split('.')[0]];
        if (allowed && !allowed.includes(step.action)) { step.action=allowed[0]; step.value=null; }
        container.querySelector('.hass-controls').innerHTML=hassControlFields(step);
    }
    function chooseHass(button) {
        const container=button.closest('[data-step]');
        const routine=data.routines[Number(button.closest('[data-routine]').dataset.routine)];
        const step=routine.steps[Number(container.dataset.step)];
        step.entity_id=button.dataset.entityId;
        const input=container.querySelector('[data-field="entity_id"]');
        input.value=step.entity_id;
        syncHassControls(container,step); setDirty(); updateHassUi();
        input.focus(); hideHassResults(input.closest('.hass-picker'));
    }
    function hassControlFields(step) {
        const domain=String(step.entity_id || '').split('.')[0];
        const allowed=options.hassActions[domain] || ['turn_on','turn_off','turn_setup'];
        const actions=Object.fromEntries(allowed.map(key=>[key,hassLabels[key] || key]));
        if (!actions[step.action]) actions[step.action]='Thao tác đã lưu: '+step.action;
        return `<label class="form-label">Thao tác</label><div class="mb-2">${searchableActionSelect(actions,step.action)}</div>${step.action==='toggle'?toggleFallbackSelect(step.toggle_fallback):''}
            ${step.action==='turn_setup'?`<label class="form-label">${domain==='climate'?'Nhiệt độ (5–40 °C)':'Mức đặt (0–100 %)'}</label><input class="form-control border-success" data-field="value" type="number" min="${domain==='climate'?5:0}" max="${domain==='climate'?40:100}" step="0.1" value="${escape(step.value)}">`:''}`;
    }
    function localTrackOptions(selected,query='') {
        const words=searchText(query).split(' ').filter(Boolean);
        const matches=localFiles.filter(file=>words.every(word=>searchText(file.name).includes(word)));
        const choices=matches.slice(0,250);
        const current=localFiles.find(file=>file.path===selected);
        if (selected && !choices.some(file=>file.path===selected)) choices.unshift(current || {path:selected,name:'Bài đã lưu (không có trong danh sách): '+selected});
        return '<option value="">Chọn bài nhạc Local…</option>'+choices.map(file=>`<option value="${escape(file.path)}" ${file.path===selected?'selected':''}>${escape(file.name)}</option>`).join('');
    }
    function updateLocalUi() {
        document.querySelectorAll('.routine-local-info').forEach(node=>{node.textContent=localMessage;});
        document.querySelectorAll('[data-command="refresh-local"]').forEach(button=>{button.disabled=localLoading;button.textContent=localLoading?'Đang đọc…':'Tải lại danh sách nhạc';});
        document.querySelectorAll('.routine-local-track').forEach(select=>{
            const container=select.closest('[data-step]');
            const routine=data.routines[Number(select.closest('[data-routine]').dataset.routine)];
            const step=routine.steps[Number(container.dataset.step)];
            select.innerHTML=localTrackOptions(step.path || '',container.querySelector('.routine-local-search').value);
        });
    }
    async function loadLocalFiles() {
        if (localLoading) return;
        localLoading=true; localMessage='Đang đọc thư mục nhạc Local…'; updateLocalUi();
        const endLoading=beginLoading();
        try {
            const response=await fetch(options.localMedia,{credentials:'same-origin',cache:'no-store'});
            const result=await response.json();
            if (!response.ok || !result.success || !Array.isArray(result.files)) throw new Error(result.message || 'Không đọc được danh sách nhạc Local');
            localFiles=result.files;
            localMessage=`Có ${localFiles.length} bài nhạc. Tìm theo tên; hiển thị tối đa 250 kết quả mỗi lần.`;
            notice(localMessage);
        } catch(error) {
            localMessage=error.message+(localFiles.length?' Danh sách đang có được giữ nguyên.':'');
            notice(localMessage,false);
        }
        finally { localLoaded=true; localLoading=false; updateLocalUi(); endLoading(); }
    }
    function toggleFallbackSelect(fallback) {
        return `<label class="form-label mt-2">Nếu không đọc được trạng thái hiện tại</label><select class="form-select border-warning" data-field="toggle_fallback">${selectOptions({error:'Báo Lỗi Và Dừng',on:'Sẽ Bật',off:'Sẽ Tắt'},fallback || 'error')}</select>`;
    }
    function actionMediaFields(step) {
        if (step.action==='play_local_file') return `<div class="mt-2"><label class="form-label">Bài nhạc Local</label>
            <div class="input-group mb-2"><input class="form-control routine-local-search border-success" placeholder="Tìm theo tên bài nhạc" aria-label="Tìm bài nhạc Local">
            <button class="btn btn-outline-primary" type="button" data-command="refresh-local">Tải lại danh sách nhạc</button></div>
            <select class="form-select routine-local-track border-success" data-field="path" aria-label="Bài nhạc Local">${localTrackOptions(step.path || '')}</select>
            <div class="form-text routine-local-info">${escape(localMessage)}</div>
            <label class="form-label mt-2">Tên hiển thị (không bắt buộc)</label><input class="form-control border-success" data-field="title" maxlength="200" value="${escape(step.title || '')}"></div>`;
        if (urlActions.includes(step.action)) {
            return `<div class="mt-2"><label class="form-label">Link / URL phát media</label><input class="form-control border-success" data-field="url" type="url" maxlength="8192" placeholder="URL trực tiếp, stream, YouTube, Zing MP3 hoặc NhacCuaTui" value="${escape(step.url || '')}">
                <label class="form-label mt-2">Tên hiển thị (không bắt buộc)</label><input class="form-control border-success" data-field="title" maxlength="200" value="${escape(step.title || '')}">
                <div class="form-text">Hỗ trợ HTTP/HTTPS, link âm thanh trực tiếp, stream, YouTube, Zing MP3 và NhacCuaTui. VBot lấy link phát mới mỗi lần chạy. Bước hoàn tất khi media bắt đầu phát.</div></div>`;
        }
        return '';
    }
    function stepFields(step) {
        if (step.type==='wait') return `<label class="form-label">Chờ (giây)</label><input class="form-control border-success" data-field="seconds" type="number" min="0" max="120" step="0.1" value="${escape(step.seconds)}">`;
        if (step.type==='volume') return `<label class="form-label">Âm lượng (%)</label><input class="form-control border-success" data-field="value" type="number" min="0" max="100" value="${escape(step.value)}">`;
        if (step.type==='led_brightness') return `<label class="form-label">Độ sáng LED ở loa (%)</label><input class="form-control border-success" data-field="value" type="number" min="0" max="100" value="${escape(step.value)}"><div class="form-text">0% tắt sáng, 100% sáng tối đa. Đèn LED phải được bật trong cấu hình loa.</div>`;
        if (step.type==='speak') return `<label class="form-label">Nội dung thông báo</label><textarea class="form-control border-success" data-field="text" rows="2" maxlength="500">${escape(step.text)}</textarea>`;
        if (step.type==='action') {
            const actions = {...options.actions};
            for (const legacy of urlActions.filter(action=>action!=='play_url')) delete actions[legacy];
            const tv = step.action?.startsWith('tv:') ? window.vbotTvField?.(step.action) : null;
            const selected = tv ? step.action.split(':').slice(0,3).join(':') : urlActions.includes(step.action) ? 'play_url' : step.action;
            if(tv){
                tv.dataset.field='tvArgument';
                tv.setAttribute('value',tv.value);
            }
            if (!actions[selected]) actions[selected] = 'Nguồn/thao tác đã lưu: '+selected;
            if(['media_toggle','conversation_toggle','wakeup_reply_toggle'].includes(step.action) && !actions[step.action]) actions[step.action]=step.action==='media_toggle'?'Đảo bật/tắt phát nhạc':step.action==='conversation_toggle'?'Đảo bật/tắt chế độ hội thoại':'Đảo bật/tắt câu phản hồi';
            return `<label class="form-label">Thao tác</label><div class="mb-2">${searchableActionSelect(actions,selected)}</div>${tv?tv.outerHTML:''}${isToggleAction(step)?toggleFallbackSelect(step.toggle_fallback):''}${actionMediaFields(step)}`;
        }
        if (step.type==='tuya_local') {
            const tuyaEntries=Array.isArray(options.tuyaEntries)?options.tuyaEntries:[];
            const selected=JSON.stringify([step.device_id || '',step.entry_key || '']);
            const values={'':'Chọn entry Tuya Local đang bật…'};
            for(const entry of tuyaEntries) values[JSON.stringify([entry.device_id,entry.entry_key])]=entry.label;
            if(step.device_id && step.entry_key && !Object.prototype.hasOwnProperty.call(values,selected)) values[selected]='Entry đã lưu nhưng hiện không còn được bật';
            return `<label class="form-label">Entries đang bật</label><select class="form-select border-success mb-2" data-field="tuya_entry">${selectOptions(values,selected)}</select>
                <label class="form-label">Thao tác</label>${searchableActionSelect({turn_on:'Bật',turn_off:'Tắt',toggle:'Đảo bật/tắt theo trạng thái hiện tại'},step.action || 'turn_off','action','Tìm thao tác Tuya...')}${step.action==='toggle'?toggleFallbackSelect(step.toggle_fallback):''}
                <div class="form-text">Danh sách chỉ gồm thiết bị đã liên kết và Entries được bật trong Tuya Local. Hành động sẽ dùng làm trạng thái bật/tắt đã lưu cho entry.</div>
                ${tuyaEntries.length?'':'<div class="form-text text-warning">Chưa có Entry Tuya Local nào đang bật. Hãy bật Entry trong trang Tuya Local rồi tải lại trang này.</div>'}`;
        }
        return `<div class="hass-controls mb-2">${hassControlFields(step)}</div>
            <div class="hass-picker mb-2"><label class="form-label">Entity ID trong Home Assistant</label>
            <div class="input-group"><input class="form-control border-success" data-field="entity_id" maxlength="150" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" placeholder="Tìm tên thiết bị hoặc nhập Entity ID" value="${escape(step.entity_id)}">
            <button type="button" class="btn btn-outline-primary" data-command="fetch-hass">Tải dữ liệu Home Assistant</button></div>
            <div class="hass-results list-group mt-1 d-none" role="listbox" style="max-height:320px;overflow-y:auto"></div>
            <div class="hass-entity-name form-text"></div><div class="hass-cache-info form-text"></div></div>
            <div class="form-text">Dùng đúng Entity ID và danh sách thiết bị được phép của Home Assistant. Đặt giá trị áp dụng cho đèn, quạt, rèm hoặc điều hòa.</div>`;
    }
    function conditionFields(routine) {
        const condition=routine.condition || {mode:'none'};
        const windows=condition.time_windows || [{start_time:condition.start_time || '08:00',end_time:condition.end_time || '22:00'}];
        const modes={none:'Không sử dụng điều kiện',time:'Chỉ chạy trong khung giờ',date_time:'Từ ngày đến ngày, trong khung giờ'};
        return `<div class="col-12"><label class="form-label">Điều kiện chạy kịch bản</label><select class="form-select border-success" data-cfield="mode">${selectOptions(modes,condition.mode)}</select>
            ${condition.mode!=='none'?`<div class="row g-2 mt-1">
                ${condition.mode==='date_time'?`<div class="col-md-6"><label class="form-label">Từ ngày</label><input class="form-control border-success" type="date" data-cfield="start_date" value="${escape(condition.start_date || '')}"></div><div class="col-md-6"><label class="form-label">Đến ngày</label><input class="form-control border-success" type="date" data-cfield="end_date" value="${escape(condition.end_date || '')}"></div>`:''}
                ${windows.map((window,index)=>`<div class="col-12" data-time-window="${index}"><div class="row g-2 align-items-end"><div class="col-md-5"><label class="form-label">Từ giờ (24 giờ)</label><input class="form-control border-success" data-cfield="start_time" maxlength="5" placeholder="07:00" value="${escape(window.start_time)}"></div><div class="col-md-5"><label class="form-label">Đến giờ (24 giờ)</label><input class="form-control border-success" data-cfield="end_time" maxlength="5" placeholder="08:00" value="${escape(window.end_time)}"></div><div class="col-md-2"><button type="button" class="btn btn-outline-danger" data-command="delete-window" ${windows.length===1?'disabled':''}>Xóa khung giờ</button></div></div></div>`).join('')}
                <div class="col-12"><button type="button" class="btn btn-outline-success" data-command="add-window" ${windows.length>=30?'disabled':''}>Thêm khung giờ</button></div>
                <div class="col-12 form-text">Chạy khi nằm trong bất kỳ khung giờ nào đã đặt (tối đa 30 khung giờ). Định dạng HH:MM, theo giờ hệ thống VBot. Hỗ trợ qua nửa đêm, ví dụ 22:00–06:00; giờ đầu/cuối được tính cả phút đó. Hai giờ phải khác nhau. Ngày bắt đầu/kết thúc được tính cả ngày đó; các khung giờ áp dụng hằng ngày trong khoảng đã chọn.</div></div>`:''}</div>`;
    }
    const expandedRoutines = new Set();
    let routineQuery = '';
    function applyRoutineSearch() {
        let count=0;
        document.querySelectorAll('#routineCards [data-routine]').forEach(card=>{
            const routine=data.routines[Number(card.dataset.routine)];
            const matches=searchText(JSON.stringify(routine)).includes(searchText(routineQuery));
            card.hidden=!matches;if(matches)count++;
        });
        byId('routineSearchEmpty').hidden=!routineQuery || count>0;
    }
    function eventFields(routine) {
        const e=routine.event||{}, kind=e.kind||'';
        const help={hass:'Nhập entity_id và trạng thái mới. Ví dụ sun.sun với below_horizon khi mặt trời lặn, above_horizon khi mọc, hoặc weather.home với rainy. Cần kết nối HASS WebSocket.',
          mqtt:'Bật sự kiện MQTT trong Config. Gửi giá trị tới vbot/&lt;tên MQTT của loa&gt;/event/&lt;tên sự kiện&gt;. Bản tin retained bị bỏ qua.',
          webhook:'POST /voice-routines với VBot-API-Key và JSON {"action":"event","key":"tên_sự_kiện","value":"on"}. Dùng tên không dấu.'};
        return `<div class="col-12"><div class="border rounded p-3 bg-body">
          <label class="form-label fw-bold">Nếu có sự kiện</label>
          <select aria-label="Nguồn sự kiện" class="form-select" data-event-field="kind">${selectOptions({'':'Chỉ dùng cách gọi hiện tại',hass:'Home Assistant · Thiết bị, mặt trời, thời tiết',mqtt:'MQTT',webhook:'Webhook có xác thực'},kind)}</select>
          ${kind?`<div class="form-text">${help[kind]||''}</div><div class="row g-2 mt-1">
          ${kind==='hass'?'<select class="form-select" aria-label="Mẫu sự kiện Home Assistant" data-event-preset="1"><option value="">Chọn mẫu hoặc nhập bên dưới</option><option value="sun.sun:above_horizon">Mặt trời mọc</option><option value="sun.sun:below_horizon">Mặt trời lặn</option><option value="weather.home:rainy">Trời mưa</option></select>':''}
          ${[['key',kind==='hass'?'Entity ID':'Tên sự kiện'],['value','Giá trị chính xác'],['cooldown','Chờ trước lần chạy tiếp (giây)']].map(([key,label])=>`<label class="col-md-4">${label}<input class="form-control" data-event-field="${key}" ${key==='cooldown'?'type="number" min="5" max="86400"':'maxlength="128"'} value="${escape(e[key])}"></label>`).join('')}
          </div><div class="form-text">Nếu thỏa điều kiện thời gian bên dưới, VBot sẽ chạy các bước theo thứ tự. Câu gọi thủ công vẫn dùng được.</div>`:''}
        </div></div>`;
    }
    function render() {
        byId('routineCards').innerHTML = data.routines.map((routine, index) => `<div class="card" data-routine="${index}"><div class="card-body p-0"><div class="alert alert-primary mb-0" role="alert">
            <div class="d-flex align-items-center gap-2"><h2 class="h5 flex-grow-1 mb-0"><button type="button" class="card-title accordion-button mb-0 ${expandedRoutines.has(routine.id)?'':'collapsed'}" data-command="toggle" aria-expanded="${expandedRoutines.has(routine.id)}" aria-controls="routineBody${index}"><span class="routine-heading">${escape(routine.name.trim() || 'Kịch bản '+(index+1))}</span><span class="routine-enabled-status badge ${routine.enabled?'bg-success':'bg-secondary'} ms-3" aria-live="polite">${routine.enabled?'Đang bật':'Đang tắt'}</span></button></h2><button type="button" class="btn btn-outline-danger btn-sm" data-command="delete">Xóa kịch bản</button></div>
            <div id="routineBody${index}" class="collapse ${expandedRoutines.has(routine.id)?'show':''} pt-3">
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label">Tên kịch bản</label><input class="form-control border-success" data-rfield="name" maxlength="100" value="${escape(routine.name)}"></div>
                <div class="col-md-6"><label class="form-label">Câu lệnh (mỗi dòng một câu)</label><textarea class="form-control border-success" data-rfield="triggers" maxlength="2010" rows="3">${escape(routine.triggers.join('\n'))}</textarea></div>
                <div class="col-12 d-flex flex-wrap gap-4"><div class="form-check form-switch"><input id="routineEnabled${index}" type="checkbox" role="switch" class="form-check-input border-success" data-rfield="enabled" ${routine.enabled?'checked':''}><label class="form-check-label" for="routineEnabled${index}">Kích hoạt</label></div>
                <div class="form-check form-switch"><input id="routineStopOnError${index}" type="checkbox" role="switch" class="form-check-input border-success" data-rfield="stop_on_error" ${routine.stop_on_error?'checked':''}><label class="form-check-label" for="routineStopOnError${index}">Dừng khi một bước lỗi</label></div></div>
                ${eventFields(routine)}
                ${conditionFields(routine)}
            </div>
            <div class="row g-2 mt-2"><label class="col-md-6">Điều kiện loa khi bắt đầu<select class="form-select" data-rfield="room_state">${selectOptions({any:'Không giới hạn',online:'Đã kết nối',idle:'Đang rảnh',playing:'Đang phát',paused:'Tạm dừng'},routine.room_state||'any')}</select></label>
            <label class="col-md-6">Tên loa hoặc phòng có một loa<input class="form-control" data-rfield="room_name" maxlength="100" value="${escape(routine.room_name||'')}"></label></div>
            <div class="mt-3">${routine.steps.map((step, number) => `<div class="border rounded p-3 mb-2" data-step="${number}">
                <div class="d-flex flex-wrap gap-2 align-items-center mb-2"><strong>Bước ${number+1}</strong>
                    <select class="form-select w-auto border-success" data-field="type" aria-label="Loại bước">${selectOptions(types,step.type)}</select>
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-command="up" ${number===0?'disabled':''} aria-label="Đưa bước lên">↑</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-command="down" ${number===routine.steps.length-1?'disabled':''} aria-label="Đưa bước xuống">↓</button>
                    <button type="button" class="btn btn-outline-danger btn-sm" data-command="delete-step">Xóa bước</button></div>${stepFields(step)}
                ${number?'<label class="mt-2"><input type="checkbox" data-field="parallel" '+(step.parallel?'checked':'')+'> Chạy cùng bước trước (tối đa 4 thiết bị HASS, Tuya hoặc TV có ID riêng)</label>':''}
                </div>`).join('')}</div>
            <div class="d-flex gap-2 mt-3"><button type="button" class="btn btn-outline-primary" data-command="add-step">Thêm bước</button>
                <button type="button" class="btn btn-outline-secondary" data-command="duplicate">Nhân bản kịch bản</button>
                <button type="button" class="btn btn-warning" data-command="run">Chạy thử bản đã lưu</button></div>
            <div class="mt-3"><label class="form-label">Sau khi chạy xong kịch bản</label><select class="form-select border-success" data-rfield="after_completion">${selectOptions({default:'Theo chế độ hội thoại hệ thống',continue:'Tiếp tục đánh thức khi chế độ hội thoại bật',wait:'Quay về trạng thái chờ'},routine.after_completion || 'default')}</select><div class="form-text">Áp dụng ở cuối khi kịch bản hoàn tất. Chọn quay về chờ để không thu âm lượt tiếp theo, kể cả khi conversation_mode đang bật.</div></div>
        </div></div></div></div>`).join('') || '<div class="alert alert-secondary">Chưa có kịch bản. Nhấn “Thêm kịch bản” để bắt đầu.</div>';
        applyRoutineSearch();
        if (window.VBotSearchableSelect) window.VBotSearchableSelect.init(byId('routineCards'));
        updateHassUi();
        updateLocalUi();
        if (!localLoaded && !localLoading && data.routines.some(routine=>routine.steps.some(step=>step.type==='action' && step.action==='play_local_file'))) loadLocalFiles();
    }
    function readInput(event) {
        if (busy) return;
        const target = event.target, card = target.closest('[data-routine]');
        if (!card) return;
        const routine = data.routines[Number(card.dataset.routine)];
        if (target.dataset.eventPreset && target.value) {
            [routine.event.key,routine.event.value]=target.value.split(':');
            setDirty();
            render();
            return;
        }
        if (target.dataset.eventField) {
            const k=target.dataset.eventField;
            if(k==='kind') {
                if(target.value) routine.event={kind:target.value,key:'',value:'',cooldown:30};
                else delete routine.event;
                render();
            } else routine.event[k]=k==='cooldown'?Number(target.value):target.value.trim();
            setDirty();return;
        }
        if (target.dataset.cfield) {
            const key=target.dataset.cfield;
            if (key==='mode') {
                const previous=routine.condition || {};
                routine.condition=target.value==='none'?{mode:'none'}:{mode:target.value,time_windows:previous.time_windows || [{start_time:previous.start_time || '08:00',end_time:previous.end_time || '22:00'}],
                    ...(target.value==='date_time'?{start_date:previous.start_date || '',end_date:previous.end_date || ''}:{})};
                render();
            } else {
                routine.condition=routine.condition || {mode:'none'};
                const row=target.closest('[data-time-window]');
                if(row) {
                    if(!routine.condition.time_windows) routine.condition.time_windows=[{start_time:routine.condition.start_time || '08:00',end_time:routine.condition.end_time || '22:00'}];
                    routine.condition.time_windows[Number(row.dataset.timeWindow)][key]=target.value.trim();
                    delete routine.condition.start_time;delete routine.condition.end_time;
                } else routine.condition[key]=target.value.trim();
            }
            setDirty();return;
        }
        if (target.classList.contains('routine-local-search')) { updateLocalUi(); return; }
        if (target.classList.contains('routine-action-search')) {
            const select=target.closest('.routine-action-search-wrap')?.querySelector('select[data-searchable-select]');
            if (!select) return;
            const query=searchText(target.value), words=query.split(' ').filter(Boolean), current=select.value;
            Array.from(select.options).forEach(option=>{
                const haystack=searchText(option.textContent+' '+option.value);
                option.hidden=Boolean(query) && !words.every(word=>haystack.includes(word));
            });
            if (current) select.value=current;
            return;
        }
        if (target.dataset.rfield) {
            const key = target.dataset.rfield;
            routine[key] = target.type==='checkbox'?target.checked:key==='triggers'?target.value.split('\n').map(x=>x.trim().normalize('NFC')).filter(Boolean):target.value.normalize('NFC');
            if(key==='enabled') {
                const status=card.querySelector('.routine-enabled-status');
                if(status) {
                    status.textContent=routine.enabled?'Đang bật':'Đang tắt';
                    status.classList.toggle('bg-success',routine.enabled);
                    status.classList.toggle('bg-secondary',!routine.enabled);
                }
            }
            if(key==='name') {
                const heading=card.querySelector('.routine-heading');
                if(heading)heading.textContent=routine.name.trim() || 'Kịch bản '+(Number(card.dataset.routine)+1);
            }
        } else if (target.dataset.field) {
            const index = Number(target.closest('[data-step]').dataset.step), key = target.dataset.field;
            if (key==='type') { routine.steps[index] = defaults(target.value); render(); }
            else {
                const step = routine.steps[index];
                if (step.type==='action' && key==='tvArgument') {
                    step.action=step.action.split(':').slice(0,3).join(':')+':'+target.value.trim().normalize('NFC');
                    setDirty();return;
                }
                if (step.type==='tuya_local' && key==='tuya_entry') {
                    let selection=[];
                    try { selection=JSON.parse(target.value); } catch (_) {}
                    step.device_id=Array.isArray(selection)?String(selection[0] || ''):'';
                    step.entry_key=Array.isArray(selection)?String(selection[1] || ''):'';
                    setDirty(); render(); return;
                }
                step[key] = target.type==='checkbox'?target.checked:target.type==='number'?(target.value===''?null:Number(target.value)):
                    ['path','url'].includes(key)?target.value.trim():target.value.trim().normalize('NFC');
                if (step.type==='home_assistant' && key==='entity_id') showHassResults(target);
                if (step.type==='tuya_local' && key==='action') render();
                if (step.type==='home_assistant' && key==='action') {
                    step.value = step.action==='turn_setup'?(step.entity_id.startsWith('climate.')?25:50):null;
                    render();
                }
                if (step.type==='action' && key==='action') {
                    if (step.action==='play_local_file') { step.path=step.path || ''; step.title=step.title || ''; }
                    if (urlActions.includes(step.action)) { step.url=step.url || ''; step.title=step.title || ''; }
                    render();
                }
                if (key==='action' && isToggleAction(step)) {
                    step.toggle_fallback = step.toggle_fallback || 'error';
                    render();
                }
            }
        } else return;
        setDirty();
    }
    async function load() {
        if (busy) return;
        if (dirty && !confirm('Tải lại sẽ bỏ thay đổi chưa lưu. Bạn muốn tiếp tục?')) return;
        busy = true; byId('routineCards').inert=true; byId('routineAdd').disabled=true;
        const endLoading=beginLoading();
        try { const result = await post('list'); data = result.data; revision = result.revision; dirty=false; ready=true; render(); notice('Đã tải cấu hình. Lưu trước khi chạy thử.'); }
        catch (error) { notice(error.message,false); }
        finally { busy=false; byId('routineCards').inert=false; byId('routineAdd').disabled=false; endLoading(); }
    }
    async function save() {
        if (!ready || busy) return;
        for(const input of byId('routineCards').querySelectorAll('[data-tv-min]')){
            if(!input.checkValidity() || (Number(input.dataset.tvMin)<0 && input.valueAsNumber===0)){
                notice('Kiểm tra giá trị TV. '+input.placeholder+' (mức thay đổi và thời gian tua phải khác 0).',false);
                return;
            }
        }
        busy=true; byId('routineCards').inert=true; byId('routineAdd').disabled=true;
        const endLoading=beginLoading();
        try {
            const result=await post('save',{revision,data:JSON.stringify(data)});
            data=result.data; revision=result.revision; dirty=false; render(); notice(result.message);
        }
        catch (error) {
            notice(error.message,false);
        }
        finally { busy=false; byId('routineCards').inert=false; byId('routineAdd').disabled=false; endLoading(); }
    }
    function renderStatus(state) {
        byId('routineRuntime').innerHTML = `<p class="${state.status==='failed'?'text-danger':''}">${escape(state.message)}${state.running?` — bước ${escape(state.step)}/${escape(state.total)}`:''}</p>
            <ol>${(state.steps || []).map(step=>`<li class="${step.success?'text-success':'text-danger'}">Bước ${escape(step.step)}: ${escape(step.message)}</li>`).join('')}</ol>`;
    }
    async function refreshStatus(showLoading=true) {
        const endLoading=showLoading?beginLoading():()=>{};
        try { await api(); }
        catch (error) {
            const message='Không lấy được trạng thái. Kiểm tra VBot đang chạy và kết nối API. '+error.message;
            byId('routineRuntime').textContent=message;
            notice(message,false);
        }
        finally {endLoading();}
    }
    let historyBusy=false;
    async function refreshHistory(showLoading=true,clear=false) {
        if(historyBusy) return;
        if(clear && !confirm('Xóa toàn bộ lịch sử chạy kịch bản?')) return;
        historyBusy=true;
        const endLoading=showLoading?beginLoading():()=>{};
        byId('routineHistoryRefresh').disabled=true;byId('routineHistoryClear').disabled=true;
        try {
            const result=await post(clear?'clear_history':'history');
            const statuses={completed:'Hoàn tất',failed:'Lỗi',blocked:'Ngoài điều kiện',cancelled:'Đã dừng',disabled:'Đang tắt',busy:'Đang có kịch bản khác chạy',unmatched:'Không tìm thấy kịch bản'};
            const policies={default:'Theo hội thoại hệ thống',continue:'Tiếp tục khi hội thoại bật',wait:'Quay về chờ'};
            byId('routineHistory').innerHTML=result.history.map(row=>`<details class="border rounded p-2 mb-2"><summary>${escape(row.started_at || row.finished_at)} — <strong>${escape(row.name)}</strong> — ${escape(statuses[row.status] || row.status)}</summary><div class="mt-2">Câu lệnh: ${escape(row.input)}<br>Điểm khớp / ngưỡng: ${escape(row.score ?? '—')} / ${escape(row.threshold)}<br>Kết quả: ${escape(row.message)}<br>Hoàn tất lúc: ${escape(row.finished_at)}<br>Sau khi hoàn tất: ${row.status==='completed'?escape(policies[row.after_completion] || row.after_completion):'Không áp dụng'}<ol>${(row.steps || []).map(step=>`<li class="${step.success?'text-success':'text-danger'}">Bước ${escape(step.step)} (${escape(step.type)}, ${escape(step.duration_seconds ?? '—')} giây): ${escape(step.message)}</li>`).join('')}</ol></div></details>`).join('') || '<p class="text-muted">Chưa có lịch sử chạy kịch bản.</p>';
            if(clear) notice(result.message);
        } catch(error) {byId('routineHistory').textContent=error.message;notice(error.message,false);}
        finally {historyBusy=false;byId('routineHistoryRefresh').disabled=false;byId('routineHistoryClear').disabled=false;endLoading();}
    }
    byId('routineHistoryRefresh').addEventListener('click',()=>refreshHistory());
    byId('routineHistoryClear').addEventListener('click',()=>refreshHistory(true,true));
    byId('routineCards').addEventListener('input',readInput);
    byId('routineCards').addEventListener('change',event => {
        const target=event.target;
        if (['tuya_entry','action','toggle_fallback'].includes(target.dataset.field)) { readInput(event); return; }
        if (busy || target.dataset.field!=='entity_id') return;
        const routine=data.routines[Number(target.closest('[data-routine]').dataset.routine)];
        const step=routine.steps[Number(target.closest('[data-step]').dataset.step)];
        syncHassControls(target.closest('[data-step]'),step);
    });
    byId('routineCards').addEventListener('focusin',event => {
        if (event.target.dataset.field==='entity_id') showHassResults(event.target);
    });
    byId('routineCards').addEventListener('keydown',event => {
        const target=event.target, picker=target.closest('.hass-picker');
        if (!picker) return;
        const choices=Array.from(picker.querySelectorAll('[data-command="select-hass"]:not(:disabled)'));
        if (event.key==='Escape') { hideHassResults(picker); return; }
        if (target.dataset.field==='entity_id' && (event.key==='Enter' || event.key==='ArrowDown') && choices.length) {
            event.preventDefault();
            if (event.key==='Enter') chooseHass(choices[0]); else choices[0].focus();
        } else if (target.dataset.command==='select-hass' && ['ArrowDown','ArrowUp'].includes(event.key)) {
            event.preventDefault();
            const next=choices.indexOf(target)+(event.key==='ArrowDown'?1:-1);
            (choices[next] || picker.querySelector('[data-field="entity_id"]')).focus();
        }
    });
    document.addEventListener('click',event => {
        if (!event.target.closest('.hass-picker')) document.querySelectorAll('.hass-picker').forEach(hideHassResults);
    });
    byId('routineCards').addEventListener('click',async event => {
        const button=event.target.closest('[data-command]');
        if (!button || busy || !ready) return;
        const index=Number(button.closest('[data-routine]').dataset.routine), routine=data.routines[index], command=button.dataset.command;
        const container=button.closest('[data-step]'), step=container?Number(container.dataset.step):-1;
        if(command==='toggle') {
            const open=!expandedRoutines.has(routine.id);
            if(open)expandedRoutines.add(routine.id);else expandedRoutines.delete(routine.id);
            button.classList.toggle('collapsed',!open);button.setAttribute('aria-expanded',String(open));
            byId('routineBody'+index).classList.toggle('show',open);return;
        }
        if (command==='fetch-hass') { await loadHassCache(true); return; }
        if (command==='refresh-local') { await loadLocalFiles(); return; }
        if (command==='select-hass') { chooseHass(button); return; }
        if (command==='run') {
            if (dirty) return notice('Hãy lưu thay đổi trước khi chạy thử.',false);
            if (!routine.enabled) return notice('Hãy bật kịch bản và lưu trước khi chạy.',false);
            if (runningTest) return notice('Đang chờ kết quả chạy thử.',false);
            runningTest=true; notice('Đang chạy thử '+routine.name+'…');
            const endLoading=beginLoading();
            const poll=setInterval(()=>{ if (!document.hidden) refreshStatus(false); },1500);
            try { const result=await api({action:'run',id:routine.id}); notice(result.message); }
            catch (error) { notice(error.message+'. Xem trạng thái trước khi chạy lại.',false); }
            finally { clearInterval(poll); runningTest=false; try {await refreshStatus(false);await refreshHistory(false);} finally {endLoading();} }
            return;
        }
        if (command==='delete') { if (!confirm('Xóa kịch bản này khỏi bản đang sửa?')) return; data.routines.splice(index,1); }
        if (command==='duplicate') {
            if(data.routines.length>=50) return notice('Tối đa 50 kịch bản.',false);
            const copied=JSON.parse(JSON.stringify(routine));
            const used=new Set(data.routines.flatMap(item=>[item.name,...item.triggers]).map(value=>value.trim().normalize('NFC').toLowerCase()));
            let number=1,name;
            do {name=(routine.name.trim() || 'Kịch bản').slice(0,75)+' (bản sao '+number+')';number++;} while(used.has(name.toLowerCase()));
            copied.id='routine_'+Date.now().toString(36)+'_'+Math.random().toString(36).slice(2,8);
            copied.name=name;copied.triggers=[name];copied.enabled=false;
            data.routines.push(copied);expandedRoutines.add(copied.id);
            routineQuery='';byId('routineSearch').value='';setDirty();render();
            notice('Đã nhân bản. Bản sao đang tắt và dùng câu lệnh riêng: '+name+'. Kiểm tra rồi lưu trước khi kích hoạt.');
            const input=byId('routineCards').querySelector(`[data-routine="${data.routines.length-1}"] [data-rfield="name"]`);
            if(input){input.focus({preventScroll:true});input.scrollIntoView({behavior:'smooth',block:'center'});}
            return;
        }
        if (command==='add-window' || command==='delete-window') {
            const condition=routine.condition;
            if(!condition.time_windows) condition.time_windows=[{start_time:condition.start_time || '08:00',end_time:condition.end_time || '22:00'}];
            if(command==='add-window') {
                if(condition.time_windows.length>=30) return notice('Tối đa 30 khung giờ.',false);
                condition.time_windows.push({start_time:'',end_time:''});
            } else {
                if(condition.time_windows.length<=1) return notice('Cần ít nhất một khung giờ.',false);
                condition.time_windows.splice(Number(button.closest('[data-time-window]').dataset.timeWindow),1);
            }
            delete condition.start_time;delete condition.end_time;
        }
        if (command==='add-step') { if (routine.steps.length>=30) return notice('Tối đa 30 bước.',false); routine.steps.push(defaults('action')); }
        if (command==='delete-step') { if (routine.steps.length===1) return notice('Kịch bản cần ít nhất một bước.',false); routine.steps.splice(step,1); }
        if (command==='up' && step>0) [routine.steps[step-1],routine.steps[step]]=[routine.steps[step],routine.steps[step-1]];
        if (command==='down' && step<routine.steps.length-1) [routine.steps[step+1],routine.steps[step]]=[routine.steps[step],routine.steps[step+1]];
        setDirty(); render();
    });
    byId('routineAdd').addEventListener('click',() => {
        if (!ready || busy) return;
        if (data.routines.length>=50) return notice('Tối đa 50 kịch bản.',false);
        data.routines.push({id:'routine_'+Date.now().toString(36)+'_'+Math.random().toString(36).slice(2,8),name:'',enabled:false,stop_on_error:true,triggers:[],steps:[defaults('action')]});
        routineQuery='';byId('routineSearch').value='';
        expandedRoutines.add(data.routines[data.routines.length-1].id);
        setDirty(); render();
        const input=byId('routineCards').querySelector(`[data-routine="${data.routines.length-1}"] [data-rfield="name"]`);
        if(input){input.focus({preventScroll:true});input.scrollIntoView({behavior:'smooth',block:'center'});}
    });
    byId('routineSearch').addEventListener('input',event=>{routineQuery=event.target.value;applyRoutineSearch();});
    byId('routineSearchClear').addEventListener('click',()=>{routineQuery='';byId('routineSearch').value='';applyRoutineSearch();byId('routineSearch').focus();});
    for(const [id,open] of [['routineExpandAll',true],['routineCollapseAll',false]])byId(id).addEventListener('click',()=>{
        if(busy)return;
        data.routines.forEach(routine=>{if(open)expandedRoutines.add(routine.id);else expandedRoutines.delete(routine.id);});render();
    });
    byId('routineSave').addEventListener('click',save);
    byId('routineReload').addEventListener('click',load);
    byId('routineStatusRefresh').addEventListener('click',refreshStatus);
    byId('routineCancel').addEventListener('click',async () => {
        const endLoading=beginLoading();
        try { const result=await api({action:'cancel'}); notice(result.message); }
        catch (error) { notice(error.message,false); }
        finally {endLoading();}
    });
    byId('routineExport').addEventListener('click',() => {
        if (!ready) return;
        const url=URL.createObjectURL(new Blob([JSON.stringify(data,null,2)],{type:'application/json'}));
        const link=document.createElement('a'); link.href=url; link.download='voice_routines.json'; link.click(); setTimeout(()=>URL.revokeObjectURL(url),1000);
    });
    window.voiceRoutineEditor={
        hasUnsavedChanges:()=>dirty, isBusy:()=>busy, getRevision:()=>revision,
        setExternalBusy(value){busy=value;byId('routineCards').inert=value;byId('routineAdd').disabled=value;},
        applySaved(result){data=result.data;revision=result.revision;dirty=false;ready=true;render();notice(result.message,true,false);}
    };
    window.addEventListener('beforeunload',event => { if (dirty) { event.preventDefault(); event.returnValue=''; } });
    loadHassCache();
    load();
    refreshHistory(false);
})();
