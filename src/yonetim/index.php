<?php
// Registration admin panel. Roles: viewer (reads, exports), editor (+ payments, mails,
// cancel, notes), admin (+ users). Every change is written to the audit table.
require dirname(__DIR__) . '/api/lib/bootstrap.php';
require __DIR__ . '/lib.php';

if (!app_ready()) {
    panel_headers();
    http_response_code(503);
    echo '<!doctype html><meta charset="utf-8"><title>Kayıt paneli</title><p style="font-family:sans-serif;padding:2rem">Panel henüz kurulmadı: sunucu ayarları (veritabanı) eksik.</p>';
    exit;
}
panel_session();
$p = is_string($_GET['p'] ?? null) ? $_GET['p'] : '';
$isPost = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
if ($isPost) check_csrf();

try {
    $hasUsers = (int) db_one('SELECT COUNT(*) AS n FROM users')['n'] > 0;

    if (!$hasUsers) page_setup($isPost);
    if ($p === 'cikis' && $isPost) {
        if (me()) audit((int) me()['id'], null, 'logout');
        $_SESSION = [];
        session_regenerate_id(true);
        flash('Çıkış yaptınız.');
        go('?');
    }
    if (!me()) page_login($isPost);

    switch ($p) {
        case 'kayit': page_detail($isPost);
        case 'csv': page_csv();
        case 'kullanicilar': page_users($isPost);
        case 'hesap': page_account($isPost);
        default: page_list();
    }
} catch (Throwable $e) {
    error_log('gebes panel: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    page('Hata', '<h1>Bir şeyler ters gitti</h1><p>İşlem tamamlanamadı. Sayfayı yenileyip yeniden deneyin; sorun sürerse teknik destek ile görüşün.</p><p><a href="?">Kayıtlara dön</a></p>', false);
}

// ---------------------------------------------------------------- first admin

function page_setup(bool $isPost): void
{
    $crm = '<div class="stack card"><a class="btn" href="sso.php">CRM hesabıyla giriş</a><p class="muted">Simple Event ekibi CRM hesabıyla şifre girmeden girer; hesabı ilk girişte kendiliğinden açılır.</p></div>';
    $token = (string) (app_config()['setupToken'] ?? '');
    if ($token === '') page('Kurulum', '<h1>Kurulum</h1>' . $crm . '<p class="muted">Kurulum anahtarıyla yönetici hesabı açmak için sunucu ayarlarına bir kurulum anahtarı (SETUP_TOKEN) eklenmeli.</p>', false);
    $err = '';
    if ($isPost) {
        $name = post('name', 120);
        $email = mb_strtolower(post('email', 190));
        $pass = post_raw('password');
        if (login_blocked('setup')) $err = 'Çok fazla deneme yapıldı. 15 dakika sonra yeniden deneyin.';
        elseif (!hash_equals($token, post_raw('token'))) {
            db_run('INSERT INTO login_attempts (ip, email, created_at) VALUES (?, ?, ?)', [client_ip(), 'setup', now()]);
            $err = 'Kurulum anahtarı yanlış.';
        } elseif ($name === '' || !is_valid_email($email)) $err = 'Ad ve geçerli bir e-posta girin.';
        elseif ($pass === '') $err = 'Bir şifre girin.';
        else {
            db_run('INSERT INTO users (email, name, role, pass_hash, active, created_at) VALUES (?, ?, ?, ?, 1, ?)',
                [$email, $name, 'admin', password_hash($pass, PASSWORD_DEFAULT), now()]);
            $id = (int) db()->lastInsertId();
            audit($id, null, 'setup', $email);
            sign_in(db_one('SELECT * FROM users WHERE id = ?', [$id]));
            flash('Yönetici hesabınız açıldı. Diğer kullanıcıları "Kullanıcılar" sayfasından ekleyebilirsiniz.');
            go('?');
        }
    }
    page('Kurulum', '<h1>İlk yönetici hesabı</h1><p class="lead">Panelde henüz kullanıcı yok.</p>'
        . $crm . '<h2>Kurulum anahtarıyla yönetici hesabı</h2>'
        . ($err ? '<p class="flash flash-error" role="alert">' . h($err) . '</p>' : '')
        . '<form method="post" class="stack card">' . csrf_field()
        . field('token', 'Kurulum anahtarı', '', 'password', 'autocomplete="off" required')
        . field('name', 'Adınız soyadınız', post('name'), 'text', 'required autocomplete="name"')
        . field('email', 'E-posta', post('email'), 'email', 'required autocomplete="username"')
        . field('password', 'Şifre', '', 'password', 'required autocomplete="new-password"')
        . '<button class="btn" type="submit">Hesabı aç</button></form>', false);
}

// ---------------------------------------------------------------- login

function page_login(bool $isPost): void
{
    $err = '';
    $email = '';
    if ($isPost && ($_GET['p'] ?? '') === 'giris') {
        $email = mb_strtolower(post('email', 190));
        $pass = post_raw('password');
        if (login_blocked($email)) $err = 'Çok fazla hatalı deneme yapıldı. 15 dakika sonra yeniden deneyin.';
        elseif ($u = login_try($email, $pass)) {
            sign_in($u);
            audit((int) $u['id'], null, 'login');
            go('?');
        } else $err = 'E-posta ya da şifre yanlış.';
    }
    page('Giriş', '<h1>Kayıt paneli</h1><p class="lead">2. Ulusal Gebelik ve Beslenme Kongresi kayıtları</p>'
        . ($err ? '<p class="flash flash-error" role="alert">' . h($err) . '</p>' : '')
        . '<div class="stack card"><a class="btn" href="sso.php">CRM hesabıyla giriş</a>'
        . '<p class="muted">Simple Event ekibi CRM hesabıyla şifre girmeden girer.</p></div>'
        . '<h2>Dış kullanıcı girişi</h2>'
        . '<form method="post" action="?p=giris" class="stack card">' . csrf_field()
        . field('email', 'E-posta', $email, 'email', 'required autocomplete="username"')
        . field('password', 'Şifre', '', 'password', 'required autocomplete="current-password"')
        . '<button class="btn" type="submit">Giriş yap</button></form>', false);
}

function field(string $name, string $label, string $value = '', string $type = 'text', string $attrs = ''): string
{
    return '<label class="field"><span>' . h($label) . '</span><input type="' . h($type) . '" name="' . h($name) . '" value="' . h($value) . '" ' . $attrs . '></label>';
}

// ---------------------------------------------------------------- list

function list_filter(): array
{
    $status = is_string($_GET['durum'] ?? null) && in_array($_GET['durum'], REG_STATUSES, true) ? $_GET['durum'] : '';
    $q = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 80) : '';
    $where = [];
    $args = [];
    if ($status) { $where[] = 'status = ?'; $args[] = $status; }
    if ($q !== '') {
        $where[] = "(ref LIKE ? OR first_name LIKE ? OR last_name LIKE ? OR email LIKE ? OR phone LIKE ? OR (first_name || ' ' || last_name) LIKE ?)";
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
        array_push($args, $like, $like, $like, $like, $like, $like);
    }
    return [$status, $q, $where ? 'WHERE ' . implode(' AND ', $where) : '', $args];
}

function page_list(): void
{
    [$status, $q, $where, $args] = list_filter();
    if (db_is_mysql(db())) $where = str_replace("(first_name || ' ' || last_name)", "CONCAT(first_name, ' ', last_name)", $where);
    $per = 50;
    $total = (int) db_one("SELECT COUNT(*) AS n FROM registrations $where", $args)['n'];
    $pages = max(1, (int) ceil($total / $per));
    $pg = min($pages, max(1, (int) ($_GET['s'] ?? 1)));
    $rows = db_all("SELECT * FROM registrations $where ORDER BY id DESC LIMIT $per OFFSET " . (($pg - 1) * $per), $args);

    $counts = array_fill_keys(REG_STATUSES, 0);
    $sum = ['total' => 0, 'paid' => 0];
    foreach (db_all('SELECT status, COUNT(*) AS n, SUM(total) AS t, SUM(paid_amount) AS pd FROM registrations GROUP BY status') as $r) {
        $counts[$r['status']] = (int) $r['n'];
        if ($r['status'] !== 'cancelled') { $sum['total'] += (int) $r['t']; $sum['paid'] += (int) $r['pd']; }
    }
    $all = array_sum($counts);
    $cats = reg_txt('tr')['reg']['congress']['categories'];

    $tabs = '<a href="?' . h(http_build_query(array_filter(['q' => $q]))) . '"' . ($status === '' ? ' aria-current="true"' : '') . '>Tümü <b>' . $all . '</b></a>';
    foreach (REG_STATUSES as $s) {
        $tabs .= '<a href="?' . h(http_build_query(array_filter(['durum' => $s, 'q' => $q]))) . '"' . ($status === $s ? ' aria-current="true"' : '') . '>'
            . h(STATUS_LABEL[$s]) . ' <b>' . $counts[$s] . '</b></a>';
    }
    $html = '<div class="head"><h1>Kayıtlar</h1><a class="btn btn-quiet" href="?' . h(http_build_query(array_filter(['p' => 'csv', 'durum' => $status, 'q' => $q]))) . '">Excel için indir (CSV)</a></div>'
        . '<div class="stats"><div><span>Toplam kayıt</span><b>' . ($all - $counts['cancelled']) . '</b></div>'
        . '<div><span>Toplam tutar</span><b>' . money($sum['total']) . '</b></div>'
        . '<div><span>Bekleyen ödeme</span><b>' . money(max(0, $sum['total'] - $sum['paid'])) . '</b></div>'
        . '<div><span>Alınan ödeme</span><b>' . money($sum['paid']) . '</b></div>'
        . '<div><span>Onay maili bekleyen</span><b>' . $counts['paid'] . '</b></div></div>'
        . '<form class="filters" method="get"><input type="hidden" name="durum" value="' . h($status) . '">'
        . '<label class="search"><span class="sr">Ara</span><input type="search" name="q" value="' . h($q) . '" placeholder="Kayıt no, ad, e-posta ya da telefon"></label>'
        . '<button class="btn btn-quiet" type="submit">Ara</button></form>'
        . '<nav class="tabs" aria-label="Duruma göre">' . $tabs . '</nav>';

    if (!$rows) {
        $html .= '<p class="empty">' . ($q !== '' || $status ? 'Bu filtreye uyan kayıt yok.' : 'Henüz kayıt gelmedi. Site üzerinden gelen kayıtlar burada listelenir.') . '</p>';
    } else {
        $html .= '<div class="table-wrap"><table class="table"><thead><tr><th>Kayıt no</th><th>Ad soyad</th><th>Kategori</th><th class="num">Tutar</th><th class="num">Ödenen</th><th>Durum</th><th>Tarih</th></tr></thead><tbody>';
        foreach ($rows as $r) {
            $html .= '<tr><td><a href="?p=kayit&amp;id=' . (int) $r['id'] . '"><b>' . h($r['ref']) . '</b></a></td>'
                . '<td>' . h($r['first_name'] . ' ' . $r['last_name']) . '<small>' . h($r['email']) . '</small></td>'
                . '<td>' . h($cats[$r['category']] ?? $r['category']) . '</td>'
                . '<td class="num">' . money($r['total']) . '</td>'
                . '<td class="num">' . ($r['paid_amount'] !== null ? money($r['paid_amount']) : '–') . '</td>'
                . '<td>' . status_badge($r['status']) . '</td><td>' . h(dt($r['created_at'])) . '</td></tr>';
        }
        $html .= '</tbody></table></div>';
        if ($pages > 1) {
            $html .= '<nav class="pager" aria-label="Sayfalar">';
            for ($i = 1; $i <= $pages; $i++) {
                $html .= '<a href="?' . h(http_build_query(array_filter(['durum' => $status, 'q' => $q, 's' => $i > 1 ? $i : null]))) . '"' . ($i === $pg ? ' aria-current="page"' : '') . '>' . $i . '</a>';
            }
            $html .= '</nav>';
        }
    }
    page('Kayıtlar', $html);
}

// ---------------------------------------------------------------- detail

function page_detail(bool $isPost): void
{
    $id = (int) ($_GET['id'] ?? 0);
    $row = db_one('SELECT * FROM registrations WHERE id = ?', [$id]);
    if (!$row) { flash('Kayıt bulunamadı.', 'error'); go('?'); }
    $back = '?p=kayit&id=' . $id;
    if ($isPost) {
        require_role('editor');
        detail_action($row, post_raw('a'), (int) me()['id']);
        go($back);
    }

    $d = reg_data($row);
    $in = $d['input'];
    $t = reg_txt('tr')['reg'];
    $yes = fn($b) => $b ? 'Evet' : 'Hayır';
    $sec = function (string $title, array $pairs) {
        $o = '<section class="card"><h2>' . h($title) . '</h2><dl class="facts">';
        foreach ($pairs as [$k, $v]) if ($v !== '' && $v !== null) $o .= '<dt>' . h($k) . '</dt><dd>' . nl2br(h($v)) . '</dd>';
        return $o . '</dl></section>';
    };
    $foreign = ($in['nationality'] ?? '') === 'foreign';
    $hotel = find_by_id(reg_cfg()['hotels'], $in['hotel'] ?? '');
    $courseNames = array_map(fn($c) => $t['extras']['courseNames'][$c] ?? $c, $in['courses'] ?? []);
    $tr = ['none' => 'İstemiyor', 'arrival' => 'Yalnız geliş', 'departure' => 'Yalnız dönüş', 'both' => 'Geliş ve dönüş'];

    $info = $sec('Kişisel bilgiler', [
        ['Unvan', $in['title'] ?? ''], ['Ad soyad', $row['first_name'] . ' ' . $row['last_name']],
        ['Uyruk', $foreign ? 'Yabancı' : 'T.C.'], [$foreign ? 'Pasaport no' : 'T.C. kimlik no', $foreign ? ($in['passport'] ?? '') : ($in['tckn'] ?? '')],
        ['Doğum tarihi', $in['birthDate'] ?? ''], ['E-posta', $row['email']], ['Telefon', $row['phone']],
        ['Meslek', $in['profession'] ?? ''], ['Kurum', $in['institution'] ?? ''], ['Şehir', $in['city'] ?? ''],
    ]) . $sec('Kongre kaydı', [
        ['Kategori', $t['congress']['categories'][$row['category']] ?? $row['category']],
        ['Dönem', ($d['price']['period'] ?? '') === 'early' ? 'Erken kayıt' : 'Normal kayıt'],
        ['Bildiri sunacak', $yes(($in['abstract'] ?? '') === 'yes') . (($in['abstractNo'] ?? '') !== '' ? ' (no: ' . $in['abstractNo'] . ')' : '')],
    ]) . $sec('Konaklama', ($in['stay'] ?? '') === 'yes' ? [
        ['Otel', $hotel['name'] ?? ($in['hotel'] ?? '')], ['Oda', ($in['room'] ?? '') === 'double' ? 'Çift kişilik' : 'Tek kişilik'],
        ['Giriş – çıkış', ($in['checkIn'] ?? '') . ' – ' . ($in['checkOut'] ?? '')],
        ['Oda arkadaşı', ['participant' => 'Kongre katılımcısı', 'companion' => 'Refakatçi'][$in['roommateType'] ?? ''] ?? ''],
        ['Refakatçi adı', $in['companionName'] ?? ''], ['Oda arkadaşı adı', $in['roommate'] ?? ''],
        ['Eşleştirme', !empty($in['matchOk']) ? 'Sekretarya eşleştirsin (onay verdi)' : ''],
    ] : [['Konaklama', 'İstemiyor']]) . $sec('Ek hizmetler', [
        ['Transfer', $tr[$in['transfer'] ?? 'none'] ?? ''], ['Uçuş', trim(($in['flightNo'] ?? '') . ' ' . ($in['flightTime'] ?? ''))],
        ['Kurslar', implode(', ', $courseNames) ?: 'Yok'],
        ['Gala yemeği', !empty($in['gala']) ? 'Evet' . (($in['guests'] ?? 0) ? ' (+' . $in['guests'] . ' misafir)' : '') : 'Hayır'],
    ]) . $sec('Fatura', ($in['invType'] ?? '') === 'corporate' ? [
        ['Tip', 'Kurumsal'], ['Unvan', $in['company'] ?? ''], ['Vergi dairesi', $in['taxOffice'] ?? ''], ['Vergi no', $in['taxNo'] ?? ''],
        ['e-Fatura mükellefi', $yes(!empty($in['efatura']))], ['Adres', $in['invAddress'] ?? ''],
        ['Ödeyen', $t['invoice']['payers'][$in['payer'] ?? 'self'] ?? ''], ['Sponsor', $in['sponsorName'] ?? ''],
    ] : [
        ['Tip', 'Bireysel'], ['Ad soyad', $in['invName'] ?? ''], ['T.C. kimlik no', $in['invTckn'] ?? ''], ['Adres', $in['invAddress'] ?? ''],
        ['Ödeyen', $t['invoice']['payers'][$in['payer'] ?? 'self'] ?? ''], ['Sponsor', $in['sponsorName'] ?? ''],
    ]) . $sec('Onaylar', [['KVKK', $yes(!empty($in['kvkk']))], ['İptal/iade koşulları', $yes(!empty($in['terms']))], ['Duyuru izni', $yes(!empty($in['marketing']))]]);

    $items = '<table class="lines">';
    foreach ($d['price']['items'] as $it) $items .= '<tr><td>' . h(reg_item_label($it, $in, 'tr')) . '</td><td class="num">' . money($it['amount']) . '</td></tr>';
    $items .= '<tr class="sum"><td>Toplam</td><td class="num">' . money($row['total']) . '</td></tr></table>';

    $s = $row['status'];
    $paid = $row['paid_amount'] !== null;
    $pay = '<section class="card card-pay"><h2>Ödeme ve durum</h2><p class="status-line">' . status_badge($s)
        . ($paid ? ' <span>' . money($row['paid_amount']) . ' alındı, ' . h(dt($row['paid_at'])) . '</span>' : '') . '</p>'
        . ($paid && (int) $row['paid_amount'] !== (int) $row['total'] ? '<p class="warn">Alınan tutar kayıt tutarından farklı (fark: ' . money((int) $row['total'] - (int) $row['paid_amount']) . ').</p>' : '')
        . ($row['payment_note'] ? '<p class="muted">Ödeme notu: ' . h($row['payment_note']) . '</p>' : '')
        . ($row['confirmed_at'] ? '<p class="muted">Onay maili: ' . h(dt($row['confirmed_at'])) . ($row['confirmed_by'] ? ', ' . h(user_name((int) $row['confirmed_by'])) : '') . '</p>' : '')
        . $items;

    if (can('editor') && $s !== 'cancelled') {
        $pay .= '<form method="post" class="stack pay-form">' . csrf_field() . '<input type="hidden" name="a" value="payment">'
            . '<h3>' . ($paid ? 'Ödemeyi düzelt' : 'Ödeme gir') . '</h3><div class="row">'
            . field('amount', 'Alınan tutar (₺)', (string) ($row['paid_amount'] ?? $row['total']), 'number', 'min="0" max="10000000" step="1" required inputmode="numeric"')
            . field('paid_at', 'Ödeme tarihi', (string) ($row['paid_at'] ?? today()), 'date', 'required')
            . '</div>' . field('payment_note', 'Not (banka, dekont açıklaması…)', (string) ($row['payment_note'] ?? ''), 'text', 'maxlength="300"')
            . '<button class="btn btn-quiet" type="submit">' . ($paid ? 'Ödemeyi güncelle' : 'Ödemeyi kaydet') . '</button></form>';
        if ($paid) {
            $again = $s === 'confirmed';
            $pay .= '<form method="post" class="confirm-box">' . csrf_field() . '<input type="hidden" name="a" value="confirm_mail">'
                . '<p>' . ($again ? 'Onay maili gönderildi. Gerekirse yeniden gönderebilirsiniz.' : 'Ödeme girildi. Katılımcıya kaydının kesinleştiğini bildiren maili gönderin.') . '</p>'
                . '<button class="btn" type="submit" data-confirm="' . h($row['email'] . ' adresine "Kaydınız kesinleşti" maili gönderilecek. Devam edilsin mi?') . '">'
                . ($again ? 'Onay mailini yeniden gönder' : 'Kayıt kesinleşti maili gönder') . '</button></form>';
        } else {
            $pay .= '<p class="muted">"Kayıt kesinleşti" maili, ödeme girildikten sonra gönderilebilir.</p>';
        }
    }
    $pay .= '</section>';

    $mails = db_all('SELECT * FROM mail_log WHERE registration_id = ? ORDER BY id DESC', [$id]);
    $kinds = ['received' => 'Kayıt alındı + ödeme talimatı', 'notify' => 'Sekretarya bildirimi', 'confirmed' => 'Kayıt kesinleşti'];
    $ml = '<section class="card"><h2>Gönderilen mailler</h2>';
    if ($mails) {
        $ml .= '<ul class="log">';
        foreach ($mails as $m) $ml .= '<li><span class="dot ' . ($m['ok'] ? 'dot-ok' : 'dot-bad') . '"></span>' . h($kinds[$m['kind']] ?? $m['kind']) . ' → ' . h($m['recipient'])
            . '<small>' . h(dt($m['created_at'])) . ($m['ok'] ? '' : ' · gönderilemedi: ' . h($m['error'])) . '</small></li>';
        $ml .= '</ul>';
    } else $ml .= '<p class="muted">Mail kaydı yok.</p>';
    if (can('editor') && $s !== 'cancelled') {
        $ml .= '<form method="post">' . csrf_field() . '<input type="hidden" name="a" value="resend_received"><button class="btn btn-quiet" type="submit" data-confirm="Ödeme talimatı maili yeniden gönderilsin mi?">Ödeme talimatı mailini yeniden gönder</button></form>';
    }
    $ml .= '</section>';

    $notes = '<section class="card"><h2>İç not</h2>';
    if (can('editor')) {
        $notes .= '<form method="post" class="stack">' . csrf_field() . '<input type="hidden" name="a" value="note"><label class="field"><span class="sr">Not</span><textarea name="note" rows="3" maxlength="2000">' . h($row['note'] ?? '') . '</textarea></label><button class="btn btn-quiet" type="submit">Notu kaydet</button></form>';
    } else $notes .= '<p>' . ($row['note'] ? nl2br(h($row['note'])) : '<span class="muted">Not yok.</span>') . '</p>';
    $notes .= '</section>';

    $hist = db_all('SELECT a.*, u.name FROM audit a LEFT JOIN users u ON u.id = a.user_id WHERE a.registration_id = ? ORDER BY a.id DESC LIMIT 50', [$id]);
    $acts = ['created' => 'Kayıt oluşturuldu', 'payment' => 'Ödeme girildi', 'confirm_mail' => 'Onay maili gönderildi', 'confirm_fail' => 'Onay maili gönderilemedi',
        'resend_received' => 'Ödeme talimatı yeniden gönderildi', 'cancel' => 'İptal edildi', 'restore' => 'İptal geri alındı', 'note' => 'Not güncellendi'];
    $hl = '<section class="card"><h2>İşlem geçmişi</h2><ul class="log">';
    foreach ($hist as $a) $hl .= '<li>' . h($acts[$a['action']] ?? $a['action']) . ($a['detail'] && $a['action'] !== 'created' ? ': ' . h($a['detail']) : '') . '<small>' . h(dt($a['created_at'])) . ' · ' . h($a['name'] ?? 'Site') . '</small></li>';
    $hl .= '</ul></section>';

    $danger = '';
    if (can('editor')) {
        $danger = '<form method="post" class="danger">' . csrf_field() . ($s === 'cancelled'
            ? '<input type="hidden" name="a" value="restore"><button class="btn btn-quiet" type="submit">İptali geri al</button>'
            : '<input type="hidden" name="a" value="cancel"><button class="btn btn-danger" type="submit" data-confirm="Bu kayıt iptal edilsin mi? Katılımcıya mail gitmez.">Kaydı iptal et</button>') . '</form>';
    }

    page($row['ref'], '<p class="crumb"><a href="?">← Kayıtlar</a></p><div class="head"><h1>' . h($row['ref']) . ' · ' . h($row['first_name'] . ' ' . $row['last_name']) . '</h1>'
        . '<p class="muted">' . h(dt($row['created_at'])) . ' · ' . strtoupper(h($row['lang'])) . ' form</p></div>'
        . '<div class="detail"><div class="col-main">' . $info . '</div><div class="col-side">' . $pay . $ml . $notes . $hl . $danger . '</div></div>');
}

function user_name(int $id): string
{
    return (string) (db_one('SELECT name FROM users WHERE id = ?', [$id])['name'] ?? '');
}

function detail_action(array $row, string $a, int $uid): void
{
    $id = (int) $row['id'];
    $s = $row['status'];
    switch ($a) {
        case 'payment':
            if ($s === 'cancelled') { flash('İptal edilmiş kayda ödeme girilemez. Önce iptali geri alın.', 'error'); return; }
            $amount = filter_var($_POST['amount'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 10000000]]);
            $date = post('paid_at', 10);
            if ($amount === false || !is_iso_date($date) || $date > today()) { flash('Geçerli bir tutar ve bugünden ileri olmayan bir tarih girin.', 'error'); return; }
            db_run('UPDATE registrations SET paid_amount = ?, paid_at = ?, payment_note = ?, status = ?, updated_at = ? WHERE id = ?',
                [$amount, $date, post('payment_note', 300), $s === 'confirmed' ? 'confirmed' : 'paid', now(), $id]);
            audit($uid, $id, 'payment', money($amount) . ', ' . dt($date));
            flash('Ödeme kaydedildi.' . ($s === 'confirmed' ? '' : ' Şimdi "Kayıt kesinleşti" mailini gönderebilirsiniz.'));
            return;
        case 'confirm_mail':
            if ($row['paid_amount'] === null || !in_array($s, ['paid', 'confirmed'], true)) { flash('Önce ödemeyi girin.', 'error'); return; }
            if (deliver($row, 'confirmed', mail_confirmed($row))) {
                db_run('UPDATE registrations SET status = ?, confirmed_at = ?, confirmed_by = ?, updated_at = ? WHERE id = ?', ['confirmed', now(), $uid, now(), $id]);
                audit($uid, $id, 'confirm_mail', $row['email']);
                flash($row['email'] . ' adresine "Kayıt kesinleşti" maili gönderildi.');
            } else {
                audit($uid, $id, 'confirm_fail', $row['email']);
                flash('Mail gönderilemedi; kayıt durumu değişmedi. Ayrıntı "Gönderilen mailler" bölümünde. Biraz sonra yeniden deneyin.', 'error');
            }
            return;
        case 'resend_received':
            if ($s === 'cancelled') return;
            $ok = deliver($row, 'received', mail_received($row));
            audit($uid, $id, 'resend_received', $ok ? 'ok' : 'hata');
            flash($ok ? 'Ödeme talimatı maili yeniden gönderildi.' : 'Mail gönderilemedi. Ayrıntı "Gönderilen mailler" bölümünde.', $ok ? 'ok' : 'error');
            return;
        case 'cancel':
            if ($s === 'cancelled') return;
            db_run('UPDATE registrations SET status = ?, updated_at = ? WHERE id = ?', ['cancelled', now(), $id]);
            audit($uid, $id, 'cancel', STATUS_LABEL[$s]);
            flash('Kayıt iptal edildi.');
            return;
        case 'restore':
            if ($s !== 'cancelled') return;
            $to = $row['confirmed_at'] ? 'confirmed' : ($row['paid_amount'] !== null ? 'paid' : 'pending');
            db_run('UPDATE registrations SET status = ?, updated_at = ? WHERE id = ?', [$to, now(), $id]);
            audit($uid, $id, 'restore', STATUS_LABEL[$to]);
            flash('İptal geri alındı.');
            return;
        case 'note':
            db_run('UPDATE registrations SET note = ?, updated_at = ? WHERE id = ?', [post('note', 2000), now(), $id]);
            audit($uid, $id, 'note');
            flash('Not kaydedildi.');
            return;
    }
    flash('Bilinmeyen işlem.', 'error');
}

// ---------------------------------------------------------------- CSV

function csv_cell($v): string
{
    $v = (string) $v;
    if ($v !== '' && strpbrk($v[0], "=+-@\t\r") !== false) $v = "'" . $v;
    return '"' . str_replace('"', '""', $v) . '"';
}

function page_csv(): void
{
    [, , $where, $args] = list_filter();
    if (db_is_mysql(db())) $where = str_replace("(first_name || ' ' || last_name)", "CONCAT(first_name, ' ', last_name)", $where);
    $rows = db_all("SELECT * FROM registrations $where ORDER BY id", $args);
    $t = reg_txt('tr')['reg'];
    $hotels = array_column(reg_cfg()['hotels'], 'name', 'id');
    audit((int) me()['id'], null, 'export', count($rows) . ' kayıt');
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="kayitlar-' . date('Y-m-d') . '.csv"');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    $head = ['Kayıt no', 'Durum', 'Kayıt tarihi', 'Dil', 'Unvan', 'Ad', 'Soyad', 'Uyruk', 'T.C./Pasaport', 'Doğum tarihi', 'E-posta', 'Telefon',
        'Meslek', 'Kurum', 'Şehir', 'Kategori', 'Dönem', 'Bildiri', 'Otel', 'Oda', 'Oda arkadaşı tipi', 'Refakatçi/oda arkadaşı', 'Eşleştirme onayı',
        'Giriş', 'Çıkış', 'Transfer', 'Uçuş', 'Kurslar', 'Gala', 'Gala misafir', 'Fatura tipi', 'Fatura ad/unvan', 'Fatura T.C./vergi no', 'Vergi dairesi',
        'e-Fatura', 'Fatura adresi', 'Ödeyen', 'Sponsor', 'Tutar', 'Ödenen', 'Ödeme tarihi', 'Ödeme notu', 'Onay maili', 'Duyuru izni', 'İç not'];
    fwrite($out, implode(';', array_map('csv_cell', $head)) . "\r\n");
    foreach ($rows as $r) {
        $d = reg_data($r);
        $i = $d['input'];
        $corp = ($i['invType'] ?? '') === 'corporate';
        $stay = ($i['stay'] ?? '') === 'yes';
        $line = [$r['ref'], STATUS_LABEL[$r['status']] ?? $r['status'], dt($r['created_at']), strtoupper($r['lang']), $i['title'] ?? '', $r['first_name'], $r['last_name'],
            ($i['nationality'] ?? '') === 'foreign' ? 'Yabancı' : 'T.C.', ($i['nationality'] ?? '') === 'foreign' ? ($i['passport'] ?? '') : ($i['tckn'] ?? ''),
            $i['birthDate'] ?? '', $r['email'], $r['phone'], $i['profession'] ?? '', $i['institution'] ?? '', $i['city'] ?? '',
            $t['congress']['categories'][$r['category']] ?? $r['category'], ($d['price']['period'] ?? '') === 'early' ? 'Erken' : 'Normal',
            ($i['abstract'] ?? '') === 'yes' ? 'Evet ' . ($i['abstractNo'] ?? '') : 'Hayır',
            $stay ? ($hotels[$i['hotel'] ?? ''] ?? ($i['hotel'] ?? '')) : '', $stay ? (($i['room'] ?? '') === 'double' ? 'Çift' : 'Tek') : '',
            ['participant' => 'Katılımcı', 'companion' => 'Refakatçi'][$i['roommateType'] ?? ''] ?? '',
            ($i['companionName'] ?? '') ?: ($i['roommate'] ?? ''), !empty($i['matchOk']) ? 'Evet' : '',
            $stay ? ($i['checkIn'] ?? '') : '', $stay ? ($i['checkOut'] ?? '') : '',
            ['none' => '', 'arrival' => 'Geliş', 'departure' => 'Dönüş', 'both' => 'Geliş+dönüş'][$i['transfer'] ?? 'none'] ?? '',
            trim(($i['flightNo'] ?? '') . ' ' . ($i['flightTime'] ?? '')),
            implode(', ', array_map(fn($c) => $t['extras']['courseNames'][$c] ?? $c, $i['courses'] ?? [])),
            !empty($i['gala']) ? 'Evet' : '', !empty($i['gala']) ? (int) ($i['guests'] ?? 0) : '',
            $corp ? 'Kurumsal' : 'Bireysel', $corp ? ($i['company'] ?? '') : ($i['invName'] ?? ''), $corp ? ($i['taxNo'] ?? '') : ($i['invTckn'] ?? ''),
            $corp ? ($i['taxOffice'] ?? '') : '', $corp ? (!empty($i['efatura']) ? 'Evet' : 'Hayır') : '', $i['invAddress'] ?? '',
            $t['invoice']['payers'][$i['payer'] ?? 'self'] ?? '', $i['sponsorName'] ?? '',
            (int) $r['total'], $r['paid_amount'] ?? '', $r['paid_at'] ? dt($r['paid_at']) : '', $r['payment_note'] ?? '',
            $r['confirmed_at'] ? dt($r['confirmed_at']) : '', !empty($i['marketing']) ? 'Evet' : 'Hayır', $r['note'] ?? ''];
        fwrite($out, implode(';', array_map('csv_cell', $line)) . "\r\n");
    }
    fclose($out);
    exit;
}

// ---------------------------------------------------------------- users

function page_users(bool $isPost): void
{
    require_role('admin');
    $meId = (int) me()['id'];
    if ($isPost) {
        $a = post_raw('a');
        if ($a === 'create') {
            $name = post('name', 120);
            $email = mb_strtolower(post('email', 190));
            $role = post_raw('role');
            if ($name === '' || !is_valid_email($email) || !isset(ROLES[$role])) flash('Ad, geçerli bir e-posta ve yetki seçin.', 'error');
            elseif (is_crm_email($email)) flash('CRM hesapları CRM ile girişte kendiliğinden açılır.', 'error');
            elseif (db_one('SELECT id FROM users WHERE email = ?', [$email])) flash('Bu e-posta ile bir kullanıcı zaten var.', 'error');
            else {
                $pass = new_password();
                db_run('INSERT INTO users (email, name, role, pass_hash, active, created_at) VALUES (?, ?, ?, ?, 1, ?)', [$email, $name, $role, password_hash($pass, PASSWORD_DEFAULT), now()]);
                audit($meId, null, 'user_create', "$email ($role)");
                $_SESSION['shown_pass'] = [$email, $pass];
            }
            go('?p=kullanicilar');
        }
        $uid = (int) ($_POST['id'] ?? 0);
        $u = db_one('SELECT * FROM users WHERE id = ?', [$uid]);
        if (!$u) go('?p=kullanicilar');
        $admins = (int) db_one("SELECT COUNT(*) AS n FROM users WHERE role = 'admin' AND active = 1")['n'];
        $lastAdmin = $u['role'] === 'admin' && (int) $u['active'] === 1 && $admins <= 1;
        if (is_crm_user($u) && in_array($a, ['role', 'reset'], true)) {
            flash('CRM hesaplarının yetkisi ve girişi CRM\'den yönetilir.', 'error');
            go('?p=kullanicilar');
        }
        if ($a === 'role') {
            $role = post_raw('role');
            if (!isset(ROLES[$role])) flash('Geçersiz yetki.', 'error');
            elseif ($uid === $meId) flash('Kendi yetkinizi değiştiremezsiniz.', 'error');
            elseif ($lastAdmin && $role !== 'admin') flash('En az bir etkin yönetici kalmalı.', 'error');
            else { db_run('UPDATE users SET role = ? WHERE id = ?', [$role, $uid]); audit($meId, null, 'user_role', $u['email'] . " → $role"); flash($u['name'] . ' için yetki güncellendi.'); }
        } elseif ($a === 'toggle') {
            if ($uid === $meId) flash('Kendi hesabınızı kapatamazsınız.', 'error');
            elseif ($lastAdmin) flash('En az bir etkin yönetici kalmalı.', 'error');
            else {
                $on = (int) $u['active'] === 1 ? 0 : 1;
                db_run('UPDATE users SET active = ? WHERE id = ?', [$on, $uid]);
                audit($meId, null, $on ? 'user_on' : 'user_off', $u['email']);
                flash($u['name'] . ($on ? ' yeniden etkin.' : ' artık giriş yapamaz.'));
            }
        } elseif ($a === 'reset') {
            $pass = new_password();
            db_run('UPDATE users SET pass_hash = ? WHERE id = ?', [password_hash($pass, PASSWORD_DEFAULT), $uid]);
            audit($meId, null, 'user_reset', $u['email']);
            $_SESSION['shown_pass'] = [$u['email'], $pass];
        }
        go('?p=kullanicilar');
    }

    $html = '<div class="head"><h1>Kullanıcılar</h1></div>';
    if (!empty($_SESSION['shown_pass'])) {
        [$em, $pw] = $_SESSION['shown_pass'];
        unset($_SESSION['shown_pass']);
        $html .= '<div class="card secret" role="status"><h2>Geçici şifre</h2><p><b>' . h($em) . '</b> için şifre aşağıda. Yalnız bir kez gösterilir; kişiye güvenli bir yoldan iletin, ilk girişte "Hesabım" sayfasından değiştirsin.</p>'
            . '<p class="pw"><code>' . h($pw) . '</code></p><p class="muted">Giriş adresi: ' . h(site_url('yonetim/')) . '</p></div>';
    }
    $roleSelect = function (string $cur, string $name = 'role') {
        $o = '<select name="' . $name . '">';
        foreach (ROLES as $k => $v) $o .= '<option value="' . $k . '"' . ($k === $cur ? ' selected' : '') . '>' . h($v) . '</option>';
        return $o . '</select>';
    };
    $html .= '<section class="card"><h2>Yeni kullanıcı</h2><p class="muted">Görüntüleyen: kayıtları görür ve indirir. Düzenleyen: ayrıca ödeme girer, mail gönderir, iptal eder. Yönetici: ayrıca kullanıcıları yönetir.</p>'
        . '<form method="post" class="row row-end">' . csrf_field() . '<input type="hidden" name="a" value="create">'
        . field('name', 'Ad soyad', '', 'text', 'required maxlength="120"') . field('email', 'E-posta', '', 'email', 'required')
        . '<label class="field"><span>Yetki</span>' . $roleSelect('viewer') . '</label><button class="btn" type="submit">Kullanıcı ekle</button></form></section>';
    $html .= '<div class="table-wrap"><table class="table"><thead><tr><th>Ad</th><th>Yetki</th><th>Son giriş</th><th>Durum</th><th></th></tr></thead><tbody>';
    foreach (db_all('SELECT * FROM users ORDER BY active DESC, name') as $u) {
        $self = (int) $u['id'] === $meId;
        $crm = is_crm_user($u);
        $form = fn($a, $inner) => '<form method="post" class="inline">' . csrf_field() . '<input type="hidden" name="a" value="' . $a . '"><input type="hidden" name="id" value="' . (int) $u['id'] . '">' . $inner . '</form>';
        $html .= '<tr' . ((int) $u['active'] ? '' : ' class="off"') . '><td>' . h($u['name']) . ($self ? ' <small class="tag">siz</small>' : '') . '<small>' . h($u['email']) . '</small></td><td>'
            . ($self || $crm ? h(ROLES[$u['role']]) . ($crm ? ' <small class="tag">CRM</small>' : '') : $form('role', $roleSelect($u['role']) . ' <button class="btn btn-quiet btn-sm" type="submit">Kaydet</button>'))
            . '</td><td>' . h(dt($u['last_login_at'])) . '</td><td>' . ((int) $u['active'] ? 'Etkin' : 'Kapalı') . '</td><td class="actions">'
            . ($self ? '' : ($crm ? '' : $form('reset', '<button class="btn btn-quiet btn-sm" type="submit" data-confirm="' . h($u['name']) . ' için yeni geçici şifre oluşturulsun mu? Eski şifre çalışmaz.">Şifre sıfırla</button>'))
                . $form('toggle', '<button class="btn btn-quiet btn-sm" type="submit"' . ((int) $u['active'] ? ' data-confirm="' . h($u['name']) . ' artık giriş yapamayacak. Devam edilsin mi?">Kapat' : '>Etkinleştir') . '</button>'))
            . '</td></tr>';
    }
    $html .= '</tbody></table></div>';
    page('Kullanıcılar', $html);
}

// ---------------------------------------------------------------- own account

function page_account(bool $isPost): void
{
    $u = me();
    $crm = is_crm_user($u);
    if ($isPost && $crm) go('?p=hesap');
    if ($isPost) {
        $cur = post_raw('current');
        $new = post_raw('new');
        if (!password_verify($cur, $u['pass_hash'])) flash('Mevcut şifre yanlış.', 'error');
        elseif ($new === '') flash('Yeni şifreyi girin.', 'error');
        elseif ($new !== post_raw('new2')) flash('Yeni şifreler aynı değil.', 'error');
        else {
            db_run('UPDATE users SET pass_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $u['id']]);
            audit((int) $u['id'], null, 'password');
            sign_in(db_one('SELECT * FROM users WHERE id = ?', [$u['id']]));
            flash('Şifreniz değişti.');
        }
        go('?p=hesap');
    }
    page('Hesabım', '<div class="head"><h1>Hesabım</h1></div><section class="card narrow"><dl class="facts"><dt>Ad</dt><dd>' . h($u['name']) . '</dd><dt>E-posta</dt><dd>' . h($u['email']) . '</dd><dt>Yetki</dt><dd>' . h(ROLES[$u['role']]) . '</dd></dl>'
        . ($crm ? '<p class="muted">Bu hesap CRM ile giriş yapar; şifresi ve yetkisi CRM\'den yönetilir.</p></section>' : '')
        . ($crm ? '' : '<h2>Şifre değiştir</h2><form method="post" class="stack">' . csrf_field()
        . field('current', 'Mevcut şifre', '', 'password', 'required autocomplete="current-password"')
        . field('new', 'Yeni şifre', '', 'password', 'required autocomplete="new-password"')
        . field('new2', 'Yeni şifre (tekrar)', '', 'password', 'required autocomplete="new-password"')
        . '<button class="btn" type="submit">Şifreyi değiştir</button></form></section>'));
}
