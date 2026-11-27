<?php
declare(strict_types=1);

/*
 * Minimal SMTP sender (no Composer): SSL on port 465, STARTTLS on 587, or plain (local test servers only).
 * AUTH LOGIN when a user is set. Settings come from the Settings page (smtp_* keys).
 */

function smtp_config(): array
{
    return [
        'host' => (string)setting('smtp_host', ''), 'port' => (int)setting('smtp_port', 587),
        'secure' => (string)setting('smtp_secure', 'tls'), // ssl | tls | none
        'user' => (string)setting('smtp_user', ''), 'pass' => (string)setting('smtp_pass', ''),
        'from' => (string)setting('smtp_from', ''), 'to' => (string)setting('remind_to', ''),
    ];
}
function smtp_ready(): bool { $c = smtp_config(); return $c['host'] !== '' && $c['from'] !== '' && $c['to'] !== ''; }

/** Sends one plain-text email. Throws RuntimeException with the server's reply on failure. */
function send_mail(string $to, string $subject, string $body, ?array $c = null): void
{
    $c ??= smtp_config();
    if ($c['host'] === '' || $c['from'] === '') throw new RuntimeException('Email sending is not set up yet (Settings → Email reminders).');
    foreach ([$to, $c['from']] as $addr) if (!filter_var($addr, FILTER_VALIDATE_EMAIL)) throw new RuntimeException("Not a valid email address: $addr");
    $remote = ($c['secure'] === 'ssl' ? 'ssl://' : 'tcp://') . $c['host'] . ':' . $c['port'];
    $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'SNI_enabled' => true, 'peer_name' => $c['host']]]);
    $s = @stream_socket_client($remote, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
    if (!$s) throw new RuntimeException("Could not reach {$c['host']}:{$c['port']} ($errstr).");
    stream_set_timeout($s, 20);
    $read = function () use ($s): array {
        $text = '';
        while (($line = fgets($s, 1024)) !== false) { $text .= $line; if (strlen($line) < 4 || $line[3] === ' ') break; }
        return [(int)substr($text, 0, 3), trim($text)];
    };
    $cmd = function (?string $line, array $ok) use ($s, $read): string {
        if ($line !== null) fwrite($s, $line . "\r\n");
        [$code, $text] = $read();
        if (!in_array($code, $ok, true)) throw new RuntimeException('Mail server said: ' . ($text !== '' ? $text : 'no reply') . ($line !== null && strlen($line) < 80 && !preg_match('/^[A-Za-z0-9+\/=]+$/', $line) ? " (after: $line)" : ''));
        return $text;
    };
    try {
        $cmd(null, [220]);
        $host = gethostname() ?: 'localhost';
        $cmd("EHLO $host", [250]);
        if ($c['secure'] === 'tls') {
            $cmd('STARTTLS', [220]);
            if (!stream_socket_enable_crypto($s, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) throw new RuntimeException('Could not start a secure connection (STARTTLS).');
            $cmd("EHLO $host", [250]);
        }
        if ($c['user'] !== '') {
            $cmd('AUTH LOGIN', [334]);
            $cmd(base64_encode($c['user']), [334]);
            try { $cmd(base64_encode($c['pass']), [235]); }
            catch (RuntimeException $e) { throw new RuntimeException('Sign-in to the mail server failed. For Gmail, use an app password, not your normal password. ' . $e->getMessage()); }
        }
        $cmd("MAIL FROM:<{$c['from']}>", [250]);
        $cmd("RCPT TO:<$to>", [250, 251]);
        $cmd('DATA', [354]);
        $headers = [
            'Date: ' . date('r'),
            'From: Steady Ground <' . $c['from'] . '>',
            'To: <' . $to . '>',
            'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . substr(strrchr($c['from'], '@'), 1) . '>',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
        ];
        $data = implode("\r\n", $headers) . "\r\n\r\n" . rtrim(chunk_split(base64_encode(str_replace("\n", "\r\n", str_replace("\r\n", "\n", $body))), 76, "\r\n")) . "\r\n.";
        $cmd($data, [250]);
        $cmd('QUIT', [221, 250]);
    } finally {
        fclose($s);
    }
}
