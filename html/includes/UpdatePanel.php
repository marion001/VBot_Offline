<?php
if (!isset($Config)) exit;
$webTab = defined('VBOT_UPDATE_INTERFACE') ? VBOT_UPDATE_INTERFACE : basename($_SERVER['PHP_SELF']) === '_Dashboard.php';
$readRelease = static function ($file) {
    if (!is_file($file) || !is_readable($file)) return [];
    $release = json_decode((string)file_get_contents($file), true);
    return is_array($release) ? $release : [];
};
$Version_VBot_Program = $Version_VBot_Program ?? $readRelease(dirname(__DIR__, 2).'/Version.json');
$Version_VBot_Interface = $Version_VBot_Interface ?? $readRelease(dirname(__DIR__).'/Version.json');
$panelSection = $webTab ? 'interface' : 'program';
?>
<div id="updatePanel">
<div class="alert alert-secondary mt-3" data-vbot-stream="update" role="status" hidden></div>
<script defer src="assets/js/vbot-stream.js?v=<?= (int)@filemtime(__DIR__ . '/../assets/js/vbot-stream.js') ?>"></script>
<div class="table-responsive pt-3">
  <table class="table align-middle">
    <thead><tr><th>Thành phần</th><th>Đang dùng</th><th>Trên GitHub</th><th>Trạng thái</th></tr></thead>
    <tbody>
    <?php foreach (['program'=>['Chương trình VBot', $Version_VBot_Program ?? []], 'interface'=>['WebUI / Giao diện', $Version_VBot_Interface ?? []]] as $key => $row): ?>
      <tr>
        <td><div class="form-check form-switch">
          <input class="form-check-input" type="checkbox" role="switch" id="install_<?= $key ?>" name="install_<?= $key ?>" value="1" checked>
          <label class="form-check-label fw-bold" for="install_<?= $key ?>"><?= $row[0] ?></label>
        </div></td>
        <td><?= htmlspecialchars(($row[1]['version'] ?? '—').' · '.($row[1]['releaseDate'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
        <td id="remote_<?= $key ?>">—</td><td id="state_<?= $key ?>">Chưa kiểm tra</td>
      </tr>
      <tr id="notes_<?= $key ?>" hidden><td colspan="4" class="small text-break bg-light"></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<p id="updateScope" class="text-muted" aria-live="polite"></p>
<div class="d-flex flex-wrap justify-content-center gap-2 mb-3">
  <?php $vbotFreeSpace = @disk_free_space(dirname(__DIR__, 2)); if ($vbotFreeSpace !== false && $vbotFreeSpace < 1024*1024*1024): ?>
    <div class="alert alert-warning w-100" role="alert">Chỉ còn <?= (int)($vbotFreeSpace/1048576) ?> MiB trống. Nên giải phóng ít nhất 1 GiB cho gói tải, giải nén và sao lưu trước khi cập nhật.</div>
  <?php endif; ?>
  <button type="button" id="checkReleases" class="btn btn-outline-primary rounded-pill"><i class="bi bi-search"></i> Kiểm tra cập nhật</button>
  <button type="submit" id="installSelected" name="vbot_install" value="1" formaction="Update.php" class="btn btn-success rounded-pill"><i class="bi bi-download"></i> Cập nhật ngay</button>
</div>
<h5 class="card-title">Tùy chọn, sao lưu và khôi phục</h5>
<details class="mb-3">
  <summary class="text-primary">Lịch sử cập nhật gần đây</summary>
  <?php
  $historyLog = dirname(__DIR__, 2).'/resource/log/Vbot_error.log';
  $history = [];
  if (is_file($historyLog) && is_readable($historyLog) && !is_link($historyLog)) {
      $stream = fopen($historyLog, 'rb');
      if ($stream) {
          $size = fstat($stream)['size'];
          if ($size > 65536) fseek($stream, -65536, SEEK_END);
          foreach (explode("\n", (string)fread($stream, 65536)) as $line) {
              if (preg_match('/^\[[0-9: -]+\] \[(?:MANUAL PROGRAM|MANUAL WEBUI|UPGRADE INTERFACE|UPGRADE PROGRAM) (INFO|ERROR)\]/', $line)) {
                  $history[] = preg_replace('/<br\s*\/?>/i', '', $line);
              }
          }
          fclose($stream);
      }
  }
  ?>
  <?php if (!$history): ?><p class="text-muted">Chưa có bản ghi cập nhật gần đây.</p><?php endif; ?>
  <?php foreach (array_reverse(array_slice($history, -12)) as $event): ?>
    <div class="small text-break py-1"><?= htmlspecialchars($event, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
  <?php endforeach; ?>
</details>
<nav class="nav nav-tabs" aria-label="Tùy chọn, sao lưu và khôi phục">
  <button type="button" class="nav-link <?= !$webTab ? 'active' : '' ?>" data-section="program">Chương trình VBot</button>
  <button type="button" class="nav-link <?= $webTab ? 'active' : '' ?>" data-section="interface">WebUI / Giao diện</button>
</nav>
</div>
<script>
(() => {
    const program = document.getElementById('install_program');
    const web = document.getElementById('install_interface');
    const install = document.getElementById('installSelected');
    const scope = document.getElementById('updateScope');
    const panel = document.getElementById('updatePanel');
    const tabs = panel.querySelectorAll('nav button[data-section]');
    let current = '<?= $panelSection ?>';
    const forms = new Map([[current, panel.closest('form')]]);
    const slot = document.createComment('update options');
    let busy = false;
    function bindGroups(form) {
        for (const [id, selector] of [
            ['check_all_keep_folder', '.keep-folder'], ['check_all_exclude_web_backup', '.exclude-web-backup-item'],
            ['check_all_web_exclude_format', '.web-exclude-format-item'], ['check_all_keep_folder_vbot', '.keep-folder-vbot'],
            ['check_all_exclude_backup', '.exclude-backup-item'], ['check_all_exclude_format', '.exclude-format-item']
        ]) {
            const master = form.querySelector('#' + id);
            if (!master) continue;
            const items = [...form.querySelectorAll(selector)];
            master.onchange = () => items.forEach(item => item.checked = master.checked);
            items.forEach(item => item.onchange = () => master.checked = items.every(i => i.checked));
        }
    }
    tabs.forEach(link => {
        link.setAttribute('aria-current', link.classList.contains('active') ? 'page' : 'false');
        link.addEventListener('click', async event => {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            const next = link.dataset.section;
            if (busy || current === next) return;
            busy = true;
            panel.setAttribute('aria-busy', 'true');
            const timer = new AbortController();
            const timeout = setTimeout(() => timer.abort(), 20000);
            try {
                if (!forms.has(next)) {
                    loading('show');
                    const response = await fetch('Update.php', {headers: {'X-VBot-Update-Section': next}, signal: timer.signal, cache: 'no-store'});
                    if (!response.ok) throw Error();
                    const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
                    const source = doc.querySelector('#updatePanel')?.closest('form');
                    if (!source || source.dataset.updateSection !== next) throw Error();
                    const form = document.importNode(source, true);
                    form.querySelectorAll('script').forEach(s => s.remove());
                    form.querySelector('#updatePanel').replaceWith(slot);
                    // DOMContentLoaded only initialized the first form.
                    const csrf = form.querySelector('input[name="csrf_token"]') || document.createElement('input');
                    csrf.type = 'hidden';
                    csrf.name = 'csrf_token';
                    csrf.value = window.VBOT_CSRF_TOKEN || '';
                    form.appendChild(csrf);
                    bindGroups(form);
                    forms.set(next, form);
                }
                const previous = forms.get(current);
                const target = forms.get(next);
                const marker = document.createComment('update options');
                panel.replaceWith(marker);
                const dest = target._panelSlot || slot;
                previous._panelSlot = marker;
                dest.replaceWith(panel);
                previous.replaceWith(target);
                current = next;
                install.setAttribute('formaction', target.getAttribute('action'));
                tabs.forEach(a => {
                    a.classList.toggle('active', a === link);
                    a.setAttribute('aria-current', a === link ? 'page' : 'false');
                });
                if (location.hash === '#interface' || location.search) history.replaceState(history.state, '', 'Update.php');
                refresh();
                link.focus({preventScroll:true});
            } catch (_) {
                showMessagePHP('Không tải được tùy chọn cập nhật. Vui lòng thử lại.', 3);
            } finally {
                clearTimeout(timeout);
                panel.removeAttribute('aria-busy');
                loading('hide');
                busy = false;
            }
        });
    });
    if (location.hash === '#interface') panel.querySelector('[data-section=interface]').click();
    function refresh() {
        install.disabled = !program.checked && !web.checked;
        scope.textContent = install.disabled ? 'Chọn ít nhất một thành phần.' :
            program.checked && web.checked ? '' :
            program.checked ? 'Chỉ cập nhật chương trình VBot.' : 'Chỉ cập nhật WebUI.';
        scope.hidden = program.checked && web.checked;
        if (!install.disabled && program.checked === (current === 'interface'))
            scope.textContent += ' Dùng cấu hình đã lưu của thành phần được chọn.';
    }
    program.onchange = web.onchange = refresh;
    refresh();
    install.onclick = () => confirmRestore((scope.hidden ? 'Cập nhật cả chương trình và WebUI?' : scope.textContent + ' Bạn muốn tiếp tục?'));
    document.getElementById('checkReleases').onclick = async function () {
        if (!window.checkAllWebuiUpdates) return showMessagePHP('Đang tải bộ kiểm tra, vui lòng thử lại.', 3);
        this.disabled = true;
        loading('show');
        try {
            const rows = await window.checkAllWebuiUpdates();
            if (rows?.length === 2 && rows.every(row => !row.error && row.changed === false))
                showMessagePHP('Không có bản cập nhật mới nào', 3);
        }
        finally { this.disabled = false; loading('hide'); }
    };
})();
</script>
