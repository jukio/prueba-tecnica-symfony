<?php

declare(strict_types=1);

namespace App\Curso\Infrastructure\Persistence\Repository;

use App\Curso\Domain\Entity\Curso;
use App\Curso\Domain\Repository\CursoRepositoryInterface;
use App\Curso\Domain\ValueObject\CursoId;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineCursoRepository implements CursoRepositoryInterface
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function save(Curso $curso): void
    {
        $this->entityManager->persist($curso);
        $this->entityManager->flush();
    }

    public function findById(CursoId $id): ?Curso
    {
        return $this->entityManager->find(Curso::class, $id);
    }

    public function findByIdForUpdate(CursoId $id): ?Curso
    {
        return $this->entityManager->find(Curso::class, $id, LockMode::PESSIMISTIC_WRITE);
    }

    public function findByIds(array $ids): array
    {
        if ([] === $ids) {
            return [];
        }

        /** @var list<Curso> */
        return $this->entityManager->createQueryBuilder()
            ->select('c')
            ->from(Curso::class, 'c')
            ->where('c.id IN (:ids)')
            ->setParameter('ids', array_map(static fn (CursoId $id): string => $id->value(), $ids))
            ->getQuery()
            ->getResult();
    }
}
