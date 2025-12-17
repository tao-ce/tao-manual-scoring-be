<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Functional\Action\Auth\Jwt;

use App\Domain\Entity\SessionToken;
use App\Lti\Payload\Processor\Exception\ValueObject\LtiPayloadProcessorErrorCode;
use App\Repository\SessionTokenRepository;
use Symfony\Component\HttpFoundation\Response;

class ExchangeTokenActionTest extends AbstractTokenActionTest
{
    public function testNoSessionToken(): void
    {
        $response = $this->sendExchangeTokenRequest();
        $this->assertBadRequestError($response, '[sessionToken]: This value should not be blank.');
    }

    public function testSessionTokenNotFound(): void
    {
        $response = $this->sendExchangeTokenRequest('foo');
        $this->assertNotFoundError($response, 'Session Token with ID `foo` does not exist');
    }

    public function testSuccess(): void
    {
        $user = $this->userCreator->createUser($this->tenant1, 'foo', 'bar');

        $sessionToken = new SessionToken();
        $sessionToken->setUser($user);
        $sessionToken->setData($meta = ['foo', 'bar', 'baz']);

        $this->entityManager->persist($sessionToken);
        $this->entityManager->flush();

        $sessionTokenId = $sessionToken->getId()->asString();

        $response = $this->sendExchangeTokenRequest($sessionTokenId);
        self::assertEquals(Response::HTTP_OK, $response->getStatusCode());

        $jsonBody = json_decode($response->getContent(), true);

        self::assertArrayHasKey('_meta', $jsonBody);
        self::assertEquals($meta, $jsonBody['_meta']);

        self::assertNotNull(
            self::getContainer()->get(SessionTokenRepository::class)->find($sessionTokenId),
            'Session Token should not be removed after using'
        );
    }

    public function testFailure(): void
    {
        $user = $this->userCreator->createUser($this->tenant1, 'foo', 'bar');

        $sessionToken = new SessionToken();
        $sessionToken->setUser($user);
        $sessionToken->setData($data = ['language' => 'foo-Bar']);
        $sessionToken->appendError(
            true,
            LtiPayloadProcessorErrorCode::fromString($code = 'foo'),
            $log = 'oof',
            $logData = ['ids' => ['id-1', 'id-2']],
        );

        $this->entityManager->persist($sessionToken);
        $this->entityManager->flush();

        $sessionTokenId = $sessionToken->getId()->asString();

        $response = $this->sendExchangeTokenRequest($sessionTokenId);
        self::assertEquals(Response::HTTP_BAD_REQUEST, $response->getStatusCode());

        $jsonBody = json_decode($response->getContent(), true);
        self::assertArrayHasKey('data', $jsonBody);
        self::assertEquals($data, $jsonBody['data']);

        self::assertArrayHasKey('error', $jsonBody);
        self::assertArrayHasKey('recoverable', $jsonBody['error']);
        self::assertTrue($jsonBody['error']['recoverable']);
        self::assertArrayHasKey('code', $jsonBody['error']);
        self::assertSame($code, $jsonBody['error']['code']);
        self::assertArrayHasKey('log', $jsonBody['error']);
        self::assertSame($log, $jsonBody['error']['log']);
        self::assertArrayHasKey('error_data', $jsonBody['error']);
        self::assertSame($logData, $jsonBody['error']['error_data']);

        self::assertNotNull(
            self::getContainer()->get(SessionTokenRepository::class)->find($sessionTokenId),
            'Session Token should not be removed after using'
        );
    }

    private function sendExchangeTokenRequest(string $sessionToken = null): Response
    {
        $requestBody = [];

        if ($sessionToken) {
            $requestBody['sessionToken'] = $sessionToken;
        }

        return $this->sendPostRequest('/api/v1/auth/token/exchange', null, $requestBody);
    }
}
