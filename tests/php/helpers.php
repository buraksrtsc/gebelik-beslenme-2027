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
