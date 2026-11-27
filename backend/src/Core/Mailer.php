<?php
declare(strict_types=1);

namespace App\Core;

final class Mailer
{
    /**
     * Attempts to send a notification email via configured SMTP or mail transport.
     * Never claims delivery succeeded unless the transport actually accepted the message.
     */
    public static function send(string $to, string $subject, string $body): bool
    {
        $enabled = strtolower((string) Env::get('MAIL_ENABLED', 'false')) === 'true';
        if (!$enabled) {
            return false;
        }

        $from = Env::get('SMTP_FROM', 'noreply@startupjigawa.com');
        $headers = [
            "From: Startup Jigawa <{$from}>",
            "Reply-To: {$from}",
            'Content-Type: text/plain; charset=UTF-8',
            'X-Mailer: StartupJigawa-API/1.0',
        ];

        $safeSubject = str_replace(["\r", "\n"], '', $subject);
        return @mail($to, $safeSubject, $body, implode("\r\n", $headers));
    }
}

