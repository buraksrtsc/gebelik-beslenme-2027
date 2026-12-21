<?php
// CRM özet ucu: toplamlar ve bilet denetimi.
declare(strict_types=1);
require __DIR__ . '/helpers.php';
$root = $ROOT;
panel_boot();
seed_all();

$rows = array_values(array_filter(panel_rows(), fn($r) => !panel_off($r)));
$s = panel_summary(panel_rows());
check('iptal ayrı sayılır', $s['registrations'] === count($rows) && $s['cancelled'] === count(panel_rows()) - count($rows) && $s['cancelled'] > 0);
check('toplamlar satırlarla aynı', $s['paid'] === array_sum(array_column($rows, '_paid')) && $s['due'] === array_sum(array_column($rows, '_due')) && $s['paid'] > 0);
$over = panel_summary([['status' => 'paid', '_paid' => 150, '_due' => 100, '_left' => -50, '_pay' => 'over'], ['status' => 'pending', '_paid' => 0, '_due' => 100, '_left' => 100, '_pay' => 'none'],
    ['status' => 'cancelled', '_paid' => 70, '_due' => 100, '_left' => 30, '_pay' => 'short']]);
check('fazla ödeme borçtan düşülmez, iptal toplamda yok', [$over['paid'], $over['due'], $over['left'], $over['paidCount'], $over['registrations'], $over['cancelled']] === [150, 200, 100, 1, 2, 1]);
check('kayıt yokken', panel_summary([])['left'] === 0);

// Uç: CRM'in anahtarı yerine denemede üretilen anahtar kullanılır.
$pair = sodium_crypto_sign_keypair();
$public = sodium_crypto_sign_publickey($pair);
$kid = substr(hash('sha256', $public), 0, 16);
is_dir("$root/api/data") || mkdir("$root/api/data");
file_put_contents("$root/api/data/crm-sso-key.json", json_encode(['publicKey' => base64_encode($public)]));
$b64 = fn(string $x) => rtrim(strtr(base64_encode($x), '+/', '-_'), '=');
$ticket = function (array $over = []) use ($pair, $kid, $b64): string {
    $p = "v1.$kid." . $b64(json_encode($over + ['iss' => 'simple-crm-summary', 'aud' => 'gebes2027', 'iat' => time(), 'exp' => time() + 60, 'jti' => bin2hex(random_bytes(12))]));
    return $p . '.' . $b64(sodium_crypto_sign_detached($p, sodium_crypto_sign_secretkey($pair)));
};
$call = function (string $token) use ($root): array {
    $code = 'register_shutdown_function(function () { fwrite(STDERR, (string) http_response_code()); }); $_SERVER["HTTP_AUTHORIZATION"] = $argv[1]; require $argv[2];';
    $p = proc_open([PHP_BINARY, '-r', $code, '--', $token === '' ? '' : "Bearer $token", "$root/yonetim/ozet.php"], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $io);
    $out = [stream_get_contents($io[1]), stream_get_contents($io[2])];
    proc_close($p);
    return $out;
};
$t = $ticket();
[$body] = $call($t);
$json = json_decode($body, true);
check('geçerli bilet: ' . $body, is_array($json) && array_keys($json) === ['v', 'registrations', 'cancelled', 'paid', 'due', 'left', 'currency', 'paidCount', 'updatedAt']);
check('sayılar', ($json['registrations'] ?? null) === $s['registrations'] && (int) ($json['left'] ?? -1) === $s['left'] && ($json['currency'] ?? '') === 'TRY');
check('kişi bilgisi yok', !str_contains($body, '@') && !str_contains($body, (string) $rows[0]['ref']) && !str_contains($body, $rows[0]['last_name']));
foreach (['biletsiz' => '', 'ikinci kullanım' => $t, 'giriş bileti' => $ticket(['iss' => 'simple-crm']), 'başka panel' => $ticket(['aud' => 'seas']), 'süresi geçmiş' => $ticket(['iat' => time() - 300, 'exp' => time() - 240])] as $name => $bad) {
    check("$name: 403, gövde boş", $call($bad) === ['', '403']);
}

// Panel hiç açılmadan istenen özet, eski ödemeleri de sayar.
$old = seed_reg(['email' => 'eski@example.com']);
db_run("UPDATE registrations SET status = 'paid', paid_amount = 4000, paid_at = '2027-05-04' WHERE id = ?", [(int) $old['id']]);
$free = seed_reg(['email' => 'davetli@example.com']);
db_run("UPDATE registrations SET status = 'paid', paid_amount = 0 WHERE id = ?", [(int) $free['id']]);
$j2 = json_decode($call($ticket())[0], true);
check('özet eski ödemeyi sayar', (int) ($j2['paid'] ?? 0) === (int) ($json['paid'] ?? 0) + 4000);
check('0 TL ödendi borçta yok, ödemesi tamam', (int) $j2['left'] === (int) $json['left'] + (int) $old['total'] - 4000 && $j2['paidCount'] === $json['paidCount'] + 1);
$row = array_values(array_filter(panel_rows(), fn($r) => (int) $r['id'] === (int) $free['id']))[0];
check('listede de kalan 0', $row['_left'] === 0 && $row['_pay'] === reg_balance($row)['state']);
finish();
