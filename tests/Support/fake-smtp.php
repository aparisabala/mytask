<?php

/* Test helper: a tiny plain SMTP server. Usage: php fake-smtp.php <port> <outfile>. Appends each message to outfile; stops after 30 s idle. */
[$_, $port, $outFile] = $argv;
$srv = stream_socket_server("tcp://127.0.0.1:$port", $errno, $errstr);
if (! $srv) {
    fwrite(STDERR, "fake-smtp: $errstr\n");
    exit(1);
}
file_put_contents($outFile, '');
while ($c = @stream_socket_accept($srv, 30)) {
    $say = fn (string $l) => fwrite($c, $l."\r\n");
    $say('220 fake ESMTP');
    $msg = ['auth' => [], 'from' => '', 'to' => [], 'data' => ''];
    $inData = false;
    $authStep = 0;
    while (($line = fgets($c)) !== false) {
        if ($inData) {
            if (rtrim($line, "\r\n") === '.') {
                $inData = false;
                $say('250 queued');

                continue;
            }
            $msg['data'] .= $line;

            continue;
        }
        $l = rtrim($line, "\r\n");
        if ($authStep === 1) {
            $msg['auth'][] = base64_decode($l);
            $authStep = 2;
            $say('334 UGFzc3dvcmQ6');

            continue;
        }
        if ($authStep === 2) {
            $msg['auth'][] = base64_decode($l);
            $authStep = 0;
            $say($msg['auth'][1] === 'bad' ? '535 auth failed' : '235 ok');

            continue;
        }
        $verb = strtoupper(substr($l, 0, 4));
        if ($verb === 'EHLO' || $verb === 'HELO') {
            fwrite($c, "250-fake\r\n250 AUTH LOGIN\r\n");
        } elseif ($l === 'AUTH LOGIN') {
            $authStep = 1;
            $say('334 VXNlcm5hbWU6');
        } elseif ($verb === 'MAIL') {
            $msg['from'] = $l;
            $say('250 ok');
        } elseif ($verb === 'RCPT') {
            $msg['to'][] = $l;
            $say('250 ok');
        } elseif ($verb === 'DATA') {
            $inData = true;
            $say('354 go');
        } elseif ($verb === 'QUIT') {
            $say('221 bye');
            break;
        } else {
            $say('502 no');
        }
    }
    fclose($c);
    file_put_contents($outFile, json_encode($msg)."\n", FILE_APPEND);
}
