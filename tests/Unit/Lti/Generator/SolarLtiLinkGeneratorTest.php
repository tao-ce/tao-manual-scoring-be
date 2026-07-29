<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Lti\Generator;

use App\Domain\Entity\Item;
use App\Domain\Entity\ItemAttempt;
use App\Domain\Entity\SessionToken;
use App\Domain\Entity\Task;
use App\Domain\Entity\User;
use App\Domain\Exception\SessionTokenNotFoundException;
use App\Lti\Generator\SolarLtiLinkGenerator;
use App\Repository\SessionTokenRepository;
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
use Psr\Log\LoggerInterface;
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

        $item = $this->createMock(Item::class);
        $item->method('getQtiIdentifier')->willReturn('item-3');

        $itemAttempt = $this->createMock(ItemAttempt::class);
        $repositoryMock = $this->createMock(RegistrationRepositoryInterface::class);

        $itemAttempt
            ->method('getTaoDeliveryExecutionId')
            ->willReturn('tao_delivery_execution_id');

        $this->taskMock
            ->method('getItemAttempt')
            ->willReturn($itemAttempt);

        $this->taskMock
            ->method('getSessionTokenId')
            ->willReturn('sessionTokenId');

        $this->taskMock->method('getItem')->willReturn($item);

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
                    'type' => 'custom',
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
        $sessionTokenRepoMock = $this->createMock(SessionTokenRepository::class);
        $configurationMock->method('getStringValue')->willReturn('{"some": "params"}');
        $configRepositoryMock->method('find')->willReturn($configurationMock);
        $repositoryMock->method('find')->willReturn($registrationMock);

        $this->subject = new SolarLtiLinkGenerator(
            $repositoryMock,
            $configRepositoryMock,
            $sessionTokenRepoMock,
            $builder,
            'delivery_Host',
            $this->parameterBagMock,
            $this->createMock(LoggerInterface::class)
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
            ],
            'scorer1'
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
            ],
            'scorer1'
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

    /**
     * @throws LtiExceptionInterface
     */
    public function testGenerateIncludesAnonymousScoringClaimsFromSessionToken(): void
    {
        $sessionTokenRepoMock = $this->createMock(SessionTokenRepository::class);
        $sessionTokenMock = $this->createMock(SessionToken::class);

        $sessionTokenMock->method('getData')->willReturn([
            'testTakerName' => 'anon_abc123',
            'isAnonymousScoring' => true,
        ]);
        $sessionTokenMock->method('isScoringModeTest')->willReturn(false);
        $sessionTokenMock->method('isScoringModeAll')->willReturn(false);

        $sessionTokenRepoMock
            ->method('findById')
            ->willReturn($sessionTokenMock);

        $toolMock = $this->createMock(ToolInterface::class);
        $toolMock->method('getLaunchUrl')->willReturn('https://launch.url');

        $registrationMock = $this->createMock(RegistrationInterface::class);
        $registrationMock->method('getTool')->willReturn($toolMock);

        $repositoryMock = $this->createMock(RegistrationRepositoryInterface::class);
        $repositoryMock->method('find')->willReturn($registrationMock);

        $configRepositoryMock = $this->createMock(ConfigurationRepositoryInterface::class);
        $configurationMock = $this->createMock(\OAT\Library\EnvironmentManagementClient\Model\Configuration::class);
        $configurationMock->method('getStringValue')->willReturn('registration-id');
        $configRepositoryMock->method('find')->willReturn($configurationMock);

        $builder = $this->createMock(PlatformOriginatingLaunchBuilder::class);
        $message = new LtiMessage('url', ['JWT' => ['some' => 'params']]);

        $capturedClaims = null;
        $capturedLtiMessageHint = null;
        $builder
            ->method('buildPlatformOriginatingLaunch')
            ->willReturnCallback(function ($reg, $type, $target, $ltiMessageHint, $null, $roles, $claims) use ($message, &$capturedClaims, &$capturedLtiMessageHint) {
                $capturedLtiMessageHint = $ltiMessageHint;
                $capturedClaims = $claims;
                return $message;
            });

        $subject = new SolarLtiLinkGenerator(
            $repositoryMock,
            $configRepositoryMock,
            $sessionTokenRepoMock,
            $builder,
            'delivery_Host',
            $this->parameterBagMock,
            $this->createMock(LoggerInterface::class)
        );

        $subject->generate(
            $this->taskMock,
            [
                'deliveryId' => 'delivery_id',
                'itemRef' => 'item_ref',
                'ltiClientId' => 'lti_client_id',
                'ltiLocale' => 'lti_locale',
            ],
            'scorer1'
        );

        self::assertNotNull($capturedLtiMessageHint);
        self::assertSame(
            json_encode([
                'type' => 'custom',
                'assignee' => '',
                'tenant' => '',
                'test_taker_id' => '',
            ]),
            $capturedLtiMessageHint
        );
        self::assertNotNull($capturedClaims);
        $customClaims = $capturedClaims['https://purl.imsglobal.org/spec/lti/claim/custom'] ?? [];
        self::assertArrayHasKey('testTakerName', $customClaims);
        self::assertArrayHasKey('isAnonymousScoring', $customClaims);
        self::assertEquals('anon_abc123', $customClaims['testTakerName']);
        self::assertTrue($customClaims['isAnonymousScoring']);
    }

    /**
     * @throws LtiExceptionInterface
     */
    public function testGenerateDefaultsAnonymousScoringToFalseWhenSessionTokenNotFound(): void
    {
        $sessionTokenRepoMock = $this->createMock(SessionTokenRepository::class);
        $sessionTokenRepoMock
            ->method('findById')
            ->willThrowException(new SessionTokenNotFoundException());

        $toolMock = $this->createMock(ToolInterface::class);
        $toolMock->method('getLaunchUrl')->willReturn('https://launch.url');

        $registrationMock = $this->createMock(RegistrationInterface::class);
        $registrationMock->method('getTool')->willReturn($toolMock);

        $repositoryMock = $this->createMock(RegistrationRepositoryInterface::class);
        $repositoryMock->method('find')->willReturn($registrationMock);

        $configRepositoryMock = $this->createMock(ConfigurationRepositoryInterface::class);
        $configurationMock = $this->createMock(\OAT\Library\EnvironmentManagementClient\Model\Configuration::class);
        $configurationMock->method('getStringValue')->willReturn('registration-id');
        $configRepositoryMock->method('find')->willReturn($configurationMock);

        $builder = $this->createMock(PlatformOriginatingLaunchBuilder::class);
        $message = new LtiMessage('url', ['JWT' => ['some' => 'params']]);

        $capturedClaims = null;
        $capturedLtiMessageHint = null;
        $builder
            ->method('buildPlatformOriginatingLaunch')
            ->willReturnCallback(function ($reg, $type, $target, $ltiMessageHint, $null, $roles, $claims) use ($message, &$capturedClaims, &$capturedLtiMessageHint) {
                $capturedLtiMessageHint = $ltiMessageHint;
                $capturedClaims = $claims;
                return $message;
            });

        $subject = new SolarLtiLinkGenerator(
            $repositoryMock,
            $configRepositoryMock,
            $sessionTokenRepoMock,
            $builder,
            'delivery_Host',
            $this->parameterBagMock,
            $this->createMock(LoggerInterface::class)
        );

        $subject->generate(
            $this->taskMock,
            [
                'deliveryId' => 'delivery_id',
                'itemRef' => 'item_ref',
                'ltiClientId' => 'lti_client_id',
                'ltiLocale' => 'lti_locale',
            ],
            'scorer1'
        );

        self::assertNotNull($capturedLtiMessageHint);
        self::assertSame(
            json_encode([
                'type' => 'custom',
                'assignee' => '',
                'tenant' => '',
                'test_taker_id' => '',
            ]),
            $capturedLtiMessageHint
        );
        self::assertNotNull($capturedClaims);
        $customClaims = $capturedClaims['https://purl.imsglobal.org/spec/lti/claim/custom'] ?? [];
        self::assertArrayHasKey('testTakerName', $customClaims);
        self::assertArrayHasKey('isAnonymousScoring', $customClaims);
        self::assertNull($customClaims['testTakerName']);
        self::assertFalse($customClaims['isAnonymousScoring']);
    }
}
