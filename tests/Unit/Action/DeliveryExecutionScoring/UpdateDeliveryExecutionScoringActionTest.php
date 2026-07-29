<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2026 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

namespace Action\DeliveryExecutionScoring;

use App\Action\DeliveryExecutionScoring\UpdateDeliveryExecutionScoringAction;
use App\Domain\Entity\DeliveryExecutionScoring;
use App\Repository\DeliveryExecutionScoringRepository;
use App\Repository\TaskRepository;
use App\Responder\SerializerResponder;
use App\Security\Voter\DeliveryExecutionScoringVoter;
use App\Service\DeliveryExecutionScoring\DeliveryExecutionScoringUpdater;
use App\Service\Session\SessionInterruptionChecker;
use App\Service\Task\TaskStatusUpdater;
use App\Validator\DeliveryExecutionScoring\UpdateDeliveryExecutionScoringRequestValidator;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\Security;

class UpdateDeliveryExecutionScoringActionTest extends TestCase
{
    private const DELIVERY_EXECUTION_SCORING_ID = 'delivery_execution_scoring_id';
    private const TENANT_ID = 'tenant_id';
    private Request $request;
    private DeliveryExecutionScoring $deliveryExecutionScoring;
    private SerializerResponder $responder;
    private DeliveryExecutionScoringRepository $deliveryExecutionScoringRepository;
    private DeliveryExecutionScoringUpdater $deliveryExecutionScoringUpdater;
    private UpdateDeliveryExecutionScoringRequestValidator $updateDeliveryExecutionScoringRequestValidator;

    private TaskStatusUpdater $taskStatusUpdater;
    private TaskRepository $taskRepository;
    private EntityManagerInterface $entityManager;
    private Security $security;
    private LoggerInterface $logger;
    private SessionInterruptionChecker $sessionInterruptionChecker;
    private UpdateDeliveryExecutionScoringAction $subject;
    protected function setUp(): void
    {
        $this->deliveryExecutionScoringRepository = $this->createMock(DeliveryExecutionScoringRepository::class);
        $this->deliveryExecutionScoringUpdater = $this->createMock(DeliveryExecutionScoringUpdater::class);
        $this->updateDeliveryExecutionScoringRequestValidator = $this->createMock(UpdateDeliveryExecutionScoringRequestValidator::class);
        $this->deliveryExecutionScoring = $this->createMock(DeliveryExecutionScoring::class);
        $this->request = $this->createMock(Request::class);
        $this->responder = $this->createMock(SerializerResponder::class);
        $this->taskStatusUpdater = $this->createMock(TaskStatusUpdater::class);
        $this->taskRepository = $this->createMock(TaskRepository::class);
        $this->entityManager = $this->createMock(EntityManager::class);
        $this->sessionInterruptionChecker = $this->createMock(SessionInterruptionChecker::class);

        $this->security = $this->createMock(Security::class);
        $this->logger = $this->createMock(LoggerInterface::class);

        $this->subject = new UpdateDeliveryExecutionScoringAction(
            $this->responder,
            $this->deliveryExecutionScoringRepository,
            $this->deliveryExecutionScoringUpdater,
            $this->taskStatusUpdater,
            $this->taskRepository,
            $this->entityManager,
            $this->updateDeliveryExecutionScoringRequestValidator,
            $this->security,
            $this->logger,
            $this->sessionInterruptionChecker
        );
    }

    /**
     * @throws Exception
     */
    public function testInvokeWithDeliveryExecutionScoringIdDoNotExistThrowsNotFoundException(): void
    {
        $this->expectException(NotFoundHttpException::class);
        $this->expectExceptionMessage('[T:tenant_id] DeliveryExecutionScoring with ID "delivery_execution_scoring_id" does not exist');

        $this->subject->__invoke($this->request, self::DELIVERY_EXECUTION_SCORING_ID, self::TENANT_ID);
    }

    /**
     * @throws Exception
     */
    public function testInvokeWithAccessNotGrantedThrowsAccessDeniedException(): void
    {
        $this->deliveryExecutionScoringRepository
            ->expects(self::once())
            ->method('find')
            ->with(self::DELIVERY_EXECUTION_SCORING_ID)
            ->willReturn($this->deliveryExecutionScoring);

        $this
            ->security
            ->expects(self::atLeastOnce())
            ->method('isGranted')
            ->with(DeliveryExecutionScoringVoter::CAN_UPDATE, $this->deliveryExecutionScoring)
            ->willReturn(false);

        $this->expectException(AccessDeniedException::class);
        $this->expectExceptionMessage('[T:tenant_id] User is not authorized to update DeliveryExecutionScoring with ID "delivery_execution_scoring_id"');

        $this->subject->__invoke($this->request, self::DELIVERY_EXECUTION_SCORING_ID, self::TENANT_ID);
    }

    /**
     * @throws Exception
     */
    public function testInvokeThrowsException(): void
    {
        $this->deliveryExecutionScoring
            ->expects(self::atLeastOnce())
            ->method('getUserId')
            ->willReturn('userId');

        $this->sessionInterruptionChecker
            ->expects(self::once())
            ->method('check')
            ->with('userId', self::TENANT_ID);

        $this
            ->security
            ->expects(self::atLeastOnce())
            ->method('isGranted')
            ->with(DeliveryExecutionScoringVoter::CAN_UPDATE, $this->deliveryExecutionScoring)
            ->willReturn(true);

        $this->deliveryExecutionScoringRepository
            ->expects(self::once())
            ->method('find')
            ->with(self::DELIVERY_EXECUTION_SCORING_ID)
            ->willReturn($this->deliveryExecutionScoring);

        $this->updateDeliveryExecutionScoringRequestValidator
            ->expects(self::once())
            ->method('getSuspicious')
            ->willReturn(false);

        $this->updateDeliveryExecutionScoringRequestValidator
            ->expects(self::once())
            ->method('getNotEnoughBasisForAssessment')
            ->willReturn(false);

        $this
            ->deliveryExecutionScoringUpdater
            ->expects(self::once())
            ->method('updateDeliveryExecutionScoringWithValues')
            ->willThrowException(new Exception('Some database Exception'));

        $this->deliveryExecutionScoring
            ->expects(self::once())
            ->method('isSuspicious')
            ->willReturn(false);

        $this->deliveryExecutionScoring
            ->expects(self::exactly(2))
            ->method('hasNotEnoughBasisForAssessment')
            ->willReturn(false);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Some database Exception');


        $this->subject->__invoke($this->request, self::DELIVERY_EXECUTION_SCORING_ID, self::TENANT_ID);

    }

    /**
     * @throws Exception
     */
    public function testInvoke(): void
    {
        $this->deliveryExecutionScoring
            ->expects(self::atLeastOnce())
            ->method('getUserId')
            ->willReturn('userId');

        $this->sessionInterruptionChecker
            ->expects(self::once())
            ->method('check')
            ->with('userId', self::TENANT_ID);

        $this
            ->security
            ->expects(self::atLeastOnce())
            ->method('isGranted')
            ->with(DeliveryExecutionScoringVoter::CAN_UPDATE, $this->deliveryExecutionScoring)
            ->willReturn(true);

        $this->deliveryExecutionScoringRepository
            ->expects(self::once())
            ->method('find')
            ->with(self::DELIVERY_EXECUTION_SCORING_ID)
            ->willReturn($this->deliveryExecutionScoring);

        $this->updateDeliveryExecutionScoringRequestValidator
            ->expects(self::once())
            ->method('getSuspicious')
            ->willReturn(false);

        $this->updateDeliveryExecutionScoringRequestValidator
            ->expects(self::exactly(2))
            ->method('getNotEnoughBasisForAssessment')
            ->willReturn(false);

        $this
            ->deliveryExecutionScoringUpdater
            ->expects(self::once())
            ->method('updateDeliveryExecutionScoringWithValues');

        $this->deliveryExecutionScoringRepository
            ->expects(self::never())
            ->method('rollBack');

        $this->deliveryExecutionScoring
            ->expects(self::once())
            ->method('isSuspicious')
            ->willReturn(false);

        $this->deliveryExecutionScoring
            ->expects(self::exactly(2))
            ->method('hasNotEnoughBasisForAssessment')
            ->willReturn(false);

        $this
            ->responder
            ->expects(self::once())
            ->method('createJsonResponse')
            ->with(
                $this->deliveryExecutionScoring
            );

        $this->subject->__invoke($this->request, self::DELIVERY_EXECUTION_SCORING_ID, self::TENANT_ID);
    }
}
