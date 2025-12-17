<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Repository\Query\Exception;

use Exception;

class QueryCriteriaException extends Exception
{
    public static function onNotAuthenticated(): self
    {
        return new self('Not authenticated');
    }

    public static function onParameterIsNotAllowed(string $name): self
    {
        return new self(sprintf('"%s" is not in the list of allowed parameters', $name));
    }

    public static function onInvalidParameterValue(string $name, string $explanation): self
    {
        return new self(sprintf('Invalid value for parameter "%s": %s', $name, $explanation));
    }
}
