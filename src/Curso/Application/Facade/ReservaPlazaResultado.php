<?php

declare(strict_types=1);

namespace App\Curso\Application\Facade;

/**
 * Respuesta de CursoFacadeInterface::reservarPlaza(). Evita que otros BC conozcan las excepciones de dominio de Curso.
 */
enum ReservaPlazaResultado: string
{
    case Reservada = 'reservada';
    case CursoNoExiste = 'curso_no_existe';
    case CursoNoAbierto = 'curso_no_abierto';
    case SinPlazas = 'sin_plazas';
}
