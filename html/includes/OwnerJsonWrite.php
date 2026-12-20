<?php
// The caller holds the same .lock as Python. Never put JSON in argv or logs.
function vbotOwnerJsonWrite($path, $content)
{
    global $ssh_port, $ssh_user, $ssh_password;
    $root = dirname(__DIR__, 2);
    $allowed = [
        $root.'/Config.json',
        $root.'/stt_token_google_cloud.json',
        $root.'/tts_token_google_cloud.json',
        $root.'/resource/hass/Home_Assistant_Custom.json',
        $root.'/resource/hass/Home_Assistant.json',
    ];
    if (!in_array($path, $allowed, true) || is_link($path)
        || !function_exists('ssh2_connect') || !function_exists('posix_geteuid')
        || empty($ssh_user) || empty($ssh_port)) return false;
    $connection = @ssh2_connect('127.0.0.1', (int)$ssh_port);
    if (!$connection || !@ssh2_auth_password($connection, $ssh_user, $ssh_password)) return false;
    $writer = <<<'PY'
import fcntl, json, os, subprocess, sys, tempfile
path, size, uid = sys.argv[1:]
directory = os.path.dirname(path)
if os.geteuid() == 0 or os.path.realpath(directory) != directory or os.stat(directory).st_uid != os.geteuid() or os.path.islink(path):
    sys.exit(1)
data = sys.stdin.buffer.read(int(size))
if len(data) != int(size) or not isinstance(json.loads(data), dict):
    sys.exit(1)
if os.path.basename(path) != "Config.json":
    lock = os.open(path + ".lock", os.O_RDWR | os.O_CREAT | os.O_NOFOLLOW, 0o600)
    fcntl.flock(lock, fcntl.LOCK_EX)
fd, tmp = tempfile.mkstemp(dir=directory, prefix=".vbot-json-")
try:
    with os.fdopen(fd, "wb") as out:
        out.write(data)
        out.flush()
        os.fsync(out.fileno())
    subprocess.run(["setfacl", "-m", "u:"+uid+":r", tmp], check=True)
    os.replace(tmp, path)
    print("OK")
finally:
    if os.path.exists(tmp):
        os.unlink(tmp)
PY;
    $size = strlen($content);
    $cmd = 'timeout 15 python3 -I -c '.escapeshellarg($writer).' '.escapeshellarg($path).' '.$size.' '.posix_geteuid();
    $stream = @ssh2_exec($connection, $cmd);
    if (!$stream) return false;
    try {
        stream_set_blocking($stream, true);
        stream_set_timeout($stream, 15);
        for ($offset = 0; $offset < $size; $offset += $count) {
            $count = @fwrite($stream, substr($content, $offset, 16384));
            if (!$count) return false;
        }
        return trim((string)stream_get_contents($stream)) === 'OK';
    } finally {
        fclose($stream);
    }
}
