<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\ValueObject\Id;

use InvalidArgumentException;
use JsonSerializable;

abstract class EntityId implements JsonSerializable
{
    private string $id;

    public function __construct(string $id)
    {
        $this->validate($id);

        $this->id = $id;
    }

    public function asString(): string
    {
        return $this->id;
    }

    public function __toString(): string
    {
        return $this->asString();
    }

    public function isEqual(self $id): bool
    {
        return $id->id === $this->id;
    }

    public function jsonSerialize(): string
    {
        return $this->asString();
    }

    private function validate(string $id): void
    {
        if (empty($id)) {
            throw new InvalidArgumentException('Id cannot be empty');
        }
    }
}
