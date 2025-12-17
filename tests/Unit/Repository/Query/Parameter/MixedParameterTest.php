<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Repository\Query\Parameter;

use App\Repository\Query\Parameter\MixedParameter;
use stdClass;

final class MixedParameterTest extends AbstractParameterTest
{
    protected function getClassName(): string
    {
        return MixedParameter::class;
    }

    public function testSetValue(): void
    {
        $value = new stdClass();
        $parameter = MixedParameter::fromConditionAnd('alias', 'column');
        $parameter->setValue($value);

        self::assertSame($value, $parameter->getValue());
        self::assertSame('alias.column = :alias_column', $parameter->getDQL());
        self::assertSame('AND', $parameter->getCondition());
    }

    public function testSetValueNull(): void
    {
        $parameter = MixedParameter::fromConditionAnd('alias', 'column');
        $parameter->setValue(null);

        self::assertTrue($parameter->isValueNull());
        self::assertSame('alias.column IS NULL', $parameter->getDQL());
        self::assertSame('AND', $parameter->getCondition());
    }

    public function testFromValueWithConditionAnd(): void
    {
        $parameter = MixedParameter::fromValueWithConditionAnd('alias', 'column', 1);

        self::assertSame(1, $parameter->getValue());
        self::assertSame('alias.column = :alias_column', $parameter->getDQL());
        self::assertSame('AND', $parameter->getCondition());
    }

    public function testFromValueWithConditionOr(): void
    {
        $parameter = MixedParameter::fromValueWithConditionOr('alias', 'column', 10.57);

        self::assertSame(10.57, $parameter->getValue());
        self::assertSame('alias.column = :alias_column', $parameter->getDQL());
        self::assertSame('OR', $parameter->getCondition());
    }
}
