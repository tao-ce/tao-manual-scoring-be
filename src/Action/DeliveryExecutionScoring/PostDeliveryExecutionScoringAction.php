<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2026 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Action\DeliveryExecutionScoring;

use App\Repository\SessionTokenRepository;
use App\Repository\TaskRepository;
use App\Responder\SerializerResponder;
use App\Service\DeliveryExecutionScoring\DeliveryExecutionScoringCreator;
use App\Service\Session\SessionInterruptionChecker;
use App\Service\Task\TaskStatusUpdater;
use App\Validator\DeliveryExecutionScoring\PostDeliveryExecutionScoringRequestValidator;
use Carbon\Carbon;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Exception\ORMException;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Security\Core\User\UserInterface;
use Throwable;
readonly class PostDeliveryExecutionScoringAction
{
    public function __construct(
        private PostDeliveryExecutionScoringRequestValidator    $validator,
        private DeliveryExecutionScoringCreator                 $deliveryExecutionScoringCreator,
        private TaskStatusUpdater                               $taskStatusUpdater,
        private TaskRepository                                  $taskRepository,
        private SessionInterruptionChecker                      $sessionInterruptionChecker,
        private EntityManagerInterface                          $entityManager,
        private SerializerResponder                             $responder,
        private LoggerInterface                                 $logger,
    ) { }

    /**
     * @throws ORMException
     */
    public function __invoke(Request $request, UserInterface $user, string $tenantId): JsonResponse
    {
        try {
            $this->entityManager->beginTransaction();

            $notEnoughBasisForAssessment = $this->validator->getNotEnoughBasisForAssessment($request);
            $deliveryExecutionId = $this->validator->getDeliveryExecutionId($request);

            $username = $user->getUsername();
            $sessionToken = $this->sessionInterruptionChecker->check($username, $tenantId);

            $deliveryExecutionScoring = $this->deliveryExecutionScoringCreator
                ->create(
                    $username,
                    $deliveryExecutionId,
                    $this->validator->getNote($request),
                    $this->validator->getSuspicious($request),
                    $this->validator->getSuspiciousNote($request),
                    $notEnoughBasisForAssessment,
                    $this->validator->getNotEnoughBasisForAssessmentNote($request),
                    $sessionToken->isAppeal(),
                    $tenantId,
                );

            if ($notEnoughBasisForAssessment) {
                $this->updateTasksToScored($username, $deliveryExecutionId);
            }

            $this->entityManager->commit();

        } catch (Throwable $exception) {
            $this->logger->error($exception->getMessage());
            $this->entityManager->rollback();

            throw new BadRequestHttpException($exception->getMessage());
        }

        return $this->responder->createJsonResponse(
            $deliveryExecutionScoring,
            Response::HTTP_CREATED
        );
    }

    public function updateTasksToScored(string $username, string $deliveryExecutionId): void
    {
        $tasks = $this->taskRepository->findAllByDeliveryExecutionIdAndScorer($username, $deliveryExecutionId);

        foreach ($tasks as $task) {
            $task
                ->setScoredAt(Carbon::now())
                ->setSubmittedAt(null);
        }

        $this->taskStatusUpdater->updateStatusScored(...$tasks);
    }
}
