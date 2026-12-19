<?php
#Code By: Vũ Tuyển
#Kiểm tra chmod chạy bất đồng bộ sau khi WebUI tải xong để không chặn render trang.
?>
<a class="nav-link nav-icon" href="#" data-bs-toggle="dropdown" data-bs-auto-close="outside" title="Thông báo">
  <i class="bi bi-bell text-success"></i>
  <span id="number_notification" class="badge bg-primary badge-number"></span>
</a>
<ul id="notification" class="dropdown-menu dropdown-menu-end dropdown-menu-arrow notifications" style="max-height:400px; overflow-y:auto; width:auto; height:auto;">
  <li class="dropdown-header"><font id="number_notification_1" color="red">Bạn có <b>0</b> thông báo mới.</font></li>
</ul>
<script>
(function () {
  'use strict';

  function incrementNotificationCount() {
    const badge = document.getElementById('number_notification');
    const text = document.getElementById('number_notification_1');
    const next = (parseInt(badge?.textContent || '0', 10) || 0) + 1;
    if (badge) badge.textContent = String(next);
    if (text) text.innerHTML = 'Bạn có <b>' + next + '</b> thông báo mới.';
  }

  function renderChmodNotification(issues) {
    const notificationList = document.getElementById('notification');
    if (!notificationList || !Array.isArray(issues) || issues.length === 0
        || document.getElementById('chmod_permission_notification')) return;

    const divider = document.createElement('li');
    divider.dataset.chmodNotification = 'true';
    divider.innerHTML = '<hr class="dropdown-divider">';
    const item = document.createElement('li');
    item.id = 'chmod_permission_notification';
    item.className = 'notification-item align-items-start';
    item.style.padding = '10px';
    const icon = document.createElement('i');
    icon.className = 'bi bi-exclamation-circle text-warning';
    const content = document.createElement('div');
    content.className = 'overflow-hidden';
    content.style.width = '230px';
    content.style.maxWidth = '230px';
    const title = document.createElement('h4');
    title.className = 'text-danger';
    const rootAccess = issues.some(issue => issue.kind === 'root_access');
    const accessError = rootAccess || issues.some(issue => issue.kind === 'access');
    title.textContent = accessError ? 'Không đọc được thư mục' : 'Cấp Quyền Chmod';
    const summaryText = document.createElement('p');
    summaryText.className = 'text-primary mb-1';
    summaryText.append('Có: ');
    const count = document.createElement('b');
    count.textContent = String(issues.length);
    summaryText.append(count, accessError ? ' mục cần kiểm tra quyền truy cập' : ' file, thư mục chưa có quyền 0777');
    const details = document.createElement('details');
    details.className = 'mb-2 small';
    const summary = document.createElement('summary');
    summary.className = 'text-info';
    summary.style.cursor = 'pointer';
    summary.textContent = 'Xem chi tiết quyền';
    const list = document.createElement('ul');
    list.className = 'small mt-2 ps-3 mb-2 overflow-auto';
    list.style.maxHeight = '120px';
    list.style.wordBreak = 'break-word';
    issues.forEach(function (issue) {
      const row = document.createElement('li');
      row.className = 'mb-1';
      const path = document.createElement('code');
      path.className = 'text-break';
      path.textContent = String(issue.path || '');
      const mode = document.createElement('span');
      mode.className = 'badge bg-danger ms-1';
      mode.textContent = String(issue.mode || 'không xác định');
      row.append(path, mode);
      list.appendChild(row);
    });
    details.append(summary, list);
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'btn btn-sm btn-warning py-0 px-2';
    button.textContent = rootAccess ? 'Cho Web UI đọc danh sách' : (accessError ? 'Quét lại' : 'Cấp quyền 0777');
    button.addEventListener('click', function (event) {
      event.stopPropagation();
      try {
        sessionStorage.removeItem('vbot_chmod_scan_cache_v2');
        sessionStorage.setItem('vbot_chmod_force_rescan_v1', '1');
      } catch (e) {}
      if (accessError && !rootAccess) return location.reload();
      if (typeof command_php !== 'function') return alert('Chưa tải được chức năng quản lý quyền. Hãy tải lại trang.');
      if (rootAccess) return command_php('repair_vbot_scan', true);
      if (confirm('Cấp 0777 cho toàn bộ dự án sẽ cho mọi tài khoản trên máy sửa cả mã nguồn và tệp cấu hình. Tiếp tục?')) {
        command_php('chmod_vbot', true);
      }
    });
    content.append(title, summaryText, details, button);
    item.append(icon, content);
    notificationList.append(divider, item);
    incrementNotificationCount();
  }

  function scanChmodPermissionsInBackground() {
    if (window.vbotChmodPermissionScanStarted) return;
    window.vbotChmodPermissionScanStarted = true;
    const cacheKey = 'vbot_chmod_scan_cache_v2';
    const forceKey = 'vbot_chmod_force_rescan_v1';
    const cacheTtlMs = 5 * 60 * 1000;
    let forceRescan = false;
    try {
      if (sessionStorage.getItem(forceKey) === '1') {
        forceRescan = true;
        sessionStorage.removeItem(forceKey);
      }
      if (!forceRescan) {
        const rawCached = sessionStorage.getItem(cacheKey);
        if (rawCached) {
          const parsed = JSON.parse(rawCached);
          if (parsed && typeof parsed.ts === 'number' && (Date.now() - parsed.ts) < cacheTtlMs && Array.isArray(parsed.issues)) {
            renderChmodNotification(parsed.issues);
            return;
          }
        }
      }
    } catch (e) {}
    const url = 'includes/php_ajax/Check_Connection.php?check_chmod_permissions=true' + (forceRescan ? '&force=1' : '');
    const options = {method: 'GET', credentials: 'same-origin', headers: {'Accept': 'application/json'}};
    const request = typeof vbotFetchWithTimeout === 'function'
      ? vbotFetchWithTimeout(url, options, 120000)
      : fetch(url, options);
    request.then(function (response) {
      if (!response.ok) throw new Error('HTTP ' + response.status);
      return response.json();
    }).then(function (response) {
      if (response && response.success) {
        const issues = Array.isArray(response.issues) ? response.issues : [];
        try {
          sessionStorage.setItem(cacheKey, JSON.stringify({ts: Date.now(), issues: issues}));
        } catch (e) {}
        renderChmodNotification(response.issues || []);
      }
    }).catch(function (error) {
      console.warn('Không thể kiểm tra quyền chmod nền:', error);
    });
  }

  window.addEventListener('load', function () {
    window.setTimeout(scanChmodPermissionsInBackground, 1500);
  }, {once: true});
})();
</script>
