<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

namespace App\Tests\Unit\Action\Task;

use App\Action\Task\UpdateTaskAction;
use App\Domain\Entity\Item;
use App\Domain\Entity\Task;
use App\Domain\ValueObject\Id\TaskId;
use App\HttpKernel\Exception\TranslatableAccessDeniedHttpException;
use App\Repository\TaskRepository;
use App\Responder\SerializerResponder;
use App\Security\Voter\TaskVoter;
use App\Service\Task\CancelledTask\CancelledTasksMonitor;
use App\Service\Task\TaskUpdater;
use App\Validator\Exception\RequestValidationException;
use App\Validator\Task\UpdateTaskRequestValidator;
use Exception;
use Lcobucci\JWT\Token;
use Lcobucci\JWT\UnencryptedToken;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\Security;

class UpdateTaskActionTest extends TestCase
{
    private string $taskId = 'task_id';
    private string $tenantId = 'tenant_id';
    private UnencryptedToken $accessToken;
    private Request $request;
    private Task $task;
    private Item $item;
    private UpdateTaskAction $sut;
    private SerializerResponder $responder;
    private TaskRepository $taskRepository;
    private TaskUpdater $taskUpdater;
    private Security $security;
    private LoggerInterface $logger;

    protected function setUp(): void
    {
        $this->task = $this->createMock(Task::class);
        $this->item = $this->createMock(Item::class);
        $this->request = $this->createMock(Request::class);
        $this->accessToken = $this->createMock(UnencryptedToken::class);
        $this->responder = $this->createMock(SerializerResponder::class);
        $this->taskRepository = $this->createMock(TaskRepository::class);
        $this->taskUpdater = $this->createMock(TaskUpdater::class);
        $this->security = $this->createMock(Security::class);
        $this->logger = $this->createMock(LoggerInterface::class);

        $this->sut = new UpdateTaskAction(
            $this->responder,
            $this->taskRepository,
            $this->taskUpdater,
            $this->createMock(UpdateTaskRequestValidator::class),
            $this->createMock(CancelledTasksMonitor::class),
            $this->security,
            $this->logger
        );
    }

    /**
     * @throws Exception
     */
    public function testInvokeWithTaskIdDoNotExistThrowsNotFoundException(): void
    {
        $this->expectException(NotFoundHttpException::class);
        $this->expectExceptionMessage('[T:tenant_id] Task with ID "task_id" does not exist');

        $this->sut->__invoke($this->request, $this->taskId, $this->tenantId, $this->accessToken);
    }

    /**
     * @throws Exception
     */
    public function testInvokeWithSubmittedStatusThrowsAccessDeniedException(): void
    {
        $this->expect(Task::STATUS_SUBMITTED);

        $this->expectException(TranslatableAccessDeniedHttpException::class);
        $this->expectExceptionMessage('[T:tenant_id] Task with ID "task_id" is already scored and submitted');

        $this->sut->__invoke($this->request, $this->taskId, $this->tenantId, $this->accessToken);
    }

    /**
     * @throws Exception
     */
    public function testInvokeWithAccessNotGrantedThrowsAccessDeniedException(): void
    {
        $this->expect(Task::STATUS_UNSCORED);

        $this->expectException(AccessDeniedException::class);
        $this->expectExceptionMessage('[T:tenant_id] User is not authorized to update task with ID "task_id"');

        $this->sut->__invoke($this->request, $this->taskId, $this->tenantId, $this->accessToken);
    }

    /**
     * @throws Exception
     */
    public function testInvokeThrowsException(): void
    {
        $this->expect(Task::STATUS_UNSCORED);
        $this->granted();

        $this
            ->taskUpdater
            ->expects($this->once())
            ->method('updateTaskWithValues')
            ->willThrowException(new RequestValidationException('message'));

        $this
            ->logger
            ->expects($this->once())
            ->method('error')
            ->with('message');

        $this->sut->__invoke($this->request, $this->taskId, $this->tenantId, $this->accessToken);
    }

    /**
     * @throws Exception
     */
    public function testInvoke(): void
    {
        $this->expect(Task::STATUS_UNSCORED);
        $this->granted();

        $this
            ->accessToken
            ->expects($this->once())
            ->method('claims')
            ->willReturn(new Token\DataSet(['RegisteredClaims::ISSUER' => 'issuer'], 'encoded'));

        $this
            ->responder
            ->expects($this->once())
            ->method('createJsonResponse')
            ->with(
                $this->task,
                200,
                [],
                [
                    'view' => 'single',
                    'ltiClientId' => null,
                ]
            );

        $this->sut->__invoke($this->request, $this->taskId, $this->tenantId, $this->accessToken);
    }

    private function expect(string $status): void
    {
        $this->task
            ->expects($this->atLeastOnce())
            ->method('getItem')
            ->willReturn($this->item);

        $this->item
            ->expects($this->atLeastOnce())
            ->method('getTenantId')
            ->willReturn($this->tenantId);

        $this
            ->taskRepository
            ->expects($this->atLeastOnce())
            ->method('find')
            ->with(new TaskId($this->taskId))
            ->willReturn($this->task);

        $this->task
            ->expects($this->atLeastOnce())
            ->method('getStatus')
            ->willReturn($status);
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
