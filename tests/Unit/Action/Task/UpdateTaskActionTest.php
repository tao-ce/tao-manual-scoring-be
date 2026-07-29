<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Action\Task;

use App\Action\Task\UpdateTaskAction;
use App\Domain\Entity\Task;
use App\Domain\Entity\User;
use App\Domain\ValueObject\Id\TaskId;
use App\HttpKernel\Exception\TranslatableAccessDeniedHttpException;
use App\Paginator\Factory\SingleTaskPaginatorFactory;
use App\Paginator\SingleTaskPaginator;
use App\Repository\TaskRepository;
use App\Responder\SerializerResponder;
use App\Response\CancelledTaskResponse;
use App\Security\Voter\TaskVoter;
use App\Service\Log\ActivityLoggerService;
use App\Service\Session\SessionInterruptionChecker;
use App\Service\Task\CancelledTask\CancelledTasksMonitor;
use App\Service\Task\TaskUpdater;
use App\Validator\Exception\RequestValidationException;
use App\Validator\Task\UpdateTaskRequestValidator;
use Lcobucci\JWT\Token\DataSet;
use Lcobucci\JWT\Token\Plain;
use Lcobucci\JWT\Token\Signature;
use Lcobucci\JWT\UnencryptedToken;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\Security;

/**
 * @covers \App\Action\Task\UpdateTaskAction
 *
 * @group unit
 *
 * @internal
 */
final class UpdateTaskActionTest extends TestCase
{
    private const USER_ID = 'user_id';
    private const TASK_ID = 'task_id';
    private const TENANT_ID = 'tenant_id';

    private UnencryptedToken $accessToken;
    private MockObject&Request $request;
    private MockObject&Task $task;
    private UpdateTaskAction $sut;
    private User $user;
    private MockObject&SingleTaskPaginatorFactory $singleTaskPaginatorFactory;
    private MockObject&SingleTaskPaginator $singleTaskPaginator;
    private MockObject&SerializerResponder $responder;
    private MockObject&TaskRepository $taskRepository;
    private MockObject&TaskUpdater $taskUpdater;
    private MockObject&Security $security;
    private LoggerInterface&MockObject $logger;
    private MockObject&SessionInterruptionChecker $sessionInterruptionChecker;
    private ActivityLoggerService&MockObject $activityLoggerService;
    private MockObject&UpdateTaskRequestValidator $updateTaskRequestValidator;
    private CancelledTasksMonitor&MockObject $cancelledTasksMonitor;

    protected function setUp(): void
    {
        $this->task = $this->createMock(Task::class);
        $this->request = $this->createMock(Request::class);
        $this->accessToken = new Plain(
            new DataSet([], ''),
            new DataSet(['iss' => 'issuer'], ''),
            new Signature('', '')
        );
        $this->singleTaskPaginatorFactory = $this->createMock(SingleTaskPaginatorFactory::class);
        $this->singleTaskPaginator = $this->createMock(SingleTaskPaginator::class);
        $this->responder = $this->createMock(SerializerResponder::class);
        $this->taskRepository = $this->createMock(TaskRepository::class);
        $this->taskUpdater = $this->createMock(TaskUpdater::class);
        $this->security = $this->createMock(Security::class);
        $this->logger = $this->createMock(LoggerInterface::class);
        $this->updateTaskRequestValidator = $this->createMock(UpdateTaskRequestValidator::class);
        $this->sessionInterruptionChecker = $this->createMock(SessionInterruptionChecker::class);
        $this->activityLoggerService = $this->createMock(ActivityLoggerService::class);
        $this->cancelledTasksMonitor = $this->createMock(CancelledTasksMonitor::class);
        $this->user = new User(self::USER_ID);

        $this->sut = new UpdateTaskAction(
            $this->singleTaskPaginatorFactory,
            $this->responder,
            $this->taskRepository,
            $this->taskUpdater,
            $this->updateTaskRequestValidator,
            $this->cancelledTasksMonitor,
            $this->security,
            $this->logger,
            $this->sessionInterruptionChecker,
            $this->activityLoggerService,
        );
    }

    /**
     * @throws \Exception
     */
    public function testInvokeWithTaskIdDoNotExistThrowsNotFoundException(): void
    {
        $this->expectException(NotFoundHttpException::class);
        $this->expectExceptionMessage('[T:tenant_id] Task with ID "task_id" does not exist');

        $this->sut->__invoke($this->request, self::TASK_ID, self::TENANT_ID, $this->user, $this->accessToken);
    }

    /**
     * @throws \Exception
     */
    public function testInvokeWithSubmittedStatusThrowsAccessDeniedException(): void
    {
        $this->updateTaskRequestValidator->method('isReadOnly')->willReturn(false);
        $this->expect(Task::STATUS_SUBMITTED);

        $this->expectException(TranslatableAccessDeniedHttpException::class);
        $this->task->method('getId')->willReturn(new TaskId(self::TASK_ID));
        $this->expectExceptionMessage('[T:tenant_id] Task with ID "task_id" is already scored and submitted');
        $this->updateTaskRequestValidator->method('isReadOnly')->willReturn(false);

        $this->sut->__invoke($this->request, self::TASK_ID, self::TENANT_ID, $this->user, $this->accessToken);
    }

    /**
     * @throws \Exception
     */
    public function testInvokeWithAccessNotGrantedThrowsAccessDeniedException(): void
    {
        $this->updateTaskRequestValidator->method('isReadOnly')->willReturn(false);
        $this->expect(Task::STATUS_UNSCORED);

        $this->expectException(AccessDeniedException::class);
        $this->task->method('getId')->willReturn(new TaskId(self::TASK_ID));
        $this->expectExceptionMessage('[T:tenant_id] User is not authorized to update task with ID "task_id"');
        $this->updateTaskRequestValidator->method('isReadOnly')->willReturn(false);

        $this->sut->__invoke($this->request, self::TASK_ID, self::TENANT_ID, $this->user, $this->accessToken);
    }

    /**
     * @throws \Exception
     */
    public function testInvokeThrowsExceptionAndLogsError(): void
    {
        $this->updateTaskRequestValidator->method('isReadOnly')->willReturn(false);
        $this->updateTaskRequestValidator->method('isAdministrative')->willReturn(false);
        $this->expect(Task::STATUS_UNSCORED);
        $this->granted();

        $this->task
            ->expects($this->atLeastOnce())
            ->method('getUserId')
            ->willReturn(self::USER_ID)
        ;

        $this->sessionInterruptionChecker
            ->expects($this->once())
            ->method('check')
            ->with(self::USER_ID, self::TENANT_ID)
        ;

        $this
            ->taskUpdater
            ->expects($this->once())
            ->method('updateTaskWithValues')
            ->willThrowException(new RequestValidationException('message'))
        ;

        $this
            ->logger
            ->expects($this->once())
            ->method('error')
            ->with('message');

        $this->activityLoggerService
            ->expects($this->once())
            ->method('logTaskError')
            ->with(
                self::USER_ID,
                self::TENANT_ID,
                $this->isType('string')
            );

        $this->updateTaskRequestValidator->method('isReadOnly')->willReturn(false);
        $this->updateTaskRequestValidator->method('isAdministrative')->willReturn(false);
        $this->sut->__invoke($this->request, self::TASK_ID, self::TENANT_ID, $this->user, $this->accessToken);
    }

    /**
     * @throws \Exception
     */
    public function testInvoke(): void
    {
        $this->updateTaskRequestValidator->method('isReadOnly')->willReturn(false);
        $this->updateTaskRequestValidator->method('isAdministrative')->willReturn(false);
        $this->granted();
        $this->expect(Task::STATUS_UNSCORED);

        $this->task
            ->expects($this->atLeastOnce())
            ->method('getUserId')
            ->willReturn(self::USER_ID)
        ;

        $this->sessionInterruptionChecker
            ->expects($this->once())
            ->method('check')
            ->with(self::USER_ID, self::TENANT_ID)
        ;

        $this->singleTaskPaginatorFactory
            ->expects($this->once())
            ->method('create')
            ->with($this->task, $this->user, null, false)
            ->willReturn($this->singleTaskPaginator)
        ;

        $this
            ->responder
            ->expects($this->once())
            ->method('createJsonResponse')
            ->with(
                $this->singleTaskPaginator,
                200,
                [],
                [
                    'view' => 'single',
                    'ltiClientId' => 'issuer',
                ]
            )
        ;
        $this->updateTaskRequestValidator->method('isReadOnly')->willReturn(false);
        $this->updateTaskRequestValidator->method('isAdministrative')->willReturn(false);
        $this->sut->__invoke($this->request, self::TASK_ID, self::TENANT_ID, $this->user, $this->accessToken);
    }

    public function testInvokeAsReadOnlyDoesNotUpdateTasks(): void
    {
        $this->updateTaskRequestValidator->method('isReadOnly')->willReturn(true);
        $this->updateTaskRequestValidator->method('isAdministrative')->willReturn(false);

        $this->granted();

        $this->task
            ->expects($this->atLeastOnce())
            ->method('getTenantId')
            ->willReturn(self::TENANT_ID)
        ;

        $this->taskRepository
            ->expects($this->atLeastOnce())
            ->method('find')
            ->with(self::TASK_ID)
            ->willReturn($this->task)
        ;

        $this->singleTaskPaginatorFactory
            ->expects($this->once())
            ->method('create')
            ->with($this->task, $this->user, null, true)
            ->willReturn($this->singleTaskPaginator)
        ;

        $this
            ->taskUpdater
            ->expects($this->never())
            ->method('updateTaskWithValues')
        ;

        $this
            ->responder
            ->expects($this->once())
            ->method('createJsonResponse')
            ->with(
                $this->singleTaskPaginator,
                200,
                [],
                [
                    'view' => 'single',
                    'ltiClientId' => 'issuer',
                ]
            )
        ;
        $this->updateTaskRequestValidator->method('isAdministrative')->willReturn(false);
        $this->sut->__invoke($this->request, self::TASK_ID, self::TENANT_ID, $this->user, $this->accessToken);
    }

    /**
     * @throws \Exception
     */
    public function testInvokeWithTenantIdMismatchThrowsNotFoundException(): void
    {
        $differentTenantId = 'different_tenant_id';

        $this->task
            ->expects($this->atLeastOnce())
            ->method('getTenantId')
            ->willReturn($differentTenantId)
        ;

        $this->taskRepository
            ->expects($this->once())
            ->method('find')
            ->with(self::TASK_ID)
            ->willReturn($this->task)
        ;

        $this->expectException(NotFoundHttpException::class);
        $this->expectExceptionMessage('[T:tenant_id] Task with ID "task_id" does not exist');

        $this->sut->__invoke($this->request, self::TASK_ID, self::TENANT_ID, $this->user, $this->accessToken);
    }

    /**
     * @throws \Exception
     */
    public function testInvokeWithSubmittedStatusAndReadOnlyDoesNotThrowException(): void
    {
        $this->updateTaskRequestValidator->method('isReadOnly')->willReturn(true);
        $this->updateTaskRequestValidator->method('isAdministrative')->willReturn(false);
        $this->granted();

        $this->task
            ->expects($this->atLeastOnce())
            ->method('getTenantId')
            ->willReturn(self::TENANT_ID)
        ;

        $this->taskRepository
            ->expects($this->atLeastOnce())
            ->method('find')
            ->with(self::TASK_ID)
            ->willReturn($this->task)
        ;

        $this->taskUpdater
            ->expects($this->never())
            ->method('updateTaskWithValues')
        ;

        $this->singleTaskPaginatorFactory
            ->expects($this->once())
            ->method('create')
            ->with($this->task, $this->user, null, true)
            ->willReturn($this->singleTaskPaginator)
        ;

        $this->responder
            ->expects($this->once())
            ->method('createJsonResponse')
            ->willReturn(new JsonResponse())
        ;

        $result = $this->sut->__invoke($this->request, self::TASK_ID, self::TENANT_ID, $this->user, $this->accessToken);

        $this->assertInstanceOf(JsonResponse::class, $result);
    }

    /**
     * @throws \Exception
     */
    public function testInvokeWithCancelledTaskReturnsCancelledTaskResponse(): void
    {
        $this->expect(Task::STATUS_UNSCORED);
        $this->granted();
        $this->updateTaskRequestValidator->method('isReadOnly')->willReturn(false);

        $this->task
            ->expects($this->atLeastOnce())
            ->method('getUserId')
            ->willReturn(self::USER_ID)
        ;

        $this->sessionInterruptionChecker
            ->expects($this->once())
            ->method('check')
            ->with(self::USER_ID, self::TENANT_ID)
        ;

        $cancelledTaskResponse = $this->createMock(CancelledTaskResponse::class);
        $jsonResponse = new JsonResponse(['cancelled' => true]);

        $this->cancelledTasksMonitor
            ->expects($this->once())
            ->method('fromTask')
            ->with($this->task)
            ->willReturn($cancelledTaskResponse)
        ;

        $this->responder
            ->expects($this->once())
            ->method('createJsonResponse')
            ->with($cancelledTaskResponse)
            ->willReturn($jsonResponse)
        ;

        $this->taskUpdater
            ->expects($this->never())
            ->method('updateTaskWithValues')
        ;

        $result = $this->sut->__invoke($this->request, self::TASK_ID, self::TENANT_ID, $this->user, $this->accessToken);

        $this->assertSame($jsonResponse, $result);
    }

    /**
     * @throws \Exception
     */
    public function testInvokeWithCancelledTaskMonitorThrowingBadRequestExceptionRethrows(): void
    {
        $this->expect(Task::STATUS_UNSCORED);
        $this->granted();
        $this->updateTaskRequestValidator->method('isReadOnly')->willReturn(false);

        $this->task
            ->expects($this->atLeastOnce())
            ->method('getUserId')
            ->willReturn(self::USER_ID)
        ;

        $this->sessionInterruptionChecker
            ->expects($this->once())
            ->method('check')
            ->with(self::USER_ID, self::TENANT_ID)
        ;

        $this->cancelledTasksMonitor
            ->expects($this->once())
            ->method('fromTask')
            ->with($this->task)
            ->willThrowException(new BadRequestHttpException('Cancelled task error'))
        ;

        $this->expectException(BadRequestHttpException::class);
        $this->expectExceptionMessage('Cancelled task error');

        $this->sut->__invoke($this->request, self::TASK_ID, self::TENANT_ID, $this->user, $this->accessToken);
    }

    /**
     * @throws \Exception
     */
    public function testInvokeWithAdministrativeModePassesCorrectParameters(): void
    {
        $this->granted();
        $this->expect(Task::STATUS_UNSCORED);
        $this->updateTaskRequestValidator->method('isReadOnly')->willReturn(false);
        $this->updateTaskRequestValidator->method('isAdministrative')->willReturn(true);

        $this->task
            ->expects($this->atLeastOnce())
            ->method('getUserId')
            ->willReturn(self::USER_ID)
        ;

        $this->task
            ->expects($this->atLeastOnce())
            ->method('getId')
            ->willReturn(new TaskId(self::TASK_ID))
        ;

        $this->sessionInterruptionChecker
            ->expects($this->once())
            ->method('check')
            ->with(self::USER_ID, self::TENANT_ID)
        ;

        $this->singleTaskPaginatorFactory
            ->expects($this->once())
            ->method('create')
            ->with($this->task, $this->user, null, false)
            ->willReturn($this->singleTaskPaginator)
        ;

        $this->responder
            ->expects($this->once())
            ->method('createJsonResponse')
            ->with(
                $this->singleTaskPaginator,
                Response::HTTP_OK,
                [],
                [
                    'view' => 'single',
                    'ltiClientId' => 'issuer',
                ]
            )
            ->willReturn(new JsonResponse())
        ;

        $this->activityLoggerService
            ->expects($this->once())
            ->method('logTasksAction')
            ->with(
                ActivityLoggerService::ACTION_UPDATE,
                self::USER_ID,
                true,
                self::TENANT_ID,
                $this->task
            )
        ;

        $this->sut->__invoke($this->request, self::TASK_ID, self::TENANT_ID, $this->user, $this->accessToken);
    }

    /**
     * @throws \Exception
     */
    public function testInvokeLogsActivityOnSuccessfulUpdate(): void
    {
        $this->granted();
        $this->expect(Task::STATUS_UNSCORED);
        $this->updateTaskRequestValidator->method('isReadOnly')->willReturn(false);
        $this->updateTaskRequestValidator->method('isAdministrative')->willReturn(false);

        $this->task
            ->expects($this->atLeastOnce())
            ->method('getUserId')
            ->willReturn(self::USER_ID)
        ;

        $this->task
            ->expects($this->atLeastOnce())
            ->method('getId')
            ->willReturn(new TaskId(self::TASK_ID))
        ;

        $this->sessionInterruptionChecker
            ->expects($this->once())
            ->method('check')
            ->with(self::USER_ID, self::TENANT_ID)
        ;

        $this->singleTaskPaginatorFactory
            ->expects($this->once())
            ->method('create')
            ->willReturn($this->singleTaskPaginator)
        ;

        $this->responder
            ->expects($this->once())
            ->method('createJsonResponse')
            ->willReturn(new JsonResponse())
        ;

        $this->activityLoggerService
            ->expects($this->once())
            ->method('logTasksAction')
            ->with(
                ActivityLoggerService::ACTION_UPDATE,
                self::USER_ID,
                false,
                self::TENANT_ID,
                $this->task
            )
        ;

        $this->sut->__invoke($this->request, self::TASK_ID, self::TENANT_ID, $this->user, $this->accessToken);
    }

    /**
     * @throws \Exception
     */
    public function testInvokeWithActivityLoggerExceptionLogsErrorButDoesNotThrow(): void
    {
        $this->granted();
        $this->expect(Task::STATUS_UNSCORED);
        $this->updateTaskRequestValidator->method('isReadOnly')->willReturn(false);
        $this->updateTaskRequestValidator->method('isAdministrative')->willReturn(false);

        $this->task
            ->expects($this->atLeastOnce())
            ->method('getUserId')
            ->willReturn(self::USER_ID)
        ;

        $this->task
            ->expects($this->atLeastOnce())
            ->method('getId')
            ->willReturn(new TaskId(self::TASK_ID))
        ;

        $this->sessionInterruptionChecker
            ->expects($this->once())
            ->method('check')
            ->with(self::USER_ID, self::TENANT_ID)
        ;

        $this->activityLoggerService
            ->expects($this->once())
            ->method('logTasksAction')
            ->willThrowException(new \RuntimeException('Activity log failed'))
        ;

        $this->logger
            ->expects($this->once())
            ->method('error')
            ->with($this->stringContains('Unable to log activity'))
        ;

        $this->singleTaskPaginatorFactory
            ->expects($this->once())
            ->method('create')
            ->willReturn($this->singleTaskPaginator)
        ;

        $this->responder
            ->expects($this->once())
            ->method('createJsonResponse')
            ->willReturn(new JsonResponse())
        ;

        $result = $this->sut->__invoke($this->request, self::TASK_ID, self::TENANT_ID, $this->user, $this->accessToken);

        $this->assertInstanceOf(JsonResponse::class, $result);
    }

    /**
     * @throws \Exception
     */
    public function testInvokeDoesNotLogActivityInReadOnlyMode(): void
    {
        $this->updateTaskRequestValidator->method('isReadOnly')->willReturn(true);
        $this->updateTaskRequestValidator->method('isAdministrative')->willReturn(false);
        $this->granted();

        $this->task
            ->expects($this->atLeastOnce())
            ->method('getTenantId')
            ->willReturn(self::TENANT_ID)
        ;

        $this->taskRepository
            ->expects($this->atLeastOnce())
            ->method('find')
            ->with(self::TASK_ID)
            ->willReturn($this->task)
        ;

        $this->singleTaskPaginatorFactory
            ->expects($this->once())
            ->method('create')
            ->willReturn($this->singleTaskPaginator)
        ;

        $this->responder
            ->expects($this->once())
            ->method('createJsonResponse')
            ->willReturn(new JsonResponse())
        ;

        $this->activityLoggerService
            ->expects($this->never())
            ->method('logTasksAction')
        ;

        $this->sut->__invoke($this->request, self::TASK_ID, self::TENANT_ID, $this->user, $this->accessToken);
    }

    /**
     * @throws \Exception
     */
    public function testInvokeCallsTaskUpdaterWithCorrectParameters(): void
    {
        $this->granted();
        $this->expect(Task::STATUS_UNSCORED);
        $this->updateTaskRequestValidator->method('isReadOnly')->willReturn(false);
        $this->updateTaskRequestValidator->method('isAdministrative')->willReturn(false);

        $note = 'test note';
        $bookmarked = true;
        $highlights = ['highlight1', 'highlight2'];
        $outcomeDeclarations = ['outcome1' => 'value1'];

        $this->task
            ->expects($this->atLeastOnce())
            ->method('getUserId')
            ->willReturn(self::USER_ID)
        ;

        $this->task
            ->expects($this->atLeastOnce())
            ->method('getId')
            ->willReturn(new TaskId(self::TASK_ID))
        ;

        $this->task
            ->expects($this->once())
            ->method('getNote')
            ->willReturn('existing note')
        ;

        $this->sessionInterruptionChecker
            ->expects($this->once())
            ->method('check')
            ->with(self::USER_ID, self::TENANT_ID)
        ;

        $this->updateTaskRequestValidator
            ->expects($this->once())
            ->method('getNote')
            ->with($this->request, 'existing note')
            ->willReturn($note)
        ;

        $this->updateTaskRequestValidator
            ->expects($this->once())
            ->method('getBookmarked')
            ->with($this->request)
            ->willReturn($bookmarked)
        ;

        $this->updateTaskRequestValidator
            ->expects($this->once())
            ->method('getHighlights')
            ->with($this->request)
            ->willReturn($highlights)
        ;

        $this->updateTaskRequestValidator
            ->expects($this->once())
            ->method('getOutcomeDeclarations')
            ->with($this->request, $this->task)
            ->willReturn($outcomeDeclarations)
        ;

        $this->taskUpdater
            ->expects($this->once())
            ->method('updateTaskWithValues')
            ->with($this->task, $note, $bookmarked, $highlights, $outcomeDeclarations)
        ;

        $this->singleTaskPaginatorFactory
            ->expects($this->once())
            ->method('create')
            ->willReturn($this->singleTaskPaginator)
        ;

        $this->responder
            ->expects($this->once())
            ->method('createJsonResponse')
            ->willReturn(new JsonResponse())
        ;

        $this->sut->__invoke($this->request, self::TASK_ID, self::TENANT_ID, $this->user, $this->accessToken);
    }

    private function expect(string $status): void
    {
        $this->task
            ->expects($this->atLeastOnce())
            ->method('getStatus')
            ->willReturn($status)
        ;

        $this->task
            ->expects($this->atLeastOnce())
            ->method('getTenantId')
            ->willReturn(self::TENANT_ID)
        ;

        $this->task
            ->method('getId')
            ->willReturn(new TaskId(self::TASK_ID));

        $this->taskRepository
            ->expects($this->atLeastOnce())
            ->method('find')
            ->with(self::TASK_ID)
            ->willReturn($this->task)
        ;
    }

    private function granted(): void
    {
        $this
            ->security
            ->expects($this->atLeastOnce())
            ->method('isGranted')
            ->with(TaskVoter::CAN_UPDATE_OUTCOME_DECLARATIONS, $this->task)
            ->willReturn(true);
    }
}
