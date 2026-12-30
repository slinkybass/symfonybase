<?php

namespace App\Tests\Unit\Service;

use App\Entity\Role;
use App\Entity\User;
use App\Security\Permission;
use App\Service\RolePermissions;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\KernelInterface;

final class RolePermissionsTest extends TestCase
{
    private RolePermissions $rolePermissions;

    protected function setUp(): void
    {
        $kernel = $this->createStub(KernelInterface::class);
        $kernel->method('getProjectDir')->willReturn(dirname(__DIR__, 3));
        $this->rolePermissions = new RolePermissions($kernel);
    }

    public function testGetPermissionsIncludesCrudActionsExtrasAndSkipsDisabled(): void
    {
        $permissions = $this->rolePermissions->getPermissions();

        self::assertContains(Permission::crud('user'), $permissions);
        self::assertContains(Permission::crudAction('user', 'edit'), $permissions);
        self::assertContains(Permission::crudAction('admin', Permission::ACTION_IMPERSONATE), $permissions);
        self::assertContains(Permission::crudAction('apiToken', Permission::ACTION_REVOKE), $permissions);
        self::assertContains(Permission::crudAction('apiToken', Permission::ACTION_ALL_USERS), $permissions);
        self::assertNotContains(Permission::crudAction('apiToken', 'edit'), $permissions);
        self::assertContains(Permission::MEDIA, $permissions);
        self::assertContains(Permission::MEDIA_UPLOAD, $permissions);
        self::assertContains(Permission::crud('config'), $permissions);
        self::assertNotContains(Permission::crudAction('config', 'edit'), $permissions);
        self::assertNotContains(Permission::crudAction('settings', 'new'), $permissions);
    }

    public function testPermissionListsAreMemoizedPerInstance(): void
    {
        $permissions = $this->rolePermissions->getPermissions();
        $grouped = $this->rolePermissions->getGroupedPermissions();

        self::assertSame($permissions, $this->rolePermissions->getPermissions());
        self::assertSame($grouped, $this->rolePermissions->getGroupedPermissions());
    }

    public function testRoleHasPermissionRespectsMapAndNormalization(): void
    {
        $role = $this->roleWith(['crud_user' => true, 'crud_user_edit' => false]);

        self::assertTrue($this->rolePermissions->roleHasPermission($role, 'crud_user'));
        self::assertTrue($this->rolePermissions->roleHasPermission($role, 'Crud_User'));
        self::assertFalse($this->rolePermissions->roleHasPermission($role, 'crud_user_edit'));
        self::assertFalse($this->rolePermissions->roleHasPermission($role, 'crud_role'));
    }

    public function testUserHasPermissionRequiresRole(): void
    {
        $user = new User();
        self::assertFalse($this->rolePermissions->userHasPermission($user, 'crud_user'));

        $user->setRole($this->roleWith(['crud_user' => true]));
        self::assertTrue($this->rolePermissions->userHasPermission($user, 'crud_user'));
        self::assertTrue($this->rolePermissions->userHasPermissionCrud($user, 'user'));
        self::assertFalse($this->rolePermissions->userHasPermissionCrudAction($user, 'user', 'edit'));
    }

    public function testIsUpComparesEnabledPermissionSets(): void
    {
        $higher = $this->roleWith(['a' => true, 'b' => true, 'c' => true]);
        $lower = $this->roleWith(['a' => true, 'b' => true]);
        $other = $this->roleWith(['a' => true, 'x' => true]);
        $withDisabled = $this->roleWith(['a' => true, 'b' => false]);

        self::assertTrue($this->rolePermissions->isUp($higher, $higher));
        self::assertTrue($this->rolePermissions->isUp($higher, $lower));
        self::assertFalse($this->rolePermissions->isUp($lower, $higher));
        self::assertFalse($this->rolePermissions->isUp($higher, $other));
        self::assertTrue($this->rolePermissions->isUp($lower, $withDisabled));
    }

    /**
     * @param array<string, bool> $permissions
     */
    private function roleWith(array $permissions): Role
    {
        $role = new Role();
        $role->setPermissions($permissions);

        return $role;
    }
}
