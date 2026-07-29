<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\DeliveryExecutionScoring;

use App\Domain\Entity\DeliveryExecutionScoring;
use App\Domain\Exception\DeliveryExecutionScoringNotFoundException;
use App\Factory\DeliveryExecutionScoringFactory;
use App\Repository\DeliveryExecutionScoringRepository;
use App\Service\DeliveryExecutionScoring\DeliveryExecutionScoringCreator;
use Doctrine\ORM\ORMException;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Throwable;

class DeliveryExecutionScoringCreatorTest extends TestCase
{
    private const USER_ID = 'user_id_1';
    private const DELIVERY_EXECUTION_ID = 'delivery_execution_id_1';
    private const NOTE = 'note';
    private const SUSPICIOUS_NOTE = 'suspicious_note';
    private const NOT_ENOUGH_BASIS_FOR_ASSESSMENT_NOTE = 'not_enough_basis_for_assessment_note';
    private const TENANT_ID = 'tenant_id';

    private DeliveryExecutionScoringFactory $deliveryExecutionScoringFactoryMock;
    private DeliveryExecutionScoringRepository $deliveryExecutionScoringRepositoryMock;
    private LoggerInterface $loggerMock;
    private DeliveryExecutionScoringCreator $subject;

    protected function setUp(): void
    {
        $this->deliveryExecutionScoringFactoryMock = $this->createMock(DeliveryExecutionScoringFactory::class);
        $this->deliveryExecutionScoringRepositoryMock = $this->createMock(DeliveryExecutionScoringRepository::class);
        $this->loggerMock = $this->createMock(LoggerInterface::class);

        $this->subject = new DeliveryExecutionScoringCreator(
            $this->deliveryExecutionScoringFactoryMock,
            $this->deliveryExecutionScoringRepositoryMock,
            $this->loggerMock
        );
    }

    /**
     * @throws Throwable
     * @throws ORMException
     */
    public function testItCanCreateDeliveryExecutionScoring(): void
    {
        $this->deliveryExecutionScoringRepositoryMock
            ->expects(self::once())
            ->method('findByTaoDeliveryExecutionIdAndUserId')
            ->with(self::DELIVERY_EXECUTION_ID, self::USER_ID, true)
            ->willThrowException(new DeliveryExecutionScoringNotFoundException('message'));

        $deliveryExecutionScoring = new DeliveryExecutionScoring(
            self::USER_ID,
            self::DELIVERY_EXECUTION_ID,
            self::NOTE,
            false,
            self::SUSPICIOUS_NOTE,
            true,
            self::NOT_ENOUGH_BASIS_FOR_ASSESSMENT_NOTE,
            true,
        );

        $this->deliveryExecutionScoringFactoryMock
            ->expects(self::once())
            ->method('create')
            ->with(
                self::USER_ID,
                self::DELIVERY_EXECUTION_ID,
                self::NOTE,
                false,
                self::SUSPICIOUS_NOTE,
                true,
                self::NOT_ENOUGH_BASIS_FOR_ASSESSMENT_NOTE
            )
            ->willReturn($deliveryExecutionScoring);

        $this->deliveryExecutionScoringRepositoryMock
            ->expects(self::once())
            ->method('persist')
            ->with($this->isInstanceOf(DeliveryExecutionScoring::class));

        $this->deliveryExecutionScoringRepositoryMock
            ->expects(self::once())
            ->method('flush');

        $deliveryExecutionScoringCreated = $this->subject->create(
            self::USER_ID,
            self::DELIVERY_EXECUTION_ID,
            self::NOTE,
            false,
            self::SUSPICIOUS_NOTE,
            true,
            self::NOT_ENOUGH_BASIS_FOR_ASSESSMENT_NOTE,
            true,
            self::TENANT_ID
        );

        $this->assertSame($deliveryExecutionScoringCreated->getUserId(), self::USER_ID);
        $this->assertSame($deliveryExecutionScoringCreated->getTaoDeliveryExecutionId(), self::DELIVERY_EXECUTION_ID);
        $this->assertSame($deliveryExecutionScoringCreated->getNote(), self::NOTE);
        $this->assertFalse($deliveryExecutionScoringCreated->isSuspicious());
        $this->assertSame($deliveryExecutionScoringCreated->getSuspiciousNote(), self::SUSPICIOUS_NOTE);
        $this->assertTrue($deliveryExecutionScoringCreated->hasNotEnoughBasisForAssessment());
        $this->assertSame($deliveryExecutionScoringCreated->getNotEnoughBasisForAssessmentNote(), self::NOT_ENOUGH_BASIS_FOR_ASSESSMENT_NOTE);;
    }
}
