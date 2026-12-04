# DEMO_READY — schoolPoint customer demo

Prepared 2026-12-03. Refreshed 2026-12-04 after the UI pass (attendance,
reports and ID cards). All 35 browser walkthrough steps pass with zero console
errors; test suite: **127 tests, 126 passed, 1 skipped** (MySQL-only skip).

## Start

```sh
cd /root/schoolPoint
bash scripts/reset-demo.sh      # optional: rebuild pristine demo data (~10 s)
php artisan serve               # http://127.0.0.1:8000
```

Assets are already built — no `npm run build` needed unless SCSS changed.
Do **not** run the project from `/mnt/sdcard` (FUSE locks break SQLite).

## Logins

| Role | Username | Password |
|---|---|---|
| Admin | `admin` | `schoolPoint2026` |
| Teacher | `teacher1` | `teacher2026` |

## Demo order (~8 minutes)

**1. Admin dashboard** (`/dashboard`) — 30 students / 4 teachers / 3 classes,
three quick actions (*Take attendance*, *Record payment*, *Add student*),
today's attendance strip with a "not marked yet" state, fee snapshot
(4 800 billed · 2 755 paid · 2 070 outstanding, USD), setup checklist with
*Next step* when setup is incomplete. Sidebar is grouped as **Daily**,
**People**, **School**, **Reports**.

**2. Students** — list, search "Ali", open a profile (guardian, class, fees).
Mention: move class, status change, CSV import preview. On a phone, tables
scroll sideways and the sidebar opens from the menu button.

**3. Take attendance live** — dashboard → *Take attendance*: mark Class 1
present, save, print/CSV options. Return to the dashboard: the strip now shows
today marked. (Attendance history exists through yesterday — reports are full.)

**4. ID cards** — open a complete student (e.g. Amina Yusuf) → *Generate ID
card*: a real 85.6 × 54 mm card, blue for students, QR of the ID only, Print
button for exact-size PDF. Back shows guardian details and the school's return
text. Then *Classes → Print ID cards* for Class 1: an A4 sheet of eight cards
with the *Records skipped because details are missing* list beside it (only
complete records print). Teachers get the same under *Teachers → Print ID
cards*, in green. Every print writes an audit entry. On a phone the sheet
stacks one card per row.

**5. Fees** — list with paid/partial/unpaid pills → open an unpaid fee →
*Record payment* → receipt page. Mention reverse (with reason) and void are
one click away on the same page; confirm messages explain what will happen.
Charges to a class start from *Charge fees to a class*; the amounts are kept
under *Fee types* in the sidebar's Fees page.

**6. Reports** — `/reports`: KPI cards first (students, classes, teachers,
subjects), attendance rate with a stacked bar, fees Billed/Collected/
Outstanding with one progress bar, then the class table. Per-class, student,
teacher and subject reports open from the links; print and CSV buttons on
every report.

**7. Teacher view** — log out, log in as `teacher1`: dashboard shows *my
classes* with today's per-class status (2 of 3 marked), take attendance for
another class, watch the counter update. Note teachers cannot reach admin
pages (403).

**8. Close** — mention security page (2FA), audit trail, and that
`bash scripts/reset-demo.sh` restores this exact state any time.

## Label changes to call out

The UI pass replaced jargon with plain words: *Bill a class* → *Charge fees to
a class*, *Bill this class* → *Charge this class*, *Fee structures* → *Fee
types* (and *Add fee structure* → *Add fee type*), *Billing preview* →
*Before you charge the class*, *Already billed* → *Already charged*.
The demo walkthrough script's expected text was updated to match.

## Evidence

- `AUDIT.md` — full pre-demo audit (B1–B4, S1–S5; all blockers fixed).
- `storage/screenshots/unslop-final/` — post-redesign audit screenshots
  (login, dashboard, students, fees, attendance, reports, teacher views).
- `storage/screenshots/walkthrough/` — 35 step screenshots + `summary.json`.
- `storage/screenshots/audit-2026-12-04/` — desktop and 390 px audit shots of
  the dashboard, attendance, reports and ID card pages.
- `node scripts/demo-walkthrough.mjs` — re-runs the whole click-through
  (server must be running; run `reset-demo.sh` afterwards to discard its
  test mutations).
- `php artisan test` — 127 tests green.
