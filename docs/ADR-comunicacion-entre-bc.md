# ADR: dependencias entre bounded contexts

**Estado:** aprobado. Versión resumida para la prueba técnica.

Este documento define qué puede conocer un bounded context (BC) de otro. **No define qué estrategia de comunicación usar**: elegirla y justificarla es parte de la prueba.

Los ejemplos usan dos BC ficticios, `Libro` y `Prestamo`.

## 1. Principio

Cada BC es dueño de su modelo, sus reglas y sus datos. Debe poder cambiarlos por dentro sin romper a los demás. Por eso un BC solo puede depender de lo que otro **expone expresamente para los demás**, nunca de su interior.

## 2. Qué está prohibido

| Prohibido | Por qué |
|---|---|
| Usar entidades, value objects, excepciones, servicios de dominio o repositorios de otro BC | Acopla los modelos |
| Llamar a los casos de uso de otro BC (`Action`, `Query`, `Command`, `Criteria`) | Son internos: cambian cuando cambia su BC |
| Usar cualquier clase de la `Infrastructure` de otro BC, incluidos sus `Resource` de API | Acopla a detalles técnicos |
| Leer o escribir en las tablas de otro BC, también con `JOIN` | Se salta sus reglas y acopla los esquemas |
| Relacionar entidades de distintos BC en Doctrine o crear claves foráneas entre sus tablas | Impide separar los BC |
| Implementar en un BC una interfaz declarada por otro | El que ofrece algo pasa a depender de quien lo consume |
| Poner en `Shared` conceptos de negocio o código que conozca un BC concreto | Esconde la dependencia en lugar de evitarla |

## 3. Qué está permitido

| Capa del BC | Qué puede usar de otro BC |
|---|---|
| `Domain` | Nada |
| `Application` e `Infrastructure` | Lo que el otro BC expone en su `Application`, fuera de `UseCase/`, y sus eventos (`Domain/Event/`) |
| `Shared` | Nada. Todos los BC pueden usar `Shared`, pero no al revés |

Además:

- **Datos que cruzan la frontera:** solo tipos primitivos, `DateTimeImmutable` y DTO o enums creados para ese fin. Los identificadores viajan como `string`.
- **Lenguaje propio:** cada BC traduce lo que recibe a sus propios conceptos.
- **Referencias:** un BC guarda el identificador de una entidad ajena, no la entidad.
- **Dirección:** evita que dos BC dependan el uno del otro. Si no puedes evitarlo, justifícalo.

## 4. Ejemplo

```php
// Incorrecto: Prestamo usa el modelo interno de Libro
use App\Libro\Domain\Entity\Libro;

final class Prestamo
{
    private Libro $libro;
}

// Correcto: Prestamo solo guarda el identificador, con su propio tipo
use App\Prestamo\Domain\ValueObject\LibroId;

final class Prestamo
{
    private LibroId $libroId;
}
```

## 5. Cómo se comprueba

`tests/Unit/Arquitectura/DependenciasEntreBoundedContextsTest.php` revisa las clases que usa cada BC y falla si incumplen la tabla de la sección 3. Se ejecuta con `make test`.

El test no detecta todo: el SQL sobre tablas ajenas, las claves foráneas, las interfaces implementadas para otro BC y las dependencias mutuas se comprueban al revisar el código.
