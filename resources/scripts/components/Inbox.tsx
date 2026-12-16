import { AnimatePresence, motion } from 'framer-motion';
import { surface } from '@/motion';
import React, { useState, useEffect, useRef } from 'react';
import { Bell, Check, CheckCheck, Shield, Server, X } from 'lucide-react';
import useSWR from 'swr';
import http from '@/api/http';
import { Link } from 'react-router-dom';

interface Notice {
    id: number;
    time: string;
    title: string;
    type: 'security' | 'server';
    severity: 'critical' | 'warning' | 'info';
    url: string;
    server?: string;
    read: boolean;
}
type Feed = { items: Notice[]; unread: number; more: boolean; enabled: boolean };
export default function Inbox() {
    const [unread, only] = useState(false);
    const [open, setOpen] = useState(false);
    const [page, setPage] = useState(1);
    const [failed, setFailed] = useState(false);
    const ref = useRef<HTMLDivElement>(null);
    const { data, error, mutate } = useSWR<Feed>(
        '/profile/inbox?page=' + page,
        async (url: string) => (await http.get(url)).data,
        { refreshInterval: 45000, refreshWhenHidden: false }
    );
    useEffect(() => {
        function close(event: MouseEvent) {
            if (!ref.current?.contains(event.target as Node)) setOpen(false);
        }
        function escape(event: KeyboardEvent) {
            if (event.key === 'Escape' && open) {
                setOpen(false);
                ref.current?.querySelector('button')?.focus();
            }
        }
        document.addEventListener('click', close);
        document.addEventListener('keydown', escape);
        return () => {
            document.removeEventListener('click', close);
            document.removeEventListener('keydown', escape);
        };
    }, [open]);
    async function update(action: Promise<unknown>) {
        setFailed(false);
        try {
            await action;
            await mutate();
        } catch {
            setFailed(true);
        }
    }
    const read = (id?: number) => update(http.post('/profile/inbox/read', id ? { id } : { all: true }));
    return (
        <div className='inbox' ref={ref}>
            <button
                className='bell'
                aria-label={'Notifications, ' + (data?.unread || 0) + ' unread'}
                aria-expanded={open}
                onClick={() => setOpen(!open)}
            >
                <Bell size={18} />
                {!!data?.unread && <b>{data.unread > 99 ? '99+' : data.unread}</b>}
            </button>
            <AnimatePresence>
                {open && (
                    <motion.section {...surface} aria-label='Notifications' className='inbox-panel'>
                        <header>
                            <h2>Inbox</h2>
                            <button aria-label='Close notifications' onClick={() => setOpen(false)}>
                                <X size={17} />
                            </button>
                            <button disabled={!data?.unread} onClick={() => read()}>
                                <CheckCheck size={16} /> Mark all read
                            </button>
                        </header>
                        <div className='segmented'>
                            <button aria-pressed={!unread} onClick={() => only(false)}>
                                All
                            </button>
                            <button aria-pressed={unread} onClick={() => only(true)}>
                                Unread on page
                            </button>
                        </div>
                        {(failed || error) && <p role='alert'>Unable to update notifications.</p>}
                        {!data && !error && <p>Loading notifications...</p>}
                        {data && !data.items.length && <p>No notifications yet.</p>}
                        {unread && data?.items.length && !data.items.some((i) => !i.read) ? (
                            <p>All caught up on this page.</p>
                        ) : null}
                        {data?.items
                            .filter((i) => !unread || !i.read)
                            .map((item, index, list) => (
                                <React.Fragment key={item.id}>
                                    {(!index ||
                                        new Date(item.time).toDateString() !==
                                            new Date(list[index - 1].time).toDateString()) && (
                                        <h3>
                                            {new Date(item.time).toLocaleDateString(undefined, {
                                                weekday: 'short',
                                                day: 'numeric',
                                                month: 'long',
                                            })}
                                        </h3>
                                    )}
                                    <div className={'key-row ' + (item.read ? '' : 'unread')} key={item.id}>
                                        {item.type === 'security' ? <Shield size={17} /> : <Server size={17} />}
                                        <Link
                                            onClick={() => {
                                                if (!item.read) read(item.id);
                                                setOpen(false);
                                            }}
                                            to={item.url}
                                        >
                                            <span className={item.severity}>{item.title}</span>
                                            <small>
                                                {item.server || (item.type === 'security' ? 'Security' : 'Server')}{' '}
                                                &middot; {new Date(item.time).toLocaleString()}
                                            </small>
                                        </Link>
                                        {!item.read && (
                                            <button aria-label='Mark read' onClick={() => read(item.id)}>
                                                <Check size={16} />
                                            </button>
                                        )}
                                    </div>
                                </React.Fragment>
                            ))}
                        <footer>
                            <button disabled={page === 1} onClick={() => setPage(page - 1)}>
                                Newer
                            </button>
                            <label>
                                <input
                                    type='checkbox'
                                    checked={!!data?.enabled}
                                    disabled={!data}
                                    onChange={(e) =>
                                        update(http.put('/profile/inbox/preferences', { enabled: e.target.checked }))
                                    }
                                />{' '}
                                Server alerts
                            </label>
                            <button disabled={!data?.more} onClick={() => setPage(page + 1)}>
                                Older
                            </button>
                        </footer>
                    </motion.section>
                )}
            </AnimatePresence>
        </div>
    );
}
