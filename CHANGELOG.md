# FastPOS release notes

## v1.0.0 — 2026-12-27

FastPOS brings checkout, inventory, purchasing, customer accounts, shift management and store reports into one browser-based point of sale.

- Try the [live demo](https://pos.glofora.com/demo) as an admin or cashier. Each session starts with sample products, customers and transactions in a temporary SQLite database.
- Use the same light or dark theme across checkout, administration, sign-in, [pricing](https://pos.glofora.com/pricing) and the [user guide](https://pos.glofora.com/docs).
- Share signed receipts from the terminal, review sales by store and provision a private training store from platform administration.
- Explore the public documentation, sitemap, Markdown homepage and read-only discovery tools.

### Installation and upgrades

Follow the [setup guide](https://github.com/glofora/fast-pos#readme). The public demo requires PHP's PDO SQLite extension and writable private storage under `storage/framework`.

Finish existing held bills before upgrading. Earlier browser records have no store identifier, so FastPOS leaves them in browser storage and does not load them automatically. New held bills are scoped to the store in each browser profile. Demo bills use tab storage and clear on return to the demo sign-in page.
