# Space Property Management CRM

A property management and real-estate CRM for Space Property Management. It includes an admin panel and a public property website. The software is free, open source and self-hosted, with no subscriptions and no vendor lock-in.

## What it does

| Area | Features |
|---|---|
| **Properties** | Auto IDs (PRP-00001). Land, flat, house or commercial. Sale or rent. Size in Katha, SqFt, Decimal or Bigha. Price, owner details, road width, facing, floor/flat, photos, videos and private documents, commission. Status (Available, On Hold, Sold, Rented). Active/inactive switch that also controls whether the property shows on the website. Archive to the recycle bin. |
| **Client requirements** | Manual entry of requirements that clients send by WhatsApp, phone or Facebook: budget, location, size and the next follow-up date. Duplicate clients are linked automatically. Matching properties are listed and can be sent to the client on WhatsApp in one click. |
| **Clients** | Buyer, seller, landlord or tenant. Budget, preferences, assigned sales executive, purchase history, and duplicate detection by mobile/WhatsApp number. |
| **Inquiries** | Records which client asked about which property, when, through which source, and who received it. Shows the total number of inquiries per property. |
| **Leads** | Pipeline: New → Contacted → Interested → Follow-up → Site Visit → Negotiation → Booked → Sold / Lost. Can be viewed as a list or a Kanban board. |
| **Follow-ups** | Today, overdue and upcoming follow-ups, with call history and outcomes, next follow-up scheduling, and a reminder bell in the header. |
| **Site visits** | Client, property, date, staff member, status, feedback and next action. |
| **Bookings & sales** | Booking amount, payment history, printable money receipts, agreement information and final sale status. |
| **Commission & accounts** | Buyer, seller and staff commission, company income, dues, expenses and monthly income vs expense. |
| **Rentals** | Owner and tenant, rent, deposit, monthly rent collection, maintenance, agreement expiry and vacant/occupied status. |
| **Staff** | Seven roles, each staff member with their own login, a role permission matrix, activation/deactivation, performance reports and login history. |
| **Reports** | Daily, weekly, monthly, property inquiries, client-wise, staff, sales, commission, income/expense and property list. All reports can be printed or saved as PDF, or exported to Excel (CSV). |
| **Backup & recovery** | Encrypted automatic daily, weekly and monthly backups, one-click restore with an automatic safety backup taken first, off-site copy, restore test log and a recycle bin. |
| **Website** | Public property listing with search, filters and pagination, plus an inquiry form. Inquiries automatically create a client, inquiry, lead and follow-up. |
| **UI** | English and Bengali, mobile-friendly and installable like an app (PWA). All libraries are stored locally, so no CDN is needed. |

## Quick start (XAMPP on Windows)

See [docs/INSTALLATION.md](docs/INSTALLATION.md) for the full steps.

```
cd C:\xampp\htdocs\space-properties
C:\xampp\php\php.exe artisan migrate --seed
```

Open http://localhost/space-properties/admin and log in as **admin / Admin@123**. Change this password immediately.

## Documentation

- [docs/INSTALLATION.md](docs/INSTALLATION.md): installation on a new computer or server
- [docs/USER_GUIDE.md](docs/USER_GUIDE.md): daily use, for staff training
- [docs/BACKUP_AND_RECOVERY.md](docs/BACKUP_AND_RECOVERY.md): backups, restore and emergency recovery
- [docs/DEVELOPER_GUIDE.md](docs/DEVELOPER_GUIDE.md): code structure, for any future developer

## Ownership

Space Property Management owns the source code, database, backup files and encryption key. The software has no paid dependencies, and the developer needs no special access to run it. Do not activate any paid subscription or hosting service without the Admin's approval.

Built with Laravel 9 (PHP 8.1), MySQL/MariaDB, Bootstrap 5, jQuery, Select2, Bootstrap Datepicker, Chart.js and HTMLPurifier, which are open source (MIT / Apache / LGPL), and CKEditor 5, which is open source under the GPL. No paid service or subscription is used.
