<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\MessageHandler\Command;

use App\Domain\Message\AbstractTenantAwareMessage;
use App\MessageHandler\AbstractMessageHandler;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;
use Psr\Log\LoggerInterface;
use Throwable;

abstract readonly class AbstractCommandHandler extends AbstractMessageHandler
{

    public function __construct(
        private Connection $connection,
        LoggerInterface $logger
    ) {
        parent::__construct($logger);
    }

    // TODO: investigate how to add custom logger to messenger with built in doctrine transaction middleware instead of this solution

    /**
     * @throws Throwable
     * @throws Exception
     */
    public function __invoke($message): void
    {
        $logContext = [
            'message' => get_class($message),
            'handler' => get_class($this),
            'payload' => serialize($message),
        ];

        $messagePrefix = '';
        if ($message instanceof AbstractTenantAwareMessage) {
            $messagePrefix = sprintf('[T:%s] ', $message->getTenantId());
        }

        $this->logger->debug(sprintf('%sHandling message', $messagePrefix), $logContext);

        $this->connection->beginTransaction();

        try {
            $this->handleMessage($message);
            $this->connection->commit();

            $this->logger->debug(sprintf('%sDone handling message', $messagePrefix), $logContext);
        } catch (Throwable $exception) {
            $this->connection->rollBack();

            $this->logger->debug(
                sprintf('%sMessage handling failed, rolling back database modifications', $messagePrefix),
                $logContext
            );

            throw $exception;
        }
    }

    abstract protected function handleMessage($message): void;
}
