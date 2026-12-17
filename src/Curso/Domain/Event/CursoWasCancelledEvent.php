<?php

declare(strict_types=1);

namespace App\Curso\Domain\Event;

/**
 * Contrato público de Curso hacia otros BC: solo lleva el identificador como string.
 */
final readonly class CursoWasCancelledEvent
{
    public function __construct(public string $cursoId)
    {
    }
}
