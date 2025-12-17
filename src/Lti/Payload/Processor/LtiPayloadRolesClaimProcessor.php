<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Lti\Payload\Processor;

use App\Domain\Entity\SessionToken;
use App\Lti\Payload\Processor\Exception\LtiPayloadProcessorException;
use OAT\Library\Lti1p3Core\Exception\LtiException;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayloadInterface;

final class LtiPayloadRolesClaimProcessor implements LtiPayloadProcessorInterface
{
    private const ROLE_INSTRUCTOR = 'http://purl.imsglobal.org/vocab/lis/v2/institution/person#Instructor';

    public function process(LtiMessagePayloadInterface $payload, SessionToken $sessionToken): void
    {
        try {
            $roles = $payload->getRoles();
        } catch (LtiException $exception) {
            throw LtiPayloadProcessorException::fromMissingRolesClaim();
        }

        $this->ensureRolesAreCorrect($roles);
    }

    /**
     * @param string[] $roles
     * @throws LtiPayloadProcessorException
     */
    private function ensureRolesAreCorrect(array $roles): void
    {
        if (empty($roles)) {
            throw LtiPayloadProcessorException::fromEmptyRolesClaim();
        }

        if (!in_array(self::ROLE_INSTRUCTOR, $roles)) {
            throw LtiPayloadProcessorException::fromMissingRole(self::ROLE_INSTRUCTOR);
        }
    }

    public static function getPriority(): int
    {
        return 128;
    }
}
