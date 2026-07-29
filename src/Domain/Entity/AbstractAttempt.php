<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\Collection\TaskCollection;
use Doctrine\Common\Collections\Collection;

abstract class AbstractAttempt extends AbstractEntity
{
    protected Collection $tasks;

    public function __construct(
        protected readonly string $taoDeliveryExecutionId,
        protected readonly int    $attempt,
        protected bool            $current,
        protected readonly string $taoTestTakerId,
    ) {
        $this->tasks = new TaskCollection();
    }

    public function getTaoDeliveryExecutionId(): string
    {
        return $this->taoDeliveryExecutionId;
    }

    public function getAttempt() :int
    {
        return $this->attempt;
    }

    public function isCurrent() :bool
    {
        return $this->current;
    }

    public function setCurrent(bool $current) :self
    {
       $this->current = $current;

       return $this;
    }

    public function getTaoTestTakerId(): string
    {
        return $this->taoTestTakerId;
    }

    public function getTasks(): TaskCollection
    {
        if (!$this->tasks instanceof TaskCollection) {
            $this->tasks = new TaskCollection($this->tasks->toArray());
        }

        return $this->tasks;
    }

    public function getTestTakerId(): ?string
    {
        return $this->taoTestTakerId;
    }
}
