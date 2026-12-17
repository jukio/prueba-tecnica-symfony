<?php

declare(strict_types=1);

namespace App\Curso\Domain\Repository;

use App\Curso\Domain\Entity\Curso;
use App\Curso\Domain\ValueObject\CursoId;

interface CursoRepositoryInterface
{
    public function save(Curso $curso): void;

    public function findById(CursoId $id): ?Curso;

    /**
     * Carga el curso con bloqueo de escritura (SELECT ... FOR UPDATE). Exige una transacción activa.
     */
    public function findByIdForUpdate(CursoId $id): ?Curso;

    /**
     * @param list<CursoId> $ids
     *
     * @return list<Curso>
     */
    public function findByIds(array $ids): array;
}
