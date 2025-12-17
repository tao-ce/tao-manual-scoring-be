<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Lti\Launcher;

use App\Lti\Launcher\Exception\LtiLauncherException;
use App\Lti\Redirector\Exception\LtiRedirectorException;
use App\Lti\Redirector\LtiRedirector;
use App\Security\Session\Exception\SessionTokenCreatorException;
use App\Security\Session\SessionTokenCreator;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayloadInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;

class LtiLauncher
{
    private SessionTokenCreator $sessionTokenCreator;
    private LtiRedirector $ltiRedirector;
    private LoggerInterface $logger;

    public function __construct(
        SessionTokenCreator $sessionTokenCreator,
        LtiRedirector $ltiRedirector,
        LoggerInterface $logger
    ) {
        $this->sessionTokenCreator = $sessionTokenCreator;
        $this->ltiRedirector = $ltiRedirector;
        $this->logger = $logger;
    }

    public function launch(?LtiMessagePayloadInterface $payload): RedirectResponse
    {
        if (null === $payload) {
            throw LtiLauncherException::noPayload();
        }

        try {
            $sessionToken = $this->sessionTokenCreator
                ->createFromLtiMessagePayload($payload);
        } catch (SessionTokenCreatorException $exception) {
            $this->logger->debug(
                sprintf('[IRRECOVERABLE] %s', $exception->getMessage()),
                ['exception' => $exception]
            );

            throw LtiLauncherException::unableToCreateSessionToken();
        }

        try {
            return $this->ltiRedirector->redirect($sessionToken);
        } catch (LtiRedirectorException $exception) {
            $this->logger->debug('Unable to redirect', ['exception' => $exception]);
        }

        throw LtiLauncherException::fromLaunch();
    }
}
