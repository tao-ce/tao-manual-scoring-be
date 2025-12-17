<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Generator;

use App\Generator\DoctrineQueryCacheKeyGenerator;
use PHPUnit\Framework\TestCase;

class DoctrineQueryCacheKeyGeneratorTest extends TestCase
{
    private DoctrineQueryCacheKeyGenerator $subject;

    protected function setUp(): void
    {
        $this->subject = new DoctrineQueryCacheKeyGenerator();
    }

    /**
     * @dataProvider dataProvider
     */
    public function testGenerate(string $expectedKey, string $className, string $functionName, $suffix = null): void
    {
        $this->assertSame($expectedKey, $this->subject->generate($className, $functionName, $suffix));
    }

    public function dataProvider(): array
    {
        return [
            ['doctrine.query.foo.bar', 'foo', 'bar', null],
            ['doctrine.query.foo.bar123', 'foo', 'bar', '123'],
            ['doctrine.query.foo.bar123', 'foo', 'bar', 123],
            ['doctrine.query.foo.bar1', 'foo', 'bar', true],
            ['doctrine.query.foo.bar', 'foo', 'bar', false],
            ['doctrine.query.TaskRepository.dataProvidertest', 'TaskRepository', __FUNCTION__, 'test'],
            ['doctrine.query.barfoo.foobarfoofoo', 'bar foo', 'foo bar', 'foo foo'],
        ];
    }
}
