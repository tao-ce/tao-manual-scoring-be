<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Sql;

final class SqlQueryCollector
{
    private static ?string $currentTest = null;
    private static bool $paused = false;

    /** @var array<string, int> */
    private static array $countsByTest = [];
    /** @var array<string, list<string>> */
    private static array $queriesByTest = [];

    public static function startTest(string $testName): void
    {
        self::$currentTest = $testName;
        self::$paused = false;
        self::$countsByTest[$testName] = self::$countsByTest[$testName] ?? 0;
        self::$queriesByTest[$testName] = self::$queriesByTest[$testName] ?? [];
    }

    public static function endTest(string $testName): void
    {
        if (self::$currentTest === $testName) {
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

    public static function addQuery(?string $sql): void
    {
        if (self::$paused || self::$currentTest === null || $sql === null) {
            return;
        }

        self::$countsByTest[self::$currentTest] = (self::$countsByTest[self::$currentTest] ?? 0) + 1;
        self::$queriesByTest[self::$currentTest][] = $sql;
    }

    /** @return array<string, int> */
    public static function getCountsByTest(): array
    {
        return self::$countsByTest;
    }

    /** @return array<string, list<string>> */
    public static function getQueriesByTest(): array
    {
        return self::$queriesByTest;
    }
}
