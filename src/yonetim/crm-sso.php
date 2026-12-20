<?php
declare(strict_types=1);

// CRM ile giriş: panel tarafı (biletin doğrulanması).
//
// Bu dosyanın asıl kopyası CRM deposunda: tools/sso/crm-sso-client.php. Panellerdeki kopyalar
// (GEBES, Farmakoloji, 35.FEKBES, SEAS, Beach Sprint) bununla aynı tutulur; değişiklik önce burada yapılır.
//
// Panel yapılandırması ($c):
//   aud          CRM'deki kayıt adı (ör. 'gebes2027')
//   authorizeUrl CRM'in giriş adresi (https://simpleevent.com.tr/crm/api/sso.php)
//   keyUrl       açık anahtar adresi (boşsa authorizeUrl?action=public-key)
//   publicKey    isteğe bağlı: base64 açık anahtar sabitlenir, CRM'den indirilmez
//   dataDir      web'den kapalı, yazılabilir klasör (anahtar önbelleği ve kullanılmış bilet listesi)
//   cookiePath   state çerezinin yolu (callback adresinin klasörü)
//   secure       çerez yalnız https ile gönderilsin mi
//
// Güvenlik: bilet Ed25519 ile CRM'in gizli anahtarıyla imzalıdır. Burada imza, hedef (aud), veren
// (iss), süre, tarayıcıdaki state çereziyle eşleşme (giriş CSRF'ine karşı) ve tek kullanım denetlenir.

if (count(get_included_files()) === 1) { http_response_code(404); exit; }

final class CrmSsoError extends RuntimeException {}

const CRMSSO_ISSUER = 'simple-crm';
const CRMSSO_SUMMARY_ISSUER = 'simple-crm-summary';
const CRMSSO_MAX_AGE = 120;     // biletin verilişinden bu yana en çok geçebilecek süre (sn)
const CRMSSO_SKEW = 30;         // saat farkı payı (sn)
const CRMSSO_STATE_TTL = 600;   // panelden CRM'e gidip dönme süresi (sn)

function crmsso_b64u(string $bin): string
{
    return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
}

function crmsso_unb64u(string $s): string
{
    if ($s === '' || !preg_match('/^[A-Za-z0-9_-]+$/', $s)) throw new CrmSsoError('Bilet biçimi bozuk.');
    $bin = base64_decode(strtr($s, '-_', '+/') . str_repeat('=', (4 - strlen($s) % 4) % 4), true);
    if ($bin === false) throw new CrmSsoError('Bilet biçimi bozuk.');
    return $bin;
}

function crmsso_cookie_name(array $c): string
{
    return 'crmsso_' . preg_replace('/[^a-z0-9]/', '', strtolower((string)$c['aud']));
}

function crmsso_authorize_url(array $c): string
{
    return (string)$c['authorizeUrl'];
}

/**
 * Girişi başlatır: tek kullanımlık state üretip çereze yazar, kullanıcının gideceği CRM adresini döner.
 * $next: girişten sonra açılacak panel içi yol (doğrulamasını çağıran yapar).
 */
function crmsso_begin(array $c, string $next = ''): string
{
    $state = crmsso_b64u(random_bytes(24));
    setcookie(crmsso_cookie_name($c), $state . '.' . crmsso_b64u($next), [
        'expires' => time() + CRMSSO_STATE_TTL,
        'path' => (string)($c['cookiePath'] ?? '/'),
        'secure' => (bool)($c['secure'] ?? true),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    $url = crmsso_authorize_url($c);
    return $url . (str_contains($url, '?') ? '&' : '?') . http_build_query(['aud' => (string)$c['aud'], 'state' => $state]);
}

/** State çerezini okur ve siler. @return array{0: string, 1: string} [state, next] */
function crmsso_take_state(array $c): array
{
    $name = crmsso_cookie_name($c);
    $raw = (string)($_COOKIE[$name] ?? '');
    setcookie($name, '', [
        'expires' => time() - 3600,
        'path' => (string)($c['cookiePath'] ?? '/'),
        'secure' => (bool)($c['secure'] ?? true),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    unset($_COOKIE[$name]);
    $parts = explode('.', $raw, 2);
    $state = $parts[0] ?? '';
    if (!preg_match('/^[A-Za-z0-9_-]{22,64}$/', $state)) return ['', ''];
    $next = '';
    if (isset($parts[1]) && $parts[1] !== '') {
        try { $next = crmsso_unb64u($parts[1]); } catch (CrmSsoError $e) { $next = ''; }
    }
    return [$state, $next];
}

/**
 * İki bilet türünün ortak denetimi: biçim, imza, veren ($issuer), hedef (aud) ve süre. Tek kullanım
 * burada işaretlenmez; çağıran kendi denetimlerini bitirince crmsso_burn ile işaretler.
 */
function crmsso_claims(array $c, string $token, string $issuer): array
{
    if (strlen($token) > 4096) throw new CrmSsoError('Bilet biçimi bozuk.');
    $parts = explode('.', $token);
    if (count($parts) !== 4 || $parts[0] !== 'v1' || !preg_match('/^[0-9a-f]{16}$/', $parts[1])) {
        throw new CrmSsoError('Bilet biçimi bozuk.');
    }
    [, $kid, $payloadB64, $sigB64] = $parts;
    $sig = crmsso_unb64u($sigB64);
    if (strlen($sig) !== 64) throw new CrmSsoError('Bilet imzası geçersiz.');

    $publicKey = crmsso_public_key($c, $kid);
    if (!sodium_crypto_sign_verify_detached($sig, 'v1.' . $kid . '.' . $payloadB64, $publicKey)) {
        throw new CrmSsoError('Bilet imzası geçersiz.');
    }

    $claims = json_decode(crmsso_unb64u($payloadB64), true);
    if (!is_array($claims)) throw new CrmSsoError('Bilet içeriği okunamadı.');
    $now = time();
    $iat = (int)($claims['iat'] ?? 0);
    $exp = (int)($claims['exp'] ?? 0);
    if (($claims['iss'] ?? '') !== $issuer) throw new CrmSsoError('Bilet bu CRM\'den değil.');
    if (($claims['aud'] ?? '') !== (string)$c['aud']) throw new CrmSsoError('Bilet bu panel için verilmemiş.');
    if ($exp < $now - CRMSSO_SKEW || $iat > $now + CRMSSO_SKEW || $iat < $now - CRMSSO_MAX_AGE) {
        throw new CrmSsoError('Biletin süresi doldu. Yeniden deneyin.');
    }
    return $claims;
}

/** Bileti bir daha kullanılamaz yapar; numarası bozuksa ya da kullanılmışsa hata atar. */
function crmsso_burn(array $c, array $claims): void
{
    $jti = is_string($claims['jti'] ?? null) ? $claims['jti'] : '';
    if (!preg_match('/^[A-Za-z0-9_-]{16,64}$/', $jti)) throw new CrmSsoError('Bilet biçimi bozuk.');
    if (!crmsso_consume($c, $jti, (int)($claims['exp'] ?? 0))) throw new CrmSsoError('Bu bilet daha önce kullanılmış.');
}

/**
 * Giriş biletini doğrular. Başarıda ['claims' => [...], 'next' => '...'] döner; her hatada CrmSsoError atar.
 * claims: sub (CRM kullanıcı adı), name, role ('admin' | 'viewer'), crmRole.
 */
function crmsso_finish(array $c, string $token): array
{
    [$state, $next] = crmsso_take_state($c);
    if ($state === '') throw new CrmSsoError('Giriş isteği bulunamadı ya da süresi doldu. Yeniden deneyin.');

    $claims = crmsso_claims($c, $token, CRMSSO_ISSUER);
    if (!is_string($claims['nonce'] ?? null) || !hash_equals($state, $claims['nonce'])) {
        throw new CrmSsoError('Giriş isteği bu tarayıcıda başlatılmamış. Yeniden deneyin.');
    }
    $sub = (string)($claims['sub'] ?? '');
    if (!preg_match('/^[A-Za-z0-9._@-]{1,120}$/', $sub)) throw new CrmSsoError('Bilette kullanıcı adı geçersiz.');
    if (!in_array($claims['role'] ?? '', ['admin', 'viewer'], true)) throw new CrmSsoError('Bilette rol geçersiz.');
    crmsso_burn($c, $claims);

    $claims['name'] = trim(preg_replace('/[\x00-\x1F\x7F]/u', '', (string)($claims['name'] ?? '')) ?? '');
    if ($claims['name'] === '') $claims['name'] = $sub;
    return ['claims' => $claims, 'next' => $next];
}

// ---------- Özet (CRM panelindeki "İşlerin özeti") ----------
// CRM sunucusu panelin özet adresine ayrı türde (iss = simple-crm-summary) bir biletle istek atar.
// Panel yalnız toplam sayı döner; kişi bilgisi dönmez. Giriş bileti burada, özet bileti girişte geçmez.

/** Özet biletini doğrular ve kullanılmış yapar. Her hatada CrmSsoError atar. */
function crmsso_verify_summary(array $c, string $token): array
{
    $claims = crmsso_claims($c, $token, CRMSSO_SUMMARY_ISSUER);
    crmsso_burn($c, $claims);
    return $claims;
}

/** Bilet yalnız başlıktan okunur (adreste dursa sunucu günlüğüne yazılırdı). Bazı sunucular Authorization'ı iletmez. */
function crmsso_summary_token(): string
{
    foreach (['HTTP_AUTHORIZATION', 'REDIRECT_HTTP_AUTHORIZATION'] as $k) {
        if (preg_match('/^Bearer\s+(\S+)$/i', (string)($_SERVER[$k] ?? ''), $m)) return $m[1];
    }
    return trim((string)($_SERVER['HTTP_X_CRM_TOKEN'] ?? ''));
}

/** Yanıtın biçimi: yalnız bu anahtarlar çıkar. Ödemesi olmayan işte tutar alanları null kalır. */
function crmsso_summary_data(array $t): array
{
    $num = static fn(string $k) => isset($t[$k]) ? round((float)$t[$k], 2) : null;
    return [
        'v' => 1,
        'registrations' => (int)($t['registrations'] ?? 0),
        'cancelled' => (int)($t['cancelled'] ?? 0),
        'paid' => $num('paid'),
        'due' => $num('due'),
        'left' => $num('left'),
        'currency' => isset($t['currency']) ? (string)$t['currency'] : null,
        'paidCount' => isset($t['paidCount']) ? (int)$t['paidCount'] : null,
        'updatedAt' => date(DATE_ATOM),
    ];
}

/** Özet adresinin tamamı: geçersiz bilette 403 ve boş gövde; geçerlide $totals() sonucunu JSON yazar. */
function crmsso_summary_respond(array $c, callable $totals): void
{
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    header('X-Robots-Tag: noindex');
    try {
        crmsso_verify_summary($c, crmsso_summary_token());
    } catch (CrmSsoError $e) {
        http_response_code(403);
        exit;
    }
    $json = json_encode(crmsso_summary_data($totals()));
    header('Content-Type: application/json; charset=utf-8');
    echo $json;
    exit;
}

/** Açık anahtarı bulur: sabitlenmiş, önbellekte ya da CRM'den (yalnız kid değiştiyse, dakikada bir). */
function crmsso_public_key(array $c, string $kid): string
{
    if (!function_exists('sodium_crypto_sign_verify_detached')) {
        throw new CrmSsoError('Sunucuda PHP sodium eklentisi yok; CRM ile giriş kullanılamaz.');
    }
    $kidOf = static fn(string $pk): string => substr(hash('sha256', $pk), 0, 16);

    if (!empty($c['publicKey'])) {
        $pk = base64_decode((string)$c['publicKey'], true);
        if (!is_string($pk) || strlen($pk) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) throw new CrmSsoError('Panel ayarındaki CRM açık anahtarı bozuk.');
        if (!hash_equals($kidOf($pk), $kid)) throw new CrmSsoError('Bilet bilinmeyen bir anahtarla imzalanmış.');
        return $pk;
    }

    $dir = rtrim((string)$c['dataDir'], '/');
    $file = $dir . '/crm-sso-key.json';
    $cache = is_file($file) ? json_decode((string)file_get_contents($file), true) : null;
    $cache = is_array($cache) ? $cache : [];
    $cached = base64_decode((string)($cache['publicKey'] ?? ''), true);
    if (is_string($cached) && strlen($cached) === SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES && hash_equals($kidOf($cached), $kid)) {
        return $cached;
    }
    if ((int)($cache['triedAt'] ?? 0) > time() - 60) throw new CrmSsoError('CRM anahtarı doğrulanamadı. Bir dakika sonra yeniden deneyin.');

    $cache['triedAt'] = time();
    @file_put_contents($file, json_encode($cache), LOCK_EX);

    $keyUrl = (string)($c['keyUrl'] ?? '');
    if ($keyUrl === '') {
        $base = crmsso_authorize_url($c);
        $keyUrl = $base . (str_contains($base, '?') ? '&' : '?') . 'action=public-key';
    }
    $body = crmsso_http_get($keyUrl);
    $data = json_decode((string)$body, true);
    $pk = base64_decode((string)($data['publicKey'] ?? ''), true);
    if (!is_string($pk) || strlen($pk) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) throw new CrmSsoError('CRM açık anahtarı alınamadı.');
    if (!hash_equals($kidOf($pk), $kid)) throw new CrmSsoError('Bilet bilinmeyen bir anahtarla imzalanmış.');

    @file_put_contents($file, json_encode(['publicKey' => base64_encode($pk), 'kid' => $kid, 'fetchedAt' => time(), 'triedAt' => time()]), LOCK_EX);
    @chmod($file, 0600);
    return $pk;
}

function crmsso_http_get(string $url): string
{
    $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
    $host = strtolower((string)parse_url($url, PHP_URL_HOST));
    // Düz http yalnız yerel denemede kabul edilir; canlıda anahtar her zaman doğrulanmış https ile gelir.
    if ($scheme !== 'https' && !($scheme === 'http' && in_array($host, ['localhost', '127.0.0.1'], true))) {
        throw new CrmSsoError('CRM anahtar adresi https olmalı.');
    }
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS | CURLPROTO_HTTP,
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
        ]);
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if (PHP_VERSION_ID < 80000) curl_close($ch);
        if (!is_string($body) || $code !== 200) throw new CrmSsoError('CRM açık anahtarı alınamadı.');
        return $body;
    }
    $ctx = stream_context_create([
        'http' => ['timeout' => 5, 'follow_location' => 0, 'header' => "Accept: application/json\r\n"],
        'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
    ]);
    $body = @file_get_contents($url, false, $ctx);
    if (!is_string($body)) throw new CrmSsoError('CRM açık anahtarı alınamadı.');
    return $body;
}

/** Bileti kullanılmış olarak işaretler; daha önce kullanıldıysa false döner. */
function crmsso_consume(array $c, string $jti, int $exp): bool
{
    $file = rtrim((string)$c['dataDir'], '/') . '/crm-sso-used.json';
    $fh = @fopen($file, 'c+');
    if ($fh === false) throw new CrmSsoError('Panel veri klasörüne yazılamıyor.');
    try {
        if (!flock($fh, LOCK_EX)) throw new CrmSsoError('Panel veri klasörü kilitlenemedi.');
        $raw = stream_get_contents($fh);
        $used = json_decode((string)$raw, true);
        $used = is_array($used) ? $used : [];
        $now = time();
        foreach ($used as $k => $until) {
            if (!is_int($until) || $until < $now - CRMSSO_SKEW) unset($used[$k]);
        }
        if (isset($used[$jti])) return false;
        $used[$jti] = max($exp, $now) + CRMSSO_MAX_AGE;
        ftruncate($fh, 0);
        rewind($fh);
        fwrite($fh, json_encode($used));
        fflush($fh);
        return true;
    } finally {
        flock($fh, LOCK_UN);
        fclose($fh);
    }
}

/**
 * Oturum açıldıktan sonra panele geçiş sayfası. 302 yerine meta refresh: SameSite=Strict oturum
 * çerezleri CRM'den başlayan yönlendirme zincirinde gönderilmez, ayrı bir gezinmede gönderilir.
 */
function crmsso_landing(string $url): void
{
    $h = htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    header('Referrer-Policy: no-referrer');
    header('X-Frame-Options: DENY');
    header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; frame-ancestors 'none'; base-uri 'none'");
    echo '<!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="robots" content="noindex">'
        . '<meta http-equiv="refresh" content="0;url=' . $h . '"><title>Giriş yapılıyor…</title></head>'
        . '<body style="font-family:system-ui,sans-serif;padding:40px;color:#334">Giriş yapıldı. '
        . '<a href="' . $h . '">Devam etmek için tıklayın</a>.</body></html>';
    exit;
}

function crmsso_error_page(string $message, string $backUrl, int $status = 400): void
{
    $h = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    http_response_code($status);
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    header('Referrer-Policy: no-referrer');
    header('X-Frame-Options: DENY');
    header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; frame-ancestors 'none'; base-uri 'none'");
    echo '<!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<meta name="robots" content="noindex"><title>CRM ile giriş yapılamadı</title></head>'
        . '<body style="font-family:system-ui,sans-serif;max-width:460px;margin:60px auto;padding:0 20px;color:#1d2433">'
        . '<h1 style="font-size:1.25rem">CRM ile giriş yapılamadı</h1><p>' . $h($message) . '</p>'
        . '<p><a href="' . $h($backUrl) . '">Giriş sayfasına dön</a></p></body></html>';
    exit;
}

/** Panel içi dönüş yolunu doğrular: yalnız $prefix altında, şemasız ve tek eğik çizgiyle başlayan yol. */
function crmsso_safe_next(string $next, string $prefix, string $fallback): string
{
    if ($next === '' || strlen($next) > 1000) return $fallback;
    if ($next[0] !== '/' || str_starts_with($next, '//') || preg_match('/[\x00-\x1F\x7F\\\\]/', $next)) return $fallback;
    $path = (string)parse_url($next, PHP_URL_PATH);
    // Nokta bölümleri ve kodlanmış nokta/eğik çizgi tarayıcıda çözülüp önekin dışına çıkabilir.
    if ($path === '' || preg_match('#(^|/)\.{1,2}(/|$)|%2e|%2f|%5c#i', $path)) return $fallback;
    if (!str_starts_with($path, rtrim($prefix, '/') . '/') && $path !== rtrim($prefix, '/')) return $fallback;
    // Giriş adresinin kendisine dönmek döngü yaratır.
    if (preg_match('#/sso(\.php)?/?$#i', $path)) return $fallback;
    return $next;
}
