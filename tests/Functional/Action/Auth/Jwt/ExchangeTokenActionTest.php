<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Functional\Action\Auth\Jwt;

use App\Domain\Entity\User;
use App\Tests\Fixtures\User\WorkflowUsersFixture;
use App\Tests\Service\Entity\SessionTokenCreator;
use App\Tests\Traits\DatabaseTestingTrait;
use App\Tests\Traits\HttpRequestTestingTrait;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

final class ExchangeTokenActionTest extends WebTestCase
{
    use DatabaseTestingTrait;
    use HttpRequestTestingTrait;

    private SessionTokenCreator $sessionTokenCreator;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->setUpDatabase(self::$kernel);

        $this->sessionTokenCreator = self::getContainer()->get(SessionTokenCreator::class);

        $this->addFixture(WorkflowUsersFixture::class);
        $this->executeFixtures();
    }

    public function testItReturnsSessionTokenData(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $sessionToken = $this->sessionTokenCreator->create($user, ['custom_key' => 'custom_value']);
        $this->entityManager->flush();

        $response = $this->sendExchangeTokenRequest(
            $user,
            ['sessionToken' => $sessionToken->getId()->asString()]
        );

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());

        $payload = json_decode($response->getContent(), true);
        self::assertArrayHasKey('_meta', $payload);
    }

    public function testItReturnsNotFoundForNonExistentSessionToken(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);

        $response = $this->sendExchangeTokenRequest(
            $user,
            ['sessionToken' => 'non-existent-session-token-id']
        );

        self::assertSame(Response::HTTP_NOT_FOUND, $response->getStatusCode());
    }

    public function testItReturnsBadRequestForMissingSessionToken(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);

        $response = $this->sendExchangeTokenRequest($user, []);

        self::assertSame(Response::HTTP_BAD_REQUEST, $response->getStatusCode());
    }

    public function testItReturnsBadRequestForInvalidSessionTokenType(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);

        $response = $this->sendExchangeTokenRequest(
            $user,
            ['sessionToken' => 12345]
        );

        self::assertSame(Response::HTTP_BAD_REQUEST, $response->getStatusCode());
    }

    private function sendExchangeTokenRequest(User $user, array $body): Response
    {
        return $this->sendPostRequest(
            '/api/v1/auth/token/exchange',
            $user,
            $body
        );
    }
}
