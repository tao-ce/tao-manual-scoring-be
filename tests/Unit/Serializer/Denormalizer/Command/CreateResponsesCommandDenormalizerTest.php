<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Serializer\Denormalizer\Command;

use App\Domain\Message\Command\CreateResponsesCommand;
use App\Serializer\Denormalizer\Command\CreateResponsesCommandDenormalizer;
use PHPUnit\Framework\TestCase;
use stdClass;
use Symfony\Component\Serializer\Exception\ExceptionInterface;

final class CreateResponsesCommandDenormalizerTest extends TestCase
{
    /**
     * @dataProvider supportsDataProvider
     */
    public function testSupportsDenormalization($data, string $type, bool $isSupported): void
    {
        $this->assertSame(
            $isSupported,
            (new CreateResponsesCommandDenormalizer())->supportsDenormalization($data, $type)
        );
    }

    public function supportsDataProvider(): array
    {
        return [
            'non-array' => ['', CreateResponsesCommand::class, false],
            'empty_array' => [[], CreateResponsesCommand::class, false],
            'wrong_class' => [
                [
                    'taoDeliveryId' => 'someid',
                    'taoDeliveryExecutionId' => 'someid',
                    'testTakerId' => 'someid',
                    'testTakerGroupId' => 'someid',
                    'tenantId' => 'someid',
                    'responses' => [],
                ],
                stdClass::class,
                false,
            ],
            'success_data' => [
                [
                    'taoDeliveryId' => 'someid',
                    'taoDeliveryExecutionId' => 'someid',
                    'testTakerId' => 'someid',
                    'testTakerGroupId' => 'someid',
                    'tenantId' => 'someid',
                    'responses' => [],
                ],
                CreateResponsesCommand::class,
                true,
            ],
        ];
    }

    /**
     * @throws ExceptionInterface
     */
    public function testDenormalize(): void
    {
        $event = (new CreateResponsesCommandDenormalizer())->denormalize(
            [
                'taoDeliveryId' => 'someid1',
                'taoDeliveryExecutionId' => 'someid2',
                'testTakerId' => 'someid3',
                'testTakerGroupId' => 'someid4',
                'tenantId' => 'someid5',
                'responses' => []
            ],
            CreateResponsesCommand::class
        );

        $this->assertSame('someid1', $event->getTaoDeliveryId());
        $this->assertSame('someid2', $event->getTaoDeliveryExecutionId());
        $this->assertSame('someid3', $event->getTestTakerId());
        $this->assertSame('someid4', $event->getTestTakerGroupId());
        $this->assertSame('someid5', $event->getTenantId());
        $this->assertSame([], $event->getResponses());
    }
}
