# Deployment, Local LAN & Backup/Recovery Guide
## GREG & CO. CYBERSECURITY PRACTICAL TRAINING SIMULATOR (Greg & Co. ICT Hub)

---

## 1. Local Training-Centre LAN Deployment (Zero Internet Required)
All frontend JavaScript, CSS, icons, `xterm.js`, `Chart.js`, `@xyflow/react`, and DomPDF fonts are bundled locally inside `public/build/` and `vendor/`. No CDN or external internet access is required during training sessions.

### Windows Laragon LAN Server Setup
1. Place project in `C:\laragon\www\greg-cyberlab-simulator`.
2. Ensure Apache & MySQL are running in Laragon.
3. Assign a static LAN IP to the training server (e.g. `192.168.50.10`).
4. Set `APP_URL=http://192.168.50.10` in `.env` and configure Apache VirtualHost DocumentRoot to `C:/laragon/www/greg-cyberlab-simulator/public`.
5. Allow inbound TCP port `80` in Windows Defender Firewall on the Private LAN profile.
6. Trainees on 30+ LAN workstations connect directly via `http://192.168.50.10` using Chrome, Edge or Firefox.
7. Each trainee session uses an isolated `lab_sessions` record and `workspace_states` history row in MySQL so 30+ simultaneous sessions never interfere.

### Linux Apache / Hostinger Production Setup
1. Point subdomain DocumentRoot (`cyberlab.gregicthub.com`) to `<app_root>/public`.
2. Verify PHP 8.3/8.4 with extensions: `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `gd`, `dom`.
3. Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://cyberlab.gregicthub.com`, `SESSION_DRIVER=database`, `CACHE_STORE=database`.
4. Run:
   ```bash
   composer install --no-dev --optimize-autoloader
   php artisan migrate --force
   php artisan db:seed --force   # Initial deployment only
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   ```

---

## 2. Database Migration Commands
- **Initial migration & seed:** `php artisan migrate --seed`
- **Production schema upgrade (non-destructive):** `php artisan migrate --force`
- **Clean local reset (development only):** `php artisan migrate:fresh --seed`

---

## 3. Backup & Recovery Instructions

### Automated Daily MySQL Backup (Linux/Hostinger)
```bash
mkdir -p ~/backups
mysqldump -u "$DB_USERNAME" -p"$DB_PASSWORD" "$DB_DATABASE" | gzip > ~/backups/cyberlab_db_$(date +%Y%m%d_%H%M%S).sql.gz
```

### Application File & `.env` Backup
```bash
tar -czf ~/backups/cyberlab_files_$(date +%Y%m%d).tar.gz --exclude='vendor' --exclude='node_modules' /path/to/cyberlab
```

### Recovery Procedure
1. Restore `.env` and application files into the target directory.
2. Run `composer install --no-dev --optimize-autoloader`.
3. Restore MySQL dump:
   ```bash
   gunzip -c ~/backups/cyberlab_db_<timestamp>.sql.gz | mysql -u "$DB_USERNAME" -p"$DB_PASSWORD" "$DB_DATABASE"
   ```
4. Clear and rebuild caches: `php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache`.
