<?php
/**
 * Ortak liste çözümü: filtre, sütun ve CSV. Veritabanı ve HTML bilmez.
 * FEKBES, GEBES ve Farmakoloji panellerinde aynı dosya durur; birinde
 * değişirse ötekilere de kopyalanır.
 *
 * Alan: ['label', 'group', 'type' => text|select|date|number, 'options',
 *        'get' => fn(kayıt), 'show' => ?fn(kayıt), 'default' => bool]
 * Sorgu: q = genel arama, f[alan] = filtre, c[] = sütunlar.
 */
declare(strict_types=1);

defined('GEBES') || defined('FK_APP') || exit;

const PK_EMPTY = '__bos';

/* ---------- Metin ---------- */

/** Büyük-küçük harf ve Türkçe harf farkını kaldırır: "Çağrı" ile "cagri" eşleşir. */
function pk_fold(string $s): string
{
    $s = mb_strtolower(strtr($s, ['İ' => 'i', 'I' => 'ı']), 'UTF-8');
    return strtr($s, ['ı' => 'i', "i\u{0307}" => 'i', 'ç' => 'c', 'ğ' => 'g', 'ö' => 'o', 'ş' => 's', 'ü' => 'u']);
}

/** "2.500", "2500 TL" → 2500; sayı yoksa null. */
function pk_number($v): ?int
{
    if (is_int($v)) return $v;
    if (!is_string($v)) return null;
    $s = preg_replace('/,\d{1,2}$/', '', trim(str_ireplace('TL', '', $v)));
    $s = str_replace(['.', ' ', "\u{00A0}"], '', $s);
    return preg_match('/^-?\d{1,9}$/', $s) ? (int) $s : null;
}

function pk_iso($v): ?string
{
    return is_string($v) && preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $v, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $v : null;
}

function pk_day(string $iso): string
{
    return substr($iso, 8, 2) . '.' . substr($iso, 5, 2) . '.' . substr($iso, 0, 4);
}

/* ---------- Filtre ---------- */

/** Sorgudaki geçerli filtreler: alan => temiz değer. Bozuk veya boş olanlar atılır. */
function pk_clean(array $fields, array $query): array
{
    $in = is_array($query['f'] ?? null) ? $query['f'] : [];
    $out = [];
    foreach ($fields as $key => $field) {
        $v = $in[$key] ?? null;
        if ($field['type'] === 'text') {
            if (is_string($v) && trim($v) !== '') $out[$key] = mb_substr(trim($v), 0, 120);
            continue;
        }
        if (!is_array($v)) continue;
        if ($field['type'] === 'select') {
            $ok = array_values(array_unique(array_filter($v, fn($x) => is_string($x) && ($x === PK_EMPTY || isset($field['options'][$x])))));
            if ($ok) $out[$key] = $ok;
            continue;
        }
        $read = $field['type'] === 'date' ? 'pk_iso' : 'pk_number';
        $range = array_filter(['min' => $read($v['min'] ?? null), 'max' => $read($v['max'] ?? null)], fn($x) => $x !== null);
        if ($range) $out[$key] = $range;
    }
    return $out;
}

/** Seçenekli alanda kaydın taşıdığı değerler; hiçbiri yoksa "Boş". */
function pk_have(array $field, array $row): array
{
    $v = $field['get']($row);
    return array_values(array_map('strval', array_filter(is_array($v) ? $v : [$v], fn($x) => $x !== null && $x !== ''))) ?: [PK_EMPTY];
}

/** Her seçenekte kaç kayıt var: seçenek => sayı. */
function pk_counts(array $field, array $rows): array
{
    $n = [];
    foreach ($rows as $row) foreach (array_unique(pk_have($field, $row)) as $v) $n[$v] = ($n[$v] ?? 0) + 1;
    return $n;
}

function pk_match(array $field, array $row, $want): bool
{
    if ($field['type'] === 'select') return (bool) array_intersect(pk_have($field, $row), $want);
    $v = $field['get']($row);
    if ($field['type'] === 'text') return str_contains(pk_fold((string) $v), pk_fold($want));
    if ($v === null || $v === '') return false;
    $v = $field['type'] === 'date' ? substr((string) $v, 0, 10) : (int) $v;
    return (!isset($want['min']) || $v >= $want['min']) && (!isset($want['max']) || $v <= $want['max']);
}

/** Filtreler birlikte uygulanır; aramadaki her kelime bir yazı alanında geçmelidir. */
function pk_filter(array $rows, array $fields, array $query): array
{
    $want = pk_clean($fields, $query);
    $words = is_string($query['q'] ?? null) ? preg_split('/\s+/u', pk_fold(trim($query['q'])), -1, PREG_SPLIT_NO_EMPTY) : [];
    if (!$want && !$words) return array_values($rows);
    $text = array_filter($fields, fn($f) => $f['type'] === 'text');
    return array_values(array_filter($rows, function ($row) use ($want, $words, $fields, $text) {
        foreach ($want as $key => $w) {
            if (!pk_match($fields[$key], $row, $w)) return false;
        }
        if (!$words) return true;
        $hay = pk_fold(implode("\n", array_map(fn($f) => (string) $f['get']($row), $text)));
        foreach ($words as $w) {
            if (!str_contains($hay, $w)) return false;
        }
        return true;
    }));
}

/** Uygulanan filtrelerin okunur hali. */
function pk_active(array $fields, array $query): array
{
    $out = [];
    foreach (pk_clean($fields, $query) as $key => $v) {
        $f = $fields[$key];
        if ($f['type'] === 'text') $text = $v;
        elseif ($f['type'] === 'select') $text = implode(', ', array_map(fn($x) => $x === PK_EMPTY ? 'Boş' : $f['options'][$x], $v));
        else {
            $date = $f['type'] === 'date';
            $say = fn($x) => $date ? pk_day($x) : number_format($x, 0, ',', '.');
            $text = isset($v['min'], $v['max'])
                ? ($v['min'] === $v['max'] ? $say($v['min']) : $say($v['min']) . ' – ' . $say($v['max']))
                : (isset($v['min']) ? ($date ? $say($v['min']) . ' ve sonrası' : 'en az ' . $say($v['min']))
                    : ($date ? $say($v['max']) . ' ve öncesi' : 'en çok ' . $say($v['max'])));
        }
        $out[] = ['key' => $key, 'label' => $f['label'], 'text' => $text];
    }
    return $out;
}

/* ---------- Adres ---------- */

/** Arama, filtre ve sütunları taşıyan sorgu; $over eklenir. */
function pk_query(array $query, array $over = []): string
{
    $keep = array_filter(array_intersect_key($query, ['q' => 1, 'f' => 1, 'c' => 1]), fn($v) => $v !== '' && $v !== []);
    return http_build_query(array_filter(array_merge($keep, $over), fn($v) => $v !== null));
}

/** Aynı sorgu, bir filtre eksik. */
function pk_without(array $query, string $key): array
{
    if (is_array($query['f'] ?? null)) {
        unset($query['f'][$key]);
        if (!$query['f']) unset($query['f']);
    }
    return $query;
}

/* ---------- Sütun ve hücre ---------- */

function pk_columns(array $fields, array $query): array
{
    $pick = array_filter(is_array($query['c'] ?? null) ? $query['c'] : [], 'is_string');
    $cols = array_values(array_filter(array_keys($fields), fn($k) => in_array($k, $pick, true)));
    return $cols ?: array_keys(array_filter($fields, fn($f) => !empty($f['default'])));
}

function pk_value(array $field, array $row)
{
    if (isset($field['show'])) return $field['show']($row);
    $v = $field['get']($row);
    if ($v === null || $v === '' || $v === []) return '';
    if ($field['type'] === 'select') return implode(', ', array_map(fn($x) => $field['options'][$x] ?? (string) $x, is_array($v) ? $v : [$v]));
    if ($field['type'] === 'date') return pk_day((string) $v) . (strlen((string) $v) > 10 && !empty($field['time']) ? ' ' . substr((string) $v, 11, 5) : '');
    return $field['type'] === 'number' ? (int) $v : (string) $v;
}

/** Ekranda ve kâğıtta görünen metin. */
function pk_cell(array $field, array $row): string
{
    $v = pk_value($field, $row);
    return is_int($v) ? number_format($v, 0, ',', '.') : $v;
}

/* ---------- CSV ---------- */

/** Formül gibi başlayan metin Excel'de çalışmasın diye ' ile başlatılır. */
function pk_csv_cell(string|int $v): string
{
    if (is_int($v)) return (string) $v;
    if ($v !== '' && strpbrk($v[0], "=+-@\t\r") !== false) $v = "'" . $v;
    return strpbrk($v, ";\"\r\n") !== false ? '"' . str_replace('"', '""', $v) . '"' : $v;
}

function pk_csv(array $fields, array $cols, array $rows): string
{
    $line = fn(array $cells) => implode(';', array_map('pk_csv_cell', $cells)) . "\r\n";
    $out = "\xEF\xBB\xBF" . $line(array_map(fn($k) => $fields[$k]['label'], $cols));
    foreach ($rows as $row) $out .= $line(array_map(fn($k) => pk_value($fields[$k], $row), $cols));
    return $out;
}

// ---------------------------------------------------------------- rooms

/**
 * Rooms from the list of people and the pairs [[idA, idB], …].
 * A double room with nobody else in it is "waiting".
 */
function pk_rooms(array $people, array $pairs): array
{
    $by = $mate = $rooms = $done = [];
    foreach ($people as $p) $by[$p['id']] = $p;
    foreach ($pairs as [$a, $b]) if (isset($by[$a], $by[$b])) {
        $mate[$a] = $b;
        $mate[$b] = $a;
    }
    $guest = fn(array $p, ?string $name = null) => ['id' => $p['id'], 'name' => $name ?? $p['name'], 'org' => $name === null ? $p['org'] : '', 'in' => $p['in'], 'out' => $p['out']];
    foreach ($by as $id => $p) {
        if (isset($done[$id])) continue;
        $guests = [$guest($p)];
        if ($p['companion'] !== '') $guests[] = $guest($p, $p['companion']);
        elseif (isset($mate[$id])) {
            $guests[] = $guest($by[$mate[$id]]);
            $done[$mate[$id]] = true;
        }
        $in = array_filter(array_column($guests, 'in'));
        $out = array_filter(array_column($guests, 'out'));
        $rooms[] = ['type' => $p['room'], 'hotel' => $p['hotel'], 'in' => $in ? min($in) : '', 'out' => $out ? max($out) : '',
            'state' => $p['room'] === 'double' && count($guests) < 2 ? 'waiting' : 'full', 'guests' => $guests, 'wish' => $p['wish']];
    }
    return $rooms;
}

/** Rooms and people per night; the night of departure is not counted. @return array<string, array{single: int, double: int, waiting: int, guests: int}> */
function pk_nights(array $rooms): array
{
    $nights = [];
    foreach ($rooms as $room) {
        $here = [];
        foreach ($room['guests'] as $g) {
            if ($g['in'] === '' || $g['out'] === '') continue;
            for ($d = $g['in'], $i = 0; $d < $g['out'] && $i < 60; $d = date('Y-m-d', strtotime($d . ' +1 day')), $i++) $here[$d] = ($here[$d] ?? 0) + 1;
        }
        foreach ($here as $d => $n) {
            $nights[$d] ??= ['single' => 0, 'double' => 0, 'waiting' => 0, 'guests' => 0];
            $nights[$d][$room['state'] === 'waiting' ? 'waiting' : $room['type']]++;
            $nights[$d]['guests'] += $n;
        }
    }
    ksort($nights);
    return $nights;
}
