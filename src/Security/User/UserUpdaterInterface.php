<?php

namespace FrostieDE\LitesamlBundle\Security\User;

use Litesaml\Models\Messages\AuthnResponse;
use Symfony\Component\Security\Core\User\UserInterface;

interface UserUpdaterInterface {
    public function updateUser(UserInterface $user, AuthnResponse $authnResponse): void;
}