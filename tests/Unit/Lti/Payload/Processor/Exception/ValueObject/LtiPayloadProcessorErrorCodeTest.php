<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Lti\Payload\Processor\Exception\ValueObject;

use App\Lti\Payload\Processor\Exception\ValueObject\LtiPayloadProcessorErrorCode;
use PHPUnit\Framework\TestCase;

class LtiPayloadProcessorErrorCodeTest extends TestCase
{
    public function testFromString(): void
    {
        self::assertSame('foo', LtiPayloadProcessorErrorCode::fromString('foo')->asString());
    }

    public function testInvalidResponseSelection(): void
    {
        self::assertSame(
            'invalid_response_selection',
            LtiPayloadProcessorErrorCode::invalidResponseSelection()->asString()
        );
    }

    public function testInvalidRole(): void
    {
        self::assertSame(
            'invalid_role',
            LtiPayloadProcessorErrorCode::invalidRole()->asString()
        );
    }

    public function testInvalidResponseAssignment(): void
    {
        self::assertSame(
            'invalid_response_assignment',
            LtiPayloadProcessorErrorCode::invalidResponseAssignment()->asString()
        );
    }

    public function testDeliveryExecutionIdNotFound(): void
    {
        self::assertSame(
            'delivery_execution_id_not_found',
            LtiPayloadProcessorErrorCode::deliveryExecutionIdNotFound()->asString()
        );
    }

    public function testInvalidDeliveryExecutionIdNotFound(): void
    {
        self::assertSame(
            'invalid_delivery_execution_id',
            LtiPayloadProcessorErrorCode::invalidDeliveryExecutionId()->asString()
        );
    }

    public function testEmptyDeliveryIdsAndTestTakerIds(): void
    {
        self::assertSame(
            LtiPayloadProcessorErrorCode::EMPTY_DELIVERY_IDS_AND_TEST_TAKER_IDS_CODE,
            LtiPayloadProcessorErrorCode::emptyDeliveryIdsAndTestTakerIds()->asString()
        );
    }
    public function testEmptyDeliveryIds(): void
    {
        self::assertSame(
            LtiPayloadProcessorErrorCode::EMPTY_DELIVERY_IDS_CODE,
            LtiPayloadProcessorErrorCode::emptyDeliveryIds()->asString()
        );
    }
    public function testEmptyTestTakersIds(): void
    {
        self::assertSame(
            LtiPayloadProcessorErrorCode::EMPTY_TEST_TAKER_IDS_CODE,
            LtiPayloadProcessorErrorCode::emptyTestTakersIds()->asString()
        );
    }
}
