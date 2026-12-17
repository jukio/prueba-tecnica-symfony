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

<!-- Solo si hace falta algún paso más. -->

## Qué he dejado fuera

## Qué mejoraría

## Supuestos

<!-- Decisiones tomadas ante puntos ambiguos del enunciado. -->

## Tiempo dedicado

## Uso de IA

<!-- Herramientas, partes en las que las has usado (archivos o carpetas) y qué has revisado, corregido o descartado. Si no has usado ninguna, indícalo. -->
