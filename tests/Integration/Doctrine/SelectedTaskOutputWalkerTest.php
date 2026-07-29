<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\Doctrine;

use App\Doctrine\SelectedTaskOutputWalker;
use App\Doctrine\SelectedTaskTreeWalker;
use App\Domain\Entity\Task;
use App\Tests\Fixtures\ItemAttempt\ItemAttemptsFixture;
use App\Tests\Service\Entity\TaskCreator;
use App\Tests\Traits\DatabaseTestingTrait;
use Doctrine\ORM\Query;
use Doctrine\ORM\Query\Parser;
use ReflectionException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use App\Tests\Traits\SqlCountingTrait;

final class SelectedTaskOutputWalkerTest extends KernelTestCase
{
    use SqlCountingTrait;

    use DatabaseTestingTrait;

    private TaskCreator $taskCreator;

    protected function setUp(): void
    {
        $this->setUpDatabase(static::bootKernel());
        $this->addFixture(ItemAttemptsFixture::class);
        $this->executeFixtures();

        $this->taskCreator = static::getContainer()->get(TaskCreator::class);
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

    /**
     * @throws ReflectionException
     */
    public function testWalkSelectStatementWithoutWhere(): void
    {
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);
        $task = $this->taskCreator->createTask($itemAttempt, 'scoring');

        $query = $this->getQueryWithoutWhere()
            ->setHint(Query::HINT_CUSTOM_TREE_WALKERS, [SelectedTaskTreeWalker::class])
            ->setHint(Query::HINT_CUSTOM_OUTPUT_WALKER, SelectedTaskOutputWalker::class)
            ->setHint(SelectedTaskOutputWalker::SELECTED_TASK_HINT, $task);

        $parser = new Parser($query);

        self::assertSame(
            'SELECT ROW_NUMBER() OVER(ORDER BY t0_.status ASC) AS sclr_0 FROM tasks t0_ WHERE t0_.id = ?',
            $parser->parse()->getSqlExecutor()->getSqlStatements()
        );
    }

    /**
     * @throws ReflectionException
     */
    public function testWalkSelectStatementWithWhereOr(): void
    {
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);
        $task = $this->taskCreator->createTask($itemAttempt, 'scoring');

        $query = $this->getQueryWithWhereOr()
            ->setHint(Query::HINT_CUSTOM_TREE_WALKERS, [SelectedTaskTreeWalker::class])
            ->setHint(Query::HINT_CUSTOM_OUTPUT_WALKER, SelectedTaskOutputWalker::class)
            ->setHint(SelectedTaskOutputWalker::SELECTED_TASK_HINT, $task);

        $parser = new Parser($query);

        self::assertSame(
            'SELECT ROW_NUMBER() OVER(ORDER BY t0_.status ASC) AS sclr_0 FROM tasks t0_ WHERE (t0_.status = ? OR t0_.status IS NOT NULL) AND t0_.id = ?',
            $parser->parse()->getSqlExecutor()->getSqlStatements()
        );
    }

    /**
     * @throws ReflectionException
     */
    public function testWalkSelectStatement(): void
    {
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);
        $task = $this->taskCreator->createTask($itemAttempt, 'scoring');

        $query = $this->getQuery()
            ->setHint(Query::HINT_CUSTOM_TREE_WALKERS, [SelectedTaskTreeWalker::class])
            ->setHint(Query::HINT_CUSTOM_OUTPUT_WALKER, SelectedTaskOutputWalker::class)
            ->setHint(SelectedTaskOutputWalker::SELECTED_TASK_HINT, $task);

        $parser = new Parser($query);

        self::assertSame(
            'SELECT ROW_NUMBER() OVER(ORDER BY t0_.status ASC) AS sclr_0 FROM tasks t0_ WHERE t0_.status = ? AND t0_.id = ?',
            $parser->parse()->getSqlExecutor()->getSqlStatements()
        );
    }

    private function getQueryWithoutWhere(): Query
    {
        return $this->entityManager
            ->createQueryBuilder()
            ->select('t.status, t.note')
            ->from(Task::class, 't')
            ->orderBy('t.status')
            ->setParameter('status', 'scored')
            ->getQuery();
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

    private function getQueryWithWhereOr(): Query
    {
        return $this->entityManager
            ->createQueryBuilder()
            ->select('t.status, t.note')
            ->from(Task::class, 't')
            ->where('t.status = :status OR t.status IS NOT NULL')
            ->orderBy('t.status')
            ->setParameter('status', 'scored')
            ->getQuery();
    }
}
