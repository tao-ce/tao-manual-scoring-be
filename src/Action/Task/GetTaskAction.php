<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Action\Task;

use App\Domain\Entity\User;
use App\Domain\Exception\TaskNotFoundException;
use App\Domain\ValueObject\Id\TaskId;
use App\Paginator\Factory\SingleTaskPaginatorFactory;
use App\Repository\TaskRepository;
use App\Responder\SerializerResponder;
use App\Serializer\Normalizer\TaskNormalizer;
use App\Service\Task\CancelledTask\CancelledTasksMonitor;
use Lcobucci\JWT\Token;
use Lcobucci\JWT\Token\RegisteredClaims;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\User\UserInterface;
use Throwable;

final readonly class GetTaskAction
{
    private const LTI_LOCALE_QUERY_PARAMETER = 'locale';

    public function __construct(
        private SingleTaskPaginatorFactory $singleTaskPaginatorFactory,
        private TaskRepository             $taskRepository,
        private SerializerResponder        $responder,
        private CancelledTasksMonitor      $cancelledTasksMonitor,
    ) {}

    /**
     * @param User $user
     * @throws NotFoundHttpException
     */
    public function __invoke(
        string $id,
        string $tenantId,
        UserInterface $user,
        Token $accessToken,
        Request $request
    ): JsonResponse {

        try {
            $task = $this->taskRepository->findTaskAssignedToUser(new TaskId($id), $user);
        } catch (TaskNotFoundException $exception) {
            throw new NotFoundHttpException(sprintf('Task with ID %s does not exist', $id), $exception);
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

        $serializerContext = [
            TaskNormalizer::CONTEXT_LTI_CLIENT_ID => $accessToken->claims()->get(RegisteredClaims::ISSUER),
        ];

        if ($request->query->has(self::LTI_LOCALE_QUERY_PARAMETER)) {
            $serializerContext[TaskNormalizer::CONTEXT_LTI_LOCALE] = $request->query->get(self::LTI_LOCALE_QUERY_PARAMETER);
        }

        return $this->responder->createJsonResponse(
            $this->singleTaskPaginatorFactory->create($task, $user),
            Response::HTTP_OK,
            [],
            $serializerContext
        );
    }
}
