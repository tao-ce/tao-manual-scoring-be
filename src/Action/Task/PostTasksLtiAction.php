<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Action\Task;

use App\Domain\Entity\User;
use App\Domain\Exception\DeliveryNotFoundException;
use App\Responder\SerializerResponder;
use App\Service\Task\CancelledTask\CancelledTasksMonitor;
use App\Service\Task\Exception\TaskSubmitterException;
use App\Service\Task\TaskSubmitter;
use App\Validator\Task\PostTaskRequestValidator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\User\UserInterface;
use Throwable;

final readonly class PostTasksLtiAction
{
    public function __construct(
        private PostTaskRequestValidator $validator,
        private SerializerResponder      $responder,
        private TaskSubmitter            $taskSubmitter,
        private CancelledTasksMonitor        $cancelledTasksMonitor,
    ) { }

    /**
     * @param User $user
     */
    public function __invoke(UserInterface $user, Request $request, string $tenantId,): Response
    {
        try {
            if ($cancelledTasks = $this->cancelledTasksMonitor->fromRequest($request)) {
                return $this->responder->createJsonResponse(
                    $cancelledTasks
                );
            }
        } catch (BadRequestHttpException $exception) {
            throw new BadRequestHttpException($exception->getMessage(), $exception);
        } catch (Throwable $exception) {
            throw new HttpException(
                Response::HTTP_INTERNAL_SERVER_ERROR,
                sprintf(
                    '[T:%s] Tasks reassigment error: `%s`',
                    $tenantId,
                    $user->getUsername(),
                ),
                $exception
            );
        }

        $taskType = $this->validator->getTaskType($request);

        try {
            $this->taskSubmitter->submitTasksOfUserLti($user, $taskType, $tenantId);
        } catch (DeliveryNotFoundException $exception) {
            throw new NotFoundHttpException($exception->getMessage());
        } catch (TaskSubmitterException $exception) {
            throw new ConflictHttpException($exception->getMessage());
        } catch (Throwable $exception) {
            throw new HttpException(
                Response::HTTP_INTERNAL_SERVER_ERROR,
                sprintf(
                    '[T:%s] Failed to submit tasks for user `%s`: %s',
                    $tenantId,
                    $user->getUsername(),
                    $exception->getMessage()
                ),
                $exception
            );
        }

        return $this->responder->createJsonResponse(
            ['success' => true],
            Response::HTTP_ACCEPTED
        );
    }
}
