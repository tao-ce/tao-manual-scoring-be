<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Validator\DeliveryExecutionScoring;

use App\Domain\Entity\Task;
use App\Validator\AbstractRequestValidator;
use App\Validator\Task\UpdateTaskOutcomeDeclarationValidator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Constraints\All;
use Symfony\Component\Validator\Constraints\Collection;
use Symfony\Component\Validator\Constraints\Count;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Optional;
use Symfony\Component\Validator\Constraints\Type;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class UpdateDeliveryExecutionScoringRequestValidator extends AbstractRequestValidator
{
    private const PARAM_SUSPICIOUS = 'suspicious';
    private const PARAM_NOTE = 'note';
    private const PARAM_SUSPICIOUS_NOTE = 'suspiciousNote';
    private const PARAM_NOT_ENOUGH_BASIS_FOR_ASSESSMENT = 'notEnoughBasisForAssessment';
    private const PARAM_NOT_ENOUGH_BASIS_FOR_ASSESSMENT_NOTE = 'notEnoughBasisForAssessmentNote';
    private const PARAM_APPEAL = 'appeal';

    public function getNote(Request $request, ?string $default): ?string
    {
        return $this->getValidatedRequestParameter($request, self::PARAM_NOTE, $default);
    }

    public function getSuspiciousNote(Request $request, ?string $default): ?string
    {
        return $this->getValidatedRequestParameter($request, self::PARAM_SUSPICIOUS_NOTE, $default);
    }

    public function getSuspicious(Request $request, ?bool $default): ?bool
    {
        return $this->getValidatedRequestParameter($request, self::PARAM_SUSPICIOUS, $default);
    }

    public function getNotEnoughBasisForAssessment(Request $request, ?bool $default): ?bool
    {
        return $this->getValidatedRequestParameter($request, self::PARAM_NOT_ENOUGH_BASIS_FOR_ASSESSMENT, $default);
    }

    public function getNotEnoughBasisForAssessmentNote(Request $request, ?string $default): ?string
    {
        return $this->getValidatedRequestParameter($request, self::PARAM_NOT_ENOUGH_BASIS_FOR_ASSESSMENT_NOTE, $default);
    }

    public function getAppeal(Request $request, ?bool $default): ?bool
    {
        return $this->getValidatedRequestParameter($request, self::PARAM_APPEAL, $default);
    }

    protected function getRequestData(Request $request): array
    {
        return $this->extractRequestJsonContent($request);
    }

    protected function getRequestValidationConstraint(): array
    {
        return [
            new Count(['min' => 1]),
            new Collection([
                self::PARAM_NOTE => new Optional([
                    new Type('string'),
                    new Length(['max' => 500]),
                ]),
                self::PARAM_SUSPICIOUS_NOTE => new Optional([
                    new Type('string'),
                    new Length(['max' => 500]),
                ]),
                self::PARAM_SUSPICIOUS => new Optional([
                    new Type('bool'),
                ]),
                self::PARAM_NOT_ENOUGH_BASIS_FOR_ASSESSMENT => new Optional([
                    new Type('bool'),
                ]),
                self::PARAM_NOT_ENOUGH_BASIS_FOR_ASSESSMENT_NOTE => new Optional([
                    new Type('string'),
                    new Length(['max' => 500]),
                ]),
                self::PARAM_APPEAL => new Optional([
                    new Type('bool'),
                ]),
            ]),
        ];
    }
}
