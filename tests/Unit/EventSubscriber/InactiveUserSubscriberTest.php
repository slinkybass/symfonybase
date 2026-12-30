<?php

namespace App\Tests\Unit\EventSubscriber;

use App\Entity\User;
use App\EventSubscriber\InactiveUserSubscriber;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Bundle\SecurityBundle\Security\FirewallConfig;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

final class InactiveUserSubscriberTest extends TestCase
{
    private Security&Stub $security;
    private InactiveUserSubscriber $subscriber;
    private string $firewallName = 'main';
    private ?User $user = null;

    protected function setUp(): void
    {
        $this->security = $this->createStub(Security::class);
        $this->firewallName = 'main';
        $this->user = null;
        $this->security->method('getFirewallConfig')->willReturnCallback(
            fn () => new FirewallConfig($this->firewallName, 'security.user_checker'),
        );
        $this->security->method('getUser')->willReturnCallback(fn () => $this->user);
        $this->subscriber = new InactiveUserSubscriber($this->security);
    }

    public function testIgnoresSubRequests(): void
    {
        $this->user = $this->inactiveUser();
        $this->security->method('logout')->willReturn(new Response());
        $event = $this->event('home', HttpKernelInterface::SUB_REQUEST);
        $this->subscriber->onKernelRequest($event);
        self::assertNull($event->getResponse());
    }

    public function testNonMainFirewallIsIgnored(): void
    {
        $this->firewallName = 'dev';
        $this->user = $this->inactiveUser();
        $this->security->method('logout')->willReturn(new Response());
        $event = $this->event('home');
        $this->subscriber->onKernelRequest($event);
        self::assertNull($event->getResponse());
    }

    public function testInactiveUserIsLoggedOut(): void
    {
        $this->user = $this->inactiveUser();
        $logout = new Response('logout');
        $this->security->method('logout')->willReturnCallback(
            static function (bool $invalidateSession) use ($logout): Response {
                self::assertFalse($invalidateSession);

                return $logout;
            },
        );
        $event = $this->event('home');
        $this->subscriber->onKernelRequest($event);
        self::assertSame($logout, $event->getResponse());
    }

    public function testLogoutRouteIsAllowed(): void
    {
        $this->user = $this->inactiveUser();
        $this->security->method('logout')->willReturn(new Response());
        $event = $this->event('logout');
        $this->subscriber->onKernelRequest($event);
        self::assertNull($event->getResponse());
    }

    public function testActiveUserIsIgnored(): void
    {
        $this->user = new User();
        $this->user->setActive(true);
        $this->security->method('logout')->willReturn(new Response());
        $event = $this->event('home');
        $this->subscriber->onKernelRequest($event);
        self::assertNull($event->getResponse());
    }

    private function inactiveUser(): User
    {
        $user = new User();
        $user->setActive(false);

        return $user;
    }

    private function event(string $route, int $requestType = HttpKernelInterface::MAIN_REQUEST): RequestEvent
    {
        $request = new Request();
        $request->attributes->set('_route', $route);

        return new RequestEvent($this->createStub(HttpKernelInterface::class), $request, $requestType);
    }
}
