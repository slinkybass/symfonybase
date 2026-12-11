<?php

namespace App\EventSubscriber;

use App\Security\Permission;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * Enforces {@see Permission} media_* checks on Artgris / UxMedia routes (Twig only hides UI).
 *
 * Floor access remains {@code ROLE_ADMIN} via {@code access_control}; this layer maps mutations
 * to fine-grained permissions. Folder creation is POST on {@code file_manager} (same path as browse).
 */
final class MediaAccessSubscriber
{
    /** @var array<string, string> */
    private const ROUTE_PERMISSIONS = [
        'file_manager_upload' => Permission::MEDIA_UPLOAD,
        'file_manager_rename' => Permission::MEDIA_EDIT,
        'file_manager_delete' => Permission::MEDIA_EDIT,
        'ux_media_ajax_crop' => Permission::MEDIA_EDIT,
    ];

    public function __construct(
        private readonly AuthorizationCheckerInterface $authorizationChecker,
    ) {
    }

    /**
     * Denies the request when the route (or POST folder create) requires a media permission the user lacks.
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
        }

        if ($permission === null) {
            return;
        }

        if (!$this->authorizationChecker->isGranted($permission)) {
            throw new AccessDeniedException(\sprintf('Permission "%s" required.', $permission));
        }
    }
}
