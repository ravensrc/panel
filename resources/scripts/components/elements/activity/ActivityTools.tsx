import React, { useState } from 'react';
export default function ActivityTools({
    initial,
    onChange,
}: {
    initial: string;
    onChange: (event: string, direction: 1 | -1) => void;
}) {
    const [query, change] = useState(initial);
    const [direction, sort] = useState<1 | -1>(-1);
    return (
        <form
            className='record-tools activity-tools'
            onSubmit={(e) => {
                e.preventDefault();
                onChange(query.trim(), direction);
            }}
        >
            <input
                type='search'
                aria-label='Filter event type'
                placeholder='Event type, e.g. login'
                value={query}
                onChange={(e) => change(e.target.value)}
            />
            <select
                aria-label='Activity order'
                value={direction}
                onChange={(e) => {
                    const next = e.target.value === '1' ? 1 : -1;
                    sort(next);
                    onChange(query.trim(), next);
                }}
            >
                <option value='-1'>Newest first</option>
                <option value='1'>Oldest first</option>
            </select>
            <button className='action' type='submit'>
                Filter
            </button>
            <button
                className='action quiet'
                type='button'
                onClick={() => {
                    change('');
                    sort(-1);
                    onChange('', -1);
                }}
            >
                Reset
            </button>
        </form>
    );
}
