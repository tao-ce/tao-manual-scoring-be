<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Factory;

use App\Model\OutcomeDeclaration\OutcomeDeclaration;
use App\Factory\TaskScoreFactory;
use PHPUnit\Framework\TestCase;

class TaskScoreFactoryTest extends TestCase
{
    /** @var TaskScoreFactory */
    private $subject;

    protected function setUp(): void
    {
        $this->subject = new TaskScoreFactory();
    }

    public function testItCanCreateTaskScoreObject(): void
    {
        $taskScore = $this->subject->create(
            new OutcomeDeclaration(
                'outcomeDeclarationId',
                'qtiIdentifier',
                0,
                1,
                'interpretation',
                'longInterpretation'
            )
        );

        $this->assertSame('qtiIdentifier', $taskScore->getOutcomeDeclarationId());
    }
}
