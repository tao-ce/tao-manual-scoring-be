<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Collection;

use JsonSerializable;

abstract class SerializableCollection extends StrictCollection implements JsonSerializable
{
    public function __construct(iterable $elements = []) {

        parent::__construct($this->getSupportedElement(), $elements);
    }
    abstract protected function jsonDeserializeElement(array $element);
    abstract protected function getSupportedElement(): string;
    public function jsonSerialize(): mixed
    {
        $array = [];

        /** @var JsonSerializable $element */
        foreach ($this->toArray() as $element) {
            $array[] = $element->jsonSerialize();
        }

        return $array;
    }

    public static function jsonDeserialize(string $json): self
    {
        $jsonArray = json_decode($json, flags: JSON_OBJECT_AS_ARRAY);
        $collection = new static();

        foreach ($jsonArray as $element) {
            $collection->add($collection->jsonDeserializeElement($element));
        }

        return $collection;
    }

}
