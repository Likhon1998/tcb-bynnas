# TCB Development Progress

Last verified: full suite **70 passed** (`php artisan test`), including `FinalSystemWorkflowTest`.

Status key:

- **Complete (tested)** — functionality implemented and covered by automated tests
- **Partial** — usable core path exists; UI/edge cases may still expand
- **Pending** — not shipped as a finished business module

---

## Module status

| Module | Status | Notes |
|--------|--------|-------|
| Authentication | Complete (tested) | Login/logout, inactive account block, login activity log |
| Soft mint UI shell | Complete (tested) | Sidebar permission filtering, layout, components |
| Database / seeders | Complete (tested) | Migrations + RolePermission + demo data |
| Locations | Complete (tested) | CRUD, soft delete patterns, independent sites |
| Products / categories / units | Complete (tested) | Catalog; creating products does not create stock |
| Location pricing + history | Complete (tested) | Per-location prices; sales keep snapshotted unit prices |
| Drivers & vehicles | Complete (tested) | Fleet hub + shipment links |
| Shipments | Complete (tested) | Draft ≠ stock; confirm posts once; duplicate confirm blocked |
| Inventory | Complete (tested) | On-hand + ledger formula; opening/adjustments; location isolation |
| Workers & attendance | Complete (tested) | Multi-worker daily entry, reports, labour cost |
| Sales & distribution | Complete (tested) | Revenue vs distribution; cancel restores; edit reverse/repost |
| Dashboard | Complete (tested) | Live KPI cards, location cards, Chart.js from DB |
| Daily business summary | Complete (tested) | Date picker + print/PDF/Excel |
| Reports (9 types) | Complete (tested) | Filters, charts, print/PDF/Excel |
| Stock transfers | Complete (tested) | Create (source out) + receive (destination in); activity logged |
| Stock adjustments UI | Complete (tested) | Via Inventory opening/adjustment screens; nav shortcut |
| Users & roles | Complete (tested) | CRUD, role assignment, location assignment, activate/deactivate |
| Settings / permissions | Complete (tested) | General settings + configurable role permission matrix |
| Activity logs | Complete (tested) | List/detail with module, reference, old/new values |
| User management SSO / 2FA | Pending | Not required for current stage |
| Dedicated mobile apps | Pending | Web responsive only |

---

## Security & permissions (final stage)

Implemented and tested:

- Roles: Super Admin/Owner, Location Manager, Data Entry Operator, Sales Operator
- Permission middleware on route groups
- Policies: Sale, Shipment, StockTransfer
- Location scoping for non–super-admin users (backend enforced)
- Activity logging for: login, shipment create/confirm, sale create/cancel, product updates, price changes, attendance created, stock adjusted / inventory updated, transfer created/received
- Historical transaction deletion prevented (`PreventsDeletion`)
- Duplicate posting guards on shipments/sales/transfers

---

## Final workflow checklist (automated)

Covered by `tests/Feature/FinalSystemWorkflowTest.php`:

1. Create five locations  
2. Create products  
3. Add shipment to Location 1  
4. Confirm shipment  
5. Verify Location 1 inventory increases  
6. Verify other locations unchanged  
7. Different prices at two locations  
8. Record workers for a date  
9. Record sale in Location 1  
10. Verify only Location 1 stock decreases  
11. Cancel sale and verify stock restoration  
12. Distribution with no sales revenue  
13. Daily summary  
14. Monthly reports  
15. PDF and Excel exports  
16. Role and location restrictions  
17. Duplicate shipment confirmation blocked  
18. Insufficient stock validation  

---

## Pending / known limitations

- **PDF export** uses browser print (“Save as PDF”), not a server-side PDF package — intentional for current stack.
- **Excel export** is UTF-8 CSV (Excel-compatible), not XLSX.
- **Profit reporting** intentionally omitted until cost data is complete and trusted.
- **Stock adjustments** dedicated ComingSoon route redirects to inventory adjustment create; full “adjustments list” screen can still be expanded.
- Some FormRequests outside sales/shipments still use `authorize(): true` but are gated by route `permission:` middleware.
- Not every controller applies `LocationAccess` filters yet (sales/shipments/transfers/activity logs/workers on shipment forms do); remaining list screens should keep adopting the same helper.

---

## How to run

```bash
composer install
cp .env.example .env   # if needed
php artisan key:generate
php artisan migrate --seed
npm install && npm run build
php artisan serve
php artisan test
```

Default owner login after seed: `admin@tcb.com` / `12345678`.
