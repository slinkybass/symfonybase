<?php

namespace App\Repository\Filter\EmailTemplate;

use App\Repository\Filter\AbstractFilter;
use App\Repository\Filter\ComparisonOperator;
use Doctrine\ORM\QueryBuilder;

/** Restricts results to layout or non-layout rows. */
class IsLayoutFilter extends AbstractFilter
{
    public function __construct(
        private readonly bool $isLayout,
        private readonly ComparisonOperator $operator = ComparisonOperator::EQ,
    ) {
        $this->assertOperator($this->operator, $this->allowedBooleanOperators());
    }

    public function apply(QueryBuilder $qb): void
    {
        $alias = $this->getRootAlias($qb);
        $this->applyComparison($qb, "$alias.isLayout", 'isLayout', $this->isLayout, $this->operator);
    }
}
