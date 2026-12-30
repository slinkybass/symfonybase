<?php

namespace App\Security;

use App\Entity\ApiToken;
use App\Entity\User;
use App\Repository\ApiTokenRepository;
use App\Repository\Filter\ApiToken\TokenHashFilter;
use App\Service\ApiTokenService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Http\AccessToken\AccessTokenHandlerInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;

/**
 * Resolves `Authorization: Bearer` tokens to a `User` by SHA-256 hash lookup.
 *
 * Rejects unknown, revoked, expired tokens and inactive or unverified accounts.
 */
final readonly class ApiTokenHandler implements AccessTokenHandlerInterface
{
    public function __construct(
        private ApiTokenRepository $apiTokenRepository,
        private ApiTokenService $apiTokenService,
        private EntityManagerInterface $em,
    ) {
    }

    public function getUserBadgeFrom(#[\SensitiveParameter] string $accessToken): UserBadge
    {
        $apiToken = $this->findValidToken($accessToken);
        $user = $apiToken->getUser();
        if (!$user instanceof User || !$user->isActive() || !$user->isVerified()) {
            throw new BadCredentialsException('Invalid credentials.');
        }

        $apiToken->setLastUsedAt(new \DateTimeImmutable());
        $this->em->flush();

        $email = $user->getUserIdentifier();

        return new UserBadge($email);
    }

    private function findValidToken(string $accessToken): ApiToken
    {
        if ('' === $accessToken) {
            throw new BadCredentialsException('Invalid credentials.');
        }

        $apiToken = $this->apiTokenRepository->filterOne([
            new TokenHashFilter($this->apiTokenService->hash($accessToken)),
        ]);
        if (!$apiToken instanceof ApiToken
            || !$this->apiTokenService->matches($apiToken, $accessToken)
            || $apiToken->isRevoked()
            || $apiToken->isExpired()
        ) {
            throw new BadCredentialsException('Invalid credentials.');
        }

        return $apiToken;
    }
}
