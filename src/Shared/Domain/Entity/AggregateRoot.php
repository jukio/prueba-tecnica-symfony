<?php

declare(strict_types=1);

namespace App\Shared\Domain\Entity;

/**
 * Raíz de agregado que acumula eventos de dominio hasta que la capa de aplicación los publica.
 */
abstract class AggregateRoot
{
    /** @var list<object> */
    private array $eventos = [];

    /**
     * @return list<object>
     */
    final public function pullDomainEvents(): array
    {
        $eventos = $this->eventos;
        $this->eventos = [];

        return $eventos;
    }

    final protected function record(object $evento): void
    {
        $this->eventos[] = $evento;
    }
}
