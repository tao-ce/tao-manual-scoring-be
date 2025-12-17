<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Fixtures\ItemAttempt;

use App\Domain\Entity\ItemAttempt;
use App\Tests\Fixtures\Fixture;
use App\Tests\Fixtures\Item\ItemsFixture;
use App\Tests\Traits\FixtureReferenceResolverTrait;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use ReflectionException;

/**
 * Creates 18 Item Attempts, depending on Items dedications.
 *
 * Common values:
 *  - taoDeliveryExecutionId = "taoDeliveryExecutionId-*-*" (where x * is an Item Attempt reference)
 *  - taoTestTakerId = "taoTestTakerId-*" (where * is an Item Attempt reference)
 */
class ItemAttemptsFixture extends Fixture implements DependentFixtureInterface
{
    use FixtureReferenceResolverTrait;

    // Tenant 1

    public const T1_D1_I1_ITEM_ATTEMPT_1_REF = 't1-d1-i1-itemAttempt-1';
    public const T1_D1_I1_ITEM_ATTEMPT_2_REF = 't1-d1-i1-itemAttempt-2'; // This Item Attempt won't have Task created.
    public const T1_D1_I2_ITEM_ATTEMPT_1_REF = 't1-d1-i2-itemAttempt-1';
    public const T1_D1_I5_ITEM_ATTEMPT_1_REF = 't1-d1-i5-itemAttempt-1';
    public const T1_D1_I6_ITEM_ATTEMPT_1_REF = 't1-d1-i6-itemAttempt-1';
    public const T1_D1_I6_ITEM_ATTEMPT_2_REF = 't1-d1-i6-itemAttempt-2'; // This Item Attempt won't have Task created.
    public const T1_D1_I6_ITEM_ATTEMPT_3_REF = 't1-d1-i6-itemAttempt-3';

    public const T1_D2_I2_ITEM_ATTEMPT_1_REF = 't1-d2-i2-itemAttempt-1';
    public const T1_D2_I3_ITEM_ATTEMPT_1_REF = 't1-d2-i3-itemAttempt-1';
    public const T1_D2_I3_ITEM_ATTEMPT_2_REF = 't1-d2-i3-itemAttempt-2'; // This Item Attempt won't have Task created.
    public const T1_D2_I4_ITEM_ATTEMPT_1_REF = 't1-d2-i4-itemAttempt-1';
    public const T1_D2_I4_ITEM_ATTEMPT_2_REF = 't1-d2-i4-itemAttempt-2'; // This Item Attempt won't have Task created.
    public const T1_D2_I5_ITEM_ATTEMPT_1_REF = 't1-d2-i5-itemAttempt-1';

    public const T1_D3_I1_ITEM_ATTEMPT_1_REF = 't1-d3-i1-itemAttempt-1';
    public const T1_D3_I1_ITEM_ATTEMPT_2_REF = 't1-d3-i1-itemAttempt-2';
    public const T1_D3_I2_ITEM_ATTEMPT_1_REF = 't1-d3-i2-itemAttempt-1'; // This Item Attempt will have task but not assigned to any user.
    public const T1_D3_I3_ITEM_ATTEMPT_1_REF = 't1-d3-i3-itemAttempt-1'; // This Item Attempt will have task but not assigned to any user.
    public const T1_D4_I1_ITEM_ATTEMPT_1_REF = 't1-d4-i1-itemAttempt-1';
    public const T1_D5_I1_ITEM_ATTEMPT_1_REF = 't1-d5-i1-itemAttempt-1';
    public const T1_D6_I1_ITEM_ATTEMPT_1_REF = 't1-d6-i1-itemAttempt-1';
    
    
    public const T1_D8_I1_ITEM_ATTEMPT_1_REF = 't1-d8-i1-itemAttempt-1';
    public const T1_D8_I1_ITEM_ATTEMPT_2_REF = 't1-d8-i1-itemAttempt-2';
    public const T1_D8_I2_ITEM_ATTEMPT_1_REF = 't1-d8-i2-itemAttempt-1';
    public const T1_D8_I2_ITEM_ATTEMPT_2_REF = 't1-d8-i2-itemAttempt-2';
    // Tenant 2

    public const T2_D1_I1_ITEM_ATTEMPT_1_REF = 't2-d1-i1-itemAttempt-1';
    public const T2_D1_I2_ITEM_ATTEMPT_1_REF = 't2-d1-i2-itemAttempt-1';

    public function getDependencies(): array
    {
        return [
            ItemsFixture::class,
        ];
    }

    /**
     * @throws ReflectionException
     */
    public function load(ObjectManager $manager): void
    {
        /** @var string $itemAttemptReference */
        foreach ($this->getAttemptsData() as $itemAttemptReference => $itemReference) {
            $item = $this->getItemByReference($itemReference);

            $attempt = new ItemAttempt(
                self::getTaoDeliveryExecutionIdFromReference($itemAttemptReference),
                1,
                true,
                self::getTaoTestTakerIdFromReference($itemAttemptReference),
                $item
            );

            $this->setId($attempt, $itemAttemptReference);

            $manager->persist($attempt);
            $this->setReference($itemAttemptReference, $attempt);
        }
    
        /** @var string $itemAttemptReference */
        foreach (self::getDuplicatedAttemptsData() as $itemAttemptReference => $itemData) {
            $item = $this->getItemByReference($itemData[0]);
        
            $attempt = new ItemAttempt(
                $itemData[2],
                2,
                true,
                $itemData[1],
                $item
            );
        
            $this->setId($attempt, $itemAttemptReference);
        
            $manager->persist($attempt);
            $this->setReference($itemAttemptReference, $attempt);
        }

        $manager->flush();
    }

    private function getAttemptsData(): array
    {
        return [
            // Tenant 1
            self::T1_D1_I1_ITEM_ATTEMPT_1_REF => ItemsFixture::T1_D1_ITEM_1_REF,
            self::T1_D1_I1_ITEM_ATTEMPT_2_REF => ItemsFixture::T1_D1_ITEM_1_REF,
            self::T1_D1_I2_ITEM_ATTEMPT_1_REF => ItemsFixture::T1_D1_ITEM_2_REF,
            self::T1_D1_I5_ITEM_ATTEMPT_1_REF => ItemsFixture::T1_D1_ITEM_5_REF,
            self::T1_D1_I6_ITEM_ATTEMPT_1_REF => ItemsFixture::T1_D1_ITEM_6_REF,
            self::T1_D1_I6_ITEM_ATTEMPT_2_REF => ItemsFixture::T1_D1_ITEM_6_REF,
            self::T1_D1_I6_ITEM_ATTEMPT_3_REF => ItemsFixture::T1_D1_ITEM_6_REF,
            self::T1_D2_I2_ITEM_ATTEMPT_1_REF => ItemsFixture::T1_D2_ITEM_2_REF,
            self::T1_D2_I3_ITEM_ATTEMPT_1_REF => ItemsFixture::T1_D2_ITEM_3_REF,
            self::T1_D2_I3_ITEM_ATTEMPT_2_REF => ItemsFixture::T1_D2_ITEM_3_REF,
            self::T1_D2_I4_ITEM_ATTEMPT_1_REF => ItemsFixture::T1_D2_ITEM_4_REF,
            self::T1_D2_I4_ITEM_ATTEMPT_2_REF => ItemsFixture::T1_D2_ITEM_4_REF,
            self::T1_D2_I5_ITEM_ATTEMPT_1_REF => ItemsFixture::T1_D2_ITEM_5_REF,
            self::T1_D3_I1_ITEM_ATTEMPT_1_REF => ItemsFixture::T1_D3_ITEM_1_REF,
            self::T1_D3_I1_ITEM_ATTEMPT_2_REF => ItemsFixture::T1_D3_ITEM_1_REF,
            self::T1_D3_I2_ITEM_ATTEMPT_1_REF => ItemsFixture::T1_D3_ITEM_2_REF,
            self::T1_D3_I3_ITEM_ATTEMPT_1_REF => ItemsFixture::T1_D3_ITEM_3_REF,
            self::T1_D4_I1_ITEM_ATTEMPT_1_REF => ItemsFixture::T1_D4_ITEM_1_REF,
            self::T1_D5_I1_ITEM_ATTEMPT_1_REF => ItemsFixture::T1_D5_ITEM_1_REF,
            self::T1_D6_I1_ITEM_ATTEMPT_1_REF => ItemsFixture::T1_D6_ITEM_1_REF,
            // Tenant 2
            self::T2_D1_I1_ITEM_ATTEMPT_1_REF => ItemsFixture::T2_D1_ITEM_1_REF,
            self::T2_D1_I2_ITEM_ATTEMPT_1_REF => ItemsFixture::T2_D1_ITEM_2_REF,
        ];
    }
    
    private static function getDuplicatedAttemptsData(): array
    {
        return [
            // Tenant 1
            self::T1_D8_I1_ITEM_ATTEMPT_1_REF => [ItemsFixture::T1_D8_ITEM_1_REF, 'taoTestTakerId-1','taoTestTakerId-1-execution-1'],
            self::T1_D8_I1_ITEM_ATTEMPT_2_REF => [ItemsFixture::T1_D8_ITEM_1_REF,'taoTestTakerId-1','taoTestTakerId-1-execution-2'],
            self::T1_D8_I2_ITEM_ATTEMPT_1_REF => [ItemsFixture::T1_D8_ITEM_2_REF,'taoTestTakerId-1','taoTestTakerId-1-execution-1'],
            self::T1_D8_I2_ITEM_ATTEMPT_2_REF => [ItemsFixture::T1_D8_ITEM_2_REF,'taoTestTakerId-1','taoTestTakerId-1-execution-2'],

        ];
    }

    public static function getTaoDeliveryExecutionIdFromReference(string $reference): string
    {
        return sprintf('taoDeliveryExecutionId-%s', $reference);
    }

    public static function getTaoTestTakerIdFromReference(string $reference): string
    {
        return sprintf('taoTestTakerId-%s', $reference);
    }
    
    public static function getTaoDeliveryExecutionIdFromReferenceFromDuplicatedAttempt(string $reference): string
    {
        $data = self::getDuplicatedAttemptsData();
        
        return $data[$reference][2];
    }
    
    public static function getTaoTestTakerIdFromReferenceFromDuplicatedAttempt(string $reference): string
    {
        $data = self::getDuplicatedAttemptsData();
    
        return $data[$reference][1];
    }

}
