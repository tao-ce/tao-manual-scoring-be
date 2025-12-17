<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Repository\Query\Parameter;

final class ArrayParameter extends AbstractParameter
{
    private const MULTIPLE_VALUES_DELIMITER = ',';

    public function getDQL(): string
    {
        return sprintf('%s IN (:%s)', $this->getColumnName(), $this->getPlaceholder());
    }

    public function setValue(mixed $value): void
    {
        $valueFiltered = array_filter(
            explode(self::MULTIPLE_VALUES_DELIMITER, (string) $value),
            static function ($valueString) {
                return is_string($valueString) && !empty(trim($valueString));
            }
        );

        $valueWithoutBlanks = array_map(
            static function ($valueString) {
                return trim($valueString);
            },
            $valueFiltered
        );

        $this->value = array_values($valueWithoutBlanks);
    }
}
