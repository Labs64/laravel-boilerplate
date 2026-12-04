// Takes the screenshots shown in the README from a running development
// installation with the sample data (make setup), in the light theme.
//
//   npm run screenshots                      against http://localhost
//   APP_URL=http://localhost:8080 npm run screenshots
//
// Needs Google Chrome. The pictures are written to assets/screenshots.
import { copyFile, mkdir } from 'node:fs/promises';
import { chromium } from 'playwright-core';

const base = (process.env.APP_URL || 'http://localhost').replace(/\/$/, '');
const directory = new URL('../assets/screenshots/', import.meta.url).pathname;
const publicDirectory = new URL('../public/images/', import.meta.url).pathname;

if (!['localhost', '127.0.0.1', '[::1]'].includes(new URL(base).hostname)) {
    console.error('Screenshots are taken from a local installation with the sample data.');
    process.exit(2);
}

await mkdir(directory, { recursive: true });
await mkdir(publicDirectory, { recursive: true });

const browser = await chromium.launch({ channel: process.env.SMOKE_BROWSER_CHANNEL || 'chrome' });
const page = await browser.newPage({ viewport: { width: 1440, height: 900 }, colorScheme: 'light' });
page.setDefaultTimeout(10000);

const shoot = async (name, path, ready) => {
    await page.goto(base + path, { waitUntil: 'networkidle' });
    await ready?.();
    // The development toolbar, the focus ring and the installation checks of this
    // machine (#doctor) do not belong in a picture.
    await page.addStyleTag({ content: '.phpdebugbar, #doctor { display: none !important; }' });
    await page.evaluate(() => document.activeElement?.blur());
    await page.screenshot({ path: `${directory}${name}.png` });
    console.log(`  ${name}.png`);
};

await shoot('sign-in', '/login');

await page.fill('#email', 'admin.laravel@local.local');
await page.fill('#password', 'admin');
await page.click('form button[type="submit"]');
await page.waitForURL((url) => !url.pathname.endsWith('/login'));

// The charts animate in for about a second.
await shoot('dashboard', '/admin', async () => { await page.locator('canvas').first().waitFor(); await page.waitForTimeout(1500); });
// The same picture is the one the landing page shows.
await copyFile(`${directory}dashboard.png`, `${publicDirectory}dashboard.png`);
await shoot('users', '/admin/users');
await shoot('account', '/account');
// A role with its permissions in groups, and who may open the area that also needs a plan.
await page.goto(`${base}/admin/roles`, { waitUntil: 'networkidle' });
const role = new URL(await page.locator('a.role-name', { hasText: /^authenticated$/ }).getAttribute('href')).pathname;
await shoot('role', role);
await shoot('permissions', '/admin/permissions?permission=members.view');

await browser.close();
