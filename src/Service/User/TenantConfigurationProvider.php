<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\User;

use JetBrains\PhpStorm\ArrayShape;
use OAT\Library\EnvironmentManagementClient\Repository\ConfigurationRepositoryInterface;
use OAT\Library\EnvironmentManagementClient\Repository\FeatureFlagRepositoryInterface;
use Psr\Log\LoggerInterface;
use Throwable;

class TenantConfigurationProvider
{
    public const PARAM_IS_SUGGESTED_SCORING_ENABLED = 'isSuggestedScoringEnabled';
    public const PARAM_IS_MARK_AS_SUSPICIOUS_FOR_CHEATING_ENABLED = 'isMarkAsSuspiciousForCheatingEnabled';
    public const PARAM_IS_MARK_AS_NOT_ENOUGH_BASIS_FOR_ASSESSMENT = 'isMarkAsNotEnoughBasisForAssessment';
    public const PARAM_IS_ITEM_REVIEW_MARKING_SYMBOLS_ENABLED = 'is_item_review_marking_symbols_enabled';
    public const PARAM_IS_ITEM_REVIEW_HIGHLIGHTER_ENABLED = 'is_item_review_highlighter_enabled';
    public const PARAM_IS_ACTIVITY_LOG_ENABLED = 'is_activity_log_enabled';
    private const PARAM_TENANT_TYPE = 'tenantType';
    private const PARAM_USERPILOT = 'userpilot';
    private const PARAM_COOKIE_POLICY = 'cookiePolicy';

    public function __construct(
        private ConfigurationRepositoryInterface $configurationRepository,
        private readonly FeatureFlagRepositoryInterface $featureFlagRepository,
        private LoggerInterface $logger
    ) {
    }

    #[ArrayShape([
        self::PARAM_IS_SUGGESTED_SCORING_ENABLED => "bool",
        self::PARAM_IS_MARK_AS_SUSPICIOUS_FOR_CHEATING_ENABLED => "bool",
        self::PARAM_IS_MARK_AS_NOT_ENOUGH_BASIS_FOR_ASSESSMENT => "bool",
        self::PARAM_IS_ITEM_REVIEW_MARKING_SYMBOLS_ENABLED => "bool",
        self::PARAM_IS_ITEM_REVIEW_HIGHLIGHTER_ENABLED => "bool",
        self::PARAM_IS_ACTIVITY_LOG_ENABLED => "bool",
        self::PARAM_TENANT_TYPE => "string",
        self::PARAM_USERPILOT => "array",
        self::PARAM_COOKIE_POLICY => "array",
    ])]
    public function getConfiguration(string $tenantId): array
    {
        try {
            $thirdParty = $this->configurationRepository->find(
                $tenantId,
                'thirdParty',
            )->getArrayValue();
        } catch (Throwable) {
            $thirdParty = [];
        }

        try {
            $cookiePolicy = $this->configurationRepository->find(
                $tenantId,
                'cookiePolicy',
            )->getArrayValue();
        } catch (Throwable) {
            $cookiePolicy = [];
        }

        return [
            self::PARAM_IS_SUGGESTED_SCORING_ENABLED => filter_var(
                $this->featureFlagRepository->find(
                    $tenantId,
                    sprintf('ms.%s', self::PARAM_IS_SUGGESTED_SCORING_ENABLED),
                )->getValue(),
                FILTER_VALIDATE_BOOLEAN
            ),
            self::PARAM_IS_MARK_AS_SUSPICIOUS_FOR_CHEATING_ENABLED => filter_var(
                $this->getFlag($tenantId, self::PARAM_IS_MARK_AS_SUSPICIOUS_FOR_CHEATING_ENABLED, false),
                FILTER_VALIDATE_BOOLEAN
            ),
            self::PARAM_IS_MARK_AS_NOT_ENOUGH_BASIS_FOR_ASSESSMENT => filter_var(
                $this->getFlag($tenantId, self::PARAM_IS_MARK_AS_NOT_ENOUGH_BASIS_FOR_ASSESSMENT, false),
                FILTER_VALIDATE_BOOLEAN
            ),
            self::PARAM_IS_ITEM_REVIEW_MARKING_SYMBOLS_ENABLED => filter_var(
                $this->getFlag($tenantId, self::PARAM_IS_ITEM_REVIEW_MARKING_SYMBOLS_ENABLED, false),
                FILTER_VALIDATE_BOOLEAN
            ),
            self::PARAM_IS_ITEM_REVIEW_HIGHLIGHTER_ENABLED => filter_var(
                $this->getFlag($tenantId, self::PARAM_IS_ITEM_REVIEW_HIGHLIGHTER_ENABLED, false),
                FILTER_VALIDATE_BOOLEAN
            ),
            self::PARAM_IS_ACTIVITY_LOG_ENABLED => filter_var(
                $this->getFlag($tenantId, self::PARAM_IS_ACTIVITY_LOG_ENABLED, false),
                FILTER_VALIDATE_BOOLEAN
            ),
            self::PARAM_TENANT_TYPE => $this->configurationRepository->find(
                $tenantId,
                'deliver_type',
            )->getStringValue(),
            self::PARAM_USERPILOT => $thirdParty['userpilot'] ?? [],
            self::PARAM_COOKIE_POLICY => $cookiePolicy,
        ];
    }


    public function getFlag(string $tenantId, string $flagName, mixed $defaultValue): mixed
    {
        try {
            return $this->featureFlagRepository->find(
                $tenantId,
                sprintf('ms.%s', $flagName),
            )->getValue();
        } catch (Throwable $exception) {
            $this->logger->info(
                sprintf(
                    'Feature flag "%s" does not exist for tenant "%s", returning default value, message: "%s"',
                    $flagName,
                    $tenantId,
                    $exception->getMessage()
                )
            );
        }

        return $defaultValue;
    }
}
