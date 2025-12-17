<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Lti\Generator;

use App\Lti\Generator\LtiLinkGeneratorFactoryException;
use App\Lti\Generator\LtiLinkGeneratorInterface;
use App\Lti\Generator\LtiLinkGeneratorRegistry;
use PHPUnit\Framework\TestCase;

class LtiLinkGeneratorRegistryTest extends TestCase
{
    /** @var LtiLinkGeneratorRegistry */
    private $factory;

    protected function setUp(): void
    {
        $generator1 = $this->createMock(LtiLinkGeneratorInterface::class);
        $generator1->expects(self::once())->method('isSatisfiedBy')->willReturn(false);

        $generator2 = $this->createMock(LtiLinkGeneratorInterface::class);

        $callback = function ($a) {
            return $a === 'generator2';
        };

        $generator2->expects(self::once())->method('isSatisfiedBy')->willReturnCallback($callback);

        $this->factory = new LtiLinkGeneratorRegistry([$generator1, $generator2]);
    }

    public function testSuccessfulCreate(): void
    {
        $generator = $this->factory->get('generator2');

        self::assertSame($generator, $generator);
    }

    public function testNoGeneratorsDefined(): void
    {
        $this->expectException(LtiLinkGeneratorFactoryException::class);

        $this->factory->get('not_defined_generator');
    }
}
