<?php

declare(strict_types=1);

namespace App\Tests\Unit\Arquitectura;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Comprueba las reglas de docs/ADR-comunicacion-entre-bc.md.
 */
final class DependenciasEntreBoundedContextsTest extends TestCase
{
    private const string SRC = __DIR__.'/../../../src';

    private const array BOUNDED_CONTEXTS = ['Curso', 'Inscripcion'];

    /** Lo único que un BC puede usar de otro, salvo desde su Domain, que no puede usar nada. */
    private const string EXPUESTO = '/^(Application\\\\(?!UseCase\b)|Domain\\\\Event\\\\)/';

    #[Test]
    #[DataProvider('modulos')]
    public function should_only_use_exposed_code_when_depending_on_another_bounded_context(string $modulo): void
    {
        $violaciones = [];

        foreach (self::archivos($modulo) as $ruta => $contenido) {
            $sinAccesoExterno = 'Shared' === $modulo || str_starts_with($ruta, $modulo.'/Domain/');

            foreach (self::referenciasAOtrosBoundedContexts($modulo, $contenido) as [$bc, $clase]) {
                if ($sinAccesoExterno || str_ends_with($clase, '{') || 1 !== preg_match(self::EXPUESTO, $clase)) {
                    $violaciones[] = sprintf('src/%s usa App\\%s\\%s', $ruta, $bc, $clase);
                }
            }
        }

        self::assertSame([], $violaciones, 'Dependencias no permitidas. Consulta docs/ADR-comunicacion-entre-bc.md.');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function modulos(): iterable
    {
        foreach ([...self::BOUNDED_CONTEXTS, 'Shared'] as $modulo) {
            yield $modulo => [$modulo];
        }
    }

    /**
     * @return iterable<string, string> ruta relativa a src => contenido
     */
    private static function archivos(string $modulo): iterable
    {
        $directorio = new \RecursiveDirectoryIterator(self::SRC.'/'.$modulo, \FilesystemIterator::SKIP_DOTS);

        /** @var \SplFileInfo $archivo */
        foreach (new \RecursiveIteratorIterator($directorio) as $archivo) {
            if (\in_array($archivo->getExtension(), ['php', 'xml', 'yaml'], true)) {
                yield substr($archivo->getPathname(), \strlen(self::SRC) + 1) => (string) file_get_contents($archivo->getPathname());
            }
        }
    }

    /**
     * @return list<array{string, string}> BC y clase, sin el prefijo App\{BC}\
     */
    private static function referenciasAOtrosBoundedContexts(string $modulo, string $contenido): array
    {
        $otros = implode('|', array_diff(self::BOUNDED_CONTEXTS, [$modulo]));

        // Los imports agrupados (App\Curso\{...}) terminan en "{" y no se admiten entre BC
        preg_match_all(
            '/\bApp\\\\('.$otros.')\\\\([\w\\\\]*\{?)/',
            str_replace('\\\\', '\\', $contenido),
            $coincidencias,
            \PREG_SET_ORDER,
        );

        return array_map(static fn (array $c): array => [$c[1], $c[2]], $coincidencias);
    }
}
