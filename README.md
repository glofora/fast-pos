![FastPOS by Glofora — checkout, stock and sales across your stores](docs/images/fast-pos.png)

<p align="center">
  <a href="composer.lock"><img alt="PHP 8.4" src="https://img.shields.io/badge/PHP-8.4-777BB4?style=for-the-badge&amp;logo=php&amp;logoColor=white&amp;labelColor=18272F"></a>
  <a href="composer.json"><img alt="Laravel 13" src="https://img.shields.io/badge/Laravel-13-FF2D20?style=for-the-badge&amp;logo=laravel&amp;logoColor=white&amp;labelColor=18272F"></a>
  <a href="composer.json"><img alt="Livewire 4" src="https://img.shields.io/badge/Livewire-4-BC4880?style=for-the-badge&amp;logo=livewire&amp;logoColor=white&amp;labelColor=18272F"></a>
  <a href="https://github.com/glofora/fast-pos/stargazers"><img alt="GitHub stars" src="https://img.shields.io/github/stars/glofora/fast-pos?style=for-the-badge&amp;logo=github&amp;logoColor=white&amp;labelColor=18272F&amp;label=Stars&amp;color=F4BF50"></a>
  <a href="https://github.com/glofora/fast-pos/forks"><img alt="GitHub forks" src="https://img.shields.io/github/forks/glofora/fast-pos?style=for-the-badge&amp;logo=github&amp;logoColor=white&amp;labelColor=18272F&amp;label=Forks&amp;color=00B894"></a>
</p>

<p align="center">
  <a href="https://pos.glofora.com"><img src="https://img.shields.io/badge/%E2%96%B6%20%20Open%20FastPOS-007F69?style=for-the-badge" height="40" alt="Open FastPOS"></a>
</p>

<h1 align="center">FastPOS</h1>

<p align="center">A browser-based point of sale for retail stores. Cashiers can scan products, take payments and issue receipts. Managers can check stock, reconcile shifts and review sales by store.</p>

<p align="center"><a href="https://glofora.com/fastpos.php">Product tour</a> · <a href="https://pos.glofora.com/register-store">Register a store</a> · <a href="#self-hosting">Self-hosting</a></p>

## Documentation

[Try the live demo](https://pos.glofora.com/demo) · [Admin and cashier credentials](docs/user-guide.md#live-demo)

Read the [FastPOS user guide](docs/user-guide.md) for store setup, checkout, inventory, customer credit, loyalty, reporting and platform administration. The [local demo](docs/user-guide.md#local-demo) includes sample usernames and passwords for all three roles in a disposable installation.

## From barcode to receipt

| Build a ticket | Complete the sale |
| :---: | :---: |
| ![Product grid and a four-item ticket totaling ₹323.33](docs/images/terminal.png) | ![Cash receipt for the same sale with Digital and Print options](docs/images/payment.png) |

Open a shift, then scan a barcode or pick a product from the grid. Use **F2** to search, **F4** to hold a ticket and **F8** to check out. Record cash, card, UPI or split payments, or charge a sale to a customer account.

In this example, the customer hands over ₹330 for a ₹323.33 sale. The register shows ₹6.67 in change. After checkout, print the receipt or share a signed link that expires after seven days.

## What sold and what needs restocking?

![Store dashboard with revenue, gross profit, transaction count, low-stock items and recent shifts](docs/images/dashboard.png)

Choose a date range to review sales and gross profit. At closing time, open a shift to compare the expected cash balance with the cashier’s count.

| Product catalog | Top-selling products |
| :---: | :---: |
| ![Catalog with CSV import, product barcodes, costs, prices and stock levels](docs/images/inventory.png) | ![Products ranked by sales with quantity sold, revenue and remaining stock](docs/images/sales.png) |

Import a catalog from CSV or add products individually. Track purchases in different units, such as buying by the kilogram and selling by the gram. Filter the sales report by category or SKU to see which products are moving fastest.

*All screenshots use sample store data. Select any screenshot to view it at full size.*

## Self-hosting

FastPOS can run on your own server with your own database. The hosted service at [pos.glofora.com](https://pos.glofora.com) is separate. You don’t need a hosted account to run this repository.

### Start a local installation

Use PHP 8.4 with PDO SQLite, OpenSSL, Fileinfo and mbstring, Composer 2, Node.js 24 and npm. Run these commands in a fresh checkout.

```sh
git clone https://github.com/glofora/fast-pos.git
cd fast-pos
php -r "copy('.env.example', '.env'); touch('database/database.sqlite');"
composer install
php artisan key:generate
php artisan migrate
php artisan pos:setup-admin
npm ci --ignore-scripts
npm run build
php artisan serve
```

1. Sign in at [the local superadmin page](http://127.0.0.1:8000/superadmin/login) with the email and password you chose during setup.
2. Create a store and its administrator account. Sign out and use the [store login](http://127.0.0.1:8000/login).
3. Add products under **Products & catalog**, open a shift and go to **POS terminal**.

### Deploy securely

- Serve only `public/` over HTTPS. Set `APP_URL` to your HTTPS origin, `APP_ENV=production`, `APP_DEBUG=false` and `SESSION_SECURE_COOKIE=true`. Configure a mail provider for password resets.
- Generate `APP_KEY` once per installation. Keep it, the database and all backups outside the web root. Never run demo seeders on live data.
- Treat receipt links as private. Anyone with a valid link can read the receipt until it expires. Remove old public receipt files when upgrading. Unsigned links no longer work.
- On existing installations, rotate previously shared credentials, invalidate old sessions and review backups. A fresh-install migration does not change existing passwords.

### Verify the installation

```sh
composer audit
npm audit
npm run build
php artisan test
```

The test suite uses an in-memory SQLite database.
