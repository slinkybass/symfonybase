<?php

namespace App\Form;

use App\Field\FieldGenerator;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Security\Core\Validator\Constraints\UserPassword;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

/**
 * Signed-in password change: current password plus a repeated new one (hashed by the controller).
 */
class ProfilePasswordForm extends AbstractType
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
                ->setColumns(12)
                ->setFormTypeOption('constraints', [
                    new UserPassword(message: 'currentPasswordInvalid'),
                ]),
            FieldGenerator::password('plainPassword')
                ->isRepeated()
                ->renderSwitch()
                ->renderGenerator()
                ->setFirstLabel('entities.user.fields.password')
                ->setFirstPlaceholder('entities.user.fields.password')
                ->setSecondLabel('entities.user.fields.repeatPassword')
                ->setSecondPlaceholder('entities.user.fields.repeatPassword')
                ->setMinLength(8)
                ->isMapped(false)
                ->setColumns(12)
                ->setFormTypeOption('constraints', [
                    new NotBlank(),
                    new Length(min: 8),
                ]),
        ]);
    }
}
