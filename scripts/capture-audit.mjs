import fs from 'node:fs';
import path from 'node:path';
import puppeteer from 'puppeteer-core';

const baseUrl = process.env.APP_URL ?? 'http://127.0.0.1:8000';
const chromePath = process.env.CHROME_PATH ?? '/usr/bin/chromium';
const outputDir = path.resolve(process.argv[2] ?? 'storage/screenshots');
const username = process.env.DEMO_USER ?? 'admin';
const password = process.env.DEMO_PASS ?? 'schoolPoint2026';

fs.mkdirSync(outputDir, { recursive: true });

const shots = [
    ['login', '/login', false, null],
    ['admin-dashboard', '/dashboard', true, null],
    ['admin-students', '/students', true, null],
    ['admin-fees', '/fees', true, null],
    ['admin-attendance', '/attendance', true, null],
    ['admin-reports', '/reports', true, null],
    ['teacher-dashboard', '/dashboard', true, 'teacher1'],
    ['teacher-attendance', '/teacher/attendance', true, 'teacher1'],
];

const browser = await puppeteer.launch({
    executablePath: chromePath,
    headless: true,
    args: ['--no-sandbox', '--disable-gpu'],
});

try {
    for (const [name, url, needsLogin, asUser] of shots) {
        const page = await browser.newPage();
        await page.setViewport({ width: 1440, height: 900, deviceScaleFactor: 1 });
        await page.emulateMediaFeatures([{ name: 'prefers-reduced-motion', value: 'reduce' }]);

        if (needsLogin) {
            await page.goto(`${baseUrl}/login`, { waitUntil: 'networkidle0' });
            const cookies = await page.cookies();
            if (cookies.length) {
                await page.deleteCookie(...cookies);
                await page.goto(`${baseUrl}/login`, { waitUntil: 'networkidle0' });
            }
            const user = asUser ?? username;
            const pass = asUser ? 'teacher2026' : password;
            await page.type('#username', user);
            await page.type('#password', pass);
            await Promise.all([
                page.waitForNavigation({ waitUntil: 'networkidle0' }),
                page.click('button[type="submit"]'),
            ]);
        }

        await page.goto(`${baseUrl}${url}`, { waitUntil: 'networkidle0' });
        await new Promise((r) => setTimeout(r, 300));
        await page.screenshot({ path: path.join(outputDir, `${name}.png`), fullPage: true });
        console.log(`captured ${name}`);
        await page.close();
    }
} finally {
    await browser.close();
}
