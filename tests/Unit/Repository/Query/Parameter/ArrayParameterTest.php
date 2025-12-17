<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Repository\Query\Parameter;

use App\Repository\Query\Parameter\ArrayParameter;

final class ArrayParameterTest extends AbstractParameterTest
{
    protected function getClassName(): string
    {
        return ArrayParameter::class;
    }

    public function testSetValue(): void
    {
        $parameter = ArrayParameter::fromConditionAnd('alias', 'column');
        $parameter->setValue('five');

        self::assertSame(['five'], $parameter->getValue());
        self::assertSame('alias.column IN (:alias_column)', $parameter->getDQL());
        self::assertSame('AND', $parameter->getCondition());
    }

    public function testFromValueWithConditionAnd(): void
    {
        $parameter = ArrayParameter::fromValueWithConditionAnd('alias', 'column', 'one,two,three');

        self::assertSame(['one','two','three'], $parameter->getValue());
        self::assertSame('alias.column IN (:alias_column)', $parameter->getDQL());
        self::assertSame('AND', $parameter->getCondition());
    }

    public function testFromValueWithConditionOr(): void
    {
        $parameter = ArrayParameter::fromValueWithConditionOr('alias', 'column', 'one,two,three');

        self::assertSame(['one','two','three'], $parameter->getValue());
        self::assertSame('alias.column IN (:alias_column)', $parameter->getDQL());
        self::assertSame('OR', $parameter->getCondition());
    }
}
