<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\DeliveryExecutionScoring;

use App\Domain\Entity\DeliveryExecutionScoring;
use App\Repository\DeliveryExecutionScoringRepository;
use App\Service\DeliveryExecutionScoring\DeliveryExecutionScoringUpdater;
use Doctrine\DBAL\Exception;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class DeliveryExecutionScoringUpdaterTest extends TestCase
{
    private DeliveryExecutionScoringRepository|MockObject $deliveryExecutionScoringRepositoryMock;
    private DeliveryExecutionScoring $deliveryExecutionScoring;
    private LoggerInterface $loggerMock;
    private DeliveryExecutionScoringUpdater $subject;

    protected function setUp(): void
    {
        $this->deliveryExecutionScoringRepositoryMock = $this->createMock(DeliveryExecutionScoringRepository::class);
        $this->loggerMock = $this->createMock(LoggerInterface::class);

        $this->deliveryExecutionScoring = new DeliveryExecutionScoring(
            'user_id',
            'delivery_execution_id',
            null,
            false,
            null,
            false,
            null
        );

        $this->subject = new DeliveryExecutionScoringUpdater(
            $this->deliveryExecutionScoringRepositoryMock,
            $this->loggerMock
        );
    }

    /**
     * @throws Exception
     */
    public function testItCanUpdateSuspicious(): void
    {
        $this->assertFalse($this->deliveryExecutionScoring->isSuspicious());

        $this->subject->updateDeliveryExecutionScoringWithValues(
            $this->deliveryExecutionScoring,
            null,
            true,
            null,
            true,
            null
        );

        $this->assertTrue($this->deliveryExecutionScoring->isSuspicious());

        $this->subject->updateDeliveryExecutionScoringWithValues(
            $this->deliveryExecutionScoring,
            null,
            false,
            null,
            true,
            null
        );

        $this->assertFalse($this->deliveryExecutionScoring->isSuspicious());
    }

    /**
     * @throws Exception
     */
    public function testItCanUpdateSuspiciousNote(): void
    {
        $this->assertNull($this->deliveryExecutionScoring->getSuspiciousNote());
        $this->subject->updateDeliveryExecutionScoringWithValues(
            $this->deliveryExecutionScoring,
            null,
            false,
            'suspicious_note',
            true,
            null
        );
        $this->assertSame('suspicious_note', $this->deliveryExecutionScoring->getSuspiciousNote());

        $this->subject->updateDeliveryExecutionScoringWithValues(
            $this->deliveryExecutionScoring,
            null,
            false,
            null,
            true,
            null
        );
        $this->assertSame(null, $this->deliveryExecutionScoring->getSuspiciousNote());
    }

    /**
     * @throws Exception
     */
    public function testItCanUpdateNote(): void
    {
        $this->assertNull($this->deliveryExecutionScoring->getNote());
        $this->subject->updateDeliveryExecutionScoringWithValues(
            $this->deliveryExecutionScoring,
            'regular_note',
            false,
            null,
            true,
            null
        );
        $this->assertSame('regular_note', $this->deliveryExecutionScoring->getNote());

        $this->subject->updateDeliveryExecutionScoringWithValues(
            $this->deliveryExecutionScoring,
            null,
            false,
            null,
            true,
            null
        );
        $this->assertSame(null, $this->deliveryExecutionScoring->getNote());
    }

    /**
     * @throws Exception
     */
    public function testItCanUpdateNotEnoughBasisForAssessment(): void
    {
        $this->assertNull($this->deliveryExecutionScoring->getNote());
        $this->subject->updateDeliveryExecutionScoringWithValues(
            $this->deliveryExecutionScoring,
            'regular_note',
            false,
            null,
            true,
            null
        );

        $this->assertTrue($this->deliveryExecutionScoring->hasNotEnoughBasisForAssessment());

        $this->subject->updateDeliveryExecutionScoringWithValues(
            $this->deliveryExecutionScoring,
            null,
            false,
            null,
            false,
            null
        );

        $this->assertFalse($this->deliveryExecutionScoring->hasNotEnoughBasisForAssessment());
    }

    /**
     * @throws Exception
     */
    public function testItCanUpdateNotEnoughBasisForAssessmentNote(): void
    {
        $this->assertNull($this->deliveryExecutionScoring->getNote());
        $this->subject->updateDeliveryExecutionScoringWithValues(
            $this->deliveryExecutionScoring,
            null,
            false,
            null,
            true,
            'regular_note'
        );

        $this->assertNotEmpty($this->deliveryExecutionScoring->getNotEnoughBasisForAssessmentNote());

        $this->subject->updateDeliveryExecutionScoringWithValues(
            $this->deliveryExecutionScoring,
            null,
            false,
            null,
            false,
            null
        );

        $this->assertNull($this->deliveryExecutionScoring->getNotEnoughBasisForAssessmentNote());
    }
}
