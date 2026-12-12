<?php

namespace App\Tests\Functional\Auth;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Tests\Support\DatabaseTestTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use SymfonyCasts\Bundle\VerifyEmail\VerifyEmailHelperInterface;

final class AuthFlowTest extends WebTestCase
{
    use DatabaseTestTrait;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->resetDatabase();
    }

    public function testLoginSucceedsWithValidCredentials(): void
    {
        $role = $this->factory()->role();
        $this->factory()->user($role, 'login@example.test', 'password123');
        $this->factory()->config(enablePublic: true);

        $this->client->request('GET', '/login');
        self::assertResponseIsSuccessful();

        $this->submitFormValues($this->client, [
            '_username' => 'login@example.test',
            '_password' => 'password123',
        ]);

        self::assertResponseRedirects();
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
    }

    public function testLoginFailsWithBadPassword(): void
    {
        $role = $this->factory()->role();
        $this->factory()->user($role, 'login@example.test', 'password123');
        $this->factory()->config(enablePublic: true);

        $this->client->request('GET', '/login');
        $this->submitFormValues($this->client, [
            '_username' => 'login@example.test',
            '_password' => 'wrong-password',
        ]);

        self::assertResponseRedirects('/login');
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertNull($this->client->getContainer()->get('security.token_storage')->getToken()?->getUser());
    }

    public function testRegisterRedirectsWhenDisabled(): void
    {
        $this->factory()->config(enableRegister: false);

        $this->client->request('GET', '/register');

        self::assertResponseRedirects('/login');
    }

    public function testRegisterCreatesUnverifiedUserWhenConfigured(): void
    {
        $defaultRole = $this->factory()->role('Registered');
        $this->factory()->config(enablePublic: true, enableRegister: true, roleDefaultRegister: $defaultRole);

        $this->client->request('GET', '/register');
        self::assertResponseIsSuccessful();

        $this->submitFormValues($this->client, [
            'registration_form[name]' => 'Ada',
            'registration_form[lastname]' => 'Lovelace',
            'registration_form[email]' => 'ada@example.test',
            'registration_form[plainPassword][first]' => 'password123',
            'registration_form[plainPassword][second]' => 'password123',
            'registration_form[acceptTerms]' => '1',
        ]);

        self::assertResponseRedirects();

        /** @var UserRepository $users */
        $users = static::getContainer()->get(UserRepository::class);
        $user = $users->findOneBy(['email' => 'ada@example.test']);
        self::assertInstanceOf(User::class, $user);
        self::assertFalse($user->isVerified());
        self::assertSame($defaultRole->getId(), $user->getRole()?->getId());
    }

    public function testRegisterFailsWithoutDefaultRole(): void
    {
        $this->factory()->config(enablePublic: true, enableRegister: true, roleDefaultRegister: null);

        $this->client->request('GET', '/register');
        $this->submitFormValues($this->client, [
            'registration_form[name]' => 'No',
            'registration_form[email]' => 'norole@example.test',
            'registration_form[plainPassword][first]' => 'password123',
            'registration_form[plainPassword][second]' => 'password123',
            'registration_form[acceptTerms]' => '1',
        ]);

        self::assertResponseRedirects('/register');

        /** @var UserRepository $users */
        $users = static::getContainer()->get(UserRepository::class);
        self::assertNull($users->findOneBy(['email' => 'norole@example.test']));
    }

    public function testVerifyMarksUserVerified(): void
    {
        $role = $this->factory()->role();
        $user = $this->factory()->user($role, 'verify@example.test', verified: false);
        $this->factory()->config(enablePublic: true, enableRegister: true);

        /** @var VerifyEmailHelperInterface $helper */
        $helper = static::getContainer()->get(VerifyEmailHelperInterface::class);
        $signature = $helper->generateSignature(
            'verify',
            (string) $user->getId(),
            (string) $user->getEmail(),
            ['id' => $user->getId()],
        );

        $this->client->request('GET', $signature->getSignedUrl());

        self::assertResponseRedirects('/login');
        static::getContainer()->get('doctrine')->getManager()->clear();
        $reloaded = static::getContainer()->get(UserRepository::class)->find($user->getId());
        self::assertTrue($reloaded?->isVerified());
    }

    public function testResetPasswordRequestRedirectsWhenDisabled(): void
    {
        $this->factory()->config(enableResetPassword: false);

        $this->client->request('GET', '/reset-password-request');

        self::assertResponseRedirects('/login');
    }

    #[DataProvider('resetPasswordAntiEnumerationEmails')]
    public function testResetPasswordRequestAlwaysRedirectsToSent(string $email): void
    {
        $role = $this->factory()->role();
        $this->factory()->user($role, 'active@example.test');
        $this->factory()->user($role, 'inactive@example.test', active: false);
        $this->factory()->user($role, 'unverified@example.test', verified: false);
        $this->factory()->config(enablePublic: true, enableResetPassword: true);

        $this->client->request('GET', '/reset-password-request');
        self::assertResponseIsSuccessful();

        $this->submitFormValues($this->client, [
            'reset_password_request_form[email]' => $email,
        ]);

        self::assertResponseRedirects('/reset-password-request/sent');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function resetPasswordAntiEnumerationEmails(): iterable
    {
        yield 'missing' => ['missing@example.test'];
        yield 'inactive' => ['inactive@example.test'];
        yield 'unverified' => ['unverified@example.test'];
    }
}
