<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Gateway\Context;

use App\Domain\Collection\TaskCollection;
use App\Domain\Entity\Item;
use App\Model\TaskScore\TaskScoreCollection;
use App\Domain\Entity\ItemAttempt;
use App\Domain\Entity\Task;
use App\Model\TaskScore\TaskScore;
use App\Gateway\Context\OutcomeDeclarationCollectionFactory;
use App\Gateway\Context\ScoreContextCollectionFactory;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ScoreContextCollectionFactoryTest extends TestCase
{
    /** @var ScoreContextCollectionFactory */
    private $subject;

    protected function setUp(): void
    {
        $this->subject = new ScoreContextCollectionFactory(
            new OutcomeDeclarationCollectionFactory()
        );
    }

    public function testCreate(): void
    {
        $taskScore1 = $this->createTaskScoreMock(1, [1, 2, 3]);
        $taskScore2 = $this->createTaskScoreMock(2, [4, 5, 6]);
        $taskScore3 = $this->createTaskScoreMock(3, [7, 8, 9]);

        self::assertSame(
            [
                [
                    'elementId' => 'item-1',
                    'isTestLevel' => false,
                    'outcomeDeclarations' => [
                        [
                            'outcomeDeclarationId' => 'outcome-declaration-1',
                            'score' => 1,
                        ],
                        [
                            'outcomeDeclarationId' => 'outcome-declaration-2',
                            'score' => 2,
                        ],
                        [
                            'outcomeDeclarationId' => 'outcome-declaration-3',
                            'score' => 3,
                        ],
                    ]
                ],
                [
                    'elementId' => 'item-2',
                    'isTestLevel' => false,
                    'outcomeDeclarations' => [
                        [
                            'outcomeDeclarationId' => 'outcome-declaration-4',
                            'score' => 4,
                        ],
                        [
                            'outcomeDeclarationId' => 'outcome-declaration-5',
                            'score' => 5,
                        ],
                        [
                            'outcomeDeclarationId' => 'outcome-declaration-6',
                            'score' => 6,
                        ],
                    ]
                ],
                [
                    'elementId' => 'item-3',
                    'isTestLevel' => false,
                    'outcomeDeclarations' => [
                        [
                            'outcomeDeclarationId' => 'outcome-declaration-7',
                            'score' => 7,
                        ],
                        [
                            'outcomeDeclarationId' => 'outcome-declaration-8',
                            'score' => 8,
                        ],
                        [
                            'outcomeDeclarationId' => 'outcome-declaration-9',
                            'score' => 9,
                        ],
                    ]
                ],
            ],

            $this->subject->create(
                new TaskCollection([
                    $taskScore1,
                    $taskScore2,
                    $taskScore3,
                ])
            )->jsonSerialize()
        );
    }

    private function createTaskScoreMock(int $index, array $scores): Task
    {
        $taskScores = new TaskScoreCollection(
            array_map(
                function (int $score): TaskScore {
                    $taskScoreMock = $this->createMock(TaskScore::class);

                    $taskScoreMock->method('getValue')->willReturn($score);
                    $taskScoreMock->method('getOutcomeDeclarationId')->willReturn(sprintf('outcome-declaration-%d', $score));

                    return $taskScoreMock;
                },
                $scores
            )
        );

        $item = $this->createMock(Item::class);
        $item->method('getTaoDeliveryId')->willReturn(sprintf("tao-delivery-id-%d", $index));

        $itemAttemptMock = $this->createMock(ItemAttempt::class);
        $itemAttemptMock->method('getTaoDeliveryExecutionId')->willReturn(sprintf('tao-delivery-execution-id-%d', $index));
        $itemAttemptMock->method('getAttempt')->willReturn(1);

        /** @var Task|MockObject $taskMock */
        $taskMock = $this->createMock(Task::class);
        $taskMock->method('getItemId')->willReturn(sprintf('item-%d', $index));
        $taskMock->method('getItemQtiId')->willReturn(sprintf('item-%d', $index));
        $taskMock->method('getItem')->willReturn($item);
        $taskMock->method('getItemAttempt')->willReturn($itemAttemptMock);
        $taskMock->method('getTaskScores')->willReturn($taskScores);
        $taskMock->method('getUserId')->willReturn('scorerId');

        return $taskMock;
    }
}
