# Deployment, LAN Operations & Backup/Recovery Guide
## GREG & CO. CYBERSECURITY PRACTICAL TRAINING SIMULATOR
**Institution:** Greg & Co. ICT Hub  
**Production URL:** `https://cyberlab.gregicthub.com/`  
**Production Host:** Hostinger (`ssh -p 65002 u842010817@46.202.172.40`)  
**Production Path:** `/home/u842010817/domains/gregicthub.com/public_html/cyberlab`  
**Last Updated:** 2026-12-05 (Phase 11 Hardened Release)

---

## 1. Git Checkpoint & Safe Release Discipline

Before starting any new development phase or deploying migrations to production:

1. **Verify Clean Working Tree & Current Checkpoints:**
   ```powershell
   git status
   git tag -l -n1
   ```
   - `archive/v1-legacy` — Pre-rebuild legacy v1 archive.
   - `checkpoint/v2.0-pre-expansion-audit` — Verified v2.0 baseline (`d97f285`) before progressive expansion.
2. **Create a Phase Checkpoint Tag After Every Verified Phase:**
   ```powershell
   git tag -a checkpoint/phase-X-complete -m "Phase X verified: <summary>"
   ```
3. **Never Run Destructive Migrations in Production:**
   - Strictly forbidden on production: `migrate:fresh`, `migrate:refresh`, `migrate:reset`, `db:wipe`.
   - Always run additive forward migrations only: `php artisan migrate --force`.

---

## 2. Safe Database & File Backup Procedures (Mandatory Before Every Migration)

### A. Local Laragon SQLite Backup (Windows PowerShell)
```powershell
$ts = Get-Date -Format 'yyyyMMdd_HHmmss'
New-Item -ItemType Directory -Force -Path storage\backups | Out-Null
Copy-Item database\database.sqlite "storage\backups\local_sqlite_$ts.sqlite"
```
*(Note: `/storage/backups` is excluded via `.gitignore` so backups are never committed to Git.)*

### B. Local Laragon MySQL Backup (Windows PowerShell)
```powershell
$ts = Get-Date -Format 'yyyyMMdd_HHmmss'
New-Item -ItemType Directory -Force -Path storage\backups | Out-Null
mysqldump -u root --single-transaction --routines --triggers greg_cyberlab_simulator > "storage\backups\laragon_mysql_$ts.sql"
```

### C. Production Hostinger MySQL + `.env` Backup (SSH)
```bash
mkdir -p ~/backups
mysqldump -u "$DB_USERNAME" -p"$DB_PASSWORD" --single-transaction "$DB_DATABASE" | gzip > ~/backups/cyberlab_db_$(date +%Y%m%d_%H%M%S).sql.gz
cp ~/domains/gregicthub.com/public_html/cyberlab/.env ~/backups/cyberlab_env_$(date +%Y%m%d_%H%M%S).env
```

### D. Recovery Procedure (MySQL)
```bash
gunzip -c ~/backups/cyberlab_db_<timestamp>.sql.gz | mysql -u "$DB_USERNAME" -p"$DB_PASSWORD" "$DB_DATABASE"
php artisan optimize:clear
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

---

## 3. Local Training-Centre LAN Deployment (100% Offline)

All JavaScript, CSS, Lucide icons, `@xyflow/react`, `@dnd-kit`, `@xterm/xterm`, `Chart.js`, DomPDF fonts, and (in Phase 2) official GCHQ CyberChef static files are served locally from `public/build/` and `public/tools/`. **Zero internet connection is required during classroom delivery.**

### Windows Laragon LAN Server Steps
1. Clone/place repository at `C:\laragon\www\greg-cyberlab-simulator`.
2. Start **Apache** and **MySQL** in Laragon.
3. Assign a static LAN IP to the instructor/server host (e.g. `192.168.50.10`).
4. Configure `.env` for LAN MySQL:
   ```ini
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://cyberlab.local
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=greg_cyberlab_simulator
   DB_USERNAME=cyberlab_app
   DB_PASSWORD=<STRONG_UNIQUE_PASSWORD>
   SESSION_DRIVER=database
   SESSION_ENCRYPT=true
   SESSION_SECURE_COOKIE=true
   SESSION_HTTP_ONLY=true
   SESSION_SAME_SITE=lax
   CACHE_STORE=database
   MAIL_MAILER=log
   ALLOW_DEMO_SEED_IN_PRODUCTION=false
   ```
   > **Production Credential Rule (OWASP ASVS V2.1):** `RoleAndUserSeeder` automatically skips default demo accounts whenever `APP_ENV=production`. Provision unique institutional administrator accounts before opening access.

   > **Optional External Dependencies Notice:** 100% of simulator labs, CyberChef recipes, LMS, Examination Centre, Virtual SOC, CTF, Digital Evidence Portfolio, Dashboards, and PDF/Word/CSV exports run offline without internet access. The ONLY optional external service is outbound SMTP email if `MAIL_MAILER=smtp` is explicitly configured (defaults to offline `MAIL_MAILER=log`).
5. Point Apache VirtualHost `DocumentRoot` to `C:/laragon/www/greg-cyberlab-simulator/public`.
6. Open inbound TCP port `80` (or `443` for LAN HTTPS) on Windows Defender Firewall (Private profile only).
7. Run initial setup:
   ```powershell
   $env:USE_ZEND_ALLOC="0"
   composer install --no-dev --optimize-autoloader
   php artisan migrate --force
   php artisan db:seed --force
   npm install --legacy-peer-deps
   npm run build
   php artisan config:cache; php artisan route:cache; php artisan view:cache
   ```
8. Trainees on 30–100 classroom PCs browse to `http://192.168.50.10` using Chrome, Edge, or Firefox.

---

## 4. Linux Apache / Hostinger Production Deployment

1. **Server Requirements:** PHP `8.3` or `8.4` (`pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `gd`, `dom`), MySQL 8, Apache with `mod_rewrite`.
2. **Pre-Built Assets:** `/public/build/` is tracked in Git so Hostinger shared hosting does not require Node.js/npm. Always run `npm run build` locally before pushing.
3. **Zero-Data-Loss Deployment Steps (SSH):**
   ```bash
   cd ~/domains/gregicthub.com/public_html/cyberlab
   # 1. Backup DB first (mandatory)
   mysqldump -u "$DB_USERNAME" -p"$DB_PASSWORD" --single-transaction "$DB_DATABASE" | gzip > ~/backups/cyberlab_db_$(date +%Y%m%d_%H%M%S).sql.gz
   # 2. Pull code & update dependencies
   git pull origin main
   composer install --no-dev --optimize-autoloader
   # 3. Apply additive migrations only
   php artisan migrate --force
   # 4. Ensure storage symlink (do NOT use artisan storage:link on Hostinger; exec() is disabled)
   ln -sfn ~/domains/gregicthub.com/public_html/cyberlab/storage/app/public public/storage
   # 5. Rebuild caches
   php artisan optimize:clear
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   ```
4. **Post-Deploy Verification:** Confirm `HTTP 200` on `/`, `/login`, `/register`, `/build/manifest.json`, and test login + lab workspace launch with a non-production test account.
