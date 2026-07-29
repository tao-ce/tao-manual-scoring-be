<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\Task\CancelledTask;

use App\Domain\Entity\Task;
use App\Domain\Entity\User;
use App\Domain\Exception\TaskNotFoundException;
use App\Domain\ValueObject\Id\TaskId;
use App\Repository\TaskRepository;
use App\Response\CancelledTaskResponse;
use App\Service\Task\Exception\CancelledTasksReassignerException;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Security\Core\Security;

class CancelledTasksMonitor
{
    private const PARAMETER_CURRENT_TASK = 'currentTask';
    public function __construct(
        private readonly CancelledTasksReassigner   $reassigner,
        private readonly TaskRepository             $taskRepository,
        private Security                            $security,
        private readonly LoggerInterface            $logger,
    ) {}
    public function fromTask(Task $task): ?CancelledTaskResponse
    {
        if($task->isCancelled()) {

            $this->logger->debug(
                sprintf(
                    'Cancelled Task with ID %s found for User ID %s, redirecting to new Tasks',
                    $task->getId(),
                    $task->getUserId()
                )
            );

            try {
                return $this->reassigner->reassignCancelledTasksFromCancelledTask($task);
            } catch (CancelledTasksReassignerException $exception) {
                throw new BadRequestHttpException($exception->getMessage());
            }
        }

        return null;
    }

    public function fromRequest(Request $request): ?CancelledTaskResponse
    {
        if ($currentTaskId = $this->getCurrentTaskId($request)) {

            $this->logger->info(
                sprintf(
                    'Current task ID %s detected, checking cancelled tasks.',
                    $currentTaskId
                )
            );

            /* @var User $user */
            $user = $this->security->getUser();

            try {
                $assignedTask = $this->getAssignedTask($currentTaskId, $user);

                return $this->reassigner->reassignCancelledTasksFromAnyTask($assignedTask);
            } catch (TaskNotFoundException $e) {
                $this->logger->debug(
                    sprintf(
                        'Tasks cancellation was not performed - Current Task ID %s was not found.',
                        $currentTaskId
                    )
                );
            } catch (CancelledTasksReassignerException $exception) {
                throw new BadRequestHttpException($exception->getMessage());
            }
        }

        return null;
    }

    private function getAssignedTask(string $currentTaskId, User $user): ?Task
    {
        return $this->taskRepository->findTaskAssignedToUser(new TaskId($currentTaskId), $user);
    }

    public function getCurrentTaskId(Request $request): ?string
    {
        $currentTaskId = null;

        if ($request->query->has(self::PARAMETER_CURRENT_TASK)) {
            $currentTaskId = $request->query->get(self::PARAMETER_CURRENT_TASK);
        } elseif ($request->getContent() !== '') {
            try {
                $body = $request->toArray();
                if (isset($body[self::PARAMETER_CURRENT_TASK])) {
                    $currentTaskId = $body[self::PARAMETER_CURRENT_TASK];
                }
            } catch (\JsonException $exception) {
                $this->logger->debug(
                    'Unable to parse request body as JSON when looking for currentTask parameter',
                    ['exception' => $exception->getMessage()]
                );
            }
        }

        return $currentTaskId;
    }
}
