<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Collection;

use App\Domain\Exception\CollectionException;
use Doctrine\Common\Collections\ArrayCollection;

class StrictCollection extends ArrayCollection
{
    private string $class;

    /** @throws CollectionException */
    public function __construct(string $class, iterable $elements = [])
    {
        $this->class = $class;

        foreach ($elements as $element) {
            $this->ensureElementIsSupported($element);
        }

        parent::__construct($elements);
    }

    /** @throws CollectionException */
    public function offsetSet($offset, $value): void
    {
        $this->ensureElementIsSupported($value);
        parent::offsetSet($offset, $value);
    }

    /** @throws CollectionException */
    public function set($key, $value): void
    {
        $this->ensureElementIsSupported($value);
        parent::set($key, $value);
    }

    /** @throws CollectionException */
    public function add($element): void
    {
        $this->ensureElementIsSupported($element);

        parent::add($element);
    }

    /** @throws CollectionException */
    private function ensureElementIsSupported($element): void
    {
        if (!$element instanceof $this->class) {
            throw CollectionException::wrongType($this->class, $element);
        }
    }
}
