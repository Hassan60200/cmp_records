# Raccourcis Docker pour CMP Records. Lancer `make help` pour la liste.
DC = docker compose
PHP = $(DC) exec php
CONSOLE = $(PHP) php bin/console

.DEFAULT_GOAL := help
.PHONY: help start up down restart logs worker-logs stripe-logs stripe-secret install jwt db migrate test test-db sh lint-front typecheck-front phpstan

help: ## Affiche cette aide
	@grep -E '^[a-zA-Z_-]+:.*?## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-12s\033[0m %s\n", $$1, $$2}'

start: up install jwt db migrate ## Première installation complète (à lancer une fois)
	@echo "Back : http://localhost:8000  |  Front : http://localhost:3000"

up: ## Démarre les conteneurs
	$(DC) up -d --build

down: ## Arrête les conteneurs (les données MySQL sont conservées)
	$(DC) down

restart: down up ## Redémarre les conteneurs

logs: ## Affiche les logs (Ctrl+C pour quitter)
	$(DC) logs -f

worker-logs: ## Affiche les logs du worker (tâches planifiées : rappels de la veille, acomptes impayés)
	$(DC) logs -f worker

stripe-logs: ## Affiche les logs de stripe-cli (webhooks Stripe relayés au back)
	$(DC) logs -f stripe-cli

stripe-secret: ## Affiche le secret de signature des webhooks de stripe-cli (à copier dans .env.local)
	@$(DC) logs stripe-cli | grep -o 'whsec_[A-Za-z0-9]*' | tail -1

install: ## Installe les dépendances Composer
	$(PHP) composer install --no-interaction

jwt: ## Génère les clés JWT si elles n'existent pas
	$(CONSOLE) lexik:jwt:generate-keypair --skip-if-exists

db: ## Crée la base de dev si besoin
	$(CONSOLE) doctrine:database:create --if-not-exists

migrate: ## Joue les migrations Doctrine
	$(CONSOLE) doctrine:migrations:migrate --no-interaction

test-db: ## Crée la base de test si besoin
	$(CONSOLE) doctrine:database:create --if-not-exists --env=test

test: test-db ## Lance les tests PHPUnit
	$(PHP) php bin/phpunit

sh: ## Ouvre un shell dans le conteneur PHP
	$(PHP) bash

lint-front: ## Lance le lint du front
	$(DC) exec front npm run lint

typecheck-front: ## Vérifie les types TypeScript du front
	$(DC) exec front npx tsc --noEmit

phpstan: ## Lance l'analyse statique PHPStan
	$(PHP) vendor/bin/phpstan analyse --memory-limit=1G
