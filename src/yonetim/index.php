<?php
// Registration admin panel. Roles: viewer (reads, prints, exports), editor (+ payments, mails, edits,
// rooms, check-in, cancel, notes), admin (+ users). Every change is written to the audit table.
// The list, mail, room and people pages live in pages-*.php; the columns and filters in fields.php.
require dirname(__DIR__) . '/api/lib/bootstrap.php';
require __DIR__ . '/lib.php';
require dirname(__DIR__) . '/api/lib/bulk.php';
foreach (['panel-kit', 'fields', 'pages-lists', 'pages-mail', 'pages-rooms', 'pages-people', 'pages-edit'] as $f) require __DIR__ . "/$f.php";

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

    payments_import_legacy();
    switch ($p) {
        case 'kayit': page_detail($isPost);
        case 'duzenle': page_edit($isPost);
        case 'csv': page_csv();
        case 'yazdir': page_print();
        case 'onizleme': page_mail_preview($isPost);
        case 'yaka': page_badges();
        case 'giris': page_checkin($isPost);
        case 'odalar': page_rooms($isPost);
        case 'oda-listesi': page_room_list();
        case 'geceler': page_nights();
        case 'toplu': page_bulk($isPost);
        case 'toplu-is': page_bulk_job($isPost);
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

// Whole lira, as people write it: "12.500", "12500,00" or "12 500".
function parse_amount(string $s): ?int
{
    $s = preg_replace('/[\s.]/', '', $s);
    $s = preg_replace('/,00?$/', '', $s);
    if (!preg_match('/^\d{1,9}$/', $s) || (int) $s < 1) return null;
    return (int) $s;
}

function load_reg(): array
{
    $r = db_one('SELECT * FROM registrations WHERE id = ?', [(int) ($_GET['id'] ?? 0)]);
    if (!$r) { flash('Kayıt bulunamadı.', 'error'); go('?'); }
    return $r;
}

// ---------------------------------------------------------------- detail

function page_detail(bool $isPost): void
{
    $row = load_reg();
    $id = (int) $row['id'];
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
        ['Giriş – çıkış', implode(' – ', array_map(fn($x) => fmt_date($x, 'tr'), array_filter([$in['checkIn'] ?? '', $in['checkOut'] ?? ''])))],
        ['Oda arkadaşı', ['participant' => 'Kongre katılımcısı', 'companion' => 'Refakatçi'][$in['roommateType'] ?? ''] ?? ''],
        ['Refakatçi adı', $in['companionName'] ?? ''], ['Oda arkadaşı adı', $in['roommate'] ?? ''],
        ['Eşleştirme', !empty($in['matchOk']) ? 'Sekretarya eşleştirsin (onay verdi)' : ''],
    ] : [['Konaklama', 'İstemiyor']]) . $sec('Ek hizmetler', [
        ['Transfer', $tr[$in['transfer'] ?? 'none'] ?? ''], ...array_map(fn($k, $v) => [['flightNo' => 'Uçuş no', 'arrivalTime' => 'Geliş saati', 'departureTime' => 'Hareket saati'][$k], $v === '' ? 'Bekleniyor' : $v], array_keys(reg_travel($in)), array_values(reg_travel($in))),
        ['Uçuş saati (eski kayıt)', $in['flightTime'] ?? ''],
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
    $edit = can('editor');
    $pay = payments_card($row, $edit && $s !== 'cancelled') . '<section class="card"><h2>Ücret kalemleri</h2>' . $items . '</section>' . mail_card($row, $edit);

    $mails = db_all('SELECT * FROM mail_log WHERE registration_id = ? ORDER BY id DESC', [$id]);
    $ml = '<section class="card"><h2>Gönderim geçmişi</h2>';
    if ($mails) {
        $ml .= '<ul class="log">';
        foreach ($mails as $m) $ml .= '<li><span class="dot ' . ($m['ok'] ? 'dot-ok' : 'dot-bad') . '"></span>' . h($m['kind'] === 'notify' ? 'Sekretarya bildirimi' : mail_kind_label($m['kind'])) . ' → ' . h($m['recipient'])
            . '<small>' . h(dt($m['created_at'])) . ($m['ok'] ? '' : ' · gönderilemedi: ' . h($m['error'])) . '</small></li>';
        $ml .= '</ul>';
    } else $ml .= '<p class="muted">Mail kaydı yok.</p>';
    $ml .= '</section>';

    $notes = '<section class="card"><h2>İç not</h2>';
    if (can('editor')) {
        $notes .= '<form method="post" class="stack">' . csrf_field() . '<input type="hidden" name="a" value="note"><label class="field"><span class="sr">Not</span><textarea name="note" rows="3" maxlength="2000">' . h($row['note'] ?? '') . '</textarea></label><button class="btn btn-quiet" type="submit">Notu kaydet</button></form>';
    } else $notes .= '<p>' . ($row['note'] ? nl2br(h($row['note'])) : '<span class="muted">Not yok.</span>') . '</p>';
    $notes .= '</section>';

    $hist = db_all('SELECT a.*, u.name FROM audit a LEFT JOIN users u ON u.id = a.user_id WHERE a.registration_id = ? ORDER BY a.id DESC LIMIT 50', [$id]);
    $hl = '<section class="card"><h2>İşlem geçmişi</h2><ul class="log">';
    foreach ($hist as $a) $hl .= '<li>' . h(AUDIT_LABEL[$a['action']] ?? $a['action']) . ($a['detail'] && $a['action'] !== 'created' ? ': ' . h($a['detail']) : '') . '<small>' . h(dt($a['created_at'])) . ' · ' . h($a['name'] ?? 'Site') . '</small></li>';
    $hl .= '</ul></section>';

    $danger = '';
    if (can('editor')) {
        $danger = '<form method="post" class="danger">' . csrf_field() . ($s === 'cancelled'
            ? '<input type="hidden" name="a" value="restore"><button class="btn btn-quiet" type="submit">İptali geri al</button>'
            : '<input type="hidden" name="a" value="cancel"><button class="btn btn-danger" type="submit" data-confirm="Bu kayıt iptal edilsin mi? Katılımcıya mail gitmez.">Kaydı iptal et</button>') . '</form>';
    }

    page($row['ref'], '<p class="crumb"><a href="?">← Kayıtlar</a></p><div class="head"><div><h1>' . h($row['ref']) . ' · ' . h($row['first_name'] . ' ' . $row['last_name']) . '</h1>'
        . '<p class="status-line">' . status_badge($s) . ' <span>' . h(dt($row['created_at'])) . ' · ' . strtoupper(h($row['lang'])) . ' form</span></p></div>'
        . ($edit ? '<a class="btn btn-quiet" href="?p=duzenle&amp;id=' . $id . '">Kaydı düzenle</a>' : '') . '</div>'
        . '<div class="detail"><div class="col-main">' . $info . '</div><div class="col-side">' . $pay . $ml . $notes . $hl . $danger . '</div></div>');
}

// What is owed, what came in, every payment, and the form for the next one.
function payments_card(array $row, bool $edit): string
{
    $b = reg_balance($row);
    $list = db_all('SELECT p.*, u.name AS who FROM payments p LEFT JOIN users u ON u.id = p.created_by WHERE p.registration_id = ? ORDER BY p.paid_on, p.id', [(int) $row['id']]);
    $facts = [['Ödenmesi gereken', money($b['due'])], ['Toplam ödenen', money($b['paid'])], [$b['left'] < 0 ? 'Fazla ödenen' : 'Kalan', money(abs($b['left']))]];
    $o = '<section class="card card-pay"><h2>Ödemeler</h2><dl class="facts">';
    foreach ($facts as [$k, $v]) $o .= '<dt>' . $k . '</dt><dd><b>' . $v . '</b></dd>';
    $o .= '<dt>Durum</dt><dd>' . pay_badge($b['state']) . '</dd></dl>';
    if ($list) {
        $o .= '<div class="table-wrap"><table class="table"><thead><tr><th>Tarih</th><th class="num">Tutar</th><th>Not</th><th>Giren</th>' . ($edit ? '<th></th>' : '') . '</tr></thead><tbody>';
        foreach ($list as $p) {
            $o .= '<tr><td>' . h(dt($p['paid_on'])) . '</td><td class="num">' . money($p['amount']) . '</td><td>' . h($p['note'] ?? '') . '</td><td>' . h($p['who'] ?? '–') . '</td>'
                . ($edit ? '<td class="actions"><form method="post" class="inline">' . csrf_field() . '<input type="hidden" name="a" value="pay_del"><input type="hidden" name="pid" value="' . (int) $p['id'] . '">'
                    . '<button class="btn btn-danger btn-sm" type="submit" data-confirm="' . h(money($p['amount']) . ' tutarındaki ödeme silinsin mi?') . '">Sil</button></form></td>' : '') . '</tr>';
        }
        $o .= '</tbody></table></div>';
    } else $o .= '<p class="muted">Henüz ödeme girilmedi.</p>';
    if ($edit) {
        $o .= '<form method="post" class="stack pay-form">' . csrf_field() . '<input type="hidden" name="a" value="pay_add"><h3>Ödeme ekle</h3><div class="row">'
            . field('paid_on', 'Tarih', today(), 'date', 'required max="' . today() . '"')
            . field('amount', 'Tutar (TL)', $b['left'] > 0 ? (string) $b['left'] : '', 'text', 'required inputmode="numeric" autocomplete="off"') . '</div>'
            . field('note', 'Not (banka, dekont açıklaması…)', '', 'text', 'maxlength="300"')
            . '<div><button class="btn" type="submit">Ödemeyi kaydet</button></div></form>';
    }
    return $o . '</section>';
}

function detail_action(array $row, string $a, int $uid): void
{
    $id = (int) $row['id'];
    $s = $row['status'];
    switch ($a) {
        case 'pay_add':
            if ($s === 'cancelled') { flash('İptal edilmiş kayda ödeme girilemez. Önce iptali geri alın.', 'error'); return; }
            $amount = parse_amount(post('amount', 20));
            $date = post('paid_on', 10);
            if (!is_iso_date($date) || $date > today()) { flash('Geçerli, bugünden ileri olmayan bir ödeme tarihi girin.', 'error'); return; }
            if ($amount === null) { flash('Tutar 1 TL veya daha fazla, tam sayı olmalı.', 'error'); return; }
            db_run('INSERT INTO payments (registration_id, paid_on, amount, note, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?)',
                [$id, $date, $amount, post('note', 300), $uid, now()]);
            payment_sync($id);
            audit($uid, $id, 'payment_add', money($amount) . ', ' . dt($date) . (post('note', 300) !== '' ? ', ' . post('note', 300) : ''));
            $b = reg_balance($row);
            flash('Ödeme eklendi: ' . money($amount) . '. ' . ($b['left'] > 0 ? 'Kalan: ' . money($b['left']) . '.' : 'Ödeme tamamlandı; "' . mail_kind_label(MAIL_PAID_KIND) . '" mailini gönderebilirsiniz.'));
            return;
        case 'pay_del':
            $p = db_one('SELECT * FROM payments WHERE id = ? AND registration_id = ?', [(int) post('pid', 12), $id]);
            if (!$p) { flash('Ödeme bulunamadı.', 'error'); return; }
            db_run('DELETE FROM payments WHERE id = ?', [(int) $p['id']]);
            payment_sync($id);
            audit($uid, $id, 'payment_del', money($p['amount']) . ', ' . dt($p['paid_on']) . ($p['note'] ? ', ' . $p['note'] : ''));
            flash('Ödeme silindi.');
            return;
        case 'mail_send':
            mail_send_action($row);
            return;
        case 'cancel':
            if ($s === 'cancelled') return;
            db_run('UPDATE registrations SET status = ?, updated_at = ? WHERE id = ?', ['cancelled', now(), $id]);
            pair_remove($id);
            audit($uid, $id, 'cancel', STATUS_LABEL[$s]);
            flash('Kayıt iptal edildi.');
            return;
        case 'restore':
            if ($s !== 'cancelled') return;
            db_run('UPDATE registrations SET status = ?, updated_at = ? WHERE id = ?', [$row['confirmed_at'] ? 'confirmed' : 'pending', now(), $id]);
            payment_sync($id);
            audit($uid, $id, 'restore', STATUS_LABEL[db_one('SELECT status FROM registrations WHERE id = ?', [$id])['status']]);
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
