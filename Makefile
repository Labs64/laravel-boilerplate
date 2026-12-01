# Shortcuts for the Docker development environment. Run "make help".
export HOST_UID := $(shell id -u)
export HOST_GID := $(shell id -g)

COMPOSE := docker compose -f docker-compose.yml -f docker-compose.utils.yml
RUN := $(COMPOSE) exec laravel-env

.PHONY: help up setup down shell test check dev logs

help: ## Show this help
	@grep -E '^[a-z-]+:.*## ' $(MAKEFILE_LIST) | awk -F ':.*## ' '{printf "  make %-8s %s\n", $$1, $$2}'

up: ## Build and start the containers
	@test -f .env || cp .env.example .env
	$(COMPOSE) up -d --build --wait

setup: up ## Start everything and install the application
	$(RUN) ./dockerfiles/bin/prj-build.sh

down: ## Stop the containers (the database is kept)
	$(COMPOSE) down

shell: ## Open a shell in the PHP container
	$(RUN) bash

test: ## Run the tests
	$(RUN) composer test

check: ## Code style, static analysis and tests
	$(RUN) composer check

dev: ## Start the Vite dev server with hot reload
	$(COMPOSE) exec -e VITE_HOST=0.0.0.0 laravel-env npm run dev

logs: ## Follow the container logs
	$(COMPOSE) logs -f
