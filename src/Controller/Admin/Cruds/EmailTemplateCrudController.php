<?php

namespace App\Controller\Admin\Cruds;

use App\Controller\Admin\AbstractCrudController;
use App\Email\EmailCode;
use App\Entity\EmailTemplate;
use App\Field\FieldGenerator;
use App\Field\TextEditorField;
use App\Repository\Filter\EmailTemplate as EmailTemplateFilter;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Config\Option\EA;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Field\FieldInterface;
use EasyCorp\Bundle\EasyAdminBundle\Filter\BooleanFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\ChoiceFilter;
use EasyCorp\Bundle\EasyAdminBundle\Form\Type\ComparisonType;
use Symfony\Component\Intl\Locales;

class EmailTemplateCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return EmailTemplate::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        $crud = parent::configureCrud($crud);
        $isLayout = $this->isLayoutContext();

        if ($isLayout) {
            $crud->setEntityLabelInSingular($this->translator->trans('entities.emailTemplate.singularLayout'));
            $crud->setEntityLabelInPlural($this->translator->trans('entities.emailTemplate.pluralLayout'));
        }
        $crud->setDefaultSort(['code' => 'ASC', 'locale' => 'ASC']);

        return $crud;
    }

    public function configureFields(string $pageName): iterable
    {
        $isLayout = $this->isLayoutContext();
        $localeChoices = $this->localeChoices();

        /*** Data ***/
        $dataPanel = FieldGenerator::panel($this->transEntitySection())
            ->setIcon($isLayout ? 'layout-board' : 'mail');
        $metaColumns = $isLayout ? 6 : 4;
        $code = $this->codeField($isLayout, $metaColumns);
        $locale = $this->localeField($localeChoices, $metaColumns);
        $layout = FieldGenerator::association('layout')
            ->setLabel($this->translator->trans('entities.emailTemplate.singularLayout'))
            ->setQueryBuilder(static function ($qb) {
                (new EmailTemplateFilter\IsLayoutFilter(true))->apply($qb);

                return $qb->orderBy('entity.subject', 'ASC');
            })
            ->isRequired(false)
            ->setColumns(4);
        $subject = FieldGenerator::text('subject')
            ->setLabel($this->transEntityField($isLayout ? 'name' : 'subject'))
            ->setColumns(12);
        $body = FieldGenerator::texteditor('body')
            ->setLabel($this->transEntityField('body'))
            ->setPreset(TextEditorField::PRESET_EMAIL)
            ->setFormTypeOption('block_prefix', 'texteditor_variables')
            ->addFormTheme('field/emailTemplateContentVariables.html.twig')
            ->setColumns(12);
        $bodyPreview = FieldGenerator::text('body')
            ->setLabel($this->transEntityField('body'))
            ->setTemplatePath('field/emailTemplatePreview.html.twig')
            ->setColumns(12);

        if ($this->isIndex()) {
            yield $subject;
            yield $layout;
            yield $code;
            yield $locale;
        } elseif ($this->isDetail()) {
            yield $dataPanel;
            yield $code;
            yield $locale;
            if (!$isLayout) {
                yield $layout;
            }
            yield $subject;
            yield $bodyPreview;
        } elseif ($this->isForm()) {
            yield $dataPanel;
            yield $code;
            yield $locale;
            if (!$isLayout) {
                yield $layout;
            }
            yield $subject;
            yield $body;
        }
    }

    public function configureFilters(Filters $filters): Filters
    {
        $filters->add(ChoiceFilter::new('locale', $this->transEntityField('locale'))
            ->setChoices($this->localeChoices()));
        $filters->add(BooleanFilter::new('isLayout', $this->translator->trans('entities.emailTemplate.singularLayout')));

        return $filters;
    }

    public function configureActions(Actions $actions): Actions
    {
        $actions = parent::configureActions($actions);
        $isLayout = $this->isLayoutContext();

        if (!$isLayout) {
            $actions->disable(Action::NEW, Action::DELETE);
        }

        $localeFilter = $this->filter('locale');
        $locale = \is_array($localeFilter) && isset($localeFilter['value']) && \is_string($localeFilter['value'])
            ? $localeFilter['value']
            : $this->translator->getLocale();
        $layouts = Action::new('layouts', $this->translator->trans('entities.emailTemplate.pluralLayout'))->setIcon('layout-board')
            ->linkToUrl(fn () => $this->adminUrl()->unsetAll()
                ->setController(self::class)
                ->setAction(Action::INDEX)
                ->set(EA::FILTERS, [
                    'locale' => ['comparison' => ComparisonType::EQ, 'value' => $locale],
                    'isLayout' => ['value' => true],
                    'hidden_filters' => ['isLayout' => true],
                ])
                ->generateUrl())
            ->createAsGlobalAction()
            ->displayIf(fn () => !$isLayout);

        $emails = Action::new('emails', $this->transEntityPlural())->setIcon('mail')
            ->linkToUrl(fn () => $this->adminUrl()->unsetAll()
                ->setController(self::class)
                ->setAction(Action::INDEX)
                ->set(EA::FILTERS, [
                    'locale' => ['comparison' => ComparisonType::EQ, 'value' => $locale],
                    'isLayout' => ['value' => false],
                    'hidden_filters' => ['isLayout' => true],
                ])
                ->generateUrl())
            ->createAsGlobalAction()
            ->displayIf(fn () => $isLayout);

        $actions->add(Crud::PAGE_INDEX, $layouts);
        $actions->add(Crud::PAGE_INDEX, $emails);

        return $actions;
    }

    public function createEntity(string $entityFqcn): EmailTemplate
    {
        $template = new EmailTemplate();
        $template->setIsLayout($this->isLayoutContext());

        return $template;
    }

    private function isLayoutContext(): bool
    {
        $entity = $this->entity();
        if ($entity instanceof EmailTemplate) {
            return (bool) $entity->isLayout();
        }

        $filter = $this->filter('isLayout') ?? $this->filterHidden('isLayout');
        if (\is_array($filter)) {
            return filter_var($filter['value'] ?? false, \FILTER_VALIDATE_BOOLEAN);
        }

        return filter_var($filter, \FILTER_VALIDATE_BOOLEAN);
    }

    private function codeField(bool $isLayout, int $columns): FieldInterface
    {
        if ($this->isNew()) {
            return $isLayout
                ? FieldGenerator::mask('code')
                    ->setLabel($this->transEntityField('code'))
                    ->isRegex()
                    ->setPattern('^$|^[a-z][a-z0-9_]*$')
                    ->isLowercase()
                    ->isSkipInvalid()
                    ->setColumns($columns)
                : FieldGenerator::choice('code')
                    ->setLabel($this->transEntityField('code'))
                    ->setTransChoices(EmailCode::codeChoices())
                    ->setColumns($columns);
        }

        return FieldGenerator::text('code')
            ->setLabel($this->transEntityField('code'))
            ->isDisabled($this->isEdit())
            ->setColumns($columns);
    }

    /**
     * @param array<string, string> $localeChoices
     */
    private function localeField(array $localeChoices, int $columns): FieldInterface
    {
        if ($this->isIndex() || $this->isDetail()) {
            return FieldGenerator::text('locale')
                ->setLabel($this->transEntityField('locale'))
                ->formatValue(fn (?string $value): string => $value ? $this->localeLabel($value) : '')
                ->setColumns($columns);
        }

        $locale = FieldGenerator::choice('locale')
            ->setLabel($this->transEntityField('locale'))
            ->setChoices($localeChoices)
            ->isDisabled($this->isEdit())
            ->setColumns($columns);
        if ($this->isNew()) {
            $locale->setFormTypeOption('data', $this->translator->getLocale());
        }

        return $locale;
    }

    /**
     * @return array<string, string> label => locale
     */
    private function localeChoices(): array
    {
        $choices = [];
        foreach (array_filter(explode('|', $this->getParameter('locales'))) as $locale) {
            $choices[$this->localeLabel($locale)] = $locale;
        }

        return $choices;
    }

    private function localeLabel(string $locale): string
    {
        return ucfirst(Locales::getName($locale)).' ('.$locale.')';
    }
}
