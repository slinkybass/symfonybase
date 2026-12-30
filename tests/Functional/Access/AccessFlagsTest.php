<?php

namespace App\Tests\Functional\Access;

use App\Tests\Support\DatabaseTestTrait;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * HTTP smoke for AccessSubscriber flags (complements unit matrix).
 */
final class AccessFlagsTest extends WebTestCase
{
    use DatabaseTestTrait;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->resetDatabase();
    }

    public function testHomeRedirectsToLoginWhenPublicDisabled(): void
    {
        $this->factory()->config(enablePublic: false);

        $this->client->request('GET', '/');

        self::assertResponseRedirects('/login');
    }

    public function testHomeOkWhenPublicEnabled(): void
    {
        $this->factory()->config(enablePublic: true);

        $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('nav-link-title', (string) $this->client->getResponse()->getContent());
    }
}
