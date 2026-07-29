<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Action\Task;

use App\Domain\Exception\SessionTokenNotFoundException;
use App\Domain\ValueObject\Id\SessionTokenId;
use App\Paginator\Factory\TasksPaginatorFactory;
use App\Repository\Query\Exception\QueryCriteriaException;
use App\Repository\Query\Factory\TaskListQueryCriteriaFactory;
use App\Repository\SessionTokenRepository;
use App\Responder\SerializerResponder;
use App\Serializer\Normalizer\TaskNormalizer;
use App\Service\Log\ActivityLoggerService;
use App\Service\Task\CancelledTask\CancelledTasksMonitor;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Lcobucci\JWT\Token;
use Lcobucci\JWT\Token\RegisteredClaims;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Security\Core\User\UserInterface;

final readonly class GetTasksAction
{
    public function __construct(
        private TasksPaginatorFactory        $tasksPaginatorFactory,
        private TaskListQueryCriteriaFactory $criteriaFactory,
        private SessionTokenRepository       $sessionTokenRepository,
        private CancelledTasksMonitor        $cancelledTasksMonitor,
        private SerializerResponder          $responder,
        private ActivityLoggerService        $activityLoggerService,
    ) {}

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function __invoke(Request $request, UserInterface $user, Token $accessToken, string $tenantId): JsonResponse
    {
        if ($cancelledTasks = $this->cancelledTasksMonitor->fromRequest($request)) {
            return $this->responder->createJsonResponse(
                $cancelledTasks
            );
        }

        $username = $user->getUsername();
        $sessionToken = $this->sessionTokenRepository->findSessionTokenByUserIdAndTenantId($username, $tenantId);

        try {
            $queryCriteria = $this->criteriaFactory->fromRequest($request, $tenantId);
        } catch (QueryCriteriaException $exception) {
            throw new BadRequestHttpException($exception->getMessage(), $exception);
        }

        $taskCollection = $this->tasksPaginatorFactory->create(
            $queryCriteria,
            $sessionToken->isAppeal(),
            $sessionToken->getScorersToReview()
        );

        $tasks = $taskCollection->getTasks();
        if ($tasks->count() > 0) {
            $currentTask = $tasks->current();
            $sessionTokenId = $currentTask->getSessionTokenId();
            if (null === $sessionTokenId) {
                throw new SessionTokenNotFoundException();
            }
            $sessionToken = $this->sessionTokenRepository->findById(new SessionTokenId($sessionTokenId));

            $this->activityLoggerService->logTasksAction(
                ActivityLoggerService::ACTION_GET_ALL,
                $user->getUsername(),
                $sessionToken->isAdministrative(),
                $tenantId,
                ...array_values($tasks->toArray())
            );
        }

        return $this->responder->createJsonResponse(
            $taskCollection,
            Response::HTTP_OK,
            [],
            [
                TaskNormalizer::CONTEXT_LTI_CLIENT_ID => $accessToken->claims()->get(RegisteredClaims::ISSUER),
            ]
        );
    }
}
