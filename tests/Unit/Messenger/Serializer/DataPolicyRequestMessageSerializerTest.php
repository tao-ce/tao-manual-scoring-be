<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2026 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Messenger\Serializer;

use App\Messenger\Message\DataPolicy\FullRemovalCheckRequestMessage;
use App\Messenger\Message\DataPolicy\RemovalRequestMessage;
use App\Messenger\Serializer\DataPolicyRequestMessageSerializer;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Messenger\Exception\MessageDecodingFailedException;

final class DataPolicyRequestMessageSerializerTest extends TestCase
{
    public function testDecodeFallbackWhenTypeHeaderMissing(): void
    {
        $serializer = new DataPolicyRequestMessageSerializer();

        $envelope = $serializer->decode([
            'headers' => [],
            'body' => json_encode([
                'dataSubjectRawId' => 'sammie11',
                'tenantId' => 'local-dev',
                'uniqueId' => 'abc',
                'ownerApp' => 'datastore',
                'storageType' => 'elasticsearch',
                'metadata' => ['deliveryExecutions' => ['de1']],
                'policyId' => 'p',
                'policyVersion' => '1',
            ], JSON_THROW_ON_ERROR),
        ]);

        self::assertInstanceOf(RemovalRequestMessage::class, $envelope->getMessage());
    }

    public function testDecodeFallbackWhenTypeHeaderUnknown(): void
    {
        $serializer = new DataPolicyRequestMessageSerializer();

        $envelope = $serializer->decode([
            'headers' => ['type' => 'unknown-type'],
            'body' => json_encode([
                'dataSubjectRawId' => 'user1',
                'tenantId' => 'local-dev',
                'ownerApp' => 'test-runner',
                'storageType' => 'elasticsearch',
                'policyId' => 'p',
                'policyVersion' => '1',
            ], JSON_THROW_ON_ERROR),
        ]);

        self::assertInstanceOf(FullRemovalCheckRequestMessage::class, $envelope->getMessage());
    }

    public function testDecodeThrowsWhenBodyMissing(): void
    {
        $serializer = new DataPolicyRequestMessageSerializer();

        $this->expectException(MessageDecodingFailedException::class);
        $serializer->decode([
            'headers' => ['type' => 'data-policy-removal-topic'],
        ]);
    }

    public function testDecodeThrowsWhenBodyIsInvalidJson(): void
    {
        $serializer = new DataPolicyRequestMessageSerializer();

        $this->expectException(MessageDecodingFailedException::class);
        $serializer->decode([
            'headers' => ['type' => 'data-policy-removal-topic'],
            'body' => '{not-json}',
        ]);
    }

    public function testDecodeRemovalDoubleWrappedJson(): void
    {

        $serializer = new DataPolicyRequestMessageSerializer();

        $envelope = $serializer->decode([
            'headers' => ['type' => 'data-policy-removal-topic'],
            'body' => json_encode([
                'dataSubjectRawId' => 'sammie11',
                'tenantId' => 'local-dev',
                'uniqueId' => 'abc',
                'ownerApp' => 'datastore',
                'storageType' => 'elasticsearch',
                'metadata' => ['deliveryExecutions' => ['de1']],
                'policyId' => 'p',
                'policyVersion' => '1',
            ], JSON_THROW_ON_ERROR),
        ]);

        $msg = $envelope->getMessage();
        self::assertInstanceOf(RemovalRequestMessage::class, $msg);
        self::assertSame('sammie11', $msg->dataSubjectRawId);
        self::assertSame(['de1'], $msg->deliveryExecutions());
    }

    public function testDecodeValidationDoubleWrappedJson(): void
    {
        $serializer = new DataPolicyRequestMessageSerializer();

        $envelope = $serializer->decode([
            'headers' => ['type' => 'data-policy-full-removal-check-topic'],
            'body' => json_encode([
                'dataSubjectRawId' => 'user1',
                'tenantId' => 'local-dev',
                'ownerApp' => 'test-runner',
                'storageType' => 'elasticsearch',
                'policyId' => 'p',
                'policyVersion' => '1',
            ], JSON_THROW_ON_ERROR),
        ]);

        self::assertInstanceOf(FullRemovalCheckRequestMessage::class, $envelope->getMessage());
    }
}
