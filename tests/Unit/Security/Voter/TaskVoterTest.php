<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Security\Voter;

use App\Domain\Entity\Task;
use App\Domain\Entity\User;
use App\Security\Voter\TaskVoter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;

class TaskVoterTest extends TestCase
{
    private TaskVoter $subject;

    private TokenInterface $tokenMock;

    private Task $taskMock;

    private User $userMock;

    protected function setUp(): void
    {
        $this->userMock = $this->createMock(User::class);
        $this->taskMock = $this->createMock(Task::class);
        $this->tokenMock = $this->createMock(TokenInterface::class);
        $this->subject = new TaskVoter();
    }

    /**
     * @dataProvider voteUpdateAttributesProvider
     */
    public function testTaskVoterSupportUpdateTask(
        array $voteAttributes,
        string $username1,
        string $username2,
        int $expectedResult
    ): void {
        $this->tokenMock
            ->expects(self::once())
            ->method('getUser')
            ->willReturn($this->userMock);

        $this->taskMock
            ->expects(self::exactly(2))
            ->method('getUserId')
            ->willReturn('userid');

        $this->userMock
            ->expects(self::exactly(1))
            ->method('getUsername')
            ->willReturnOnConsecutiveCalls($username1, $username2);

        $result = $this->subject->vote($this->tokenMock, $this->taskMock, $voteAttributes);
        self::assertEquals($expectedResult, $result);
    }

    /**
     * @dataProvider voteWithMultipleAttributes
     */
    public function testTaskVoterWithMultipleAttributes(array $attributes, int $expectedResult): void
    {
        $result = $this->subject->vote($this->tokenMock, $this->taskMock, $attributes);
        self::assertEquals($expectedResult, $result);
    }

    public function voteUpdateAttributesProvider(): array
    {
        return [
            'update by user that can assign' => [
                [TaskVoter::CAN_UPDATE_OUTCOME_DECLARATIONS],
                '1',
                '1',
                -1,
            ],
            'update by user that can not assign' => [
                [TaskVoter::CAN_UPDATE_OUTCOME_DECLARATIONS],
                '1',
                '2',
                -1,
            ],
        ];
    }

    public function voteWithMultipleAttributes(): array
    {
        return [
            'not existing attribute' => [
                ['NonExistingAttribute'],
                0,
            ],
        ];
    }
}
