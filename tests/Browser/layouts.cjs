const { chromium } = require('playwright'),
    fs = require('fs');
if (process.env.RAVEN_CAPTURE) fs.mkdirSync('review', { recursive: true });
const entry = require('../../public/build/manifest.json')['resources/scripts/index.tsx'];
const user = {
    uuid: 'abc',
    username: 'tester',
    email: 'tester@example.com',
    language: 'en',
    root_admin: true,
    created_at: '2026-01-01',
    updated_at: '2026-01-01',
};
const server = {
    object: 'server',
    attributes: {
        status: null,
        name: 'Paper Survival',
        application: { name: 'PaperMC', artwork: 'paper', logo: '/logos/paper.png' },
        server_identifier: '12345678',
        identifier: '12345678',
        uuid: '12345678-1234-1234-1234-123456789012',
        internal_id: 1,
        node: 'Node',
        docker_image: 'example:1',
        invocation: 'java',
        sftp_details: { ip: 'demo', port: 2022 },
        limits: { cpu: 200, memory: 4096, disk: 4096 },
        feature_limits: { backups: 1, databases: 2, allocations: 2 },
        relationships: { allocations: { data: [{ attributes: { ip: '127.0.0.1', port: 25565, is_default: true } }] } },
    },
    meta: { is_server_owner: true },
};
const list = {
    object: 'list',
    data: [],
    meta: { pagination: { current_page: 1, total_pages: 1, total: 0, per_page: 50, count: 0, links: {} } },
};
(async () => {
    const browser = await chromium.launch({ channel: 'chrome', headless: true });
    try {
        const page = await browser.newPage();
        page.setDefaultTimeout(9000);
        await page.addInitScript(() => {
            if (location.pathname === '/auth/login/checkpoint')
                history.replaceState({ key: 'test', state: { token: 'test-challenge' } }, '');
            if (location.pathname === '/auth/password/reset/test')
                history.replaceState(null, '', '?email=tester%40example.com');
        });
        page.on('console', (msg) => {
            if (msg.type() === 'error' && !msg.text().includes('503'))
                console.log('Console error', msg.text().slice(0, 120));
        });
        const capture = async (name) => {
            if (process.env.RAVEN_CAPTURE) {
                await page.waitForTimeout(240);
                await page.screenshot({
                    path: 'review/interaction-' + name + page.viewportSize().width + '.jpg',
                    animations: 'disabled',
                });
            }
        };
        page.on('pageerror', (e) => {
            process.exitCode = 1;
            console.error(e.message);
        });
        await page.routeWebSocket('**/*', (ws) =>
            ws.onMessage((m) => {
                if (m.includes('auth')) {
                    ws.send(JSON.stringify({ event: 'auth success', args: [] }));
                    ws.send(JSON.stringify({ event: 'status', args: ['running'] }));
                }
                if (m.includes('send stats'))
                    ws.send(
                        JSON.stringify({
                            event: 'stats',
                            args: [
                                JSON.stringify({
                                    memory_bytes: 1476395008,
                                    cpu_absolute: 33.5,
                                    disk_bytes: 805306368,
                                    uptime: 3280000,
                                    network: { rx_bytes: 100000, tx_bytes: 200000 },
                                }),
                            ],
                        })
                    );
                if (m.includes('send logs'))
                    ws.send(
                        JSON.stringify({ event: 'console output', args: ['[Server thread/INFO] Ready for players.'] })
                    );
            })
        );
        const profile = {
            username: 'tester',
            name_first: 'Jamie',
            name_last: 'Rao',
            email: user.email,
            languages: { en: 'English' },
            language: 'en',
            gravatar: true,
            custom_avatar: false,
        };
        const fixture = {
            browser: 'Chrome 126',
            system: 'Windows 10 or 11',
            ip: '192.0.2.13',
            type: 'Desktop',
            remember: true,
            signed_in: '2026-12-10T16:30:00Z',
            last_active: new Date().toISOString(),
            method: 'Password + 2FA',
        };
        let devices = [
            { ...fixture, current: true, id: 'here', name: 'Work computer' },
            {
                ...fixture,
                current: false,
                id: 'there',
                ip: '192.0.2.14',
                name: null,
                type: 'Phone',
                system: 'iOS 17',
                browser: 'Safari 17',
                method: 'Passkey',
                remember: false,
                last_active: '2026-12-12T14:00:00Z',
            },
        ];
        page.on('requestfailed', (r) => {
            if (!r.failure()?.errorText.includes('ABORTED')) console.error('Request failed', r.url());
        });
        await page.route('**/*', (r) => {
            const req = r.request(),
                u = new URL(req.url()).pathname;
            if (req.isNavigationRequest())
                return r.fulfill({
                    contentType: 'text/html',
                    body:
                        '<!doctype html><html><head><meta name="theme-color" content="#111"><script src="/js/theme.js"></script>' +
                        entry.css.map((c) => '<link rel="stylesheet" href="/build/' + c + '">').join('') +
                        '</head><body><div id="app"></div><div id="modal-portal"></div><script>window.SiteConfiguration={name:"Northstar Hosting",locale:"en",recaptcha:{enabled:false,siteKey:""}};window.ravensrcUser=' +
                        (u.startsWith('/auth') ? 'undefined' : JSON.stringify(user)) +
                        '</script><script type="module" src="/build/' +
                        entry.file +
                        '"></script></body></html>',
                });
            if (/^\/(build|js)\//.test(u) && fs.existsSync('public' + u)) return r.fulfill({ path: 'public' + u });
            if (u.startsWith('/logos/')) return r.fulfill({ path: 'public' + u });
            if (u === '/profile/settings') {
                if (req.method() === 'PATCH') profile.username = req.postDataJSON().username;
                return r.fulfill({ json: profile });
            }
            if (u.startsWith('/profile/avatar') && req.method() === 'POST') {
                profile.custom_avatar = true;
                return r.fulfill({ status: 204 });
            }
            if (u === '/profile/devices') return r.fulfill({ json: devices });
            if (u === '/profile/devices/there') {
                if (req.method() === 'PATCH') devices[1].name = req.postDataJSON().name;
                if (req.method() === 'DELETE') devices = devices.slice(0, 1);
                return r.fulfill({ json: { signed_out: false } });
            }
            if (req.resourceType() === 'image') return r.fulfill({ path: 'public/avatar.svg' });
            let json = list;
            if (u === '/api/client/permissions')
                json = {
                    attributes: {
                        permissions: { startup: { description: 'Startup', keys: { command: 'Edit command' } } },
                    },
                };
            if (u === '/api/client' || u === '/api/client/')
                json = {
                    ...list,
                    meta: { pagination: { ...list.meta.pagination, total: 6, count: 6 } },
                    data: [
                        server,
                        ...[
                            ['Garrys Mod', 'gmod.svg'],
                            ['Rust', 'rust.png'],
                            ['Mumble Server', 'mumble.svg'],
                            ['Forge Minecraft', 'forge.png'],
                            ['Custom', ''],
                        ].map(([name, logo], i) => ({
                            ...server,
                            attributes: {
                                ...server.attributes,
                                application: { name, logo: logo ? '/logos/' + logo : null },
                                uuid: server.attributes.uuid + i,
                                name: name + ' #' + (i + 2),
                            },
                        })),
                    ],
                };
            if (/\/servers\/[\w-]+$/.test(u)) json = server;
            if (u.endsWith('/resources'))
                json = {
                    attributes: {
                        current_state: 'running',
                        resources: { memory_bytes: 1234567, cpu_absolute: 32, disk_bytes: 3000000 },
                    },
                };
            if (u.endsWith('/websocket')) json = { data: { socket: 'wss://panel.test/socket', token: 'mock' } };
            if (u.endsWith('/startup'))
                json = {
                    ...list,
                    meta: {
                        raw_startup_command: 'java',
                        startup_command: 'java',
                        docker_images: { java: 'example:1', jre: 'example:2' },
                    },
                };
            if (u.endsWith('/inbox'))
                json = {
                    unread: 1,
                    items: [
                        {
                            id: 1,
                            severity: 'info',
                            type: 'server',
                            title: 'Backup completed',
                            time: '2026-01-01',
                            url: '/account',
                        },
                    ],
                };
            if (u.endsWith('/activity'))
                json = {
                    ...list,
                    meta: { pagination: { ...list.meta.pagination, total: 2, count: 2 } },
                    data: (u.includes('/account/')
                        ? ['auth:login', 'user:password.change']
                        : ['server:power.start', 'server:file.write']
                    ).map((event, n) => ({
                        attributes: {
                            id: String(n),
                            event,
                            ip: '192.0.2.1',
                            properties: { source: 'Panel', details: { status: 'Complete' } },
                            has_additional_metadata: true,
                            timestamp: new Date(Date.now() - 1000 * (n + 1) * 3600).toISOString(),
                        },
                    })),
                };
            if (u.endsWith('/passkeys')) json = [];
            return r.fulfill({ json });
        });
        for (const [path, selector] of [
            ['/', '.machine'],
            ['/account', '.picture-actions'],
            ['/account/security', '.settings-sheet'],
            ['/account/devices', '.session-entry:first-of-type'],
            ['/server/12345678/overview', '.overview-stats'],
            ['/server/12345678', '.console-body'],
            ['/server/12345678/startup', '.command-editor'],
            ['/server/12345678/files', '.resource-tools'],
            ['/auth/login', '.passkey'],
            ['/auth/password', 'input'],
            ['/auth/login/checkpoint', '.auth h1:has-text("Two-factor authentication")'],
            ['/auth/password/reset/test', '.auth input'],
            ['/account/api', '.credentials'],
            ['/account/ssh', '.credentials'],
            ['/account/activity', 'nav'],
            ...['files/new', 'databases', 'schedules', 'users', 'backups', 'network', 'settings', 'activity'].map(
                (k) => ['/server/12345678/' + k, k === 'files/new' ? '.resource-tools' : '.section-title']
            ),
        ]) {
            if (process.env.RAVEN_AUTH_ONLY && !path.startsWith('/auth/')) continue;
            await page.setViewportSize({ width: 1440, height: 830 });
            await page.goto('https://panel.test' + path);
            try {
                await page.waitForSelector(selector);
                await page.waitForTimeout(280);
                if (path.endsWith('/files/new')) {
                    const mode = page.getByLabel('Syntax mode');
                    await mode.selectOption('text/javascript');
                    await page.waitForFunction(() => document.querySelector('.CodeMirror')?.CodeMirror.getMode().name === 'javascript');
                    await mode.selectOption('text/plain');
                    await page.waitForFunction(() => document.querySelector('.CodeMirror')?.CodeMirror.getMode().name === 'null');
                }
                if (path === '/') {
                    if (await page.locator('.panel-header .brand span').textContent() !== 'Northstar Hosting')
                        throw Error('Brand does not match organization');
                    if (await page.locator('input[placeholder="Search servers"]').count()) throw Error('Duplicate search');
                    const slot = page.locator('.machine-slot').first();
                    const pinOffset = () => slot.evaluate(el=>el.querySelector('.pin').getBoundingClientRect().y-el.querySelector('.machine').getBoundingClientRect().y);
                    const offset = await pinOffset();
                    await slot.hover();
                    await page.waitForTimeout(260);
                    if (Math.abs(await pinOffset()-offset)>0.5) throw Error('Pin separated on hover');
                    await page.getByRole('button', {name:'Search servers'}).click();
                    const search = page.locator('.server-finder input');
                    await search.fill('Paper');
                    await page.locator('.server-finder a').first().waitFor();
                    await capture('search');
                    await search.fill('');
                    await page.locator('.server-finder a').first().waitFor({state:'hidden'});
                    await page.keyboard.press('Escape');
                    await search.waitFor({state:'hidden'});
                    await page.getByLabel('Account menu').click();
                    await page.locator('.profile-menu section').waitFor();
                    await capture('menu');
                    await page.keyboard.press('Escape');
                    await page.locator('.profile-menu section').waitFor({ state: 'hidden' });
                    await page.locator('.bell').click();
                    await page.locator('.inbox-panel').waitFor();
                    await capture('inbox');
                    await page.keyboard.press('Escape');
                    await page.locator('.inbox-panel').waitFor({ state: 'hidden' });
                }
                if (path === '/account/activity') {
                    await page.getByLabel('View additional event metadata').first().click();
                    await page.getByText('Event details', { exact: true }).waitFor();
                    await capture('metadata');
                    await page.keyboard.press('Escape');
                }
                if (path.endsWith('/startup')) {
                    await page.getByText('Restore default', { exact: true }).click();
                    await page.getByText('Restore default command?', { exact: true }).waitFor();
                    await capture('restore');
                    await page.keyboard.press('Escape');
                    await page.getByText('Restore default command?', { exact: true }).waitFor({ state: 'hidden' });
                }
                if (path.endsWith('/databases')) {
                    await page.getByText('New Database', { exact: true }).click();
                    await page.getByText('Create new database', { exact: true }).waitFor();
                    await capture('database');
                    await page.keyboard.press('Escape');
                }
                if (path === '/auth/login' && (await page.locator('.passkey').isDisabled()))
                    throw new Error('Passkey disabled');
                for (const width of [1440, 768, 360]) {
                    await page.setViewportSize({ width, height: 830 });
                    for (const theme of ['dark', 'light']) {
                        await page.evaluate((t) => (document.documentElement.dataset.theme = t), theme);
                        await page.waitForTimeout(140);
                        if (
                            process.env.RAVEN_CAPTURE &&
                            ((width === 768 && theme === 'light') ||
                                (width === 1440 && theme === 'dark') ||
                                (width === 360 && theme === 'light'))
                        ) {
                            await page.screenshot({
                                path: 'review/client' + path.replaceAll('/', '-') + width + '.jpg',
                                quality: 80,
                                animations: 'disabled',
                            });
                        }
                        if (path.endsWith('/overview') && width === 360) {
                            await page.waitForTimeout(300);
                            await page.getByText('1.38 GiB', { exact: false }).first().waitFor();
                            if (
                                await page
                                    .locator('.graphs canvas')
                                    .evaluateAll(
                                        (items) =>
                                            items.length === 0 ||
                                            items.some((el) => el.getBoundingClientRect().right > innerWidth + 1)
                                    )
                            )
                                throw new Error('Graph outside mobile viewport');
                            if (theme === 'light' && process.env.RAVEN_CAPTURE)
                                await page.locator('.graphs').screenshot({ path: 'review/interaction-charts360.jpg' });
                        }
                        const foot = await page.locator('.panel-bottom').evaluate((el) => ({
                            bottom: el.getBoundingClientRect().bottom + scrollY,
                            end: document.documentElement.scrollHeight,
                        }));
                        if (Math.abs(foot.end - foot.bottom) > 2)
                            throw new Error('Footer gap ' + (foot.end - foot.bottom));
                        const scroll = await page.evaluate(() => document.documentElement.scrollWidth);
                        if (scroll > width + 1) throw new Error('Page overflow ' + width + ' ' + theme + ' ' + scroll);
                    }
                    if (path.includes('/server/') && (await page.locator('.server-state:visible').count()) !== 1)
                        throw Error('Expected one visible server status.');
                    if (width === 360 && path.includes('/server/')) {
                        await page.locator('.server-menu button').click();
                        await page.waitForSelector('.server-menu nav.expanded');
                        if (path.endsWith('/overview')) await capture('navigation');
                    }
                }
                if (path === '/account') {
                    await page.getByText('Edit profile', { exact: true }).click();
                    await page.locator('input[name=username]').fill('jamie');
                    await page.locator('input[name=password]').fill('test-only');
                    await capture('edit');
                    await page.getByText('Save profile').click();
                    await page.getByText('@jamie').waitFor();
                    await page.locator('.picture-edit input[type=file]').setInputFiles('public/logos/paper.png');
                    const crop = page.locator('.avatar-crop canvas');
                    await crop.hover();
                    await page.mouse.wheel(0, -180);
                    await page.locator('.crop-tools button[aria-label="Zoom out"]:enabled').waitFor();
                    const box = await crop.boundingBox();
                    const pixels = () => crop.evaluate(canvas => canvas.toDataURL());
                    const zoomed = await pixels();
                    await page.mouse.down();
                    await page.mouse.move(box.x + box.width * .7, box.y + box.height * .6, { steps: 5 });
                    await page.mouse.up();
                    if (zoomed === await pixels()) throw Error('Crop did not pan');
                    await capture('crop');
                    await page.getByText('Save picture').click();
                    await page.getByText('Picture saved.').waitFor();
                    await page.getByRole('link', { name: 'Activity', exact: true }).click();
                    await page.locator('.activity-tools').waitFor();
                    if (!(await page.locator('.account-menu nav').evaluate((el) => el.scrollLeft > 0)))
                        throw Error('Mobile account menu lost its scroll');
                }
                if (path === '/account/security') {
                    await page.getByText('Change password', { exact: true }).click();
                    await page.locator('#current_password').waitFor();
                    await capture('password');
                    await page.keyboard.press('Escape');
                    await page.locator('#current_password').waitFor({ state: 'hidden' });
                    await page.emulateMedia({ reducedMotion: 'reduce' });
                    await page.getByText('Add passkey', { exact: true }).click();
                    await page.locator('input[name=name]').waitFor();
                    await capture('passkey');
                    await page.keyboard.press('Escape');
                    await page.locator('input[name=name]').waitFor({ state: 'hidden' });
                    await page.emulateMedia({ reducedMotion: 'no-preference' });
                }
                if (path === '/account/devices') {
                    await page.getByText('Rename', { exact: true }).last().click();
                    await page.locator('input[name=name]').fill('Phone');
                    await page.getByText('Save name').click();
                    await page.getByText('Device renamed.').waitFor();
                    await page.getByText('Sign out', { exact: true }).last().click();
                    await page.locator('input[name=password]').fill('test-only');
                    await capture('revoke');
                    await page.getByText('Confirm sign out').click();
                    await page.getByText('1 signed in').waitFor();
                }
                console.log('OK', path);
            } catch (e) {
                process.exitCode = 1;
                console.error(path, e.message.slice(0, 110), (await page.locator('body').innerText()).slice(0, 130));
            }
        }
        if (process.env.RAVEN_CAPTURE) {
            await page.goto('https://panel.test/missing-page');
            await capture('missing');
            await page.setViewportSize({ width: 1440, height: 830 });
            await page.route(
                (url) => /^\/api\/client\/?$/.test(url.pathname),
                async (r) => {
                    await new Promise((res) => setTimeout(res, 1000));
                    return r.fulfill({ status: 503, json: { errors: [{ detail: 'Unable to fetch servers.' }] } });
                }
            );
            await page.goto('https://panel.test/');
            await capture('loading');
            await page.waitForTimeout(1200);
            await capture('failure');
        }
    } finally {
        await browser.close();
    }
})().catch((e) => {
    console.error(e);
    process.exitCode = 1;
});
