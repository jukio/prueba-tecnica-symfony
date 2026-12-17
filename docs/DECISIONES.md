# Decisiones de diseño

Monolito modular: `Curso` e `Inscripcion` viven en el mismo proceso y la misma base de datos MySQL, pero en tablas separadas (`cur_cursos`, `ins_inscripciones`), sin claves foráneas ni relaciones Doctrine entre ellas. `Inscripcion` solo guarda el `curso_id`.

**Quién controla las plazas: `Curso`.** La capacidad (`plazasMaximas`) y la ocupación (`plazasOcupadas`) viven en el mismo agregado, así la regla "no se supera el máximo" se protege en un solo punto y con un solo bloqueo de fila. Si la ocupación se calculara en `Inscripcion` (contando activas), `Curso` tendría que preguntar a otro BC para validar su propia invariante. Coste asumido: `Inscripcion` debe pedir a `Curso` que reserve la plaza. No existe baja voluntaria (fuera de alcance), así que el contador solo crece; si se añadiera, haría falta un `liberarPlaza`.

## Caso A: inscribirse (¿admite el curso la inscripción?)

| Estrategia | Ventajas | Inconvenientes |
|---|---|---|
| **A1. Llamada síncrona a una fachada de `Curso`** | Consistencia fuerte en la misma transacción; el resultado es inmediato; sencilla | `Inscripcion` depende de `Curso` en tiempo de ejecución; si `Curso` cae, no se puede inscribir |
| A2. Réplica local: `Inscripcion` guarda una copia de estado/plazas alimentada por eventos | Sin acoplamiento en ejecución; funciona si `Curso` cae | Consistencia eventual: se puede inscribir en un curso recién cancelado o superar plazas; las plazas no se pueden replicar con seguridad; mucha más complejidad |
| A3. Inscripción pendiente + confirmación asíncrona por eventos | Desacoplado y tolerante a fallos | El alumno no sabe al momento si tiene plaza; estados intermedios, compensaciones y reintentos |

**Elegida: A1.** Reservar una plaza es una decisión que debe ser inmediata y exacta; la consistencia eventual aquí significa vender plazas que no existen. `Curso` expone `CursoFacadeInterface::reservarPlaza()` en su `Application` (fuera de `UseCase/`, como permite el ADR). La fachada devuelve un enum (`ReservaPlazaResultado`) y no excepciones, para que `Inscripcion` no conozca el dominio de `Curso`; `Inscripcion` lo traduce a sus propias excepciones. Todo corre en una transacción: si falla el guardado de la inscripción, la plaza reservada se deshace. La dependencia es unidireccional en esta dirección (`Inscripcion` a `Curso`).

## Caso B: cancelar un curso (cancelar sus inscripciones)

| Estrategia | Ventajas | Inconvenientes |
|---|---|---|
| B1. `Curso` llama directamente a `Inscripcion` | Simple | `Curso` pasa a depender de `Inscripcion`, y `Inscripcion` ya depende de `Curso`: dependencia mutua, prohibida por el espíritu del ADR |
| **B2. Evento de dominio `CursoWasCancelledEvent`, entregado de forma síncrona** | `Curso` no sabe quién escucha; se puede añadir otro suscriptor sin tocarlo; el evento es parte del contrato permitido (`Domain/Event`); todo es atómico: si el suscriptor falla, el curso no queda cancelado | Síncrono: cancelar un curso con miles de inscripciones alarga la petición; el fallo de un suscriptor bloquea la cancelación |
| B3. Evento asíncrono con outbox (Messenger) | Escala; reintentos; tolera caídas | Consistencia eventual (un curso cancelado con inscripciones activas durante un tiempo); infraestructura extra; el suscriptor debe ser idempotente |

**Elegida: B2.** Para el volumen de una academia, la atomicidad vale más que la latencia, y evita estados intermedios incoherentes entre BC. El suscriptor es idempotente (solo cancela las que siguen activas), por lo que pasar a B3 mañana es cambiar el transporte, no el diseño. El evento lleva el id como `string`.

## Caso C: consultar mis inscripciones (datos de los dos BC)

| Estrategia | Ventajas | Inconvenientes |
|---|---|---|
| C1. `JOIN` entre `ins_inscripciones` y `cur_cursos` | Una sola query | Prohibido por el ADR: acopla esquemas y se salta las reglas de `Curso` |
| C2. Una llamada a `Curso` por inscripción | Fácil | N+1: las queries crecen con las inscripciones (incumple el requisito) |
| **C3. Consulta por lotes: inscripciones del alumno y después `findResumenes(ids)` de `Curso`** | Siempre 2 queries; respeta fronteras; `Curso` decide qué expone | Composición en memoria; un ids muy largo implica un `IN` grande (aceptable: un alumno tiene decenas, no millones) |
| C4. Vista de lectura propia (CQRS), alimentada por eventos | Una query y cero dependencias en lectura | Más piezas, consistencia eventual y proyecciones que mantener |

**Elegida: C3.** `Curso` ofrece `CursoFacadeInterface::findResumenes(array $ids)`, que devuelve un DTO `CursoResumen` (id, título, fecha). `ListInscripcionQuery` lo traduce a su propio `CursoDeInscripcionDto`. C4 sería la evolución natural si la lectura se convirtiera en un cuello de botella.

## Plazas y concurrencia

Si dos alumnos piden la última plaza a la vez, ambos podrían leer `plazasOcupadas = 9` de 10 y ambos escribir 10. La solución implementada es un **bloqueo pesimista**: `findByIdForUpdate` hace `SELECT ... FOR UPDATE` sobre la fila del curso dentro de la transacción, de modo que la segunda petición espera, lee 10 y recibe `SinPlazas` (409). El mismo bloqueo serializa las peticiones duplicadas del mismo alumno, porque la comprobación de duplicado se hace después de tomarlo. Alternativas: bloqueo optimista con columna `version` (reintentar al fallar; mejor con poca contención) o `UPDATE cur_cursos SET plazas_ocupadas = plazas_ocupadas + 1 WHERE id = ? AND plazas_ocupadas < plazas_maximas` y comprobar las filas afectadas (atómico, sin bloqueo largo, pero la regla de dominio saldría de la entidad). Esta solución no está cubierta por un test de concurrencia real (requeriría procesos paralelos).

## Evolución: cada BC como servicio independiente con su base de datos

- **A:** `CursoFacadeInterface` pasa a ser un cliente HTTP/gRPC. Se pierde la transacción común: hace falta una **saga** (reservar plaza en `Curso`, crear inscripción, compensar con `liberarPlaza` si falla) y la reserva debe ser idempotente (clave de idempotencia por inscripción).
- **B:** el evento deja de ser en proceso y viaja por un broker (Kafka, RabbitMQ) con **outbox** para publicar de forma fiable, entrega al-menos-una-vez y suscriptor idempotente (ya lo es). Se acepta consistencia eventual.
- **C:** se pierde el acceso a `cur_cursos`: o llamadas por lotes a la API de `Curso` (con caché y degradación si falla), o mejor una **proyección local** de cursos en `Inscripcion` alimentada por eventos (C4).
- Los ids ya viajan como `string` y cada BC tiene su propio tipo de id, y no hay claves foráneas: la separación física de tablas no requiere migrar datos entre esquemas.
