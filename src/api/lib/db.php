<?php
defined('GEBES') or exit;

// MySQL on the server, SQLite in the tests. The schema below is written for both.
function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;
    $c = app_config()['db'] ?? [];
    if (empty($c['dsn'])) throw new RuntimeException('Database is not configured');
    $pdo = new PDO($c['dsn'], $c['user'] ?? null, $c['pass'] ?? null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    db_migrate($pdo);
    return $pdo;
}

function db_is_mysql(PDO $pdo): bool
{
    return $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
}

function db_migrate(PDO $pdo): void
{
    $my = db_is_mysql($pdo);
    $id = $my ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $tail = $my ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';
    $ts = 'VARCHAR(19)';
    $tables = [
        'payments' => "id $id, registration_id INT NOT NULL, paid_on VARCHAR(10) NOT NULL, amount INT NOT NULL,
            note VARCHAR(300) NULL, created_by INT NULL, created_at $ts NOT NULL",
        // Bulk sending from the panel: one job, one line per person.
        'mail_jobs' => "id $id, kind VARCHAR(20) NOT NULL, subject VARCHAR(200) NOT NULL DEFAULT '', body TEXT NULL,
            created_by INT NULL, created_at $ts NOT NULL",
        'mail_job_items' => "id $id, job_id INT NOT NULL, registration_id INT NOT NULL, state VARCHAR(10) NOT NULL,
            error TEXT NULL, updated_at $ts NOT NULL, UNIQUE (job_id, registration_id)",
        // Two people sharing a double room; a_id is always the smaller id.
        'room_pairs' => "id $id, a_id INT NOT NULL UNIQUE, b_id INT NOT NULL UNIQUE, created_by INT NULL, created_at $ts NOT NULL",
        // Arrival at the door; person is self or companion.
        'checkins' => "registration_id INT NOT NULL, person VARCHAR(12) NOT NULL, at $ts NOT NULL, by_user INT NULL, PRIMARY KEY (registration_id, person)",
        'users' => "id $id, email VARCHAR(190) NOT NULL UNIQUE, name VARCHAR(120) NOT NULL,
            role VARCHAR(10) NOT NULL, pass_hash VARCHAR(255) NOT NULL, active SMALLINT NOT NULL DEFAULT 1,
            created_at $ts NOT NULL, last_login_at $ts NULL",
        'registrations' => "id $id, ref VARCHAR(20) NULL UNIQUE, token VARCHAR(64) NOT NULL UNIQUE,
            lang VARCHAR(2) NOT NULL, status VARCHAR(12) NOT NULL,
            first_name VARCHAR(80) NOT NULL, last_name VARCHAR(80) NOT NULL, email VARCHAR(190) NOT NULL,
            id_no VARCHAR(30) NOT NULL DEFAULT '', phone VARCHAR(40) NOT NULL, category VARCHAR(40) NOT NULL, total INT NOT NULL,
            paid_amount INT NULL, paid_at VARCHAR(10) NULL, payment_note TEXT NULL,
            confirmed_at $ts NULL, confirmed_by INT NULL, note TEXT NULL, data TEXT NOT NULL,
            ip VARCHAR(45) NOT NULL, created_at $ts NOT NULL, updated_at $ts NOT NULL",
        'audit' => "id $id, user_id INT NULL, registration_id INT NULL, action VARCHAR(40) NOT NULL,
            detail TEXT NULL, created_at $ts NOT NULL",
        'login_attempts' => "id $id, ip VARCHAR(45) NOT NULL, email VARCHAR(190) NOT NULL, created_at $ts NOT NULL",
        'mail_log' => "id $id, registration_id INT NULL, kind VARCHAR(20) NOT NULL, recipient VARCHAR(190) NOT NULL,
            ok SMALLINT NOT NULL, error TEXT NULL, created_at $ts NOT NULL",
    ];
    $indexes = [
        'registrations' => ['ix_reg_created' => 'created_at', 'ix_reg_ip' => 'ip, created_at', 'ix_reg_status' => 'status', 'ix_reg_email' => 'email', 'ix_reg_idno' => 'id_no'],
        'payments' => ['ix_pay_reg' => 'registration_id'],
        'audit' => ['ix_audit_reg' => 'registration_id'],
        'login_attempts' => ['ix_login_ip' => 'ip, created_at', 'ix_login_email' => 'email, created_at'],
        'mail_log' => ['ix_mail_reg' => 'registration_id'],
    ];
    foreach ($tables as $name => $cols) {
        $inline = '';
        if ($my) foreach ($indexes[$name] ?? [] as $ix => $on) $inline .= ", INDEX $ix ($on)";
        $pdo->exec("CREATE TABLE IF NOT EXISTS $name ($cols$inline)$tail");
        if (!$my) foreach ($indexes[$name] ?? [] as $ix => $on) $pdo->exec("CREATE INDEX IF NOT EXISTS $ix ON $name ($on)");
    }
}

function db_one(string $sql, array $args = []): ?array
{
    $st = db()->prepare($sql);
    $st->execute($args);
    $row = $st->fetch();
    return $row === false ? null : $row;
}

function db_all(string $sql, array $args = []): array
{
    $st = db()->prepare($sql);
    $st->execute($args);
    return $st->fetchAll();
}

function db_run(string $sql, array $args = []): int
{
    $st = db()->prepare($sql);
    $st->execute($args);
    return $st->rowCount();
}

function audit(?int $userId, ?int $regId, string $action, string $detail = ''): void
{
    db_run('INSERT INTO audit (user_id, registration_id, action, detail, created_at) VALUES (?, ?, ?, ?, ?)',
        [$userId, $regId, $action, $detail, now()]);
}
