<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Functional\Action\Health;

use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class HealthCheckEndpointTest extends WebTestCase
{
    private KernelBrowser $client;
    protected function setUp(): void
    {
        $this->client = self::createClient();
    }

    public function testHealthCheckEndpointAccessible(): void
    {
        $this->client->request('GET', '/health-check');

        self::assertResponseIsSuccessful();
    }

    public function testPingEndpointAccessible(): void
    {
        $this->client->request('GET', '/ping');

        self::assertResponseIsSuccessful();
    }
}
