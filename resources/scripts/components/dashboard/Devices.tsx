import React, { useState } from 'react';
import { Monitor, Smartphone, Tablet } from 'lucide-react';
import http, { httpErrorToHuman } from '@/api/http';
import useSWR from 'swr';
import { Settings, Editor } from './Settings';

type Device = {
    id: string;
    name: string | null;
    browser: string;
    system: string;
    type: string;
    ip: string | null;
    current: boolean;
    method: string | null;
    remember: boolean | null;
    signed_in: string | null;
    last_active: string;
};
type Action = { id: string; title: string; rename?: boolean; name?: string };
const when = (value: string | null) => (value ? new Date(value).toLocaleString() : 'Unknown');
export default function Devices() {
    const { data, error, mutate, isValidating } = useSWR<Device[]>(
        '/profile/devices',
        async (url) => (await http.get(url)).data,
        { refreshInterval: 60000, dedupingInterval: 5000 }
    );
    const [action, choose] = useState<Action | null>(null);
    const [busy, wait] = useState(false),
        [failure, fail] = useState(''),
        [note, report] = useState('');
    function open(next: Action | null) {
        choose(next);
        fail('');
    }
    async function submit(e: React.FormEvent<HTMLFormElement>) {
        e.preventDefault();
        if (!action || busy) return;
        const body = Object.fromEntries(new FormData(e.currentTarget));
        wait(true);
        fail('');
        const url = '/profile/devices/' + action.id;
        try {
            if (action.rename) await http.patch(url, body);
            else if ((await http.delete(url, { data: body })).data.signed_out) {
                window.location.replace('/auth/login');
                return;
            }
            open(null);
            report(action.rename ? 'Device renamed.' : 'Selected sessions signed out.');
            await mutate();
        } catch (e) {
            fail(httpErrorToHuman(e) || 'Please try again.');
        } finally {
            wait(false);
        }
    }
    return (
        <Settings
            title='Devices and sessions'
            description='Review browsers signed in to your account. Device details are reported by each browser.'
        >
            <div className='setting-actions session-tools'>
                <strong>{data ? data.length + ' signed in' : 'Sessions'}</strong>
                <button className='text-action' onClick={() => mutate()} disabled={isValidating}>
                    Refresh
                </button>
                <button
                    className='action quiet'
                    disabled={!data?.some((x) => !x.current)}
                    onClick={() => open({ id: 'others', title: 'Sign out all other devices?' })}
                >
                    Sign out others
                </button>
                <button
                    className='text-action danger-text'
                    onClick={() => open({ id: 'all', title: 'Sign out everywhere?' })}
                >
                    Sign out everywhere
                </button>
            </div>
            <div role='status'>{note}</div>
            {error ? (
                <p role='alert'>Could not refresh devices. Try again.</p>
            ) : !data ? (
                <div className='raven-placeholder' />
            ) : null}
            {data?.length === 0 && <p>No tracked sessions.</p>}
            {data
                ?.slice()
                .sort((a, b) => Number(b.current) - Number(a.current))
                .map((device) => {
                    const Icon = device.type === 'Phone' ? Smartphone : device.type === 'Tablet' ? Tablet : Monitor;
                    const active = Date.now() - Date.parse(device.last_active) < 120000;
                    const label = device.name || device.browser + ' on ' + device.system;
                    return (
                        <section key={device.id} className='session-entry'>
                            <header>
                                <Icon size={20} />
                                <div>
                                    <h2>{label}</h2>
                                    {device.name && (
                                        <small>
                                            {device.browser} on {device.system}
                                        </small>
                                    )}
                                </div>
                                {device.current && <strong>This device</strong>}
                                <span className={active ? 'active-now' : ''}>{active ? 'Active now' : 'Idle'}</span>
                            </header>
                            <dl>
                                {[
                                    ['IP address', device.ip || 'Unknown'],
                                    ['Device', device.type],
                                    ['Signed in', when(device.signed_in)],
                                    ['Last active', when(device.last_active)],
                                    ['Authentication', device.method || 'Unknown'],
                                    [
                                        'Remember me',
                                        device.remember === null ? 'Unknown' : device.remember ? 'Enabled' : 'Disabled',
                                    ],
                                ].map(([key, value]) => (
                                    <div key={key}>
                                        <dt>{key}</dt>
                                        <dd>{value}</dd>
                                    </div>
                                ))}
                            </dl>
                            <div className='setting-actions'>
                                <button
                                    className='action quiet'
                                    onClick={() =>
                                        open({
                                            id: device.id,
                                            rename: true,
                                            name: device.name || '',
                                            title: 'Rename device',
                                        })
                                    }
                                >
                                    Rename
                                </button>
                                <button
                                    className='text-action danger-text'
                                    onClick={() => open({ id: device.id, title: 'Sign out ' + label + '?' })}
                                >
                                    Sign out
                                </button>
                            </div>
                        </section>
                    );
                })}
            <Editor title={action?.title || 'Session'} open={!!action} close={() => !busy && open(null)}>
                <form onSubmit={submit}>
                    {action?.rename ? (
                        <label>
                            Device name
                            <input name='name' required maxLength={64} defaultValue={action.name} />
                        </label>
                    ) : (
                        <>
                            <p>
                                {action?.id === 'others' ? 'This browser stays signed in. ' : ''}Affected browsers will
                                need to sign in again, even if Remember me was enabled.
                            </p>
                            <label>
                                Current password
                                <input required type='password' name='password' autoComplete='current-password' />
                            </label>
                        </>
                    )}
                    {failure && <p role='alert'>{failure}</p>}
                    <div className='setting-actions'>
                        <button className='action quiet' type='button' disabled={busy} onClick={() => open(null)}>
                            Cancel
                        </button>
                        <button className='action' disabled={busy}>
                            {busy ? 'Working...' : action?.rename ? 'Save name' : 'Confirm sign out'}
                        </button>
                    </div>
                </form>
            </Editor>
        </Settings>
    );
}
