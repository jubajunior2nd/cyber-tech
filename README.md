# Cyber Tech

A Laravel modular-monolith foundation for a single-vendor e-commerce platform.

## Requirements

- PHP 8.4 with PDO MySQL and the extensions required by Laravel
- Composer 2
- Node.js 22 or newer and npm
- MySQL with InnoDB for normal development and production

Tests use SQLite in memory and do not require a production database.

## Local setup

1. Create a local MySQL database and a least-privilege application user.
2. Copy `.env.example` to `.env` and set the local database values. Do not copy production credentials into this file or commit `.env`.
3. Run:

   ```sh
   composer setup
   php artisan db:seed
   php artisan db:seed --class=PreviewCatalogSeeder
   php artisan storage:link
   ```

   The setup script installs dependencies, creates a local application key if needed, runs migrations, and builds frontend assets. The optional preview seeder is restricted to `APP_ENV=local`; it creates fictional products, VAT classes, demo shipping settings, and opening stock with movement/audit history. It never creates user accounts, and it does not overwrite existing shipping settings or stock balances.
4. Start the application with `composer run dev`.
5. In a separate terminal, run `php artisan schedule:work` to process time-based tasks such as expiring inventory reservations and pending COD orders, and pruning expired guest carts.
6. In a separate terminal, run `php artisan queue:work --tries=3 --timeout=90` when queued jobs or email are enabled.

For a GitHub Codespaces preview, set `APP_URL` in the local `.env` to the forwarded HTTPS origin for port 8000 (for example, `https://<codespace-name>-8000.<forwarding-domain>`). This keeps generated CSS, JavaScript, and navigation URLs on the Codespaces host instead of `localhost`.

Run `composer test` for formatting checks, static analysis, and automated tests. Run `composer audit` to check PHP dependency advisories.

Do not run setup, migrations, seeders, or destructive database commands against production as part of local development.

## Environment separation

- **Local:** copy `.env.example` to `.env`, use a disposable database, and enable the optional preview seeder only for local demonstration.
- **Test:** CI and `phpunit.xml` use SQLite in memory, array cache/session/queue drivers, and a fixed test application key.
- **Staging:** use a separate database and credentials, `APP_ENV=staging`, `APP_DEBUG=false`, HTTPS `APP_URL`, and secret-manager-provided `APP_KEY`.
- **Production:** use a separate least-privilege database, `APP_ENV=production`, `APP_DEBUG=false`, a unique permanent `APP_KEY`, Redis for cache/queues when available, HTTPS, and managed secrets.
- Never copy `.env`, production database dumps, API keys, or real customer records into this repository or test fixtures.
- Before production deployment, confirm backups, scheduler/queue workers, storage permissions, trusted proxy settings, mail transport, and HTTPS/TLS configuration.

## Identity and access foundation

- Laravel Fortify supplies customer registration, login, password reset, rate limiting, TOTP two-factor authentication, and passkeys. Email remains the login and password-reset identifier; email and phone verification are not used.
- Password recovery always returns the same public response whether or not an account exists. Session cookies are HTTP-only and SameSite=Lax; the Secure flag defaults on when `APP_URL` uses HTTPS.
- Staff accounts are represented by a `staff_profiles` row. Users may hold multiple Spatie roles; application authorization must use explicit permissions and Laravel policies, never role-name checks.
- The initial permission catalog seeds role definitions but creates no users or privileged credentials. Only the `super-admin` role initially receives identity-management permissions; the `admin` role receives only the explicit MFA-required permission. Other roles have no permissions until explicitly granted.
- Sensitive role/status actions require an active staff actor, the applicable explicit permission, and confirmed TOTP when the actor's permissions require MFA. Role and account-status changes are audited; affected sessions are invalidated using a session version and users are prompted to sign in again.
- Staff accounts must be deactivated rather than deleted. Run `php artisan identity:bootstrap-super-admin` interactively after migrations and `php artisan db:seed` to create the initial account. This one-time operation is audited and cannot run once an account has role-assignment permission. The initial account must enroll and confirm TOTP before performing actions that require MFA.
- Authorized Super Admins can review staff accounts and manage explicit role assignments and activation status under `/identity/staff`. Role and status changes require reasons, are audited, and invalidate existing sessions.
- Authorized identity managers can review customers and staff under `/identity/users`. Customer and staff account creation requires a non-logging mail transport and sends a password setup link; staff roles are limited to permissions the actor already holds. Staff must be deactivated, not deleted. Customers with order history cannot be deleted; eligible customer deletions require a reason and are audited.
- Staff who hold `identity.users.view` see customer/staff/inactive-account totals, a recent-account list, and permission-scoped management shortcuts on the dashboard.

## Contact phone numbers

Phone numbers are retained as contact information and validated in E.164 format. Phone verification is not used as an access gate; staff authorization relies on active accounts, explicit permissions, and TOTP where required. The legacy nullable verification timestamp remains in existing databases for compatibility and is no longer read or updated by the application.

## Customer accounts and saved addresses

- Public self-registration creates an active customer account only. The registration action explicitly maps profile and password fields, lowercases email, rate-limits registration, and rejects client-supplied roles, permissions, staff profiles, verification timestamps, and account status. New customers receive no staff role or permission and do not need email or phone verification.
- Customers can update their name, email, and contact phone under profile settings. Their saved delivery addresses are managed under `/account/addresses`; address records are scoped to the signed-in account on every read and write, and the server fixes the country to `BD`.
- The first saved address becomes the default. Customers can change the default; deleting a default promotes another saved address when one exists. Saved addresses are audited using address IDs and changed field names only; recipient names, phone numbers, and street addresses are not written to audit records.
- Signed-in checkout prefills the customer's default address, and selecting a saved address at checkout is checked against the signed-in owner. Guest checkout remains available and does not create an account.
- Customers with order history cannot delete their accounts, preserving restrictive order ownership and historical records. Customers without order history can delete their account and saved addresses after confirming their password. Staff accounts continue to require deactivation rather than deletion.

## Catalog foundation

- Catalog management is available under `/catalog/products`, `/catalog/categories`, and `/catalog/brands` to staff with explicit catalog permissions. The seeded `product-manager` role receives the catalog permission set; visibility in navigation is not the security boundary.
- Catalog routes require an active staff profile and confirmed MFA whenever the actor has the MFA-required permission. Catalog mutations require a reason and create audit records.
- Products support categories, brands, and relational sellable variants. Each variant has a unique SKU, a `DECIMAL(12,2)` price, a server-configured currency (`SHOP_CURRENCY`, selected as BDT), and relational option name/value rows. Currency is never accepted from the browser. Price changes require `catalog.prices.update`.
- Product managers can upload and remove up to 20 JPEG, PNG, or WebP images per product. Uploads are limited to 5 MB and 6000×6000 pixels, assigned server-generated filenames, and stored on the public disk; each change requires a reason and is audited. Images include required alternative text and are shown on the public storefront only for published products.
- Products cannot be published without an active variant; an active product cannot lose its last active variant. Catalog entities are deactivated or archived rather than hard-deleted.
- Active products can be assigned a product-specific VAT category by staff with `catalog.tax.assign`. Inventory quantities remain in inventory tables, not on catalog variants.

## Inventory foundation

- The system seeds one active `Main Warehouse` (`MAIN`) for the confirmed single-warehouse model. Stock balances are maintained per sellable variant and warehouse, with physical quantity, reserved quantity, and derived available quantity.
- Inventory Managers receive the explicit `inventory.stock.view` and `inventory.stock.adjust` permissions. Stock adjustments require both permissions and a reason; the server rejects zero changes and reductions below active reservations. Sensitive changes are written to the audit log.
- Stock reservations have explicit active/released/consumed/expired states and required expiry timestamps. Reservation creation and transitions update balances and append immutable movements transactionally. Callers must provide the reservation expiry policy. Checkout quote validation rechecks availability but does not reserve stock.
- `inventory:expire-reservations` releases expired reservations idempotently and is scheduled every minute. Production must run Laravel’s scheduler (for example, `php artisan schedule:run` from a once-per-minute system cron). Stock and movement history are staff-only; movement history has no edit/delete route.
- Checkout quotes and order placement both check available inventory. Order placement reserves stock transactionally; dispatch consumes that reservation. No inventory quantity is stored on the product variant itself.

## Cart, checkout, and shipping foundation

- The public storefront supports guest carts; signed-in users have separate owner-scoped carts. A cart stores only the product variant and quantity. Displayed prices are read from the current catalog and client-submitted prices, totals, tax, shipping, and payment status are rejected by checkout validation.
- Cart item ownership is checked for every update/removal. Guest cart ownership is tied to a random token in the server-side session; only its SHA-256 hash is stored. Expired guest carts are pruned on the daily scheduler using the configured session lifetime. Signed-in carts are not removed by that cleanup.
- Checkout validation collects delivery/contact input for the request only, checks current product status, active VAT categories, and available stock, then displays a non-binding quote. Validation failures do not flash the contact/address fields back into the server-side session. Inventory can change after the quote, so order placement recalculates from trusted catalog and shipping settings and locks stock before creating the order.
- Product prices are VAT-inclusive and use product-specific active tax categories. Authorized Super Admins can manage categories under `/admin/checkout/tax-categories`; Product Managers have the separate `catalog.tax.assign` permission to assign categories.
- Bangladesh-wide flat-rate shipping, delivery estimate, shipping VAT rate, and whether that shipping fee is VAT-inclusive or VAT-exclusive are managed under `/admin/checkout/settings`. Outside the optional local preview seeder, these values intentionally start unconfigured, so checkout validation remains blocked until an authorized administrator supplies them. The storefront uses the configured `SHOP_CURRENCY` (BDT by default).
- Local preview rates and delivery estimates are fictional examples explicitly marked `DEMO ONLY`; replace them with product-owner-approved values before any real sales. The preview seeder only fills missing settings and creates stock rows when none exist.
- Shipping and tax configuration changes require a reason and are audited. Tax categories are deactivated rather than deleted, and the database protects product references and monetary/rate ranges.
- Order placement is Phase 7. The original Phase 8 fulfillment-and-delivery scope was implemented alongside it because COD orders require shipment workflows. Both phases are available in the current application; online payment and external shipping integrations are not included.

## Money and rounding policy

- Monetary values are stored and validated in `DECIMAL(12,2)` fields; application calculations use integer minor units (hundredths) and never floating-point arithmetic.
- The configured shop currency is server-controlled and every variant, order, and order item remains in that currency.
- Product prices are VAT-inclusive. Tax contained in a VAT-inclusive line or shipping fee is calculated from the gross amount.
- VAT-exclusive shipping is calculated by adding rounded shipping tax to the net shipping fee.
- All tax ratios use half-up rounding to the nearest minor unit. Totals are derived on the server from catalog and shipping configuration; client-submitted prices, discounts, taxes, shipping, currency, and totals are rejected.
- Immutable order records retain the purchase-time unit price, line total, tax snapshot, shipping amount, and grand total. Discounts are not implemented until a server-enforced coupon/promotion module is approved.

## Orders, fulfillment, and COD (Phases 7–8)

Phase 8’s internal/manual delivery scope is complete: staff can assign shipments, assigned agents can record delivery outcomes, and the system maintains shipment history and audit records. The Phase 8 scope does not include a courier provider integration.

- Guests and signed-in users can place cash-on-delivery orders. The server recalculates prices, taxes, shipping, currency, and the total, rejects client-submitted totals, and creates the order, immutable item snapshots, stock reservations, shipment, status history, and audit records in a database transaction.
- Orders preserve recipient/address details and product, SKU, variant options, price, tax, shipping tax rate, and shipping tax inclusion as purchase-time snapshots. Order items, status history, shipment events, COD collections, and reconciliations cannot be edited or deleted through their Eloquent models. Orders cannot be hard-deleted; customer account deletion is restricted while order history exists.
- Stock is reserved for `ORDER_STOCK_RESERVATION_HOURS` (default 72, constrained to 1–720 hours) while an order awaits dispatch. `orders:expire-pending-cod` runs each minute and expires unassigned/assigned unpaid orders, releases active reservations, and records the transition. Managers with `orders.cancel` may cancel before dispatch and release active reservations. Dispatch consumes reserved stock.
- A guest receives a cryptographically random lookup token on the order confirmation page; only its SHA-256 hash is stored. The token is shown once, rate-limited to five lookup attempts per minute, and can be redeemed only once. Successful redemption grants access in that session for 30 minutes. No email delivery or token recovery is configured, so guests must save the token.
- Order, payment, and fulfillment states are independent. Delivery agents can view and update only shipments assigned to their own active staff account. A delivery agent can record a failed attempt or mark a shipment delivered only after entering the exact full COD amount; mismatches are rejected and do not mark payment received.
- COD collection creates an immutable collection record and audit event, but payment remains `cod_collected` until an active staff member with `fulfillment.cod.reconcile` verifies the exact handover amount. Only finance reconciliation changes payment to `paid`. Seeded roles separate shipment assignment, agent updates/COD collection, and finance reconciliation with explicit permissions.
- Fulfillment uses internal/manual assignment and tracking; no courier API, online payment gateway, refund, return, or post-dispatch stock-restoration workflow is implemented. Failed deliveries can be reassigned for another attempt. Resolve collection discrepancies outside the system until an approved exception workflow exists; do not mark a short collection as delivered.

## Public storefront

- The home page lists only active products with active variants priced in the configured shop currency. It supports bounded text search, active-category filters, and public product detail pages.
- Storefront navigation is selected automatically from device characteristics: desktop devices use the top bar, while mobile devices use a fixed bottom bar. Narrow browser windows also fall back to the bottom bar, and content reserves space for it.
- Published product media is rendered using the stored alternative text. Run `php artisan storage:link` after setup so local public-disk images are served by the web server.
- Product and variant descriptions/options are rendered with escaped Blade output. Draft products, inactive variants, and products without a currently priced active variant are not publicly reachable.
- Customers can register and manage their profile and saved delivery addresses. Guests can browse, use a cart, validate a checkout quote, and place a COD order; guest order access requires saving the one-time lookup token.
