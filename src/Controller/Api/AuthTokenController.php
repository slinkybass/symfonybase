<?php

namespace App\Controller\Api;

use App\Entity\User;
use App\Repository\Filter\User as UserFilter;
use App\Repository\UserRepository;
use App\Service\ApiTokenService;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Issues a persistent API token from email and password. Does not open a session.
 */
final class AuthTokenController
{
    public function __construct(
        private readonly UserRepository $userRepo,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly ApiTokenService $apiTokenService,
        #[Autowire(service: 'limiter.api_token_mint')]
        private readonly RateLimiterFactory $apiTokenMintLimiter,
    ) {
    }

    #[Route('/api/auth/token', name: 'api_auth_token', methods: ['POST'])]
    public function token(Request $request): JsonResponse
    {
        $payload = json_decode($request->getContent(), true);
        if (!\is_array($payload)) {
            return $this->unauthorized();
        }

        $email = isset($payload['email']) && \is_string($payload['email']) ? trim($payload['email']) : '';
        $password = isset($payload['password']) && \is_string($payload['password']) ? $payload['password'] : '';
        $name = isset($payload['name']) && \is_string($payload['name']) && '' !== trim($payload['name'])
            ? trim($payload['name'])
            : 'API';

        $limiter = $this->apiTokenMintLimiter->create(($request->getClientIp() ?? 'unknown').'|'.$email);
        if (!$limiter->consume()->isAccepted()) {
            return new JsonResponse(
                ['title' => 'Too Many Requests', 'status' => 429],
                JsonResponse::HTTP_TOO_MANY_REQUESTS,
                ['Content-Type' => 'application/problem+json'],
            );
        }

        if ('' === $email || '' === $password) {
            return $this->unauthorized();
        }

        $user = $this->userRepo->filterOne([
            new UserFilter\EmailFilter($email),
        ]);

        if (!$user instanceof User
            || !$user->isActive()
            || !$user->isVerified()
            || !$this->passwordHasher->isPasswordValid($user, $password)
        ) {
            return $this->unauthorized();
        }

        $issued = $this->apiTokenService->issue($user, $name);
        $expiresAt = $issued['token']->getExpiresAt();

        return new JsonResponse([
            'token' => $issued['plainToken'],
            'expiresAt' => $expiresAt?->format(\DateTimeInterface::ATOM),
            'name' => $issued['token']->getName(),
        ], JsonResponse::HTTP_CREATED);
    }

    private function unauthorized(): JsonResponse
    {
        return new JsonResponse(
            ['title' => 'Unauthorized', 'status' => 401],
            JsonResponse::HTTP_UNAUTHORIZED,
            ['Content-Type' => 'application/problem+json'],
        );
    }
}
