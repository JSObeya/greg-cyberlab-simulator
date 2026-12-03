# GREG & CO. CYBERSECURITY PRACTICAL TRAINING SIMULATOR
**Institution:** Greg & Co. ICT Hub  
**Production URL:** `https://cyberlab.gregicthub.com/`

An isolated, state-driven web-based cybersecurity practical training laboratory built with **Laravel 13**, **PHP 8.4/8.5**, **MySQL 8**, **Inertia.js v2**, **React 18 + TypeScript**, **Tailwind CSS**, **React Flow (`@xyflow/react`)**, **dnd-kit (`@dnd-kit/core`)**, **xterm.js (`@xterm/xterm`)**, **Chart.js**, and **DomPDF**.

---

## 1. Quick Installation Instructions (Windows Laragon & Linux Apache/LiteSpeed)

```bash
# 1. Clone repository & enter directory
cd greg-cyberlab-simulator

# 2. Install PHP & Frontend dependencies
composer install --optimize-autoloader
npm install --legacy-peer-deps
npm run build

# 3. Configure environment
cp .env.example .env
php artisan key:generate
# Edit .env with your MySQL DB_DATABASE, DB_USERNAME, DB_PASSWORD and APP_URL

# 4. Run relational database migrations (26 tables) & seeders
php artisan migrate --seed

# 5. Cache configuration for production
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## 2. Sample Development Accounts

| Role | Email | Password |
| :--- | :--- | :--- |
| **Super Administrator** | `superadmin@gregicthub.test` | `SuperAdmin2026!` |
| **Training Administrator** | `admin@gregicthub.test` | `TrainAdmin2026!` |
| **Instructor / Assessor** | `instructor@gregicthub.test` | `Instructor2026!` |
| **Trainee** | `trainee@gregicthub.test` | `Trainee2026!` |

> Change all default passwords immediately in production!

## 3. Documentation Index
- [Deployment, Local LAN & Backup/Recovery Guide](docs/DEPLOYMENT_AND_OPERATIONS_GUIDE.md)
- [Administrator, Instructor & Trainee User Guides](docs/USER_GUIDES.md)
- [Development Progress Document](docs/DEVELOPMENT_PROGRESS.md)
- [Laboratory Implementation Checklist](docs/LABORATORY_CHECKLIST.md)
