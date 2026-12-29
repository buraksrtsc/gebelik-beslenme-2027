<?php
defined('GEBES') || defined('FK_APP') || exit;

// Mails sent from the panel: the box on the registration page and the preview.
// Same file in the FEKBES, GEBES and Farmakoloji panels; texts and rules live in api/lib/mails.php.

function mail_kind_label(string $kind): string { return (mail_kinds() + ['notify' => 'Sekretarya bildirimi'])[$kind] ?? $kind; }

// Kinds sent from the registration page. "received" goes out by itself with the form, an announcement only in bulk.
function mail_card_kinds(): array { return array_diff_key(mail_kinds(), ['received' => 1, 'announce' => 1]); }

// Box on the registration page: one row per kind, with the reason when a mail cannot go out.
function mail_card(array $r, bool $edit): string
{
    $id = (int) $r['id'];
    $html = '<section class="card"><h2>Mailler</h2>';
    if (mail_stale($r)) $html .= '<p class="warn">“' . h(mail_kind_label(MAIL_PAID_KIND)) . '” maili gönderildi ama şu an kalan var: <b>' . h(money(reg_balance($r)['left'])) . '</b></p>';
    $html .= '<ul class="mails">';
    foreach (mail_card_kinds() as $kind => $label) {
        $why = mail_block($r, $kind);
        $last = mail_last($id, $kind);
        $html .= '<li><div><b>' . h($label) . '</b><small>' . ($last ? 'Gönderildi: ' . h(dt($last)) : 'Gönderilmedi') . ($why !== null ? ' · ' . h($why) : '') . '</small></div>'
            . '<div class="tools"><a class="btn btn-quiet btn-sm" href="' . h('?p=onizleme&id=' . $id . '&tur=' . $kind) . '">Önizle</a>' . ($edit ? mail_send_form($r, $kind, $why, $last) : '') . '</div></li>';
    }
    return $html . '</ul></section>';
}

function mail_send_form(array $r, string $kind, ?string $why, ?string $last): string
{
    $ask = $last ? 'Bu mail daha önce gönderildi (' . dt($last) . '). Yeniden gönderilsin mi?' : $r['email'] . ' adresine “' . mail_kind_label($kind) . '” maili gönderilsin mi?';
    return '<form method="post" action="' . h('?p=kayit&id=' . (int) $r['id']) . '" class="inline">' . csrf_field() . '<input type="hidden" name="a" value="mail_send"><input type="hidden" name="tur" value="' . h($kind) . '">'
        . '<button class="btn btn-sm" type="submit"' . ($why !== null ? ' disabled data-off title="' . h($why) . '"' : ' data-confirm="' . h($ask) . '"') . '>' . ($last ? 'Yeniden gönder' : 'Gönder') . '</button></form>';
}

// POST a=mail_send from the registration page; the rule is checked again here.
function mail_send_action(array $r): void
{
    $kind = post('tur', 20);
    $why = isset(mail_card_kinds()[$kind]) ? mail_block($r, $kind) : 'Bu mail kayıt sayfasından gönderilmez.';
    if ($why !== null) {
        flash('Mail gönderilmedi. ' . $why, 'error');
        return;
    }
    $ok = deliver($r, $kind, mail_make($r, $kind));
    audit((int) me()['id'], (int) $r['id'], 'mail', $r['ref'] . ': ' . mail_kind_label($kind) . ' → ' . $r['email'] . ($ok ? '' : ' (gönderilemedi)'));
    flash($ok ? mail_kind_label($kind) . ' maili gönderildi: ' . $r['email'] : 'Mail gönderilemedi. Ayrıntısı e-posta kayıtlarında.', $ok ? 'ok' : 'error');
}

// ?p=onizleme&id=&tur= shows the mail in a frame; ham=1 is the mail itself, with its own headers
// because mail HTML needs inline styles the panel forbids. Nothing in the mail can run script.
function page_mail_preview(bool $isPost): void
{
    $r = load_reg();
    $kind = is_string($_GET['tur'] ?? null) ? $_GET['tur'] : '';
    if (!isset(mail_kinds()[$kind])) {
        flash('Bilinmeyen mail türü.', 'error');
        go('?p=kayit&id=' . (int) $r['id']);
    }
    $msg = mail_make($r, $kind, ['subject' => post('konu', 200), 'text' => post('metin', 5000)]);
    if ($isPost || isset($_GET['ham'])) {
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: same-origin');
        header("Content-Security-Policy: default-src 'none'; img-src 'self' https: data:; style-src 'unsafe-inline'; frame-ancestors 'self'; form-action 'none'; base-uri 'none'");
        echo $msg['html'];
        exit;
    }
    if ($kind === 'announce') go('?p=toplu&tur=announce');
    $self = '?p=kayit&id=' . (int) $r['id'];
    $why = mail_block($r, $kind);
    page('Mail önizleme', '<p class="crumb"><a href="' . h($self) . '">← ' . h($r['ref']) . '</a></p><div class="head"><h1>' . h(mail_kind_label($kind)) . '</h1><div class="tools">'
        . (can('editor') && isset(mail_card_kinds()[$kind]) ? mail_send_form($r, $kind, $why, mail_last((int) $r['id'], $kind)) : '') . '</div></div>'
        . ($why !== null ? '<p class="warn">Şu an gönderilemez. ' . h($why) . '</p>' : '')
        . '<dl class="facts mail-meta">' . '<dt>Kime</dt><dd>' . h($msg['to']) . '</dd><dt>Konu</dt><dd>' . h($msg['subject']) . '</dd></dl>'
        . '<iframe class="mail-frame" sandbox title="Mail önizlemesi" src="' . h('?p=onizleme&id=' . (int) $r['id'] . '&tur=' . $kind . '&ham=1') . '"></iframe>');
}

// ---------------------------------------------------------------- bulk mail

// ?p=toplu&tur=&<list filter>: who gets it, who is left out and why, preview, send.
function page_bulk(bool $isPost): void
{
    require_role('editor');
    $kinds = bulk_kinds();
    $kind = is_string($_GET['tur'] ?? null) && isset($kinds[$_GET['tur']]) ? $_GET['tur'] : MAIL_PAID_KIND;
    $fields = panel_fields();
    $query = list_query($_GET);
    $self = '?' . pk_query($query, ['p' => 'toplu', 'tur' => $kind]);
    $subject = post('konu', 200);
    $text = post('metin', 5000);

    if ($isPost) {
        // The people shown on the page are the people who get it, even if the list changed meanwhile.
        $once = post('once', 40);
        if ($once === '' || !isset($_SESSION['bulk_once'][$once])) {
            flash('Bu gönderim zaten başlatıldı. Aşağıdaki son gönderimlerden izleyebilirsiniz.', 'error');
            go($self);
        }
        try {
            $ids = explode(',', post_raw('ids'));
            $job = bulk_create($kind, $ids, ['subject' => $subject, 'text' => $text], (int) me()['id']);
            unset($_SESSION['bulk_once'][$once]);
            audit((int) me()['id'], null, 'mail', 'Toplu gönderim #' . $job . ': ' . $kinds[$kind] . ', ' . count(array_unique($ids)) . ' kişi');
            go('?p=toplu-is&id=' . $job . '&devam=1');
        } catch (InvalidArgumentException $e) {
            flash($e->getMessage(), 'error');
        }
    }

    $plan = bulk_plan(pk_filter(panel_rows(), $fields, $query), $kind);
    $n = count($plan['ok']);
    // Nobody is picked until someone ticks them; after a refused send the ticks stay.
    $picked = array_flip($isPost ? explode(',', post_raw('ids')) : []);
    $chosen = array_values(array_filter(array_map(fn($r) => (int) $r['id'], $plan['ok']), fn($id) => isset($picked[$id])));
    $c = count($chosen);
    $once = bin2hex(random_bytes(12));
    $_SESSION['bulk_once'] = array_slice($_SESSION['bulk_once'] ?? [], -20, null, true) + [$once => 1];

    $html = '<p class="crumb"><a href="?' . h(pk_query($query)) . '">← Kayıtlar</a></p><h1>Toplu mail</h1><nav class="presets" aria-label="Mail türü">';
    foreach ($kinds as $k => $label) $html .= '<a href="?' . h(pk_query($query, ['p' => 'toplu', 'tur' => $k])) . '"' . ($k === $kind ? ' aria-current="true"' : '') . '>' . h($label) . '</a>';
    $html .= '</nav>';
    $active = array_map(fn($a) => $a['label'] . ': ' . $a['text'], pk_active($fields, $query));
    if (isset($query['q'])) array_unshift($active, 'Arama: ' . $query['q']);

    $people = function (array $rows, callable $side): string {
        $s = '<ul class="people">';
        foreach ($rows as $x) {
            $r = $x['row'] ?? $x;
            $s .= '<li><a href="?p=kayit&amp;id=' . (int) $r['id'] . '">' . h(panel_name($r)) . '</a><small>' . h($side($x)) . '</small></li>';
        }
        return $s . '</ul>';
    };
    $html .= '<div class="bulk"><form class="card" method="post" action="' . h($self) . '">' . csrf_field()
        . '<input type="hidden" name="once" value="' . $once . '"><input type="hidden" name="ids" value="' . implode(',', $chosen) . '">'
        . '<h2>' . h($kinds[$kind]) . '</h2><dl class="facts"><dt>Liste</dt><dd>' . h($active ? implode(' · ', $active) : 'Tüm kayıtlar') . '</dd><dt>Gidecek</dt><dd><b data-picked>' . $c . ' kişi</b></dd>'
        . '<dt>Atlanacak</dt><dd>' . count($plan['skip']) . ' kişi</dd></dl>';
    if ($kind === 'announce') {
        $html .= '<label class="field"><span>Konu</span><input name="konu" maxlength="200" required value="' . h($subject) . '"></label>'
            . '<label class="field"><span>Metin</span><textarea name="metin" rows="9" maxlength="5000" required>' . h($text) . '</textarea></label>'
            . '<p class="muted">“Sayın …” ile başlayan selamlama, iletişim satırı ve imza kendiliğinden eklenir. Metinde {ad} yazarsanız yerine kişinin adı gelir.</p>';
    }
    if ($n) {
        $html .= '<div class="pick"><div class="pick-head"><button class="btn btn-quiet btn-sm" type="button" data-pick="all">Hepsini seç</button><button class="btn btn-quiet btn-sm" type="button" data-pick="none">Seçimi temizle</button><span data-count role="status">' . $c . ' / ' . $n . ' seçili</span></div><ul class="people pick-list">';
        foreach ($plan['ok'] as $r) {
            $id = (int) $r['id'];
            $off = $r['status'] === 'cancelled';
            $html .= '<li><label><input type="checkbox" value="' . $id . '"' . ($off ? ' data-cancelled' : '') . (isset($picked[$id]) ? ' checked' : '') . '><span><b>' . h(panel_name($r)) . ($off ? ' <em class="pick-off">İptal</em>' : '') . '</b><small>' . h($r['email']) . '</small><small>Kayıt: ' . h(dt($r['created_at'])) . '</small></span></label><a href="?p=kayit&amp;id=' . $id . '" target="_blank" rel="noopener">Aç</a></li>';
        }
        $html .= '</ul></div>';
    }
    $ask = '“' . $kinds[$kind] . '” maili {n} kişiye gönderilecek. Onaylıyor musunuz?';
    $html .= '<div class="btn-row"><button class="btn" type="submit"' . ($n ? ' data-send="{n} kişiye gönder" data-empty="Kişi seçin" data-ask="' . h($ask) . '" data-confirm="' . h(str_replace('{n}', (string) $c, $ask)) . '"' : '') . ($c ? '' : ' disabled data-off') . '>' . ($c ? $c . ' kişiye gönder' : ($n ? 'Kişi seçin' : 'Gönderilecek kişi yok')) . '</button>';
    $first = $n ? '?p=onizleme&id=' . (int) $plan['ok'][0]['id'] . '&tur=' . $kind . '&ham=1' : '';
    if ($n && $kind === 'announce') $html .= '<button class="btn btn-quiet" type="submit" formaction="' . h($first) . '" formtarget="onizle">Önizle</button>';
    $html .= '</div>';
    if ($plan['skip']) $html .= '<details><summary>Atlanacaklar (' . count($plan['skip']) . ')</summary>' . $people($plan['skip'], fn($x) => $x['why']) . '</details>';
    $html .= '</form><section class="card"><h2>Önizleme</h2>'
        . ($n ? '<p class="muted">' . h(panel_name($plan['ok'][0])) . ' için görünümü' . ($kind === 'announce' ? '. Metni yazıp “Önizle”ye basın.' : '.') . '</p><iframe class="mail-frame" sandbox name="onizle" title="Mail önizlemesi"' . ($kind === 'announce' ? '' : ' src="' . h($first) . '"') . '></iframe>' : '<p class="muted">Gönderilecek kişi olmadığı için önizleme yok.</p>')
        . '</section></div>';

    $jobs = db_all('SELECT * FROM mail_jobs ORDER BY id DESC LIMIT 10');
    if ($jobs) {
        $html .= '<section class="card"><h2>Son gönderimler</h2><ul class="people">';
        foreach ($jobs as $j) {
            $s = bulk_status((int) $j['id']);
            $html .= '<li><a href="?p=toplu-is&amp;id=' . (int) $j['id'] . '">' . h(mail_kind_label($j['kind']) . ($j['subject'] !== '' ? ': ' . $j['subject'] : '')) . '</a><small>' . h(dt($j['created_at']) . ' · ' . $s['sent'] . ' gönderildi' . ($s['pending'] ? ', ' . $s['pending'] . ' bekliyor' : '') . ($s['failed'] ? ', ' . $s['failed'] . ' gönderilemedi' : '')) . '</small></li>';
        }
        $html .= '</ul></section>';
    }
    page('Toplu mail', $html);
}

// ?p=toplu-is&id=: progress of one job. With devam=1 the page sends the next ten by itself.
function page_bulk_job(bool $isPost): void
{
    require_role('editor');
    $id = (int) (is_string($_GET['id'] ?? null) ? $_GET['id'] : 0);
    $job = db_one('SELECT * FROM mail_jobs WHERE id = ?', [$id]);
    if (!$job) {
        flash('Gönderim bulunamadı.', 'error');
        go('?p=toplu');
    }
    $self = '?p=toplu-is&id=' . $id;
    if ($isPost) {
        if (post('a', 20) === 'retry') {
            bulk_retry($id);
            go($self . '&devam=1');
        }
        @set_time_limit(240);
        $r = bulk_run($id);
        if ($r['stopped']) flash('Arka arkaya 3 mail gönderilemedi, gönderim durduruldu. Mail sunucusunu denetleyip yeniden deneyin.', 'error');
        go($self . ($r['left'] > 0 && !$r['stopped'] ? '&devam=1' : ''));
    }

    $s = bulk_status($id);
    $auto = isset($_GET['devam']) && $s['pending'] > 0;
    $states = ['sent' => 'Gönderildi', 'pending' => 'Bekliyor', 'failed' => 'Gönderilemedi', 'skipped' => 'Atlandı', 'sending' => 'Belirsiz'];
    $html = '<p class="crumb"><a href="?p=toplu">← Toplu mail</a></p><h1>' . h(mail_kind_label($job['kind']) . ($job['subject'] !== '' ? ': ' . $job['subject'] : '')) . '</h1><div class="stats">';
    foreach ($states as $k => $label) if ($s[$k] || in_array($k, ['sent', 'pending'], true)) $html .= '<div><span>' . $label . '</span><b>' . $s[$k] . '</b></div>';
    $html .= '</div>';
    if ($s['pending']) {
        $html .= '<form class="card" method="post" action="' . h($self) . '"' . ($auto ? ' data-auto' : '') . '>' . csrf_field()
            . '<p>' . ($auto ? 'Gönderiliyor. Bu sayfayı kapatırsanız gönderim durur; buradan sürdürebilirsiniz.' : $s['pending'] . ' mail bekliyor.') . '</p>'
            . '<button class="btn" type="submit" name="a" value="run">Sonraki ' . min(10, $s['pending']) . ' maili gönder</button></form>';
    } else {
        $html .= '<p class="flash">Gönderim tamamlandı: ' . $s['sent'] . ' mail gönderildi.</p>';
    }
    if ($s['sending'] && !$auto) $html .= '<p class="warn">“Belirsiz” satırlarda gönderim yarıda kesildi; mailin gidip gitmediği bilinmiyor. Aynı mail iki kez gitmesin diye kendiliğinden yeniden gönderilmez, kişinin sayfasından gönderebilirsiniz.</p>';
    if ($s['failed'] && !$auto) $html .= '<form class="card" method="post" action="' . h($self) . '">' . csrf_field() . '<p>' . $s['failed'] . ' mail gönderilemedi.</p><button class="btn btn-quiet" type="submit" name="a" value="retry">Gönderilemeyenleri yeniden dene</button></form>';
    $html .= '<section class="card"><h2>Kişiler</h2><ul class="people">';
    foreach (db_all('SELECT i.state AS item_state, i.error AS item_error, r.* FROM mail_job_items i LEFT JOIN registrations r ON r.id = i.registration_id WHERE i.job_id = ? ORDER BY i.id', [$id]) as $r) {
        $html .= '<li>' . ($r['id'] ? '<a href="?p=kayit&amp;id=' . (int) $r['id'] . '">' . h(panel_name($r)) . '</a>' : 'Silinmiş kayıt') . '<small>' . h($states[$r['item_state']] . ($r['item_error'] ? ': ' . $r['item_error'] : '')) . '</small></li>';
    }
    page('Toplu gönderim', $html . '</ul></section>');
}
