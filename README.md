# Prueba técnica: cursos e inscripciones

El enunciado está en [ENUNCIADO.md](ENUNCIADO.md) y las normas del proyecto en dos ADR:

- [Estructura y nomenclatura](docs/ADR-nomenclatura.md)
- [Dependencias entre bounded contexts](docs/ADR-comunicacion-entre-bc.md)

## Arranque

Necesitas Docker con Docker Compose y, opcionalmente, `make`.

```bash
make install   # construye, arranca e instala dependencias
make test      # lanza los tests
```

La API queda en <http://localhost:8080/api>, con la documentación interactiva. Para comprobar que funciona:

```bash
curl -H 'Authorization: Bearer token-gestor' http://localhost:8080/api/perfil
```

Si el puerto 8080 o el 33060 (MySQL) están ocupados, elige otros: `APP_PORT=8081 DB_PORT=33061 make install`. Usa las mismas variables con el resto de comandos `make`, o expórtalas en tu consola.

### Otros comandos

| Comando | Qué hace |
|---|---|
| `make start` / `make stop` | Arranca o para los contenedores |
| `make diff` | Genera una migración a partir del mapeo |
| `make migrate` | Ejecuta las migraciones |
| `make test args="--filter Curso"` | Lanza solo algunos tests |
| `make ssh` | Abre una consola en el contenedor |
| `make logs` | Muestra los logs |
| `make reset` | Borra la base de datos y reinstala |

<details>
<summary>Sin <code>make</code></summary>

```bash
docker compose up -d --build --wait
docker compose exec app composer install
docker compose exec app bin/console doctrine:migrations:migrate -n --allow-no-migration
docker compose exec app bin/console doctrine:migrations:migrate -n --allow-no-migration --env=test
docker compose exec app bin/phpunit
```

</details>

## Qué incluye el proyecto base

- **Autenticación simulada:** los tokens están en `config/services.yaml`. Toda la API exige token, salvo su documentación. El identificador del usuario es `getUserIdentifier()`.
- **Endpoint de ejemplo:** `GET /api/perfil` devuelve el usuario del token. Está en `src/Shared/Infrastructure/Api/`. Puedes borrarlo junto con su test.
- **Carpetas de los BC `Curso` e `Inscripcion`:** vacías y ya configuradas para el mapeo XML de Doctrine (`Infrastructure/Persistence/Doctrine/Mapping/`) y los recursos de API Platform (`Infrastructure/Api/Resource/`).
- **Tests:** PHPUnit con una base de datos propia. Cada test se ejecuta en una transacción que se deshace al terminar.
- **Test de arquitectura:** falla si un BC usa código interno del otro. Está en `tests/Unit/Arquitectura/`.

No incluye nada para comunicar los BC: esa decisión es tuya.

---

# Solución

Completa estos apartados.

## Cambios en el arranque

Solo se da permiso de ejecución a `bin/console` y `bin/phpunit`, que el proyecto base commiteó sin él y hacían fallar `make install` en Linux. `make install` y `make test` funcionan igual. Se añadió una migración (`migrations/Version20261217000000.php`) que `make install` ejecuta. Se escribió a mano porque `make diff` necesita el contenedor; conviene comprobar con `bin/console doctrine:schema:validate` que el mapeo y la base coinciden.

La colección y el entorno de Postman están en `postman/`. Ejecuta la colección en orden (carpeta "Flujo completo" primero).

## Arquitectura en una pantalla

- `Curso` es dueño de las plazas (capacidad y ocupación). Expone a otros BC una fachada en `Application/Facade` y un evento (`Domain/Event/CursoWasCancelledEvent`).
- `Inscripcion` consume esa fachada (casos A y C) y escucha el evento (caso B). Nunca toca tablas ni clases internas de `Curso`.
- Razonamiento completo, alternativas, concurrencia y evolución: [docs/DECISIONES.md](docs/DECISIONES.md).

## Qué he dejado fuera

- Test de concurrencia real sobre la última plaza (requiere procesos paralelos). El bloqueo pesimista está implementado y razonado, no probado bajo carga.
- Liberar plazas: no hay baja voluntaria, el contador de ocupación solo crece.
- Entrega asíncrona del evento de cancelación (outbox). Hoy es síncrona y atómica.
- Un `GET /api/inscripciones/{id}`: no se pidió; la ruta existe solo como `NotExposed` para que API Platform genere el IRI.

## Qué mejoraría

- Outbox y Messenger para el caso B si crece el volumen de inscripciones por curso.
- Proyección de lectura propia en `Inscripcion` (CQRS) si el listado se vuelve crítico.
- Bloqueo con `UPDATE ... WHERE plazas_ocupadas < plazas_maximas` para reducir la ventana de bloqueo.
- Roles y tokens reales (JWT) en lugar de los tokens fijos.

## Supuestos

- `POST /api/inscripciones` con un curso inexistente devuelve **422**, no 404: la URL existe y el dato inválido está en el cuerpo (el 404 queda para recursos de la URL).
- Un curso cancelado o sin plazas devuelve **409**.
- `fechaInicio` se envía como `YYYY-MM-DD`; no se valida que sea futura (el enunciado no lo pide).
- Una inscripción cancelada no impide que el alumno se inscriba de nuevo en un curso abierto (solo cuenta la activa).
- `GET /api/inscripciones` ordena de la más reciente a la más antigua (UUID v7).
- Para recibir el JSON plano del enunciado hay que enviar `Accept: application/json`; sin él, API Platform responde en JSON-LD (`application/ld+json`) con el mismo contenido más los campos `@context`, `@id` y `@type`. La colección de Postman ya envía esa cabecera.
- `ROLE_GESTOR` no puede inscribirse y `ROLE_ALUMNO` no puede crear ni cancelar cursos.

## Tiempo dedicado

Aproximadamente 2 horas en total: la generación inicial con IA (unos 30 minutos según el historial de git) y las sesiones posteriores de verificación, corrección y preparación de la entrega.

## Uso de IA

- **Herramienta:** Claude Code (modelo Sonnet 5.5). Una segunda instancia de IA hizo una auditoría independiente del código.
- **Dónde:** código de `src/` (ambos BC y `Shared`), tests de `tests/`, `docs/DECISIONES.md`, `postman/` y los apartados de este README.
- **Qué propuso la IA:** las decisiones de diseño: `Curso` como dueño de las plazas, la estrategia elegida en cada caso (A1, B2, C3) y el 422 para un curso inexistente en `POST /api/inscripciones`.
- **Qué se revisó y corrigió:** la IA escribió el código y yo dirigí el trabajo. Una vez generado, he revisado el código y las decisiones de diseño. La auditoría independiente encontró fallos que se corrigieron: datos mal tipados o fuera de rango daban 500 en vez de 422 (el mapa `exception_to_status` pisaba los valores por defecto de API Platform), un caso de Postman que decía probar la inscripción duplicada y en realidad probaba "sin plazas", y varios nombres que no seguían el ADR de nomenclatura. También se comprobó a mano que dos peticiones simultáneas por la última plaza no sobrevenden.
- **Verificación:** `make test` (49 tests en verde), `doctrine:schema:validate` (mapeo y base en sincronía) y la colección de Postman ejecutada con newman (21 peticiones, 26 aserciones, 0 fallos). Al ejecutarlos se corrigió un test de integración que reutilizaba el `EntityManager` entre pasos; ahora lo limpia para simular peticiones distintas.
- **Descartado:** relación Doctrine y `JOIN` entre BC (prohibido por el ADR), llamada directa de `Curso` a `Inscripcion` (dependencia mutua) y atributos de Doctrine en el dominio.
