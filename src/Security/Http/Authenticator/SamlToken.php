<?php

namespace FrostieDE\LitesamlBundle\Security\Http\Authenticator;

use Symfony\Component\Security\Core\Authentication\Token\AbstractToken;
use Symfony\Component\Security\Core\User\UserInterface;

class SamlToken extends AbstractToken {
    public function __construct(UserInterface $user, array $attributes, array $roles = []) {
        parent::__construct($roles);
        $this->setUser($user);
        $this->setAttributes($attributes);
    }
}