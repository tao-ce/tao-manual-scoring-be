<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Lti\Payload\Processor;

use App\Domain\Entity\SessionToken;
use App\Lti\Payload\Processor\Exception\LtiPayloadProcessorException;
use App\Lti\Payload\Processor\Exception\ValueObject\LtiPayloadProcessorErrorCode;
use App\Lti\Payload\Processor\LtiPayloadProcessorInterface;
use App\Lti\Payload\Processor\LtiPayloadProcessorRegistry;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayloadInterface;
use PHPUnit\Framework\TestCase;

class LtiPayloadProcessorCollectionTest extends TestCase
{
    public function testComposite(): void
    {
        $payloadStub = $this->createStub(LtiMessagePayloadInterface::class);

        $sessionTokenMock = $this->createMock(SessionToken::class);
        $sessionTokenMock
            ->expects(self::once())
            ->method('appendError')
            ->with(
                false,
                LtiPayloadProcessorErrorCode::fromString($errorCode = 'foo'),
                ($log = 'anything')
            )
            ->willReturnSelf();

        $processor1 = $this->createMock(LtiPayloadProcessorInterface::class);
        $processor1
            ->expects(self::once())
            ->method('process')
            ->with($payloadStub, $sessionTokenMock);

        $processor2 = $this->createMock(LtiPayloadProcessorInterface::class);
        $processor2
            ->expects(self::once())
            ->method('process')
            ->with($payloadStub, $sessionTokenMock)
            ->willThrowException(
                $exception = new LtiPayloadProcessorException(
                    $log,
                    false,
                    LtiPayloadProcessorErrorCode::fromString($errorCode)
                )
            );

        $processor3 = $this->createMock(LtiPayloadProcessorInterface::class);
        $processor3
            ->expects(self::never())
            ->method('process');

        $subject = new LtiPayloadProcessorRegistry([
            $processor1,
            $processor2,
            $processor3,
        ]);

        $this->expectException(get_class($exception));
        $this->expectExceptionMessage($exception->getMessage());

        $subject->process($payloadStub, $sessionTokenMock);
    }
}
