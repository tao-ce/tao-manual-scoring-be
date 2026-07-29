<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Serializer\Normalizer;

use App\Domain\Collection\ItemCollection;
use App\Domain\Collection\TaskCollection;
use App\Domain\Collection\TestCollection;
use App\Domain\Entity\DeliveryExecutionScoring;
use App\Domain\Entity\Item;
use App\Domain\Entity\SessionToken;
use App\Domain\Entity\Task;
use App\Domain\Entity\User;
use App\Domain\ValueObject\Id\ItemId;
use App\Domain\ValueObject\Id\TaskId;
use App\Lti\Generator\LtiLinkGeneratorInterface;
use App\Lti\Generator\LtiLinkGeneratorRegistry;
use App\Lti\Model\LtiLink;
use App\Model\OutcomeDeclaration\OutcomeDeclaration;
use App\Model\OutcomeDeclaration\OutcomeDeclarationCollection;
use App\Model\TaskScore\TaskScore;
use App\Model\TaskScore\TaskScoreCollection;
use App\Paginator\SingleTaskPaginator;
use App\Repository\SessionTokenRepository;
use App\Serializer\Normalizer\SingleTaskPaginatorNormalizer;
use App\Serializer\Normalizer\TaskNormalizer;
use PHPUnit\Framework\TestCase;
use stdClass;
use Symfony\Component\Security\Core\Security;

class SingleTaskPaginatorNormalizerTest extends TestCase
{
    private const CURRENT_TASK_ID = '2';
    private const POSITION = 2;
    private const PREVIOUS_TASK_ID = '1';
    private const NEXT_TASK_ID = '3';
    private const NUMBER_OF_TASKS = 10;
    private const NUMBER_OF_SCORED_TASKS = 5;

    private LtiLinkGeneratorRegistry $ltiLinkGeneratorMock;
    private Security $securityMock;
    private SessionTokenRepository $sessionTokenRepositoryMock;

    private SingleTaskPaginatorNormalizer $subject;

    protected function setUp(): void
    {
        $this->ltiLinkGeneratorMock = $this->createMock(LtiLinkGeneratorRegistry::class);
        $this->securityMock = $this->createMock(Security::class);
        $this->sessionTokenRepositoryMock = $this->createMock(SessionTokenRepository::class);

        $this->subject = new SingleTaskPaginatorNormalizer(
            new TaskNormalizer(
                $this->securityMock,
                $this->ltiLinkGeneratorMock,
                $this->sessionTokenRepositoryMock
            ),
            $this->sessionTokenRepositoryMock
        );
    }

    public function testSupportsNormalization(): void
    {
        $this->assertTrue($this->subject->supportsNormalization($this->createMock(SingleTaskPaginator::class)));
        $this->assertFalse($this->subject->supportsNormalization(new stdClass()));
    }

    public function testNormalize(): void
    {
        $userMock = $this->createMock(User::class);
        $userMock
            ->expects(self::any())
            ->method('getUsername')
            ->willReturn('john-doe');

        $linkedTask = $this->getTaskMock('999', 'scored');
        $linkedTasks = new TaskCollection([
            $linkedTask,
        ]);

        $this->securityMock
            ->method('getUser')
            ->willReturn($user = $this->createMock(User::class));
        $this->securityMock
            ->method('isGranted')
            ->willReturn(true);

        $itemIdMock = $this->createMock(ItemId::class);
        $itemIdMock->method('asString')->willReturn('ITEM-ID');

        $itemMock = $this->createMock(Item::class);
        $itemMock
            ->method('getId')
            ->willReturn($itemIdMock);
        $itemMock
            ->method('getQtiIdentifier')
            ->willReturn('ITEM-QTI-IDENTIFIER');


        $orderedItems = new ItemCollection([
            $itemMock
        ]);

        $orderedTests = new TestCollection([]);

        $currentTaskMock = $this->getTaskMock(self::CURRENT_TASK_ID, 'unscored');
        $previousTaskMock = $this->getTaskMock(self::PREVIOUS_TASK_ID, 'unscored');
        $nextTaskMock = $this->getTaskMock(self::NEXT_TASK_ID, 'unscored');

        $assigneeTaskPaginator = new SingleTaskPaginator(
            $currentTaskMock,
            $linkedTasks,
            self::POSITION,
            $previousTaskMock,
            $nextTaskMock,
            self::NUMBER_OF_TASKS,
            self::NUMBER_OF_SCORED_TASKS,
            0,
            $orderedItems,
            $orderedTests,
            null,
            null
        );

        $generator = $this->createMock(LtiLinkGeneratorInterface::class);
        $generator->method('generate')->willReturn(new LtiLink('ltiLink', ['foo' => 'bar'], 'scorer', false));

        $this->ltiLinkGeneratorMock
            ->expects(self::any())
            ->method('get')
            ->willReturn($generator);

        self::assertSame(
            [
                '_meta' => [
                    'position' => self::POSITION,
                    'prevTaskId' => self::PREVIOUS_TASK_ID,
                    'prevTaskDeliveryId' => '',
                    'nextTaskId' => self::NEXT_TASK_ID,
                    'nextTaskDeliveryId' => '',
                    'nrOfTasks' => self::NUMBER_OF_TASKS,
                    'totalScored' => self::NUMBER_OF_SCORED_TASKS,
                    'totalSubmitted' => 0,
                    'isAdministrative' => false,
                    'interrupted' => false,
                    'orderedItems' => [
                        [
                            'id' => 'ITEM-ID',
                            'qtiIdentifier' => 'ITEM-QTI-IDENTIFIER',
                            'deliveryId' => 'ITEM-ID'
                        ]
                    ],
                    'linkedTasks' => [
                        [
                            'id' => '999',
                            'note' => 'note',
                            'isAppeal' => false,
                            'highlights' => [1, 2, 3],
                            'outcomeDeclarations' => [
                                [
                                    'taskScoreId' => '',
                                    'outcomeDeclarationId' => '',
                                    'qtiIdentifier' => 'OUTCOME_DECLARATION_1',
                                    'value' => 1,
                                ],
                                [
                                    'taskScoreId' => '',
                                    'outcomeDeclarationId' => '',
                                    'qtiIdentifier' => 'OUTCOME_DECLARATION_2',
                                    'value' => 2,
                                ],
                                [
                                    'taskScoreId' => '',
                                    'outcomeDeclarationId' => '',
                                    'qtiIdentifier' => 'OUTCOME_DECLARATION_3',
                                    'value' => 3,
                                ],
                            ],
                            'enrollment' => [
                                'userName' => '',
                            ],
                            'type' => '',
                            'totalScore' => [
                                'value' => 6,
                                'maximumValue' => 0,
                            ],
                        ],
                    ],
                    'linkedTasksDeliveryExecutionScoring' => [],
                    'deliveryExecutionScoring' => [
                        'id' => null,
                        'userId' => null,
                        'note' => null,
                        'suspicious' => null,
                        'suspiciousNote' => null,
                        'notEnoughBasisForAssessment' => null,
                        'notEnoughBasisForAssessmentNote' => null,
                        'deliveryExecutionId' => ''
                    ]
                ],
                'data' => [
                    'id' => self::CURRENT_TASK_ID,
                    'status' => 'unscored',
                    'note' => 'note',
                    'isAppeal' => false,
                    'bookmarked' => false,
                    'highlights' => [1, 2, 3],
                    'outcomeDeclarations' => [
                        [
                            'taskScoreId' => '',
                            'outcomeDeclarationId' => '',
                            'qtiIdentifier' => 'OUTCOME_DECLARATION_1',
                            'interpretation' => null,
                            'longInterpretation' => null,
                            'minimumValue' => 0,
                            'maximumValue' => 0,
                            'value' => 1,
                        ],
                        [
                            'taskScoreId' => '',
                            'outcomeDeclarationId' => '',
                            'qtiIdentifier' => 'OUTCOME_DECLARATION_2',
                            'interpretation' => null,
                            'longInterpretation' => null,
                            'minimumValue' => 0,
                            'maximumValue' => 0,
                            'value' => 2,
                        ],
                        [
                            'taskScoreId' => '',
                            'outcomeDeclarationId' => '',
                            'qtiIdentifier' => 'OUTCOME_DECLARATION_3',
                            'interpretation' => null,
                            'longInterpretation' => null,
                            'minimumValue' => 0,
                            'maximumValue' => 0,
                            'value' => 3,
                        ],
                    ],
                    'delivery' => [
                        'testTitle' => '',
                    ],
                    'item' => [
                        'qtiIdentifier' => 'itemQtiIdentifier',
                        'title' => 'itemTitle',
                        'taoDeliveryId' => 'taoDeliveryId',
                    ],
                ],
            ],
            $this->subject->normalize($assigneeTaskPaginator, null, [
                TaskNormalizer::CONTEXT_LTI_CLIENT_ID => 'ltiClientId',
            ])
        );
    }

    public function testNormalizeWithLinkedTasksDeliveryExecutionScoring()
    {
        $currentTaskMock = $this->getTaskMock(self::CURRENT_TASK_ID, 'unscored');
        $previousTaskMock = $this->getTaskMock(self::PREVIOUS_TASK_ID, 'unscored');
        $linkedTask = $this->getTaskMock('999', 'scored');
        $linkedTasks = new TaskCollection([
            $linkedTask,
        ]);
        $nextTaskMock = $this->getTaskMock(self::NEXT_TASK_ID, 'unscored');
        $itemIdMock = $this->createMock(ItemId::class);
        $itemIdMock->method('asString')->willReturn('ITEM-ID');

        $itemMock = $this->createMock(Item::class);
        $itemMock
            ->method('getId')
            ->willReturn($itemIdMock);
        $itemMock
            ->method('getQtiIdentifier')
            ->willReturn('ITEM-QTI-IDENTIFIER');
        $orderedItems = new ItemCollection([
            $itemMock
        ]);

        $sessionTokenMock = $this->createMock(SessionToken::class);
        $sessionTokenMock
            ->method('isAdministrative')
            ->willReturn(true);

        $this->sessionTokenRepositoryMock
            ->method('findById')
            ->willReturn($sessionTokenMock);

        $orderedTests = new TestCollection([]);

        $deliveryExecutionScoringMock = $this->createMock(DeliveryExecutionScoring::class);
        $linkedTasksDeliveryExecutionScoring = [$deliveryExecutionScoringMock];

        $paginator = new SingleTaskPaginator(
            $currentTaskMock,
            $linkedTasks,
            self::POSITION,
            $previousTaskMock,
            $nextTaskMock,
            self::NUMBER_OF_TASKS,
            self::NUMBER_OF_SCORED_TASKS,
            0,
            $orderedItems,
            $orderedTests,
            null,
            $linkedTasksDeliveryExecutionScoring
        );

        $this->assertEquals(
            $linkedTasksDeliveryExecutionScoring,
            $paginator->getLinkedTasksDeliveryExecutionScoring()
        );

        $normalizer = new SingleTaskPaginatorNormalizer(
            new TaskNormalizer(
                $this->securityMock,
                $this->ltiLinkGeneratorMock,
                $this->sessionTokenRepositoryMock
            ),
            $this->sessionTokenRepositoryMock
        );

        $normalizedData = [
            '_meta' => [
                'position' => 2,
                'prevTaskId' => '1',
                'prevTaskDeliveryId' => '',
                'nextTaskId' => '3',
                'nextTaskDeliveryId' => '',
                'nrOfTasks' => 10,
                'totalScored' => 5,
                'totalSubmitted' => 0,
                'isAdministrative' => true,
                'interrupted' => false,
                'orderedItems' => [
                    [
                        'id' => 'ITEM-ID',
                        'qtiIdentifier' => 'ITEM-QTI-IDENTIFIER',
                        'deliveryId' => 'ITEM-ID'
                    ]
                ],
                'linkedTasks' => [
                    [
                        'id' => '999',
                        'note' => 'note',
                        'isAppeal' => false,
                        'highlights' => [1, 2, 3],
                        'outcomeDeclarations' => [
                            [
                                'taskScoreId' => '',
                                'outcomeDeclarationId' => '',
                                'qtiIdentifier' => 'OUTCOME_DECLARATION_1',
                                'value' => 1,
                            ],
                            [
                                'taskScoreId' => '',
                                'outcomeDeclarationId' => '',
                                'qtiIdentifier' => 'OUTCOME_DECLARATION_2',
                                'value' => 2,
                            ],
                            [
                                'taskScoreId' => '',
                                'outcomeDeclarationId' => '',
                                'qtiIdentifier' => 'OUTCOME_DECLARATION_3',
                                'value' => 3,
                            ]
                        ],
                        'enrollment' => [
                            'userName' => '',
                        ],
                        'type' => '',
                        'totalScore' => [
                            'value' => 6,
                            'maximumValue' => 0,
                        ],
                    ]
                ],
                'linkedTasksDeliveryExecutionScoring' => [
                    [
                        'id' => '',
                        'userId' => '',
                        'note' => null,
                        'suspicious' => false,
                        'suspiciousNote' => null,
                        'notEnoughBasisForAssessment' => false,
                        'notEnoughBasisForAssessmentNote' => null,
                        'deliveryExecutionId' => ''
                    ]
                ],
                'deliveryExecutionScoring' => [
                    'id' => null,
                    'userId' => null,
                    'note' => null,
                    'suspicious' => null,
                    'suspiciousNote' => null,
                    'notEnoughBasisForAssessment' => null,
                    'notEnoughBasisForAssessmentNote' => null,
                    'deliveryExecutionId' => ''
                ]
            ],
            'data' => [
                'id' => '2',
                'status' => 'unscored',
                'note' => 'note',
                'isAppeal' => false,
                'bookmarked' => false,
                'highlights' => [1, 2, 3],
                'outcomeDeclarations' => [
                    [
                        'taskScoreId' => '',
                        'outcomeDeclarationId' => '',
                        'qtiIdentifier' => 'OUTCOME_DECLARATION_1',
                        'value' => 1,
                        'interpretation' => null,
                        'longInterpretation' => null,
                        'minimumValue' => 0,
                        'maximumValue' => 0,
                    ],
                    [
                        'taskScoreId' => '',
                        'outcomeDeclarationId' => '',
                        'qtiIdentifier' => 'OUTCOME_DECLARATION_2',
                        'value' => 2,
                        'interpretation' => null,
                        'longInterpretation' => null,
                        'minimumValue' => 0,
                        'maximumValue' => 0,
                    ],
                    [
                        'taskScoreId' => '',
                        'outcomeDeclarationId' => '',
                        'qtiIdentifier' => 'OUTCOME_DECLARATION_3',
                        'value' => 3,
                        'interpretation' => null,
                        'longInterpretation' => null,
                        'minimumValue' => 0,
                        'maximumValue' => 0,
                    ]
                ],
                'delivery' => [
                    'testTitle' => ''
                ],
                'item' => [
                    'qtiIdentifier' => 'itemQtiIdentifier',
                    'title' => 'itemTitle',
                    'taoDeliveryId' => 'taoDeliveryId',
                ]
           ]
        ];

        $this->assertEquals(
            $normalizedData,
            $normalizer->normalize($paginator)
        );
    }

    private function getTaskMock(string $id, string $status): Task
    {
        $taskScore = $this->createMock(TaskScore::class);
        $taskScore
            ->method('getValue')
            ->willReturn(1);

        $outcomeDeclaration1Mock = $this->createOutcomeDeclarationMock('OUTCOME_DECLARATION_1');
        $outcomeDeclaration2Mock = $this->createOutcomeDeclarationMock('OUTCOME_DECLARATION_2');
        $outcomeDeclaration3Mock = $this->createOutcomeDeclarationMock('OUTCOME_DECLARATION_3');

        $itemMock = $this->createMock(Item::class);
        $itemMock
            ->method('getQtiIdentifier')
            ->willReturn('itemQtiIdentifier');
        $itemMock
            ->method('getTitle')
            ->willReturn('itemTitle');
        $itemMock
            ->method('getTaoDeliveryId')
            ->willReturn('taoDeliveryId');
        $itemMock
            ->method('getOutcomeDeclarations')
            ->willReturn(new OutcomeDeclarationCollection([
                $outcomeDeclaration1Mock,
                $outcomeDeclaration2Mock,
                $outcomeDeclaration3Mock,
            ]));

        $taskScore1Mock = $this->createTaskScoreMock(1, $outcomeDeclaration1Mock);
        $taskScore2Mock = $this->createTaskScoreMock(2, $outcomeDeclaration2Mock);
        $taskScore3Mock = $this->createTaskScoreMock(3, $outcomeDeclaration3Mock);

        $task = $this->createMock(Task::class);
        $task
            ->method('getId')
            ->willReturn(new TaskId($id));
        $task
            ->method('getItem')
            ->willReturn($itemMock);
        $task
            ->method('getItemId')
            ->willReturn('');
        $task
            ->method('getStatus')
            ->willReturn($status);
        $task
            ->method('getNote')
            ->willReturn('note');
        $task
            ->method('getHighlights')
            ->willReturn([1, 2, 3]);
        $task
            ->method('getTaskScores')
            ->willReturn(new TaskScoreCollection([
                $taskScore1Mock,
                $taskScore2Mock,
                $taskScore3Mock,
            ]));
        $task
            ->method('getScoreByOutcomeDeclaration')
            ->willReturnMap([
                [$outcomeDeclaration1Mock, $taskScore1Mock],
                [$outcomeDeclaration2Mock, $taskScore2Mock],
                [$outcomeDeclaration3Mock, $taskScore3Mock],
            ]);
        $task
            ->method('getSessionTokenId')
            ->willReturn('TASK123');


        return $task;
    }

    private function createOutcomeDeclarationMock(
        string $qtiIdentifier
    ): OutcomeDeclaration {
        $outcomeDeclarationMock = $this->createMock(OutcomeDeclaration::class);
        $outcomeDeclarationMock
            ->method('getQtiIdentifier')
            ->willReturn($qtiIdentifier);

        return $outcomeDeclarationMock;
    }

    private function createTaskScoreMock(
        ?int $value,
        OutcomeDeclaration $outcomeDeclaration
    ): TaskScore {
        $taskScoreMock = $this->createMock(TaskScore::class);
        $taskScoreMock
            ->method('getValue')
            ->willReturn($value);
        $taskScoreMock
            ->method('getOutcomeDeclarationId')
            ->willReturn($outcomeDeclaration->getQtiIdentifier());
        $taskScoreMock
            ->method('getOutcomeDeclaration')
            ->willReturn($outcomeDeclaration);

        return $taskScoreMock;
    }
}
