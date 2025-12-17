<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Repository\Query\Parameter;

use App\Repository\Query\Parameter\AbstractParameter;
use Monolog\Test\TestCase;

abstract class AbstractParameterTest extends TestCase
{
    abstract protected function getClassName(): string;

    public function testFromConditionAnd(): void
    {
        /** @var AbstractParameter $className */
        $className = $this->getClassName();

        $parameter = $className::fromConditionAnd('alias', 'column');

        self::assertSame('alias.column', $parameter->getColumnName());
        self::assertSame('alias_column', $parameter->getPlaceholder());
        self::assertSame('AND', $parameter->getCondition());
        self::assertTrue($parameter->isConditionAnd());
    }

    public function testFromConditionOr(): void
    {
        /** @var AbstractParameter $className */
        $className = $this->getClassName();

        $parameter = $className::fromConditionOr('alias', 'column');

        self::assertSame('alias.column', $parameter->getColumnName());
        self::assertSame('alias_column', $parameter->getPlaceholder());
        self::assertSame('OR', $parameter->getCondition());
        self::assertTrue($parameter->isConditionOr());
    }
}
