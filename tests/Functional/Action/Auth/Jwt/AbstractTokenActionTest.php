<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Functional\Action\Auth\Jwt;

use App\Repository\RefreshTokenRepository;
use App\Repository\UserRepository;
use App\Tests\Service\Entity\RefreshTokenCreator;
use App\Tests\Service\Entity\UserCreator;
use App\Tests\Traits\DatabaseTestingTrait;
use App\Tests\Traits\ErrorResponseTestingTrait;
use App\Tests\Traits\HttpRequestTestingTrait;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

abstract class AbstractTokenActionTest extends WebTestCase
{
    use DatabaseTestingTrait;
    use HttpRequestTestingTrait;
    use ErrorResponseTestingTrait;

    protected UserRepository $userRepository;
    protected UserCreator $userCreator;
    protected RefreshTokenRepository $tokenRepository;
    protected RefreshTokenCreator $refreshTokenCreator;
    protected string $tenant1;
    protected string $tenant2;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->setUpDatabase(self::$kernel);
        $this->executeFixtures();

        $this->tenant1 = 'tenant-1';
        $this->tenant2 = 'tenant-2';

        $this->userRepository = self::getContainer()->get(UserRepository::class);
        $this->userCreator = self::getContainer()->get(UserCreator::class);
        $this->refreshTokenCreator = self::getContainer()->get(RefreshTokenCreator::class);
        $this->tokenRepository = self::getContainer()->get(RefreshTokenRepository::class);
    }

    protected function assertResponseBodyContainsValidTokenPair(Response $response): array
    {
        $responseBody = json_decode($response->getContent(), true);

        self::assertArrayHasKey('accessToken', $responseBody);
        self::assertIsString($responseBody['accessToken']);
        self::assertNotEmpty($responseBody['accessToken']);

        self::assertArrayHasKey('refreshToken', $responseBody);
        self::assertIsString($responseBody['refreshToken']);
        self::assertNotEmpty($responseBody['refreshToken']);

        self::assertArrayHasKey('userConfiguration', $responseBody);
        self::assertIsArray($responseBody['userConfiguration']);

        return $responseBody;
    }
}
