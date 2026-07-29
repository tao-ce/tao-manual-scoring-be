<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Validator\Task;

use App\Domain\Entity\Task;
use App\Model\OutcomeDeclaration\OutcomeDeclaration;
use App\Model\TaskScore\TaskScore;
use App\Model\TaskScore\TaskScoreCollection;
use App\Validator\Task\UpdateTaskOutcomeDeclarationValidator;
use App\Validator\Task\UpdateTaskRequestValidator;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Validation;
use App\Validator\Exception\RequestValidationException;

class UpdateTaskRequestValidatorTest extends TestCase
{
    private UpdateTaskRequestValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new UpdateTaskRequestValidator(
            Validation::createValidator(),
            new UpdateTaskOutcomeDeclarationValidator()
        );
    }

    public function testGetNote()
    {
        $request = new Request([], [], [], [], [], [], json_encode([
            'note' => 'This is a test note'
        ]));

        $this->assertSame('This is a test note', $this->validator->getNote($request, null));
    }

    public function testGetBookmarked()
    {
        $request = new Request([], [], [], [], [], [], json_encode([
            'bookmarked' => true
        ]));

        $this->assertTrue($this->validator->getBookmarked($request));
    }

    public function testGetHighlights()
    {
        $highlights = [
            [
                'highlighted' => true,
                'groupId' => 'group1',
                'color' => 'blue',
                'offsetBefore' => 5,
                'textLength' => 10,
                'beforeWasSplit' => false,
                'afterWasSplit' => false,
                'path' => [],
                'inlineRanges' => [
                    [
                        'c' => 'blue',
                        'groupId' => 'group1',
                        'startOffset' => 5,
                        'endOffset' => 15
                    ]
                ]
            ]
        ];

        $request = new Request([], [], [], [], [], [], json_encode([
            'highlights' => $highlights
        ]));

        $this->assertSame($highlights, $this->validator->getHighlights($request));
    }

    public function testGetOutcomeDeclarations()
    {
        $outcomeDeclarations = [
            [
                'taskScoreId' => 'taskScoreId',
                'qtiIdentifier' => 'qtiIdentifier',
                'outcomeDeclarationId' => 'qtiIdentifier',
                'value' => 1
            ]
        ];

        $this->assertSame(
            ['taskScoreId-qtiIdentifier-qtiIdentifier' => 1],
            $this->validator->getOutcomeDeclarations($this->getRequest($outcomeDeclarations), $this->getTaskMock($outcomeDeclarations))
        );
    }

    public function testGetOutcomeDeclarationsNull()
    {
        $outcomeDeclarations = null;

        $this->assertNull(
            $this->validator->getOutcomeDeclarations(
                $this->getRequest($outcomeDeclarations),
                $this->getTaskMock()
            )
        );
    }

    public function testInvalidOutcomeDeclarations()
    {
        $outcomeDeclarations = [[]];

        $this->expectException(RequestValidationException::class);
        $this->expectExceptionMessage(
            '[outcomeDeclarations][0][value]: This field is missing., '
            . '[outcomeDeclarations][0][taskScoreId]: This field is missing., '
            . '[outcomeDeclarations][0][qtiIdentifier]: This field is missing., '
            . '[outcomeDeclarations][0][outcomeDeclarationId]: This field is missing.'
        );

        $this->validator->getOutcomeDeclarations($this->getRequest($outcomeDeclarations), $this->getTaskMock($outcomeDeclarations));
    }

    public function testGetOutcomeDeclarationOutOfRange()
    {
        $outcomeDeclarations = [
            [
                'taskScoreId' => 'taskScoreId',
                'qtiIdentifier' => 'qtiIdentifier',
                'outcomeDeclarationId' => 'qtiIdentifier',
                'value' => 2
            ],
        ];

        $this->expectException(RequestValidationException::class);
        $this->expectExceptionMessage(
            'UpdateTaskRequestValidation error has occurred. '
            . 'The given value of "2" for outcome declaration is out of range [0, 1] for task. '
            . '[taskId = "", outcomeDeclarationId = "qtiIdentifier", taskScoreId = "taskScoreId"]'
        );

        $this->validator->getOutcomeDeclarations($this->getRequest($outcomeDeclarations), $this->getTaskMock($outcomeDeclarations));
    }

    public function testGetOutcomeDeclarationsUnknownOutcomeDeclarationIdentifier()
    {
        $taskOutcomeDeclarations = [
            [
                'taskScoreId' => 'taskScoreId',
                'qtiIdentifier' => 'qtiIdentifier',
                'outcomeDeclarationId' => 'outcomeDeclarationId',
                'value' => 1
            ],
        ];

        $outcomeDeclarations = [
            [
                'taskScoreId' => 'taskScoreId',
                'qtiIdentifier' => 'qtiIdentifier',
                'outcomeDeclarationId' => 'unknown',
                'value' => 1
            ],
        ];

        $this->expectException(RequestValidationException::class);
        $this->expectExceptionMessage(
            'UpdateTaskRequestValidation error has occurred. '
            . 'Received invalid outcome declaration id "unknown", expected "outcomeDeclarationId" for task. '
            . '[taskId = "", outcomeDeclarationId = "outcomeDeclarationId", taskScoreId = "taskScoreId"]'
        );

        $this->validator->getOutcomeDeclarations($this->getRequest($outcomeDeclarations), $this->getTaskMock($taskOutcomeDeclarations));
    }

    public function testGetOutcomeDeclarationsUnknownQtiIdentifier()
    {
        $taskOutcomeDeclarations = [
            [
                'taskScoreId' => 'taskScoreId',
                'qtiIdentifier' => 'qtiIdentifier',
                'outcomeDeclarationId' => 'outcomeDeclarationId',
                'value' => 1
            ],
        ];

        $outcomeDeclarations = [
            [
                'taskScoreId' => 'taskScoreId',
                'qtiIdentifier' => 'unknown',
                'outcomeDeclarationId' => 'outcomeDeclarationId',
                'value' => 1
            ],
        ];

        $this->expectException(RequestValidationException::class);
        $this->expectExceptionMessage(
            'UpdateTaskRequestValidation error has occurred. '
            . 'Received invalid outcome declaration QTI identifier "unknown", expected "qtiIdentifier" for task. '
            . '[taskId = "", outcomeDeclarationId = "outcomeDeclarationId", taskScoreId = "taskScoreId"]'
        );

        $this->validator->getOutcomeDeclarations($this->getRequest($outcomeDeclarations), $this->getTaskMock($taskOutcomeDeclarations));
    }

    public function testGetOutcomeDeclarationsWithTaskScoreNotFound()
    {
        $taskOutcomeDeclarations = [
            [
                'taskScoreId' => 'unknown',
                'qtiIdentifier' => 'qtiIdentifier',
                'outcomeDeclarationId' => 'outcomeDeclarationId',
                'value' => 1
            ],
        ];

        $outcomeDeclarations = [
            [
                'taskScoreId' => 'taskScoreId',
                'qtiIdentifier' => 'qtiIdentifier',
                'outcomeDeclarationId' => 'outcomeDeclarationId',
                'value' => 1
            ],
        ];

        $this->expectException(RequestValidationException::class);
        $this->expectExceptionMessage(
            'UpdateTaskRequestValidation error has occurred. Received unknown task score id "taskScoreId" for task. '
            . '[taskId = "", outcomeDeclarationId = "outcomeDeclarationId", taskScoreId = "unknown"]'
        );

        $this->validator->getOutcomeDeclarations($this->getRequest($outcomeDeclarations), $this->getTaskMock($taskOutcomeDeclarations));
    }

    public function testIsReadOnly()
    {
        $request = new Request([], [], [], [], [], [], json_encode([
            'isReadOnly' => true
        ]));

        $this->assertSame(true, $this->validator->isReadOnly($request, null));
    }

    private function getRequest(?array $outcomeDeclarations = null): Request
    {
        return new Request([], [], [], [], [], [], json_encode([
            'outcomeDeclarations' => $outcomeDeclarations
        ]));
    }

    private function getTaskMock(?array $outComeDeclarations = null): Task
    {
        $taskMock = $this->createMock(Task::class);

        $taskScores = [];
        if (null === $outComeDeclarations) {
            $taskMock
                ->expects($this->never())
                ->method('getTaskScores');
        } else {
            $count = 0;
            foreach ($outComeDeclarations as $outcomeDeclaration) {
                if (!isset($outcomeDeclaration['taskScoreId'], $outcomeDeclaration['outcomeDeclarationId'], $outcomeDeclaration['qtiIdentifier'])) {
                    continue;
                }
                $taskScores[] = new TaskScore(
                    $outcomeDeclaration['taskScoreId'],
                    new OutcomeDeclaration(
                        $outcomeDeclaration['outcomeDeclarationId'],
                        $outcomeDeclaration['qtiIdentifier'],
                        0,
                        1
                    )
                );
                $count++;
            }

            $taskScoreCollection = new TaskScoreCollection($taskScores);
            $taskMock
                ->expects($this->exactly($count))
                ->method('getTaskScores')
                ->willReturn($taskScoreCollection);
        }

        return $taskMock;
    }
}
