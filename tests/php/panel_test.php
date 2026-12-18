<?php
declare(strict_types=1);
require __DIR__ . '/helpers.php';
panel_boot();
[$a, $b, $c, $d] = seed_all();

$fields = panel_fields();
$labels = array_column($fields, 'label');
$old = ['Kayıt no', 'Durum', 'Kayıt tarihi', 'Unvan', 'Ad', 'Soyad', 'Uyruk', 'T.C./Pasaport', 'Doğum tarihi', 'E-posta', 'Telefon', 'Meslek', 'Kurum', 'Şehir', 'Kategori', 'Dönem', 'Bildiri',
    'Otel', 'Oda', 'Oda arkadaşı tipi', 'Eşleştirme onayı', 'Giriş', 'Çıkış', 'Transfer', 'Uçuş no', 'Kurslar', 'Gala', 'Gala misafir', 'Fatura tipi', 'Fatura ad/unvan', 'Fatura T.C./vergi no',
    'Vergi dairesi', 'e-Fatura', 'Fatura adresi', 'Ödeyen', 'Sponsor', 'Tutar', 'Ödenen', 'Son ödeme tarihi', 'Ödeme notu', 'Onay maili', 'Duyuru izni', 'İç not', 'Form dili', 'Kalan', 'Ödeme durumu'];
check('CSV başlıkları: ' . implode(', ', array_diff($old, $labels)), array_diff($old, $labels) === []);
check('alan adları tekrarsız', count($labels) === count(array_unique($labels)));
$rows = panel_rows();
check('dört kayıt', count($rows) === 4);
foreach ($rows as $r) check($r['ref'] . ' kalan = reg_balance', $r['_left'] === reg_balance($r)['left'] && $r['_pay'] === reg_balance($r)['state']);
foreach ($fields as $k => $f) foreach ($rows as $r) check("alan $k okunur", is_string(pk_cell($f, $r)));

$ids = fn(string $k) => array_reverse(array_map('intval', array_column(pk_filter($rows, $fields, panel_presets()[$k]['query']), 'id')));
$is = fn(string $k, array ...$r) => check("hazır liste '$k'", $ids($k) === array_map(fn($x) => (int) $x['id'], $r));
$is('aktif', $a, $b, $c); $is('tek', $a); $is('cift', $b, $c); $is('oda-bekleyen', $c); $is('refakatcili', $b); $is('transfer', $a); $is('gala', $a);
$is('kurs-course-1', $a); $is('kurs-course-2'); $is('eksik', $c); $is('tamam', $a, $b); $is('kurumsal', $b); $is('e-fatura', $b); $is('sponsor', $c); $is('yabanci', $c);
foreach (panel_presets() as $k => $p) check("hazır liste '$k' geçerli", pk_clean($fields, $p['query']) === $p['query']['f']);

$f = fn(array $q) => count(pk_filter($rows, $fields, ['f' => $q]));
check('doğum tarihi aralığı', $f(['dogum' => ['min' => '1985-04-05', 'max' => '1985-04-05']]) === 4 && $f(['dogum' => ['min' => '1990-01-01']]) === 0);
check('giriş tarihi', $f(['giris' => ['min' => '2027-12-02', 'max' => '2027-12-02']]) === 4);
check('ödeme notu', $f(['odeme_notu' => 'dekont']) === 1);

check('boş sorgu', list_query(['q' => '', 'f' => ['kurum' => '', 'toplam' => ['min' => '', 'max' => '']]]) === []);
check('bozuk sorgu', list_query(['q' => ['x'], 'f' => 'x', 'c' => 'x', 'p' => 'csv']) === []);
$csv = pk_csv($fields, csv_columns($fields, []), $rows);
check('CSV 5 satır', substr_count(trim($csv), "\r\n") === 4);
check('CSV içeriği', str_contains($csv, '05.04.1985') && str_contains($csv, 'Örnek A.Ş.') && str_contains($csv, '1234567890') && str_contains($csv, 'U1234567'));
$html = list_table($fields, pk_columns($fields, []), $rows);
check('tabloda ham HTML yok', !str_contains($html, '&lt;small') && str_contains($html, 'Çağrı Işık'));
$stats = array_column(panel_stats($rows), 1, 0);
check('özet', $stats['Aktif kayıt'] === 3 && $stats['Gala (kişi)'] === 2 && $stats['Kurs 1'] === 1 && $stats['Transfer'] === 1);

// Düzenleme formundan gelen cevap, değişmediyse kayıttakiyle aynıdır.
foreach ([$a, $b, $c] as $r) {
    $r = reg_row((int) $r['id']);
    $in = reg_edit_input($r);
    $_POST = array_map(fn($v) => is_bool($v) ? ($v ? '1' : '') : (is_array($v) ? $v : (string) $v), $in);
    $u = reg_update($r, edit_post($in));
    check($r['ref'] . ' değişmeden kaydedilir ' . json_encode([$u['errors'], $u['changed']]), $u['errors'] === [] && $u['changed'] === []);
}
finish();
