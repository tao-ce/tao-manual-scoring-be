<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Redis;

final class RedisCallCollector
{
    private static ?string $currentTest = null;
    private static bool $paused = false;

    /** @var array<string, int> */
    private static array $countsByTest = [];
    /** @var array<string, list<string>> */
    private static array $callsByTest = [];

    public static function startTest(string $test): void
    {
        self::$currentTest = $test;
        self::$paused = false;
        self::$countsByTest[$test] = self::$countsByTest[$test] ?? 0;
        self::$callsByTest[$test] = self::$callsByTest[$test] ?? [];
    }

    public static function endTest(string $test): void
    {
        if (self::$currentTest === $test) {
            self::$currentTest = null;
        }
        self::$paused = false;
    }

    public static function pause(): void
    {
        self::$paused = true;
    }

    public static function resume(): void
    {
        self::$paused = false;
    }

    public static function addCall(string $operation, ?string $key = null): void
    {
        if (self::$paused || self::$currentTest === null) {
            return;
        }

        self::$countsByTest[self::$currentTest] = (self::$countsByTest[self::$currentTest] ?? 0) + 1;
        $call = $operation . ($key !== null ? ' ' . $key : '');
        self::$callsByTest[self::$currentTest][] = $call;
    }

    /** @return array<string, int> */
    public static function getCountsByTest(): array
    {
        return self::$countsByTest;
    }

    /** @return array<string, list<string>> */
    public static function getCallsByTest(): array
    {
        return self::$callsByTest;
    }
}
