<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\Task;

use App\Domain\Collection\TaskCollection;
use App\Domain\Entity\SessionToken;
use App\Domain\Entity\Task;
use App\Service\Task\TaskSorter\GetDeliveryId;
use App\Service\Task\TaskSorter\SortGroup;

readonly class TaskSorter
{
    public function __construct(
        private SortGroup $sortGroup,
        private GetDeliveryId $getDeliveryId)
    { }

    public function sortCollection(TaskCollection $taskCollection, SessionToken $sessionToken): TaskCollection
    {
        $sortGroup = $this->sortGroup->getSortGroup($sessionToken);
        $deliveryIdsFlipped = $this->getDeliveryId->getDeliverIdsFlipped($sessionToken);

        $tasks = $taskCollection->getValues();
        usort($tasks, static function (Task $firstTask, Task $secondTask) use ($sortGroup, $deliveryIdsFlipped) {
            $firstGroup = [];
            $secondGroup = [];
            foreach ($sortGroup as $i => $group) {
                $firstGroup[$i] = call_user_func([$group, 'getSortByValue'], $firstTask, $deliveryIdsFlipped);
                $secondGroup[$i] = call_user_func([$group, 'getSortByValue'], $secondTask, $deliveryIdsFlipped);
            }

            return $firstGroup <=> $secondGroup;
        });

        return $this->setOrderNumber(new TaskCollection($tasks));
    }

    private function setOrderNumber(TaskCollection $taskCollection): TaskCollection
    {
        $taskCollectionWithOrderNumber = new TaskCollection();

        /** @var Task $task */
        foreach ($taskCollection->getValues() as $orderNumber => $task) {
            $task->setOrderNumber($orderNumber);
            $taskCollectionWithOrderNumber->add($task);
        }

        return $taskCollectionWithOrderNumber;
    }
}
