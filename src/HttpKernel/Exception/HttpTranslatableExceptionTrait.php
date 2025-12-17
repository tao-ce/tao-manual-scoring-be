<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\HttpKernel\Exception;

trait HttpTranslatableExceptionTrait
{
    private ?string $translationKey = null;
    private array $translationParams = [];

    public function setTranslationKey(?string $translationKey): void
    {
        $this->translationKey = $translationKey;
    }

    public function setTranslationParams(array $translationParams): void
    {
        $this->translationParams = $translationParams;
    }

    public function getTranslationKey(): ?string
    {
        if ($this->translationKey === null) {
            return $this->getMessage();
        }

        return $this->translationKey;
    }

    public function getTranslationParams(): array
    {
        return $this->translationParams;
    }

    abstract public function getMessage(): string;
}
