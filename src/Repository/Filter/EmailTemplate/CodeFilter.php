<?php

namespace App\Repository\Filter\EmailTemplate;

use App\Repository\Filter\AbstractFilter;
use App\Repository\Filter\ComparisonOperator;
use Doctrine\ORM\QueryBuilder;

/** Restricts results to the given template code. */
class CodeFilter extends AbstractFilter
{
    public function __construct(
        private readonly string $code,
        private readonly ComparisonOperator $operator = ComparisonOperator::EQ,
    ) {
        $this->assertOperator($this->operator, $this->allowedStringOperators());
    }

    public function apply(QueryBuilder $qb): void
    {
        $alias = $this->getRootAlias($qb);
        $this->applyComparison($qb, "$alias.code", 'code', $this->code, $this->operator);
    }
}
