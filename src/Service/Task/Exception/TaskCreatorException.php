<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\Task\Exception;

use App\Domain\Entity\ItemAttempt;
use App\Domain\Entity\Task;
use InvalidArgumentException;

class TaskCreatorException extends InvalidArgumentException
{
    public static function fromTaskIsNotCancelled(Task $task): self
    {
        return new self(
            sprintf(
                'Task %s is not cancelled, cant create new Task form it',
                $task->getId()->asString()
            )
        );
    }

    public static function fromCurrentItemAttemptNotFound(ItemAttempt $itemAttempt): self
    {
        return new self(
            sprintf(
                'Current Item attempt not found for Item ID %s of DeliveryExecution ID %s',
                $itemAttempt->getItem()->getId()->asString(),
                $itemAttempt->getTaoDeliveryExecutionId()
            )
        );
    }
}
