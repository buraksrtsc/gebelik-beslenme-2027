<?php
defined('GEBES') || defined('FK_APP') || exit;

// ?p=duzenle&id= changes the answers of a registration. Same file in the GEBES and Farmakoloji panels.
// The rules and the new price come from reg_update(), the ones the site itself uses.

const EDIT_LABEL = ['title' => 'Unvan', 'firstName' => 'Ad', 'lastName' => 'Soyad', 'nationality' => 'Uyruk', 'tckn' => 'T.C. kimlik no', 'passport' => 'Pasaport no',
    'birthDate' => 'Doğum tarihi', 'email' => 'E-posta', 'phone' => 'Telefon', 'profession' => 'Meslek', 'institution' => 'Kurum', 'city' => 'Şehir', 'category' => 'Kategori',
    'abstract' => 'Bildiri', 'abstractNo' => 'Bildiri no', 'stay' => 'Konaklama', 'hotel' => 'Otel', 'room' => 'Oda', 'roommateType' => 'Oda arkadaşı tipi',
    'companionName' => 'Refakatçi', 'roommate' => 'İstediği oda arkadaşı', 'matchOk' => 'Eşleştirme onayı', 'checkIn' => 'Giriş', 'checkOut' => 'Çıkış', 'transfer' => 'Transfer',
    'flightNo' => 'Uçuş no', 'flightTime' => 'Uçuş saati', 'arrivalTime' => 'Geliş saati', 'departureTime' => 'Hareket saati', 'flightLater' => 'Sonra gönderecek', 'courses' => 'Kurslar', 'gala' => 'Gala', 'guests' => 'Gala misafiri', 'invType' => 'Fatura tipi', 'invName' => 'Fatura ad soyad',
    'invTckn' => 'Fatura T.C. no', 'company' => 'Fatura unvanı', 'taxOffice' => 'Vergi dairesi', 'taxNo' => 'Vergi no', 'efatura' => 'e-Fatura', 'invAddress' => 'Fatura adresi',
    'payer' => 'Ödeyen', 'sponsorName' => 'Sponsor', 'total' => 'Tutar'];

function edit_post(array $old): array
{
    $in = [];
    foreach ($old as $k => $v) {
        if ($k === 'courses') $in[$k] = array_values(array_filter((array) ($_POST[$k] ?? []), 'is_string'));
        elseif (is_bool($v)) $in[$k] = !empty($_POST[$k]);
        elseif ($k === 'guests') $in[$k] = (int) post($k, 3);
        else $in[$k] = post($k);
    }
    if ($in['stay'] === 'yes' && $in['room'] === 'double' && $in['roommateType'] === 'participant' && $in['roommate'] === '') $in['matchOk'] = true;
    foreach (['kvkk', 'terms', 'marketing'] as $k) $in[$k] = $old[$k];
    return $in;
}

function page_edit(bool $isPost): void
{
    require_role('editor');
    $row = load_reg();
    $id = (int) $row['id'];
    $back = '?p=kayit&id=' . $id;
    if ($row['status'] === 'cancelled') { flash('İptal edilmiş kayıt düzenlenemez. Önce iptali geri alın.', 'error'); go($back); }
    $in = reg_edit_input($row);
    $err = [];
    if ($isPost) {
        $in = edit_post($in);
        $u = reg_update($row, $in);
        $err = $u['errors'];
        if (!$err) {
            if (!$u['changed']) { flash('Değişiklik yok.'); go($back); }
            if (array_intersect($u['changed'], ['stay', 'hotel', 'room', 'companionName'])) pair_clean();
            $what = implode(', ', array_map(fn($k) => EDIT_LABEL[$k] ?? $k, array_diff($u['changed'], ['total'])));
            audit((int) me()['id'], $id, 'edit', $what . ($u['new'] !== $u['old'] ? ' · tutar ' . money($u['old']) . ' → ' . money($u['new']) : ''));
            flash('Kayıt güncellendi.' . ($u['new'] !== $u['old'] ? ' Yeni tutar ' . money($u['new']) . ' (önceki ' . money($u['old']) . ').' : ''));
            go($back);
        }
    }

    $cfg = reg_cfg();
    $t = reg_txt('tr')['reg'];
    $e = fn(string $k) => isset($err[$k]) ? '<span class="errtxt">' . h($err[$k]) . '</span>' : '';
    $inp = fn(string $k, string $attrs = '', string $type = 'text') => '<label class="field"><span>' . h(EDIT_LABEL[$k]) . '</span><input type="' . $type . '" name="' . $k . '" value="' . h($in[$k]) . '" ' . $attrs . '>' . $e($k) . '</label>';
    $sel = function (string $k, array $map, string $empty = '') use ($in, $e) {
        $cur = (string) $in[$k];
        if ($cur !== '' && !isset($map[$cur])) $map[$cur] = $cur;
        $o = '<label class="field"><span>' . h(EDIT_LABEL[$k]) . '</span><select name="' . $k . '">' . ($empty !== '' ? '<option value="">' . h($empty) . '</option>' : '');
        foreach ($map as $v => $l) $o .= '<option value="' . h($v) . '"' . ((string) $v === $cur ? ' selected' : '') . '>' . h($l) . '</option>';
        return $o . '</select>' . $e($k) . '</label>';
    };
    $chk = fn(string $k, string $label) => '<label class="chk"><input type="checkbox" name="' . $k . '" value="1"' . (!empty($in[$k]) ? ' checked' : '') . '> ' . h($label) . $e($k) . '</label>';
    $card = fn(string $title, string ...$rows) => '<section class="card"><h2>' . h($title) . '</h2><div class="stack">' . implode('', $rows) . '</div></section>';
    $line = fn(string ...$f) => '<div class="row">' . implode('', $f) . '</div>';
    $list = fn(array $a) => array_combine($a, $a);
    $words = reg_txt($row['lang'])['reg']['personal'];
    $d = $cfg['dates'];
    $days = 'min="' . h($d['stayMin']) . '" max="' . h($d['stayMax']) . '"';
    $courses = '';
    foreach ($cfg['extras']['courses'] as $c) {
        $courses .= '<label class="chk"><input type="checkbox" name="courses[]" value="' . h($c['id']) . '"' . (in_array($c['id'], (array) $in['courses'], true) ? ' checked' : '') . '> ' . h($t['extras']['courseNames'][$c['id']] ?? $c['id']) . '</label>';
    }

    page('Kaydı düzenle', '<p class="crumb"><a href="' . h($back) . '">← ' . h($row['ref']) . '</a></p><div class="head"><h1>Kaydı düzenle · ' . h($row['ref']) . '</h1></div>'
        . ($err ? '<p class="flash flash-error" role="alert">Formda düzeltilecek alanlar var.</p>' : '')
        . '<p class="lead">Kategori, konaklama ya da ek hizmet değişirse tutar, kaydın yapıldığı günün fiyatıyla yeniden hesaplanır. Katılımcıya mail gitmez.</p>'
        . '<form method="post" class="stack edit">' . csrf_field()
        . $card('Kişisel bilgiler',
            $line($sel('title', $list($words['titles']), 'Seçin'), $inp('firstName', 'required maxlength="80"'), $inp('lastName', 'required maxlength="80"')),
            $line($sel('nationality', ['citizen' => 'T.C.', 'foreign' => 'Yabancı']), $inp('tckn', 'inputmode="numeric" maxlength="11"'), $inp('passport', 'maxlength="20"'), $inp('birthDate', 'placeholder="gg.aa.yyyy" maxlength="10"')),
            $line($inp('email', 'required', 'email'), $inp('phone', 'required', 'tel')),
            $line($sel('profession', $list($words['professions']), 'Seçin'), $inp('institution', 'maxlength="160"'), $inp('city', 'maxlength="80"')))
        . $card('Kongre kaydı', $line($sel('category', $t['congress']['categories']), $sel('abstract', ['no' => 'Yok', 'yes' => 'Var']), $inp('abstractNo', 'maxlength="40"')))
        . $card('Konaklama',
            $line($sel('stay', ['no' => 'İstemiyor', 'yes' => 'İstiyor']), $sel('hotel', array_column($cfg['hotels'], 'name', 'id'), 'Seçin'), $sel('room', ['single' => 'Tek kişilik', 'double' => 'Çift kişilik'], 'Seçin')),
            $line($inp('checkIn', $days, 'date'), $inp('checkOut', $days, 'date')),
            $line($sel('roommateType', ['participant' => 'Kongre katılımcısı', 'companion' => 'Refakatçi'], 'Seçin'), $inp('companionName', 'maxlength="120"'), $inp('roommate', 'maxlength="120"')))
        . $card('Transfer ve ekler',
            $line($sel('transfer', ['none' => 'İstemiyor', 'arrival' => 'Yalnız geliş', 'departure' => 'Yalnız dönüş', 'both' => 'Geliş ve dönüş']), $inp('flightNo', 'maxlength="20"'), $inp('arrivalTime', '', 'time'), $inp('departureTime', '', 'time')),
            $courses . $e('courses'), $chk('gala', 'Gala yemeğine katılacak'),
            $line($sel('guests', range(0, (int) $cfg['extras']['gala']['maxGuests']))))
        . $card('Fatura',
            $line($sel('invType', ['personal' => 'Bireysel', 'corporate' => 'Kurumsal']), $sel('payer', $t['invoice']['payers']), $inp('sponsorName', 'maxlength="160"')),
            $line($inp('invName', 'maxlength="160"'), $inp('invTckn', 'inputmode="numeric" maxlength="11"')),
            $line($inp('company', 'maxlength="200"'), $inp('taxOffice', 'maxlength="80"'), $inp('taxNo', 'inputmode="numeric" maxlength="11"')),
            $chk('efatura', 'e-Fatura mükellefi'), $inp('invAddress', 'maxlength="400"'))
        . '<div class="tools"><button class="btn" type="submit">Kaydet</button> <a class="btn btn-quiet" href="' . h($back) . '">Vazgeç</a></div></form>');
}
