<?php
defined('GEBES') or exit;

// Admin panel plumbing: session, roles, CSRF, login throttle, page frame.

const ROLES = ['viewer' => 'Görüntüleyen', 'editor' => 'Düzenleyen', 'admin' => 'Yönetici'];
const ROLE_RANK = ['viewer' => 1, 'editor' => 2, 'admin' => 3];
const STATUS_LABEL = ['pending' => 'Ödeme bekleniyor', 'paid' => 'Ödendi', 'confirmed' => 'Kesinleşti', 'cancelled' => 'İptal'];
const PAY_LABEL = ['none' => 'Ödenmedi', 'short' => 'Eksik', 'exact' => 'Tam', 'over' => 'Fazla'];
const PANEL_TITLE = 'Kayıt paneli';
const IDLE_LIMIT = 7200;

// Registrations with what has been paid so far: "FROM registrations r", paid sum in p.paid.
const PAID_SUB = '(SELECT registration_id, SUM(amount) AS paid FROM payments GROUP BY registration_id)';
const REG_FROM = 'registrations r LEFT JOIN ' . PAID_SUB . ' p ON p.registration_id = r.id';

// Audit actions in Turkish; payment, confirm_mail, confirm_fail and resend_received are from before the payments list.
const AUDIT_LABEL = [
    'created' => 'Kayıt oluşturuldu', 'payment' => 'Ödeme girildi', 'payment_add' => 'Ödeme eklendi', 'payment_del' => 'Ödeme silindi',
    'edit' => 'Kayıt düzenlendi', 'mail' => 'Mail gönderimi', 'confirm_mail' => 'Onay maili gönderildi', 'confirm_fail' => 'Onay maili gönderilemedi',
    'resend_received' => 'Ödeme talimatı yeniden gönderildi', 'cancel' => 'İptal edildi', 'restore' => 'İptal geri alındı', 'note' => 'Not güncellendi',
    'room_pair' => 'Oda eşleştirildi', 'room_split' => 'Oda ayrıldı',
];

function panel_headers(): void
{
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    header('X-Robots-Tag: noindex, nofollow');
    header("Content-Security-Policy: default-src 'self'; style-src 'self' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; img-src 'self' data:; frame-ancestors 'none'; form-action 'self'; base-uri 'none'");
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ($_SERVER['SERVER_PORT'] ?? '') === '443'
        || strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
}

function panel_session(): void
{
    $path = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/yonetim/index.php'), '/') . '/';
    session_name('gebes_panel');
    session_set_cookie_params(['lifetime' => 0, 'path' => $path, 'secure' => is_https(), 'httponly' => true, 'samesite' => 'Strict']);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();
    if (!empty($_SESSION['uid']) && time() - ($_SESSION['seen'] ?? 0) > IDLE_LIMIT) {
        $_SESSION = [];
        session_regenerate_id(true);
        flash('Oturumunuz uzun süre işlem yapılmadığı için kapandı. Yeniden giriş yapın.', 'warn');
    }
    $_SESSION['seen'] = time();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function me(): ?array
{
    static $u = false;
    if ($u === false) {
        $u = null;
        if (!empty($_SESSION['uid'])) {
            $u = db_one('SELECT * FROM users WHERE id = ? AND active = 1', [(int) $_SESSION['uid']]);
            // A password change or reset ends every other session of that account.
            if (!$u || !hash_equals(pass_stamp($u['pass_hash']), (string) ($_SESSION['ps'] ?? ''))) { $_SESSION = ['csrf' => $_SESSION['csrf'] ?? bin2hex(random_bytes(32)), 'seen' => time()]; $u = null; }
        }
    }
    return $u;
}

function pass_stamp(string $hash): string { return substr(hash('sha256', $hash), 0, 16); }

// Starts a signed-in session for a user (after login, setup or a password change).
function sign_in(array $u): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = (int) $u['id'];
    $_SESSION['ps'] = pass_stamp($u['pass_hash']);
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function can(string $role): bool
{
    $u = me();
    return $u && ROLE_RANK[$u['role']] >= ROLE_RANK[$role];
}

function require_role(string $role): void
{
    if (!can($role)) {
        flash('Bu işlem için yetkiniz yok.', 'error');
        go('?');
    }
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">';
}

function check_csrf(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        flash('Form süresi doldu. Sayfayı yenileyip yeniden deneyin.', 'error');
        go('?');
    }
}

function flash(string $msg, string $kind = 'ok'): void { $_SESSION['flash'][] = [$kind, $msg]; }

function go(string $q): void
{
    header('Location: ' . ($q === '' ? '?' : $q), true, 303);
    exit;
}

function post(string $k, int $max = 500): string
{
    $v = $_POST[$k] ?? '';
    if (!is_string($v)) return '';
    return mb_substr(trim((string) preg_replace('/[^\P{C}\n]/u', '', str_replace("\r\n", "\n", $v))), 0, $max);
}

// A posted value as typed (passwords, keys); anything that is not a string counts as empty.
function post_raw(string $k): string
{
    $v = $_POST[$k] ?? '';
    return is_string($v) ? $v : '';
}

function new_password(): string
{
    $abc = 'abcdefghijkmnopqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $p = '';
    for ($i = 0; $i < 14; $i++) $p .= $abc[random_int(0, strlen($abc) - 1)];
    return $p;
}

// Eight failed tries from one address, or thirty against one account, in 15 minutes, then a pause.
// The account limit is higher so a stranger cannot lock a colleague out on their own.
function login_blocked(string $email): bool
{
    $since = date('Y-m-d H:i:s', time() - 900);
    $ip = db_one('SELECT COUNT(*) AS n FROM login_attempts WHERE created_at > ? AND ip = ?', [$since, client_ip()]);
    $acc = db_one('SELECT COUNT(*) AS n FROM login_attempts WHERE created_at > ? AND email = ?', [$since, $email]);
    return (int) $ip['n'] >= 8 || (int) $acc['n'] >= 30;
}

// CRM'den gelen hesaplar ("crm:<kullanıcı adı>") yalnız CRM ile giriş yapar (sso.php).
function is_crm_email(string $email): bool { return str_starts_with(strtolower(trim($email)), 'crm:'); }
function is_crm_user(array $u): bool { return is_crm_email((string) $u['email']); }

function login_try(string $email, string $pass): ?array
{
    if (is_crm_email($email)) return null;
    $u = db_one('SELECT * FROM users WHERE email = ?', [$email]);
    // Same work whether or not the account exists, so timing does not reveal accounts.
    // A real hash of a random string, so an unknown e-mail costs the same check as a real one.
    static $dummy = '$2y$12$DjOQ6P.XredshjTzMkW6xOepLXLxO9p7bnnoffwsdewZFPReDcq0G';
    $hash = $u['pass_hash'] ?? $dummy;
    $ok = password_verify($pass, $hash) && $u && (int) $u['active'] === 1;
    if (!$ok) {
        db_run('INSERT INTO login_attempts (ip, email, created_at) VALUES (?, ?, ?)', [client_ip(), $email, now()]);
        return null;
    }
    db_run('DELETE FROM login_attempts WHERE email = ?', [$email]);
    if (password_needs_rehash($u['pass_hash'], PASSWORD_DEFAULT)) {
        db_run('UPDATE users SET pass_hash = ? WHERE id = ?', [password_hash($pass, PASSWORD_DEFAULT), $u['id']]);
    }
    db_run('UPDATE users SET last_login_at = ? WHERE id = ?', [now(), $u['id']]);
    return $u;
}

function status_badge(string $s): string
{
    return '<span class="badge badge-' . h($s) . '">' . h(STATUS_LABEL[$s] ?? $s) . '</span>';
}

function dt(?string $s): string
{
    if (!$s) return '–';
    $d = substr($s, 8, 2) . '.' . substr($s, 5, 2) . '.' . substr($s, 0, 4);
    return strlen($s) > 10 ? $d . ' ' . substr($s, 11, 5) : $d;
}

function pay_badge(string $state): string
{
    return '<span class="badge badge-' . h($state) . '">' . h(PAY_LABEL[$state] ?? $state) . '</span>';
}

function pay_state(int $paid, int $due): string
{
    return $paid === 0 ? 'none' : ($paid < $due ? 'short' : ($paid === $due ? 'exact' : 'over'));
}

function page(string $title, string $body, bool $chrome = true, string $class = ''): void
{
    panel_headers();
    $u = me();
    $flash = '';
    foreach ($_SESSION['flash'] ?? [] as [$k, $m]) $flash .= '<p class="flash flash-' . h($k) . '" role="status">' . h($m) . '</p>';
    unset($_SESSION['flash']);
    $nav = '';
    if ($chrome && $u) {
        $p = $_GET['p'] ?? '';
        $link = function (string $href, string $label, bool $on) {
            return '<a href="' . h($href) . '"' . ($on ? ' aria-current="page"' : '') . '>' . h($label) . '</a>';
        };
        $nav = '<header class="top"><div class="top-in"><a class="brand" href="?">Kayıt paneli<span>Gebelik ve Beslenme 2027</span></a><nav>'
            . $link('?', 'Kayıtlar', in_array($p, ['', 'kayit', 'duzenle', 'yazdir', 'onizleme', 'toplu', 'toplu-is', 'yaka'], true))
            . $link('?p=odalar', 'Odalar', in_array($p, ['odalar', 'oda-listesi', 'geceler'], true))
            . $link('?p=giris', 'Kapıda giriş', $p === 'giris')
            . (can('admin') ? $link('?p=kullanicilar', 'Kullanıcılar', $p === 'kullanicilar') : '')
            . $link('?p=hesap', 'Hesabım', $p === 'hesap')
            . '</nav><form method="post" action="?p=cikis" class="logout">' . csrf_field()
            . '<span>' . h($u['name']) . ' · ' . h(ROLES[$u['role']]) . '</span><button type="submit" class="btn btn-quiet">Çıkış</button></form></div></header>';
    }
    echo '<!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<meta name="robots" content="noindex, nofollow"><title>' . h($title) . ' · ' . PANEL_TITLE . '</title>'
        . '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap">'
        . '<link rel="stylesheet" href="admin.css?v=3"><link rel="stylesheet" href="panel-kit.css?v=3"><script src="admin.js?v=2" defer></script></head><body' . ($class !== '' ? ' class="' . h($class) . '"' : '') . '>'
        . $nav . '<main class="main' . ($chrome && $u ? '' : ' main-narrow') . '">' . $flash . $body . '</main></body></html>';
    exit;
}
