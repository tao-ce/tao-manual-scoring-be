<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Entity\Task;
use Doctrine\ORM\QueryBuilder;

trait TaskStatusCountersTrait
{
    private function selectStatusCounters(QueryBuilder $qb, string $tasksTableAlias = 't'): QueryBuilder
    {
        return $qb
            ->addSelect(
                sprintf(
                    'SUM(CASE WHEN %s.status = :statusUnscored THEN 1 ELSE 0 END) AS numTasksUnscored',
                    $tasksTableAlias
                )
            )
            ->addSelect(
                sprintf(
                    'SUM(CASE WHEN (%s.status = :statusScored OR %s.status = :statusSubmitting) THEN 1 ELSE 0 END) AS numTasksScored',
                    $tasksTableAlias,
                    $tasksTableAlias
                )
            )
            ->addSelect(
                sprintf(
                    'SUM(CASE WHEN %s.status = :statusSubmitted THEN 1 ELSE 0 END) AS numTasksSubmitted',
                    $tasksTableAlias
                )
            )
            ->addSelect(
                sprintf(
                    'SUM(CASE WHEN %s.bookmarked = :bookmarkedTask AND %s.status != :statusCancelled THEN 1 ELSE 0 END) AS numTasksBookmarked',
                    $tasksTableAlias,
                    $tasksTableAlias
                )
            )
            ->setParameter('statusUnscored', Task::STATUS_UNSCORED)
            ->setParameter('statusScored', Task::STATUS_SCORED)
            ->setParameter('statusSubmitted', Task::STATUS_SUBMITTED)
            ->setParameter('bookmarkedTask', true)
            ->setParameter('statusSubmitting', Task::STATUS_SUBMITTING)
            ->setParameter('statusCancelled', Task::STATUS_CANCELLED);
    }
}
