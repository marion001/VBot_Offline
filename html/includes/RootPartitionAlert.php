<?php
// Read Linux sector counts as floats to avoid byte overflow on 32-bit PHP.
function vbotRootGrowthBytes($disk, $partition)
{
    $read = static function ($path) {
        $value = trim((string) @file_get_contents($path));
        return preg_match('/^[0-9]+$/D', $value) ? (float)$value : 0;
    };
    $size = $read($disk.'/size');
    $start = $read($partition.'/start');
    $length = $read($partition.'/size');
    if (!$size || !$start || !$length || $start + $length >= $size) return 0;
    // Never suggest growing through another partition or a non-contiguous gap.
    $parts = glob($disk.'/*/partition');
    if (!$parts || !in_array($partition.'/partition', $parts, true)) return 0;
    foreach ($parts as $file) {
        if (dirname($file) === $partition) continue;
        $other = $read(dirname($file).'/start');
        $count = $read(dirname($file).'/size');
        if (!$other || !$count || $other + $count > $start) return 0;
    }
    return ($size - $start - $length) * 512;
}

function vbotRenderRootPartitionAlert()
{
    $mounts = @file_get_contents('/proc/self/mountinfo');
    if (!$mounts || !preg_match('~^\d+ \d+ (\d+:\d+) / / [^\n]+ - (\w+) ~m', $mounts, $match)) return;
    $partition = realpath('/sys/dev/block/'.$match[1]);
    if (!$partition || !is_file($partition.'/partition')) return;
    $disk = dirname($partition);
    if (!preg_match('/^(mmcblk\d+|sd[a-z]+|nvme\d+n\d+)$/D', basename($disk))) return;
    $bytes = vbotRootGrowthBytes($disk, $partition);
    if ($bytes <= 500 * 1024 * 1024) return;
    $arm = is_file('/etc/armbian-release') && $match[2] === 'ext4';
    $pi = !is_file('/etc/armbian-release') && $match[2] === 'ext4'
        && is_executable('/usr/bin/raspi-config')
        && strpos((string) @file_get_contents('/proc/device-tree/model'), 'Raspberry Pi') === 0;
    ?>
    <div class="alert alert-danger" role="alert">
      <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill"></i>
        Hệ thống chưa mở rộng hết dung lượng ổ đĩa (còn khoảng <?=round($bytes / 1073741824, 2)?> GiB chưa phân vùng)
      </div>
      <?php if ($pi): ?>
        Nút bên dưới chạy <code>sudo raspi-config --expand-rootfs</code> và khởi động lại sau khi bạn xác nhận.<br>
        Hoặc chạy <code>sudo raspi-config</code> qua SSH → Advanced Options → Expand Filesystem → OK → Finish → Yes.
      <?php elseif ($arm): ?>
        Armbian sẽ kiểm tra phân vùng gốc, sao lưu bảng phân vùng trước khi mở rộng và chạy <code>resize2fs</code>. Hãy sao lưu dữ liệu trước.
      <?php else: ?>
        Phân vùng gốc <code>/dev/<?=htmlspecialchars(basename($partition), ENT_QUOTES, 'UTF-8')?></code> còn có thể mở rộng.
        Hãy kiểm tra bằng <code>lsblk -f</code> và <code>df -hT /</code> qua SSH trước khi thay đổi phân vùng.
      <?php endif; ?>
      <div class="mt-3 d-flex flex-wrap gap-2">
        <?php if ($pi || $arm): ?>
          <button type="button" class="btn btn-danger" onclick="command_php('expand_rootfs_reboot')">
            <i class="bi bi-arrows-fullscreen"></i> Tự Động Mở Rộng Thẻ Nhớ &amp; Reboot Ngay
          </button>
        <?php endif; ?>
        <a href="Command.php" class="btn btn-outline-danger"><i class="bi bi-terminal"></i> Mở trang Command</a>
      </div>
    </div>
    <?php
}

vbotRenderRootPartitionAlert();
