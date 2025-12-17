<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Lti\Payload\Processor;

use App\Domain\Entity\SessionToken;
use App\Lti\Payload\Processor\Exception\LtiPayloadProcessorException;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayloadInterface;

final readonly class LtiPayloadIdentityProcessor implements LtiPayloadProcessorInterface
{
    private const SESSION_TOKEN_REDIRECT_URL = 'redirectUrl';

    public function process(LtiMessagePayloadInterface $payload, SessionToken $sessionToken): void
    {
        $userIdentity = $payload->getUserIdentity();
        if (null === $userIdentity) {
            throw LtiPayloadProcessorException::fromMissingUserIdentity();
        }

        $tenantId = $payload->getClaim('tenant_id');
        if (null === $tenantId) {
            throw LtiPayloadProcessorException::fromInvalidAudienceClaim();
        }

        $identifier = $this->getIdentifier($payload);
        if (null === $identifier) {
            $this->appendRedirectUrlToSession($sessionToken, $tenantId);

            throw LtiPayloadProcessorException::fromMissingUserIdentity();
        }

        try {
            $sessionToken
                ->setUserId($identifier)
                ->setTenantId($tenantId)
            ;

        } catch (LtiPayloadProcessorException $exception) {
            $this->appendRedirectUrlToSession($sessionToken, $tenantId);

            throw $exception;
        }
    }

    public static function getPriority(): int
    {
        return 250;
    }

    private function getIdentifier(LtiMessagePayloadInterface $payload): ?string
    {
        $userIdentity = $payload->getUserIdentity();

        return $userIdentity?->getIdentifier();
    }

    private function appendRedirectUrlToSession(SessionToken $sessionToken, string $tenantId): void
    {
        $sessionToken->appendData([
            self::SESSION_TOKEN_REDIRECT_URL => $tenantId,
        ]);
    }
}
