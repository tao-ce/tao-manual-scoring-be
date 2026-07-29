<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\User;

use App\Service\User\TenantConfigurationProvider;
use Exception;
use OAT\Library\EnvironmentManagementClient\Model\Configuration;
use PHPUnit\Framework\TestCase;
use OAT\Library\EnvironmentManagementClient\Model\FeatureFlag;
use OAT\Library\EnvironmentManagementClient\Repository\ConfigurationRepositoryInterface;
use OAT\Library\EnvironmentManagementClient\Repository\FeatureFlagRepositoryInterface;
use PHPUnit\Framework\MockObject\MockObject;
use Psr\Log\LoggerInterface;

class TenantConfigurationProviderTest extends TestCase
{
    /** @var FeatureFlagRepositoryInterface|MockObject */
    private $featureFlagRepositoryMock;

    /** @var ConfigurationRepositoryInterface|MockObject */
    private $configurationRepositoryMock;

    /** @var LoggerInterface|MockObject */
    private $logger;

    /** @var TenantConfigurationProvider */
    private $subject;

    protected function setUp(): void
    {
        $this->featureFlagRepositoryMock = $this->createMock(FeatureFlagRepositoryInterface::class);
        $this->configurationRepositoryMock = $this->createMock(ConfigurationRepositoryInterface::class);
        $this->logger = $this->createMock(LoggerInterface::class);

        $this->subject = new TenantConfigurationProvider($this->configurationRepositoryMock, $this->featureFlagRepositoryMock, $this->logger);
    }

    public function testItConvertsBooleanValue(): void
    {
        $isSuggestedScoringEnabledFeatureFlag = new FeatureFlag($this->getIsSuggestedScoringEnabledFlagName(), 'false');
        $isSuspiciousScoringEnabledFeatureFlag = new FeatureFlag($this->getIsSuspiciousScoringEnabledFlagName(), 'true');
        $isNotEnoughBasisForAssessmentFeatureFlag = new FeatureFlag($this->getIsNotEnoughBasisForAssessmentFlagName(), 'true');
        $isItemReviewMarkingSymbolsEnabledFeatureFlag = new FeatureFlag($this->getIsItemReviewMarkingSymbolsEnabledFlagName(), 'true');
        $isItemReviewHighlighterEnabledFeatureFlag = new FeatureFlag($this->getIsItemReviewHighlighterEnabledFlagName(), 'false');
        $isActivityLogEnabledFeatureFlag = new FeatureFlag($this->getIsActivityLogEnabledFlagName(), 'true');
        $deliverTypeConfig = new Configuration('deliver_type', 'some_value');
        $thirdPartyConfig = new Configuration('thirdParty', ['userpilot' => ['token' => 'test-token']]);
        $cookiePolicyConfig = new Configuration('cookiePolicy',
            ['privacyPolicyLink' => 'https://example.com/privacy',
             'cookiePolicyLink' => 'https://example.com/cookies']);

        $tenantId = 'tenant';
        $this->featureFlagRepositoryMock
            ->expects($this->exactly(6))
            ->method('find')
            ->willReturnMap([
                [
                    $tenantId,
                    $this->getIsSuggestedScoringEnabledFlagName(),
                    $isSuggestedScoringEnabledFeatureFlag,
                ],
                [
                    $tenantId,
                    $this->getIsSuspiciousScoringEnabledFlagName(),
                    $isSuspiciousScoringEnabledFeatureFlag,
                ],
                [
                    $tenantId,
                    $this->getIsNotEnoughBasisForAssessmentFlagName(),
                    $isNotEnoughBasisForAssessmentFeatureFlag,
                ],
                [
                    $tenantId,
                    $this->getIsItemReviewMarkingSymbolsEnabledFlagName(),
                    $isItemReviewMarkingSymbolsEnabledFeatureFlag,
                ],
                [
                    $tenantId,
                    $this->getIsItemReviewHighlighterEnabledFlagName(),
                    $isItemReviewHighlighterEnabledFeatureFlag,
                ],
                [
                    $tenantId,
                    $this->getIsActivityLogEnabledFlagName(),
                    $isActivityLogEnabledFeatureFlag,
                ]
            ]);

        $this->configurationRepositoryMock
            ->expects($this->atLeastOnce())
            ->method('find')
            ->willReturnMap([
                [$tenantId, 'deliver_type', $deliverTypeConfig],
                [$tenantId, 'thirdParty', $thirdPartyConfig],
                [$tenantId, 'cookiePolicy', $cookiePolicyConfig],
            ]);

        $this->assertSame(
            [
                TenantConfigurationProvider::PARAM_IS_SUGGESTED_SCORING_ENABLED => false,
                TenantConfigurationProvider::PARAM_IS_MARK_AS_SUSPICIOUS_FOR_CHEATING_ENABLED => true,
                TenantConfigurationProvider::PARAM_IS_MARK_AS_NOT_ENOUGH_BASIS_FOR_ASSESSMENT => true,
                TenantConfigurationProvider::PARAM_IS_ITEM_REVIEW_MARKING_SYMBOLS_ENABLED => true,
                TenantConfigurationProvider::PARAM_IS_ITEM_REVIEW_HIGHLIGHTER_ENABLED => false,
                TenantConfigurationProvider::PARAM_IS_ACTIVITY_LOG_ENABLED => true,
                'tenantType' => 'some_value',
                'userpilot' => ['token' => 'test-token'],
                'cookiePolicy' => [
                    'privacyPolicyLink' => 'https://example.com/privacy',
                    'cookiePolicyLink' => 'https://example.com/cookies',]
            ],
            $this->subject->getConfiguration($tenantId)
        );
    }

    public function testItHandlesMissingThirdPartyConfiguration(): void
    {
        $isSuggestedScoringEnabledFeatureFlag = new FeatureFlag($this->getIsSuggestedScoringEnabledFlagName(), 'false');
        $isSuspiciousScoringEnabledFeatureFlag = new FeatureFlag($this->getIsSuspiciousScoringEnabledFlagName(), 'false');
        $isNotEnoughBasisForAssessmentFeatureFlag = new FeatureFlag($this->getIsNotEnoughBasisForAssessmentFlagName(), 'false');
        $isItemReviewMarkingSymbolsEnabledFeatureFlag = new FeatureFlag($this->getIsItemReviewMarkingSymbolsEnabledFlagName(), 'false');
        $isItemReviewHighlighterEnabledFeatureFlag = new FeatureFlag($this->getIsItemReviewHighlighterEnabledFlagName(), 'false');
        $isActivityLogEnabledFeatureFlag = new FeatureFlag($this->getIsActivityLogEnabledFlagName(), 'false');
        $deliverTypeConfig = new Configuration('deliver_type', 'some_value');
        $cookiePolicyConfig = new Configuration('cookiePolicy', [
            'privacyPolicyLink' => 'https://example.com/privacy',
            'cookiePolicyLink' => 'https://example.com/cookies',
        ]);

        $tenantId = 'tenant';
        $this->featureFlagRepositoryMock
            ->expects($this->exactly(6))
            ->method('find')
            ->willReturnMap([
                [
                    $tenantId,
                    $this->getIsSuggestedScoringEnabledFlagName(),
                    $isSuggestedScoringEnabledFeatureFlag,
                ],
                [
                    $tenantId,
                    $this->getIsSuspiciousScoringEnabledFlagName(),
                    $isSuspiciousScoringEnabledFeatureFlag,
                ],
                [
                    $tenantId,
                    $this->getIsNotEnoughBasisForAssessmentFlagName(),
                    $isNotEnoughBasisForAssessmentFeatureFlag,
                ],
                [
                    $tenantId,
                    $this->getIsItemReviewMarkingSymbolsEnabledFlagName(),
                    $isItemReviewMarkingSymbolsEnabledFeatureFlag,
                ],
                [
                    $tenantId,
                    $this->getIsItemReviewHighlighterEnabledFlagName(),
                    $isItemReviewHighlighterEnabledFeatureFlag,
                ],
                [
                    $tenantId,
                    $this->getIsActivityLogEnabledFlagName(),
                    $isActivityLogEnabledFeatureFlag,
                ]
            ]);

        $this->configurationRepositoryMock
            ->expects($this->exactly(3))
            ->method('find')
            ->willReturnCallback(function ($tenantId, $key) use ($deliverTypeConfig, $cookiePolicyConfig) {
                return match ($key) {
                'deliver_type' => $deliverTypeConfig,
                'cookiePolicy' => $cookiePolicyConfig,
                'thirdParty' => throw new Exception('Not found'),
            };
        });

        $this->assertSame(
            [
                TenantConfigurationProvider::PARAM_IS_SUGGESTED_SCORING_ENABLED => false,
                TenantConfigurationProvider::PARAM_IS_MARK_AS_SUSPICIOUS_FOR_CHEATING_ENABLED => false,
                TenantConfigurationProvider::PARAM_IS_MARK_AS_NOT_ENOUGH_BASIS_FOR_ASSESSMENT => false,
                TenantConfigurationProvider::PARAM_IS_ITEM_REVIEW_MARKING_SYMBOLS_ENABLED => false,
                TenantConfigurationProvider::PARAM_IS_ITEM_REVIEW_HIGHLIGHTER_ENABLED => false,
                TenantConfigurationProvider::PARAM_IS_ACTIVITY_LOG_ENABLED => false,
                'tenantType' => 'some_value',
                'userpilot' => [],
                'cookiePolicy' => [
                    'privacyPolicyLink' => 'https://example.com/privacy',
                    'cookiePolicyLink' => 'https://example.com/cookies',
                ]
            ],
            $this->subject->getConfiguration($tenantId)
        );
    }

    public function testItHandlesMissingCookiePolicyConfiguration(): void
    {
        $featureFlag = new FeatureFlag('ms.isSuggestedScoringEnabled', 'true');
        $deliverTypeConfig = new Configuration('deliver_type', 'some_value');
        $thirdPartyConfig = new Configuration('thirdParty', ['userpilot' => ['token' => 'test-token']]);

        $tenantId = 'tenant';

        $this->featureFlagRepositoryMock
            ->expects($this->exactly(6))
            ->method('find')
            ->willReturnMap([
                [
                    $tenantId,
                    $this->getIsSuggestedScoringEnabledFlagName(),
                    $featureFlag,
                ],
                [
                    $tenantId,
                    $this->getIsSuspiciousScoringEnabledFlagName(),
                    new FeatureFlag($this->getIsSuspiciousScoringEnabledFlagName(), 'false'),
                ],
                [
                    $tenantId,
                    $this->getIsNotEnoughBasisForAssessmentFlagName(),
                    new FeatureFlag($this->getIsNotEnoughBasisForAssessmentFlagName(), 'false'),
                ],
                [
                    $tenantId,
                    $this->getIsItemReviewMarkingSymbolsEnabledFlagName(),
                    new FeatureFlag($this->getIsItemReviewMarkingSymbolsEnabledFlagName(), 'false'),
                ],
                [
                    $tenantId,
                    $this->getIsItemReviewHighlighterEnabledFlagName(),
                    new FeatureFlag($this->getIsItemReviewHighlighterEnabledFlagName(), 'false'),
                ],
                [
                    $tenantId,
                    $this->getIsActivityLogEnabledFlagName(),
                    new FeatureFlag($this->getIsActivityLogEnabledFlagName(), 'false'),
                ]
            ]);

        $this->configurationRepositoryMock
            ->expects($this->exactly(3))
            ->method('find')
            ->willReturnCallback(function ($tenantId, $key) use ($deliverTypeConfig, $thirdPartyConfig) {
                return match ($key) {
                    'deliver_type' => $deliverTypeConfig,
                    'thirdParty' => $thirdPartyConfig,
                    'cookiePolicy' => throw new Exception('Not found'),
                };
            });

        $this->assertSame(
            [
                'isSuggestedScoringEnabled' => true,
                'isMarkAsSuspiciousForCheatingEnabled' => false,
                'isMarkAsNotEnoughBasisForAssessment' => false,
                'is_item_review_marking_symbols_enabled' => false,
                'is_item_review_highlighter_enabled' => false,
                'is_activity_log_enabled' => false,
                'tenantType' => 'some_value',
                'userpilot' => ['token' => 'test-token'],
                'cookiePolicy' => [],
            ],
            $this->subject->getConfiguration($tenantId)
        );
    }

    private function getIsSuspiciousScoringEnabledFlagName(): string
    {
        return sprintf('ms.%s', TenantConfigurationProvider::PARAM_IS_MARK_AS_SUSPICIOUS_FOR_CHEATING_ENABLED);
    }

    private function getIsNotEnoughBasisForAssessmentFlagName(): string
    {
        return sprintf('ms.%s', TenantConfigurationProvider::PARAM_IS_MARK_AS_NOT_ENOUGH_BASIS_FOR_ASSESSMENT);
    }

    private function getIsSuggestedScoringEnabledFlagName(): string
    {
        return sprintf('ms.%s', TenantConfigurationProvider::PARAM_IS_SUGGESTED_SCORING_ENABLED);
    }

    private function getIsItemReviewMarkingSymbolsEnabledFlagName(): string
    {
        return sprintf('ms.%s', TenantConfigurationProvider::PARAM_IS_ITEM_REVIEW_MARKING_SYMBOLS_ENABLED);
    }

    private function getIsItemReviewHighlighterEnabledFlagName(): string
    {
        return sprintf('ms.%s', TenantConfigurationProvider::PARAM_IS_ITEM_REVIEW_HIGHLIGHTER_ENABLED);
    }

    private function getIsActivityLogEnabledFlagName(): string
    {
        return sprintf('ms.%s', TenantConfigurationProvider::PARAM_IS_ACTIVITY_LOG_ENABLED);
    }
}
