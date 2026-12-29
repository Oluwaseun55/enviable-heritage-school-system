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

## Report-card operations

See [Report-Card Operations Manual](docs/REPORT_CARD_OPERATIONS_MANUAL.md) for the complete subject, class-teacher, principal, administrator, ICT, parent, printing, signature, verification, and backup workflow.

Additional documentation is indexed in [the documentation folder](docs/README.md).

For a production server, see [Production Hosting Guide](docs/PRODUCTION_HOSTING.md).

Before go-live, use [Staff Training and Handover](docs/STAFF_TRAINING_AND_HANDOVER.md) and [Release Checklist](docs/RELEASE_CHECKLIST.md).

For director-level presentation, use [Director System Guide](docs/DIRECTOR_SYSTEM_GUIDE.md).
