<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Model\OutcomeDeclaration;

use JsonSerializable;
readonly class OutcomeDeclaration implements JsonSerializable
{
    public function __construct(
        private string $id,
        private string $qtiIdentifier,
        private int $minimumValue,
        private int $maximumValue,
        private ?string $interpretation = null,
        private ?string $longInterpretation = null,
        private ?array $scoringScale = []
    ) { }

    public function getId(): string
    {
        return $this->id;
    }

    public function getQtiIdentifier(): string
    {
        return $this->qtiIdentifier;
    }

    public function getMinimumValue(): int
    {
        return $this->minimumValue;
    }

    public function getMaximumValue(): int
    {
        return $this->maximumValue;
    }

    public function getInterpretation(): ?string
    {
        return $this->interpretation;
    }

    public function getLongInterpretation(): ?string
    {
        return $this->longInterpretation;
    }

    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'qtiIdentifier' => $this->qtiIdentifier,
            'minimumValue' => $this->minimumValue,
            'maximumValue' => $this->maximumValue,
            'interpretation' => $this->interpretation,
            'longInterpretation' => $this->longInterpretation,
            'scoringScale' => $this->scoringScale
        ];
    }

    public function hasScoringScale(): bool
    {
        return !empty($this->scoringScale);
    }

    public function getScoringScale(): array
    {
        return $this->scoringScale;
    }

    public function getScoringScaleRange(): array
    {
        return array_keys($this->scoringScale['scale']);
    }

    public function getScoringScaleMap(): array
    {
        return $this->scoringScale['scale'];
    }
}
