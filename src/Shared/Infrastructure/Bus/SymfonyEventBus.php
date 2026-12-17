<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Bus;

use App\Shared\Application\Bus\EventBusInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

final readonly class SymfonyEventBus implements EventBusInterface
{
    public function __construct(private EventDispatcherInterface $dispatcher)
    {
    }

    public function publish(object ...$eventos): void
    {
        foreach ($eventos as $evento) {
            $this->dispatcher->dispatch($evento);
        }
    }
}
