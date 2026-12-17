<?php

declare(strict_types=1);

namespace App\Curso\Domain\Entity;

use App\Curso\Domain\Event\CursoWasCancelledEvent;
use App\Curso\Domain\Exception\CursoNoAbiertoException;
use App\Curso\Domain\Exception\CursoSinPlazasException;
use App\Curso\Domain\Exception\CursoYaCanceladoException;
use App\Curso\Domain\ValueObject\CursoId;
use App\Curso\Domain\ValueObject\EstadoCurso;
use App\Curso\Domain\ValueObject\PlazasMaximas;
use App\Curso\Domain\ValueObject\TituloCurso;
use App\Shared\Domain\Entity\AggregateRoot;

/**
 * Curso es dueño de la ocupación de plazas: capacidad y plazas ocupadas viven en el mismo agregado,
 * así la regla "no se supera el máximo" se protege con un solo bloqueo de fila.
 */
class Curso extends AggregateRoot
{
    private function __construct(
        private readonly CursoId $id,
        private readonly TituloCurso $titulo,
        private readonly \DateTimeImmutable $fechaInicio,
        private readonly PlazasMaximas $plazasMaximas,
        private int $plazasOcupadas,
        private EstadoCurso $estado,
    ) {
    }

    public static function create(
        CursoId $id,
        TituloCurso $titulo,
        \DateTimeImmutable $fechaInicio,
        PlazasMaximas $plazasMaximas,
    ): self {
        return new self($id, $titulo, $fechaInicio->setTime(0, 0), $plazasMaximas, 0, EstadoCurso::Abierto);
    }

    /**
     * @throws CursoYaCanceladoException
     */
    public function cancel(): void
    {
        if (EstadoCurso::Cancelado === $this->estado) {
            throw new CursoYaCanceladoException();
        }

        $this->estado = EstadoCurso::Cancelado;
        $this->record(new CursoWasCancelledEvent($this->id->value()));
    }

    /**
     * @throws CursoNoAbiertoException
     * @throws CursoSinPlazasException
     */
    public function reservePlaza(): void
    {
        if (!$this->isAbierto()) {
            throw new CursoNoAbiertoException();
        }

        if ($this->plazasLibres() < 1) {
            throw new CursoSinPlazasException();
        }

        ++$this->plazasOcupadas;
    }

    public function id(): CursoId
    {
        return $this->id;
    }

    public function titulo(): TituloCurso
    {
        return $this->titulo;
    }

    public function fechaInicio(): \DateTimeImmutable
    {
        return $this->fechaInicio;
    }

    public function plazasMaximas(): PlazasMaximas
    {
        return $this->plazasMaximas;
    }

    public function plazasOcupadas(): int
    {
        return $this->plazasOcupadas;
    }

    public function plazasLibres(): int
    {
        return $this->plazasMaximas->value() - $this->plazasOcupadas;
    }

    public function estado(): EstadoCurso
    {
        return $this->estado;
    }

    public function isAbierto(): bool
    {
        return EstadoCurso::Abierto === $this->estado;
    }
}
