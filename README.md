# TTN PHP Platform

PHP 8.2 application for Azure App Service with MySQL Flexible Server, shared Application Gateway, and dual environments (dev + prod) on one App Service Plan.

## Project structure

```text
php-ttn-app/
├── azure/                 # Azure CLI scripts (run first)
├── public/                # Web root (index.php, health.php, assets)
├── src/                   # PHP classes (Config, Database)
├── .github/workflows/     # GitHub Actions (OIDC — setup in next phase)
└── composer.json
```

## UI features

- Modern glassmorphism dashboard with dev/prod color themes
- Live database status and visit/note counters
- Team notes feed (MySQL read/write demo)
- `health.php` for Application Gateway probes
- `api/status.php` for JSON status polling

---

## Phase 1: Azure resources (run now)

### Prerequisites

- Azure CLI logged in: `az login`
- Resource group `rgphpttnapp` and dev resources already exist
- Bash shell on your machine

### Steps

```bash
cd /home/karina/php-ttn-app/azure
cp config.env.example config.env
# Edit config.env — set MYSQL_DEV_PASSWORD, MYSQL_PROD_PASSWORD, ALERT_EMAIL

chmod +x *.sh
./deploy-all.sh
```

### Scripts (order)

| Script | Purpose |
|--------|---------|
| `01-scale-plan.sh` | 2 shared instances on `ASP-rgphpttnapp-b4b3` |
| `02-create-prod-mysql.sh` | Prod MySQL + private endpoint + database |
| `03-create-prod-app.sh` | Prod web app, app settings, document root |
| `04-app-insights-alerts.sh` | App Insights on prod + email alerts |
| `05-application-gateway.sh` | Shared HTTP gateway (optional entry point) |

### URLs after deployment

**Primary (App Service default domains — recommended without custom DNS):**

| Environment | URL |
|-------------|-----|
| Dev | `http://php-ttn-app-dev.azurewebsites.net` |
| Prod | `http://php-ttn-app-prod.azurewebsites.net` |

**Via shared Application Gateway (HTTP, path-based):**

| Environment | URL |
|-------------|-----|
| Prod | `http://<gateway-public-ip>/` |
| Dev | `http://<gateway-public-ip>/dev/` |

The PHP app uses relative asset paths so CSS/JS work under `/dev/` on the gateway.

---

## Database configuration

The app reads **Environment variables** (App settings tab) — the same values you set in the portal:

| Variable | Dev (your portal) | Prod (your portal) |
|----------|-------------------|---------------------|
| `DB_HOST` | `php-ttn-app-server-dev.mysql.database.azure.com` | `php-ttn-app-server-prod.mysql.database.azure.com` |
| `DB_NAME` | `php-ttn-app-database-dev` | `ttn_app_prod` |
| `DB_USER` | (your dev admin user) | `ttnadmin` |
| `DB_PASSWORD` | (set in portal only) | (set in portal only) |

**Never commit passwords to Git.** Azure portal app settings are the source of truth.

### Why App settings instead of Connection strings tab?

Both work on Azure App Service:

| Approach | How PHP gets values | Our choice |
|----------|---------------------|------------|
| **App settings** (`DB_HOST`, etc.) | Direct `getenv('DB_HOST')` | **Used** — clear, easy to debug |
| **Connection strings** tab (type MySQL) | `MYSQLCONNSTR_MySQL` as one semicolon string | Supported as **fallback** in `Config.php` |

Connection strings are common in .NET (`Configuration.GetConnectionString`). For plain PHP + PDO, separate variables are simpler. The code also parses `MYSQLCONNSTR_*` if you switch later.

---

## What to do next (Azure portal order)

1. **Dev networking** — Public access **Enabled** (match prod), Route All **On**
2. **Prod staging slot** — Deployment → Deployment slots → add `staging`
3. **Application Insights** — Create `appi-php-ttn-prod`, link to prod app (wizard does not support PHP auto)
4. **Alerts** — On App Insights: HTTP 5xx, response time, availability → email action group
5. **Application Gateway dev** — `ag-php-ttn-dev` in dev VNet gateway subnet → backend `php-ttn-app-dev.azurewebsites.net`
6. **Application Gateway prod** — `ag-php-ttn-prod` in prod VNet → backend `php-ttn-app-prod.azurewebsites.net`
7. **Deploy PHP code** — zip deploy or GitHub Actions (next phase)
8. **Test** — UI shows Database **Connected**, post a note, check `/health.php`

---

## Phase 2: GitHub repo + OIDC (after portal steps)

1. Create GitHub repo and push this codebase
2. Branches: `develop` → dev, `main` → prod
3. App registration + federated credentials for OIDC
4. Add workflow files in `.github/workflows/`

---

## Local smoke test (optional)

```bash
cd /home/karina/php-ttn-app
php -S localhost:8080 -t public
```

Open `http://localhost:8080`. Database will show offline until Azure app settings are present.

---

## Resource summary

| Resource | Dev | Prod |
|----------|-----|------|
| App Service | `php-ttn-app-dev` | `php-ttn-app-prod` |
| MySQL | `php-ttn-app-server-dev` | `php-ttn-app-server-prod` |
| App Service Plan | Shared `ASP-rgphpttnapp-b4b3` (2 instances) | Same |
| Application Gateway | Shared `ag-php-ttn-app-shared` | Same |
| Application Insights | — | `appi-php-ttn-app-prod` |

---

## Troubleshooting

**Database offline:** Confirm `WEBSITE_VNET_ROUTE_ALL=1`, VNet integration, private endpoint, and app settings `DB_*` values.

**403 from App Service via gateway:** Backend HTTP settings must set host header to the app's `azurewebsites.net` hostname (script handles this).

**Document root:** `WEBSITE_DOCUMENT_ROOT=/home/site/wwwroot/public` must be set before first deploy.
