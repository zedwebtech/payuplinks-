# PayUp Links - Run Uploaded Project As-Is
## Problem statement
Extract the uploaded zip (payup-links-project-20261206-104639.zip) and run it unchanged; share preview URL.
## Done (2026-12-06)
- Extracted to /app/payup (PHP 8.2 + bundled SQLite DB + vendor/Dompdf), no code changes
- Installed PHP 8.2 CLI + extensions (sqlite, curl, mbstring, xml, zip, gd, mysql)
- Served via `php -S 0.0.0.0:3000 router.php` (supervisor program `payup`, /etc/supervisor/conf.d/payup.conf); React frontend stopped
- Verified: /, /health, /admin/login load
## Iteration 2 (2026-12-06)
- Invoice & receipt PDFs: no signed-authorization pages / customer signature anymore
- New separate "Payment Authorization" document (type `authorization`, AUT numbers): admin doc button, attachments, public PDF `/{slug}/{token}/authorization?order=uid`, shown on success page below the confirmation
- Proof of Supplier / Txn Info / Fulfillment: logo added to the Swiss Grid design (was missing)
- lib/localgen.php: offline logo (GD, 48 palettes x 14 shapes x fonts x 3 layouts, no repeats), services bank (24 categories + topic templates), gateway terms clause bank (company + gateway name), feedback letter bank; ai.php generators now use these (no API key)
- Tested: test_reports/iteration_1.json (all pass); fixed keyword matching, low-rating openings, terms repeat tracking
## Notes
- PHP install and payup.conf live outside /app; a pod restart may need them reinstalled and frontend stopped again
## Backlog
- Any fixes/changes only on user request
