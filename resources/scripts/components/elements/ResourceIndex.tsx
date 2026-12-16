import React from 'react';
import { Search } from 'lucide-react';

type Props<T> = {
    items: T[];
    label: string;
    describe: (item: T) => string;
    limit?: number;
    count?: number;
    detail?: string;
    children: (item: T, index: number) => React.ReactNode;
};
export default function ResourceIndex<T>({
    items,
    label,
    describe,
    children,
    limit,
    count = items.length,
    detail,
}: Props<T>) {
    const [term, filter] = React.useState('');
    const [order, sort] = React.useState('default');
    const rows = items.filter((item) => describe(item).toLowerCase().includes(term.trim().toLowerCase()));
    if (order !== 'default')
        rows.sort(
            (a, b) => describe(a).localeCompare(describe(b), undefined, { numeric: true }) * (order === 'asc' ? 1 : -1)
        );
    return (
        <section className='inventory'>
            <header>
                <div>
                    <strong>
                        {count}
                        {limit !== undefined ? ' / ' + limit : ''} {label}
                    </strong>
                    {!!limit && <progress aria-label={label + ' used'} value={count} max={limit} />}
                    {detail && <small>{detail}</small>}
                </div>
                {items.length > 1 && (
                    <>
                        <label>
                            <Search size={15} />
                            <input
                                type='search'
                                aria-label={'Filter ' + label}
                                placeholder={'Filter ' + label}
                                value={term}
                                onChange={(e) => filter(e.target.value)}
                            />
                        </label>
                        <select aria-label={'Order ' + label} value={order} onChange={(e) => sort(e.target.value)}>
                            <option value='default'>Default order</option>
                            <option value='asc'>A to Z</option>
                            <option value='desc'>Z to A</option>
                        </select>
                    </>
                )}
            </header>
            {rows.length ? (
                rows.map(children)
            ) : (
                <p className='empty-state'>
                    {items.length ? 'No matches on this page.' : 'No ' + label + ' configured.'}
                </p>
            )}
        </section>
    );
}
