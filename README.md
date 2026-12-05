# Apex Atelier — Commercial Order & Production Management System

A Laravel 12 web application for **Apex Custom Furniture**, a workshop that builds bespoke commercial furniture (boardroom tables, reception desks, acoustic panels, credenzas) for corporate clients.

The system replaces spreadsheets and email threads with one shared workspace:

- Sales managers take orders and can't overbook the workshop.
- Designers and craftsmen work from the latest blueprint.
- Accountants invoice and record payments against real contract values.
- Clients follow their order through a self-service portal.
- Management sees the whole business on one dashboard.

![Landing page](docs/screenshots/01-landing.png)

---

## Contents

1. [Requirements coverage](#1-requirements-coverage)
2. [Screenshots by role](#2-screenshots-by-role)
3. [Business rules](#3-business-rules)
4. [Architecture](#4-architecture)
5. [Data model](#5-data-model)
6. [Installation](#6-installation)
7. [Demo accounts](#7-demo-accounts)
8. [Testing](#8-testing)
9. [Security and access control](#9-security-and-access-control)
10. [Design system](#10-design-system)
11. [Project structure](#11-project-structure)
12. [Troubleshooting](#12-troubleshooting)

---

## 1. Requirements coverage

| Requirement in the scenario | Where it lives |
|---|---|
| **Admin** manages client records, product lines/categories and employee profiles (sales managers, designers, craftsmen, accountants) | *Clients & staff* — `DirectoryController`, `ClientController`, `ProductLineController`, `StaffController` |
| **Admin** allocates production schedules | *Production schedule* — `ScheduleController` + `CapacityPlanner` |
| **Sales managers** create, update and track orders **without exceeding workshop capacity** | *Sales & intake* — `OrderController`, with a *Verify capacity & stock* step before saving |
| **Designers & craftsmen** log in, view assigned orders, blueprints and specs | *Workshop & specs* — `WorkshopController`, `RevisionController` (blueprint uploads/versions) |
| They update stages: **Design Approved → In Production → Quality Check → Ready for Delivery** | `OrderWorkflow` service; who may move an order to which stage is enforced per role |
| **Accountants** generate invoices and record payments | *Invoices & payments* — `InvoiceController`, `PaymentController`, PDF invoices and receipts |
| **Client portal**: order status, past invoices, payment receipts, design spec downloads | `/portal` — `PortalController`, `DocumentController` (PDF spec sheet, invoice, receipt) |
| **Management dashboard**: daily sales, craftsman workload, pending invoices, monthly revenue | *Executive overview* — `DashboardController` |

---

## 2. Screenshots by role

All screenshots were taken from the running application with the seeded demo data. They are stored in [`docs/screenshots/`](docs/screenshots/).

### 2.1 Authentication

Staff and clients use the same sign-in page; the tab only changes the wording. After sign-in, each user is sent to the right workspace for their role. New corporate clients can register themselves for portal access.

To help testers, a **Test accounts** list sits under the sign-in form. It shows every demo user with their role. Clicking one fills in the email and password, and the tester then presses *Sign in*. The list appears only when `DEMO_LOGINS=true`, which is the default when `APP_ENV=local`, so a live site never shows logins.

| Sign in (with test accounts) | Client registration |
|---|---|
| ![Sign in](docs/screenshots/02-sign-in.png) | ![Register](docs/screenshots/03-register.png) |

### 2.2 Management — executive overview

The dashboard shows:

- today's sales and month-to-date revenue, compared with the same days of last month;
- pending invoices with their outstanding total;
- a six-month revenue chart;
- workload per craftsman and bay utilisation for the current work week;
- the latest orders.

*Visible to admin, sales managers and accountants.*

![Executive dashboard](docs/screenshots/04-executive-dashboard.png)

### 2.3 Sales managers — order intake and tracking

The order register can be searched and filtered by stage. Each row shows the client, product line, stage, due date and contract value.

![Orders list](docs/screenshots/05-orders-list.png)

**Order intake.** Before saving, a sales manager presses **Verify capacity & stock**. The system then checks:

1. **Workshop capacity:** whether the chosen bay has enough free hours in the requested window.
2. **Material stock:** whether each requested material has enough free stock, meaning stock on hand minus what other active orders have reserved.

The order is saved only if both checks pass. A refused save is not stored, and the banner lists every check that failed.

| All checks pass | Capacity / stock exceeded — order blocked |
|---|---|
| ![Intake verified](docs/screenshots/06a-order-intake-verified.png) | ![Intake blocked](docs/screenshots/06b-order-intake-blocked.png) |

**Order detail.** This page shows:

- the stage tracker, with stage controls when the user's role allows a move;
- the client specification and the blueprint revisions;
- the stage history, recording who moved the order, when, and with what note;
- the team and bay allocation;
- the reserved materials;
- the billing summary.

![Order detail](docs/screenshots/07-order-detail.png)

### 2.4 Admin — production schedule

This is a weekly view of every workshop bay, showing each bay's load as a percentage of its capacity. Bays above 90% are flagged as **tight**. The admin assigns or reallocates an order's bay, craftsman and date window. Allocations that would push a bay above 100% are refused.

![Production schedule](docs/screenshots/08-production-schedule.png)

### 2.5 Designers and craftsmen — workshop and specs

Designers and craftsmen see only the orders assigned to them. From this page they can:

- open the latest blueprint, a CAD-style drawing with a title block and revision number;
- read the specification and the materials list;
- move the order to the next stage they are allowed to set.

Designers upload new blueprint revisions (PDF, PNG, JPG, WebP, SVG, DWG or DXF, up to 20 MB), with dimensions, joinery/finish and hardware notes. When a design is approved, the latest revision is stamped with the approver and date.

![Workshop blueprints](docs/screenshots/09-workshop-blueprints.png)

The designer's own queue lists the orders that are still waiting on a design:

![Designer queue](docs/screenshots/09b-designer-awaiting-design.png)

### 2.6 Inventory and stock

The materials catalogue shows stock on hand, the amount reserved by active orders, and the free amount. Each material is labelled **In Stock**, **Low Stock** (at or below its reorder level) or **Stockout Alert** (nothing on hand, or reservations exceed stock). Reserved materials are consumed automatically when an order goes into production.

![Inventory](docs/screenshots/10-inventory.png)

### 2.7 Accountants — invoices and payments

The invoice ledger shows:

- KPIs: amount collected this month, deposits held on active orders, and the total outstanding;
- a paginated invoice list, filterable by status (Paid, Balance Due, Overdue, Awaiting Payment);
- a quick payment form.

Invoices can be deposit, progress or final invoices. An order's invoices can never add up to more than its contract value. A payment can never be larger than the invoice's remaining balance. Each payment gets a numbered receipt.

![Invoices and payments](docs/screenshots/11-invoices-payments.png)

### 2.8 Admin — clients, product lines and staff

A single directory holds client organisations, product lines/categories and employee profiles. Each employee has a role, job title, phone number and an active/inactive status.

![Directory](docs/screenshots/12-clients-product-lines-staff.png)

### 2.9 Client portal

Clients only ever see their own organisation's data. The portal shows:

- live progress for each active order;
- a preview of the approved blueprint;
- a one-click **Download design specs** PDF;
- a payment summary;
- invoice history with PDF downloads;
- payment receipts.

| Portal home | Order detail |
|---|---|
| ![Client portal](docs/screenshots/13-client-portal.png) | ![Client order](docs/screenshots/14-client-order-detail.png) |

The portal is fully responsive:

<img src="docs/screenshots/15-client-portal-mobile.png" alt="Client portal on mobile" width="320">

### 2.10 Generated documents (PDF)

The spec sheet, invoices and receipts are rendered server-side with DomPDF.

<img src="docs/screenshots/16-spec-sheet-pdf.png" alt="Spec sheet PDF" width="480">

---

## 3. Business rules

### 3.1 Workshop capacity (`app/Services/CapacityPlanner.php`)

- Each **workshop bay** has `daily_capacity_hours` for every working day (Monday–Friday).
- Orders that are Ready for Delivery or Delivered no longer take up bay hours.
- A production schedule's estimated hours are spread across the working days in its window. When we ask how loaded a bay is in a given week, only the hours that fall inside that week are counted.
- **Utilisation = scheduled hours ÷ capacity hours.** A bay above 90% is shown as *tight*. Any allocation that would take a bay above **100%** is refused, both at order intake and when the admin reallocates.
- On a weekend, the "current work week" rolls forward to the next Monday.

### 3.2 Material reservation (`app/Services/MaterialChecker.php`)

- **Free stock = on hand − reserved.** "Reserved" is the total of the unconsumed material lines on *active* orders (every stage before Delivered).
- **Shortfall = max(0, requested − max(0, free)).** If any requested material has a shortfall, the order is blocked.
- When an order is edited, its own reservations are excluded from the check, so an order is never blocked by its own materials. The same applies to capacity when an order is rescheduled.
- When an order moves to **In Production**, its material lines are marked consumed and deducted from stock on hand.

### 3.3 Production workflow (`app/Services/OrderWorkflow.php`)

```
Design Pending → Design Approved → In Production → Quality Check → Ready for Delivery → Delivered
```

| Role | Allowed moves |
|---|---|
| **Designer** (assigned to the order) | Design Pending → **Design Approved**; can re-open the design (→ Design Pending) from Design Approved or In Production |
| **Craftsman** (assigned to the order) | Design Approved → **In Production** → **Quality Check** → **Ready for Delivery**; can send a failed QC back to In Production |
| **Sales manager** | Ready for Delivery → **Delivered** |
| **Admin** | Any stage (override) |

Side effects:

- No order can pass Design Approved unless at least one blueprint revision has been uploaded.
- Approving the design stamps the latest revision with the approver.
- Moving to **In Production** consumes the reserved materials and deducts them from stock on hand.
- Moving to **Delivered** records the delivery date.

Every move is written to `stage_updates` with the user and an optional note. This history appears on the order page.

### 3.4 Billing (`InvoiceController`, `PaymentController`)

- References are generated automatically:

  | Document | Format |
  |---|---|
  | Order | `APX-YYYY-NNN` |
  | Invoice | `INV-YYYY-NNN` |
  | Receipt | `RCPT-YYYY-NNNN` |

- The total of an order's invoices cannot exceed its **contract value**.
- A payment cannot exceed the invoice's **remaining balance**. The invoice row is locked (`lockForUpdate`) while a payment is recorded, so two accountants cannot overpay the same invoice at the same moment.
- Payment dates cannot be in the future.
- Invoice status is derived from the invoice's data, never stored:

  | Status | When |
  |---|---|
  | **Paid** | Fully paid |
  | **Balance Due** | Partly paid |
  | **Overdue** | Past its due date with a balance remaining |
  | **Awaiting Payment** | Nothing paid yet |

---

## 4. Architecture

| Layer | Technology |
|---|---|
| Framework | Laravel 12 (PHP ≥ 8.2) |
| Database | MySQL / MariaDB (development used XAMPP); SQLite in-memory for tests |
| Front end | Blade components, Tailwind CSS v4 (via `@tailwindcss/vite`), vanilla JS |
| Fonts and icons | Self-hosted via npm: `@fontsource` (Manrope, Instrument Sans, Red Hat Mono), Font Awesome Free. No CDN dependency. |
| PDFs | `barryvdh/laravel-dompdf` |
| Auth | Laravel session auth with a custom `role:` middleware and Gates |

**Key building blocks**

- **Enums** (`app/Enums`): `Role`, `OrderStage`, `InvoiceType`, `PaymentMethod`. These are typed values with a label and a colour for each case.
- **Services** (`app/Services`): `CapacityPlanner`, `MaterialChecker`, `OrderWorkflow`. They hold the business rules, so controllers stay thin and the rules can be unit-tested.
- **Middleware** `EnsureRole` (alias `role:`): route groups declare which roles may enter, for example `role:admin,accountant`.
- **Gates** (`AppServiceProvider`): `view-order`, `view-revision`, `view-invoice`, `view-payment` and `upload-revision` grant record-level access. Clients are limited to their own organisation, and designers and craftsmen to their own assignments.
- **BlueprintRenderer** (`app/Support`): generates CAD-style SVG blueprints for the demo data.

---

## 5. Data model

```
users ─────────────┐ (role: admin | sales_manager | designer | craftsman | accountant | client)
  │ client_id ─────┼──► clients
  │                │
orders ────────────┘
  ├─ client_id, product_line_id ──► product_lines
  ├─ sales_manager_id, designer_id, craftsman_id ──► users
  ├─ order_materials ──► materials            (reserved / consumed quantities)
  ├─ production_schedules ──► workshop_bays   (bay, start/end date, hours)
  ├─ design_revisions                         (blueprint files, approval)
  ├─ stage_updates                            (audit trail of stage moves)
  └─ invoices ──► payments                    (receipt numbers, method, date)
```

The migrations are in `database/migrations/2026_12_05_00000{1..4}_*`. The seeder in `database/seeders/DatabaseSeeder.php` creates:

- 9 staff, 5 client organisations and 3 client portal users;
- 4 product lines and 11 materials;
- 3 workshop bays;
- five months of delivered order history, plus 10 active orders across every stage;
- invoices and payments with realistic balances.

---

## 6. Installation

### Prerequisites

- PHP 8.2 or newer, with the `pdo_mysql`, `mbstring`, `gd` and `dom` extensions
- Composer 2
- Node.js 18 or newer, and npm
- MySQL or MariaDB (XAMPP, MAMP, Herd or a standalone server)

### Steps

```bash
# 1. Install PHP dependencies
composer install

# 2. Environment file and app key
cp .env.example .env
php artisan key:generate

# 3. Create the database (the name must match DB_DATABASE in .env, default apex_db)
mysql -u root -e "CREATE DATABASE apex_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
#    (or create it in phpMyAdmin)

# 4. Create the tables and load the demo data
php artisan migrate --seed

# 5. Build front-end assets
npm install --legacy-peer-deps
npm run build

# 6. Run the app
php artisan serve            # → http://127.0.0.1:8000
# or choose a port if 8000 is taken:
php artisan serve --port=8001
```

Edit `DB_USERNAME` and `DB_PASSWORD` in `.env` if your MySQL user is not `root` with an empty password.

For front-end development with hot reload, run `npm run dev` in a second terminal instead of `npm run build`.

To reset the demo data at any time:

```bash
php artisan migrate:fresh --seed
```

---

## 7. Demo accounts

Every account's password is **`password`**. The same list appears under the sign-in form, where clicking an account fills in the form (see [§2.1](#21-authentication)).

| Role | Name | Email | Lands on |
|---|---|---|---|
| Admin | David Vance (Operations Director) | `david@apexatelier.com` | Executive overview |
| Sales manager | Rafael Ortiz | `rafael@apexatelier.com` | Executive overview |
| Sales manager | Amara Diallo | `amara@apexatelier.com` | ″ |
| Designer | Clara Lindqvist | `clara@apexatelier.com` | Workshop & specs |
| Designer | Jonah Pierce | `jonah@apexatelier.com` | ″ |
| Craftsman (Bay A) | Samuel Okafor | `samuel@apexatelier.com` | Workshop & specs |
| Craftsman (Bay B) | Miguel Alvarez | `miguel@apexatelier.com` | ″ |
| Craftsman (Bay C) | Tia Chen | `tia@apexatelier.com` | ″ |
| Accountant | Hannah Brooks | `hannah@apexatelier.com` | Executive overview |
| Client — Meridian Legal Group | Elena Rostova | `elena@meridianlegal.com` | Client portal |
| Client — Horizon Health | Marcus Bennett | `marcus@horizonhealth.com` | Client portal |
| Client — Sterling Financial | Priya Nair | `priya@sterlingfinancial.com` | Client portal |

Accounts marked inactive cannot sign in.

---

## 8. Testing

The tests use an in-memory SQLite database, so they never touch your MySQL data.

```bash
php artisan test
```

```
Tests:    29 passed (156 assertions)
```

| Test file | What it covers |
|---|---|
| `CapacityPlannerTest` (5) | Weekends skipped, hours prorated by overlap, ready/delivered orders free capacity, over-capacity allocations refused, an order not counted against itself when rescheduled |
| `OrderIntakeTest` (7) | Order created with material reservation and schedule; refused on capacity or material shortfall; stock reserved by another order is not free; *verify* checks without saving; production must end before delivery date; only sales and admin can create orders |
| `WorkshopWorkflowTest` (5) | A blueprint is required before approval, production consumes materials, craftsman QC flow including send-back, staff blocked from unassigned orders, sales marks delivery |
| `BillingTest` (5) | Invoices capped at contract value, partial and full payments with receipts, overdue status, no future-dated payments and finance-only recording, invoice and receipt PDFs |
| `ClientPortalTest` (4) | Self-registration, no takeover of existing client records, clients see only their own data (403 otherwise), inactive staff cannot sign in |
| `LoginDemoAccountsTest` (2) | Test accounts appear under the sign-in form when enabled (inactive and non-demo users excluded, nothing on the home page) and are hidden when disabled |
| `DemoDataTest` (1) | Every role can open each of its screens on the seeded demo data |

---

## 9. Security and access control

- **Role-gated routes.** Every staff area sits behind `auth` plus `role:` middleware. Guests are redirected to `/login`, and signed-in users who visit guest pages go to `/dashboard`.
- **Record-level Gates.**
  - A client opening another organisation's order, invoice, receipt or spec sheet gets **403**.
  - Designers and craftsmen can open only the orders assigned to them.
- **Registration hardening.** Self-registration always creates a *new* client organisation. An email that already belongs to a client record is refused, so nobody can attach themselves to an existing company's data.
- **Uploaded blueprints** are stored on the private `local` disk (not under `public/`) and streamed through a controller that checks the Gate. SVGs are served with a restrictive `Content-Security-Policy` and `X-Content-Type-Options: nosniff`, so a malicious SVG cannot run scripts.
- **Consistency under concurrency.** Payments lock the invoice row inside a transaction. Validation on the server mirrors every check shown in the UI.
- Everything else uses Laravel's defaults: CSRF protection on all forms, hashed passwords, and session regeneration on login.

---

## 10. Design system

The UI follows the designs in [`designs/`](designs/). It uses a warm, workshop-inspired palette: walnut primary, sage secondary, and parchment surfaces. The design tokens are defined once in `resources/css/app.css` (`@theme`):

- **Colour roles:** `primary`, `secondary`, `surface-*`, `on-surface-*`, `error`, `warning` and the outline tokens, following the Material 3 naming used in the designs.
- **Type scale:** `headline-*`, `title-*`, `body-*`, `label-*` and `mono-*`.
  - Manrope for headlines.
  - Instrument Sans for body text.
  - Red Hat Mono for references, quantities and money, with tabular figures.
- **Components:** `.field`, `.btn-primary`, `.btn-secondary`, `.btn-ghost`, `.btn-icon`, `.card`, `.chip` and table styles.
- **Blade components** (`resources/views/components`): `app-layout`, `portal-layout`, `guest-layout`, `stage-badge`, `stat-card`, `avatar`, `flash`, `empty-state` and `furniture-art`.

Accessibility:

- semantic landmarks;
- `aria-current` on the active navigation item;
- labelled icon buttons;
- visible focus rings;
- colour is never the only signal for status (every badge also has a text label).

---

## 11. Project structure

```
app/
  Enums/                 Role, OrderStage, InvoiceType, PaymentMethod
  Http/Controllers/      Auth/, Dashboard, Order, Schedule, Workshop, Revision,
                         Material, Invoice, Payment, Document, Portal,
                         Directory, Client, ProductLine, Staff
  Http/Middleware/       EnsureRole
  Models/                User, Client, ProductLine, WorkshopBay, Material,
                         Order, OrderMaterial, ProductionSchedule,
                         DesignRevision, StageUpdate, Invoice, Payment
  Services/              CapacityPlanner, MaterialChecker, OrderWorkflow
  Support/               BlueprintRenderer
database/
  migrations/            schema
  seeders/               DatabaseSeeder (demo data)
resources/
  css/app.css            Tailwind v4 theme and component classes
  js/app.js              small progressive-enhancement scripts
  views/                 dashboard, orders, schedule, workshop, inventory,
                         invoices, directory, clients, staff, product-lines,
                         portal, documents (PDF), components, auth
routes/web.php           all routes, grouped by role
tests/Feature/           feature tests (see §8)
docs/screenshots/        images used in this README
designs/                 original design references
```

---

## 12. Troubleshooting

| Symptom | Fix |
|---|---|
| `SQLSTATE[42S02]: Base table or view not found: 'apex_db.sessions'` | The tables haven't been created. Run `php artisan migrate --seed`. |
| `SQLSTATE[HY000] [1049] Unknown database 'apex_db'` | Create the database first (step 3 of [Installation](#6-installation)). |
| `SQLSTATE[HY000] [2002] Connection refused` | MySQL isn't running. Start it in XAMPP or MAMP, or check `DB_HOST` and `DB_PORT`. |
| `Vite manifest not found` | Run `npm install --legacy-peer-deps && npm run build`. |
| `npm install` fails with `ERESOLVE` | Use `npm install --legacy-peer-deps` (a peer-version pin between Vite and esbuild). |
| `Failed to listen on 127.0.0.1:8000` | Another app is using the port. Run `php artisan serve --port=8001`. |
| Blueprint images don't show | Re-run `php artisan migrate:fresh --seed`; the seeder writes the demo blueprints to `storage/app/private/blueprints`. |
