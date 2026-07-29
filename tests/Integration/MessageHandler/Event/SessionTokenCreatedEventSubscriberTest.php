<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\MessageHandler\Event;

use App\Domain\Entity\Task;
use App\Domain\Message\Event\SessionTokenCreatedEvent;
use App\Domain\ValueObject\Id\SessionTokenId;
use App\Lti\Payload\Processor\Exception\ValueObject\LtiPayloadProcessorErrorCode;
use App\Tests\Fixtures\ScoringProject\ScoringProjectsFixture;
use App\Tests\Fixtures\User\WorkflowUsersFixture;
use App\Tests\Service\Entity\SessionTokenCreator;
use App\Tests\Traits\DatabaseTestingTrait;
use App\Tests\Traits\LoggerTestingTrait;
use Monolog\Logger;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Messenger\MessageBus;
use App\Tests\Traits\SqlCountingTrait;

class SessionTokenCreatedEventSubscriberTest extends KernelTestCase
{
    use SqlCountingTrait;

    use DatabaseTestingTrait;

    use LoggerTestingTrait;

    /** @var MessageBus */
    private $messageBus;

    /** @var SessionTokenCreator */
    private $sessionTokenCreator;

    protected function setUp(): void
    {
        $this->setUpDatabase(static::bootKernel());
        $this->setUpTestLogHandler();

        $this->messageBus = static::getContainer()->get('messenger.bus.default');
        $this->sessionTokenCreator = static::getContainer()->get(SessionTokenCreator::class);

        $this->addFixture(WorkflowUsersFixture::class);
        $this->addFixture(ScoringProjectsFixture::class);
        $this->executeFixtures();
    }

    public function testSessionTokenNotFound()
    {
        $this->expectException(HandlerFailedException::class);

        $this->messageBus->dispatch(
            new SessionTokenCreatedEvent(new SessionTokenId('123'))
        );
    }

    public function testErrors()
    {
        $sessionToken = $this->sessionTokenCreator
            ->create(
                $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF),
                null
            );

        $sessionToken->appendError(false, LtiPayloadProcessorErrorCode::fromString('foo'), 'oof');
        $this->entityManager->persist($sessionToken);
        $this->entityManager->flush();

        $this->messageBus->dispatch(
            new SessionTokenCreatedEvent($sessionToken->getId())
        );

        $this->assertHasLogRecordWithMessage('Session token contains errors', Logger::DEBUG);

        self::assertSame(0, $this->countNumTasksInDatabase());
    }

    private function countNumTasksInDatabase(): int
    {
        return $this->entityManager->getRepository(Task::class)->count([]);
    }
}
