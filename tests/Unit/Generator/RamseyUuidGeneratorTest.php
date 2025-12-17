<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Generator;

use App\Generator\RamseyUuidGenerator;
use Exception;
use PHPUnit\Framework\TestCase;

class RamseyUuidGeneratorTest extends TestCase
{
    /** @var RamseyUuidGenerator */
    private $subject;

    protected function setUp(): void
    {
        $this->subject = new RamseyUuidGenerator();
    }

    /**
     * @throws Exception
     */
    public function testItReturnsStringIdentifier(): void
    {
        $this->assertIsString($this->subject->generate());
        $this->assertNotEmpty($this->subject->generate());
    }
}
