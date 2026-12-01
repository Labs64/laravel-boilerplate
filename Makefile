# Shortcuts for the Docker development environment. Run "make help".
export HOST_UID := $(shell id -u)
export HOST_GID := $(shell id -g)

COMPOSE := docker compose
RUN := $(COMPOSE) exec laravel-env

.PHONY: help up setup down clean shell test check dev logs

help: ## Show this help
	@grep -E '^[a-z-]+:.*## ' $(MAKEFILE_LIST) | awk -F ':.*## ' '{printf "  make %-8s %s\n", $$1, $$2}'

up: ## Build and start the containers
	@test -f .env || cp .env.example .env
	$(COMPOSE) up -d --build --wait --remove-orphans

setup: up ## Start everything, install the application and run the tests
	$(RUN) composer setup
	$(RUN) composer test

down: ## Stop the containers (the database is kept)
	$(COMPOSE) down --remove-orphans
	rm -f public/hot

clean: ## Delete the containers, the DATABASE and all installed files
	$(COMPOSE) down --volumes --remove-orphans
	rm -rf node_modules vendor public/build public/vendor public/hot bootstrap/cache/*.php
	find storage/framework storage/logs -type f ! -name '.git*' -delete

shell: ## Open a shell in the PHP container
	$(RUN) bash

test: ## Run the tests
	$(RUN) composer test

check: ## Code style, static analysis and tests
	$(RUN) composer check

dev: ## Start the Vite dev server with hot reload
	$(RUN) npm run dev

logs: ## Follow the container logs
	$(COMPOSE) logs -f
