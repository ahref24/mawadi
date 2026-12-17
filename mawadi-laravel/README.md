# Mawadi Billing System (Laravel rebuild)

Clean-room rebuild of the legacy Mawadi water-billing system (`../production/`)
using Laravel, Inertia, React, TypeScript, Tailwind and Vite.

The legacy PHP application and its SQL dumps are left untouched. This project
lives in its own database (`mawadi_v2`) and reads the old dump through a
staging database (`mawadi_legacy`).

## Stack

- Laravel 12 / PHP 8.2
- Inertia 2 + React 18 + TypeScript
- Tailwind CSS 3 + Vite 7
- MariaDB / MySQL (legacy-compatible)
- TCPDF for legacy-style billing statements
- Pest for tests

## Prerequisites

- PHP 8.2+ with `pdo_mysql`
- Composer 2
- Node.js 20+ and npm
- MySQL or MariaDB running locally

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate

# 1. Stage the legacy dump (creates `mawadi_legacy`)
php scripts/import-legacy-dump.php "../mawadi_backup_2024-05-31 zone5-12 with transaction.sql"

# 2. Build the new schema
php artisan migrate

# 3. Import and verify legacy data (creates `mawadi_v2` rows)
php artisan mawadi:import-legacy --fresh

# 4. Frontend
npm install
npm run build
```

Run the app with `php artisan serve` (or `composer dev` for the Vite dev server
plus queue and log tailing).

### Default accounts

Accounts are imported from the legacy `member` table. Passwords are re-hashed
from the legacy plaintext values, so existing passwords keep working. For the
2024 dump the active logins include `maccom` (Administrator) and `cashier`
(Cashier), both with the legacy password `123456`.

> Change these passwords immediately and remove unused legacy accounts before
> exposing the app outside a trusted network.

## Data migration notes

`mawadi:import-legacy` preserves legacy IDs for consumers, billing cycles,
payments, materials, receivables and credits so printed references stay valid.
It also reports value-normalization warnings, for example five legacy
`due_date` values that read `92023-10-16` and cannot be parsed.

Some legacy rows reference consumer accounts that no longer exist in
`mawadi_consumer_info` (325 receivables, 1,723 deferred credits, 4 billing
cycles, 2 payments). These rows are kept with their raw `account_no` and a null
`consumer_id` so financial totals are not lost.

Soft-delete flags in the legacy schema are inverted: `Y` means active. The
import converts them to proper booleans (`is_active`, `is_registered`, etc.).

## Phase 1 modules

- **Consumers** (`/consumers`) — search by account/name/meter, filter by zone,
  type and status, paginated list, detail view with recent billings, payments
  and receivables/credit totals. Administrators can create, edit, activate and
  deactivate accounts; cashiers have read-only access.
- **Tariffs** (`/tariffs`) — separate residential and commercial matrices with
  per-bracket rate editing, visibility flags and bracket add/delete. Cashiers
  can browse rates; only administrators can change them.
- **Imports** (`/imports`) — CSV/XLS/XLSX uploads with header rows, an import
  audit log and downloadable templates. Consumer imports skip existing account
  numbers unless *update existing* is checked; tariff imports upsert by
  `(type, consume)`. Invalid rows are reported without aborting the file.

Rows imported through the UI are additive; the legacy import remains the source
of record for the initial dataset. Zone values are currently the legacy
`reader_id` strings (`ZONE1`…`ZONE12`) and are offered as form suggestions.

## Phase 2 modules

The cycle state machine follows the legacy `tran_show` codes:

| Code | Meaning | Transition |
| --- | --- | --- |
| `Y` | Open cycle, waiting for a reading | Created after each captured reading |
| `NP` | Reading captured | Set by `/readings` or a reading import |
| `C` | Bill generated, waiting for collection | Set by `/billing/generate` |
| `P` | Paid / collected | Set by the Phase 3 cashier desk |
| `N` | Voided / superseded | Preserved from legacy data |

- **Readings** (`/readings`) — administrator-only meter-entry workspace with
  previous reading, live tariff preview, editable reading/due dates and optional
  manual rate. Each row saves individually, or use **Save entered readings** to
  capture every row on the page that has a present reading typed in — blank rows
  are skipped and any row that fails (e.g. present below previous) is reported by
  account without blocking the rest. Capturing a reading locks the current row as `NP`, snapshots the
  tariff/discount values and creates the next `Y` cycle carrying the unpaid
  balance. Consumers with duplicate open cycles are blocked until reconciled.
- **Billing** (`/billing`) — administrator-only review of `NP` readings and
  generated `C` bills. Bills can be generated one at a time, by selection, or
  by the current filter. Generated bills show the assessed penalty for past-due
  accounts and link to printable statements.
- **Reading imports** (`/imports` → Readings) — CSV/XLSX capture by account
  number. Each account must have exactly one open `Y` cycle. Invalid rows are
  reported without aborting the rest of the file.
- **Invoice PDFs** — TCPDF statements match the legacy layout and labels.
  Single reprints use 216 × 356 mm stock; batch runs use 226 × 356 mm with two
  100 mm columns. A batch is capped at 300 bills to stay within PHP memory and
  time limits.

### Billing rules

- Base charge comes from the residential or commercial tariff bracket. Government
  accounts use the commercial schedule.
- Senior discount: 5% for Residential accounts at 30 m³ or less.
- Franchise discount: 2% of the base charge.
- Arrears, installment balance and extra materials are added to the total.
- Printed penalty: 10% of `(base - senior discount - franchise discount)`.
  A bill stores the penalty only when it is past due at generation; the invoice
  always displays the potential after-due total.
- Due date defaults to the reading date + 10 calendar days and remains editable.
- Legacy new-registration exception: when `new_register = Y`, the start day is
  11 or later, and consumption is 1–9 m³, the manual rate replaces the tariff
  base. The manual rate is required inside that window.

## Phase 3 modules

The cycle state machine gains the collection transition reserved in Phase 2:

| Code | Meaning | Transition |
| --- | --- | --- |
| `C` | Bill generated, waiting for collection | Set by `/billing/generate` |
| `P` | Paid / collected | Set by `/cashier` billing collection |
| `DC` | Disconnected for non-payment | Set from `/disconnections`; returns to `C` on reconnection |

- **Cashier desk** (`/cashier`, cashiers and administrators) — search a
  consumer by account, name or meter, then settle generated bills oldest
  first. A newer bill cannot be paid while an older `C` bill remains unpaid,
  mirroring the legacy desk. Each settled bill gets its own collection row
  (`AR`), all sharing one receipt number; tendered amount and change are
  recorded. The assessed penalty is charged when the bill is past due, and
  the cashier may override the fine on the newest selected bill (recorded as
  an adjustment). Full payment is required — partial bill payments are not
  accepted. Settling every outstanding bill clears the arrears rolled into
  the open cycle, and REG/OR/EMAT balances snapshotted on the bills are
  reduced accordingly.
- **Other collections** — open registration receivables (`OR`) and other
  deferred credits (`ODC`, including EMAT) can be collected in full or in
  part from the same desk; walk-in other business income (`OBI`) records a
  payer name with no consumer account. Creating new EMAT material charges
  remains with the Phase 4 materials module.
- **Receipts** — TCPDF collection receipts on the legacy 216 × 148 mm
  landscape stock with the amount in words, matching
  `printcashier.php` / `printcashierreg.php` / `printcashierodef.php` /
  `printrecon.php`. Multi-bill settlements print one combined receipt;
  recent collections can be reprinted from the desk.
- **Disconnections** (`/disconnections`) — consumers whose generated bills
  are at least two months past due can be marked `DC`. Reconnection collects
  the ₱100 fee (`OBI`, material `RE-CONNECTION`), prints a receipt, and
  returns the bills to the cashier queue.
- **Adjustments** (`/adjustments`, administrators only) — edit stored
  readings, consumption, rate, discounts, arrears, installment balance,
  extra materials, stored penalty and due date, with a required reason.
  Every change is recorded in `billing_adjustments` with before/after
  values. Paid and voided bills cannot be adjusted.

## Phase 4 modules

- **Materials** (`/materials`) — catalog (`matss`: code, name, amount,
  visibility) managed by administrators; cashiers can view it and charge
  extra materials. Charging a consumer creates an `EMAT` deferred credit
  plus an installment counter (amount / 3). Each subsequently generated
  bill carries one installment and advances the counter, up to three
  bills, as in the legacy desk. Paying the EMAT credit in full at the
  cashier desk hides the counter. Stock is a signed ledger
  (`mat_inventory`): entries add or remove quantity, balances are the sum
  of active entries, and entries can be voided.
- **Receivables** (`/receivables`) — other receivables (registration fees
  and similar) with open/settled filtering. Administrators record, edit
  and void balances; cashiers collect them at the desk (`OR`). The
  registration-fee reference amounts are maintained in a section on the
  same page.
- **Credits** (`/credits`) — other deferred credits (`REG`, `EMAT` and
  other tags) with tag filtering and open totals per known tag
  (`REG`/`EMAT` highlighted). Administrators record, edit and void;
  cashiers collect them at the desk (`ODC`). Voiding an `EMAT` credit
  also hides its installment counter.
- **Reports** (`/reports`) — collection summary for a date range with an
  optional collector filter: totals and counts grouped by payment status
  (`AR`/`OR`/`ODC`/`OBI`/`OBS`), a detail list with receipt links, and a
  CSV download of the filtered collections. Outstanding balances
  aggregate, per consumer, unpaid generated bills (including assessed
  penalties), open receivables and open deferred credits, filterable by
  zone and search.

## Project layout

```
app/
  Console/Commands/ImportLegacyData.php   legacy -> mawadi_v2 importer
  Console/Commands/BillingParity.php      stored rates/penalties vs calculator
  Console/Commands/ReadingsAudit.php      duplicate/incomplete open-cycle report
  Http/Controllers/                       dashboard, consumers, tariffs, readings,
                                          billing, cashier, disconnections,
                                          adjustments, materials, receivables,
                                          credits, reports, imports
  Http/Middleware/EnsureUserHasRole.php   role:AD / role:CS
  Imports/HeadingRows.php                 header-row CSV/XLSX reader
  Models/                                 domain models + legacy status constants
  Services/BillingCalculator.php          tariff, discount, penalty rules
  Services/ReadingService.php             Y -> NP capture + next Y cycle
  Services/BillingService.php             NP -> C generation + arrears carry-over
  Services/InvoicePdfService.php          TCPDF single/batch statements
  Services/CashierService.php             C -> P collection, OR/ODC/OBI, DC, reconnection
  Services/AdjustmentService.php          audited administrator billing adjustments
  Services/ReceiptPdfService.php          TCPDF collection receipts (216 x 148 mm)
  Services/MaterialsService.php           EMAT charges, installment counter lifecycle
  Services/                               consumer, tariff and reading imports
  Support/LegacyDate.php                  mixed date format parser
  Support/LegacyValue.php                 decimal / Y-N / int normalizers
  Support/BillingCalculation.php          immutable calculation result
  Support/ImportSummary.php               per-run import counters + errors
database/migrations/                      normalized schema + import audit table
resources/js/Layouts/AppLayout.tsx        sidebar application shell
resources/js/Pages/                       Inertia pages
resources/views/invoices/                 TCPDF billing statement markup
resources/views/receipts/                 TCPDF collection receipt markup
scripts/import-legacy-dump.php            raw SQL dump -> mawadi_legacy
tests/                                    Pest feature + unit tests
```

## Roadmap status

| Phase | Scope | Status |
| --- | --- | --- |
| 0 | Foundation: auth, schema, legacy import, dashboard shell | Done |
| 1 | Consumers, readers, tariff management, XLSX imports | Done |
| 2 | Readings, billing calculator, cycle state machine, invoice PDFs | Done |
| 3 | Cashier desk, payments, receipts, disconnection lists, adjustments | Done |
| 4 | Materials, stock, receivables, credits, reports | Done |
| 5 | Mobile reader API, backup, parity sweep, cutover | Planned |

## Useful commands

```bash
php artisan test                     # Pest suite
npm run build                        # type-check + production assets
npm run dev                          # Vite dev server
php artisan mawadi:import-legacy --fresh
php artisan mawadi:readings-audit
php artisan mawadi:billing-parity
php artisan route:list
```

`mawadi:billing-parity` compares imported rates against the configured tariff
matrix and flags stored penalties that differ from the corrected
`(base - SC - FT) × 10%` invoice formula. Legacy rows used `base × 10%`, so
penalty differences are expected until those bills are reissued.
