// Browser smoke test: signs in and clicks through a running installation.
// Rendered HTML can look right while nothing responds, which only a real
// browser notices.
//
//   npm run smoke                      against http://localhost
//   APP_URL=http://localhost:8080 npm run smoke
//
// Needs a development installation with the sample data (make setup, or
// composer setup) and Google Chrome. It creates and removes one role.
import { createHmac } from 'node:crypto';
import AxeBuilder from '@axe-core/playwright';
import { chromium } from 'playwright-core';

const base = (process.env.APP_URL || 'http://localhost').replace(/\/$/, '');
// The sample administrator created by the database seeder.
const email = process.env.SMOKE_EMAIL || 'admin.laravel@local.local';
const password = process.env.SMOKE_PASSWORD || 'admin';

if (!['localhost', '127.0.0.1', '[::1]'].includes(new URL(base).hostname) && !process.env.SMOKE_PASSWORD) {
    console.error('Set SMOKE_EMAIL and SMOKE_PASSWORD to test a remote installation.');
    process.exit(2);
}

const browser = await chromium.launch({ channel: process.env.SMOKE_BROWSER_CHANNEL || 'chrome' });
const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
const page = await context.newPage();
page.setDefaultTimeout(10000);

const errors = [];
let expectedFailure = false;
// Chrome reports this when one navigation interrupts the theme's page transition.
const noteError = (text) => {
    if (!expectedFailure && !text.includes('Transition was aborted')) {
        errors.push(`${page.url()}: ${text}`);
    }
};
page.on('pageerror', (error) => noteError(error.message));
page.on('console', (message) => message.type() === 'error' && noteError(message.text()));

let failed = 0;

async function check(name, run) {
    try {
        await run();
        console.log(`  ok    ${name}`);
    } catch (error) {
        failed += 1;
        console.log(`  FAIL  ${name}\n        ${error.message.split('\n')[0]}`);
    }
}

const expect = (condition, message) => {
    if (!condition) {
        throw new Error(message);
    }
};

// Accessibility: axe-core checks the page as rendered (contrast, labels, names,
// landmarks) and the check fails on serious and critical findings.
const expectAccessible = async (paths) => {
    const findings = [];
    for (const path of paths) {
        await page.goto(base + path, { waitUntil: 'networkidle' });
        // Laravel Debugbar shows in development only and is not part of the application.
        const { violations } = await new AxeBuilder({ page }).exclude('.phpdebugbar').analyze();
        for (const violation of violations.filter((v) => ['serious', 'critical'].includes(v.impact))) {
            const targets = violation.nodes.slice(0, 3).map((node) => node.target.join(' ')).join(', ');
            findings.push(`${path}: ${violation.id} (${violation.impact}) at ${targets}`);
        }
    }
    expect(findings.length === 0, findings.join('\n        '));
};

const visit = (path) => page.goto(base + path, { waitUntil: 'load' });

// The code an authenticator app shows for a secret (RFC 6238: SHA-1, 30 seconds, 6 digits).
const totp = (secret) => {
    const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    const bytes = [];
    let bits = '';
    for (const character of secret.replace(/=+$/, '')) {
        bits += alphabet.indexOf(character).toString(2).padStart(5, '0');
    }
    for (let i = 0; i + 8 <= bits.length; i += 8) {
        bytes.push(parseInt(bits.slice(i, i + 8), 2));
    }
    const counter = Buffer.alloc(8);
    counter.writeBigUInt64BE(BigInt(Math.floor(Date.now() / 30000)));
    const hash = createHmac('sha1', Buffer.from(bytes)).update(counter).digest();
    const offset = hash[hash.length - 1] & 0xf;
    const value = ((hash[offset] & 0x7f) << 24) | (hash[offset + 1] << 16) | (hash[offset + 2] << 8) | hash[offset + 3];

    return String(value % 1000000).padStart(6, '0');
};

const signInWithPassword = async () => {
    await visit('/login');
    await page.fill('#email', email);
    await page.fill('#password', password);
    await page.click('form button[type="submit"]');
    await page.waitForURL((url) => !url.pathname.endsWith('/login'));
};

// Changing security settings asks for the password again.
const confirmPasswordIfAsked = async () => {
    if (new URL(page.url()).pathname.endsWith('/user/confirm-password')) {
        await page.fill('#password', password);
        await page.click('form button[type="submit"]');
        await page.waitForURL((url) => !url.pathname.endsWith('/user/confirm-password'));
    }
};

const signOutFromAccountPage = async () => {
    await visit('/account');
    // Signing out is in the user menu of the application shell.
    await page.locator('.user-menu summary').click();
    await page.locator('#logout-form button[type="submit"]').click();
    await page.waitForURL((url) => url.pathname === '/' || url.pathname === '/login');
};
const roleName = `smoke-${Date.now()}`;
const noteTitle = `Smoke note ${Date.now()}`;
// A row of the table engine (announcements), and a role on the roles screen.
const row = () => page.locator('table[data-datatable] tbody tr', { hasText: noteTitle });
const roleRow = () => page.locator('[data-role-row]', { hasText: roleName });

await check('a password can be revealed before signing in', async () => {
    await visit('/login');
    const input = page.locator('#password');
    const reveal = page.locator('.password-field .password-reveal').first();

    await reveal.click();
    expect(await input.getAttribute('type') === 'text', 'the password was not revealed');
    await reveal.click();
    expect(await input.getAttribute('type') === 'password', 'the password stayed revealed');
});

await check('sign in', async () => {
    await visit('/login');
    await page.fill('#email', email);
    await page.fill('#password', password);
    await page.click('form button[type="submit"]');
    await page.waitForURL((url) => !url.pathname.endsWith('/login'));
});

await check('dashboard draws its charts or says why not', async () => {
    await visit('/admin');
    // A chart, or the sentence that replaces an empty or one-value chart.
    for (const card of ['#log_activity', '#registration_usage']) {
        await page.locator(`${card} [data-chart] canvas, ${card} [data-note]:visible`).first().waitFor();
    }
    expect(!(await page.locator('[data-error]:visible').count()), 'a statistics error is shown');
});

await check('the dashboard lists only the sign-in sources in use and asks for dates only when custom', async () => {
    await visit('/admin');
    await page.waitForFunction(() => ![...document.querySelectorAll('#registration_usage [data-count]')].some((cell) => cell.textContent.trim() === '–'));

    const visible = page.locator('#registration_usage tbody tr:visible');
    expect(await visible.count() > 0, 'no sign-in source is listed');
    for (const row of await visible.all()) {
        expect((await row.locator('[data-count]').textContent()).trim() !== '0', 'a source with no accounts is listed');
    }

    expect(!(await page.locator('[data-range-dates]').isVisible()), 'the dates show before "Custom" is chosen');
    await page.selectOption('[data-range-preset]', 'custom');
    expect(await page.locator('[data-range-dates]').isVisible(), 'the dates stay hidden for "Custom"');
    await page.selectOption('[data-range-preset]', 'week');
    expect(!(await page.locator('[data-range-dates]').isVisible()), 'the dates stay after leaving "Custom"');
});

await check('theme switch changes the theme', async () => {
    const theme = () => page.getAttribute('html', 'data-theme');
    const before = await theme();
    await page.click('.theme-toggle');
    expect((await theme()) !== before, 'the theme did not change');
    await page.click('.theme-toggle');
});

await check('sidebar collapses', async () => {
    await page.click('.sidebar-toggle');
    expect(await page.locator('body.sidebar-rail').count(), 'no rail mode');
    await page.click('.sidebar-toggle');
});

await check('guided tour opens, and finishing it is remembered', async () => {
    await page.click('.guided-tour');
    await page.locator('.gc-tooltip').first().waitFor();

    // Walk to the last step: stopping there counts as finishing.
    const steps = await page.evaluate(() => JSON.parse(document.getElementById('guided-tour-steps').dataset.steps)
        .filter((step) => !step.element || document.querySelector(step.element)).length);

    for (let step = 1; step < steps; step++) {
        await page.keyboard.press('ArrowRight');
        await page.waitForTimeout(400);
    }

    // The tour finishes only once it has settled on its last step.
    await page.waitForTimeout(600);
    await Promise.all([
        page.waitForResponse((response) => response.url().includes('/tours/')).then((response) => expect(response.status() === 204, `the tour was answered with ${response.status()}`)),
        page.keyboard.press('Escape'),
    ]);
    expect(await page.locator('.guided-tour[data-new]').count() === 0, 'the tour is still marked as new');

    await visit('/admin');
    expect(await page.locator('#guided-tour-steps[data-completed]').count() === 1, 'the finished tour was not remembered');
});

await check('each page has its own tour', async () => {
    await visit('/admin/users');
    await page.click('.guided-tour');
    await page.locator('.gc-tooltip', { hasText: 'Find users' }).waitFor();
    await page.keyboard.press('Escape');

    await visit('/admin/activity');
    expect(await page.locator('.guided-tour').count() === 0, 'a page without a tour offers one');
});

await check('a beacon opens a tip about what needs the user', async () => {
    await visit('/account');
    if (await page.locator('#account-two-factor form[action*="two-factor"] button', { hasText: 'Turn on' }).count() === 0) {
        return; // Two-factor authentication is already on: no beacon is due.
    }
    if (await page.locator('#guided-tour-steps[data-completed]').count()) {
        return; // Beacons stop once the page's tour is finished.
    }
    await page.locator('.gc-beacon').first().click();
    await page.locator('.gc-tooltip', { hasText: 'Turn on two-factor authentication' }).waitFor();
    await page.keyboard.press('Escape');
});

await check('command palette finds a page and opens it', async () => {
    await page.keyboard.press('Control+k');
    await page.locator('.cmdk-input').fill('permissions');
    await page.keyboard.press('Enter');
    await page.waitForURL('**/admin/permissions');
});

await check('command palette does not run script links', async () => {
    // Page data with a "javascript:" address, as if something had slipped into it.
    await page.route(`${base}/admin`, async (route) => {
        const response = await route.fetch();
        const html = (await response.text()).replace(
            '"pages":[',
            '"pages":[{"label":"Poisoned link","section":"Test","href":"javascript:window.poisoned=true","external":false},',
        );
        await route.fulfill({ response, body: html });
    });
    await visit('/admin');
    await page.keyboard.press('Control+k');
    await page.locator('.cmdk-input').fill('poisoned');
    await page.locator('.cmdk-item', { hasText: 'Poisoned link' }).waitFor();
    await page.keyboard.press('Enter');
    await page.waitForTimeout(500);
    const ran = await page.evaluate(() => window.poisoned === true);
    await page.unroute(`${base}/admin`);
    expect(!ran, 'the script in the link ran');
});

await check('user search narrows the list', async () => {
    await visit('/admin/users');
    await page.fill('input[name="q"]', email);
    await page.keyboard.press('Enter');
    await page.waitForURL('**q=**');
    expect((await page.locator('table tbody tr').count()) === 1, 'expected exactly one user');
});

await check('a role is created with a permission and a person', async () => {
    await visit('/admin/roles/create');
    await page.fill('input[name="name"]', roleName);
    await page.fill('input[name="description"]', 'Made by the browser test');
    await page.check('input[name="permissions[]"][value="announcements.view"]');
    await page.click('#permissions button[type="submit"]');
    await page.waitForURL('**/admin/roles/*/edit');
    await page.fill('#emails', process.env.SMOKE_USER_EMAIL ?? 'demo.laravel@local.local');
    await page.click('.members-add button[type="submit"]');
    await page.locator('.members-list', { hasText: process.env.SMOKE_USER_EMAIL ?? 'demo.laravel@local.local' }).waitFor();
});

await check('a level grants a group, and a sensitive grant asks before saving', async () => {
    await page.click('[data-perm-group="monitoring"] .level[data-level="view"]');
    expect(await page.isChecked('input[value="logs.view"]'), 'the level did not tick the group');
    expect((await page.textContent('[data-diff-summary]')).includes('sensitive'), 'the change is not summed up');
    await page.click('#permissions button[type="submit"]');
    await page.locator('.modal-dialog').waitFor();
    await page.locator('.modal-footer .btn-ghost').click();
    await page.locator('.modal-dialog').waitFor({ state: 'detached' });
    await page.click('[data-diff-reset]');
    expect(!(await page.isChecked('input[value="logs.view"]')), 'undo did not restore the permissions');
});

await check('the permissions overview answers who can do what', async () => {
    await visit('/admin/permissions?permission=announcements.view');
    await page.locator('.who-roles', { hasText: roleName }).waitFor();
    await page.fill('#who-filter', 'logs');
    expect(await page.locator('[data-filter-item*="announcements.view"]').isHidden(), 'the filter did not narrow the list');
});

await check('the role list finds the role by its description', async () => {
    await visit('/admin/roles?q=browser+test');
    await roleRow().waitFor();
    expect(!(await page.locator('[data-role-row="administrator"]').count()), 'the search did not filter');
});

await check('deleting a role asks first, and cancelling keeps it', async () => {
    await roleRow().getByRole('link', { name: 'Open' }).click();
    await page.locator('#delete button').click();
    await page.locator('.modal-dialog').waitFor();
    await page.locator('.modal-footer .btn-ghost').click();
    await page.locator('.modal-dialog').waitFor({ state: 'detached' });
    await visit('/admin/roles');
    await roleRow().waitFor();
});

await check('confirming deletes the role', async () => {
    await roleRow().getByRole('link', { name: 'Open' }).click();
    await page.locator('#delete button').click();
    await Promise.all([page.waitForEvent('load'), page.locator('.modal-footer .btn-danger').click()]);
    await page.waitForURL('**/admin/roles');
    expect(!(await roleRow().count()), 'the role is still listed');
});

await check('an announcement is created on a screen of the table engine', async () => {
    await visit('/admin/announcements/create');
    await page.fill('input[name="title"]', noteTitle);
    await page.fill('textarea[name="body"]', 'Written by the browser test.');
    await page.click('main form button[type="submit"]');
    await page.waitForURL('**/admin/announcements');
});

await check('the table loads rows and searches on the server', async () => {
    await row().waitFor();
    await page.locator('.dt-search input').fill(noteTitle);
    await row().waitFor();
    await page.locator('table[data-datatable] tbody tr', { hasText: 'How areas work' }).waitFor({ state: 'detached' });
});

await check('table texts come from the page, so that they can be translated', async () => {
    const translate = async (route) => {
        const response = await route.fetch();
        const body = (await response.text())
            .replace(/"searchLabel":"[^"]*"/, '"searchLabel":"Tabelle durchsuchen"')
            .replace(/"search":"[^"]*"/, '"search":"Suche"')
            .replace(/"info":"[^"]*"/, '"info":"Zeige _START_ bis _END_ von _TOTAL_"');
        await route.fulfill({ response, body });
    };

    const listPage = (url) => url.pathname === '/admin/announcements';

    await page.route(listPage, translate);

    try {
        await visit('/admin/announcements');
        await page.locator('.dt-search input[placeholder="Suche"][aria-label="Tabelle durchsuchen"]').waitFor();
        await page.locator('.dt-info', { hasText: 'Zeige' }).waitFor();
    } finally {
        await page.unroute(listPage, translate);
    }
});

await check('the list can be exported', async () => {
    const [download] = await Promise.all([page.waitForEvent('download'), page.click('[data-export-btn]')]);
    expect(download.suggestedFilename().endsWith('.csv'), 'not a CSV file');
});

await check('deleting a row asks first, and cancelling keeps it', async () => {
    await row().getByRole('button').click();
    await page.locator('.modal-dialog').waitFor();
    await page.locator('.modal-footer .btn-ghost').click();
    await page.locator('.modal-dialog').waitFor({ state: 'detached' });
    await visit('/admin/announcements');
    await row().waitFor();
});

await check('confirming deletes the row', async () => {
    await row().getByRole('button').click();
    await Promise.all([page.waitForEvent('load'), page.locator('.modal-footer .btn-danger').click()]);
    await page.locator('table[data-datatable] tbody tr', { hasText: 'How areas work' }).waitFor();
    expect(!(await row().count()), 'the announcement is still listed');
});

await check('account page saves a new name', async () => {
    await visit('/account');
    const original = await page.inputValue('input[name="name"]');
    await page.fill('input[name="name"]', 'Smoke Name');
    await page.click('form[action$="/account"] button[type="submit"]');
    await page.getByText('Your profile has been saved.').waitFor();
    expect((await page.inputValue('input[name="name"]')) === 'Smoke Name', 'the new name is not shown');

    await page.fill('input[name="name"]', original);
    await page.click('form[action$="/account"] button[type="submit"]');
    await page.getByText('Your profile has been saved.').waitFor();
});

await check('the account page has a tour', async () => {
    await visit('/account');
    await page.click('.guided-tour');
    await page.locator('.gc-tooltip').first().waitFor();
    await page.keyboard.press('Escape');
});

await check('deleting the account asks first', async () => {
    await visit('/account');
    // A wrong password, so nothing is deleted even if no question is asked.
    await page.click('#delete-fold > summary');
    await page.fill('#delete_password', 'not-the-password');
    await page.click('form[data-confirm] button[type="submit"]');
    await page.getByRole('dialog').getByRole('button', { name: 'Cancel' }).click();
    await page.getByRole('dialog').waitFor({ state: 'hidden' });
    expect(new URL(page.url()).pathname.endsWith('/account'), 'the account page was left');
});

// The membership screen exists only while licensing is on (NETLICENSING_ENABLED).
const licensingPages = (await page.request.get(base + '/admin/membership')).status() === 200 ? ['/admin/membership'] : [];

await check('every admin page fits a phone screen', async () => {
    await page.setViewportSize({ width: 390, height: 800 });

    for (const path of ['/', '/account', '/admin', '/admin/users', '/admin/roles', '/admin/roles/create', '/admin/permissions', ...licensingPages]) {
        await page.goto(base + path, { waitUntil: 'networkidle' });
        const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
        expect(overflow <= 0, `${path} is ${overflow}px too wide`);
    }

    await page.setViewportSize({ width: 1440, height: 900 });
});

await check('admin pages have no serious accessibility findings', async () => {
    await expectAccessible(['/', '/account', '/admin', '/admin/users', '/admin/roles', '/admin/roles/create', '/admin/permissions', ...licensingPages, '/admin/activity']);
});

// On a phone the top bar hides its button labels: they must stay names for screen readers.
await check('pages have no serious accessibility findings on a phone', async () => {
    await page.setViewportSize({ width: 390, height: 800 });
    try {
        await expectAccessible(['/home', '/account', '/admin', '/admin/users']);
    } finally {
        await page.setViewportSize({ width: 1440, height: 900 });
    }
});

await check('missing pages use the themed error page', async () => {
    expectedFailure = true;
    const response = await visit('/does-not-exist');
    expect(response.status() === 404, `status ${response.status()}`);
    // Debug mode shows Laravel's own page for server errors, not for 404.
    await page.locator('.error-page').waitFor();
    expectedFailure = false;
});

await check('a user lands on their home page with their areas and no administration', async () => {
    // The sample user of a development installation (make setup).
    await signOutFromAccountPage();
    await visit('/login');
    await page.fill('#email', process.env.SMOKE_USER_EMAIL || 'demo.laravel@local.local');
    await page.fill('#password', process.env.SMOKE_USER_PASSWORD || 'demo');
    await page.click('form button[type="submit"]');
    await page.waitForURL((url) => !url.pathname.endsWith('/login'));
    expect(new URL(page.url()).pathname === '/home', `landed on ${page.url()}`);
    await page.locator('#home-areas .area-card').first().waitFor();
    expect(await page.locator('#sidebar a[href$="/admin"]').count() === 0, 'a user sees the admin dashboard in the sidebar');
    await signOutFromAccountPage();
    await signInWithPassword();
});

await check('sign out ends the session', async () => {
    await visit('/admin');
    await page.click('.user-menu summary');
    await page.click('.user-menu button[type="submit"]');
    await page.waitForURL((url) => url.pathname === '/' || url.pathname === '/login');
    await visit('/admin');
    expect(page.url().endsWith('/login'), 'still signed in');
});

await check('public pages have no serious accessibility findings', async () => {
    await expectAccessible(['/', '/login', '/register', '/password/reset']);
});

await check('the sign-in page offers a passkey', async () => {
    await visit('/login');
    await page.locator('[data-passkey-login]').waitFor({ state: 'visible' });
});

await check('a passkey can be added, used to sign in and removed', async () => {
    // Chrome's virtual authenticator answers the passkey prompts.
    const cdp = await page.context().newCDPSession(page);
    await cdp.send('WebAuthn.enable');
    const { authenticatorId } = await cdp.send('WebAuthn.addVirtualAuthenticator', {
        options: {
            protocol: 'ctap2',
            transport: 'internal',
            hasResidentKey: true,
            hasUserVerification: true,
            isUserVerified: true,
            automaticPresenceSimulation: true,
        },
    });
    const name = `smoke-key-${Date.now()}`;
    const entry = page.locator('#account-passkeys .account-provider', { hasText: name });

    try {
        await signInWithPassword();
        await visit('/account');
        await page.fill('#passkey_name', name);
        await page.click('[data-passkey-register] button[type="submit"]');
        // The first attempt sends the user to confirm the password, and back.
        await page.waitForURL((url) => url.pathname.endsWith('/user/confirm-password'));
        await confirmPasswordIfAsked();
        // One submit asks for one passkey: a second request would replace the
        // challenge in the session, and the first answer would fail.
        let optionRequests = 0;
        const countOptions = (request) => request.url().includes('/user/passkeys/options') && optionRequests++;
        page.on('request', countOptions);
        await page.fill('#passkey_name', name);
        await page.click('[data-passkey-register] button[type="submit"]');
        await entry.waitFor();
        page.off('request', countOptions);
        expect(optionRequests === 1, `one submit asked for ${optionRequests} passkeys`);

        await signOutFromAccountPage();
        await visit('/login');
        await page.click('[data-passkey-login]');
        await page.waitForURL((url) => !url.pathname.endsWith('/login'));
    } finally {
        // Leave nothing behind, even when a step failed.
        await visit('/account');
        if (page.url().endsWith('/login')) {
            await signInWithPassword();
            await visit('/account');
        }
        if (await entry.count()) {
            await entry.getByRole('button', { name: 'Remove' }).click();
            await page.getByRole('dialog').getByRole('button', { name: 'Remove' }).click();
            await confirmPasswordIfAsked();
            if (await entry.count()) {
                await entry.getByRole('button', { name: 'Remove' }).click();
                await page.getByRole('dialog').getByRole('button', { name: 'Remove' }).click();
            }
            await entry.waitFor({ state: 'detached' });
        }
        await cdp.send('WebAuthn.removeVirtualAuthenticator', { authenticatorId });
        await signOutFromAccountPage();
    }
});

await check('two-factor authentication can be turned on, asks for a code, and turned off', async () => {
    const card = page.locator('#account-two-factor');
    let recoveryCode = null;

    try {
        await signInWithPassword();
        await visit('/account');
        // The first attempt sends the user to confirm the password, and back.
        await card.getByRole('button', { name: 'Turn on' }).click();
        await page.waitForURL((url) => url.pathname.endsWith('/user/confirm-password'));
        await confirmPasswordIfAsked();
        await card.getByRole('button', { name: 'Turn on' }).click();
        await page.locator('#two_factor_code').waitFor();

        const secret = (await card.locator('code').first().innerText()).trim();
        await page.fill('#two_factor_code', totp(secret));
        await card.getByRole('button', { name: 'Confirm' }).click();
        await card.locator('.recovery-codes code').first().waitFor();
        recoveryCode = (await card.locator('.recovery-codes code').first().innerText()).trim();

        await signOutFromAccountPage();
        await visit('/login');
        await page.fill('#email', email);
        await page.fill('#password', password);
        await page.click('form button[type="submit"]');
        await page.waitForURL((url) => url.pathname.endsWith('/two-factor-challenge'));
        await page.locator('summary').click();
        await page.fill('#recovery_code', recoveryCode);
        await page.click('form button[type="submit"]');
        await page.waitForURL((url) => !url.pathname.endsWith('/two-factor-challenge'));
    } finally {
        // Leave the account as it was, even when a step failed.
        await visit('/account');
        if (page.url().endsWith('/login')) {
            await signInWithPassword();
        }
        for (let attempt = 0; attempt < 3; attempt++) {
            await visit('/account');
            if (await card.getByRole('button', { name: 'Turn on' }).count()) {
                break;
            }
            await card.getByRole('button', { name: /Turn off|Cancel/ }).click();
            if (await page.getByRole('dialog').count()) {
                await page.getByRole('dialog').getByRole('button', { name: 'Turn off' }).click();
            }
            await page.waitForTimeout(800);
            await confirmPasswordIfAsked();
        }
        await card.getByRole('button', { name: 'Turn on' }).waitFor();
    }
    expect(recoveryCode !== null, 'two-factor authentication was not turned on');
});

await check('no JavaScript errors', async () => {
    expect(errors.length === 0, errors.join(' | '));
});

await browser.close();

console.log(failed ? `\n${failed} check(s) failed` : '\nAll checks passed');
process.exit(failed ? 1 : 0);
