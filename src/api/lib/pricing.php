<?php
defined('GEBES') or exit;

// Port of src/js/lib/pricing.mjs. The server never trusts the total the browser shows.

function period_for(array $cfg, string $todayIso): string
{
    return $todayIso <= $cfg['dates']['earlyDeadline'] ? 'early' : 'normal';
}

function nights_between($in, $out): int
{
    if (!is_iso_date($in) || !is_iso_date($out)) return 0;
    $a = new DateTimeImmutable($in . 'T00:00:00Z');
    $b = new DateTimeImmutable($out . 'T00:00:00Z');
    return max(0, (int) round(($b->getTimestamp() - $a->getTimestamp()) / 86400));
}

function find_by_id(array $list, $id): ?array
{
    foreach ($list as $x) if (($x['id'] ?? null) === $id) return $x;
    return null;
}

// $sel has the same shape as selection() in src/js/registration.mjs.
function compute_price(array $cfg, array $sel, string $todayIso): array
{
    $period = period_for($cfg, $todayIso);
    $items = [];
    $cat = find_by_id($cfg['categories'], $sel['category'] ?? null);
    if ($cat) $items[] = ['key' => 'registration', 'id' => $cat['id'], 'amount' => (int) $cat[$period]];

    $s = $sel['stay'] ?? [];
    if (!empty($s['want'])) {
        $hotel = find_by_id($cfg['hotels'], $s['hotel'] ?? null);
        $nights = nights_between($s['checkIn'] ?? '', $s['checkOut'] ?? '');
        $room = $s['room'] ?? '';
        $people = ($room === 'double' && ($s['roommateType'] ?? '') === 'companion') ? 2 : 1;
        if ($hotel && in_array($room, ['single', 'double'], true) && !empty($hotel[$room]) && $nights > 0) {
            $items[] = ['key' => 'stay', 'id' => $hotel['id'], 'nights' => $nights, 'people' => $people,
                'amount' => (int) $hotel[$room] * $nights * $people];
        }
    }

    $x = $sel['extras'] ?? [];
    $ex = $cfg['extras'];
    $legs = ['arrival' => 1, 'departure' => 1, 'both' => 2][$x['transfer'] ?? ''] ?? 0;
    if ($legs) $items[] = ['key' => 'transfer', 'legs' => $legs, 'amount' => (int) $ex['transfer']['price'] * $legs];
    foreach ($x['courses'] ?? [] as $id) {
        $c = find_by_id($ex['courses'], $id);
        if ($c) $items[] = ['key' => 'course', 'id' => $id, 'amount' => (int) $c['price']];
    }
    if (!empty($x['gala'])) {
        $guests = min(max(0, (int) ($x['guests'] ?? 0)), (int) $ex['gala']['maxGuests']);
        $items[] = ['key' => 'gala', 'guests' => $guests, 'amount' => (int) $ex['gala']['price'] + $guests * (int) $ex['gala']['guestPrice']];
    }
    $total = 0;
    foreach ($items as $i) $total += $i['amount'];
    return ['period' => $period, 'items' => $items, 'total' => $total];
}
