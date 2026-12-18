<?php
declare(strict_types=1);
require __DIR__ . '/helpers.php';
panel_boot();

$f = ['ad' => ['label' => 'Ad', 'group' => 'Kişi', 'type' => 'text', 'get' => fn($r) => $r['ad'], 'default' => true],
    'oda' => ['label' => 'Oda', 'group' => 'Konaklama', 'type' => 'select', 'options' => ['single' => 'Tek', 'double' => 'Çift'], 'get' => fn($r) => $r['oda'], 'default' => true],
    'gun' => ['label' => 'Gün', 'group' => 'Kayıt', 'type' => 'date', 'get' => fn($r) => $r['gun'], 'default' => false],
    'kalan' => ['label' => 'Kalan', 'group' => 'Ödeme', 'type' => 'number', 'get' => fn($r) => $r['kalan'], 'default' => false]];
$rows = [['ad' => 'İPEK Işık', 'oda' => 'single', 'kalan' => 0, 'gun' => '2026-12-01 23:50:00'],
    ['ad' => 'Ali Can', 'oda' => 'double', 'kalan' => 2500, 'gun' => '2026-12-05 08:00:00'],
    ['ad' => '=SUM(1)', 'oda' => '', 'kalan' => 100, 'gun' => '']];
$n = fn($q) => array_column(pk_filter($rows, $f, $q), 'ad');

check('filtresiz hepsi', count($n([])) === 3);
check('Türkçe harf', $n(['f' => ['ad' => 'ipek ışık']]) === ['İPEK Işık']);
check('arama Türkçe harf', $n(['q' => 'ISIK']) === ['İPEK Işık'] || pk_fold('ISIK') === 'isik');
check('arama kelime sırası önemsiz', $n(['q' => 'can ali']) === ['Ali Can']);
check('seçim tek', $n(['f' => ['oda' => ['single']]]) === ['İPEK Işık']);
check('seçim çok', count($n(['f' => ['oda' => ['single', 'double']]])) === 2);
check('boş değer', $n(['f' => ['oda' => ['__bos']]]) === ['=SUM(1)']);
check('en az', $n(['f' => ['kalan' => ['min' => '1000']]]) === ['Ali Can']);
check('sıfır en çok', $n(['f' => ['kalan' => ['max' => '0']]]) === ['İPEK Işık']);
check('binlik yazım', $n(['f' => ['kalan' => ['min' => '2.500']]]) === ['Ali Can']);
check('tarih üst sınırı günü kapsar', $n(['f' => ['gun' => ['min' => '2026-12-01', 'max' => '2026-12-01']]]) === ['İPEK Işık']);
check('bozuk tarih yok sayılır', count($n(['f' => ['gun' => ['min' => 'dün']]])) === 3);
check('birlikte', $n(['q' => 'can', 'f' => ['oda' => ['single']]]) === []);
check('bilinmeyen alan ve bozuk biçim yok sayılır', count($n(['f' => ['yok' => 'x', 'ad' => ['a' => 'b'], 'oda' => 'single']])) === 3);
check('f dizi değilse yok sayılır', count($n(['f' => 'x', 'q' => ['a']])) === 3);
check('geçersiz seçenek yok sayılır', count($n(['f' => ['oda' => ['suite', ['x']]]])) === 3);
check('filtre metni', pk_active($f, ['f' => ['oda' => ['single']]])[0]['text'] === 'Tek');
check('filtre metni boş', pk_active($f, ['f' => ['oda' => ['__bos']]])[0]['text'] === 'Boş');
check('filtre metni tarih', pk_active($f, ['f' => ['gun' => ['min' => '2026-12-01']]])[0]['text'] === '01.12.2026 ve sonrası');
check('boş filtre etiket üretmez', pk_active($f, ['f' => ['ad' => ' ', 'kalan' => ['min' => '', 'max' => '']]]) === []);
check('varsayılan sütun', pk_columns($f, []) === ['ad', 'oda']);
check('sütun seçimi geçersizi atar', pk_columns($f, ['c' => ['kalan', 'yok']]) === ['kalan']);
check('sütun sırası alan sırası', pk_columns($f, ['c' => ['kalan', 'ad']]) === ['ad', 'kalan']);
check('sorgu yalnız f c q', pk_query(['q' => 'a', 'p' => 'csv', 'x' => 1, 'f' => ['oda' => ['single']]], ['p' => 'yazdir']) === 'q=a&f%5Boda%5D%5B0%5D=single&p=yazdir');
check('filtre çıkarma', pk_without(['q' => 'a', 'f' => ['oda' => ['single'], 'ad' => 'x']], 'oda') === ['q' => 'a', 'f' => ['ad' => 'x']]);
check('hücre seçenek adı', pk_cell($f['oda'], $rows[0]) === 'Tek');
check('hücre tarih', pk_cell($f['gun'], $rows[0]) === '01.12.2026');
check('CSV formül', pk_csv_cell('=SUM(1)') === "'=SUM(1)");
check('CSV sayı eksi kalır', pk_csv_cell(-5) === '-5');
check('CSV tırnak', pk_csv_cell('a"b') === '"a""b"');
check('CSV çıktı', pk_csv($f, ['ad', 'kalan'], [$rows[1], $rows[2]]) === "\xEF\xBB\xBFAd;Kalan\r\nAli Can;2500\r\n'=SUM(1);100\r\n");
check('Türkçe harfsiz arama', pk_fold('Çağrı Şükrü ÖĞÜT') === 'cagri sukru ogut');
finish();
