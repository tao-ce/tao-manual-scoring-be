<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Fixtures\ScoringProject;

use App\Domain\Entity\ScoringProject;
use App\Tests\Fixtures\Fixture;
use App\Tests\Traits\FixtureReferenceResolverTrait;
use Carbon\Carbon;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * Creates 5 Scoring Projects - 4 for Tenant 1, and 1 for Tenant 2.
 *
 * Tenant 1:
 *  - 4 Deliveries in all possible variants (scoringStrategy & assignmentStrategy combinations)
 *
 * Tenant 2:
 *  - 1 Delivery
 *
 * Common values:
 *  - title = "title-*" (where  * is a Scoring Project reference)
 */
class ScoringProjectsFixture extends Fixture
{
    use FixtureReferenceResolverTrait;

    // Tenant 1

    // Scoring strategy: single; Assignment strategy: item-based
    public const T1_SCORING_PROJECT_1_REF = 't1-scoringProject-1'; // This SP will have 2 Deliveries.
    // Scoring strategy: single; Assignment strategy: tt-based
    public const T1_SCORING_PROJECT_2_REF = 't1-scoringProject-2';
    // Scoring strategy: read_behind; Assignment strategy: item-based
    public const T1_SCORING_PROJECT_3_REF = 't1-scoringProject-3';
    // Scoring strategy: read_behind; Assignment strategy: tt-based
    public const T1_SCORING_PROJECT_4_REF = 't1-scoringProject-4';
    // Scoring strategy: single; Assignment strategy: item-based
    public const T1_SCORING_PROJECT_5_REF = 't1-scoringProject-5';
    
    // Scoring strategy: single; Assignment strategy: item-based
    public const T1_SCORING_PROJECT_6_REF = 't1-scoringProject-6'; // This SP will have 1 Deliveries.

    // Tenant 2

    // Scoring strategy: single; Assignment strategy: item-based
    public const T2_SCORING_PROJECT_1_REF = 't2-scoringProject-1'; // Scoring and assignment strategies are required but are not subject of any tests in this case.

    private const SCORING_STRATEGY_SINGLE = 'single';
    private const SCORING_STRATEGY_READ_BEHIND = 'read_behind';
    private const SCORING_STRATEGY_DOUBLE_BLIND = 'double_blind';

    /**
     * @throws \ReflectionException
     */
    public function load(ObjectManager $manager): void
    {
        /**
         * @var string $scoringProjectReference
         */
        foreach ($this->getScoringProjectConfigurations() as $scoringProjectReference => $data) {
            [$tenantReference, $scoringStrategy, $assignmentStrategy, $startDate, $endDate] = $data;

            $tenant = $tenantReference;

            $scoringProject = new ScoringProject(
                self::getTitleFromReference($scoringProjectReference),
                $scoringStrategy,
                $assignmentStrategy,
                $tenant
            );

            $this->setId($scoringProject, $scoringProjectReference);

            $scoringProject->setStartDate($startDate);
            $scoringProject->setEndDate($endDate);

            if (self::SCORING_STRATEGY_READ_BEHIND === $scoringStrategy) {
                $scoringProject->setScoringStrategyConfig(['samplingRatio' => 20]);
            }

            $manager->persist($scoringProject);
            $this->setReference($scoringProjectReference, $scoringProject);
        }

        $manager->flush();
    }

    public static function getTitleFromReference(string $reference): string
    {
        return sprintf('title-%s', $reference);
    }

    private function getScoringProjectConfigurations(): array
    {
        return [
            // Tenant 1
            self::T1_SCORING_PROJECT_1_REF => [
                'tenant-1',
                self::SCORING_STRATEGY_SINGLE,
                ScoringProject::ASSIGNMENT_STRATEGY_ITEM_CATEGORY_BASED,
                Carbon::now()->subMonth(),
                null,
            ],
            self::T1_SCORING_PROJECT_2_REF => [
                'tenant-1',
                self::SCORING_STRATEGY_SINGLE,
                ScoringProject::ASSIGNMENT_STRATEGY_TEST_TAKER_GROUP_BASED,
                null,
                Carbon::now()->addMonth(),
            ],
            self::T1_SCORING_PROJECT_3_REF => [
                'tenant-1',
                self::SCORING_STRATEGY_READ_BEHIND,
                ScoringProject::ASSIGNMENT_STRATEGY_ITEM_CATEGORY_BASED,
                Carbon::now()->subYear(),
                Carbon::now()->addYear(),
            ],
            self::T1_SCORING_PROJECT_4_REF => [
                'tenant-1',
                self::SCORING_STRATEGY_READ_BEHIND,
                ScoringProject::ASSIGNMENT_STRATEGY_TEST_TAKER_GROUP_BASED,
                null,
                null,
            ],
            self::T1_SCORING_PROJECT_5_REF => [
                'tenant-1',
                self::SCORING_STRATEGY_SINGLE,
                ScoringProject::ASSIGNMENT_STRATEGY_ITEM_CATEGORY_BASED,
                Carbon::now()->subMonth(),
                null,
            ],
            self::T1_SCORING_PROJECT_6_REF => [
                'tenant-1',
                self::SCORING_STRATEGY_SINGLE,
                ScoringProject::ASSIGNMENT_STRATEGY_ITEM_CATEGORY_BASED,
                Carbon::now()->subMonth(),
                null,
            ],
            // Tenant 2
            self::T2_SCORING_PROJECT_1_REF => [
                'tenant-2',
                self::SCORING_STRATEGY_SINGLE,
                ScoringProject::ASSIGNMENT_STRATEGY_ITEM_CATEGORY_BASED,
                null,
                null,
            ],
        ];
    }
}
