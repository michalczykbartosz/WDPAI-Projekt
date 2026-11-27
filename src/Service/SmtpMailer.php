<?php

declare(strict_types=1);

namespace App\Service;

use PHPMailer\PHPMailer\Exception as PHPMailerException;
use PHPMailer\PHPMailer\PHPMailer;

/** Wysyłka przez SMTP (PHPMailer). Lokalnie Mailpit, na serwerze np. Brevo. */
final class SmtpMailer implements MailerInterface
{
    private const TIMEOUT_SECONDS = 10;

    public function __construct(private readonly MailerConfig $config)
    {
    }

    public function send(string $toAddress, string $toName, string $subject, string $htmlBody, string $textBody): void
    {
        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host = $this->config->host;
            $mail->Port = $this->config->port;
            $mail->Timeout = self::TIMEOUT_SECONDS;
            $mail->CharSet = PHPMailer::CHARSET_UTF8;

            if ($this->config->username !== '') {
                $mail->SMTPAuth = true;
                $mail->Username = $this->config->username;
                $mail->Password = $this->config->password;
            }

            // Bez ustawionego szyfrowania (Mailpit) nie próbujemy też STARTTLS
            $mail->SMTPSecure = match ($this->config->encryption) {
                'ssl' => PHPMailer::ENCRYPTION_SMTPS,
                'tls' => PHPMailer::ENCRYPTION_STARTTLS,
                default => '',
            };
            $mail->SMTPAutoTLS = $this->config->encryption !== '';

            $mail->setFrom($this->config->fromAddress, $this->config->fromName);
            $mail->addAddress($toAddress, $toName);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $htmlBody;
            $mail->AltBody = $textBody;

            $mail->send();
        } catch (PHPMailerException $exception) {
            throw new MailerException('SMTP error: ' . $mail->ErrorInfo, 0, $exception);
        }
    }
}
