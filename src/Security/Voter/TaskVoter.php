<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Security\Voter;

use App\Domain\Entity\Task;
use App\Domain\Entity\User;
use LogicException;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class TaskVoter extends Voter
{
    public const CAN_UPDATE_OUTCOME_DECLARATIONS = 'UPDATE_OUTCOME_DECLARATIONS';

    protected function supports(string $attribute, $subject): bool
    {
        return $this->isAttributeSupported($attribute) && $this->isSubjectSupported($subject);
    }

    private function isAttributeSupported(string $attribute): bool
    {
        return $attribute === self::CAN_UPDATE_OUTCOME_DECLARATIONS;
    }

    private function isSubjectSupported($subject): bool
    {
        return ($subject instanceof Task);
    }

    protected function voteOnAttribute(
        string $attribute,
        $subject,
        TokenInterface $token
    ): bool {
        $user = $token->getUser();

        if (!$user instanceof User) {
            // the user must be logged in; if not, deny access
            return false;
        }

        if ((self::CAN_UPDATE_OUTCOME_DECLARATIONS === $attribute) && ($subject instanceof Task)) {
            return $this->canUpdateWithValues($subject, $user);
        }

        throw new LogicException(
            sprintf('Attribute %s is not handled in %s', $attribute, __CLASS__)
        );
    }

    private function canUpdateWithValues(Task $task, User $user): bool
    {
        return $task->getUserId() && $task->getUserId() === $user->getUsername();
    }
}
