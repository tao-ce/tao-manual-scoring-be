<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Message\Command;

use App\Domain\Message\Command\CreateLtiTasksCommand;
use App\Domain\ValueObject\Id\ItemAttemptId;
use App\Domain\ValueObject\Id\SessionTokenId;
use PHPUnit\Framework\TestCase;

class CreateTasksCommandTest extends TestCase
{
    public function testGetters(): void
    {
        $message = new CreateLtiTasksCommand(
            ($tenantId = 'tenantId'),
            ($sessionId = new SessionTokenId('sessionTokenId')),
            ($isReview = false)
        );

        $message->setItemAttemptIds(($itemAttemptIds = [new ItemAttemptId('321')]));

        self::assertSame($tenantId, $message->getTenantId());
        self::assertSame($sessionId, $message->getSessionId());
        self::assertSame($isReview, $message->isReview());
        self::assertSame($itemAttemptIds, $message->getItemAttemptIds());
    }
}
