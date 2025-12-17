<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Repository\Query\Parameter;

use InvalidArgumentException;

final class BooleanParameter extends AbstractParameter
{
    private const VALUE_BOOLEAN_TRUE = 'true';
    private const VALUE_BOOLEAN_FALSE = 'false';

    public function getDQL(): string
    {
        return sprintf('%s = :%s', $this->getColumnName(), $this->getPlaceholder());
    }

    public function setValue(mixed $value): void
    {
        $booleanValue = strtolower((string) $value);

        if (self::VALUE_BOOLEAN_TRUE === $booleanValue) {
            $this->value = true;
            return;
        }

        if (self::VALUE_BOOLEAN_FALSE === $booleanValue) {
            $this->value = false;
            return;
        }

        throw new InvalidArgumentException(
            sprintf(
                'Boolean parameter value allowed to be either "%s" or "%s" only',
                self::VALUE_BOOLEAN_TRUE,
                self::VALUE_BOOLEAN_FALSE
            )
        );
    }
}
