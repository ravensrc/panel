import React, { useState } from 'react';
import useSWR from 'swr';
import { Link } from 'react-router-dom';
import { Copy, ArrowUpRight, Boxes, Terminal } from 'lucide-react';
import { Server } from '@/api/server/getServer';
import usage from '@/api/server/getServerResourceUsage';
import { bytesToString, ip, mbToBytes } from '@/lib/formatters';

function Meter({
    label,
    value,
    max,
    percent = false,
}: {
    label: string;
    value?: number;
    max: number;
    percent?: boolean;
}) {
    const format = (n: number) => (percent ? Math.round(n) + '%' : bytesToString(n));
    return (
        <div>
            <small>{label}</small>
            {value === undefined ? '--' : format(value)}
            <progress
                aria-label={label}
                title={max ? 'Limit ' + format(max) : 'Unlimited'}
                value={max && value ? Math.min(1, value / max) : 0}
                max={1}
            />
        </div>
    );
}
export default function ServerCard({ server }: { server: Server }) {
    const { data, error } = useSWR(
        server.status || server.isTransferring ? null : 'usage:' + server.uuid,
        () => usage(server.uuid),
        { refreshInterval: 30000, errorRetryCount: 2 }
    );
    const [feedback, set] = useState('');
    const alloc = server.allocations.find((a) => a.isDefault);
    const address = alloc && (alloc.alias || ip(alloc.ip)) + ':' + alloc.port;
    const status = server.isTransferring
        ? 'transferring'
        : server.status || (data?.isSuspended ? 'suspended' : error ? 'unavailable' : data?.status || 'checking');
    const app = server.application;
    return (
        <article className='machine'>
            <Link to={'/server/' + server.id + '/overview'}>
                {app?.cover && <img className='cover' src={app.cover} alt='' />}
                {app?.logo ? <img loading='lazy' className='egg-mark' src={app.logo} alt='' /> : <Boxes size={25} />}
                <div>
                    <small>
                        {app?.name || 'Server'} &middot; {server.node}
                    </small>
                    <h2>
                        {server.name} <ArrowUpRight size={16} />
                    </h2>
                    <span data-power={status}>{status.replaceAll('_', ' ')}</span>
                </div>
            </Link>
            <button
                disabled={!address}
                onClick={async () => {
                    if (!address) return;
                    try {
                        await navigator.clipboard.writeText(address);
                        set('Copied');
                    } catch {
                        set('Copy unavailable');
                    }
                    setTimeout(() => set(''), 1800);
                }}
                aria-label={'Copy address ' + (address || 'unavailable')}
            >
                <span>{address || 'No primary address'}</span>
                <small role='status'>{feedback}</small>
                <Copy size={14} />
            </button>
            <footer>
                <Meter label='CPU' percent value={data?.cpuUsagePercent} max={server.limits.cpu} />
                <Meter label='Memory' value={data?.memoryUsageInBytes} max={mbToBytes(server.limits.memory)} />
                <Meter label='Disk' value={data?.diskUsageInBytes} max={mbToBytes(server.limits.disk)} />
            </footer>
            <nav className='shortcuts'>
                <Link to={'/server/' + server.id}>
                    <Terminal size={14} /> Console
                </Link>
                <Link to={'/server/' + server.id + '/overview'}>
                    Overview <ArrowUpRight size={13} />
                </Link>
            </nav>
        </article>
    );
}
