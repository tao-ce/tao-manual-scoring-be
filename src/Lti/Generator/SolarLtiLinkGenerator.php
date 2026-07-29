<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2026 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Lti\Generator;

use App\Domain\Entity\Task;
use App\Domain\Exception\SessionTokenNotFoundException;
use App\Domain\ValueObject\Id\SessionTokenId;
use App\Lti\Model\LtiLink;
use App\Repository\SessionTokenRepository;
use OAT\Library\EnvironmentManagementClient\Repository\ConfigurationRepositoryInterface;
use OAT\Library\Lti1p3Core\Exception\LtiExceptionInterface;
use OAT\Library\Lti1p3Core\Message\Launch\Builder\PlatformOriginatingLaunchBuilder;
use OAT\Library\Lti1p3Core\Message\LtiMessageInterface;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayloadInterface;
use OAT\Library\Lti1p3Core\Registration\RegistrationInterface;
use OAT\Library\Lti1p3Core\Registration\RegistrationRepositoryInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Throwable;

class SolarLtiLinkGenerator implements LtiLinkGeneratorInterface
{
    private const DELIVER_REGISTRATION_ID = 'scoring-deliver.registration_id';
    private const DELIVERY_SETTINGS_ITEM_ID = 'deliverySettings.item.id';
    private const DELIVERY_SETTINGS_SCORER_ID = 'deliverySettings.scorer.id';
    private const DELIVERY_SETTINGS_REVIEW_EXECUTION_ID =  'deliverySettings.review.deliveryExecutionId';
    private const DELIVERY_SETTINGS_REVIEW_ALL_IN_ONE = 'deliverySettings.review.allInOne';
    public const DELIVERY_SETTINGS_PLUGINS = 'deliverySettings.plugins';
    public const PARAMETER_LTI_CLIENT_ID = 'ltiClientId';
    public const PARAMETER_LTI_LOCALE = 'ltiLocale';
    public const INLINE_COMMENTS_MODE_READ = '{"inlineComments":{"mode":["read"]},"markingSymbols":{"mode":["read"]}}';

    public function __construct(
        private readonly RegistrationRepositoryInterface  $registrationRepository,
        private readonly ConfigurationRepositoryInterface $configurationRepository,
        private readonly SessionTokenRepository $sessionTokenRepository,
        private readonly PlatformOriginatingLaunchBuilder $launchBuilder,
        private readonly string                           $solarDeliverBaseUrl,
        private readonly ParameterBagInterface            $parameterBag,
        private readonly LoggerInterface                  $logger
    ) {
    }

    /**
     * @throws LtiExceptionInterface
     */
    public function generate(Task $task, array $parameters, string $scorerId, bool $isReadOnly = false): LtiLink
    {
        $tenantId = $task->getTenantId();
        $configuration = $this->configurationRepository->find(
            $tenantId,
            self::DELIVER_REGISTRATION_ID
        );
        $registration = $this->registrationRepository->find($configuration->getStringValue());

        if (null === $registration) {
            throw new LtiLinkGeneratorException(sprintf(
                'Registration not found [%s] [%s]',
                $this->solarDeliverBaseUrl,
                $parameters[self::PARAMETER_LTI_CLIENT_ID]
            ));
        }

        $targetLink = sprintf(
            $registration->getTool()->getLaunchUrl() . '/%s',
            $task->getTaoDeliveryId()
        );

        $assignee = $task->getUserId();
        if (null === $assignee) {
            throw new LtiLinkGeneratorException(
                sprintf('Task %s does not have an assignee', $task->getId()->asString())
            );
        }



        $message = $this->getLtiMessage(
            $registration,
            $targetLink,
            $assignee,
            $task,
            $scorerId,
            $isReadOnly,
            $parameters[self::PARAMETER_LTI_LOCALE] ?? null
        );

        return new LtiLink(
            $message->getUrl(),
            $message->getParameters()->all(),
            $scorerId,
            $isReadOnly
        );
    }

    public function isSatisfiedBy(string $tenantType): bool
    {
        return true;
    }

    /**
     * @throws LtiExceptionInterface
     */
    private function getLtiMessage(
        RegistrationInterface $registration,
        string $targetLink,
        string $assignee,
        Task $task,
        string $scorerId,
        bool $isReadOnly = false,
        ?string $locale = null
    ): LtiMessageInterface {
        $optionalClaims = [
            LtiMessagePayloadInterface::CLAIM_LTI_RESOURCE_LINK => [
                'id' => $task->getTaoDeliveryId(),
            ],
            LtiMessagePayloadInterface::CLAIM_LTI_CUSTOM => $this->getCustomClaims($task, $scorerId, $isReadOnly),
            'assignee' => $assignee,
            'tenant' => $task->getTenantId(),
            'test_taker_id' => $task->getTaoTestTakerId(),
        ];

        if (null !== $locale) {
            $optionalClaims[LtiMessagePayloadInterface::CLAIM_LTI_LAUNCH_PRESENTATION] = [
                'locale' => $locale,
            ];
        }

        return $this->launchBuilder->buildPlatformOriginatingLaunch(
            $registration,
            LtiMessageInterface::LTI_MESSAGE_TYPE_RESOURCE_LINK_REQUEST,
            $targetLink,
            json_encode(['type' => 'custom', 'assignee' => $assignee, 'tenant' => $task->getTenantId(), 'test_taker_id' => $task->getTaoTestTakerId()]),
            null,
            [
                'http://purl.imsglobal.org/vocab/lis/v2/membership#Instructor',
            ],
            $optionalClaims
        );
    }

    private function getCustomClaims(Task $task, string $scorerId, bool $isReadOnly = false): array
    {
        $deliverSettings = [
            self::DELIVERY_SETTINGS_REVIEW_EXECUTION_ID => $task->getTaoDeliveryExecutionId(),
        ];

        $sessionTokenData = [];
        try {
            $sessionToken = $this->sessionTokenRepository->findById(new SessionTokenId($task->getSessionTokenId()));
            $deliverSettings[self::DELIVERY_SETTINGS_REVIEW_ALL_IN_ONE] = $sessionToken->isScoringModeTest() || $sessionToken->isScoringModeAll();
            $sessionTokenData = $sessionToken->getData();
        } catch (SessionTokenNotFoundException $e) {
            $this->logger->error('Session token not found during SolarLtiLink generation.', ['sessionTokenId' => $task->getSessionTokenId()]);
        }

        if ($isReadOnly) {
            $deliverSettings[self::DELIVERY_SETTINGS_PLUGINS] = self::INLINE_COMMENTS_MODE_READ;
        }

        if ($task->getItemAttempt()) {
            $deliverSettings[self::DELIVERY_SETTINGS_ITEM_ID] = $task->getItem()->getQtiIdentifier();
        }

        $deliverSettings[self::DELIVERY_SETTINGS_SCORER_ID] = $scorerId;

        return array_merge(
            $deliverSettings,
            $this->getCustomClaimsFromParameters(),
            [
                'testTakerName' => $sessionTokenData['testTakerName'] ?? null,
                'isAnonymousScoring' => $sessionTokenData['isAnonymousScoring'] ?? false,
            ]
        );
    }

    private function getCustomClaimsFromParameters(): array
    {
        try {
            $customClaims = $this->parameterBag->get('lti1p3.custom_claims');
        } catch (Throwable $throwable) {
            return [];
        }

        return is_array($customClaims) ? $customClaims : [];
    }
}
