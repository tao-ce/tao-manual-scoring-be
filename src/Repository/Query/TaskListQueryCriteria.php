<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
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
    public const QUERY_SCOPE_KEY = 'scope';
    public const QUERY_SCOPE_ITEM = 'item';
    public const QUERY_SCOPE_TEST = 'test';
    private ?User $targetUser = null;
    private ?Task $task = null;

    private string $scope = self::QUERY_SCOPE_ITEM;
    private string $tenantId;

    public function __construct(
        string $tenantId,
        ?string $scope = null,
    ) {
        $this->tenantId = $tenantId;

        if ($scope === self::QUERY_SCOPE_TEST) {
            $this->scope = self::QUERY_SCOPE_TEST;
        }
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
        return $this->scope === self::QUERY_SCOPE_TEST ?
            $this->getAllowedTestsFilterByParameters() :
            $this->getAllowedItemsFilterByParameters();
    }

    public function getAllowedOrderByParameters(): array
    {
        return $this->scope === self::QUERY_SCOPE_TEST ?
            $this->getAllowedTestOrderByParameters() :
            $this->getAllowedItemsOrderByParameters();
    }

    private function getAllowedItemsFilterByParameters(): array
    {
        return [
            'itemId' => MixedParameter::fromConditionAnd(TaskRepository::DQL_ALIAS_ITEM, 'qtiIdentifier'),
            'deliveryId' => MixedParameter::fromConditionAnd(TaskRepository::DQL_ALIAS_ITEM, 'taoDeliveryId'),
            'bookmarked' => BooleanParameter::fromConditionAnd(TaskRepository::DQL_ALIAS_TASK, 'bookmarked'),
            'status' => ArrayParameter::fromConditionAnd(TaskRepository::DQL_ALIAS_TASK, 'status'),
            'type' => MixedParameter::fromConditionAnd(TaskRepository::DQL_ALIAS_TASK, 'type'),
            'appeal' => MixedParameter::fromConditionAnd(TaskRepository::DQL_ALIAS_TASK, 'appeal'),
        ];
    }

    private function getAllowedTestsFilterByParameters(): array
    {
        return [
            'testId' => MixedParameter::fromConditionAnd(TaskRepository::DQL_ALIAS_TEST, 'testQtiIdentifier'),
            'deliveryId' => MixedParameter::fromConditionAnd(TaskRepository::DQL_ALIAS_TEST, 'taoDeliveryId'),
            'bookmarked' => BooleanParameter::fromConditionAnd(TaskRepository::DQL_ALIAS_TASK, 'bookmarked'),
            'status' => ArrayParameter::fromConditionAnd(TaskRepository::DQL_ALIAS_TASK, 'status'),
            'type' => MixedParameter::fromConditionAnd(TaskRepository::DQL_ALIAS_TASK, 'type'),
            'appeal' => MixedParameter::fromConditionAnd(TaskRepository::DQL_ALIAS_TASK, 'appeal'),
        ];
    }

    private function getAllowedItemsOrderByParameters(): array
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

    private function getAllowedTestOrderByParameters(): array
    {
        return [
            'id' => TaskRepository::DQL_ALIAS_TASK.'.id',
            'scoredAt' => TaskRepository::DQL_ALIAS_TASK.'.scoredAt',
            'testId' => TaskRepository::DQL_ALIAS_TEST.'.testQtiIdentifier',
            'deliveryId' => TaskRepository::DQL_ALIAS_TEST.'.taoDeliveryId',
            'deliveryExecutionId' => TaskRepository::DQL_ALIAS_TEST_ATTEMPT.'.taoDeliveryExecutionId',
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

    public function isScopeTest(): bool
    {
        return $this->scope === self::QUERY_SCOPE_TEST;
    }
}
