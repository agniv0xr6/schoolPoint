# DEMO_READY — schoolPoint customer demo

Prepared 2026-12-03. Refreshed 2026-12-04 after the revision round (ID
numbers, portrait ID cards, the design-token pass and the reports landing).
All 35 browser walkthrough steps pass with zero console errors; test suite:
**141 tests, 140 passed, 1 skipped** (MySQL-only skip).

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
Show the photo upload on the profile: choose a file from the device or take a
photo with the camera, save, and it appears on the ID card. If the photo is
wrong, Remove photo clears it and the card asks for a new one. Mention move
class, status change and import. Import accepts CSV, Excel (.xlsx) or a
Word (.docx) table; from a class page choose Import students to send the
whole file into that class, or pick the class on the import screen. Ready-to-fill
CSV, Word and Excel templates are downloadable from the import screen. On a
phone, tables scroll sideways and the sidebar opens from the menu button.

**3. Take attendance live** — dashboard → *Take attendance*: mark Class 1
present, save, print/CSV options. Return to the dashboard: the strip now shows
today marked. (Attendance history exists through yesterday — reports are full.)

**4. ID cards** — IDs use the school initials by default (`schoolPoint` →
`SP-S-01`); Settings lets you override the prefix or clear it to re-derive
from the school name. Open a complete student (e.g. Amina Yusuf) → *Generate
ID card*: a 54 × 85.6 mm portrait lanyard card, blue for students and green for
teachers. The front has the curved colour band, photo, name, ID pill, class
(or subjects) plus the issue and expiry dates, with the role in a ribbon along
the bottom edge; the back has a QR of the ID only, clear return instructions
and the emergency and school-office numbers, with a property line at the
bottom. The print page's date input starts at
*Settings → ID cards valid until* and can be changed for one card. Then
*Classes → Download ID cards* for Class 1: an A4 sheet of nine cards (3 × 3) with thin cut guides,
fronts first and mirrored backs for duplex, and the *Records skipped because
details are missing* list on screen only (never printed); the button opens
the print dialog with the *Save as PDF* hint. Teachers get the same under
*Teachers → Download ID cards*. Every print writes an audit entry. On a phone
the sheet stacks one card per row.

**5. Fees** — list with paid/partial/unpaid pills → open an unpaid fee →
*Record payment* → receipt page. Mention reverse (with reason) and void are
one click away on the same page; confirm messages explain what will happen.
Charges to a class start from *Charge fees to a class*; the amounts are kept
under *Fee types* in the sidebar's Fees page.

**6. Reports** — `/reports` is a landing grid: School, Class, Student,
Teacher and Subject reports. Every report now shares one document layout:
school logo/name/address/phone and report title/period/printed date at the
top, the segmented date filter, one identity strip, four equal KPI cards,
one attendance chart (Present/Late/Absent chips plus per-month bars) and one
table. The student report's table is its fee list with a total row; the
others use their class, student, assignment or subject table. Print views are
A4 with 15 mm margins, B&W-friendly solid bars and page numbers, with no
section split across pages.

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
- `php artisan test` — 141 tests green (140 passed, 1 MySQL-only skip).
