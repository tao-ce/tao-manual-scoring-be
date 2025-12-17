<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Action\DeliveryExecutionScoring;

use App\Action\SecurityActionTrait;
use App\Domain\Entity\DeliveryExecutionScoring;
use App\Domain\ValueObject\Id\DeliveryExecutionScoringId;
use App\Repository\DeliveryExecutionScoringRepository;
use App\Responder\SerializerResponder;
use App\Security\Voter\DeliveryExecutionScoringVoter;
use App\Service\DeliveryExecutionScoring\DeliveryExecutionScoringUpdater;
use App\Validator\DeliveryExecutionScoring\UpdateDeliveryExecutionScoringRequestValidator;
use App\Validator\Exception\RequestValidationException;
use Exception;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Security;

final class UpdateDeliveryExecutionScoringAction
{
    use SecurityActionTrait;

    public function __construct(
        private readonly SerializerResponder                            $responder,
        private readonly DeliveryExecutionScoringRepository             $deliveryExecutionScoringRepository,
        private readonly DeliveryExecutionScoringUpdater                $deliveryExecutionScoringUpdater,
        private readonly UpdateDeliveryExecutionScoringRequestValidator $validator,
        protected Security                                              $security,
        private readonly LoggerInterface                                $logger,
    ) { }

    /**
     * @throws Exception
     */
    public function __invoke(
        Request $request,
        string $id,
        string $tenantId
    ): JsonResponse {

        $deliveryExecutionScoring = $this->findDeliveryExecutionScoring(new DeliveryExecutionScoringId($id), $tenantId);

        try {
            $this->deliveryExecutionScoringUpdater->updateDeliveryExecutionScoringWithValues(
                $deliveryExecutionScoring,
                $this->validator->getNote($request, $deliveryExecutionScoring->getNote()),
                $this->validator->getSuspicious($request, $deliveryExecutionScoring->isSuspicious()),
                $this->validator->getSuspiciousNote($request, $deliveryExecutionScoring->getSuspiciousNote()),
            );

            return $this->responder->createJsonResponse(
                $deliveryExecutionScoring,
            );
        } catch (RequestValidationException $exception) {
            $this->logger->error($exception->getMessage());

            return $this->responder->createJsonResponse(
                ['message' => $exception->getMessage()],
                Response::HTTP_BAD_REQUEST
            );
        }
    }

    private function findDeliveryExecutionScoring(DeliveryExecutionScoringId $id, string $tenantId): DeliveryExecutionScoring
    {
        $deliveryExecutionScoring = $this->deliveryExecutionScoringRepository->find($id->asString());

        if (!$deliveryExecutionScoring) {
            throw new NotFoundHttpException(
                sprintf('[T:%s] DeliveryExecutionScoring with ID "%s" does not exist', $tenantId, $id->asString())
            );
        }

        $this->denyAccessUnlessGranted(
            DeliveryExecutionScoringVoter::CAN_UPDATE,
            $deliveryExecutionScoring,
            sprintf('[T:%s] User is not authorized to update DeliveryExecutionScoring with ID "%s"', $tenantId, $id->asString())
        );

        return $deliveryExecutionScoring;
    }
}
