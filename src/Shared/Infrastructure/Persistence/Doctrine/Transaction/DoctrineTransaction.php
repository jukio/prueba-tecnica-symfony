<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Transaction;

use App\Shared\Application\Transaction\TransactionInterface;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineTransaction implements TransactionInterface
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function run(callable $operacion): mixed
    {
        return $this->entityManager->wrapInTransaction($operacion);
    }
}
