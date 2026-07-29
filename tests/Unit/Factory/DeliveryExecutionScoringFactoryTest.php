<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

namespace App\Tests\Unit\Factory;

use App\Domain\Entity\DeliveryExecutionScoring;
use App\Factory\DeliveryExecutionScoringFactory;
use PHPUnit\Framework\TestCase;

class DeliveryExecutionScoringFactoryTest extends TestCase
{
    private const USER_ID = 'user_id';
    private const DELIVERY_EXECUTION_ID = 'delivery_execution_id';
    private const NOTE = 'note';
    private const SUSPICIOUS_NOTE = 'suspicious_note';
    private const NOT_ENOUGH_BASIS_FOR_ASSESSMENT_NOTE = 'not_enough_basis_for_assessment_note';
    private DeliveryExecutionScoringFactory $subject;
    public function setUp(): void
    {
        $this->subject = new DeliveryExecutionScoringFactory();
    }

    public function testItCanCreateDeliveryExecutionScoring(): void
    {
        $deliveryExecutionScoringCreated = $this->subject->create(
            self::USER_ID,
            self::DELIVERY_EXECUTION_ID,
            self::NOTE,
            true,
            self::SUSPICIOUS_NOTE,
            true,
            self::NOT_ENOUGH_BASIS_FOR_ASSESSMENT_NOTE,
            true
        );

        $this->assertInstanceOf(DeliveryExecutionScoring::class, $deliveryExecutionScoringCreated);
        $this->assertSame(self::USER_ID, $deliveryExecutionScoringCreated->getUserID());
        $this->assertSame(self::DELIVERY_EXECUTION_ID, $deliveryExecutionScoringCreated->getTaoDeliveryExecutionId());
        $this->assertSame(self::NOTE, $deliveryExecutionScoringCreated->getNote());
        $this->assertTrue($deliveryExecutionScoringCreated->isSuspicious());
        $this->assertSame(self::SUSPICIOUS_NOTE, $deliveryExecutionScoringCreated->getSuspiciousNote());
        $this->assertTrue($deliveryExecutionScoringCreated->hasNotEnoughBasisForAssessment());
        $this->assertSame(self::NOT_ENOUGH_BASIS_FOR_ASSESSMENT_NOTE, $deliveryExecutionScoringCreated->getNotEnoughBasisForAssessmentNote());
        $this->assertTrue($deliveryExecutionScoringCreated->isAppeal());
    }
}
