# Laundry Shop Management System

Laravel application for managing laundry orders, customers, payments, employees, and sales reports.

## Business rules

### Roles and access

- Employees create orders, record payments, and move orders through the processing workflow. Managers manage employees and the service catalog, and review customer records, orders, payments, and sales reports.
- An employee account can be disabled by a manager. Disabling access signs out that employee's active sessions; restoring access makes the account usable again.
- Customers can sign in to view their own customer portal. A customer without a password can create an account by matching the name and mobile number already on their customer record.

### Customers and orders

- A customer mobile number uses the Philippine `09XXXXXXXXX` format. When an employee selects an existing customer, the number entered for the order must match that customer's record. A phone number already on file cannot be used to create a duplicate customer.
- Orders are either **Drop Off** or **Self Service** and must include exactly one primary service for the selected order type. Additional products or services must be available for that order type.
- Drop Off orders require a weight of at least 0.1 kg. The seeded Drop Off price is PHP 175 for up to 5 kg, plus the configured base price for each whole kilogram above 5 kg. Self Service orders require at least one load; the primary service is priced per load. Additional selected items use their configured price and quantity.
- A special request may add a fee of up to PHP 9,999. The order total is the selected service and product fees plus any special request fee. The catalog's configured prices are used when the order is created.
- A new order starts as **Processing**. The normal status path is **Processing → Ready for Pickup → Completed**. An order can be completed only when its outstanding balance is zero. **Cancelled** orders are shown in order history.

### Payments and pickup

- Cash and GCash are the supported payment methods. An order must receive an initial payment of at least PHP 0.01; that payment cannot exceed the order total. A balance may remain after order creation.
- Employees record the remaining balance as one final payment. The application does not accept partial balance payments through that action. Paying the remaining balance while the order is Ready for Pickup also completes the order.
- When an order moves to **Ready for Pickup**, the shop records the ready time and sends an email and SMS notification when the customer's contact details and integrations are available. Payment receipts are also emailed when possible; a delivery failure does not undo a recorded order or payment.
- The first 48 hours after an order becomes Ready for Pickup have no storage fee. After that, storage accrues at PHP 20 per day. The hourly `orders:accrue-storage-fees` schedule must run for fees to be applied automatically. Accrued fees increase the order total and outstanding balance.

### Records and reports

- Customers and catalog items are soft deleted so existing order records retain their references and history. An employee with order records cannot be deleted.
- Sales reports group orders by their order date and include all order statuses. Payments collected are grouped separately by payment date and broken down by Cash and GCash.

## Project documentation

- `AGENTS.md` contains the repository's Laravel development and contribution instructions.
- This README covers local setup, demo data, business rules, verification commands, deployment notes, and integrations.

## Requirements

- PHP 8.3 or newer (the project requires `^8.3`) with the extensions required by Laravel and the selected database driver
- Composer 2
- Node.js 22 and npm
- MySQL/MariaDB or PostgreSQL
- `pdo_sqlite` to run the automated test suite

## Local setup

1. Install PHP dependencies and create the local environment file:

   ```powershell
   composer install
   Copy-Item .env.example .env
   php artisan key:generate
   ```

2. Create a local database and set `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` in `.env`. Keep `APP_ENV=local`, `APP_DEBUG=true`, and the configured `APP_TIMEZONE` for local development.

3. Apply the schema and install front-end dependencies:

   ```powershell
   php artisan migrate
   npm ci
   npm run build
   php artisan storage:link
   ```

4. Start the application:

   ```powershell
   php artisan serve
   ```

## Demo data

Demo users and sample orders are enabled by default outside production. Set `SEED_DEMO_DATA=false` in `.env` to seed only the service catalog. Production always skips demo users and sample records, even if `SEED_DEMO_DATA=true`. Run:

```powershell
php artisan db:seed
```

The seeder deliberately skips demo users and sample records whenever `APP_ENV=production`. Demo credentials are fixed for local demonstration only; never use them on a public deployment. The service catalog can be seeded independently with `php artisan db:seed --class=ServiceSeeder`.

## Tests and checks

The test configuration uses an in-memory SQLite database. Enable PHP's `pdo_sqlite` extension before running:

```powershell
php artisan test --compact
vendor/bin/pint --dirty --format agent
composer audit --locked
```

## Render deployment

The repository includes a Docker-based Render web service definition in `render.yaml`. Configure the PostgreSQL connection values and a secret `APP_KEY` in Render. Keep `APP_DEBUG=false` in production. The container runs migrations at startup; take a database backup before deploying schema changes.

Two production capabilities still need an explicit Render infrastructure decision:

- The storage-fee command is scheduled hourly in Laravel, but `render.yaml` does not define a Render Cron Job. Fees will not accrue automatically until a scheduler is configured.
- Profile pictures use Laravel's local public disk. Render's service filesystem is ephemeral unless persistent storage is configured, so uploaded pictures may be lost on a restart or redeploy.

## Integrations

- Email uses the configured Laravel mailer. Configure production mail credentials before relying on employee invitations, password reset codes, or payment receipts.
- When an order is marked ready for pickup, the customer receives an email if their customer record has an email address. Configure the Laravel `MAIL_*` settings to deliver these notifications.
