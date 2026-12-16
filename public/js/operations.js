(() => {
    const $one = (sel, root = document) => root.querySelector(sel);
    const all = (sel, root = document) => Array.from(root.querySelectorAll(sel));
    function make(tag, cls, text) {
        const el = document.createElement(tag);
        el.className = cls;
        if (text) el.textContent = text;
        return el;
    }
    const palette = $one('#jump'),
        field = $one('input', palette);
    const links = all('.sidebar-menu a');
    function search() {
        const nav = $one('nav', palette);
        nav.replaceChildren();
        for (const link of links.filter((item) =>
            item.textContent.trim().toLowerCase().includes(field.value.trim().toLowerCase())
        ))
            nav.append(link.cloneNode(true));
        if (!nav.children.length) nav.append(make('p', 'caption', 'No matching pages'));
    }
    function open() {
        if (document.querySelector('dialog[open]')) return;
        field.value = '';
        search();
        palette.showModal();
        field.focus();
    }
    $one('.jump-trigger').onclick = open;
    field.oninput = search;
    field.onkeydown = (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            $one('nav a', palette)?.click();
        }
    };
    document.addEventListener('keydown', (event) => {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
            event.preventDefault();
            open();
        }
    });
    const current = $one('.sidebar-menu a[aria-current="page"]');
    const rail = $one('.main-sidebar .sidebar');
    if (rail) {
        const id = 'raven:admin:scroll';
        function restoreRail() {
            try {
                rail.scrollTop = Number(sessionStorage.getItem(id) || 0);
            } catch {}
            if (!current) return;
            const box = rail.getBoundingClientRect(),
                link = current.getBoundingClientRect();
            if (link.bottom > box.bottom) rail.scrollTop += link.bottom - box.bottom + 10;
            if (link.top < box.top) rail.scrollTop -= box.top - link.top + 10;
        }
        const remember = () => {
            try {
                sessionStorage.setItem(id, String(rail.scrollTop));
            } catch {}
        };
        rail.addEventListener('scroll', remember, { passive: true });
        window.addEventListener('pagehide', remember);
        window.addEventListener('pageshow', restoreRail);
        window.addEventListener('load', () => requestAnimationFrame(restoreRail));
        restoreRail();
        new MutationObserver(() => {
            try {
                if (innerWidth >= 768)
                    sessionStorage.setItem(
                        'raven:admin:collapsed',
                        document.body.classList.contains('sidebar-collapse') ? '1' : '0'
                    );
            } catch {}
        }).observe(document.body, { attributes: true, attributeFilter: ['class'] });
    }

    for (const logo of all('.egg-emblem img, .art-logo')) {
        const contrast = () => {
            if (!logo.naturalWidth) return;
            const canvas = document.createElement('canvas');
            canvas.width = canvas.height = 24;
            const ctx = canvas.getContext('2d');
            if (!ctx) return;
            try {
                ctx.drawImage(logo, 0, 0, 24, 24);
                const pixels = ctx.getImageData(0, 0, 24, 24).data;
                let total = 0,
                    weight = 0;
                for (let i = 0; i < pixels.length; i += 4) {
                    const alpha = pixels[i + 3];
                    total += alpha * (pixels[i] * 0.213 + pixels[i + 1] * 0.715 + pixels[i + 2] * 0.072);
                    weight += alpha;
                }
                if (weight) (logo.closest('.egg-emblem') || logo).dataset.contrast = total / weight < 135 ? 'light' : 'dark';
            } catch {
                /* Cross-origin logos keep the neutral background. */
            }
        };
        if (logo.complete) contrast();
        logo.addEventListener('load', contrast);
    }
    const egg = $one('#pEggId');
    if (egg) {
        const preview = make('div', 'egg-preview');
        const image = make('img', 'egg-mark');
        image.alt = '';
        const name = make('b', '');
        preview.append(image, name);
        egg.before(preview);
        function update() {
            const opt = egg.selectedOptions[0];
            name.textContent = opt?.textContent.trim() || 'Select an egg';
            image.hidden = !opt?.dataset.logo;
            if (opt?.dataset.logo) image.src = opt.dataset.logo;
        }
        window.jQuery(egg).on('change', update);
        update();
    }
    all('.art-options input[type=file]').forEach((input) => {
        const img = $one('img', input.closest('div')),
            original = img.getAttribute('src');
        input.onchange = () => {
            if (img.src.startsWith('blob:')) URL.revokeObjectURL(img.src);
            const file = input.files[0];
            if (file && file.size > 4194304) {
                input.setCustomValidity('Maximum file size is 4 MB.');
                input.reportValidity();
                return;
            }
            input.setCustomValidity('');
            img.hidden = !file && !original;
            if (file || original) img.src = file ? URL.createObjectURL(file) : original;
        };
    });
    const area = $one('.content');
    for (const [i, group] of all('.field', area).entries()) {
        const label = $one('label', group);
        const control = $one('input:not([type=hidden]),select,textarea', group);
        if (!label || !control || label.querySelector('input,select,textarea')) continue;
        if (label.htmlFor && document.getElementById(label.htmlFor)) continue;
        if (!control.id) control.id = 'field-control-' + i;
        label.htmlFor = control.id;
        const note = $one('p.text-muted,.help-block', group);
        if (note && !control.hasAttribute('aria-describedby')) {
            if (!note.id) note.id = 'field-help-' + i;
            control.setAttribute('aria-describedby', note.id);
        }
    }

    const toggle = $one('.sidebar-toggle'),
        mobile = matchMedia('(max-width:767px)');
    function navigation(change) {
        const mode = mobile.matches ? 'sidebar-open' : 'sidebar-collapse';
        if (change) {
            document.body.classList.add('ready');
            document.body.classList.toggle(mode);
        }
        toggle.setAttribute(
            'aria-expanded',
            String(mobile.matches ? document.body.classList.contains(mode) : !document.body.classList.contains(mode))
        );
        $one('#navigation').inert = mobile.matches && !document.body.classList.contains(mode);
    }
    toggle.onclick = () => navigation(true);
    $one('.curtain').onclick = () => navigation(true);
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && document.body.classList.contains('sidebar-open') && !$one('dialog[open]'))
            navigation(true);
    });
    mobile.onchange = () => {
        document.body.classList.remove('ready', 'sidebar-open', 'sidebar-collapse');
        navigation(false);
    };
    navigation(false);
    window.ravenPrompt = (options, done) => {
        const d = make('dialog', 'prompt'),
            title = make('h2', '', options.title || (options.type === 'success' ? 'Success' : 'Confirm action')),
            message = make('p', '', options.text),
            buttons = make('form', 'actions');
        d.setAttribute('aria-label', title.textContent);
        buttons.method = 'dialog';
        if (options.showCancelButton) {
            const cancel = make('button', '', options.cancelButtonText || 'Cancel');
            cancel.value = 'cancel';
            buttons.append(cancel);
        }
        const accept = make(
            'button',
            options.type === 'warning' ? 'danger' : 'primary',
            options.confirmButtonText || 'OK'
        );
        accept.value = 'accept';
        buttons.append(accept);
        d.append(title, message, buttons);
        document.body.append(d);
        d.onclose = () => {
            d.remove();
            if (d.returnValue === 'accept') done?.(true);
        };
        d.showModal();
    };
    window.ravenPrompt.close = () => $one('.prompt[open]')?.close();
    document.addEventListener('click', (e) => {
        const open = e.target.closest('[data-open]');
        if (open) {
            e.preventDefault();
            $one(open.dataset.target).showModal();
        }
        if (e.target.closest('[data-close]')) {
            e.preventDefault();
            e.target.closest('dialog').close();
        }
        if (e.target.closest('[data-dismiss-notice]')) e.target.closest('.notice').remove();
        if (e.target.closest('.disabled')) e.preventDefault();
        if (e.target.closest('[data-hint]')) {
            const el = e.target.closest('[data-hint]');
            ravenPrompt({ title: el.title, text: el.dataset.content });
        }
        const grant = e.target.closest('[data-grant]');
        if (grant) {
            for (const radio of all('[data-level]'))
                if (radio.dataset.level === grant.dataset.grant) radio.checked = true;
            grant.closest('form').dispatchEvent(new Event('input'));
        }
    });
    for (const el of all('.disabled')) if (el.matches('button') && !el.matches('#mass_actions')) el.disabled = true;
    document.addEventListener('submit', (e) => {
        const f = e.target,
            button = e.submitter;
        if (
            !button?.matches('.danger,.warning') ||
            button.matches('#deletebtn,#forcedeletebtn') ||
            f.method === 'dialog' ||
            f.dataset.approved
        )
            return;
        e.preventDefault();
        window.ravenPrompt(
            {
                title:
                    button.textContent.trim() || button.getAttribute('aria-label') || button.value || 'Confirm change',
                text: 'Apply this action to ' + $one('h1').textContent.trim() + '?',
                showCancelButton: true,
                type: 'warning',
                confirmButtonText: 'Continue',
            },
            () => {
                f.dataset.approved = 1;
                try {
                    f.requestSubmit(button);
                } finally {
                    delete f.dataset.approved;
                }
            }
        );
    });
    const sections = all('.chapter', area).filter((x) => !x.closest('dialog,details') && $one('header h2', x));
    const setup = area.querySelector('form[data-setup]');
    if (setup) {
        const steps = Array.from(new Set(sections.map((x) => x.dataset.step)));
        const nav = make('nav', 'setup-nav');
        nav.setAttribute('aria-label', 'Setup progress');
        setup.prepend(nav);
        const actions = setup.querySelector('.commit'),
            submit = actions.querySelector('[type=submit]');
        const back = make('button', '', 'Back'),
            next = make('button', 'primary', 'Continue');
        back.type = next.type = 'button';
        actions.append(back, next);
        let index = 0;
        const tabs = steps.map((name, i) => {
            const t = make('button', '', String(i + 1).padStart(2, '0') + '   ' + name);
            t.type = 'button';
            t.onclick = () => go(i);
            nav.append(t);
            return t;
        });
        function go(i, focus = true) {
            index = i;
            sections.forEach((s) => (s.hidden = s.dataset.step !== steps[i]));
            tabs.forEach((t, j) => {
                if (j === i) t.setAttribute('aria-current', 'step');
                else t.removeAttribute('aria-current');
            });
            back.hidden = !i;
            next.hidden = i === steps.length - 1;
            submit.hidden = !next.hidden;
            if (focus) {
                tabs[i].focus({ preventScroll: true });
                nav.scrollIntoView({ block: 'start' });
            }
        }
        back.onclick = () => go(index - 1);
        next.onclick = () => go(index + 1);
        setup.addEventListener(
            'invalid',
            (event) => {
                const pane = event.target.closest('[data-step]');
                if (pane?.hidden) go(steps.indexOf(pane.dataset.step));
            },
            true
        );
        setup.addEventListener('submit', (event) => {
            if (!next.hidden) {
                event.preventDefault();
                go(index + 1);
            }
        });
        go(0, false);
    } else if (sections.length >= 3) {
        const bar = make('nav', 'chapters');
        bar.setAttribute('aria-label', 'Form sections');
        // Keep section navigation usable when settings are managed by the environment.
        (sections[0].closest('fieldset.settings-fields') || sections[0]).before(bar);
        const items = sections.map((part, i) => {
            const button = make(
                'button',
                '',
                String(i + 1).padStart(2, '0') + '  ' + $one('header h2', part).textContent
            );
            button.type = 'button';
            button.onclick = () => {
                part.tabIndex = -1;
                part.focus({ preventScroll: true });
                part.scrollIntoView({ block: 'start' });
            };
            bar.append(button);
            return button;
        });
        const track = () => {
            let i = sections.findLastIndex((x) => x.getBoundingClientRect().top <= 145);
            if (i < 0) i = 0;
            if (items[i].hasAttribute('aria-current')) return;
            items.forEach((b) => b.removeAttribute('aria-current'));
            items[i].setAttribute('aria-current', 'step');
            bar.scrollLeft = items[i].offsetLeft - items[0].offsetLeft;
        };
        addEventListener('scroll', track, { passive: true });
        track();
    }
    for (const table of all('table.records', area)) {
        const body = table.tBodies[0],
            head = table.tHead?.rows[0] || body?.rows[0];
        if (!head?.querySelector('th')) continue;
        const rows = Array.from(body.rows).filter((r) => r !== head && !r.matches('.blank'));
        for (const row of rows)
            Array.from(row.cells).forEach((cell, i) => (cell.dataset.column = head.cells[i]?.innerText || ''));
        if (!rows.length && !table.querySelector('.blank')) {
            const cell = body.insertRow().insertCell();
            cell.colSpan = head.cells.length;
            cell.textContent = 'No records assigned.';
            cell.parentElement.className = 'blank';
        }
        const group = table.closest('.register,.collection'),
            local = group?.querySelector('[data-find]');
        if (group && (local || (!group.matches('.register') && rows.length))) {
            const bar = make('div', 'tools'),
                search = local || make('input', ''),
                output = group.querySelector('output') || make('output', '');
            if (!local) {
                search.type = 'search';
                search.placeholder = 'Find on this page';
                search.setAttribute('aria-label', search.placeholder);
                bar.append(search, output);
                table.closest('.scroll').before(bar);
            }
            search.oninput = () => {
                const q = search.value.toLowerCase().trim();
                if (table.querySelector('.select-all-files')) {
                    table.querySelectorAll('input[type=checkbox]').forEach((x) => (x.checked = false));
                    table.querySelector('#mass_actions')?.classList.add('disabled');
                }
                let n = 0;
                for (const row of rows) {
                    const copy = row.cloneNode(true);
                    copy.querySelectorAll('details').forEach((x) => x.remove());
                    row.hidden = !copy.textContent.toLowerCase().includes(q);
                    if (!row.hidden) n++;
                }
                output.textContent = q ? n + ' of ' + rows.length + ' results' : '';
            };
            search.oninput();
        }
        const collator = new Intl.Collator(undefined, { numeric: true, sensitivity: 'base' });
        for (const [index, cell] of Array.from(head.cells).entries()) {
            if (!cell.textContent.trim() || cell.children.length || cell.colSpan > 1 || rows.length < 2) continue;
            const btn = make('button', 'sort-trigger', cell.textContent.trim());
            btn.type = 'button';
            btn.onclick = () => {
                const dir = cell.getAttribute('aria-sort') === 'ascending' ? -1 : 1;
                Array.from(head.cells).forEach((c) => c.removeAttribute('aria-sort'));
                cell.setAttribute('aria-sort', dir === 1 ? 'ascending' : 'descending');
                rows.sort(
                    (a, b) =>
                        dir * collator.compare(a.cells[index].textContent.trim(), b.cells[index].textContent.trim())
                ).forEach((row) => body.append(row));
            };
            cell.replaceChildren(btn);
        }
    }
    for (const form of all('form[method=post i]', area)) {
        if (form.closest('dialog') || all('.field', form).length < 4) continue;
        const status = make('span', 'dirty', 'Unsaved changes');
        status.hidden = true;
        status.role = 'status';
        const button = $one('.commit button,.commit input[type=submit],button[type=submit],input[type=submit]', form);
        if (button) button.before(status);
        form.addEventListener('input', () => (status.hidden = false));
        form.addEventListener('reset', () => (status.hidden = true));
        form.addEventListener('submit', () => (status.hidden = true));
    }
})();
