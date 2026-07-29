<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Lti\Payload\Processor;

use App\Domain\Entity\SessionToken;
use App\Lti\Payload\Processor\Exception\LtiPayloadProcessorException;
use App\Lti\Payload\Processor\Validator\CustomClaimValidator;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayloadInterface;

final class LtiPayloadCustomClaimProcessor implements LtiPayloadProcessorInterface
{
    private CustomClaimValidator $customClaimValidator;

    public function __construct(CustomClaimValidator $customClaimValidator)
    {
        $this->customClaimValidator = $customClaimValidator;
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function process(LtiMessagePayloadInterface $payload, SessionToken $sessionToken): void
    {
        $customClaim = $payload->getCustom();
        if (empty($customClaim)) {
            throw LtiPayloadProcessorException::fromEmptyCustomClaim();
        }

        $denormalizeClaimData = $this->denormalizeClaimData($customClaim);
        $this->customClaimValidator->validate($denormalizeClaimData, $sessionToken->getUserId());
        $appendData = $sessionToken->hydrateFromClaimData($denormalizeClaimData);
        $sessionToken->appendData($appendData);
    }

    private function denormalizeClaimData(array $data): array
    {
        array_walk_recursive($data, static function (&$value): void {
            if (!is_string($value)) {
                return;
            }

            $decodedValue = json_decode($value, true, 512, JSON_BIGINT_AS_STRING);
            if (json_last_error() || (INF === $decodedValue)) {
                return;
            }

            $value = $decodedValue;
        });

        return $data;
    }

    public static function getPriority(): int
    {
        return 0;
    }
}
