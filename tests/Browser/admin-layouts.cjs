const { chromium } = require('playwright'),
    fs = require('fs');
function fail(page, message) {
    process.exitCode = 1;
    console.error(page, message.slice(0, 100));
}
const pages = JSON.parse(fs.readFileSync(0, 'utf8'));
const css = require('../../public/build/manifest.json')['resources/styles/admin.css'].file;
(async () => {
    const b = await chromium.launch({ channel: 'chrome', headless: true });
    try {
        let list = Object.keys(pages).sort((a, b) => a.length - b.length);
        await Promise.all(
            [0, 1].map(async () => {
                const p = await b.newPage();
                let key;
                p.setDefaultTimeout(4500);
                p.on('pageerror', (e) => fail(key, e.message));
                p.on('console', (m) => {
                    if (m.type() === 'error') fail(key, m.text());
                });
                p.on('requestfailed', (r) => {
                    if (!r.failure()?.errorText.includes('ABORTED')) fail(key, 'Request failed');
                });
                await p.route('**/*', (r) => {
                    const u = new URL(r.request().url()).pathname;
                    if (r.request().isNavigationRequest())
                        return r.fulfill({
                            contentType: 'text/html',
                            body: pages[key].replaceAll(/build\/assets\/admin-[\w-]+\.css/g, 'build/' + css),
                        });
                    if (fs.existsSync('public' + u) && fs.statSync('public' + u).isFile())
                        return r.fulfill({ path: 'public' + u });
                    if (u.startsWith('/profile')) return r.fulfill({ path: 'public/avatar.svg' });
                    return r.fulfill({ json: {} });
                });
                while (list.length) {
                    key = list.shift();
                    await p.setViewportSize({ width: 1320, height: 860 });
                    await p.goto('https://panel.test/' + key.replaceAll('-', '/'));
                    await p.waitForTimeout(340);
                    if (
                        await p.evaluate(
                            () =>
                                document.querySelector('h1').getBoundingClientRect().left <
                                document.querySelector('.main-sidebar').getBoundingClientRect().right
                        )
                    )
                        fail(key, 'Sidebar overlaps title');

                    const exercise = async () => {
                        for (const open of await p.locator('[data-open]:visible').all()) {
                            await open.click();
                            await p.locator('dialog.drawer[open]').waitFor();
                            const combo = p.locator('dialog[open] .select2-selection').first();
                            if (await combo.isVisible()) {
                                await combo.click();
                                await p.locator('dialog[open] .select2-dropdown').waitFor();
                                await combo.click();
                            }
                            await p.keyboard.press('Escape');
                            if (await p.locator('dialog[open]').count()) await p.keyboard.press('Escape');
                        }
                        const steps = p.locator('.setup-nav button');
                        for (let i = 0; i < (await steps.count()); i++) {
                            await steps.nth(i).click();
                            if (key === 'admin-servers-new' && i === 1) {
                                for (const toggle of await p.locator('[data-limit]').all()) {
                                    const field = p.locator('#' + (await toggle.getAttribute('data-limit')));
                                    const name = await field.getAttribute('name');
                                    const values = () =>
                                        p.evaluate(
                                            (key) => new FormData(document.querySelector('[data-setup]')).getAll(key),
                                            name
                                        );
                                    await toggle.uncheck();
                                    await field.fill('512');
                                    await toggle.check();
                                    const submitted = await values();
                                    if (submitted.length !== 1 || submitted[0] !== (name === 'swap' ? '-1' : '0'))
                                        throw Error('Invalid unlimited value for ' + name);
                                    await toggle.uncheck();
                                    if ((await values())[0] !== '512') throw Error('Lost limit for ' + name);
                                }
                            }
                            if (key === 'admin-servers-new' && i === 2) {
                                const options = p.locator('.egg-card input[type=radio]');
                                if ((await options.count()) > 1) {
                                    await options.first().check();
                                    await p.locator('#pDefaultContainerCustom').fill('example/image:test');
                                    await options.nth(1).check();
                                    if (await p.locator('#pDefaultContainerCustom').inputValue())
                                        throw Error('Image override carried to another egg');
                                    await options.first().check();
                                    if (
                                        (await p
                                            .locator('.egg-card:has(:checked) #pDefaultContainerCustom')
                                            .inputValue()) !== 'example/image:test'
                                    )
                                        throw Error('Image override lost');
                                }
                            }
                            if (!(await p.locator('[data-step]:visible').count())) throw Error('Empty step');
                            if (
                                (i + 1 === (await steps.count())) !==
                                (await p.locator('.commit [type=submit]').isVisible())
                            )
                                throw Error('Unexpected submit state');
                        }
                        if (await steps.count()) await steps.first().click();
                        const sort = p.locator('.sort-trigger').first();
                        if (await sort.isVisible()) {
                            await sort.click();
                            await sort.click();
                        }
                        const filter = p.locator('[data-find]').first();
                        if (await filter.isVisible()) {
                            await filter.fill('no-match-example');
                            await filter.clear();
                        }
                        const summary = p.locator('main summary').first();
                        if (await summary.isVisible()) {
                            await summary.click();
                            await summary.click();
                        }
                        const jump = p.locator('.chapters button').last();
                        if (await jump.isVisible()) await jump.click();
                        if (key === 'admin-api-new') {
                            for (const level of ['rw', 'r', 'n']) {
                                await p.locator('[data-grant=' + level + ']').click();
                                if (await p.locator('[data-level=' + level + ']:not(:checked)').count())
                                    throw Error('Grant failed');
                            }
                        }
                        if (key.endsWith('-delete')) {
                            await p.locator('#deletebtn').click();
                            await p.locator('dialog.prompt').waitFor();
                            await p.keyboard.press('Escape');
                        }
                        await p.evaluate(() => window.scrollTo(0, 0));
                    };
                    try {
                        await exercise();
                    } catch (error) {
                        fail(key, error.message);
                    }
                    if (key === 'admin') {
                        await p.keyboard.press('Control+k');
                        await p.locator('#jump').waitFor();
                        await p.keyboard.press('Escape');
                    }
                    if (key === 'admin-themes') {
                        await p.setViewportSize({ width: 1100, height: 460 });
                        const shifts = await p.evaluate(async () => {
                            const logo = document.querySelector('.brand svg'),
                                x = logo.getBoundingClientRect().x;
                            let largest = 0;
                            for (let i = 0; i < 8; i++) {
                                document.querySelector('.sidebar-toggle').click();
                                await new Promise((r) => setTimeout(r, 45));
                                largest = Math.max(largest, Math.abs(logo.getBoundingClientRect().x - x));
                            }
                            return largest;
                        });
                        if (shifts > 1) throw Error('Sidebar logo moved');
                        await p.waitForTimeout(300);
                        await p.locator('.main-sidebar .sidebar').evaluate((el) => (el.scrollTop = el.scrollHeight));
                        await p.waitForTimeout(100);
                        await p.reload();
                        await p.waitForTimeout(400);
                        const [top, , , bottom] = await p.evaluate(() => {
                            let el = document.querySelector('.main-sidebar .sidebar'),
                                a = el.querySelector('[aria-current]');
                            return [el.scrollTop, el.scrollHeight, el.clientHeight, a?.getBoundingClientRect().bottom];
                        });
                        if (top <= 0 || !bottom || bottom > 460)
                            throw Error('Selected navigation item scrolled out of view');
                        await p.locator('.sidebar-toggle').click();
                        await p.waitForTimeout(360);
                        await p.reload();
                        await p.waitForTimeout(250);
                        if (!(await p.locator('body').evaluate((el) => el.classList.contains('sidebar-collapse'))))
                            throw Error('Collapsed state lost');
                        await p.locator('.sidebar-toggle').click();
                        await p.waitForTimeout(330);
                    }
                    for (const [width, theme] of [
                        [1320, 'dark'],
                        [1320, 'light'],
                        [768, 'dark'],
                        [768, 'light'],
                        [390, 'dark'],
                        [390, 'light'],
                    ]) {
                        await p.setViewportSize({ width, height: 860 });
                        await p.evaluate((t) => (document.documentElement.dataset.theme = t), theme);
                        await p.waitForTimeout(165);
                        if (width === 390 && theme === 'dark') {
                            await p.locator('.sidebar-toggle').click();
                            if (!(await p.locator('body.sidebar-open').count()))
                                fail(key, 'Mobile sidebar did not open');
                            await p.keyboard.press('Escape');
                        }
                        const [spill, gap] = await p.evaluate(() => [
                            document.documentElement.scrollWidth - innerWidth,
                            document.documentElement.scrollHeight -
                                document.querySelector('.main-footer').getBoundingClientRect().bottom -
                                scrollY,
                        ]);
                        if (spill > 2 || Math.abs(gap) > 3)
                            throw Error([key, width, 'horizontal overflow', spill, 'footer gap', gap].join(' '));
                    }
                    console.log('OK', key);
                }
            })
        );
    } finally {
        await b.close();
    }
})().catch((e) => {
    console.error(e);
    process.exitCode = 1;
});
