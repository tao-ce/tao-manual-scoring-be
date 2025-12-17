<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\Validator\Delivery;

use App\Domain\Collection\DeliveryCollection;
use App\Domain\Collection\ItemCollection;
use App\Domain\Collection\OutcomeDeclarationCollection;
use App\Domain\Entity\Delivery;
use App\Domain\Entity\Item;
use App\Domain\Entity\OutcomeDeclaration;
use App\Domain\Exception\DeliveryValidatorException;
use App\Validator\Delivery\DeliveryValidator;
use App\Validator\OutcomeDeclaration\Exception\OutcomeDeclarationValidatorException;
use App\Validator\OutcomeDeclaration\OutcomeDeclarationValidator;
use PHPUnit\Framework\MockObject\MockObject;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class DeliveryValidatorTest extends KernelTestCase
{
    private DeliveryValidator $subject;

    protected function setUp(): void
    {
        static::bootKernel();

        $this->subject = new DeliveryValidator(
            static::getContainer()->get(OutcomeDeclarationValidator::class),
            false
        );
    }

    public function testValidateDeliveries(): void
    {
        $itemMock = $this->createItemMock(null);

        $outcomeDeclarations1 = new OutcomeDeclarationCollection([
            new OutcomeDeclaration('11', 0, 0, $itemMock),
            new OutcomeDeclaration('12', 0, 1, $itemMock),
        ]);
        $outcomeDeclarations2 = new OutcomeDeclarationCollection([
            new OutcomeDeclaration('21', 0, 1, $itemMock),
            new OutcomeDeclaration('22', 0, 1, $itemMock),
        ]);
        $outcomeDeclarations3 = new OutcomeDeclarationCollection([
            new OutcomeDeclaration('31', 0, 1, $itemMock),
            new OutcomeDeclaration('32', 0, 1, $itemMock),
        ]);
        $outcomeDeclarations4 = new OutcomeDeclarationCollection([
            new OutcomeDeclaration('41', 0, 1, $itemMock),
            new OutcomeDeclaration('42', 0, 1, $itemMock),
        ]);

        $items1 = new ItemCollection([
            $this->createItemMock($outcomeDeclarations1), // One invalid
            $this->createItemMock($outcomeDeclarations2), // All valid
        ]);
        $items2 = new ItemCollection([
            $this->createItemMock($outcomeDeclarations3), // All valid
            $this->createItemMock($outcomeDeclarations4), // All valid
        ]);

        $delivery1 = $this->createMock(Delivery::class);
        $delivery1->method('getItems')->willReturn($items1);
        $delivery2 = $this->createMock(Delivery::class);
        $delivery2->method('getItems')->willReturn($items2);

        $deliveries = new DeliveryCollection([
            1 => $delivery1,
            2 => $delivery2,
        ]);

        $this->assertSame(
            [
                1 => ['invalid_outcome_declarations'],
            ],
            $this->subject->validateDeliveries($deliveries)
        );
    }

    public function testValidateDeliveryOutcomeDeclarations(): void
    {
        $this->expectException(OutcomeDeclarationValidatorException::class);
        $this->expectExceptionMessage('Minimum and maximum can\'t be equal.');

        $itemMock = $this->createItemMock(null);
        $deliveryMock = $this->createMock(Delivery::class);
        $deliveryMock->method('getItems')->willReturn(
            new ItemCollection([
                $this->createItemMock(
                    new OutcomeDeclarationCollection([
                        new OutcomeDeclaration('foo', 0, 0, $itemMock),
                        new OutcomeDeclaration('bar', 0, 1, $itemMock),
                    ])
                ),
            ])
        );

        $this->subject->validateDeliveryOutcomeDeclarations($deliveryMock);
    }

    public function testValidateScoringProjectThrowExceptionWithoutScoringProject(): void
    {
        $this->expectException(DeliveryValidatorException::class);
        $this->expectExceptionMessage('Delivery `TAO-DELIVERY-ID` has no scoring project');

        $deliveryValidator = new DeliveryValidator(
            $this->createMock(OutcomeDeclarationValidator::class),
            false
        );

        $deliveryMock = $this->createMock(Delivery::class);
        $deliveryMock->method('getTaoDeliveryId')->willReturn('TAO-DELIVERY-ID');

        $deliveryValidator->validateScoringProject($deliveryMock);
    }

    private function createItemMock(
        ?OutcomeDeclarationCollection $outcomeDeclarations
    ): Item {
        $itemMock = $this->createMock(Item::class);

        if ($outcomeDeclarations) {
            $itemMock->method('getOutcomeDeclarations')->willReturn($outcomeDeclarations);
        }

        return $itemMock;
    }
}
