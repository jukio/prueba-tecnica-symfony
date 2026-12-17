<?php

declare(strict_types=1);

namespace App\Tests\Functional\Inscripcion;

use ApiPlatform\Symfony\Bundle\Test\ApiTestCase;
use PHPUnit\Framework\Attributes\Test;

final class InscripcionResourceTest extends ApiTestCase
{
    protected static ?bool $alwaysBootKernel = true;

    #[Test]
    public function should_return_inscripciones_with_curso_data_of_both_contexts_when_alumno_lists_them(): void
    {
        // Given un curso y una inscripción del alumno 1
        $cursoId = $this->crearCurso('Introducción a la cerámica', 2);
        $this->peticion('POST', '/api/inscripciones', 'token-alumno-1', ['cursoId' => $cursoId]);
        self::assertResponseStatusCodeSame(201);

        // When
        $respuesta = $this->peticion('GET', '/api/inscripciones', 'token-alumno-1');

        // Then
        self::assertResponseStatusCodeSame(200);
        $datos = $respuesta->toArray();
        self::assertCount(1, $datos);
        self::assertSame('activa', $datos[0]['estado']);
        self::assertSame(
            ['id' => $cursoId, 'titulo' => 'Introducción a la cerámica', 'fechaInicio' => '2027-03-01'],
            $datos[0]['curso'],
        );
    }

    #[Test]
    public function should_not_return_inscripciones_of_other_alumnos_when_listing(): void
    {
        // Given
        $cursoId = $this->crearCurso('Pintura', 2);
        $this->peticion('POST', '/api/inscripciones', 'token-alumno-1', ['cursoId' => $cursoId]);

        // When
        $respuesta = $this->peticion('GET', '/api/inscripciones', 'token-alumno-2');

        // Then
        self::assertSame([], $respuesta->toArray());
    }

    #[Test]
    public function should_show_inscripcion_as_cancelled_when_gestor_cancels_the_curso(): void
    {
        // Given
        $cursoId = $this->crearCurso('Fotografía', 2);
        $this->peticion('POST', '/api/inscripciones', 'token-alumno-1', ['cursoId' => $cursoId]);

        // When
        $this->peticion('POST', sprintf('/api/cursos/%s/cancelacion', $cursoId), 'token-gestor');

        // Then
        self::assertResponseStatusCodeSame(200);
        $datos = $this->peticion('GET', '/api/inscripciones', 'token-alumno-1')->toArray();
        self::assertSame('cancelada', $datos[0]['estado']);
    }

    #[Test]
    public function should_return_409_when_curso_has_no_free_places(): void
    {
        // Given un curso de una plaza ocupada por el alumno 1
        $cursoId = $this->crearCurso('Escultura', 1);
        $this->peticion('POST', '/api/inscripciones', 'token-alumno-1', ['cursoId' => $cursoId]);

        // When
        $this->peticion('POST', '/api/inscripciones', 'token-alumno-2', ['cursoId' => $cursoId]);

        // Then
        self::assertResponseStatusCodeSame(409);
    }

    #[Test]
    public function should_return_409_when_alumno_is_already_inscribed(): void
    {
        // Given
        $cursoId = $this->crearCurso('Dibujo', 5);
        $this->peticion('POST', '/api/inscripciones', 'token-alumno-1', ['cursoId' => $cursoId]);

        // When
        $this->peticion('POST', '/api/inscripciones', 'token-alumno-1', ['cursoId' => $cursoId]);

        // Then
        self::assertResponseStatusCodeSame(409);
    }

    #[Test]
    public function should_return_409_when_curso_is_cancelled(): void
    {
        // Given
        $cursoId = $this->crearCurso('Grabado', 5);
        $this->peticion('POST', sprintf('/api/cursos/%s/cancelacion', $cursoId), 'token-gestor');

        // When
        $this->peticion('POST', '/api/inscripciones', 'token-alumno-1', ['cursoId' => $cursoId]);

        // Then
        self::assertResponseStatusCodeSame(409);
    }

    #[Test]
    public function should_return_422_when_curso_does_not_exist(): void
    {
        // Given un identificador de curso que no existe
        // When un alumno intenta inscribirse
        $this->peticion('POST', '/api/inscripciones', 'token-alumno-1', ['cursoId' => '0193a1f0-2b4d-7d0a-8a51-9e7b1c4f6a99']);

        // Then
        self::assertResponseStatusCodeSame(422);
    }

    #[Test]
    public function should_return_403_when_gestor_tries_to_inscribe(): void
    {
        // Given un curso abierto
        $cursoId = $this->crearCurso('Teatro', 5);

        // When un gestor intenta inscribirse
        $this->peticion('POST', '/api/inscripciones', 'token-gestor', ['cursoId' => $cursoId]);

        // Then
        self::assertResponseStatusCodeSame(403);
    }

    #[Test]
    public function should_return_401_when_token_is_missing(): void
    {
        // Given una petición sin cabecera Authorization
        // When se listan las inscripciones
        self::createClient()->request('GET', '/api/inscripciones');

        // Then
        self::assertResponseStatusCodeSame(401);
    }

    private function crearCurso(string $titulo, int $plazas): string
    {
        $respuesta = $this->peticion('POST', '/api/cursos', 'token-gestor', [
            'titulo' => $titulo,
            'fechaInicio' => '2027-03-01',
            'plazasMaximas' => $plazas,
        ]);
        self::assertResponseStatusCodeSame(201);

        return $respuesta->toArray()['id'];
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
