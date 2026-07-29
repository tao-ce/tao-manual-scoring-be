<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Validator\DeliveryExecutionScoring;

use App\Validator\DeliveryExecutionScoring\PostDeliveryExecutionScoringRequestValidator;
use App\Validator\Exception\RequestValidationException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Validation;

class PostDeliveryExecutionScoringRequestValidatorTest extends TestCase
{
    private PostDeliveryExecutionScoringRequestValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new PostDeliveryExecutionScoringRequestValidator(
            Validation::createValidator()
        );
    }

    public function testGetDeliveryExecutionId()
    {
        $request = new Request([], [], [], [], [], [], json_encode([
            'deliveryExecutionId' => 'deliveryExecutionId',
            'suspicious' => true
        ]));

        $this->assertSame('deliveryExecutionId', $this->validator->getDeliveryExecutionId($request));
    }

    public function testItThrowsExceptionOnGetInvalidDeliveryExecutionId()
    {
        $request = new Request([], [], [], [], [], [], json_encode([
            'deliveryExecutionId' => 1,
            'suspicious' => true
        ]));

        $this->expectException(RequestValidationException::class);
        $this->expectExceptionMessage('This value should be of type string.');

        $this->validator->getDeliveryExecutionId($request);
    }

    public function testItThrowsExceptionOnGetInvalidMissingDeliveryExecutionId()
    {
        $request = new Request([], [], [], [], [], [], json_encode([]));

        $this->expectException(RequestValidationException::class);
        $this->expectExceptionMessage('[deliveryExecutionId]: This field is missing.');

        $this->validator->getDeliveryExecutionId($request);
    }
    public function testGetNote()
    {
        $request = new Request([], [], [], [], [], [], json_encode([
            'deliveryExecutionId' => 'deliveryExecutionId',
            'note' => 'Note'
        ]));

        $this->assertSame('Note', $this->validator->getNote($request));
    }

    public function testGetSuspiciousNote()
    {
        $request = new Request([], [], [], [], [], [], json_encode([
            'deliveryExecutionId' => 'deliveryExecutionId',
            'suspiciousNote' => 'Note'
        ]));

        $this->assertSame('Note', $this->validator->getSuspiciousNote($request));
    }

    public function testGetSuspicious()
    {
        $request = new Request([], [], [], [], [], [], json_encode([
            'deliveryExecutionId' => 'deliveryExecutionId',
            'suspicious' => true
        ]));

        $this->assertTrue($this->validator->getSuspicious($request));
    }

    public function testGetNotEnoughBasisForAssessment()
    {
        $request = new Request([], [], [], [], [], [], json_encode([
            'deliveryExecutionId' => 'deliveryExecutionId',
            'notEnoughBasisForAssessment' => true
        ]));

        $this->assertTrue($this->validator->getNotEnoughBasisForAssessment($request));
    }

    public function testGetNotEnoughBasisForAssessmentNote()
    {
        $request = new Request([], [], [], [], [], [], json_encode([
            'deliveryExecutionId' => 'deliveryExecutionId',
            'notEnoughBasisForAssessmentNote' => 'Note'
        ]));

        $this->assertNotEmpty($this->validator->getNotEnoughBasisForAssessmentNote($request));
    }

    public function testItThrowsExceptionOnGetInvalidNote()
    {
        $request = new Request([], [], [], [], [], [], json_encode([
            'deliveryExecutionId' => 'deliveryExecutionId',
            'note' => 1
        ]));

        $this->expectException(RequestValidationException::class);
        $this->expectExceptionMessage('This value should be of type string.');

        $this->validator->getNote($request);
    }

    public function testItThrowsExceptionOnGetInvalidSuspiciousNote()
    {
        $request = new Request([], [], [], [], [], [], json_encode([
            'deliveryExecutionId' => 'deliveryExecutionId',
            'suspiciousNote' => 1
        ]));

        $this->expectException(RequestValidationException::class);
        $this->expectExceptionMessage('This value should be of type string.');

        $this->validator->getSuspiciousNote($request);
    }

    public function testItThrowsExceptionOnGetInvalidSuspicious()
    {
        $request = new Request([], [], [], [], [], [], json_encode([
            'deliveryExecutionId' => 'deliveryExecutionId',
            'suspicious' => 1
        ]));

        $this->expectException(RequestValidationException::class);
        $this->expectExceptionMessage('This value should be of type bool.');

        $this->validator->getSuspicious($request);
    }

    public function testItThrowsExceptionOnGetInvalidNotEnoughBasisForAssessment()
    {
        $request = new Request([], [], [], [], [], [], json_encode([
            'deliveryExecutionId' => 'deliveryExecutionId',
            'notEnoughBasisForAssessment' => 1
        ]));

        $this->expectException(RequestValidationException::class);
        $this->expectExceptionMessage('This value should be of type bool.');

        $this->validator->getNotEnoughBasisForAssessment($request);
    }

    public function testItThrowsExceptionOnGetInvalidNotEnoughBasisForAssessmentNote()
    {
        $request = new Request([], [], [], [], [], [], json_encode([
            'deliveryExecutionId' => 'deliveryExecutionId',
            'notEnoughBasisForAssessmentNote' => 1
        ]));

        $this->expectException(RequestValidationException::class);
        $this->expectExceptionMessage('This value should be of type string.');

        $this->validator->getNotEnoughBasisForAssessment($request);
    }

    public function testItThrowsExceptionOnTwoButNoneIsDeliveryExecutionId()
    {
        $request = new Request([], [], [], [], [], [], json_encode([
            'note' => 'note',
            'suspicious' => true
        ]));

        $this->expectException(RequestValidationException::class);
        $this->expectExceptionMessage('[deliveryExecutionId]: This field is missing.');

        $this->validator->getDeliveryExecutionId($request);
    }

    public function testItThrowsExceptionOnEmptyPayload()
    {
        $request = new Request([], [], [], [], [], [], json_encode([]));

        $this->expectException(RequestValidationException::class);
        $this->expectExceptionMessage('[deliveryExecutionId]: This field is missing.');

        $this->validator->getValidatedRequestParameters($request);
    }
}
