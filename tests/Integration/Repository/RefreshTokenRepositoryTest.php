<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\Repository;

use App\Domain\Entity\RefreshToken;
use App\Repository\RefreshTokenRepository;
use App\Tests\Fixtures\RefreshToken\RefreshTokenFixture;
use App\Tests\Traits\DatabaseTestingTrait;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class RefreshTokenRepositoryTest extends KernelTestCase
{
    use DatabaseTestingTrait;

    /** @var RefreshTokenRepository */
    private $subject;

    protected function setUp(): void
    {
        $kernel = static::bootKernel();
        $this->setUpDatabase($kernel);

        $this->addFixture(RefreshTokenFixture::class);
        $this->executeFixtures();

        $this->subject = self::getContainer()->get(RefreshTokenRepository::class);
    }

    public function testTokenCanBeFetchedByIdentifier(): void
    {
        $token = $this->subject->findById(RefreshTokenFixture::VALID_REFRESH_TOKEN);
        $this->assertInstanceOf(RefreshToken::class, $token);
        $this->assertEquals(RefreshTokenFixture::VALID_REFRESH_TOKEN, $token->getIdentifier());
    }
}
