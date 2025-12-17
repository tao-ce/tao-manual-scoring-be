<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Action\Task;

use App\Paginator\Factory\TasksPaginatorFactory;
use App\Repository\Query\Exception\QueryCriteriaException;
use App\Repository\Query\Factory\TaskListQueryCriteriaFactory;
use App\Responder\SerializerResponder;
use App\Serializer\Normalizer\TaskNormalizer;
use App\Service\Task\CancelledTask\CancelledTasksMonitor;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Lcobucci\JWT\Token;
use Lcobucci\JWT\Token\RegisteredClaims;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final readonly class GetTasksAction
{
    public function __construct(
        private TasksPaginatorFactory        $tasksPaginatorFactory,
        private TaskListQueryCriteriaFactory $criteriaFactory,
        private CancelledTasksMonitor        $cancelledTasksMonitor,
        private SerializerResponder          $responder,
    ) {}

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function __invoke(Request $request, Token $accessToken, string $tenantId): JsonResponse
    {
        if ($cancelledTasks = $this->cancelledTasksMonitor->fromRequest($request)) {
            return $this->responder->createJsonResponse(
                $cancelledTasks
            );
        }

        try {
            $queryCriteria = $this->criteriaFactory->fromRequest($request, $tenantId);
        } catch (QueryCriteriaException $exception) {
            throw new BadRequestHttpException($exception->getMessage(), $exception);
        }

        return $this->responder->createJsonResponse(
            $this->tasksPaginatorFactory->create($queryCriteria),
            Response::HTTP_OK,
            [],
            [
                TaskNormalizer::CONTEXT_LTI_CLIENT_ID => $accessToken->claims()->get(RegisteredClaims::ISSUER),
            ]
        );
    }
}
