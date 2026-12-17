<?php

declare(strict_types=1);

namespace App\Inscripcion\Infrastructure\Persistence\Repository;

use App\Inscripcion\Domain\Entity\Inscripcion;
use App\Inscripcion\Domain\Repository\InscripcionRepositoryInterface;
use App\Inscripcion\Domain\ValueObject\AlumnoId;
use App\Inscripcion\Domain\ValueObject\CursoId;
use App\Inscripcion\Domain\ValueObject\EstadoInscripcion;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineInscripcionRepository implements InscripcionRepositoryInterface
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function save(Inscripcion $inscripcion): void
    {
        $this->entityManager->persist($inscripcion);
        $this->entityManager->flush();
    }

    public function saveAll(array $inscripciones): void
    {
        foreach ($inscripciones as $inscripcion) {
            $this->entityManager->persist($inscripcion);
        }

        $this->entityManager->flush();
    }

    public function existsActiva(AlumnoId $alumnoId, CursoId $cursoId): bool
    {
        $total = $this->entityManager->createQueryBuilder()
            ->select('COUNT(i.id)')
            ->from(Inscripcion::class, 'i')
            ->where('i.alumnoId = :alumno AND i.cursoId = :curso AND i.estado = :estado')
            ->setParameter('alumno', $alumnoId->value())
            ->setParameter('curso', $cursoId->value())
            ->setParameter('estado', EstadoInscripcion::Activa->value)
            ->getQuery()
            ->getSingleScalarResult();

        return (int) $total > 0;
    }

    public function findByAlumno(AlumnoId $alumnoId): array
    {
        /** @var list<Inscripcion> */
        return $this->entityManager->createQueryBuilder()
            ->select('i')
            ->from(Inscripcion::class, 'i')
            ->where('i.alumnoId = :alumno')
            ->setParameter('alumno', $alumnoId->value())
            ->orderBy('i.id', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findActivasByCurso(CursoId $cursoId): array
    {
        /** @var list<Inscripcion> */
        return $this->entityManager->createQueryBuilder()
            ->select('i')
            ->from(Inscripcion::class, 'i')
            ->where('i.cursoId = :curso AND i.estado = :estado')
            ->setParameter('curso', $cursoId->value())
            ->setParameter('estado', EstadoInscripcion::Activa->value)
            ->getQuery()
            ->getResult();
    }
}
