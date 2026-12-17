<?php

declare(strict_types=1);

namespace App\Curso\Domain\ValueObject;

use App\Curso\Domain\Exception\PlazasMaximasInvalidasException;

final readonly class PlazasMaximas
{
    public function __construct(private int $valor)
    {
        if ($valor < 1) {
            throw new PlazasMaximasInvalidasException($valor);
        }
    }

    public function value(): int
    {
        return $this->valor;
    }
}
