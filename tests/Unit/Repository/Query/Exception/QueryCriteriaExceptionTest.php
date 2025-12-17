<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Repository\Query\Exception;

use App\Repository\Query\Exception\QueryCriteriaException;
use PHPUnit\Framework\TestCase;

class QueryCriteriaExceptionTest extends TestCase
{
    public function testOnNotAuthenticated(): void
    {
        $this->expectException(QueryCriteriaException::class);
        $this->expectExceptionMessage('Not authenticated');

        throw QueryCriteriaException::onNotAuthenticated();
    }

    public function testOnParameterIsNotAllowed(): void
    {
        $this->expectException(QueryCriteriaException::class);
        $this->expectExceptionMessage('"foo" is not in the list of allowed parameters');

        throw QueryCriteriaException::onParameterIsNotAllowed('foo');
    }

    public function testOnInvalidParameterValue(): void
    {
        $this->expectException(QueryCriteriaException::class);
        $this->expectExceptionMessage('Invalid value for parameter "foo": bar');

        throw QueryCriteriaException::onInvalidParameterValue('foo', 'bar');
    }
}
