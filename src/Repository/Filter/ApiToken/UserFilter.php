<?php

namespace App\Repository\Filter\ApiToken;

use App\Entity\User;
use App\Repository\Filter\AbstractFilter;
use App\Repository\Filter\ComparisonOperator;
use Doctrine\ORM\QueryBuilder;

/** Restricts results to API tokens owned by the given user. */
class UserFilter extends AbstractFilter
{
    public function __construct(
        private readonly User $user,
        private readonly ComparisonOperator $operator = ComparisonOperator::EQ,
    ) {
        $this->assertOperator($this->operator, $this->allowedBooleanOperators());
    }

    public function apply(QueryBuilder $qb): void
    {
        $alias = $this->getRootAlias($qb);
        $this->applyComparison($qb, "$alias.user", 'apiTokenUser', $this->user, $this->operator);
    }
}
