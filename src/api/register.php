<?php
// POST /api/register.php: the registration form sends its answers here as JSON.
// It checks everything again, recomputes the price, saves the record and sends the mails.
require __DIR__ . '/lib/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex');

function reply(int $code, array $body): void
{
    http_response_code($code);
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    reply(405, ['ok' => false, 'error' => 'method']);
}
if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== 0) reply(415, ['ok' => false, 'error' => 'type']);

// Only the site's own pages may post here.
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '' && strcasecmp((string) parse_url($origin, PHP_URL_HOST), (string) preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? '')) !== 0) {
    reply(403, ['ok' => false, 'error' => 'origin']);
}

$raw = file_get_contents('php://input', false, null, 0, 65537);
if ($raw === false || strlen($raw) > 65536) reply(413, ['ok' => false, 'error' => 'size']);
$in = json_decode($raw, true);
if (!is_array($in)) reply(400, ['ok' => false, 'error' => 'json']);

// Bots fill the hidden field; they get a normal-looking answer and nothing is saved.
if (trim((string) ($in['website'] ?? '')) !== '') reply(200, ['ok' => true, 'ref' => reg_cfg()['refPrefix'] . '-0000', 'total' => 0]);

try {
    if (!app_ready()) reply(503, ['ok' => false, 'error' => 'server']);
    $cfg = reg_cfg();
    $lang = ($in['lang'] ?? '') === 'en' ? 'en' : 'tr';
    if ((!empty($cfg['draft']) && empty(app_config()['acceptDraft'])) || today() > $cfg['dates']['close']) {
        reply(409, ['ok' => false, 'error' => 'closed']);
    }
    $token = (string) ($in['token'] ?? '');
    if (!preg_match('/^[A-Za-z0-9_-]{16,64}$/', $token)) reply(400, ['ok' => false, 'error' => 'token']);

    // A repeat of a registration already saved (double click, flaky network) returns it as it is.
    $seen = db_one('SELECT * FROM registrations WHERE token = ?', [$token]);
    if ($seen) reply(200, ['ok' => true, 'ref' => $seen['ref'], 'total' => (int) $seen['total']]);

    $ip = client_ip();
    $recent = db_one('SELECT COUNT(*) AS n FROM registrations WHERE ip = ? AND created_at > ?', [$ip, date('Y-m-d H:i:s', time() - 600)]);
    if ((int) $recent['n'] >= 5) reply(429, ['ok' => false, 'error' => 'rate']);

    [$clean, $errors] = reg_validate($in, $lang, today());
    if (!$errors && $clean['courses']) {
        $full = reg_full_courses($clean['courses']);
        if ($full) $errors['courses'] = reg_txt($lang)['reg']['err']['full'];
    }
    if ($errors) reply(422, ['ok' => false, 'error' => 'invalid', 'errors' => $errors]);

    [$row, $isNew] = reg_create($clean, $lang, $token, $ip);
    if ($isNew) {
        deliver($row, 'received', mail_received($row));
        deliver($row, 'notify', mail_notify($row));
        audit(null, (int) $row['id'], 'created', $lang);
    }
    reply(200, ['ok' => true, 'ref' => $row['ref'], 'total' => (int) $row['total']]);
} catch (Throwable $e) {
    error_log('gebes register: ' . $e->getMessage());
    reply(500, ['ok' => false, 'error' => 'server']);
}
