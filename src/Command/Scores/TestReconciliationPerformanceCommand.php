<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Command\Scores;

use App\Command\Scores\Reconcile\ManualScoringReconciliation\ManualScoringReconciliation;
use Elastic\Elasticsearch\Exception\AuthenticationException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'ms:scores:test-reconciliation-performance',
    description: 'Test the performance of ManualScoringReconciliation',
)]
class TestReconciliationPerformanceCommand extends Command
{
    public function __construct(
        private readonly ManualScoringReconciliation $reconciliation
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption(
                'from-date',
                null,
                InputOption::VALUE_REQUIRED,
                'Start date for reconciliation (Y-m-d H:i:s)',
                date('Y-m-d H:i:s', strtotime('-1 day'))
            )
            ->addOption(
                'until-date',
                null,
                InputOption::VALUE_REQUIRED,
                'End date for reconciliation (Y-m-d H:i:s)',
                date('Y-m-d H:i:s')
            )
            ->addOption(
                'block-size',
                null,
                InputOption::VALUE_OPTIONAL,
                'Elasticsearch block size for testing',
                500
            )
            ->setHelp('This command tests the performance of ManualScoringReconciliation with the specified date range.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        
        $fromDateTime = $input->getOption('from-date');
        $untilDateTime = $input->getOption('until-date');
        $blockSize = (int) $input->getOption('block-size');

        $io->title('Manual Scoring Reconciliation Performance Test');
        $io->text([
            "Testing reconciliation performance for date range:",
            "From: {$fromDateTime}",
            "Until: {$untilDateTime}",
            "Block Size: {$blockSize}",
            ""
        ]);

        try {
            $results = $this->runPerformanceTest($fromDateTime, $untilDateTime, $blockSize, $output);
            
            $this->displayResults($io, $results);
            
            $io->success('Performance test completed successfully!');
            return Command::SUCCESS;
            
        } catch (\Exception $e) {
            $io->error('Performance test failed: ' . $e->getMessage());
            $io->text('Stack trace: ' . $e->getTraceAsString());
            return Command::FAILURE;
        }
    }

    /**
     * @throws AuthenticationException
     */
    private function runPerformanceTest(string $fromDateTime, string $untilDateTime, int $blockSize, OutputInterface $output): array
    {
        $startTime = microtime(true);
        $startMemory = memory_get_usage(true);

        // Enable progress bar for reconciliation
        $this->reconciliation->setOutput($output);

        $this->reconciliation->reconcile($fromDateTime, $untilDateTime, $blockSize);
        
        $endTime = microtime(true);
        $endMemory = memory_get_usage(true);
        $memoryUsedBytes = max(0, $endMemory - $startMemory);
        
        return [
            'execution_time' => round($endTime - $startTime, 2),
            'memory_usage' => $this->formatBytes($memoryUsedBytes),
            'memory_usage_bytes' => $memoryUsedBytes,
            'total_processed' => $this->reconciliation->getNumTotal(),
            'errors_count' => count($this->reconciliation->getDeliveryExecutionIdsWithErrors()),
            'progress' => $this->reconciliation->getProgress()
        ];
    }

    private function displayResults(SymfonyStyle $io, array $results): void
    {
        $io->section('Performance Test Results');
        
        $io->table(
            ['Metric', 'Value'],
            [
                ['Execution Time', $results['execution_time'] . ' seconds'],
                ['Memory Usage', $results['memory_usage']],
                ['Total Processed', $results['total_processed']],
                ['Errors Count', $results['errors_count']],
            ]
        );

        // Extra stats: DB and ES query counts
        $dbQueries = method_exists($this->reconciliation, 'getNumDbQueries') ? $this->reconciliation->getNumDbQueries() : null;
        $esQueries = method_exists($this->reconciliation, 'getNumEsQueries') ? $this->reconciliation->getNumEsQueries() : null;
        if ($dbQueries !== null || $esQueries !== null) {
            $rows = [];
            if ($dbQueries !== null) {
                $dbPerSec = $results['execution_time'] > 0 ? round($dbQueries / $results['execution_time'], 2) : 0;
                $rows[] = ['DB queries (total)', (string)$dbQueries];
                $rows[] = ['DB queries per second', (string)$dbPerSec];
                if (method_exists($this->reconciliation, 'getDbQueryStats')) {
                    $dbStats = $this->reconciliation->getDbQueryStats();
                    $rows[] = ['DB avg time (s)', number_format($dbStats['avg_seconds'], 4)];
                    $rows[] = ['DB min time (s)', number_format($dbStats['min_seconds'], 4)];
                    $rows[] = ['DB max time (s)', number_format($dbStats['max_seconds'], 4)];
                }
            }
            if ($esQueries !== null) {
                $esPerSec = $results['execution_time'] > 0 ? round($esQueries / $results['execution_time'], 2) : 0;
                $rows[] = ['ES queries (total)', (string)$esQueries];
                $rows[] = ['ES queries per second', (string)$esPerSec];
                if (method_exists($this->reconciliation, 'getEsQueryStats')) {
                    $esStats = $this->reconciliation->getEsQueryStats();
                    $rows[] = ['ES avg time (s)', number_format($esStats['avg_seconds'], 4)];
                    $rows[] = ['ES min time (s)', number_format($esStats['min_seconds'], 4)];
                    $rows[] = ['ES max time (s)', number_format($esStats['max_seconds'], 4)];
                }
            }
            if (!empty($rows)) {
                $io->section('Query Statistics');
                $io->table(['Metric', 'Value'], $rows);
            }
        }

        // Slowest queries for diagnostics
        if (method_exists($this->reconciliation, 'getSlowestDbQueryInfo')) {
            $slowDb = $this->reconciliation->getSlowestDbQueryInfo();
            if (!empty($slowDb)) {
                $io->section('Slowest PostgreSQL Query');
                $io->writeln('Duration: ' . number_format($slowDb['duration'] ?? 0, 4) . ' s');
                $io->writeln('SQL:');
                $io->writeln($slowDb['sql'] ?? '');
                $io->writeln('Parameters (JSON):');
                $io->writeln(json_encode($this->normalizeParams($slowDb['params'] ?? []), JSON_PRETTY_PRINT));
            }
        }

        if (method_exists($this->reconciliation, 'getSlowestEsQueryInfo')) {
            $slowEs = $this->reconciliation->getSlowestEsQueryInfo();
            if (!empty($slowEs)) {
                $io->section('Slowest Elasticsearch Query');
                $io->writeln('Duration: ' . number_format($slowEs['duration'] ?? 0, 4) . ' s');
                $io->writeln('Body (copy to Dev Tools):');
                $io->writeln(json_encode($slowEs['body'] ?? [], JSON_PRETTY_PRINT));
            }
        }

        $io->section('Progress Details');
        $progress = $results['progress'];
        $io->table(
            ['Progress Metric', 'Value'],
            [
                ['Processed Batches', $progress['processedBatches']],
                ['Total Batches', $progress['totalBatches']],
                ['Progress Percentage', $progress['progressPercentage'] . '%'],
            ]
        );

        if ($results['total_processed'] > 0) {
            $throughput = round($results['total_processed'] / $results['execution_time'], 2);
            $io->info("Throughput: {$throughput} records per second");
        }

        // Memory efficiency
        if ($results['total_processed'] > 0) {
            $memoryPerRecordBytes = (int) round($results['memory_usage_bytes'] / max(1, $results['total_processed']));
            $io->info("Memory per record: {$memoryPerRecordBytes} bytes");
        }

        // Error analysis
        if ($results['errors_count'] > 0) {
            $io->warning("Found {$results['errors_count']} errors during reconciliation");
            $io->text("Check getDeliveryExecutionIdsWithErrors() for details");
        } else {
            $io->success("No errors found during reconciliation");
        }
    }

    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        
        $bytes /= pow(1024, $pow);
        
        return round($bytes, 2) . ' ' . $units[$pow];
    }

    private function normalizeParams(array $params): array
    {
        $normalized = [];
        foreach ($params as $key => $value) {
            if (is_array($value)) {
                $normalized[$key] = $this->normalizeParams($value);
            } else {
                $normalized[$key] = $value;
            }
        }
        return $normalized;
    }
} 