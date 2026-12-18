<?php
declare(strict_types=1);
require __DIR__ . '/helpers.php';
panel_boot();

// Saf hesap
$p = fn(int $id, string $room, string $in = '2027-04-01', string $out = '2027-04-03', string $comp = '', string $hotel = '') =>
    ['id' => $id, 'name' => "K$id", 'org' => 'Ü', 'room' => $room, 'companion' => $comp, 'wish' => '', 'hotel' => $hotel, 'in' => $in, 'out' => $out];
$rooms = pk_rooms([$p(1, 'single'), $p(2, 'double', comp: 'Eş'), $p(3, 'double'), $p(4, 'double'), $p(5, 'double')], [[3, 4]]);
check('4 oda', count($rooms) === 4);
check('eşleşen iki kişi tek odada', count(array_filter($rooms, fn($r) => array_column($r['guests'], 'id') === [3, 4] && $r['state'] === 'full')) === 1);
check('bekleyen oda', count(array_filter($rooms, fn($r) => $r['state'] === 'waiting')) === 1);
$n = pk_nights($rooms);
check('geceler 1 ve 2 Nisan', array_keys($n) === ['2027-04-01', '2027-04-02']);
check('gece sayıları', $n['2027-04-01'] === ['single' => 1, 'double' => 2, 'waiting' => 1, 'guests' => 6]);
$rooms = pk_rooms([$p(1, 'double', '2027-06-10', '2027-06-12'), $p(2, 'double', '2027-06-11', '2027-06-13')], [[1, 2]]);
check('oda 10–13', [$rooms[0]['in'], $rooms[0]['out']] === ['2027-06-10', '2027-06-13']);
check('gece başına kişi', array_column(pk_nights($rooms), 'guests') === [1, 2, 1]);
check('tarihsiz kayıt sayımı bozmaz', pk_nights(pk_rooms([$p(9, 'single', '', '')], [])) === []);

// Veritabanı
$a = seed_reg(['firstName' => 'Ayşe', 'lastName' => 'Yılmaz', 'roommate' => 'BERNA ışık']);
$b = seed_reg(['firstName' => 'Berna', 'lastName' => 'Işık'] + LONE);
$c = seed_reg(LONE);
$single = seed_reg(['room' => 'single', 'roommateType' => '', 'roommate' => '']);
$comp = seed_reg(['roommateType' => 'companion', 'companionName' => 'Refakatçi Kişi', 'roommate' => '']);
$off = seed_reg(LONE);
db_run("UPDATE registrations SET status = 'cancelled' WHERE id = ?", [(int) $off['id']]);
$id = fn($r) => (int) $r['id'];
$refused = function (int $x, int $y): string {
    try { pair_add($x, $y, 1); return ''; } catch (RuntimeException $e) { return $e->getMessage(); }
};
$person = panel_person(panel_rows()[0]);
check('kişi bilgisi', $person['in'] === '2027-12-02' && $person['out'] === '2027-12-05' && $person['hotel'] === reg_cfg()['hotels'][0]['name']);
$sug = pair_suggest(room_people());
check('istediği ad önerilir', $sug === [[$id($a), $id($b)]]);

check('eşleştirme', $refused($id($b), $id($a)) === '');
$row = db_one('SELECT * FROM room_pairs');
check('küçük numara önce', (int) $row['a_id'] === $id($a) && (int) $row['b_id'] === $id($b));
check('kendisiyle olmaz', $refused($id($c), $id($c)) !== '');
check('zaten eşleşmiş olmaz', $refused($id($a), $id($c)) !== '');
check('tek odalı olmaz', $refused($id($c), $id($single)) !== '');
check('refakatçili olmaz', $refused($id($c), $id($comp)) !== '');
check('iptal olmaz', $refused($id($c), $id($off)) !== '');
check('olmayan kayıt olmaz', $refused($id($c), 99999) !== '');
check('tek eşleşme var', (int) db_one('SELECT COUNT(*) AS n FROM room_pairs')['n'] === 1);

$sharing = function (int $x): string { foreach (panel_rows() as $r) if ((int) $r['id'] === $x) return panel_sharing($r); return ''; };
check('listede eşleşti görünür', $sharing($id($a)) === 'eslesti' && $sharing($id($c)) === 'bekliyor');

foreach (["UPDATE registrations SET status = 'cancelled' WHERE id = ?" => 'iptal', "UPDATE registrations SET data = REPLACE(data, '\"room\":\"double\"', '\"room\":\"single\"') WHERE id = ?" => 'tek oda', 'DELETE FROM registrations WHERE id = ?' => 'silme'] as $sql => $label) {
    $x = seed_reg(LONE); $y = seed_reg(LONE);
    pair_add($id($x), $id($y), 1);
    db_run($sql, [$id($x)]);
    pair_clean();
    check("$label sonrası diğeri bekler", $sharing($id($y)) === 'bekliyor' && !db_one('SELECT 1 AS x FROM room_pairs WHERE a_id = ?', [$id($x)]));
}
check('sağlam eşleşme kalır', $sharing($id($a)) === 'eslesti');
pair_remove($id($b));
check('ayırma', $sharing($id($a)) === 'arkadas');

$no = seed_reg(['stay' => 'no', 'hotel' => '', 'room' => '', 'roommateType' => '', 'roommate' => '', 'checkIn' => '', 'checkOut' => '']);
check('konaklama istemeyen oda listesinde yok', !isset(room_people()[$id($no)]) && $sharing($id($no)) === '');
finish();
