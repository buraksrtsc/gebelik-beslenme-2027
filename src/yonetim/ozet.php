<?php
// CRM panelindeki "İşlerin özeti" için yalnız toplam sayılar (kayıt, iptal, alınan, bekleyen).
// Adresi yalnız CRM sunucusu, imzalı ve tek kullanımlık biletle çağırır; biletsiz istek 403 alır.
// Kişi bilgisi dönmez (panel_summary, fields.php).
require dirname(__DIR__) . '/api/lib/bootstrap.php';
require __DIR__ . '/lib.php';
require __DIR__ . '/crm-sso.php';
require __DIR__ . '/panel-kit.php';
require __DIR__ . '/fields.php';

const PANEL_CRM_AUD = 'gebes2027';

if (!app_ready()) {
    http_response_code(503);
    exit;
}
$cfg = app_config()['crmSso'] ?? [];
$cfg = is_array($cfg) ? $cfg : [];
crmsso_summary_respond([
    'aud' => (string) ($cfg['aud'] ?? PANEL_CRM_AUD),
    'authorizeUrl' => (string) ($cfg['authorizeUrl'] ?? 'https://simpleevent.com.tr/crm/api/sso.php'),
    'keyUrl' => (string) ($cfg['keyUrl'] ?? ''),
    'publicKey' => (string) ($cfg['publicKey'] ?? ''),
    'dataDir' => dirname(__DIR__) . '/api/data',
], static function (): array {
    payments_import_legacy();
    return panel_summary(panel_rows());
});
