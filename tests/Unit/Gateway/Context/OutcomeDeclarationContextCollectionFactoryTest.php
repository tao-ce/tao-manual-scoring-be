<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Gateway\Context;

use App\Model\OutcomeDeclaration\OutcomeDeclaration;
use App\Model\TaskScore\TaskScoreCollection;
use App\Model\TaskScore\TaskScore;
use App\Gateway\Context\OutcomeDeclarationCollectionFactory;
use OAT\Library\GraderMessengerBridge\Context\Exception\ContextInvalidArgumentException;
use PHPUnit\Framework\TestCase;

class OutcomeDeclarationContextCollectionFactoryTest extends TestCase
{
    /** @var OutcomeDeclarationCollectionFactory */
    private $subject;

    protected function setUp(): void
    {
        $this->subject = new OutcomeDeclarationCollectionFactory();
    }

    public function testCreate(): void
    {
        self::assertSame(
            [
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

            ],
            $this->subject->create(
                $this->createTaskScoreCollectionMock(),
                false
            )->jsonSerialize()
        );
    }

    public function testCreateWithScale(): void
    {
        self::assertSame(
            [
                [
                    'outcomeDeclarationId' => 'outcome-declaration-1',
                    'score' => 1,
                    'scale' => 'A1'
                ],
                [
                    'outcomeDeclarationId' => 'outcome-declaration-2',
                    'score' => 2,
                    'scale' => 'A2'
                ],
                [
                    'outcomeDeclarationId' => 'outcome-declaration-3',
                    'score' => 3,
                    'scale' => 'A3'
                ],

            ],
            $this->subject->create(
                $this->createTaskScoreWithScaleCollectionMock(),
                false
            )->jsonSerialize()
        );
    }

    public function testCreateWithInvalidScaleValue(): void
    {
        self::expectException(ContextInvalidArgumentException::class);
        self::expectExceptionMessage(sprintf('%s is not a valid scale map key', 3));

        $this->subject->create(
            $this->createTaskScoreWithScaleAndMissingScaleValueCollectionMock(),
            false
        );
    }

    private function createTaskScoreCollectionMock(): TaskScoreCollection
    {
        return new TaskScoreCollection(
            array_map(
                function (int $score): TaskScore {
                    $taskScoreMock = $this->createMock(TaskScore::class);

                    $taskScoreMock->method('getValue')->willReturn($score);
                    $taskScoreMock->method('getOutcomeDeclarationId')->willReturn(sprintf('outcome-declaration-%d', $score));

                    return $taskScoreMock;
                },
                [1, 2, 3]
            )
        );
    }

    private function createTaskScoreWithScaleCollectionMock(): TaskScoreCollection
    {

        return new TaskScoreCollection(
            array_map(
                function (int $score): TaskScore {
                    $taskScoreMock = $this->createMock(TaskScore::class);

                    $taskScoreMock->method('getValue')->willReturn($score);
                    $taskScoreMock->method('getOutcomeDeclarationId')->willReturn(sprintf('outcome-declaration-%d', $score));

                    $outcomeDeclarationMock = $this->createMock(OutcomeDeclaration::class);
                    $outcomeDeclarationMock->method('hasScoringScale')->willReturn(true);
                    $outcomeDeclarationMock->method('getScoringScaleMap')->willReturn([
                        1 => 'A1',
                        2 => 'A2',
                        3 => 'A3'
                    ]);

                    $taskScoreMock->method('getOutcomeDeclaration')->willReturn($outcomeDeclarationMock);

                    return $taskScoreMock;
                },
                [1, 2, 3]
            )
        );
    }

    private function createTaskScoreWithScaleAndMissingScaleValueCollectionMock(): TaskScoreCollection
    {

        return new TaskScoreCollection(
            array_map(
                function (int $score): TaskScore {
                    $taskScoreMock = $this->createMock(TaskScore::class);

                    $taskScoreMock->method('getValue')->willReturn($score);
                    $taskScoreMock->method('getOutcomeDeclarationId')->willReturn(sprintf('outcome-declaration-%d', $score));

                    $outcomeDeclarationMock = $this->createMock(OutcomeDeclaration::class);
                    $outcomeDeclarationMock->method('hasScoringScale')->willReturn(true);
                    $outcomeDeclarationMock->method('getScoringScaleMap')->willReturn([
                        1 => 'A1',
                        2 => 'A2'
                    ]);

                    $taskScoreMock->method('getOutcomeDeclaration')->willReturn($outcomeDeclarationMock);

                    return $taskScoreMock;
                },
                [1, 2, 3]
            )
        );
    }
}
