<?php

namespace FrostieDE\LitesamlBundle\Security\Http\Authenticator;

use FrostieDE\LitesamlBundle\Saml\AttributeExtractor;
use FrostieDE\LitesamlBundle\Saml\IdentityProviderDiscovery;
use FrostieDE\LitesamlBundle\Saml\UsernameMapperInterface;
use FrostieDE\LitesamlBundle\Security\Http\Authenticator\Passport\Badge\SamlResponseBadge;
use FrostieDE\LitesamlBundle\Security\User\UserCreatorInterface;
use FrostieDE\LitesamlBundle\Security\User\UserUpdaterInterface;
use Litesaml\Exceptions\SamlException;
use Litesaml\Models\Descriptors\Idp;
use Litesaml\Models\Messages\Context\ContextList;
use Litesaml\Models\Messages\Context\InResponseTo;
use Litesaml\Models\Messages\Context\RelayState;
use Litesaml\Models\Messages\Context\RequestId;
use Litesaml\Models\Messages\Context\Validate;
use Litesaml\ServiceProviderWrapper;
use Nyholm\Psr7\Factory\Psr17Factory;
use Override;
use Symfony\Bridge\PsrHttpMessage\Factory\HttpFoundationFactory;
use Symfony\Bridge\PsrHttpMessage\Factory\PsrHttpFactory;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserProviderInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationFailureHandlerInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationSuccessHandlerInterface;
use Symfony\Component\Security\Http\Authenticator\AuthenticatorInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;
use Symfony\Component\Security\Http\HttpUtils;
use Throwable;

readonly class LitesamlServiceProviderAuthenticator implements AuthenticatorInterface, AuthenticationEntryPointInterface {

    public function __construct(
        private string $acsPath,
        private ServiceProviderWrapper  $serviceProviderWrapper,
        private HttpUtils $httpUtils,
        private UsernameMapperInterface $usernameMapper,
        private UserProviderInterface $userProvider,
        private UserCreatorInterface|null $userCreator,
        private UserUpdaterInterface|null $userUpdater,
        private IdentityProviderDiscovery $identityProviderDiscovery,
        private AuthenticationSuccessHandlerInterface $successHandler,
        private AuthenticationFailureHandlerInterface $failureHandler,
        private AttributeExtractor $attributeExtractor
    ) {

    }

    private function getIdp(): Idp {
        try {
            return $this->identityProviderDiscovery->getIdp();
        } catch (Throwable $e) {
            throw new AuthenticationException(sprintf('An error occurred while building the ServiceProviderWrapper: "%s"', $e->getMessage()), previous: $e);
        }
    }

    #[Override]
    public function start(Request $request, ?AuthenticationException $authException = null): Response {
        $requestId = RequestId::generate();
        $request->getSession()->set('saml_request_id', $requestId->value);
        $request->getSession()->save();

        $response = $this->serviceProviderWrapper->sendAuthnRequest(
            $this-> getIdp(),
            new ContextList(
                $requestId,
                new RelayState($request->getRequestUri())
            )
        );

        return new HttpFoundationFactory()->createResponse($response);
    }

    #[Override]
    public function supports(Request $request): ?bool {
        return $this->httpUtils->checkRequestPath($request, $this->acsPath);
    }

    #[Override]
    public function authenticate(Request $request): Passport {
        try {
            $psr17Factory = new Psr17Factory();
            $psrHttpFactory = new PsrHttpFactory($psr17Factory, $psr17Factory, $psr17Factory, $psr17Factory);
            $psrRequest = $psrHttpFactory->createRequest($request);

            $authnResponse = $this->serviceProviderWrapper
                ->handleAuthnResponse($psrRequest, new ContextList(
                    new Validate($this->getIdp()),
                    new InResponseTo($request->getSession()->get('saml_request_id'))
                ));

            if(!$authnResponse->isSuccess()) {
                throw new AuthenticationException('AuthnResponse does not indicate success.');
            }

            $username = $this->usernameMapper->getUsername($authnResponse);

            return new SelfValidatingPassport(
                new UserBadge(
                    $username,
                    function(string $identifier) use ($authnResponse) {
                        try {
                            $user = $this->userProvider->loadUserByIdentifier($identifier);
                            $this->userUpdater?->updateUser($user, $authnResponse);
                            return $user;
                        } catch (UserNotFoundException $exception) {
                            if($this->userCreator !== null) {
                                return $this->userCreator->createUser($authnResponse);
                            } else {
                                throw $exception;
                            }
                        }
                    }
                ),
                [
                    new SamlResponseBadge($authnResponse),
                ]
            );
        } catch (SamlException $exception) {
            throw new AuthenticationException(sprintf('AuthnResponse was not handled correctly: "%s"', $exception->getMessage()), previous: $exception);
        }
    }

    #[Override]
    public function createToken(Passport $passport, string $firewallName): TokenInterface {
        $responseBadge = $passport->getBadge(SamlResponseBadge::class);

        if(!$responseBadge instanceof SamlResponseBadge) {
            throw new AuthenticationException('SamlResponseBadge must be present.');
        }

        return new SamlToken(
            $passport->getUser(),
            $this->attributeExtractor->extract($responseBadge->authnResponse),
            $passport->getUser()->getRoles()
        );
    }

    #[Override]
    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response {
        return $this->successHandler->onAuthenticationSuccess($request, $token);
    }

    #[Override]
    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response {
        return $this->failureHandler->onAuthenticationFailure($request, $exception);
    }
}