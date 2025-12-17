<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Lti\Payload\Processor;

use App\Domain\Entity\SessionToken;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayloadInterface;

final class LtiPayloadResourceLinkTitleClaimProcessor implements LtiPayloadProcessorInterface
{
    private const SESSION_TOKEN_KEY_LTI_RESOURCE_LABEL = 'ltiResourceLabel';

    public function process(LtiMessagePayloadInterface $payload, SessionToken $sessionToken): void
    {
        $resourceLink = $payload->getResourceLink();
        if (null === $resourceLink) {
            return;
        }

        $title = $resourceLink->getTitle();
        if (null === $title) {
            return;
        }

        $sessionToken->appendData([
            self::SESSION_TOKEN_KEY_LTI_RESOURCE_LABEL => $title,
        ]);
    }

    public static function getPriority(): int
    {
        return 256;
    }
}
