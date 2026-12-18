<?php
/* Small helpers for the panel tests: php tests/php/<name>_test.php <folder made by setup.mjs> */
error_reporting(E_ALL);
set_error_handler(function ($no, $msg, $file, $line) { throw new ErrorException($msg, 0, $no, $file, $line); });
$ROOT = rtrim($argv[1] ?? '', '/');
if (!is_file("$ROOT/api/config.php")) { fwrite(STDERR, "klasör yok: node tests/php/setup.mjs <hedef>\n"); exit(2); }
$T = ['ok' => 0, 'fail' => 0];

function check(string $name, bool $ok): void
{
    global $T;
    $T[$ok ? 'ok' : 'fail']++;
    if (!$ok) fwrite(STDOUT, "✗ $name\n");
}

function finish(): never
{
    global $T;
    echo "{$T['ok']} geçti, {$T['fail']} kaldı\n";
    exit($T['fail'] || !$T['ok'] ? 1 : 0);
}

// A valid T.C. number for the n-th test person.
function tc(int $n): string
{
    $d = array_map('intval', str_split((string) (100000000 + $n * 7919)));
    $odd = $d[0] + $d[2] + $d[4] + $d[6] + $d[8];
    $even = $d[1] + $d[3] + $d[5] + $d[7];
    $d[] = (($odd * 7 - $even) % 10 + 10) % 10;
    $d[] = array_sum($d) % 10;
    return implode('', $d);
}

function form(array $over = []): array
{
    static $n = 0;
    $n++;
    return $over + [
        'title' => 'Dr.', 'firstName' => 'Deneme', 'lastName' => "Kişi$n", 'nationality' => 'citizen', 'tckn' => tc($n), 'passport' => '',
        'birthDate' => '05.04.1985', 'email' => "kisi$n@example.com", 'phone' => '0532 000 00 00', 'profession' => 'Hekim',
        'institution' => 'Örnek Üniversitesi', 'city' => 'Ankara', 'category' => 'specialist', 'abstract' => 'no', 'abstractNo' => '',
        'stay' => 'yes', 'hotel' => 'hotel-a', 'room' => 'double', 'roommateType' => 'participant', 'companionName' => '', 'roommate' => 'Ayşe Örnek',
        'matchOk' => false, 'checkIn' => '2027-12-02', 'checkOut' => '2027-12-05', 'transfer' => 'none', 'flightNo' => '', 'flightTime' => '',
        'courses' => [], 'gala' => false, 'guests' => 0, 'invType' => 'personal', 'invName' => 'Deneme Kişi', 'invTckn' => tc($n),
        'company' => '', 'taxOffice' => '', 'taxNo' => '', 'efatura' => false, 'invAddress' => 'Örnek Mah. 1. Sok. No: 2 Ankara',
        'payer' => 'self', 'sponsorName' => '', 'kvkk' => true, 'terms' => true, 'marketing' => false,
    ];
}

// Saves one registration the way the public form does and returns its row.
function seed_reg(array $over = [], string $lang = 'tr'): array
{
    $f = form($over);
    [$clean, $err] = reg_validate($f + ['email2' => $f['email']], $lang, today());
    if ($err) { fwrite(STDERR, 'seed: ' . json_encode($err, JSON_UNESCAPED_UNICODE) . "\n"); exit(2); }
    return reg_create($clean, $lang, bin2hex(random_bytes(16)), '127.0.0.1')[0];
}

function reg_row(int $id): array { return db_one('SELECT * FROM registrations WHERE id = ?', [$id]); }

function seed_pay(int $id, int $amount, string $on = '2027-06-01', string $note = ''): int
{
    db_run('INSERT INTO payments (registration_id, paid_on, amount, note, created_by, created_at) VALUES (?, ?, ?, ?, NULL, ?)', [$id, $on, $amount, $note, now()]);
    $pid = (int) db()->lastInsertId();
    payment_sync($id);
    return $pid;
}

// ---------------------------------------------------------------- panel pages

function panel_boot(): void
{
    global $ROOT;
    require_once "$ROOT/api/lib/bootstrap.php";
    require_once "$ROOT/api/lib/bulk.php";
    require_once "$ROOT/yonetim/lib.php";
    foreach (['panel-kit', 'fields', 'pages-lists', 'pages-mail', 'pages-rooms', 'pages-people', 'pages-edit'] as $f) require_once "$ROOT/yonetim/$f.php";
    $_SESSION = ['csrf' => 'x'];
}

// Wants to share a double room and names nobody.
const LONE = ['roommateType' => 'participant', 'roommate' => '', 'matchOk' => true];

function reply_to(string $lang = 'tr'): string { return reg_txt($lang)['secretariat']['email']; }

function signed(array $m, string $lang = 'tr'): bool
{
    return str_contains($m['html'], mail_signature_html($lang)) && str_contains($m['text'], trim(mail_signature_text($lang)));
}

// Paid in full; paid in full with a companion; half paid; cancelled.
function seed_all(): array
{
    $a = seed_reg(['firstName' => 'Çağrı', 'lastName' => 'Işık', 'room' => 'single', 'roommateType' => '', 'roommate' => '', 'transfer' => 'both', 'flightNo' => 'TK2100', 'flightTime' => '10:30', 'courses' => ['course-1'], 'gala' => true, 'guests' => 1]);
    seed_pay((int) $a['id'], (int) $a['total']);
    $b = seed_reg(['firstName' => 'Şule', 'lastName' => 'Öztürk', 'roommateType' => 'companion', 'companionName' => 'Ali Öztürk', 'roommate' => '',
        'invType' => 'corporate', 'invName' => '', 'invTckn' => '', 'company' => 'Örnek A.Ş.', 'taxOffice' => 'Çankaya', 'taxNo' => '1234567890', 'efatura' => true, 'payer' => 'institution']);
    seed_pay((int) $b['id'], (int) $b['total']);
    $c = seed_reg(['firstName' => 'İrem', 'lastName' => 'Ünal', 'nationality' => 'foreign', 'tckn' => '', 'passport' => 'U1234567', 'payer' => 'sponsor', 'sponsorName' => 'Örnek İlaç'] + LONE);
    seed_pay((int) $c['id'], 1000, '2027-06-01', 'dekont 1');
    $d = seed_reg(['firstName' => 'Iptal', 'lastName' => 'Edilen', 'room' => 'single', 'roommateType' => '', 'roommate' => '', 'transfer' => 'both', 'flightNo' => 'TK1', 'flightTime' => '09:00', 'gala' => true]);
    db_run("UPDATE registrations SET status = 'cancelled' WHERE id = ?", [(int) $d['id']]);
    return [$a, $b, $c, $d];
}
