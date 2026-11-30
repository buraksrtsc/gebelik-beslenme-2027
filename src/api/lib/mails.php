<?php
defined('GEBES') or exit;

// The three e-mails: "received + how to pay" and "confirmed" to the registrant
// (in the language they filled the form in), and the new-registration notice to the secretariat.

const MAIL_TEXT = [
    'tr' => [
        'receivedSubject' => 'Kaydınız alındı: {ref}',
        'confirmedSubject' => 'Kaydınız kesinleşti: {ref}',
        'hello' => 'Sayın {name},',
        'receivedLead' => '{congress} için kaydınızı aldık. Kaydınızın kesinleşmesi için ödemenizi aşağıdaki bilgilerle yapın.',
        'items' => 'Kaydınızın özeti',
        'payTitle' => 'Ödeme talimatı',
        'payText' => 'Ödemenizi {due} tarihine kadar havale/EFT ile yapın ve açıklama alanına şunu yazın:',
        'afterPay' => 'Ödemeniz kongre sekretaryasına ulaştığında kaydınız kesinleşir ve size ayrıca onay e-postası göndeririz.',
        'confirmedLead' => 'Ödemeniz alındı ve {congress} kaydınız kesinleşti. Sizi {dates} tarihlerinde {city}\'da görmekten mutluluk duyacağız.',
        'paid' => 'Alınan ödeme',
        'ref' => 'Kayıt no',
        'total' => 'Toplam (KDV dahil)',
        'questions' => 'Sorularınız için bu e-postayı yanıtlayabilir ya da {email} adresine yazabilirsiniz.',
        'sign' => 'Kongre sekretaryası',
    ],
    'en' => [
        'receivedSubject' => 'Registration received: {ref}',
        'confirmedSubject' => 'Registration confirmed: {ref}',
        'hello' => 'Dear {name},',
        'receivedLead' => 'We have received your registration for the {congress}. To confirm it, please make your payment with the details below.',
        'items' => 'Your registration',
        'payTitle' => 'How to pay',
        'payText' => 'Please pay by bank transfer by {due}, with this reference in the description:',
        'afterPay' => 'Once your payment reaches the congress secretariat, your registration is confirmed and we will send you a confirmation e-mail.',
        'confirmedLead' => 'Your payment has been received and your registration for the {congress} is confirmed. We look forward to seeing you in {city} on {dates}.',
        'paid' => 'Payment received',
        'ref' => 'Registration no.',
        'total' => 'Total (VAT included)',
        'questions' => 'If you have any questions, reply to this e-mail or write to {email}.',
        'sign' => 'Congress secretariat',
    ],
];

function mail_t(string $lang, string $key, array $vars = []): string
{
    $s = MAIL_TEXT[$lang === 'en' ? 'en' : 'tr'][$key];
    foreach ($vars as $k => $v) $s = str_replace('{' . $k . '}', (string) $v, $s);
    return $s;
}

function fmt_date(string $iso, string $lang): string
{
    [$y, $m, $d] = explode('-', substr($iso, 0, 10));
    return $lang === 'en' ? "$d/$m/$y" : "$d.$m.$y";
}

// Shared frame: a plain table layout with inline styles, which is what mail clients read.
function mail_frame(string $lang, string $title, string $inner): string
{
    $site = reg_txt($lang)['site'];
    return '<!doctype html><html lang="' . h($lang) . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>' . h($title) . '</title></head>'
        . '<body style="margin:0;padding:0;background:#eef4f4;font-family:Montserrat,Arial,Helvetica,sans-serif;color:#061e6b">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#eef4f4"><tr><td align="center" style="padding:24px 12px">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:18px">'
        . '<tr><td style="padding:28px 32px 8px;font-size:13px;font-weight:700;color:#0952b2">' . h($site['name']) . '<br><span style="font-weight:500;color:#4a5f80">' . h($site['dates'] . ', ' . $site['city']) . '</span></td></tr>'
        . '<tr><td style="padding:8px 32px 32px;font-size:15px;line-height:1.6">' . $inner . '</td></tr>'
        . '</table></td></tr></table></body></html>';
}

function mail_items_html(array $row, string $lang): string
{
    $d = reg_data($row);
    $rows = '';
    foreach ($d['price']['items'] as $it) {
        $rows .= '<tr><td style="padding:8px 0;border-bottom:1px solid #d7e3e4">' . h(reg_item_label($it, $d['input'], $lang)) . '</td>'
            . '<td style="padding:8px 0;border-bottom:1px solid #d7e3e4;text-align:right;white-space:nowrap">' . h(money($it['amount'], $lang)) . '</td></tr>';
    }
    $rows .= '<tr><td style="padding:10px 0;font-weight:700">' . h(mail_t($lang, 'total')) . '</td><td style="padding:10px 0;text-align:right;font-weight:700;white-space:nowrap">' . h(money($row['total'], $lang)) . '</td></tr>';
    return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px">' . $rows . '</table>';
}

function mail_items_text(array $row, string $lang): string
{
    $d = reg_data($row);
    $out = '';
    foreach ($d['price']['items'] as $it) $out .= '- ' . reg_item_label($it, $d['input'], $lang) . ': ' . money($it['amount'], $lang) . "\n";
    return $out . mail_t($lang, 'total') . ': ' . money($row['total'], $lang) . "\n";
}

function mail_received(array $row): array
{
    $lang = $row['lang'];
    $site = reg_txt($lang)['site'];
    $sec = reg_txt($lang)['secretariat'];
    $done = reg_txt($lang)['reg']['done'];
    $d = reg_data($row);
    $acc = reg_account($d['input']);
    $name = trim(($d['input']['title'] ?? '') . ' ' . $row['first_name'] . ' ' . $row['last_name']);
    $code = $row['ref'] . ' ' . $row['first_name'] . ' ' . $row['last_name'];
    $due = fmt_date(reg_due_date($row), $lang);
    $subject = mail_t($lang, 'receivedSubject', ['ref' => $row['ref']]) . ' | ' . $site['short'];
    $lead = mail_t($lang, 'receivedLead', ['congress' => $site['name']]);
    $bankRows = [[$done['ref'], $row['ref']], [$done['holder'], $acc['holder']], [$done['bank'], $acc['bank'] . ' (' . $acc['currency'] . ')'], [$done['iban'], iban_format($acc['iban'])]];

    $html = '<p>' . h(mail_t($lang, 'hello', ['name' => $name])) . '</p><p>' . h($lead) . '</p>'
        . '<h2 style="font-size:17px;margin:24px 0 8px">' . h(mail_t($lang, 'items')) . '</h2>' . mail_items_html($row, $lang)
        . '<h2 style="font-size:17px;margin:28px 0 8px">' . h(mail_t($lang, 'payTitle')) . '</h2>'
        . '<p>' . h(mail_t($lang, 'payText', ['due' => $due])) . '</p>'
        . '<p style="background:#eef4f4;border-radius:10px;padding:12px 16px;font-weight:700;font-size:16px">' . h($code) . '</p>'
        . '<table role="presentation" cellpadding="0" cellspacing="0" style="font-size:14px">';
    foreach ($bankRows as [$k, $v]) $html .= '<tr><td style="padding:4px 16px 4px 0;color:#4a5f80;vertical-align:top">' . h($k) . '</td><td style="padding:4px 0;font-weight:600">' . h($v) . '</td></tr>';
    $html .= '</table><p>' . h(mail_t($lang, 'afterPay')) . '</p>'
        . '<p style="color:#4a5f80;font-size:13px">' . h(mail_t($lang, 'questions', ['email' => $sec['email']])) . '</p>'
        . '<p>' . h(mail_t($lang, 'sign')) . '<br>' . h($sec['company']) . '</p>';

    $text = mail_t($lang, 'hello', ['name' => $name]) . "\n\n$lead\n\n" . mail_t($lang, 'items') . "\n" . mail_items_text($row, $lang)
        . "\n" . mail_t($lang, 'payTitle') . "\n" . mail_t($lang, 'payText', ['due' => $due]) . "\n$code\n\n";
    foreach ($bankRows as [$k, $v]) $text .= "$k: $v\n";
    $text .= "\n" . mail_t($lang, 'afterPay') . "\n\n" . mail_t($lang, 'questions', ['email' => $sec['email']]) . "\n\n" . mail_t($lang, 'sign') . "\n" . $sec['company'] . "\n";

    return ['to' => $row['email'], 'subject' => $subject, 'html' => mail_frame($lang, $subject, $html), 'text' => $text, 'replyTo' => $sec['email']];
}

function mail_confirmed(array $row): array
{
    $lang = $row['lang'];
    $site = reg_txt($lang)['site'];
    $sec = reg_txt($lang)['secretariat'];
    $d = reg_data($row);
    $name = trim(($d['input']['title'] ?? '') . ' ' . $row['first_name'] . ' ' . $row['last_name']);
    $subject = mail_t($lang, 'confirmedSubject', ['ref' => $row['ref']]) . ' | ' . $site['short'];
    $lead = mail_t($lang, 'confirmedLead', ['congress' => $site['name'], 'dates' => $site['dates'], 'city' => $site['city']]);
    $paid = mail_t($lang, 'paid') . ': ' . money($row['paid_amount'], $lang) . ($row['paid_at'] ? ' (' . fmt_date($row['paid_at'], $lang) . ')' : '');

    $html = '<p>' . h(mail_t($lang, 'hello', ['name' => $name])) . '</p><p>' . h($lead) . '</p>'
        . '<p style="background:#eef4f4;border-radius:10px;padding:12px 16px"><strong>' . h(mail_t($lang, 'ref')) . ': ' . h($row['ref']) . '</strong><br>' . h($paid) . '</p>'
        . '<h2 style="font-size:17px;margin:24px 0 8px">' . h(mail_t($lang, 'items')) . '</h2>' . mail_items_html($row, $lang)
        . '<p style="color:#4a5f80;font-size:13px;margin-top:24px">' . h(mail_t($lang, 'questions', ['email' => $sec['email']])) . '</p>'
        . '<p>' . h(mail_t($lang, 'sign')) . '<br>' . h($sec['company']) . '</p>';
    $text = mail_t($lang, 'hello', ['name' => $name]) . "\n\n$lead\n\n" . mail_t($lang, 'ref') . ': ' . $row['ref'] . "\n$paid\n\n"
        . mail_t($lang, 'items') . "\n" . mail_items_text($row, $lang) . "\n" . mail_t($lang, 'questions', ['email' => $sec['email']])
        . "\n\n" . mail_t($lang, 'sign') . "\n" . $sec['company'] . "\n";

    return ['to' => $row['email'], 'subject' => $subject, 'html' => mail_frame($lang, $subject, $html), 'text' => $text, 'replyTo' => $sec['email']];
}

// To the secretariat, always in Turkish, with a link to the record in the panel.
function mail_notify(array $row): ?array
{
    $to = app_config()['mail']['notify'] ?? '';
    if (!is_valid_email($to)) return null;
    $d = reg_data($row);
    $in = $d['input'];
    $t = reg_txt('tr')['reg'];
    $subject = 'Yeni kayıt: ' . $row['ref'] . ' ' . $row['first_name'] . ' ' . $row['last_name'] . ' (' . money($row['total']) . ')';
    $link = site_url('yonetim/?p=kayit&id=' . (int) $row['id']);
    $facts = [
        ['Kayıt no', $row['ref']],
        ['Ad soyad', trim(($in['title'] ?? '') . ' ' . $row['first_name'] . ' ' . $row['last_name'])],
        ['E-posta', $row['email']],
        ['Telefon', $row['phone']],
        ['Kurum', ($in['institution'] ?? '') . ', ' . ($in['city'] ?? '')],
        ['Kategori', $t['congress']['categories'][$row['category']] ?? $row['category']],
        ['Dil', strtoupper($row['lang'])],
    ];
    $html = '<p>Siteden yeni bir kayıt geldi.</p><table role="presentation" cellpadding="0" cellspacing="0" style="font-size:14px">';
    foreach ($facts as [$k, $v]) $html .= '<tr><td style="padding:4px 16px 4px 0;color:#4a5f80">' . h($k) . '</td><td style="padding:4px 0;font-weight:600">' . h($v) . '</td></tr>';
    $html .= '</table><h2 style="font-size:17px;margin:24px 0 8px">Seçimler</h2>' . mail_items_html($row, 'tr')
        . '<p style="margin-top:24px"><a href="' . h($link) . '" style="display:inline-block;background:#0952b2;color:#ffffff;text-decoration:none;font-weight:700;padding:12px 20px;border-radius:999px">Kaydı panelde aç</a></p>';
    $text = "Siteden yeni bir kayıt geldi.\n\n";
    foreach ($facts as [$k, $v]) $text .= "$k: $v\n";
    $text .= "\nSeçimler\n" . mail_items_text($row, 'tr') . "\nPanelde aç: $link\n";
    return ['to' => $to, 'subject' => $subject, 'html' => mail_frame('tr', $subject, $html), 'text' => $text, 'replyTo' => $row['email']];
}

// Sends and records the attempt in mail_log.
function deliver(array $row, string $kind, ?array $msg): bool
{
    if (!$msg) return false;
    $r = send_mail($msg);
    db_run('INSERT INTO mail_log (registration_id, kind, recipient, ok, error, created_at) VALUES (?, ?, ?, ?, ?, ?)',
        [(int) $row['id'], $kind, $msg['to'], $r['ok'] ? 1 : 0, $r['error'] === '' ? null : mb_substr($r['error'], 0, 500), now()]);
    if (!$r['ok']) error_log("gebes mail $kind #{$row['id']} failed: {$r['error']}");
    return $r['ok'];
}
