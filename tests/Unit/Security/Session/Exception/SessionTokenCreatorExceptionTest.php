<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Security\Session\Exception;

use App\Lti\Payload\Processor\Exception\LtiPayloadProcessorException;
use App\Security\Session\Exception\SessionTokenCreatorException;
use PHPUnit\Framework\TestCase;

class SessionTokenCreatorExceptionTest extends TestCase
{
    public function testFromInvalidAudienceClaim(): void
    {
        $this->expectException(LtiPayloadProcessorException::class);
        $this->expectExceptionMessage('Missing `aud` claim');

        throw LtiPayloadProcessorException::fromInvalidAudienceClaim();
    }

    public function testFromInvalidTenant(): void
    {
        $this->expectException(LtiPayloadProcessorException::class);
        $this->expectExceptionMessage('Unknown tenant with id `foo`');

        throw LtiPayloadProcessorException::fromInvalidTenant('foo');
    }

    public function testFromInvalidUser(): void
    {
        $this->expectException(LtiPayloadProcessorException::class);
        $this->expectExceptionMessage('Unknown user with username `foo` and tenant `bar`');

        throw LtiPayloadProcessorException::fromInvalidUser('foo', 'bar');
    }

    public function testFromCreate(): void
    {
        $this->expectException(SessionTokenCreatorException::class);
        $this->expectExceptionMessage('Unable to create session token');

        throw SessionTokenCreatorException::fromCreate(new \Exception('foo'));
    }
}
