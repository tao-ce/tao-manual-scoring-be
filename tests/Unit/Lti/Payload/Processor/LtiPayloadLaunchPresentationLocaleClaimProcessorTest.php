<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Lti\Payload\Processor;

use App\Domain\Entity\SessionToken;
use App\Lti\Payload\Processor\LtiPayloadLaunchPresentationLocaleClaimProcessor;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayload;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayloadInterface;
use OAT\Library\Lti1p3Core\Security\Jwt\TokenInterface;
use OAT\Library\Lti1p3Core\Util\Collection\Collection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class LtiPayloadLaunchPresentationLocaleClaimProcessorTest extends TestCase
{
    private const CLAIM_LTI_LAUNCH_PRESENTATION = 'https://purl.imsglobal.org/spec/lti/claim/launch_presentation';
    private const CLAIM_DATA_KEY_LOCALE = 'locale';

    private const SESSION_TOKEN_KEY_LTI_LANGUAGE = 'language';

    /** @var TokenInterface */
    private $tokenMock;

    /** @var LtiMessagePayloadInterface|MockObject */
    private $payloadMock;

    /** @var SessionToken|MockObject */
    private $sessionTokenMock;

    /** @var LtiPayloadLaunchPresentationLocaleClaimProcessor */
    private $subject;

    protected function setUp(): void
    {
        $this->tokenMock = $this->createMock(TokenInterface::class);
        $this->payloadMock = $this->createTestProxy(LtiMessagePayload::class, [$this->tokenMock]);
        $this->sessionTokenMock = $this->createMock(SessionToken::class);

        $this->subject = new LtiPayloadLaunchPresentationLocaleClaimProcessor();
    }

    public function testItExtractsClaimDataProperly(): void
    {
        $locale = 'en-GB';

        $this->tokenMock
            ->method('getClaims')
            ->willReturn((new Collection())->add([
                self::CLAIM_LTI_LAUNCH_PRESENTATION => [
                    self::CLAIM_DATA_KEY_LOCALE => $locale,
                    'param1' => 'value1',
                    'param2' => 'value2',
                ],
            ]));

        $this->sessionTokenMock
            ->expects(self::once())
            ->method('appendData')
            ->with([
                self::SESSION_TOKEN_KEY_LTI_LANGUAGE => $locale,
            ]);

        $this->subject->process($this->payloadMock, $this->sessionTokenMock);
    }

    /**
     * @dataProvider claimInvalidDataProvider
     */
    public function testItDoesNothingIfClaimDataIsInvalid($claimData): void
    {
        $this->tokenMock
            ->method('getClaims')
            ->willReturn((new Collection())->add([
                self::CLAIM_LTI_LAUNCH_PRESENTATION => $claimData,
            ]));

        $this->sessionTokenMock
            ->expects(self::never())
            ->method('appendData');

        $this->subject->process($this->payloadMock, $this->sessionTokenMock);
    }

    public function claimInvalidDataProvider(): array
    {
        return [
            'claim-data-empty-array' => [[]],
            'property-does-not-exist' => [
                ['param1' => 'value1'],
            ],
            'property-value-is-null' => [
                [self::CLAIM_DATA_KEY_LOCALE => null],
            ],
        ];
    }
}
