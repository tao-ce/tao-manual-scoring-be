<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

namespace App\Tests\Unit\Action\Lti;

use App\Action\Lti\Lti1p3LaunchAction;
use App\Lti\Launcher\Exception\LtiLauncherException;
use App\Lti\Launcher\LtiLauncher;
use GuzzleHttp\Psr7\Response as PsrResponse;
use Lcobucci\JWT\Token\DataSet;
use Lcobucci\JWT\Token\RegisteredClaims;
use Lcobucci\JWT\UnencryptedToken;
use OAT\Bundle\EnvironmentManagementClientBundle\Http\ResponseHelper;
use OAT\Library\EnvironmentManagementClient\Http\AuthorizationDetailsMarkerInterface;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayloadInterface;
use OAT\Library\Lti1p3Core\User\UserIdentity;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Bridge\PsrHttpMessage\HttpFoundationFactoryInterface;
use Symfony\Bridge\PsrHttpMessage\HttpMessageFactoryInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class Lti1p3LaunchActionTest extends TestCase
{
    private HttpMessageFactoryInterface $httpMessageFactoryMock;
    private HttpFoundationFactoryInterface $httpFoundationFactoryMock;
    private AuthorizationDetailsMarkerInterface $authorizationDetailsHeaderMarkerMock;
    private ParameterBagInterface $parameterBagMock;
    private LtiLauncher $launcherMock;
    private LoggerInterface $loggerMock;
    private Lti1p3LaunchAction $sut;
    private Request $requestMock;
    private LtiMessagePayloadInterface $ltiMessagePayloadMock;
    private UnencryptedToken $accessTokenMock;

    protected function setup(): void
    {
        $this->parameterBagMock = $this->createMock(ParameterBagInterface::class);
        $this->launcherMock = $this->createMock(LtiLauncher::class);
        $this->loggerMock = $this->createMock(LoggerInterface::class);
        $this->httpMessageFactoryMock = $this->createMock(HttpMessageFactoryInterface::class);
        $this->httpFoundationFactoryMock = $this->createMock(HttpFoundationFactoryInterface::class);
        $this->authorizationDetailsHeaderMarkerMock = $this->createMock(AuthorizationDetailsMarkerInterface::class);
        $this->requestMock = $this->createMock(Request::class);
        $this->ltiMessagePayloadMock = $this->createMock(LtiMessagePayloadInterface::class);
        $this->accessTokenMock = $this->createMock(UnencryptedToken::class);

        $this->sut = new Lti1p3LaunchAction(
            $this->parameterBagMock,
            $this->launcherMock,
            $this->loggerMock,
            new ResponseHelper(
                $this->httpMessageFactoryMock,
                $this->httpFoundationFactoryMock,
                $this->authorizationDetailsHeaderMarkerMock
            )
        );
    }

    /**
     * @dataProvider provideInvokeData
     */
    public function testInvoke(string $applicationHost, string $expectedCookieDomain): void
    {
        $audience = 'aud';
        $userIdentifier = 'JohnDoe';
        $psrResponseAuthDetails = new PsrResponse();
        $psrResponseCreateResponse = new PsrResponse();
        $expectedResponse = new Response();
        $userIdentity = new UserIdentity($userIdentifier);
        $redirectResponse = new RedirectResponse('https://www.example.com');
        $token = new DataSet([RegisteredClaims::AUDIENCE => [$audience]], '');

        $this
            ->parameterBagMock
            ->expects(self::once())
            ->method('get')
            ->with('app.host')
            ->willReturn($applicationHost);

        $this
            ->accessTokenMock
            ->expects(self::once())
            ->method('claims')
            ->willReturn($token);

        $this
            ->ltiMessagePayloadMock
            ->expects(self::exactly(2))
            ->method('getUserIdentity')
            ->willReturn($userIdentity);

        $this
            ->launcherMock
            ->expects(self::once())
            ->method('launch')
            ->willReturn($redirectResponse);

        $this
            ->authorizationDetailsHeaderMarkerMock
            ->expects(self::once())
            ->method('withAuthDetails')
            ->with(
                $psrResponseCreateResponse,
                $audience,
                'refreshToken_ms_JohnDoe',
                $userIdentifier,
                'ROLE_LTI_USER',
                $expectedCookieDomain,
                null,
                'cookie'
            )
            ->willReturn($psrResponseAuthDetails);

        $this
            ->httpMessageFactoryMock
            ->expects(self::once())
            ->method('createResponse')
            ->willReturn($psrResponseCreateResponse);

        $this
            ->httpFoundationFactoryMock
            ->expects(self::once())
            ->method('createResponse')
            ->willReturn($expectedResponse);

        self::assertEquals(
            $expectedResponse,
            ($this->sut)($this->requestMock, $this->ltiMessagePayloadMock, $this->accessTokenMock)
        );
    }

    public function provideInvokeData(): array
    {
        return[
            'Example cookie domain #1' => ['https://cookie.domain.com', 'cookie.domain.com'],
            'Example cookie domain #2' => ['https://taotesting.com', 'taotesting.com'],
            'Example cookie domain #3' => ['https://foo.bar.baz.taotesting.com', 'foo.bar.baz.taotesting.com'],
            'Nextgen-stack' => ['https://nextgen_tao_manual_scoring_be:8080', 'nextgen_tao_manual_scoring_be']
        ];
    }

    public function testInvokeWithException(): void
    {
        $message = 'message';

        self::expectException(NotFoundHttpException::class);
        self::expectExceptionMessage($message);

        $this
            ->launcherMock
            ->expects(self::once())
            ->method('launch')
            ->willThrowException(new LtiLauncherException($message));

        $this
            ->loggerMock
            ->expects(self::once())
            ->method('error')
            ->with($message);

        ($this->sut)($this->requestMock, $this->ltiMessagePayloadMock, $this->accessTokenMock);
    }
}
