<?php

namespace App\Email;

/**
 * Rendered email ready for {@see \App\Service\MailService}.
 */
final readonly class EmailMessage
{
    public function __construct(
        public string $subject,
        public string $html,
    ) {
    }
}
