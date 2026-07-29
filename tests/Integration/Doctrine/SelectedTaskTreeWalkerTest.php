<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\Doctrine;

use App\Doctrine\SelectedTaskTreeWalker;
use App\Domain\Entity\Task;
use App\Tests\Service\Entity\TaskCreator;
use App\Tests\Traits\DatabaseTestingTrait;
use Doctrine\ORM\Query;
use Doctrine\ORM\Query\Parser;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use App\Tests\Traits\SqlCountingTrait;

final class SelectedTaskTreeWalkerTest extends KernelTestCase
{
    use SqlCountingTrait;

    use DatabaseTestingTrait;

    private TaskCreator $taskCreator;

    protected function setUp(): void
    {
        $this->setUpDatabase(self::bootKernel());
    }

    public function testWalkSelectStatementFallbacksOnMissingHint(): void
    {
        $query = $this->getQuery()->useQueryCache(false);

        $parser = new Parser($query);

        self::assertSame(
            'SELECT t0_.status AS status_0, t0_.note AS note_1 FROM tasks t0_ WHERE t0_.status = ? ORDER BY t0_.status ASC',
            $parser->parse()->getSqlExecutor()->getSqlStatements()
        );
    }

    public function testWalkSelectStatementWithoutOrderBy(): void
    {
        $query = $this->getQueryWithoutOrderBy()->setHint(Query::HINT_CUSTOM_TREE_WALKERS, [SelectedTaskTreeWalker::class]);

        $parser = new Parser($query);

        self::assertSame(
            'SELECT t0_.status AS status_0, t0_.note AS note_1 FROM tasks t0_ WHERE t0_.status = ?',
            $parser->parse()->getSqlExecutor()->getSqlStatements()
        );
    }

    public function testWalkSelectStatement(): void
    {
        $query = $this->getQuery()->setHint(Query::HINT_CUSTOM_TREE_WALKERS, [SelectedTaskTreeWalker::class]);

        $parser = new Parser($query);

        self::assertSame(
            'SELECT t0_.status AS status_0, t0_.note AS note_1, ROW_NUMBER() OVER(ORDER BY t0_.status ASC) AS sclr_2 FROM tasks t0_ WHERE t0_.status = ?',
            $parser->parse()->getSqlExecutor()->getSqlStatements()
        );
    }

    private function getQuery(): Query
    {
        return $this->entityManager
            ->createQueryBuilder()
            ->select('t.status, t.note')
            ->from(Task::class, 't')
            ->where('t.status = :status')
            ->orderBy('t.status')
            ->setParameter('status', 'scored')
            ->getQuery();
    }

    private function getQueryWithoutOrderBy(): Query
    {
        return $this->entityManager
            ->createQueryBuilder()
            ->select('t.status, t.note')
            ->from(Task::class, 't')
            ->where('t.status = :status')
            ->setParameter('status', 'scored')
            ->getQuery();
    }
}
