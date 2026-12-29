<?php
declare(strict_types=1);
require __DIR__ . '/helpers.php';
panel_boot();
[$tam, $fazla, $eksik, $iptal] = seed_all();
foreach (['tam', 'fazla', 'eksik'] as $v) $$v = reg_row((int) $$v['id']);
$iptal = db_one('SELECT * FROM registrations WHERE id = ?', [$iptal['id']]);
seed_pay((int) $fazla['id'], 500);
$hic = seed_reg([]);

check('ödeme yok → kapalı', mail_block($hic, MAIL_PAID_KIND) !== null);
check('eksik → kalan yazar', str_contains((string) mail_block($eksik, MAIL_PAID_KIND), 'Kalan'));
check('tam → açık', mail_block($tam, MAIL_PAID_KIND) === null);
check('fazla → açık', mail_block($fazla, MAIL_PAID_KIND) === null);
check('iptal → yalnızca duyuru açık', mail_block($iptal, MAIL_PAID_KIND) !== null && mail_block($iptal, 'reminder') !== null && mail_block($iptal, 'announce') === null);
check('borçsuza hatırlatma yok', mail_block($tam, 'reminder') !== null && mail_block($fazla, 'reminder') !== null);
check('eksiğe ve hiç ödemeyene hatırlatma var', mail_block($eksik, 'reminder') === null && mail_block($hic, 'reminder') === null);
check('bilinmeyen tür kapalı', mail_block($tam, 'xyz') !== null);
check('bozuk adres kapalı', mail_block(['email' => 'yok'] + $tam, MAIL_PAID_KIND) !== null);

foreach (array_keys(mail_kinds()) as $k) {
    $m = mail_make($k === MAIL_PAID_KIND ? $tam : $eksik, $k, ['subject' => "Duyuru\r\nBcc: x@example.com", 'text' => "Merhaba {ad}\n<b>x</b>"]);
    check("$k imzalı", signed($m));
    check("$k alıcı kişi, yanıt sekretarya", $m['to'] === $eksik['email'] || $m['to'] === $tam['email'] ? $m['replyTo'] === reply_to() : false);
    check("$k konu tek satır", !preg_match('/[\r\n]/', $m['subject']));
}
$m = mail_make($eksik, 'announce', ['subject' => 'Duyuru', 'text' => "Merhaba {ad}\n<b>x</b>"]);
check('duyuru HTML kaçışlı', str_contains($m['html'], '&lt;b&gt;x&lt;/b&gt;') && str_contains($m['html'], '<br'));
check('ad yerleşir', !str_contains($m['html'] . $m['text'], '{ad}') && str_contains($m['html'], $eksik['last_name']));
$m = mail_make($eksik, 'reminder');
$left = money(reg_balance($eksik)['left']);
foreach (['html', 'text'] as $p) foreach ([$left, iban_format(reg_account(reg_data($eksik)['input'])['iban']), $eksik['ref']] as $x) check("hatırlatma $p: $x", str_contains($m[$p], $x));
$gec = ['created_at' => '2020-01-05 10:00:00'] + $eksik;
check('geçmiş son gün yazılmaz', !str_contains(mail_make($gec, 'reminder')['text'], '2020'));
$m = mail_make($tam, MAIL_PAID_KIND);
check('ödeme mailinde tutar ve kayıt no', str_contains($m['text'], money(reg_balance($tam)['paid'])) && str_contains($m['subject'] . $m['text'], $tam['ref']));

// Gönderim kaydı ve sonradan silinen ödeme
check('gönderilmedi → tarih yok', mail_last((int) $tam['id'], MAIL_PAID_KIND) === null);
check('gönderildi', deliver($tam, MAIL_PAID_KIND, mail_make($tam, MAIL_PAID_KIND)));
$tam = reg_row((int) $tam['id']);
check('kayıt kesinleşti', $tam['status'] === 'confirmed' && $tam['confirmed_at'] !== null);
check('tarih var', mail_last((int) $tam['id'], MAIL_PAID_KIND) !== null);
check('uyarı yok', mail_stale($tam) === false);
db_run('DELETE FROM payments WHERE registration_id = ?', [(int) $tam['id']]);
check('ödeme silinince kapanır', mail_block($tam, MAIL_PAID_KIND) !== null);
check('gönderim tarihi durur', mail_last((int) $tam['id'], MAIL_PAID_KIND) !== null);
check('uyarı çıkar', mail_stale($tam) === true);
check('ayrıntı kartı uyarır', function_exists('mail_card') && str_contains(mail_card($tam, true), 'kalan var'));

// İngilizce kayıt İngilizce mail alır, ödeme girilmeden önizleme çalışır
$en = seed_reg(['title' => 'MD'], 'en');
foreach (array_keys(mail_kinds()) as $k) {
    $m = mail_make($en, $k, ['subject' => 'News', 'text' => 'Dear {ad}']);
    check("en $k", signed($m, 'en') && !preg_match('/Kayıt no|Sayın/u', $m['text']));
}
finish();
