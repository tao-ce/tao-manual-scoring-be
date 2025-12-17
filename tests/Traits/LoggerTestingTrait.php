<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Traits;

use Monolog\Handler\TestHandler;
use Monolog\Logger;
use Psr\Log\LoggerInterface;

/**
 * @method assertTrue($condition, $message = '')
 */
trait LoggerTestingTrait
{
    /** @var TestHandler */
    private $testLogHandler;

    protected function setUp(): void
    {
        $this->setUpTestLogHandler();
    }

    /**
     * Injects test log handler into monolog's log handlers list
     */
    protected function setUpTestLogHandler(): void
    {
        $logger = static::getContainer()->get(LoggerInterface::class);
        $this->testLogHandler = new TestHandler();
        /** @var Logger $logger */
        $logger->pushHandler($this->testLogHandler);
    }

    /**
     * Returns a list of log records from injected log handler
     */
    protected function getLogRecords(): array
    {
        return $this->testLogHandler->getRecords();
    }

    /**
     * Ensures if log list contains particular record of particular log level
     */
    protected function assertHasLogRecord(array $record, int $level): void
    {
        $this->assertTrue(
            $this->testLogHandler->hasRecord($record, $level),
            sprintf(
                'Failed asserting that Logger contains record: [%s] %s',
                Logger::getLevelName($level),
                json_encode($record)
            )
        );
    }

    /**
     * Ensures that log list contains some record which contains particular substring
     */
    protected function assertHasLogRecordWithMessage(string $message, int $level): void
    {
        $this->assertTrue(
            $this->testLogHandler->hasRecordThatContains($message, $level),
            sprintf(
                'Failed asserting that Logger contains record: [%s] %s',
                Logger::getLevelName($level),
                $message
            )
        );
    }

    /**
     * Checks if there are any log records which can be passed via specified callback function
     */
    protected function assertHasRecordThatPasses(callable $callable, int $level): void
    {
        $this->assertTrue($this->testLogHandler->hasRecordThatPasses($callable, $level));
    }
}
