<?php
// CRM hesabıyla giriş (Simple Event CRM tek oturum).
//   sso.php?next=<yol>  → CRM'e gider; CRM oturumu varsa şifre sorulmadan geri döner.
//   sso.php?token=...   → CRM'in imzalı biletini doğrular, panel oturumunu açar.
// CRM kullanıcıları panelde "crm:<kullanıcı adı>" hesabıyla tutulur; bu hesapların şifresi yoktur,
// yetkisi her girişte CRM'den gelir (CRM admin ve yönetici → Yönetici, diğerleri → Görüntüleyen).
// Panelde elle açılan dış kullanıcılar (e-posta + şifre) olduğu gibi çalışmaya devam eder.
require dirname(__DIR__) . '/api/lib/bootstrap.php';
require __DIR__ . '/lib.php';
require __DIR__ . '/crm-sso.php';

const PANEL_CRM_AUD = 'gebes2027';

$dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/yonetim/sso.php')), '/');
$home = $dir . '/';
if (!app_ready()) crmsso_error_page('Panel henüz kurulmadı: sunucu ayarları (veritabanı) eksik.', $home, 503);

$cfg = app_config()['crmSso'] ?? [];
$cfg = is_array($cfg) ? $cfg : [];
$sso = [
    'aud' => (string) ($cfg['aud'] ?? PANEL_CRM_AUD),
    'authorizeUrl' => (string) ($cfg['authorizeUrl'] ?? 'https://simpleevent.com.tr/crm/api/sso.php'),
    'keyUrl' => (string) ($cfg['keyUrl'] ?? ''),
    'publicKey' => (string) ($cfg['publicKey'] ?? ''),
    'dataDir' => dirname(__DIR__) . '/api/data',
    'cookiePath' => $home,
    'secure' => is_https(),
];

$token = is_string($_GET['token'] ?? null) ? $_GET['token'] : '';
if ($token === '') {
    $next = is_string($_GET['next'] ?? null) ? $_GET['next'] : '';
    header('Cache-Control: no-store');
    header('Referrer-Policy: no-referrer');
    header('Location: ' . crmsso_begin($sso, crmsso_safe_next($next, $dir, '')), true, 302);
    exit;
}

panel_session();
try {
    $result = crmsso_finish($sso, $token);
} catch (CrmSsoError $e) {
    crmsso_error_page($e->getMessage(), $home);
}
$claims = $result['claims'];
$email = 'crm:' . mb_strtolower($claims['sub']);
$name = mb_substr($claims['name'], 0, 120);
$role = $claims['role'] === 'admin' ? 'admin' : 'viewer';

$u = db_one('SELECT * FROM users WHERE email = ?', [$email]);
if ($u && (int) $u['active'] !== 1) {
    crmsso_error_page('CRM hesabınızın bu paneldeki erişimi kapatılmış. Panel yöneticisine başvurun.', $home, 403);
}
if (!$u) {
    // Şifresi kimsenin bilmediği rastgele bir değer: bu hesapla e-posta/şifre girişi yapılamaz.
    db_run('INSERT INTO users (email, name, role, pass_hash, active, created_at) VALUES (?, ?, ?, ?, 1, ?)',
        [$email, $name, $role, password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT), now()]);
    $u = db_one('SELECT * FROM users WHERE email = ?', [$email]);
    audit((int) $u['id'], null, 'user_create', "$email ($role, CRM)");
} elseif ($u['role'] !== $role || $u['name'] !== $name) {
    db_run('UPDATE users SET role = ?, name = ? WHERE id = ?', [$role, $name, $u['id']]);
    if ($u['role'] !== $role) audit((int) $u['id'], null, 'user_role', "$email → $role (CRM)");
    $u = db_one('SELECT * FROM users WHERE id = ?', [$u['id']]);
}
db_run('UPDATE users SET last_login_at = ? WHERE id = ?', [now(), $u['id']]);
sign_in($u);
audit((int) $u['id'], null, 'login', 'CRM');
crmsso_landing(crmsso_safe_next($result['next'], $dir, $home));
