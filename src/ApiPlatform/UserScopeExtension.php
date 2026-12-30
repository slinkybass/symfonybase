<?php

namespace App\ApiPlatform;

use ApiPlatform\Doctrine\Orm\Extension\QueryCollectionExtensionInterface;
use ApiPlatform\Doctrine\Orm\Extension\QueryItemExtensionInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\Operation;
use App\Entity\User;
use App\Repository\Filter\User\IsAdminFilter;
use App\Service\ConfigService;
use Doctrine\ORM\QueryBuilder;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Splits `User` reads like EasyAdmin: `/api/users` (non-admin) and `/api/admins`.
 *
 * `/api/users` is denied when `enablePublic` is off.
 */
final readonly class UserScopeExtension implements QueryCollectionExtensionInterface, QueryItemExtensionInterface
{
    public function __construct(
        private ConfigService $configService,
    ) {
    }

    public function applyToCollection(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, ?Operation $operation = null, array $context = []): void
    {
        $this->restrict($queryBuilder, $resourceClass, $operation);
    }

    public function applyToItem(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, array $identifiers, ?Operation $operation = null, array $context = []): void
    {
        $this->restrict($queryBuilder, $resourceClass, $operation);
    }

    private function restrict(QueryBuilder $queryBuilder, string $resourceClass, ?Operation $operation): void
    {
        if (User::class !== $resourceClass) {
            return;
        }

        $adminResource = 'Admin' === ($operation?->getShortName() ?? 'User');
        if (!$adminResource && !$this->configService->get()->enablePublic) {
            throw new AccessDeniedHttpException();
        }

        (new IsAdminFilter($adminResource))->apply($queryBuilder);
    }
}
