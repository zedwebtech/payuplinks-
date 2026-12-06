PAYUP LINKS - full package WITH YOUR DATA
=========================================
This ZIP holds the newest program files AND your complete database (all companies, customers,
orders, payment links, prefixes, staff users, chargebacks, e-mails, settings, saved gateway/SMTP keys
and the records of every document). Documents (invoices, receipts, etc.) open and download with
their original numbers; any PDF file that is not on the server is rebuilt from these records.

How your data is put back (automatic, on the first page view):
 - Your data ships as data/paylink.seed.sqlite + data/secret.seed.key.
 - It is installed ONLY when the site's database is empty (no companies). A site that already has
   companies is never touched: the seed files are simply removed.
 - Works on the built-in database (data/paylink.sqlite) and on MySQL / MariaDB (data/db.config.php).
 - Nothing is thrown away: the empty database it replaces is kept first (built-in database:
   data/paylink.empty-<date>.sqlite; MySQL: data/backups/mysql-before-restore-<date>.sql), and the
   old data/secret.key is kept as data/secret.empty-<date>.key.
 - A copy of your data in phpMyAdmin .sql format is in data/backups/ (only needed for a manual import).

Steps (cPanel -> File Manager -> your site folder, e.g. payuplinks.com):
1. Upload this ZIP into the site folder and choose Extract (allow overwrite).
   Do NOT delete the data/ folder (keep data/db.config.php if your site uses MySQL).
2. Open https://YOUR-DOMAIN/admin and log in with your usual admin login.
3. The dashboard shows your companies, revenue and sales again.
