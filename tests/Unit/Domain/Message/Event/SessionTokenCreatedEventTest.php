<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Message\Event;

use App\Domain\Message\Event\SessionTokenCreatedEvent;
use App\Domain\ValueObject\Id\SessionTokenId;
use PHPUnit\Framework\TestCase;

class SessionTokenCreatedEventTest extends TestCase
{
    public function testGetters(): void
    {
        $message = new SessionTokenCreatedEvent($sessionTokenId = new SessionTokenId('123'));

        self::assertSame($sessionTokenId, $message->getSessionTokenId());
    }
}
