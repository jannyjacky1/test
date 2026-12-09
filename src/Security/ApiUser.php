<?php

namespace App\Security;

use Symfony\Component\Security\Core\User\UserInterface;

/**
 * The user authenticated by the static bearer token.
 */
final readonly class ApiUser implements UserInterface
{
    public function getRoles(): array
    {
        return ['ROLE_API'];
    }

    public function getUserIdentifier(): string
    {
        return 'api';
    }
}
