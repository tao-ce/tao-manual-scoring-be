<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Lti\Service;

use App\Domain\Collection\ItemAttemptCollection;
use App\Domain\Collection\TestAttemptCollection;
use App\Domain\Entity\SessionToken;
use App\Domain\Message\Command\CreateLtiTasksCommand;
use App\Domain\ValueObject\Id\SessionTokenId;
use App\Lti\Service\LtiTasksCreator;
use App\Repository\ItemAttemptRepository;
use App\Repository\TaskRepository;
use App\Repository\TestAttemptRepository;
use PHPUnit\Framework\TestCase;

final class LtiTasksCreatorTest extends TestCase
{
    private ItemAttemptRepository $itemAttemptRepository;
    private TestAttemptRepository $testAttemptRepository;
    private TaskRepository $taskRepository;
    private SessionToken $sessionTokenMock;
    private LtiTasksCreator $ltiTasksCreator;

    protected function setUp(): void
    {
        $this->itemAttemptRepository = $this->createMock(ItemAttemptRepository::class);
        $this->testAttemptRepository = $this->createMock(TestAttemptRepository::class);
        $this->taskRepository = $this->createMock(TaskRepository::class);

        $this->ltiTasksCreator = new LtiTasksCreator(
            $this->itemAttemptRepository,
            $this->testAttemptRepository,
            $this->taskRepository
        );

        $this->sessionTokenMock = $this->createMock(SessionToken::class);
    }

    /**
     * @dataProvider provideSessionData
     */
    public function testCreateFromSession(array $session): void
    {
        $this->sessionTokenMock->method('getId')->willReturn(new SessionTokenId('id-1'));
        $this->sessionTokenMock->method('getTenantId')->willReturn('tenantId-1');
        $this->sessionTokenMock->method('getUserId')->willReturn('scorer-1');
        $this->sessionTokenMock->method('isScoringModeTest')->willReturn($session['scoringMode'] === 'test');
        $this->sessionTokenMock->method('isScoringModeItem')->willReturn($session['scoringMode'] === 'item');
        $this->sessionTokenMock->method('isScoringModeAll')->willReturn($session['scoringMode'] === 'all');

        $this->sessionTokenMock
            ->method('getDatum')
            ->willReturnCallback(fn(string $key) => $session['getDatumMap'][$key] ?? null);

        foreach ($session['testAttemptRepositoryCalls'] ?? [] as $call) {
            $this
                ->testAttemptRepository
                ->expects(self::atLeastOnce())
                ->method($call['method'])
                ->willReturn($call['willReturn']);
        }

        foreach ($session['itemAttemptRepositoryCalls'] ?? [] as $call) {
            $this
                ->itemAttemptRepository
                ->expects(self::atLeastOnce())
                ->method($call['method'])
                ->willReturn($call['willReturn']);
        }

        $expectedCommand = new CreateLtiTasksCommand(
            $session['tenantId'],
            new SessionTokenId($session['id']),
            $session['isReview'],
            $session['scorersToReview'] ?? null
        );

        if ($session['testAttemptIds'] ?? null) {
            $expectedCommand->setTestAttemptIds($session['testAttemptIds']);
        }

        if ($session['itemAttemptIds'] ?? null) {
            $expectedCommand->setItemAttemptIds($session['itemAttemptIds']);
        }

        if (!empty($session['scorersToReview'])) {
            $this
                ->taskRepository
                ->method('countAllByTestAttemptsAndUserIdAndTaskType')
                ->willReturn(count($session['scorersToReview']));
            $this
                ->taskRepository
                ->method('countAllByItemAttemptsAndUserIdAndTaskType')
                ->willReturn(count($session['scorersToReview']));
        }

        $this->assertEquals(
            $expectedCommand,
            $this->ltiTasksCreator->createFromSessionToken($this->sessionTokenMock)
        );
    }

    protected static function provideSessionData(): array
    {
        return [
            'scoringModeTest-deliveryExecutionIds' => [
                [
                    'id' => 'id-1',
                    'tenantId' => 'tenantId-1',
                    'isReview' => false,
                    'scoringMode' => 'test',
                    'getDatumMap' => [
                        'isReview' => false,
                        'isReadOnly' => false,
                        'deliveryExecutionIds' => ['deliveryExecutionId-1'],
                    ],
                    'testAttemptRepositoryCalls' => [
                        [
                            'method' => 'findAllByTaoDeliveryExecutionIdsAndTenant',
                            'willReturn' => new TestAttemptCollection([])
                        ]
                    ],
                    'testAttemptIds' => []
                ]
            ],
            'scoringModeTest-deliveryIdsTestTakerIds' => [
                [
                    'id' => 'id-1',
                    'tenantId' => 'tenantId-1',
                    'isReview' => false,
                    'scoringMode' => 'test',
                    'getDatumMap' => [
                        'isReview' => false,
                        'isReadOnly' => false,
                        'deliveryExecutionIds' => null,
                        'testTakerIds' => ['testTakerId-1'],
                        'deliveryIds' => ['deliveryId-1'],
                    ],
                    'testAttemptRepositoryCalls' => [
                        [
                            'method' => 'findAllByTaoDeliveryIdsAndTaoTestTakerIdsAndTenant',
                            'willReturn' => new TestAttemptCollection([])
                        ]
                    ],
                    'testAttemptIds' => []
                ]
            ],
            'scoringModeItem-deliveryExecutionIds-withoutCategory' => [
                [
                    'id' => 'id-1',
                    'tenantId' => 'tenantId-1',
                    'isReview' => false,
                    'scoringMode' => 'item',
                    'getDatumMap' => [
                        'isReview' => false,
                        'isReadOnly' => false,
                        'deliveryExecutionIds' => ['deliveryExecutionId-1'],
                        'scoringCategory' => null,
                    ],
                    'itemAttemptRepositoryCalls' => [
                        [
                            'method' => 'findAllByTaoDeliveryExecutionIdsAndTenant',
                            'willReturn' => new ItemAttemptCollection([])
                        ]
                    ],
                    'itemAttemptIds' => []
                ]
            ],
            'scoringModeItem-deliveryIdsTestTakerIds-withoutCategory' => [
                [
                    'id' => 'id-1',
                    'tenantId' => 'tenantId-1',
                    'isReview' => false,
                    'scoringMode' => 'item',
                    'getDatumMap' => [
                        'isReview' => false,
                        'isReadOnly' => false,
                        'deliveryExecutionIds' => null,
                        'scoringCategory' => null,
                        'testTakerIds' => ['testTakerId-1'],
                        'deliveryIds' => ['deliveryId-1'],
                    ],
                    'itemAttemptRepositoryCalls' => [
                        [
                            'method' => 'findAllByTaoDeliveryIdsAndTaoTestTakerIdsAndTenant',
                            'willReturn' => new ItemAttemptCollection([])
                        ]
                    ],
                    'itemAttemptIds' => []
                ]
            ],
            'scoringModeTest-withScorersToReview' => [
                [
                    'id' => 'id-1',
                    'tenantId' => 'tenantId-1',
                    'isReview' => true,
                    'scorersToReview' => ['teacher1', 'teacher2'],
                    'scoringMode' => 'test',
                    'getDatumMap' => [
                        'isReview' => true,
                        'isReadOnly' => false,
                        'scorersToReview' => ['teacher1', 'teacher2'],
                        'deliveryExecutionIds' => ['deliveryExecutionId-1'],
                    ],
                    'testAttemptRepositoryCalls' => [
                        [
                            'method' => 'findAllByTaoDeliveryExecutionIdsAndTenant',
                            'willReturn' => new TestAttemptCollection([])
                        ]
                    ],
                    'testAttemptIds' => []
                ]
            ],
            'scoringModeItem-withScorersToReview' => [
                [
                    'id' => 'id-1',
                    'tenantId' => 'tenantId-1',
                    'isReview' => true,
                    'scorersToReview' => ['teacher1', 'teacher2'],
                    'scoringMode' => 'item',
                    'getDatumMap' => [
                        'isReview' => true,
                        'isReadOnly' => false,
                        'scorersToReview' => ['teacher1', 'teacher2'],
                        'deliveryExecutionIds' => ['deliveryExecutionId-1'],
                        'scoringCategory' => null,
                    ],
                    'itemAttemptRepositoryCalls' => [
                        [
                            'method' => 'findAllByTaoDeliveryExecutionIdsAndTenant',
                            'willReturn' => new ItemAttemptCollection([])
                        ]
                    ],
                    'itemAttemptIds' => []
                ]
            ],
        ];
    }
}
