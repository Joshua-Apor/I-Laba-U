# I Laba U Laundry Shop Management System

A Laravel web application for I Laba U Laundry Shop. It supports employee-managed laundry orders, customer and payment records, order tracking, customer accounts, washer availability estimates, manager administration, and sales reports.

## System overview

### Employee workspace

- Create Drop Off and Self Service orders for new or existing customers.
- Add products, extra services, special requests, and initial payments.
- Search customer and order records, update order statuses, and collect final balances.
- Import customer records from CSV.
- View customer profile pictures in customer lists and order views.

### Manager workspace

- Review customer records, orders, and payments.
- Add and remove non-primary products and services and configure their prices.
- Create employee accounts and revoke or restore employee access.
- Review and export daily, weekly, monthly, or custom-range sales reports.
- View customer profile pictures in customer and order records.

### Customer portal

- Customers can sign up, sign in with email or mobile number, and reset a forgotten password using an email verification code.
- Customers can update their contact details, change their password, and upload, crop, or remove a profile picture.
- Customers can view their own orders, filter by Processing, Ready for Pickup, and Completed, and open an order for details.
- Customers can check estimated washer availability for a visit date, drop-off time, and desired pickup time.
- Orders are created by shop employees. Customers cannot place, book, or cancel orders online.

## Business rules

### Accounts and roles

- Staff sign in as an employee or manager using a username or email address. Customers sign in using their email address or mobile number.
- Customer mobile numbers use the Philippine `09XXXXXXXXX` format.
- Customer registration against an existing shop record requires the email, name, and mobile number to match that record.
- Customer accounts created by staff or CSV import receive an initial password formed from the customer's name with whitespace removed, followed by `123`. Customers are prompted to change this password in their profile.
- Employee and manager profile pictures and customer profile pictures accept JPG, PNG, or WebP files up to 2 MB and use the public storage disk.
- Managers can disable employee accounts. Disabling an account ends the employee's active sessions.

### Orders and pricing

- Orders are Drop Off or Self Service and must include exactly one primary service for the selected order type. Any extra product or service must be available for that order type.
- Drop Off orders require a weight from 0.1 kg through 10 kg. The seeded price is PHP 175 for up to 5 kg. For each whole kilogram above 5 kg, the configured Drop Off base price is added. The manager can change the configured base price.
- Self Service orders require at least one load. The primary service price is multiplied by the load count. Additional selected items use their configured price and quantity.
- A special request can add a fee up to PHP 9,999. The total includes service and product fees plus the special-request fee.
- A new order starts as **Processing**. The normal status path is **Processing → Ready for Pickup → Completed**.
- An order can be completed only when its balance is zero. The employee final-payment action collects the full remaining balance in one payment.
- Customers cannot cancel orders. Older records with a Cancelled status may remain visible in staff history and reports.
- When an order becomes Completed, its pickup date is recorded.

### Washer availability

- The shop has 8 washing machines and is open from 7:00 AM to 7:00 PM. The last Drop Off time is 6:00 PM.
- The availability estimate assumes one load of up to 10 kg takes about one hour.
- The estimate uses the current Processing workload to estimate free washers and ready time. Loads that cannot finish before closing are carried to the next opening at 7:00 AM.
- Availability is an estimate, not an online booking or reservation. Walk-ins can change the workload before a planned visit.

### Payments, notifications, and storage

- Cash and GCash are supported payment methods. An initial payment must be at least PHP 0.01 and cannot exceed the order total. An order may have a remaining balance.
- When an order moves to Ready for Pickup, the system records the ready time and attempts email and SMS notifications when customer contact details and integrations are available.
- Payment receipts are emailed when possible. A failed notification does not undo a recorded order or payment.
- Storage is free for the first 48 hours after an order becomes Ready for Pickup. After that, PHP 20 per day accrues while the scheduled fee command is running. Fees increase the order total and balance.

### Records and reports

- Customer and catalog records are soft deleted so existing order history and references remain available. Employees with order records cannot be deleted.
- Sales totals and order status summaries use the order date. Payments collected are reported by payment date and broken down by Cash and GCash.
- Customer order history is scoped to the signed-in customer.

## Requirements

- PHP 8.4.1 or newer with Laravel-required extensions and the selected database driver
- Composer 2
- Node.js 24 and npm
- MySQL/MariaDB or PostgreSQL for the application database
- PHP `pdo_sqlite` for the automated test suite

## Local setup

The included `.env.example` is configured for a local MySQL database named `i_laba_u`. Create the database first, or change the database settings in `.env` to match your setup.

1. Install PHP dependencies and prepare the environment:

   ```powershell
   composer install
   Copy-Item .env.example .env
   php artisan key:generate
   ```

2. Check the database settings in `.env`. The default local timezone is `Asia/Singapore`.

3. Apply database migrations, install JavaScript dependencies, build assets, and link public storage:

   ```powershell
   php artisan migrate
   npm ci
   npm run build
   php artisan storage:link
   ```

4. Start Laravel and Vite for local development:

   ```powershell
   composer run dev
   ```

   Alternatively, run `php artisan serve` and `npm run dev` in separate terminals.

## Demo data

Outside production, demo data is enabled by default. Set `SEED_DEMO_DATA=false` in `.env` to seed only the service catalog. Production never seeds demo users or sample orders.

Run the database seeder with:

```powershell
php artisan db:seed
```

The development seeder creates or updates a demo manager, employee, 17 named customers, and 30 Drop Off orders. The sample orders include Processing, Ready for Pickup, and Completed statuses.

| Role | Sign-in | Local demo password |
| --- | --- | --- |
| Manager | `manager` | `manager123` |
| Employee | `employee` | `employee123` |
| Customer | `customer01@example.com` or `09123450001` | `12345678` |

The demo manager and employee are prompted to change their passwords. All seeded customers use the listed local demo password. These credentials are for local demonstration only; never use them on a public deployment.

To create only the catalog entries, run:

```powershell
php artisan db:seed --class=ServiceSeeder
```

## Tests and code checks

Tests use an in-memory SQLite database. Enable the PHP `pdo_sqlite` extension before running:

```powershell
php artisan test --compact
```

Other project checks:

```powershell
vendor/bin/pint --dirty --format agent
npm run build
composer audit --locked
```

GitHub Actions builds the frontend and runs the tests with PHP 8.4 and SQLite.

## Docker Compose

The repository includes a `Dockerfile` and `docker-compose.yml` for an Apache/PHP application container and MySQL 8 database. It maps the application to `http://localhost:8000` and persists MySQL data in a named volume.

Set a strong `APP_KEY` in the Compose `.env` file before starting. Optional `DOCKER_DB_DATABASE`, `DOCKER_DB_USERNAME`, and `DOCKER_DB_PASSWORD` values override local database defaults. Start the stack with:

```powershell
docker compose up --build
```

The Compose app starts in production mode and runs migrations. It does not seed demo data. For a production manager account, add `INITIAL_MANAGER_NAME`, `INITIAL_MANAGER_USERNAME`, `INITIAL_MANAGER_EMAIL`, and an `INITIAL_MANAGER_PASSWORD` of at least 12 characters to the app service's environment in `docker-compose.yml`, then create the account with:

```powershell
docker compose exec app php artisan db:seed --force
```

This creates the initial manager only when no user account exists.

## Render deployment

The repository includes a root-level `render.yaml` Blueprint for the Render deployment. It defines the `I-Laba-U` web service as a Docker service built from `Dockerfile`. The current Blueprint export does not define the PostgreSQL database; the existing `i-laba-u` database remains managed separately in Render.

To manage the deployment with this Blueprint, commit and push `render.yaml`, then connect the repository from Render's **New > Blueprint** flow. Associate the Blueprint with the existing web service when prompted instead of creating a duplicate. If you want the Blueprint to manage PostgreSQL too, export both the web service and database from Render and update `render.yaml` accordingly.

Environment variables marked `sync: false` are intentionally not stored in Git. Keep their values in the Render Dashboard. The web service needs the production `APP_KEY`, `APP_URL`, `APP_ENV`, `APP_DEBUG`, `DB_CONNECTION`, and `DB_URL` values, along with any mail or TextBee settings you use. For this PostgreSQL deployment, set `DB_CONNECTION=pgsql` and `DB_URL` to the database connection string.

The Docker image runs database migrations and the database seeder when the container starts. Render's free web service uses local container storage, so uploaded profile pictures may not persist across replacements or redeploys; configure persistent or external file storage before relying on uploads in production.

## Scheduled tasks and integrations

### Storage fee scheduler

Laravel schedules `orders:accrue-storage-fees` hourly. In local development, run the scheduler in a separate terminal:

```powershell
php artisan schedule:work
```

In production, configure a scheduler to run `php artisan schedule:run` every minute. Without a running scheduler, storage fees will not be applied automatically.

### Email and SMS

- Email uses Laravel's configured mailer. Configure `MAIL_*` variables before relying on password reset codes, employee welcome emails, ready-for-pickup notices, and payment receipts.
- SMS notifications use TextBee. Configure `TEXTBEE_API_KEY`, `TEXTBEE_BASE_URL`, and, when needed, `TEXTBEE_DEVICE_ID`.

### Profile picture storage

Profile pictures use Laravel's public disk and require `php artisan storage:link` for browser access. The Docker Compose configuration uses the container's local filesystem; add persistent/shared storage before relying on uploaded pictures across container replacement or redeployment.

## Project files

- `app/` — Laravel controllers, models, services, requests, and console commands
- `database/migrations/` — database schema and migrations
- `database/seeders/` — service catalog and local demo data
- `resources/views/` — staff, manager, customer, and shared Blade views
- `resources/js/app.js` and `resources/css/app.css` — frontend behavior and styling
- `tests/` — Pest feature tests
- `Documents/I Laba U User Manual.md` — end-user instructions
- `AGENTS.md` — repository contribution and Laravel development guidance
