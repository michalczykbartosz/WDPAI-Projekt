<?php

declare(strict_types=1);

namespace App\Service;

interface MailerInterface
{
    /** @throws MailerException gdy wiadomości nie udało się wysłać */
    public function send(string $toAddress, string $toName, string $subject, string $htmlBody, string $textBody): void;
}
