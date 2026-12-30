<?php

namespace App\Tests\Functional\Api;

use App\Entity\ApiToken;
use App\Security\Permission;
use App\Service\ApiTokenService;
use App\Service\RolePermissions;
use App\Tests\Fixtures\Entity\ApiOrphanItem;
use App\Tests\Fixtures\Entity\ApiTestItem;
use App\Tests\Support\DatabaseTestTrait;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Routing\RouterInterface;

final class ApiAccessTest extends WebTestCase
{
    use DatabaseTestTrait;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->resetDatabase();
    }

    public function testApiReturnsJsonNotFoundWhenDisabled(): void
    {
        $this->factory()->config(enablePublic: true, enableApi: false);

        $this->client->request('GET', '/api');

        self::assertResponseStatusCodeSame(404);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
        self::assertJsonStringEqualsJsonString('{"title":"Not Found","status":404}', (string) $this->client->getResponse()->getContent());

        $this->client->request('GET', '/api/docs');
        self::assertResponseStatusCodeSame(404);

        $this->client->request('GET', '/login');
        self::assertResponseIsSuccessful();
    }

    public function testMissingTokenIsUnauthorizedWhenApiEnabled(): void
    {
        $this->factory()->config(enableApi: true);

        $this->client->request('GET', '/api/api_test_items', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(401);
    }

    public function testAdminSessionDoesNotAuthenticateApi(): void
    {
        $admin = $this->factory()->user($this->factory()->adminRole(), 'admin-api@example.test');
        $this->factory()->config(enablePublic: true, enableApi: true);

        $this->client->loginUser($admin);
        $this->client->request('GET', '/admin');
        $this->client->request('GET', '/api/api_test_items', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(401);
    }

    public function testMintTokenAndListFixtureResource(): void
    {
        $role = $this->factory()->adminRole();
        $user = $this->factory()->user($role, 'mint@example.test', 'password123');
        $this->factory()->config(enableApi: true);
        $this->persistItem('Alpha', 'hidden');

        $this->client->request(
            'POST',
            '/api/auth/token',
            server: ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'],
            content: json_encode(['email' => 'mint@example.test', 'password' => 'password123', 'name' => 'SPA'], \JSON_THROW_ON_ERROR),
        );

        self::assertResponseStatusCodeSame(201);
        $payload = json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($payload);
        self::assertArrayHasKey('token', $payload);
        self::assertSame('SPA', $payload['name']);

        $this->client->request('GET', $this->collectionPath(ApiTestItem::class), server: [
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer '.$payload['token'],
        ]);

        self::assertResponseIsSuccessful();
        $body = json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($body);
        $encoded = json_encode($body, \JSON_THROW_ON_ERROR);
        self::assertStringContainsString('Alpha', $encoded);
        self::assertStringNotContainsString('hidden', $encoded);
        self::assertStringNotContainsString('secret', $encoded);
        $request = $this->client->getRequest();
        self::assertFalse($request->hasSession(true) && $request->getSession()->isStarted());
    }

    public function testInvalidBearerIsUnauthorized(): void
    {
        $this->factory()->config(enableApi: true);

        $this->client->request('GET', '/api/api_test_items', server: [
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer '.str_repeat('ab', 32),
        ]);

        self::assertResponseStatusCodeSame(401);
    }

    public function testMintRejectsInactiveUser(): void
    {
        $role = $this->factory()->role();
        $this->factory()->user($role, 'off@example.test', 'password123', active: false);
        $this->factory()->config(enableApi: true);

        $this->client->request(
            'POST',
            '/api/auth/token',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode(['email' => 'off@example.test', 'password' => 'password123'], \JSON_THROW_ON_ERROR),
        );

        self::assertResponseStatusCodeSame(401);
    }

    public function testMintIsRateLimited(): void
    {
        $this->factory()->config(enableApi: true);
        static::getContainer()->get('cache.rate_limiter')->clear();
        $body = json_encode(['email' => 'flood@example.test', 'password' => 'nope'], \JSON_THROW_ON_ERROR);

        for ($i = 0; $i < 5; ++$i) {
            $this->client->request('POST', '/api/auth/token', server: ['CONTENT_TYPE' => 'application/json'], content: $body);
            self::assertResponseStatusCodeSame(401);
        }

        $this->client->request('POST', '/api/auth/token', server: ['CONTENT_TYPE' => 'application/json'], content: $body);
        self::assertResponseStatusCodeSame(429);
    }

    public function testCollectionForbiddenWithoutCrudPermission(): void
    {
        $role = $this->factory()->role('Reader', false, []);
        $user = $this->factory()->user($role, 'noperm@example.test');
        $this->factory()->config(enableApi: true);
        $token = $this->issueToken($user);

        $this->client->request('GET', $this->collectionPath(ApiTestItem::class), server: [
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer '.$token,
        ]);

        self::assertResponseStatusCodeSame(403);
    }

    public function testItemForbiddenWithoutDetailPermission(): void
    {
        $role = $this->factory()->role('Lister', false, [
            'crud_apiTestItem' => true,
        ]);
        $user = $this->factory()->user($role, 'list-only@example.test');
        $this->factory()->config(enableApi: true);
        $item = $this->persistItem('Beta', null);
        $token = $this->issueToken($user);

        $this->client->request('GET', $this->collectionPath(ApiTestItem::class), server: [
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer '.$token,
        ]);
        self::assertResponseIsSuccessful();

        $this->client->request('GET', $this->collectionPath(ApiTestItem::class).'/'.$item->getId(), server: [
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer '.$token,
        ]);
        self::assertResponseStatusCodeSame(403);
    }

    public function testOrphanResourceIsDenied(): void
    {
        $user = $this->factory()->user($this->factory()->adminRole(), 'orphan@example.test');
        $this->factory()->config(enableApi: true);
        $token = $this->issueToken($user);

        $this->client->request('GET', $this->collectionPath(ApiOrphanItem::class), server: [
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer '.$token,
        ]);

        self::assertResponseStatusCodeSame(403);
    }

    public function testRevokedTokenIsUnauthorized(): void
    {
        $user = $this->factory()->user($this->factory()->adminRole(), 'revoked@example.test');
        $this->factory()->config(enableApi: true);
        $issued = static::getContainer()->get(ApiTokenService::class)->issue($user, 'Old');
        $issued['token']->setRevokedAt(new \DateTimeImmutable());
        static::getContainer()->get('doctrine')->getManager()->flush();

        $this->client->request('GET', '/api/api_test_items', server: [
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer '.$issued['plainToken'],
        ]);

        self::assertResponseStatusCodeSame(401);
    }

    public function testDocsArePublicWhenApiEnabled(): void
    {
        $config = $this->factory()->config(enableApi: true);

        $this->client->request('GET', '/api/docs', server: [
            'HTTP_ACCEPT' => 'text/html',
        ]);

        self::assertResponseIsSuccessful();
        $html = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('css/base/api-docs', $html);
        self::assertStringContainsString('rel="shortcut icon"', $html);
        self::assertStringContainsString('navbar-brand', $html);
        self::assertStringContainsString('footer-transparent', $html);
        self::assertStringNotContainsString('logo-header.svg', $html);
        self::assertStringNotContainsString('API Platform', $html);
        self::assertStringNotContainsString('nav-link-title', $html);
        self::assertStringNotContainsString('btn-ghost-primary', $html);

        $config->setEnablePublic(true);
        static::getContainer()->get('doctrine')->getManager()->flush();
        $this->client->request('GET', '/api/docs', server: [
            'HTTP_ACCEPT' => 'text/html',
        ]);
        $html = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('nav-link-title', $html);
        self::assertStringContainsString('btn-ghost-primary', $html);

        $admin = $this->factory()->user($this->factory()->adminRole(), 'admin-docs@example.test');
        $this->client->loginUser($admin);
        $this->client->request('GET', '/api/docs', server: [
            'HTTP_ACCEPT' => 'text/html',
        ]);
        $html = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('navbar-brand', $html);
        self::assertStringNotContainsString('nav-link-title', $html);
        self::assertStringNotContainsString('btn-ghost-primary', $html);
    }

    public function testDocsTitleFollowsAppName(): void
    {
        $config = $this->factory()->config(enableApi: true);
        $config->setAppName('Kit');
        static::getContainer()->get('doctrine')->getManager()->flush();

        $this->client->request('GET', '/api/docs', server: [
            'HTTP_ACCEPT' => 'application/vnd.openapi+json',
        ]);

        self::assertResponseIsSuccessful();
        $payload = json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($payload);
        self::assertSame('API Kit', $payload['info']['title'] ?? null);
        self::assertSame('bearer', $payload['components']['securitySchemes']['Bearer']['scheme'] ?? null);
    }

    public function testAdminTokenCrudSmoke(): void
    {
        $admin = $this->factory()->user($this->factory()->adminRole(), 'admin-token@example.test');
        $this->factory()->config(enablePublic: true, enableApi: true);

        $this->client->loginUser($admin);
        $this->client->request('GET', '/admin/en/api-token');

        self::assertResponseIsSuccessful();
    }

    public function testAdminRevokesThenDeletesApiToken(): void
    {
        $admin = $this->factory()->user($this->factory()->adminRole(), 'admin-revoke@example.test');
        $this->factory()->config(enablePublic: true, enableApi: true);
        $issued = static::getContainer()->get(ApiTokenService::class)->issue($admin, 'Revoke me');
        $token = $issued['token'];
        $id = $token->getId();
        self::assertNotNull($id);

        $this->client->loginUser($admin);
        $crawler = $this->client->request('GET', '/admin/en/api-token');
        self::assertResponseIsSuccessful();
        $indexHtml = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('/api-token/'.$id.'/revoke', $indexHtml);
        $hash = $token->getTokenHash();
        self::assertNotNull($hash);
        self::assertStringContainsString($token->getTokenHashPreview(), $indexHtml);
        self::assertStringNotContainsString($hash, $indexHtml);
        $csrf = $crawler->filter('#action-confirmation-form input[name="token"]')->attr('value');
        self::assertNotEmpty($csrf);

        $this->client->request('GET', '/admin/en/api-token/'.$id.'/revoke');
        self::assertResponseStatusCodeSame(405);

        $this->client->request('POST', '/admin/en/api-token/'.$id.'/delete', [
            'token' => $csrf,
        ]);
        self::assertResponseStatusCodeSame(403);
        static::getContainer()->get('doctrine')->getManager()->clear();
        $active = static::getContainer()->get('doctrine')->getManager()->find($token::class, $id);
        self::assertNotNull($active);
        self::assertFalse($active->isRevoked());

        $this->client->request('POST', '/admin/en/api-token/'.$id.'/revoke', [
            'token' => $csrf,
        ]);
        self::assertResponseRedirects();
        static::getContainer()->get('doctrine')->getManager()->clear();
        $revoked = static::getContainer()->get('doctrine')->getManager()->find($token::class, $id);
        self::assertNotNull($revoked);
        self::assertTrue($revoked->isRevoked());

        $this->client->request('GET', '/api/api_test_items', server: [
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer '.$issued['plainToken'],
        ]);
        self::assertResponseStatusCodeSame(401);

        $this->client->request('POST', '/admin/en/api-token/'.$id.'/delete', [
            'token' => $csrf,
        ]);
        self::assertResponseRedirects();
        static::getContainer()->get('doctrine')->getManager()->clear();
        self::assertNull(static::getContainer()->get('doctrine')->getManager()->find($token::class, $id));
    }

    public function testAdminWithoutApiTokenPermissionIsDenied(): void
    {
        $rolePermissions = static::getContainer()->get(RolePermissions::class);
        $keys = array_values(array_filter(
            $rolePermissions->getPermissions(),
            static fn (string $key) => $key !== 'crud_apiToken' && !str_starts_with($key, 'crud_apiToken_'),
        ));
        $role = $this->factory()->adminRole('Limited', $keys);
        $user = $this->factory()->user($role, 'admin-no-token@example.test');
        $this->factory()->config(enablePublic: true);

        $this->client->loginUser($user);
        $this->client->request('GET', '/admin/en/api-token');

        self::assertResponseStatusCodeSame(403);
    }

    public function testOwnApiTokenScopeHidesOtherUsersTokens(): void
    {
        $rolePermissions = static::getContainer()->get(RolePermissions::class);
        $keys = array_values(array_filter(
            $rolePermissions->getPermissions(),
            static fn (string $key) => $key !== Permission::crudAction('apiToken', Permission::ACTION_ALL_USERS),
        ));
        $owner = $this->factory()->user($this->factory()->adminRole('Own tokens', $keys), 'own-token@example.test');
        $other = $this->factory()->user($this->factory()->adminRole('All tokens'), 'other-token@example.test');
        $this->factory()->config(enablePublic: true, enableApi: true);

        $tokenService = static::getContainer()->get(ApiTokenService::class);
        $tokenService->issue($owner, 'Mine');
        $theirs = $tokenService->issue($other, 'Theirs');

        $this->client->loginUser($owner);
        $crawler = $this->client->request('GET', '/admin/en/api-token');
        self::assertResponseIsSuccessful();
        $html = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('Mine', $html);
        self::assertStringNotContainsString('Theirs', $html);

        $this->client->request('GET', '/admin/en/api-token/'.$theirs['token']->getId());
        self::assertResponseStatusCodeSame(403);

        $csrf = $crawler->filter('#action-confirmation-form input[name="token"]')->attr('value');
        $this->client->request('POST', '/admin/en/api-token/'.$theirs['token']->getId().'/revoke', [
            'token' => $csrf,
        ]);
        self::assertResponseStatusCodeSame(403);
    }

    public function testOwnApiTokenScopeCreatesTokenForCurrentUser(): void
    {
        $rolePermissions = static::getContainer()->get(RolePermissions::class);
        $keys = array_values(array_filter(
            $rolePermissions->getPermissions(),
            static fn (string $key) => $key !== Permission::crudAction('apiToken', Permission::ACTION_ALL_USERS),
        ));
        $owner = $this->factory()->user($this->factory()->adminRole('Own tokens', $keys), 'own-create@example.test');
        $this->factory()->config(enablePublic: true, enableApi: true);

        $this->client->loginUser($owner);
        $crawler = $this->client->request('GET', '/admin/en/api-token/new');
        self::assertResponseIsSuccessful();
        $this->client->submit($crawler->selectButton('Save')->form([
            'ApiToken' => [
                'name' => 'Own create',
            ],
        ]));

        self::assertResponseRedirects();
        $em = static::getContainer()->get('doctrine')->getManager();
        $token = $em->getRepository(ApiToken::class)->findOneBy(['name' => 'Own create']);
        self::assertInstanceOf(ApiToken::class, $token);
        self::assertSame($owner->getId(), $token->getUser()?->getId());
    }

    private function persistItem(string $name, ?string $secret): ApiTestItem
    {
        $item = new ApiTestItem();
        $item->setName($name);
        $item->setSecret($secret);
        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get('doctrine')->getManager();
        $em->persist($item);
        $em->flush();

        return $item;
    }

    private function issueToken(\App\Entity\User $user): string
    {
        return static::getContainer()->get(ApiTokenService::class)->issue($user, 'Test')['plainToken'];
    }

    private function collectionPath(string $resourceClass): string
    {
        /** @var RouterInterface $router */
        $router = static::getContainer()->get('router');
        foreach ($router->getRouteCollection() as $route) {
            if ($route->getDefault('_api_resource_class') === $resourceClass
                && \in_array('GET', $route->getMethods(), true)
                && !str_contains($route->getPath(), '{id}')
            ) {
                return str_replace('.{_format}', '', $route->getPath());
            }
        }

        self::fail('No collection route for '.$resourceClass);
    }
}
