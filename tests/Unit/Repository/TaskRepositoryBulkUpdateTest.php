<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Repository;

use App\Repository\Query\Builder\QueryCriteriaBuilder;
use App\Repository\TaskRepository;
use DateTimeImmutable;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Framework\TestCase;

final class TaskRepositoryBulkUpdateTest extends TestCase
{
    public function testBulkUpdateStatusByIdsReturnsZeroWhenEmpty(): void
    {
        $registry = $this->createMock(ManagerRegistry::class);
        $queryCriteriaBuilder = $this->createMock(QueryCriteriaBuilder::class);

        $subject = new class($registry, $queryCriteriaBuilder) extends TaskRepository {
            public function createQueryBuilder($alias, $indexBy = null): QueryBuilder
            {
                throw new \RuntimeException('createQueryBuilder should not be called');
            }
        };

        self::assertSame(0, $subject->bulkUpdateStatusByIds([], 'submitted'));
    }

    public function testBulkUpdateStatusByIdsSetsSubmittedAtParameter(): void
    {
        $registry = $this->createMock(ManagerRegistry::class);
        $queryCriteriaBuilder = $this->createMock(QueryCriteriaBuilder::class);
        $query = $this->createMock(Query::class);
        $queryBuilder = $this->createMock(QueryBuilder::class);

        $queryBuilder->expects(self::once())
            ->method('update')
            ->willReturnSelf();
        $queryBuilder->expects(self::exactly(2))
            ->method('set')
            ->withConsecutive(
                ['t.status', ':status'],
                ['t.submittedAt', ':submittedAt']
            )
            ->willReturnSelf();
        $queryBuilder->expects(self::once())
            ->method('where')
            ->with('t.id IN (:ids)')
            ->willReturnSelf();
        $queryBuilder->expects(self::exactly(3))
            ->method('setParameter')
            ->withConsecutive(
                ['status', 'submitted'],
                ['ids', ['id-1', 'id-2']],
                ['submittedAt', self::isInstanceOf(DateTimeImmutable::class)]
            )
            ->willReturnSelf();
        $queryBuilder->expects(self::once())
            ->method('getQuery')
            ->willReturn($query);
        $query->expects(self::once())
            ->method('execute')
            ->willReturn(2);

        $subject = new class($registry, $queryCriteriaBuilder, $queryBuilder) extends TaskRepository {
            public function __construct(
                ManagerRegistry $registry,
                QueryCriteriaBuilder $queryCriteriaBuilder,
                private QueryBuilder $queryBuilder
            ) {
                parent::__construct($registry, $queryCriteriaBuilder);
            }

            public function createQueryBuilder($alias, $indexBy = null): QueryBuilder
            {
                return $this->queryBuilder;
            }
        };

        $submittedAt = new DateTimeImmutable('2025-01-02 03:04:05');
        $result = $subject->bulkUpdateStatusByIds(['id-1', 'id-2'], 'submitted', $submittedAt);

        self::assertSame(2, $result);
    }
}
