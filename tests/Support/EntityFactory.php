<?php

namespace App\Tests\Support;

use App\Entity\Config;
use App\Entity\Role;
use App\Entity\User;
use App\Service\RolePermissions;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Minimal entity helpers for functional tests (no fixtures bundle).
 */
final class EntityFactory
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly RolePermissions $rolePermissions,
    ) {
    }

    /**
     * @param array<string, bool> $permissions
     */
    public function role(
        string $displayName = 'User',
        bool $isAdmin = false,
        array $permissions = [],
    ): Role {
        $role = new Role();
        $role->setDisplayName($displayName);
        $role->setIsAdmin($isAdmin);
        $role->setPermissions($permissions);
        $this->em->persist($role);
        $this->em->flush();

        return $role;
    }

    /**
     * @param list<string>|null $permissionKeys when null, grants every permission from RolePermissions
     */
    public function adminRole(string $displayName = 'Admin', ?array $permissionKeys = null): Role
    {
        $keys = $permissionKeys ?? $this->rolePermissions->getPermissions();

        return $this->role($displayName, true, array_fill_keys($keys, true));
    }

    public function user(
        Role $role,
        string $email = 'user@example.test',
        string $plainPassword = 'password123',
        bool $active = true,
        bool $verified = true,
        string $name = 'Test',
    ): User {
        $user = new User();
        $user->setEmail($email);
        $user->setName($name);
        $user->setRole($role);
        $user->setActive($active);
        $user->setVerified($verified);
        $user->setPassword($this->passwordHasher->hashPassword($user, $plainPassword));
        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    public function config(
        bool $enablePublic = false,
        bool $enableRegister = false,
        bool $enableResetPassword = false,
        bool $enableCookies = false,
        ?Role $roleDefaultRegister = null,
        ?string $privacyText = null,
        ?string $cookiesText = null,
        bool $enableApi = false,
    ): Config {
        $config = new Config();
        $config->setEnablePublic($enablePublic);
        $config->setEnableApi($enableApi);
        $config->setEnableRegister($enableRegister);
        $config->setEnableResetPassword($enableResetPassword);
        $config->setEnableCookies($enableCookies);
        $config->setRoleDefaultRegister($roleDefaultRegister);
        $config->setPrivacyText($privacyText);
        $config->setCookiesText($cookiesText);
        $this->em->persist($config);
        $this->em->flush();

        return $config;
    }
}
