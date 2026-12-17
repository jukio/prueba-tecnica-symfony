<?php

declare(strict_types=1);

namespace App\Curso\Infrastructure\Persistence\Doctrine\Type;

use App\Curso\Domain\ValueObject\EstadoCurso;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

final class EstadoCursoType extends Type
{
    public const string NAME = 'estado_curso';

    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return $platform->getStringTypeDeclarationSQL(['length' => 20]);
    }

    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): ?EstadoCurso
    {
        return null === $value ? null : EstadoCurso::from((string) $value);
    }

    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?string
    {
        return $value instanceof EstadoCurso ? $value->value : null;
    }

    public function getName(): string
    {
        return self::NAME;
    }
}
