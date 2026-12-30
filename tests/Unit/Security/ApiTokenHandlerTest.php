<?php

namespace App\Tests\Unit\Security;

use App\Entity\ApiToken;
use App\Entity\User;
use App\Repository\ApiTokenRepository;
use App\Security\ApiTokenHandler;
use App\Service\ApiTokenService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;

final class ApiTokenHandlerTest extends TestCase
{
    public function testValidTokenReturnsUserBadgeAndTouchesLastUsedAt(): void
    {
        [$handler, $token, $plain] = $this->handlerWithToken();

        $badge = $handler->getUserBadgeFrom($plain);

        self::assertSame('api@example.test', $badge->getUserIdentifier());
        self::assertNotNull($token->getLastUsedAt());
    }

    public function testRevokedTokenIsRejected(): void
    {
        [$handler, $token, $plain] = $this->handlerWithToken();
        $token->setRevokedAt(new \DateTimeImmutable());

        $this->expectException(BadCredentialsException::class);
        $handler->getUserBadgeFrom($plain);
    }

    public function testExpiredTokenIsRejected(): void
    {
        [$handler, $token, $plain] = $this->handlerWithToken();
        $token->setExpiresAt(new \DateTimeImmutable('-1 minute'));

        $this->expectException(BadCredentialsException::class);
        $handler->getUserBadgeFrom($plain);
    }

    public function testInactiveUserIsRejected(): void
    {
        [$handler, $token, $plain] = $this->handlerWithToken();
        $token->getUser()?->setActive(false);

        $this->expectException(BadCredentialsException::class);
        $handler->getUserBadgeFrom($plain);
    }

    public function testUnverifiedUserIsRejected(): void
    {
        [$handler, $token, $plain] = $this->handlerWithToken();
        $token->getUser()?->setVerified(false);

        $this->expectException(BadCredentialsException::class);
        $handler->getUserBadgeFrom($plain);
    }

    public function testMalformedTokenIsRejected(): void
    {
        [$handler] = $this->handlerWithToken();

        $this->expectException(BadCredentialsException::class);
        $handler->getUserBadgeFrom('');
    }

    /**
     * @return array{0: ApiTokenHandler, 1: ApiToken, 2: string}
     */
    private function handlerWithToken(): array
    {
        $user = new User();
        $user->setEmail('api@example.test');
        $user->setActive(true);
        $user->setVerified(true);

        $service = new ApiTokenService($this->createStub(EntityManagerInterface::class));

        $token = new ApiToken();
        $token->setUser($user);
        $token->setName('Test');
        $plain = $service->assignSecret($token);

        $repo = $this->createStub(ApiTokenRepository::class);
        $repo->method('filterOne')->willReturn($token);

        $em = $this->createStub(EntityManagerInterface::class);

        return [new ApiTokenHandler($repo, $service, $em), $token, $plain];
    }
}
