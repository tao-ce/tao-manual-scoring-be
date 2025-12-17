<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Repository\Query\Parameter;

use App\Repository\Query\Parameter\BooleanParameter;
use InvalidArgumentException;

final class BooleanParameterTest extends AbstractParameterTest
{
    protected function getClassName(): string
    {
        return BooleanParameter::class;
    }

    public function testSetValueThrowException(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Boolean parameter value allowed to be either "true" or "false" only');

        $parameter = BooleanParameter::fromConditionAnd('alias', 'column');
        $parameter->setValue('five');
    }

    public function testSetValue(): void
    {
        $parameter = BooleanParameter::fromValueWithConditionAnd('alias', 'column', 'false');
        $parameter->setValue('true');

        self::assertTrue($parameter->getValue());
        self::assertSame('alias.column = :alias_column', $parameter->getDQL());
        self::assertSame('AND', $parameter->getCondition());
    }

    public function testFromValueWithConditionAnd(): void
    {
        $parameter = BooleanParameter::fromValueWithConditionAnd('alias', 'column', 'false');

        self::assertFalse($parameter->getValue());
        self::assertSame('alias.column = :alias_column', $parameter->getDQL());
        self::assertSame('AND', $parameter->getCondition());
    }

    public function testFromValueWithConditionOr(): void
    {
        $parameter = BooleanParameter::fromValueWithConditionOr('alias', 'column', 'true');

        self::assertTrue($parameter->getValue());
        self::assertSame('alias.column = :alias_column', $parameter->getDQL());
        self::assertSame('OR', $parameter->getCondition());
    }
}
