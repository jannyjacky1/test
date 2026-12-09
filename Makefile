COMPOSE := docker compose
CONSOLE := $(COMPOSE) exec -T php php bin/console
COMPOSER := $(COMPOSE) exec -T php composer

.DEFAULT_GOAL := help

.PHONY: help install up migrate fixtures db-create db-reset test down destroy

help: ## Show available commands
	@grep -E '^[a-zA-Z_-]+:.*?## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  %-12s %s\n", $$1, $$2}'

install: up ## Deploy from scratch: containers, dependencies, clean database, migrations, fixtures
	$(COMPOSER) install --no-interaction
	$(MAKE) --no-print-directory db-reset

up: ## Build and start containers, wait until they are ready
	$(COMPOSE) up -d --build --wait

migrate: ## Apply pending migrations
	$(CONSOLE) doctrine:migrations:migrate --no-interaction --allow-no-migration

fixtures: ## Reload mock data (purges the database)
	$(CONSOLE) doctrine:fixtures:load --no-interaction

db-create: ## Create the database if it does not exist
	$(CONSOLE) doctrine:database:create --if-not-exists

db-reset: ## Drop and recreate the database, apply migrations and fixtures
	$(CONSOLE) doctrine:database:drop --force --if-exists
	$(CONSOLE) doctrine:database:create
	$(CONSOLE) doctrine:migrations:migrate --no-interaction --allow-no-migration
	$(CONSOLE) doctrine:fixtures:load --no-interaction

test: ## Run PHPUnit
	$(COMPOSE) exec -T php php bin/phpunit

down: ## Stop containers, keep database data
	$(COMPOSE) down

destroy: ## Stop containers and delete database data
	$(COMPOSE) down -v
