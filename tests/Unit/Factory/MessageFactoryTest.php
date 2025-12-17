<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Factory;

use App\Factory\MessageFactory;
use OAT\Library\CorrelationIdsMessenger\Stamp\CorrelationIdsStamp;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Messenger\Envelope;

class MessageFactoryTest extends TestCase
{
    /** @var MessageFactory */
    private $subject;

    protected function setUp(): void
    {
        $this->subject = new MessageFactory();
    }

    public function testCreate(): void
    {
        $envelope = $this->subject->create(
            ($message = new \stdClass()),
            ($parentCorrelationId = 'foo'),
            ($rootCorrelationId = 'bar')
        );
        /** @var CorrelationIdsStamp $stamp */
        $stamp = $envelope->last(CorrelationIdsStamp::class);

        $this->assertInstanceOf(Envelope::class, $envelope);
        $this->assertSame($message, $envelope->getMessage());
        $this->assertSame($parentCorrelationId, $stamp->getParentCorrelationId());
        $this->assertSame($rootCorrelationId, $stamp->getRootCorrelationId());
    }
}
