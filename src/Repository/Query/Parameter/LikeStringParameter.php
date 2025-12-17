<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Repository\Query\Parameter;

final class LikeStringParameter extends AbstractParameter
{
    public function getDQL(): string
    {
        return sprintf('%s LIKE :%s', $this->getColumnName(), $this->getPlaceholder());
    }

    public function getValue(): string
    {
        return '%'.$this->value.'%';
    }

    public function setValue(mixed $value): void
    {
        $this->value = (string) $value;
    }
}
