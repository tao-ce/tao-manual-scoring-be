<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Action\Task;

use App\Action\SecurityActionTrait;
use App\Domain\Entity\Task;
use App\Domain\ValueObject\Id\TaskId;
use App\HttpKernel\Exception\TranslatableAccessDeniedHttpException;
use App\Repository\TaskRepository;
use App\Responder\SerializerResponder;
use App\Security\Voter\TaskVoter;
use App\Serializer\Normalizer\TaskNormalizer;
use App\Service\ScoringProject\Exception\InactiveScoringProjectException;
use App\Service\Task\CancelledTask\CancelledTasksMonitor;
use App\Service\Task\TaskUpdater;
use App\Validator\Exception\RequestValidationException;
use App\Validator\Task\UpdateTaskRequestValidator;
use Exception;
use Lcobucci\JWT\Token;
use Lcobucci\JWT\Token\RegisteredClaims;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Security;

final class UpdateTaskAction
{
    use SecurityActionTrait;

    public function __construct(
        private readonly SerializerResponder        $responder,
        private readonly TaskRepository             $taskRepository,
        private readonly TaskUpdater                $taskUpdater,
        private readonly UpdateTaskRequestValidator $validator,
        private readonly CancelledTasksMonitor      $cancelledTasksMonitor,
        protected Security                          $security,
        private readonly LoggerInterface            $logger,
    ) {}

    /**
     * @throws Exception
     */
    public function __invoke(
        Request $request,
        string $id,
        string $tenantId,
        Token $accessToken
    ): JsonResponse {

        try {
            $task = $this->findTask(new TaskId($id), $tenantId);
        } catch (InactiveScoringProjectException $exception) {
            $this->logger->error($exception->getMessage());
            throw new ConflictHttpException($exception->getMessage());
        }

        try {
            if ($cancelledTasks = $this->cancelledTasksMonitor->fromTask($task)) {
                return $this->responder->createJsonResponse(
                    $cancelledTasks
                );
            }
        } catch (BadRequestHttpException $exception) {
            throw new BadRequestHttpException($exception->getMessage(), $exception);
        }

        try {
            $this->taskUpdater->updateTaskWithValues(
                $task,
                $this->validator->getNote($request, $task->getNote()),
                $this->validator->getBookmarked($request),
                $this->validator->getHighlights($request),
                $this->validator->getOutcomeDeclarations($request, $task)
            );

            return $this->responder->createJsonResponse(
                $task,
                Response::HTTP_OK,
                [],
                [
                    TaskNormalizer::CONTEXT_VIEW => TaskNormalizer::CONTEXT_VIEW_SINGLE,
                    TaskNormalizer::CONTEXT_LTI_CLIENT_ID => $accessToken->claims()->get(RegisteredClaims::ISSUER),
                ]
            );
        } catch (RequestValidationException $exception) {
            $this->logger->error($exception->getMessage());

            return $this->responder->createJsonResponse(
                ['message' => $exception->getMessage()],
                Response::HTTP_BAD_REQUEST
            );
        }
    }

    private function findTask(TaskId $id, string $tenantId): Task
    {
        $task = $this->taskRepository->find($id->asString());
        if (!$task || $tenantId !== $task->getItem()->getTenantId()) {
            throw new NotFoundHttpException(
                sprintf('[T:%s] Task with ID "%s" does not exist', $tenantId, $id->asString())
            );
        }

        if (Task::STATUS_SUBMITTED === $task->getStatus()) {
            throw TranslatableAccessDeniedHttpException::fromMessage(
                sprintf('[T:%s] Task with ID "%s" is already scored and submitted', $tenantId, $id),
                'The scoring task ID:%s is already scored and submitted.',
                [$id]
            );
        }

        $this->denyAccessUnlessGranted(
            TaskVoter::CAN_UPDATE_OUTCOME_DECLARATIONS,
            $task,
            sprintf('[T:%s] User is not authorized to update task with ID "%s"', $tenantId, $id->asString())
        );

        return $task;
    }
}
