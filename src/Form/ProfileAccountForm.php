<?php

namespace App\Form;

use App\Entity\User;
use App\Field\FieldGenerator;
use App\Service\ConfigService;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Personal data a signed-in user may change (registration fields, optional avatar, without password or terms).
 */
class ProfileAccountForm extends AbstractType
{
    public function __construct(
        private readonly FormGenerator $formGenerator,
        private readonly ConfigService $configService,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $config = $this->configService->get();
        $fields = [];

        if ($config->enableProfileAvatar) {
            $fields[] = FieldGenerator::userAvatar('avatar')
                ->setLabel('entities.user.fields.avatar')
                ->displayFileManager(false)
                ->setColumns(12);
        }

        $fields = [
            ...$fields,
            FieldGenerator::text('name')
                ->setLabel('entities.user.fields.name')
                ->setPlaceholder('entities.user.fields.name')
                ->setColumns(6),
            FieldGenerator::text('lastname')
                ->setLabel('entities.user.fields.lastname')
                ->setPlaceholder('entities.user.fields.lastname')
                ->setColumns(6),
            FieldGenerator::email('email')
                ->setLabel('entities.user.fields.email')
                ->setPlaceholder('entities.user.fields.email')
                ->setColumns(6),
            FieldGenerator::phone('phone')
                ->setLabel('entities.user.fields.phone')
                ->setPlaceholder('entities.user.fields.phone')
                ->setColumns(6),
            FieldGenerator::date('birthdate')
                ->setLabel('entities.user.fields.birthdate')
                ->setPlaceholder('entities.user.fields.birthdate')
                ->setColumns(6),
            FieldGenerator::enum('gender')
                ->setLabel('entities.user.fields.gender')
                ->setPlaceholder('entities.user.fields.gender')
                ->setColumns(6),
        ];

        $this->formGenerator->getFormBuilder($builder, $fields, User::class);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
        ]);
    }
}
