<?php
// GitHub webhook endpoint: a push to the `deploy` branch (built artifacts
// published by GitHub Actions) triggers deploy.sh.
// The HMAC secret lives in ~/.deploy-hook-unilife-secret — outside the
// docroot and never committed. Configure the webhook as application/json.
header('Content-Type: application/json');

$home   = '/home/nipangec';
$secret = @trim((string) @file_get_contents($home . '/.deploy-hook-unilife-secret'));
if ($secret === '') {
    http_response_code(500);
    echo '{"ok":false,"error":"secret not configured"}';
    exit;
}

$body = file_get_contents('php://input');
$sig  = $_SERVER['HTTP_X_HUB_SIGNATURE_256'] ?? '';
$want = 'sha256=' . hash_hmac('sha256', $body, $secret);
if (!hash_equals($want, $sig)) {
    http_response_code(403);
    echo '{"ok":false,"error":"bad signature"}';
    exit;
}

$event   = $_SERVER['HTTP_X_GITHUB_EVENT'] ?? '';
$payload = json_decode($body, true);
// The webhook was once configured as form-encoded — accept both shapes.
if (! is_array($payload) && str_starts_with($body, 'payload=')) {
    parse_str($body, $form);
    $payload = json_decode($form['payload'] ?? '', true);
}
$payload = is_array($payload) ? $payload : [];

// Always log what we received — the webhook spent weeks silently skipping
// every deploy because it was configured form-encoded while this file
// expected raw JSON. The ref check below is the authoritative gate.
@file_put_contents(
    $home . '/deploy-hook-unilife.log',
    date('c') . ' event=' . ($event ?: '?') . ' ref=' . ($payload['ref'] ?? '?') . "\n",
    FILE_APPEND | LOCK_EX
);

if ($event === 'ping') { echo '{"ok":true,"msg":"pong"}'; exit; }
if (($payload['ref'] ?? '') !== 'refs/heads/deploy') {
    echo '{"ok":true,"msg":"skipped"}';
    exit;
}

// Queued in the background so GitHub gets a fast 200 — concurrent pushes
// serialize on the flock inside deploy.sh. Status is in ~/deploy-hook-unilife.log
// and public/deploy-status.txt.
$repo = '/home/nipangec/unilife';
$log  = $home . '/deploy-hook-unilife.log';
@file_put_contents(
    $log,
    date('c') . ' ' . ($payload['after'] ?? '?') . " queued\n",
    FILE_APPEND | LOCK_EX
);
exec(
    'cd ' . escapeshellarg($repo)
    . ' && nohup /bin/sh deploy.sh >> ' . escapeshellarg($log) . ' 2>&1 &'
);
echo json_encode(['ok' => true, 'queued' => true, 'sha' => $payload['after'] ?? null]);
