<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Lti\Payload\Processor\Exception;

use App\Lti\Payload\Processor\Exception\LtiPayloadProcessorException;
use App\Lti\Payload\Processor\Exception\ValueObject\LtiPayloadProcessorErrorCode;
use PHPUnit\Framework\TestCase;

class LtiPayloadProcessorExceptionTest extends TestCase
{
    private const RECOVERABLE = true;
    private const ERROR_CODE = 'foo';

    /** @var LtiPayloadProcessorException */
    private $subject;

    protected function setUp(): void
    {
        $this->subject = new LtiPayloadProcessorException(
            'anything',
            self::RECOVERABLE,
            LtiPayloadProcessorErrorCode::fromString(self::ERROR_CODE)
        );
    }

    public function testGetters(): void
    {
        self::assertSame(self::RECOVERABLE, $this->subject->isRecoverable());
        self::assertSame(self::ERROR_CODE, $this->subject->getErrorCode()->asString());
    }

    public function testFromEmptyCustomClaim(): void
    {
        $exception = LtiPayloadProcessorException::fromEmptyCustomClaim();
        self::assertFalse($exception->isRecoverable());

        $this->expectException(LtiPayloadProcessorException::class);
        $this->expectExceptionMessage('Empty `https://purl.imsglobal.org/spec/lti/claim/custom` claim');

        throw $exception;
    }

    public function testFromInvalidParameter(): void
    {
        $exception = LtiPayloadProcessorException::fromInvalidParameter('foo');
        self::assertFalse($exception->isRecoverable());

        $this->expectException(LtiPayloadProcessorException::class);
        $this->expectExceptionMessage('Invalid `foo` parameter');

        throw $exception;
    }

    public function testFromMissingRolesClaim(): void
    {
        $exception = LtiPayloadProcessorException::fromMissingRolesClaim();
        self::assertFalse($exception->isRecoverable());

        $this->expectException(LtiPayloadProcessorException::class);
        $this->expectExceptionMessage('Missing `https://purl.imsglobal.org/spec/lti/claim/custom` claim');

        throw $exception;
    }

    public function testFromEmptyRolesClaim(): void
    {
        $exception = LtiPayloadProcessorException::fromEmptyRolesClaim();
        self::assertFalse($exception->isRecoverable());

        $this->expectException(LtiPayloadProcessorException::class);
        $this->expectExceptionMessage('Empty `https://purl.imsglobal.org/spec/lti/claim/custom` claim');

        throw $exception;
    }

    public function testFromMissingRole(): void
    {
        $exception = LtiPayloadProcessorException::fromMissingRole($role = 'foo');
        self::assertFalse($exception->isRecoverable());

        $this->expectException(LtiPayloadProcessorException::class);
        $this->expectExceptionMessage(sprintf('Missing `%s` role', $role));

        throw $exception;
    }

    public function testFromMissingUserIdentity(): void
    {
        $exception = LtiPayloadProcessorException::fromMissingUserIdentity();
        self::assertFalse($exception->isRecoverable());

        $this->expectException(LtiPayloadProcessorException::class);
        $this->expectExceptionMessage('Missing `sub` claim');

        throw $exception;
    }

    public function testFromInvalidAudienceClaim(): void
    {
        $exception = LtiPayloadProcessorException::fromInvalidAudienceClaim();
        self::assertFalse($exception->isRecoverable());

        $this->expectException(LtiPayloadProcessorException::class);
        $this->expectExceptionMessage('Missing `aud` claim');

        throw $exception;
    }

    public function testFromInvalidTenant(): void
    {
        $exception = LtiPayloadProcessorException::fromInvalidTenant($tenantId = 'bar');
        self::assertFalse($exception->isRecoverable());

        $this->expectException(LtiPayloadProcessorException::class);
        $this->expectExceptionMessage(sprintf('Unknown tenant with id `%s`', $tenantId));

        throw $exception;
    }

    public function testFromInvalidUser(): void
    {
        $exception = LtiPayloadProcessorException::fromInvalidUser($username = 'foo', $tenantId = 'bar');
        self::assertFalse($exception->isRecoverable());

        $this->expectException(LtiPayloadProcessorException::class);
        $this->expectExceptionMessage(sprintf('Unknown user with username `%s` and tenant `%s`', $username, $tenantId));

        throw $exception;
    }

    public function testFromExistingNonLtiUser(): void
    {
        $exception = LtiPayloadProcessorException::fromExistingNonLtiUser($username = 'foo', $tenantId = 'bar');
        self::assertFalse($exception->isRecoverable());

        $this->expectException(LtiPayloadProcessorException::class);
        $this->expectExceptionMessage(sprintf('There is already a non LTI user with username `%s` and tenant `%s`', $username, $tenantId));

        throw $exception;
    }

    public function testFromEmptyDeliveryIdsAndTestTakerIds(): void
    {
        $exception = LtiPayloadProcessorException::fromEmptyDeliveryIdsAndTestTakerIds();
        self::assertFalse($exception->isRecoverable());

        $this->expectException(LtiPayloadProcessorException::class);
        $this->expectExceptionMessage(LtiPayloadProcessorException::EMPTY_DELIVERY_IDS_AND_TEST_TAKER_IDS_TEXT);

        throw $exception;
    }

    public function testFromEmptyDeliveryIds(): void
    {
        $exception = LtiPayloadProcessorException::fromEmptyDeliveryIds();
        self::assertFalse($exception->isRecoverable());

        $this->expectException(LtiPayloadProcessorException::class);
        $this->expectExceptionMessage(LtiPayloadProcessorException::EMPTY_DELIVERY_IDS_TEXT);

        throw $exception;
    }

    public function testFromEmptyTestTakerIds(): void
    {
        $exception = LtiPayloadProcessorException::fromEmptyTestTakerIds();
        self::assertFalse($exception->isRecoverable());

        $this->expectException(LtiPayloadProcessorException::class);
        $this->expectExceptionMessage(LtiPayloadProcessorException::EMPTY_TEST_TAKER_IDS_TEXT);

        throw $exception;
    }

    public function testFromMissingTasks(): void
    {
        $exception = LtiPayloadProcessorException::fromMissingTasks();
        self::assertTrue($exception->isRecoverable());

        $this->expectException(LtiPayloadProcessorException::class);
        $this->expectExceptionMessage('No tasks to be assigned');

        throw $exception;
    }
}
