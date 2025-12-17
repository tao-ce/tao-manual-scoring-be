<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Lti\Launcher;

use App\Domain\Entity\SessionToken;
use App\Domain\ValueObject\Id\SessionTokenId;
use App\Lti\Launcher\Exception\LtiLauncherException;
use App\Lti\Launcher\LtiLauncher;
use App\Lti\Redirector\LtiRedirector;
use App\Security\Session\Exception\SessionTokenCreatorException;
use App\Security\Session\SessionTokenCreator;
use App\Service\Tenant\TenantManager;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayloadInterface;
use OAT\Library\Lti1p3Core\Message\Payload\MessagePayloadInterface;
use OAT\Library\Lti1p3Core\User\UserIdentityInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class LtiLauncherTest extends TestCase
{
    private SessionTokenCreator|MockObject $tokenCreatorMock;
    private TenantManager|MockObject $tenantManagerMock;
    private LoggerInterface|MockObject $loggerMock;
    private LtiLauncher  $subject;

    protected function setUp(): void
    {
        $this->tokenCreatorMock = $this->createMock(SessionTokenCreator::class);
        $this->loggerMock = $this->createMock(LoggerInterface::class);
        $this->tenantManagerMock = $this->createMock(TenantManager::class);
        $this->subject = new LtiLauncher(
            $this->tokenCreatorMock,
            new LtiRedirector($this->tenantManagerMock),
            $this->loggerMock
        );
    }

    public function testLaunchInvalidPayload(): void
    {
        $this->expectException(LtiLauncherException::class);
        $this->subject->launch(null);
    }

    public function testLaunch(): void
    {
        $userIdentityMock = $this->createMock(UserIdentityInterface::class);
        $userIdentityMock
            ->method('getIdentifier')
            ->willReturn('foo');

        $payloadMock = $this->createMock(LtiMessagePayloadInterface::class);
        $payloadMock
            ->method('hasClaim')
            ->with(MessagePayloadInterface::CLAIM_SUB)
            ->willReturn(true);

        $this->tenantManagerMock->method('getMSConfigurationsFromTenants')->willReturn(['static_url' => 'https://redirect.to']);

        $sessionTokenMock = $this->createMock(SessionToken::class);
        $sessionTokenMock
            ->method('getId')
            ->willReturn(new SessionTokenId($sessionTokenId = 'foo'));

        $sessionTokenMock->method('getUserId')->willReturn('userId-1');
        $sessionTokenMock->method('getTenantId')->willReturn('tenant-1');
        $this
            ->tokenCreatorMock
            ->method('createFromLtiMessagePayload')
            ->willReturn($sessionTokenMock);

        $this
            ->loggerMock
            ->expects(self::never())
            ->method('debug');

        $redirectResponse = $this->subject->launch($payloadMock);

        self::assertStringStartsWith('https://redirect.to', $redirectResponse->getTargetUrl());
        self::assertStringContainsString(sprintf('session_token=%s', $sessionTokenId), $redirectResponse->getTargetUrl());
    }

    public function testLaunchThrowsUnableToCreateException(): void
    {
        $payloadMock = $this->createMock(LtiMessagePayloadInterface::class);

        $sessionTokenCreatorException = new SessionTokenCreatorException('Error');

        $this->tokenCreatorMock
            ->method('createFromLtiMessagePayload')
            ->willThrowException($sessionTokenCreatorException);

        $this->loggerMock
            ->expects(self::once())
            ->method('debug')
            ->with(
                '[IRRECOVERABLE] Error',
                ['exception' => $sessionTokenCreatorException]
            );

        $this->expectException(LtiLauncherException::class);
        $this->expectExceptionMessage('Unable to create session token');

        $this->subject->launch($payloadMock);
    }

    public function testLaunchThrowsLtiRedirectorException(): void
    {
        $userIdentityMock = $this->createMock(UserIdentityInterface::class);
        $userIdentityMock
            ->method('getIdentifier')
            ->willReturn('foo');

        $payloadMock = $this->createMock(LtiMessagePayloadInterface::class);
        $payloadMock
            ->method('hasClaim')
            ->with(MessagePayloadInterface::CLAIM_SUB)
            ->willReturn(true);

        $sessionTokenMock = $this->createMock(SessionToken::class);
        $sessionTokenMock
            ->method('getId')
            ->willReturn(new SessionTokenId('foo'));
        $this->tenantManagerMock->method('getMSConfigurationsFromTenants')->willReturn([]);

        $sessionTokenMock->method('getUserId')->willReturn('userid-1');
        $sessionTokenMock->method('getTenantId')->willReturn('tenant-1');

        $this
            ->tokenCreatorMock
            ->method('createFromLtiMessagePayload')
            ->willReturn($sessionTokenMock);

        $this->loggerMock
            ->expects(self::once())
            ->method('debug')
            ->with(
                'Unable to redirect',
                self::anything()
            );

        $this->expectException(LtiLauncherException::class);
        $this->expectExceptionMessage('Unable to launch');

        $this->subject->launch($payloadMock);
    }
}
