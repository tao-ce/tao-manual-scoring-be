<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Repository\Query\Parameter;

use App\Repository\Query\Parameter\LikeStringParameter;

final class LikeStringParameterTest extends AbstractParameterTest
{
    protected function getClassName(): string
    {
        return LikeStringParameter::class;
    }

    public function testSetValue(): void
    {
        $parameter = LikeStringParameter::fromConditionAnd('alias', 'column');
        $parameter->setValue('five');

        self::assertSame('%five%', $parameter->getValue());
        self::assertSame('alias.column LIKE :alias_column', $parameter->getDQL());
        self::assertSame('AND', $parameter->getCondition());
    }

    public function testFromValueWithConditionAnd(): void
    {
        $parameter = LikeStringParameter::fromValueWithConditionAnd('alias', 'column', 'one');

        self::assertSame('%one%', $parameter->getValue());
        self::assertSame('alias.column LIKE :alias_column', $parameter->getDQL());
        self::assertSame('AND', $parameter->getCondition());
    }

    public function testFromValueWithConditionOr(): void
    {
        $parameter = LikeStringParameter::fromValueWithConditionOr('alias', 'column', 'two');

        self::assertSame('%two%', $parameter->getValue());
        self::assertSame('alias.column LIKE :alias_column', $parameter->getDQL());
        self::assertSame('OR', $parameter->getCondition());
    }
}
