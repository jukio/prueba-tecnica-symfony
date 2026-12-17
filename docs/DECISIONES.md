# Decisiones de diseño

Monolito modular: `Curso` e `Inscripcion` comparten proceso y base MySQL, pero con tablas separadas (`cur_cursos`, `ins_inscripciones`) y sin claves foráneas ni relaciones Doctrine entre ellas. `Inscripcion` solo guarda el `curso_id`.

**Quién controla las plazas: `Curso`.** Capacidad (`plazasMaximas`) y ocupación (`plazasOcupadas`) viven en el mismo agregado: la regla "no se supera el máximo" se protege en un solo punto y con un solo bloqueo de fila. Si la ocupación se calculara en `Inscripcion`, `Curso` tendría que preguntar a otro BC para validar su propia invariante. Coste: `Inscripcion` pide a `Curso` que reserve la plaza. Sin baja voluntaria (fuera de alcance) el contador solo crece; con ella haría falta un `liberarPlaza`.

## Caso A: inscribirse (¿admite el curso la inscripción?)

| Estrategia | Ventajas | Inconvenientes |
|---|---|---|
| **A1. Llamada síncrona a una fachada de `Curso`** | Consistencia fuerte en la misma transacción; inmediata; sencilla | `Inscripcion` depende de `Curso` en tiempo de ejecución; si `Curso` cae, no se puede inscribir |
| A2. Réplica local: `Inscripcion` guarda una copia de estado/plazas alimentada por eventos | Sin acoplamiento en ejecución; funciona si `Curso` cae | Consistencia eventual: se puede inscribir en un curso recién cancelado o superar plazas (no se pueden replicar con seguridad); mucha más complejidad |
| A3. Inscripción pendiente + confirmación asíncrona por eventos | Desacoplado y tolerante a fallos | El alumno no sabe al momento si tiene plaza; estados intermedios y compensaciones |

**Elegida: A1.** Reservar una plaza debe ser inmediato y exacto: la consistencia eventual aquí significa vender plazas que no existen. `Curso` expone `CursoFacadeInterface::reservePlaza()` en su `Application`. Devuelve un enum (`ReservaPlazaResultado`) y no excepciones, para que `Inscripcion` no conozca el dominio de `Curso`; `Inscripcion` lo traduce a sus excepciones. Todo corre en una transacción: si falla el guardado de la inscripción, la reserva se deshace. La dependencia es unidireccional (`Inscripcion` a `Curso`).

## Caso B: cancelar un curso (cancelar sus inscripciones)

| Estrategia | Ventajas | Inconvenientes |
|---|---|---|
| B1. `Curso` llama directamente a `Inscripcion` | Simple | `Curso` pasa a depender de `Inscripcion`, y `Inscripcion` ya depende de `Curso`: dependencia mutua, prohibida por el espíritu del ADR |
| **B2. Evento de dominio `CursoWasCancelledEvent`, entregado de forma síncrona** | `Curso` no sabe quién escucha; se pueden añadir suscriptores sin tocarlo; el evento es contrato permitido (`Domain/Event`); atómico: si el suscriptor falla, el curso no queda cancelado | Síncrono: con miles de inscripciones alarga la petición; un suscriptor que falla bloquea la cancelación |
| B3. Evento asíncrono con outbox (Messenger) | Escala; reintentos; tolera caídas | Consistencia eventual (un curso cancelado con inscripciones activas durante un tiempo); infraestructura extra; suscriptor idempotente |

**Elegida: B2.** Para una academia, la atomicidad vale más que la latencia y evita estados intermedios incoherentes. El suscriptor es idempotente (solo cancela las inscripciones aún activas), así que pasar a B3 es cambiar el transporte, no el diseño.

## Caso C: consultar mis inscripciones (datos de los dos BC)

| Estrategia | Ventajas | Inconvenientes |
|---|---|---|
| C1. `JOIN` entre `ins_inscripciones` y `cur_cursos` | Una sola query | Prohibido por el ADR: acopla esquemas |
| C2. Una llamada a `Curso` por inscripción | Fácil | N+1: las queries crecen con las inscripciones |
| **C3. Consulta por lotes: inscripciones del alumno y después `findResumenes(ids)` de `Curso`** | Siempre 2 queries; respeta fronteras; `Curso` decide qué expone | Composición en memoria; `IN` grande si hay muchos ids (aceptable: un alumno tiene decenas) |
| C4. Vista de lectura propia (CQRS), alimentada por eventos | Una query y cero dependencias en lectura | Más piezas, consistencia eventual y proyecciones a mantener |

**Elegida: C3.** `Curso` ofrece `CursoFacadeInterface::findResumenes(array $ids)`, que devuelve un DTO `CursoResumen` (id, título, fecha). `ListInscripcionQuery` lo traduce a su propio `CursoDeInscripcionDto`. C4 sería la evolución si la lectura se volviera crítica.

## Plazas y concurrencia

Si dos alumnos piden la última plaza a la vez, ambos podrían leer `plazasOcupadas = 9` de 10 y escribir 10. Lo implementado es un **bloqueo pesimista**: `findByIdForUpdate` hace `SELECT ... FOR UPDATE` sobre la fila del curso dentro de la transacción; la segunda petición espera, lee 10 y recibe `SinPlazas` (409). El mismo bloqueo serializa las peticiones duplicadas del mismo alumno, porque el duplicado se comprueba después de tomarlo. Alternativas: bloqueo optimista con columna `version` (reintentos; mejor con poca contención) o `UPDATE ... SET plazas_ocupadas = plazas_ocupadas + 1 WHERE id = ? AND plazas_ocupadas < plazas_maximas` comprobando las filas afectadas (atómico, pero la regla saldría de la entidad). Sin test automatizado de concurrencia (requiere procesos paralelos); se comprobó a mano con peticiones simultáneas.

## Evolución: cada BC como servicio independiente con su base de datos

- **A:** la fachada pasa a ser un cliente HTTP/gRPC. Sin transacción común hace falta una **saga** (reservar, inscribir, compensar con `liberarPlaza` si falla) y una reserva idempotente.
- **B:** el evento viaja por un broker con **outbox** y entrega al-menos-una-vez; el suscriptor ya es idempotente.
- **C:** sin acceso a `cur_cursos`: una **proyección local** en `Inscripcion` alimentada por eventos (C4), o llamadas por lotes a `Curso`.
