<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Repository\Query\Builder;

use App\Repository\Query\AbstractQueryCriteria;
use App\Repository\Query\Builder\QueryCriteriaBuilder;
use App\Repository\Query\Parameter\ArrayParameter;
use App\Repository\Query\Parameter\LikeStringParameter;
use App\Repository\Query\Parameter\MixedParameter;
use Doctrine\Common\Collections\Criteria;
use Doctrine\ORM\QueryBuilder;
use PHPUnit\Framework\TestCase;

final class QueryCriteriaBuilderTest extends TestCase
{
    private const DEFAULT_LIMIT = '100';

    private QueryCriteriaBuilder $queryCriteriaBuilder;

    protected function setUp(): void
    {
        $this->queryCriteriaBuilder = new QueryCriteriaBuilder(self::DEFAULT_LIMIT);
    }

    public function testBuildParameters(): void
    {
        $queryCriteriaMock = $this->createMock(AbstractQueryCriteria::class);
        $queryBuilderMock = $this->createMock(QueryBuilder::class);

        $queryCriteriaMock
            ->expects(self::once())
            ->method('getFilteringParameters')
            ->willReturn([
                MixedParameter::fromValueWithConditionAnd('alias', 'parameterMixed', 1),
                ArrayParameter::fromValueWithConditionOr('alias', 'parameterArray', 'one,two,three'),
                LikeStringParameter::fromValueWithConditionAnd('parameter', 'one', 'string'),
                MixedParameter::fromValueWithConditionOr('parameter', 'two', null),
            ]);

        $queryBuilderMock
            ->expects(self::exactly(2))
            ->method('andWhere')
            ->withConsecutive(
                ['alias.parameterMixed = :alias_parameterMixed AND parameter.one LIKE :parameter_one'],
                ['alias.parameterArray IN (:alias_parameterArray) OR parameter.two IS NULL']
            );

        $queryBuilderMock
            ->expects(self::exactly(3))
            ->method('setParameter')
            ->withConsecutive(
                ['alias_parameterMixed', 1],
                ['alias_parameterArray', ['one','two','three']],
                ['parameter_one', '%string%']
            );

        $this->queryCriteriaBuilder->buildParameters($queryCriteriaMock, $queryBuilderMock);
    }

    public function testBuildOrderings(): void
    {
        $queryCriteriaMock = $this->createMock(AbstractQueryCriteria::class);
        $queryBuilderMock = $this->createMock(QueryBuilder::class);

        $queryCriteriaMock
            ->expects(self::once())
            ->method('getOrderingParameters')
            ->willReturn([
                'alias.parameterMixed' => Criteria::ASC,
                'alias.parameterArray' => Criteria::DESC,
                'parameter.one' => Criteria::ASC,
                'parameter.two' => Criteria::ASC,
            ]);

        $queryBuilderMock
            ->expects(self::exactly(4))
            ->method('addOrderBy')
            ->withConsecutive(
                ['alias.parameterMixed', Criteria::ASC],
                ['alias.parameterArray', Criteria::DESC],
                ['parameter.one', Criteria::ASC],
                ['parameter.two', Criteria::ASC]
            );

        $this->queryCriteriaBuilder->buildOrdering($queryCriteriaMock, $queryBuilderMock);
    }

    public function testBuildLimit(): void
    {
        $queryCriteriaMock = $this->createMock(AbstractQueryCriteria::class);
        $queryBuilderMock = $this->createMock(QueryBuilder::class);

        $queryCriteriaMock
            ->expects(self::once())
            ->method('getLimit')
            ->willReturn(50);

        $queryCriteriaMock
            ->expects(self::once())
            ->method('getOffset')
            ->willReturn(10);

        $queryBuilderMock
            ->expects(self::once())
            ->method('setMaxResults')
            ->with(50);

        $queryBuilderMock
            ->expects(self::once())
            ->method('setFirstResult')
            ->with(10);

        $this->queryCriteriaBuilder->buildLimit($queryCriteriaMock, $queryBuilderMock);
    }

    public function testBuildLimitWithoutLimit(): void
    {
        $queryCriteriaMock = $this->createMock(AbstractQueryCriteria::class);
        $queryBuilderMock = $this->createMock(QueryBuilder::class);

        $queryCriteriaMock
            ->expects(self::once())
            ->method('getLimit')
            ->willReturn(null);

        $queryCriteriaMock
            ->expects(self::once())
            ->method('getOffset')
            ->willReturn(0);

        $queryBuilderMock
            ->expects(self::once())
            ->method('setMaxResults')
            ->with(100);

        $queryBuilderMock
            ->expects(self::once())
            ->method('setFirstResult')
            ->with(0);

        $this->queryCriteriaBuilder->buildLimit($queryCriteriaMock, $queryBuilderMock);
    }
}
