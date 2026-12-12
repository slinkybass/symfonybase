<?php

namespace App\EventSubscriber;

use App\Security\Permission;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * Enforces {@see Permission} checks on Artgris / UxMedia routes.
 *
 * Floor access remains {@code ROLE_ADMIN} via {@code access_control}.
 *
 * - Full-page File Manager (no {@code module=1}): requires {@see Permission::MEDIA}.
 * - Field picker modal ({@code module=1}): browse is allowed without {@code media}.
 * - Destructive ops: {@code media_edit} / {@code media_folders}.
 * - Upload/crop: UI-gated (field options can widen past {@code media_*}); not enforced here.
 *
 * Folder creation is POST on {@code file_manager} (same path as browse).
 */
final class MediaAccessSubscriber
{
    /** @var array<string, string> */
    private const ROUTE_PERMISSIONS = [
        'file_manager_rename' => Permission::MEDIA_EDIT,
        'file_manager_delete' => Permission::MEDIA_EDIT,
    ];

    /** @var list<string> */
    private const PAGE_BROWSE_ROUTES = [
        'file_manager',
        'file_manager_file',
    ];

    public function __construct(
        private readonly AuthorizationCheckerInterface $authorizationChecker,
    ) {
    }

    /**
     * Denies media requests when the user lacks the matching permission.
     */
    #[AsEventListener(priority: 35)]
    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $route = $request->attributes->get('_route');

        if (!\is_string($route) || $route === '') {
            return;
        }

        $permission = self::ROUTE_PERMISSIONS[$route] ?? null;

        if ($permission === null && $route === 'file_manager' && $request->isMethod('POST')) {
            $permission = Permission::MEDIA_FOLDERS;
        } elseif (
            $permission === null
            && \in_array($route, self::PAGE_BROWSE_ROUTES, true)
            && !$this->isFieldPickerModal($request)
        ) {
            $permission = Permission::MEDIA;
        }

        if ($permission === null) {
            return;
        }

        if (!$this->authorizationChecker->isGranted($permission)) {
            throw new AccessDeniedException(\sprintf('Permission "%s" required.', $permission));
        }
    }

    /**
     * Artgris field picker passes {@code module=1} (same flag Twig uses as {@code isModal}).
     */
    private function isFieldPickerModal(Request $request): bool
    {
        return (string) $request->query->get('module') === '1';
    }
}
