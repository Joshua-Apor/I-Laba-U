# I Laba U Laundry System Kanban Board

This board tracks the system's customer-facing work and features already implemented in the application.

## To do

- [ ] Complete the customer portal. Replace the signed-in placeholder with order tracking and a customer-only order history showing order status, order details, and outstanding balance.
- [ ] Add a customer profile page so customers can review and update their account details.

## In progress

- [] Nothing for now...

## Done

### Customer experience

- [x] Public landing page with shop information and active service listings.
- [x] Customer account sign-up, including matching an existing customer record by name and mobile number.
- [x] Customer sign-in and sign-out, with rate-limited sign-up and sign-in attempts.
- [x] Customer portal route and authenticated session. The portal currently displays a temporary placeholder.

### Orders and payments

- [x] Employee order creation for Drop Off and Self Service laundry, with customer selection, service and product quantities, special requests, and initial payment.
- [x] Order status workflow from Processing to Ready for Pickup to Completed, with full payment required for completion.
- [x] Cash and GCash payment records, payment references, claim receipts, and email payment receipts when configured.
- [x] Final balance payment recording, including automatic completion when a Ready for Pickup order is fully paid.
- [x] Ready for Pickup email and SMS notifications when contact details and integrations are configured.
- [x] Storage fee accrual at PHP 20 per day after the first 48 hours, through an hourly scheduled command.
- [x] Active and history order views, search, filters, pagination, and order detail views.

### Staff and management

- [x] Separate manager and employee access, with account activation controls and forced password change support.
- [x] Manager employee account creation, welcome email, access revocation and restoration, and deletion checks for employees with order records.
- [x] Manager service catalog management, including soft deletion of non-primary catalog items.
- [x] Customer record search, sorting, activity filters, import, editing, soft deletion, and staff-facing order history.
- [x] Dashboard metrics and manager sales reports with date ranges, payment breakdowns, and report export.
- [x] Staff password reset flows, plus staff profile and password management.

### Operations

- [x] Service catalog seeding and development demo data, with demo users and records disabled in production.
- [x] Laravel application setup, database migrations, frontend build instructions, test and formatting commands, and Render deployment configuration documented in `README.md`.
- [x] Email, SMS, storage scheduling, production environment, and ephemeral profile-picture storage requirements documented in `README.md`.
