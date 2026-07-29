<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

namespace App\Tests\Unit\Action\Task;

use App\Action\Task\PostTasksLtiAction;
use App\Domain\Entity\User;
use App\Domain\Exception\DeliveryNotFoundException;
use App\Repository\SessionTokenRepository;
use App\Responder\SerializerResponder;
use App\Service\Log\ActivityLoggerService;
use App\Service\Task\CancelledTask\CancelledTasksMonitor;
use App\Service\Task\Exception\TaskSubmitterException;
use App\Service\Task\TaskSubmitter;
use App\Validator\Task\PostTaskRequestValidator;
use Exception;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * @covers \App\Action\Task\PostTasksLtiAction
 * @group unit
 */
class PostTasksLtiActionTest extends TestCase
{
    private const USER_ID = 'user_id';
    private const TENANT_ID = 'tenant_id';

    private PostTasksLtiAction $sut;
    private UserInterface $user;
    private Request $request;
    private PostTaskRequestValidator $validator;
    private SerializerResponder $responder;
    private TaskSubmitter $taskSubmitter;
    private CancelledTasksMonitor $cancelledTasksMonitor;
    private ActivityLoggerService $activityLoggerService;
    private SessionTokenRepository $sessionTokenRepository;

    protected function setUp(): void
    {
        $this->request = $this->createMock(Request::class);
        $this->validator = $this->createMock(PostTaskRequestValidator::class);
        $this->responder = $this->createMock(SerializerResponder::class);
        $this->taskSubmitter = $this->createMock(TaskSubmitter::class);
        $this->cancelledTasksMonitor = $this->createMock(CancelledTasksMonitor::class);
        $this->activityLoggerService = $this->createMock(ActivityLoggerService::class);
        $this->sessionTokenRepository = $this->createMock(SessionTokenRepository::class);
        $this->user = new User(self::USER_ID);

        $this->sut = new PostTasksLtiAction(
            $this->validator,
            $this->responder,
            $this->taskSubmitter,
            $this->cancelledTasksMonitor,
            $this->activityLoggerService,
            $this->sessionTokenRepository,
        );
    }

    public function testInvokeLogsErrorOnDeliveryNotFoundException(): void
    {
        $this->cancelledTasksMonitor
            ->method('fromRequest')
            ->willReturn(null);

        $this->validator
            ->method('getTaskType')
            ->willReturn('taskType');

        $this->taskSubmitter
            ->expects($this->once())
            ->method('submitTasksOfUserLti')
            ->willThrowException(new DeliveryNotFoundException('Delivery not found'));

        $this->activityLoggerService
            ->expects($this->once())
            ->method('logTaskError')
            ->with(
                self::USER_ID,
                self::TENANT_ID,
                $this->isType('string')
            );

        $this->expectException(NotFoundHttpException::class);
        $this->expectExceptionMessage('Delivery not found');

        $this->sut->__invoke($this->user, $this->request, self::TENANT_ID);
    }

    public function testInvokeLogsErrorOnTaskSubmitterException(): void
    {
        $this->cancelledTasksMonitor
            ->method('fromRequest')
            ->willReturn(null);

        $this->validator
            ->method('getTaskType')
            ->willReturn('taskType');

        $this->taskSubmitter
            ->expects($this->once())
            ->method('submitTasksOfUserLti')
            ->willThrowException(new TaskSubmitterException('Task submission failed'));

        $this->activityLoggerService
            ->expects($this->once())
            ->method('logTaskError')
            ->with(
                self::USER_ID,
                self::TENANT_ID,
                $this->isType('string')
            );

        $this->expectException(ConflictHttpException::class);
        $this->expectExceptionMessage('Task submission failed');

        $this->sut->__invoke($this->user, $this->request, self::TENANT_ID);
    }

    public function testInvokeLogsErrorOnGenericException(): void
    {
        $this->cancelledTasksMonitor
            ->method('fromRequest')
            ->willReturn(null);

        $this->validator
            ->method('getTaskType')
            ->willReturn('taskType');

        $this->taskSubmitter
            ->expects($this->once())
            ->method('submitTasksOfUserLti')
            ->willThrowException(new Exception('Unexpected error'));

        $this->activityLoggerService
            ->expects($this->once())
            ->method('logTaskError')
            ->with(
                self::USER_ID,
                self::TENANT_ID,
                $this->isType('string')
            );

        $this->expectException(HttpException::class);
        $this->expectExceptionMessage(sprintf('[T:%s] Failed to submit tasks for user `%s`: Unexpected error', self::TENANT_ID, self::USER_ID));

        $this->sut->__invoke($this->user, $this->request, self::TENANT_ID);
    }
}
