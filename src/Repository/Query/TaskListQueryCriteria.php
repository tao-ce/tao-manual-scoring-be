<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Repository\Query;

use App\Domain\Entity\Task;
use App\Domain\Entity\User;
use App\Repository\Query\Parameter\ArrayParameter;
use App\Repository\Query\Parameter\BooleanParameter;
use App\Repository\Query\Parameter\MixedParameter;
use App\Repository\TaskRepository;

class TaskListQueryCriteria extends AbstractQueryCriteria
{
    private ?User $targetUser = null;
    private ?Task $task = null;

    private string $tenantId;

    public function __construct(
        string $tenantId
    ) {
        $this->tenantId = $tenantId;
    }

    public function setTargetUser(?User $targetUser): self
    {
        $this->targetUser = $targetUser;

        return $this;
    }

    public function getTenantId(): string
    {
        return $this->tenantId;
    }

    public function getFilteringParameters(): array
    {
        $parameters = parent::getFilteringParameters();

        if (null !== $this->targetUser) {
            $targetUserParameter = MixedParameter::fromValueWithConditionAnd(
                TaskRepository::DQL_ALIAS_TASK,
                'userId',
                $this->targetUser->getUsername()
            );
            $parameters[$targetUserParameter->getColumnName()] = $targetUserParameter;
        }

        return $parameters;
    }

    public function getAllowedFilterByParameters(): array
    {
        return [
            'itemId' => MixedParameter::fromConditionAnd(TaskRepository::DQL_ALIAS_ITEM, 'qtiIdentifier'),
            'deliveryId' => MixedParameter::fromConditionAnd(TaskRepository::DQL_ALIAS_ITEM, 'taoDeliveryId'),
            'bookmarked' => BooleanParameter::fromConditionAnd(TaskRepository::DQL_ALIAS_TASK, 'bookmarked'),
            'status' => ArrayParameter::fromConditionAnd(TaskRepository::DQL_ALIAS_TASK, 'status'),
            'type' => MixedParameter::fromConditionAnd(TaskRepository::DQL_ALIAS_TASK, 'type'),
        ];
    }

    public function getAllowedOrderByParameters(): array
    {
        return [
            'id' => TaskRepository::DQL_ALIAS_TASK.'.id',
            'scoredAt' => TaskRepository::DQL_ALIAS_TASK.'.scoredAt',
            'itemId' => TaskRepository::DQL_ALIAS_ITEM.'.qtiIdentifier',
            'deliveryId' => TaskRepository::DQL_ALIAS_ITEM.'.taoDeliveryId',
            'deliveryExecutionId' => TaskRepository::DQL_ALIAS_ITEM_ATTEMPT.'.taoDeliveryExecutionId',
            'orderNumber' => TaskRepository::DQL_ALIAS_TASK.'.orderNumber',
        ];
    }

    public function getTask(): ?Task
    {
        return $this->task;
    }

    public function setTask(Task $task): self
    {
        $this->task = $task;

        return $this;
    }
}
