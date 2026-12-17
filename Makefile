.PHONY: install start stop reset ssh logs diff migrate test

EXEC = docker compose exec app

install: ## Construye, arranca e instala todo
	docker compose up -d --build --wait
	$(EXEC) composer install
	$(MAKE) migrate

start: ## Arranca los contenedores
	docker compose up -d --wait

stop: ## Para los contenedores
	docker compose down

reset: ## Borra la base de datos y vuelve a instalar
	docker compose down -v
	$(MAKE) install

ssh: ## Abre una consola en el contenedor
	$(EXEC) bash

logs: ## Muestra los logs
	docker compose logs -f app

diff: ## Genera una migración a partir del mapeo
	$(EXEC) bin/console doctrine:migrations:diff

migrate: ## Ejecuta las migraciones
	$(EXEC) bin/console doctrine:migrations:migrate -n --allow-no-migration

test: ## Lanza los tests (args="--filter Curso")
	$(EXEC) bin/console doctrine:migrations:migrate -n --allow-no-migration --env=test -q
	$(EXEC) bin/phpunit $(args)
