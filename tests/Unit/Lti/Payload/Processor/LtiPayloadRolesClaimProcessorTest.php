<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Lti\Payload\Processor;

use App\Domain\Entity\SessionToken;
use App\Lti\Payload\Processor\Exception\LtiPayloadProcessorException;
use App\Lti\Payload\Processor\LtiPayloadRolesClaimProcessor;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayload;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayloadInterface;
use OAT\Library\Lti1p3Core\Security\Jwt\TokenInterface;
use OAT\Library\Lti1p3Core\Util\Collection\Collection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class LtiPayloadRolesClaimProcessorTest extends TestCase
{
    private const CLAIM_LTI_ROLES = 'https://purl.imsglobal.org/spec/lti/claim/roles';
    private const INSTRUCTOR_ROLE = 'http://purl.imsglobal.org/vocab/lis/v2/institution/person#Instructor';

    /** @var TokenInterface */
    private $tokenMock;

    /** @var LtiMessagePayloadInterface|MockObject */
    private $payloadMock;

    /** @var SessionToken|MockObject */
    private $sessionTokenMock;

    /** @var LtiPayloadRolesClaimProcessor */
    private $subject;

    protected function setUp(): void
    {
        $this->tokenMock = $this->createMock(TokenInterface::class);
        $this->payloadMock = $this->createTestProxy(LtiMessagePayload::class, [$this->tokenMock]);
        $this->sessionTokenMock = $this->createMock(SessionToken::class);

        $this->subject = new LtiPayloadRolesClaimProcessor();
    }

    public function testItDoesNothingOnValidData(): void
    {
        $this->tokenMock
            ->method('getClaims')
            ->willReturn((new Collection())->add([
                self::CLAIM_LTI_ROLES => [
                    'foo',
                    self::INSTRUCTOR_ROLE,
                    'bar',
                ],
            ]));

        $this->sessionTokenMock
            ->expects(self::never())
            ->method('appendData');

        $this->subject->process($this->payloadMock, $this->sessionTokenMock);
    }

    /**
     * @dataProvider claimInvalidDataProvider
     */
    public function testItDoesNothingIfClaimDataIsInvalid($claimData, string $expectedExceptionMessage): void
    {
        $this->expectExceptionMessage(LtiPayloadProcessorException::class);
        $this->expectExceptionMessage($expectedExceptionMessage);

        $this->tokenMock
            ->method('getClaims')
            ->willReturn((new Collection())->add([
                self::CLAIM_LTI_ROLES => $claimData,
            ]));

        $this->subject->process($this->payloadMock, $this->sessionTokenMock);
    }

    public function claimInvalidDataProvider(): array
    {
        return [
            'claim-data-empty-array' => [
                [],
                'Empty `https://purl.imsglobal.org/spec/lti/claim/custom`'
            ],
            'no-instructor-role' => [
                ['foo', 'bar', 'baz'],
                'Missing `http://purl.imsglobal.org/vocab/lis/v2/institution/person#Instructor` role'
            ],
        ];
    }
}
