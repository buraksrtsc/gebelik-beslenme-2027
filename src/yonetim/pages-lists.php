<?php
/**
 * Kayıt listesi, yazdırma ve CSV ekranları.
 * FEKBES, GEBES ve Farmakoloji panellerinde aynı dosya durur; panele özel
 * olan her şey fields.php içindedir. Birinde değişirse ötekilere de kopyalanır.
 */
declare(strict_types=1);

defined('GEBES') || defined('FK_APP') || exit;

const LIST_PAGE = 50;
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
    $num = fn($k) => $fields[$k]['type'] === 'number' ? ' class="num"' : '';
    $html = '<div class="table-wrap"><table class="table"><thead><tr>';
    foreach ($cols as $k) $html .= '<th' . $num($k) . '>' . h($fields[$k]['head'] ?? $fields[$k]['label']) . '</th>';
    $html .= '</tr></thead><tbody>';
    foreach ($rows as $r) {
        $html .= '<tr' . (panel_off($r) ? ' class="off"' : '') . '>';
        foreach ($cols as $k) {
            $f = $fields[$k];
            $cell = isset($f['html']) ? $f['html']($r) : h(list_text($f, $r));
            if (!empty($f['link'])) $cell = '<a href="?p=kayit&amp;id=' . (int) $r['id'] . '">' . $cell . '</a>';
            $small = isset($f['small']) ? $f['small']($r) : '';
            $html .= '<td' . ($num($k) ?: (!empty($f['tight']) ? ' class="tight"' : '')) . '>' . $cell . ($small !== '' ? '<small>' . h($small) . '</small>' : '') . '</td>';
        }
        $html .= '</tr>';
    }
    return $html . '</tbody></table></div>';
}

/* ---------- Filtre formu ---------- */

function filter_control(string $key, array $f, $now): string
{
    $name = 'f[' . $key . ']';
    if ($f['type'] === 'text') {
        return '<label class="field"><span>' . h($f['label']) . '</span><input type="text" name="' . h($name) . '" value="' . h(is_string($now) ? $now : '') . '" maxlength="120"></label>';
    }
    if ($f['type'] === 'select') {
        $html = '<fieldset class="pick"><legend>' . h($f['label']) . '</legend>';
        foreach ($f['options'] + (!empty($f['empty']) ? [PK_EMPTY => 'Boş'] : []) as $v => $label) {
            $html .= '<label><input type="checkbox" name="' . h($name) . '[]" value="' . h((string) $v) . '"' . (in_array((string) $v, (array) $now, true) ? ' checked' : '') . '><span>' . h($label) . '</span></label>';
        }
        return $html . '</fieldset>';
    }
    $type = $f['type'] === 'date' ? 'date' : 'text';
    $end = fn(string $side, string $say) => '<input type="' . $type . '" name="' . h($name) . '[' . $side . ']" value="' . h((string) ($now[$side] ?? '')) . '"'
        . ($type === 'text' ? ' inputmode="numeric" placeholder="' . $say . '"' : '') . ' aria-label="' . h($f['label'] . ', ' . $say) . '">';
    return '<div class="field"><span>' . h($f['label']) . '</span><div class="range">' . $end('min', 'en az') . $end('max', 'en çok') . '</div></div>';
}

function filter_groups(array $fields, array $query): string
{
    $by = [];
    foreach ($fields as $k => $f) if ($f['filter'] ?? true) $by[$f['group']][$k] = $f;
    $html = '';
    foreach ($by as $group => $items) {
        // Önce yazı, tarih ve sayı kutuları, sonra seçenekler: aynı satırdakiler aynı yükseklikte kalır.
        $boxes = $picks = '';
        foreach ($items as $k => $f) {
            $c = filter_control($k, $f, $query['f'][$k] ?? null);
            if ($f['type'] === 'select') $picks .= $c; else $boxes .= $c;
        }
        $html .= '<section class="fgroup"><h3>' . h($group) . '</h3>' . ($boxes !== '' ? '<div class="fgrid">' . $boxes . '</div>' : '') . ($picks !== '' ? '<div class="fpicks">' . $picks . '</div>' : '') . '</section>';
    }
    return $html;
}

function column_picker(array $fields, array $cols): string
{
    $html = '<fieldset class="pick"><legend>Listede, çıktıda ve Excel dosyasında görünecek sütunlar</legend>';
    foreach ($fields as $k => $f) $html .= '<label><input type="checkbox" name="c[]" value="' . h($k) . '"' . (in_array($k, $cols, true) ? ' checked' : '') . '><span>' . h($f['label']) . '</span></label>';
    return $html . '</fieldset>';
}

/** Uygulanan filtreler; her biri tek tıkla kaldırılır. */
function filter_tags(array $fields, array $query): string
{
    $tags = '';
    $tag = fn(string $text, array $rest) => '<a href="?' . h(pk_query($rest)) . '">' . h($text) . '<span aria-hidden="true">×</span><span class="sr"> filtresini kaldır</span></a>';
    if (isset($query['q'])) $tags .= $tag('Arama: ' . $query['q'], array_diff_key($query, ['q' => 1]));
    foreach (pk_active($fields, $query) as $a) $tags .= $tag($a['label'] . ': ' . $a['text'], pk_without($query, $a['key']));
    return $tags === '' ? '' : '<div class="ftags">' . $tags . '<a class="clear" href="?' . h(pk_query(array_intersect_key($query, ['c' => 1]))) . '">Filtreleri temizle</a></div>';
}

/* ---------- Ekranlar ---------- */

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

    $f = $query['f'] ?? [];
    $keep = array_intersect_key($query, ['c' => 1]);
    $html .= '<nav class="presets" aria-label="Hazır listeler"><a href="?' . h(pk_query($keep)) . '"' . (!$f && !isset($query['q']) ? ' aria-current="true"' : '') . '>Hepsi <b>' . count($all) . '</b></a>';
    $isPreset = false;
    foreach (panel_presets() as $p) {
        $on = $f == $p['query']['f'] && !isset($query['q']);
        $isPreset = $isPreset || $on;
        $html .= '<a href="?' . h(pk_query($p['query'] + $keep)) . '"' . ($on ? ' aria-current="true"' : '') . '>' . h($p['label']) . ' <b>' . count(pk_filter($all, $fields, $p['query'])) . '</b></a>';
    }
    $html .= '</nav>';

    $html .= '<form class="card finder" method="get" data-clean><div class="filters">'
        . '<label class="field search"><span>Ara</span><input type="search" name="q" value="' . h($query['q'] ?? '') . '" placeholder="Ad, kayıt no, e-posta, T.C., kurum, telefon"></label>'
        . '<button class="btn" type="submit">Uygula</button></div>'
        . '<details' . ($f && !$isPreset ? ' open' : '') . '><summary>Tüm filtreler</summary>' . filter_groups($fields, $query) . '<button class="btn" type="submit">Filtreleri uygula</button></details>'
        . '<details><summary>Sütunlar</summary>' . column_picker($fields, $cols) . '<button class="btn" type="submit">Sütunları uygula</button></details></form>'
        . filter_tags($fields, $query);

    if (!$rows) {
        $html .= '<p class="empty">' . ($all ? 'Bu filtreye uyan kayıt yok.' : 'Henüz kayıt gelmedi. Site üzerinden gelen kayıtlar burada listelenir.') . '</p>';
    } else {
        $html .= '<p class="muted">' . $total . ' kayıt</p>' . list_table($fields, $cols, array_slice($rows, ($at - 1) * LIST_PAGE, LIST_PAGE));
        if ($pages > 1) {
            $html .= '<nav class="pager" aria-label="Sayfalar">';
            for ($i = 1; $i <= $pages; $i++) $html .= '<a href="?' . h(pk_query($query, ['s' => $i > 1 ? $i : null])) . '"' . ($i === $at ? ' aria-current="page"' : '') . '>' . $i . '</a>';
            $html .= '</nav>';
        }
    }
    page('Kayıtlar', $html);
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
