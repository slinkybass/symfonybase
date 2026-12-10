<?php

namespace App\Email;

use App\Entity\EmailTemplate;
use App\Repository\EmailTemplateRepository;
use App\Repository\Filter\EmailTemplate as EmailTemplateFilter;
use App\Service\MailService;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;

/**
 * Loads DB templates by code, interpolates placeholders, sends via MailService.
 *
 * Always wraps `getFullContent()` (optional layout + body) in `mails/db_body.html.twig`.
 */
final readonly class EmailComposer
{
    public function __construct(
        private EmailTemplateRepository $repository,
        private PlaceholderRenderer $placeholderRenderer,
        private Environment $twig,
        private MailService $mailService,
        private TranslatorInterface $translator,
        #[Autowire('%kernel.default_locale%')]
        private string $defaultLocale,
    ) {
    }

    /**
     * @param array<string, mixed> $context
     */
    public function compose(string $code, array $context = [], ?string $locale = null): EmailMessage
    {
        $locale ??= $this->translator->getLocale();
        $template = $this->findTemplate($code, $locale);
        if ($template === null) {
            throw new \RuntimeException(\sprintf('Missing email template "%s" for locale "%s". Run app:create-email-templates.', $code, $locale));
        }

        $subject = $this->placeholderRenderer->render($template->getSubject(), $context);
        $body = $this->placeholderRenderer->render($template->getFullContent(), $context);
        $html = $this->twig->render('mails/db_body.html.twig', [
            'subject' => $subject,
            'body' => $body,
        ]);

        return new EmailMessage($subject, $html);
    }

    /**
     * @param list<string>         $to
     * @param array<string, mixed> $context
     * @param list<string>         $cc
     * @param list<string>         $bcc
     * @param list<string>         $attachments
     */
    public function send(
        string $code,
        array $to,
        array $context = [],
        array $cc = [],
        array $bcc = [],
        array $attachments = [],
        ?string $locale = null,
    ): bool {
        try {
            $message = $this->compose($code, $context, $locale);
        } catch (\RuntimeException) {
            return false;
        }

        return $this->mailService->send($message->subject, $message->html, $to, $cc, $bcc, $attachments);
    }

    private function findTemplate(string $code, string $locale): ?EmailTemplate
    {
        foreach (array_values(array_unique([$locale, $this->defaultLocale])) as $tryLocale) {
            $template = $this->repository->filterOne([
                new EmailTemplateFilter\CodeFilter($code),
                new EmailTemplateFilter\LocaleFilter($tryLocale),
                new EmailTemplateFilter\IsLayoutFilter(false),
            ]);
            if ($template instanceof EmailTemplate) {
                return $template;
            }
        }

        return null;
    }
}
