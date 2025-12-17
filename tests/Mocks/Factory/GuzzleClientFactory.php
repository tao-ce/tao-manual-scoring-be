<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Mocks\Factory;

use App\Factory\GuzzleClientFactory as BaseGuzzleClientFactory;
use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;

class GuzzleClientFactory extends BaseGuzzleClientFactory
{
    private array $history = [];

    public function create(
        string $host,
        string $clientId,
        string $clientSecret,
        string $tokenRequestHost,
        string $tokenRequestPath,
        string $scope = null,
        int $timeout = null
    ): ClientInterface {
        $mock = new MockHandler([
            new Response(202, ['Content-Length' => 0]),
        ]);
        $handlerStack = HandlerStack::create($mock);
        $handlerStack->push(Middleware::history($this->history));

        return new Client(['handler' => $handlerStack]);
    }

    public function getHistory(): array
    {
        return $this->history;
    }
}
