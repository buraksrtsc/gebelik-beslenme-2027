<?php
defined('GEBES') or exit;

// Same rules as src/js/lib/validate.mjs. The browser checks are only a convenience;
// these are the ones that decide. tests/php.test.mjs keeps the two in step.

function v_digits($v): string { return preg_replace('/\D/', '', (string) $v); }

function is_valid_email($value): bool
{
    $v = trim((string) $value);
    if ($v === '' || preg_match('/\s/', $v) || strlen($v) > 190) return false;
    $parts = explode('@', $v);
    if (count($parts) !== 2) return false;
    [$local, $domain] = $parts;
    if (!preg_match("/^[A-Za-z0-9!#$%&'*+\\/=?^_`{|}~.-]+$/", $local)) return false;
    if ($local === '' || $local[0] === '.' || substr($local, -1) === '.' || strpos($local, '..') !== false) return false;
    $labels = explode('.', $domain);
    if (count($labels) < 2) return false;
    foreach ($labels as $l) {
        if ($l === '' || !preg_match('/^[a-z0-9-]+$/i', $l) || $l[0] === '-' || substr($l, -1) === '-') return false;
    }
    return (bool) preg_match('/^[a-z]{2,}$/i', end($labels));
}

function is_valid_tckn($value): bool
{
    $v = trim((string) $value);
    if (!preg_match('/^[1-9]\d{10}$/', $v)) return false;
    if (preg_match('/^(\d)\1{10}$/', $v) || in_array($v, ['12345678901', '12345678912', '98765432109', '11223344556'], true)) return false;
    $d = array_map('intval', str_split($v));
    $odd = $d[0] + $d[2] + $d[4] + $d[6] + $d[8];
    $even = $d[1] + $d[3] + $d[5] + $d[7];
    $d10 = ((($odd * 7 - $even) % 10) + 10) % 10;
    $d11 = array_sum(array_slice($d, 0, 10)) % 10;
    return $d[9] === $d10 && $d[10] === $d11;
}

function is_valid_phone($value, bool $foreign = false): bool
{
    $raw = trim((string) $value);
    if (preg_match('/[a-z]/i', $raw)) return false;
    $n = v_digits($raw);
    if ($foreign) return strlen($n) >= 8 && strlen($n) <= 15;
    if (strpos($n, '90') === 0 && strlen($n) === 12) $n = substr($n, 2);
    elseif (strpos($n, '0') === 0 && strlen($n) === 11) $n = substr($n, 1);
    return (bool) preg_match('/^5\d{9}$/', $n);
}

function is_valid_tax_no($value): bool { return (bool) preg_match('/^\d{10}$/', trim((string) $value)); }

function is_valid_birth_date($value, string $todayIso): bool
{
    if (!preg_match('/^(\d{2})\.(\d{2})\.(\d{4})$/', trim((string) $value), $m)) return false;
    [$d, $mo, $y] = [(int) $m[1], (int) $m[2], (int) $m[3]];
    if (!checkdate($mo, $d, $y)) return false;
    [$ty, $tm, $td] = array_map('intval', explode('-', $todayIso));
    $age = $ty - $y - (($tm < $mo || ($tm === $mo && $td < $d)) ? 1 : 0);
    return $age >= 16 && $age <= 106;
}

function is_iso_date($v): bool
{
    return is_string($v) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
}
