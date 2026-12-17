# ADR: estructura y nomenclatura de bounded contexts

**Estado:** aprobado. Versión resumida para la prueba técnica.

Este documento define cómo organizamos y nombramos el código. Las dependencias permitidas entre bounded contexts (BC) están en [ADR-comunicacion-entre-bc.md](ADR-comunicacion-entre-bc.md). Las carpetas y los nombres de las piezas que los comunican los decides tú.

Los ejemplos usan un BC ficticio, `Libro`.

## 1. Idioma

El negocio se nombra en español y los patrones técnicos en inglés.

| Elemento | Idioma | Correcto | Incorrecto |
|---|---|---|---|
| BC, entidades y value objects | Español | `Libro`, `Isbn` | `Book` |
| Propiedades de dominio | Español | `titulo`, `paginas` | `title` |
| Excepciones de dominio | Español + `Exception` | `IsbnInvalidoException` | `InvalidIsbnException` |
| Capas y carpetas técnicas | Inglés | `Domain`, `ValueObject` | `Dominio` |
| Sufijos y prefijos de patrón | Inglés | `CreateLibroAction` | `CrearLibroAccion` |
| Métodos técnicos | Inglés | `create()`, `save()` | `crear()` |
| Verbo de los eventos | Inglés | `LibroWasCreatedEvent` | `LibroFueCreado` |

Los términos técnicos universales, como `Email` o `Uuid`, se mantienen en inglés.

## 2. Estructura de un BC

El nombre del BC va en PascalCase, en singular y en español.

```
src/{BC}/
├── Domain/
│   ├── Entity/
│   ├── ValueObject/
│   ├── Repository/            # interfaces
│   ├── Event/
│   └── Exception/
├── Application/
│   └── UseCase/
│       ├── Action/            # escritura
│       │   └── Command/       # DTO de entrada de cada Action
│       └── Query/             # lectura
│           └── Criteria/      # DTO de entrada de cada Query
└── Infrastructure/
    ├── Persistence/
    │   ├── Doctrine/
    │   │   ├── Mapping/       # {Entity}.orm.xml
    │   │   └── Type/
    │   └── Repository/
    └── Api/
        ├── Resource/
        └── State/
            ├── Provider/
            └── Processor/
```

- Crea solo las carpetas que necesites.
- El código técnico común a los BC va en `src/Shared/`, con las mismas capas.

## 3. Nombres de clases

| Tipo | Patrón | Ejemplo |
|---|---|---|
| Entidad (raíz de agregado) | `{Entity}` | `Libro` |
| Identificador | `{Entity}Id` | `LibroId` |
| Interfaz de repositorio | `{Entity}RepositoryInterface` | `LibroRepositoryInterface` |
| Repositorio Doctrine | `Doctrine{Entity}Repository` | `DoctrineLibroRepository` |
| Tipo de Doctrine | `{ValueObject}Type` | `LibroIdType` |
| Evento de dominio | `{Sujeto}Was{Verbo}Event` | `LibroWasCreatedEvent` |
| Excepción de dominio | `{Descripcion}Exception` | `IsbnInvalidoException` |
| Caso de uso de escritura | `{Verb}{Entity}Action` | `CreateLibroAction` |
| DTO de escritura | `{Verb}{Entity}Command` | `CreateLibroCommand` |
| Caso de uso de lectura | `{Get\|List}{Entity}Query` | `GetLibroQuery` |
| DTO de lectura | `{Get\|List}{Entity}Criteria` | `GetLibroCriteria` |
| Recurso de API | `{Entity}Resource` | `LibroResource` |
| State Provider | `{Entity}Provider` | `LibroProvider` |
| State Processor | `{Entity}Processor` | `LibroProcessor` |

`Command` es aquí el DTO de entrada de un caso de uso, no un comando de consola de Symfony.

## 4. Base de datos

| Concepto | Patrón | Ejemplo |
|---|---|---|
| Tabla | `{prefijo}_{entidad_plural}` | `lib_libros` |
| Clave primaria | `id`, UUID | `id` |
| Referencia a otra entidad | `{entidad}_id` | `libro_id` |
| Tipo de Doctrine | `snake_case` | `libro_id` |

## 5. Convenciones de código

- Todos los archivos PHP empiezan con `declare(strict_types=1);`.
- **Dominio:** no depende de Symfony, Doctrine ni API Platform. Por eso el mapeo de Doctrine va en XML y no en atributos.
- **Entidades:** constructor privado, método estático `create()` y sin setters públicos.
- **Identificadores:** en el dominio son value objects, no `string`.
- **Eventos:** son inmutables y llevan los identificadores como `string`.
- **Casos de uso:** un único método `execute()`, que recibe su `Command` o su `Criteria`.
- **API:** el `Resource` es un DTO, nunca la entidad de dominio. Providers y Processors delegan en los casos de uso, sin lógica de negocio.

## 6. Tests

- Se organizan por tipo y BC: `tests/Unit/{BC}/`, `tests/Integration/{BC}/` y `tests/Functional/{BC}/`.
- Los métodos siguen el patrón `should_{comportamiento}_when_{condición}`, por ejemplo `should_throw_exception_when_isbn_is_invalid`.
- Cada test se estructura en Given, When, Then.
