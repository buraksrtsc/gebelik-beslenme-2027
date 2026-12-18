<?php
require __DIR__ . '/helpers.php';
require "$ROOT/api/lib/bootstrap.php";

$r = seed_reg(['marketing' => true]);
$id = (int) $r['id'];
$cfg = reg_cfg();
// Registered in the early period; the edit happens later and must keep that day's prices.
db_run("UPDATE registrations SET created_at = '2027-09-15 10:00:00' WHERE id = ?", [$id]);
$r = reg_row($id);
$in = reg_edit_input($r);
check('form değerleri kayıttan gelir', $in['firstName'] === 'Deneme' && $in['room'] === 'double' && $in['checkIn'] === '2027-12-02');

$res = reg_update($r, ['phone' => '0533 111 22 33'] + $in);
check('e-posta tekrarı istenmez', $res['errors'] === []);
check('telefon değişir', reg_row($id)['phone'] === '0533 111 22 33' && $res['changed'] === ['phone']);
check('toplam aynı kalır', (int) reg_row($id)['total'] === (int) $r['total'] && !$res['repriced']);

$r = reg_row($id);
$res = reg_update($r, ['room' => 'single'] + reg_edit_input($r));
$want = compute_price($cfg, reg_selection($res['clean']), '2027-09-15');
$now = reg_row($id);
check('oda değişince yeni toplam', $res['repriced'] && (int) $now['total'] === $want['total'] && $want['total'] !== (int) $r['total']);
check('erken dönem fiyatı korunur', reg_data($now)['price']['period'] === 'early' && $want['period'] === 'early');
check('eski ve yeni toplam döner', $res['old'] === (int) $r['total'] && $res['new'] === $want['total']);
check('değişenler', $res['changed'] === ['room', 'roommateType', 'roommate', 'total']);
$i = reg_data($now)['input'];
check('onaylar korunur', $i['kvkk'] === true && $i['terms'] === true && $i['marketing'] === true);

// Reprice moves the payment status too.
seed_pay($id, $want['total']);
check('tam ödendi', reg_row($id)['status'] === 'paid');
$res = reg_update(reg_row($id), ['gala' => '1', 'guests' => '1'] + reg_edit_input(reg_row($id)));
check('toplam artınca yeniden bekliyor', $res['errors'] === [] && reg_row($id)['status'] === 'pending' && reg_balance(reg_row($id))['state'] === 'short');

// Other people's e-mail and ID number are refused, even from a cancelled registration's own row.
$o = seed_reg();
$res = reg_update(reg_row($id), ['email' => strtoupper($o['email'])] + reg_edit_input(reg_row($id)));
check('başkasının e-postası reddedilir', isset($res['errors']['email']) && reg_row($id)['email'] === $r['email']);
$res = reg_update(reg_row($id), ['tckn' => $o['id_no']] + reg_edit_input(reg_row($id)));
check('başkasının T.C. numarası reddedilir', isset($res['errors']['tckn']));
db_run("UPDATE registrations SET status = 'cancelled' WHERE id = ?", [$o['id']]);
$res = reg_update(reg_row($id), ['email' => $o['email']] + reg_edit_input(reg_row($id)));
check('iptal kaydın e-postası kullanılabilir', $res['errors'] === []);

$res = reg_update(reg_row($id), ['phone' => '1', 'lastName' => ''] + reg_edit_input(reg_row($id)));
check('geçersiz alanlar', isset($res['errors']['phone'], $res['errors']['lastName']));

// Course seats: a full course can stay, but not be added.
$x = seed_reg(['courses' => ['course-1']]);
$y = seed_reg();
$cap = (int) $cfg['extras']['courses'][0]['capacity'];
for ($n = 1; $n < $cap; $n++) db_run('INSERT INTO registrations (token, lang, status, first_name, last_name, email, phone, category, total, data, ip, created_at, updated_at)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', ["dolu$n", 'tr', 'paid', 'A', 'B', "d$n@example.com", '1', 'student', 0, '{"input":{"courses":["course-1"]}}', '1', now(), now()]);
$res = reg_update($y, ['courses' => ['course-1']] + reg_edit_input($y));
check('dolu kurs eklenemez', isset($res['errors']['courses']));
$res = reg_update($x, ['city' => 'İzmir'] + reg_edit_input($x));
check('mevcut kurs yeri korunur', $res['errors'] === [] && reg_data(reg_row((int) $x['id']))['input']['courses'] === ['course-1']);
check('ana listedeki olmayan alan değişikliği', $res['changed'] === ['city']);

// A participant waiting to be matched has matchOk and no name.
$m = seed_reg(['roommate' => '', 'matchOk' => true]);
$res = reg_update($m, ['city' => 'Bursa'] + reg_edit_input($m));
check('eşleşme bekleyen düzenlenir', $res['errors'] === []);
// The office may clear a roommate's name: the person goes back to being matched.
$res = reg_update($r2 = seed_reg(), ['roommate' => ''] + reg_edit_input($r2));
check('oda arkadaşı silinebilir', $res['errors'] === [] && reg_data(reg_row((int) $r2['id']))['input']['matchOk'] === true);
finish();
