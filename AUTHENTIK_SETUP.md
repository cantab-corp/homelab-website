# Authentik OIDC Einrichtung

Diese Anwendung verwendet den OIDC Authorization Code Flow mit PKCE.

## Lokale Testumgebung

Die lokale Entwicklungs-Compose-Datei startet Authentik, PostgreSQL, Redis, Nginx und PHP:

```bash
cp -n .env.example .env
docker compose -f docker-compose.dev.yaml up -d
```

Öffne danach:

- Website: `http://localhost:8080/`
- Authentik: `http://localhost:9000/`

Die lokalen Bootstrap-Zugangsdaten stehen in `.env`:

```dotenv
AUTHENTIK_BOOTSTRAP_EMAIL=admin@localhost
AUTHENTIK_BOOTSTRAP_PASSWORD=authentik-admin-password
```

Lokal sind außerdem diese OIDC-Werte vorausgewählt:

```dotenv
OIDC_ISSUER_URL=http://localhost.localdomain:9000/application/o/homelab-website
OIDC_CLIENT_ID=homelab-website-local-client
OIDC_CLIENT_SECRET=homelab-website-local-secret
OIDC_REDIRECT_URI=http://localhost:8080/oidc/callback
OIDC_SCOPES=openid profile email groups
OIDC_GROUPS_CLAIM=groups
SESSION_COOKIE_SECURE=false
```

Erstelle in Authentik einen OAuth2/OpenID-Provider mit diesen Werten:

- Name: `CanTab Website Local`
- Authorization Flow: `Authorization Code`
- Client-Typ: `Confidential`
- Client-ID: `homelab-website-local-client`
- Client-Secret: `homelab-website-local-secret`
- Redirect URI: `http://localhost:8080/oidc/callback`
- Post-Logout-Redirect: `http://localhost:8080/`

Lege anschließend eine Application mit Slug `homelab-website` und diesem Provider an.

Für den Gruppen-Claim erstelle unter **Customization → Property Mappings** ein **Scope Mapping** mit dem Scope-Namen `groups` und diesem Python-Code:

```python
return {
    "groups": [group.name for group in request.user.ak_groups.all()],
}
```

Ordne das Mapping dem Provider zu und starte die Website nach Änderungen neu:

```bash
docker compose -f docker-compose.dev.yaml up -d --force-recreate php nginx
```

Zum Zurücksetzen inklusive Authentik-Daten:

```bash
docker compose -f docker-compose.dev.yaml down -v
```

Die `.env` darf nicht committed werden.

## Platzhalter

- `https://AUTHENTIK-DOMAIN` = Basis-Domain deiner Authentik-Instanz, zum Beispiel `https://auth.example.com`
- `APP-SLUG` = Slug deiner Authentik-Application
- `https://WEBSITE-DOMAIN` = öffentliche Domain dieser Website
- `CLIENT-ID` und `CLIENT-SECRET` = Werte aus dem erstellten Provider

Für die Produktivumgebung verwende stattdessen:

`https://WEBSITE-DOMAIN/oidc/callback`

## 1. OAuth2/OpenID-Provider erstellen

1. Melde dich in der Authentik-Administration an.
2. Öffne **Applications → Providers**.
3. Erstelle einen neuen Provider vom Typ **OAuth2/OpenID Provider**.
4. Wähle einen Namen, zum Beispiel `CanTab Website`.
5. Wähle den Authorization Flow **Authorization Code**.
6. Setze den Client-Typ auf `Confidential`.
7. Trage unter **Redirect URIs** ein:
   - `http://localhost:8080/oidc/callback` für lokale Entwicklung
   - `https://WEBSITE-DOMAIN/oidc/callback` für die öffentliche Website
8. Speichere **Client ID** und **Client Secret**.

## 2. Application erstellen und zuordnen

1. Öffne **Applications → Applications**.
2. Erstelle eine Application mit einem eindeutigen Namen und einem Slug, zum Beispiel `cantab`.
3. Ordne ihr den zuvor erstellten Provider zu.
4. Weise der Application die gewünschten Benutzer oder Gruppen zu.

## 3. Scopes und Gruppen-Claim

Die Anwendung fordert standardmäßig:

`openid profile email groups`

Gehe in Authentik zu **Customization → Property Mappings** und prüfe oder erstelle ein Scope-Mapping für Gruppen:

```python
return {
    "groups": [group.name for group in request.user.ak_groups.all()],
}
```

Ordne dieses Mapping dem OAuth2/OpenID-Provider zu. Der Scope muss dabei den Namen `groups` erhalten. Die zentrale PHP-Konfiguration übernimmt den Claim-Namen über `OIDC_GROUPS_CLAIM`; standardmäßig wird `groups` verwendet.

Wenn dein Gruppen-Mapping einen anderen Claim-Namen verwendet, setze beispielsweise:

`OIDC_GROUPS_CLAIM=authentik_groups`

Lasse den Scope `openid` immer enthalten. Die Benutzer werden nur dann akzeptiert, wenn dieser verifizierte ID-Token-Claim vorhanden ist. Fehlende oder falsch benannte Gruppen führen nicht zu automatischer Berechtigung.

## 4. Discovery-URL

Die Discovery-URL lautet in Authentik normalerweise:

`https://AUTHENTIK-DOMAIN/application/o/APP-SLUG/.well-known/openid-configuration`

Trage in dieser Anwendung **nicht** die komplette Discovery-URL, sondern die OIDC Issuer-Basis-URL ein:

`OIDC_ISSUER_URL=https://AUTHENTIK-DOMAIN/application/o/APP-SLUG`

Die `.well-known/openid-configuration`-Discovery wird von der Bibliothek automatisch angefragt.

## 5. Lokale Umgebungswerte

Erstelle die lokale `.env` aus der Vorlage:

```bash
cp .env.example .env
```

Dann trage ein:

```dotenv
OIDC_ISSUER_URL=https://AUTHENTIK-DOMAIN/application/o/APP-SLUG
OIDC_CLIENT_ID=CLIENT-ID
OIDC_CLIENT_SECRET=CLIENT-SECRET
OIDC_REDIRECT_URI=http://localhost:8080/oidc/callback
OIDC_SCOPES=openid profile email groups
OIDC_GROUPS_CLAIM=groups
SESSION_COOKIE_SECURE=false
```

Bei HTTPS setze `SESSION_COOKIE_SECURE=true`. Die `.env` darf nicht committed werden.

## 6. Logout

Für vollständigen Logout sollte der Provider einen `end_session_endpoint` über die Discovery-Konfiguration bereitstellen. Die Anwendung versucht diesen Endpunkt mit dem ID-Token-Hinweis aufzurufen und kehrt anschließend zur Website-Startseite zurück.

Registriere gegebenenfalls in Authentik auch die lokale bzw. öffentliche Nach-Logout-URI:

- lokal: `http://localhost:8080/`
- öffentlich: `https://WEBSITE-DOMAIN/`

Die lokale Session wird unabhängig davon sofort lokal beendet.

## 7. Aktuelle Produktiv- und Docker-Prüfung

Diese Anleitung passt weiterhin zur aktuellen Integration. Die Anwendung verwendet:

- Authorization Code Flow
- PKCE mit `S256`
- `state` und `nonce`
- Discovery über `OIDC_ISSUER_URL + /.well-known/openid-configuration`
- ID-Token-Prüfung mit Signatur/JWKS, Issuer, Audience, Ablaufzeit und Nonce
- PHP-Session nach erfolgreichem Login

In Produktions-Compose-Dateien müssen die PHP- und Nginx-Images keine lokale Projektdatei überschreiben:

```dotenv
PHP_IMAGE=ghcr.io/cantab-corp/homelab-website-php:latest
NGINX_IMAGE=ghcr.io/cantab-corp/homelab-website-nginx:latest
```

Die Public- und Source-Dateien befinden sich dadurch im PHP- bzw. Nginx-Image. Die einzige serverseitig benötigte Konfigurationsquelle sind die Environment-Werte.

Prüfe beim Provider noch einmal:

- Die Produktiv-Redirect-URI muss exakt `https://WEBSITE-DOMAIN/oidc/callback` sein.
- `OIDC_ISSUER_URL` muss ohne `/ .well-known/openid-configuration` eingetragen werden.
- `OIDC_CLIENT_SECRET` darf nur in der geschützten `.env` stehen.
- `OIDC_GROUPS_CLAIM` muss exakt dem Claim-Namen aus dem Gruppen-Scope-Mapping entsprechen.
- `SESSION_COOKIE_SECURE=true` muss hinter HTTPS verwendet werden.
