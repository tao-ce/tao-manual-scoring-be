<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Gateway\Context;

use App\Model\TaskScore\TaskScoreCollection;
use App\Model\TaskScore\TaskScore;
use App\Gateway\Context\OutcomeDeclarationCollectionFactory;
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
                $this->createTaskScoreCollectionMock()
            )->jsonSerialize()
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
}
