<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\Security\Session;

use App\Domain\Entity\SessionToken;
use App\Domain\ValueObject\TaskType;
use App\Security\Session\Exception\SessionTokenCreatorException;
use App\Security\Session\SessionTokenCreator;
use App\Tests\Fixtures\Delivery\DeliveriesFixture;
use App\Tests\Fixtures\ItemAttempt\ItemAttemptsFixture;
use App\Tests\Fixtures\ScoringProject\ScoringProjectsFixture;
use App\Tests\Fixtures\User\LtiUsersFixture;
use App\Tests\Fixtures\User\WorkflowUsersFixture;
use App\Tests\Service\Entity\DeliveryToScoringProjectLinker;
use App\Tests\Service\Entity\TaskCreator;
use App\Tests\Traits\DatabaseTestingTrait;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayload;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayloadInterface;
use OAT\Library\Lti1p3Core\Message\Payload\MessagePayloadInterface;
use OAT\Library\Lti1p3Core\Security\Jwt\TokenInterface;
use OAT\Library\Lti1p3Core\Util\Collection\Collection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class SessionTokenCreatorTest extends KernelTestCase
{
    use DatabaseTestingTrait;

    /** @var SessionTokenCreator */
    private $subject;

    protected function setUp(): void
    {
        $this->setUpDatabase(static::bootKernel());

        $this->addFixture(LtiUsersFixture::class);
        $this->addFixture(WorkflowUsersFixture::class);
        $this->addFixture(ItemAttemptsFixture::class);
        $this->addFixture(ScoringProjectsFixture::class);
        $this->executeFixtures();

        $this->setUpTasks();

        $this->subject = static::getContainer()->get(SessionTokenCreator::class);
    }

    private function setUpTasks(): void
    {
        $taskCreator = static::getContainer()->get(TaskCreator::class);
        $deliveryToScoringProjectLinker = static::getContainer()->get(DeliveryToScoringProjectLinker::class);

        $deliveryToScoringProjectLinker->linkDelivery(
            $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF),
            $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF),
        );

        $taskCreator->createTask(
            $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF),
            TaskType::scoring()->asString()
        );
    }

    /**
     * @throws SessionTokenCreatorException
     */
    public function testCreateFromLtiMessagePayloadInvalidAudience(): void
    {
        $sessionToken = $this->subject->createFromLtiMessagePayload(
            $this->createPayload('foo')
        );

        self::assertSame(false, $sessionToken->getErrors()[0][0]);
        self::assertSame('invalid_identity', $sessionToken->getErrors()[0][1]->asString());
        self::assertSame('Missing `aud` claim', $sessionToken->getErrors()[0][2]);
    }

    /**
     * @throws SessionTokenCreatorException
     */
    public function testCreateFromLtiMessagePayloadNewUser(): void
    {
        $sessionToken = $this->subject->createFromLtiMessagePayload(
            $this->createPayload(
                ($username = 'foo'),
                'tenant-1'
            )
        );

        self::assertSame(
            $username,
            $sessionToken->getUser()->getUsername()
        );
    }

    /**
     * @dataProvider ltiPayloadDataProvider
     * @throws SessionTokenCreatorException
     */
    public function testItStopsProcessingEarlier(array $claimsPayload): void
    {
        $username = LtiUsersFixture::getUsernameFromReference(LtiUsersFixture::T1_LTI_USER_REF);

        $payload = $this->createPayload(
            $username,
            'tenant-1',
            $claimsPayload
        );

        $sessionToken = $this->subject->createFromLtiMessagePayload($payload);

        self::assertSame($username, $sessionToken->getUser()->getUsername());
        self::assertEmpty($sessionToken->getData());
    }

    /**
     * @dataProvider ltiPayloadDataProvider
     * @throws SessionTokenCreatorException
     */
    public function testNonLtiUserAlreadyExists(array $claimsPayload)
    {
        $username = WorkflowUsersFixture::getUsernameFromReference(WorkflowUsersFixture::T1_USER_1_REF);
        $tenantId = 'tenant-1';
        $payload = $this->createPayload($username, $tenantId, $claimsPayload);
        $sessionToken = $this->subject->createFromLtiMessagePayload($payload);

        self::assertSame(false, $sessionToken->getErrors()[0][0]);
        self::assertSame('invalid_identity', $sessionToken->getErrors()[0][1]->asString());
        self::assertSame(
            sprintf('There is already a non LTI user with username `%s` and tenant `%s`', $username, $tenantId),
            $sessionToken->getErrors()[0][2]
        );
    }

    public function ltiPayloadDataProvider(): array
    {
        return [
            'custom-claim-only' => [
                [
                    LtiMessagePayloadInterface::CLAIM_LTI_CUSTOM => [
                        'param-1' => 'value-1',
                        'param-2' => 'value-2',
                    ],
                ],
            ],
        ];
    }

    private function createPayload(
        ?string $userIdentityIdentifier = null,
        ?string $tenantId = null,
        ?array $data = null
    ): LtiMessagePayloadInterface {
        $claims = new Collection();

        $tokenMock = $this->createMock(TokenInterface::class);
        $tokenMock->method('getClaims')->willReturn($claims);

        $payloadMock = $this->createTestProxy(LtiMessagePayload::class, [$tokenMock]);

        if (null !== $userIdentityIdentifier) {
            $claims->set(MessagePayloadInterface::CLAIM_SUB, $userIdentityIdentifier);
        }

        if (null !== $tenantId) {
            $claims->set('tenant_id', $tenantId);
        }

        if (null !== $data) {
            $claims->add($data);
        }

        $tokenMock
            ->method('getClaims')
            ->willReturn($claims);

        return $payloadMock;
    }
}
