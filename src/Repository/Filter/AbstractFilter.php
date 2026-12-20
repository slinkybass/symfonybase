<?php

namespace App\Repository\Filter;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Query\Expr\Join;
use Doctrine\ORM\QueryBuilder;

/**
 * Shared helpers for repository filters: idempotent joins, comparison operators, date parsing, and operator guards.
 */
abstract class AbstractFilter implements FilterInterface
{
    /**
     * Returns the root alias of the given QueryBuilder.
     */
    protected function getRootAlias(QueryBuilder $qb): string
    {
        return $qb->getRootAliases()[0];
    }

    /**
     * Adds a join with the given DQL path only if the alias is not already present with the same join type.
     *
     * @param non-empty-string $join  full DQL join path (e.g. `u.role`, `r.permissions`)
     * @param non-empty-string $alias alias assigned to the joined entity
     */
    protected function ensureJoin(
        QueryBuilder $qb,
        string $join,
        string $alias,
        string $joinType = Join::LEFT_JOIN,
    ): void {
        foreach ($qb->getDQLPart('join') as $joins) {
            foreach ($joins as $existingJoin) {
                if ($existingJoin->getAlias() !== $alias) {
                    continue;
                }

                if ($existingJoin->getJoinType() === $joinType) {
                    return;
                }

                throw new \InvalidArgumentException(sprintf('Join alias "%s" is already used with a different join type.', $alias));
            }
        }

        match ($joinType) {
            Join::INNER_JOIN => $qb->innerJoin($join, $alias),
            Join::LEFT_JOIN => $qb->leftJoin($join, $alias),
            default => throw new \InvalidArgumentException(sprintf('Unsupported join type "%s".', $joinType)),
        };
    }

    /**
     * Adds a join from the query root only if the alias is not already present with the same join type.
     *
     * @param non-empty-string $association association path from the root (e.g. `role`, `role.permissions`)
     * @param non-empty-string $alias       alias assigned to the joined entity
     */
    protected function ensureRootJoin(
        QueryBuilder $qb,
        string $association,
        string $alias,
        string $joinType = Join::LEFT_JOIN,
    ): void {
        $this->ensureJoin($qb, $this->getRootAlias($qb).'.'.$association, $alias, $joinType);
    }

    /**
     * Applies a comparison expression to the QueryBuilder.
     *
     * @param string $field     the field expression to compare
     * @param string $paramName the parameter name to bind
     * @param mixed  $value     the value to compare against (for BETWEEN, expects array{0: mixed, 1: mixed})
     */
    protected function applyComparison(
        QueryBuilder $qb,
        string $field,
        string $paramName,
        mixed $value,
        ComparisonOperator $operator = ComparisonOperator::LIKE,
    ): void {
        match ($operator) {
            ComparisonOperator::LIKE => $qb->andWhere($qb->expr()->like($field, ":$paramName"))->setParameter($paramName, '%'.$value.'%'),
            ComparisonOperator::NOT_LIKE => $qb->andWhere($qb->expr()->notLike($field, ":$paramName"))->setParameter($paramName, '%'.$value.'%'),
            ComparisonOperator::STARTS_WITH => $qb->andWhere($qb->expr()->like($field, ":$paramName"))->setParameter($paramName, $value.'%'),
            ComparisonOperator::ENDS_WITH => $qb->andWhere($qb->expr()->like($field, ":$paramName"))->setParameter($paramName, '%'.$value),
            ComparisonOperator::EQ => $qb->andWhere($qb->expr()->eq($field, ":$paramName"))->setParameter($paramName, $value),
            ComparisonOperator::NEQ => $qb->andWhere($qb->expr()->neq($field, ":$paramName"))->setParameter($paramName, $value),
            ComparisonOperator::IN => $qb->andWhere($qb->expr()->in($field, ":$paramName"))->setParameter($paramName, $value),
            ComparisonOperator::NOT_IN => $qb->andWhere($qb->expr()->notIn($field, ":$paramName"))->setParameter($paramName, $value),
            ComparisonOperator::GT => $qb->andWhere($qb->expr()->gt($field, ":$paramName"))->setParameter($paramName, $value),
            ComparisonOperator::GTE => $qb->andWhere($qb->expr()->gte($field, ":$paramName"))->setParameter($paramName, $value),
            ComparisonOperator::LT => $qb->andWhere($qb->expr()->lt($field, ":$paramName"))->setParameter($paramName, $value),
            ComparisonOperator::LTE => $qb->andWhere($qb->expr()->lte($field, ":$paramName"))->setParameter($paramName, $value),
            ComparisonOperator::BETWEEN => $qb->andWhere($qb->expr()->between($field, ":{$paramName}From", ":{$paramName}To"))->setParameter("{$paramName}From", $value[0])->setParameter("{$paramName}To", $value[1]),
            ComparisonOperator::IS_NULL => $qb->andWhere($qb->expr()->isNull($field)),
            ComparisonOperator::IS_NOT_NULL => $qb->andWhere($qb->expr()->isNotNull($field)),
        };
    }

    /**
     * One value uses EQ or NEQ. Several values use IN or NOT_IN.
     * EQ and IN are the same comparison; NEQ and NOT_IN are the same comparison.
     *
     * @param array<mixed> $values
     */
    protected function applyMultiComparison(
        QueryBuilder $qb,
        string $field,
        string $paramName,
        array $values,
        ComparisonOperator $operator = ComparisonOperator::EQ,
    ): void {
        if (\in_array($operator, $this->allowedNullOperators(), true)) {
            $this->applyComparison($qb, $field, $paramName, null, $operator);

            return;
        }

        $isNegated = \in_array($operator, [ComparisonOperator::NEQ, ComparisonOperator::NOT_IN], true);
        $isEquality = \in_array($operator, [ComparisonOperator::EQ, ComparisonOperator::IN], true);

        if (!$isNegated && !$isEquality) {
            throw new \InvalidArgumentException(sprintf('%s only accepts EQ, NEQ, IN, NOT_IN, IS_NULL or IS_NOT_NULL. Got "%s".', __METHOD__, $operator->name));
        }

        if ($values === []) {
            throw new \InvalidArgumentException(sprintf('%s requires at least one value.', __METHOD__));
        }

        $isSingle = count($values) === 1;

        $resolvedOperator = match (true) {
            $isSingle && $isNegated => ComparisonOperator::NEQ,
            $isSingle => ComparisonOperator::EQ,
            $isNegated => ComparisonOperator::NOT_IN,
            default => ComparisonOperator::IN,
        };

        $this->applyComparison($qb, $field, $paramName, $isSingle ? $values[0] : $values, $resolvedOperator);
    }

    /**
     * Validates that the given operator is among the allowed ones for this filter.
     *
     * @param ComparisonOperator[] $allowed
     *
     * @throws \InvalidArgumentException
     */
    protected function assertOperator(ComparisonOperator $operator, array $allowed): void
    {
        if (!\in_array($operator, $allowed, true)) {
            $allowedNames = implode(', ', array_map(static fn (ComparisonOperator $o) => $o->name, $allowed));

            throw new \InvalidArgumentException(sprintf('%s does not support the "%s" operator. Allowed: %s.', static::class, $operator->name, $allowedNames));
        }
    }

    /** @return ComparisonOperator[] */
    protected function allowedStringOperators(): array
    {
        return [
            ComparisonOperator::EQ,
            ComparisonOperator::NEQ,
            ComparisonOperator::LIKE,
            ComparisonOperator::NOT_LIKE,
            ComparisonOperator::STARTS_WITH,
            ComparisonOperator::ENDS_WITH,
        ];
    }

    /** @return ComparisonOperator[] */
    protected function allowedBooleanOperators(): array
    {
        return [
            ComparisonOperator::EQ,
            ComparisonOperator::NEQ,
        ];
    }

    /** @return ComparisonOperator[] */
    protected function allowedNumericOperators(): array
    {
        return [
            ComparisonOperator::EQ,
            ComparisonOperator::NEQ,
            ComparisonOperator::GT,
            ComparisonOperator::GTE,
            ComparisonOperator::LT,
            ComparisonOperator::LTE,
            ComparisonOperator::BETWEEN,
        ];
    }

    /** @return ComparisonOperator[] */
    protected function allowedCollectionOperators(): array
    {
        return [
            ComparisonOperator::IN,
            ComparisonOperator::NOT_IN,
        ];
    }

    /** @return ComparisonOperator[] */
    protected function allowedNullOperators(): array
    {
        return [
            ComparisonOperator::IS_NULL,
            ComparisonOperator::IS_NOT_NULL,
        ];
    }

    /** @return ComparisonOperator[] */
    protected function allowedDateOperators(): array
    {
        return $this->allowedNumericOperators();
    }

    /**
     * Rebinds date parameters as DATE. Doctrine infers DateTimeImmutable as datetime, which breaks DATE columns.
     *
     * Call after applyComparison() on DATE fields only; datetime columns must keep the time component.
     *
     * @param \DateTimeImmutable|\DateTimeImmutable[]|null $value
     */
    protected function bindDateImmutable(QueryBuilder $qb, string $paramName, \DateTimeImmutable|array|null $value): void
    {
        if ($value instanceof \DateTimeImmutable) {
            $qb->setParameter($paramName, $value, Types::DATE_IMMUTABLE);

            return;
        }

        if (\is_array($value)) {
            $qb->setParameter($paramName.'From', $value[0], Types::DATE_IMMUTABLE);
            $qb->setParameter($paramName.'To', $value[1], Types::DATE_IMMUTABLE);
        }
    }

    /**
     * Parses a string or returns a DateTimeInterface instance as-is.
     *
     * @throws \InvalidArgumentException if the string cannot be parsed as a valid date or datetime
     */
    protected function parseDate(\DateTimeInterface|string $date): \DateTimeImmutable
    {
        if ($date instanceof \DateTimeImmutable) {
            return $date;
        }

        if ($date instanceof \DateTime) {
            return \DateTimeImmutable::createFromMutable($date);
        }

        $formats = [
            // Date only
            'Y-m-d',
            'd/m/Y',
            'd-m-Y',
            // Date + hours:minutes
            'Y-m-d H:i',
            'd/m/Y H:i',
            'd-m-Y H:i',
            // Date + hours:minutes:seconds
            'Y-m-d H:i:s',
            'd/m/Y H:i:s',
            'd-m-Y H:i:s',
            // Date + T (ISO 8601)
            'Y-m-d\TH:i',
            'Y-m-d\TH:i:s',
        ];

        foreach ($formats as $format) {
            $parsed = \DateTimeImmutable::createFromFormat($format, $date);
            if ($parsed !== false) {
                return $parsed;
            }
        }

        throw new \InvalidArgumentException(sprintf('Invalid date string "%s". Expected formats: %s.', $date, implode(', ', $formats)));
    }

    /**
     * Resolves a date value to a DateTimeImmutable instance, an array of DateTimeImmutable instances, or null.
     *
     * @param \DateTimeInterface|string|array<\DateTimeInterface|string>|null $value
     *
     * @return \DateTimeImmutable|\DateTimeImmutable[]|null
     */
    protected function resolveDates(\DateTimeInterface|string|array|null $value): \DateTimeImmutable|array|null
    {
        if ($value === null) {
            return null;
        }

        if (is_array($value)) {
            return array_map(fn (\DateTimeInterface|string $date) => $this->parseDate($date), $value);
        }

        return $this->parseDate($value);
    }

    /**
     * Resolves a single value or array of values to a normalized unique array.
     *
     * @template T
     *
     * @param T|array<T>         $value
     * @param callable(T): mixed $resolver
     *
     * @return array<mixed>
     */
    protected function resolveArray(mixed $value, callable $resolver): array
    {
        $values = is_array($value) ? $value : [$value];

        return array_values(array_unique(
            array_map($resolver, $values),
        ));
    }
}
