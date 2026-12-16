(() => {
    const snapshot = document.querySelector('#snapshot');
    const button = document.querySelector('#read-snapshot');
    const status = document.querySelector('#sync-state');
    const token = document.querySelector('meta[name="_token"]').content;
    let running = false;

    async function request(path, method = 'POST') {
        const response = await fetch(path, {
            method,
            cache: 'no-store',
            redirect: 'error',
            signal: AbortSignal.timeout(method === 'GET' ? 8000 : 70000),
            headers: { 'X-CSRF-TOKEN': token, Accept: 'text/html' },
        });
        if (!response.ok)
            throw Error(
                response.status === 409 ? 'Check already in progress' : 'Check failed (' + response.status + ')'
            );
        const template = document.createElement('template');
        template.innerHTML = await response.text();
        return template.content;
    }

    function replaceSnapshot(content) {
        if (!content.querySelector('[data-monitor]')) throw Error('Invalid service response');
        const open = Array.from(snapshot.querySelectorAll('details[open]'), (el) => el.id);
        const focused = snapshot.contains(document.activeElement)
            ? document.activeElement.closest('details')?.id
            : null;
        snapshot.replaceChildren(content);
        open.forEach((id) => document.getElementById(id)?.setAttribute('open', ''));
        if (focused) document.getElementById(focused)?.querySelector('summary')?.focus({ preventScroll: true });
    }

    async function probe(badge) {
        const id = badge.dataset.nodeStatus;
        const label = badge.querySelector('span');
        const old = label.textContent;
        badge.setAttribute('aria-busy', 'true');
        label.textContent = 'Checking…';
        try {
            const content = await request('/admin/health/check/' + id);
            const article = content.querySelector('#node-' + id);
            const next = article?.querySelector('[data-node-status]');
            if (!next) throw Error('No reading returned');
            if (snapshot) {
                const previous = badge.closest('article');
                if (previous.querySelector('details[open]')) article.querySelector('details').open = true;
                const focused = previous.contains(document.activeElement);
                previous.replaceWith(article);
                if (focused) article.querySelector('summary').focus({ preventScroll: true });
                const count = (state) =>
                    snapshot.querySelectorAll('[data-node-status][data-state="' + state + '"]').length;
                snapshot.querySelector('[data-responding]').textContent =
                    count('online') + ' / ' + snapshot.querySelectorAll('[data-node-status]').length;
                snapshot.querySelector('[data-stale]').textContent = count('stale');
            } else {
                const total = document.querySelector('[data-online]');
                if (total && next.dataset.state === 'online') {
                    total.dataset.online = String(Number(total.dataset.online) + 1);
                    total.textContent = total.textContent.replace(/^\d+/, total.dataset.online);
                }
                const version = document.querySelector('.fact [data-version]');
                if (version) {
                    version.textContent = article.dataset.version + ' / ' + version.textContent.split(' / ').pop();
                    document.querySelector('.fact [data-system]').textContent = article.dataset.system;
                    document.querySelector('.fact [data-threads]').textContent = article.dataset.threads;
                }
                badge.replaceWith(next);
            }
            return true;
        } catch (error) {
            badge.removeAttribute('aria-busy');
            label.textContent = old === 'Pending' ? 'Check unavailable' : old;
            badge.title = error.message;
            return false;
        }
    }

    async function refresh(force = false, poll = false) {
        if (running || document.hidden) return;
        running = true;
        let failures = 0;
        try {
            if (snapshot) {
                button.disabled = true;
                status.textContent = 'Checking services…';
                if (poll) replaceSnapshot(await request('/admin/health?snapshot=1', 'GET'));
                if (force || snapshot.querySelector('[data-services="missing"]')) {
                    try {
                        replaceSnapshot(await request('/admin/health/check'));
                    } catch {
                        failures++;
                    }
                }
            }
            const queue = Array.from(document.querySelectorAll('[data-node-status]')).filter(
                (el) => force || ['pending', 'stale'].includes(el.dataset.state)
            );
            if (status && queue.length) status.textContent = 'Contacting Wings…';
            async function worker() {
                while (queue.length) if (!(await probe(queue.shift()))) failures++;
            }
            await Promise.all([worker(), worker()]);
            if (status)
                status.textContent = failures
                    ? 'Some checks could not run. Retry or check the panel logs.'
                    : 'Results updated ' + new Date().toLocaleTimeString();
        } catch {
            if (status) status.textContent = 'Refresh failed. Showing previous results.';
        } finally {
            if (button) button.disabled = false;
            running = false;
        }
    }

    if (snapshot) {
        button.onclick = () => refresh(true);
        setInterval(() => refresh(false, true), 30000);
        document.addEventListener('visibilitychange', () => refresh(false, true));
    }
    refresh();
})();
