# FastPOS user guide

[Local demo](#local-demo) · [Store setup](#store-setup) · [Products and stock](#products-and-stock) · [Checkout](#checkout) · [Customer accounts](#customer-accounts) · [Reports and refunds](#reports-and-refunds) · [Platform administration](#platform-administration) · [Public resources](#public-resources)

FastPOS runs in your browser. Cashiers handle shifts and sales, store administrators manage one store, and platform administrators manage store access. Start with the cashier demo to make a sale, then sign in as the store administrator to see how it changed stock and sales.

## Live demo

Choose **Try Demo** on the sign-in page or [open the live demo](https://pos.glofora.com/demo). Select a role to fill the form, then choose **Sign in to demo**. Use these public credentials only on the demo page.

| Role | Email | Password |
| --- | --- | --- |
| Admin | `admin@pos.test` | `FastPOS-Demo-Only-27` |
| Cashier | `cashier@pos.test` | `FastPOS-Demo-Only-27` |

Each fresh demo starts with 24 products in six categories, 12 customers, 24 purchases and 24 sales across six closed shifts. The starting revenue is ₹3,295.

1. As **Cashier**, open a shift and filter by **Snacks**. Enter two units of trail mix, select a sample customer and record a ₹260 UPI sale. Close the shift.
2. Choose **Switch to admin**. Expand **Shifts** to see shift #7, then check the new revenue of ₹3,555. Open **Customers** to review spending. Select **Add 10** in inventory and open **Purchases** to see the delivery and cost.
3. Switch back to close the shift. **End demo** clears the sample store immediately. Otherwise it expires 30 minutes after starting.

This browser-session simulation has no access to live accounts, payments or store records. Both roles share changes in the same session. For full features such as printing, staff settings and platform administration, use the separate local installation below.

## Local demo

These local accounts require the setup below. The platform administrator login is local only. Never use these public examples for real stores or expose the local installation to the internet.

| Role | Username (email) | Demo password | Sign in locally |
| --- | --- | --- | --- |
| Cashier | `cashier@pos.test` | `FastPOS-Demo-Only-27` | [Open a shift](http://127.0.0.1:8000/login) |
| Store administrator | `admin@pos.test` | `FastPOS-Demo-Only-27` | [Store dashboard](http://127.0.0.1:8000/login) |
| Platform administrator | `superadmin@pos.test` | `FastPOS-Demo-Only-27` | [Platform dashboard](http://127.0.0.1:8000/superadmin/login) |

### Prepare a disposable installation

Use the [self-hosting prerequisites](../README.md#start-a-local-installation) and a **fresh clone**. Follow this sequence instead of the normal administrator setup. Use a terminal without existing database environment overrides.

```sh
git clone https://github.com/glofora/fast-pos.git fast-pos-demo
cd fast-pos-demo
php -r "copy('.env.example', '.env'); touch('database/fastpos-demo.sqlite');"
composer install
php artisan key:generate
npm ci --ignore-scripts
npm run build
```

In the new `.env`, set the following values. Replace the example database path with the full path to the empty file you just created. On Windows, use forward slashes, for example `C:/Projects/fast-pos-demo/database/fastpos-demo.sqlite`.

```dotenv
APP_ENV=local
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=sqlite
DB_DATABASE="/absolute/path/to/fast-pos-demo/database/fastpos-demo.sqlite"
```

Run the following once. The seeder creates sample products, customers and accounts with randomized passwords. The Tinker command sets the three example passwords only after checking the environment, database driver, filename and user count.

```sh
php artisan migrate --seed
php artisan tinker --execute="throw_unless(app()->environment('local') && DB::connection()->getDriverName() === 'sqlite' && basename(DB::connection()->getDatabaseName()) === 'fastpos-demo.sqlite' && DB::table('users')->count() === 3); DB::table('users')->whereIn('email', ['admin@pos.test','cashier@pos.test','superadmin@pos.test'])->update(['password' => Hash::make('FastPOS-Demo-Only-27')]);"
php artisan serve --host=127.0.0.1 --port=8000
```

If any command fails, stop and check the database path and environment. Never reset an existing store database to prepare a demo. Enter the arithmetic answer on the login form and sign out before switching roles. Stop the local server with **Ctrl+C** when finished. Keep the demo database separate from any deployment.

### Try a complete sale

1. Sign in as the cashier, open a shift with ₹500 in the drawer and select a stocked product.
2. Record a cash sale. For example, if the total is ₹120 and you receive ₹150, return ₹30. The drawer should now contain ₹620 if there were no other transactions.
3. Preview the receipt. Close the shift with the counted cash amount and sign out.
4. Sign in as the store administrator. Look up the receipt in **Transactions**, compare the product balance in **Products & catalog** and review the shift in the audit log.

## Store setup

For a hosted store, [register with Glofora](https://pos.glofora.com/register-store). Enter the store and owner names, phone and WhatsApp numbers, email and password. Complete the security check, save the registration details and follow the activation instructions. Pending stores cannot sign in until activated. For your own server, follow [self-hosting](../README.md#self-hosting).

| Store administrator task | Where to go and what to do |
| --- | --- |
| Business identity | In `/admin/settings`, enter the shop name, address, contact details, currency, GSTIN and receipt footer. Choose whether to print the GSTIN. |
| Taxes | Create percentage rates, choose a default and assign rates to products. Check the tax on a sample ticket before trading. |
| Loyalty | Enable points, set earning and redemption rates, and choose the minimum points needed to redeem. |
| Printing | In `/admin/printer`, select standard, 80 mm or 58 mm thermal output and choose whether to preview. Match the paper width in the browser print dialog. |
| Staff | In `/admin/users`, create and edit individual staff accounts, assign roles and remove accounts when appropriate. Give cashiers their own logins so shifts remain attributable. |
| Personal account | Open `/profile` to update your details or password. Account deletion is permanent. Use `/forgot-password` for email recovery on installations with mail configured. |

## Products and stock

![Sample catalog with barcodes, prices and stock balances](images/inventory.png)

1. Open `/admin/inventory`. Create categories and brands, then add a product with its name, SKU, barcode, cost, selling price, unit, tax and HSN code where applicable. Check its active status.
2. For bulk entry, download the sample CSV. Preserve leading zeros in barcodes by formatting the column as text. Use the required headers below and check the import results before importing another file.
3. Set unit conversions before recording purchases. For example, if stock is tracked in grams, a kilogram represents 1,000 grams. Confirm the direction of the conversion with one small purchase.
4. Open `/admin/purchases`, select the product and purchase unit, enter quantity, cost and a note, then save. Check the new stock balance and use the purchase history to review deliveries.

```csv
name,sku,barcode,category,cost_price,selling_price,stock_quantity
Rice 1 kg,RICE-1,890000000001,Groceries,55,70,20
```

## Checkout

![Cashier terminal with a sample ticket](images/terminal.png)

Open `/shift`, enter the starting cash and open the register. In `/pos`, scan a barcode, search for a product or select it from the grid. Adjust quantities, apply item or bill discounts and review tax and the final total.

| Shortcut | Action |
| --- | --- |
| **F2** | Focus product or barcode search |
| **F3** | Focus customer search |
| **F4** | Hold the current bill |
| **F7** | Open held bills to resume a ticket |
| **F8** | Check out the current sale |
| **F9** | Clear the current cart |

Held bills live in the browser’s local storage. Resume them on the same device and browser profile before clearing site data. A held bill is not a completed sale.

### Payments and receipts

- **Cash** — enter the amount received and check the change due.
- **Card or UPI** — confirm payment with your payment provider before recording it in FastPOS.
- **Split** — enter the cash and digital portions. Check that they add up to the total.
- **Credit** — select the customer before charging the sale to their account.

![Completed cash sale with change and receipt options](images/payment.png)

After checkout, print the receipt or choose the digital option. Use the device share sheet where supported. The receipt page also offers **Print or save PDF**. Signed links expire after seven days. Anyone with the link can read the receipt during that time, so share it only with the intended customer. A localhost link will not work on a customer’s phone.

At closing, count the physical cash, enter the actual balance in `/shift` and record a note explaining any difference. Close the shift before handing over the register.

## Customer accounts

Find a customer by name or phone during checkout, or create a customer from the terminal. Select the correct record before applying loyalty points or recording credit. When loyalty is enabled, check the available balance and redemption minimum.

In `/admin/customers`, add or edit customer details, review outstanding credit (khata) and loyalty points, and record repayments with the settlement action. Verify the remaining balance after each repayment.

## Reports and refunds

![Dashboard showing revenue, gross profit, stock alerts and recent shifts](images/dashboard.png)

| Question | Report |
| --- | --- |
| How is the store doing? | `/admin` — choose a date range and review revenue, gross profit, transaction volume, recent shifts and low stock. |
| Did the drawer balance? | `/admin/shifts` — filter by date, status or discrepancy. Compare expected cash with the closing count and review notes. |
| Which sales made up the total? | `/admin/sales` — compare daily sales, payment methods, taxes, discounts and refund counts. Export sales as CSV. |
| Which products sold best? | `/admin/sales/top-products` — compare quantities, revenue and stock. Narrow the list by category or SKU. |
| What happened on one ticket? | `/admin/sales/transactions` — find a transaction, inspect its items, check payment and refund status or export the list. |
| What was reversed? | `/admin/sales/canceled-items` — search by receipt, product or SKU. Filter by category, date or the person who issued the refund. |
| What did stock cost? | `/admin/sales/profit-loss` — compare sales, tax, discounts, cost of goods, purchases and product breakdowns. Cost estimates use current product costs. |

![Top products by quantity and revenue](images/sales.png)

**Full refunds.** Find the original sale, verify the receipt and amount, then use **Refund**. FastPOS restores stock, reverses loyalty changes and adjusts the original shift totals if the shift is still open. Return the funds separately through the original payment method. Check the customer balance for credit sales and reconcile any closed shift separately.

## Platform administration

Sign in at `/superadmin/login` with your platform account. Review store totals in `/superadmin`. In `/superadmin/stores`, search by store or filter by status, inspect registration details, create a store and its administrator, activate or deactivate access, or reset a store administrator password. Verify the store owner before sharing any new credentials privately.

## Public resources

- [Hosting options](https://pos.glofora.com/pricing) covers Glofora cloud hosting and free self-hosting.
- [Sitemap](https://pos.glofora.com/sitemap.xml), [crawl policy](https://pos.glofora.com/robots.txt) and [Markdown overview](https://pos.glofora.com/llms.txt) describe the public pages. The homepage also accepts `Accept: text/markdown`.
- The [MCP server card](https://pos.glofora.com/.well-known/mcp/server-card.json) describes the public `/mcp` endpoint. The read-only `fastpos_public_info` tool takes no arguments and returns product information and links. Compatible browsers also offer it through WebMCP. It cannot read store records or process sales.
