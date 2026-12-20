<?php

namespace FrostieDE\LitesamlBundle\Controller;

use Litesaml\ServiceProviderWrapper;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class MetadataController extends AbstractController {

    public function __invoke(
        ServiceProviderWrapper $serviceProviderWrapper
    ): Response {
        return new Response(
            $serviceProviderWrapper->generateMetadata(),
            headers: ['Content-Type' => 'application/xml'],
        );
    }
}