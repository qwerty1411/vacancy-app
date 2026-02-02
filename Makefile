up:
	docker compose up --build

down:
	docker compose down

test:
	docker compose run --rm app composer install
	docker compose run --rm app vendor/bin/phpunit
