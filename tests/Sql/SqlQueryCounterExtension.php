<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Sql;

use App\Tests\Redis\RedisCallCollector;
use PHPUnit\Runner\AfterLastTestHook;
use PHPUnit\Runner\AfterTestHook;
use PHPUnit\Runner\BeforeTestHook;

final class SqlQueryCounterExtension implements BeforeTestHook, AfterTestHook, AfterLastTestHook
{
    /** @var array<string, string> */
    private static array $endpointByController = [];

    public function executeBeforeTest(string $test): void
    {
        if (!$this->isIntegrationTest($test)) {
            return;
        }

        SqlQueryCollector::startTest($test);
        SqlQueryCollector::pause();
    }

    public function executeAfterTest(string $test, float $time): void
    {
        if (!$this->isIntegrationTest($test)) {
            return;
        }

        SqlQueryCollector::endTest($test);
        RedisCallCollector::endTest($test);
    }

    public function executeAfterLastTest(): void
    {
        $countsByTest = array_filter(
            SqlQueryCollector::getCountsByTest(),
            static fn (int $count): bool => $count > 0
        );
        $redisCountsByTest = array_filter(
            RedisCallCollector::getCountsByTest(),
            static fn (int $count): bool => $count > 0
        );
        $queriesByTest = SqlQueryCollector::getQueriesByTest();
        $redisCallsByTest = RedisCallCollector::getCallsByTest();

        if (empty($countsByTest) && empty($redisCountsByTest)) {
            return;
        }

        $reportDir = dirname(__DIR__, 2) . '/var/sql-report';
        if (!is_dir($reportDir)) {
            mkdir($reportDir, 0777, true);
        }

        $byFunctionality = [];
        foreach ($countsByTest as $testName => $count) {
            $functionality = $this->getFunctionalityFromTest($testName);
            $byFunctionality[$functionality]['total'] = ($byFunctionality[$functionality]['total'] ?? 0) + $count;
            $byFunctionality[$functionality]['tests'][$testName] = $count;
        }

        ksort($byFunctionality);

        $byEndpoint = [];
        foreach ($countsByTest as $testName => $count) {
            $endpoint = $this->getEndpointFromTest($testName);
            $byEndpoint[$endpoint]['total'] = ($byEndpoint[$endpoint]['total'] ?? 0) + $count;
            $byEndpoint[$endpoint]['tests'][$testName] = $count;
        }
        ksort($byEndpoint);

        $filteredQueriesByTest = array_intersect_key($queriesByTest, $countsByTest);

        $byEndpointRedis = [];
        foreach ($redisCountsByTest as $testName => $count) {
            $endpoint = $this->getEndpointFromTest($testName);
            $byEndpointRedis[$endpoint]['total'] = ($byEndpointRedis[$endpoint]['total'] ?? 0) + $count;
            $byEndpointRedis[$endpoint]['tests'][$testName] = $count;
        }
        ksort($byEndpointRedis);

        $filteredRedisCallsByTest = array_intersect_key($redisCallsByTest, $redisCountsByTest);

        file_put_contents(
            $reportDir . '/integration-sql-report.json',
            json_encode(
                [
                    'tests' => $countsByTest,
                    'queries_by_test' => $filteredQueriesByTest,
                    'by_functionality' => $byFunctionality,
                    'by_endpoint' => $byEndpoint,
                    'redis_tests' => $redisCountsByTest,
                    'redis_calls_by_test' => $filteredRedisCallsByTest,
                    'redis_by_endpoint' => $byEndpointRedis,
                ],
                JSON_PRETTY_PRINT
            )
        );

        $markdown = "# Integration SQL Report\n\n";
        $markdown .= "## By Endpoint\n";
        foreach ($byEndpoint as $endpoint => $data) {
            $markdown .= "### {$endpoint}\n";
            $markdown .= "Total queries: {$data['total']}\n\n";
            foreach ($data['tests'] as $test => $count) {
                $markdown .= "- {$test}: {$count}\n";
            }
            $markdown .= "\n";
        }

        $markdown .= "## Redis Calls By Endpoint\n";
        foreach ($byEndpointRedis as $endpoint => $data) {
            $markdown .= "### {$endpoint}\n";
            $markdown .= "Total Redis calls: {$data['total']}\n\n";
            foreach ($data['tests'] as $test => $count) {
                $markdown .= "- {$test}: {$count}\n";
            }
            $markdown .= "\n";
        }

        $markdown .= "## By Functionality\n";
        foreach ($byFunctionality as $functionality => $data) {
            $markdown .= "### {$functionality}\n";
            $markdown .= "Total queries: {$data['total']}\n\n";
            foreach ($data['tests'] as $test => $count) {
                $markdown .= "- {$test}: {$count}\n";
            }
            $markdown .= "\n";
        }

        file_put_contents($reportDir . '/integration-sql-report.md', $markdown);

        $statementsDir = $reportDir . '/statements';
        if (!is_dir($statementsDir)) {
            mkdir($statementsDir, 0777, true);
        }

        foreach ($filteredQueriesByTest as $test => $queries) {
            $safeName = preg_replace('/[^A-Za-z0-9._-]+/', '_', $test) ?? 'unknown';
            $lines = array_map(
                static fn (string $sql): string => '- ' . $sql,
                $queries
            );
            file_put_contents(
                $statementsDir . '/' . $safeName . '.md',
                "# SQL Statements\n\nTest: {$test}\n\n" . implode("\n", $lines) . "\n"
            );
        }

        $redisStatementsDir = $reportDir . '/redis-statements';
        if (!empty($filteredRedisCallsByTest) && !is_dir($redisStatementsDir)) {
            mkdir($redisStatementsDir, 0777, true);
        }
        foreach ($filteredRedisCallsByTest as $test => $calls) {
            $safeName = preg_replace('/[^A-Za-z0-9._-]+/', '_', $test) ?? 'unknown';
            $lines = array_map(
                static fn (string $call): string => '- ' . $call,
                $calls
            );
            file_put_contents(
                $redisStatementsDir . '/' . $safeName . '.md',
                "# Redis Calls\n\nTest: {$test}\n\n" . implode("\n", $lines) . "\n"
            );
        }
    }

    private function isIntegrationTest(string $test): bool
    {
        return str_contains($test, '\\Tests\\Integration\\');
    }

    private function getFunctionalityFromTest(string $test): string
    {
        $parts = explode('\\Tests\\Integration\\', $test);
        if (count($parts) < 2) {
            return 'Unknown';
        }

        $namespace = $parts[1];
        $segments = explode('\\', $namespace);

        return $segments[0] ?: 'Unknown';
    }

    private function getEndpointFromTest(string $test): string
    {
        if (empty(self::$endpointByController)) {
            self::$endpointByController = $this->loadEndpointMap();
        }

        $controller = $this->getControllerFromTest($test);
        if ($controller && isset(self::$endpointByController[$controller])) {
            return self::$endpointByController[$controller];
        }

        return 'Unknown';
    }

    private function getControllerFromTest(string $test): ?string
    {
        $parts = explode('\\Tests\\Integration\\Action\\', $test);
        if (count($parts) < 2) {
            return null;
        }

        $actionSuffix = $parts[1];
        $actionSuffix = preg_replace('/Test::.*$/', '', $actionSuffix) ?? '';
        if ($actionSuffix === '') {
            return null;
        }

        return 'App\\Action\\' . $actionSuffix;
    }

    /** @return array<string, string> */
    private function loadEndpointMap(): array
    {
        $projectRoot = dirname(__DIR__, 2);
        $paths = [$projectRoot . '/config/routes.yaml'];

        $routesDir = $projectRoot . '/config/routes';
        if (is_dir($routesDir)) {
            foreach (glob($routesDir . '/*.yaml') as $file) {
                $paths[] = $file;
            }
        }

        $map = [];
        foreach ($paths as $path) {
            if (!is_file($path)) {
                continue;
            }

            $lines = file($path, FILE_IGNORE_NEW_LINES);
            $currentRoute = null;
            $currentPath = null;
            $currentMethods = null;
            $currentController = null;

            foreach ($lines as $line) {
                if (preg_match('/^[a-zA-Z0-9_]+:\s*$/', $line)) {
                    if ($currentController && $currentPath) {
                        $map[$currentController] = $this->formatEndpoint($currentPath, $currentMethods);
                    }
                    $currentRoute = trim($line, ":\n\r ");
                    $currentPath = null;
                    $currentMethods = null;
                    $currentController = null;
                    continue;
                }

                if ($currentRoute === null) {
                    continue;
                }

                if (preg_match('/^\s+path:\s*(.+)$/', $line, $matches)) {
                    $currentPath = trim($matches[1], " '\"");
                } elseif (preg_match('/^\s+methods:\s*(.+)$/', $line, $matches)) {
                    $currentMethods = trim($matches[1], " '\"");
                } elseif (preg_match('/^\s+controller:\s*(.+)$/', $line, $matches)) {
                    $currentController = trim($matches[1], " '\"");
                }
            }

            if ($currentController && $currentPath) {
                $map[$currentController] = $this->formatEndpoint($currentPath, $currentMethods);
            }
        }

        return $map;
    }

    private function formatEndpoint(string $path, ?string $methods): string
    {
        if ($methods) {
            return sprintf('%s %s', $methods, $path);
        }

        return $path;
    }
}
