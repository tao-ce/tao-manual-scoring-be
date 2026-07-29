<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2026 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\Session;

use App\Domain\Entity\SessionToken;
use App\HttpKernel\Exception\SessionInterruptedHttpException;
use App\Repository\SessionTokenRepository;
use App\Service\Session\SessionInterruptionChecker;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class SessionInterruptionCheckerTest extends TestCase
{
    private SessionTokenRepository|MockObject $sessionTokenRepository;
    private SessionInterruptionChecker $subject;

    protected function setUp(): void
    {
        $this->sessionTokenRepository = $this->createMock(SessionTokenRepository::class);
        $this->subject = new SessionInterruptionChecker($this->sessionTokenRepository);
    }

    public function testCheckThrowsExceptionWhenSessionIsInterrupted(): void
    {
        $userId = 'user-123';
        $tenantId = 'tenant-456';

        $sessionToken = $this->createMock(SessionToken::class);
        $sessionToken->method('isInterrupted')->willReturn(true);

        $this->sessionTokenRepository
            ->expects($this->once())
            ->method('findSessionTokenByUserIdAndTenantId')
            ->with($userId, $tenantId)
            ->willReturn($sessionToken);

        $this->expectException(SessionInterruptedHttpException::class);
        $this->expectExceptionMessage('Cannot score delivery executions while the session is interrupted.');

        $this->subject->check($userId, $tenantId);
    }

    public function testCheckReturnsSessionTokenWhenSessionIsNotInterrupted(): void
    {
        $userId = 'user-123';
        $tenantId = 'tenant-456';

        $sessionToken = $this->createMock(SessionToken::class);
        $sessionToken->method('isInterrupted')->willReturn(false);

        $this->sessionTokenRepository
            ->expects($this->once())
            ->method('findSessionTokenByUserIdAndTenantId')
            ->with($userId, $tenantId)
            ->willReturn($sessionToken);

        $result = $this->subject->check($userId, $tenantId);

        $this->assertSame($sessionToken, $result);
    }
}
