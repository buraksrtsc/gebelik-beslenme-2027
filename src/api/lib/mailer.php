<?php
defined('GEBES') or exit;

// Small mail sender with three drivers, chosen in config.php ('mail' => ['driver' => ...]):
//   smtp — authenticated SMTP (SSL on 465 or STARTTLS on 587), the reliable choice
//   mail — PHP mail() through the hosting server
//   log  — writes the message to a file instead of sending (local tests)
// Returns ['ok' => bool, 'error' => string]. It never throws.

function mail_header_value(string $v): string
{
    return trim(preg_replace('/[\r\n]+/', ' ', $v));
}

function mail_encode_header(string $v): string
{
    $v = mail_header_value($v);
    return preg_match('/[^\x20-\x7E]/', $v) ? '=?UTF-8?B?' . base64_encode($v) . '?=' : $v;
}

function mail_address(string $email, string $name = ''): string
{
    $email = mail_header_value($email);
    return $name === '' ? "<$email>" : mail_encode_header($name) . " <$email>";
}

// $m: to, subject, text, html, replyTo (optional). Returns [headers (without Subject/To), body].
function mail_build(array $m, array $c): array
{
    $from = $c['from'];
    $boundary = 'b' . bin2hex(random_bytes(12));
    $domain = substr(strrchr($from, '@'), 1) ?: 'localhost';
    $headers = [
        'From: ' . mail_address($from, $c['fromName'] ?? ''),
        'Date: ' . date(DATE_RFC2822),
        'Message-ID: <' . bin2hex(random_bytes(16)) . '@' . $domain . '>',
        'MIME-Version: 1.0',
        'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
    ];
    if (!empty($m['replyTo']) && is_valid_email($m['replyTo'])) $headers[] = 'Reply-To: ' . mail_address($m['replyTo']);
    $part = function (string $type, string $content) use ($boundary) {
        return "--$boundary\r\nContent-Type: $type; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . rtrim(chunk_split(base64_encode($content), 76, "\r\n")) . "\r\n";
    };
    $body = $part('text/plain', $m['text']) . $part('text/html', $m['html']) . "--$boundary--\r\n";
    return [implode("\r\n", $headers), $body];
}

function send_mail(array $m): array
{
    $c = app_config()['mail'] ?? [];
    $c += ['driver' => 'mail', 'from' => 'gebelikvebeslenme@simpleevent.com.tr', 'fromName' => ''];
    if (!is_valid_email($m['to'] ?? '') || !is_valid_email($c['from'])) return ['ok' => false, 'error' => 'invalid address'];
    [$headers, $body] = mail_build($m, $c);
    $subject = mail_encode_header($m['subject']);
    $to = mail_header_value($m['to']);
    try {
        switch ($c['driver']) {
            case 'log':
                $file = $c['logFile'] ?? (sys_get_temp_dir() . '/gebes-mail.log');
                $plain = "To: $to\nSubject: {$m['subject']}\n" . ($m['replyTo'] ?? '' ? "Reply-To: {$m['replyTo']}\n" : '') . "\n{$m['text']}\n";
                file_put_contents($file, "=== " . now() . "\n" . $plain . "\n", FILE_APPEND | LOCK_EX);
                return ['ok' => true, 'error' => ''];
            case 'smtp':
                smtp_send($c, $to, "To: $to\r\nSubject: $subject\r\n$headers\r\n\r\n$body");
                return ['ok' => true, 'error' => ''];
            default:
                $ok = mail($to, $subject, $body, $headers, '-f' . $c['from']);
                return ['ok' => (bool) $ok, 'error' => $ok ? '' : 'mail() failed'];
        }
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => $e->getMessage()];
    }
}

function smtp_send(array $c, string $to, string $data): void
{
    $host = (string) ($c['host'] ?? '');
    $port = (int) ($c['port'] ?? 465);
    $secure = $c['secure'] ?? ($port === 465 ? 'ssl' : 'tls');
    if ($host === '') throw new RuntimeException('SMTP host is empty');
    $verify = ($c['verifyPeer'] ?? true) !== false;
    $ctx = stream_context_create(['ssl' => ['verify_peer' => $verify, 'verify_peer_name' => $verify, 'SNI_enabled' => true, 'peer_name' => $host]]);
    $fp = @stream_socket_client(($secure === 'ssl' ? 'ssl://' : 'tcp://') . "$host:$port", $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
    if (!$fp) throw new RuntimeException("SMTP connect failed: $errstr ($errno)");
    stream_set_timeout($fp, 20);
    $read = function () use ($fp) {
        $all = '';
        while (($line = fgets($fp, 1024)) !== false) {
            $all .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') break;
        }
        return $all;
    };
    $cmd = function (?string $line, array $expect) use ($fp, $read) {
        if ($line !== null) fwrite($fp, $line . "\r\n");
        $res = $read();
        if (!in_array((int) substr($res, 0, 3), $expect, true)) {
            $shown = $line !== null && stripos($line, 'AUTH') === false && strlen($line) < 80 ? $line : 'command';
            throw new RuntimeException("SMTP $shown: " . trim($res));
        }
        return $res;
    };
    try {
        $me = preg_replace('/[^a-z0-9.-]/i', '', gethostname() ?: 'localhost') ?: 'localhost';
        $cmd(null, [220]);
        $cmd("EHLO $me", [250]);
        if ($secure === 'tls') {
            $cmd('STARTTLS', [220]);
            if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
                throw new RuntimeException('STARTTLS failed');
            }
            $cmd("EHLO $me", [250]);
        }
        if (!empty($c['user'])) {
            $cmd('AUTH LOGIN', [334]);
            $cmd(base64_encode($c['user']), [334]);
            $cmd(base64_encode((string) ($c['pass'] ?? '')), [235]);
        }
        $cmd('MAIL FROM:<' . mail_header_value($c['from']) . '>', [250]);
        $cmd("RCPT TO:<$to>", [250, 251]);
        $cmd('DATA', [354]);
        $data = preg_replace('/\r?\n/', "\r\n", $data);
        $data = preg_replace('/^\./m', '..', $data);
        $cmd(rtrim($data, "\r\n") . "\r\n.", [250]);
        fwrite($fp, "QUIT\r\n");
    } finally {
        fclose($fp);
    }
}
