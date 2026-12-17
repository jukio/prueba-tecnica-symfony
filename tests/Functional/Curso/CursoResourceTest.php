<?php

declare(strict_types=1);

namespace App\Tests\Functional\Curso;

use ApiPlatform\Symfony\Bundle\Test\ApiTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

final class CursoResourceTest extends ApiTestCase
{
    protected static ?bool $alwaysBootKernel = true;

    #[Test]
    public function should_create_and_get_curso_when_gestor_sends_valid_data(): void
    {
        // When
        $creado = $this->peticion('POST', '/api/cursos', 'token-gestor', ['titulo' => 'Cerámica', 'fechaInicio' => '2027-03-01', 'plazasMaximas' => 3])->toArray();

        // Then
        self::assertResponseStatusCodeSame(201);
        self::assertSame('abierto', $creado['estado']);
        self::assertSame(3, $creado['plazasLibres']);

        $this->peticion('GET', '/api/cursos/'.$creado['id'], 'token-alumno-1');
        self::assertResponseStatusCodeSame(200);
        self::assertJsonContains(['titulo' => 'Cerámica', 'fechaInicio' => '2027-03-01']);
    }

    /**
     * @param array<string, mixed> $cuerpo
     */
    #[Test]
    #[DataProvider('cuerposInvalidos')]
    public function should_return_422_when_data_is_invalid(array $cuerpo): void
    {
        // Given un gestor y un cuerpo con datos no válidos
        // When crea el curso
        $this->peticion('POST', '/api/cursos', 'token-gestor', $cuerpo);

        // Then
        self::assertResponseStatusCodeSame(422);
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function cuerposInvalidos(): iterable
    {
        yield 'título vacío' => [['titulo' => '', 'fechaInicio' => '2027-03-01', 'plazasMaximas' => 3]];
        yield 'cero plazas' => [['titulo' => 'X', 'fechaInicio' => '2027-03-01', 'plazasMaximas' => 0]];
        yield 'fecha inválida' => [['titulo' => 'X', 'fechaInicio' => 'mañana', 'plazasMaximas' => 3]];
        yield 'plazas no numéricas' => [['titulo' => 'X', 'fechaInicio' => '2027-03-01', 'plazasMaximas' => 'abc']];
        yield 'plazas fuera de rango' => [['titulo' => 'X', 'fechaInicio' => '2027-03-01', 'plazasMaximas' => 99999999999]];
        yield 'título demasiado largo' => [['titulo' => str_repeat('a', 256), 'fechaInicio' => '2027-03-01', 'plazasMaximas' => 3]];
    }

    #[Test]
    public function should_return_403_when_alumno_creates_a_curso(): void
    {
        // Given un alumno
        // When intenta crear un curso
        $this->peticion('POST', '/api/cursos', 'token-alumno-1', ['titulo' => 'X', 'fechaInicio' => '2027-03-01', 'plazasMaximas' => 3]);

        // Then
        self::assertResponseStatusCodeSame(403);
    }

    #[Test]
    public function should_return_404_when_curso_does_not_exist(): void
    {
        // Given un identificador de curso que no existe
        // When el gestor lo consulta
        $this->peticion('GET', '/api/cursos/0193a1f0-2b4d-7d0a-8a51-9e7b1c4f6a99', 'token-gestor');

        // Then
        self::assertResponseStatusCodeSame(404);
    }

    #[Test]
    public function should_return_409_when_cancelling_an_already_cancelled_curso(): void
    {
        $id = $this->peticion('POST', '/api/cursos', 'token-gestor', ['titulo' => 'X', 'fechaInicio' => '2027-03-01', 'plazasMaximas' => 3])->toArray()['id'];
        $this->peticion('POST', sprintf('/api/cursos/%s/cancelacion', $id), 'token-gestor');
        self::assertResponseStatusCodeSame(200);

        $this->peticion('POST', sprintf('/api/cursos/%s/cancelacion', $id), 'token-gestor');

        self::assertResponseStatusCodeSame(409);
    }

    #[Test]
    public function should_return_403_when_alumno_cancels_a_curso(): void
    {
        // Given un alumno
        // When intenta cancelar un curso
        $this->peticion('POST', '/api/cursos/0193a1f0-2b4d-7d0a-8a51-9e7b1c4f6a99/cancelacion', 'token-alumno-1');

        // Then
        self::assertResponseStatusCodeSame(403);
    }

    /**
     * @param array<string, mixed>|null $cuerpo
     */
    private function peticion(string $metodo, string $url, string $token, ?array $cuerpo = null): \Symfony\Contracts\HttpClient\ResponseInterface
    {
        $opciones = ['auth_bearer' => $token, 'headers' => ['Accept' => 'application/json']];
        if (null !== $cuerpo) {
            $opciones['json'] = $cuerpo;
        }

        return self::createClient()->request($metodo, $url, $opciones);
    }
}
