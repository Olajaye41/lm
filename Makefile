.PHONY: up down status logs migrate test cron health

# Default target
all: test

up:
	@echo "Starting production Docker Compose stack..."
	docker compose up -d --build

down:
	@echo "Stopping production Docker Compose stack..."
	docker compose down

status:
	@echo "Container Status:"
	docker compose ps

logs:
	docker compose logs -f

migrate:
	@echo "Running database migrations..."
	@php cli/migrate.php

cron:
	@echo "Executing production background cron..."
	@php cli/cron.php

test:
	@echo "Executing verification test suite..."
	@php tests/csp_inline_handlers_test.php
	@php tests/logger_path_test.php
	@php tests/database_path_test.php
	@php tests/quiz_import_test.php
	@php tests/public_course_share_test.php
	@php tests/course_registration_import_test.php
	@php tests/verify.php

health:
	@echo "Pinging health check endpoint..."
	@curl -s http://localhost:8080/health | grep -E "status|healthy"
