<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Lti\Redirector;

use App\Domain\Entity\SessionToken;
use App\Lti\Payload\Processor\Validator\CustomClaimValidator;
use App\Lti\Redirector\Exception\LtiRedirectorException;
use App\Security\Session\SessionTokenCreator;
use App\Service\Tenant\TenantManager;
use Symfony\Component\HttpFoundation\RedirectResponse;

final class LtiRedirector
{
    private TenantManager $tenantManager;

    public function __construct(TenantManager $tenantManager)
    {
        $this->tenantManager = $tenantManager;
    }
    public function redirect(SessionToken $sessionToken): RedirectResponse
    {
        $redirectUrl = null;
        $userId = $sessionToken->getUserId();

        // If the user is anonymous, we can get the tenantId from the user
        if ($userId) {
            $redirectUrl = $this->tenantManager->getMSConfigurationsFromTenants(
                $sessionToken->getTenantId()
            )['static_url'] ?? null;
        }

        if (null === $redirectUrl) {
            throw LtiRedirectorException::fromMissingRedirectUrl();
        }

        return new RedirectResponse($this->urlBuilder($redirectUrl, $sessionToken));
    }

    private function urlBuilder($redirectUrl, $sessionToken): string {
        $url = sprintf(
            '%s/launch?session_token=%s&user=%s',
            rtrim($redirectUrl, '/'),
            $sessionToken->getId()->asString(),
            $sessionToken->getUserId()
        );

        if ($scoringMode = $sessionToken->getDatum(CustomClaimValidator::DATA_SCORING_MODE)) {
            $url = sprintf(
                '%s&%s=%s',
                $url,
                CustomClaimValidator::DATA_SCORING_MODE,
                $scoringMode
            );
        }

        return $url;
    }
}
