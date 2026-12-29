<?php
/**
 * Panelde gösterilen, süzülen, yazdırılan ve CSV'ye giden alanlar buradan gelir.
 * Kayıt formuna yeni bir soru eklenirse burada bir satır eklemek yeter.
 */
declare(strict_types=1);
defined('GEBES') || defined('FK_APP') || exit;

function panel_events(): array
{
    $s = reg_txt('tr')['site'];
    return ['title' => $s['short'], 'dates' => $s['dates'] . ' · ' . $s['city'], 'file' => strtolower(reg_cfg()['refPrefix'])];
}

/** Bütün kayıtlar; form cevapları, ödeme, oda eşi ve giriş bilgisi satıra eklenmiş olarak. */
function panel_rows(): array
{
    $rows = db_all('SELECT r.*, COALESCE(p.paid, 0) AS paid_sum FROM ' . REG_FROM . ' ORDER BY r.id DESC');
    $name = $mate = $here = [];
    foreach ($rows as &$r) {
        $d = reg_data($r);
        $r['_in'] = $d['input'];
        $r['_price'] = $d['price'];
        $name[(int) $r['id']] = panel_name($r);
    }
    unset($r);
    foreach (db_all('SELECT a_id, b_id FROM room_pairs') as $p) {
        $mate[(int) $p['a_id']] = $name[(int) $p['b_id']] ?? '';
        $mate[(int) $p['b_id']] = $name[(int) $p['a_id']] ?? '';
    }
    foreach (db_all('SELECT registration_id, person, at FROM checkins') as $c) $here[(int) $c['registration_id']][$c['person']] = $c['at'];
    $notes = [];
    foreach (db_all("SELECT registration_id, note FROM payments WHERE note <> '' ORDER BY paid_on, id") as $p) $notes[(int) $p['registration_id']][] = $p['note'];
    foreach ($rows as &$r) {
        $id = (int) $r['id'];
        $r['_paid'] = (int) $r['paid_sum'];
        $r['_due'] = (int) $r['total'];
        $r['_left'] = $r['_due'] - $r['_paid'];
        $r['_pay'] = pay_state($r['_paid'], $r['_due']);
        if (reg_waived($r, $r['_paid'])) [$r['_left'], $r['_pay']] = [0, 'exact'];
        $r['_mate'] = $mate[$id] ?? '';
        $r['_here'] = $here[$id] ?? [];
        $r['_notes'] = implode(' · ', $notes[$id] ?? []);
    }
    return $rows;
}

function panel_off(array $r): bool
{
    return $r['status'] === 'cancelled';
}

function panel_in(array $r, string $key)
{
    return ($r['_in'] ?? reg_data($r)['input'])[$key] ?? '';
}

function panel_name(array $r): string
{
    return trim(panel_in($r, 'title') . ' ' . $r['first_name'] . ' ' . $r['last_name']);
}

function panel_stays(array $r): bool
{
    return panel_in($r, 'stay') === 'yes';
}

/** Çift kişilik odada yer paylaşımının durumu. */
function panel_sharing(array $r): string
{
    if (!panel_stays($r)) return '';
    if (panel_in($r, 'room') !== 'double') return 'tek';
    if (panel_in($r, 'companionName') !== '') return 'refakatci';
    if ($r['_mate'] !== '') return 'eslesti';
    return panel_in($r, 'roommate') !== '' ? 'arkadas' : 'bekliyor';
}

function panel_fields(): array
{
    $tr = reg_txt('tr')['reg'];
    $en = reg_txt('en')['reg'];
    $col = fn(string $c) => fn(array $r) => $r[$c] ?? '';
    $in = fn(string $k) => fn(array $r) => panel_in($r, $k);
    $travel = fn(string $k) => function (array $r) use ($k) { $v = reg_travel($r['_in'] ?? reg_data($r)['input'])[$k] ?? null; return $v === null ? '' : ($v === '' ? 'Bekleniyor' : $v); };
    $yes = fn(string $k) => fn(array $r) => !empty(panel_in($r, $k)) ? '1' : '0';
    $stay = fn(string $k) => fn(array $r) => panel_stays($r) ? panel_in($r, $k) : '';
    $corp = fn(string $k) => fn(array $r) => panel_in($r, 'invType') === 'corporate' ? panel_in($r, $k) : '';
    $same = fn(array $a, array $b) => array_combine($l = array_values(array_unique(array_merge($a, $b))), $l);
    $evet = ['1' => 'Evet', '0' => 'Hayır'];
    $foreign = fn(array $r) => panel_in($r, 'nationality') === 'foreign';
    return [
        'no' => ['label' => 'Kayıt no', 'group' => 'Kayıt', 'type' => 'text', 'get' => $col('ref'), 'tight' => true, 'default' => true, 'link' => true],
        'durum' => ['label' => 'Durum', 'group' => 'Kayıt', 'type' => 'select', 'options' => STATUS_LABEL, 'get' => $col('status'), 'default' => true, 'html' => fn(array $r) => status_badge($r['status'])],
        'kayit_tarihi' => ['label' => 'Kayıt tarihi', 'group' => 'Kayıt', 'type' => 'date', 'time' => true, 'get' => $col('created_at'), 'tight' => true],
        'dil' => ['label' => 'Form dili', 'group' => 'Kayıt', 'type' => 'select', 'options' => ['tr' => 'Türkçe', 'en' => 'İngilizce'], 'get' => $col('lang')],

        'ad_soyad' => ['label' => 'Ad soyad', 'group' => 'Kişi', 'type' => 'text', 'get' => 'panel_name', 'default' => true, 'link' => true, 'csv' => false, 'small' => $col('email')],
        'unvan' => ['label' => 'Unvan', 'group' => 'Kişi', 'type' => 'select', 'options' => $same($tr['personal']['titles'], $en['personal']['titles']), 'get' => $in('title')],
        'ad' => ['label' => 'Ad', 'group' => 'Kişi', 'type' => 'text', 'get' => $col('first_name')],
        'soyad' => ['label' => 'Soyad', 'group' => 'Kişi', 'type' => 'text', 'get' => $col('last_name')],
        'uyruk' => ['label' => 'Uyruk', 'group' => 'Kişi', 'type' => 'select', 'options' => ['citizen' => 'T.C.', 'foreign' => 'Yabancı'], 'get' => $in('nationality')],
        'kimlik' => ['label' => 'T.C./Pasaport', 'group' => 'Kişi', 'type' => 'text', 'get' => fn(array $r) => $foreign($r) ? panel_in($r, 'passport') : panel_in($r, 'tckn'), 'tight' => true],
        'dogum' => ['label' => 'Doğum tarihi', 'group' => 'Kişi', 'type' => 'date', 'get' => fn(array $r) => preg_match('/^(\d\d)\.(\d\d)\.(\d{4})$/', (string) panel_in($r, 'birthDate'), $m) ? "$m[3]-$m[2]-$m[1]" : '', 'tight' => true],
        'eposta' => ['label' => 'E-posta', 'group' => 'Kişi', 'type' => 'text', 'get' => $col('email')],
        'telefon' => ['label' => 'Telefon', 'group' => 'Kişi', 'type' => 'text', 'get' => $col('phone'), 'tight' => true],
        'meslek' => ['label' => 'Meslek', 'group' => 'Kişi', 'type' => 'select', 'options' => $same($tr['personal']['professions'], $en['personal']['professions']), 'get' => $in('profession')],
        'kurum' => ['label' => 'Kurum', 'group' => 'Kişi', 'type' => 'text', 'get' => $in('institution')],
        'sehir' => ['label' => 'Şehir', 'group' => 'Kişi', 'type' => 'text', 'get' => $in('city')],

        'kategori' => ['label' => 'Kategori', 'group' => 'Kongre', 'type' => 'select', 'options' => $tr['congress']['categories'], 'get' => $col('category'), 'default' => true],
        'donem' => ['label' => 'Dönem', 'group' => 'Kongre', 'type' => 'select', 'options' => ['early' => 'Erken', 'regular' => 'Normal'], 'get' => fn(array $r) => ($r['_price']['period'] ?? '') === 'early' ? 'early' : 'regular'],
        'bildiri' => ['label' => 'Bildiri', 'group' => 'Kongre', 'type' => 'select', 'options' => ['yes' => 'Evet', 'no' => 'Hayır'], 'get' => fn(array $r) => panel_in($r, 'abstract') === 'yes' ? 'yes' : 'no'],
        'bildiri_no' => ['label' => 'Bildiri no', 'group' => 'Kongre', 'type' => 'text', 'get' => $in('abstractNo')],

        'konaklama' => ['label' => 'Konaklama', 'group' => 'Konaklama', 'type' => 'select', 'options' => ['yes' => 'Var', 'no' => 'Yok'], 'get' => fn(array $r) => panel_stays($r) ? 'yes' : 'no'],
        'otel' => ['label' => 'Otel', 'group' => 'Konaklama', 'type' => 'select', 'options' => array_column(reg_cfg()['hotels'], 'name', 'id'), 'get' => $stay('hotel')],
        'oda' => ['label' => 'Oda', 'group' => 'Konaklama', 'type' => 'select', 'options' => ['single' => 'Tek', 'double' => 'Çift'], 'get' => $stay('room'), 'default' => true,
            'small' => function (array $r) {
                if (!panel_stays($r) || panel_in($r, 'room') !== 'double') return '';
                if (panel_in($r, 'companionName') !== '') return 'Refakatçi: ' . panel_in($r, 'companionName');
                if ($r['_mate'] !== '') return 'Aynı odada: ' . $r['_mate'];
                return panel_in($r, 'roommate') !== '' ? 'İstediği: ' . panel_in($r, 'roommate') : '';
            }],
        'oda_durumu' => ['label' => 'Oda paylaşımı', 'group' => 'Konaklama', 'type' => 'select', 'csv' => false, 'get' => 'panel_sharing',
            'options' => ['tek' => 'Tek kalıyor', 'refakatci' => 'Refakatçisiyle', 'eslesti' => 'Oda eşi belli', 'arkadas' => 'İstediği kişi var, eşleşmedi', 'bekliyor' => 'Oda eşi bekliyor']],
        'oda_esi' => ['label' => 'Oda eşi', 'group' => 'Konaklama', 'type' => 'text', 'csv' => false, 'get' => $col('_mate')],
        'arkadas_tipi' => ['label' => 'Oda arkadaşı tipi', 'group' => 'Konaklama', 'type' => 'select', 'options' => ['participant' => 'Katılımcı', 'companion' => 'Refakatçi'], 'get' => $stay('roommateType')],
        'refakatci' => ['label' => 'Refakatçi adı', 'group' => 'Konaklama', 'type' => 'text', 'get' => $stay('companionName')],
        'arkadas' => ['label' => 'İstediği oda arkadaşı', 'group' => 'Konaklama', 'type' => 'text', 'get' => $stay('roommate')],
        'eslestirme' => ['label' => 'Eşleştirme onayı', 'group' => 'Konaklama', 'type' => 'select', 'options' => $evet, 'get' => fn(array $r) => panel_stays($r) ? $yes('matchOk')($r) : ''],
        'giris' => ['label' => 'Giriş', 'group' => 'Konaklama', 'type' => 'date', 'get' => $stay('checkIn'), 'tight' => true],
        'cikis' => ['label' => 'Çıkış', 'group' => 'Konaklama', 'type' => 'date', 'get' => $stay('checkOut'), 'tight' => true],

        'transfer' => ['label' => 'Transfer', 'group' => 'Transfer ve ekler', 'type' => 'select', 'options' => ['none' => 'İstemiyor', 'arrival' => 'Yalnız geliş', 'departure' => 'Yalnız dönüş', 'both' => 'Geliş ve dönüş'], 'get' => fn(array $r) => panel_in($r, 'transfer') ?: 'none', 'default' => true,
            'show' => fn(array $r) => ['arrival' => 'Geliş', 'departure' => 'Dönüş', 'both' => 'Geliş ve dönüş'][panel_in($r, 'transfer')] ?? ''],
        'ucus' => ['label' => 'Uçuş no', 'group' => 'Transfer ve ekler', 'type' => 'text', 'get' => $travel('flightNo'), 'tight' => true],
        'gelis_saati' => ['label' => 'Geliş saati', 'group' => 'Transfer ve ekler', 'type' => 'text', 'get' => $travel('arrivalTime'), 'tight' => true],
        'hareket_saati' => ['label' => 'Hareket saati', 'group' => 'Transfer ve ekler', 'type' => 'text', 'get' => $travel('departureTime'), 'tight' => true],
        'ucus_saati' => ['label' => 'Uçuş saati (eski kayıt)', 'group' => 'Transfer ve ekler', 'type' => 'text', 'get' => $in('flightTime'), 'tight' => true],
        'kurs' => ['label' => 'Kurslar', 'group' => 'Transfer ve ekler', 'type' => 'select', 'options' => $tr['extras']['courseNames'], 'get' => fn(array $r) => (array) (panel_in($r, 'courses') ?: [])],
        'gala' => ['label' => 'Gala', 'group' => 'Transfer ve ekler', 'type' => 'select', 'options' => $evet, 'get' => $yes('gala')],
        'gala_misafir' => ['label' => 'Gala misafir', 'group' => 'Transfer ve ekler', 'type' => 'number', 'get' => fn(array $r) => !empty(panel_in($r, 'gala')) ? (int) panel_in($r, 'guests') : '', 'unit' => 'kişi'],

        'fatura_tipi' => ['label' => 'Fatura tipi', 'group' => 'Fatura', 'type' => 'select', 'options' => ['personal' => 'Bireysel', 'corporate' => 'Kurumsal'], 'get' => fn(array $r) => panel_in($r, 'invType') === 'corporate' ? 'corporate' : 'personal'],
        'fatura_ad' => ['label' => 'Fatura ad/unvan', 'group' => 'Fatura', 'type' => 'text', 'get' => fn(array $r) => panel_in($r, panel_in($r, 'invType') === 'corporate' ? 'company' : 'invName')],
        'fatura_no' => ['label' => 'Fatura T.C./vergi no', 'group' => 'Fatura', 'type' => 'text', 'get' => fn(array $r) => panel_in($r, panel_in($r, 'invType') === 'corporate' ? 'taxNo' : 'invTckn'), 'tight' => true],
        'vergi_dairesi' => ['label' => 'Vergi dairesi', 'group' => 'Fatura', 'type' => 'text', 'get' => $corp('taxOffice')],
        'efatura' => ['label' => 'e-Fatura', 'group' => 'Fatura', 'type' => 'select', 'options' => $evet, 'get' => fn(array $r) => panel_in($r, 'invType') === 'corporate' ? $yes('efatura')($r) : ''],
        'fatura_adres' => ['label' => 'Fatura adresi', 'group' => 'Fatura', 'type' => 'text', 'get' => $in('invAddress')],
        'odeyen' => ['label' => 'Ödeyen', 'group' => 'Fatura', 'type' => 'select', 'options' => $tr['invoice']['payers'], 'get' => fn(array $r) => panel_in($r, 'payer') ?: 'self'],
        'sponsor' => ['label' => 'Sponsor', 'group' => 'Fatura', 'type' => 'text', 'get' => $in('sponsorName')],

        'toplam' => ['label' => 'Tutar', 'head' => 'Ödenecek', 'group' => 'Ödeme', 'type' => 'number', 'get' => $col('_due'), 'unit' => 'TL', 'default' => true],
        'odenen' => ['label' => 'Ödenen', 'group' => 'Ödeme', 'type' => 'number', 'get' => $col('_paid'), 'unit' => 'TL', 'default' => true],
        'kalan' => ['label' => 'Kalan', 'group' => 'Ödeme', 'type' => 'number', 'get' => $col('_left'), 'unit' => 'TL', 'default' => true],
        'odeme' => ['label' => 'Ödeme durumu', 'head' => 'Ödeme', 'group' => 'Ödeme', 'type' => 'select', 'options' => PAY_LABEL, 'get' => $col('_pay'), 'default' => true, 'html' => fn(array $r) => panel_off($r) ? '–' : pay_badge($r['_pay'])],
        'odeme_tarihi' => ['label' => 'Son ödeme tarihi', 'group' => 'Ödeme', 'type' => 'date', 'get' => $col('paid_at'), 'tight' => true],
        'odeme_notu' => ['label' => 'Ödeme notu', 'group' => 'Ödeme', 'type' => 'text', 'get' => $col('_notes')],
        'onay_maili' => ['label' => 'Onay maili', 'group' => 'Ödeme', 'type' => 'date', 'time' => true, 'get' => $col('confirmed_at'), 'tight' => true],

        'duyuru' => ['label' => 'Duyuru izni', 'group' => 'Kayıt', 'type' => 'select', 'options' => $evet, 'get' => $yes('marketing')],
        'geldi' => ['label' => 'Geldi', 'group' => 'Kayıt', 'type' => 'select', 'options' => ['1' => 'Geldi', '0' => 'Gelmedi'], 'get' => fn(array $r) => isset($r['_here']['self']) ? '1' : '0', 'csv' => false],
        'ic_not' => ['label' => 'İç not', 'group' => 'Kayıt', 'type' => 'text', 'get' => $col('note')],
    ];
}

/** Oda listesindeki kişi; konaklama istemediyse null. */
function panel_person(array $r): ?array
{
    if (!panel_stays($r)) return null;
    $hotel = find_by_id(reg_cfg()['hotels'], panel_in($r, 'hotel'));
    return ['id' => (int) $r['id'], 'name' => panel_name($r), 'plain' => trim($r['first_name'] . ' ' . $r['last_name']), 'org' => panel_in($r, 'institution'),
        'room' => panel_in($r, 'room'), 'companion' => panel_in($r, 'companionName'), 'wish' => panel_in($r, 'roommate'),
        'hotel' => $hotel['name'] ?? panel_in($r, 'hotel'), 'in' => panel_in($r, 'checkIn'), 'out' => panel_in($r, 'checkOut')];
}

/** Yaka kartı ve kapıda giriş için kayıttaki kişiler. */
function panel_people(array $r): array
{
    $out = [['person' => 'self', 'name' => panel_name($r), 'org' => panel_in($r, 'institution')]];
    if (panel_stays($r) && panel_in($r, 'companionName') !== '') $out[] = ['person' => 'companion', 'name' => panel_in($r, 'companionName'), 'org' => 'Refakatçi'];
    return $out;
}

/** Hazır listeler: tek tıkla açılan filtreler. */
function panel_presets(): array
{
    $p = fn(string $label, array $f) => ['label' => $label, 'query' => ['f' => ['durum' => ['pending', 'paid', 'confirmed']] + $f]];
    $out = [
        'aktif' => $p('Aktif kayıtlar', []),
        'tek' => $p('Tek kişilik oda', ['oda' => ['single']]),
        'cift' => $p('Çift kişilik oda', ['oda' => ['double']]),
        'oda-bekleyen' => $p('Oda eşi bekleyen', ['oda_durumu' => ['arkadas', 'bekliyor']]),
        'refakatcili' => $p('Refakatçili', ['oda_durumu' => ['refakatci']]),
        'transfer' => $p('Transfer isteyen', ['transfer' => ['arrival', 'departure', 'both']]),
        'gala' => $p('Gala yemeği', ['gala' => ['1']]),
    ];
    foreach (reg_txt('tr')['reg']['extras']['courseNames'] as $id => $name) $out['kurs-' . $id] = $p($name, ['kurs' => [$id]]);
    return $out + [
        'eksik' => $p('Ödemesi eksik', ['odeme' => ['none', 'short']]),
        'tamam' => $p('Ödemesi tamam', ['odeme' => ['exact', 'over']]),
        'kurumsal' => $p('Kurumsal fatura', ['fatura_tipi' => ['corporate']]),
        'e-fatura' => $p('e-Fatura isteyen', ['efatura' => ['1']]),
        'sponsor' => $p('Sponsor ödüyor', ['odeyen' => ['sponsor']]),
        'yabanci' => $p('Yabancı katılımcı', ['uyruk' => ['foreign']]),
    ];
}

/** CRM özetine giden toplamlar (ozet.php): iptaller yalnız sayılır, fazla ödeme başkasının borcundan düşülmez. */
function panel_summary(array $rows): array
{
    $on = array_values(array_filter($rows, fn(array $r) => !panel_off($r)));
    return [
        'registrations' => count($on),
        'cancelled' => count($rows) - count($on),
        'paid' => array_sum(array_column($on, '_paid')),
        'due' => array_sum(array_column($on, '_due')),
        'left' => array_sum(array_map(fn(int $left) => max(0, $left), array_column($on, '_left'))),
        'currency' => 'TRY',
        'paidCount' => count(array_filter($on, fn(array $r) => in_array($r['_pay'], ['exact', 'over'], true))),
    ];
}

/** Listenin üstündeki sayılar; iptaller sayılmaz. */
function panel_stats(array $rows): array
{
    $on = array_filter($rows, fn($r) => !panel_off($r));
    $n = fn(callable $f) => count(array_filter($on, $f));
    $sum = fn(string $k) => array_sum(array_column($on, $k));
    $out = [
        ['Aktif kayıt', count($on)],
        ['Onay maili bekleyen', $n(fn($r) => $r['status'] === 'paid')],
        ['Tek kişilik oda', $n(fn($r) => panel_stays($r) && panel_in($r, 'room') === 'single')],
        ['Çift kişilik oda isteyen', $n(fn($r) => panel_stays($r) && panel_in($r, 'room') === 'double')],
        ['Transfer', $n(fn($r) => !in_array(panel_in($r, 'transfer'), ['', 'none'], true))],
        ['Gala (kişi)', array_sum(array_map(fn($r) => !empty(panel_in($r, 'gala')) ? 1 + (int) panel_in($r, 'guests') : 0, $on))],
    ];
    foreach (reg_txt('tr')['reg']['extras']['courseNames'] as $id => $name) $out[] = [$name, $n(fn($r) => in_array($id, (array) panel_in($r, 'courses'), true))];
    return array_merge($out, [
        ['Beklenen', money($sum('_due'))],
        ['Alınan', money($sum('_paid'))],
        ['Kalan', money(array_sum(array_map(fn($r) => max(0, $r['_left']), $on)))],
    ]);
}

/** Liste başlığına panele özel düğme eklemek için; burada yok. */
function panel_tools(array $query): string
{
    return '';
}
