<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Logger;

use OAT\Bundle\Lti1p3Bundle\Security\Authentication\Token\Message\LtiToolMessageSecurityToken;
use OAT\Library\Lti1p3Core\Message\Payload\MessagePayloadInterface;

class LtiPayloadNormalizer
{
    public function __invoke(array $record): array
    {
        foreach ($record['context'] as &$value) {
            if (!$value instanceof LtiToolMessageSecurityToken) {
                continue;
            }

            $value = $this->normalizeToken($value);
        }

        return $record;
    }

    private function normalizeToken(LtiToolMessageSecurityToken $token): array
    {
        $payload = $token->getPayload();

        if ($payload === null) {
            return [];
        }

        $jwtToken = $payload->getToken();

        return [
            'iss' => $jwtToken->getClaims()->get(MessagePayloadInterface::CLAIM_ISS),
            'aud' => $jwtToken->getClaims()->get(MessagePayloadInterface::CLAIM_AUD),
            'message' => [
                'version' => $payload->getVersion(),
                'messageType' => $payload->getMessageType(),
                'deploymentId' => $payload->getDeploymentId(),
            ],
        ];
    }
}
