<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Validator\DeliveryExecutionScoring;

use App\Validator\DeliveryExecutionScoring\UpdateDeliveryExecutionScoringRequestValidator;
use App\Validator\Exception\RequestValidationException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Validation;

class UpdateDeliveryExecutionScoringRequestValidatorTest extends TestCase
{
    private UpdateDeliveryExecutionScoringRequestValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new UpdateDeliveryExecutionScoringRequestValidator(
            Validation::createValidator()
        );
    }

    public function testGetNote()
    {
        $request = new Request([], [], [], [], [], [], json_encode([
            'note' => 'Note'
        ]));

        $this->assertSame('Note', $this->validator->getNote($request, null));
    }

    public function testGetSuspiciousNote()
    {
        $request = new Request([], [], [], [], [], [], json_encode([
            'suspiciousNote' => 'Note'
        ]));

        $this->assertSame('Note', $this->validator->getSuspiciousNote($request, null));
    }

    public function testGetSuspicious()
    {
        $request = new Request([], [], [], [], [], [], json_encode([
            'suspicious' => true
        ]));

        $this->assertTrue($this->validator->getSuspicious($request, null));
    }

    public function testGetNotEnoughBasisForAssessment()
    {
        $request = new Request([], [], [], [], [], [], json_encode([
            'notEnoughBasisForAssessment' => true
        ]));

        $this->assertTrue($this->validator->getNotEnoughBasisForAssessment($request, null));
    }

    public function testItThrowsExceptionOnGetInvalidNote()
    {
        $request = new Request([], [], [], [], [], [], json_encode([
            'note' => 1
        ]));

        $this->expectException(RequestValidationException::class);
        $this->expectExceptionMessage('This value should be of type string.');

        $this->validator->getNote($request, null);
    }

    public function testItThrowsExceptionOnGetInvalidSuspiciousNote()
    {
        $request = new Request([], [], [], [], [], [], json_encode([
            'suspiciousNote' => 1
        ]));

        $this->expectException(RequestValidationException::class);
        $this->expectExceptionMessage('This value should be of type string.');

        $this->validator->getSuspiciousNote($request, null);
    }

    public function testItThrowsExceptionOnGetInvalidSuspicious()
    {
        $request = new Request([], [], [], [], [], [], json_encode([
            'suspicious' => 1
        ]));

        $this->expectException(RequestValidationException::class);
        $this->expectExceptionMessage('This value should be of type bool.');

        $this->validator->getSuspicious($request, null);
    }

    public function testItThrowsExceptionOnGetNotEnoughBasisForAssessment()
    {
        $request = new Request([], [], [], [], [], [], json_encode([
            'notEnoughBasisForAssessment' => 1
        ]));

        $this->expectException(RequestValidationException::class);
        $this->expectExceptionMessage('This value should be of type bool.');

        $this->validator->getSuspicious($request, null);
    }

    public function testItThrowsExceptionOnEmptyPayload()
    {
        $request = new Request([], [], [], [], [], [], json_encode([]));

        $this->expectException(RequestValidationException::class);
        $this->expectExceptionMessage('This collection should contain 1 element or more');

        $this->validator->getValidatedRequestParameters($request);
    }

}
