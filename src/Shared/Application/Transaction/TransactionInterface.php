<?php

declare(strict_types=1);

namespace App\Shared\Application\Transaction;

interface TransactionInterface
{
    /**
     * Ejecuta el callback en una transacción: confirma si termina y deshace si lanza una excepción.
     *
     * @template T
     *
     * @param callable(): T $operacion
     *
     * @return T
     */
    public function run(callable $operacion): mixed;
}
