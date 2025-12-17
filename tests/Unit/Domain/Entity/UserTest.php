<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Entity;

use App\Domain\Entity\RefreshToken;
use App\Domain\Entity\User;
use Carbon\Carbon;
use DateTime;
use Doctrine\Common\Collections\ArrayCollection;
use DomainException;
use PHPUnit\Framework\TestCase;
use function PHPUnit\Framework\assertEquals;

final class UserTest extends TestCase
{
    private const TENANT_ID = 'tenantIdentifier';
    private const VALID_USERNAME = 'user';
    private const VALID_PASSWORD = 'password';

    private User $subject;

    protected function setUp(): void
    {
        $this->subject = new User(
            self::VALID_USERNAME,
            ['ROLE_WORKFLOW_USER']
        );
    }

    public function testIfSubjectIsInstanceOfValidClass(): void
    {
        $this->assertInstanceOf(User::class, $this->subject);
    }

    public function testIfUserNameCanBeSetCorrectly(): void
    {
        $this->assertEquals(self::VALID_USERNAME, $this->subject->getUsername());
    }

    public function testIfRolesCanBeSetCorrectly(): void
    {
        $this->subject->setRoles(['ROLE_SPM']);
        $this->assertSame(['ROLE_SPM'], $this->subject->getRoles());
    }

    public function testIfUserDoesNotHaveRolesAssignedThenItIsAWorkflowUser(): void
    {
        $this->assertSame(['ROLE_WORKFLOW_USER'], $this->subject->getRoles());
    }

    public function testIfGetSaltReturnsNull(): void
    {
        $this->assertNull($this->subject->getSalt());
    }
}
