<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Validator\DeliveryExecutionScoring;

use App\Validator\AbstractRequestValidator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Constraints\Collection;
use Symfony\Component\Validator\Constraints\Count;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\Optional;
use Symfony\Component\Validator\Constraints\Required;
use Symfony\Component\Validator\Constraints\Type;

class PostDeliveryExecutionScoringRequestValidator extends AbstractRequestValidator
{
    private const PARAM_DELIVERY_EXECUTION_ID = 'deliveryExecutionId';
    private const PARAM_SUSPICIOUS = 'suspicious';
    private const PARAM_NOTE = 'note';
    private const PARAM_SUSPICIOUS_NOTE = 'suspiciousNote';
    private const PARAM_NOT_ENOUGH_BASIS_FOR_ASSESSMENT = 'notEnoughBasisForAssessment';
    private const PARAM_NOT_ENOUGH_BASIS_FOR_ASSESSMENT_NOTE = 'notEnoughBasisForAssessmentNote';

    public function getDeliveryExecutionId(Request $request): ?string
    {
        return $this->getValidatedRequestParameter($request, self::PARAM_DELIVERY_EXECUTION_ID);
    }
    public function getNote(Request $request): ?string
    {
        return $this->getValidatedRequestParameter($request, self::PARAM_NOTE);
    }

    public function getSuspiciousNote(Request $request): ?string
    {
        return $this->getValidatedRequestParameter($request, self::PARAM_SUSPICIOUS_NOTE);
    }

    public function getSuspicious(Request $request): ?bool
    {
        return $this->getValidatedRequestParameter($request, self::PARAM_SUSPICIOUS, false);
    }

    public function getNotEnoughBasisForAssessment(Request $request): ?bool
    {
        return $this->getValidatedRequestParameter($request, self::PARAM_NOT_ENOUGH_BASIS_FOR_ASSESSMENT, false);
    }

    public function getNotEnoughBasisForAssessmentNote(Request $request): ?string
    {
        return $this->getValidatedRequestParameter($request, self::PARAM_NOT_ENOUGH_BASIS_FOR_ASSESSMENT_NOTE);
    }

    protected function getRequestData(Request $request): array
    {
        return $this->extractRequestJsonContent($request);
    }

    protected function getRequestValidationConstraint(): array
    {
        return [
            new Count(['min' => 2]),
            new Collection([
                self::PARAM_DELIVERY_EXECUTION_ID => new Required([
                    new Type('string'),
                    new Length(['max' => 255]),
                ]),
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
            ]),
        ];
    }
}
