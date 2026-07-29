<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Serializer\Normalizer;

use App\Domain\Entity\SessionToken;
use App\Lti\Payload\Processor\Exception\ValueObject\LtiPayloadProcessorErrorCode;
use InvalidArgumentException;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

class SessionTokenNormalizer implements NormalizerInterface
{
    public const CONTEXT_VIEW = 'view';
    public const CONTEXT_VIEW_ERRORS = 'errors';

    /** @param SessionToken $sessionToken */
    public function normalize($sessionToken, ?string $format = null, array $context = []): array
    {
        if (($context[self::CONTEXT_VIEW] ?? null) == self::CONTEXT_VIEW_ERRORS) {
            return $this->normalizeErrors($sessionToken);
        }

        throw new InvalidArgumentException('Normalizer context is not specified or not supported');
    }

    public function supportsNormalization($data, ?string $format = null, array $context = []): bool
    {
        return $data instanceof SessionToken;
    }

    public function getSupportedTypes(?string $format): array
    {
        return [
            SessionToken::class => true
        ];
    }

    private function normalizeErrors(SessionToken $sessionToken): array
    {
        $normalizedData = [];

        $data = $this->extractData($sessionToken);
        if (!empty($data)) {
            $normalizedData['data'] = $data;
        }

        /**
         * @var bool $recoverable
         * @var LtiPayloadProcessorErrorCode $errorCode
         * @var string $log
         * @var array $errorData
         */
        [$recoverable, $errorCode, $log, $errorData] = $sessionToken->getError();

        $normalizedData['error'] = [
            'recoverable' => $recoverable,
            'code' => $errorCode->asString(),
            'log' => $log,
            'error_data' => $errorData,
        ];

        return $normalizedData;
    }

    private function extractData(SessionToken $sessionToken): array
    {
        $data = [];

        $language = $sessionToken->getDatum('language');
        if (!empty($language)) {
            $data['language'] = $language;
        }

        $ltiResourceLink = $sessionToken->getDatum('ltiResourceLink');
        if (!empty($ltiResourceLink)) {
            $data['ltiResourceLink'] = $ltiResourceLink;
        }

        return $data;
    }
}
