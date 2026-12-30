<?php

namespace App\Repository\Filter\ApiToken;

use App\Repository\Filter\AbstractFilter;
use App\Repository\Filter\ComparisonOperator;
use Doctrine\ORM\QueryBuilder;

/** Restricts results to the given API token hash. */
class TokenHashFilter extends AbstractFilter
{
    public function __construct(
        private readonly string $tokenHash,
        private readonly ComparisonOperator $operator = ComparisonOperator::EQ,
    ) {
        $this->assertOperator($this->operator, $this->allowedStringOperators());
    }

    public function apply(QueryBuilder $qb): void
    {
        $alias = $this->getRootAlias($qb);
        $this->applyComparison($qb, "$alias.tokenHash", 'tokenHash', $this->tokenHash, $this->operator);
    }
}
