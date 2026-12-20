<?php

namespace FrostieDE\LitesamlBundle\Saml;

use Litesaml\Enums\BindingType;
use Litesaml\Models\Descriptors\Certificate;
use Litesaml\Models\Descriptors\Endpoint;
use Litesaml\Models\Descriptors\PrivateKey;
use Litesaml\Models\Descriptors\PublicKey;
use Litesaml\Models\Descriptors\Sp;
use Litesaml\ServiceProviderWrapper;
use Litesaml\Support\MessageHandler;
use Nyholm\Psr7\Factory\Psr17Factory;

readonly class ServiceProviderWrapperFactory {

    public function __construct(
        private string $entityId,
        private string $publicKeyPath,
        private string $privateKeyPath
    ) {

    }

    public function __invoke(
        string $acsPath,
        string $sloPath,
    ): ServiceProviderWrapper {
        $sp = new Sp(
            entityId: $this->entityId,
            acs: new Endpoint($acsPath, BindingType::POST),
            slo: new Endpoint($sloPath, BindingType::REDIRECT),
            signing: new Certificate(
                publicKey: new PublicKey(file_get_contents($this->publicKeyPath)),
                privateKey: new PrivateKey(file_get_contents($this->privateKeyPath))
            )
        );

        $psr17Factory = new Psr17Factory();
        $handler = new MessageHandler($psr17Factory, $psr17Factory);

        return new ServiceProviderWrapper($sp, $handler);
    }
}