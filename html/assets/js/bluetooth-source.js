(() => {
  'use strict';
  let busy = false;
  let events = null, deferred = null, signature = '', lastLimit = null, lastInputLimit = null;
  let latestVoiceBindings = {version: 2, devices: []}, latestPairedDevices = [], latestVoiceBackups = [], editingOriginalMac = '', editingFallbackEntry = null;
  let currentModalJsonText = '', currentModalJsonFilename = 'voice_commands.json';
  const byId = id => document.getElementById(id);
  const notice = (message, error = false, notify = true) => {
    byId('source-notice').className = `alert alert-${error ? 'danger' : 'info'} mt-3`;
    byId('source-notice').textContent = message;
    const display = error ? window.show_message : window.showMessagePHP;
    if (notify && typeof display === 'function') {
      const safe = document.createElement('span'); safe.textContent = message;
      display(safe.innerHTML);
    }
  };
  function render(data, forceLimit = false) {
    if (!data || !Array.isArray(data.devices) || !data.settings) return;
    if (data.voice_bindings) {
      latestVoiceBindings = normalizeVoiceBindingsClient(data.voice_bindings);
    }
    if (Array.isArray(data.voice_backups)) {
      latestVoiceBackups = data.voice_backups;
      renderVoiceBackups(latestVoiceBackups);
    }
    const next = JSON.stringify([data.devices.map(({rssi, ...device}) => device), data.settings, data.route?.device || '', data.adapter, data.installed, data.max_output_connections, data.max_input_connections, data.roles]);
    if (next === signature && !forceLimit) {
      if (data.voice_bindings) renderVoiceSection(latestVoiceBindings, data.devices);
      return;
    }
    signature = next;
    window.vbotBluetoothDevices = data.devices;
    const limit = byId('source-connection-limit');
    if (forceLimit || lastLimit === null || Number(limit.value) === lastLimit) limit.value = data.max_output_connections ?? 5;
    lastLimit = data.max_output_connections ?? 5;
    const inputLimit = byId('source-input-limit');
    if (inputLimit && (forceLimit || lastInputLimit === null || Number(inputLimit.value) === lastInputLimit)) inputLimit.value = data.max_input_connections ?? 2;
    lastInputLimit = data.max_input_connections ?? 2;
    byId('source-alias').textContent = data.adapter || 'Không có bộ điều khiển Bluetooth';
    const selected = data.devices.find(device => device.mac === data.settings.selected);
    byId('source-current').textContent = data.route?.device ? `${data.route.name || 'Bluetooth'} (${data.route.device})` : 'Loa VBot';
    byId('source-selected').textContent = selected ? `${selected.name} (${selected.mac})` : data.settings.selected || 'Chưa chọn loa Bluetooth';
    const known = device => device.paired || device.connected;
    const sorted = [...data.devices].sort((a, b) => Number(b.connected)-Number(a.connected) || String(a.name).localeCompare(String(b.name), 'vi'));
    const palette = ['table-primary', 'table-info', 'table-secondary', 'table-warning', 'table-danger'];
    const colors = new Map([...new Set(data.devices.map(device => device.mac))].sort().map((mac, index) => [mac, palette[index % palette.length]]));
    const groups = [
      {id: 'source-input-devices', role: 'input', devices: sorted.filter(device => known(device) && device.audio_source)},
      {id: 'source-devices', role: 'output', devices: sorted.filter(device => known(device) && device.audio_sink)},
      {id: 'source-other-devices', role: 'other', devices: sorted.filter(device => !known(device) || (!device.audio_source && !device.audio_sink))}
    ];
    const deviceBorder = '#dc3545';
    for (const group of groups) {
      const body = byId(group.id);
      body.replaceChildren();
      for (const device of group.devices) {
        const output = group.role === 'output';
        const connected = output ? device.output_connected : device.input_connected;
        const running = output ? device.output_running : device.input_running;
        const chosen = output && data.route?.device === device.mac;
        const deviceColor = data.route?.device === device.mac ? 'table-success' : colors.get(device.mac);
        const row = document.createElement('tr');
        row.className = deviceColor;
        const cell = (text, color = '') => {
          const value = document.createElement('td');
          value.textContent = text; value.className = color; value.style.whiteSpace = 'pre-line';
          row.append(value); return value;
        };
        const identity = cell('');
        const deviceName = document.createElement('strong');
        deviceName.className = 'd-block text-danger';
        deviceName.textContent = device.name || 'Bluetooth';
        const deviceMac = document.createElement('strong');
        deviceMac.className = 'd-block text-danger';
        deviceMac.textContent = device.mac;
        identity.append(deviceName, deviceMac);
        cell(device.paired ? 'Đã ghép đôi' : 'Chưa ghép đôi', device.paired ? 'text-primary' : 'text-danger');
        cell(device.connected ? 'Đã kết nối Bluetooth' : 'Không kết nối', device.connected ? 'text-success' : 'text-danger');
        const audio = cell(group.role === 'other' ? 'Chưa xác định' : connected ? running ? 'Luồng âm thanh đang chạy' : 'Đã kết nối âm thanh' : 'Chưa kết nối âm thanh', connected ? 'text-success' : group.role === 'other' ? 'text-secondary' : 'text-danger');
        if (chosen || (output && data.settings.selected === device.mac)) {
          const badge = document.createElement('span');
          badge.className = `badge d-block mt-1 ${chosen ? 'bg-success' : 'bg-warning text-dark'}`;
          badge.textContent = chosen ? 'Đang chọn làm đầu ra' : 'Đã chọn, chờ kết nối';
          audio.append(badge);
        }
        if (output) {
          const autoCell = cell('');
          const wrapper = document.createElement('div'); wrapper.className = 'form-check form-switch';
          const auto = document.createElement('input');
          auto.type = 'checkbox'; auto.className = 'form-check-input border-success'; auto.setAttribute('role', 'switch');
          auto.setAttribute('aria-label', `Tự kết nối ${device.name}`);
          auto.checked = data.settings.selected === device.mac && data.settings.autoconnect;
          auto.disabled = data.roles?.source === false || data.settings.selected !== device.mac;
          if (auto.disabled) wrapper.title = 'Chọn loa làm đầu ra trước để thiết lập tự kết nối.';
          auto.addEventListener('change', () => { const enabled = auto.checked; auto.checked = !enabled; request('autoconnect', device.mac, enabled); });
          wrapper.append(auto); autoCell.append(wrapper);
        }
        const actions = cell('');
        const buttons = document.createElement('div'); buttons.className = 'd-flex flex-wrap gap-1';
        const add = (label, action, danger = false, disabled = false) => {
          const button = document.createElement('button');
          button.type = 'button'; button.textContent = label;
          button.className = `btn btn-sm ${danger ? 'btn-danger' : 'btn-primary'}`;
          button.disabled = disabled || (['connect','select'].includes(action) && data.roles?.source === false) || (action === 'sink_connect' && data.roles?.sink === false);
          button.addEventListener('click', () => request(action, device.mac));
          buttons.append(button);
        };
        if (device.connected) {
          add('Ngắt kết nối Bluetooth', 'device_disconnect', true);
        }
        if (!device.paired) {
          add('Ghép đôi', 'pair');
        } else if (output) {
          if (!connected) add('Kết nối và phát', 'connect');
          else {
            if (!chosen) add('Dùng loa này', 'select');
            add('Ngắt âm thanh', 'disconnect', true);
          }
        } else if (group.role === 'input') {
          if (connected) add('Ngắt nhạc đầu vào', 'sink_disconnect', true, data.settings.selected === device.mac);
          else add('Nhận nhạc vào VBot', 'sink_connect', false, data.settings.selected === device.mac);
        }
        if (device.paired) {
          const menu = document.createElement('div'); menu.className = 'dropdown';
          const toggle = document.createElement('button'); toggle.type = 'button';
          toggle.className = 'btn btn-sm btn-outline-secondary dropdown-toggle'; toggle.textContent = 'Thêm';
          toggle.setAttribute('data-bs-toggle', 'dropdown'); toggle.setAttribute('aria-expanded', 'false');
          const list = document.createElement('ul'); list.className = 'dropdown-menu';
          const item = document.createElement('li');
          const forget = document.createElement('button'); forget.type = 'button'; forget.className = 'dropdown-item text-danger';
          forget.textContent = 'Quên thiết bị';
          forget.addEventListener('click', () => {
            if (window.confirm(`Quên ${device.name}? Ghép đôi âm thanh và PAN của thiết bị này sẽ bị xóa.`)) request('forget', device.mac);
          });
          item.append(forget); list.append(item); menu.append(toggle, list); buttons.append(menu);
        }
        actions.append(buttons); body.append(row);
        const rowCells = row.querySelectorAll('td');
        rowCells.forEach(td => {
          td.classList.remove('border-0', 'border-bottom-0');
          td.style.setProperty('border', '1px solid #adb5bd', 'important');
        });
        if (rowCells.length) {
          rowCells.forEach(td => td.style.setProperty('border-top', `2px solid ${deviceBorder}`, 'important'));
          rowCells[0].style.setProperty('border-left', `2px solid ${deviceBorder}`, 'important');
          rowCells[rowCells.length - 1].style.setProperty('border-right', `2px solid ${deviceBorder}`, 'important');
        }
        if (!known(device)) continue;
        const keyRow = body.insertRow();
        keyRow.className = deviceColor;
        const keyCell = keyRow.insertCell(); keyCell.colSpan = output ? 6 : 5;
        keyCell.className = '';
        keyCell.style.setProperty('border', '1px solid #adb5bd', 'important');
        keyCell.style.setProperty('border-left', `2px solid ${deviceBorder}`, 'important');
        keyCell.style.setProperty('border-right', `2px solid ${deviceBorder}`, 'important');
        keyCell.style.setProperty('border-bottom', `2px solid ${deviceBorder}`, 'important');
        const keyHost = document.createElement('div');
        keyHost.className = 'bt-device-keys p-2';
        keyHost.dataset.mac = device.mac;
        keyHost.dataset.tableClass = deviceColor;
        keyHost.dataset.borderColor = '#adb5bd';
        keyHost.textContent = 'Đang tải nút điều khiển của thiết bị…';
        keyCell.append(keyHost);
      }
      if (!group.devices.length) {
        const row = body.insertRow(); const cell = row.insertCell(); cell.colSpan = group.role === 'output' ? 6 : 5;
        cell.style.setProperty('border', '2px solid #dc3545', 'important');
        cell.textContent = group.role === 'other' ? 'Không có thiết bị chưa xác định.' : 'Chưa có thiết bị trong nhóm. Bật chế độ ghép đôi rồi nhấn Quét thiết bị.';
      }
    }
    window.dispatchEvent(new CustomEvent('vbot-bluetooth-devices', {detail: data.devices}));
    renderVoiceSection(latestVoiceBindings, data.devices);
    if (!data.installed) notice('Chưa bật dịch vụ A2DP Source. Mở Thiết lập nâng cao để cài đặt.', false, false);
  }

  function normalizeVoiceBindingsClient(raw) {
    const rawTh = raw && typeof raw === 'object' && raw.minimum_threshold !== undefined ? Number(raw.minimum_threshold) : 0.95;
    const minTh = Number.isFinite(rawTh) ? Math.round(Math.max(0.5, Math.min(1.0, rawTh)) * 100) / 100 : 0.95;
    if (raw && Array.isArray(raw.devices)) {
      return {version: 2, minimum_threshold: minTh, devices: raw.devices.filter(item => item && item.mac)};
    }
    const byMac = new Map();
    if (raw && typeof raw === 'object') {
      for (const side of ['connect', 'disconnect']) {
        const entry = raw[side];
        if (!entry || !entry.mac) continue;
        const mac = String(entry.mac).trim().toUpperCase();
        if (!byMac.has(mac)) {
          byMac.set(mac, {
            mac,
            name: entry.name || mac,
            role: entry.role || '',
            connect_active: false,
            connect_phrase: '',
            disconnect_active: false,
            disconnect_phrase: '',
          });
        }
        const row = byMac.get(mac);
        if (entry.name) row.name = entry.name;
        if (entry.role) row.role = entry.role;
        row[`${side}_active`] = Boolean(entry.active);
        row[`${side}_phrase`] = String(entry.phrase || '').trim();
      }
    }
    return {version: 2, minimum_threshold: minTh, devices: [...byMac.values()]};
  }

  function formatVoiceDeviceOption(device) {
    const roles = [];
    if (device.audio_sink) roles.push('Loa/Tai nghe');
    if (device.audio_source) roles.push('Điện thoại');
    const roleLabel = roles.length ? ` — ${roles.join(' / ')}` : '';
    const stateLabel = device.connected ? ' [Đang kết nối]' : '';
    return `${device.name || device.mac} (${device.mac})${roleLabel}${stateLabel}`;
  }

  function populateVoiceDeviceSelect(pairedDevices, selectedMac, fallbackEntry, forceRebuild = false) {
    const selectEl = byId('bt-voice-device-mac');
    if (!selectEl) return;
    if (!forceRebuild && document.activeElement === selectEl) return;
    const current = (selectedMac !== undefined ? selectedMac : selectEl.value || '').trim().toUpperCase();
    const optSig = JSON.stringify([current, fallbackEntry?.name || '', pairedDevices.map(d => [d.mac, d.name, d.connected, d.audio_sink, d.audio_source])]);
    if (!forceRebuild && selectEl.dataset.optSig === optSig) return;
    selectEl.dataset.optSig = optSig;
    selectEl.replaceChildren();
    const blank = document.createElement('option');
    blank.value = '';
    blank.textContent = pairedDevices.length
      ? '-- Chọn thiết bị Bluetooth đã ghép đôi --'
      : '-- Chưa có thiết bị Bluetooth nào đã ghép đôi --';
    selectEl.append(blank);
    let found = false;
    for (const device of pairedDevices) {
      const opt = document.createElement('option');
      opt.value = device.mac;
      opt.textContent = formatVoiceDeviceOption(device);
      opt.dataset.name = device.name || device.mac;
      opt.dataset.role = device.audio_sink ? 'output' : (device.audio_source ? 'input' : 'auto');
      if (device.mac === current) {
        opt.selected = true;
        found = true;
      }
      selectEl.append(opt);
    }
    if (current && !found) {
      const opt = document.createElement('option');
      const fbName = fallbackEntry?.name || current;
      opt.value = current;
      opt.textContent = `${fbName} (${current}) — Thiết Bị Không Khả Dụng`;
      opt.dataset.name = fbName;
      opt.dataset.role = fallbackEntry?.role || 'auto';
      opt.selected = true;
      selectEl.append(opt);
    }
  }

  function resetVoiceForm() {
    editingOriginalMac = '';
    editingFallbackEntry = null;
    populateVoiceDeviceSelect(latestPairedDevices, '', null, true);
    const cAct = byId('bt-voice-connect-active');
    const dAct = byId('bt-voice-disconnect-active');
    const cPhr = byId('bt-voice-connect-phrase');
    const dPhr = byId('bt-voice-disconnect-phrase');
    const badge = byId('bt-voice-edit-badge');
    const cancelBtn = byId('bt-voice-cancel-edit');
    const saveBtn = byId('bt-voice-save');
    if (cAct) cAct.checked = true;
    if (dAct) dAct.checked = true;
    if (cPhr) cPhr.value = '';
    if (dPhr) dPhr.value = '';
    if (badge) { badge.classList.add('d-none'); badge.textContent = ''; }
    if (cancelBtn) cancelBtn.classList.add('d-none');
    if (saveBtn) saveBtn.innerHTML = '<i class="bi bi-save"></i> Lưu gán câu lệnh';
  }

  function startEditVoiceEntry(entry) {
    if (!entry || !entry.mac) return;
    editingOriginalMac = entry.mac;
    editingFallbackEntry = entry;
    populateVoiceDeviceSelect(latestPairedDevices, entry.mac, entry, true);
    const cAct = byId('bt-voice-connect-active');
    const dAct = byId('bt-voice-disconnect-active');
    const cPhr = byId('bt-voice-connect-phrase');
    const dPhr = byId('bt-voice-disconnect-phrase');
    const badge = byId('bt-voice-edit-badge');
    const cancelBtn = byId('bt-voice-cancel-edit');
    const saveBtn = byId('bt-voice-save');
    if (cAct) cAct.checked = Boolean(entry.connect_active);
    if (dAct) dAct.checked = Boolean(entry.disconnect_active);
    if (cPhr) cPhr.value = entry.connect_phrase || '';
    if (dPhr) dPhr.value = entry.disconnect_phrase || '';
    if (badge) {
      badge.textContent = `Đang chỉnh sửa: ${entry.name || entry.mac}`;
      badge.classList.remove('d-none');
    }
    if (cancelBtn) cancelBtn.classList.remove('d-none');
    if (saveBtn) saveBtn.innerHTML = '<i class="bi bi-check-circle"></i> Cập nhật câu lệnh';
    const card = byId('bt-voice-card');
    if (card && typeof card.scrollIntoView === 'function') {
      card.scrollIntoView({behavior: 'smooth', block: 'nearest'});
    }
  }

  function renderVoiceSavedTable(entries, pairedDevices) {
    const tbody = byId('bt-voice-list-body');
    const countEl = byId('bt-voice-count');
    const summaryEl = byId('bt-voice-summary');
    if (!tbody) return;
    const list = Array.isArray(entries) ? entries : [];
    if (countEl) countEl.textContent = String(list.length);
    const pairedByMac = new Map((pairedDevices || []).map(d => [d.mac, d]));
    let unavailableCount = 0;

    tbody.replaceChildren();
    if (!list.length) {
      const tr = tbody.insertRow();
      const td = tr.insertCell();
      td.colSpan = 4;
      td.className = 'text-muted text-center py-3';
      td.textContent = 'Chưa có thiết bị Bluetooth nào được gán câu lệnh. Hãy chọn thiết bị ở trên, nhập câu lệnh rồi nhấn Lưu.';
      if (summaryEl) summaryEl.textContent = '';
      return;
    }

    for (const entry of list) {
      const live = pairedByMac.get(entry.mac);
      const available = Boolean(live);
      if (!available) unavailableCount += 1;

      const tr = document.createElement('tr');
      if (!available) tr.className = 'table-danger';

      const devTd = document.createElement('td');
      const nameEl = document.createElement('strong');
      nameEl.className = 'd-block';
      nameEl.textContent = live?.name || entry.name || entry.mac;
      const macEl = document.createElement('small');
      macEl.className = 'text-muted d-block font-monospace';
      macEl.textContent = entry.mac;
      devTd.append(nameEl, macEl);

      const badgeWrap = document.createElement('div');
      badgeWrap.className = 'd-flex flex-wrap gap-1 mt-1';
      if (!available) {
        const unavail = document.createElement('span');
        unavail.className = 'badge bg-danger';
        unavail.textContent = 'Thiết Bị Không Khả Dụng';
        badgeWrap.append(unavail);
      } else {
        const roleBadge = document.createElement('span');
        roleBadge.className = 'badge bg-info text-dark';
        roleBadge.textContent = live.audio_sink ? 'Loa/Tai nghe' : (live.audio_source ? 'Điện thoại' : 'Bluetooth');
        badgeWrap.append(roleBadge);
        if (live.connected) {
          const connBadge = document.createElement('span');
          connBadge.className = 'badge bg-success';
          connBadge.textContent = 'Đang kết nối';
          badgeWrap.append(connBadge);
        }
      }
      devTd.append(badgeWrap);
      tr.append(devTd);

      const renderCmdCell = (phrase, active) => {
        const td = document.createElement('td');
        const lines = String(phrase || '').split(/\r?\n/).map(s => s.trim()).filter(Boolean);
        if (lines.length) {
          const listWrap = document.createElement('div');
          listWrap.className = 'd-flex flex-column gap-1';
          for (const line of lines) {
            const lineEl = document.createElement('div');
            lineEl.className = 'fw-semibold';
            lineEl.textContent = lines.length > 1 ? `• ${line}` : line;
            listWrap.append(lineEl);
          }
          td.append(listWrap);
        } else {
          const emptyDiv = document.createElement('div');
          emptyDiv.className = 'text-muted fst-italic';
          emptyDiv.textContent = '— Chưa đặt —';
          td.append(emptyDiv);
        }
        const statusBadge = document.createElement('span');
        statusBadge.className = `badge mt-1 ${active && lines.length ? 'bg-success' : 'bg-secondary'}`;
        statusBadge.textContent = active && lines.length ? 'Đang kích hoạt' : 'Đang tắt';
        td.append(statusBadge);
        return td;
      };
      tr.append(renderCmdCell(entry.connect_phrase, entry.connect_active));
      tr.append(renderCmdCell(entry.disconnect_phrase, entry.disconnect_active));

      const actTd = document.createElement('td');
      const btnGroup = document.createElement('div');
      btnGroup.className = 'd-flex flex-wrap gap-1';
      const editBtn = document.createElement('button');
      editBtn.type = 'button';
      editBtn.className = 'btn btn-sm btn-outline-primary';
      editBtn.innerHTML = '<i class="bi bi-pencil-square"></i> Sửa';
      editBtn.addEventListener('click', () => startEditVoiceEntry(entry));
      const delBtn = document.createElement('button');
      delBtn.type = 'button';
      delBtn.className = 'btn btn-sm btn-outline-danger';
      delBtn.innerHTML = '<i class="bi bi-trash"></i> Xóa';
      delBtn.addEventListener('click', () => {
        if (window.confirm(`Xóa cấu hình câu lệnh của thiết bị "${live?.name || entry.name || entry.mac}"?`)) {
          request('voice_binding_delete', entry.mac);
        }
      });
      btnGroup.append(editBtn, delBtn);
      actTd.append(btnGroup);
      tr.append(actTd);
      tbody.append(tr);
    }

    if (summaryEl) {
      summaryEl.textContent = unavailableCount > 0
        ? `Có ${unavailableCount} thiết bị đã lưu không còn trên hệ thống (Thiết Bị Không Khả Dụng).`
        : `Đã lưu ${list.length} thiết bị có thể điều khiển bằng giọng nói.`;
    }
  }

  function renderVoiceBackups(backups) {
    const sel = byId('bt-voice-backup-select');
    if (!sel) return;
    const prev = sel.value || '';
    const list = Array.isArray(backups) ? backups : [];
    sel.replaceChildren();
    if (!list.length) {
      const opt = document.createElement('option');
      opt.value = '';
      opt.textContent = '-- Chưa có bản sao lưu --';
      sel.append(opt);
      return;
    }
    for (const item of list) {
      const opt = document.createElement('option');
      opt.value = item.name;
      const dt = item.mtime ? new Date(item.mtime * 1000).toLocaleString('vi-VN') : '';
      const kb = item.size ? `${(item.size / 1024).toFixed(1)} KB` : '';
      const cnt = typeof item.count === 'number' ? `${item.count} thiết bị` : '';
      const meta = [cnt, kb, dt].filter(Boolean).join(' • ');
      opt.textContent = meta ? `${item.name} (${meta})` : item.name;
      if (item.name === prev) opt.selected = true;
      sel.append(opt);
    }
  }

  function triggerJsonDownload(filename, text) {
    const blob = new Blob([text], {type: 'application/json;charset=utf-8'});
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename || 'voice_commands.json';
    document.body.append(a);
    a.click();
    a.remove();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
  }

  function openVoiceJsonModal(filename, text) {
    currentModalJsonFilename = filename || 'voice_commands.json';
    currentModalJsonText = text || '{}';
    const titleEl = byId('bt-voice-json-title');
    const preEl = byId('bt-voice-json-content');
    const modalEl = byId('bt-voice-json-modal');
    if (titleEl) titleEl.textContent = `Xem JSON: ${currentModalJsonFilename}`;
    if (preEl) preEl.textContent = currentModalJsonText;
    if (modalEl && window.bootstrap?.Modal) {
      window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
  }

  async function postVoiceAction(params, timeoutMs = 30000) {
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), timeoutMs);
    try {
      const body = new URLSearchParams({csrf_token: window.vbotSourceCsrf, ...params});
      const response = await fetch('includes/php_ajax/Bluetooth_Source.php', {
        method: 'POST',
        credentials: 'same-origin',
        body,
        signal: controller.signal,
      });
      const data = await response.json();
      if (!response.ok || !data.success) throw new Error(data.message || 'Thao tác dữ liệu Bluetooth thất bại');
      if (Array.isArray(data.backups)) {
        latestVoiceBackups = data.backups;
        renderVoiceBackups(latestVoiceBackups);
      }
      if (data.bindings) {
        latestVoiceBindings = normalizeVoiceBindingsClient(data.bindings);
        renderVoiceSection(latestVoiceBindings, latestPairedDevices);
      }
      return data;
    } finally {
      clearTimeout(timer);
    }
  }

  async function viewOrDownloadVoiceJson(backupName, downloadOnly = false) {
    if (busy || window.vbotBluetoothKeyBusy) return;
    busy = true;
    window.vbotBluetoothSourceBusy = true;
    try {
      if (typeof window.loading === 'function') window.loading('show');
      const data = await postVoiceAction({action: 'voice_backup_read', name: backupName || ''});
      const fname = data.filename || (backupName || 'voice_commands.json');
      const content = data.json || '{}';
      if (downloadOnly) {
        triggerJsonDownload(fname, content);
        notice(`Đã tải xuống tệp ${fname}.`);
      } else {
        openVoiceJsonModal(fname, content);
      }
    } catch (error) {
      notice(error.name === 'AbortError' ? 'Hết thời gian chờ đọc JSON.' : error.message, true);
    } finally {
      busy = false;
      window.vbotBluetoothSourceBusy = false;
      if (typeof window.loading === 'function') window.loading('hide');
      flushDeferred();
    }
  }

  async function runVoiceBackupCommand(action, extra = {}) {
    if (busy || window.vbotBluetoothKeyBusy) return;
    busy = true;
    window.vbotBluetoothSourceBusy = true;
    const controls = [...document.querySelectorAll('#bt-voice-backup-section button, #bt-voice-backup-section input, #bt-voice-backup-section select')];
    const states = controls.map(c => c.disabled);
    controls.forEach(c => { c.disabled = true; });
    try {
      if (typeof window.loading === 'function') window.loading('show');
      const data = await postVoiceAction({action, ...extra});
      if (action === 'voice_backup_restore' || action === 'voice_import_json') {
        resetVoiceForm();
      }
      if (data.message) notice(data.message);
    } catch (error) {
      notice(error.name === 'AbortError' ? 'Hết thời gian chờ thao tác sao lưu/khôi phục.' : error.message, true);
    } finally {
      controls.forEach((c, idx) => { if (c.isConnected) c.disabled = states[idx]; });
      busy = false;
      window.vbotBluetoothSourceBusy = false;
      if (typeof window.loading === 'function') window.loading('hide');
      flushDeferred();
    }
  }

  function renderVoiceSection(bindings, devices) {
    const paired = Array.isArray(devices)
      ? [...devices].filter(d => d && (d.paired || d.connected))
          .sort((a, b) => Number(b.connected) - Number(a.connected) || String(a.name || '').localeCompare(String(b.name || ''), 'vi'))
      : latestPairedDevices;
    latestPairedDevices = paired;
    const normalized = normalizeVoiceBindingsClient(bindings || latestVoiceBindings);
    latestVoiceBindings = normalized;
    const currentMac = byId('bt-voice-device-mac')?.value || editingOriginalMac || '';
    const fallback = editingFallbackEntry || normalized.devices.find(d => d.mac === currentMac) || null;
    populateVoiceDeviceSelect(paired, currentMac, fallback);
    renderVoiceSavedTable(normalized.devices, paired);
  }

  function collectVoiceDevicePayload() {
    const sel = byId('bt-voice-device-mac');
    const opt = sel?.selectedOptions?.[0];
    const mac = (sel?.value || '').trim().toUpperCase();
    const connectPhrase = (byId('bt-voice-connect-phrase')?.value || '').trim();
    const disconnectPhrase = (byId('bt-voice-disconnect-phrase')?.value || '').trim();
    const connectActive = Boolean(byId('bt-voice-connect-active')?.checked);
    const disconnectActive = Boolean(byId('bt-voice-disconnect-active')?.checked);
    if (!mac) throw new Error('Vui lòng chọn một thiết bị Bluetooth để gán câu lệnh.');
    if (!connectPhrase && !disconnectPhrase) throw new Error('Vui lòng nhập ít nhất một câu lệnh kết nối hoặc ngắt kết nối.');
    if (connectActive && !connectPhrase) throw new Error('Vui lòng nhập câu lệnh kết nối khi bật Kích hoạt.');
    if (disconnectActive && !disconnectPhrase) throw new Error('Vui lòng nhập câu lệnh ngắt kết nối khi bật Kích hoạt.');
    return {
      mac,
      name: (opt?.dataset?.name || '').trim() || mac,
      role: (opt?.dataset?.role || '').trim() || 'auto',
      connect_active: connectActive,
      connect_phrase: connectPhrase,
      disconnect_active: disconnectActive,
      disconnect_phrase: disconnectPhrase,
    };
  }

  async function request(action, mac = '', enabled = false) {
    if (busy || window.vbotBluetoothKeyBusy) return;
    busy = true;
    window.vbotBluetoothSourceBusy = true;
    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(), action === 'install' ? 340000 : 50000);
    const controls = [...document.querySelectorAll('#main button, #main input, #main select, #main textarea')];
    const states = controls.map(control => control.disabled);
    let rebootReminder = false;
    controls.forEach(control => { control.disabled = true; });
    notice(action === 'scan' ? 'Đang quét loa/tai nghe Bluetooth trong 12 giây…' : 'Đang xử lý…', false, false);
    try {
      if (typeof window.loading === 'function') window.loading('show');
      const body = new URLSearchParams({action, mac, enabled: enabled ? '1' : '0', csrf_token: window.vbotSourceCsrf});
      if (action === 'connection_limit') body.set('max_connections', byId('source-connection-limit').value);
      if (action === 'input_connection_limit') body.set('max_connections', byId('source-input-limit').value);
      if (action === 'voice_binding_save') {
        body.set('payload', JSON.stringify(collectVoiceDevicePayload()));
        if (editingOriginalMac) body.set('original_mac', editingOriginalMac);
      }
      const response = await fetch('includes/php_ajax/Bluetooth_Source.php', {method: 'POST', credentials: 'same-origin', body, signal: controller.signal});
      const data = await response.json();
      if (!response.ok || !data.success) throw new Error(data.message || 'Không hoàn tất thao tác Bluetooth');
      if (data.bindings) {
        latestVoiceBindings = normalizeVoiceBindingsClient(data.bindings);
        if (action === 'voice_binding_save' || (action === 'voice_binding_delete' && editingOriginalMac === mac)) {
          resetVoiceForm();
        }
        renderVoiceSection(latestVoiceBindings, latestPairedDevices);
      }
      if (Array.isArray(data.backups)) {
        latestVoiceBackups = data.backups;
        renderVoiceBackups(latestVoiceBackups);
      }
      if (data.devices) render(data, action === 'connection_limit' || action === 'input_connection_limit');
      deferred = null;
      notice(data.message || (data.installed === false ? 'Chưa bật dịch vụ A2DP Source. Nhấn Cài đặt / Bật A2DP Source.' : 'Đã cập nhật trạng thái Bluetooth.'));
      if (action === 'install') {
        busy = false;
        window.vbotBluetoothSourceBusy = false;
        await request('status');
        rebootReminder = true;
      }
    } catch (error) {
      notice(error.name === 'AbortError' ? 'Hết thời gian chờ; nhấn Làm mới để kiểm tra trạng thái.' : error.message, true);
    } finally {
      clearTimeout(timeout);
      controls.forEach((control, index) => { if (control.isConnected) control.disabled = states[index]; });
      busy = false;
      window.vbotBluetoothSourceBusy = false;
      flushDeferred();
      if (typeof window.loading === 'function') window.loading('hide');
      if (rebootReminder && typeof window.show_message === 'function') {
        window.show_message('Đã hoàn tất cài đặt Bluetooth. Vui lòng khởi động lại loa VBot để các thay đổi cấu hình được áp dụng đầy đủ. Hệ thống không tự khởi động lại.');
      }
    }
  }
  byId('source-refresh').onclick = () => request('status');
  byId('source-limit-save').onclick = () => request('connection_limit');
  byId('source-input-limit-save').onclick = () => request('input_connection_limit');
  byId('source-scan').onclick = () => request('scan');
  byId('source-devices-scan').onclick = () => request('scan');
  byId('source-local').onclick = () => request('local');
  const voiceSaveBtn = byId('bt-voice-save');
  if (voiceSaveBtn) voiceSaveBtn.onclick = () => request('voice_binding_save');
  const voiceCancelBtn = byId('bt-voice-cancel-edit');
  if (voiceCancelBtn) voiceCancelBtn.onclick = () => resetVoiceForm();
  const voiceDeviceSelect = byId('bt-voice-device-mac');
  if (voiceDeviceSelect) {
    voiceDeviceSelect.addEventListener('change', () => {
      const selectedMac = (voiceDeviceSelect.value || '').trim().toUpperCase();
      if (!selectedMac || editingOriginalMac) return;
      const existing = (latestVoiceBindings.devices || []).find(d => d.mac === selectedMac);
      if (existing) startEditVoiceEntry(existing);
    });
  }
  const bindClick = (id, fn) => { const el = byId(id); if (el) el.onclick = fn; };
  bindClick('bt-voice-json-view-quick', () => viewOrDownloadVoiceJson('', false));
  bindClick('bt-voice-json-view', () => viewOrDownloadVoiceJson('', false));
  bindClick('bt-voice-json-download', () => viewOrDownloadVoiceJson('', true));
  bindClick('bt-voice-backup-create', () => runVoiceBackupCommand('voice_backup_create'));
  bindClick('bt-voice-backup-refresh', () => runVoiceBackupCommand('voice_backup_list'));
  bindClick('bt-voice-backup-view', () => {
    const name = byId('bt-voice-backup-select')?.value || '';
    if (!name) { notice('Vui lòng chọn một bản sao lưu để xem.', true); return; }
    viewOrDownloadVoiceJson(name, false);
  });
  bindClick('bt-voice-backup-download', () => {
    const name = byId('bt-voice-backup-select')?.value || '';
    if (!name) { notice('Vui lòng chọn một bản sao lưu để tải xuống.', true); return; }
    viewOrDownloadVoiceJson(name, true);
  });
  bindClick('bt-voice-backup-restore', () => {
    const name = byId('bt-voice-backup-select')?.value || '';
    if (!name) { notice('Vui lòng chọn một bản sao lưu để khôi phục.', true); return; }
    if (window.confirm(`Khôi phục cấu hình câu lệnh Bluetooth từ bản sao lưu "${name}"? Bản hiện tại sẽ được tự động sao lưu trước.`)) {
      runVoiceBackupCommand('voice_backup_restore', {name});
    }
  });
  bindClick('bt-voice-backup-delete', () => {
    const name = byId('bt-voice-backup-select')?.value || '';
    if (!name) { notice('Vui lòng chọn một bản sao lưu để xóa.', true); return; }
    if (window.confirm(`Xóa bản sao lưu "${name}"?`)) {
      runVoiceBackupCommand('voice_backup_delete', {name});
    }
  });
  bindClick('bt-voice-import-btn', async () => {
    const input = byId('bt-voice-import-file');
    const file = input?.files?.[0];
    if (!file) { notice('Vui lòng chọn tệp JSON để tải lên.', true); return; }
    if (file.size > 81920) { notice('Tệp JSON vượt quá giới hạn 80 KB.', true); return; }
    try {
      const text = (await file.text()).replace(/^\uFEFF/, '');
      JSON.parse(text);
      if (!window.confirm(`Tải lên tệp "${file.name}" để thay thế cấu hình câu lệnh Bluetooth hiện tại? Bản hiện tại sẽ được tự động sao lưu trước.`)) return;
      await runVoiceBackupCommand('voice_import_json', {payload: text});
      if (input) input.value = '';
    } catch (error) {
      notice(error instanceof SyntaxError ? 'Tệp tải lên không phải JSON hợp lệ.' : error.message, true);
    }
  });
  bindClick('bt-voice-json-copy', async () => {
    const text = currentModalJsonText || '';
    try {
      if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function' && window.isSecureContext) {
        await navigator.clipboard.writeText(text);
        notice('Đã sao chép JSON vào bộ nhớ tạm.');
        return;
      }
      const ta = document.createElement('textarea');
      ta.value = text;
      ta.setAttribute('readonly', '');
      ta.style.position = 'fixed';
      ta.style.opacity = '0';
      document.body.append(ta);
      ta.select();
      const copied = document.execCommand('copy');
      ta.remove();
      if (copied) {
        notice('Đã sao chép JSON vào bộ nhớ tạm.');
      } else {
        notice('Không thể tự động sao chép; bạn hãy bôi đen và nhấn Ctrl+C.', true);
      }
    } catch (error) {
      notice('Không thể tự động sao chép; bạn hãy bôi đen và nhấn Ctrl+C.', true);
    }
  });
  bindClick('bt-voice-json-modal-download', () => triggerJsonDownload(currentModalJsonFilename, currentModalJsonText));
  byId('source-install').onclick = () => {
    if (window.confirm('Cài đặt sẽ sao lưu và khởi động lại dịch vụ âm thanh Bluetooth; đồng thời kiểm tra sửa firmware Wi-Fi/Bluetooth theo phần cứng. Nếu firmware thay đổi, bạn cần reboot để áp dụng. Không tự ngắt Wi-Fi hoặc reboot. Tiếp tục?')) request('install');
  };
  function receive(data) {
    if (busy || window.vbotBluetoothKeyBusy) { deferred = data; return; }
    render(data);
  }
  function flushDeferred() {
    if (deferred && !busy && !window.vbotBluetoothKeyBusy) {
      const data = deferred; deferred = null; render(data);
    }
  }
  function startEvents() {
    if (events || typeof EventSource !== 'function') return;
    events = new EventSource('includes/php_ajax/Bluetooth_Source_Events.php');
    events.addEventListener('update', event => {
      try { receive(JSON.parse(event.data)); } catch (error) { console.warn('Bluetooth SSE:', error); }
    });
  }
  window.addEventListener('vbot-bluetooth-keys-idle', flushDeferred);
  window.addEventListener('pagehide', () => { if (events) events.close(); events = null; });
  window.addEventListener('pageshow', startEvents);
  startEvents();
  request('status');
})();
