<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Factory;

use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use kamermans\OAuth2\GrantType\ClientCredentials;
use kamermans\OAuth2\OAuth2Middleware;
use kamermans\OAuth2\Persistence\TokenPersistenceInterface;
use OAT\Library\CorrelationIds\Registry\CorrelationIdsRegistryInterface;
use OAT\Library\CorrelationIdsGuzzle\Middleware\CorrelationIdsGuzzleMiddleware;

class GuzzleClientFactory
{
    public function __construct(
        private readonly TokenPersistenceInterface       $tokenPersistence,
        private readonly CorrelationIdsRegistryInterface $correlationIdsRegistry,
    ) {}

    public function create(
        string $host,
        string $clientId,
        string $clientSecret,
        string $tokenRequestHost,
        string $tokenRequestPath,
        ?string $scope = null,
        ?int $timeout = null
    ): ClientInterface {
        $handler = HandlerStack::create();

        $handler->push(Middleware::mapRequest(new CorrelationIdsGuzzleMiddleware($this->correlationIdsRegistry)));
        $handler->push($this->createOAuthMiddleware(
            $clientId,
            $clientSecret,
            $tokenRequestHost,
            $tokenRequestPath,
            $scope
        ));

        return new Client([
            'auth' => 'oauth',
            'base_uri' => $host,
            'handler' => $handler,
            'timeout' => $timeout,
        ]);
    }

    private function createOAuthMiddleware(
        string $clientId,
        string $clientSecret,
        string $tokenRequestHost,
        string $tokenRequestPath,
        ?string $scope = null
    ): callable {
        $oAuthClient = $this->createAuthenticatingClient($tokenRequestHost, $tokenRequestPath);

        $oAuthClientConfig = [
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'scope' => $scope,
        ];

        $grantType = new ClientCredentials($oAuthClient, $oAuthClientConfig);

        $middleware = new OAuth2Middleware($grantType);
        $middleware->setTokenPersistence($this->tokenPersistence);

        return $middleware;
    }

    private function createAuthenticatingClient(string $tokenRequestHost, string $tokenRequestPath): ClientInterface
    {
        return new Client([
            'base_uri' => sprintf('%s%s', $tokenRequestHost, $tokenRequestPath),
        ]);
    }
}
