<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Lti\Redirector;

use App\Domain\Entity\SessionToken;
use App\Domain\ValueObject\Id\SessionTokenId;
use App\Lti\Redirector\Exception\LtiRedirectorException;
use App\Lti\Redirector\LtiRedirector;
use App\Security\Session\SessionTokenCreator;
use App\Service\Tenant\TenantManager;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class LtiRedirectorTest extends TestCase
{
    /** @var LtiRedirector */
    private $subject;

    /** @var TenantManager|MockObject  */
    private $tenantManagerMock;

    private const SCORING_MODE_KEY = 'scoringMode';
    private const SCORING_MODE_VALUE = 'test';

    protected function setUp(): void
    {
        $this->tenantManagerMock = $this->createMock(TenantManager::class);
        $this->subject = new LtiRedirector($this->tenantManagerMock);
    }

    public function testRedirectThrowsException(): void
    {
        $sessionTokenMock = $this->createMock(SessionToken::class);
        $sessionTokenMock
            ->method('getTenantId')
            ->willReturn('tenant-1');
        $sessionTokenMock
            ->method('getId')
            ->willReturn(new SessionTokenId('foo'));
        $sessionTokenMock
            ->method('getUserId')
            ->willReturn('user-1');

        $this->expectException(LtiRedirectorException::class);

        $this->subject->redirect($sessionTokenMock);
    }

    public function testRedirect(): void
    {
        $sessionTokenMock = $this->createMock(SessionToken::class);
        $sessionTokenMock
            ->method('getTenantId')
            ->willReturn('tenant-1');
        $sessionTokenMock
            ->method('getId')
            ->willReturn($sessionTokenId = new SessionTokenId('foo'));
        $sessionTokenMock
            ->method('getUserId')
            ->willReturn('userId');
        $this->tenantManagerMock
            ->method('getMSConfigurationsFromTenants')
            ->with('tenant-1')
            ->willReturn(['static_url' => 'https://redirect.to']);
        $redirectResponseUrl = $this->subject->redirect($sessionTokenMock)->getTargetUrl();


        self::assertStringStartsWith('https://redirect.to', $redirectResponseUrl);
        self::assertStringContainsString(sprintf('session_token=%s', $sessionTokenId->asString()), $redirectResponseUrl);
    }

    public function testRedirectWithScoringModeParameter(): void
    {
        $sessionTokenMock = $this->createMock(SessionToken::class);
        $sessionTokenMock
            ->method('getTenantId')
            ->willReturn('tenant-1');
        $sessionTokenMock
            ->method('getId')
            ->willReturn($sessionTokenId = new SessionTokenId('foo'));
        $sessionTokenMock
            ->method('getUserId')
            ->willReturn('userId');
        $sessionTokenMock
            ->method('getDatum')
            ->with(self::SCORING_MODE_KEY)
            ->willReturn(self::SCORING_MODE_VALUE);
        $this->tenantManagerMock
            ->method('getMSConfigurationsFromTenants')
            ->with('tenant-1')
            ->willReturn(['static_url' => 'https://redirect.to']);
        $redirectResponseUrl = $this->subject->redirect($sessionTokenMock)->getTargetUrl();


        self::assertStringStartsWith('https://redirect.to', $redirectResponseUrl);
        self::assertStringContainsString(sprintf('session_token=%s', $sessionTokenId->asString()), $redirectResponseUrl);
        self::assertStringContainsString(
            sprintf('%s=%s', self::SCORING_MODE_KEY, self::SCORING_MODE_VALUE),
            $redirectResponseUrl
        );
    }
}
