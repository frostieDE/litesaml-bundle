<?php

namespace FrostieDE\LitesamlBundle\DependencyInjection\Security\Factory;

use FrostieDE\LitesamlBundle\Saml\AttributeExtractor;
use FrostieDE\LitesamlBundle\Saml\IdentityProviderDiscovery;
use FrostieDE\LitesamlBundle\Saml\ServiceProviderWrapperFactory;
use FrostieDE\LitesamlBundle\Security\Http\Authenticator\LitesamlServiceProviderAuthenticator;
use Litesaml\ServiceProviderWrapper;
use Override;
use Symfony\Bundle\SecurityBundle\DependencyInjection\Security\Factory\AbstractFactory;
use Symfony\Bundle\SecurityBundle\DependencyInjection\Security\Factory\AuthenticatorFactoryInterface;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Exception\LogicException;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\Security\Http\HttpUtils;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class LitesamlAuthenticatorFactory extends AbstractFactory implements AuthenticatorFactoryInterface {

    public const int PRIORITY = -10;

    public function __construct() {
        $this->addOption('username_mapper', 'litesaml.username_mapper.simple');
        $this->addOption('user_creator', null);
        $this->addOption('user_updater', null);
        $this->addOption('slo_path', null);
    }

    #[Override]
    public function getPriority(): int {
        return self::PRIORITY;
    }

    #[Override]
    public function getKey(): string {
        return 'saml';
    }

    #[Override]
    public function createAuthenticator(ContainerBuilder $container, string $firewallName, array $config, string $userProviderId): string|array {
        if(!ContainerBuilder::willBeAvailable('symfony/http-client', HttpClientInterface::class, [ 'frostie/litesaml-bundle'])) {
            throw new LogicException('You cannot use the "saml" authenticator since the HttpClient component is not installed. Try running "composer require symfony/http-client".');
        }

        // wrapper
        $wrapperId = sprintf('security.authenticator.saml.wrapper.%s', $firewallName);
        $wrapper = new Definition(ServiceProviderWrapper::class)
            ->setLazy(true)
            ->setFactory('@' . ServiceProviderWrapperFactory::class . '::build')
            ->setArgument(0, $config['check_path'])
            ->setArgument(1, $config['slo_path']);
        $container->setDefinition($wrapperId, $wrapper);

        // actual authenticator
        $authenticatorId = sprintf('security.authenticator.saml.authenticator.%s', $firewallName);
        $authenticator = new Definition(LitesamlServiceProviderAuthenticator::class)
            ->setLazy(true)
            ->setArgument('$acsPath', $config['check_path'])
            ->setArgument('$userProvider', new Reference($userProviderId))
            ->setArgument('$serviceProviderWrapper', new Reference($wrapperId))
            ->setArgument('$usernameMapper', new Reference($config['username_mapper']))
            ->setArgument('$userCreator', null) // default value is overridden later
            ->setArgument('$userUpdater', null) // default value is overridden later
            ->setArgument('$httpUtils', new Reference(HttpUtils::class))
            ->setArgument('$identityProviderDiscovery', new Reference(IdentityProviderDiscovery::class))
            ->setArgument('$attributeExtractor', new Reference(AttributeExtractor::class))
            ->setArgument('$successHandler', new Reference($this->createAuthenticationSuccessHandler($container, $firewallName, $config)))
            ->setArgument('$failureHandler', new Reference($this->createAuthenticationFailureHandler($container, $firewallName, $config)));

        if($config['user_creator'] !== null) {
            $authenticator
                ->setArgument('$userCreator', new Reference($config['user_creator']));
        }

        if($config['user_updater'] !== null) {
            $authenticator
                ->setArgument('$userUpdater', new Reference($config['user_updater']));
        }

        $container->setDefinition($authenticatorId, $authenticator);

        return $authenticatorId;
    }
}