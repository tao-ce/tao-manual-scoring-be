<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\Validator\Task;

use App\Domain\Collection\TaskScoreCollection;
use App\Domain\Entity\ItemAttempt;
use App\Domain\Entity\OutcomeDeclaration;
use App\Domain\Entity\Task;
use App\Domain\Entity\TaskScore;
use App\Domain\ValueObject\Id\OutcomeDeclarationId;
use App\Domain\ValueObject\Id\TaskScoreId;
use App\Domain\ValueObject\TaskType;
use App\Tests\Traits\PayloadMutatorTrait;
use App\Validator\Exception\RequestValidationException;
use App\Validator\Task\UpdateTaskOutcomeDeclarationValidator;
use App\Validator\Task\UpdateTaskRequestValidator;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class UpdateTaskRequestValidatorTest extends KernelTestCase
{
    use PayloadMutatorTrait;

    public const PARAM_NOTE = 'note';
    public const PARAM_OUTCOME_DECLARATIONS = 'outcomeDeclarations';
    public const PARAM_BOOKMARKED = 'bookmarked';
    public const PARAM_HIGHLIGHTS = 'highlights';
    public const PARAM_HIGHLIGHTED = 'highlighted';
    public const PARAM_INLINE_RANGES = 'inlineRanges';
    public const PARAM_GROUP_ID = 'groupId';
    public const PARAM_START_OFFSET = 'startOffset';
    public const PARAM_END_OFFSET = 'endOffset';
    public const PARAM_OUTCOME_DECLARATION_ID = 'outcomeDeclarationId';
    public const PARAM_OUTCOME_DECLARATION_VALUE = 'value';
    public const PARAM_OUTCOME_DECLARATION_TASK_SCORE_ID = 'taskScoreId';
    public const PARAM_OUTCOME_DECLARATION_QTI_IDENTIFIER = 'qtiIdentifier';
    public const PARAM_COLOR = 'c';
    public const PARAM_OFFSET_BEFORE = 'offsetBefore';
    public const PARAM_TEXT_LENGTH = 'textLength';
    public const PARAM_BEFORE_WAS_SPLIT = 'beforeWasSplit';
    public const PARAM_AFTER_WAS_SPLIT = 'afterWasSplit';
    public const PARAM_PATH = 'path';

    /** @var UpdateTaskRequestValidator */
    private $subject;

    protected function setUp(): void
    {
        static::bootKernel();

        $this->subject = new UpdateTaskRequestValidator(
            static::getContainer()->get(ValidatorInterface::class),
            static::getContainer()->get(UpdateTaskOutcomeDeclarationValidator::class)
        );
    }

    public function testValidNote(): void
    {
        $request = $this->prepareRequest([self::PARAM_NOTE => 'note']);
        self::assertSame('note', $this->subject->getNote($request, 'defaultNote'));
    }

    public function testEmptyNote(): void
    {
        $request = $this->prepareRequest([self::PARAM_NOTE => '']);
        self::assertSame('', $this->subject->getNote($request, 'defaultNote'));
    }

    public function testMissingNote(): void
    {
        $request = $this->prepareRequest([], [self::PARAM_NOTE]);
        self::assertSame('defaultNote', $this->subject->getNote($request, 'defaultNote'));
    }

    public function testValidBookmarked(): void
    {
        $request = $this->prepareRequest([self::PARAM_BOOKMARKED => true]);
        self::assertTrue($this->subject->getBookmarked($request));
    }

    public function testMissingBookmarked(): void
    {
        $request = $this->prepareRequest([], [self::PARAM_BOOKMARKED]);
        self::assertNull($this->subject->getBookmarked($request));
    }

    public function testInvalidBookmarked(): void
    {
        $this->expectException(RequestValidationException::class);
        $this->expectExceptionMessage('[bookmarked]: This value should be of type bool.');

        $request = $this->prepareRequest([self::PARAM_BOOKMARKED => 'true']);
        $this->subject->getBookmarked($request);
    }

    /**
     * @dataProvider validHighlightsDataProvider
     */
    public function testValidHighlights(array $highlightsData): void
    {
        $request = $this->prepareRequest([self::PARAM_HIGHLIGHTS => $highlightsData]);
        self::assertSame($highlightsData, $this->subject->getHighlights($request));
    }

    public function validHighlightsDataProvider(): array
    {
        return [
            'complete-payload-current-gen' => [
                [
                    [
                        self::PARAM_HIGHLIGHTED => true,
                        self::PARAM_GROUP_ID => 123,
                        self::PARAM_COLOR => 'green',
                        self::PARAM_INLINE_RANGES => [
                            [
                                self::PARAM_GROUP_ID => 123,
                                self::PARAM_COLOR => 'blue',
                                self::PARAM_START_OFFSET => 123,
                                self::PARAM_END_OFFSET => 456,
                            ],
                            [
                                self::PARAM_GROUP_ID => 'groupId',
                                self::PARAM_COLOR => 123,
                                self::PARAM_START_OFFSET => 123,
                                self::PARAM_END_OFFSET => 456,
                            ],
                        ],
                    ],
                ],
            ],
            'complete-payload-next-gen' => [
                [
                    [
                        self::PARAM_GROUP_ID => 123,
                        self::PARAM_COLOR => 'green',
                        self::PARAM_OFFSET_BEFORE => 0,
                        self::PARAM_TEXT_LENGTH => 3,
                        self::PARAM_BEFORE_WAS_SPLIT => 'false',
                        self::PARAM_AFTER_WAS_SPLIT => 'true',
                        self::PARAM_PATH => [
                            0,
                            1,
                            1,
                            0,
                            0
                        ],
                    ],
                ],
            ],
            'highlighted-bool-only' => [
                [
                    [self::PARAM_HIGHLIGHTED => true],
                ],
            ],
            'main-group-id-string' => [
                [
                    [
                        self::PARAM_HIGHLIGHTED => true,
                        self::PARAM_GROUP_ID => 'someGroup',
                    ],
                ],
            ],
            'main-group-id-int' => [
                [
                    [
                        self::PARAM_HIGHLIGHTED => true,
                        self::PARAM_GROUP_ID => 123,
                    ],
                ],
            ],
            'main-color-string' => [
                [
                    [
                        self::PARAM_HIGHLIGHTED => true,
                        self::PARAM_COLOR => 'blue',
                    ],
                ],
            ],
            'main-color-int' => [
                [
                    [
                        self::PARAM_HIGHLIGHTED => true,
                        self::PARAM_COLOR => 123,
                    ],
                ],
            ],
            'inline-ranges-empty' => [
                [
                    [
                        self::PARAM_HIGHLIGHTED => true,
                        self::PARAM_INLINE_RANGES => [],
                    ],
                ],
            ],
            'inline-ranges-with-color' => [
                [
                    [
                        self::PARAM_HIGHLIGHTED => true,
                        self::PARAM_INLINE_RANGES => [
                            [
                                self::PARAM_COLOR => 'blue',
                            ],
                            [
                                self::PARAM_COLOR => 123,
                            ],
                        ],
                    ],
                ],
            ],
            'inline-ranges-with-group-id' => [
                [
                    [
                        self::PARAM_HIGHLIGHTED => true,
                        self::PARAM_INLINE_RANGES => [
                            [
                                self::PARAM_GROUP_ID => 123,
                            ],
                            [
                                self::PARAM_GROUP_ID => 'groupId',
                            ],
                        ],
                    ],
                ],
            ],
            'inline-ranges-with-offsets' => [
                [
                    [
                        self::PARAM_HIGHLIGHTED => true,
                        self::PARAM_INLINE_RANGES => [
                            [
                                self::PARAM_START_OFFSET => 123,
                            ],
                            [
                                self::PARAM_END_OFFSET => 456,
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * @dataProvider invalidHighlightsDataProvider
     */
    public function testInvalidHighlights(array $highlightsData, string $expectedMessage): void
    {
        $this->expectException(RequestValidationException::class);
        $this->expectExceptionMessage($expectedMessage);

        $request = $this->prepareRequest([self::PARAM_HIGHLIGHTS => $highlightsData]);
        $this->subject->getHighlights($request);
    }

    public function invalidHighlightsDataProvider(): array
    {
        return [
            'group-id-invalid-type' => [
                [
                    [
                        self::PARAM_HIGHLIGHTED => true,
                        self::PARAM_GROUP_ID => [],
                    ],
                ],
                '[highlights][0][groupId]: This value should be of type string|integer.',
            ],
            'color-invalid-type' => [
                [
                    [
                        self::PARAM_HIGHLIGHTED => true,
                        self::PARAM_COLOR => [],
                    ],
                ],
                '[highlights][0][c]: This value should be of type string|integer.',
            ],
            'inline-ranges-group-id-invalid-type' => [
                [
                    [
                        self::PARAM_HIGHLIGHTED => true,
                        self::PARAM_INLINE_RANGES => [
                            [
                                self::PARAM_GROUP_ID => [],
                            ],
                        ],
                    ],
                ],
                '[highlights][0][inlineRanges][0][groupId]: This value should be of type string|integer.',
            ],
            'inline-ranges-color-invalid-type' => [
                [
                    [
                        self::PARAM_HIGHLIGHTED => true,
                        self::PARAM_INLINE_RANGES => [
                            [
                                self::PARAM_COLOR => [],
                            ],
                        ],
                    ],
                ],
                '[highlights][0][inlineRanges][0][c]: This value should be of type string|integer.',
            ],
            'inline-ranges-start-offset-invalid-type' => [
                [
                    [
                        self::PARAM_HIGHLIGHTED => true,
                        self::PARAM_INLINE_RANGES => [
                            [
                                self::PARAM_START_OFFSET => '123',
                            ],
                        ],
                    ],
                ],
                '[highlights][0][inlineRanges][0][startOffset]: This value should be of type integer.',
            ],
            'inline-ranges-end-offset-invalid-type' => [
                [
                    [
                        self::PARAM_HIGHLIGHTED => true,
                        self::PARAM_INLINE_RANGES => [
                            [
                                self::PARAM_END_OFFSET => '123',
                            ],
                        ],
                    ],
                ],
                '[highlights][0][inlineRanges][0][endOffset]: This value should be of type integer.',
            ],
        ];
    }

    public function testValidOutcomeDeclarations(): void
    {
        $request = $this->prepareRequest([
            self::PARAM_OUTCOME_DECLARATIONS => [
                [
                    self::PARAM_OUTCOME_DECLARATION_ID => 'outcomeDeclarationId',
                    self::PARAM_OUTCOME_DECLARATION_VALUE => 0,
                    self::PARAM_OUTCOME_DECLARATION_TASK_SCORE_ID => 'taskScoreId',
                    self::PARAM_OUTCOME_DECLARATION_QTI_IDENTIFIER => 'qtiIdentifier'
                ],
            ],
        ]);

        $outcomeDeclarationMock = $this->createMock(OutcomeDeclaration::class);
        $outcomeDeclarationMock->method('getId')->willReturn(new OutcomeDeclarationId('outcomeDeclarationId'));
        $outcomeDeclarationMock->method('getQtiIdentifier')->willReturn('qtiIdentifier');
        $outcomeDeclarationMock->method('getMinimumValue')->willReturn(0);
        $outcomeDeclarationMock->method('getMaximumValue')->willReturn(1);

        $taskScoreMock = $this->createMock(TaskScore::class);
        $taskScoreMock->method('getOutcomeDeclaration')->willReturn($outcomeDeclarationMock);
        $taskScoreMock->method('getId')->willReturn(new TaskScoreId('taskScoreId'));

        $collection = new TaskScoreCollection([$taskScoreMock]);

        $taskMock = $this->createMock(Task::class);
        $taskMock->method('getScores')->willReturn($collection);

        self::assertSame(
            ['taskScoreId-outcomeDeclarationId-qtiIdentifier' => 0],
            $this->subject->getOutcomeDeclarations($request, $taskMock)
        );
    }

    private function prepareRequest(array $propsToReplace = [], array $propsToDelete = []): Request
    {
        $originalPayload = [
            self::PARAM_NOTE => 'note',
            self::PARAM_BOOKMARKED => true,
            self::PARAM_HIGHLIGHTS => [
                [self::PARAM_HIGHLIGHTED => false],
            ],
            self::PARAM_OUTCOME_DECLARATIONS => [
                [
                    self::PARAM_OUTCOME_DECLARATION_ID => 'outcomeDeclarationId',
                    self::PARAM_OUTCOME_DECLARATION_VALUE => 0,
                    self::PARAM_OUTCOME_DECLARATION_TASK_SCORE_ID => 'taskScoreId',
                    self::PARAM_OUTCOME_DECLARATION_QTI_IDENTIFIER => 'qtiIdentifier'

                ],
            ],
        ];

        $payloadToValidate = $this->mutatePayload($originalPayload, $propsToReplace, $propsToDelete);

        return new Request([], [], [], [], [], [], json_encode($payloadToValidate));
    }
}
