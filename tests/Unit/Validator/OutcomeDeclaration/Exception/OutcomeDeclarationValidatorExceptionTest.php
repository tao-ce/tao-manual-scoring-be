<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Validator\OutcomeDeclaration\Exception;

use App\Validator\OutcomeDeclaration\Exception\OutcomeDeclarationValidatorException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\ConstraintViolationList;

class OutcomeDeclarationValidatorExceptionTest extends TestCase
{
    public function testFromConstraintViolationList(): void
    {
        self::expectException(OutcomeDeclarationValidatorException::class);
        self::expectExceptionMessage('foo');

        $constraintViolationList = $this->createMock(ConstraintViolationList::class);
        $constraintViolationList->expects(self::once())->method('__toString')->willReturn('foo');

        throw OutcomeDeclarationValidatorException::fromConstraintViolationList($constraintViolationList);
    }

    public function testGetConstraintViolationList(): void
    {
        self::assertSame(
            ($constraintViolationList = $this->createMock(ConstraintViolationList::class)),
            OutcomeDeclarationValidatorException::fromConstraintViolationList($constraintViolationList)
                ->getConstraintViolationList()
        );
    }
}
