<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Command\Scores;

use App\Repository\ItemAttemptRepository;
use App\Service\Task\TaskSubmitter;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Throwable;

class SubmitScoresCommand extends Command
{
    public const NAME = 'ms:scores:submit';
    private const ARGUMENT_TASK_TYPE = 'taskType';
    private const ALLOWED_TASK_TYPES = ['scoring', 'review', 'priority'];
    private const OPTION_DELIVERY_EXECUTION_IDS = 'deliveryExecutionIds';
    private const OPTION_DELIVERY_IDS = 'deliveryIds';

    private readonly SymfonyStyle $io;
    private int $totalSuccess = 0;
    private int $totalFailed = 0;
    private array $failedIds = [];
    public function __construct(
        private readonly TaskSubmitter $taskSubmitter,
        private readonly ItemAttemptRepository $itemAttemptRepository,
    ) {
        parent::__construct(self::NAME);
    }

    protected function configure(): void
    {
        $this
            ->setDescription('Submit Scores Command')
            ->setHelp('This command allows to submit all tasks related to given delivery execution id or delivery')
            ->addArgument(self::ARGUMENT_TASK_TYPE, InputArgument::REQUIRED, 'TaskType [scoring,review,priority] to be submitted')
            ->addOption(
                self::OPTION_DELIVERY_EXECUTION_IDS,
                null,
                InputOption::VALUE_OPTIONAL|InputOption::VALUE_IS_ARRAY,
                'TAO Delivery execution ids to be submitted, multiple values allowed'
            )
            ->addOption(
                self::OPTION_DELIVERY_IDS,
                null,
                InputOption::VALUE_OPTIONAL|InputOption::VALUE_IS_ARRAY,
                'Delivery ids - all related delivery execution ids will be submitted, multiple values allowed');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->io = new SymfonyStyle($input, $output);

        $taskType             = $input->getArgument(self::ARGUMENT_TASK_TYPE);
        $deliveryExecutionIds = array_unique(array_filter($input->getOption(self::OPTION_DELIVERY_EXECUTION_IDS)));
        $deliveryIds          = array_unique(array_filter($input->getOption(self::OPTION_DELIVERY_IDS)));

        if (!in_array($taskType,self::ALLOWED_TASK_TYPES)) {
            $this->io->error(
                sprintf(
                    'Invalid task type provided: `%s`. Allowed task types are [%s]',
                    $taskType,
                    implode(',', self::ALLOWED_TASK_TYPES))
            );

            return self::FAILURE;
        }

        if($deliveryIds && $deliveryExecutionIds) {
            $this->io->error(
                sprintf(
                    'Only one option is allowed, please specify either list of `%s` or `%s`',
                    self::OPTION_DELIVERY_EXECUTION_IDS,
                    self::OPTION_DELIVERY_IDS)
            );

            return self::FAILURE;
        } else if(!$deliveryIds && !$deliveryExecutionIds) {
            $this->io->error(
                sprintf(
                    'At least one option is required, please specify either list of `%s` or `%s`, no list or empty list provided',
                    self::OPTION_DELIVERY_EXECUTION_IDS,
                    self::OPTION_DELIVERY_IDS)
            );

            return self::FAILURE;
        }

        if ($deliveryIds) {
            $this->io->title(
                sprintf(
                    'Sending scores started for %d `%s` for taskType `%s`',
                    count($deliveryIds),
                    self::OPTION_DELIVERY_IDS,
                    $taskType)
            );

            $this->sendFromDeliveryIds($deliveryIds, $taskType);
        } else if ($deliveryExecutionIds) {
            $this->io->title(
                sprintf(
                    'Sending scores started for %d `%s` for taskType `%s`',
                    count($deliveryExecutionIds),
                    self::OPTION_DELIVERY_EXECUTION_IDS,
                    $taskType)
            );
            $this->sendFromDeliveryExecutionIds($deliveryExecutionIds, $taskType);
        }

        $this->io->success(sprintf('Successfully sent scores related to %s deliveryExecutions', $this->totalSuccess));

        if (!empty($this->failedIds)) {
            $this->io->warning(
                sprintf(
                    'Failed to send scores for %s deliveryExecutionIds',
                    count($this->failedIds)
                )
            );
            $this->io->table(['taoDeliveryExecutionId', 'error message'], $this->failedIds);
        }

        $this->io->success('Done sending scores');

        return self::SUCCESS;
    }

    private function sendFromDeliveryIds(array $deliveryIds, string $taskType): void
    {
        foreach ($deliveryIds as $deliveryId) {
            $deliveryExecutionIds = $this->itemAttemptRepository->getAllTaoDeliveryExecutionIdsByDeliveryId($deliveryId);
            $this->io->info(sprintf('Found %s delivery executions for delivery `%s`, sending started ...', count($deliveryExecutionIds), $deliveryId));
            $this->sendFromDeliveryExecutionIds($deliveryExecutionIds,$taskType);
            $this->io->info(sprintf('Sending scores for delivery `%s` finished...', $deliveryId));
        }
    }
    private function sendFromDeliveryExecutionIds(array $deliveryExecutionIds, string $taskType): void
    {
        $taskType = $taskType === 'priority' ? null : $taskType;

        $this->io->progressStart(count($deliveryExecutionIds));

        foreach ($deliveryExecutionIds as $deliveryExecutionId) {
            try {
                $this->taskSubmitter->submitTasksByDeliveryExecutionId($deliveryExecutionId, $taskType);
                $this->totalSuccess++;
            }
            catch (Throwable $e) {
                $this->failedIds[] = [$deliveryExecutionId, $e->getMessage()];
                $this->totalFailed++;
            }
            $this->io->progressAdvance();
        }
        $this->io->progressFinish();
    }
}
