<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Security\Session;

use App\Domain\Entity\SessionToken;
use App\Domain\Message\Event\SessionTokenCreatedEvent;
use App\Lti\Payload\Processor\Exception\LtiPayloadProcessorException;
use App\Lti\Payload\Processor\LtiPayloadProcessorRegistry;
use App\Repository\SessionTokenRepository;
use App\Security\Session\Exception\SessionTokenCreatorException;
use Doctrine\ORM\ORMException;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayloadInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\MessageBusInterface;

readonly class SessionTokenCreator
{
        public function __construct(
        private SessionTokenRepository      $sessionTokenRepository,
        private MessageBusInterface         $messageBus,
        private LtiPayloadProcessorRegistry $ltiPayloadProcessorRegistry,
        private LoggerInterface             $logger,
    ) {}

    /** @throws SessionTokenCreatorException */
    public function createFromLtiMessagePayload(LtiMessagePayloadInterface $payload): SessionToken
    {
        try {
            $sessionToken = new SessionToken();

            try {
                $this->ltiPayloadProcessorRegistry->process($payload, $sessionToken);
            } catch (LtiPayloadProcessorException $exception) {
                $this->logger->debug(
                    sprintf('[IRRECOVERABLE] %s', $exception->getMessage()),
                    ['data' => $sessionToken->getData(), 'payload' => $payload, 'exception' => $exception]
                );
            }

            $this->sessionTokenRepository->persist($sessionToken);
            $this->sessionTokenRepository->flush();

            $this->messageBus->dispatch(
                new SessionTokenCreatedEvent($sessionToken->getId())
            );

            return $sessionToken;
        } catch (ORMException $exception) {
            throw SessionTokenCreatorException::fromCreate($exception);
        }
    }
}
