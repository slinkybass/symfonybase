<?php

namespace App\Tests\Unit\Security;

use App\Entity\Role;
use App\Entity\User;
use App\Security\Permission;
use App\Security\Voter\PermissionVoter;
use App\Service\RolePermissions;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;
use Symfony\Component\Security\Core\User\InMemoryUser;

final class PermissionVoterTest extends TestCase
{
    private PermissionVoter $voter;

    protected function setUp(): void
    {
        $kernel = $this->createStub(KernelInterface::class);
        $kernel->method('getProjectDir')->willReturn(dirname(__DIR__, 3));
        $this->voter = new PermissionVoter(new RolePermissions($kernel));
    }

    public function testAbstainsOnUnknownAttribute(): void
    {
        $token = new UsernamePasswordToken(new InMemoryUser('x', null, ['ROLE_USER']), 'main', ['ROLE_USER']);

        self::assertSame(VoterInterface::ACCESS_ABSTAIN, $this->voter->vote($token, null, ['not_a_permission']));
    }

    public function testDeniesWhenUserIsNotAppUser(): void
    {
        $token = new UsernamePasswordToken(new InMemoryUser('x', null, ['ROLE_USER']), 'main', ['ROLE_USER']);

        self::assertSame(
            VoterInterface::ACCESS_DENIED,
            $this->voter->vote($token, null, [Permission::crud('user')]),
        );
    }

    public function testDeniesWhenRoleLacksPermission(): void
    {
        $user = $this->userWith(['crud_role' => true]);
        $token = new UsernamePasswordToken($user, 'main', $user->getRoles());

        self::assertSame(
            VoterInterface::ACCESS_DENIED,
            $this->voter->vote($token, null, [Permission::crud('user')]),
        );
    }

    public function testGrantsWhenRoleHasPermission(): void
    {
        $user = $this->userWith([Permission::crud('user') => true]);
        $token = new UsernamePasswordToken($user, 'main', $user->getRoles());

        self::assertSame(
            VoterInterface::ACCESS_GRANTED,
            $this->voter->vote($token, null, [Permission::crud('user')]),
        );
    }

    /**
     * @param array<string, bool> $permissions
     */
    private function userWith(array $permissions): User
    {
        $role = new Role();
        $role->setDisplayName('Voter');
        $role->setName('ROLE_VOTER');
        $role->setPermissions($permissions);

        $user = new User();
        $user->setEmail('voter@example.test');
        $user->setName('Voter');
        $user->setPassword('x');
        $user->setRole($role);

        return $user;
    }
}
