<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\Exception\EntityIdIsNotSetException;
use App\Domain\ValueObject\Id\EntityId;

abstract class AbstractEntity implements EntityInterface
{
    protected string|null|EntityId $id = null;

    protected function validateId(): void
    {
        if (null === $this->id) {
            throw new EntityIdIsNotSetException(
                sprintf('Id is not set for %s', static::class)
            );
        }
    }

    protected function sanitizeId(string $className)
    {
        $this->validateId();
        if (is_string($this->id)) {
            $this->id = new $className($this->id);
        }

        return $this->id;
    }
}
