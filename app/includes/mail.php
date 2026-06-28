<?php

require_once __DIR__ . '/config.php';

function mailLogPath(): string
{
    return dirname(__DIR__) . '/var/mail.log';
}

function writeMailLog(string $to, string $subject, string $bodyPlain): bool
{
    $logDir = dirname(__DIR__) . '/var';
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0755, true);
    }

    return @file_put_contents(
        mailLogPath(),
        date('c') . " TO: {$to}\nSUBJECT: {$subject}\n\n{$bodyPlain}\n\n---\n",
        FILE_APPEND
    ) !== false;
}

function smtpReadResponse($socket): string
{
    $response = '';
    while ($line = fgets($socket, 515)) {
        $response .= $line;
        if (isset($line[3]) && $line[3] === ' ') {
            break;
        }
    }

    return $response;
}

function smtpExpect($socket, array $codes): bool
{
    $response = smtpReadResponse($socket);
    $code = (int)substr($response, 0, 3);

    return in_array($code, $codes, true);
}

function smtpCommand($socket, string $command, array $okCodes): bool
{
    fwrite($socket, $command . "\r\n");

    return smtpExpect($socket, $okCodes);
}

function smtpConnect(array $smtp): mixed
{
    $host = (string)($smtp['host'] ?? '');
    $port = (int)($smtp['port'] ?? 587);
    $encryption = strtolower((string)($smtp['encryption'] ?? ''));

    if ($host === '') {
        return false;
    }

    $remote = $encryption === 'ssl'
        ? 'ssl://' . $host . ':' . $port
        : $host . ':' . $port;

    $socket = @stream_socket_client(
        $remote,
        $errno,
        $errstr,
        10,
        STREAM_CLIENT_CONNECT
    );

    if ($socket === false) {
        return false;
    }

    stream_set_timeout($socket, 10);

    if (!smtpExpect($socket, [220])) {
        fclose($socket);

        return false;
    }

    $ehloHost = 'localhost';
    if (!smtpCommand($socket, 'EHLO ' . $ehloHost, [250])) {
        fclose($socket);

        return false;
    }

    if ($encryption === 'tls') {
        if (!smtpCommand($socket, 'STARTTLS', [220])) {
            fclose($socket);

            return false;
        }

        if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            fclose($socket);

            return false;
        }

        if (!smtpCommand($socket, 'EHLO ' . $ehloHost, [250])) {
            fclose($socket);

            return false;
        }
    }

    $username = (string)($smtp['username'] ?? '');
    $password = (string)($smtp['password'] ?? '');
    if ($username !== '') {
        if (!smtpCommand($socket, 'AUTH LOGIN', [334])
            || !smtpCommand($socket, base64_encode($username), [334])
            || !smtpCommand($socket, base64_encode($password), [235])) {
            fclose($socket);

            return false;
        }
    }

    return $socket;
}

function sendMailSmtp(string $to, string $subject, string $bodyPlain, string $from, string $fromName): bool
{
    $smtp = mailSmtpConfig();
    $socket = smtpConnect($smtp);
    if ($socket === false) {
        return false;
    }

    $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    $headers = [
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
        'From: ' . sprintf('"%s" <%s>', addslashes($fromName), $from),
        'To: ' . $to,
        'Subject: ' . $encodedSubject,
    ];
    $message = implode("\r\n", $headers) . "\r\n\r\n" . $bodyPlain;
    $message = str_replace("\n.", "\n..", $message);

    $ok = smtpCommand($socket, 'MAIL FROM:<' . $from . '>', [250])
        && smtpCommand($socket, 'RCPT TO:<' . $to . '>', [250, 251])
        && smtpCommand($socket, 'DATA', [354]);

    if ($ok) {
        fwrite($socket, $message . "\r\n.\r\n");
        $ok = smtpExpect($socket, [250]);
    }

    smtpCommand($socket, 'QUIT', [221]);
    fclose($socket);

    return $ok;
}

function sendMailPhpMail(string $to, string $subject, string $bodyPlain, string $from, string $fromName): bool
{
    $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    $headers = [
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
        'From: ' . sprintf('"%s" <%s>', addslashes($fromName), $from),
        'Reply-To: ' . $from,
    ];

    return @mail($to, $encodedSubject, $bodyPlain, implode("\r\n", $headers));
}

function sendMail(string $to, string $subject, string $bodyPlain): bool
{
    $to = trim($to);
    if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $from = mailFromAddress();
    $fromName = mailFromName();
    $transport = mailTransport();

    $success = match ($transport) {
        'log' => writeMailLog($to, $subject, $bodyPlain),
        'smtp' => sendMailSmtp($to, $subject, $bodyPlain, $from, $fromName),
        default => sendMailPhpMail($to, $subject, $bodyPlain, $from, $fromName),
    };

    if (!$success && $transport !== 'log' && isDevEnv()) {
        return writeMailLog($to, $subject, $bodyPlain);
    }

    return $success;
}

function sendAdminLoginLinkMail(string $email, string $username, string $loginUrl): bool
{
    $subject = 'DDM Admin – Ihr Zugang';
    $body = <<<TEXT
Hallo,

Ihr Admin-Zugang für die DDM Rennverwaltung wurde eingerichtet.

Benutzername: {$username}

Klicken Sie auf den folgenden Link, um sich anzumelden und Ihr Passwort zu setzen:
{$loginUrl}

Der Link ist gültig für {days} Tage.

Mit freundlichen Grüßen
DDM Rennverwaltung
TEXT;

    $body = str_replace('{days}', (string)loginTokenTtlDays(), $body);

    return sendMail($email, $subject, $body);
}
