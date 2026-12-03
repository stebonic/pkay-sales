# PKAY SALES
php -S localhost:8000
createdb pkay_sales
psql pkay_sales < db/schema.sql
php db/seed.php
Open http://localhost:8000
Admin: admin@pkaysales.com (set ADMIN_PASSWORD before the first seed; change it in Admin → Settings)
Smoke tests: Flood 50W carton = GH₵546.00, Pillar 3W 500pcs = GH₵1,280.00, PKAY10 = 10% off

Before selling: set a real WhatsApp number in Admin → Settings, change the admin password, confirm product prices/stock, and review the free Render Postgres limits (30-day expiry, no backups).
