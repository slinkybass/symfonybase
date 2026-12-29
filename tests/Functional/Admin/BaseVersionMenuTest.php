<?php

namespace App\Tests\Functional\Admin;

use App\Tests\Support\DatabaseTestTrait;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class BaseVersionMenuTest extends WebTestCase
{
    use DatabaseTestTrait;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->resetDatabase();
    }

    public function testAdminMenuShowsBaseVersion(): void
    {
        $admin = $this->factory()->user($this->factory()->adminRole(), 'admin-version@example.test');
        $this->factory()->config(enablePublic: true);
        $version = trim((string) file_get_contents(dirname(__DIR__, 3).'/VERSION'));

        self::assertNotSame('', $version);

        $this->client->loginUser($admin);
        $this->client->request('GET', '/admin/en');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.sidebar-base-version', 'Base '.$version);
    }
}
