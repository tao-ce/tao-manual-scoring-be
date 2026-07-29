<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\Service\Task;

use App\Service\Task\Exception\TaskSubmitterException;
use App\Service\Task\TaskSubmitter;
use App\Tests\Fixtures\ItemAttempt\ItemAttemptsFixture;
use App\Tests\Fixtures\User\WorkflowUsersFixture;
use App\Tests\Traits\DatabaseTestingTrait;
use Carbon\Carbon;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use App\Tests\Traits\SqlCountingTrait;

final class TaskSubmitterTest extends KernelTestCase
{
    use SqlCountingTrait;
    use DatabaseTestingTrait;

    private TaskSubmitter $subject;

    protected function setUp(): void
    {
        Carbon::setTestNow(Carbon::createFromTimestamp(0));

        $this->setUpDatabase(static::bootKernel());

        $this->addFixture(WorkflowUsersFixture::class);
        $this->addFixture(ItemAttemptsFixture::class);
        $this->executeFixtures();

        $this->subject = static::getContainer()->get(TaskSubmitter::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function testSubmitTasksOfUserLtiWithNoTasksThrowsException(): void
    {
        $this->expectException(TaskSubmitterException::class);
        $this->expectExceptionMessage('No tasks to be submitted');

        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $this->subject->submitTasksOfUserLti($user, 'scoring', 'tenant-1');
    }

    public function testSubmitTasksByDeliveryExecutionIdWithNoTasksThrowsException(): void
    {
        $this->expectException(TaskSubmitterException::class);
        $this->expectExceptionMessage('No tasks to be submitted');

        $this->subject->submitTasksByDeliveryExecutionId('non-existent-delivery-execution-id');
    }
}
