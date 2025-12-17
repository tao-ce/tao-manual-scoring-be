<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\Collection\TaskCollection;
use App\Domain\ValueObject\Id\ItemAttemptId;
use Doctrine\Common\Collections\Collection;

class ItemAttempt extends AbstractEntity
{
    private ?string $taoTestTakerGroupId = null;
    private Collection $tasks;

    public function __construct(
        private readonly string $taoDeliveryExecutionId,
        private readonly int    $attempt,
        private bool            $current,
        private readonly string $taoTestTakerId,
        private readonly Item $item
    ) {
        $this->tasks = new TaskCollection();
    }

    public function getId(): ItemAttemptId
    {
        return $this->sanitizeId(ItemAttemptId::class);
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

    public function getTaoTestTakerGroupId(): ?string
    {
        return $this->taoTestTakerGroupId;
    }

    public function setTaoTestTakerGroupId(string $taoTestTakerGroupIds = null): self
    {
        $this->taoTestTakerGroupId = $taoTestTakerGroupIds;

        return $this;
    }

    public function getItem(): Item
    {
        return $this->item;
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
