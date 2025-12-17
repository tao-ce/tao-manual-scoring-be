<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Repository\Query\Parameter;

abstract class AbstractParameter
{
    public const CONDITION_AND = 'AND';
    public const CONDITION_OR = 'OR';

    protected mixed $value;

    private function __construct(
        private readonly string $columnName,
        private readonly string $condition
    ) {
    }

    public static function fromConditionAnd(string $alias, string $columnName): self
    {
        return new static(sprintf('%s.%s', $alias, $columnName), self::CONDITION_AND);
    }

    public static function fromConditionOr(string $alias, string $columnName): self
    {
        return new static(sprintf('%s.%s', $alias, $columnName), self::CONDITION_OR);
    }

    public static function fromValueWithConditionAnd(string $alias, string $columnName, $value): self
    {
        $parameter = static::fromConditionAnd($alias, $columnName);
        $parameter->setValue($value);

        return $parameter;
    }

    public static function fromValueWithConditionOr(string $alias, string $columnName, $value): self
    {
        $parameter = static::fromConditionOr($alias, $columnName);
        $parameter->setValue($value);

        return $parameter;
    }

    public function isConditionAnd(): bool
    {
        return self::CONDITION_AND === $this->condition;
    }

    public function isConditionOr(): bool
    {
        return self::CONDITION_OR === $this->condition;
    }

    public function getCondition(): string
    {
        return $this->condition;
    }

    public function getPlaceholder(): string
    {
        return str_replace('.', '_', $this->columnName);
    }

    public function getColumnName(): string
    {
        return $this->columnName;
    }

    abstract public function setValue(mixed $value): void;

    abstract public function getDQL(): string;

    public function getValue(): mixed
    {
        return $this->value;
    }

    public function isValueNull(): bool
    {
        return null === $this->value;
    }
}
