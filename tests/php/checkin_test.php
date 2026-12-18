<?php
declare(strict_types=1);
require __DIR__ . '/helpers.php';
panel_boot();

$a = seed_reg(LONE);
$b = seed_reg(['roommateType' => 'companion', 'companionName' => 'Ali Öztürk', 'roommate' => '']);
$off = seed_reg(LONE);
db_run("UPDATE registrations SET status = 'cancelled' WHERE id = ?", [(int) $off['id']]);
[$ia, $ib] = [(int) $a['id'], (int) $b['id']];
$sum = function (): array { $g = guest_list(panel_rows()); return [count($g), count(array_filter($g, fn($x) => $x['at'] !== ''))]; };
check('refakatçi dahil 3 kişi, iptal yok', $sum() === [3, 0]);
check('refakatçi adı', array_column(panel_people(panel_rows()[1]), 'person') === ['self', 'companion']);
checkin_set($ia, 'self', true, 1);
db_run("UPDATE checkins SET at = '2027-04-01 09:00:00'");
checkin_set($ia, 'self', true, 1);
$r = db_all('SELECT * FROM checkins');
check('iki kez işaretleme tek satır, ilk saat korunur', count($r) === 1 && $r[0]['at'] === '2027-04-01 09:00:00');
checkin_set($ib, 'companion', true, 1);
check('refakatçi ayrı', $sum() === [3, 2]);
$f = panel_fields();
$ids = fn(string $v) => array_map(fn($x) => (int) $x['id'], pk_filter(panel_rows(), $f, ['f' => ['geldi' => [$v], 'durum' => ['pending']]]));
check('filtre: geldi', $ids('1') === [$ia]);
check('filtre: gelmedi', $ids('0') === [$ib]);
checkin_set($ia, 'self', false, 1);
check('geri alma', $sum() === [3, 1]);
foreach ([[$ib, 'baska'], [$ia, 'companion'], [(int) $off['id'], 'self'], [9999, 'self']] as [$i, $p]) {
    $threw = false;
    try { checkin_set($i, $p, true, 1); } catch (RuntimeException) { $threw = true; }
    check("geçersiz kişi işaretlenmez ($i $p)", $threw);
}
check('ad boyu sınıfları', [badge_class(str_repeat('a', 22)), badge_class(str_repeat('ş', 23)), badge_class(str_repeat('ş', 33))] === ['', 'uzun', 'cok-uzun']);
finish();
