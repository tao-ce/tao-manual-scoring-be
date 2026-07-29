<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Entity;

use App\Domain\Entity\SessionToken;
use App\Lti\Payload\Processor\Exception\ValueObject\LtiPayloadProcessorErrorCode;
use App\Lti\Payload\Processor\Validator\CustomClaimValidator;
use PHPUnit\Framework\TestCase;

class SessionTokenTest extends TestCase
{
    private const DEFAULT_DATA = [
        'param1' => 'value1',
        'param2' => 'value2',
    ];

    private string $userId;

    private SessionToken $subject;

    protected function setUp(): void
    {
        $this->userId = 'userId';

        $this->subject = new SessionToken();
        $this->subject->setUserId($this->userId);
        $this->subject->setData(self::DEFAULT_DATA);
    }

    public function testCreateSessionTokenWithoutUser(): void
    {
        $this->subject = new SessionToken();

        self::assertSame(null, $this->subject->getUserId());
    }

    public function testGetUserId(): void
    {
        self::assertSame($this->userId, $this->subject->getUserId());
    }

    public function testGetData(): void
    {
        self::assertSame(self::DEFAULT_DATA, $this->subject->getData());
    }

    public function testGetDatum(): void
    {
        self::assertSame(self::DEFAULT_DATA['param1'], $this->subject->getDatum('param1'));
    }

    public function testHasErrors(): void
    {
        self::assertFalse($this->subject->hasErrors());
        $this->subject->appendError(false, LtiPayloadProcessorErrorCode::fromString('foo'), 'oof');
        self::assertTrue($this->subject->hasErrors());
    }

    public function testGetSetErrors(): void
    {
        self::assertNull($this->subject->getErrors());
        $this->subject->appendError(true, LtiPayloadProcessorErrorCode::fromString('foo'), 'oof');
        $this->subject->appendError(false, LtiPayloadProcessorErrorCode::fromString('bar'), 'rab');
        self::assertEquals(
            [
                [true, LtiPayloadProcessorErrorCode::fromString('foo'), 'oof', []],
                [false, LtiPayloadProcessorErrorCode::fromString('bar'), 'rab', []],
            ],
            $this->subject->getErrors()
        );
    }

    public function testGetError(): void
    {
        self::assertNull($this->subject->getErrors());
        $this->subject->appendError(true, LtiPayloadProcessorErrorCode::fromString('foo'), 'oof');
        $this->subject->appendError(false, LtiPayloadProcessorErrorCode::fromString('bar'), 'rab');

        self::assertEquals(
            [
                true,
                LtiPayloadProcessorErrorCode::fromString('foo'),
                'oof',
                [],
            ],
            $this->subject->getError()
        );
    }

    public function testAppendData(): void
    {
        self::assertSame(self::DEFAULT_DATA, $this->subject->getData());

        $this->subject->appendData([
            'param3' => 'value3',
            'param4' => 'value4',
        ]);

        $data = $this->subject->getData();
        self::assertSame('value1', $data['param1']);
        self::assertSame('value2', $data['param2']);
        self::assertSame('value3', $data['param3']);
        self::assertSame('value4', $data['param4']);
    }

    public function testHydrateFromClaimData(): void
    {
        self::assertSame(self::DEFAULT_DATA, $this->subject->getData());

        $this->subject->hydrateFromClaimData([
            CustomClaimValidator::DATA_SCORING_STRATEGY => 'value3',
            CustomClaimValidator::DATA_SCORING_STRATEGY_SETTINGS => ['value4'],
            CustomClaimValidator::DATA_IS_APPEAL => true,
            CustomClaimValidator::DATA_SCORING_MODE => 'item',
        ]);

        $data = $this->subject->getData();
        self::assertSame('value1', $data['param1']);
        self::assertSame('value2', $data['param2']);
        self::assertArrayNotHasKey(CustomClaimValidator::DATA_SCORING_STRATEGY, $data);
        self::assertArrayNotHasKey(CustomClaimValidator::DATA_SCORING_STRATEGY_SETTINGS, $data);
        self::assertArrayNotHasKey(CustomClaimValidator::DATA_SCORING_MODE, $data);
        self::assertArrayNotHasKey(CustomClaimValidator::DATA_IS_APPEAL, $data);
        self::assertTrue($this->subject->isAppeal());
        self::assertSame('value3', $this->subject->getScoringStrategy());
        self::assertSame(['value4'], $this->subject->getScoringStrategySettings());
    }
}
