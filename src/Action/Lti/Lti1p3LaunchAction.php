<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Action\Lti;

use App\Domain\Entity\User;
use App\Lti\Launcher\Exception\LtiLauncherException;
use App\Lti\Launcher\LtiLauncher;
use Lcobucci\JWT\Token;
use Lcobucci\JWT\Token\RegisteredClaims;
use OAT\Bundle\EnvironmentManagementClientBundle\Http\ResponseHelper;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayloadInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

readonly class Lti1p3LaunchAction
{
    public function __construct(
        private ParameterBagInterface $parameterBag,
        private LtiLauncher           $launcher,
        private LoggerInterface       $logger,
        private ResponseHelper        $responseHelper,
    ) {
    }

    public function __invoke(
        Request $request,
        LtiMessagePayloadInterface $ltiMessagePayload,
        Token $accessToken,
    ): Response {
        try {
            $response = $this->launcher->launch($ltiMessagePayload);

            $msAppUrl = (string) $this->parameterBag->get('app.host');

            // Unified cookie domain resolution for nextgen, tao-ce, and any other domain:
            // simply use the host part as the cookie domain.
            $host = parse_url($msAppUrl, PHP_URL_HOST) ?? '';
            $cookieDomain = $host ?: null;

            return $this->responseHelper->withAuthorizationDetailsMarker(
                $response,
                current($accessToken->claims()->get(RegisteredClaims::AUDIENCE)),
                'refreshToken_ms_' . $ltiMessagePayload->getUserIdentity()->getIdentifier(),
                $ltiMessagePayload->getUserIdentity()->getIdentifier(),
                User::ROLE_LTI_USER,
                $cookieDomain
            );
        } catch (LtiLauncherException $exception) {
            $this->logger->error($exception->getMessage());

            throw new NotFoundHttpException($exception->getMessage());
        }
    }
}
