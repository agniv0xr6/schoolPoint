import fs from 'node:fs';
import path from 'node:path';
import puppeteer from 'puppeteer-core';

// Clicks through every admin and teacher flow on demo data, screenshots each
// page, and fails loudly on missing content, console errors or 4xx/5xx replies.
// Usage: node scripts/demo-walkthrough.mjs [outputDir]

const baseUrl = process.env.APP_URL ?? 'http://127.0.0.1:8000';
const chromePath = process.env.CHROME_PATH ?? '/usr/bin/chromium';
const outputDir = path.resolve(process.argv[2] ?? 'storage/screenshots/walkthrough');

fs.mkdirSync(outputDir, { recursive: true });

const results = [];
const badResponses = [];
const consoleErrors = [];
let page;

function record(name, ok, detail = '') {
    results.push({ name, ok, detail });
    console.log(`${ok ? 'PASS' : 'FAIL'}  ${name}${detail ? ` — ${detail}` : ''}`);
}

async function step(name, fn) {
    try {
        await fn();
        record(name, true);
    } catch (error) {
        const where = (error.stack ?? '').split('\n').find((line) => line.includes('demo-walkthrough.mjs'))?.trim() ?? '';
        record(name, false, `${error.message}${where ? ` [${where}]` : ''}`);
        try {
            await page.screenshot({ path: path.join(outputDir, `FAIL-${name.replace(/[^\w]+/g, '-')}.png`), fullPage: true });
        } catch {}
    }
}

async function bodyText() {
    return page.evaluate(() => document.body.innerText);
}

async function expectText(text) {
    const body = await bodyText();
    if (!body.includes(text)) {
        throw new Error(`missing text "${text}" (page: ${page.url()})`);
    }
}

async function expectSuccess() {
    const alert = await page.$('.alert-success');
    if (!alert) {
        const body = await bodyText();
        throw new Error(`no success alert (page: ${page.url()}) body: ${body.slice(0, 200).replace(/\n/g, ' | ')}`);
    }
}

async function shot(name) {
    await page.screenshot({ path: path.join(outputDir, `${name}.png`), fullPage: true });
}

async function go(url) {
    const target = /^https?:\/\//.test(url) ? url : `${baseUrl}${url}`;
    const response = await page.goto(target, { waitUntil: 'networkidle0' });
    if (response && response.status() >= 400) {
        throw new Error(`${url} -> HTTP ${response.status()}`);
    }
}

async function login(username, password) {
    await page.goto(`${baseUrl}/login`, { waitUntil: 'networkidle0' });
    const cookies = await page.cookies();
    if (cookies.length) {
        await page.deleteCookie(...cookies);
        await page.goto(`${baseUrl}/login`, { waitUntil: 'networkidle0' });
    }
    await page.type('#username', username);
    await page.type('#password', password);
    await Promise.all([
        page.waitForNavigation({ waitUntil: 'networkidle0' }),
        page.click('button[type="submit"]'),
    ]);
    if (!page.url().includes('/dashboard')) {
        throw new Error(`login did not reach dashboard: ${page.url()}`);
    }
}

async function fill(selector, value) {
    await page.waitForSelector(selector, { timeout: 5000 });
    await page.$eval(selector, (el) => { el.value = ''; });
    await page.type(selector, value);
}

async function selectFirst(selector) {
    const value = await page.$eval(selector, (el) => {
        const option = [...el.options].find((o) => o.value !== '');
        return option ? option.value : '';
    });
    if (!value) throw new Error(`no options in ${selector}`);
    await page.select(selector, value);
    return value;
}

async function submitForm(selector = 'form:not([action*="logout"]) button[type="submit"].btn-primary') {
    const button = await page.$(selector);
    if (!button) throw new Error(`no button matches: ${selector}`);
    // Center it first — on short forms scrollIntoView parks the button under the
    // sticky topbar and CDP refuses to click what the navbar covers.
    await button.evaluate((el) => el.scrollIntoView({ block: 'center' }));
    await Promise.all([
        page.waitForNavigation({ waitUntil: 'networkidle0' }),
        button.click(),
    ]);
}

async function markAllPresent() {
    const count = await page.$$eval('input[name^="statuses"][value="present"]', (els) => {
        els.forEach((el) => { el.checked = true; });
        return els.length;
    });
    if (count === 0) throw new Error('no attendance radios found');
    return count;
}

async function fetchStatus(url) {
    return page.evaluate(async (u) => {
        const response = await fetch(u);
        return response.status;
    }, url);
}

const browser = await puppeteer.launch({
    executablePath: chromePath,
    headless: true,
    args: ['--no-sandbox', '--disable-gpu'],
});

page = await browser.newPage();
await page.setViewport({ width: 1440, height: 900, deviceScaleFactor: 1 });
await page.emulateMediaFeatures([{ name: 'prefers-reduced-motion', value: 'reduce' }]);

page.on('console', (msg) => {
    if (msg.type() === 'error') consoleErrors.push(msg.text());
});
// Reverse/void forms use native confirm() — accept them so submission proceeds.
page.on('dialog', (dialog) => dialog.accept());
page.on('pageerror', (error) => consoleErrors.push(String(error)));
page.on('response', (response) => {
    const status = response.status();
    const url = response.url();
    if (status >= 400 && !url.endsWith('/favicon.ico')) {
        badResponses.push({ status, url });
    }
});

try {
    // ---------- ADMIN ----------
    await step('admin login', async () => {
        await login('admin', 'schoolPoint2026');
        await expectText('All set');
    });

    await step('admin dashboard widgets', async () => {
        await expectText("Today's attendance");
        await expectText('Fee snapshot');
        await expectText('Setup');
        await expectText('Outstanding');
        await shot('admin-01-dashboard');
    });

    await step('admin students list + search', async () => {
        await go('/students');
        await expectText('Students');
        await shot('admin-02-students');
        await go('/students?search=Ali');
        await expectText('Ali');
        await go('/students?search=zzzznotfound');
        await expectText('No results found.');
    });

    let studentUrl = '';
    await step('admin create student', async () => {
        await go('/students/create');
        await fill('#first_name', 'Demo');
        await fill('#last_name', 'Student');
        await fill('#gender', 'Male');
        await fill('#guardian_name', 'Guardian Demo');
        await fill('#guardian_phone', '0612999999');
        await selectFirst('#class_id');
        await submitForm();
        await expectSuccess();
        await expectText('Demo');
        studentUrl = page.url();
        await shot('admin-03-student-created');
    });

    await step('admin student show + move class', async () => {
        if (!/\/students\/\d+/.test(studentUrl)) {
            await go('/students?search=Demo');
            const href = await page.evaluate(() => {
                const link = [...document.querySelectorAll('a')].find((a) => /\/students\/\d+$/.test(a.getAttribute('href') ?? ''));
                return link ? link.getAttribute('href') : null;
            });
            if (!href) throw new Error('created student link not found');
            studentUrl = href;
        }
        await page.goto(studentUrl, { waitUntil: 'networkidle0' });
        await expectText('Guardian Demo');
        const id = studentUrl.match(/students\/(\d+)/)[1];
        await go(`/students/${id}/move-class`);
        await selectFirst('#class_id');
        await submitForm();
        await expectSuccess();
        await shot('admin-04-student-moved');
    });

    await step('admin student status change', async () => {
        const id = studentUrl.match(/students\/(\d+)/)[1];
        const status = await page.evaluate(async (studentId) => {
            const token = document.querySelector('meta[name="csrf-token"]').content;
            const response = await fetch(`/students/${studentId}/status`, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': token, 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'status=active',
            });
            return response.status;
        }, id);
        if (status >= 400) throw new Error(`status change HTTP ${status}`);
    });

    await step('admin student import page', async () => {
        await go('/students/import');
        await expectText('Import');
        await shot('admin-05-import');
    });

    await step('admin id cards + print sheets', async () => {
        await go('/students/1/id-card');
        await expectText('SP-S-01');
        await shot('admin-id-card-student');
        await go('/classes/1/id-cards');
        await expectText('Records skipped');
        await shot('admin-id-card-sheet');
        await go('/teachers/1/id-card');
        await expectText('SP-T-01');
        await go('/teachers/id-cards');
        await expectText('Print ID cards');
    });

    await step('admin teachers list + create', async () => {
        await go('/teachers');
        await expectText('Amina Yusuf');
        await shot('admin-06-teachers');
        await go('/teachers/create');
        await fill('#name', 'Walkthrough Teacher');
        await fill('#username', 'walk.teacher');
        await fill('#phone', '0611000099');
        await submitForm();
        // Teacher creation intentionally lands on the one-time credentials slip.
        await expectText('Walkthrough Teacher');
        await expectText('Temporary password');
        await shot('admin-07-teacher-created');
    });

    await step('admin teacher slip', async () => {
        const status = await fetchStatus('/teachers/slip');
        if (status >= 400) throw new Error(`slip HTTP ${status}`);
    });

    await step('admin classes list + create', async () => {
        await go('/classes');
        await expectText('Class 1');
        await shot('admin-08-classes');
        await go('/classes/create');
        await fill('#name', 'Class 4');
        await submitForm();
        await expectSuccess();
        await expectText('Class 4');
    });

    await step('admin class edit', async () => {
        await go('/classes/1/edit');
        await expectText('Class 1');
        await submitForm();
        await expectSuccess();
        await shot('admin-09-class-edit');
    });

    await step('admin subjects list + create', async () => {
        await go('/subjects');
        await expectText('Mathematics');
        await shot('admin-10-subjects');
        await go('/subjects/create');
        await fill('#name', 'Walkthrough Subject');
        await submitForm();
        await expectSuccess();
    });

    await step('admin attendance grid', async () => {
        await go('/attendance');
        await expectText('Present');
        await shot('admin-11-attendance-grid');
    });

    await step('admin take + save attendance for today', async () => {
        await go('/attendance/take');
        const marked = await markAllPresent();
        if (marked < 5) throw new Error(`only ${marked} students`);
        await submitForm('form:has(input[name^="statuses"]) button[type="submit"]');
        await expectSuccess();
        await shot('admin-12-attendance-saved');
    });

    await step('admin attendance print + csv', async () => {
        const printStatus = await fetchStatus('/attendance/print?class_id=1&month=2026-12');
        if (printStatus >= 400) throw new Error(`print HTTP ${printStatus}`);
        const csvStatus = await fetchStatus('/attendance/csv?class_id=1&month=2026-12');
        if (csvStatus >= 400) throw new Error(`csv HTTP ${csvStatus}`);
    });

    await step('admin dashboard shows attendance strip after marking', async () => {
        await go('/dashboard');
        const body = await bodyText();
        // On a weekend the dashboard correctly says there is no school; keep the
        // walkthrough usable on any day of the week.
        if (!body.includes('Not marked') && !body.includes('not a school day')) {
            throw new Error('dashboard did not show the attendance strip or the non-school-day state');
        }
        await shot('admin-13-dashboard-after-marking');
    });

    await step('admin fees list + filters', async () => {
        await go('/fees');
        await expectText('Charge fees to a class');
        await shot('admin-14-fees');
        await go('/fees?status=unpaid');
        await expectText('Unpaid');
    });

    await step('admin fee structures list + create', async () => {
        await go('/fees/structures');
        await expectText('Tuition');
        await shot('admin-15-structures');
        await go('/fees/structures/create');
        await fill('#name', 'Walkthrough Fee');
        await fill('#amount', '15');
        await selectFirst('#class_id');
        await submitForm();
        await expectSuccess();
    });

    await step('admin bill a class', async () => {
        await go('/fees/bill');
        const value = await page.$eval('#fee_structure_id', (el) => {
            const option = [...el.options].find((o) => o.textContent.includes('Uniform'));
            return option ? option.value : el.options[1]?.value ?? '';
        });
        if (!value) throw new Error('no fee structure option');
        await page.select('#fee_structure_id', value);
        await submitForm();
        const ok = (await page.$('.alert-success')) || (await page.$('.alert-warning'));
        if (!ok) throw new Error('no confirmation after billing');
        await shot('admin-16-billed');
    });

    let feeUrl = '';
    await step('admin fee show + record payment', async () => {
        await go('/fees?status=unpaid');
        const href = await page.evaluate(() => {
            const link = [...document.querySelectorAll('a')].find((a) => /\/fees\/\d+$/.test(a.getAttribute('href') ?? ''));
            return link ? link.getAttribute('href') : null;
        });
        if (!href) throw new Error('no fee link found');
        await go(href);
        feeUrl = page.url();
        await expectText('Payment');
        await fill('#amount', '1.00');
        await page.$eval('#paid_at', (el) => { el.value = new Date().toISOString().slice(0, 10); });
        await fill('#reference', `WALK-${Date.now()}`);
        await page.select('#method', 'cash');
        await submitForm('form:has(#amount) button[type="submit"]');
        await expectSuccess();
        await shot('admin-17-payment-recorded');
    });

    await step('admin receipt view', async () => {
        const receiptHref = await page.evaluate(() => {
            const link = [...document.querySelectorAll('a')].find((a) => a.href.includes('/receipt'));
            return link ? link.getAttribute('href') : null;
        });
        if (!receiptHref) throw new Error('no receipt link');
        await go(receiptHref);
        await expectText('Receipt');
        await shot('admin-18-receipt');
    });

    await step('admin reverse payment', async () => {
        if (!feeUrl) throw new Error('no fee url captured');
        await go(feeUrl);
        const toggle = await page.$('button[data-bs-target^="#reverse-"]');
        if (!toggle) throw new Error('no reverse toggle (payment missing?)');
        await toggle.click();
        await page.waitForSelector('form[action*="/reverse"] [name="reason"]', { visible: true, timeout: 5000 });
        await fill('form[action*="/reverse"] [name="reason"]', 'Walkthrough reversal test');
        await submitForm('form[action*="/reverse"] button[type="submit"]');
        await expectSuccess();
        await shot('admin-19-reversed');
    });

    await step('admin void a fee', async () => {
        await go('/fees?status=unpaid');
        const hrefs = await page.evaluate(() =>
            [...new Set([...document.querySelectorAll('a')].map((a) => a.getAttribute('href')))]
                .filter((h) => h && /\/fees\/\d+$/.test(h))
        );
        // Void a different fee than the one just paid — fees with payments are
        // blocked from voiding by design.
        const other = hrefs.find((h) => h !== feeUrl);
        if (!other) throw new Error('no other fee link');
        await go(other);
        const form = await page.$('form[action*="/void"]');
        if (!form) throw new Error('no void form (blocked by payments?)');
        await fill('form[action*="/void"] [name="reason"]', 'Walkthrough void test');
        await submitForm('form[action*="/void"] button[type="submit"]');
        await expectSuccess();
        await shot('admin-20-voided');
    });

    await step('admin reports pages', async () => {
        await go('/reports');
        await expectText('Report');
        await shot('admin-21-reports');
        const hrefs = await page.evaluate(() =>
            [...new Set([...document.querySelectorAll('a[href*="/reports/"]')].map((a) => a.getAttribute('href')))]
        );
        for (const href of hrefs.filter((h) => !h.includes('/csv'))) {
            const status = await fetchStatus(href);
            if (status >= 400) throw new Error(`${href} -> HTTP ${status}`);
        }
        const csv = hrefs.find((h) => h.includes('/csv'));
        if (csv && (await fetchStatus(csv)) >= 400) throw new Error(`csv ${csv} failed`);
        await go('/reports/school/print?range=this_month');
        await shot('admin-22-school-report-print');
    });

    await step('admin settings save', async () => {
        await go('/settings');
        await expectText('School name');
        await shot('admin-23-settings');
        await submitForm('form button[type="submit"].btn-primary');
        await expectSuccess();
    });

    await step('admin security + password pages', async () => {
        await go('/security');
        await expectText('Two-factor');
        await shot('admin-24-security');
        await go('/password/change');
        await expectText('password');
    });

    // ---------- ROLE GUARDS ----------
    await step('admin cannot open teacher pages', async () => {
        const response = await page.goto(`${baseUrl}/my-classes`, { waitUntil: 'networkidle0' });
        if (response.status() !== 403) throw new Error(`expected 403, got ${response.status()}`);
    });

    // ---------- TEACHER ----------
    await step('teacher login', async () => {
        await login('teacher1', 'teacher2026');
        await expectText('Classes I teach');
        await shot('teacher-01-dashboard');
    });

    await step('teacher my classes + class show', async () => {
        await go('/my-classes');
        await expectText('Class 1');
        await shot('teacher-02-my-classes');
        await go('/my-classes/1');
        await expectText('Class 1');
        await shot('teacher-03-class-show');
    });

    await step('teacher attendance list', async () => {
        await go('/teacher/attendance');
        await expectText('Take');
        await shot('teacher-04-attendance');
    });

    await step('teacher takes attendance for Class 2', async () => {
        await go('/teacher/attendance/2/take');
        const marked = await markAllPresent();
        if (marked < 5) throw new Error(`only ${marked} students`);
        await submitForm('form button[type="submit"].btn-primary');
        await expectSuccess();
        await shot('teacher-05-attendance-saved');
    });

    await step('teacher dashboard shows 2 of 3 classes marked', async () => {
        await go('/dashboard');
        await expectText('2 / 3');
        await shot('teacher-06-dashboard-marked');
    });

    await step('teacher cannot open admin pages', async () => {
        const response = await page.goto(`${baseUrl}/students`, { waitUntil: 'networkidle0' });
        if (response.status() !== 403) throw new Error(`expected 403, got ${response.status()}`);
    });

    await step('guest landing redirects to login', async () => {
        await page.deleteCookie(...(await page.cookies()));
        await page.goto(`${baseUrl}/`, { waitUntil: 'networkidle0' });
        if (!page.url().includes('/login')) throw new Error(`landed on ${page.url()}`);
    });
} finally {
    await browser.close();
}

// ---------- REPORT ----------
const failures = results.filter((r) => !r.ok);
// The role-guard steps deliberately provoke 403s — their console noise is expected;
// unexpected 403s on other URLs are still caught by unexpectedResponses below.
const consoleFatal = consoleErrors.filter((e) => !e.includes('favicon') && !e.includes('status of 403'));
// The two role-guard steps deliberately provoke 403s.
const unexpectedResponses = badResponses.filter(
    (r) => !(r.status === 403 && (r.url.endsWith('/my-classes') || r.url.endsWith('/students')))
);

console.log('\n=== WALKTHROUGH SUMMARY ===');
console.log(`${results.length - failures.length}/${results.length} steps passed`);
if (failures.length) {
    console.log('Failures:');
    for (const f of failures) console.log(`  - ${f.name}: ${f.detail}`);
}
if (unexpectedResponses.length) {
    console.log('Unexpected HTTP >= 400:');
    for (const r of unexpectedResponses) console.log(`  - ${r.status} ${r.url}`);
}
if (consoleFatal.length) {
    console.log('Console errors:');
    for (const e of consoleFatal) console.log(`  - ${e}`);
}

fs.writeFileSync(path.join(outputDir, 'summary.json'), JSON.stringify({ results, badResponses, consoleErrors }, null, 2));

process.exit(failures.length || unexpectedResponses.length || consoleFatal.length ? 1 : 0);
