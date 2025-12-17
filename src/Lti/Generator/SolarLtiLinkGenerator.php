<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Lti\Generator;

use App\Domain\Entity\Task;
use App\Lti\Model\LtiLink;
use OAT\Library\EnvironmentManagementClient\Repository\ConfigurationRepositoryInterface;
use OAT\Library\Lti1p3Core\Exception\LtiExceptionInterface;
use OAT\Library\Lti1p3Core\Message\Launch\Builder\PlatformOriginatingLaunchBuilder;
use OAT\Library\Lti1p3Core\Message\LtiMessageInterface;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayloadInterface;
use OAT\Library\Lti1p3Core\Registration\RegistrationInterface;
use OAT\Library\Lti1p3Core\Registration\RegistrationRepositoryInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Throwable;

class SolarLtiLinkGenerator implements LtiLinkGeneratorInterface
{
    private const DELIVER_REGISTRATION_ID = 'scoring-deliver.registration_id';
    private const DELIVERY_SETTINGS_ITEM_ID = 'deliverySettings.item.id';
    private const DELIVERY_SETTINGS_REVIEW_EXECUTION_ID =  'deliverySettings.review.deliveryExecutionId';
    public const PARAMETER_LTI_CLIENT_ID = 'ltiClientId';
    public const PARAMETER_LTI_LOCALE = 'ltiLocale';

    public function __construct(
        private readonly RegistrationRepositoryInterface  $registrationRepository,
        private readonly ConfigurationRepositoryInterface $configurationRepository,
        private readonly PlatformOriginatingLaunchBuilder $launchBuilder,
        private readonly string                           $solarDeliverBaseUrl,
        private readonly ParameterBagInterface            $parameterBag,
    ) {
    }

    /**
     * @throws LtiExceptionInterface
     */
    public function generate(Task $task, array $parameters): LtiLink
    {
        $configuration = $this->configurationRepository->find(
            $task->getItem()->getTenantId(),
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
            $task->getItem()->getTaoDeliveryId()
        );

        $assignee = $task->getUserId();
        if (null === $assignee) {
            throw new LtiLinkGeneratorException(
                sprintf('Task %s does not have an assignee', $task->getId()->asString())
            );
        }

        $loginHint = json_encode([
            'assignee' => $assignee,
            'tenant' => $task->getItem()->getTenantId(),
            'test_taker_id' => $task->getItemAttempt()->getTaoTestTakerId(),
        ]);

        $message = $this->getLtiMessage(
            $registration,
            $targetLink,
            $loginHint,
            $task,
            $parameters[self::PARAMETER_LTI_LOCALE] ?? null
        );

        return new LtiLink(
            $message->getUrl(),
            $message->getParameters()->all()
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
        string $loginHint,
        Task $task,
        string $locale = null
    ): LtiMessageInterface {
        $optionalClaims = [
            LtiMessagePayloadInterface::CLAIM_LTI_RESOURCE_LINK => [
                'id' => $task->getItem()->getTaoDeliveryId(),
            ],
            LtiMessagePayloadInterface::CLAIM_LTI_CUSTOM => $this->getCustomClaims($task),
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
            $loginHint,
            null,
            [
                'http://purl.imsglobal.org/vocab/lis/v2/membership#Instructor',
            ],
            $optionalClaims
        );
    }

    private function getCustomClaims(Task $task): array
    {
        return array_merge(
            [
                self::DELIVERY_SETTINGS_ITEM_ID => $task->getItem()->getQtiIdentifier(),
                self::DELIVERY_SETTINGS_REVIEW_EXECUTION_ID => $task->getItemAttempt()->getTaoDeliveryExecutionId(),
            ],
            $this->getCustomClaimsFromParameters(),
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
