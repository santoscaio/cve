# CVE Monitor

Source code: https://github.com/santoscaio/cve

Docker image: https://hub.docker.com/r/santoscaio/cve-monitor

The image name is `santoscaio/cve-monitor`. The current release is tag `1.0.3`, and `latest` points at that same release.

Web application that watches selected products against the public CVE feed at https://cve.now/latest and sends the matching alerts through Telegram.

The `app` container serves the interface. The `sync` container is the only process that reads the feed. On its first start it imports the last 30 days. Later runs import the feed every hour, in the timezone from `APP_TIMEZONE` (`Europe/Lisbon` by default). The Telegram report goes out every day at 21:00, with the alerts from yesterday and today.

## Interface

Sign in is required. The dashboard counts alerts for each watched product over the last 30 days. A product opens its own list, which can be filtered by severity and by KEV. Opening an alert shows the English text and the Portuguese translation.

![Sign in](https://raw.githubusercontent.com/santoscaio/cve/main/screens/_login.png)

![Alerts per day](https://raw.githubusercontent.com/santoscaio/cve/main/screens/_dashboard.png)

![Watched products](https://raw.githubusercontent.com/santoscaio/cve/main/screens/_products.png)

![Alerts filtered by severity](https://raw.githubusercontent.com/santoscaio/cve/main/screens/_filters.png)

![Alert in English and Portuguese](https://raw.githubusercontent.com/santoscaio/cve/main/screens/_read.png)

## Requirements

- Docker with Compose
- PHP 8.5 or newer inside the image
- MySQL reachable from the containers only when `DB_CONNECTION=mysql`

## Configuration

The image defaults to SQLite at `/data/database.sqlite`. The `app` and `sync` services share the `cve-data` volume. That volume also stores a generated `APP_KEY` when none is provided. An `APP_KEY` set in the environment is left unchanged.

Copy `.env.example` to `.env` when this stack should use MySQL, and set `APP_KEY`, the database credentials, `ADMIN_EMAIL` and `ADMIN_PASSWORD`. Those variables override the image defaults. Without a `.env`, Compose uses SQLite.

```bash
docker compose up --build -d
```

Open http://localhost:8089 and sign in with the admin account from `.env`.

To run on SQLite, leave `DB_CONNECTION` unset or set:

```
DB_CONNECTION=sqlite
DB_DATABASE=/data/database.sqlite
```

Run the test suite inside the image:

```bash
docker compose run --rm --entrypoint php app artisan test
```

## Docker Hub

The image is published at https://hub.docker.com/r/santoscaio/cve-monitor. The Compose file pulls `santoscaio/cve-monitor`. Override that name with `DOCKER_IMAGE` when needed. The image does not contain `.env`, passwords, or `APP_KEY`.

```bash
docker pull santoscaio/cve-monitor:1.0.3
docker compose up -d
```

To publish a new build from this repository:

```bash
docker login
docker build -t santoscaio/cve-monitor:1.0.3 -t santoscaio/cve-monitor:latest .
docker push santoscaio/cve-monitor:1.0.3
docker push santoscaio/cve-monitor:latest
```

Without `DB_CONNECTION`, that stack uses SQLite on the `cve-data` volume. For MySQL, set `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` in `.env`.
