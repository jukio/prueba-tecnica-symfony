<?php

declare(strict_types=1);

namespace App\Shared\Domain\ValueObject;

/**
 * Identificador UUID genérico. Cada BC lo extiende con su propio tipo ({Entity}Id).
 */
abstract readonly class Uuid implements \Stringable
{
    private const string PATRON = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';

    final protected function __construct(private string $valor)
    {
        if (1 !== preg_match(self::PATRON, $valor)) {
            throw new \InvalidArgumentException(sprintf('"%s" no es un UUID válido.', $valor));
        }
    }

    public static function fromString(string $valor): static
    {
        return new static(strtolower($valor));
    }

    /** UUID v7: ordenable por tiempo de creación. */
    public static function generate(): static
    {
        $milisegundos = (int) (microtime(true) * 1000);
        $bytes = substr(pack('J', $milisegundos), 2).random_bytes(10);
        $bytes[6] = chr((ord($bytes[6]) & 0x0F) | 0x70);
        $bytes[8] = chr((ord($bytes[8]) & 0x3F) | 0x80);
        $hex = bin2hex($bytes);

        return new static(sprintf(
            '%s-%s-%s-%s-%s',
            substr($hex, 0, 8),
            substr($hex, 8, 4),
            substr($hex, 12, 4),
            substr($hex, 16, 4),
            substr($hex, 20, 12),
        ));
    }

    public static function isValid(string $valor): bool
    {
        return 1 === preg_match(self::PATRON, $valor);
    }

    public function value(): string
    {
        return $this->valor;
    }

    public function equals(self $otro): bool
    {
        return static::class === $otro::class && $this->valor === $otro->valor;
    }

    public function __toString(): string
    {
        return $this->valor;
    }
}
