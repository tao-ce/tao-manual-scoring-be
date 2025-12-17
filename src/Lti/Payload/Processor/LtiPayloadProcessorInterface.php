<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Lti\Payload\Processor;

use App\Domain\Entity\SessionToken;
use App\Lti\Payload\Processor\Exception\LtiPayloadProcessorException;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayloadInterface;

interface LtiPayloadProcessorInterface
{
    /** @throws LtiPayloadProcessorException */
    public function process(LtiMessagePayloadInterface $payload, SessionToken $sessionToken): void;

    /**
     * @note It's recommended to keep priorities between -256 and 256.
     */
    public static function getPriority(): int;
}
