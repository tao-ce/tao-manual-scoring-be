<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Action\Auth\Jwt;

use App\Domain\Exception\SessionTokenNotFoundException;
use App\Domain\ValueObject\Id\SessionTokenId;
use App\Repository\SessionTokenRepository;
use App\Responder\SerializerResponder;
use App\Serializer\Normalizer\SessionTokenNormalizer;
use App\Validator\Auth\Jwt\ExchangeTokenRequestValidator;
use Doctrine\ORM\Exception\ORMException;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class ExchangeTokenAction
{
    public function __construct(
        private SessionTokenRepository        $sessionTokenRepository,
        private ExchangeTokenRequestValidator $validator,
        private SerializerResponder           $responder,
        private LoggerInterface               $logger
    ) {}

    public function __invoke(Request $request, string $tenantId): JsonResponse
    {
        try {
            $sessionToken = $this->sessionTokenRepository->findById(
                new SessionTokenId($this->validator->getSessionToken($request))
            );
        } catch (SessionTokenNotFoundException $exception) {
            $this->logger->error('Unable to find Session Token', ['exception' => $exception]);

            return $this->responder->createErrorJsonResponse($exception, Response::HTTP_NOT_FOUND);
        }

        if ($sessionToken->hasErrors()) {
            return $this->responder->createJsonResponse(
                $sessionToken,
                Response::HTTP_BAD_REQUEST,
                [],
                [SessionTokenNormalizer::CONTEXT_VIEW => SessionTokenNormalizer::CONTEXT_VIEW_ERRORS]
            );
        }

        return $this->responder->createJsonResponse([
            '_meta' => $sessionToken->getData(),
        ]);
    }
}
