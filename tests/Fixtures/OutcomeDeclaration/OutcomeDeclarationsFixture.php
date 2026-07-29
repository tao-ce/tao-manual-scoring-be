<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Fixtures\OutcomeDeclaration;

use App\Model\OutcomeDeclaration\OutcomeDeclaration;
use App\Tests\Fixtures\Fixture;
use App\Tests\Fixtures\Item\ItemsFixture;
use App\Tests\Traits\FixtureReferenceResolverTrait;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * Creates 22 Outcome Declarations, depending on Items dedications.
 *
 * Common values:
 *  - qtiIdentifier = "qtiIdentifier-*" (where * is an Outcome Declaration reference)
 *  - minimumValue = 0
 *  - maximumValue = 10
 *  - interpretation = "interpretation-*" (where * is an Outcome Declaration reference)
 *  - longInterpretation = "https://*.com/long-interpretation.pdf" (where * is an Outcome Declaration reference)
 */
class OutcomeDeclarationsFixture extends Fixture implements DependentFixtureInterface
{
    use FixtureReferenceResolverTrait;

    // Tenant 1

    public const T1_D1_I1_OUTCOME_DECLARATION_1_REF = 't1-d1-i1-outcomeDeclaration-1';
    public const T1_D1_I2_OUTCOME_DECLARATION_1_REF = 't1-d1-i2-outcomeDeclaration-1';
    public const T1_D1_I2_OUTCOME_DECLARATION_2_REF = 't1-d1-i2-outcomeDeclaration-2';
    public const T1_D1_I3_OUTCOME_DECLARATION_1_REF = 't1-d1-i3-outcomeDeclaration-1';
    public const T1_D1_I4_OUTCOME_DECLARATION_1_REF = 't1-d1-i4-outcomeDeclaration-1';
    public const T1_D1_I5_OUTCOME_DECLARATION_1_REF = 't1-d1-i5-outcomeDeclaration-1';
    public const T1_D1_I5_OUTCOME_DECLARATION_2_REF = 't1-d1-i5-outcomeDeclaration-2';
    public const T1_D1_I6_OUTCOME_DECLARATION_1_REF = 't1-d1-i6-outcomeDeclaration-1';

    public const T1_D2_I1_OUTCOME_DECLARATION_1_REF = 't1-d2-i1-outcomeDeclaration-1';
    public const T1_D2_I2_OUTCOME_DECLARATION_1_REF = 't1-d2-i2-outcomeDeclaration-1';
    public const T1_D2_I2_OUTCOME_DECLARATION_2_REF = 't1-d2-i2-outcomeDeclaration-2';
    public const T1_D2_I3_OUTCOME_DECLARATION_1_REF = 't1-d2-i3-outcomeDeclaration-1';
    public const T1_D2_I4_OUTCOME_DECLARATION_1_REF = 't1-d2-i4-outcomeDeclaration-1';
    public const T1_D2_I5_OUTCOME_DECLARATION_1_REF = 't1-d2-i5-outcomeDeclaration-1';
    public const T1_D2_I5_OUTCOME_DECLARATION_2_REF = 't1-d2-i5-outcomeDeclaration-2';
    public const T1_D2_I6_OUTCOME_DECLARATION_1_REF = 't1-d2-i6-outcomeDeclaration-1';

    public const T1_D3_I1_OUTCOME_DECLARATION_1_REF = 't1-d3-i1-outcomeDeclaration-1';
    public const T1_D3_I2_OUTCOME_DECLARATION_1_REF = 't1-d3-i2-outcomeDeclaration-1';
    public const T1_D3_I3_OUTCOME_DECLARATION_1_REF = 't1-d3-i3-outcomeDeclaration-1';
    public const T1_D4_I1_OUTCOME_DECLARATION_1_REF = 't1-d4-i1-outcomeDeclaration-1';
    public const T1_D5_I1_OUTCOME_DECLARATION_1_REF = 't1-d5-i1-outcomeDeclaration-1';
    public const T1_D6_I1_OUTCOME_DECLARATION_1_REF = 't1-d6-i1-outcomeDeclaration-1';

    // Tenant 2

    public const T2_D1_I1_OUTCOME_DECLARATION_1_REF = 't2-d1-i1-outcomeDeclaration-1';
    public const T2_D1_I2_OUTCOME_DECLARATION_1_REF = 't2-d1-i2-outcomeDeclaration-1';

    public function getDependencies(): array
    {
        return [
            ItemsFixture::class,
        ];
    }

    /**
     * @throws \ReflectionException
     */
    public function load(ObjectManager $manager): void
    {
        $itemOutcomeDeclarations = [];

        foreach ($this->getOutcomeData() as $outcomeDeclarationReference => $itemReference) {
            $item = $this->getItemByReference($itemReference);
            $itemId = $item->getId()->asString();

            $outcomeDeclaration = new OutcomeDeclaration(
                $outcomeDeclarationReference,
                self::getQtiIdentifierFromReference($outcomeDeclarationReference),
                self::getMinimumValueFromReference($outcomeDeclarationReference),
                self::getMaximumValueFromReference($outcomeDeclarationReference),
                self::getInterpretationFromReference($outcomeDeclarationReference),
                self::getLongInterpretationFromReference($outcomeDeclarationReference)
            );

            if (!isset($itemOutcomeDeclarations[$itemId])) {
                $itemOutcomeDeclarations[$itemId] = [
                    'item' => $item,
                    'outcomeDeclarations' => [],
                ];
            }
            $itemOutcomeDeclarations[$itemId]['outcomeDeclarations'][] = $outcomeDeclaration;
            $this->setLocalReference($outcomeDeclarationReference, $outcomeDeclaration);
        }

        $reflectionProperty = new \ReflectionProperty(\App\Domain\Entity\AbstractDeliveryElement::class, 'outcomeDeclarations');
        $reflectionProperty->setAccessible(true);

        foreach ($itemOutcomeDeclarations as $data) {
            $item = $data['item'];
            $newCollection = new \App\Model\OutcomeDeclaration\OutcomeDeclarationCollection($data['outcomeDeclarations']);
            $reflectionProperty->setValue($item, $newCollection);
        }

        $manager->flush();
    }

    private function getOutcomeData(): array
    {
        return [
            // Tenant 1
            self::T1_D1_I1_OUTCOME_DECLARATION_1_REF => ItemsFixture::T1_D1_ITEM_1_REF,
            self::T1_D1_I2_OUTCOME_DECLARATION_1_REF => ItemsFixture::T1_D1_ITEM_2_REF,
            self::T1_D1_I2_OUTCOME_DECLARATION_2_REF => ItemsFixture::T1_D1_ITEM_2_REF,
            self::T1_D1_I3_OUTCOME_DECLARATION_1_REF => ItemsFixture::T1_D1_ITEM_3_REF,
            self::T1_D1_I4_OUTCOME_DECLARATION_1_REF => ItemsFixture::T1_D1_ITEM_4_REF,
            self::T1_D1_I5_OUTCOME_DECLARATION_1_REF => ItemsFixture::T1_D1_ITEM_5_REF,
            self::T1_D1_I5_OUTCOME_DECLARATION_2_REF => ItemsFixture::T1_D1_ITEM_5_REF,
            self::T1_D1_I6_OUTCOME_DECLARATION_1_REF => ItemsFixture::T1_D1_ITEM_6_REF,
            self::T1_D2_I1_OUTCOME_DECLARATION_1_REF => ItemsFixture::T1_D2_ITEM_1_REF,
            self::T1_D2_I2_OUTCOME_DECLARATION_1_REF => ItemsFixture::T1_D2_ITEM_2_REF,
            self::T1_D2_I2_OUTCOME_DECLARATION_2_REF => ItemsFixture::T1_D2_ITEM_2_REF,
            self::T1_D2_I3_OUTCOME_DECLARATION_1_REF => ItemsFixture::T1_D2_ITEM_3_REF,
            self::T1_D2_I4_OUTCOME_DECLARATION_1_REF => ItemsFixture::T1_D2_ITEM_4_REF,
            self::T1_D2_I5_OUTCOME_DECLARATION_1_REF => ItemsFixture::T1_D2_ITEM_5_REF,
            self::T1_D2_I5_OUTCOME_DECLARATION_2_REF => ItemsFixture::T1_D2_ITEM_5_REF,
            self::T1_D2_I6_OUTCOME_DECLARATION_1_REF => ItemsFixture::T1_D2_ITEM_6_REF,
            self::T1_D3_I1_OUTCOME_DECLARATION_1_REF => ItemsFixture::T1_D3_ITEM_1_REF,
            self::T1_D3_I2_OUTCOME_DECLARATION_1_REF => ItemsFixture::T1_D3_ITEM_2_REF,
            self::T1_D3_I3_OUTCOME_DECLARATION_1_REF => ItemsFixture::T1_D3_ITEM_3_REF,
            self::T1_D4_I1_OUTCOME_DECLARATION_1_REF => ItemsFixture::T1_D4_ITEM_1_REF,
            self::T1_D5_I1_OUTCOME_DECLARATION_1_REF => ItemsFixture::T1_D5_ITEM_1_REF,
            self::T1_D6_I1_OUTCOME_DECLARATION_1_REF => ItemsFixture::T1_D6_ITEM_1_REF,
            // Tenant 2
            self::T2_D1_I1_OUTCOME_DECLARATION_1_REF => ItemsFixture::T2_D1_ITEM_1_REF,
            self::T2_D1_I2_OUTCOME_DECLARATION_1_REF => ItemsFixture::T2_D1_ITEM_2_REF,
        ];
    }

    public static function getQtiIdentifierFromReference(string $reference): string
    {
        return sprintf('qtiIdentifier-%s', $reference);
    }

    public static function getMinimumValueFromReference(string $reference): int
    {
        return 0;
    }

    public static function getMaximumValueFromReference(string $reference): int
    {
        return 10;
    }

    public static function getInterpretationFromReference(string $reference): string
    {
        return sprintf('interpretation-%s', $reference);
    }

    public static function getLongInterpretationFromReference(string $reference): string
    {
        return sprintf('https://%s.com/long-interpretation.pdf', $reference);
    }
}
