# AGENTS.md — Single-Vendor E-commerce Platform

> **Purpose:** This file is the primary operating contract for AI coding agents working in this repository (including GitHub Codespaces agents).
> Read this file completely before changing code. Treat security, data integrity, and authorization as release-blocking requirements.

## 1. Project brief

Build a production-minded, medium-scale **single-vendor e-commerce platform** for one business selling its own products. This is not a multi-vendor marketplace. There are no third-party seller accounts, seller storefronts, seller commissions, or seller payouts unless the product owner explicitly changes the scope.

### Core users

- **Guest:** Browse public catalog; optionally place an order through guest checkout if enabled.
- **Customer:** Manage their own profile, addresses, cart, orders, reviews, and support requests.
- **Super Admin:** Highest application-level authority; manages the system, staff, roles, permissions, and settings.
- **Admin:** Runs day-to-day operations within explicitly granted permissions.
- **Manager:** Oversees business operations and reports within granted scope.
- **Product Manager:** Manages products, categories, brands, variants, and product media.
- **Inventory Manager:** Manages stock, warehouses, adjustments, and stock movement history.
- **Order Manager:** Processes orders, cancellations, and fulfillment workflow.
- **Support Agent:** Handles assigned customer support cases and limited order/customer information.
- **Delivery Manager:** Assigns and monitors deliveries.
- **Delivery Agent:** Sees only assigned deliveries and records permitted delivery outcomes / COD collection.
- **Accountant:** Views financial records and performs explicitly authorized reconciliation/refund actions.

A user may have multiple roles if the business explicitly grants them. Never infer permissions from a role name in application code; enforce explicit permissions and policies.

## 2. Architecture decisions

Use a **Laravel modular monolith**. Keep one deployable application and one primary relational database, with clear module boundaries. Do not introduce microservices, Kubernetes, event sourcing, or other operational complexity without a documented need and approval.

### Preferred stack

- Backend: Laravel (use the version already established by the repository; for a new project, select the latest stable Laravel version compatible with the supported PHP runtime and chosen packages).
- Runtime: supported stable PHP version required by that Laravel release.
- Database: MySQL, using InnoDB, foreign keys, appropriate indexes, and transactions.
- Admin panel: Filament, only if compatible with the selected Laravel version.
- Customer frontend: Blade + Livewire by default; use the existing frontend stack if the repository already has one.
- Authorization: Laravel Gates/Policies plus Spatie Laravel Permission if compatible and justified.
- Authentication: Laravel's supported authentication facilities; use Fortify where its features are needed. Use Sanctum only for token/API authentication use cases.
- Cache and queues: Redis when available; local/database drivers may be used for development.
- Search: MySQL full-text initially; add Scout/Meilisearch only when required.
- Files: Laravel filesystem abstraction; private files must use private disks and authorized download routes.
- Web server: Nginx in production where appropriate.

Do not upgrade framework or major dependencies casually. Check compatibility, changelogs, and repository constraints first.

## 3. Mandatory agent workflow

Before implementation:

1. Inspect the repository, existing instructions, composer files, lockfiles, migrations, routes, tests, and current architecture.
2. Identify the installed Laravel/PHP/package versions. Do not assume a blank project.
3. Summarize the current state and propose a small, ordered implementation plan.
4. Preserve existing working conventions unless they are insecure or demonstrably broken.
5. If requirements conflict or a destructive decision is needed, stop and ask rather than guessing.

During implementation:

- Work in small, reviewable increments.
- Prefer Laravel conventions and simple, maintainable code.
- Keep controllers thin. Put business rules in focused Actions/Services and enforce access through Policies.
- Use Form Requests for input validation and authorization where suitable.
- Use dependency injection; avoid service locators and global state.
- Add/update migrations, factories, seeders, tests, and documentation with each feature.
- Do not add placeholder security checks, fake payment success, hard-coded credentials, or unimplemented production paths.
- Do not silently swallow exceptions. Log safely and return appropriate user-facing errors.
- Explain important design decisions and list files changed in the final report.

Before completion:

1. Run formatting, static analysis if configured, and the relevant automated test suite.
2. Run migrations against a disposable/test database, not a production database.
3. Check route middleware, policies, validation, mass assignment, and ownership boundaries.
4. Report commands run, test results, known limitations, and any manual configuration required.
5. Never claim a test passed unless it was actually run and passed.

## 4. Security is a release-blocking requirement

Apply **defense in depth**. Security is not a later enhancement. A feature is incomplete until its authorization, validation, abuse controls, logging, and tests are considered.

### 4.1 Authentication and account security

- Use Laravel's established password hashing (Argon2id where supported and appropriately configured; otherwise Laravel's secure configured hasher). Never store plaintext or reversibly encrypted passwords.
- Enforce strong password policy appropriate to the product; allow password managers and long passphrases. Do not impose arbitrary frequent password rotation.
- Verify email and/or phone according to the business's chosen identity-verification process before enabling sensitive actions.
- Require MFA for Super Admin and Admin accounts; strongly recommend it for all staff. Prefer TOTP or passkeys where supported.
- Apply login throttling, credential-stuffing protections, secure password reset tokens, and generic authentication error messages.
- Invalidate sessions/tokens on password reset, account compromise, and relevant role changes.
- Regenerate session IDs after authentication and privilege changes.
- Use secure, HttpOnly, SameSite cookies; enable Secure cookies over HTTPS.
- Provide staff account activation, suspension, and offboarding. Disable access promptly when staff leave.
- Do not build custom authentication cryptography.

### 4.2 Authorization and least privilege

- Deny access by default. Grant only the permissions needed for a person's job.
- Enforce authorization on the server for every protected route, action, API endpoint, export, file download, and background job.
- Hiding a button or menu item is not authorization.
- Use Laravel Policies/Gates for resource-level checks and explicit permissions for actions.
- Enforce ownership and assignment scopes: customers can access only their own records; delivery agents only assigned shipments; support agents only authorized tickets; staff only modules and records within their granted scope.
- Prevent insecure direct object reference (IDOR) by checking ownership/assignment after loading the resource.
- Never trust `user_id`, `created_by`, `role_id`, `price`, `discount`, `total`, `payment_status`, `stock`, `is_admin`, or similar sensitive fields supplied by the client.
- Protect role and permission administration. Only explicitly authorized administrators can grant roles; prevent privilege escalation and self-escalation.
- Do not let ordinary Admin remove, demote, or disable the last active Super Admin.
- Use a clear separation between viewing, creating, updating, deleting, approving, refunding, and exporting permissions.

### 4.3 Input validation and application security

- Validate all external input with Form Requests or equivalent centralized validation.
- Use allowlists for status transitions, sort fields, filters, file types, and other constrained values.
- Use Eloquent/query builder parameter binding; never concatenate untrusted input into SQL.
- Prevent mass assignment by defining `$fillable` or `$guarded` carefully and using explicit DTO/data mapping for sensitive workflows.
- Escape output by default. Avoid raw Blade output for untrusted content; sanitize any intentionally supported rich text.
- Protect against XSS, SQL injection, CSRF, SSRF, open redirects, path traversal, and unsafe deserialization.
- Validate uploaded files by content/MIME, size, extension allowlist, and image decoding where relevant. Generate server-side filenames. Store uploads outside executable/public paths where possible.
- Do not accept arbitrary remote URLs for server-side fetching. If remote import is needed, restrict protocols, destinations, redirects, DNS/IP ranges, and response sizes to mitigate SSRF.
- Set sensible request size, pagination, upload, and timeout limits.
- Do not expose stack traces, SQL errors, internal paths, secrets, or detailed exception messages to users in production.

### 4.4 Secrets, configuration, and deployment

- Never commit `.env`, credentials, API keys, private keys, payment secrets, production database dumps, or real customer data.
- Keep `.env.example` populated only with safe placeholders. Document required variables.
- Use GitHub Codespaces Secrets / deployment secret management for credentials. Do not print secrets in logs or terminal output.
- Set `APP_DEBUG=false` in production and use a strong unique `APP_KEY`. Never regenerate the production key casually; it can invalidate encrypted data and sessions.
- Enforce HTTPS, HSTS after confirming HTTPS readiness, secure headers, and an appropriate Content Security Policy.
- Restrict CORS to known origins; do not use wildcard origins with credentialed requests.
- Set correct trusted proxy/host configuration. Do not trust arbitrary `X-Forwarded-*` headers.
- Keep dependencies patched. Review dependency advisories and run `composer audit` where supported.
- Use least-privilege database and filesystem accounts. Do not run the app as root.
- Keep production error pages generic; send detailed diagnostics to protected logs/monitoring.
- Backups must be encrypted, access-controlled, monitored, and periodically restore-tested.

### 4.5 Audit logging and privacy

- Record security-sensitive events: login successes/failures, MFA changes, password resets, role/permission changes, staff status changes, product price changes, stock adjustments, order status changes, refunds, payment reconciliation, and settings changes.
- Audit records should identify actor, action, target, timestamp, and safe before/after values where appropriate.
- Never log passwords, access tokens, session cookies, full payment credentials, CVV, secret keys, or unnecessary personal data.
- Restrict audit-log access and make audit records tamper-resistant to ordinary staff. Do not provide normal UI deletion.
- Collect only necessary personal data. Define retention and deletion/anonymization rules consistent with applicable law and business needs.
- Avoid exposing customer phone numbers, addresses, or financial details to staff who do not need them.

## 5. E-commerce domain rules and data integrity

### 5.1 Money and pricing

- Store monetary values in `DECIMAL`, never floating-point types.
- Store currency explicitly (default may be BDT if confirmed by the product owner); do not silently mix currencies.
- Calculate prices, discounts, tax, shipping, and totals on the server from trusted database values.
- Treat client-side cart totals as display-only.
- Store immutable order-item snapshots: product name, SKU, variant/options, unit price, discount, tax if applicable, and quantity at purchase time.
- Use a documented rounding policy consistently.

### 5.2 Stock and inventory

- Track stock by product variant and warehouse if warehouses are enabled.
- Maintain `quantity` and `reserved_quantity` (or an equivalent reservation ledger) with database constraints and validation.
- Prevent overselling using database transactions and row-level locking (`lockForUpdate`) where appropriate.
- Every stock change must create an immutable stock movement record with reason, actor, reference, and quantity delta.
- Do not allow normal staff to edit or delete stock movement history.
- Release expired reservations safely through scheduled jobs.
- Make stock adjustment permissions separate from stock viewing permissions.

### 5.3 Orders and status transitions

- Use unique, non-guessable or suitably protected order references; do not rely on sequential IDs as public identifiers.
- Enforce valid state transitions in a domain service/state machine; do not accept arbitrary status strings from clients.
- Keep order status, payment status, fulfillment status, and refund status separate.
- Store address and product snapshots on the order so historical orders remain accurate.
- Use database transactions for order creation, reservation, and related records.
- Make cancellation, return, and refund workflows explicit and auditable.
- Do not hard-delete completed orders or financial records.

### 5.4 Payments and webhooks

- Integrate payment gateways through a provider abstraction; keep gateway-specific code out of controllers and order logic.
- Never store card numbers, CVV, PINs, or raw payment credentials. Prefer hosted/tokenized gateway flows.
- Verify webhook signatures using the provider's documented method and secret.
- Treat webhook payloads as untrusted until verified.
- Make webhook processing idempotent using provider event/transaction IDs and database unique constraints.
- Do not mark an order paid based only on a browser redirect or client response.
- Reconcile gateway amount, currency, order reference, and final status server-side.
- Record payment attempts and gateway references without logging sensitive payloads.
- Refunds require explicit permission, amount validation, state validation, and audit logging.

### 5.5 Shipping and cash on delivery

- Delivery agents may view only assigned shipments and the minimum customer information required to complete delivery.
- Record assignment, pickup, delivery attempt, proof/status, failure reason, and COD collection as separate auditable events.
- Do not allow a delivery agent to mark an online payment as paid.
- Reconcile COD collections against orders and agent cash handover records.
- Prevent agents from changing order price, customer identity, or refund status.

### 5.6 Customer and guest boundaries

- Customers can view or modify only their own profile, addresses, carts, orders, tickets, and eligible reviews.
- Use opaque public identifiers where practical, but always enforce authorization server-side.
- Guest checkout, if enabled, must use a secure order lookup mechanism (high-entropy token or verified contact flow), not a guessable order ID.
- Do not reveal whether an email or phone number is registered in authentication and recovery responses.

## 6. Suggested modules and responsibilities

1. **Identity & Access:** users, customer profiles, staff profiles, roles, permissions, MFA, sessions.
2. **Catalog:** categories, brands, products, variants, attributes, images, SEO metadata.
3. **Inventory:** warehouses, stock balances, reservations, stock movements, alerts.
4. **Cart & Checkout:** carts, cart items, coupons, shipping quote, checkout validation.
5. **Orders:** orders, immutable order items, address snapshots, status history, notes.
6. **Payments:** payment attempts, gateway adapters, webhooks, reconciliation, refunds.
7. **Fulfillment:** shipments, delivery assignment, shipment history, COD collection.
8. **Customer Care:** tickets, messages, returns, reviews.
9. **Marketing:** coupons, banners, promotions, wishlists, notifications.
10. **Finance & Reporting:** expenses, financial transactions, sales reports, audit views.
11. **System Administration:** settings, staff management, audit logs, queue/health visibility.

Modules may share models through explicit interfaces/services. Avoid circular dependencies and duplicated business rules.

## 7. Database design conventions

- Use migrations for every schema change; never edit production schema manually as the normal workflow.
- Add foreign keys, unique constraints, check constraints where supported, and indexes based on query patterns.
- Use restrictive deletes for financial/order history; prefer soft deletion or archival for catalog entities where appropriate.
- Use `DECIMAL(12,2)` or a justified precision for money, and a consistent currency code.
- Use UTC for stored timestamps; convert to the user's/business timezone for display.
- Use database transactions for multi-record business operations.
- Use explicit enum strategy: PHP enums or validated string constants; keep persisted values stable and documented.
- Avoid storing important relational data only inside JSON. JSON is suitable for flexible metadata and snapshots, not core relationships.
- Do not create a generic `transactions` table that mixes unrelated meanings without a clear typed model and constraints.
- Add indexes for foreign keys, order number, SKU, status/date queries, and common lookup fields after reviewing actual query patterns.

## 8. Testing requirements

Every feature must include tests appropriate to its risk.

### Minimum test categories

- Unit tests for price calculations, discount rules, state transitions, and stock reservation logic.
- Feature tests for authentication, permissions, ownership, staff workflows, checkout, orders, and refunds.
- Negative authorization tests for every sensitive endpoint.
- Concurrency/integration tests for stock reservation and duplicate payment/webhook handling where feasible.
- Validation tests for malformed input and malicious file uploads.
- Regression tests for every fixed security bug.

### Required security test cases

- Customer A cannot access Customer B's order, address, ticket, or review-management endpoint.
- Delivery Agent A cannot access Delivery Agent B's shipment.
- Support Agent cannot access unassigned tickets unless explicitly permitted.
- Staff cannot access admin-only routes by guessing URLs or calling APIs directly.
- A user cannot grant themselves a higher role or permission.
- A disabled staff/customer account cannot continue using authenticated sessions.
- Client-submitted price, total, discount, payment status, stock, or ownership fields are ignored/rejected.
- Duplicate gateway webhooks do not double-charge, double-confirm, or double-deduct stock.
- Invalid webhook signatures are rejected.
- CSRF/session protections work for browser-based state-changing requests.
- Unauthorized exports and private-file downloads are denied.

Do not weaken or delete a security test just to make a build pass. Fix the underlying issue.

## 9. Performance and reliability

- Eager-load relationships to prevent N+1 queries.
- Paginate all potentially large listings.
- Cache only data with a clear invalidation strategy; never use shared cache keys that leak user-specific data.
- Use queues for email/SMS, image processing, reports, and slow external calls.
- Make queued jobs idempotent and safe to retry.
- Use timeouts and bounded retries for external services.
- Add structured logging and operational monitoring without exposing secrets or personal data.
- Provide health checks that do not reveal internal configuration.
- Schedule backups and test restoration.
- Use database indexes based on measured query patterns, not indiscriminately.

## 10. UI and usability requirements

- Provide role-appropriate dashboards and navigation, but enforce access on the backend.
- Show clear validation and operational errors without revealing internals.
- Support responsive layouts and accessible labels/keyboard navigation.
- Use consistent status labels and badges.
- Confirm destructive or irreversible actions.
- Require a reason for sensitive manual actions such as stock adjustment, cancellation override, and refund.
- Do not expose financial totals or customer personal data on dashboards to roles without permission.

## 11. Environment and developer experience

- Provide `.env.example` with placeholders only.
- Document local setup, database creation, migrations, seeders, queue worker, scheduler, storage link, and test commands in `README.md`.
- Provide safe demo seed data only; never use real customer information.
- Keep production secrets out of Codespaces configuration files and source control.
- Use separate local, test, staging, and production configurations.
- Ensure CI runs formatting, tests, static analysis where configured, and dependency security checks.
- Do not run destructive commands such as `migrate:fresh`, `db:wipe`, broad file deletion, or production data modification unless the user explicitly approves and the target is confirmed disposable.

## 12. Definition of done

A task is complete only when all applicable items are true:

- [ ] Requirements and affected modules are understood.
- [ ] Server-side authorization is implemented and tested.
- [ ] Inputs are validated and sensitive fields are server-controlled.
- [ ] Database constraints and transactions protect data integrity.
- [ ] Audit logging is added for sensitive actions.
- [ ] Failure and retry behavior is considered.
- [ ] Tests cover success, failure, and unauthorized access.
- [ ] Formatting/static analysis/tests have been run where available.
- [ ] Documentation and environment examples are updated.
- [ ] No secrets, real personal data, or unsafe debug configuration were committed.

## 13. Agent response format

For each substantial task, report:

1. **What changed:** concise feature summary.
2. **Architecture:** important implementation choices.
3. **Security:** authorization, validation, audit, and abuse controls added.
4. **Database:** migrations/constraints/indexes changed.
5. **Tests:** exact commands run and pass/fail results.
6. **Setup:** environment variables or manual steps required.
7. **Risks / TODOs:** anything not implemented or needing product-owner confirmation.

## 14. Product-owner decisions — do not guess

If not already specified in repository documentation, ask before making a consequential assumption about:

- Business name, currency, tax/VAT rules, invoice requirements, and legal retention.
- Guest checkout and required identity verification.
- Product variant/attribute requirements and warehouse count.
- Payment gateway, supported payment methods, and refund policy.
- Courier integration and COD reconciliation process.
- Shipping zones, fees, delivery promises, and return policy.
- Whether customers can review only verified purchases.
- Whether staff can have multiple roles and who approves role grants.
- Production hosting, backup retention, monitoring, and recovery objectives.

For non-blocking details, choose a safe, conventional default, document it, and keep it configurable.

---

**Final instruction to the coding agent:** Prioritize correctness, security, and maintainability over speed. Never treat frontend visibility as access control. Never trust client-supplied financial, inventory, identity, or authorization data. If a secure implementation cannot be completed with the available information, stop and ask for clarification rather than shipping an insecure shortcut.
