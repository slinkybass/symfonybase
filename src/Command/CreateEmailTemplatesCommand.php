<?php

namespace App\Command;

use App\Email\EmailCode;
use App\Entity\EmailTemplate;
use App\Repository\EmailTemplateRepository;
use App\Repository\Filter\EmailTemplate as EmailTemplateFilter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Idempotently seeds default transactional email templates from `EmailCode` + translations.
 */
#[AsCommand(name: 'app:create-email-templates')]
class CreateEmailTemplatesCommand
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly EmailTemplateRepository $repository,
        private readonly TranslatorInterface $translator,
        #[Autowire('%locales%')]
        private readonly string $locales,
    ) {
    }

    public function __invoke(OutputInterface $output): int
    {
        $locales = array_values(array_filter(explode('|', $this->locales)));

        foreach ($locales as $locale) {
            foreach (array_keys(EmailCode::VARIABLES) as $code) {
                $existing = $this->repository->filterOne([
                    new EmailTemplateFilter\CodeFilter($code),
                    new EmailTemplateFilter\LocaleFilter($locale),
                    new EmailTemplateFilter\IsLayoutFilter(false),
                ]);
                if ($existing) {
                    continue;
                }

                $template = new EmailTemplate();
                $template->setCode($code);
                $template->setLocale($locale);
                $template->setIsLayout(false);
                $template->setSubject($this->translator->trans('email.'.$code.'.subject', [], 'messages', $locale));
                $template->setBody($this->translator->trans('email.'.$code.'.body', [], 'messages', $locale));

                $this->em->persist($template);
                $output->writeln('<bg=green;options=bold>CREATED '.$code.' ('.$locale.')</>');
            }
        }

        $this->em->flush();

        return Command::SUCCESS;
    }
}
