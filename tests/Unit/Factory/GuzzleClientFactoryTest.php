<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Factory;

use App\Factory\GuzzleClientFactory;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Uri;
use kamermans\OAuth2\Persistence\TokenPersistenceInterface;
use OAT\Library\CorrelationIds\Registry\CorrelationIdsRegistryInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class GuzzleClientFactoryTest extends TestCase
{
    private GuzzleClientFactory $subject;

    protected function setUp(): void
    {
        $this->subject = new GuzzleClientFactory(
            $this->createMock(TokenPersistenceInterface::class),
            $this->createMock(CorrelationIdsRegistryInterface::class),
        );
    }

    public function testCreate(): void
    {
        $client = $this->subject->create(
            'https://example.com',
            'clientId',
            'clientSecret',
            'https://tokenRequestHost.com',
            'tokenRequestPath',
            'foo:bar',
            123
        );

        $config = $client->getConfig();

        $this->assertArrayHasKey('timeout', $config);
        $this->assertSame(123, $config['timeout']);

        $this->assertArrayHasKey('base_uri', $config);
        /** @var Uri $baseUri */
        $baseUri = $config['base_uri'];
        $this->assertSame('https', $baseUri->getScheme());
        $this->assertSame('example.com', $baseUri->getHost());

        $this->assertArrayHasKey('handler', $config);
        /** @var HandlerStack $handler */
        $handler = $config['handler'];
        $this->assertTrue($handler->hasHandler());
    }
}
