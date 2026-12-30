<?php

namespace App\Tests\Functional\Api;

use App\Entity\Config;
use App\Entity\User;
use App\Service\ApiTokenService;
use App\Tests\Support\DatabaseTestTrait;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class PlatformResourceTest extends WebTestCase
{
    use DatabaseTestTrait;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->resetDatabase();
    }

    public function testAdminCanReadConfigAndUsersWithoutSecrets(): void
    {
        $role = $this->factory()->adminRole();
        $admin = $this->factory()->user($role, 'platform-admin@example.test');
        $this->factory()->config(enableApi: true);
        $token = $this->issueToken($admin);

        $this->client->request('GET', '/api/config', server: $this->auth($token));
        self::assertResponseIsSuccessful();
        $config = json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($config);
        self::assertTrue($config['enableApi'] ?? false);
        self::assertArrayNotHasKey('appName', $config);

        $this->client->request('GET', '/api/settings', server: $this->auth($token));
        self::assertResponseIsSuccessful();
        $settings = json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($settings);
        self::assertArrayHasKey('appName', $settings);
        self::assertArrayNotHasKey('enableApi', $settings);

        $this->client->request('GET', '/api/admins', server: $this->auth($token));
        self::assertResponseIsSuccessful();
        $users = json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($users);
        $encoded = json_encode($users, \JSON_THROW_ON_ERROR);
        self::assertStringContainsString('platform-admin@example.test', $encoded);
        self::assertStringContainsString('"email"', $encoded);
        self::assertStringNotContainsString('password', $encoded);
        self::assertStringNotContainsString((string) $admin->getPassword(), $encoded);

        $this->client->request('GET', '/api/users', server: $this->auth($token));
        self::assertResponseStatusCodeSame(403);
    }

    public function testUsersAreReadOnly(): void
    {
        $admin = $this->factory()->user($this->factory()->adminRole(), 'users-ro@example.test');
        $this->factory()->config(enableApi: true);
        $token = $this->issueToken($admin);

        $this->client->request('POST', '/api/users', server: $this->jsonAuth($token), content: json_encode([
            'email' => 'created@example.test',
            'name' => 'Created',
        ], \JSON_THROW_ON_ERROR));
        self::assertResponseStatusCodeSame(405);

        $this->client->request('PATCH', '/api/users/'.$admin->getId(), server: $this->auth($token) + [
            'CONTENT_TYPE' => 'application/merge-patch+json',
        ], content: json_encode(['name' => 'Nope'], \JSON_THROW_ON_ERROR));
        self::assertResponseStatusCodeSame(405);

        $this->client->request('DELETE', '/api/users/'.$admin->getId(), server: $this->auth($token));
        self::assertResponseStatusCodeSame(405);

        $this->client->request('POST', '/api/admins', server: $this->jsonAuth($token), content: json_encode([
            'email' => 'created-admin@example.test',
            'name' => 'Created',
        ], \JSON_THROW_ON_ERROR));
        self::assertResponseStatusCodeSame(405);
    }

    public function testUserListRespectsPublicAndAdminPermissions(): void
    {
        $publicRole = $this->factory()->role('Public', false, [
            'crud_user' => true,
            'crud_user_detail' => true,
        ]);
        $staffRole = $this->factory()->adminRole('Staff users', ['crud_user', 'crud_user_detail']);
        $adminRole = $this->factory()->adminRole('Staff admins', ['crud_admin', 'crud_admin_detail']);
        $publicUser = $this->factory()->user($publicRole, 'public-scope@example.test');
        $staff = $this->factory()->user($staffRole, 'staff-scope@example.test');
        $adminViewer = $this->factory()->user($adminRole, 'admin-scope@example.test');
        $this->factory()->config(enablePublic: true, enableApi: true);
        $staffToken = $this->issueToken($staff);
        $adminToken = $this->issueToken($adminViewer);

        $this->client->request('GET', '/api/users', server: $this->auth($staffToken));
        self::assertResponseIsSuccessful();
        $staffList = json_encode(json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR), \JSON_THROW_ON_ERROR);
        self::assertStringContainsString('public-scope@example.test', $staffList);
        self::assertStringNotContainsString('admin-scope@example.test', $staffList);

        $this->client->request('GET', '/api/admins', server: $this->auth($staffToken));
        self::assertResponseStatusCodeSame(403);

        $this->client->request('GET', '/api/users/'.$adminViewer->getId(), server: $this->auth($staffToken));
        self::assertResponseStatusCodeSame(404);

        $this->client->request('GET', '/api/admins', server: $this->auth($adminToken));
        self::assertResponseIsSuccessful();
        $adminList = json_encode(json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR), \JSON_THROW_ON_ERROR);
        self::assertStringContainsString('admin-scope@example.test', $adminList);
        self::assertStringNotContainsString('public-scope@example.test', $adminList);

        $this->client->request('GET', '/api/users', server: $this->auth($adminToken));
        self::assertResponseStatusCodeSame(403);

        $this->client->request('GET', '/api/admins/'.$publicUser->getId(), server: $this->auth($adminToken));
        self::assertResponseStatusCodeSame(404);
    }

    public function testPatchSettingsUpdatesAppName(): void
    {
        $admin = $this->factory()->user($this->factory()->adminRole(), 'settings-writer@example.test');
        $this->factory()->config(enableApi: true);
        $token = $this->issueToken($admin);

        $this->client->request('PATCH', '/api/settings', server: [
            'CONTENT_TYPE' => 'application/merge-patch+json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer '.$token,
        ], content: json_encode(['appName' => 'From API', 'enablePublic' => true], \JSON_THROW_ON_ERROR));

        self::assertResponseIsSuccessful();
        $payload = json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame('From API', $payload['appName'] ?? null);

        $em = static::getContainer()->get('doctrine')->getManager();
        $em->clear();
        $config = $em->getRepository(Config::class)->findOneBy([]);
        self::assertInstanceOf(Config::class, $config);
        self::assertSame('From API', $config->getAppName());
        self::assertFalse($config->isEnablePublic());
    }

    public function testPatchConfigUpdatesEnablePublic(): void
    {
        $admin = $this->factory()->user($this->factory()->adminRole(), 'config-writer@example.test');
        $this->factory()->config(enableApi: true);
        $token = $this->issueToken($admin);

        $this->client->request('PATCH', '/api/config', server: [
            'CONTENT_TYPE' => 'application/merge-patch+json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer '.$token,
        ], content: json_encode(['enablePublic' => true, 'appName' => 'Nope'], \JSON_THROW_ON_ERROR));

        self::assertResponseIsSuccessful();
        $payload = json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertTrue($payload['enablePublic'] ?? false);

        $em = static::getContainer()->get('doctrine')->getManager();
        $em->clear();
        $config = $em->getRepository(Config::class)->findOneBy([]);
        self::assertInstanceOf(Config::class, $config);
        self::assertTrue($config->isEnablePublic());
        self::assertNotSame('Nope', $config->getAppName());
    }

    public function testConfigAndSettingsPermissionsAreSeparate(): void
    {
        $settingsRole = $this->factory()->adminRole('Settings only', ['crud_settings']);
        $configRole = $this->factory()->adminRole('Config only', ['crud_config']);
        $settingsUser = $this->factory()->user($settingsRole, 'settings-only@example.test');
        $configUser = $this->factory()->user($configRole, 'config-only@example.test');
        $this->factory()->config(enableApi: true);
        $settingsToken = $this->issueToken($settingsUser);
        $configToken = $this->issueToken($configUser);

        $this->client->request('GET', '/api/settings', server: $this->auth($settingsToken));
        self::assertResponseIsSuccessful();
        $this->client->request('GET', '/api/config', server: $this->auth($settingsToken));
        self::assertResponseStatusCodeSame(403);

        $this->client->request('GET', '/api/config', server: $this->auth($configToken));
        self::assertResponseIsSuccessful();
        $this->client->request('GET', '/api/settings', server: $this->auth($configToken));
        self::assertResponseStatusCodeSame(403);
    }

    public function testApiTokensAreNotPublished(): void
    {
        $admin = $this->factory()->user($this->factory()->adminRole(), 'tokens-api@example.test');
        $this->factory()->config(enableApi: true);
        $token = $this->issueToken($admin);

        $this->client->request('GET', '/api/api_tokens', server: $this->auth($token));
        self::assertResponseStatusCodeSame(404);

        $this->client->request('POST', '/api/api_tokens', server: $this->jsonAuth($token), content: json_encode([
            'name' => 'Nope',
        ], \JSON_THROW_ON_ERROR));
        self::assertResponseStatusCodeSame(404);
    }

    public function testEmailTemplatesAreNotPublished(): void
    {
        $admin = $this->factory()->user($this->factory()->adminRole(), 'templates-api@example.test');
        $this->factory()->config(enableApi: true);
        $token = $this->issueToken($admin);

        $this->client->request('GET', '/api/email_templates', server: $this->auth($token));
        self::assertResponseStatusCodeSame(404);

        $this->client->request('POST', '/api/email_templates', server: $this->jsonAuth($token), content: json_encode([
            'code' => 'nope',
            'locale' => 'es',
            'subject' => 'Nope',
        ], \JSON_THROW_ON_ERROR));
        self::assertResponseStatusCodeSame(404);
    }

    public function testRolesAreReadOnly(): void
    {
        $adminRole = $this->factory()->adminRole();
        $admin = $this->factory()->user($adminRole, 'roles-api@example.test');
        $this->factory()->config(enableApi: true);
        $token = $this->issueToken($admin);

        $this->client->request('GET', '/api/roles', server: $this->auth($token));
        self::assertResponseIsSuccessful();
        $list = json_encode(json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR), \JSON_THROW_ON_ERROR);
        self::assertStringContainsString((string) $adminRole->getDisplayName(), $list);

        $this->client->request('GET', '/api/roles/'.$adminRole->getId(), server: $this->auth($token));
        self::assertResponseIsSuccessful();
        $item = json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($item);
        self::assertSame($adminRole->getId(), $item['id'] ?? null);
        self::assertArrayHasKey('permissions', $item);

        $this->client->request('POST', '/api/roles', server: $this->jsonAuth($token), content: json_encode([
            'displayName' => 'Nope',
        ], \JSON_THROW_ON_ERROR));
        self::assertResponseStatusCodeSame(405);

        $this->client->request('PATCH', '/api/roles/'.$adminRole->getId(), server: $this->auth($token) + [
            'CONTENT_TYPE' => 'application/merge-patch+json',
        ], content: json_encode(['displayName' => 'Nope'], \JSON_THROW_ON_ERROR));
        self::assertResponseStatusCodeSame(405);

        $this->client->request('DELETE', '/api/roles/'.$adminRole->getId(), server: $this->auth($token));
        self::assertResponseStatusCodeSame(405);
    }

    public function testRoleListRequiresPermission(): void
    {
        $role = $this->factory()->role('No roles', true, ['crud_user' => true, 'crud_user_detail' => true]);
        $user = $this->factory()->user($role, 'noroles@example.test');
        $this->factory()->config(enableApi: true);
        $token = $this->issueToken($user);

        $this->client->request('GET', '/api/roles', server: $this->auth($token));
        self::assertResponseStatusCodeSame(403);
    }

    /**
     * @return array<string, string>
     */
    private function auth(string $token): array
    {
        return [
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer '.$token,
        ];
    }

    /**
     * @return array<string, string>
     */
    private function jsonAuth(string $token): array
    {
        return $this->auth($token) + ['CONTENT_TYPE' => 'application/json'];
    }

    private function issueToken(User $user): string
    {
        return static::getContainer()->get(ApiTokenService::class)->issue($user, 'Test')['plainToken'];
    }
}
