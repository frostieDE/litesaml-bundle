<?php

namespace FrostieDE\LitesamlBundle;

use FrostieDE\LitesamlBundle\Controller\MetadataController;
use FrostieDE\LitesamlBundle\DependencyInjection\Security\Factory\LitesamlAuthenticatorFactory;
use FrostieDE\LitesamlBundle\Saml\AttributeExtractor;
use FrostieDE\LitesamlBundle\Saml\IdentityProviderDiscovery;
use FrostieDE\LitesamlBundle\Saml\ServiceProviderWrapperFactory;
use Override;
use Symfony\Bundle\SecurityBundle\DependencyInjection\SecurityExtension;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

class LitesamlBundle extends AbstractBundle {

    #[Override]
    public function build(ContainerBuilder $container): void {
        parent::build($container);

        /** @var SecurityExtension $extension */
        $extension = $container->getExtension('security');
        $extension->addAuthenticatorFactory(new LitesamlAuthenticatorFactory());
    }

    #[Override]
    public function configure(DefinitionConfigurator $definition): void {
        $definition->rootNode()
            ->children()
                ->arrayNode('idp')
                    ->children()
                        ->stringNode('entity_id')->isRequired()->end()
                        ->stringNode('metadata_url')->isRequired()->end()
                    ->end()
                ->end()
                ->arrayNode('sp')
                    ->children()
                        ->stringNode('entity_id')->isRequired()->end()
                        ->stringNode('public_key_file')->isRequired()->end()
                        ->stringNode('private_key_file')->isRequired()->end()
                    ->end()
                ->end()
                ->stringNode('http_client')->isRequired()->defaultValue('http_client')->end()
            ->end();
    }

    #[Override]
    public function loadExtension(array $config, ContainerConfigurator $configurator, ContainerBuilder $container): void {
        // Attribute extractor
        $container->setDefinition(AttributeExtractor::class, new ChildDefinition(AttributeExtractor::class));

        // Metadata discovery
        $container->setDefinition(IdentityProviderDiscovery::class, new ChildDefinition(IdentityProviderDiscovery::class));
        $container->getDefinition(IdentityProviderDiscovery::class)
            ->setLazy(true)
            ->setArgument('$httpClient', new Reference($config['http_client']))
            ->setArgument('$entityId', $config['idp']['entity_id'])
            ->setArgument('$metadataEndpoint', $config['idp']['metadata_url'])
            ->addTag('kernel.reset', ['method' => 'reset']);

        // ServiceProviderFactory
        $container->setDefinition(ServiceProviderWrapperFactory::class, new ChildDefinition(ServiceProviderWrapperFactory::class));
        $container->getDefinition(ServiceProviderWrapperFactory::class)
            ->setArgument('$entityId', $config['sp']['entity_id'])
            ->setArgument('$publicKeyPath', $config['sp']['public_key_file'])
            ->setArgument('$privateKeyPath', $config['sp']['private_key_file']);

        // Controller
        $container->setDefinition(MetadataController::class, new ChildDefinition(MetadataController::class));
        $container->getDefinition(MetadataController::class)
            ->addTag('kernel.controller');
    }
}