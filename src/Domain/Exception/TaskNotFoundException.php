<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Exception;

use App\Domain\Entity\Item;
use App\Domain\Entity\User;
use App\Domain\ValueObject\Id\SessionTokenId;
use App\Domain\ValueObject\Id\TaskId;
use App\Domain\ValueObject\TaskType;
use DomainException;

class TaskNotFoundException extends DomainException
{
    public static function fromFindById(TaskId $taskId, string $tenantId): self
    {
        return new self(sprintf('Task with ID "%s" does not exist at tenant "%s"', $taskId, $tenantId));
    }

    public static function fromFindTaskAssignedToUser(TaskId $taskId, User $user): self
    {
        return new self(
            sprintf(
                'Task with ID `%s` assigned to user `%s` does not exist',
                $taskId->asString(),
                $user->getUsername()
            )
        );
    }

    public static function fromFindFirstUnscoredTaskForSessionId(SessionTokenId $sessionTokenId): self
    {
        return new self(
            sprintf(
                'Unable to find any unscored task for Session ID `%s`',
                $sessionTokenId->asString()
            )
        );
    }

    public static function fromFindCurrentByItemAndTaskType(Item $item, TaskType $taskType, string $taoDeliveryExecutionId): self
    {
        return new self(
            sprintf(
                'Unable to find current `%s` Task for Item `%s` (%s) for deliveryExecutionId %s',
                $taskType->asString(),
                $item->getQtiIdentifier(),
                $item->getId()->asString(),
                $taoDeliveryExecutionId
            )
        );
    }
}
