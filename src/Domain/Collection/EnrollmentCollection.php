<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Collection;

use App\Collection\StrictCollection;
use App\Domain\Entity\Enrollment;
use App\Domain\Entity\ScoringProject;
use App\Domain\Entity\User;
use App\Domain\Exception\EnrollmentNotFoundException;
use App\Domain\ValueObject\EnrollmentRole;
use App\Domain\ValueObject\Id\EnrollmentId;
use App\Domain\ValueObject\Id\UserId;

class EnrollmentCollection extends StrictCollection
{
    public function __construct(array $elements = [])
    {
        parent::__construct(Enrollment::class, $elements);
    }

    /**
     * @return UserId[]
     */
    public function getUserIdentifiers(): array
    {
        return array_map(
            static function (Enrollment $enrollment): UserId {
                return $enrollment->getUser()->getId();
            },
            $this->toArray()
        );
    }

    public function hasUserById(UserId $userId): bool
    {
        return $this->exists(static function (int $key, Enrollment $enrollment) use ($userId): bool {
            return $userId->isEqual($enrollment->getUser()->getId());
        });
    }

    public function doesIncludeEnrollmentWithIdentifier(EnrollmentId $enrollmentId): bool
    {
        foreach ($this->toArray() as $enrollment) {
            if ($enrollmentId->isEqual($enrollment->getId())) {
                return true;
            }
        }

        return false;
    }

    public function hasUserWithRole(User $user, EnrollmentRole $role): bool
    {
        return $this->exists(static function (int $key, Enrollment $enrollment) use ($user, $role): bool {
            return $enrollment->getUser()->getId()->isEqual($user->getId()) && $enrollment->getRole()->equalsTo($role);
        });
    }

    public function getEnrollment(User $user, EnrollmentRole $enrollmentRole, ?string $assignmentCriterion): Enrollment
    {
        $enrollment = $this
            ->filter(static function (Enrollment $enrollment) use ($user, $enrollmentRole, $assignmentCriterion): bool {
                return $enrollment->getUser()->isEqualTo($user)
                    && $enrollment->getRole()->equalsTo($enrollmentRole)
                    && null === $enrollment->getAssignmentCriterion();
            })
            ->first();

        if (false === $enrollment) {
            throw EnrollmentNotFoundException::fromCollection($user, $enrollmentRole, $assignmentCriterion);
        }

        return $enrollment;
    }

    /**
     * @return string[]
     */
    public function getEnrollmentIds(): array
    {
        return array_map(
            static function (Enrollment $enrollment): string {
                return $enrollment->getId()->asString();
            },
            $this->getValues()
        );
    }

    public function getFirstUser(): User
    {
        if ($this->isEmpty()) {
            throw EnrollmentNotFoundException::unableToGetFirstUser();
        }

        return $this->first()->getUser();
    }

    public function getEnrollmentByScoringProject(ScoringProject $scoringProject): Enrollment
    {
        /** @var Enrollment $enrollment */
        foreach ($this->getValues() as $enrollment) {
            if ($scoringProject === $enrollment->getScoringProject()) {
                return $enrollment;
            }
        }

        throw EnrollmentNotFoundException::unableToGetEnrollmentByScoringProject($scoringProject);
    }
}
