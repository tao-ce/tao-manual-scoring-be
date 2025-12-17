<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Repository\Query;

use App\Repository\Query\Exception\QueryCriteriaException;
use App\Repository\Query\Parameter\AbstractParameter;
use App\Repository\Query\Value\ValueInterface;
use Doctrine\Common\Collections\Criteria;
use Throwable;

abstract class AbstractQueryCriteria
{
    protected const MULTIPLE_VALUES_DELIMITER = ',';

    /** @var AbstractParameter[] */
    protected array $filterByParameters = [];
    protected array $orderByParameters = [];
    private ?int $limit = null;
    private int $offset = 0;

    /**
     * @return AbstractParameter[]
     */
    abstract public function getAllowedFilterByParameters(): array;

    abstract public function getAllowedOrderByParameters(): array;

    public function getOffset(): int
    {
        return $this->offset;
    }

    public function setOffset(int $offset): void
    {
        $this->offset = $offset;
    }

    public function getLimit(): ?int
    {
        return $this->limit;
    }

    public function setLimit(?int $limit): void
    {
        $this->limit = $limit;
    }

    /**
     * @throws QueryCriteriaException
     */
    public function addFilteringParameter(string $name, $value = null): void
    {
        if (null === $value) {
            return;
        }

        $allowedParameters = $this->getAllowedFilterByParameters();

        if (!array_key_exists($name, $allowedParameters)) {
            throw QueryCriteriaException::onParameterIsNotAllowed($name);
        }

        try {
            $parameter = $allowedParameters[$name];
            $parameter->setValue($value);
        } catch (Throwable $throwable) {
            throw QueryCriteriaException::onInvalidParameterValue(
                $name,
                $throwable->getMessage()
            );
        }

        $this->filterByParameters[$parameter->getColumnName()] = $parameter;
    }

    /**
     * @throws QueryCriteriaException
     */
    public function setOrderBy(?string $orderBy): void
    {
        if (empty($orderBy)) {
            $this->addOrderingParameter('id');

            return;
        }

        $orderParameters = explode(self::MULTIPLE_VALUES_DELIMITER, $orderBy);
        foreach ($orderParameters as $orderByParameter) {
            $this->addOrderingParameter($orderByParameter);
        }
    }

    /**
     * @return AbstractParameter[]
     */
    public function getFilteringParameters(): array
    {
        return $this->filterByParameters;
    }

    public function getOrderingParameters(): array
    {
        return $this->orderByParameters;
    }

    /**
     * @throws QueryCriteriaException
     */
    public function addOrderingParameter(string $name): void
    {
        $allowedParameters = $this->getAllowedOrderByParameters();

        $direction = Criteria::ASC;

        if (str_starts_with($name, '-')) {
            $direction = Criteria::DESC;
            $name = substr($name, 1);
        }

        if (!array_key_exists($name, $allowedParameters)) {
            throw QueryCriteriaException::onParameterIsNotAllowed($name);
        }

        $columnName = $allowedParameters[$name];
        $this->orderByParameters[$columnName] = $direction;
    }
}
