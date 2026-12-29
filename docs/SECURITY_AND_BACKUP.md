# Enviable Heritage College Security and Backup Guide

## 1. Account Security

- Do not use shared staff accounts.
- Give each staff member a unique username.
- Assign only the role required for the staff member's job.
- Change demo passwords immediately.
- Enforce strong password changes.
- Log out after using a shared computer.
- Change passwords if a device or account is compromised.

## 2. Role Access

The system distinguishes at minimum:

- Subject Teacher
- Class Teacher
- Principal
- Vice-Principal
- ICT
- Administrator
- Parent

Principals and Vice-Principals should review reports.

Administrators and ICT should have controlled review and release authority.

Parents should access only linked students and released cards.

## 3. Report-Card Integrity

- Draft cards must not be released.
- Submitted cards must be reviewed before release.
- Mark changes must reset prior review and release status.
- Report-card details changes must reset stale approvals.
- Retraction must remove public verification and parent access.
- Review timestamps and staff names must remain visible in the audit section.

## 4. Signature Security

- Accept PNG, JPG/JPEG, or WEBP files only.
- Limit uploads to 2 MB.
- Store signatures outside executable directories.
- Do not accept executable or disguised files.
- Remove old signature images when the staff member replaces one.

## 5. File and Photo Security

- Validate uploaded photo types.
- Limit upload sizes.
- Keep uploads in `public/uploads`.
- Do not expose server configuration or environment files.
- Never place database credentials in public pages.

## 6. Network Security

- Prefer HTTPS for a live deployment.
- Restrict LAN access to the school network.
- Do not expose PHP development servers directly to the internet.
- Use a production web server for internet access.
- Restrict database access to the application server.
- Keep firewall rules limited to required ports.

## 7. Database Backup

Create a database backup:

- Before migrations
- Before term report generation
- Before bulk mark imports
- Daily during active reporting periods
- At final term release

For SQLite, back up the complete database file while writes are paused.

For production databases, use the database engine's supported backup method.

## 8. Upload Backup

Back up:

- `public/uploads`
- Student photos
- Staff signatures
- School logo
- Public QR and print assets

## 9. Backup Naming

Use a consistent format:

`school-system-YYYYMMDD-HHMM-backup.zip`

Store a copy:

- Locally on the server
- On approved school storage
- On an offline or controlled external backup location

## 10. Restore Procedure

1. Stop report-card entry.
2. Confirm the backup date.
3. Place the application in maintenance mode if available.
4. Restore the database.
5. Restore `public/uploads`.
6. Run migration status checks.
7. Run report-card verification tests.
8. Confirm parent and staff logins.
9. Resume operations.

## 11. Incident Response

If a wrong release occurs:

1. Retract the card immediately.
2. Record the affected student and card.
3. Identify the responsible approval and release event.
4. Correct the report information.
5. Re-run principal review.
6. Re-release the corrected card.

If an account is compromised:

1. Reset the password.
2. Review recent report-card actions.
3. Retract any unauthorized release.
4. Check audit timestamps.
5. Notify the administrator.

## 12. Production Security Checklist

- [ ] Demo passwords changed
- [ ] HTTPS enabled
- [ ] Database credentials protected
- [ ] Upload folders controlled
- [ ] Staff accounts unique
- [ ] Role permissions tested
- [ ] Parent access limited to linked students
- [ ] Release workflow tested
- [ ] Daily backups scheduled
- [ ] Upload backups scheduled
- [ ] Restore procedure tested
- [ ] Firewall configured
- [ ] Server and PHP updates scheduled
