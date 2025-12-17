<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Lti\Payload\Processor;

use App\Domain\Entity\SessionToken;
use App\Domain\Entity\User;
use App\Lti\Payload\Processor\Exception\LtiPayloadProcessorException;
use App\Lti\Payload\Processor\LtiPayloadIdentityProcessor;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayload;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayloadInterface;
use OAT\Library\Lti1p3Core\User\UserIdentityInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Role\RoleHierarchy;
use Symfony\Component\Security\Core\Role\RoleHierarchyInterface;

final class LtiPayloadIdentityProcessorTest extends TestCase
{
    private RoleHierarchyInterface $roleHierarchyMock;
    private LtiMessagePayloadInterface $payloadMock;
    private SessionToken $sessionTokenMock;

    private LtiPayloadIdentityProcessor $ltiPayloadIdentityProcessor;

    protected function setUp(): void
    {
        $this->roleHierarchyMock = $this->createMock(RoleHierarchy::class);

        $this->payloadMock = $this->createMock(LtiMessagePayload::class);
        $this->sessionTokenMock = $this->createMock(SessionToken::class);

        $this->ltiPayloadIdentityProcessor = new LtiPayloadIdentityProcessor();
    }

    public function testProcessWithoutUserIdentity(): void
    {
        $this->expectException(LtiPayloadProcessorException::class);
        $this->expectExceptionMessage('Missing `sub` claim');

        $this->payloadMock
            ->expects(self::once())
            ->method('getUserIdentity')
            ->willReturn(null);

        $this->ltiPayloadIdentityProcessor->process($this->payloadMock, $this->sessionTokenMock);
    }

    public function testProcessWithoutUserAndTryToCreate(): void
    {
        $this->payloadMock
            ->expects(self::once())
            ->method('getClaim')
            ->with('tenant_id')
            ->willReturn('TENANT-ID');

        $userIdentityMock = $this->createMock(UserIdentityInterface::class);
        $userIdentityMock
            ->expects(self::once())
            ->method('getIdentifier')
            ->willReturn('USER-IDENTITY');

        $this->payloadMock
            ->expects(self::exactly(2))
            ->method('getUserIdentity')
            ->willReturn($userIdentityMock);

        $this->ltiPayloadIdentityProcessor->process($this->payloadMock, $this->sessionTokenMock);
    }

    public function testProcessWithoutUserAndCreateNewUser(): void
    {
        $this->payloadMock
            ->expects(self::once())
            ->method('getClaim')
            ->with('tenant_id')
            ->willReturn('TENANT-ID');

        $userMock = $this->createMock(User::class);

        $userIdentityMock = $this->createMock(UserIdentityInterface::class);
        $userIdentityMock
            ->expects(self::once())
            ->method('getIdentifier')
            ->willReturn('USER-IDENTITY');

        $this->payloadMock
            ->expects(self::exactly(2))
            ->method('getUserIdentity')
            ->willReturn($userIdentityMock);

        $this->sessionTokenMock
            ->expects(self::once())
            ->method('setUserId')
            ->with('USER-IDENTITY');

        $this->ltiPayloadIdentityProcessor->process($this->payloadMock, $this->sessionTokenMock);
    }

    public function testProcessWithUserIsNotLti(): void
    {
        $this->payloadMock
            ->expects(self::once())
            ->method('getClaim')
            ->with('tenant_id')
            ->willReturn('TENANT-ID');

        $userMock = $this->createMock(User::class);
        $userMock->method('getRoles')->willReturn([]);

        $userIdentityMock = $this->createMock(UserIdentityInterface::class);
        $userIdentityMock
            ->expects(self::once())
            ->method('getIdentifier')
            ->willReturn('USER-IDENTITY');

        $this->payloadMock
            ->expects(self::exactly(2))
            ->method('getUserIdentity')
            ->willReturn($userIdentityMock);

        $this->ltiPayloadIdentityProcessor->process($this->payloadMock, $this->sessionTokenMock);
    }

    public function testProcessWithUserIsLti(): void
    {
        $this->payloadMock
            ->expects(self::once())
            ->method('getClaim')
            ->with('tenant_id')
            ->willReturn('TENANT-ID');

        $userMock = $this->createMock(User::class);
        $userMock->method('getRoles')->willReturn(['ROLE_LTI_USER']);

        $userIdentityMock = $this->createMock(UserIdentityInterface::class);
        $userIdentityMock
            ->expects(self::once())
            ->method('getIdentifier')
            ->willReturn('USER-IDENTITY');

        $this->payloadMock
            ->expects(self::exactly(2))
            ->method('getUserIdentity')
            ->willReturn($userIdentityMock);

        $this->sessionTokenMock
            ->expects(self::once())
            ->method('setUserId')
            ->with('USER-IDENTITY');

        $this->ltiPayloadIdentityProcessor->process($this->payloadMock, $this->sessionTokenMock);
    }
}
