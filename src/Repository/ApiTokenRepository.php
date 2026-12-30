<?php

namespace App\Repository;

use App\Entity\ApiToken;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<ApiToken>
 */
class ApiTokenRepository extends AbstractRepository
{
    protected static string $alias = 't';

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ApiToken::class);
    }
}
