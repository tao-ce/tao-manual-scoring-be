<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\EventSubscriber\RequestSubscriberFilter;

use App\EventSubscriber\RequestSubscriberFilter\ApiAccessTokenRequestFilter;
use PHPUnit\Framework\TestCase;

class ApiAccessTokenRequestFilterTest extends TestCase
{
    private ApiAccessTokenRequestFilter $filter;

    protected function setUp(): void
    {
        $this->filter = new ApiAccessTokenRequestFilter();
    }

    public function testCorrectEndpoint(): void
    {
        self::assertTrue($this->filter->isSatisfiedBy('/api/v1/auth/token/exchange'));
    }

    public function testIncorrectEndpoint(): void
    {
        self::assertFalse($this->filter->isSatisfiedBy('/api/v1/auth/token/whatever'));
    }

    public function testReplacePassword(): void
    {
        $content = $this->filter->processRequest('{"tenantId":"construct-1","username":"spm_1","password":"qazqaz","sessionToken":"token"}');

        self::assertSame('{"tenantId":"construct-1","username":"spm_1","password":"~hidden~","sessionToken":"~hidden~"}', $content);
    }

    public function testReplaceTokens(): void
    {
        $content = $this->filter->processResponse(' {"accessToken":"ACCESS_TOKEN","refreshToken":"REFRESH_TOKEN"}');

        self::assertSame('{"accessToken":"~hidden~","refreshToken":"~hidden~"}', $content);
    }
}
