import React, { useState } from 'react';
import { useLocation, Link } from 'react-router-dom';
import { Fingerprint } from 'lucide-react';
import useSWR from 'swr';
import { Settings, Row, Editor } from './Settings';
import ConfigureTwoFactorForm from './forms/ConfigureTwoFactorForm';
import UpdatePasswordForm from './forms/UpdatePasswordForm';
import http, { httpErrorToHuman } from '@/api/http';
import { registerPasskey } from '@/api/auth/passkeys';
import FlashMessageRender from '@/components/FlashMessageRender';

type Key = { id: number; name: string; created_at: string; last_used_at: string | null };
export default function Security() {
    const { state } = useLocation<{ twoFactorRedirect?: boolean } | undefined>();
    const { data, error, mutate } = useSWR<Key[]>('/profile/passkeys', async (url) => (await http.get(url)).data);
    const [action, open] = useState<'password' | 'add' | Key | null>(null);
    const [note, report] = useState(''),
        [failure, fail] = useState(''),
        [busy, wait] = useState(false);
    const choose = (value: typeof action) => {
        fail('');
        open(value);
    };
    async function submit(e: React.FormEvent<HTMLFormElement>) {
        e.preventDefault();
        const form = new FormData(e.currentTarget);
        const password = String(form.get('password'));
        wait(true);
        fail('');
        try {
            if (action === 'add') await registerPasskey(String(form.get('name')), password);
            else if (action && typeof action === 'object')
                await http.delete('/profile/passkeys/' + action.id, { data: { password } });
            report(action === 'add' ? 'Passkey registered.' : 'Passkey removed.');
            open(null);
            await mutate();
        } catch (e) {
            fail(
                e instanceof DOMException
                    ? 'Passkey request cancelled or unavailable. Try another device or use a password.'
                    : httpErrorToHuman(e) || 'Request failed.'
            );
        } finally {
            wait(false);
        }
    }
    return (
        <Settings title='Security' description='Choose how you sign in and recover access.'>
            {state?.twoFactorRedirect && <p role='alert'>Enable two-step verification before continuing.</p>}
            <Row title='Password' hint='Your current password is required to make changes.'>
                <button className='action quiet' onClick={() => choose('password')}>
                    Change password
                </button>
            </Row>
            <Row title='Two-step verification' hint='Store your recovery codes privately after setup.'>
                <FlashMessageRender byKey='account:two-step' />
                <ConfigureTwoFactorForm />
            </Row>
            <Row title='Passkeys' hint='Use a device lock, fingerprint or security key.'>
                {error ? (
                    <button onClick={() => mutate()}>Retry loading passkeys</button>
                ) : !data ? (
                    <div className='raven-placeholder' />
                ) : data.length ? (
                    data.map((key) => (
                        <div className='key-item' key={key.id}>
                            <Fingerprint size={19} />
                            <span>
                                {key.name}
                                <small>
                                    Added {new Date(key.created_at).toLocaleDateString()} &middot;{' '}
                                    {key.last_used_at
                                        ? 'Last used ' + new Date(key.last_used_at).toLocaleDateString()
                                        : 'Never used'}
                                </small>
                            </span>
                            <button className='text-action' onClick={() => choose(key)}>
                                Remove
                            </button>
                        </div>
                    ))
                ) : (
                    <p>No passkeys registered.</p>
                )}
                <button className='action quiet' onClick={() => choose('add')}>
                    Add passkey
                </button>
                <div role='status'>{note}</div>
            </Row>
            <Row title='Sign-in history' hint='Review unfamiliar logins and sign out old devices.'>
                <div className='setting-actions'>
                    <Link to='/account/devices'>Manage devices</Link>
                    <Link to='/account/activity'>View activity</Link>
                </div>
            </Row>
            <Editor
                open={action === 'password'}
                title='Change password'
                close={() => choose(null)}
                flash='account:password'
            >
                <UpdatePasswordForm />
            </Editor>
            <Editor
                open={!!action && action !== 'password'}
                title={action === 'add' ? 'Register passkey' : 'Remove passkey?'}
                close={() => !busy && choose(null)}
            >
                <form onSubmit={submit}>
                    {action === 'add' ? (
                        <label>
                            Passkey name
                            <input required name='name' maxLength={80} placeholder='Personal laptop' />
                        </label>
                    ) : (
                        <p>You will lose sign-in access with {typeof action === 'object' && action?.name}.</p>
                    )}
                    <label>
                        Current password
                        <input type='password' name='password' required autoComplete='current-password' />
                    </label>
                    {failure && <p role='alert'>{failure}</p>}
                    <button className='action' disabled={busy}>
                        {busy ? 'Working...' : action === 'add' ? 'Register passkey' : 'Remove passkey'}
                    </button>
                </form>
            </Editor>
        </Settings>
    );
}
