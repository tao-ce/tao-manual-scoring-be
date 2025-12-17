<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Factory;

use App\Domain\Entity\Item;
use App\Factory\Exception\FactoryException;
use App\Factory\OutcomeDeclarationFactory;
use App\Model\OutcomeDeclaration\OutcomeDeclaration;
use PHPUnit\Framework\TestCase;

class OutcomeDeclarationFactoryTest extends TestCase
{
    /** @var OutcomeDeclarationFactory */
    private $subject;

    protected function setUp(): void
    {
        $this->subject = new OutcomeDeclarationFactory();
    }

    public function testItCanCreateOutcomeDeclaration(): void
    {
        $outcomeDeclaration = $this->subject->createFromData(
            (new OutcomeDeclaration(
                ($outcomeDeclarationId = 'outcomeDeclarationId'),
                ($qtiIdentifier = 'qtiIdentifier'),
                ($minimumValue = 1),
                ($maximumValue = 2),
                ($interpretation = 'interpretation'),
                ($longInterpretation = 'longInterpretation')
            ))->jsonSerialize()
        );

        $this->assertSame($outcomeDeclarationId, $outcomeDeclaration->getId());
        $this->assertSame($qtiIdentifier, $outcomeDeclaration->getQtiIdentifier());
        $this->assertSame($minimumValue, $outcomeDeclaration->getMinimumValue());
        $this->assertSame($maximumValue, $outcomeDeclaration->getMaximumValue());
        $this->assertSame($interpretation, $outcomeDeclaration->getInterpretation());
        $this->assertSame($longInterpretation, $outcomeDeclaration->getLongInterpretation());
    }

    public function testItThrowsExceptionOnEmptyQtiIdentifier(): void
    {
        $this->expectException(FactoryException::class);
        $this->expectExceptionMessage('QTI identifier cannot be empty');

        $this->subject->createFromArray(['qtiIdentifier' => '']);
    }
}
