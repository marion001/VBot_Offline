<?php
require_once __DIR__.'/LocalProcess.php';

function vbotMediaServiceVersion(string $type): string
{
    $services = [
        'bluetooth' => ['bluealsa.service', ['bluealsad', 'bluealsa']],
        'airplay' => ['shairport-sync.service', ['shairport-sync']],
    ];
    if (!isset($services[$type])) {
        throw new InvalidArgumentException('Chỉ hỗ trợ bluetooth hoặc airplay.');
    }
    [$unit, $names] = $services[$type];
    $executables = [];
    try {
        $service = vbotRunLocalProcess(['systemctl', 'show', $unit, '--property=ExecStart', '--value'], '', 3);
        if ($service['exit'] === 0 && preg_match('~(?:^|\{\s*)path=([^\s;]+)~', $service['stdout'], $match)
            && $match[1][0] === '/' && in_array(basename($match[1]), $names, true)) {
            $executables[] = $match[1];
        }
    } catch (RuntimeException $error) {
        // Package paths also support systems where the systemd bus is unavailable.
    }

    foreach (['/usr/local/bin/', '/usr/bin/', ''] as $directory) {
        foreach ($names as $name) {
            $executables[] = $directory.$name;
        }
    }
    foreach (array_unique($executables) as $executable) {
        if ($executable[0] === '/' && !is_executable($executable)) {
            continue;
        }
        $command = [$executable, '-V'];
        if ($executable === '/opt/vbot-tx3-media/bin/bluealsad') {
            $command = array_merge(['/usr/bin/env', 'LD_LIBRARY_PATH=/opt/vbot-tx3-media/lib'], $command);
        }
        try {
            $result = vbotRunLocalProcess($command, '', 5);
            $version = trim($result['stdout']."\n".$result['stderr']);
            if ($result['exit'] === 0 && $version !== '') {
                return $version;
            }
        } catch (RuntimeException $error) {
            // Try the next installed path.
        }
    }
    throw new RuntimeException('Không lấy được phiên bản '.$type);
}
