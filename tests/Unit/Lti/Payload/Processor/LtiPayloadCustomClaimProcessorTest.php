<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Lti\Payload\Processor;

use App\Domain\Entity\SessionToken;
use App\Lti\Payload\Processor\Exception\LtiPayloadProcessorException;
use App\Lti\Payload\Processor\LtiPayloadCustomClaimProcessor;
use App\Lti\Payload\Processor\Validator\CustomClaimValidator;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayload;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayloadInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class LtiPayloadCustomClaimProcessorTest extends TestCase
{
    private const CLAIM_LTI_CUSTOM = 'https://purl.imsglobal.org/spec/lti/claim/custom';

    private LtiMessagePayloadInterface $payloadMock;
    private SessionToken $sessionTokenMock;

    private LtiPayloadCustomClaimProcessor $subject;

    protected function setUp(): void
    {
        $customClaimValidatorMock = $this->createMock(CustomClaimValidator::class);
        $this->payloadMock = $this->createPartialMock(LtiMessagePayload::class, ['getClaim']);
        $this->sessionTokenMock = $this->createMock(SessionToken::class);

        $this->subject = new LtiPayloadCustomClaimProcessor($customClaimValidatorMock);
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     * @dataProvider customClaimPropertiesDataProvider
     */
    public function testItExtractsClaimDataProperly($value): void
    {
        $this->payloadMock
            ->expects(self::once())
            ->method('getClaim')
            ->with(self::CLAIM_LTI_CUSTOM)
            ->willReturn([
                'deliveryId' => 'delivery-id',
                'testTakerIds' => ['test-taker-id'],
                'deliveryExecutionIds' => ['delivery-execution-id'],
                'property' => is_string($value) ? $value : json_encode($value),
            ]);

        $this->sessionTokenMock
            ->expects(self::once())
            ->method('getUserId')
            ->willReturn('user_id');

        $this->sessionTokenMock
            ->expects(self::once())
            ->method('hydrateFromClaimData')
            ->with([
                'deliveryId' => 'delivery-id',
                'testTakerIds' => ['test-taker-id'],
                'deliveryExecutionIds' => ['delivery-execution-id'],
                'property' => $value, // values should be decoded from JSON
            ])
            ->willReturn([
                'deliveryId' => 'delivery-id',
                'testTakerIds' => ['test-taker-id'],
                'deliveryExecutionIds' => ['delivery-execution-id'],
                'property' => $value, // values should be decoded from JSON
            ]);

        $this->sessionTokenMock
            ->expects(self::once())
            ->method('appendData')
            ->with([
                'deliveryId' => 'delivery-id',
                'testTakerIds' => ['test-taker-id'],
                'deliveryExecutionIds' => ['delivery-execution-id'],
                'property' => $value, // values should be decoded from JSON
            ]);

        $this->subject->process($this->payloadMock, $this->sessionTokenMock);
    }

    public function customClaimPropertiesDataProvider(): array
    {
        return [
            'string' => ['some string'],
            'integer' => [12345],
            'simple-array' => [['a', 'b', 'c', 1, 2, 3]],
            'object' => [['a' => 1, 'b' => 2, 'c' => 3, 1 => 'a', 2 => 'b', 3 => '3']],
        ];
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     * @dataProvider numericCustomClaimPropertiesDataProvider
     */
    public function testItExtractsScientificClaimDataProperly($in, $out): void
    {
        $this->payloadMock
            ->expects(self::once())
            ->method('getClaim')
            ->with(self::CLAIM_LTI_CUSTOM)
            ->willReturn([
                'deliveryId' => $in,
                'testTakerIds' => '["test-taker-id"]',
                'deliveryExecutionIds' => ['delivery-execution-id'],
            ]);

        $this->sessionTokenMock
            ->expects(self::once())
            ->method('appendData')
            ->with([
                'deliveryId' => $out,
                'testTakerIds' => ['test-taker-id'],
                'deliveryExecutionIds' => ['delivery-execution-id'],
            ]);

        $this->sessionTokenMock
            ->expects(self::once())
            ->method('getUserId')
            ->willReturn('user_id');

        $this->sessionTokenMock
            ->expects(self::once())
            ->method('hydrateFromClaimData')
            ->with([
                'deliveryId' => $out,
                'testTakerIds' => ['test-taker-id'],
                'deliveryExecutionIds' => ['delivery-execution-id'],
            ])
            ->willReturn([
                'deliveryId' => $out,
                'testTakerIds' => ['test-taker-id'],
                'deliveryExecutionIds' => ['delivery-execution-id'],
            ]);

        $this->subject->process($this->payloadMock, $this->sessionTokenMock);
    }

    public function numericCustomClaimPropertiesDataProvider(): array
    {
        return [
            'raw-integer' => ['123', '123'],
            'quoted-integer' => ['"123"', '123'],
            'raw-scientific' => ['123e321', '123e321'],
            'quoted-scientific' => ['"123e321"', '123e321'],
        ];
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function testItDecodesClaimPropertyValuesFromJson(): void
    {
        $this->payloadMock
            ->expects(self::once())
            ->method('getClaim')
            ->with(self::CLAIM_LTI_CUSTOM)
            ->willReturn([
                'deliveryId' => 'delivery-id',
                'testTakerIds' => ['test-taker-id'],
                'deliveryExecutionIds' => ['delivery-execution-id'],
                'property1' => '["1", "2", "3"]',
                'property2' => [1, 2, 3],
            ]);

        $this->sessionTokenMock
            ->expects(self::once())
            ->method('appendData')
            ->with([
                'deliveryId' => 'delivery-id',
                'testTakerIds' => ['test-taker-id'],
                'deliveryExecutionIds' => ['delivery-execution-id'],
                'property1' => ['1', '2', '3'],
                'property2' => [1, 2, 3],
            ]);

        $this->sessionTokenMock
            ->expects(self::once())
            ->method('getUserId')
            ->willReturn('user_id');

        $this->sessionTokenMock
            ->expects(self::once())
            ->method('hydrateFromClaimData')
            ->with([
                'deliveryId' => 'delivery-id',
                'testTakerIds' => ['test-taker-id'],
                'deliveryExecutionIds' => ['delivery-execution-id'],
                'property1' => ['1', '2', '3'],
                'property2' => [1, 2, 3],
            ])
            ->willReturn([
                'deliveryId' => 'delivery-id',
                'testTakerIds' => ['test-taker-id'],
                'deliveryExecutionIds' => ['delivery-execution-id'],
                'property1' => ['1', '2', '3'],
                'property2' => [1, 2, 3],
            ]);

        $this->subject->process($this->payloadMock, $this->sessionTokenMock);
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function testThrowsExceptionIfClaimDataIsAnEmptyArray(): void
    {
        $this->expectException(LtiPayloadProcessorException::class);
        $this->expectExceptionMessage('Empty `https://purl.imsglobal.org/spec/lti/claim/custom` claim');

        $this->payloadMock
            ->expects(self::once())
            ->method('getClaim')
            ->with(self::CLAIM_LTI_CUSTOM)
            ->willReturn([]);

        $this->sessionTokenMock
            ->expects(self::never())
            ->method('appendData');

        $this->subject->process($this->payloadMock, $this->sessionTokenMock);
    }
}
