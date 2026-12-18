<?php
declare(strict_types=1);
require __DIR__ . '/helpers.php';
panel_boot();

$logs = fn(string $kind) => (int) db_one('SELECT COUNT(*) AS n FROM mail_log WHERE kind = ? AND ok = 1', [$kind])['n'];
$rows = [];
for ($i = 0; $i < 12; $i++) $rows[] = seed_reg(['email' => "toplu$i@example.com"]);
$paid = seed_reg(['email' => 'odedi@example.com']);
seed_pay((int) $paid['id'], (int) reg_balance($paid)['due']);
$paid = reg_row((int) $paid['id']);
$off = seed_reg(['email' => 'iptal@example.com']);
db_run("UPDATE registrations SET status = 'cancelled' WHERE id = ?", [(int) $off['id']]);
$off['status'] = 'cancelled';

$plan = bulk_plan([...$rows, $paid, $off], 'reminder');
check('12 uygun, 2 atlanan', count($plan['ok']) === 12 && count($plan['skip']) === 2);
check('atlananın nedeni var', $plan['skip'][0]['why'] !== '' && $plan['skip'][0]['row']['email'] === 'odedi@example.com');

$ids = array_map(fn($r) => (int) $r['id'], $rows);
$job = bulk_create('reminder', [...$ids, $ids[0]], [], 1);
$a = bulk_run($job); check('ilk 10', [$a['sent'], $a['left']] === [10, 2]);
$a = bulk_run($job); check('kalan 2', [$a['sent'], $a['left']] === [2, 0]);
$a = bulk_run($job); check('üçüncü çağrı boş', [$a['sent'], $a['left']] === [0, 0]);
check('kişi başı 1 mail', $logs('reminder') === 12 && (int) db_one('SELECT COUNT(DISTINCT recipient) AS n FROM mail_log')['n'] === 12);
check('aynı gün ikinci hatırlatma planlanmaz', count(bulk_plan($rows, 'reminder')['ok']) === 0);

$job = bulk_create('announce', array_slice($ids, 0, 3), ['subject' => 'Program', 'text' => 'Merhaba {ad}'], 1);
db_run("UPDATE mail_job_items SET state = 'sending' WHERE job_id = ? AND registration_id = ?", [$job, $ids[0]]);
db_run("UPDATE registrations SET status = 'cancelled' WHERE id = ?", [$ids[1]]);
$a = bulk_run($job);
check('sending yeniden gönderilmez, iptal atlanır', [$a['sent'], $a['skipped'], $a['left']] === [1, 1, 0] && $logs('announce') === 1);
$s = bulk_status($job);
check('durum sayıları', [$s['sent'], $s['skipped'], $s['sending'], $s['pending'], $s['failed']] === [1, 1, 1, 0, 0]);

foreach ([['', 'x'], ['x', ' ']] as [$k, $m]) {
    $n = (int) db_one('SELECT COUNT(*) AS n FROM mail_jobs')['n'];
    $threw = false;
    try { bulk_create('announce', $ids, ['subject' => $k, 'text' => $m], 1); } catch (InvalidArgumentException) { $threw = true; }
    check('boş konu/metin iş açmaz', $threw && (int) db_one('SELECT COUNT(*) AS n FROM mail_jobs')['n'] === $n);
}
foreach (['xyz', 'received'] as $kind) {
    $threw = false;
    try { bulk_create($kind, $ids, [], 1); } catch (InvalidArgumentException) { $threw = true; }
    check("$kind toplu gönderilmez", $threw);
}
$threw = false;
try { bulk_create('reminder', [], [], 1); } catch (InvalidArgumentException) { $threw = true; }
check('kimse yoksa iş açılmaz', $threw);

// İki iş aynı kişiye aynı ödeme mailini iki kez atmaz
$j1 = bulk_create(MAIL_PAID_KIND, [(int) $paid['id']], [], 1);
$j2 = bulk_create(MAIL_PAID_KIND, [(int) $paid['id']], [], 1);
bulk_run($j1); bulk_run($j2);
check('ödeme maili iki işte bir kez', $logs(MAIL_PAID_KIND) === 1);

// Silinen kayıt, gönderilemeyenler
$gone = seed_reg([]);
$job = bulk_create('reminder', [(int) $gone['id']], [], 1);
db_run('DELETE FROM registrations WHERE id = ?', [(int) $gone['id']]);
check('silinen kayıt atlanır', bulk_run($job)['skipped'] === 1);
db_run("UPDATE mail_job_items SET state = 'failed' WHERE job_id = ?", [$j1]);
bulk_retry($j1);
check('yeniden dene sıraya alır', bulk_status($j1)['pending'] === 1);
finish();
