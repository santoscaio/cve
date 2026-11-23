# CVE Monitor

Web application that watches selected products against the public CVE feed at https://cve.now/latest.

The `app` container serves the interface. The `sync` container is the only process that reads the feed. On its first start it imports the last 30 days. Later runs, every day at 06:00 Europe/Lisbon, import the previous day.

## Requirements

- Docker with Compose
- PHP 8.5 or newer inside the image
- MySQL reachable from the containers

## Configuration

Copy `.env.example` to `.env` and set `APP_KEY`, the MySQL credentials, `ADMIN_EMAIL` and `ADMIN_PASSWORD`.

```bash
docker compose up --build -d
```

Open http://localhost:8089 and sign in with the admin account from `.env`.

Run the test suite inside the image:

```bash
docker compose run --rm --entrypoint php app artisan test
```
