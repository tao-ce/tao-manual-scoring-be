<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

namespace App\Tests\Traits;

use App\Domain\Entity\Delivery;
use App\Domain\Entity\Enrollment;
use App\Domain\Entity\Item;
use App\Domain\Entity\ItemAttempt;
use App\Domain\Entity\OutcomeDeclaration;
use App\Domain\Entity\ScoringProject;
use App\Domain\Entity\Task;
use App\Domain\Entity\TaskScore;
use App\Domain\Entity\User;
use App\Domain\ValueObject\Id\EntityId;
use Doctrine\Common\DataFixtures\AbstractFixture;
use InvalidArgumentException;
use LogicException;

/**
 * @method Delivery|Enrollment|Item|ItemAttempt|OutcomeDeclaration|ScoringProject|Task|TaskScore|User getReference(string $reference)
 * @method Delivery|Enrollment|Item|ItemAttempt|OutcomeDeclaration|ScoringProject|Task|TaskScore|User getFixtureByReference(string $reference)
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
            return $this->getReference($reference);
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
