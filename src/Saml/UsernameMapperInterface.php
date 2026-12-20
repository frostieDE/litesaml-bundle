<?php

namespace FrostieDE\LitesamlBundle\Saml;

use Litesaml\Models\Messages\AuthnResponse;

interface UsernameMapperInterface {
    public function getUsername(AuthnResponse $authnResponse): ?string;
}