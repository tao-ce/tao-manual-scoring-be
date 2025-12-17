<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\ValueObject;

use App\Domain\Exception\TaskTypeException;

final class TaskType
{
    public const TYPE_SCORING = 'scoring';
    public const TYPE_REVIEW = 'review';

    public const ROLE_SCORER = 'scorer';
    public const ROLE_REVIEWER = 'reviewer';

    private string $type;

    private function __construct(string $type)
    {
        if ('' === $type) {
            throw TaskTypeException::empty();
        }

        if (!in_array($type, self::getAvailableTypes(), true)) {
            throw TaskTypeException::invalid($type);
        }

        $this->type = $type;
    }

    public static function getAvailableTypes(): array
    {
        return [
            self::TYPE_SCORING,
            self::TYPE_REVIEW,
        ];
    }

    public static function getTaskTypeToRoleMap(): array
    {
        return [
            self::TYPE_SCORING => self::ROLE_SCORER,
            self::TYPE_REVIEW => self::ROLE_REVIEWER,
        ];
    }

    public static function scoring(): self
    {
        return self::fromString(self::TYPE_SCORING);
    }

    public static function review(): self
    {
        return self::fromString(self::TYPE_REVIEW);
    }

    public static function fromString(string $role): self
    {
        return new self($role);
    }

    public function asString(): string
    {
        return $this->type;
    }

    public function equalsTo(self $other): bool
    {
        return $this->type === $other->type;
    }

    public function toRole(): string
    {
        return $this->getTaskTypeToRoleMap()[$this->type];
    }
}
