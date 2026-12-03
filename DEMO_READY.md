# DEMO_READY — schoolPoint customer demo

Prepared 2026-12-03. All 34 browser walkthrough steps pass with zero console
errors; test suite: **119 tests, 118 passed, 1 skipped** (MySQL-only skip).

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
today's attendance strip with a "not marked yet" action, fee snapshot
(4 800 billed · 2 755 paid · 2 070 outstanding, USD), setup checklist "All set".

**2. Students** — list, search "Ali", open a profile (guardian, class, fees).
Mention: move class, status change, CSV import preview.

**3. Take attendance live** — dashboard → *Take attendance*: mark Class 1
present, save, print/CSV options. Return to the dashboard: the strip now shows
today marked. (Attendance history exists through yesterday — reports are full.)

**4. Fees** — list with paid/partial/unpaid badges → open an unpaid fee →
record a small payment → receipt page. Mention reverse (with reason) and void
are one click away on the same page.

**5. Reports** — `/reports`: school report for this month, per-class report
links, print and CSV buttons on every report.

**6. Teacher view** — log out, log in as `teacher1`: dashboard shows *my
classes* with today's per-class status (2 of 3 marked), take attendance for
another class, watch the counter update. Note teachers cannot reach admin
pages (403).

**7. Close** — mention security page (2FA), audit trail, and that
`bash scripts/reset-demo.sh` restores this exact state any time.

## Evidence

- `AUDIT.md` — full pre-demo audit (B1–B4, S1–S5; all blockers fixed).
- `storage/screenshots/walkthrough/` — 34 step screenshots + `summary.json`.
- `node scripts/demo-walkthrough.mjs` — re-runs the whole click-through
  (server must be running; run `reset-demo.sh` afterwards to discard its
  test mutations).
- `php artisan test` — 119 tests green.
