<?php

namespace App\Email;

/**
 * Built-in email codes and their placeholder variables.
 *
 * Product apps: add constants and entries to {@see self::VARIABLES}.
 */
final class EmailCode
{
    public const VERIFY_EMAIL = 'verify_email';
    public const RESET_PASSWORD = 'reset_password';
    public const USER_WELCOME = 'user_welcome';

    /**
     * code => placeholder names (without braces).
     *
     * @var array<string, list<string>>
     */
    public const VARIABLES = [
        self::VERIFY_EMAIL => ['url', 'expiresIn'],
        self::RESET_PASSWORD => ['url', 'expiresIn'],
        self::USER_WELCOME => ['name', 'email', 'url'],
    ];

    private function __construct()
    {
    }

    public static function has(string $code): bool
    {
        return isset(self::VARIABLES[$code]);
    }

    /**
     * @return list<string>
     */
    public static function variablesFor(string $code): array
    {
        return self::VARIABLES[$code] ?? [];
    }

    /**
     * Translation key => code for EasyAdmin choice fields.
     *
     * @return array<string, string>
     */
    public static function codeChoices(): array
    {
        $choices = [];
        foreach (array_keys(self::VARIABLES) as $code) {
            $choices['email.'.$code.'.subject'] = $code;
        }

        return $choices;
    }
}
