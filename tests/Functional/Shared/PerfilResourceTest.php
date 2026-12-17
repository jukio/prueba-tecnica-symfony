<?php

declare(strict_types=1);

namespace App\Tests\Functional\Shared;

use ApiPlatform\Symfony\Bundle\Test\ApiTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

final class PerfilResourceTest extends ApiTestCase
{
    protected static ?bool $alwaysBootKernel = true;

    #[Test]
    #[DataProvider('tokens')]
    public function should_return_perfil_when_token_is_valid(string $token, string $id, string $rol): void
    {
        self::createClient()->request('GET', '/api/perfil', ['auth_bearer' => $token]);

        self::assertResponseStatusCodeSame(200);
        self::assertJsonContains(['id' => $id, 'roles' => [$rol]]);
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function tokens(): iterable
    {
        yield 'gestor' => ['token-gestor', '3f0c2f0e-6a55-4c0e-9d0b-0d2a6f6f1a01', 'ROLE_GESTOR'];
        yield 'alumno 1' => ['token-alumno-1', '3f0c2f0e-6a55-4c0e-9d0b-0d2a6f6f1a02', 'ROLE_ALUMNO'];
        yield 'alumno 2' => ['token-alumno-2', '3f0c2f0e-6a55-4c0e-9d0b-0d2a6f6f1a03', 'ROLE_ALUMNO'];
    }

    #[Test]
    public function should_return_401_when_token_is_missing(): void
    {
        // Given una petición sin cabecera Authorization
        // When se consulta el perfil
        self::createClient()->request('GET', '/api/perfil');

        // Then
        self::assertResponseStatusCodeSame(401);
    }

    #[Test]
    public function should_return_401_when_token_is_invalid(): void
    {
        // Given un token que no existe
        // When se consulta el perfil
        self::createClient()->request('GET', '/api/perfil', ['auth_bearer' => 'inventado']);

        // Then
        self::assertResponseStatusCodeSame(401);
    }
}
