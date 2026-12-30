<?php

namespace App\Service;

use App\Entity\ApiToken;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Mints persistent API tokens: stores a SHA-256 hash and returns the plaintext secret once.
 */
final readonly class ApiTokenService
{
    public const SECRET_BYTES = 32;

    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    /**
     * Creates and persists a token for `$user`. The returned `plainToken` is shown once and never stored.
     *
     * @return array{token: ApiToken, plainToken: string}
     */
    public function issue(User $user, string $name, ?\DateTimeInterface $expiresAt = null): array
    {
        $apiToken = new ApiToken();
        $apiToken->setUser($user);
        $apiToken->setName($name);
        $apiToken->setExpiresAt($expiresAt);

        $plainToken = $this->assignSecret($apiToken);

        $this->em->persist($apiToken);
        $this->em->flush();

        return ['token' => $apiToken, 'plainToken' => $plainToken];
    }

    /**
     * Fills the hash on an unsaved token (EasyAdmin NEW). Does not persist.
     */
    public function assignSecret(ApiToken $apiToken): string
    {
        $plainToken = bin2hex(random_bytes(self::SECRET_BYTES));
        $apiToken->setTokenHash($this->hash($plainToken));

        return $plainToken;
    }

    public function hash(string $plainToken): string
    {
        return hash('sha256', $plainToken);
    }

    public function matches(ApiToken $apiToken, string $plainToken): bool
    {
        $hash = $apiToken->getTokenHash();

        return \is_string($hash) && hash_equals($hash, $this->hash($plainToken));
    }
}
