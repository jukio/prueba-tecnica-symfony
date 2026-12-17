<?php

declare(strict_types=1);

namespace App\Shared\Application\Bus;

interface EventBusInterface
{
    /**
     * Publica los eventos de forma síncrona, en el mismo proceso y dentro de la transacción en curso.
     * Si un suscriptor falla, la excepción llega al emisor y la transacción se deshace.
     */
    public function publish(object ...$eventos): void;
}
