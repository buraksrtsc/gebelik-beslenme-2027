<?php
defined('GEBES') or exit;

// The e-mails to the registrant, in the language they filled the form in: "received + how to pay",
// "payment received, confirmed", payment reminder and announcement; and the new-registration notice to the secretariat.

// The e-mail that tells a person the payment is complete.
const MAIL_PAID_KIND = 'confirmed';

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
        'reminderSubject' => 'Ödeme hatırlatması: {ref}',
        'reminderLead' => '{congress} kaydınız için {left} tutarında ödemenizi bekliyoruz.',
        'reminderDue' => 'Son ödeme tarihi: {due}.',
        'reminderLate' => 'Kaydınızın kesinleşmesi için ödemenizi tamamlamanızı rica ederiz.',
        'reminderIgnore' => 'Ödemenizi yaptıysanız bu e-postayı dikkate almayınız.',
        'codeText' => 'Havale/EFT açıklamasına şunu yazın:',
        'dueAmount' => 'Ödenmesi gereken',
        'left' => 'Kalan tutar',
        'travel' => 'Transfer bilgileriniz',
        'flightNo' => 'Uçuş no',
        'arrivalTime' => 'Ankara\'ya geliş saati',
        'departureTime' => 'Ankara\'dan hareket saati',
        'awaited' => 'Bekleniyor',
        'travelMissing' => 'Uçuş bilginizi bu e-postayı yanıtlayarak iletin.',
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
        'reminderSubject' => 'Payment reminder: {ref}',
        'reminderLead' => 'We are waiting for your payment of {left} for your registration to the {congress}.',
        'reminderDue' => 'Payment is due by {due}.',
        'reminderLate' => 'Please complete your payment so that we can confirm your registration.',
        'reminderIgnore' => 'If you have already paid, please ignore this e-mail.',
        'codeText' => 'Please use this reference in the transfer description:',
        'dueAmount' => 'Amount due',
        'left' => 'Amount remaining',
        'travel' => 'Your transfer details',
        'flightNo' => 'Flight number',
        'arrivalTime' => 'Arrival time in Ankara',
        'departureTime' => 'Departure time from Ankara',
        'awaited' => 'Awaited',
        'travelMissing' => 'Please send us your flight details by replying to this e-mail.',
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
        . '<tr><td style="padding:8px 32px 24px;font-size:15px;line-height:1.6">' . $inner . '</td></tr>'
        . '<tr><td style="padding:0 32px 32px">' . mail_signature_html($lang) . '</td></tr>'
        . '</table></td></tr></table></body></html>';
}

// The secretariat signature (docs/mail-imzasi.html), at the foot of every e-mail.
const SIGN_TEXT = [
    'tr' => ['label' => 'Kongre Sekretaryası', 'name' => '2. Ulusal Gebelik ve Beslenme Kongresi', 'when' => '3–4 Aralık 2027 · Ankara'],
    'en' => ['label' => 'Congress Secretariat', 'name' => '2nd National Congress on Pregnancy and Nutrition', 'when' => '3–4 December 2027 · Ankara'],
];
const SIGN_COMPANY = ['Simple Event Tur. Org. Eğt. Ter. ve Oto. Tic. Ltd. Şti.', 'Seyranbağları Mah. Kayık Sk. No:1/A Çankaya / Ankara'];

function mail_signature_html(string $lang): string
{
    $s = SIGN_TEXT[$lang === 'en' ? 'en' : 'tr'];
    $img = 'https://simpleevent.com.tr/gebes2027/media/email/';
    $site = 'https://simpleevent.com.tr/gebes2027/';
    return '<table cellpadding="0" cellspacing="0" border="0" role="presentation" style="border-collapse:collapse;border-top:1px solid #d7e3e4;font-family:Montserrat,Arial,Helvetica,sans-serif;color:#061e6b"><tr>'
        . '<td valign="middle" style="padding:24px 16px 0 0"><a href="' . $site . '" style="text-decoration:none"><img src="' . $img . 'gebes-logo.png" width="90" height="84" alt="Gebelik ve Beslenme Derneği" style="display:block;border:0;width:90px;height:84px"></a></td>'
        . '<td valign="top" style="padding:24px 0 0"><div style="border-left:2px solid #ef7e79;padding:0 0 0 14px;word-break:break-word;overflow-wrap:anywhere">'
        . '<p style="margin:0;font-size:11px;line-height:16px;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;color:#ef7e79">' . h($s['label']) . '</p>'
        . '<p style="margin:4px 0 0;font-size:16px;line-height:21px;font-weight:800;color:#061e6b">' . h($s['name']) . '</p>'
        . '<p style="margin:2px 0 0;font-size:13px;line-height:19px;font-weight:600;color:#2f6e28">' . h($s['when']) . '</p>'
        . '<p style="margin:10px 0 0;font-size:13px;line-height:20px;color:#4a5f80">'
        . '<a href="tel:+908502597850" style="color:#061e6b;text-decoration:none;font-weight:600">+90 850 259 78 50</a><br>'
        . '<a href="mailto:gebelikvebeslenme@simpleevent.com.tr" style="color:#061e6b;text-decoration:none;font-weight:600;word-break:break-all">gebelikvebeslenme@simpleevent.com.tr</a><br>'
        . '<a href="' . $site . '" style="color:#0952b2;text-decoration:none">simpleevent.com.tr/gebes2027</a></p></div></td></tr>'
        . '<tr><td colspan="2" style="padding:16px 0 0"><table cellpadding="0" cellspacing="0" border="0" role="presentation" style="border-collapse:collapse;border-top:1px solid #d7e3e4"><tr>'
        . '<td valign="middle" style="padding:14px 16px 0 0"><a href="https://www.simpleevent.com.tr" style="text-decoration:none"><img src="' . $img . 'simpleevent-logo.png" width="90" height="29" alt="Simple Event" style="display:block;border:0;width:90px;height:29px"></a></td>'
        . '<td valign="middle" style="padding:14px 0 0;font-size:11px;line-height:16px;color:#5a6880"><span style="font-weight:700;color:#061e6b">' . h(SIGN_COMPANY[0]) . '</span><br>' . h(SIGN_COMPANY[1]) . '<br>'
        . '<a href="https://www.simpleevent.com.tr" style="color:#5a6880;text-decoration:none">www.simpleevent.com.tr</a></td>'
        . '</tr></table></td></tr></table>';
}

function mail_signature_text(string $lang): string
{
    $s = SIGN_TEXT[$lang === 'en' ? 'en' : 'tr'];
    return "\n--\n{$s['label']}\n{$s['name']}\n{$s['when']}\n+90 850 259 78 50\ngebelikvebeslenme@simpleevent.com.tr\nhttps://simpleevent.com.tr/gebes2027/\n\n"
        . SIGN_COMPANY[0] . "\n" . SIGN_COMPANY[1] . "\nwww.simpleevent.com.tr\n";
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

// The travel block of an e-mail, or ['', ''] when no transfer was asked for.
function mail_travel(array $row, string $lang): array
{
    $travel = reg_travel(reg_data($row)['input']);
    if (!$travel) return ['', ''];
    $rows = [];
    foreach ($travel as $k => $v) $rows[] = [mail_t($lang, $k), $v === '' ? mail_t($lang, 'awaited') : $v];
    $note = in_array('', $travel, true) ? mail_t($lang, 'travelMissing') : '';
    $html = '<h2 style="font-size:17px;margin:24px 0 8px">' . h(mail_t($lang, 'travel')) . '</h2>' . mail_facts_html($rows)
        . ($note === '' ? '' : '<p style="font-weight:700">' . h($note) . '</p>');
    $text = "\n" . mail_t($lang, 'travel') . "\n" . implode('', array_map(fn($x) => "$x[0]: $x[1]\n", $rows)) . ($note === '' ? '' : "$note\n");
    return [$html, $text];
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
    [$travelHtml, $travelText] = mail_travel($row, $lang);
    $bankRows = [[$done['ref'], $row['ref']], [$done['holder'], $acc['holder']], [$done['bank'], $acc['bank'] . ' (' . $acc['currency'] . ')'], [$done['iban'], iban_format($acc['iban'])]];

    $html = '<p>' . h(mail_t($lang, 'hello', ['name' => $name])) . '</p><p>' . h($lead) . '</p>'
        . '<h2 style="font-size:17px;margin:24px 0 8px">' . h(mail_t($lang, 'items')) . '</h2>' . mail_items_html($row, $lang) . $travelHtml
        . '<h2 style="font-size:17px;margin:28px 0 8px">' . h(mail_t($lang, 'payTitle')) . '</h2>'
        . '<p>' . h(mail_t($lang, 'payText', ['due' => $due])) . '</p>'
        . '<p style="background:#eef4f4;border-radius:10px;padding:12px 16px;font-weight:700;font-size:16px">' . h($code) . '</p>'
        . '<table role="presentation" cellpadding="0" cellspacing="0" style="font-size:14px">';
    foreach ($bankRows as [$k, $v]) $html .= '<tr><td style="padding:4px 16px 4px 0;color:#4a5f80;vertical-align:top">' . h($k) . '</td><td style="padding:4px 0;font-weight:600">' . h($v) . '</td></tr>';
    $html .= '</table><p>' . h(mail_t($lang, 'afterPay')) . '</p>'
        . '<p style="color:#4a5f80;font-size:13px">' . h(mail_t($lang, 'questions', ['email' => $sec['email']])) . '</p>';

    $text = mail_t($lang, 'hello', ['name' => $name]) . "\n\n$lead\n\n" . mail_t($lang, 'items') . "\n" . mail_items_text($row, $lang) . $travelText
        . "\n" . mail_t($lang, 'payTitle') . "\n" . mail_t($lang, 'payText', ['due' => $due]) . "\n$code\n\n";
    foreach ($bankRows as [$k, $v]) $text .= "$k: $v\n";
    $text .= "\n" . mail_t($lang, 'afterPay') . "\n\n" . mail_t($lang, 'questions', ['email' => $sec['email']]) . "\n" . mail_signature_text($lang);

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
    $paid = mail_t($lang, 'paid') . ': ' . money(reg_balance($row)['paid'], $lang) . ($row['paid_at'] ? ' (' . fmt_date($row['paid_at'], $lang) . ')' : '');

    [$travelHtml, $travelText] = mail_travel($row, $lang);

    $html = '<p>' . h(mail_t($lang, 'hello', ['name' => $name])) . '</p><p>' . h($lead) . '</p>'
        . '<p style="background:#eef4f4;border-radius:10px;padding:12px 16px"><strong>' . h(mail_t($lang, 'ref')) . ': ' . h($row['ref']) . '</strong><br>' . h($paid) . '</p>'
        . '<h2 style="font-size:17px;margin:24px 0 8px">' . h(mail_t($lang, 'items')) . '</h2>' . mail_items_html($row, $lang) . $travelHtml
        . '<p style="color:#4a5f80;font-size:13px;margin-top:24px">' . h(mail_t($lang, 'questions', ['email' => $sec['email']])) . '</p>';
    $text = mail_t($lang, 'hello', ['name' => $name]) . "\n\n$lead\n\n" . mail_t($lang, 'ref') . ': ' . $row['ref'] . "\n$paid\n\n"
        . mail_t($lang, 'items') . "\n" . mail_items_text($row, $lang) . $travelText . "\n" . mail_t($lang, 'questions', ['email' => $sec['email']])
        . "\n" . mail_signature_text($lang);

    return ['to' => $row['email'], 'subject' => $subject, 'html' => mail_frame($lang, $subject, $html), 'text' => $text, 'replyTo' => $sec['email']];
}

// ---------------------------------------------------------------- sent from the panel

// The kinds a person can get, in the order the panel lists them.
function mail_kinds(): array
{
    return ['received' => 'Kayıt alındı, ödeme talimatı', 'confirmed' => 'Ödemeniz alındı, kayıt kesinleşti', 'reminder' => 'Ödeme hatırlatması', 'announce' => 'Duyuru'];
}

// Why this e-mail cannot go to this person now, or null when it can.
function mail_block(array $row, string $kind): ?string
{
    if (!isset(mail_kinds()[$kind])) return 'Bilinmeyen mail türü.';
    if ($row['status'] === 'cancelled' && $kind !== 'announce') return 'Kayıt iptal edilmiş.'; // an announcement may explain the cancellation
    if (!is_valid_email($row['email'])) return 'E-posta adresi geçersiz.';
    if ($kind !== MAIL_PAID_KIND && $kind !== 'reminder') return null;
    $b = reg_balance($row);
    if ($kind === 'reminder') return $b['left'] > 0 ? null : 'Ödemesi tamam, kalan tutar yok.';
    if ($b['left'] > 0) return ($b['paid'] > 0 ? 'Ödeme tamamlanmadı. ' : 'Ödeme girilmedi. ') . 'Kalan: ' . money($b['left']);
    return null;
}

// Builds the message of one kind. An announcement takes its subject and text from $extra.
function mail_make(array $row, string $kind, array $extra = []): array
{
    return match ($kind) {
        'received' => mail_received($row),
        'confirmed' => mail_confirmed($row),
        'reminder' => mail_reminder($row),
        'announce' => mail_announce($row, (string) ($extra['subject'] ?? ''), (string) ($extra['text'] ?? '')),
    };
}

// When this kind last reached the person, or null.
function mail_last(int $regId, string $kind): ?string
{
    return db_one('SELECT MAX(created_at) AS t FROM mail_log WHERE registration_id = ? AND kind = ? AND ok = 1', [$regId, $kind])['t'] ?? null;
}

// The person was told the payment is complete, but now something is owed (a payment was deleted or the total went up).
function mail_stale(array $row): bool
{
    return $row['status'] !== 'cancelled' && mail_last((int) $row['id'], MAIL_PAID_KIND) !== null && reg_balance($row)['left'] > 0;
}

function mail_person(array $row): string
{
    return trim((reg_data($row)['input']['title'] ?? '') . ' ' . $row['first_name'] . ' ' . $row['last_name']);
}

// Greeting, body, the questions line and the signed frame around them.
function mail_person_msg(array $row, string $subject, string $html, string $text): array
{
    $lang = $row['lang'];
    $email = reg_txt($lang)['secretariat']['email'];
    $hello = mail_t($lang, 'hello', ['name' => mail_person($row)]);
    $ask = mail_t($lang, 'questions', ['email' => $email]);
    $html = '<p>' . h($hello) . '</p>' . $html . '<p style="color:#4a5f80;font-size:13px;margin-top:24px">' . h($ask) . '</p>';
    return ['to' => $row['email'], 'subject' => $subject, 'html' => mail_frame($lang, $subject, $html),
        'text' => "$hello\n\n$text\n\n$ask\n" . mail_signature_text($lang), 'replyTo' => $email];
}

function mail_reminder(array $row): array
{
    $lang = $row['lang'];
    $site = reg_txt($lang)['site'];
    $done = reg_txt($lang)['reg']['done'];
    $acc = reg_account(reg_data($row)['input']);
    $b = reg_balance($row);
    $m = fn(int $n) => money($n, $lang);
    $due = reg_due_date($row);
    $lead = mail_t($lang, 'reminderLead', ['congress' => $site['name'], 'left' => $m($b['left'])]);
    $when = $due >= today() ? mail_t($lang, 'reminderDue', ['due' => fmt_date($due, $lang)]) : mail_t($lang, 'reminderLate');
    $code = $row['ref'] . ' ' . $row['first_name'] . ' ' . $row['last_name'];
    $facts = [[mail_t($lang, 'ref'), $row['ref']], [mail_t($lang, 'dueAmount'), $m($b['due'])], [mail_t($lang, 'paid'), $m($b['paid'])], [mail_t($lang, 'left'), $m($b['left'])]];
    $bank = [[$done['holder'], $acc['holder']], [$done['bank'], $acc['bank'] . ' (' . $acc['currency'] . ')'], [$done['iban'], iban_format($acc['iban'])]];
    $html = '<p>' . h($lead) . '</p><p>' . h($when) . '</p>' . mail_facts_html($facts)
        . '<h2 style="font-size:17px;margin:28px 0 8px">' . h(mail_t($lang, 'payTitle')) . '</h2>' . mail_facts_html($bank)
        . '<p>' . h(mail_t($lang, 'codeText')) . '</p>'
        . '<p style="background:#eef4f4;border-radius:10px;padding:12px 16px;font-weight:700;font-size:16px">' . h($code) . '</p>'
        . '<p>' . h(mail_t($lang, 'reminderIgnore')) . '</p>';
    $lines = fn(array $rows) => implode("\n", array_map(fn($x) => "$x[0]: $x[1]", $rows));
    $text = "$lead\n$when\n\n" . $lines($facts) . "\n\n" . mail_t($lang, 'payTitle') . "\n" . $lines($bank) . "\n\n" . mail_t($lang, 'codeText') . "\n$code\n\n" . mail_t($lang, 'reminderIgnore');
    return mail_person_msg($row, mail_t($lang, 'reminderSubject', ['ref' => $row['ref']]) . ' | ' . $site['short'], $html, $text);
}

function mail_facts_html(array $rows): string
{
    $out = '<table role="presentation" cellpadding="0" cellspacing="0" style="font-size:14px">';
    foreach ($rows as [$k, $v]) $out .= '<tr><td style="padding:4px 16px 4px 0;color:#4a5f80;vertical-align:top">' . h($k) . '</td><td style="padding:4px 0;font-weight:600">' . h($v) . '</td></tr>';
    return $out . '</table>';
}

// Plain text written in the panel; {ad} becomes the person's name.
function mail_announce(array $row, string $subject, string $text): array
{
    $fill = fn(string $s) => str_replace('{ad}', mail_person($row), $s);
    $subject = trim(preg_replace('/\s+/u', ' ', $fill($subject)));
    $text = trim(str_replace("\r\n", "\n", $fill($text)));
    return mail_person_msg($row, $subject, '<p>' . nl2br(h($text)) . '</p>', $text);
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
    foreach (reg_travel($in) as $k => $v) $facts[] = [mail_t('tr', $k), $v === '' ? mail_t('tr', 'awaited') : $v];
    $html = '<p>Siteden yeni bir kayıt geldi.</p><table role="presentation" cellpadding="0" cellspacing="0" style="font-size:14px">';
    foreach ($facts as [$k, $v]) $html .= '<tr><td style="padding:4px 16px 4px 0;color:#4a5f80">' . h($k) . '</td><td style="padding:4px 0;font-weight:600">' . h($v) . '</td></tr>';
    $html .= '</table><h2 style="font-size:17px;margin:24px 0 8px">Seçimler</h2>' . mail_items_html($row, 'tr')
        . '<p style="margin-top:24px"><a href="' . h($link) . '" style="display:inline-block;background:#0952b2;color:#ffffff;text-decoration:none;font-weight:700;padding:12px 20px;border-radius:999px">Kaydı panelde aç</a></p>';
    $text = "Siteden yeni bir kayıt geldi.\n\n";
    foreach ($facts as [$k, $v]) $text .= "$k: $v\n";
    $text .= "\nSeçimler\n" . mail_items_text($row, 'tr') . "\nPanelde aç: $link\n" . mail_signature_text('tr');
    return ['to' => $to, 'subject' => $subject, 'html' => mail_frame('tr', $subject, $html), 'text' => $text, 'replyTo' => $row['email']];
}

// Sends and records the attempt in mail_log. The registration is confirmed once its confirmation has left.
function deliver(array $row, string $kind, ?array $msg): bool
{
    if (!$msg) return false;
    $r = send_mail($msg);
    db_run('INSERT INTO mail_log (registration_id, kind, recipient, ok, error, created_at) VALUES (?, ?, ?, ?, ?, ?)',
        [(int) $row['id'], $kind, $msg['to'], $r['ok'] ? 1 : 0, $r['error'] === '' ? null : mb_substr($r['error'], 0, 500), now()]);
    if (!$r['ok']) error_log("gebes mail $kind #{$row['id']} failed: {$r['error']}");
    elseif ($kind === MAIL_PAID_KIND) {
        $uid = function_exists('me') ? (me()['id'] ?? null) : null;
        db_run("UPDATE registrations SET status = 'confirmed', confirmed_at = ?, confirmed_by = ?, updated_at = ? WHERE id = ? AND status <> 'cancelled'", [now(), $uid, now(), (int) $row['id']]);
    }
    return $r['ok'];
}
