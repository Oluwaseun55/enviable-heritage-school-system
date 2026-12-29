# Enviable Heritage College Production Hosting Guide

## 1. Hosting Model

Use a VPS or dedicated Windows/Linux hosting server for the final production deployment.

Recommended requirements:

- PHP 8.2 or newer
- Composer
- Node.js 20 or newer
- MySQL or PostgreSQL
- HTTPS/TLS
- 4 GB RAM minimum
- SSD storage
- Daily database backups
- Daily upload backups
- Restricted SSH or remote-desktop access

## 2. Domain and SSL

Required:

- Primary domain
- SSL/TLS certificate
- HTTPS redirect
- Firewall allowing ports 80 and 443
- Optional local LAN access on port 8000 for supervised demonstrations

Set `APP_URL` to the final HTTPS domain.

## 3. Production Environment

Copy `.env.production.example` to `.env` on the server.

Set:

- `APP_KEY`
- `APP_URL`
- Database name
- Database username
- Database password
- Mail settings
- Session settings

Generate the key only after the `.env` file is created:

```powershell
php artisan key:generate
```

Never expose `.env`, database credentials, or backup files through the web server.

## 4. Database

Use MySQL or PostgreSQL for production.

Before migration:

1. Create the production database.
2. Create a restricted database user.
3. Apply migrations.
4. Seed only approved initial accounts and school settings.

Do not use `migrate:fresh` on production.

```powershell
php artisan migrate --force
php artisan optimize
php artisan view:cache
php artisan route:cache
php artisan config:cache
```

## 5. Assets

Build production assets on the deployment server or during the release process:

```powershell
npm install
npm run build
```

The web server document root must point to the Laravel `public` directory.

## 6. Uploads

The following must be writable by the web server:

- `storage`
- `bootstrap/cache`
- `public/uploads`

Back up:

- Database
- `public/uploads`
- `.env`
- SSL certificates
- Report-card verification data

## 7. Windows Deployment

For IIS or a Windows server:

- Configure PHP for IIS or use PHP-FPM through a supported proxy.
- Configure URL rewrite to the Laravel `public` directory.
- Set application pool permissions for uploads and cache directories.
- Set a Windows firewall rule for required HTTP/HTTPS ports.
- Schedule database and upload backups.
- Schedule PHP and system security updates.

## 8. Backup Script

Use the supplied Windows backup script:

```powershell
powershell -ExecutionPolicy Bypass -File scripts\backup-production.ps1 -BackupDirectory "D:\EnviableBackups"
```

Backups must be copied to encrypted and approved external storage.

## 9. Health Check

After deployment:

```text
https://school.example.edu.ng/health
```

A successful response contains:

```json
{"status":"ok","database":"connected"}
```

Run the verification script:

```powershell
powershell -ExecutionPolicy Bypass -File scripts\production-verify.ps1 -BaseUrl "https://school.example.edu.ng"
```

## 10. Go-Live Checklist

- [ ] Domain DNS points to production server
- [ ] HTTPS certificate valid
- [ ] Production database created
- [ ] Database migrations complete
- [ ] Demo passwords changed
- [ ] Initial staff accounts created
- [ ] ICT account tested
- [ ] Principal account tested
- [ ] Administrator account tested
- [ ] Class teachers assigned
- [ ] Subject assignments assigned
- [ ] Staff signatures uploaded
- [ ] School logo uploaded
- [ ] Social links configured
- [ ] CBT test created
- [ ] CBT terminal exam created
- [ ] Report-card test completed
- [ ] Report-card terminal test completed
- [ ] Parent release completed
- [ ] Public verification completed
- [ ] Print test completed
- [ ] Backup completed
- [ ] Restore procedure tested
- [ ] Health check passed
- [ ] Monitoring configured
