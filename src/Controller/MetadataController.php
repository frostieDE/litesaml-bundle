<?php

namespace FrostieDE\LitesamlBundle\Controller;

use Litesaml\ServiceProviderWrapper;
use Symfony\Component\HttpFoundation\Response;

class MetadataController {

    public function __invoke(
        ServiceProviderWrapper $serviceProviderWrapper
    ): Response {
        return new Response(
            $serviceProviderWrapper->generateMetadata(),
            headers: ['Content-Type' => 'application/xml'],
        );
    }
}