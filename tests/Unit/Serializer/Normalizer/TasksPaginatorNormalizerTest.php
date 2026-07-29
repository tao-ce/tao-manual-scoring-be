<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Serializer\Normalizer;

use App\Domain\Collection\TaskCollection;
use App\Domain\Entity\Item;
use App\Domain\Entity\Task;
use App\Domain\Entity\User;
use App\Domain\ValueObject\Id\ItemId;
use App\Domain\ValueObject\Id\TaskId;
use App\Domain\ValueObject\TaskType;
use App\Lti\Generator\LtiLinkGeneratorRegistry;
use App\Lti\Generator\SolarLtiLinkGenerator;
use App\Lti\Model\LtiLink;
use App\Model\OutcomeDeclaration\OutcomeDeclaration;
use App\Model\OutcomeDeclaration\OutcomeDeclarationCollection;
use App\Model\TaskScore\TaskScore;
use App\Paginator\TasksPaginator;
use App\Repository\Query\TaskListQueryCriteria;
use App\Repository\SessionTokenRepository;
use App\Serializer\Normalizer\TaskNormalizer;
use App\Serializer\Normalizer\TasksPaginatorNormalizer;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use stdClass;
use Symfony\Component\Security\Core\Security;

class TasksPaginatorNormalizerTest extends TestCase
{
    private const TASK_1_ID = '1';
    private const TASK_2_ID = '2';
    private const TASK_3_ID = '3';
    private const NUMBER_OF_TASKS = 3;
    private const CRITERIA_OFFSET = 1;
    private const CRITERIA_LIMIT = 3;

    private Security|MockObject $securityMock;
    private TasksPaginatorNormalizer $subject;

    protected function setUp(): void
    {
        $this->securityMock = $this->createMock(Security::class);
        $ltiLinkGeneratorRegistryMock = $this->createMock(LtiLinkGeneratorRegistry::class);

        $solarLtiLinkGeneratorMock = $this->createMock(SolarLtiLinkGenerator::class);
        $solarLtiLinkGeneratorMock->method('generate')->willReturn(new LtiLink('url', [], 'scorer', false));
        $ltiLinkGeneratorRegistryMock->method('get')->willReturn($solarLtiLinkGeneratorMock);
        $sessionTokenRepositoryMock = $this->createMock(SessionTokenRepository::class);
        $this->subject = new TasksPaginatorNormalizer(
            new TaskNormalizer(
                $this->securityMock,
                $ltiLinkGeneratorRegistryMock,
                $sessionTokenRepositoryMock,
            )
        );
    }

    public function testSupportsNormalization(): void
    {
        $this->assertTrue($this->subject->supportsNormalization($this->createMock(TasksPaginator::class)));
        $this->assertFalse($this->subject->supportsNormalization(new stdClass()));
    }

    public function testNormalize(): void
    {
        $task1Mock = $this->createTaskMock(self::TASK_1_ID);
        $task1Mock->method('getStatus')->willReturn('unscored');

        $task2Mock = $this->createTaskMock(self::TASK_2_ID);
        $task2Mock->method('getStatus')->willReturn('unscored');

        $task3Mock = $this->createTaskMock(self::TASK_3_ID);
        $task3Mock->method('getStatus')->willReturn('unscored');

        $criteriaMock = $this->createMock(TaskListQueryCriteria::class);
        $criteriaMock->method('getOffset')->willReturn(self::CRITERIA_OFFSET);
        $criteriaMock->method('getLimit')->willReturn(self::CRITERIA_LIMIT);

        $tasks = new TaskCollection([
            self::TASK_1_ID => $task1Mock,
            self::TASK_2_ID => $task2Mock,
            self::TASK_3_ID => $task3Mock,
        ]);

        $linkedTasks = [
            self::TASK_1_ID => new TaskCollection([
                ($linkedTask1 = $this->createTaskMock('100')),
            ]),
            self::TASK_2_ID => new TaskCollection([
                ($linkedTask2 = $this->createTaskMock('400')),
            ]),
            self::TASK_3_ID => new TaskCollection([
                ($linkedTask3 = $this->createTaskMock('700')),
            ]),
        ];

        $this->securityMock
            ->method('getUser')
            ->willReturn($user = $this->createMock(User::class));
        $this->securityMock
            ->method('isGranted')
            ->willReturn(true);

        $linkedTask1
            ->method('isScoring')
            ->willReturn(true);

        $linkedTask1
            ->method('getType')
            ->willReturn(TaskType::scoring());

        $linkedTask2
            ->method('getType')
            ->willReturn(TaskType::scoring());

        $linkedTask3
            ->method('getType')
            ->willReturn(TaskType::review());

        $tasksPaginator = new TasksPaginator(
            $criteriaMock,
            self::NUMBER_OF_TASKS,
            $tasks,
            $linkedTasks
        );

        self::assertSame(
            [
                '_pagination' => [
                    'limit' => self::CRITERIA_LIMIT,
                    'offset' => self::CRITERIA_OFFSET,
                    'numTotal' => 3,
                ],
                'data' => [
                    [
                        'id' => self::TASK_1_ID,
                        'note' => 'note',
                        'isAppeal' => false,
                        'bookmarked' => false,
                        'outcomeDeclarations' => [
                            [
                                'taskScoreId' => 'task-1',
                                'outcomeDeclarationId' => '',
                                'qtiIdentifier' => 'QTI_IDENTIFIER_1',
                                'interpretation' => 'interpretation',
                                'longInterpretation' => 'longInterpretation',
                                'minimumValue' => 1,
                                'maximumValue' => 3,
                                'value' => 1,
                            ],
                            [
                                'taskScoreId' => 'task-2',
                                'outcomeDeclarationId' => '',
                                'qtiIdentifier' => 'QTI_IDENTIFIER_2',
                                'interpretation' => 'interpretation',
                                'longInterpretation' => 'longInterpretation',
                                'minimumValue' => 1,
                                'maximumValue' => 3,
                                'value' => 2,
                            ],
                            [
                                'taskScoreId' => 'task-3',
                                'outcomeDeclarationId' => '',
                                'qtiIdentifier' => 'QTI_IDENTIFIER_3',
                                'interpretation' => 'interpretation',
                                'longInterpretation' => 'longInterpretation',
                                'minimumValue' => 1,
                                'maximumValue' => 3,
                                'value' => 3,
                            ],
                        ],
                        'totalScore' => [
                            'value' => 6,
                            'maximumValue' => 9,
                        ],
                        'itemId' => 'item-id',
                    ],
                    [
                        'id' => self::TASK_2_ID,
                        'note' => 'note',
                        'isAppeal' => false,
                        'bookmarked' => false,
                        'outcomeDeclarations' => [
                            [
                                'taskScoreId' => 'task-1',
                                'outcomeDeclarationId' => '',
                                'qtiIdentifier' => 'QTI_IDENTIFIER_1',
                                'interpretation' => 'interpretation',
                                'longInterpretation' => 'longInterpretation',
                                'minimumValue' => 1,
                                'maximumValue' => 3,
                                'value' => 1,
                            ],
                            [
                                'taskScoreId' => 'task-2',
                                'outcomeDeclarationId' => '',
                                'qtiIdentifier' => 'QTI_IDENTIFIER_2',
                                'interpretation' => 'interpretation',
                                'longInterpretation' => 'longInterpretation',
                                'minimumValue' => 1,
                                'maximumValue' => 3,
                                'value' => 2,
                            ],
                            [
                                'taskScoreId' => 'task-3',
                                'outcomeDeclarationId' => '',
                                'qtiIdentifier' => 'QTI_IDENTIFIER_3',
                                'interpretation' => 'interpretation',
                                'longInterpretation' => 'longInterpretation',
                                'minimumValue' => 1,
                                'maximumValue' => 3,
                                'value' => 3,
                            ],
                        ],
                        'totalScore' => [
                            'value' => 6,
                            'maximumValue' => 9,
                        ],
                        'itemId' => 'item-id',
                    ],
                    [
                        'id' => self::TASK_3_ID,
                        'note' => 'note',
                        'isAppeal' => false,
                        'bookmarked' => false,
                        'outcomeDeclarations' => [
                            [
                                'taskScoreId' => 'task-1',
                                'outcomeDeclarationId' => '',
                                'qtiIdentifier' => 'QTI_IDENTIFIER_1',
                                'interpretation' => 'interpretation',
                                'longInterpretation' => 'longInterpretation',
                                'minimumValue' => 1,
                                'maximumValue' => 3,
                                'value' => 1,
                            ],
                            [
                                'taskScoreId' => 'task-2',
                                'outcomeDeclarationId' => '',
                                'qtiIdentifier' => 'QTI_IDENTIFIER_2',
                                'interpretation' => 'interpretation',
                                'longInterpretation' => 'longInterpretation',
                                'minimumValue' => 1,
                                'maximumValue' => 3,
                                'value' => 2,
                            ],
                            [
                                'taskScoreId' => 'task-3',
                                'outcomeDeclarationId' => '',
                                'qtiIdentifier' => 'QTI_IDENTIFIER_3',
                                'interpretation' => 'interpretation',
                                'longInterpretation' => 'longInterpretation',
                                'minimumValue' => 1,
                                'maximumValue' => 3,
                                'value' => 3,
                            ],
                        ],
                        'totalScore' => [
                            'value' => 6,
                            'maximumValue' => 9,
                        ],
                        'itemId' => 'item-id',
                    ],
                ],
                '_meta' => [
                    'linkedTasks' => [
                        self::TASK_1_ID => [
                            [
                                'id' => '100',
                                'note' => 'note',
                                'isAppeal' => false,
                                'highlights' => [1, 2, 3],
                                'outcomeDeclarations' => [
                                    [
                                        'taskScoreId' => 'task-1',
                                        'outcomeDeclarationId' => '',
                                        'qtiIdentifier' => 'QTI_IDENTIFIER_1',
                                        'value' => 1,
                                    ],
                                    [
                                        'taskScoreId' => 'task-2',
                                        'outcomeDeclarationId' => '',
                                        'qtiIdentifier' => 'QTI_IDENTIFIER_2',
                                        'value' => 2,
                                    ],
                                    [
                                        'taskScoreId' => 'task-3',
                                        'outcomeDeclarationId' => '',
                                        'qtiIdentifier' => 'QTI_IDENTIFIER_3',
                                        'value' => 3,
                                    ],
                                ],
                                'enrollment' => [
                                    'userName' => '',
                                ],
                                'type' => 'scoring',
                                'totalScore' => [
                                    'value' => 6,
                                    'maximumValue' => 9
                                ]
                            ],
                        ],
                        self::TASK_2_ID => [
                            [
                                'id' => '400',
                                'note' => 'note',
                                'isAppeal' => false,
                                'highlights' => [1, 2, 3],
                                'outcomeDeclarations' => [
                                    [
                                        'taskScoreId' => 'task-1',
                                        'outcomeDeclarationId' => '',
                                        'qtiIdentifier' => 'QTI_IDENTIFIER_1',
                                        'value' => 1,
                                    ],
                                    [
                                        'taskScoreId' => 'task-2',
                                        'outcomeDeclarationId' => '',
                                        'qtiIdentifier' => 'QTI_IDENTIFIER_2',
                                        'value' => 2,
                                    ],
                                    [
                                        'taskScoreId' => 'task-3',
                                        'outcomeDeclarationId' => '',
                                        'qtiIdentifier' => 'QTI_IDENTIFIER_3',
                                        'value' => 3,
                                    ],
                                ],
                                'enrollment' => [
                                    'userName' => '',
                                ],
                                'type' => 'scoring',
                                'totalScore' => [
                                    'value' => 6,
                                    'maximumValue' => 9
                                ]
                            ],
                        ],
                        self::TASK_3_ID => [
                            [
                                'id' => '700',
                                'note' => 'note',
                                'isAppeal' => false,
                                'highlights' => [1, 2, 3],
                                'outcomeDeclarations' => [
                                    [
                                        'taskScoreId' => 'task-1',
                                        'outcomeDeclarationId' => '',
                                        'qtiIdentifier' => 'QTI_IDENTIFIER_1',
                                        'value' => 1,
                                    ],
                                    [
                                        'taskScoreId' => 'task-2',
                                        'outcomeDeclarationId' => '',
                                        'qtiIdentifier' => 'QTI_IDENTIFIER_2',
                                        'value' => 2,
                                    ],
                                    [
                                        'taskScoreId' => 'task-3',
                                        'outcomeDeclarationId' => '',
                                        'qtiIdentifier' => 'QTI_IDENTIFIER_3',
                                        'value' => 3,
                                    ],
                                ],
                                'enrollment' => [
                                    'userName' => '',
                                ],
                                'type' => 'review',
                                'totalScore' => [
                                    'value' => 6,
                                    'maximumValue' => 9
                                ]
                            ],
                        ],
                    ],
                ],
            ],
            $this->subject->normalize($tasksPaginator)
        );
    }

    private function createTaskMock(string $id): Task
    {
        $itemMock = $this->createMock(Item::class);
        $outcomeDeclaration1Mock = $this->createOutcomeDeclarationMock('QTI_IDENTIFIER_1', $itemMock);
        $outcomeDeclaration2Mock = $this->createOutcomeDeclarationMock('QTI_IDENTIFIER_2', $itemMock);
        $outcomeDeclaration3Mock = $this->createOutcomeDeclarationMock('QTI_IDENTIFIER_3', $itemMock);

        $itemMock->method('getOutcomeDeclarations')->willReturn(
            new OutcomeDeclarationCollection([
                $outcomeDeclaration1Mock,
                $outcomeDeclaration2Mock,
                $outcomeDeclaration3Mock,
            ])
        );

        $userMock = $this->createMock(User::class);
        $userMock->method('getUsername')->willReturn('john-doe');

        $taskMock = $this->createMock(Task::class);
        $taskMock->method('getId')->willReturn(new TaskId($id));
        $taskMock->method('getNote')->willReturn('note');
        $taskMock->method('getHighlights')->willReturn([1, 2, 3]);
        $taskMock->method('getItem')->willReturn($itemMock);
        $taskMock->method('getItemQtiId')->willReturn('item-id');

        $taskScore1 = (new TaskScore('task-1', $outcomeDeclaration1Mock))->setValue(1);
        $taskScore2 = (new TaskScore('task-2', $outcomeDeclaration1Mock))->setValue(2);
        $taskScore3 = (new TaskScore('task-3', $outcomeDeclaration1Mock))->setValue(3);
        $taskMock->method('getScoreByOutcomeDeclaration')->willReturnMap([
            [$outcomeDeclaration1Mock, $taskScore1],
            [$outcomeDeclaration2Mock, $taskScore2],
            [$outcomeDeclaration3Mock, $taskScore3],
        ]);

        return $taskMock;
    }

    private function createOutcomeDeclarationMock(
        string $qtiIdentifier,
        Item $item
    ): OutcomeDeclaration {
        $outcomeDeclarationMock = $this->createMock(OutcomeDeclaration::class);
        $outcomeDeclarationMock->method('getQtiIdentifier')->willReturn($qtiIdentifier);
        $outcomeDeclarationMock->method('getInterpretation')->willReturn('interpretation');
        $outcomeDeclarationMock->method('getLongInterpretation')->willReturn('longInterpretation');
        $outcomeDeclarationMock->method('getMinimumValue')->willReturn(1);
        $outcomeDeclarationMock->method('getMaximumValue')->willReturn(3);

        return $outcomeDeclarationMock;
    }
}
