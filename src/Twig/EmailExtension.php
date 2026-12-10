<?php

namespace App\Twig;

use App\Email\EmailCode;
use App\Entity\EmailTemplate;
use App\Repository\EmailTemplateRepository;
use App\Repository\Filter\EmailTemplate as EmailTemplateFilter;
use Twig\Attribute\AsTwigFunction;

/**
 * Helpers for the email-template admin UI (variable buttons, layout chrome map).
 */
final readonly class EmailExtension
{
    public function __construct(
        private EmailTemplateRepository $repository,
    ) {
    }

    /**
     * @return list<array{name: string, label: string}>
     */
    #[AsTwigFunction('email_definition_variables')]
    public function definitionVariables(?string $code): array
    {
        if ($code === null || $code === '' || !EmailCode::has($code)) {
            return [];
        }

        $variables = [];
        foreach (EmailCode::variablesFor($code) as $name) {
            $variables[] = [
                'name' => $name,
                'label' => 'email.variables.'.$name,
            ];
        }

        return $variables;
    }

    /**
     * Layout templates for admin chrome switching (id + body only).
     *
     * @return list<EmailTemplate>
     */
    #[AsTwigFunction('email_layout_templates')]
    public function layoutTemplates(): array
    {
        return $this->repository->filter([
            new EmailTemplateFilter\IsLayoutFilter(true),
        ]);
    }
}
