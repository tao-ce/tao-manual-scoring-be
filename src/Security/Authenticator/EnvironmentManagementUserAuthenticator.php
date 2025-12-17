<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Security\Authenticator;

use App\Domain\Entity\User;
use Lcobucci\JWT\Token\RegisteredClaims;
use OAT\Library\EnvironmentManagementClient\Http\JWTTokenExtractorInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bridge\PsrHttpMessage\HttpMessageFactoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;

class EnvironmentManagementUserAuthenticator extends AbstractEnvironmentManagementAuthenticator
{
    public function __construct(
        private readonly LoggerInterface             $logger,
        private readonly HttpMessageFactoryInterface $httpMessageFactory,
        private readonly JWTTokenExtractorInterface  $jwtTokenExtractor,
    ) {}

    public function authenticate(Request $request): Passport
    {
        if (!$request->headers->has('Authorization')) {
            throw new AuthenticationException('Authorization header is missing');
        }

        $this->logger->debug(sprintf('Request: %s', $request));

        $psrRequest = $this->httpMessageFactory->createRequest($request);
        $token = $this->jwtTokenExtractor->extract($psrRequest);

        $this->logger->debug(sprintf('Received token: %s', $token->toString()));

        $username = $token->claims()->get(RegisteredClaims::SUBJECT);

        return new SelfValidatingPassport(
            new UserBadge($username, function ($username) use ($token) {

                $roles = $token->claims()->get('roles');

                // TODO: because of role logic in User Entity, Workflow User role will be assign only if there wasn't any role defined previously. Need to refactor it later
                $filteredRoles = array_filter($roles, static function ($role) {
                    return $role !== 'ROLE_WORKFLOW_USER';
                });

                return new User($username, $filteredRoles);
            }),
        );
    }
}
