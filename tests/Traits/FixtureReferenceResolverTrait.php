<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

namespace App\Tests\Traits;

use App\Domain\Entity\Item;
use App\Domain\Entity\ItemAttempt;
use App\Domain\Entity\Task;
use App\Domain\Entity\TaskScore;
use App\Domain\Entity\User;
use App\Model\Delivery;
use App\Tests\Entity\ScoringProject;
use App\Model\OutcomeDeclaration\OutcomeDeclaration;
use Doctrine\Common\DataFixtures\AbstractFixture;
use LogicException;

/**
 * @method Delivery|Item|ItemAttempt|OutcomeDeclaration|ScoringProject|Task|TaskScore|User getReference(string $reference)
 * @method Delivery|Item|ItemAttempt|OutcomeDeclaration|ScoringProject|Task|TaskScore|User getFixtureByReference(string $reference)
 */
trait FixtureReferenceResolverTrait
{
    public function getDeliveryByReference(string $deliveryReference): Delivery
    {
        return $this->getByReference($deliveryReference, Delivery::class);
    }

    public function getItemByReference(string $itemReference): Item
    {
        return $this->getByReference($itemReference, Item::class);
    }

    public function getItemAttemptByReference(string $itemAttemptReference): ItemAttempt
    {
        return $this->getByReference($itemAttemptReference, ItemAttempt::class);
    }

    public function getTaskByReference(string $taskReference): Task
    {
        return $this->getByReference($taskReference, Task::class);
    }

    public function getScoringProjectByReference(string $scoringProjectReference): ScoringProject
    {
        return $this->getByReference($scoringProjectReference, ScoringProject::class);
    }

    public function getUserByReference(string $userReference): User
    {
        return $this->getByReference($userReference, User::class);
    }

    /**
     * @internal Use dedicated method instead.
     */
    public function getByReference(string $reference, string $className)
    {
        if ($this instanceof AbstractFixture) {
            return $this->getReference($reference, $className);
        }

        foreach (array_merge([$this], class_parents($this)) as $class) {
            if (in_array(DatabaseTestingTrait::class, class_uses($class))) {
                return $this->getFixtureByReference($reference, $className);
            }
        }

        throw new LogicException(
            sprintf('Unable to get reference from "%s" class', get_class($this))
        );
    }
}
