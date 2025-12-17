<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Command\Scores;

use App\Command\Scores\Reconcile\ManualScoringReconciliation\ManualScoringReconciliation;
use App\Service\Task\TaskSubmitter;
use Elastic\Elasticsearch\Exception\AuthenticationException;
use InvalidArgumentException;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Throwable;


class ReconcileScoresCommand extends Command
{
    public const NAME = 'ms:scores:reconcile';
    private int $resendTotalSuccess = 0;
    private int $resendTotalFailed = 0;
    private array $resendFailedIds = [];

    public function __construct(
        private readonly ManualScoringReconciliation $manualScoringReconciliation,
        private readonly TaskSubmitter $taskSubmitter,
        private readonly LoggerInterface $logger,
    ) {
        parent::__construct(self::NAME);
    }

    protected function configure(): void
    {
        $this
            ->setDescription('Reconcile Scores Command')
            ->setHelp('This command is used to reconcile scores.')
            ->addArgument(
                'date',
                InputArgument::OPTIONAL,
                'Date to reconcile (format: YYYY-MM-DD) or the literal "today" to reconcile from now-3h to now-1h.'
            )
            ->addOption(
                'from',
                null,
                InputOption::VALUE_REQUIRED,
                'Start datetime (format: YYYY-MM-DD HH:MM:SS)'
            )
            ->addOption(
                'until',
                null,
                InputOption::VALUE_REQUIRED,
                'End datetime (format: YYYY-MM-DD HH:MM:SS)'
            )
            ->addOption(
                '--dry-run',
                'd',
                InputOption::VALUE_NONE,
                'If set, the command will not perform any changes but will only output the results of the reconciliation.'
            )
            ->addOption(
                '--resend-scores',
                's',
                InputOption::VALUE_NONE,
                'If set, the command will resend scores to the datastore after reconciliation.'
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        try {
            $date = $input->getArgument('date');
            $fromOption = $input->getOption('from');
            $untilOption = $input->getOption('until');

            if (is_string($date) && $date !== '') {
                if ($date === 'today') {
                    $fromDateTime = date('Y-m-d\TH:i:s', strtotime('-3 hours'));
                    $untilDateTime = date('Y-m-d\TH:i:s', strtotime('-1 hour'));
                } else if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                    $date = date('Y-m-d', strtotime($date));
                    $fromDateTime = $date . 'T00:00:00';
                    $untilDateTime = $date . 'T23:59:59';
                } else {
                    throw new InvalidArgumentException('Invalid date format. Please use YYYY-MM-DD or the literal "today".');
                }
            } else {
                if (!is_string($fromOption) || !preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $fromOption)) {
                    throw new InvalidArgumentException('Invalid or missing --from. Expected format: YYYY-MM-DD HH:MM:SS.');
                }
                if (!is_string($untilOption) || !preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $untilOption)) {
                    throw new InvalidArgumentException('Invalid or missing --until. Expected format: YYYY-MM-DD HH:MM:SS.');
                }
                $fromDateTime = $fromOption;
                $untilDateTime = $untilOption;
            }

            $dryRun = $input->getOption('dry-run');
            $resendScores = $input->getOption('resend-scores');
            if ($dryRun) {
                if ($resendScores) {
                    throw new InvalidArgumentException('Cannot use both dry run and resend scores options together.');
                } else {
                    $dryMode = true;
                    $io->note('Dry run mode is enabled. No changes will be made. Scores will not be resent.');
                }
            } else {
                if ($resendScores) {
                    $dryMode = false;
                    $io->note('Resend scores mode is enabled. Scores will be resent after reconciliation.');
                } else {
                    $dryMode = true;
                    $io->note('Dry run mode is enabled by default. Scores will not be resent.');
                }
            }

            $this->manualScoringReconciliation->reconcile($fromDateTime, $untilDateTime);
            $manualScoringDeliveryExecutionIdsWithErrors = $this->manualScoringReconciliation->getDeliveryExecutionIdsWithErrors();
            $manualScoringNumTotal = $this->manualScoringReconciliation->getNumTotal();
            $textMessage = sprintf(
                'Manual scoring -> Datastore reconciliation completed. Total delivery execution item results processed: %d, Errors found: %d',
                $manualScoringNumTotal,
                count($manualScoringDeliveryExecutionIdsWithErrors)
            );
            $io->info($textMessage);
            $this->logger->info($textMessage);

            $deliveryExecutionIdsWithErrors = $manualScoringDeliveryExecutionIdsWithErrors;
            $format = 'Manual Scores - Datastore reconciliation - Result: %s. [Date: %s - %s, Errors found: %s]';
            if (!empty($deliveryExecutionIdsWithErrors)) {
                $message = sprintf($format, 'errors found', $fromDateTime, $untilDateTime, count($deliveryExecutionIdsWithErrors));
                $io->error($message);
                $this->logger->error($message);
                $io->text('Errors found in the following delivery execution IDs:' . PHP_EOL .
                    implode(PHP_EOL, array_map(
                        fn($deliveryExecutionId, $errors) => sprintf('%s: %s', $deliveryExecutionId, implode(', ', $errors)),
                        array_keys($deliveryExecutionIdsWithErrors),
                        $deliveryExecutionIdsWithErrors
                    ))
                );
                if (!$dryMode) {
                    $io->text('Resending scores to the datastore...');
                    $io->progressStart(count($deliveryExecutionIdsWithErrors));
                    foreach (array_keys($deliveryExecutionIdsWithErrors) as $deliveryExecutionId) {
                        try {
                            $this->taskSubmitter->submitTasksByDeliveryExecutionId($deliveryExecutionId);
                            $this->resendTotalSuccess++;
                            sleep(1);
                        } catch (Throwable $e) {
                            $this->resendFailedIds[] = [$deliveryExecutionId, $e->getMessage()];
                            $this->resendTotalFailed++;
                        }
                        $io->progressAdvance();
                    }
                    $io->progressFinish();
                    $textMessage = sprintf(
                        'Resend scores completed. Total successful resends: %d, Total failed resends: %d, Failed IDs: %s',
                        $this->resendTotalSuccess,
                        $this->resendTotalFailed,
                        implode(', ', array_map(
                            fn($item) => sprintf('%s: (%s)', $item[0], $item[1]),
                            $this->resendFailedIds
                        ))
                    );
                    $io->text($textMessage);
                    $this->logger->info($textMessage);
                }
            } else {
                $message = sprintf($format, 'success', $fromDateTime, $untilDateTime, 0);
                $io->success($message);
                $this->logger->info($message);
            }

            return Command::SUCCESS;
        } catch (AuthenticationException $e) {
            $message = 'Manual Scores - Datastore reconciliation - Authentication failed: ' . $e->getMessage();
            $io->error($message);
            $this->logger->error($message);

            return Command::FAILURE;
        } catch (Throwable $e) {
            $message = 'Manual Scores - Datastore reconciliation - An error occurred during the reconciliation process: ' . $e->getMessage();
            $io->error($message);
            $this->logger->error($message);

            return Command::FAILURE;
        }
    }
}
