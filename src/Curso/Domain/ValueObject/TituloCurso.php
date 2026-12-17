<?php

declare(strict_types=1);

namespace App\Curso\Domain\ValueObject;

use App\Curso\Domain\Exception\TituloVacioException;

final readonly class TituloCurso implements \Stringable
{
    private string $valor;

    public function __construct(string $valor)
    {
        $valor = trim($valor);

        if ('' === $valor) {
            throw new TituloVacioException();
        }

        $this->valor = $valor;
    }

    public function value(): string
    {
        return $this->valor;
    }

    public function __toString(): string
    {
        return $this->valor;
    }
}
