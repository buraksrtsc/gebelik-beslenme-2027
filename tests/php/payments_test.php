<?php
require __DIR__ . '/helpers.php';
require "$ROOT/api/lib/bootstrap.php";

// A payment typed in before the payments table existed moves over once.
$a = seed_reg();
db_run("UPDATE registrations SET status = 'paid', paid_amount = 5000, paid_at = '2027-05-04', payment_note = 'EFT' WHERE id = ?", [$a['id']]);
$plain = seed_reg();
check('eski ödeme bir kez taşınır', payments_import_legacy() === 1);
check('ikinci çağrı satır yazmaz', payments_import_legacy() === 0);
$p = db_all('SELECT * FROM payments');
check('tutar, tarih ve not korunur', count($p) === 1 && (int) $p[0]['amount'] === 5000 && $p[0]['paid_on'] === '2027-05-04' && $p[0]['note'] === 'EFT');
check('ödenmemiş kayda satır yazılmaz', (int) $p[0]['registration_id'] === (int) $a['id']);
$b = reg_balance(reg_row((int) $a['id']));
check('bakiye', $b['paid'] === 5000 && $b['due'] === (int) $a['total'] && $b['left'] === (int) $a['total'] - 5000 && $b['state'] === 'short');

db_run('DELETE FROM payments WHERE id = ?', [$p[0]['id']]);
payment_sync((int) $a['id']);
$r = reg_row((int) $a['id']);
check('silinince ödenen boşalır', $r['paid_amount'] === null && $r['paid_at'] === null && $r['status'] === 'pending');
check('silinen ödeme geri gelmez', payments_import_legacy() === 0 && !db_all('SELECT id FROM payments'));

// Date missing on an old record: the day it was entered is unknown, the registration day is used.
db_run("UPDATE registrations SET status = 'paid', paid_amount = 100, paid_at = NULL WHERE id = ?", [$plain['id']]);
payments_import_legacy();
check('tarihsiz eski ödeme kayıt gününü alır', db_one('SELECT paid_on FROM payments WHERE registration_id = ?', [$plain['id']])['paid_on'] === substr($plain['created_at'], 0, 10));

// Parts.
$c = seed_reg(['stay' => 'no', 'category' => 'specialist']);
db_run('UPDATE registrations SET total = 5000 WHERE id = ?', [$c['id']]);
$id = (int) $c['id'];
seed_pay($id, 3000, '2027-06-01');
$r = reg_row($id);
check('3000: bekliyor', $r['status'] === 'pending' && (int) $r['paid_amount'] === 3000);
check('3000: kalan 2000', reg_balance($r)['left'] === 2000);
$second = seed_pay($id, 2000, '2027-06-09');
$r = reg_row($id);
check('3000+2000: ödendi', $r['status'] === 'paid' && (int) $r['paid_amount'] === 5000 && $r['paid_at'] === '2027-06-09');
check('durum tam', reg_balance($r)['state'] === 'exact');
seed_pay($id, 1, '2027-06-10');
check('fazla ödeme', reg_balance(reg_row($id))['state'] === 'over' && reg_row($id)['status'] === 'paid');

db_run("UPDATE registrations SET status = 'confirmed', confirmed_at = ? WHERE id = ?", [now(), $id]);
db_run('DELETE FROM payments WHERE id = ?', [$second]);
payment_sync($id);
check('kesinleşen kayıt kesin kalır', reg_row($id)['status'] === 'confirmed' && (int) reg_row($id)['paid_amount'] === 3001);
db_run("UPDATE registrations SET status = 'cancelled' WHERE id = ?", [$id]);
payment_sync($id);
check('iptal kayıt iptal kalır', reg_row($id)['status'] === 'cancelled');

// A part payment keeps the course seat after the due date.
$k = seed_reg(['courses' => ['course-1']]);
$kid = (int) $k['id'];
db_run("UPDATE registrations SET created_at = '2020-01-01 10:00:00' WHERE id = ?", [$kid]);
check('ödemesiz ve süresi geçmiş: yer boşalır', (reg_course_counts()['course-1'] ?? 0) === 0);
seed_pay($kid, 500);
check('kısmi ödeme kurs yerini tutar', (reg_course_counts()['course-1'] ?? 0) === 1);

// Eski panelde bilerek 0 TL ile "Ödendi" yapılan kayıt (davetli) borçlu sayılmaz.
$z = seed_reg(['email' => 'davetli@example.com']);
$zid = (int) $z['id'];
db_run("UPDATE registrations SET status = 'paid', paid_amount = 0, paid_at = '2027-05-04' WHERE id = ?", [$zid]);
payments_import_legacy();
$b = reg_balance(reg_row($zid));
check('0 TL ödendi: kalan yok', [$b['paid'], $b['left'], $b['state']] === [0, 0, 'exact']);
check('0 TL ödendi: hatırlatma gitmez', mail_block(reg_row($zid), 'reminder') !== null);
payment_sync($zid);
check('0 TL ödendi: düzenleme durumu bozmaz', reg_row($zid)['status'] === 'paid' && reg_balance(reg_row($zid))['left'] === 0);
$pid = seed_pay($zid, 700);
check('ödeme girilince olağan hesap', reg_balance(reg_row($zid))['left'] === (int) $z['total'] - 700 && reg_row($zid)['status'] === 'pending');
db_run('DELETE FROM payments WHERE id = ?', [$pid]);
payment_sync($zid);
check('ödeme silinince borç geri gelir', reg_balance(reg_row($zid))['left'] === (int) $z['total']);
finish();
