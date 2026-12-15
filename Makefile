# TRANSPRO — commandes du projet. `make help` liste toutes les cibles.
# Par défaut les commandes s'exécutent sur la machine hôte (PHP, Node, PostgreSQL, Redis locaux).
# Les cibles up/down/restart/logs pilotent l'environnement Docker Compose.

SHELL := /bin/bash
.DEFAULT_GOAL := help
PHP ?= php
COMPOSER ?= composer
NPM ?= npm
DC ?= docker compose

.PHONY: help setup doctor up down restart dev build migrate seed test test-fast test-backend test-frontend test-e2e lint format typecheck analyse verify logs

help: ## Affiche cette aide
	@grep -E '^[a-zA-Z_-]+:.*?## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[32m%-14s\033[0m %s\n", $$1, $$2}'

setup: ## Installe les dépendances, crée .env, la clé, migre et compile les assets
	$(COMPOSER) install --no-interaction
	@test -f .env || cp .env.example .env
	@grep -q '^APP_KEY=base64' .env || $(PHP) artisan key:generate
	$(NPM) ci --no-audit --no-fund
	$(PHP) artisan migrate --force
	$(PHP) artisan storage:link --force
	$(NPM) run build:only

doctor: ## Vérifie l'environnement (outils, extensions, services, réseau)
	@scripts/preflight.sh

up: ## Démarre l'environnement Docker (app, nginx, pgsql, redis, mailpit, horizon, scheduler)
	$(DC) up -d --build

down: ## Arrête l'environnement Docker
	$(DC) down

restart: ## Redémarre l'environnement Docker
	$(DC) restart

logs: ## Suit les logs (Docker si actif, sinon storage/logs)
	@if $(DC) ps -q 2>/dev/null | grep -q .; then $(DC) logs -f --tail=100; else tail -n 100 -f storage/logs/laravel.log; fi

dev: ## Serveur Laravel + file d'attente + Vite (rechargement à chaud)
	@scripts/dev.sh

build: ## Build de production des assets (avec vérification des types)
	$(NPM) run build

migrate: ## Exécute les migrations
	$(PHP) artisan migrate

seed: ## Alimente la base (données de référence)
	$(PHP) artisan db:seed

test: test-backend test-frontend test-e2e ## Toutes les suites de tests

test-fast: ## Tests rapides : unitaires PHP + Vitest
	$(PHP) vendor/bin/pest --testsuite=Unit,Arch
	$(NPM) run test

test-backend: ## Tests Pest (Unit, Arch, Feature — PostgreSQL de test)
	$(PHP) vendor/bin/pest

test-frontend: ## Tests Vitest
	$(NPM) run test

test-e2e: ## Tests Playwright (compile les assets puis lance le serveur)
	$(NPM) run build:only
	$(NPM) run test:e2e

lint: ## Pint (test), ESLint, Prettier (vérification)
	$(PHP) vendor/bin/pint --test
	$(NPM) run lint
	$(NPM) run format:check
	$(NPM) run api:check

format: ## Corrige le style (Pint, ESLint --fix, Prettier)
	$(PHP) vendor/bin/pint
	$(NPM) run lint:fix
	$(NPM) run format

typecheck: ## Vérification TypeScript (vue-tsc)
	$(NPM) run typecheck

analyse: ## Analyse statique PHP (Larastan niveau 8)
	$(PHP) -d memory_limit=1G vendor/bin/phpstan analyse --no-progress

verify: lint typecheck analyse test-backend test-frontend build test-e2e ## Boucle qualité complète (LOOP C)
	@echo "✔ verify : toutes les vérifications sont passées"
