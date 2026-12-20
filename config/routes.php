<?php

use FrostieDE\LitesamlBundle\Controller\MetadataController;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

return static function(RoutingConfigurator $routes): void {
    $routes
        ->add('litesaml.metadata', '/metadata.xml')
        ->controller(MetadataController::class);
};