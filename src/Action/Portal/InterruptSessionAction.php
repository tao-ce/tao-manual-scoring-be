<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2026 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Action\Portal;

use App\Domain\Entity\SessionToken;
use App\Repository\SessionTokenRepository;
use App\Responder\SerializerResponder;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

readonly class InterruptSessionAction
{
    public function __construct(
        private SerializerResponder $responder,
        private SessionTokenRepository $sessionTokenRepository
    ) {
    }

    public function __invoke(Request $request, string $tenantId, string $externalSessionId): JsonResponse
    {
        $sessions = $this->sessionTokenRepository->findSessionTokensByExternalSessionId($tenantId, $externalSessionId);
        if ($sessions === []) {
            return $this->responder->createJsonResponse(
                [
                    'message' => 'No sessions found to interrupt.',
                    'tenantId' => $tenantId,
                    'externalSessionId' => $externalSessionId,
                ]
            );
        }

        $interruptedCount = 0;
        /** @var SessionToken $session */
        foreach ($sessions as $session) {
            if ($session->isInterrupted()) {
                continue;
            }

            $session->setIsInterrupted(true);
            $interruptedCount++;
        }

        if ($interruptedCount === 0) {
            return $this->responder->createJsonResponse(
                [
                    'message' => 'No active sessions found to interrupt.',
                    'tenantId' => $tenantId,
                    'externalSessionId' => $externalSessionId,
                ]
            );
        }

        $this->sessionTokenRepository->flush();

        return $this->responder->createJsonResponse(
            [
                'message' => 'Active scoring sessions interrupted successfully.',
                'tenantId' => $tenantId,
                'externalSessionId' => $externalSessionId,
                'interruptedCount' => $interruptedCount
            ]
        );
    }
}
