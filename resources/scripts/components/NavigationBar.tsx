import React, { useState, useEffect, useRef } from 'react';
import { Link, NavLink } from 'react-router-dom';
import { Server, Shield, LogOut, ChevronDown, User, KeyRound, History } from 'lucide-react';
import { useStoreState } from '@/state/hooks';
import SearchContainer from './dashboard/search/SearchContainer';
import { Brand, Themes, useBrandName } from './Brand';
import http from '@/api/http';
import SpinnerOverlay from './elements/SpinnerOverlay';
import Avatar from './Avatar';
import Inbox from './Inbox';

export default function NavigationBar() {
    const brand = useBrandName();
    const user = useStoreState((s) => s.user.data!);
    const [busy, setBusy] = useState(false);
    const [failure, report] = useState(false);
    const menu = useRef<HTMLDetailsElement>(null);
    const close = () => {
        if (menu.current) menu.current.open = false;
    };
    useEffect(() => {
        const outside = (e: Event) => {
            if (!menu.current?.contains(e.target as Node)) close();
        };
        const escape = (e: KeyboardEvent) => {
            if (e.key === 'Escape' && menu.current?.open) {
                close();
                menu.current.querySelector('summary')?.focus();
            }
        };
        document.addEventListener('click', outside);
        document.addEventListener('keydown', escape);
        return () => {
            document.removeEventListener('click', outside);
            document.removeEventListener('keydown', escape);
        };
    }, []);
    async function logout() {
        setBusy(true);
        report(false);
        try {
            await http.post('/auth/logout');
            window.location.assign('/auth/login');
        } catch {
            report(true);
            setBusy(false);
        }
    }
    return (
        <header className='panel-header'>
            <SpinnerOverlay visible={busy} />
            <div className='panel-tools'>
                <Link className='brand' to='/' aria-label={brand + ' dashboard'}>
                    <Brand />
                </Link>
                <div className='destinations'>
                    <NavLink to='/' exact>
                        <Server size={15} /> Servers
                    </NavLink>
                    {user.rootAdmin && (
                        <a href='/admin'>
                            <Shield size={15} /> Administration
                        </a>
                    )}
                </div>
                <nav aria-label='Panel'>
                    <SearchContainer />
                    <Inbox />
                    <details className='profile-menu' ref={menu}>
                        <summary aria-label='Account menu'>
                            <Avatar.User />
                            <ChevronDown size={13} />
                        </summary>
                        <section>
                            <strong>{user.username}</strong>
                            <small>{user.email}</small>
                            <Themes />
                            <div onClick={close}>
                                <Link to='/'>
                                    <Server /> Servers
                                </Link>
                                <Link to='/account'>
                                    <User /> Profile &amp; security
                                </Link>
                                <Link to='/account/api'>
                                    <KeyRound /> API credentials
                                </Link>
                                <Link to='/account/activity'>
                                    <History /> Activity
                                </Link>
                                {user.rootAdmin && (
                                    <a href='/admin'>
                                        <Shield /> Administration
                                    </a>
                                )}
                            </div>
                            <button onClick={logout} disabled={busy}>
                                <LogOut /> Sign out
                            </button>
                            {failure && <p role='alert'>Sign out failed. Try again.</p>}
                        </section>
                    </details>
                </nav>
            </div>
        </header>
    );
}
