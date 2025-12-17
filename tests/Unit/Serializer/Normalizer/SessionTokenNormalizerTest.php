<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Serializer\Normalizer;

use App\Domain\Entity\SessionToken;
use App\Lti\Payload\Processor\Exception\ValueObject\LtiPayloadProcessorErrorCode;
use App\Serializer\Normalizer\SessionTokenNormalizer;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

class SessionTokenNormalizerTest extends TestCase
{
    /** @var SessionTokenNormalizer */
    private $subject;

    protected function setUp(): void
    {
        $this->subject = new SessionTokenNormalizer();
    }

    public function testInterface(): void
    {
        self::assertInstanceOf(NormalizerInterface::class, $this->subject);
    }

    public function testSupportsNormalization(): void
    {
        self::assertTrue($this->subject->supportsNormalization($this->createMock(SessionToken::class)));
        self::assertFalse($this->subject->supportsNormalization($this->subject));
    }

    public function testNormalizesError(): void
    {
        $sessionToken = new SessionToken();
        $sessionToken->setUserId('user_id');
        $sessionToken->appendError(true, LtiPayloadProcessorErrorCode::fromString('foo'), 'oof', ['ids' => 'delivery-id']);
        $sessionToken->appendError(false, LtiPayloadProcessorErrorCode::fromString('bar'), 'rab');
        $sessionToken->appendError(false, LtiPayloadProcessorErrorCode::fromString('baz'), 'zab');

        self::assertArrayNotHasKey('data', $this->normalize($sessionToken));

        $sessionToken->appendData($data = ['language' => 'foo-Bar', 'ltiResourceLink' => 'https://google.com']);

        self::assertSame(
            [
                'data' => $data,
                'error' => [
                    'recoverable' => true,
                    'code' => 'foo',
                    'log' => 'oof',
                    'error_data' => ['ids' => 'delivery-id'],
                ],
            ],
            $this->normalize($sessionToken)
        );
    }

    private function normalize(SessionToken $sessionToken): array
    {
        return $this->subject->normalize(
            $sessionToken,
            null,
            [SessionTokenNormalizer::CONTEXT_VIEW => SessionTokenNormalizer::CONTEXT_VIEW_ERRORS]
        );
    }
}
