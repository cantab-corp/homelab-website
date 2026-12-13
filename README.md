# Deployment und Betrieb

## 1. GitHub Actions

Der Workflow `.github/workflows/docker.yml` baut bei jedem Push auf `main` oder bei einem Tag `v*` zwei Images:

- `ghcr.io/cantab-corp/homelab-website-php:latest`
- `ghcr.io/cantab-corp/homelab-website-nginx:latest`

Zusätzlich werden SHA-Tags veröffentlicht, zum Beispiel `sha-<commit>`. Die Images werden mit `GITHUB_TOKEN` in die GitHub Container Registry gepusht. Für private Packages muss der Server angemeldet sein.

Nach dem ersten Build kann in GitHub unter **Packages** die Sichtbarkeit geprüft werden. Das PHP-Package und das Nginx-Package sind unabhängig voneinander.

## 2. Produktions-Compose auf dem Server

Nur diese Datei wird auf dem Server benötigt. Es sind keine Projekt-Ordner, Bind-Mounts oder Git-Checkout nötig:

```yaml
services:
  nginx:
    image: ghcr.io/cantab-corp/homelab-website-nginx:latest
    container_name: homelab-website
    restart: unless-stopped
    environment:
      VIRTUAL_HOST: ${VIRTUAL_HOST}
      LETSENCRYPT_HOST: ${LETSENCRYPT_HOST}
      LETSENCRYPT_EMAIL: ${LETSENCRYPT_EMAIL}
    depends_on:
      - php
    networks:
      - webnet
      - phpnet

  php:
    image: ghcr.io/cantab-corp/homelab-website-php:latest
    restart: unless-stopped
    environment:
      OIDC_ISSUER_URL: ${OIDC_ISSUER_URL}
      OIDC_CLIENT_ID: ${OIDC_CLIENT_ID}
      OIDC_CLIENT_SECRET: ${OIDC_CLIENT_SECRET}
      OIDC_REDIRECT_URI: ${OIDC_REDIRECT_URI}
      OIDC_SCOPES: ${OIDC_SCOPES:-openid profile email groups}
      OIDC_GROUPS_CLAIM: ${OIDC_GROUPS_CLAIM:-groups}
      SESSION_COOKIE_SECURE: ${SESSION_COOKIE_SECURE:-true}
    working_dir: /var/www/html
    networks:
      - phpnet

networks:
  webnet:
    external: true
  phpnet:
```

Die vorhandene externe Reverse-Proxy-Verbindung muss weiterhin `webnet` heißen oder muss entsprechend angepasst werden.

## 3. `.env` auf dem Server

Erstelle auf dem Server eine geschützte `.env`-Datei neben `docker-compose.yaml`:

```dotenv
VIRTUAL_HOST=WEBSITE-DOMAIN
LETSENCRYPT_HOST=WEBSITE-DOMAIN
LETSENCRYPT_EMAIL=ADMIN-EMAIL

OIDC_ISSUER_URL=https://AUTHENTIK-DOMAIN/application/o/APP-SLUG
OIDC_CLIENT_ID=CLIENT-ID
OIDC_CLIENT_SECRET=CLIENT-SECRET
OIDC_REDIRECT_URI=https://WEBSITE-DOMAIN/oidc/callback
OIDC_SCOPES=openid profile email groups
OIDC_GROUPS_CLAIM=groups
SESSION_COOKIE_SECURE=true

PHP_IMAGE=ghcr.io/cantab-corp/homelab-website-php:latest
NGINX_IMAGE=ghcr.io/cantab-corp/homelab-website-nginx:latest
```

Setze die Berechtigung auf `600`:

```bash
chmod 600 .env
```

Die Datei darf nicht in Git committed werden.

## 4. GHCR Login bei privaten Packages

```bash
echo 'GITHUB-PERSONAL-ACCESS-TOKEN' | docker login ghcr.io -u GITHUB-BENUTZERNAME --password-stdin
```

Das Token benötigt mindestens `read:packages`. Bei öffentlichen Packages ist dieser Schritt nicht nötig.

## 5. Start und Update

```bash
docker compose pull
docker compose up -d --remove-orphans
docker compose ps
```

Für ein Update nach einem neuen Push auf `main`:

```bash
docker compose pull
docker compose up -d --force-recreate
```

Für eine feste Version kann die Tag-Version in `.env` eingetragen werden:

```dotenv
PHP_IMAGE=ghcr.io/cantab-corp/homelab-website-php:v1.0.0
NGINX_IMAGE=ghcr.io/cantab-corp/homelab-website-nginx:v1.0.0
```

Für einen reproduzierbaren Deploy eines konkreten Commits verwende dessen `sha-<commit>`-Tag.

## 6. Prüfung

```bash
docker compose ps
docker compose logs --tail=100 nginx php
curl -I https://WEBSITE-DOMAIN/
curl -I https://WEBSITE-DOMAIN/dashboard.php
```

Der Dashboard-Aufruf muss eine Weiterleitung zur Startseite liefern, solange keine gültige Session besteht:

```text
HTTP 302
Location: /
```

Danach:

1. Den Login-Link aufrufen.
2. Zur Authentik-Anmeldung weitergeleitet werden.
3. Nach erfolgreicher Anmeldung zum `/dashboard.php` zurückkehren.
4. Benutzername, Anzeigename, E-Mail und die über den Gruppen-Claim erlaubten Apps prüfen.
5. Logout testen und eine erneute Dashboard-Anfrage prüfen.

Die Container sollten keine Secrets in Logs oder HTTP-Antworten ausgeben.
