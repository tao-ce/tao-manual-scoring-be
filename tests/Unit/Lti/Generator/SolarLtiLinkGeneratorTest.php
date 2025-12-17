<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Lti\Generator;

use App\Domain\Entity\ItemAttempt;
use App\Domain\Entity\Task;
use App\Domain\Entity\User;
use App\Lti\Generator\SolarLtiLinkGenerator;
use Exception;
use OAT\Library\EnvironmentManagementClient\Model\Configuration;
use OAT\Library\EnvironmentManagementClient\Repository\ConfigurationRepositoryInterface;
use OAT\Library\Lti1p3Core\Exception\LtiExceptionInterface;
use OAT\Library\Lti1p3Core\Message\Launch\Builder\PlatformOriginatingLaunchBuilder;
use OAT\Library\Lti1p3Core\Message\LtiMessage;
use OAT\Library\Lti1p3Core\Message\LtiMessageInterface;
use OAT\Library\Lti1p3Core\Registration\RegistrationInterface;
use OAT\Library\Lti1p3Core\Registration\RegistrationRepositoryInterface;
use OAT\Library\Lti1p3Core\Tool\ToolInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;

class SolarLtiLinkGeneratorTest extends TestCase
{
    private SolarLtiLinkGenerator $subject;
    private ParameterBag|MockObject $parameterBagMock;
    private User|MockObject $userMock;
    private Task|MockObject $taskMock;

    protected function setUp(): void
    {
        $this->parameterBagMock = $this->createMock(ParameterBag::class);
        $this->userMock = $this->createMock(User::class);
        $this->taskMock = $this->createMock(Task::class);

        $itemAttempt = $this->createMock(ItemAttempt::class);
        $repositoryMock = $this->createMock(RegistrationRepositoryInterface::class);

        $itemAttempt
            ->method('getTaoDeliveryExecutionId')
            ->willReturn('tao_delivery_execution_id');

        $this->taskMock
            ->method('getItemAttempt')
            ->willReturn($itemAttempt);

        $toolMock = $this->createMock(ToolInterface::class);
        $toolMock
            ->method('getLaunchUrl')
            ->willReturn('https://launch.url');

        $registrationMock = $this->createMock(RegistrationInterface::class);
        $registrationMock
            ->method('getTool')
            ->willReturn($toolMock);

        $builder = $this->createMock(PlatformOriginatingLaunchBuilder::class);
        $message = new LtiMessage('url', ['JWT' => ['some' => 'params']]);

        $builder
            ->method('buildPlatformOriginatingLaunch')
            ->with(
                $registrationMock,
                LtiMessageInterface::LTI_MESSAGE_TYPE_RESOURCE_LINK_REQUEST,
                'https://launch.url/',
                json_encode([
                    'assignee' => '',
                    'tenant' => '',
                    'test_taker_id' => '',
                ]),
                null,
                [
                    'http://purl.imsglobal.org/vocab/lis/v2/membership#Instructor',
                ],
                $this->isType('array')
            )
            ->willReturn($message);

        $configRepositoryMock = $this->createMock(ConfigurationRepositoryInterface::class);
        $configurationMock = $this->createMock(Configuration::class);
        $configurationMock->method('getStringValue')->willReturn('{"some": "params"}');
        $configRepositoryMock->method('find')->willReturn($configurationMock);
        $repositoryMock->method('find')->willReturn($registrationMock);

        $this->subject = new SolarLtiLinkGenerator(
            $repositoryMock,
            $configRepositoryMock,
            $builder,
            'delivery_Host',
            $this->parameterBagMock
        );
    }

    /**
     * @throws LtiExceptionInterface
     */
    public function testGenerate(): void
    {
        $this->parameterBagMock
            ->method('get')
            ->willReturn(['deliverySettings.review.enabled' => true]);

        $this->userMock->method('getUserName')->willReturn('username-1');

        $link = $this->subject->generate(
            $this->taskMock,
            [
                'deliveryId' => 'delivery_id',
                'itemRef' => 'item_ref',
                'ltiClientId' => 'lti_client_id',
                'ltiLocale' => 'lti_locale',
            ]
        );

        self::assertSame('url', $link->getUrl());
        self::assertSame(
            [
                'JWT' => [
                    'some' => 'params',
                ],
            ],
            $link->getParameters()
        );
    }

    /**
     * @throws LtiExceptionInterface
     */
    public function testParameterBagThrowException(): void
    {
        $this->parameterBagMock
            ->method('get')
            ->willThrowException(new Exception('lti1p3.custom_claims'));

        $link = $this->subject->generate(
            $this->taskMock,
            [
                'deliveryId' => 'delivery_id',
                'itemRef' => 'item_ref',
                'ltiClientId' => 'lti_client_id',
                'ltiLocale' => 'lti_locale',
            ]
        );

        self::assertSame('url', $link->getUrl());
        self::assertSame(
            [
                'JWT' => [
                    'some' => 'params',
                ],
            ],
            $link->getParameters()
        );
    }

    public function testIsSatisfy(): void
    {
        self::assertTrue($this->subject->isSatisfiedBy('DeliverSolar'));
    }
}
