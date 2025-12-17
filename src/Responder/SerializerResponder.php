<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Responder;

use App\Domain\Exception\ErrorCodeAwareExceptionInterface;
use App\HttpKernel\Exception\HttpTranslatableExceptionInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\Serializer\SerializerInterface;
use Throwable;

class SerializerResponder
{
    private SerializerInterface $serializer;
    private bool $applicationDebug;

    public function __construct(
        SerializerInterface $serializer,
        bool $applicationDebug = false
    ) {
        $this->serializer = $serializer;
        $this->applicationDebug = $applicationDebug;
    }

    public function createJsonResponse(
        $data,
        int $statusCode = Response::HTTP_OK,
        array $headers = [],
        array $serializerContext = []
    ): JsonResponse {
        return JsonResponse::fromJsonString(
            $this->serializer->serialize($data, 'json', $serializerContext),
            $statusCode,
            $headers
        );
    }

    public function createErrorJsonResponse(
        Throwable $exception,
        int $statusCode = Response::HTTP_INTERNAL_SERVER_ERROR,
        array $headers = [],
        array $serializerContext = []
    ): JsonResponse {
        $content = ['message' => $exception->getMessage()];

        if ($this->applicationDebug) {
            $content['trace'] = $exception->getTraceAsString();
        }

        if ($exception instanceof HttpTranslatableExceptionInterface) {
            $content['translation'] = [
                'key' => $exception->getTranslationKey(),
                'params' => $exception->getTranslationParams(),
            ];
        }

        $prev = $exception->getPrevious();

        if ($prev instanceof ErrorCodeAwareExceptionInterface && !empty($prev->getErrorCode())) {
            $content['errorCode'] = $prev->getErrorCode();
        }

        return JsonResponse::fromJsonString(
            $this->serializer->serialize(['error' => $content], 'json', $serializerContext),
            $exception instanceof HttpExceptionInterface ? $exception->getStatusCode() : $statusCode,
            $exception instanceof HttpExceptionInterface ? $exception->getHeaders() : $headers
        );
    }
}
