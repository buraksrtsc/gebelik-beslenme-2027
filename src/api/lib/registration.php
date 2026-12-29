<?php
defined('GEBES') or exit;

const REG_STATUSES = ['pending', 'paid', 'confirmed', 'cancelled'];

// Checks a submitted form against the same rules and conditions as the page.
// Returns [clean values, errors by field name]. Hidden fields come back empty.
// $staff: an edit in the panel. The e-mail is not typed twice and the consents are not asked again.
function reg_validate(array $in, string $lang, string $todayIso, bool $staff = false): array
{
    $cfg = reg_cfg();
    $t = reg_txt($lang)['reg'];
    $E = $t['err'];
    $err = [];
    $out = [];

    $str = function (string $k, int $max = 200, bool $multiline = false) use ($in, &$err, $E) {
        $v = $in[$k] ?? '';
        if (!is_string($v) && !is_int($v)) return '';
        $v = (string) $v;
        if (!mb_check_encoding($v, 'UTF-8')) { $err[$k] = $E['invalid']; return ''; }
        $v = $multiline ? preg_replace('/[^\P{C}\n]/u', ' ', str_replace("\r\n", "\n", $v)) : preg_replace('/\p{C}/u', ' ', $v);
        $v = trim($v);
        if (mb_strlen($v) > $max) { $err[$k] = $E['tooLong']; return ''; }
        return $v;
    };
    $need = function (string $k, int $max = 200, bool $multiline = false) use ($str, &$err, $E) {
        $v = $str($k, $max, $multiline);
        if ($v === '' && !isset($err[$k])) $err[$k] = $E['required'];
        return $v;
    };
    $enum = function (string $k, array $allowed, ?string $default = null) use ($in, &$err, $E) {
        $v = $in[$k] ?? $default;
        if (is_string($v) && in_array($v, $allowed, true)) return $v;
        $err[$k] = $E['required'];
        return '';
    };
    $bool = function (string $k) use ($in) {
        $v = $in[$k] ?? false;
        return $v === true || $v === 1 || in_array($v, ['true', '1', 'on'], true);
    };

    // 1. Personal
    $titles = array_merge(reg_txt('tr')['reg']['personal']['titles'], reg_txt('en')['reg']['personal']['titles']);
    $out['title'] = $need('title', 40);
    if ($out['title'] !== '' && !in_array($out['title'], $titles, true)) $err['title'] = $E['required'];
    $out['firstName'] = $need('firstName', 80);
    $out['lastName'] = $need('lastName', 80);
    $out['nationality'] = $enum('nationality', ['citizen', 'foreign'], 'citizen');
    $foreign = $out['nationality'] === 'foreign';
    $out['tckn'] = $foreign ? '' : $need('tckn', 11);
    if (!$foreign && $out['tckn'] !== '' && !is_valid_tckn($out['tckn'])) $err['tckn'] = $E['tckn'];
    $out['passport'] = $foreign ? $need('passport', 30) : '';
    $out['birthDate'] = $need('birthDate', 10);
    if ($out['birthDate'] !== '' && !is_valid_birth_date($out['birthDate'], $todayIso)) $err['birthDate'] = $E['birthDate'];
    $out['email'] = $need('email', 190);
    if ($out['email'] !== '' && !is_valid_email($out['email'])) $err['email'] = $E['email'];
    $email2 = $staff ? '' : $need('email2', 190);
    if ($email2 !== '' && !isset($err['email']) && mb_strtolower($email2) !== mb_strtolower($out['email'])) $err['email2'] = $E['emailMatch'];
    $out['phone'] = $need('phone', 40);
    if ($out['phone'] !== '' && !is_valid_phone($out['phone'], $foreign)) $err['phone'] = $E['phone'];
    $out['profession'] = $need('profession', 120);
    $out['institution'] = $need('institution', 200);
    $out['city'] = $need('city', 80);

    // 2. Congress
    $out['category'] = $enum('category', array_column($cfg['categories'], 'id'));
    $out['abstract'] = $enum('abstract', ['no', 'yes'], 'no');
    $out['abstractNo'] = $out['abstract'] === 'yes' ? $str('abstractNo', 40) : '';

    // 3. Accommodation
    $out['stay'] = $enum('stay', ['no', 'yes']);
    $stay = $out['stay'] === 'yes';
    foreach (['hotel', 'room', 'roommateType', 'companionName', 'roommate', 'checkIn', 'checkOut'] as $k) $out[$k] = '';
    $out['matchOk'] = false;
    if ($stay) {
        $out['hotel'] = $enum('hotel', array_column($cfg['hotels'], 'id'));
        $out['room'] = $enum('room', ['single', 'double']);
        if ($out['room'] === 'double') {
            $out['roommateType'] = $enum('roommateType', ['participant', 'companion']);
            if ($out['roommateType'] === 'companion') $out['companionName'] = $need('companionName', 120);
            if ($out['roommateType'] === 'participant') {
                $out['roommate'] = $str('roommate', 120);
                if ($out['roommate'] === '') {
                    $out['matchOk'] = $staff || $bool('matchOk');
                    if (!$out['matchOk']) $err['matchOk'] = $E['consent'];
                }
            }
        }
        $d = $cfg['dates'];
        foreach (['checkIn', 'checkOut'] as $k) {
            $v = $need($k, 10);
            if ($v !== '' && (!is_iso_date($v) || $v < $d['stayMin'] || $v > $d['stayMax'])) $err[$k] = $E['dates'];
            $out[$k] = $v;
        }
        if (!isset($err['checkIn']) && !isset($err['checkOut']) && nights_between($out['checkIn'], $out['checkOut']) < 1) $err['checkOut'] = $E['dates'];
    }

    // 4. Extras
    $out['transfer'] = $enum('transfer', ['none', 'arrival', 'departure', 'both'], 'none');
    $hasTransfer = in_array($out['transfer'], ['arrival', 'departure', 'both'], true);
    // Flight details are never required; "send later" leaves them empty. The panel may still fill them in.
    $out['flightLater'] = $hasTransfer && $bool('flightLater');
    $asked = $hasTransfer && ($staff || !$out['flightLater']);
    $out['flightNo'] = $asked ? $str('flightNo', 20) : '';
    $out['arrivalTime'] = $asked && $out['transfer'] !== 'departure' ? $str('arrivalTime', 5) : '';
    $out['departureTime'] = $asked && $out['transfer'] !== 'arrival' ? $str('departureTime', 5) : '';
    foreach (['arrivalTime', 'departureTime'] as $k) {
        if ($out[$k] !== '' && !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $out[$k])) $err[$k] = $E['invalid'];
    }
    $courseIds = array_column($cfg['extras']['courses'], 'id');
    $courses = $in['courses'] ?? [];
    $courses = is_array($courses) ? array_values(array_unique(array_filter($courses, 'is_string'))) : [];
    if (array_diff($courses, $courseIds)) $err['courses'] = $E['invalid'];
    $out['courses'] = array_values(array_intersect($courseIds, $courses));
    $out['gala'] = $bool('gala');
    $guests = $in['guests'] ?? '0';
    $guests = is_numeric($guests) ? (int) $guests : -1;
    if ($out['gala'] && ($guests < 0 || $guests > (int) $cfg['extras']['gala']['maxGuests'])) $err['guests'] = $E['invalid'];
    $out['guests'] = $out['gala'] ? max(0, $guests) : 0;

    // 5. Invoice
    $out['invType'] = $enum('invType', ['personal', 'corporate'], 'personal');
    foreach (['invName', 'invTckn', 'company', 'taxOffice', 'taxNo'] as $k) $out[$k] = '';
    $out['efatura'] = false;
    if ($out['invType'] === 'personal') {
        $out['invName'] = $need('invName', 160);
        if (!$foreign) {
            $out['invTckn'] = $need('invTckn', 11);
            if ($out['invTckn'] !== '' && !is_valid_tckn($out['invTckn'])) $err['invTckn'] = $E['tckn'];
        }
    } else {
        $out['company'] = $need('company', 200);
        $out['taxOffice'] = $need('taxOffice', 80);
        $out['taxNo'] = $need('taxNo', 10);
        if ($out['taxNo'] !== '' && !is_valid_tax_no($out['taxNo'])) $err['taxNo'] = $E['taxNo'];
        $out['efatura'] = $bool('efatura');
    }
    $out['invAddress'] = $need('invAddress', 500, true);
    $out['payer'] = $enum('payer', ['self', 'institution', 'sponsor'], 'self');
    $out['sponsorName'] = $out['payer'] === 'sponsor' ? $need('sponsorName', 160) : '';

    // 6. Consents
    foreach (['kvkk', 'terms'] as $k) {
        $out[$k] = $bool($k);
        if (!$out[$k] && !$staff) $err[$k] = $E['consent'];
    }
    $out['marketing'] = $bool('marketing');

    return [$out, $err];
}

// Travel details of a person who asked for a transfer, by the direction asked; '' is still awaited.
function reg_travel(array $in): array
{
    $t = $in['transfer'] ?? 'none';
    if (!in_array($t, ['arrival', 'departure', 'both'], true)) return [];
    $out = ['flightNo' => (string) ($in['flightNo'] ?? '')];
    if ($t !== 'departure') $out['arrivalTime'] = (string) ($in['arrivalTime'] ?? '');
    if ($t !== 'arrival') $out['departureTime'] = (string) ($in['departureTime'] ?? '');
    return $out;
}

function reg_selection(array $c): array
{
    return [
        'category' => $c['category'],
        'stay' => ['want' => $c['stay'] === 'yes', 'hotel' => $c['hotel'], 'room' => $c['room'],
            'roommateType' => $c['roommateType'], 'checkIn' => $c['checkIn'], 'checkOut' => $c['checkOut']],
        'extras' => ['transfer' => $c['transfer'], 'courses' => $c['courses'], 'gala' => $c['gala'], 'guests' => $c['guests']],
    ];
}

// Places taken per course by registrations that are not cancelled.
function reg_course_counts(): array
{
    $n = [];
    // An unpaid registration holds its seat only until its payment is due; a part payment keeps it.
    $due = date('Y-m-d H:i:s', time() - 86400 * ((int) (reg_cfg()['payment']['dueDays'] ?? 7) + 1));
    foreach (db_all("SELECT data FROM registrations WHERE status <> 'cancelled' AND (status <> 'pending' OR created_at > ? OR paid_amount > 0)", [$due]) as $r) {
        $d = json_decode($r['data'], true);
        foreach ($d['input']['courses'] ?? [] as $id) $n[$id] = ($n[$id] ?? 0) + 1;
    }
    return $n;
}

function reg_full_courses(array $wanted): array
{
    if (!$wanted) return [];
    $taken = reg_course_counts();
    $full = [];
    foreach (reg_cfg()['extras']['courses'] as $c) {
        if (in_array($c['id'], $wanted, true) && ($taken[$c['id']] ?? 0) >= (int) $c['capacity']) $full[] = $c['id'];
    }
    return $full;
}

// Saves a checked registration. A repeated token (double click, retry) returns the first one.
function reg_create(array $clean, string $lang, string $token, string $ip): array
{
    $existing = db_one('SELECT * FROM registrations WHERE token = ?', [$token]);
    if ($existing) return [$existing, false];

    $cfg = reg_cfg();
    $price = compute_price($cfg, reg_selection($clean), today());
    $data = json_encode(['input' => $clean, 'price' => $price], JSON_UNESCAPED_UNICODE);
    $pdo = db();
    $pdo->beginTransaction();
    try {
        db_run('INSERT INTO registrations (token, lang, status, first_name, last_name, email, id_no, phone, category, total, data, ip, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$token, $lang, 'pending', $clean['firstName'], $clean['lastName'], mb_strtolower($clean['email']), reg_id_no($clean),
             $clean['phone'], $clean['category'], $price['total'], $data, $ip, now(), now()]);
        $id = (int) $pdo->lastInsertId();
        db_run('UPDATE registrations SET ref = ? WHERE id = ?', [reg_ref($id), $id]);
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        $again = db_one('SELECT * FROM registrations WHERE token = ?', [$token]);
        if ($again) return [$again, false];
        throw $e;
    }
    return [db_one('SELECT * FROM registrations WHERE id = ?', [$id]), true];
}

// ---------------------------------------------------------------- payments

// Before the payments table there was one amount on the registration. It moves over as one payment.
// One statement: two requests at the same moment cannot both write it. A moved payment that is
// deleted later does not come back, because payment_sync() empties paid_amount.
function payments_import_legacy(): int
{
    return db_run('INSERT INTO payments (registration_id, paid_on, amount, note, created_by, created_at)
        SELECT r.id, COALESCE(r.paid_at, SUBSTR(r.created_at, 1, 10)), r.paid_amount, SUBSTR(r.payment_note, 1, 300), NULL, ?
        FROM registrations r WHERE r.paid_amount > 0 AND NOT EXISTS (SELECT 1 FROM payments p WHERE p.registration_id = r.id)', [now()]);
}

// The panel used to accept 0 TL as "paid" (an invited guest). Such a record owes nothing until a payment
// is entered; since the payments table, payment_sync() writes 0 for nobody else.
function reg_waived(array $row, int $paid): bool { return $paid === 0 && $row['paid_amount'] !== null && (int) $row['paid_amount'] === 0; }

// Money received against what is owed. state: none | short | exact | over.
function reg_balance(array $row): array
{
    $paid = (int) (db_one('SELECT COALESCE(SUM(amount), 0) AS s FROM payments WHERE registration_id = ?', [(int) $row['id']])['s'] ?? 0);
    $due = (int) $row['total'];
    if (reg_waived($row, $paid)) return ['due' => $due, 'paid' => 0, 'left' => 0, 'state' => 'exact'];
    $state = $paid === 0 ? 'none' : ($paid < $due ? 'short' : ($paid === $due ? 'exact' : 'over'));
    return ['due' => $due, 'paid' => $paid, 'left' => $due - $paid, 'state' => $state];
}

// Copies the sum of the payments onto the registration and moves its status with it.
// A confirmed or cancelled registration keeps its status.
function payment_sync(int $regId): void
{
    $r = db_one('SELECT * FROM registrations WHERE id = ?', [$regId]);
    if (!$r) return;
    $b = reg_balance($r);
    if (reg_waived($r, $b['paid'])) return;
    $last = db_one('SELECT MAX(paid_on) AS d FROM payments WHERE registration_id = ?', [$regId])['d'] ?? null;
    $status = in_array($r['status'], ['confirmed', 'cancelled'], true) ? $r['status'] : ($b['paid'] > 0 && $b['left'] <= 0 ? 'paid' : 'pending');
    db_run('UPDATE registrations SET paid_amount = ?, paid_at = ?, status = ?, updated_at = ? WHERE id = ?',
        [$b['paid'] > 0 ? $b['paid'] : null, $last, $status, now(), $regId]);
}

// ---------------------------------------------------------------- edit

// The registration as form fields, ready to be changed and given to reg_update().
function reg_edit_input(array $row): array
{
    $in = reg_data($row)['input'] ?? [];
    return $in + [
        'title' => '', 'firstName' => $row['first_name'], 'lastName' => $row['last_name'], 'nationality' => 'citizen', 'tckn' => '', 'passport' => '',
        'birthDate' => '', 'email' => $row['email'], 'phone' => $row['phone'], 'profession' => '', 'institution' => '', 'city' => '',
        'category' => $row['category'], 'abstract' => 'no', 'abstractNo' => '', 'stay' => 'no', 'hotel' => '', 'room' => '', 'roommateType' => '',
        'companionName' => '', 'roommate' => '', 'matchOk' => false, 'checkIn' => '', 'checkOut' => '', 'transfer' => 'none', 'flightNo' => '',
        'flightTime' => '', 'arrivalTime' => '', 'departureTime' => '', 'flightLater' => false, 'courses' => [], 'gala' => false, 'guests' => 0, 'invType' => 'personal', 'invName' => '', 'invTckn' => '', 'company' => '',
        'taxOffice' => '', 'taxNo' => '', 'efatura' => false, 'invAddress' => '', 'payer' => 'self', 'sponsorName' => '',
        'kvkk' => false, 'terms' => false, 'marketing' => false,
    ];
}

// Saves an edit made in the panel. The price is worked out again only when something priced changed,
// with the prices of the day the registration was made. Consents stay as the person gave them.
// Returns errors, changed field names, repriced, old and new totals and the clean values.
function reg_update(array $row, array $in): array
{
    $id = (int) $row['id'];
    $d = reg_data($row);
    $old = reg_edit_input($row);
    [$clean, $err] = reg_validate($in, 'tr', today(), true);
    foreach (['kvkk', 'terms', 'marketing', 'flightLater'] as $k) $clean[$k] = $old[$k];
    $E = reg_txt('tr')['reg']['err'];
    $other = fn(string $col, string $v) => db_one("SELECT id FROM registrations WHERE id <> ? AND $col = ? AND status <> 'cancelled'", [$id, $v]) !== null;
    $idKey = $clean['nationality'] === 'foreign' ? 'passport' : 'tckn';
    if (!isset($err['email']) && $other('email', mb_strtolower($clean['email']))) $err['email'] = 'Bu e-posta ile başka bir kayıt var.';
    if (!isset($err[$idKey]) && $other('id_no', reg_id_no($clean))) $err[$idKey] = 'Bu numara ile başka bir kayıt var.';
    $added = array_values(array_diff($clean['courses'], (array) $old['courses']));
    if (!isset($err['courses']) && reg_full_courses($added)) $err['courses'] = $E['full'];
    $res = ['errors' => $err, 'changed' => [], 'repriced' => false, 'old' => (int) $row['total'], 'new' => (int) $row['total'], 'clean' => $clean];
    if ($err) return $res;

    $price = $d['price'];
    if (empty($price['items']) || reg_selection($old) != reg_selection($clean)) {
        $price = compute_price(reg_cfg(), reg_selection($clean), substr($row['created_at'], 0, 10));
        $res['repriced'] = true;
    }
    foreach ($clean as $k => $v) if ($v !== $old[$k]) $res['changed'][] = $k;
    $res['new'] = (int) $price['total'];
    if ($res['new'] !== $res['old']) $res['changed'][] = 'total';
    db_run('UPDATE registrations SET first_name = ?, last_name = ?, email = ?, id_no = ?, phone = ?, category = ?, total = ?, data = ?, updated_at = ? WHERE id = ?',
        [$clean['firstName'], $clean['lastName'], mb_strtolower($clean['email']), reg_id_no($clean), $clean['phone'], $clean['category'], $price['total'],
         json_encode(['input' => array_merge($old, $clean), 'price' => $price] + $d, JSON_UNESCAPED_UNICODE), now(), $id]);
    payment_sync($id);
    return $res;
}

function reg_ref(int $id): string
{
    return reg_cfg()['refPrefix'] . '-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
}

function reg_data(array $row): array
{
    $d = json_decode($row['data'], true);
    return is_array($d) ? $d : ['input' => [], 'price' => ['items' => [], 'total' => 0, 'period' => 'early']];
}

// One line per price item, in the registrant's language.
function reg_item_label(array $item, array $input, string $lang): string
{
    $t = reg_txt($lang)['reg'];
    $S = $t['summary'];
    switch ($item['key']) {
        case 'registration':
            return $S['registration'] . ': ' . ($t['congress']['categories'][$item['id']] ?? $item['id']);
        case 'stay':
            $hotel = find_by_id(reg_cfg()['hotels'], $item['id']);
            $line = $S['stay'] . ': ' . ($hotel['name'] ?? $item['id']) . ', ' . ($t['stay'][$input['room'] ?? ''] ?? '')
                . ', ' . str_replace('{n}', (string) $item['nights'], $t['stay']['nights'])
                . ' (' . ($input['checkIn'] ?? '') . ' – ' . ($input['checkOut'] ?? '') . ')';
            return ($item['people'] ?? 1) === 2 ? $line . ', ' . $t['stay']['withCompanion'] : $line;
        case 'transfer':
            $k = ['arrival' => 'transferArrival', 'departure' => 'transferDeparture', 'both' => 'transferBoth'][$input['transfer'] ?? ''] ?? 'transferBoth';
            return $S['transfer'] . ': ' . $t['extras'][$k];
        case 'course':
            return $S['course'] . ': ' . ($t['extras']['courseNames'][$item['id']] ?? $item['id']);
        case 'gala':
            return $S['gala'] . ($item['guests'] ? ' (+' . $item['guests'] . ')' : '');
    }
    return $item['key'];
}

function reg_account(array $input): array
{
    $want = ($input['nationality'] ?? '') === 'foreign' ? 'foreign' : 'citizen';
    $bank = reg_cfg()['bank'];
    foreach ($bank['accounts'] as $a) if ($a['for'] === $want) return $a + ['holder' => $bank['holder']];
    return $bank['accounts'][0] + ['holder' => $bank['holder']];
}

function iban_format(string $iban): string { return trim(chunk_split($iban, 4, ' ')); }

function reg_due_date(array $row): string
{
    $days = (int) (reg_cfg()['payment']['dueDays'] ?? 7);
    return date('Y-m-d', strtotime(substr($row['created_at'], 0, 10) . " +$days days"));
}

// The identity number a registration is known by: the T.C. kimlik no, or the passport number for a foreigner.
function reg_id_no(array $clean): string
{
    return $clean['nationality'] === 'foreign' ? 'P:' . strtoupper(preg_replace('/\s+/', '', $clean['passport'])) : $clean['tckn'];
}
