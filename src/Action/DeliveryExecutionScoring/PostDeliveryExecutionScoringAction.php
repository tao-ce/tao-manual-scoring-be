<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Action\DeliveryExecutionScoring;

use App\Responder\SerializerResponder;
use App\Service\DeliveryExecutionScoring\Exception\DeliveryExecutionScoringAlreadyExistsException;
use App\Service\DeliveryExecutionScoring\DeliveryExecutionScoringCreator;
use App\Validator\DeliveryExecutionScoring\PostDeliveryExecutionScoringRequestValidator;
use App\Validator\Exception\RequestValidationException;
use Doctrine\ORM\Exception\ORMException;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Security\Core\User\UserInterface;

readonly class PostDeliveryExecutionScoringAction
{
    public function __construct(
        private PostDeliveryExecutionScoringRequestValidator $validator,
        private DeliveryExecutionScoringCreator $deliveryExecutionScoringCreator,
        private SerializerResponder $responder,
        private LoggerInterface $logger,
    ) { }

    /**
     * @throws ORMException
     */
    public function __invoke(Request $request, UserInterface $user, string $tenantId): JsonResponse
    {
        try {
            $deliveryExecutionScoring = $this->deliveryExecutionScoringCreator
                ->create(
                    $user->getUsername(),
                    $this->validator->getDeliveryExecutionId($request),
                    $this->validator->getNote($request),
                    $this->validator->getSuspicious($request),
                    $this->validator->getSuspiciousNote($request),
                    $tenantId,
                );
        } catch (DeliveryExecutionScoringAlreadyExistsException | RequestValidationException $exception) {
            $this->logger->error($exception->getMessage());

            throw new BadRequestHttpException($exception->getMessage());
        }

        return $this->responder->createJsonResponse(
            $deliveryExecutionScoring,
            Response::HTTP_CREATED
        );
    }
}
