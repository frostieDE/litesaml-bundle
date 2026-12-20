<?php

namespace FrostieDE\LitesamlBundle\Security\Http\Authenticator\Passport\Badge;

use Litesaml\Models\Messages\AuthnResponse;
use Override;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\BadgeInterface;

readonly class SamlResponseBadge implements BadgeInterface {
    public function __construct(
        public AuthnResponse $authnResponse
    ) {

    }

    public function getResponse(): AuthnResponse {
        return $this->authnResponse;
    }

    #[Override]
    public function isResolved(): bool {
        return true;
    }
}