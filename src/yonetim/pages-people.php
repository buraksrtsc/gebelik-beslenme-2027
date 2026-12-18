<?php
defined('GEBES') || defined('FK_APP') || exit;

// Name badges and arrival at the door.
// Same file in the FEKBES, GEBES and Farmakoloji panels; who belongs to a registration comes from panel_people() in fields.php.

/** Everyone who is expected, by name. @return list<array{id: int, person: string, name: string, org: string, ref: string, at: string}> */
function guest_list(array $rows): array
{
    $out = [];
    foreach ($rows as $r) {
        if (panel_off($r)) continue;
        foreach (panel_people($r) as $p) $out[] = ['id' => (int) $r['id'], 'ref' => (string) $r['ref'], 'at' => $r['_here'][$p['person']] ?? '', 'sort' => pk_fold($p['person'] === 'self' ? $r['first_name'] . ' ' . $r['last_name'] : $p['name'])] + $p;
    }
    usort($out, fn($a, $b) => strcmp($a['sort'], $b['sort']));
    return $out;
}

/** Marks someone as arrived (the first time stays) or takes it back. */
function checkin_set(int $regId, string $person, bool $here, int $uid): void
{
    $ok = false;
    foreach (panel_rows() as $r) if ((int) $r['id'] === $regId && !panel_off($r)) $ok = in_array($person, array_column(panel_people($r), 'person'), true);
    if (!$ok) throw new RuntimeException('Kişi bulunamadı veya kaydı iptal edilmiş.');
    if ($here) db_run((db_is_mysql(db()) ? 'INSERT IGNORE' : 'INSERT OR IGNORE') . ' INTO checkins (registration_id, person, at, by_user) VALUES (?, ?, ?, ?)', [$regId, $person, now(), $uid]);
    else db_run('DELETE FROM checkins WHERE registration_id = ? AND person = ?', [$regId, $person]);
}

function badge_class(string $name): string
{
    $n = mb_strlen($name);
    return $n > 32 ? 'cok-uzun' : ($n > 22 ? 'uzun' : '');
}

function page_badges(): void
{
    $fields = panel_fields();
    $query = list_query($_GET);
    $people = guest_list(pk_filter(panel_rows(), $fields, $query));
    $e = panel_events();
    $html = '';
    foreach (array_chunk($people, 10) as $sheet) {
        $html .= '<div class="badges">';
        foreach ($sheet as $p) $html .= '<div class="badge-card"><p>' . h($e['title']) . '<br>' . h($e['dates']) . '</p><strong class="' . badge_class($p['name']) . '">' . h($p['name']) . '</strong><p class="org">' . h($p['org']) . '</p></div>';
        $html .= '</div>';
    }
    print_page('Yaka kartları', count($people) . ' kişi · A4 sayfada 10 kart, kart 9 x 5,5 cm. Yazdırırken ölçeği %100 seçin.', $html ?: '<p class="empty">Bu filtreye uyan kişi yok.</p>', '?' . pk_query($query), false, 'yaka');
}

function page_checkin(bool $isPost): void
{
    $q = trim(mb_substr(is_string($_GET['q'] ?? null) ? $_GET['q'] : '', 0, 80));
    $show = in_array($_GET['g'] ?? '', ['gelen', 'gelmeyen'], true) ? $_GET['g'] : '';
    $url = fn(array $x) => '?' . http_build_query(array_filter($x + ['p' => 'giris', 'q' => $q, 'g' => $show], fn($v) => $v !== ''));
    if ($isPost) {
        require_role('editor');
        $id = (int) post('id', 12);
        $person = post('person', 12);
        try {
            checkin_set($id, $person, post('a', 10) !== 'geri', (int) me()['id']);
        } catch (RuntimeException $e) {
            flash($e->getMessage(), 'error');
        }
        go($url([]) . '#k' . $id . $person);
    }
    $all = guest_list(panel_rows());
    $in = count(array_filter($all, fn($p) => $p['at'] !== ''));
    $needle = pk_fold($q);
    $list = array_filter($all, fn($p) => ($show === '' || ($show === 'gelen') === ($p['at'] !== '')) && ($needle === '' || str_contains(pk_fold($p['name'] . ' ' . $p['org'] . ' ' . $p['ref']), $needle)));

    $html = '<h1>Kapıda giriş</h1><div class="stats"><div><span>Gelen</span><b>' . $in . '</b></div><div><span>Gelmeyen</span><b>' . (count($all) - $in) . '</b></div><div><span>Beklenen</span><b>' . count($all) . '</b></div></div>'
        . '<form class="door-find" method="get" data-clean><input type="hidden" name="p" value="giris"><input type="hidden" name="g" value="' . h($show) . '"><label class="sr" for="ara">Ad, kurum veya kayıt no</label>'
        . '<input id="ara" type="search" name="q" value="' . h($q) . '" placeholder="Ad, kurum veya kayıt no" autocomplete="off"><button class="btn" type="submit">Ara</button></form><nav class="presets" aria-label="Kimler gösterilsin">';
    foreach (['' => 'Hepsi', 'gelmeyen' => 'Gelmeyenler', 'gelen' => 'Gelenler'] as $k => $label) $html .= '<a href="' . h($url(['g' => $k])) . '"' . ($k === $show ? ' aria-current="true"' : '') . '>' . $label . '</a>';
    $html .= ($q !== '' ? '<a href="' . h($url(['q' => ''])) . '">Aramayı temizle</a>' : '') . '</nav>';
    if (!$list) page('Kapıda giriş', $html . '<p class="empty">Uyan kişi yok.</p>');
    $html .= '<ul class="door">';
    foreach ($list as $p) {
        $here = $p['at'] !== '';
        $html .= '<li id="k' . $p['id'] . h($p['person']) . '"' . ($here ? ' class="here"' : '') . '><div><b>' . h($p['name']) . '</b><small>' . h($p['org'] . ($here ? ' · Geldi, ' . dt($p['at']) : '')) . '</small></div>'
            . (can('editor') ? '<form method="post" action="' . h($url([])) . '">' . csrf_field() . '<input type="hidden" name="id" value="' . $p['id'] . '"><input type="hidden" name="person" value="' . h($p['person']) . '">'
                . ($here ? '<button class="btn btn-quiet" type="submit" name="a" value="geri" aria-label="' . h($p['name'] . ' için geri al') . '">Geri al</button>' : '<button class="btn" type="submit" name="a" value="geldi" aria-label="' . h($p['name'] . ' geldi') . '">Geldi</button>') . '</form>' : '') . '</li>';
    }
    page('Kapıda giriş', $html . '</ul>');
}
