<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\Validator\Task;

use App\Validator\Exception\RequestValidationException;
use App\Validator\Task\PostTaskRequestValidator;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use App\Tests\Traits\SqlCountingTrait;

final class PostTaskRequestValidatorTest extends KernelTestCase
{
    use SqlCountingTrait;

    /** @var PostTaskRequestValidator */
    private $subject;

    protected function setUp(): void
    {
        static::bootKernel();

        $this->subject = static::getContainer()->get(PostTaskRequestValidator::class);
    }

    /**
     * @dataProvider validTaskTypeProvider
     */
    public function testValidTaskType(string $taskType): void
    {
        $request = $this->createRequest(['taskType' => $taskType, 'currentTask' => '123']);
        self::assertSame($taskType, $this->subject->getTaskType($request));
    }

    public function validTaskTypeProvider(): array
    {
        return [
            ['scoring'],
            ['review'],
        ];
    }

    public function testInvalidTaskType(): void
    {
        $request = $this->createRequest(['taskType' => 'fake-type']);

        $this->expectException(RequestValidationException::class);
        $this->expectExceptionMessage('[taskType]: The value you selected is not a valid choice.');

        $this->subject->getTaskType($request);
    }

    private function createRequest(array $data): Request
    {
        return new Request([], [], [], [], [], [], json_encode($data));
    }
}
