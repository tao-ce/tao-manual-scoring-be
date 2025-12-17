<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Model;

final class WorkProgress
{
    private int $unprocessed;
    private int $processed;
    private int $submitted;
    private int $bookmarked;

    public function __construct(int $unprocessed, int $processed, int $submitted, int $bookmarked)
    {
        $this->unprocessed = $unprocessed;
        $this->processed = $processed;
        $this->submitted = $submitted;
        $this->bookmarked = $bookmarked;
    }

    public function add(self ...$addends): self
    {
        $totalUnprocessed = $this->unprocessed;
        $totalProcessed = $this->processed;
        $totalSubmitted = $this->submitted;
        $totalBookmarked = $this->bookmarked;

        foreach ($addends as $addend) {
            $totalUnprocessed += $addend->unprocessed;
            $totalProcessed += $addend->processed;
            $totalSubmitted += $addend->submitted;
            $totalBookmarked += $addend->bookmarked;
        }

        return new self($totalUnprocessed, $totalProcessed, $totalSubmitted, $totalBookmarked);
    }

    public function toArray(): array
    {
        return [
            'numTasksUnscored' => $this->unprocessed,
            'numTasksScored' => $this->processed,
            'numTasksSubmitted' => $this->submitted,
            'numTasksBookmarked' => $this->bookmarked,
        ];
    }
}
