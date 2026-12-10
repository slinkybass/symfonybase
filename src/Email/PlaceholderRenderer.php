<?php

namespace App\Email;

use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Replaces `{{ name }}` tokens in stored HTML/subjects (not Twig).
 */
final readonly class PlaceholderRenderer
{
    public function __construct(
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @param array<string, mixed> $context
     */
    public function render(?string $content, array $context): string
    {
        $content ??= '';

        foreach ($context as $placeholder => $value) {
            $content = str_replace('{{ '.$placeholder.' }}', $this->stringify($value), $content);
        }

        return $content;
    }

    private function stringify(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (\is_bool($value)) {
            return $this->translator->trans('label.'.($value ? 'true' : 'false'), [], 'EasyAdminBundle');
        }

        return (string) $value;
    }
}
