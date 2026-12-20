<?php

namespace App\Tests\Functional\Admin;

use App\Tests\Support\DatabaseTestTrait;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ContactLinkIndexTest extends WebTestCase
{
    use DatabaseTestTrait;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->resetDatabase();
    }

    public function testUserIndexRendersCompactEmailContactLink(): void
    {
        $admin = $this->factory()->user($this->factory()->adminRole(), 'admin-contact@example.test');
        $listed = $this->factory()->user($this->factory()->role(), 'listed-user@example.test');
        $this->factory()->config(enablePublic: true);

        $this->client->loginUser($admin);
        $this->client->request('GET', '/admin/en/user');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('td.contact-link-column .contact-link');
        self::assertSelectorExists('[data-copy-value="listed-user@example.test"]');
        self::assertSelectorExists('a[href="mailto:listed-user%40example.test"]');
        self::assertNotNull($listed->getId());
    }

    public function testUserDetailKeepsAMailtoLink(): void
    {
        $admin = $this->factory()->user($this->factory()->adminRole(), 'admin-contact@example.test');
        $listed = $this->factory()->user($this->factory()->role(), 'listed-user@example.test');
        $this->factory()->config(enablePublic: true);

        $this->client->loginUser($admin);
        $this->client->request('GET', '/admin/en/user/'.$listed->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('a[href="mailto:listed-user@example.test"], a[href="mailto:listed-user%40example.test"]');
        self::assertSelectorNotExists('.contact-link');
    }
}
