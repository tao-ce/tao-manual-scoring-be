<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Validator\Task;

use App\Domain\ValueObject\TaskType;
use App\Validator\AbstractRequestValidator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Constraints\Choice;
use Symfony\Component\Validator\Constraints\Collection;
use Symfony\Component\Validator\Constraints\NotBlank;

class PostTaskRequestValidator extends AbstractRequestValidator
{
    private const PARAM_TASK_TYPE = 'taskType';
    private const PARAM_CURRENT_TASK = 'currentTask';


    public function getTaskType(Request $request): ?string
    {
        return $this->getValidatedRequestParameter($request, self::PARAM_TASK_TYPE);
    }

    protected function getRequestData(Request $request): array
    {
        return $this->extractRequestJsonContent($request);
    }

    protected function getRequestValidationConstraint(): Collection
    {
        return new Collection(
            [
                self::PARAM_TASK_TYPE => [
                    new NotBlank(),
                    new Choice(TaskType::getAvailableTypes()),
                ],
                self::PARAM_CURRENT_TASK => [
                    new NotBlank()
                ],
            ]
        );
    }
}
