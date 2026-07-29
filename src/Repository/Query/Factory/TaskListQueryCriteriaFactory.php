<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Repository\Query\Factory;

use App\Domain\Entity\User;
use App\Domain\Exception\TaskNotFoundException;
use App\Domain\ValueObject\Id\TaskId;
use App\Repository\Query\Exception\QueryCriteriaException;
use App\Repository\Query\TaskListQueryCriteria;
use App\Repository\TaskRepository;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Security;

class TaskListQueryCriteriaFactory
{
    private const QUERY_PARAMETER_SORTED_BY = 'sortedBy';
    private const QUERY_PARAMETER_LIMIT = 'limit';
    private const QUERY_PARAMETER_OFFSET = 'offset';
    private const QUERY_PARAMETER_SELECTED_TASK_ID = 'selectedTaskId';

    private Security $security;
    private TaskRepository $taskRepository;
    private LoggerInterface $logger;

    public function __construct(Security $security, TaskRepository $taskRepository, LoggerInterface $logger)
    {
        $this->security = $security;
        $this->taskRepository = $taskRepository;
        $this->logger = $logger;
    }

    /** @throws QueryCriteriaException */
    public function create(string $tenantId, ?string $scope = null): TaskListQueryCriteria
    {
        $user = $this->getUser();

        $queryCriteria = new TaskListQueryCriteria($tenantId, $scope);
        $queryCriteria->setTargetUser($user);

        return $queryCriteria;
    }

    /** @throws QueryCriteriaException */
    public function fromRequest(Request $request, string $tenantId): TaskListQueryCriteria
    {
        $scope = $request->query->get(TaskListQueryCriteria::QUERY_SCOPE_KEY);
        $queryCriteria = $this->create($tenantId, $scope);

        foreach ($queryCriteria->getAllowedFilterByParameters() as $name => $config) {
            $queryCriteria->addFilteringParameter($name, $request->query->get($name));
        }

        $queryCriteria->setOrderBy($request->query->get(self::QUERY_PARAMETER_SORTED_BY));
        $queryCriteria->setLimit((int)$request->query->get(self::QUERY_PARAMETER_LIMIT));
        $queryCriteria->setOffset((int)$request->query->get(self::QUERY_PARAMETER_OFFSET));
        $this->extractSelectedTaskId($queryCriteria, $request);

        return $queryCriteria;
    }

    private function extractSelectedTaskId(TaskListQueryCriteria $queryCriteria, Request $request): void
    {
        $selectedTaskId = $request->get(self::QUERY_PARAMETER_SELECTED_TASK_ID);
        if (!$selectedTaskId) {
            return;
        }

        try {
            $queryCriteria->setTask(
                $this->taskRepository->findById(
                    new TaskId($selectedTaskId),
                    $queryCriteria
                )
            );
        } catch (TaskNotFoundException $exception) {
            $this->logger->debug(
                'Selected task not found',
                ['selectedTaskId' => $selectedTaskId, 'exception' => $exception]
            );
        }
    }

    /** @throws QueryCriteriaException */
    private function getUser(): User
    {
        /** @var User $user */
        $user = $this->security->getUser();
        if (null === $user) {
            throw QueryCriteriaException::onNotAuthenticated();
        }

        return $user;
    }
}
