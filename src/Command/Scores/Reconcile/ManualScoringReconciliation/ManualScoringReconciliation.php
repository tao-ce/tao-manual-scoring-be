<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Command\Scores\Reconcile\ManualScoringReconciliation;

use App\Command\Scores\Reconcile\Reconciliator;
use App\Command\Scores\Reconcile\TaskCollectionFilter;
use App\Repository\TaskSubmissionRepository;
use App\Service\ElasticSearch\ElasticSearchService;
use Elastic\Elasticsearch\Exception\AuthenticationException;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Helper\ProgressBar;

class ManualScoringReconciliation
{
    private const DB_BLOCK_SIZE = 1000;
    private const ES_BLOCK_SIZE = 1000;
    private const MAX_ES_QUERY_SIZE = 1000;
    private const SAFETY_LIMIT_MULTIPLIER = 10;
    private const SLEEP_BETWEEN_BATCHES_SECONDS = 1; // throttle between DB batches
    private const SLEEP_BETWEEN_ES_PAGES_MICROSECONDS = 1000000; // set >0 to throttle between ES pages

    private int $numTotal = 0;
    private array $deliveryExecutionIdsWithErrors = [];
    private int $processedBatches = 0;
    private int $totalBatches = 0;
    private int $numDbQueries = 0;
    private int $numEsQueries = 0;
    private float $dbQueryTotalTimeSeconds = 0.0;
    private float $dbQueryMinTimeSeconds = PHP_FLOAT_MAX;
    private float $dbQueryMaxTimeSeconds = 0.0;
    private float $esQueryTotalTimeSeconds = 0.0;
    private float $esQueryMinTimeSeconds = PHP_FLOAT_MAX;
    private float $esQueryMaxTimeSeconds = 0.0;
    private ?array $slowestDbQueryInfo = null; // ['sql' => string, 'params' => array, 'duration' => float]
    private ?array $slowestEsQueryInfo = null; // ['body' => array, 'duration' => float]
    private ?ProgressBar $progressBar = null;

    public function __construct(
        private readonly TaskSubmissionRepository $taskSubmissionRepository,
        private readonly TaskCollectionFilter $taskCollectionFilter,
        private readonly Reconciliator $reconciliator,
        private readonly ElasticSearchService $elasticSearchService,
        private readonly string $dataStoreItemResultsIndex,
    ) {
    }

    public function setOutput(?OutputInterface $output): void
    {
        if ($output !== null) {
            $this->progressBar = new ProgressBar($output);
            $this->progressBar->setFormat('verbose');
        } else {
            $this->progressBar = null;
        }
    }

    private function estimateTotalBatches(string $fromDateTime, string $untilDateTime): int
    {
        // Make a quick count query to estimate total delivery execution IDs
        try {
            $qb = $this->taskSubmissionRepository
                ->createQueryBuilder('ts')
                ->select('COUNT(DISTINCT ia.taoDeliveryExecutionId)')
                ->join('ts.task', 't')
                ->join('t.itemAttempt', 'ia')
                ->where('ia.current = :isCurrent')
                ->andWhere('ts.submittedAt >= :fromDateTime')
                ->andWhere('ts.submittedAt <= :untilDateTime')
                ->setParameter('isCurrent', true)
                ->setParameter('fromDateTime', $fromDateTime)
                ->setParameter('untilDateTime', $untilDateTime);
            
            $totalDeliveryExecutionIds = (int) $qb->getQuery()->getSingleScalarResult();
            return (int) ceil($totalDeliveryExecutionIds / self::DB_BLOCK_SIZE);
        } catch (\Throwable $e) {
            // If estimation fails, return a reasonable default
            return 100;
        }
    }

    /**
     * @throws AuthenticationException
     */
    public function reconcile(string $fromDateTime, string $untilDateTime, int $blockSize = self::ES_BLOCK_SIZE): void
    {
        $client = $this->elasticSearchService->getClient();

        $this->totalBatches = 0;
        $this->processedBatches = 0;
        $this->numTotal = 0;
        $this->deliveryExecutionIdsWithErrors = [];
        $this->numDbQueries = 0;
        $this->numEsQueries = 0;
        $this->dbQueryTotalTimeSeconds = 0.0;
        $this->dbQueryMinTimeSeconds = PHP_FLOAT_MAX;
        $this->dbQueryMaxTimeSeconds = 0.0;
        $this->esQueryTotalTimeSeconds = 0.0;
        $this->esQueryMinTimeSeconds = PHP_FLOAT_MAX;
        $this->esQueryMaxTimeSeconds = 0.0;
        $this->slowestDbQueryInfo = null;
        $this->slowestEsQueryInfo = null;

        // Initialize progress bar if output is available
        if ($this->progressBar !== null) {
            $estimatedBatches = $this->estimateTotalBatches($fromDateTime, $untilDateTime);
            $this->progressBar->setMaxSteps($estimatedBatches);
            $this->progressBar->setMessage('Starting reconciliation...');
            $this->progressBar->start();
        }

        $page = 0;

        do {
            $dbStart = microtime(true);
            $qb = $this->taskSubmissionRepository
                ->createDeliveryExecutionIdsBySubmittedAtRangeChunkQueryBuilder(
                    $fromDateTime,
                    $untilDateTime,
                    $page,
                    self::DB_BLOCK_SIZE
                );
            $deliveryExecutionIds = $qb->getQuery()->getSingleColumnResult();
            $dbDuration = microtime(true) - $dbStart;
            $this->numDbQueries++;
            $this->dbQueryTotalTimeSeconds += $dbDuration;
            $this->dbQueryMinTimeSeconds = min($this->dbQueryMinTimeSeconds, $dbDuration);
            $this->dbQueryMaxTimeSeconds = max($this->dbQueryMaxTimeSeconds, $dbDuration);
            if ($this->slowestDbQueryInfo === null || $dbDuration >= ($this->slowestDbQueryInfo['duration'] ?? 0)) {
                $params = [];
                foreach ($qb->getParameters() as $param) {
                    $params[$param->getName()] = $param->getValue();
                }
                $this->slowestDbQueryInfo = [
                    'sql' => $qb->getQuery()->getSQL(),
                    'params' => $params,
                    'duration' => $dbDuration,
                ];
            }

            if (empty($deliveryExecutionIds)) {
                break;
            }

            // Update progress bar message
            if ($this->progressBar !== null) {
                $this->progressBar->setMessage(sprintf(
                    'Processing batch %d (page %d) with %d delivery execution IDs...',
                    $this->totalBatches + 1,
                    $page,
                    count($deliveryExecutionIds)
                ));
            }

            $this->processBatch($client, $deliveryExecutionIds, $blockSize);

            $this->totalBatches++;
            $this->processedBatches++;

            // Update progress bar
            if ($this->progressBar !== null) {
                $this->progressBar->advance();
                $this->progressBar->setMessage(sprintf(
                    'Completed batch %d. Total processed: %d records',
                    $this->totalBatches,
                    $this->numTotal
                ));
            }

            // Memory hygiene after finishing a DB chunk
            try {
                $this->taskSubmissionRepository->getEntityManager()->clear();
            } catch (\Throwable $e) {
                // ignore if not available
            }
            gc_collect_cycles();

            if (self::SLEEP_BETWEEN_BATCHES_SECONDS > 0) {
                sleep(self::SLEEP_BETWEEN_BATCHES_SECONDS);
            }

            $page++;

        } while (count($deliveryExecutionIds) === self::DB_BLOCK_SIZE);

        // Finish progress bar
        if ($this->progressBar !== null) {
            $this->progressBar->setMessage(sprintf(
                'Reconciliation completed! Total: %d records, %d batches, %d errors',
                $this->numTotal,
                $this->totalBatches,
                count($this->deliveryExecutionIdsWithErrors)
            ));
            $this->progressBar->finish();
        }
    }

    private function processBatch($client, array $deliveryExecutionIds, int $blockSize): void
    {
        $lastSort = null;
        $processedCount = 0;
        $batchSize = min($blockSize, self::MAX_ES_QUERY_SIZE);
        $esPageCount = 0;

        do {
            $esPageCount++;
            $query = $this->getBatchQuery($deliveryExecutionIds, $batchSize, $lastSort);
            
            // Update progress bar for ES page processing
            if ($this->progressBar !== null) {
                $this->progressBar->setMessage(sprintf(
                    'Processing ES page %d for batch %d...',
                    $esPageCount,
                    $this->totalBatches + 1
                ));
            }
            
            $esStart = microtime(true);
            $results = $client->search($query);
            $esDuration = microtime(true) - $esStart;
            $this->numEsQueries++;
            $this->esQueryTotalTimeSeconds += $esDuration;
            $this->esQueryMinTimeSeconds = min($this->esQueryMinTimeSeconds, $esDuration);
            $this->esQueryMaxTimeSeconds = max($this->esQueryMaxTimeSeconds, $esDuration);
            if ($this->slowestEsQueryInfo === null || $esDuration >= ($this->slowestEsQueryInfo['duration'] ?? 0)) {
                $this->slowestEsQueryInfo = [
                    'body' => $query['body'] ?? [],
                    'duration' => $esDuration,
                ];
            }

            $hits = $results['hits']['hits'] ?? [];
            $totalHits = count($hits);

            if ($totalHits === 0) {
                // Cleanup and exit loop
                unset($hits, $results);
                gc_collect_cycles();
                break;
            }

            $this->processResults($hits);

            $processedCount += $totalHits;
            $this->numTotal += $totalHits;

            if ($totalHits > 0) {
                $lastSort = $hits[$totalHits - 1]['sort'] ?? null;
            }

            // Per-page cleanup to avoid memory buildup
            unset($hits, $results);
            gc_collect_cycles();

            if (self::SLEEP_BETWEEN_ES_PAGES_MICROSECONDS > 0) {
                usleep(self::SLEEP_BETWEEN_ES_PAGES_MICROSECONDS);
            }
        } while ($totalHits > 0 && $processedCount < count($deliveryExecutionIds) * self::SAFETY_LIMIT_MULTIPLIER);
    }

    private function processResults(array $hits): void
    {
        $groupedByDeliveryExecutionId = [];
        foreach ($hits as $result) {
            $deliveryExecutionId = $result['_source']['deliveryExecutionId'];
            if (!isset($groupedByDeliveryExecutionId[$deliveryExecutionId])) {
                $groupedByDeliveryExecutionId[$deliveryExecutionId] = [];
            }
            $groupedByDeliveryExecutionId[$deliveryExecutionId][] = $result;
        }

        $deliveryExecutionIds = array_keys($groupedByDeliveryExecutionId);
        $dbStart = microtime(true);
        $qb2 = $this->taskSubmissionRepository
            ->createTaskSubmissionsByDeliveryExecutionIdsQueryBuilder($deliveryExecutionIds);
        $allTaskSubmissions = $qb2->getQuery()->getResult();
        $dbDuration = microtime(true) - $dbStart;
        $this->numDbQueries++;
        $this->dbQueryTotalTimeSeconds += $dbDuration;
        $this->dbQueryMinTimeSeconds = min($this->dbQueryMinTimeSeconds, $dbDuration);
        $this->dbQueryMaxTimeSeconds = max($this->dbQueryMaxTimeSeconds, $dbDuration);
        if ($this->slowestDbQueryInfo === null || $dbDuration >= ($this->slowestDbQueryInfo['duration'] ?? 0)) {
            $params2 = [];
            foreach ($qb2->getParameters() as $param) {
                $params2[$param->getName()] = $param->getValue();
            }
            $this->slowestDbQueryInfo = [
                'sql' => $qb2->getQuery()->getSQL(),
                'params' => $params2,
                'duration' => $dbDuration,
            ];
        }

        // Build an index of task submissions by deliveryExecutionId for fast lookup
        $taskSubmissionsByDeliveryExecutionId = [];
        foreach ($allTaskSubmissions as $taskSubmission) {
            $task = $taskSubmission->getTask();
            if ($task === null) {
                continue;
            }
            $itemAttempt = $task->getItemAttempt();
            if ($itemAttempt === null) {
                continue;
            }
            $id = $itemAttempt->getTaoDeliveryExecutionId();
            if (!isset($taskSubmissionsByDeliveryExecutionId[$id])) {
                $taskSubmissionsByDeliveryExecutionId[$id] = [];
            }
            $taskSubmissionsByDeliveryExecutionId[$id][] = $taskSubmission;
        }

        foreach ($groupedByDeliveryExecutionId as $deliveryExecutionId => $results) {
            $taskSubmissions = $taskSubmissionsByDeliveryExecutionId[$deliveryExecutionId] ?? [];

            foreach ($results as $result) {
                $filteredTaskCollection = $this->taskCollectionFilter->filterTaskCollection(
                    $taskSubmissions,
                    $result['_source']
                );
                $errors = $this->taskCollectionFilter->getErrors();
                $errors = $this->reconciliator->reconcile($filteredTaskCollection, $result['_source'], $errors);
                if (!empty($errors)) {
                    $this->deliveryExecutionIdsWithErrors[$result['_source']['deliveryExecutionId']] = $errors;
                }
            }
        }

        // Cleanup temporary structures ASAP
        unset($groupedByDeliveryExecutionId, $deliveryExecutionIds, $allTaskSubmissions);
        gc_collect_cycles();
    }

    public function getNumTotal(): int
    {
        return $this->numTotal;
    }

    public function getDeliveryExecutionIdsWithErrors(): array
    {
        return $this->deliveryExecutionIdsWithErrors;
    }

    public function getProgress(): array
    {
        return [
            'processedBatches' => $this->processedBatches,
            'totalBatches' => $this->totalBatches,
            'progressPercentage' => $this->totalBatches > 0 ? round(($this->processedBatches / $this->totalBatches) * 100, 2) : 0,
            'totalProcessed' => $this->numTotal,
            'errorsCount' => count($this->deliveryExecutionIdsWithErrors)
        ];
    }

    public function getNumDbQueries(): int
    {
        return $this->numDbQueries;
    }

    public function getNumEsQueries(): int
    {
        return $this->numEsQueries;
    }

    public function getDbQueryStats(): array
    {
        $count = $this->numDbQueries;
        $total = $this->dbQueryTotalTimeSeconds;
        $avg = $count > 0 ? $total / $count : 0.0;
        $min = $count > 0 && $this->dbQueryMinTimeSeconds !== PHP_FLOAT_MAX ? $this->dbQueryMinTimeSeconds : 0.0;
        $max = $this->dbQueryMaxTimeSeconds;

        return [
            'count' => $count,
            'total_seconds' => $total,
            'avg_seconds' => $avg,
            'min_seconds' => $min,
            'max_seconds' => $max,
        ];
    }

    public function getEsQueryStats(): array
    {
        $count = $this->numEsQueries;
        $total = $this->esQueryTotalTimeSeconds;
        $avg = $count > 0 ? $total / $count : 0.0;
        $min = $count > 0 && $this->esQueryMinTimeSeconds !== PHP_FLOAT_MAX ? $this->esQueryMinTimeSeconds : 0.0;
        $max = $this->esQueryMaxTimeSeconds;

        return [
            'count' => $count,
            'total_seconds' => $total,
            'avg_seconds' => $avg,
            'min_seconds' => $min,
            'max_seconds' => $max,
        ];
    }

    public function getSlowestDbQueryInfo(): ?array
    {
        return $this->slowestDbQueryInfo;
    }

    public function getSlowestEsQueryInfo(): ?array
    {
        return $this->slowestEsQueryInfo;
    }

    private function getBatchQuery(array $deliveryExecutionIds, int $blockSize, $searchAfter = null): array
    {
        $query = [
            'index' => $this->dataStoreItemResultsIndex,
            'body' => [
                'query' => [
                    'bool' => [
                        'filter' => [
                            [
                                'term' => [
                                    'manuallyGraded' => true
                                ]
                            ],
                            [
                                'terms' => [
                                    'deliveryExecutionId' => $deliveryExecutionIds
                                ]
                            ],
                        ],
                    ],
                ],
                'sort' => [
                    [
                        'deliveryExecutionId' => 'asc'
                    ],
                    [
                        'submissionTime' => 'asc'
                    ]
                ],
                '_source' => [
                    'attempt',
                    'deliveryExecutionId',
                    'itemId',
                    'login',
                    'outcomes',
                    'score',
                    'submissionTime',
                    'qtiLabel',
                    'rawOutcomes',
                ],
                'size' => $blockSize,
            ],
        ];

        if ($searchAfter !== null) {
            // Pass the full sort array returned by ES
            $query['body']['search_after'] = $searchAfter;
        }

        return $query;
    }
}
