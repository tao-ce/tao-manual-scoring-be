<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Entity;

use App\Domain\Entity\DeliveryExecutionScoring;
use PHPUnit\Framework\TestCase;

final class DeliveryExecutionScoringTest extends TestCase
{
    private const USER_ID = 'user_id';
    private const DELIVERY_EXECUTION_ID = 'delivery_execution_id';
    private const NOTE = 'note';
    private const SUSPICIOUS_NOTE = 'suspicious_note';
    private const NOT_ENOUGH_BASIS_FOR_ASSESSMENT_NOTE = 'not_enough_basis_for_assessment_note';
    private DeliveryExecutionScoring $subject;

    protected function setUp(): void
    {
        $this->subject = new DeliveryExecutionScoring(
            self::USER_ID,
            self::DELIVERY_EXECUTION_ID,
            self::NOTE,
            true,
            self::SUSPICIOUS_NOTE,
            true,
            self::NOT_ENOUGH_BASIS_FOR_ASSESSMENT_NOTE
        );
    }

    public function testGetUserId(): void
    {
        $this->assertSame(self::USER_ID, $this->subject->getUserId());
    }
    public function testGetDeliveryExecutionId(): void
    {
        $this->assertSame(self::DELIVERY_EXECUTION_ID, $this->subject->getTaoDeliveryExecutionId());
    }

    public function testGetSetNote(): void
    {
        $this->assertSame(self::NOTE, $this->subject->getNote());
        $this->subject->setNote(null);
        $this->assertNull($this->subject->getNote());
    }

    public function testIsSuspicious(): void
    {
        $this->assertTrue($this->subject->isSuspicious());
        $this->subject->setSuspicious(false);
        $this->assertFalse($this->subject->isSuspicious());
    }

    public function testGetSetSuspiciousNote(): void
    {
        $this->assertSame(self::SUSPICIOUS_NOTE, $this->subject->getSuspiciousNote());
        $this->subject->setSuspiciousNote(null);
        $this->assertNull($this->subject->getSuspiciousNote());
    }

    public function testIsNotEnoughBasisForAssessment(): void
    {
        $this->assertTrue($this->subject->hasNotEnoughBasisForAssessment());
        $this->subject->setNotEnoughBasisForAssessment(false);
        $this->assertFalse($this->subject->hasNotEnoughBasisForAssessment());
    }

    public function testIsNotEnoughBasisForAssessmentNote(): void
    {
        $this->assertSame(self::NOT_ENOUGH_BASIS_FOR_ASSESSMENT_NOTE, $this->subject->getNotEnoughBasisForAssessmentNote());
        $this->subject->setNotEnoughBasisForAssessmentNote(null);
        $this->assertNull($this->subject->getNotEnoughBasisForAssessmentNote());
    }
}
