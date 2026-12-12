<?php

namespace App\Tests\Functional\Admin;

use App\Security\Permission;
use App\Service\RolePermissions;
use App\Tests\Support\DatabaseTestTrait;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class CrudPermissionSmokeTest extends WebTestCase
{
    use DatabaseTestTrait;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->resetDatabase();
    }

    public function testEmailTemplateIndexDeniedWithoutCrudPermission(): void
    {
        $rolePermissions = static::getContainer()->get(RolePermissions::class);
        $keys = array_values(array_filter(
            $rolePermissions->getPermissions(),
            static fn (string $key) => $key !== Permission::crud('emailTemplate')
                && !str_starts_with($key, Permission::crud('emailTemplate').'_'),
        ));
        $role = $this->factory()->adminRole('Limited Admin', $keys);
        $user = $this->factory()->user($role, 'admin-denied@example.test');
        $this->factory()->config(enablePublic: true);

        $this->client->loginUser($user);
        $this->client->request('GET', '/admin/en/email-template');

        self::assertResponseStatusCodeSame(403);
    }

    public function testEmailTemplateIndexAllowedWithCrudPermission(): void
    {
        $role = $this->factory()->adminRole();
        $user = $this->factory()->user($role, 'admin-ok@example.test');
        $this->factory()->config(enablePublic: true);

        $this->client->loginUser($user);
        $this->client->request('GET', '/admin/en/email-template');

        self::assertResponseIsSuccessful();
    }
}
