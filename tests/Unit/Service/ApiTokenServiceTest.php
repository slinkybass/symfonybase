<?php

namespace App\Tests\Unit\Service;

use App\Entity\ApiToken;
use App\Entity\Role;
use App\Entity\User;
use App\Service\ApiTokenService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

final class ApiTokenServiceTest extends TestCase
{
    public function testAssignSecretStoresHashNotPlaintext(): void
    {
        $service = $this->service();
        $token = new ApiToken();

        $plain = $service->assignSecret($token);

        self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $plain);
        self::assertSame($service->hash($plain), $token->getTokenHash());
        self::assertNotSame($plain, $token->getTokenHash());
        self::assertTrue($service->matches($token, $plain));
        self::assertFalse($service->matches($token, $plain.'x'));
    }

    public function testIssuePersistsToken(): void
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects(self::once())->method('persist')->with(self::isInstanceOf(ApiToken::class));
        $em->expects(self::once())->method('flush');

        $user = new User();
        $user->setEmail('api@example.test');
        $user->setRole(new Role());

        $issued = (new ApiTokenService($em))->issue($user, 'ERP');

        self::assertSame('ERP', $issued['token']->getName());
        self::assertSame($user, $issued['token']->getUser());
        self::assertTrue((new ApiTokenService($em))->matches($issued['token'], $issued['plainToken']));
    }

    private function service(): ApiTokenService
    {
        return new ApiTokenService($this->createStub(EntityManagerInterface::class));
    }
}
