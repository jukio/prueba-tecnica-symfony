<?php

declare(strict_types=1);

namespace App\Curso\Application\Facade;

/**
 * Lo único que Curso ofrece a otros BC de forma síncrona. Es síncrono porque ambos viven en el mismo
 * proceso y la misma base de datos; si Curso pasara a ser un servicio, esta interfaz es la que se sustituiría
 * por un cliente HTTP sin tocar a los consumidores.
 */
interface CursoFacadeInterface
{
    /**
     * Ocupa una plaza del curso. Debe llamarse dentro de una transacción: bloquea la fila del curso hasta
     * su fin, de modo que dos reservas simultáneas de la última plaza se serializan.
     */
    public function reservarPlaza(string $cursoId): ReservaPlazaResultado;

    /**
     * Consulta por lotes (una sola query, sin importar cuántos ids lleguen).
     *
     * @param list<string> $cursoIds
     *
     * @return array<string, CursoResumen> indexado por id de curso; los que no existen no aparecen
     */
    public function findResumenes(array $cursoIds): array;
}
