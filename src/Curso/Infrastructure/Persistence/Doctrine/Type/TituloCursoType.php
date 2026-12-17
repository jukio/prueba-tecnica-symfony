<?php

declare(strict_types=1);

namespace App\Curso\Infrastructure\Persistence\Doctrine\Type;

use App\Curso\Domain\ValueObject\TituloCurso;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

final class TituloCursoType extends Type
{
    public const string NAME = 'titulo_curso';

    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return $platform->getStringTypeDeclarationSQL(['length' => 255]);
    }

    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): ?TituloCurso
    {
        return null === $value ? null : new TituloCurso((string) $value);
    }

    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?string
    {
        return $value instanceof TituloCurso ? $value->value() : null;
    }

    public function getName(): string
    {
        return self::NAME;
    }
}
