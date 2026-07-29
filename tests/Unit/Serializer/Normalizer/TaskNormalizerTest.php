<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Serializer\Normalizer;

use App\Domain\Entity\Item;
use App\Domain\Entity\ItemAttempt;
use App\Domain\Entity\Task;
use App\Domain\Entity\User;
use App\Domain\ValueObject\Id\TaskId;
use App\Domain\ValueObject\TaskType;
use App\Lti\Generator\LtiLinkGeneratorInterface;
use App\Lti\Generator\LtiLinkGeneratorRegistry;
use App\Lti\Model\LtiLink;
use App\Model\OutcomeDeclaration\OutcomeDeclaration;
use App\Model\OutcomeDeclaration\OutcomeDeclarationCollection;
use App\Model\TaskScore\TaskScore;
use App\Repository\SessionTokenRepository;
use App\Serializer\Normalizer\TaskNormalizer;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Security;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

class TaskNormalizerTest extends TestCase
{
    private const TENANT_ID = 'tenant-1';
    private const TAO_HOST_NAME = 'https://tao.com';

    private TaskNormalizer $subject;

    private LtiLinkGeneratorRegistry $ltiLinkGeneratorMock;
    private SessionTokenRepository $sessionTokenRepositoryMock;

    private Security $securityMock;

    protected function setUp(): void
    {
        $this->ltiLinkGeneratorMock = $this->createMock(LtiLinkGeneratorRegistry::class);
        $this->securityMock = $this->createMock(Security::class);
        $this->sessionTokenRepositoryMock = $this->createMock(SessionTokenRepository::class);
        $this->subject = new TaskNormalizer(
            $this->securityMock,
            $this->ltiLinkGeneratorMock,
            $this->sessionTokenRepositoryMock
        );
    }

    public function testInterface(): void
    {
        $this->assertInstanceOf(NormalizerInterface::class, $this->subject);
    }

    public function testSupportsNormalization(): void
    {
        $task = $this->createMock(Task::class);

        $this->assertTrue($this->subject->supportsNormalization($task));
        $this->assertFalse($this->subject->supportsNormalization($this->subject));
    }

    public function testNormalizeSingleTask(): void
    {
        $ltiLink = new LtiLink('url', ['foo' => 'bar'], 'scorer1', false);

        $generator = $this->createMock(LtiLinkGeneratorInterface::class);
        $generator->method('generate')->willReturn($ltiLink);

        $this->ltiLinkGeneratorMock
            ->expects(self::any())
            ->method('get')
            ->willReturn($generator);

        $outcomeDeclarationMock = $this->createMock(OutcomeDeclaration::class);
        $outcomeDeclarationMock
            ->method('getQtiIdentifier')
            ->willReturn('qtiIdentifier');
        $outcomeDeclarationMock
            ->expects(self::once())
            ->method('getInterpretation')
            ->willReturn('interpretation');
        $outcomeDeclarationMock
            ->expects(self::once())
            ->method('getLongInterpretation')
            ->willReturn('longInterpretation');
        $outcomeDeclarationMock
            ->expects(self::once())
            ->method('getMinimumValue')
            ->willReturn(123);
        $outcomeDeclarationMock
            ->expects(self::once())
            ->method('getMaximumValue')
            ->willReturn(321);

        $taskScore = $this->createMock(TaskScore::class);

        $itemMock = $this->createMock(Item::class);
        $itemMock
            ->expects(self::once())
            ->method('getQtiIdentifier')
            ->willReturn('itemQtiIdentifier');
        $itemMock
            ->expects(self::once())
            ->method('getTitle')
            ->willReturn('itemTitle');
        $itemMock
            ->expects(self::once())
            ->method('getOutcomeDeclarations')
            ->willReturn(new OutcomeDeclarationCollection([$outcomeDeclarationMock]));
        $itemMock
            ->expects(self::once())
            ->method('getTaoDeliveryId')
            ->willReturn('taoDeliveryId');
        $itemMock
            ->expects(self::once())
            ->method('getTestTitle')
            ->willReturn('');

        $taskMock = $this->getTaskMock();
        $taskMock
            ->expects(self::atLeastOnce())
            ->method('getItem')
            ->willReturn($itemMock);
        $taskMock
            ->expects(self::once())
            ->method('getHighlights')
            ->willReturn([1, 2, 3]);
        $taskMock
            ->method('getScoreByOutcomeDeclaration')
            ->willReturnMap([
                [$outcomeDeclarationMock, $taskScore],
            ]);

        self::assertSame(
            [
                'id' => '123',
                'status' => 'scored',
                'note' => 'task note',
                'isAppeal' => false,
                'bookmarked' => false,
                'highlights' => [1, 2, 3],
                'outcomeDeclarations' => [
                    [
                        'taskScoreId' => '',
                        'outcomeDeclarationId' => '',
                        'qtiIdentifier' => 'qtiIdentifier',
                        'interpretation' => 'interpretation',
                        'longInterpretation' => 'longInterpretation',
                        'minimumValue' => 123,
                        'maximumValue' => 321,
                        'value' => 1,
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
            $this->subject->normalize(
                $taskMock,
                null,
                [
                    TaskNormalizer::CONTEXT_VIEW => TaskNormalizer::CONTEXT_VIEW_SINGLE,
                    TaskNormalizer::CONTEXT_LTI_CLIENT_ID => 'ltiClientId',
                    TaskNormalizer::CONTEXT_LTI_LOCALE => 'ltiLocale',
                ]
            )
        );
    }

    public function testNormalizeSingleTaskWithoutOutcomeDeclaration(): void
    {
        $ltiLink = new LtiLink('url', ['foo' => 'bar'], 'scorer1', false);

        $generator = $this->createMock(LtiLinkGeneratorInterface::class);
        $generator->method('generate')->willReturn($ltiLink);

        $this->ltiLinkGeneratorMock
            ->expects(self::any())
            ->method('get')
            ->willReturn($generator);

        $itemMock = $this->createMock(Item::class);
        $itemMock
            ->expects(self::once())
            ->method('getQtiIdentifier')
            ->willReturn('itemQtiIdentifier');
        $itemMock
            ->expects(self::once())
            ->method('getTitle')
            ->willReturn('itemTitle');
        $itemMock
            ->expects(self::once())
            ->method('getOutcomeDeclarations')
            ->willReturn(new OutcomeDeclarationCollection());
        $itemMock
            ->expects(self::once())
            ->method('getTaoDeliveryId')
            ->willReturn('taoDeliveryId');
        $itemMock
            ->expects(self::once())
            ->method('getTestTitle')
            ->willReturn('');

        $taskMock = $this->getTaskMock();
        $taskMock
            ->expects(self::once())
            ->method('getHighlights')
            ->willReturn([1, 2, 3]);
        $taskMock
            ->expects(self::atLeastOnce())
            ->method('getItem')
            ->willReturn($itemMock);
        $taskMock
            ->expects(self::once())
            ->method('getTest')
            ->willReturn(null);

        self::assertSame(
            [
                'id' => '123',
                'status' => 'scored',
                'note' => 'task note',
                'isAppeal' => false,
                'bookmarked' => false,
                'highlights' => [1, 2, 3],
                'outcomeDeclarations' => [],
                'delivery' => [
                    'testTitle' => '',
                ],
                'item' => [
                    'qtiIdentifier' => 'itemQtiIdentifier',
                    'title' => 'itemTitle',
                    'taoDeliveryId' => 'taoDeliveryId',
                ],
            ],
            $this->subject->normalize(
                $taskMock,
                null,
                [
                    TaskNormalizer::CONTEXT_VIEW => TaskNormalizer::CONTEXT_VIEW_SINGLE,
                    TaskNormalizer::CONTEXT_LTI_CLIENT_ID => 'ltiClientId',
                    TaskNormalizer::CONTEXT_LTI_LOCALE => 'ltiLocale',
                ]
            )
        );
    }

    public function testNormalizeTaskList(): void
    {
        $outcomeDeclarationMock1 = $this->createMock(OutcomeDeclaration::class);
        $outcomeDeclarationMock1->method('hasScoringScale')->willReturn(false);
        $outcomeDeclarationMock1
            ->method('getQtiIdentifier')
            ->willReturn('qtiIdentifier1');
        $outcomeDeclarationMock1
            ->expects(self::once())
            ->method('getInterpretation')
            ->willReturn('interpretation1');
        $outcomeDeclarationMock1
            ->expects(self::once())
            ->method('getLongInterpretation')
            ->willReturn('longInterpretation1');
        $outcomeDeclarationMock1
            ->expects(self::once())
            ->method('getMinimumValue')
            ->willReturn(0);
        $outcomeDeclarationMock1
            ->expects(self::once())
            ->method('getMaximumValue')
            ->willReturn(123);


        $outcomeDeclarationMock2 = $this->createMock(OutcomeDeclaration::class);
        $outcomeDeclarationMock2->method('hasScoringScale')->willReturn(false);
        $outcomeDeclarationMock2
            ->method('getQtiIdentifier')
            ->willReturn('qtiIdentifier2');
        $outcomeDeclarationMock2
            ->expects(self::once())
            ->method('getInterpretation')
            ->willReturn('interpretation2');
        $outcomeDeclarationMock2
            ->expects(self::once())
            ->method('getLongInterpretation')
            ->willReturn('longInterpretation2');
        $outcomeDeclarationMock2
            ->expects(self::once())
            ->method('getMinimumValue')
            ->willReturn(0);
        $outcomeDeclarationMock2
            ->expects(self::once())
            ->method('getMaximumValue')
            ->willReturn(321);

        $itemMock = $this->createMock(Item::class);
        $itemMock->method('getQtiIdentifier')->willReturn('itemId');
        $itemMock
            ->expects(self::once())
            ->method('getOutcomeDeclarations')
            ->willReturn(new OutcomeDeclarationCollection([
                $outcomeDeclarationMock1,
                $outcomeDeclarationMock2,
            ]));

        $taskMock = $this->getTaskMock();
        $taskMock
            ->method('getItem')
            ->willReturn($itemMock);
        $taskMock
            ->method('getItemQtiId')
            ->willReturn('itemId');

        self::assertSame(
            [
                'id' => '123',
                'note' => 'task note',
                'isAppeal' => false,
                'bookmarked' => false,
                'outcomeDeclarations' => [
                    [
                        'taskScoreId' => '',
                        'outcomeDeclarationId' => '',
                        'qtiIdentifier' => 'qtiIdentifier1',
                        'interpretation' => 'interpretation1',
                        'longInterpretation' => 'longInterpretation1',
                        'minimumValue' => 0,
                        'maximumValue' => 123,
                        'value' => 1,
                    ],
                    [
                        'taskScoreId' => '',
                        'outcomeDeclarationId' => '',
                        'qtiIdentifier' => 'qtiIdentifier2',
                        'interpretation' => 'interpretation2',
                        'longInterpretation' => 'longInterpretation2',
                        'minimumValue' => 0,
                        'maximumValue' => 321,
                        'value' => 1,
                    ],
                ],
                'totalScore' => [
                    'value' => 2,
                    'maximumValue' => 444,
                ],
                'itemId' => 'itemId',
            ],
            $this->subject->normalize(
                $taskMock,
                null,
                [TaskNormalizer::CONTEXT_VIEW => TaskNormalizer::CONTEXT_VIEW_LIST]
            )
        );
    }

    public function testNormalizeTaskAsLinkedTask(): void
    {
        $reporteeMock = $this->createMock(User::class);
        $reporteeMock
            ->method('getUsername')
            ->willReturn('john-doe');

        $this->securityMock
            ->method('getUser')
            ->willReturn($user = $this->createMock(User::class));
        $this->securityMock
            ->method('isGranted')
            ->willReturn(true);

        $outcomeDeclarationMock = $this->createMock(OutcomeDeclaration::class);
        $outcomeDeclarationMock
            ->method('getQtiIdentifier')
            ->willReturn('qtiIdentifier');

        $taskScoreMock = $this->createMock(TaskScore::class);
        $taskScoreMock
            ->method('getValue')
            ->willReturn(123);

        $itemMock = $this->createMock(Item::class);
        $itemMock
            ->expects(self::exactly(2))
            ->method('getOutcomeDeclarations')
            ->willReturn(new OutcomeDeclarationCollection([$outcomeDeclarationMock]));

        $taskMock = $this->createMock(Task::class);
        $taskMock
            ->expects(self::once())
            ->method('getId')
            ->willReturn(new TaskId('123'));
        $taskMock
            ->expects(self::exactly(4))
            ->method('getItem')
            ->willReturn($itemMock);

        $taskMock
            ->expects(self::once())
            ->method('getNote')
            ->willReturn('foo');
        $taskMock
            ->expects(self::once())
            ->method('getHighlights')
            ->willReturn([1, 2, 3]);
        $taskMock
            ->expects(self::exactly(2))
            ->method('getScoreByOutcomeDeclaration')
            ->with($outcomeDeclarationMock)
            ->willReturn($taskScoreMock);
        $taskMock
            ->expects(self::once())
            ->method('isAppeal')
            ->willReturn(true);
        $taskMock
            ->expects(self::once())
            ->method('getType')
            ->willReturn(TaskType::scoring());

        $this->assertSame(
            [
                'id' => '123',
                'note' => 'foo',
                'isAppeal' => true,
                'highlights' => [1, 2, 3],
                'outcomeDeclarations' => [
                    [
                        'taskScoreId' => '',
                        'outcomeDeclarationId' => '',
                        'qtiIdentifier' => 'qtiIdentifier',
                        'value' => 123,
                    ],
                ],
                'enrollment' => [
                    'userName' => '',
                ],
                'type' => 'scoring',
                'totalScore' => [
                    'value' => 123,
                    'maximumValue' => 0,
                ]
            ],
            $this->subject->normalize(
                $taskMock,
                null,
                [TaskNormalizer::CONTEXT_VIEW => TaskNormalizer::CONTEXT_VIEW_LINKED_TASK]
            )
        );
    }

    private function getTaskMock(): Task
    {
        $userMock = $this->createMock(User::class);
        $userMock
            ->method('getUsername')
            ->willReturn('username');

        $task = $this->createMock(Task::class);
        $task
            ->method('getId')
            ->willReturn(new TaskId('123'));

        $taskScore = $this->createMock(TaskScore::class);
        $taskScore
            ->method('getValue')
            ->willReturn(1);

        $itemAttemptMock = $this->createMock(ItemAttempt::class);
        $itemAttemptMock->method('getTaoDeliveryExecutionId')->willReturn('taoDeliveryExecutionId');

        $task->method('getScoredAt')->willReturn(Carbon::now());
        $task->method('getCreatedAt')->willReturn(Carbon::now());
        $task->method('getItemId')->willReturn('itemId');
        $task->method('getStatus')->willReturn('scored');
        $task->method('getScoreByOutcomeDeclaration')->willReturn($taskScore);
        $task->method('getNote')->willReturn('task note');
        $task->method('getItemAttempt')->willReturn($itemAttemptMock);

        return $task;
    }
}
