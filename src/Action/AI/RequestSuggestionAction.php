<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Action\AI;

use App\Domain\Exception\TaskNotFoundException;
use App\Domain\ValueObject\Id\TaskId;
use App\Repository\TaskRepository;
use App\Service\AI\TaskSuggestion;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\User\UserInterface;

readonly class RequestSuggestionAction
{
    public function __construct(
        private TaskRepository $taskRepository,
        private TaskSuggestion $taskSuggestionService,
    ) { }

    public function __invoke(string $id, UserInterface $user, Request $request, string $tenantId): JsonResponse
    {
        try {
            $task = $this->taskRepository->findTaskAssignedToUser(new TaskId($id), $user);
        } catch (TaskNotFoundException $exception) {
            throw new NotFoundHttpException(sprintf('Task with ID %s does not exist', $id), $exception);
        }
        $response = $this->taskSuggestionService->createSuggestionRequestFromTask($task, $request, $tenantId);
        // Return the response
        return new JsonResponse($response->toArray());
    }
}
