# Prueba técnica backend: cursos e inscripciones

## Contexto

Una academia quiere una API para publicar cursos y gestionar las inscripciones de sus alumnos. La solución tiene dos bounded contexts (BC):

- **Curso**: qué cursos se ofrecen, con cuántas plazas y en qué estado están.
- **Inscripcion**: qué alumno está inscrito en qué curso.

Cada BC tiene su modelo y sus reglas, pero se necesitan mutuamente. Cómo se comunican es la parte más importante de la prueba.

## Tiempo

Dedica **entre 2 y 4 horas**. A las 4 horas, para: preferimos una solución pequeña y bien razonada a una completa con prisas. Lo que quede fuera, explícalo en el README.

Si vas justo de tiempo, este es el orden de prioridad:

1. Reglas de negocio en el dominio y separación entre los dos BC.
2. Comunicación entre BC: implementación y documento de decisiones.
3. API, token y colección de Postman.
4. Tests.

## Stack

- PHP 8.4, Symfony 6.4, API Platform 4.3, Doctrine ORM y MySQL 8.4.
- DDD y arquitectura hexagonal.

Te damos un **proyecto base con Docker** para que dediques el tiempo al diseño y no a la configuración. El [README](README.md) explica cómo arrancarlo y qué incluye. Puedes cambiar lo que quieras y añadir los paquetes que necesites; si el cambio es relevante, explícalo.

Sigue las normas de estos dos ADR:

- [Estructura y nomenclatura](docs/ADR-nomenclatura.md).
- [Dependencias entre bounded contexts](docs/ADR-comunicacion-entre-bc.md): qué puede conocer un BC del otro.

## Funcionalidad

### Reglas de negocio

**Curso**

- Tiene título, fecha de inicio y número máximo de plazas.
- El título no puede estar vacío y las plazas deben ser al menos 1.
- Se crea en estado `abierto` y se puede cancelar. Un curso cancelado no se puede volver a cancelar ni a abrir.

**Inscripcion**

- Un alumno solo puede inscribirse en un curso que exista, esté abierto y tenga plazas libres.
- Un alumno no puede tener dos inscripciones activas en el mismo curso.
- Se crea en estado `activa`.
- Cuando se cancela un curso, todas sus inscripciones activas pasan a `cancelada`.

Tú decides qué BC controla la ocupación de las plazas. Explica por qué.

### Endpoints

| Método y ruta | Quién | Qué hace |
|---|---|---|
| `POST /api/cursos` | Gestor | Crea un curso |
| `GET /api/cursos/{id}` | Gestor o alumno | Devuelve un curso |
| `POST /api/cursos/{id}/cancelacion` | Gestor | Cancela un curso |
| `POST /api/inscripciones` | Alumno | Inscribe en un curso al alumno del token |
| `GET /api/inscripciones` | Alumno | Devuelve las inscripciones del alumno del token, con datos de sus cursos |

Cada elemento de `GET /api/inscripciones` **combina datos de los dos BC**:

```json
{
  "id": "0193a1f2-7c1e-7b52-9f39-5f0c6d3c2b11",
  "estado": "activa",
  "curso": {
    "id": "0193a1f0-2b4d-7d0a-8a51-9e7b1c4f6a20",
    "titulo": "Introducción a la cerámica",
    "fechaInicio": "2027-03-01"
  }
}
```

Devuelve tanto las inscripciones activas como las canceladas, sin paginar.

Códigos de respuesta esperados:

| Situación | Código |
|---|---|
| Datos no válidos | 422 |
| Falta el token o no es válido | 401 |
| El usuario no tiene permiso | 403 |
| El recurso de la URL no existe | 404 |
| La operación incumple una regla de negocio (curso cancelado, sin plazas, inscripción duplicada…) | 409 |

Si en `POST /api/inscripciones` el curso indicado no existe, elige el código y justifícalo.

### Autenticación simulada

No hace falta registro, login ni tabla de usuarios. El proyecto base ya reconoce estos tokens fijos, enviados en la cabecera `Authorization: Bearer <token>`. Los permisos de cada endpoint los pones tú.

| Token | Rol | Identificador |
|---|---|---|
| `token-gestor` | `ROLE_GESTOR` | `3f0c2f0e-6a55-4c0e-9d0b-0d2a6f6f1a01` |
| `token-alumno-1` | `ROLE_ALUMNO` | `3f0c2f0e-6a55-4c0e-9d0b-0d2a6f6f1a02` |
| `token-alumno-2` | `ROLE_ALUMNO` | `3f0c2f0e-6a55-4c0e-9d0b-0d2a6f6f1a03` |

## Comunicación entre bounded contexts

Hay tres momentos en los que un BC necesita al otro:

- **Caso A, inscribirse:** hay que saber si el curso admite la inscripción.
- **Caso B, cancelar un curso:** hay que cancelar sus inscripciones.
- **Caso C, consultar mis inscripciones:** la respuesta lleva datos de `Inscripcion` y de `Curso`.

### Qué hay que implementar

Una solución para cada caso. No tiene por qué ser la misma en los tres.

Condiciones:

- Se cumplen las reglas del [ADR de dependencias](docs/ADR-comunicacion-entre-bc.md). El proyecto base incluye un test que comprueba parte de ellas y debe seguir pasando.
- En el caso C, el número de consultas a la base de datos no crece con el número de inscripciones.

### Qué hay que documentar

En `docs/DECISIONES.md`, de dos páginas como máximo, incluye:

1. **Al menos dos estrategias por caso**, con las ventajas e inconvenientes de cada una: acoplamiento, consistencia de los datos, qué ocurre si algo falla y complejidad.
2. **Cuál has elegido** en cada caso y por qué.
3. **Plazas y concurrencia:** qué ocurre si dos alumnos piden a la vez la última plaza. No hace falta implementarlo, pero sí explicar cómo lo resolverías.
4. **Evolución:** qué cambiarías si mañana cada BC fuera un servicio independiente con su propia base de datos.

No buscamos una respuesta única, sino ver cómo razonas.

## Tests

No pedimos un porcentaje de cobertura. Como mínimo:

- Tests unitarios de las reglas del dominio.
- Un test que compruebe que, al cancelar un curso, sus inscripciones quedan canceladas.
- Un test de `GET /api/inscripciones` que compruebe que devuelve los datos de los dos BC.

## Uso de herramientas de IA

Puedes usarlas, está bien no pasa nada. A cambio, te pedimos transparencia: incluye en el README un apartado «Uso de IA» que indique:

- Qué herramientas has usado.
- En qué partes: código, tests, documentación, decisiones de diseño… Cita los archivos o carpetas.
- Qué has revisado, corregido o descartado de lo que te propusieron.

Si no has usado ninguna, indícalo también.

## Entregable

Un repositorio Git (enlace o ZIP con la carpeta `.git`), cuyo primer commit sea el proyecto base sin cambios, con:

1. **El proyecto Symfony** con API Platform, listo para arrancar.
2. **`README.md`** completado: cómo arrancar el proyecto y lanzar los tests, lo que has dejado fuera, qué mejorarías, el tiempo que le has dedicado y el uso de IA.
3. **`docs/DECISIONES.md`**, descrito más arriba.
4. **La carpeta `postman/`** con la colección y el entorno exportados en JSON:
   - El entorno define la URL base y los tres tokens como variables.
   - La colección cubre todos los endpoints.
   - Las peticiones, ejecutadas en orden, recorren el flujo completo: crear curso, inscribir a un alumno, consultar sus inscripciones, cancelar el curso y comprobar que la inscripción aparece cancelada. Los identificadores pasan de una petición a otra mediante variables.
   - Incluye al menos dos casos de error, por ejemplo un 401 y un 409.

Haz commits pequeños: nos interesa ver cómo avanzas.

## Fuera de alcance

Registro y login, frontend, edición y borrado de cursos, baja voluntaria de una inscripción, otros listados, paginación, envío de correos, despliegue e integración continua.

## Qué valoramos

| Aspecto | Peso |
|---|---|
| Comunicación entre BC: solución y razonamiento | 35 % |
| Dominio y arquitectura hexagonal | 30 % |
| API Platform, token y colección de Postman | 15 % |
| Tests | 10 % |
| README, claridad del código y nomenclatura | 10 % |

