# Enviable Heritage College School Management System

Laravel 10 and React application for Enviable Heritage College. This repository is separate from the existing Early Mercy project.

## Phase 1A: Dynamic website

The public website includes About, Academics, Student Life, Teachers, Prefects, Gallery, News and Events, Admissions, and Contact pages.

The private Website Manager is available at `/manager/login`.

- Seeded manager: `admin@enviableheritage.edu.ng`
- Initial password: `ChangeMe!2026`
- Change this password immediately after the first login.

## Development

```powershell
composer install
npm install
php artisan migrate:fresh --seed
npm run build
php artisan serve
```

The development database is SQLite. The configured database file is `database/database.sqlite`.
