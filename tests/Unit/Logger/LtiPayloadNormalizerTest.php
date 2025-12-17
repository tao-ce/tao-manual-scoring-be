<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Logger;

use App\Logger\LtiPayloadNormalizer;
use OAT\Bundle\Lti1p3Bundle\Security\Authentication\Token\Message\LtiToolMessageSecurityToken;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayloadInterface;
use OAT\Library\Lti1p3Core\Security\Jwt\TokenInterface;
use OAT\Library\Lti1p3Core\Util\Collection\Collection;
use PHPUnit\Framework\TestCase;

class LtiPayloadNormalizerTest extends TestCase
{
    /** @var LtiPayloadNormalizer */
    private $subject;

    protected function setUp(): void
    {
        $this->subject = new LtiPayloadNormalizer();
    }

    public function testItNormalizesTokenProperly(): void
    {
        $jwtTokenMock = $this->createMock(TokenInterface::class);

        $claimCollection = new Collection();
        $claimCollection->set('iss', $iss = 'foo');
        $claimCollection->set('aud', $aud = 'bar');
        $jwtTokenMock
            ->method('getClaims')
            ->willReturn($claimCollection);

        $payloadMock = $this->createMock(LtiMessagePayloadInterface::class);
        $payloadMock
            ->method('getToken')
            ->willReturn($jwtTokenMock);

        $payloadMock
            ->expects(self::once())
            ->method('getVersion')
            ->willReturn($version = 'message-version');
        $payloadMock
            ->expects(self::once())
            ->method('getMessageType')
            ->willReturn($messageType = 'message-type');
        $payloadMock
            ->expects(self::once())
            ->method('getDeploymentId')
            ->willReturn($deploymentId = 'deployment-id');

        $tokenMock = $this->createMock(LtiToolMessageSecurityToken::class);
        $tokenMock
            ->expects(self::once())
            ->method('getPayload')
            ->willReturn($payloadMock);

        self::assertSame(
            [
                'context' => [
                    'token' => [
                        'iss' => $iss,
                        'aud' => $aud,
                        'message' => [
                            'version' => $version,
                            'messageType' => $messageType,
                            'deploymentId' => $deploymentId,
                        ],
                    ],
                ],
            ],
            $this->subject->__invoke(['context' => ['token' => $tokenMock]])
        );
    }

    public function testProcessorNoChanges(): void
    {
        self::assertSame(
            $record = ['context' => ['foo', 'bar', 'baz']],
            $this->subject->__invoke($record)
        );
    }
}
