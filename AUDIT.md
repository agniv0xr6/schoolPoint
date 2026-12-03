# schoolPoint — Pre-demo audit

Date: 2026-12-03 · Scope: read-only scan before the customer demo · Stages 1–5 shipped.

Severity key: **Blocker** = will embarrass the demo or break a flow · **Should fix** = fix if time allows · **Later** = post-demo.

---

## Decisions taken while making it run (Phase 1)

Recorded here because the brief says to note every simple-safe choice.

1. **The app now runs from `/root/schoolPoint`, not `/mnt/sdcard/Download/schoolPoint`.**
   The SD card is Android FUSE: it rejects `flock()` (file cache, file sessions,
   Flysystem photo writes), Node native `mmap` (Vite build) and symlinks
   (`storage:link`). `docs/SETUP.md` §1 and `scripts/reset-demo.sh` both already
   forbid that path. The Download copy was **kept untouched as a backup** with a
   `MOVED_TO_ROOT.txt` pointer; it is not updated.
2. **`.env.example` created** — SQLite default, production notes commented
   (`APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`).
   README and SETUP both referenced it; it did not exist.
3. **`.gitignore` added** (vendor, node_modules, public/build, `.env`, caches).
   The first commit accidentally staged 17k dependency files; the commit was
   amended to 251 real project files. `.env` untracked (it holds `APP_KEY`).
4. **Git repository initialised** — neither copy had one, but the brief requires
   a commit after each phase. Repo was empty; no history was lost.
5. **Npm installed with `--no-bin-links` on the SD card, then rebuilt natively
   under `/root`** — symlinks are unsupported on FUSE.
6. **Test suite: 115 tests, 114 passed, 1 skipped.** The skip is
   `FeeConcurrencyTest` — it requires MySQL by design (two-connection lock test).
   On the SD card `PhotoTest` also failed (`getimagesize()` cannot read FUSE);
   it passes on `/root`.
7. **Database left as the existing SQLite file** (has the Nov demo school);
   re-seeded settings + demo data idempotently. Admin `admin / schoolPoint2026`
   already existed; `teacher1` force-unlocked (`must_change_password = false`).

---

## Decisions taken while building the dashboards (Phase 3)

1. **`school_days` restored to Mon–Fri `[1,2,3,4,5]`.** The database held a
   stale `[1,2,3,6,7]` (Thu/Fri off) from a manual settings change on
   2026-11-18 — no seeder writes that value, so the demo day (Thursday
   2026-12-03) would have shown "Today is not a school day" and blocked the
   attendance demo. `SettingSeeder` already defaults to Mon–Fri, so
   `reset-demo.sh` reproduces this state.
2. **New `DashboardTest` (3 tests)** — admin dashboard content, teacher
   dashboard with classes + take-attendance action, and the no-teacher-record
   render case (a teacher user without a `Teacher` row must not 500;
   `PasswordChangeTest` relies on this). Suite: **118 tests, 117 passed,
   1 skipped** (the MySQL-only `FeeConcurrencyTest`).
3. **Fee status badges on the dashboard build keys as `messages.` + name**
   (`__($key)` rendered raw keys like `fee_unpaid` — caught in the first
   screenshot pass).
4. **Empty states**: students/teachers/classes/subjects/fees/structures already
   had icon + action; added the missing action to the admin attendance empty
   state (add class / add student). Teacher empty states say "ask an
   administrator" — a teacher cannot act there, so no button is shown.

---

## Decisions taken while verifying the demo (Phase 4)

1. **One scripted click-through instead of manual clicking**: every admin and
   teacher flow is exercised by `scripts/demo-walkthrough.mjs` (34 steps —
   CRUD, search, import page, attendance take/save/print/CSV, bill → pay →
   receipt → reverse → void, all reports + print/CSV, settings, security,
   role-guard 403s, guest redirect). It screenshots each step into
   `storage/screenshots/walkthrough/` and fails on console errors or any
   unexpected HTTP ≥ 400. Result: **34/34, 0 console errors, 0 unexpected
   responses**.
2. **Filtered empty states said "no students" instead of "no results"**: the
   six list pages (students, teachers, classes, subjects, fees, fee structures)
   showed their *unfiltered* empty message when a search/filter matched
   nothing. **Fixed**: with active filters they now show "No results found" +
   a *Clear filters* button. (Found by the walkthrough's search step.)
3. **Creating a teacher lands on the one-time credentials slip by design** —
   not a success flash. The walkthrough asserts the slip page instead.
4. **Demo mutations during verification are disposable**: the walkthrough
   creates a student/teacher/class/subject, marks today's attendance, records,
   reverses and voids a fee. `reset-demo.sh` is re-run afterwards, so the
   database the customer sees is pristine.
5. **Suite after all Phase 4 changes: 119 tests, 594 assertions, 118 passed,
   1 skipped** (`FeeConcurrencyTest`, MySQL-only by design).

---

## Blockers

### B1. Dashboards are Stage-1 placeholders — the first screen the customer sees — **FIXED in Phase 3**
- `resources/views/dashboard.blade.php` still showed **"Stage 1 foundation is
  ready."** / *"Later stages add the working modules."* for both roles.
- **Fixed**: replaced with a real admin dashboard (counts, today's attendance
  with strip/not-taken action, fee snapshot, first-run setup checklist) and a
  real teacher dashboard (my classes, per-class today status, take-attendance
  actions). `foundation_ready`/`foundation_help`/`quick_links` lang keys removed;
  12 new keys added. `DashboardTest` (3 tests) locks the behaviour in.

### B2. `scripts/reset-demo.sh` produces a hollow school — **FIXED in Phase 4**
- `DemoDataSeeder` creates classes, subjects, teachers, students, fee
  structures and fees — but **zero attendance rows and zero fee payments**
  (grep: `FeePayment`/`Attendance::` = 0 hits; test asserts neither).
- **Fixed**: `DemoDataSeeder::seedAttendance()` writes 630 attendance rows
  (Mon–Fri, last month through yesterday, three statuses, class teachers mark
  their own classes via `SaveAttendanceAction`) and `seedPayments()` records 40
  payments via `RecordFeePaymentAction` (refs `DEMO-0001`…, cash, spread over
  the last month). Asserted by
  `DemoDataSeederTest::it_seeds_attendance_and_payment_history`.

### B3. Demo data is stale relative to "today" — **FIXED in Phase 4**
- Old: attendance `2026-11-01 .. 2026-11-19`, last payment `2026-11-18`.
- **Fixed**: all dates now derive from `now()`. Attendance runs through
  **yesterday** with **today deliberately left unmarked** so the demo can run
  the take-attendance flow live; fees mix to 20 paid / 20 partial / 20 unpaid;
  payments land within the last month so "this month" reports and receipts have
  content.

### B4. Dead placeholder code still in the tree — **FIXED in Phase 3**
- `app/Http/Controllers/PlaceholderController.php` **deleted** (verified: no
  route referenced it). Menu items all point at real controllers.
- `resources/views/placeholders/page.blade.php` **deleted** with its directory.
- `tests/Feature/PlaceholderTest.php` **renamed to `MenuTest`** — assertions
  untouched (real menu pages, role separation, sidebar).

---

## Should fix

### S1. Stale documentation header — **FIXED in Phase 4**
- `ARCHITECTURE.md:3` said *"Status: Stage 0 — plan approved. Stage 1 has not
  started"* (and Stage 0's own line said "awaiting go-ahead for Stage 1").
  **Fixed**: both now say Stages 0–6 complete, Stage 7 not started.
- `README.md` updated to Stages 1–6, with a Demo data section (reset script +
  logins) pointing at `DEMO_READY.md`.

### S2. Unreachable `welcome.blade.php` with a broken link — **FIXED in Phase 3**
- No route serves `view('welcome')`; the file linked to `route('register')`,
  which does not exist (by design — no self-registration in v1).
- **Fixed**: file deleted.

### S3. `fee_` "missing" lang key is a false alarm — but dynamic keys are fragile
- `fees/show.blade.php:30` builds keys as
  `'messages.'.($statusLabels[$fee->status] ?? 'fee_unpaid')`. All three
  (`fee_paid`, `fee_partial`, `fee_unpaid`) exist. No action needed; noted so a
  future status value doesn't silently render a raw key.

### S4. Search boxes: two list pages have none
- `admin/attendance/index` (date/class grid — search not meaningful) and
  `admin/security/index` (single-account page) omit search. ARCHITECTURE §9 says
  "every list has a search box"; these two are not really lists.
- **Fix: none for the demo** — flagged for honesty.

### S5. No audit-log viewer
- `audit_logs` is written correctly (43 rows) but no page ever reads it.
  ARCHITECTURE never promised a viewer in v1 (no menu item), so this is a
  documented gap, not a bug. **Later.**

---

## Later (post-demo)

- **Security hardening list is pre-existing and documented, not new**:
  `docs/SETUP.md` §3.5 — CSP/`X-Frame-Options` headers, trusted proxies,
  `hash_equals` for 2FA recovery codes, uniform login timing. All listed there
  already; none are demo-visible.
- **`lang/so` and `lang/ar` are 3-line stubs** — *intentional* per
  ARCHITECTURE §10 (English complete, others present-but-untranslated, no
  machine translation). Not a defect.
- **MySQL suite not run here** — `phpunit.mysql.xml` needs a MySQL server;
  SQLite suite is green. The two-connection fee-lock test is the MySQL-only
  skip. Required again at Stage 7.
- **Backup/restore rehearsal** — Stage 7 scope per ARCHITECTURE §8.

---

## Verified clean (no action needed)

- **Authorization**: all 7 policies admin-gated; teacher scoping enforced in
  `MyClassController`/`AttendanceController` (`class_teacher_id` OR
  `class_subject.teacher_id`), `role:` middleware on route groups, photo viewing
  policy-tested. `MenuTest::roles_cannot_open_each_others_pages` proves
  cross-role 403s.
- **Validation**: every FormRequest checked (`StudentRequest`,
  `TeacherRequest`, `FeePaymentRequest` — unique reference, `gt:0`, `decimal:0,2`;
  attendance `statuses.*` whitelist). Login rate-limited 5/60s by username+IP.
- **N+1**: none found on list pages — students/teachers/classes/fees all
  eager-load relations (`with('schoolClass')`, `with('user')`,
  `with(['student','schoolClass'])`, report queries use `with()`/`withCount`).
- **Debug leftovers**: no `dd()`, `dump()`, `TODO`, `FIXME`, `HACK` in app code
  (grep hits were all `bcadd`).
- **Route integrity**: 100 routes; every `route()` name used in Blade resolves
  (5 apparent misses were FormRequest route *parameters*). Only exception is the
  dead `welcome.blade.php` (S2).
- **Lang keys**: 413 used / 455 defined — no missing keys.
- **Menu/sidebar**: no placeholder links; role-specific items match
  ARCHITECTURE §4 exactly.
- **No hard deletes**: resource routes exclude `destroy` for students/classes/
  subjects; fees void with reason; payments immutable (reversal only).
