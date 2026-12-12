<?php

function stopStartup(string $message): never
{
    fwrite(STDERR, "Wrenderr: $message. Check the original mounts and permissions before restarting.\n");
    exit(1);
}

$access = getenv('WRENDERR_ACCESS');
if (!in_array($access, ['local', 'pangolin'], true)) {
    stopStartup('Set WRENDERR_ACCESS to local (loopback only) or pangolin');
}
if ($access === 'pangolin' && (!trim((string) getenv('WRENDERR_PROXY_USER')) ||
    !preg_match('/^[a-f0-9]{64}$/D', trim((string) @file_get_contents('/config/proxy.key'))))) {
    stopStartup('Pangolin requires WRENDERR_PROXY_USER and /config/proxy.key (64 lowercase hex characters)');
}
foreach (['WRENDERR_IDLE_MINUTES', 'WRENDERR_MAX_MINUTES'] as $option) {
    $value = getenv($option);
    if ($value !== false && !filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 525600]])) {
        stopStartup("Invalid $option");
    }
}
$id = getenv('WRENDERR_INSTANCE');
if (!$id || !preg_match('/^[a-f0-9-]{36}$/D', $id)) {
    stopStartup('Invalid WRENDERR_INSTANCE');
}
$timezone = getenv('WRENDERR_TIMEZONE');
if ($timezone !== false && !in_array($timezone, DateTimeZone::listIdentifiers(), true)) {
    stopStartup('Invalid WRENDERR_TIMEZONE');
}

$mounts = array_column(array_map(fn ($line) => explode(' ', $line), file('/proc/self/mountinfo')), 4);
foreach (['config', 'database', 'files', 'media', 'branding', 'trash', 'themes', 'logs', 'backups'] as $name) {
    $dir = "/$name";
    if (!in_array($dir, $mounts, true) || @file_get_contents("$dir/.wrenderr") !== "$id:$name") {
        stopStartup("Missing or incorrect $dir mount");
    }
    $probe = "$dir/.probe-".bin2hex(random_bytes(12));
    if (!@touch($probe) || !@unlink($probe)) {
        stopStartup("Cannot write $dir as www-data");
    }
}

$db = '/database/wrenderr.sqlite';
$key = '/config/app.key';
$token = '/config/setup.token';
$fresh = '/config/.fresh';

if (file_exists($fresh)) {
    if (file_get_contents($fresh) !== $id || count(scandir('/database')) !== 3 ||
        array_diff(scandir('/config'), ['.', '..', '.fresh', '.wrenderr', 'proxy.key'])) {
        stopStartup('Unexpected files on fresh configuration or database mount');
    }
    if (!unlink($fresh)) {
        stopStartup('Cannot claim first startup');
    }
    foreach ([$key => 'base64:'.base64_encode(random_bytes(32)), $token => bin2hex(random_bytes(32)), $db => ''] as $path => $value) {
        $handle = fopen($path, 'x');
        if (!$handle || fwrite($handle, $value) !== strlen($value) || !fclose($handle)) {
            stopStartup("Cannot initialize $path");
        }
    }
} else {
    foreach ([$db, $key] as $path) {
        if (!is_file($path) || is_link($path) || !filesize($path) || !is_readable($path) || !is_writable($path)) {
            stopStartup("Missing or inaccessible $path");
        }
    }
    try {
        $pdo = new PDO('sqlite:'.$db);
        $identity = $pdo->query('SELECT fingerprint FROM installation WHERE id = 1')->fetchColumn();
        if ($identity !== hash_file('sha256', $key) || $pdo->query('PRAGMA quick_check')->fetchColumn() !== 'ok') {
            stopStartup('Damaged database or mismatched application key');
        }
    } catch (Throwable) {
        stopStartup('Unable to verify existing database');
    }
}
