<?php

namespace App\Tests\Unit\EventSubscriber;

use App\EventSubscriber\AccessSubscriber;
use App\Model\AppConfig;
use App\Repository\ConfigRepository;
use App\Service\ConfigService;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Bundle\SecurityBundle\Security\FirewallConfig;
use Symfony\Component\AssetMapper\AssetMapperInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\Cache\CacheInterface;

final class AccessSubscriberTest extends TestCase
{
    private RouterInterface&Stub $router;
    private Security&Stub $security;
    private AccessSubscriber $subscriber;
    private AppConfig $config;
    private string $firewallName = 'main';

    protected function setUp(): void
    {
        $this->router = $this->createStub(RouterInterface::class);
        $this->security = $this->createStub(Security::class);
        $this->config = new AppConfig();
        $this->firewallName = 'main';
        $this->security->method('getFirewallConfig')->willReturnCallback(
            fn () => new FirewallConfig($this->firewallName, 'security.user_checker'),
        );

        $cache = $this->createStub(CacheInterface::class);
        $cache->method('get')->willReturnCallback(fn () => $this->config);

        $configService = new ConfigService(
            $cache,
            $this->createStub(ConfigRepository::class),
            $this->createStub(AssetMapperInterface::class),
        );

        $this->router->method('generate')->willReturnCallback(static fn (string $name) => '/'.$name);
        $this->subscriber = new AccessSubscriber($this->router, $this->security, $configService);
    }

    public function testIgnoresSubRequests(): void
    {
        $event = $this->event('home', HttpKernelInterface::SUB_REQUEST);
        $this->subscriber->onKernelRequest($event);
        self::assertNull($event->getResponse());
    }

    public function testHomeAnonymousRedirectsToLoginWhenPublicDisabled(): void
    {
        $this->config->enablePublic = false;
        $this->authAs(logged: false, admin: false);
        $event = $this->event('home');
        $this->subscriber->onKernelRequest($event);
        self::assertRedirect($event, '/login');
    }

    public function testHomeAnonymousAllowedWhenPublicEnabled(): void
    {
        $this->config->enablePublic = true;
        $this->authAs(logged: false, admin: false);
        $event = $this->event('home');
        $this->subscriber->onKernelRequest($event);
        self::assertNull($event->getResponse());
    }

    public function testHomeAdminRedirectsToAdmin(): void
    {
        $this->authAs(logged: true, admin: true);
        $event = $this->event('home');
        $this->subscriber->onKernelRequest($event);
        self::assertRedirect($event, '/admin');
    }

    public function testLoginRedirectsAuthenticatedUsersHome(): void
    {
        $this->authAs(logged: true, admin: false);
        $event = $this->event('login');
        $this->subscriber->onKernelRequest($event);
        self::assertRedirect($event, '/home');
    }

    public function testRegisterRedirectsWhenDisabled(): void
    {
        $this->config->enableRegister = false;
        $this->authAs(logged: false, admin: false);
        $event = $this->event('register');
        $this->subscriber->onKernelRequest($event);
        self::assertRedirect($event, '/login');
    }

    public function testVerifyAllowedWhenRegisterEnabled(): void
    {
        $this->config->enableRegister = true;
        $this->authAs(logged: false, admin: false);
        $event = $this->event('verify');
        $this->subscriber->onKernelRequest($event);
        self::assertNull($event->getResponse());
    }

    public function testResetRoutesRedirectWhenDisabled(): void
    {
        $this->config->enableResetPassword = false;
        $this->authAs(logged: false, admin: false);
        $event = $this->event('reset_password_request');
        $this->subscriber->onKernelRequest($event);
        self::assertRedirect($event, '/login');
    }

    public function testProfileAnonymousRedirectsToLogin(): void
    {
        $this->authAs(logged: false, admin: false);
        $event = $this->event('profile');
        $this->subscriber->onKernelRequest($event);
        self::assertRedirect($event, '/login');
    }

    public function testPrivacyRedirectsWhenEmpty(): void
    {
        $this->config->privacyText = '';
        $this->authAs(logged: false, admin: false);
        $event = $this->event('privacy');
        $this->subscriber->onKernelRequest($event);
        self::assertRedirect($event, '/home');
    }

    public function testCookiesRedirectWhenDisabledOrEmpty(): void
    {
        $this->config->enableCookies = false;
        $this->config->cookiesText = 'policy';
        $this->authAs(logged: false, admin: false);
        $event = $this->event('cookies');
        $this->subscriber->onKernelRequest($event);
        self::assertRedirect($event, '/home');
    }

    public function testNonMainFirewallIsIgnored(): void
    {
        $this->firewallName = 'dev';
        $this->config->enablePublic = false;
        $this->authAs(logged: false, admin: false);
        $event = $this->event('home');
        $this->subscriber->onKernelRequest($event);
        self::assertNull($event->getResponse());
    }

    public function testMissingFirewallConfigIsIgnored(): void
    {
        $security = $this->createStub(Security::class);
        $cache = $this->createStub(CacheInterface::class);
        $cache->method('get')->willReturnCallback(fn () => $this->config);
        $subscriber = new AccessSubscriber($this->router, $security, new ConfigService(
            $cache,
            $this->createStub(ConfigRepository::class),
            $this->createStub(AssetMapperInterface::class),
        ));
        $this->config->enablePublic = false;
        $security->method('isGranted')->willReturn(false);
        $event = $this->event('home');
        $subscriber->onKernelRequest($event);
        self::assertNull($event->getResponse());
    }

    private function authAs(bool $logged, bool $admin): void
    {
        $this->security->method('isGranted')->willReturnCallback(
            static function (mixed $attribute) use ($logged, $admin): bool {
                return match ($attribute) {
                    'IS_AUTHENTICATED' => $logged,
                    'ROLE_ADMIN' => $admin,
                    default => false,
                };
            },
        );
    }

    private function event(string $route, int $requestType = HttpKernelInterface::MAIN_REQUEST): RequestEvent
    {
        $request = new Request();
        $request->attributes->set('_route', $route);

        return new RequestEvent($this->createStub(HttpKernelInterface::class), $request, $requestType);
    }

    private static function assertRedirect(RequestEvent $event, string $path): void
    {
        $response = $event->getResponse();
        self::assertInstanceOf(RedirectResponse::class, $response);
        self::assertSame($path, $response->getTargetUrl());
    }
}
