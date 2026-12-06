# PayUp Links - Run Uploaded Project As-Is
## Problem statement
Extract the uploaded zip (payup-links-project-20261206-104639.zip) and run it unchanged; share preview URL.
## Done (2026-12-06)
- Extracted to /app/payup (PHP 8.2 + bundled SQLite DB + vendor/Dompdf), no code changes
- Installed PHP 8.2 CLI + extensions (sqlite, curl, mbstring, xml, zip, gd, mysql)
- Served via `php -S 0.0.0.0:3000 router.php` (supervisor program `payup`, /etc/supervisor/conf.d/payup.conf); React frontend stopped
- Verified: /, /health, /admin/login load
## Notes
- PHP install and payup.conf live outside /app; a pod restart may need them reinstalled and frontend stopped again
## Backlog
- Any fixes/changes only on user request
