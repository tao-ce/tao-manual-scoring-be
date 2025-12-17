<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Model\TaskScore;

use App\Model\OutcomeDeclaration\OutcomeDeclaration;
use JsonSerializable;

class TaskScore implements JsonSerializable
{
    private ?int $value = null;

    public function __construct(
        private readonly string $id,
        private readonly OutcomeDeclaration $outcomeDeclaration
    ) { }

    public function getId(): string
    {
        return $this->id;
    }
    public function getValue(): ?int
    {
        return $this->value;
    }

    public function setValue(?int $value): self
    {
        $this->value = $value;

        return $this;
    }

    public function hasValue(): bool
    {
        return null !== $this->value;
    }

    public function getOutcomeDeclaration(): OutcomeDeclaration
    {
        return $this->outcomeDeclaration;
    }

    public function getOutcomeDeclarationId(): string
    {
        return $this->getOutcomeDeclaration()->getQtiIdentifier();
    }

    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'value' => $this->value,
            'outcomeDeclaration' => $this->outcomeDeclaration->jsonSerialize(),
        ];
    }
}
