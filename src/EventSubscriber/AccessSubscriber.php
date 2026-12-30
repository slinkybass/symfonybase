<?php

namespace App\EventSubscriber;

use App\Service\ConfigService;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\Routing\RouterInterface;

/**
 * Request-time access rules: public/auth/register/reset/profile/privacy/cookies routes vs `AppConfig` and authentication.
 *
 * Runs only on the main request of the `main` firewall (priority 7). Extend the route name constants when adding routes under the same policy.
 */
final class AccessSubscriber
{
    private const PUBLIC_ROUTES = [
        'home',
    ];
    private const LOGIN_ROUTES = [
        'login',
    ];
    private const REGISTER_ROUTES = [
        'register',
        'verify',
    ];
    private const RESET_ROUTES = [
        'reset_password_request',
        'reset_password_request_sent',
        'reset_password',
    ];
    private const PROFILE_ROUTES = [
        'profile',
        'profile_password',
        'profile_delete',
    ];
    private const PRIVACY_ROUTE = 'privacy';
    private const COOKIES_ROUTE = 'cookies';

    public function __construct(
        private readonly RouterInterface $router,
        private readonly Security $security,
        private readonly ConfigService $configService,
    ) {
    }

    /**
     * Short-circuits the request with a redirect when the route and auth/config combination is not allowed.
     */
    #[AsEventListener(priority: 7)]
    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        if ('main' !== $this->security->getFirewallConfig($request)?->getName()) {
            return;
        }

        $routeName = $request->attributes->get('_route');

        if (!\is_string($routeName) || $routeName === '') {
            return;
        }

        $config = $this->configService->get();
        $isLogged = $this->security->isGranted('IS_AUTHENTICATED');
        $isAdmin = $this->security->isGranted('ROLE_ADMIN');
        $redirect = null;

        if (in_array($routeName, self::PUBLIC_ROUTES, true)) {
            if ($isAdmin) {
                $redirect = $this->router->generate('admin');
            } elseif (!$isLogged && !$config->enablePublic) {
                $redirect = $this->router->generate('login');
            }
        } elseif (in_array($routeName, self::LOGIN_ROUTES, true)) {
            if ($isLogged) {
                $redirect = $this->router->generate('home');
            }
        } elseif (in_array($routeName, self::REGISTER_ROUTES, true)) {
            if ($isLogged) {
                $redirect = $this->router->generate('home');
            } elseif (!$config->enableRegister) {
                $redirect = $this->router->generate('login');
            }
        } elseif (in_array($routeName, self::RESET_ROUTES, true)) {
            if ($isLogged) {
                $redirect = $this->router->generate('home');
            } elseif (!$config->enableResetPassword) {
                $redirect = $this->router->generate('login');
            }
        } elseif (in_array($routeName, self::PROFILE_ROUTES, true)) {
            if ($isAdmin) {
                $redirect = $this->router->generate('admin');
            } elseif (!$isLogged) {
                $redirect = $this->router->generate('login');
            }
        } elseif ($routeName === self::PRIVACY_ROUTE) {
            if (($config->privacyText ?? '') === '') {
                $redirect = $this->router->generate('home');
            }
        } elseif ($routeName === self::COOKIES_ROUTE) {
            if (!$config->enableCookies || ($config->cookiesText ?? '') === '') {
                $redirect = $this->router->generate('home');
            }
        }

        if ($redirect !== null) {
            $event->setResponse(new RedirectResponse($redirect));
        }
    }
}
