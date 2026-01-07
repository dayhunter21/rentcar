# Simple helpers for running tests in a PHP 8.3 container

.PHONY: test

test:
	docker compose -f docker-compose.test.yml up --build --abort-on-container-exit --exit-code-from app

.PHONY: test-down

test-down:
	docker compose -f docker-compose.test.yml down -v
