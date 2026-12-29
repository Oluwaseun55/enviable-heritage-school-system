# Enviable Heritage College Installation and Deployment Guide

## 1. Required Environment

The application requires:

- Windows, Linux, or a supported server operating system
- PHP 8.2 or newer
- Composer
- Node.js 20 or newer
- npm
- SQLite for the development environment
- A production database supported by Laravel when deployed
- HTTPS or a protected school network

## 2. Local Installation

From the project directory:

```powershell
composer install
npm install
copy .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
npm run build
php artisan serve
```

Open `http://127.0.0.1:8000`.

Change all demo passwords after installation.

## 3. Environment Configuration

Before deployment, configure:

- Application name
- Application URL
- Database connection
- Mail settings
- Session settings
- File and upload storage
- Time zone

The production database must not use the development SQLite file unless SQLite is intentionally approved for the deployment size.

## 4. LAN Demonstration

To demonstrate the application on the same office or school network:

```powershell
php artisan serve --host=0.0.0.0 --port=8000
```

Find the server's IPv4 address:

```powershell
ipconfig
```

Open:

`http://SERVER-IP:8000`

Allow TCP port 8000 through the server firewall.

LAN access is not an internet deployment and should remain limited to the authorized school network.

## 5. Windows Server Firewall

The server should allow:

- TCP 80 for HTTP
- TCP 443 for HTTPS
- TCP 8000 only for temporary LAN demonstrations
- Remote server and database ports only to authorized addresses

## 6. Production Hosting

A production deployment should include:

- A domain name
- TLS/SSL certificate
- A production database
- Daily database backup
- Daily upload backup
- Monitoring
- Restricted server access
- PHP and operating-system updates

Configure the web server document root to the Laravel `public` directory.

## 7. Production Build

Before deployment:

```powershell
composer install --no-dev --optimize-autoloader
npm install
npm run build
php artisan migrate --force
php artisan optimize
```

After deployment:

```powershell
php artisan view:cache
php artisan route:cache
php artisan config:cache
```

Do not run `migrate:fresh --seed` on a production server.

## 8. File Storage

Back up:

- The production database
- `public/uploads`
- Signature uploads
- Student photos
- School logo
- Environment configuration
- SSL certificates

## 9. Printing

For reliable report-card printing:

- Use A4 paper.
- Use portrait printing for mid-term reports.
- Use landscape printing for terminal reports when required.
- Enable background graphics.
- Disable browser headers and footers.
- Test one report card on each school printer.

## 10. Deployment Checklist

- [ ] Environment file completed
- [ ] Application key generated
- [ ] Database migrated
- [ ] Production seed data approved
- [ ] Demo accounts disabled or passwords changed
- [ ] Logo and school settings entered
- [ ] Staff accounts created
- [ ] Staff roles assigned
- [ ] SSL certificate installed
- [ ] Firewall rules approved
- [ ] Backups configured
- [ ] Mid-term print test passed
- [ ] Terminal print test passed
- [ ] Parent login tested
- [ ] Staff login tested
- [ ] Report-card verification tested
