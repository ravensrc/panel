import React, { useState } from 'react';
import { useLocation, Redirect, Link } from 'react-router-dom';
import { useStoreActions, useStoreState, Actions, State } from 'easy-peasy';
import { ApplicationStore } from '@/state';
import useSWR from 'swr';
import { useTranslation } from 'react-i18next';
import http, { httpErrorToHuman } from '@/api/http';
import { Themes } from '@/components/Brand';
import { Settings, Row, Editor } from './Settings';
import Identity from './Identity';
import UpdateEmailAddressForm from './forms/UpdateEmailAddressForm';

type Profile = {
    username: string;
    name_first: string;
    name_last: string;
    language: string;
    languages: Record<string, string>;
    gravatar: boolean;
    custom_avatar: boolean;
};
export default function AccountOverview() {
    const { state } = useLocation<{ twoFactorRedirect?: boolean } | undefined>();
    const { i18n } = useTranslation();
    const user = useStoreState((s: State<ApplicationStore>) => s.user.data!);
    const update = useStoreActions((s: Actions<ApplicationStore>) => s.user.updateUserData);
    const { data, error, mutate } = useSWR<Profile>('/profile/settings', async (url) => (await http.get(url)).data, {
        revalidateOnFocus: false,
    });
    const [edit, open] = useState<'email' | 'profile' | null>(null);
    const [busy, wait] = useState(false);
    const [note, report] = useState('');
    const [failure, fail] = useState('');
    if (state?.twoFactorRedirect) return <Redirect to={{ pathname: '/account/security', state }} />;
    async function save(e: React.FormEvent<HTMLFormElement>) {
        e.preventDefault();
        const form = new FormData(e.currentTarget);
        wait(true);
        fail('');
        try {
            const { data: next } = await http.patch<Profile>('/profile/settings', {
                ...Object.fromEntries(form),
                gravatar: form.has('gravatar'),
            });
            await mutate(next, false);
            update({ username: next.username, language: next.language });
            if (next.language !== user.language) await i18n.changeLanguage(next.language);
            window.dispatchEvent(new Event('avatar-updated'));
            open(null);
            report('Profile saved.');
        } catch (e) {
            fail(httpErrorToHuman(e) || 'Unable to save.');
        } finally {
            wait(false);
        }
    }
    return (
        <Settings title='General' description='Manage your profile, contact details and display preferences.'>
            <div className='identity'>
                {error ? (
                    <p role='alert'>
                        Could not load the profile. <button onClick={() => mutate()}>Retry</button>
                    </p>
                ) : !data ? (
                    <div className='raven-placeholder' />
                ) : (
                    <>
                        <Identity custom={data.custom_avatar} changed={() => mutate()} />
                        <Row title='Profile' hint={'@' + data.username}>
                            <div className='setting-actions'>
                                <span>
                                    {[data.name_first, data.name_last].filter(Boolean).join(' ') || 'Name not set'}
                                </span>
                                <button
                                    className='action quiet'
                                    onClick={() => {
                                        fail('');
                                        open('profile');
                                    }}
                                >
                                    Edit profile
                                </button>
                            </div>
                            <div role='status'>{note}</div>
                        </Row>
                        <Row title='Email' hint='Used for sign-in and account recovery.'>
                            <div className='setting-actions'>
                                <span>{user.email}</span>
                                <button className='action quiet' onClick={() => open('email')}>
                                    Change email
                                </button>
                            </div>
                        </Row>
                        <Row title='Language' hint='Installed panel translations'>
                            <div className='setting-actions'>
                                {data.languages[data.language] || data.language}
                                {Object.keys(data.languages).length > 1 && (
                                    <button className='action quiet' onClick={() => open('profile')}>
                                        Change
                                    </button>
                                )}
                            </div>
                        </Row>
                        <Row title='Appearance' hint='Choose a theme for this browser.'>
                            <Themes />
                        </Row>
                        <Row
                            title='Account protection'
                            hint={user.useTotp ? 'Two-step verification enabled' : 'Two-step verification off'}
                        >
                            <div className='setting-actions'>
                                <Link to='/account/security'>Security</Link>
                                <Link to='/account/devices'>Signed-in devices</Link>
                            </div>
                        </Row>
                        <Editor
                            title='Change email'
                            open={edit === 'email'}
                            close={() => open(null)}
                            flash='account:email'
                        >
                            <UpdateEmailAddressForm />
                        </Editor>
                        <Editor title='Edit profile' open={edit === 'profile'} close={() => !busy && open(null)}>
                            <form onSubmit={save}>
                                {(['username', 'name_first', 'name_last'] as const).map((key, i) => (
                                    <label key={key}>
                                        {['Username', 'First name', 'Last name'][i]}
                                        <input required name={key} defaultValue={data[key] || ''} maxLength={191} />
                                    </label>
                                ))}
                                <label>
                                    Preferred language
                                    <select name='language' defaultValue={data.language}>
                                        {Object.entries(data.languages).map(([code, name]) => (
                                            <option key={code} value={code}>
                                                {name}
                                            </option>
                                        ))}
                                    </select>
                                </label>
                                <label className='option-line'>
                                    <input type='checkbox' name='gravatar' defaultChecked={data.gravatar} /> Use
                                    Gravatar when there is no uploaded picture
                                </label>
                                <label>
                                    Current password
                                    <input name='password' autoComplete='current-password' type='password' required />
                                </label>
                                {failure && <p role='alert'>{failure}</p>}
                                <button className='action' disabled={busy}>
                                    {busy ? 'Saving...' : 'Save profile'}
                                </button>
                            </form>
                        </Editor>
                    </>
                )}
            </div>
        </Settings>
    );
}
