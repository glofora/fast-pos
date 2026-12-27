# FastPOS

FastPOS is a multi-store point-of-sale application built with Laravel and Livewire. It manages cashier shifts, inventory, checkout, receipts and reporting.

## Local setup

Use PHP 8.4 with SQLite, Composer and Node.js 24. Run these commands in a fresh checkout.

    php -r "copy('.env.example', '.env'); touch('database/database.sqlite');"
    composer install
    php artisan key:generate
    php artisan migrate
    php artisan pos:setup-admin
    npm ci --ignore-scripts
    npm run build
    php artisan serve

Sign in at /superadmin/login with the credentials you chose. Create a store and activate its administrator account.

## Security

Serve only the public directory. Use HTTPS, APP_ENV=production, APP_DEBUG=false and SESSION_SECURE_COOKIE=true. Configure a trusted application URL and mail transport. Keep databases, environment files, backups and receipts outside the web root. Never seed demo data on a live system.

Anyone with a signed receipt link can view the receipt for seven days. Older unsigned links no longer work. Remove any previously deployed public receipt files from web access.

For an existing installation, rotate previously shared passwords and credentials, invalidate sessions and review historical backups before deployment. The fresh-install migration does not change existing passwords.

## Verification

Run composer audit, npm audit, npm run build and php artisan test. Tests use in-memory SQLite.
