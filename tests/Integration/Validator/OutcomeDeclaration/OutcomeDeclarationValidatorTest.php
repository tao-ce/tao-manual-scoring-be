<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\Validator\OutcomeDeclaration;

use App\Domain\Collection\OutcomeDeclarationCollection;
use App\Domain\Entity\Item;
use App\Domain\Entity\OutcomeDeclaration;
use App\Validator\OutcomeDeclaration\OutcomeDeclarationValidator;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class OutcomeDeclarationValidatorTest extends KernelTestCase
{
    /** @var OutcomeDeclarationValidator */
    private $subject;

    protected function setUp(): void
    {
        static::bootKernel();

        $this->subject = new OutcomeDeclarationValidator(
            static::getContainer()->get(ValidatorInterface::class)
        );
    }

    /** @dataProvider validateOutcomeDeclarationsDataProvider */
    public function testValidateOutcomeDeclarations(array $expectedErrors, OutcomeDeclarationCollection $outcomeDeclarations): void
    {
        /** @var ConstraintViolationList $constraintViolationList */
        $constraintViolationList = $this->subject->validateOutcomeDeclarations($outcomeDeclarations);

        self::assertCount(count($expectedErrors), $constraintViolationList);
        foreach ($constraintViolationList as $constraintViolation) {
            self::assertContains($constraintViolation->getMessage(), $expectedErrors);
        }
    }

    public function validateOutcomeDeclarationsDataProvider(): array
    {
        $itemMock = $this->createMock(Item::class);

        return [
            'all-valid' => [
                [],
                new OutcomeDeclarationCollection([
                    new OutcomeDeclaration('foo', 0, 1, $itemMock),
                    new OutcomeDeclaration('bar', 0, 2, $itemMock),
                    new OutcomeDeclaration('baz', 0, 3, $itemMock),
                ]),
            ],
            'all-invalid' => [
                [
                    'Maximum has to be greater than minimum.',
                    'Minimum and maximum can\'t be equal.',
                    'Minimum and maximum can\'t be equal.',
                    'This value should be greater than or equal to 0.',
                ],
                new OutcomeDeclarationCollection([
                    new OutcomeDeclaration('min > max', 6, 3, $itemMock),
                    new OutcomeDeclaration('min = max', 0, 0, $itemMock),
                    new OutcomeDeclaration('min = max', 5, 5, $itemMock),
                    new OutcomeDeclaration('max < 0', -5, -3, $itemMock),
                ]),
            ],
        ];

    }
}
