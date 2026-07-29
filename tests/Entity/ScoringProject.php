<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Entity;

/**
 * Test double for the legacy ScoringProject entity (removed from application).
 * Used by fixtures and test helpers to satisfy references in integration tests.
 */
class ScoringProject
{
    public const ASSIGNMENT_STRATEGY_ITEM_CATEGORY_BASED = 'item_category_based';
    public const ASSIGNMENT_STRATEGY_TEST_TAKER_GROUP_BASED = 'test_taker_group_based';

    public ?string $id = null;

    private string $title;
    private string $scoringStrategy;
    private string $assignmentStrategy;
    private string $tenant;
    private ?\DateTimeInterface $startDate = null;
    private ?\DateTimeInterface $endDate = null;
    /** @var array<string, mixed> */
    private array $scoringStrategyConfig = [];

    public function __construct(
        string $title,
        string $scoringStrategy,
        string $assignmentStrategy,
        string $tenant
    ) {
        $this->title = $title;
        $this->scoringStrategy = $scoringStrategy;
        $this->assignmentStrategy = $assignmentStrategy;
        $this->tenant = $tenant;
    }

    public function setStartDate(?\DateTimeInterface $startDate): void
    {
        $this->startDate = $startDate;
    }

    public function setEndDate(?\DateTimeInterface $endDate): void
    {
        $this->endDate = $endDate;
    }

    /**
     * @param array<string, mixed> $config
     */
    public function setScoringStrategyConfig(array $config): void
    {
        $this->scoringStrategyConfig = $config;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getScoringStrategy(): string
    {
        return $this->scoringStrategy;
    }

    public function getAssignmentStrategy(): string
    {
        return $this->assignmentStrategy;
    }

    public function getTenant(): string
    {
        return $this->tenant;
    }

    public function getStartDate(): ?\DateTimeInterface
    {
        return $this->startDate;
    }

    public function getEndDate(): ?\DateTimeInterface
    {
        return $this->endDate;
    }

    /**
     * @return array<string, mixed>
     */
    public function getScoringStrategyConfig(): array
    {
        return $this->scoringStrategyConfig;
    }
}
