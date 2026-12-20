<?php

namespace App\Controller\Admin\Cruds;

use App\Controller\Admin\AbstractCrudController;
use App\Email\EmailCode;
use App\Email\EmailComposer;
use App\Entity\Enum\UserGender;
use App\Entity\Role;
use App\Entity\User;
use App\Field\FieldGenerator;
use App\Repository\Filter\Role as RoleFilter;
use App\Repository\Filter\User as UserFilter;
use App\Repository\RoleRepository;
use App\Security\Permission;
use App\Security\VirtualPermission;
use App\Service\ConfigService;
use App\Service\RolePermissions;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FieldCollection;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FilterCollection;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Config\KeyValueStore;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\SearchDto;
use EasyCorp\Bundle\EasyAdminBundle\Filter\BooleanFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\ChoiceFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\DateTimeFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\EntityFilter;
use EasyCorp\Bundle\EasyAdminBundle\Orm\EntityRepository;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\UX\Icons\IconRendererInterface;

class AdminCrudController extends AbstractCrudController
{
    public function __construct(
        public EntityManagerInterface $em,
        public TranslatorInterface $translator,
        public ConfigService $configService,
        public RolePermissions $rolePermissions,
        public IconRendererInterface $iconRenderer,
        public readonly UserPasswordHasherInterface $passwordHasher,
        public readonly EmailComposer $emailComposer,
    ) {
        parent::__construct($em, $translator, $configService, $rolePermissions, $iconRenderer);
    }

    public static function getEntityFqcn(): string
    {
        return User::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        $this->transEntity = $this->config()->enablePublic ? $this->crud() : 'user';

        $crud = parent::configureCrud($crud);
        $crud->setDefaultSort(['name' => 'ASC', 'lastname' => 'ASC']);
        $crud->overrideTemplate('crud/detail', 'admin/user/detail.html.twig');

        return $crud;
    }

    protected function getPageTitleSuffix(): string
    {
        $role = $this->filterHiddenEntity('role', Role::class);

        return $role ? $this->titleTag($role, 'tabler:lock') : '';
    }

    public function configureFields(string $pageName): iterable
    {
        $this->transEntity = 'user';

        $user = $this->user();
        $entity = $this->entity();
        $roleFilter = $this->filterHiddenEntity('role', Role::class);
        $roles = array_values(array_filter(
            $this->em->getRepository(Role::class)->filter([new RoleFilter\IsAdminFilter()]),
            fn (Role $adminRole) => $this->rolePermissions->isUp($user->getRole(), $adminRole),
        ));
        $roleDefaultValue = 1 === count($roles) ? $roles[0] : $roleFilter;

        /*** Data ***/
        $dataTab = FieldGenerator::tab($this->transEntitySection('data'))
            ->setIcon('user'.($this->config()->enablePublic ? '-shield' : ''));
        $userIndexSelf = FieldGenerator::text('name')
            ->setLabel($this->transEntityField('name'))
            ->setTemplatePath('field/userIndexSelf.html.twig');
        $name = FieldGenerator::text('name')
            ->setLabel($this->transEntityField('name'))
            ->setColumns(2);
        $lastname = FieldGenerator::text('lastname')
            ->setLabel($this->transEntityField('lastname'))
            ->setColumns(3);
        $email = FieldGenerator::email('email')
            ->setLabel($this->transEntityField('email'))
            ->asContactLink()
            ->setColumns(4);
        $phone = FieldGenerator::phone('phone')
            ->setLabel($this->transEntityField('phone'))
            ->asContactLink()
            ->setColumns(3);
        $birthdate = FieldGenerator::date('birthdate')
            ->setLabel($this->transEntityField('birthdate'))
            ->setColumns(2);
        $gender = FieldGenerator::enum('gender')
            ->setLabel($this->transEntityField('gender'))
            ->setColumns(2);
        $avatar = FieldGenerator::userAvatar('avatar')
            ->setLabel($this->transEntityField('avatar'))
            ->setColumns(8);
        $createdAt = FieldGenerator::datetime('createdAt')
            ->setLabel($this->transEntityField('createdAt'))
            ->setColumns(6);
        $sendWelcomeEmail = FieldGenerator::switch('sendWelcomeEmail')
            ->setLabel($this->transEntityField('sendWelcomeEmail'));

        /*** Security ***/
        $securityTab = FieldGenerator::tab($this->transEntitySection('security'))
            ->setIcon('lock');
        $password = FieldGenerator::password('plainPassword')
            ->isRepeated()
            ->isRequired($this->isNew())
            ->setFirstLabel($this->transEntityField('password'))
            ->setSecondLabel($this->transEntityField('repeatPassword'));
        $role = FieldGenerator::role('role')
            ->setLabel($this->transEntitySingular('role'))
            ->isRequired()
            ->setQueryBuilder(function ($qb) use ($roles) {
                $rolesIds = array_map(fn ($r) => $r->getId(), $roles);

                return empty($rolesIds) ? $qb->andWhere('entity.id IS NULL') : $qb->andWhere('entity.id IN ('.implode(',', $rolesIds).')');
            });
        if ($roleDefaultValue) {
            $role->setFormTypeOption('data', $roleDefaultValue)->setColumns('d-none');
        }
        $active = FieldGenerator::switch('active')
            ->setLabel($this->transEntityField('active'));

        if ($this->isIndex()) {
            yield $userIndexSelf;
            yield $email;
            yield $role->displayIf(count($roles) > 1 && !$roleFilter);
            yield $active->isSwitch(false)->addCssClass('w-1');
        } elseif ($this->isDetail()) {
            yield $dataTab;
            yield $name->setColumns(6);
            yield $lastname->setColumns(6);
            yield $email->setColumns(6);
            yield $phone->setColumns(6);
            yield $birthdate->setColumns(6);
            yield $gender->setColumns(6);
            yield $createdAt;
            yield $securityTab;
            yield $role->displayIf(count($roles) > 1)->setColumns(2);
            yield $active;
        } elseif ($this->isForm()) {
            yield $dataTab;
            yield $name;
            yield $lastname;
            yield $email;
            yield $phone;
            yield $birthdate;
            yield $gender;
            yield $avatar;
            if ($this->isNew()) {
                yield $sendWelcomeEmail;
            }
            yield $securityTab;
            yield $password;
            yield $role->displayIf($entity !== $user);
            yield $active->displayIf($entity !== $user);
        }
    }

    public function createIndexQueryBuilder(SearchDto $searchDto, EntityDto $entityDto, FieldCollection $fields, FilterCollection $filters): QueryBuilder
    {
        $qb = $this->container->get(EntityRepository::class)->createQueryBuilder($searchDto, $entityDto, $fields, $filters);

        (new UserFilter\IsVerifiedFilter())->apply($qb);
        (new UserFilter\IsAdminFilter())->apply($qb);

        return $qb;
    }

    public function configureFilters(Filters $filters): Filters
    {
        $this->transEntity = 'user';

        $user = $this->user();

        $filters->add(DateTimeFilter::new('birthdate', $this->transEntityField('birthdate')));
        $filters->add(ChoiceFilter::new('gender', $this->transEntityField('gender'))
            ->setChoices(UserGender::choices())
            ->setFormTypeOption('translation_domain', 'messages')
        );

        $roles = array_values(array_filter(
            $this->em->getRepository(Role::class)->filter([new RoleFilter\IsAdminFilter()]),
            fn (Role $adminRole) => $this->rolePermissions->isUp($user->getRole(), $adminRole),
        ));
        if (count($roles) > 1) {
            $filters->add(EntityFilter::new('role', $this->transEntitySingular('role'))
                ->setFormTypeOption('value_type_options.query_builder', static fn (RoleRepository $rep) => $rep->applyFilters([new RoleFilter\IsAdminFilter()])));
        }

        $filters->add(BooleanFilter::new('active', $this->transEntityField('active')));

        return $filters;
    }

    public function configureActions(Actions $actions): Actions
    {
        $this->transEntity = 'user';

        $user = $this->user();
        $entity = $this->entity();
        $isOwnUser = $user === $entity;
        $isUp = $entity && $this->rolePermissions->isUp($user->getRole(), $entity->getRole());
        $hasPermission = $this->hasPermissionCrud();
        $hasPermissionNew = $this->hasPermissionCrudAction(Action::NEW);
        $hasPermissionDetail = $this->hasPermissionCrudAction(Action::DETAIL);
        $hasPermissionEdit = $this->hasPermissionCrudAction(Action::EDIT);
        $hasPermissionDelete = $this->hasPermissionCrudAction(Action::DELETE);

        $actions->remove(Crud::PAGE_INDEX, Action::BATCH_DELETE);

        $actions->update(Crud::PAGE_INDEX, Action::DETAIL, fn (Action $action) => $action->displayIf(fn (User $u) => $user === $u || $hasPermissionDetail));
        $actions->update(Crud::PAGE_INDEX, Action::EDIT, fn (Action $action) => $action->displayIf(fn (User $u) => $user === $u || ($hasPermissionEdit && $this->rolePermissions->isUp($user->getRole(), $u->getRole()))));
        $actions->update(Crud::PAGE_INDEX, Action::DELETE, fn (Action $action) => $action->displayIf(fn (User $u) => $user !== $u && ($hasPermissionDelete && $this->rolePermissions->isUp($user->getRole(), $u->getRole()))));

        $denied = !$hasPermission ? [Action::INDEX, Action::NEW, Action::DETAIL, Action::EDIT, Action::DELETE, Action::BATCH_DELETE] : [];
        if (!$hasPermissionNew) {
            $denied[] = Action::NEW;
        }
        if ($entity) {
            if (!$isOwnUser && !$hasPermissionDetail) {
                $denied[] = Action::DETAIL;
            }
            if (!$isOwnUser && (!$hasPermissionEdit || !$isUp)) {
                $denied[] = Action::EDIT;
            }
            if ($isOwnUser || !$hasPermissionDelete || !$isUp) {
                $denied[] = Action::DELETE;
            }
        }
        $actions->setPermissions(array_fill_keys(array_unique($denied), VirtualPermission::DENY));

        $impersonate = Action::new('impersonate', $this->transEntityAction('impersonate'))->setIcon('user-search')
            ->linkToUrl(fn (User $u) => $this->generateUrl('home', ['_switch_user' => $u->getEmail()]))
            ->displayIf(fn (User $u) => $user !== $u && $u->isActive() && $this->rolePermissions->isUp($user->getRole(), $u->getRole()))
            ->asPrimaryAction()->addCssClass('btn-outline');
        $actions->add(Crud::PAGE_INDEX, $impersonate);
        $actions->add(Crud::PAGE_DETAIL, $impersonate);
        $actions->setPermission('impersonate', $this->permissionCrudAction(Permission::ACTION_IMPERSONATE));

        $actions->reorder(Crud::PAGE_INDEX, [Action::DETAIL, 'impersonate', Action::EDIT, Action::DELETE]);
        $actions->reorder(Crud::PAGE_DETAIL, [Action::EDIT, Action::DELETE, 'impersonate', Action::INDEX]);

        return $actions;
    }

    public function createNewFormBuilder(EntityDto $entityDto, KeyValueStore $formOptions, AdminContext $context): FormBuilderInterface
    {
        $formBuilder = parent::createNewFormBuilder($entityDto, $formOptions, $context);
        $this->addEncodePasswordEventListener($formBuilder);

        return $formBuilder;
    }

    public function createEditFormBuilder(EntityDto $entityDto, KeyValueStore $keyValueStore, AdminContext $context): FormBuilderInterface
    {
        $formBuilder = parent::createEditFormBuilder($entityDto, $keyValueStore, $context);
        $this->addEncodePasswordEventListener($formBuilder);

        return $formBuilder;
    }

    public function addEncodePasswordEventListener(FormBuilderInterface $formBuilder): void
    {
        $formBuilder->addEventListener(FormEvents::SUBMIT, function (FormEvent $event) {
            $user = $event->getData();
            if ($user->getPlainPassword()) {
                $user->setPassword($this->passwordHasher->hashPassword($user, $user->getPlainPassword()));
                $user->setPlainPassword(null);
            }
        });
    }

    public function persistEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        parent::persistEntity($entityManager, $entityInstance);

        if ($entityInstance instanceof User && $entityInstance->isSendWelcomeEmail()) {
            $this->dispatchWelcomeEmail($entityInstance);
        }
    }

    private function dispatchWelcomeEmail(User $user): void
    {
        $sent = $this->emailComposer->send(EmailCode::USER_WELCOME, [$user->getEmail()], [
            'name' => $user->getName(),
            'email' => $user->getEmail(),
            'url' => $this->generateUrl('login', [], UrlGeneratorInterface::ABSOLUTE_URL),
        ]);

        if (!$sent) {
            $this->addFlash('error', $this->translator->trans('app.auth.emailSendFailed'));
        }
    }

    public function edit(AdminContext $context): KeyValueStore|Response
    {
        $redirect = parent::edit($context);
        if ($redirect instanceof RedirectResponse) {
            if (!$this->hasPermissionCrud()) {
                $url = $this->adminUrl()->setRoute('admin')->generateUrl();

                return $this->redirect($url);
            }
        }

        return $redirect;
    }

    public function configureResponseParameters(KeyValueStore $responseParameters): KeyValueStore
    {
        $pageName = $responseParameters->get('pageName');

        if ($pageName === Crud::PAGE_DETAIL) {
            $user = $this->user();
            $responseParameters->set('roles',
                array_values(array_filter(
                    $this->em->getRepository(Role::class)->filter([new RoleFilter\IsAdminFilter()]),
                    fn (Role $adminRole) => $this->rolePermissions->isUp($user->getRole(), $adminRole),
                )),
            );
        }

        return $responseParameters;
    }
}
