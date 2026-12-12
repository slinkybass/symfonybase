<?php

namespace App\Form\Extension;

use App\Field\MediaField;
use Arkounay\Bundle\UxMediaBundle\Form\UxMediaType;
use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Adds {@see MediaField::OPTION_ALLOW_UPLOAD} so fields can widen past {@code media_upload} in Twig.
 */
final class UxMediaTypeExtension extends AbstractTypeExtension
{
    public static function getExtendedTypes(): iterable
    {
        return [UxMediaType::class];
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            MediaField::OPTION_ALLOW_UPLOAD => MediaField::DEFAULT_ALLOW_UPLOAD,
        ]);
    }

    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        $view->vars[MediaField::OPTION_ALLOW_UPLOAD] = $options[MediaField::OPTION_ALLOW_UPLOAD];
    }
}
