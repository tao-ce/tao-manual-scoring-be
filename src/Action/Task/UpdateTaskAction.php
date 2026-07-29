<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2026 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Action\Task;

use App\Action\SecurityActionTrait;
use App\Domain\Entity\Task;
use App\Domain\ValueObject\Id\TaskId;
use App\HttpKernel\Exception\TranslatableAccessDeniedHttpException;
use App\Paginator\Factory\SingleTaskPaginatorFactory;
use App\Repository\TaskRepository;
use App\Responder\SerializerResponder;
use App\Security\Voter\TaskVoter;
use App\Serializer\Normalizer\TaskNormalizer;
use App\Service\Log\ActivityLoggerService;
use App\Service\Session\SessionInterruptionChecker;
use App\Service\Task\CancelledTask\CancelledTasksMonitor;
use App\Service\Task\TaskUpdater;
use App\Validator\Exception\RequestValidationException;
use App\Validator\Task\UpdateTaskRequestValidator;
use Doctrine\DBAL\Exception;
use Lcobucci\JWT\Token;
use Lcobucci\JWT\Token\RegisteredClaims;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Security;
use Symfony\Component\Security\Core\User\UserInterface;

final class UpdateTaskAction
{
    use SecurityActionTrait;

    public function __construct(
        private readonly SingleTaskPaginatorFactory $singleTaskPaginatorFactory,
        private readonly SerializerResponder $responder,
        private readonly TaskRepository $taskRepository,
        private readonly TaskUpdater $taskUpdater,
        private readonly UpdateTaskRequestValidator $validator,
        private readonly CancelledTasksMonitor $cancelledTasksMonitor,
        protected Security $security,
        private readonly LoggerInterface $logger,
        private readonly SessionInterruptionChecker $sessionInterruptionChecker,
        private readonly ActivityLoggerService $activityLoggerService,
    ) {}

    /**
     * @throws Exception
     */
    public function __invoke(
        Request $request,
        string $id,
        string $tenantId,
        UserInterface $user,
        Token $accessToken,
    ): JsonResponse {
        $task = $this->findTask(new TaskId($id), $tenantId);

        $isReadOnly = $this->validator->isReadOnly($request);
        $isAdministrative = $this->validator->isAdministrative($request);

        $this->validateTaskAccess($task, $isReadOnly);

        $this->sessionInterruptionChecker->check($task->getUserId(), $tenantId);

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
            if (!$isReadOnly) {
                $this->taskUpdater->updateTaskWithValues(
                    $task,
                    $this->validator->getNote($request, $task->getNote()),
                    $this->validator->getBookmarked($request),
                    $this->validator->getHighlights($request),
                    $this->validator->getOutcomeDeclarations($request, $task)
                );

                try {
                    $this->activityLoggerService->logTasksAction(
                        ActivityLoggerService::ACTION_UPDATE,
                        $user->getUsername(),
                        $isAdministrative,
                        $tenantId,
                        $task
                    );
                } catch (\Throwable $e) {
                    $this->logger->error(sprintf('Unable to log activity: %s', $e->getMessage()));
                }
            }

            return $this->responder->createJsonResponse(
                $this->singleTaskPaginatorFactory->create($task, $user, null, $isReadOnly),
                Response::HTTP_OK,
                [],
                [
                    TaskNormalizer::CONTEXT_VIEW => TaskNormalizer::CONTEXT_VIEW_SINGLE,
                    TaskNormalizer::CONTEXT_LTI_CLIENT_ID => $accessToken->claims()->get(RegisteredClaims::ISSUER), // @phpstan-ignore-line
                ]
            );
        } catch (RequestValidationException $exception) {
            $this->logger->error($exception->getMessage());

            $this->activityLoggerService->logTaskError($user->getUsername(), $tenantId, $exception->getTraceAsString());

            return $this->responder->createJsonResponse(
                ['message' => $exception->getMessage()],
                Response::HTTP_BAD_REQUEST
            );
        }
    }

    private function findTask(TaskId $id, string $tenantId): Task
    {
        $task = $this->taskRepository->find($id->asString());
        if (!$task || $tenantId !== $task->getTenantId()) {
            throw new NotFoundHttpException(
                sprintf('[T:%s] Task with ID "%s" does not exist', $tenantId, $id->asString())
            );
        }

        return $task;
    }

    private function validateTaskAccess(Task $task, bool $isReadOnly = false): Task
    {
        if (!$isReadOnly && Task::STATUS_SUBMITTED === $task->getStatus()) {
            throw TranslatableAccessDeniedHttpException::fromMessage(
                sprintf('[T:%s] Task with ID "%s" is already scored and submitted', $task->getTenantId(), $task->getId()),
                'The scoring task ID:%s is already scored and submitted.',
                [$task->getId()]
            );
        }

        $this->denyAccessUnlessGranted(
            TaskVoter::CAN_UPDATE_OUTCOME_DECLARATIONS,
            $task,
            sprintf('[T:%s] User is not authorized to update task with ID "%s"', $task->getTenantId(), $task->getId())
        );

        return $task;
    }
}
