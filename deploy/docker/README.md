# Running t2s-front in Docker

One container, `php:8.3-apache` with `mysqli` and `intl`, that serves the repository mounted read-only. Meant to sit behind a reverse proxy that ends TLS and forwards `/en/`, `/fr/` (or whatever prefixes you serve) to it.

## Files

| File | Role |
|---|---|
| `Dockerfile` | the image: PHP extensions, `php.ini-production`, the Apache site |
| `t2s-front.conf` | the Apache site: `html/` as document root, each prefix of `T2S_APACHE_PREFIXES` mapped to `html/app/` |
| `docker-compose.yml` | the container, on two external networks (proxy and database), no published port |

## Setup

1. Configure the repository as for any deployment (main `README.md`, *Configuration*): `.env`, `lib/database/database.inc.php`, `lib/database/global-light-secrets.inc.php`. In `database.inc.php`, the host is the database container's name on the database network.
2. List the prefixes twice, in step: `T2S_URL_PREFIXES` in `.env` (language and mode, for example `/en/:en:byok,/fr/:fr:byok`) and `T2S_APACHE_PREFIXES` for Apache (`en|fr`), in the environment or in a `.env` beside this compose file.
3. The two networks must exist: the reverse proxy's (`T2S_PROXY_NETWORK`, default `reverseproxy`) and the database's (`T2S_DATABASE_NETWORK`, default `t2s-db`).
4. `docker compose up -d --build`, then point the proxy at `http://t2s-front:80`, keeping `Host`, `X-Forwarded-For` and `X-Forwarded-Proto`.

A Text2SQL API that listens on the host itself is reached as `http://host.docker.internal:<port>` (set it in `.env`); the host firewall must let the Docker bridges reach that port.

Updating the code is a `git pull` in the repository: the container serves the mounted files, nothing to rebuild. Rebuild only when this folder changes.

The private prefixes and the plugins are not meant for this setup: it has no authentication in front of the pages.
