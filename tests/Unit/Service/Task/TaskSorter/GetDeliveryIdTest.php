<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\Task\TaskSorter;

use App\Domain\Entity\SessionToken;
use App\Domain\Exception\TaskSorterException;
use App\Repository\ItemAttemptRepository;
use App\Repository\TestAttemptRepository;
use App\Service\Task\TaskSorter\GetDeliveryId;
use PHPUnit\Framework\TestCase;

class GetDeliveryIdTest extends TestCase
{
    private ItemAttemptRepository $itemAttemptRepositoryMock;
    private TestAttemptRepository $testAttemptRepositoryMock;
    private SessionToken $sessionTokenMock;
    private GetDeliveryId $getDeliveryId;

    protected function setUp(): void
    {
        $this->itemAttemptRepositoryMock = $this->createMock(ItemAttemptRepository::class);
        $this->testAttemptRepositoryMock = $this->createMock(TestAttemptRepository::class);

        $this->sessionTokenMock = $this->createMock(SessionToken::class);
        $this->sessionTokenMock->method('isScoringModeItem')->willReturn(true);
        $this->sessionTokenMock->method('isScoringModeTest')->willReturn(false);

        $this->getDeliveryId = new GetDeliveryId(
            $this->itemAttemptRepositoryMock,
            $this->testAttemptRepositoryMock
        );
    }

    public function testGetDeliverIdsFlippedThrowsException(): void {
        $this->expectException(TaskSorterException::class);
        $this->expectExceptionMessage('Unable to sort tasks without delivery ids');
        $this->getDeliveryId->getDeliverIdsFlipped($this->sessionTokenMock);
    }

    /**
     * @dataProvider getDeliveryIdsProvider
     */
    public function testGetDeliverIdsFlipped(
        array $expectedDeliveryIds,
        array $sessionTokenCalls,
        ?array $repositoryDeliveryIds = null
    ): void {
        if (count($sessionTokenCalls) > 0) {
            $this
                ->sessionTokenMock
                ->expects($this->exactly(count($sessionTokenCalls)))
                ->method('getDatum')
                ->willReturnOnConsecutiveCalls(...$sessionTokenCalls);
        }

        if (null !== $repositoryDeliveryIds) {
            $this->itemAttemptRepositoryMock
                ->expects($this->once())
                ->method('findDeliveryIdsByDeliveryExecutionIds')
                ->willReturn($repositoryDeliveryIds);
        }

        if (null !== $repositoryDeliveryIds) {
            $this->testAttemptRepositoryMock
                ->expects($this->never())
                ->method('findDeliveryIdsByDeliveryExecutionIds');
        }

        self::assertSame(
            $expectedDeliveryIds,
            $this->getDeliveryId->getDeliverIdsFlipped($this->sessionTokenMock)
        );
    }

    public static function getDeliveryIdsProvider(): array
    {
        return [
            'deliveryIds' => [
                'expectedDeliveryIds' => ['1' => 0, '2' => 1],
                'sessionTokenCalls' => [null, ['1', '2']],
                'repositoryDeliveryIds' => null,
            ],
            'deliveryExecutionIds' => [
                'expectedDeliveryIds' => ['3' => 0, '4' => 1],
                'sessionTokenCalls' => [['a', 'b']],
                'repositoryDeliveryIds' => ['3', '4'],
            ]
        ];
    }
}
