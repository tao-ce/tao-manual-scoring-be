<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Exception;

use App\Domain\Entity\User;
use App\Domain\Exception\TaskNotFoundException;
use App\Domain\ValueObject\Id\SessionTokenId;
use App\Domain\ValueObject\Id\TaskId;
use PHPUnit\Framework\TestCase;

class TaskNotFoundExceptionTest extends TestCase
{
    public function testFromFindById(): void
    {
        $this->expectException(TaskNotFoundException::class);
        $this->expectExceptionMessage('Task with ID "123" does not exist at tenant "tenantId"');

        throw TaskNotFoundException::fromFindById(new TaskId('123'), 'tenantId');
    }

    public function fromFindTaskAssignedToUser(): void
    {
        $this->expectException(TaskNotFoundException::class);
        $this->expectExceptionMessage('Task with ID `foo` assigned to user `userName` does not exist');

        $userMock = $this->createMock(User::class);
        $userMock->method('getUsername')->willReturn('userName');

        throw TaskNotFoundException::fromFindTaskAssignedToUser(new TaskId('foo'), $userMock);
    }

    public function testFindFirstUnscoredTaskForSessionId(): void
    {
        $this->expectException(TaskNotFoundException::class);
        $this->expectExceptionMessage('Unable to find any unscored task for Session ID `sessionTokenId`');

        throw TaskNotFoundException::fromFindFirstUnscoredTaskForSessionId(new SessionTokenId('sessionTokenId'));
    }
}
