<?php

namespace App\Form;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\Mapping\MappingException;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField as EasyChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\SlugField as EasySlugField;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;

/**
 * Maps `FieldGenerator` / EasyAdmin-style field objects onto a `FormBuilderInterface` (Doctrine metadata + TomSelect widget hints).
 */
class FormGenerator
{
    public function __construct(
        private readonly EntityManagerInterface $em,
    ) {
    }

    /**
     * @param array<int, object> $fields      instances exposing `getAsDto()` (see `FieldGenerator`)
     * @param class-string|null  $entityClass when set, `required` and backed enum `class` are inferred from Doctrine metadata
     * @param bool               $submitField append a `save` submit button
     */
    public function getFormBuilder(
        FormBuilderInterface $builder,
        array $fields,
        ?string $entityClass = null,
        bool $submitField = false,
    ): FormBuilderInterface {
        foreach ($fields as $field) {
            $fieldDto = $field->getAsDto();
            $options = $fieldDto->getFormTypeOptions();
            $options['label'] = $fieldDto->getLabel();
            // EasyAdmin CommonPostConfigurator sets this; FormGenerator is outside that pipeline.
            $options['label_html'] ??= true;

            $help = $fieldDto->getHelp();
            if (null !== $help && '' !== $help) {
                $options['help'] = $help;
            }

            $htmlAttributes = $fieldDto->getHtmlAttributes();
            if ([] !== $htmlAttributes) {
                $options['attr'] = array_merge($options['attr'] ?? [], $htmlAttributes);
            }

            // EasyAdmin CRUD reads columns from FieldDto. Outside CRUD, map them onto the row class
            // so bootstrap_5_layout can place the field in the grid without Twig col wrappers.
            // RepeatedType ignores the parent row: put half-width cols on first/second (same as EA form theme).
            $columns = $fieldDto->getColumns() ?? $fieldDto->getDefaultColumns();
            if ($columns) {
                $formType = $fieldDto->getFormType();
                $isRepeated = RepeatedType::class === $formType
                    || (\is_string($formType) && is_a($formType, RepeatedType::class, true));
                if ($isRepeated) {
                    foreach (['first_options', 'second_options'] as $childOptionsKey) {
                        $childRowAttr = $options[$childOptionsKey]['row_attr'] ?? [];
                        $childRowAttr['class'] = trim(($childRowAttr['class'] ?? 'mb-3').' col-md-6');
                        $options[$childOptionsKey]['row_attr'] = $childRowAttr;
                    }
                } else {
                    $options['row_attr']['class'] = trim(($options['row_attr']['class'] ?? 'mb-3').' '.$columns);
                }
            }

            if ($entityClass) {
                $options = $this->resolveDoctrineOptions($options, $fieldDto->getProperty(), $entityClass);
            }

            $options = $this->resolveChoiceOptions($options, $field);
            $options = $this->resolveSlugOptions($options, $field);
            $options = $this->resolveAutocomplete($options, $field);

            $builder->add($fieldDto->getProperty(), $fieldDto->getFormType(), $options);
        }

        if ($submitField) {
            $builder->add('save', SubmitType::class);
        }

        return $builder;
    }

    /**
     * @param class-string $entityClass
     *
     * @return array<string, mixed>
     */
    private function resolveDoctrineOptions(array $options, string $property, string $entityClass): array
    {
        try {
            $metadata = $this->em->getClassMetadata($entityClass);
        } catch (MappingException) {
            return $options;
        }

        if ($metadata->hasField($property)) {
            $mapping = $metadata->getFieldMapping($property);

            if (!isset($options['required'])) {
                $options['required'] = !($mapping['nullable'] ?? false);
            }

            if (!isset($options['class']) && isset($mapping['enumType'])) {
                $options['class'] = $mapping['enumType'];
            }
        }

        return $options;
    }

    /**
     * Maps EasyAdmin `ChoiceField` custom options onto Symfony `ChoiceType` options.
     * (In CRUD, `ChoiceConfigurator` does this; FormGenerator runs outside that pipeline.).
     *
     * @param array<string, mixed> $options
     *
     * @return array<string, mixed>
     */
    private function resolveChoiceOptions(array $options, object $field): array
    {
        $fieldDto = $field->getAsDto();
        if (EasyChoiceField::class !== $fieldDto->getFieldFqcn()) {
            return $options;
        }

        $choices = $fieldDto->getCustomOption(EasyChoiceField::OPTION_CHOICES);
        if (\is_callable($choices)) {
            $choices = $choices(null, $fieldDto);
        }
        if (\is_array($choices)) {
            $options['choices'] ??= $choices;
        }

        $options['multiple'] ??= true === $fieldDto->getCustomOption(EasyChoiceField::OPTION_ALLOW_MULTIPLE_CHOICES);
        $options['expanded'] ??= true === $fieldDto->getCustomOption(EasyChoiceField::OPTION_RENDER_EXPANDED);
        $options['placeholder'] ??= '';

        $preferred = $fieldDto->getCustomOption(EasyChoiceField::OPTION_PREFERRED_CHOICES);
        if (null !== $preferred) {
            $options['preferred_choices'] ??= $preferred;
        }

        return $options;
    }

    /**
     * Maps EasyAdmin `SlugField` target custom option onto `SlugType` `target`
     * (pipe-joined source property names). In CRUD, `SlugConfigurator` does this.
     *
     * @param array<string, mixed> $options
     *
     * @return array<string, mixed>
     */
    private function resolveSlugOptions(array $options, object $field): array
    {
        $fieldDto = $field->getAsDto();
        if (EasySlugField::class !== $fieldDto->getFieldFqcn()) {
            return $options;
        }

        if (!isset($options['target'])) {
            $targetFieldNames = (array) $fieldDto->getCustomOption(EasySlugField::OPTION_TARGET_FIELD_NAME);
            if ([] === $targetFieldNames) {
                throw new \RuntimeException(\sprintf(
                    'The "%s" field must define the name(s) of the field(s) whose contents are used for the slug using the "setTarget()" method.',
                    $fieldDto->getProperty()
                ));
            }

            $options['target'] = implode('|', $targetFieldNames);
        }

        return $options;
    }

    /**
     * Adds the ea-autocomplete attribute when the field uses TomSelect outside of EasyAdmin context.
     *
     * @param array<string, mixed> $options
     *
     * @return array<string, mixed>
     */
    private function resolveAutocomplete(array $options, object $field): array
    {
        $fieldDto = $field->getAsDto();

        if (EasyChoiceField::WIDGET_AUTOCOMPLETE === $fieldDto->getCustomOption(EasyChoiceField::OPTION_WIDGET)) {
            $options['attr'] ??= [];
            $options['attr']['data-ea-widget'] = 'ea-autocomplete';
        }

        // ChoiceConfigurator / AssociationConfigurator do this in CRUD; FormGenerator is outside that pipeline.
        $escapeHtml = $fieldDto->getCustomOption(EasyChoiceField::OPTION_ESCAPE_HTML_CONTENTS);
        if (null !== $escapeHtml && !isset($options['attr']['data-ea-autocomplete-render-items-as-html'])) {
            $options['attr'] ??= [];
            $options['attr']['data-ea-autocomplete-render-items-as-html'] = true === $escapeHtml ? 'false' : 'true';
        }

        return $options;
    }
}
