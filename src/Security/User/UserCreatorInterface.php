<?php

namespace FrostieDE\LitesamlBundle\Security\User;

use Litesaml\Models\Messages\AuthnResponse;
use Symfony\Component\Security\Core\User\UserInterface;

interface UserCreatorInterface {
    public function createUser(AuthnResponse $authnResponse): UserInterface;
}