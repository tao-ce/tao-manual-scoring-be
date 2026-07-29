<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Functional\Action\Delivery;

use App\Domain\Entity\Task;
use App\Domain\Entity\User;
use App\Tests\Fixtures\Delivery\DeliveriesFixture;
use App\Tests\Fixtures\ItemAttempt\ItemAttemptsFixture;
use App\Tests\Fixtures\User\LtiUsersFixture;
use App\Tests\Fixtures\User\SystemUsersFixture;
use App\Tests\Fixtures\User\WorkflowUsersFixture;
use App\Tests\Service\Entity\ItemAttemptCreator;
use App\Tests\Service\Entity\ItemCreator;
use App\Tests\Service\Entity\SessionTokenCreator;
use App\Tests\Service\Entity\TaskCreator;
use App\Tests\Traits\DatabaseTestingTrait;
use App\Tests\Traits\ErrorResponseTestingTrait;
use App\Tests\Traits\HttpRequestTestingTrait;
use ReflectionException;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

final class GetDeliveriesLtiActionTest extends WebTestCase
{
    use DatabaseTestingTrait;
    use HttpRequestTestingTrait;
    use ErrorResponseTestingTrait;

    private ItemAttemptCreator $itemAttemptCreator;
    private ItemCreator $itemCreator;
    private TaskCreator $taskCreator;
    private SessionTokenCreator $sessionTokenCreator;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->setUpDatabase(self::$kernel);

        $this->itemCreator = self::getContainer()->get(ItemCreator::class);
        $this->itemAttemptCreator = self::getContainer()->get(ItemAttemptCreator::class);
        $this->taskCreator = self::getContainer()->get(TaskCreator::class);
        $this->sessionTokenCreator = self::getContainer()->get(SessionTokenCreator::class);

        $this->addFixture(SystemUsersFixture::class);
        $this->addFixture(LtiUsersFixture::class);
        $this->addFixture(WorkflowUsersFixture::class);
        $this->addFixture(DeliveriesFixture::class);
        $this->addFixture(ItemAttemptsFixture::class);
        $this->executeFixtures();
    }

    /**
     * @throws ReflectionException
     */
    public function testItReturnsItemsAndTestsForLtiUser(): void
    {
        $user = $this->getUserByReference(LtiUsersFixture::T1_LTI_USER_REF);
        $delivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);

        $sessionToken = $this->createSessionTokenForUser($user);

        $item = $this->itemCreator->createItem($delivery, 'test-category');
        $itemAttempt = $this->itemAttemptCreator->createItemAttempt($item);

        $this->taskCreator->setTargetUser($user);
        $this->taskCreator->setSessionTokenId($sessionToken->getId()->asString());
        $this->taskCreator->createTask($itemAttempt, 'scoring', Task::STATUS_UNSCORED);

        $response = $this->sendGetDeliveriesLtiRequest($user);

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());

        $payload = json_decode($response->getContent(), true);
        self::assertIsArray($payload['data']);
        self::assertArrayHasKey('items', $payload['data']);
        self::assertArrayHasKey('tests', $payload['data']);
    }

    public function testItReturnsEmptyDataWhenNoTasksExist(): void
    {
        $user = $this->getUserByReference(LtiUsersFixture::T1_LTI_USER_REF);
        $this->createSessionTokenForUser($user);

        $response = $this->sendGetDeliveriesLtiRequest($user);

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());

        $payload = json_decode($response->getContent(), true);
        self::assertIsArray($payload['data']);
        self::assertEmpty($payload['data']['items']);
        self::assertEmpty($payload['data']['tests']);
    }

    public function testSystemUserCannotSeeDeliveries(): void
    {
        $systemUser = $this->getUserByReference(SystemUsersFixture::T1_SPM_1_REF);
        $response = $this->sendGetRequest('/api/v1/deliveries-lti', $systemUser);

        $this->assertForbiddenForUserError($response, $systemUser->getUsername());
    }

    public function testUnauthorizedRequestIsNotAllowed(): void
    {
        $response = $this->sendGetRequest('/api/v1/deliveries-lti', null, null, false);
        $this->assertUnauthorizedError($response);
    }

    private function sendGetDeliveriesLtiRequest(?User $user = null): Response
    {
        return $this->sendGetRequest('/api/v1/deliveries-lti', $user);
    }

    private function createSessionTokenForUser(User $user): \App\Domain\Entity\SessionToken
    {
        $sessionToken = $this->sessionTokenCreator->create($user, null);
        $this->entityManager->flush();
        return $sessionToken;
    }
}
