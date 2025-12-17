<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Repository\Query\Builder;

use App\Repository\Query\AbstractQueryCriteria;
use App\Repository\Query\Parameter\AbstractParameter;
use Doctrine\ORM\QueryBuilder;

class QueryCriteriaBuilder
{
    private int $defaultLimit;
    private array $andWhere;
    private array $orWhere;

    public function __construct(string $doctrineDefaultLimit)
    {
        $this->defaultLimit = (int)$doctrineDefaultLimit;
    }

    public function buildParameters(
        AbstractQueryCriteria $criteria,
        QueryBuilder $builder
    ): void {
        $this->andWhere = [];
        $this->orWhere = [];

        foreach ($criteria->getFilteringParameters() as $parameter) {
            $this->buildParameter($builder, $parameter);
        }

        if (count($this->andWhere)) {
            $builder->andWhere(
                $this->concatenateConditions($this->andWhere, AbstractParameter::CONDITION_AND)
            );
        }

        if (count($this->orWhere)) {
            $builder->andWhere(
                $this->concatenateConditions($this->orWhere, AbstractParameter::CONDITION_OR)
            );
        }
    }

    private function buildParameter(QueryBuilder $builder, AbstractParameter $parameter): void
    {
        if ($parameter->isConditionAnd()) {
            $this->andWhere[] = $parameter->getDQL();
        }

        if ($parameter->isConditionOr()) {
            $this->orWhere[] = $parameter->getDQL();
        }

        if (!$parameter->isValueNull()) {
            $builder->setParameter($parameter->getPlaceholder(), $parameter->getValue());
        }
    }

    private function concatenateConditions(array $conditions, string $separator): string
    {
        return implode(
            sprintf(' %s ', $separator),
            $conditions
        );
    }

    public function buildOrdering(
        AbstractQueryCriteria $criteria,
        QueryBuilder $builder
    ): void
    {
        foreach ($criteria->getOrderingParameters() as $column => $order) {
            $builder->addOrderBy($column, $order);
        }
    }

    public function buildLimit(
        AbstractQueryCriteria $criteria,
        QueryBuilder $builder
    ): void
    {
        $builder->setMaxResults($criteria->getLimit() ?: $this->defaultLimit);
        $builder->setFirstResult($criteria->getOffset());
    }
}
