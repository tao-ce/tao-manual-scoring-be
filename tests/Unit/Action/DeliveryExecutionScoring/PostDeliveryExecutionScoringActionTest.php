<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

namespace Action\DeliveryExecutionScoring;

use App\Action\DeliveryExecutionScoring\PostDeliveryExecutionScoringAction;
use App\Domain\Entity\DeliveryExecutionScoring;
use App\Domain\Entity\User;
use App\Repository\DeliveryExecutionScoringRepository;
use App\Responder\SerializerResponder;
use App\Service\DeliveryExecutionScoring\DeliveryExecutionScoringCreator;
use App\Service\DeliveryExecutionScoring\Exception\DeliveryExecutionScoringAlreadyExistsException;
use App\Validator\DeliveryExecutionScoring\PostDeliveryExecutionScoringRequestValidator;
use Exception;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Security\Core\User\UserInterface;

class PostDeliveryExecutionScoringActionTest extends TestCase
{
    private const USER_ID = 'user_id';
    private const DELIVERY_EXECUTION_ID = 'delivery_execution_id';
    private const TENANT_ID = 'tenant_id';
    private const NOTE = 'note';
    private const SUSPICIOUS_NOTE = 'suspicious_note';
    private Request $request;
    private UserInterface $user;
    private DeliveryExecutionScoring $deliveryExecutionScoring;
    private SerializerResponder $responder;
    private DeliveryExecutionScoringRepository $deliveryExecutionScoringRepository;
    private DeliveryExecutionScoringCreator $deliveryExecutionScoringCreator;
    private PostDeliveryExecutionScoringRequestValidator $postDeliveryExecutionScoringRequestValidator;
    private LoggerInterface $logger;

    private PostDeliveryExecutionScoringAction $subject;
    protected function setUp(): void
    {
        $this->deliveryExecutionScoringRepository = $this->createMock(DeliveryExecutionScoringRepository::class);
        $this->deliveryExecutionScoringCreator = $this->createMock(DeliveryExecutionScoringCreator::class);
        $this->postDeliveryExecutionScoringRequestValidator = $this->createMock(PostDeliveryExecutionScoringRequestValidator::class);
        $this->deliveryExecutionScoring = $this->createMock(DeliveryExecutionScoring::class);
        $this->logger = $this->createMock(LoggerInterface::class);

        $this->user = new User (self::USER_ID);
        $this->request = $this->createMock(Request::class);
        $this->responder = $this->createMock(SerializerResponder::class);

        $this->subject = new PostDeliveryExecutionScoringAction(
            $this->postDeliveryExecutionScoringRequestValidator,
            $this->deliveryExecutionScoringCreator,
            $this->responder,
            $this->logger,
        );
    }

    /**
     * @throws Exception
     */
    public function testInvokeWithDeliveryExecutionScoringAlreadyExistThrowsException(): void
    {
        $this->postDeliveryExecutionScoringRequestValidator
            ->expects(self::once())
            ->method('getDeliveryExecutionId')
            ->with($this->request)
            ->willReturn(self::DELIVERY_EXECUTION_ID);

        $this->postDeliveryExecutionScoringRequestValidator
            ->expects(self::once())
            ->method('getNote')
            ->with($this->request)
            ->willReturn(self::NOTE);

        $this->postDeliveryExecutionScoringRequestValidator
            ->expects(self::once())
            ->method('getSuspicious')
            ->with($this->request)
            ->willReturn(false);

        $this->postDeliveryExecutionScoringRequestValidator
            ->expects(self::once())
            ->method('getSuspiciousNote')
            ->with($this->request)
            ->willReturn(self::SUSPICIOUS_NOTE);

        $this
            ->deliveryExecutionScoringCreator
            ->expects(self::once())
            ->method('create')
            ->with(
                self::USER_ID,
                self::DELIVERY_EXECUTION_ID,
                self::NOTE,
                false,
                self::SUSPICIOUS_NOTE,
                self::TENANT_ID
            )
            ->willThrowException(DeliveryExecutionScoringAlreadyExistsException::fromAlreadyExists(self::DELIVERY_EXECUTION_ID, self::USER_ID));

        $this->expectException(BadRequestHttpException::class);
        $this->expectExceptionMessage('Delivery execution scoring for delivery execution delivery_execution_id and user user_id already exists');

        $this->subject->__invoke($this->request, $this->user, self::TENANT_ID);
        }

    /**
     * @throws Exception
     */
    public function testInvoke(): void
    {

        $this->postDeliveryExecutionScoringRequestValidator
            ->expects(self::once())
            ->method('getDeliveryExecutionId')
            ->with($this->request)
            ->willReturn(self::DELIVERY_EXECUTION_ID);

        $this->postDeliveryExecutionScoringRequestValidator
            ->expects(self::once())
            ->method('getNote')
            ->with($this->request)
            ->willReturn(self::NOTE);

        $this->postDeliveryExecutionScoringRequestValidator
            ->expects(self::once())
            ->method('getSuspicious')
            ->with($this->request)
            ->willReturn(false);

        $this->postDeliveryExecutionScoringRequestValidator
            ->expects(self::once())
            ->method('getSuspiciousNote')
            ->with($this->request)
            ->willReturn(self::SUSPICIOUS_NOTE);

        $this
            ->deliveryExecutionScoringCreator
            ->expects(self::once())
            ->method('create')
            ->with(
                self::USER_ID,
                self::DELIVERY_EXECUTION_ID,
                self::NOTE,
                false,
                self::SUSPICIOUS_NOTE,
                self::TENANT_ID
            )
            ->willReturn($this->deliveryExecutionScoring);

        $this->deliveryExecutionScoringRepository
            ->expects(self::never())
            ->method('rollBack');

        $this
            ->responder
            ->expects(self::once())
            ->method('createJsonResponse')
            ->with(
                $this->deliveryExecutionScoring
            );

        $this->subject->__invoke($this->request, $this->user, self::TENANT_ID);
    }
}
