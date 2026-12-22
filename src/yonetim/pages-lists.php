<?php
/**
 * Kayıt listesi, yazdırma ve CSV ekranları.
 * FEKBES, GEBES ve Farmakoloji panellerinde aynı dosya durur; panele özel
 * olan her şey fields.php içindedir. Birinde değişirse ötekilere de kopyalanır.
 */
declare(strict_types=1);

defined('GEBES') || defined('FK_APP') || exit;

const LIST_PAGE = 50;
// Sekme olarak duran hazır listeler; ötekiler "Diğer listeler" altında açılır.
const LIST_TABS = ['eksik', 'tamam', 'tek', 'cift', 'transfer'];
const LIST_ICONS = [
    'find' => '<circle cx="8.5" cy="8.5" r="5.5"/><path d="m13 13 4 4"/>',
    'add' => '<path d="M10 4v12M4 10h12"/>',
    'cols' => '<rect x="3" y="4" width="14" height="12" rx="2"/><path d="M8 4v12M12.5 4v12"/>',
];
const PRINT_WIDE = 8;

/* ---------- Sorgu ---------- */

/** Adresteki sorgunun temiz hali: boş alan, bozuk değer ve varsayılan sütun taşınmaz. */
function list_query(array $get): array
{
    $fields = panel_fields();
    $q = is_string($get['q'] ?? null) ? mb_substr(trim($get['q']), 0, 120) : '';
    $cols = pk_columns($fields, $get);
    return array_filter([
        'q' => $q,
        'f' => pk_clean($fields, $get),
        'c' => $cols === pk_columns($fields, []) ? [] : $cols,
    ]);
}

/** Excel dosyası: sütun seçildiyse onlar, seçilmediyse formun bütün alanları. */
function csv_columns(array $fields, array $query): array
{
    return !empty($query['c']) ? pk_columns($fields, $query) : array_keys(array_filter($fields, fn($f) => ($f['csv'] ?? true)));
}

/* ---------- Tablo ---------- */

function list_text(array $field, array $row): string
{
    $v = pk_cell($field, $row);
    return $v !== '' && isset($field['unit']) ? $v . ' ' . $field['unit'] : $v;
}

function list_table(array $fields, array $cols, array $rows): string
{
    // "ara": aramanın baktığı yazı alanı, eşleşen harfler burada boyanır; "kim": telefonda yerinde duran sütun.
    $class = function (string $k, bool $head) use ($fields): string {
        $f = $fields[$k];
        $c = array_filter([$f['type'] === 'number' ? 'num' : (!$head && !empty($f['tight']) ? 'tight' : ''), !$head && $f['type'] === 'text' ? 'ara' : '', $k === 'ad_soyad' ? 'kim' : '']);
        return $c ? ' class="' . implode(' ', $c) . '"' : '';
    };
    $html = '<div class="table-wrap"><table class="table"><thead><tr>';
    foreach ($cols as $k) $html .= '<th' . $class($k, true) . '>' . h($fields[$k]['head'] ?? $fields[$k]['label']) . '</th>';
    $html .= '</tr></thead><tbody>';
    foreach ($rows as $r) {
        $html .= '<tr' . (panel_off($r) ? ' class="off"' : '') . '>';
        foreach ($cols as $k) {
            $f = $fields[$k];
            $cell = isset($f['html']) ? $f['html']($r) : h(list_text($f, $r));
            if (!empty($f['link'])) $cell = '<a href="?p=kayit&amp;id=' . (int) $r['id'] . '">' . $cell . '</a>';
            $small = isset($f['small']) ? $f['small']($r) : '';
            $html .= '<td' . $class($k, false) . '>' . $cell . ($small !== '' ? '<small>' . h($small) . '</small>' : '') . '</td>';
        }
        $html .= '</tr>';
    }
    return $html . '</tbody></table></div>';
}

/* ---------- Filtre penceresi ---------- */

function list_icon(string $name): string
{
    return '<svg width="19" height="19" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" aria-hidden="true">' . LIST_ICONS[$name] . '</svg>';
}

function filter_control(string $key, array $f, $now, array $count): string
{
    $name = 'f[' . $key . ']';
    if ($f['type'] === 'text') {
        return '<label class="in"><span>İçinde geçen</span><input type="text" name="' . h($name) . '" value="' . h(is_string($now) ? $now : '') . '" maxlength="120"></label>';
    }
    if ($f['type'] === 'select') {
        $html = '';
        foreach ($f['options'] + (!empty($f['empty']) || isset($count[PK_EMPTY]) ? [PK_EMPTY => 'Boş'] : []) as $v => $label) {
            $n = $count[$v] ?? 0;
            $html .= '<label class="opt"><input type="checkbox" name="' . h($name) . '[]" value="' . h((string) $v) . '"' . (in_array((string) $v, (array) $now, true) ? ' checked' : '') . '>'
                . '<span>' . h((string) $label) . '</span><em data-n="' . h($key . ':' . $v) . '">' . $n . '</em></label>';
        }
        return $html;
    }
    $date = $f['type'] === 'date';
    $end = fn(string $side, string $say) => '<label class="in"><span>' . $say . '</span><span class="unit"><input type="' . ($date ? 'date' : 'text') . '" name="' . h($name) . '[' . $side . ']" value="'
        . h((string) ($now[$side] ?? '')) . '"' . ($date ? '' : ' inputmode="numeric"') . '>' . (isset($f['unit']) ? '<i>' . h($f['unit']) . '</i>' : '') . '</span></label>';
    return '<div class="ends">' . $end('min', $date ? 'İlk gün' : 'En az') . $end('max', $date ? 'Son gün' : 'En çok') . '</div>';
}

/** Solda alanlar, sağda seçilen alanın kutusu. admin.js yoksa bütün kutular alt alta açılır, "Tamam" uygular. */
function filter_window(array $fields, array $query, array $all, array $rows): string
{
    $by = [];
    foreach ($fields as $k => $f) if (($f['filter'] ?? true) && ($f['type'] !== 'select' || $f['options'])) $by[$f['group']][$k] = $f;
    $left = $right = '';
    foreach ($by as $group => $items) {
        $left .= '<h4>' . h($group) . '</h4>';
        foreach ($items as $k => $f) {
            // Sayılar öteki filtrelere göredir: bu seçenek işaretlenirse kaç kişi kalır.
            $count = $f['type'] !== 'select' ? [] : pk_counts($f, isset($query['f'][$k]) ? pk_filter($all, $fields, pk_without($query, $k)) : $rows)
                + array_fill_keys(array_keys(pk_counts($f, $all)), 0);
            $left .= '<button type="button" data-f="' . h($k) . '">' . h($f['label']) . '</button>';
            $right .= '<fieldset data-field="' . h($k) . '"><legend>' . h($f['label']) . '</legend>' . filter_control($k, $f, $query['f'][$k] ?? null, $count) . '</fieldset>';
        }
    }
    $n = '<b data-total>' . count($rows) . '</b>';
    return '<div class="pop two" role="dialog" aria-label="Filtre ekle">' . window_head('Filtre ekle')
        . '<div class="l"><label class="find">' . list_icon('find') . '<span class="sr">Alan veya seçenek ara</span><input type="search" data-fields placeholder="Alan veya seçenek ara"></label><div class="flds">' . $left . '</div><div class="hits" hidden></div></div>'
        . '<div class="r">' . $right . '</div>'
        . '<div class="ft"><span class="now">' . $n . ' kişi listeleniyor</span><button type="button" class="lnk" data-clear>Filtreyi kaldır</button>'
        . '<button class="btn" type="submit"><span class="big">Tamam</span><span class="tel">' . $n . ' kişiyi göster</span></button></div></div>';
}

function window_head(string $title): string
{
    return '<div class="hd"><button type="button" data-back aria-label="Alanlara dön">‹</button><b>' . h($title) . '</b><button type="button" data-close aria-label="Kapat">×</button></div>';
}

function column_picker(array $fields, array $cols, array $query): string
{
    $by = [];
    foreach ($fields as $k => $f) $by[$f['group']][$k] = $f;
    $html = '<div class="pop colset" role="dialog" aria-label="Sütunlar">' . window_head('Sütunlar') . '<p>Listede, çıktıda ve Excel dosyasında görünecek sütunlar.</p><div class="r">';
    foreach ($by as $group => $items) {
        $html .= '<fieldset><legend>' . h($group) . '</legend>';
        foreach ($items as $k => $f) $html .= '<label class="opt"><input type="checkbox" name="c[]" value="' . h($k) . '"' . (in_array($k, $cols, true) ? ' checked' : '') . '><span>' . h($f['label']) . '</span></label>';
        $html .= '</fieldset>';
    }
    return $html . '</div><div class="ft"><a class="lnk" data-reset href="?' . h(pk_query(array_diff_key($query, ['c' => 1]))) . '">Varsayılan sütunlar</a><button class="btn" type="submit">Tamam</button></div></div>';
}

/** Uygulanan filtreler: adına basınca düzenlenir, × ile kalkar. */
function filter_chips(array $fields, array $query, int $total, int $of): string
{
    if (!isset($query['q']) && empty($query['f'])) return '';
    $html = '';
    foreach (pk_active($fields, $query) as $a) {
        $html .= '<span class="chip"><button type="button" data-edit="' . h($a['key']) . '">' . h($a['label']) . ': <b>' . h($a['text']) . '</b></button>'
            . '<a href="?' . h(pk_query(pk_without($query, $a['key']))) . '" aria-label="' . h($a['label']) . ' filtresini kaldır">×</a></span>';
    }
    return $html . '<a class="lnk" href="?' . h(pk_query(array_intersect_key($query, ['c' => 1]))) . '">Hepsini temizle</a><span class="cnt"><b>' . $total . ' kayıt</b> / ' . $of . '</span>';
}

/* ---------- Ekranlar ---------- */

/** Hazır listeler: en çok kullanılanlar sekmede, ötekiler açılır listede. */
function list_tabs(array $fields, array $query, array $all): string
{
    $f = $query['f'] ?? [];
    $keep = array_intersect_key($query, ['c' => 1]);
    $link = fn(string $label, array $q, int $n, bool $on) => '<a href="?' . h(pk_query($q + $keep)) . '"' . ($on ? ' aria-current="true"' : '') . '>' . h($label) . ' <b>' . $n . '</b></a>';
    $tabs = $link('Hepsi', [], count($all), !$f && !isset($query['q']));
    $more = $name = '';
    $presets = panel_presets();
    $order = array_intersect_key($presets, array_flip(LIST_TABS));
    foreach (array_replace(array_flip(array_intersect(LIST_TABS, array_keys($order))), $order) + $presets as $k => $p) {
        $on = $f == $p['query']['f'] && !isset($query['q']);
        $a = $link($p['label'], $p['query'], count(pk_filter($all, $fields, $p['query'])), $on);
        if (isset($order[$k])) $tabs .= $a; else $more .= $a;
        if ($on && !isset($order[$k])) $name = $p['label'];
    }
    return '<div class="tabbar"><nav class="tabs" aria-label="Hazır listeler">' . $tabs . '</nav>'
        . ($more === '' ? '' : '<details class="drop more"><summary' . ($name !== '' ? ' class="on"' : '') . '>' . h($name ?: 'Diğer listeler') . '</summary><div class="pop">' . window_head('Diğer listeler') . '<nav aria-label="Diğer listeler">' . $more . '</nav></div></details>') . '</div>';
}

function page_list(): void
{
    $fields = panel_fields();
    $query = list_query($_GET);
    $all = panel_rows();
    $rows = pk_filter($all, $fields, $query);
    $cols = pk_columns($fields, $query);
    $total = count($rows);
    $pages = max(1, (int) ceil($total / LIST_PAGE));
    $at = min($pages, max(1, (int) (is_string($_GET['s'] ?? null) ? $_GET['s'] : 1)));

    $html = '<div class="head"><h1>Kayıtlar</h1><div class="tools">' . panel_tools($query)
        . (can('editor') ? '<a class="btn btn-quiet" href="?' . h(pk_query($query, ['p' => 'toplu'])) . '">Toplu mail</a>' : '')
        . '<a class="btn btn-quiet" href="?' . h(pk_query($query, ['p' => 'yaka'])) . '">Yaka kartı</a>'
        . '<a class="btn btn-quiet" href="?' . h(pk_query($query, ['p' => 'yazdir'])) . '">Yazdır</a>'
        . '<a class="btn btn-quiet" href="?' . h(pk_query($query, ['p' => 'csv'])) . '">Excel (CSV)</a></div></div>';
    $html .= '<div class="stats">';
    foreach (panel_stats($all) as [$label, $value]) $html .= '<div><span>' . h($label) . '</span><b>' . h($value) . '</b></div>';
    $html .= '</div>';

    // admin.js bu kutuyu yerinde yeniler; data-url bu görünümün kısa adresidir.
    $html .= '<section class="list" tabindex="-1" data-live data-url="?' . h(pk_query($query, ['s' => $at > 1 ? $at : null])) . '"><p class="sr" role="status"></p>' . list_tabs($fields, $query, $all)
        . '<form class="finder" method="get" autocomplete="off" data-clean><div class="bar">'
        . '<label class="find">' . list_icon('find') . '<span class="sr">Kayıtlarda ara</span><input type="search" name="q" value="' . h($query['q'] ?? '') . '" maxlength="120" placeholder="Ad, kayıt no, e-posta, kurum veya telefon ara" data-short="Ad, kayıt no veya telefon ara"></label>'
        . '<details class="drop add"><summary class="b pri">' . list_icon('add') . 'Filtre ekle</summary>' . filter_window($fields, $query, $all, $rows) . '</details>'
        . '<details class="drop cols"><summary class="b">' . list_icon('cols') . 'Sütunlar</summary>' . column_picker($fields, $cols, $query) . '</details></div></form>'
        . '<div class="chips">' . filter_chips($fields, $query, $total, count($all)) . '</div><div class="result">';

    if (!$rows) {
        $html .= '<p class="empty">' . ($all ? 'Bu filtreye uyan kayıt yok.' : 'Henüz kayıt gelmedi. Site üzerinden gelen kayıtlar burada listelenir.') . '</p>';
    } else {
        $html .= list_table($fields, $cols, array_slice($rows, ($at - 1) * LIST_PAGE, LIST_PAGE));
        if ($pages > 1) {
            $html .= '<nav class="pager" aria-label="Sayfalar">';
            for ($i = 1; $i <= $pages; $i++) $html .= '<a href="?' . h(pk_query($query, ['s' => $i > 1 ? $i : null])) . '"' . ($i === $at ? ' aria-current="page"' : '') . '>' . $i . '</a>';
            $html .= '</nav>';
        }
    }
    page('Kayıtlar', $html . '</div></section>', true, 'wide');
}

/** Kâğıda gidecek sayfanın çerçevesi; liste, oda ve yaka çıktıları bunu kullanır. */
function print_page(string $title, string $meta, string $body, string $back, bool $wide = false, string $class = ''): void
{
    $e = panel_events();
    page($title, '<div class="no-print head"><p class="crumb"><a href="' . h($back) . '">← Geri dön</a></p><button class="btn" type="button" data-print>Yazdır</button></div>'
        . '<header class="sheet-head"><p>' . h($e['title'] . ' · ' . $e['dates']) . '</p><h1>' . h($title) . '</h1><p>' . h($meta) . '</p></header>' . $body, true, trim('baski ' . ($wide ? 'genis ' : '') . $class));
}

function page_print(): void
{
    $fields = panel_fields();
    $query = list_query($_GET);
    $rows = pk_filter(panel_rows(), $fields, $query);
    usort($rows, fn($a, $b) => strcmp(pk_fold($a['first_name'] . ' ' . $a['last_name']), pk_fold($b['first_name'] . ' ' . $b['last_name'])));
    $cols = pk_columns($fields, $query);

    $title = 'Kayıt listesi';
    foreach (panel_presets() as $p) if (($query['f'] ?? []) == $p['query']['f'] && !isset($query['q'])) $title = $p['label'];
    $used = array_map(fn($a) => $a['label'] . ': ' . $a['text'], pk_active($fields, $query));
    if (isset($query['q'])) array_unshift($used, 'Arama: ' . $query['q']);
    $num = fn($k) => $fields[$k]['type'] === 'number' ? ' class="num"' : '';
    $html = '<table class="table sheet"><thead><tr><th class="num">Sıra</th>';
    foreach ($cols as $k) $html .= '<th' . $num($k) . '>' . h($fields[$k]['head'] ?? $fields[$k]['label']) . '</th>';
    $html .= '</tr></thead><tbody>';
    foreach ($rows as $i => $r) {
        $html .= '<tr><td class="num">' . ($i + 1) . '</td>';
        foreach ($cols as $k) $html .= '<td' . $num($k) . '>' . h(list_text($fields[$k], $r)) . (panel_off($r) && $k === 'ad_soyad' ? ' (iptal)' : '') . '</td>';
        $html .= '</tr>';
    }
    $html .= '</tbody></table>';
    if (!$rows) $html = '<p class="empty">Bu filtreye uyan kayıt yok.</p>';
    print_page($title, ($used ? implode(' · ', $used) . ' · ' : '') . count($rows) . ' kişi · ' . dt(now()), $html, '?' . pk_query($query), count($cols) > PRINT_WIDE);
}

function page_csv(): void
{
    $fields = panel_fields();
    $query = list_query($_GET);
    $rows = array_reverse(pk_filter(panel_rows(), $fields, $query));
    audit((int) me()['id'], null, 'export', count($rows) . ' kayıt');
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . panel_events()['file'] . '-kayitlar-' . date('Y-m-d') . '.csv"');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    echo pk_csv($fields, csv_columns($fields, $query), $rows);
    exit;
}
