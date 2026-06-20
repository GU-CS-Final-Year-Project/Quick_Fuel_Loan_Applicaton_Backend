# F-Loan Management System

A comprehensive loan and fleet management system for motorcycle riders in Uganda, built with Laravel 11 and Livewire.

## Overview

F-Loan is a full-featured platform for managing rider loans, bike assignments, fuel station partnerships, and mobile money payments. It includes role-based access control, QR code fuel vouchers, and integration with ioTec Pay for MTN and Airtel mobile money transactions.

## Key Features

### 🏍️ Rider Management
- Complete rider profiles with photos, licenses, and documents
- Credit limit tracking and balance management
- Stage/location assignments
- Bike assignment tracking
- Guarantor linking

### 💰 Loan Management
- Multi-stage loan workflow: Pending → Approved → Disbursed → Fuelled → Active → Paid
- QR code generation for fuel station vouchers
- Automatic interest calculation
- Loan type templates with default rates
- Fuel station linking
- Mobile money disbursement via ioTec Pay

### 💳 Payment Processing
- Manual payment recording
- Mobile money collection (MTN & Airtel) via ioTec Pay
- Automatic loan balance updates
- Payment method tracking
- Transaction reference generation

### ⛽ Fuel Station Management
- Station profiles with GPS coordinates
- Primary contact assignment (manager-level users only)
- Commission rate tracking
- Fuel pricing management
- Station staff registration

### 🚗 Fleet Management
- Bike inventory with make/model/year/color
- Assignment tracking (active/returned/revoked)
- Maintenance status
- Assignment history

### 👥 User & Access Control
- **System Users** — admin and back-office staff profiles
- **Riders** — rider profiles with auth access
- **Station Staff** — fuel station employee profiles
- **User Access** — unified login management linking profiles to auth credentials
- **Roles & Permissions** — granular permission system with 35+ permissions across 6 categories

### 📊 Dashboard & Analytics
- Live ioTec Pay wallet balance
- Loan disbursement chart (bar chart, 30 days)
- Payment collection chart (line chart, 30 days)
- Key metrics: active loans, pending approvals, total disbursed/collected
- Recent loans and payments tables

### 🔍 Global Search
- Keyboard shortcut: `Ctrl+K` / `Cmd+K`
- Searches across riders, loans, fuel stations, and bikes
- Real-time results with type badges

### 🎨 UI/UX Features
- Dark mode support
- Responsive design (mobile + desktop)
- Custom confirm dialogs (no browser alerts)
- Invisible scrollbars
- Standardized search bars and form sections
- Flash messages for success/error feedback

## Tech Stack

- **Backend:** Laravel 11.48.0
- **Frontend:** Livewire 3 + Flux UI
- **Database:** MySQL
- **Auth:** Laravel Fortify with custom profile-based authentication
- **Payments:** ioTec Pay API (OAuth2)
- **Charts:** Chart.js 4.4.1
- **QR Codes:** endroid/qr-code 6.0

## Installation

### Prerequisites
- PHP 8.3+
- Composer
- Node.js & npm
- MySQL 8.0+

### Setup

1. **Clone the repository**
   ```bash
   git clone <repository-url>
   cd f-loan
   ```

2. **Install dependencies**
   ```bash
   composer install
   npm install
   ```

3. **Environment configuration**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Configure database** (`.env`)
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=f_loan
   DB_USERNAME=root
   DB_PASSWORD=
   ```

5. **Configure ioTec Pay** (`.env`)
   ```env
   PAYMENT_CLIENT_ID=your-client-id
   PAYMENT_CLIENT_SECRET=your-client-secret
   PAYMENT_WALLET_ID=your-wallet-id
   PAYMENT_WALLET_NAME="QFL"
   PAYMENT_CURRENCY=UGX
   ```

6. **Run migrations**
   ```bash
   php artisan migrate
   ```

7. **Seed initial data** (optional)
   ```bash
   php artisan db:seed
   ```

8. **Build assets**
   ```bash
   npm run build
   ```

9. **Start the server**
   ```bash
   php artisan serve
   ```

10. **Access the app**
    - URL: `http://127.0.0.1:8000`
    - Default login: `admin@example.com` / `password`

## Database Architecture

### Core Tables

**Authentication Layer**
- `users` — Auth credentials only (password, status, FK links)

**Profile Tables**
- `system_users` — Admin/back-office staff profiles
- `riders` — Rider profiles with financial data
- `station_staff` — Fuel station employee profiles

**Business Logic**
- `loans` — Loan records with QR tokens
- `payments` — Payment transactions
- `guarantors` — Guarantor profiles
- `bikes` — Vehicle inventory
- `bike_assignments` — Assignment history
- `fuel_stations` — Partner fuel stations
- `stages` — Rider location groups

**Configuration**
- `roles` — User roles
- `permissions` — System permissions
- `role_permissions` — Role-permission mapping
- `settings` — System-wide settings
- `loan_types` — Loan templates
- `fuel_types` — Fuel type catalog
- `payment_methods` — Payment method options

## ioTec Pay Integration

### Setup Callbacks

1. Log in to [pay.iotec.io](https://pay.iotec.io)
2. Navigate to your wallet → Settings → Callback URLs
3. Add:
   - **Collection callback:** `https://yourdomain.com/api/payments/callback/collection`
   - **Disbursement callback:** `https://yourdomain.com/api/payments/callback/disbursement`

### Features

- **Collections** — Receive payments from riders via MTN/Airtel mobile money
- **Disbursements** — Send loan funds directly to rider's phone
- **Network detection** — Auto-detects MTN vs Airtel from phone prefix
- **Status sync** — Manual sync button + automatic webhook updates
- **Wallet balance** — Live balance displayed on dashboard

### Test Phone Numbers (Sandbox)

| Number | Status | Description |
|---|---|---|
| 0111777771 | Success | Transaction succeeds |
| 0111777991 | Failed | Transaction fails |
| 0111777781 | Pending | Transaction stays pending |

## Permissions System

### Permission Categories

- **General** — Dashboard access
- **Management** — Riders, Loans, Payments, Bikes, Stages, Fuel Stations, Guarantors
- **Administration** — System Users, User Access, Roles & Permissions
- **Configuration** — Fuel Types, Loan Types, Payment Methods, System Settings
- **Support** — Support Messages

### Default Roles

- **Administrator** — Full access to all features
- **Rider** — Limited access (typically mobile app only)
- **Fuel station Attendant** — Station-specific access

Manage permissions via **Roles & Permissions** page → click "Permissions" on any role card.

## System Settings

Configure global defaults via **Configuration → System Settings**:

| Setting | Effect |
|---|---|
| `app_currency` | Currency displayed across the app (default: UGX) |
| `default_interest_rate` | Pre-fills interest rate on new loans |
| `default_credit_limit` | Pre-fills credit limit on new riders |
| `max_active_loans` | Enforces maximum active loans per rider |
| `loan_due_days` | Auto-calculates due date (default: 30 days) |
| `commission_rate` | Default commission for new fuel stations |

## Development

### Running locally
```bash
php artisan serve
npm run dev  # For hot reload during development
```

### Building for production
```bash
npm run build
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### Running tests
```bash
php artisan test
```

## Key Workflows

### Creating a Loan

1. **Riders** → Add Rider (with guarantor if needed)
2. **Loans** → New Loan Request
3. Admin approves → **Approve** button
4. Admin disburses → **Disburse** button (generates QR + sends mobile money)
5. Fuel station scans QR → Rider gets fuel
6. Loan becomes **Active**
7. **Payments** → Record payment or collect via mobile money

### Granting System Access

1. **System Users** → Register a new system user (profile only, no password)
2. **User Access** → Grant Access
3. Select profile source (System User / Rider / Station Staff)
4. Choose the person
5. Set password → Login credentials created

### Managing Permissions

1. **Roles & Permissions** → Click **Permissions** on a role card
2. Check/uncheck permissions by category
3. Use **Toggle All** for quick setup
4. Save → Changes take effect immediately

## API Endpoints

### ioTec Pay Callbacks (Webhooks)
- `POST /api/payments/callback/collection` — Payment received
- `POST /api/payments/callback/disbursement` — Funds sent

### Internal APIs
- `GET /search?q={query}` — Global search
- `POST /payments/sync-pending` — Sync pending payment statuses
- `GET /loan-qr/{loan}/image` — QR code image
- `GET /loan-qr/scan/{token}` — QR scan confirmation page

## Security

- **CSRF protection** on all forms (except ioTec callbacks)
- **Role-based access control** with middleware
- **Password hashing** via bcrypt
- **Two-factor authentication** support (Fortify)
- **Soft deletes** on critical tables
- **Permission caching** for performance

## Troubleshooting

### Login not working
- Verify email exists in `system_users`, `riders`, or `station_staff` tables
- Check `users` table has a record with matching FK (`system_user_id`, `rider_id`, or `station_staff_id`)
- Verify password was set via User Access page
- Check `users.status` is `active`

### Mobile money not working
- Verify `.env` has correct ioTec credentials
- Check callback URLs are configured in ioTec Pay portal
- Run `php artisan config:clear` after changing `.env`
- Check logs: `storage/logs/laravel.log`

### Permissions not applying
- Run `php artisan cache:clear`
- Verify role has permissions assigned via Roles & Permissions page
- Check user has a role assigned

## License

Proprietary. All rights reserved.

## Support

For issues or questions, contact the development team.
