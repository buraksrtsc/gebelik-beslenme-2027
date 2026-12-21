<?php
defined('GEBES') || defined('FK_APP') || exit;

// Bulk mail in small steps: a job holds one line per person, every run sends the next few.
// A line is claimed before sending, so a reload or a second tab never sends it twice.
// Same file in the FEKBES, GEBES and Farmakoloji panels.

// Kinds that may go out in bulk. "received" goes with the form itself.
function bulk_kinds(): array { return array_diff_key(mail_kinds(), ['received' => 1]); }

// Why this person is left out; stricter than mail_block so nobody gets the same mail twice.
function bulk_block(array $row, string $kind): ?string
{
    $why = mail_block($row, $kind);
    if ($why !== null || $kind === 'announce') return $why;
    $last = mail_last((int) $row['id'], $kind);
    if ($last === null) return null;
    if ($kind === 'reminder') return substr($last, 0, 10) === today() ? 'Bugün zaten gönderildi.' : null;
    return 'Daha önce gönderildi (' . substr($last, 8, 2) . '.' . substr($last, 5, 2) . '.' . substr($last, 0, 4) . ').';
}

/** @return array{ok: list<array>, skip: list<array{row: array, why: string}>} */
function bulk_plan(array $rows, string $kind): array
{
    $plan = ['ok' => [], 'skip' => []];
    foreach ($rows as $r) {
        $why = bulk_block($r, $kind);
        if ($why === null) $plan['ok'][] = $r;
        else $plan['skip'][] = ['row' => $r, 'why' => $why];
    }
    return $plan;
}

function bulk_create(string $kind, array $ids, array $extra, int $uid): int
{
    if (!isset(bulk_kinds()[$kind])) throw new InvalidArgumentException('Bilinmeyen mail türü.');
    $subject = $kind === 'announce' ? trim((string) ($extra['subject'] ?? '')) : '';
    $text = $kind === 'announce' ? trim((string) ($extra['text'] ?? '')) : '';
    if ($kind === 'announce' && ($subject === '' || $text === '')) throw new InvalidArgumentException('Konu ve metin boş olamaz.');
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids), fn($i) => $i > 0)));
    if (!$ids) throw new InvalidArgumentException('Gönderilecek kişi yok.');
    $pdo = db();
    $pdo->beginTransaction();
    try {
        db_run('INSERT INTO mail_jobs (kind, subject, body, created_by, created_at) VALUES (?, ?, ?, ?, ?)', [$kind, mb_substr($subject, 0, 200), $text, $uid, now()]);
        $job = (int) $pdo->lastInsertId();
        foreach ($ids as $id) db_run("INSERT INTO mail_job_items (job_id, registration_id, state, updated_at) VALUES (?, ?, 'pending', ?)", [$job, $id, now()]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    return $job;
}

// The same announcement reached this person today through another job, for example from a second tab.
function bulk_repeated(array $job, int $regId): bool
{
    return db_one("SELECT 1 AS x FROM mail_job_items i JOIN mail_jobs j ON j.id = i.job_id
        WHERE i.registration_id = ? AND i.job_id <> ? AND i.state IN ('sent', 'sending') AND i.updated_at >= ? AND j.kind = 'announce' AND j.subject = ? AND j.body = ? LIMIT 1",
        [$regId, (int) $job['id'], today() . ' 00:00:00', $job['subject'], $job['body']]) !== null;
}

function bulk_lock_file(): string { return sys_get_temp_dir() . '/panel-bulk-' . md5(__DIR__) . '.lock'; }

/** Sends the next lines of the job. Runs one after another in the whole panel: two jobs for the same person
 *  cannot both find that nothing was sent yet. Stops early after three failures in a row (mail server down).
 *  @return array{sent: int, failed: int, skipped: int, left: int, stopped: bool} */
function bulk_run(int $jobId, int $limit = 10): array
{
    $out = ['sent' => 0, 'failed' => 0, 'skipped' => 0, 'left' => 0, 'stopped' => false];
    $job = db_one('SELECT * FROM mail_jobs WHERE id = ?', [$jobId]);
    if (!$job) return $out;
    $extra = ['subject' => $job['subject'], 'text' => (string) $job['body']];
    $mark = function (int $item, string $state, ?string $error) use (&$out): void {
        db_run('UPDATE mail_job_items SET state = ?, error = ?, updated_at = ? WHERE id = ?', [$state, $error, now(), $item]);
        $out[$state]++;
    };
    $lock = @fopen(bulk_lock_file(), 'c');
    if ($lock) flock($lock, LOCK_EX);
    $bad = 0;
    foreach (db_all("SELECT id, registration_id FROM mail_job_items WHERE job_id = ? AND state = 'pending' ORDER BY id LIMIT " . max(1, $limit), [$jobId]) as $item) {
        if (db_run("UPDATE mail_job_items SET state = 'sending', updated_at = ? WHERE id = ? AND state = 'pending'", [now(), (int) $item['id']]) !== 1) continue;
        $r = db_one('SELECT * FROM registrations WHERE id = ?', [(int) $item['registration_id']]);
        $why = $r ? bulk_block($r, $job['kind']) : 'Kayıt silinmiş.';
        if ($why === null && $job['kind'] === 'announce' && bulk_repeated($job, (int) $r['id'])) $why = 'Bu duyuru bugün zaten gönderildi.';
        if ($why !== null) {
            $mark((int) $item['id'], 'skipped', $why);
            continue;
        }
        if (deliver($r, $job['kind'], mail_make($r, $job['kind'], $extra))) {
            $mark((int) $item['id'], 'sent', null);
            $bad = 0;
            continue;
        }
        $mark((int) $item['id'], 'failed', db_one('SELECT error FROM mail_log WHERE registration_id = ? ORDER BY id DESC LIMIT 1', [(int) $r['id']])['error'] ?? 'Gönderilemedi.');
        if (++$bad >= 3) {
            $out['stopped'] = true;
            break;
        }
    }
    if ($lock) fclose($lock);
    $out['left'] = bulk_status($jobId)['pending'];
    return $out;
}

/** Number of lines per state. @return array<string, int> */
function bulk_status(int $jobId): array
{
    $n = ['pending' => 0, 'sending' => 0, 'sent' => 0, 'failed' => 0, 'skipped' => 0];
    foreach (db_all('SELECT state, COUNT(*) AS n FROM mail_job_items WHERE job_id = ? GROUP BY state', [$jobId]) as $r) $n[$r['state']] = (int) $r['n'];
    return $n;
}

// Puts the failed lines back in the queue.
function bulk_retry(int $jobId): int
{
    return db_run("UPDATE mail_job_items SET state = 'pending', error = NULL, updated_at = ? WHERE job_id = ? AND state = 'failed'", [now(), $jobId]);
}
