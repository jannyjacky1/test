<?php

namespace App\Security;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Http\AccessToken\AccessTokenHandlerInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;

/**
 * Accepts the static token from the API_BEARER_TOKEN environment variable.
 */
final class BearerTokenHandler implements AccessTokenHandlerInterface
{
    public function __construct(
        #[Autowire('%env(API_BEARER_TOKEN)%')]
        #[\SensitiveParameter]
        private readonly string $token,
    ) {
    }

    public function getUserBadgeFrom(#[\SensitiveParameter] string $accessToken): UserBadge
    {
        if ('' === $this->token || !hash_equals($this->token, $accessToken)) {
            throw new BadCredentialsException('Invalid access token.');
        }

        return new UserBadge('api', static fn (): ApiUser => new ApiUser());
    }
}
