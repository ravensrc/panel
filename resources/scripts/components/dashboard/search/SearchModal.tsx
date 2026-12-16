import React, { useEffect, useState } from 'react';
import { useStoreState } from 'easy-peasy';
import { Link } from 'react-router-dom';
import { Dialog, DialogProps } from '@/components/elements/dialog';
import getServers from '@/api/getServers';
import { Server } from '@/api/server/getServer';
import { ip } from '@/lib/formatters';

export default function SearchModal({ open, onClose }: DialogProps) {
    const isAdmin = useStoreState((state) => state.user.data!.rootAdmin);
    const [term, setTerm] = useState('');
    const [servers, setServers] = useState<Server[]>([]);
    const [status, setStatus] = useState('');
    const query = term.trim();

    useEffect(() => {
        if (!open) setTerm('');
        setServers([]);
        setStatus('');
        if (!open || !query) return;
        let active = true;
        setStatus('Searching…');
        const timer = window.setTimeout(async () => {
            try {
                const { items } = await getServers({ query, type: isAdmin ? 'admin-all' : undefined });
                if (!active) return;
                setServers(items);
                setStatus(items.length ? '' : 'No matching servers.');
            } catch {
                if (active) setStatus('Could not search servers. Try again.');
            }
        }, 250);
        return () => {
            active = false;
            window.clearTimeout(timer);
        };
    }, [open, query, isAdmin]);

    return (
        <Dialog open={open} onClose={onClose} title='Find a server'>
            <div className='server-finder'>
                <input
                    type='search'
                    autoFocus
                    autoComplete='off'
                    placeholder='Name, UUID or address'
                    aria-label='Search by server name, UUID or address'
                    value={term}
                    onChange={(event) => setTerm(event.target.value)}
                    onKeyDown={(event) => {
                        if (event.key === 'Enter' && !event.nativeEvent.isComposing)
                            event.currentTarget.parentElement?.querySelector('a')?.click();
                    }}
                />
                <div role='status'>{status}</div>
                {servers.map((server) => {
                    const allocation = server.allocations.find((item) => item.isDefault);
                    return (
                        <Link key={server.uuid} to={'/server/' + server.id} onClick={onClose}>
                            <span>
                                <strong>{server.name}</strong>
                                {allocation && (
                                    <small>
                                        {allocation.alias || ip(allocation.ip)}:{allocation.port}
                                    </small>
                                )}
                            </span>
                            <span>{server.node}</span>
                        </Link>
                    );
                })}
            </div>
        </Dialog>
    );
}
