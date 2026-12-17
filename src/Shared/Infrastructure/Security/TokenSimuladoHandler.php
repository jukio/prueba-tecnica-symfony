<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Security;

use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Http\AccessToken\AccessTokenHandlerInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;

final readonly class TokenSimuladoHandler implements AccessTokenHandlerInterface
{
    /**
     * @param array<string, array{id: string, roles: list<string>}> $tokens
     */
    public function __construct(private array $tokens)
    {
    }

    public function getUserBadgeFrom(#[\SensitiveParameter] string $accessToken): UserBadge
    {
        $usuario = $this->tokens[$accessToken] ?? throw new BadCredentialsException('Token no válido.');

        return new UserBadge(
            $usuario['id'],
            static fn (): UsuarioAutenticado => new UsuarioAutenticado($usuario['id'], $usuario['roles']),
        );
    }
}
