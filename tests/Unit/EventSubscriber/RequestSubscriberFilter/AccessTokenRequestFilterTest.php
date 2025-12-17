<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\EventSubscriber\RequestSubscriberFilter;

use App\EventSubscriber\RequestSubscriberFilter\AccessTokenRequestFilter;
use PHPUnit\Framework\TestCase;

class AccessTokenRequestFilterTest extends TestCase
{
    private AccessTokenRequestFilter $filter;

    protected function setUp(): void
    {
        $this->filter = new AccessTokenRequestFilter();
    }

    public function testCorrectEndpoint(): void
    {
        self::assertTrue($this->filter->isSatisfiedBy('/access_token'));
    }

    public function testIncorrectEndpoint(): void
    {
        self::assertFalse($this->filter->isSatisfiedBy('/access_token_whatever'));
    }

    public function testReplacePassword(): void
    {
        $content = $this->filter->processRequest(
            'grant_type=client_credentials&client_id=scoring-service&client_secret=scoring-service-secret&scope=response:post'
        );

        self::assertSame(
            'grant_type=client_credentials&client_id=scoring-service&client_secret=~hidden~&scope=response%3Apost',
            $content
        );
    }

    public function testReplaceToken(): void
    {
        $content = $this->filter->processResponse('{"token_type":"Bearer","expires_in":600,"access_token":"token"}');

        self::assertSame('{"token_type":"Bearer","expires_in":600,"access_token":"~hidden~"}', $content);
    }
}
