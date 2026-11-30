<?php
// Shared start-up for the registration API and the admin panel (/yonetim/).
// Settings come from api/config.php, which the deploy writes from GitHub secrets;
// it is never in the repository.
define('GEBES', true);
date_default_timezone_set('Europe/Istanbul');
mb_internal_encoding('UTF-8');
// Errors go to the server log, never to the visitor (some shared hosts turn display on).
ini_set('display_errors', '0');
ini_set('log_errors', '1');

require __DIR__ . '/db.php';
require __DIR__ . '/validate.php';
require __DIR__ . '/pricing.php';
require __DIR__ . '/registration.php';
require __DIR__ . '/mailer.php';
require __DIR__ . '/mails.php';

function app_config(): array
{
    static $c = null;
    if ($c === null) {
        $f = dirname(__DIR__) . '/config.php';
        $c = is_file($f) ? (require $f) : [];
        if (!is_array($c)) $c = [];
    }
    return $c;
}

function app_ready(): bool
{
    return !empty(app_config()['db']['dsn']);
}

// content/registration.json plus the TR/EN form texts, written by build.mjs.
function reg_bundle(): array
{
    static $b = null;
    if ($b === null) {
        $raw = @file_get_contents(dirname(__DIR__) . '/data/reg.json');
        $b = $raw ? json_decode($raw, true) : null;
        if (!is_array($b)) throw new RuntimeException('reg.json missing');
    }
    return $b;
}

function reg_cfg(): array { return reg_bundle()['cfg']; }

function reg_txt(string $lang): array
{
    $b = reg_bundle();
    return $b[$lang === 'en' ? 'en' : 'tr'];
}

function now(): string { return date('Y-m-d H:i:s'); }
function today(): string { return date('Y-m-d'); }

function h($s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function money($n, string $lang = 'tr'): string
{
    $n = (int) $n;
    return ($lang === 'en' ? number_format($n, 0, '.', ',') : number_format($n, 0, ',', '.')) . ' ₺';
}

function client_ip(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    if (!filter_var($ip, FILTER_VALIDATE_IP)) return '0.0.0.0';
    // One IPv6 home or phone gets a whole /64, so limits count the /64, not the address.
    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
        $bin = substr(inet_pton($ip), 0, 8) . str_repeat("\0", 8);
        return inet_ntop($bin) . '/64';
    }
    return $ip;
}

function site_url(string $path = ''): string
{
    $base = rtrim((string) (app_config()['siteUrl'] ?? ''), '/') . '/';
    return $base . ltrim($path, '/');
}
