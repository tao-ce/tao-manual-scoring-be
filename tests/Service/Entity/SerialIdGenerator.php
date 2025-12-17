<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Service\Entity;

class SerialIdGenerator implements IdGenerator
{
    /** @var int */
    private $id = 0;
    /** @var int */
    private $digitLength;
    /** @var string */
    private $prefix;

    public function __construct(int $digitLength = 0, $prefix = '')
    {
        $this->digitLength = $digitLength;
        $this->prefix = $prefix;
    }

    public function create(): string
    {
        $pattern = $this->digitLength === 0
            ? '%s%d'
            : sprintf('%%s%%0%sd', $this->digitLength);

        return sprintf($pattern, $this->prefix, ++$this->id);
    }
}
