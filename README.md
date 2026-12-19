# TCB Business Management System

Laravel-based inventory, sales and distribution system for **Trading Corporation of Bangladesh (TCB)** style multi-location operations.

Five locations operate independently. Stock, prices, sales, workers and reports are location-aware. The owner/super admin can see everything; managers and operators are restricted to assigned locations and permissions.

## Stack

- PHP 8.2+ / Laravel 12
- SQLite by default (configurable via `.env`)
- Blade + Vite + Tailwind CSS 4
- Chart.js for dashboard/report charts
- Lucide icons

## Roles

| Role | Scope |
|------|--------|
| **Super Admin / Owner** | All locations, all permissions, user & settings management |
| **Location Manager** | Assigned location — operations + reports (no users/settings/locations master) |
| **Data Entry Operator** | Assigned location — products, shipments, inventory, workers, fleet |
| **Sales Operator** | Assigned location — sales/distribution + inventory view + reports |

Permissions are configurable under **Settings** (role permission matrix). Super Admin permissions are locked.

## Permissions

- Manage Locations
- Manage Products (includes pricing)
- Manage Shipments
- Manage Inventory
- Manage Workers (includes attendance)
- Manage Sales
- View Reports (reports, daily summary, activity logs)
- Manage Users
- Manage Settings
- Manage Fleet / Stock Adjustments / Stock Transfers (supporting ops)

## Getting started

```bash
composer install
cp .env.example .env
php artisan key:generate
# Ensure DB_CONNECTION=sqlite and database/database.sqlite exists
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

Open `http://127.0.0.1:8000`.

### Demo accounts (after seeding)

| Email | Password | Role |
|-------|----------|------|
| `admin@eyasin.com` | `12345678` | Super Admin (all locations) |
| `manager.loc-central@tcb.local` | `12345678` | Location Manager (Central) |
| `dataentry.loc-central@tcb.local` | `12345678` | Data Entry Operator (Central) |
| `sales.loc-central@tcb.local` | `12345678` | Sales Operator (Central) |
| Other `manager.loc-*@tcb.local` | `12345678` | Managers per seeded location |

## Main modules (tested)

- Locations, Products, Pricing (per-location + history)
- Shipments (stock increases only on confirm)
- Inventory ledger / opening / adjustments / low stock
- Sales & Distribution (distribution is not revenue)
- Workers & Attendance
- Drivers & Vehicles
- Stock Transfers (create removes source stock; receive posts destination)
- Dashboard & charts (live DB aggregates)
- Daily Business Summary
- Reports (9 types) with period filters, print / PDF / Excel (CSV)
- Users, Settings (permission matrix), Activity Logs

## Security notes

- Route middleware: `auth`, `active`, `permission:*`
- Policies for sales, shipments, stock transfers
- Backend location access checks (`LocationAccess`)
- Inactive users cannot stay logged in
- Historical transactions use `PreventsDeletion`
- Duplicate inventory posting guarded (`inventory_posted_at`)
- Insufficient stock blocks outbound confirmations

## Testing

```bash
php artisan test
```

Includes module feature tests plus `FinalSystemWorkflowTest` covering the full business path: locations → products → shipment confirm → location isolation → pricing → attendance → sale → cancel restore → distribution → reports/exports → role restrictions → duplicate confirm → insufficient stock.

## Development progress

See [DEVELOPMENT_PROGRESS.md](DEVELOPMENT_PROGRESS.md) for module status, completed features, and known pending items.
