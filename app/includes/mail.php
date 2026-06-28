<?php

require_once __DIR__ . '/config.php';

function sendMail(string $to, string $subject, string $bodyPlain): bool
{
    $to = trim($to);
    if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $from = mailFromAddress();
    $fromName = mailFromName();
    $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    $headers = [
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
        'From: ' . sprintf('"%s" <%s>', addslashes($fromName), $from),
        'Reply-To: ' . $from,
    ];

    $success = @mail($to, $encodedSubject, $bodyPlain, implode("\r\n", $headers));

    if (!$success && getenv('APP_ENV') === 'dev') {
        $logDir = dirname(__DIR__) . '/var';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }
        @file_put_contents(
            $logDir . '/mail.log',
            date('c') . " TO: {$to}\nSUBJECT: {$subject}\n\n{$bodyPlain}\n\n---\n",
            FILE_APPEND
        );

        return true;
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
