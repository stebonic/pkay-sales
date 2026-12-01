# PKAY SALES
php -S localhost:8000
createdb pkay_sales
psql pkay_sales < db/schema.sql
php db/seed.php
Open http://localhost:8000
Admin: admin@pkaysales.com / pkay123
Smoke tests: Flood 50W carton = GH₵546.00, Pillar 3W 500pcs = GH₵1,280.00, PKAY10 = 10% off
