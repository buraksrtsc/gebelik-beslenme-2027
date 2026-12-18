<?php
defined('GEBES') || defined('FK_APP') || exit;

// Room sharing, the room list for the hotel and rooms per night.
// Same file in the FEKBES, GEBES and Farmakoloji panels; who stays where comes from panel_person() in fields.php.

/** People with a room, by registration id; cancelled ones are left out. */
function room_people(): array
{
    $out = [];
    foreach (array_reverse(panel_rows()) as $r) if (!panel_off($r) && ($p = panel_person($r))) $out[$p['id']] = $p;
    return $out;
}

function room_pairs(): array
{
    return array_map(fn($r) => [(int) $r['a_id'], (int) $r['b_id']], db_all('SELECT a_id, b_id FROM room_pairs ORDER BY id'));
}

// Why these two cannot share a room, or null.
function pair_block(?array $a, ?array $b): ?string
{
    if (!$a || !$b) return 'Kayıt bulunamadı, iptal edilmiş veya konaklaması yok.';
    if ($a['id'] === $b['id']) return 'Aynı kişiyi iki kez seçtiniz.';
    foreach ([$a, $b] as $p) {
        if ($p['room'] !== 'double') return $p['name'] . ' tek kişilik odada kalıyor.';
        if ($p['companion'] !== '') return $p['name'] . ' refakatçisiyle kalıyor.';
    }
    return $a['hotel'] !== $b['hotel'] ? 'İki kişi farklı otellerde kalıyor.' : null;
}

function pair_add(int $a, int $b, int $uid): void
{
    $people = room_people();
    $why = pair_block($people[$a] ?? null, $people[$b] ?? null);
    if ($why !== null) throw new RuntimeException($why);
    foreach ([$a, $b] as $x) if (db_one('SELECT id FROM room_pairs WHERE a_id = ? OR b_id = ?', [$x, $x])) throw new RuntimeException($people[$x]['name'] . ' zaten eşleştirilmiş.');
    db_run('INSERT INTO room_pairs (a_id, b_id, created_by, created_at) VALUES (?, ?, ?, ?)', [min($a, $b), max($a, $b), $uid, now()]);
}

function pair_remove(int $regId): void { db_run('DELETE FROM room_pairs WHERE a_id = ? OR b_id = ?', [$regId, $regId]); }

/** Drops pairs that no longer hold: someone cancelled, was deleted or changed the room. */
function pair_clean(): void
{
    $pairs = room_pairs();
    if (!$pairs) return;
    $people = room_people();
    foreach ($pairs as [$a, $b]) if (pair_block($people[$a] ?? null, $people[$b] ?? null) !== null) pair_remove($a);
}

/** Waiting people who wrote the name of another waiting person. @return list<array{0: int, 1: int}> */
function pair_suggest(array $people): array
{
    $taken = array_merge([], ...room_pairs());
    $wait = array_filter($people, fn($p) => $p['room'] === 'double' && $p['companion'] === '' && !in_array($p['id'], $taken, true));
    $out = $used = [];
    foreach ($wait as $p) {
        if ($p['wish'] === '' || isset($used[$p['id']])) continue;
        $wish = pk_fold($p['wish']);
        $hits = array_filter($wait, fn($q) => $q['id'] !== $p['id'] && !isset($used[$q['id']]) && in_array($wish, [pk_fold($q['plain']), pk_fold($q['name'])], true) && pair_block($p, $q) === null);
        if (count($hits) !== 1) continue; // nobody, or two people with the same name
        $q = reset($hits);
        $used[$p['id']] = $used[$q['id']] = true;
        $out[] = [$p['id'], $q['id']];
    }
    return $out;
}

function room_dates(string $in, string $out): string
{
    return $in === '' || $out === '' ? 'Tarih yok' : pk_day($in) . ' – ' . pk_day($out);
}

// ---------------------------------------------------------------- screens

function page_rooms(bool $isPost): void
{
    $edit = can('editor');
    if ($isPost) {
        require_role('editor');
        $a = (int) post('a_id', 12);
        $b = (int) post('b_id', 12);
        if (post('a', 20) === 'split') {
            pair_remove($a);
            audit((int) me()['id'], $a, 'room_split', '');
            flash('Oda ayrıldı; iki kişi yeniden oda eşi bekliyor.');
        } else {
            try {
                pair_add($a, $b, (int) me()['id']);
                $p = room_people();
                audit((int) me()['id'], $a, 'room_pair', $p[$a]['name'] . ' + ' . $p[$b]['name']);
                flash($p[$a]['name'] . ' ve ' . $p[$b]['name'] . ' aynı odaya kondu.');
            } catch (RuntimeException $e) {
                flash($e->getMessage(), 'error');
            }
        }
        go('?p=odalar');
    }
    pair_clean();
    $people = room_people();
    $rooms = pk_rooms($people, room_pairs());
    $count = fn(callable $f) => (string) count(array_filter($rooms, $f));
    $hotels = count(array_unique(array_column($people, 'hotel'))) > 1;
    $person = fn(array $p) => '<a href="?p=kayit&amp;id=' . (int) $p['id'] . '">' . h($p['name']) . '</a>';

    $html = '<div class="head"><h1>Odalar</h1><div class="tools"><a class="btn btn-quiet" href="?p=oda-listesi">Oda listesini yazdır</a><a class="btn btn-quiet" href="?p=geceler">Gece gece oda sayısı</a></div></div><div class="stats">';
    foreach ([['Toplam oda', (string) count($rooms)], ['Tek kişilik', $count(fn($r) => $r['type'] === 'single')], ['Çift kişilik, dolu', $count(fn($r) => $r['type'] === 'double' && $r['state'] === 'full')],
        ['Oda eşi bekleyen', $count(fn($r) => $r['state'] === 'waiting')], ['Kalan kişi', (string) array_sum(array_map(fn($r) => count($r['guests']), $rooms))]] as [$l, $v]) $html .= '<div><span>' . $l . '</span><b>' . $v . '</b></div>';
    $html .= '</div>';

    $pairForm = fn(int $a, int $b, string $label) => '<form method="post" action="?p=odalar">' . csrf_field() . '<input type="hidden" name="a_id" value="' . $a . '"><input type="hidden" name="b_id" value="' . $b . '"><button class="btn btn-sm" type="submit">' . $label . '</button></form>';
    $sug = pair_suggest($people);
    if ($sug && $edit) {
        $html .= '<section class="card"><h2>Önerilen eşleşmeler</h2><p class="muted">Kayıt formunda birbirinin adını yazanlar.</p><ul class="mails">';
        foreach ($sug as [$a, $b]) $html .= '<li><div><b>' . $person($people[$a]) . ' ve ' . $person($people[$b]) . '</b><small>' . h($people[$a]['name'] . ' şunu yazdı: ' . $people[$a]['wish']) . '</small></div>' . $pairForm($a, $b, 'Aynı odaya koy') . '</li>';
        $html .= '</ul></section>';
    }

    $wait = array_values(array_filter($rooms, fn($r) => $r['state'] === 'waiting'));
    usort($wait, fn($a, $b) => strcmp(pk_fold($people[$a['guests'][0]['id']]['plain']), pk_fold($people[$b['guests'][0]['id']]['plain'])));
    if (count($wait) > 1 && $edit) {
        $opts = '<option value="">Seçin</option>';
        foreach ($wait as $r) $opts .= '<option value="' . $r['guests'][0]['id'] . '">' . h($people[$r['guests'][0]['id']]['plain'] . ' · ' . $r['guests'][0]['org'] . ($hotels ? ' · ' . $r['hotel'] : '')) . '</option>';
        $html .= '<section class="card"><h2>İki kişiyi aynı odaya koy</h2><form class="pair" method="post" action="?p=odalar">' . csrf_field()
            . '<label class="field"><span>Birinci kişi</span><select name="a_id" required>' . $opts . '</select></label><label class="field"><span>İkinci kişi</span><select name="b_id" required>' . $opts . '</select></label>'
            . '<button class="btn" type="submit">Aynı odaya koy</button></form></section>';
    }
    $html .= '<h2>Oda eşi bekleyenler (' . count($wait) . ')</h2>';
    if ($wait) {
        $html .= '<div class="table-wrap"><table class="table"><thead><tr><th>Ad soyad</th><th>Kurum</th>' . ($hotels ? '<th>Otel</th>' : '') . '<th>İstediği kişi</th><th>Tarih</th></tr></thead><tbody>';
        foreach ($wait as $r) $html .= '<tr><td>' . $person($r['guests'][0]) . '</td><td>' . h($r['guests'][0]['org']) . '</td>' . ($hotels ? '<td>' . h($r['hotel']) . '</td>' : '') . '<td>' . h($r['wish'] ?: '–') . '</td><td class="tight">' . h(room_dates($r['in'], $r['out'])) . '</td></tr>';
        $html .= '</tbody></table></div>';
    } else $html .= '<p class="empty">Oda eşi bekleyen yok.</p>';

    $paired = array_filter($rooms, fn($r) => count($r['guests']) === 2 && $r['guests'][0]['id'] !== $r['guests'][1]['id']);
    if ($paired) {
        $html .= '<h2>Eşleştirilen odalar (' . count($paired) . ')</h2><div class="table-wrap"><table class="table"><thead><tr><th>Birinci kişi</th><th>İkinci kişi</th>' . ($hotels ? '<th>Otel</th>' : '') . '<th>Tarih</th>' . ($edit ? '<th><span class="sr">İşlem</span></th>' : '') . '</tr></thead><tbody>';
        foreach ($paired as $r) {
            [$a, $b] = $r['guests'];
            $diff = $a['in'] !== $b['in'] || $a['out'] !== $b['out'];
            $html .= '<tr><td>' . $person($a) . '<small>' . h($a['org']) . '</small></td><td>' . $person($b) . '<small>' . h($b['org']) . '</small></td>' . ($hotels ? '<td>' . h($r['hotel']) . '</td>' : '')
                . '<td class="tight">' . h(room_dates($r['in'], $r['out'])) . ($diff ? '<small>Kişilerin tarihleri farklı</small>' : '') . '</td>'
                . ($edit ? '<td class="act"><form method="post" action="?p=odalar">' . csrf_field() . '<input type="hidden" name="a_id" value="' . $a['id'] . '"><button class="btn btn-sm btn-quiet" type="submit" name="a" value="split" data-confirm="Bu iki kişi ayrılacak. Emin misiniz?">Ayır</button></form></td>' : '') . '</tr>';
        }
        $html .= '</tbody></table></div>';
    }
    page('Odalar', $html);
}

/** Room list for the hotel. */
function page_room_list(): void
{
    pair_clean();
    $people = room_people();
    $rooms = pk_rooms($people, room_pairs());
    $hotels = count(array_unique(array_column($people, 'hotel'))) > 1;
    usort($rooms, fn($a, $b) => [$a['hotel'], $a['type'] === 'double', $a['state'] === 'waiting', pk_fold($people[$a['guests'][0]['id']]['plain'])] <=> [$b['hotel'], $b['type'] === 'double', $b['state'] === 'waiting', pk_fold($people[$b['guests'][0]['id']]['plain'])]);
    $html = '<table class="table sheet"><thead><tr><th class="num">Oda</th>' . ($hotels ? '<th>Otel</th>' : '') . '<th>Tip</th><th>Kalan kişiler</th><th>Kurum</th><th>Giriş</th><th>Çıkış</th></tr></thead><tbody>';
    foreach ($rooms as $i => $r) {
        $each = fn(callable $f) => implode('<br>', array_map(fn($g) => h($f($g)) ?: '–', $r['guests']));
        $html .= '<tr><td class="num">' . ($i + 1) . '</td>' . ($hotels ? '<td>' . h($r['hotel']) . '</td>' : '') . '<td>' . ($r['type'] === 'single' ? 'Tek' : 'Çift') . '</td>'
            . '<td>' . $each(fn($g) => $g['name']) . ($r['state'] === 'waiting' ? '<br><em>Oda eşi bekliyor</em>' : '') . '</td><td>' . $each(fn($g) => $g['org']) . '</td>'
            . '<td>' . $each(fn($g) => $g['in'] === '' ? '' : pk_day($g['in'])) . '</td><td>' . $each(fn($g) => $g['out'] === '' ? '' : pk_day($g['out'])) . '</td></tr>';
    }
    $html .= '</tbody></table>';
    if (!$rooms) $html = '<p class="empty">Konaklama yok.</p>';
    print_page('Oda listesi', count($rooms) . ' oda · ' . array_sum(array_map(fn($r) => count($r['guests']), $rooms)) . ' kişi · ' . dt(now()), $html, '?p=odalar');
}

function page_nights(): void
{
    pair_clean();
    $by = [];
    foreach (pk_rooms(room_people(), room_pairs()) as $r) $by[$r['hotel']][] = $r;
    ksort($by);
    $html = '';
    foreach ($by as $hotel => $rooms) {
        if (count($by) > 1) $html .= '<h2>' . h($hotel !== '' ? $hotel : 'Otel belirtilmemiş') . '</h2>';
        $html .= '<table class="table sheet"><thead><tr><th>Gece</th><th class="num">Tek</th><th class="num">Çift, dolu</th><th class="num">Çift, oda eşi bekliyor</th><th class="num">Toplam oda</th><th class="num">Kişi</th></tr></thead><tbody>';
        $sum = [0, 0, 0, 0, 0];
        foreach (pk_nights($rooms) as $d => $n) {
            $line = [$n['single'], $n['double'], $n['waiting'], $n['single'] + $n['double'] + $n['waiting'], $n['guests']];
            foreach ($line as $i => $v) $sum[$i] += $v;
            $html .= '<tr><td>' . h(pk_day($d) . ' – ' . pk_day(date('Y-m-d', strtotime($d . ' +1 day')))) . '</td><td class="num">' . implode('</td><td class="num">', $line) . '</td></tr>';
        }
        $html .= '</tbody><tfoot><tr><th>Toplam geceleme</th><th class="num">' . implode('</th><th class="num">', $sum) . '</th></tr></tfoot></table>';
        $none = count(array_filter($rooms, fn($r) => $r['in'] === '' || $r['out'] === ''));
        if ($none) $html .= '<p class="muted">' . $none . ' odanın tarihi eksik; sayıma girmedi.</p>';
    }
    print_page('Gece gece oda sayısı', 'Oda eşi bekleyenler ayrı sütunda; eşleştikçe oda sayısı azalır · ' . dt(now()), $html ?: '<p class="empty">Konaklama yok.</p>', '?p=odalar');
}
