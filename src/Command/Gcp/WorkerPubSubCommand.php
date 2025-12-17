<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Command\Gcp;

use JsonException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Exception\RuntimeException;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\StreamableInputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Messenger\HandleTrait;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\ReceivedStamp;
use Symfony\Component\Messenger\Transport\Serialization\SerializerInterface;
use Throwable;

class WorkerPubSubCommand extends Command
{
    use HandleTrait;

    public const NAME = 'ms:worker:pubsub';

    public function __construct(
        private readonly SerializerInterface $envelopeSerializer,
        MessageBusInterface                  $messageBus,
    ) {
        parent::__construct(self::NAME);

        $this->messageBus = $messageBus;
    }

    protected function configure(): void
    {
        $this->setDescription('PubSub Worker for sanctuary');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln('=> Pub/Sub Worker starting...');

        try {
            $inputStream = (($input instanceof StreamableInputInterface) ? $input->getStream() : null) ?? STDIN;
            stream_set_blocking($inputStream, true);
            $inputStream = stream_get_contents($inputStream);

            if (!$inputStream) {
                throw new RuntimeException('This command requires STDIN stream payload');
            }

            $rawEnvelope = json_decode($inputStream, true, 512, JSON_THROW_ON_ERROR);

            $envelope = $this->envelopeSerializer->decode($rawEnvelope);

            $output->writeln(sprintf('Message "%s" is being handled...', get_class($envelope->getMessage())));

            $this->handle($envelope->with(new ReceivedStamp('gps')));

            $output->writeln(sprintf('Message "%s" is successfully handled.', get_class($envelope->getMessage())));

            return Command::SUCCESS;
        } catch (JsonException $exception) {
            $output->writeln(sprintf('Invalid JSON payload: %s', $exception->getMessage()));

            return Command::FAILURE;
        } catch (Throwable $exception) {
            $output->writeln(sprintf('Unexpected Error: %s', $exception->getMessage()));

            return Command::FAILURE;
        } finally {
            $output->writeln('=> Pub/Sub Worker finished.');
        }
    }
}
