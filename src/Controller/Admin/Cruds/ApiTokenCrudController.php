<?php

namespace App\Controller\Admin\Cruds;

use App\Controller\Admin\AbstractCrudController;
use App\Entity\ApiToken;
use App\Field\FieldGenerator;
use App\Security\Permission;
use App\Service\ApiTokenService;
use App\Service\ConfigService;
use App\Service\RolePermissions;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\UX\Icons\IconRendererInterface;

class ApiTokenCrudController extends AbstractCrudController
{
    public function __construct(
        public EntityManagerInterface $em,
        public TranslatorInterface $translator,
        public ConfigService $configService,
        public RolePermissions $rolePermissions,
        public IconRendererInterface $iconRenderer,
        public readonly ApiTokenService $apiTokenService,
    ) {
        parent::__construct($em, $translator, $configService, $rolePermissions, $iconRenderer);
    }

    public static function getEntityFqcn(): string
    {
        return ApiToken::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        $crud = parent::configureCrud($crud);
        $crud->setDefaultSort(['id' => 'DESC']);

        return $crud;
    }

    public function configureFields(string $pageName): iterable
    {
        $dataPanel = FieldGenerator::panel($this->transEntitySection())
            ->setIcon('key');
        $user = FieldGenerator::user('user')
            ->setLabel($this->transEntityField('user'))
            ->setColumns(4);
        $name = FieldGenerator::text('name')
            ->setLabel($this->transEntityField('name'))
            ->setColumns(4);
        $expiresAt = FieldGenerator::datetime('expiresAt')
            ->setLabel($this->transEntityField('expiresAt'))
            ->isRequired(false)
            ->setColumns(4);
        $lastUsedAt = FieldGenerator::datetime('lastUsedAt')
            ->setLabel($this->transEntityField('lastUsedAt'));
        $createdAt = FieldGenerator::datetime('createdAt')
            ->setLabel($this->transEntityField('createdAt'));
        $revokedAt = FieldGenerator::datetime('revokedAt')
            ->setLabel($this->transEntityField('revokedAt'));
        $tokenHash = FieldGenerator::text('tokenHashPreview')
            ->setLabel($this->transEntityField('tokenHash'));

        if ($this->isIndex()) {
            yield $user;
            yield $name;
            yield $expiresAt;
            yield $lastUsedAt;
            yield $revokedAt;
            yield $tokenHash;
        } elseif ($this->isDetail()) {
            yield $dataPanel;
            yield $user;
            yield $name;
            yield $expiresAt;
            yield $createdAt->setColumns(3);
            yield $lastUsedAt->setColumns(3);
            yield $revokedAt->setColumns(3);
            yield $tokenHash->setColumns(3);
        } elseif ($this->isNew()) {
            yield $dataPanel;
            yield $user;
            yield $name;
            yield $expiresAt;
        }
    }

    public function configureActions(Actions $actions): Actions
    {
        $actions = parent::configureActions($actions);
        $actions->disable(Action::EDIT, Action::BATCH_DELETE);

        $actions->update(Crud::PAGE_INDEX, Action::DELETE, fn (Action $action) => $action->displayIf(fn (ApiToken $token) => $token->isRevoked()));
        $actions->update(Crud::PAGE_DETAIL, Action::DELETE, fn (Action $action) => $action->displayIf(fn (ApiToken $token) => $token->isRevoked()));

        $revoke = Action::new(Permission::ACTION_REVOKE, $this->transEntityAction(Permission::ACTION_REVOKE))
            ->setIcon('ban')
            ->linkToCrudAction(Permission::ACTION_REVOKE)
            ->displayIf(fn (ApiToken $token) => !$token->isRevoked())
            ->asDangerAction()
            ->askConfirmation();
        $actions->add(Crud::PAGE_INDEX, $revoke);
        $actions->add(Crud::PAGE_DETAIL, $revoke);
        $actions->setPermission(Permission::ACTION_REVOKE, $this->permissionCrudAction(Permission::ACTION_REVOKE));

        $actions->reorder(Crud::PAGE_INDEX, [Action::DETAIL, Permission::ACTION_REVOKE, Action::DELETE]);
        $actions->reorder(Crud::PAGE_DETAIL, [Permission::ACTION_REVOKE, Action::DELETE, Action::INDEX]);

        return $actions;
    }

    public function persistEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        if (!$entityInstance instanceof ApiToken) {
            parent::persistEntity($entityManager, $entityInstance);

            return;
        }

        $plainToken = $this->apiTokenService->assignSecret($entityInstance);
        parent::persistEntity($entityManager, $entityInstance);

        $this->addFlash('success', [
            'title' => $this->translator->trans('app.flash.apiTokenCreatedTitle'),
            'message' => '<code class="user-select-all">'.htmlspecialchars($plainToken, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8').'</code>',
            'confirm' => true,
        ]);
    }

    public function deleteEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        if ($entityInstance instanceof ApiToken && !$entityInstance->isRevoked()) {
            throw new AccessDeniedException();
        }

        parent::deleteEntity($entityManager, $entityInstance);
    }

    #[AdminRoute('/{id}/revoke', name: 'revoke', options: ['methods' => ['POST']])]
    public function revoke(Request $request, ApiToken $apiToken): Response
    {
        if (!$this->isGranted($this->permissionCrudAction(Permission::ACTION_REVOKE))) {
            throw new AccessDeniedException();
        }

        $csrfToken = $request->request->has('token') ? (string) $request->request->get('token') : null;
        if (!$this->isCsrfTokenValid('ea-delete', $csrfToken)) {
            return $this->redirect($this->adminUrl()->setController(self::class)->setAction(Action::INDEX)->generateUrl());
        }

        if (!$apiToken->isRevoked()) {
            $apiToken->setRevokedAt(new \DateTimeImmutable());
            $this->em->flush();
            $this->addFlash('success', $this->translator->trans('app.flash.updated'));
        }

        return $this->redirect($this->adminUrl()->setController(self::class)->setAction(Action::INDEX)->generateUrl());
    }
}
