<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Collection;

use App\Collection\StrictCollection;
use App\Domain\Entity\TestAttempt;
use App\Domain\ValueObject\Id\TestAttemptId;

class TestAttemptCollection extends StrictCollection
{
    public function __construct(iterable $elements = [])
    {
        parent::__construct(TestAttempt::class, $elements);
    }

    /**
     * @return TestAttemptId[]
     */
    public function getTestAttemptIds(): array
    {
        return array_map(
            static function (TestAttempt $testAttempt): TestAttemptId {
                return $testAttempt->getId();
            },
            $this->toArray()
        );
    }

    /**
     * @return string[]
     */
    public function getTestTakerIds(): array
    {
        return array_map(
            static function (TestAttempt $testAttempt): string {
                return $testAttempt->getTestTakerId();
            },
            $this->toArray()
        );
    }

    public function hasTaskAreBookmarked(): bool
    {
        return 0 !== $this->filter(
            static function (TestAttempt $testAttempt): bool {
                return $testAttempt->getTasks()->hasIsBookmarked();
            }
        )->count();
    }

    public function hasTaskAreUnscored(): bool
    {
        return 0 !== $this->filter(
            static function (TestAttempt $testAttempt): bool {
                return $testAttempt->getTasks()->hasUnscored();
            }
        )->count();
    }
}
