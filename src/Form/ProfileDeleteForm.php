<?php

namespace App\Form;

use App\Field\FieldGenerator;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Security\Core\Validator\Constraints\UserPassword;

/**
 * Confirms account closure with the current password. The controller deactivates the user; it does not delete the row.
 */
class ProfileDeleteForm extends AbstractType
{
    public function __construct(
        private readonly FormGenerator $formGenerator,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $this->formGenerator->getFormBuilder($builder, [
            FieldGenerator::password('currentPassword')
                ->renderSwitch()
                ->setLabel('public.profile.currentPassword')
                ->setPlaceholder('public.profile.currentPassword')
                ->setHtmlAttribute('autofocus', true)
                ->isMapped(false)
                ->setFormTypeOption('constraints', [
                    new UserPassword(message: 'currentPasswordInvalid'),
                ]),
        ]);
    }
}
