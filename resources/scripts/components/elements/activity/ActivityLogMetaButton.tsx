import React, { useState } from 'react';
import { ClipboardListIcon } from 'lucide-react';
import { Dialog } from '@/components/elements/dialog';
import { Button } from '@/components/elements/button/index';

function Details({ meta, depth = 0 }: { meta: object; depth?: number }) {
    const fields = Object.entries(meta).filter(
        ([key]) =>
            !/pass|token|secret|credential|key|authorization|cookie|command|environment|variables|headers|session|otp/i.test(
                key
            )
    );
    return fields.length ? (
        <dl className='event-fields'>
            {fields.slice(0, 50).map(([key, value]) => (
                <div key={key}>
                    <dt>{key.replace(/_/g, ' ')}</dt>
                    <dd>
                        {value && typeof value === 'object' ? (
                            depth >= 3 ? (
                                Object.keys(value).length + ' entries'
                            ) : (
                                <details>
                                    <summary>
                                        {Object.keys(value).length}{' '}
                                        {Object.keys(value).length === 1 ? 'entry' : 'entries'}
                                    </summary>
                                    <Details meta={value} depth={depth + 1} />
                                </details>
                            )
                        ) : typeof value === 'boolean' ? (
                            value ? (
                                'Yes'
                            ) : (
                                'No'
                            )
                        ) : (
                            String(value ?? 'Unavailable')
                        )}
                    </dd>
                </div>
            ))}
            {fields.length > 50 && <div>Showing the first 50 fields</div>}
        </dl>
    ) : (
        <p>No further details available.</p>
    );
}
export default ({ meta }: { meta: Record<string, unknown> }) => {
    const [open, setOpen] = useState(false);

    return (
        <div className={'self-center md:px-4'}>
            <Dialog open={open} onClose={() => setOpen(false)} hideCloseIcon title={'Event details'}>
                <Details meta={meta} />
                <Dialog.Footer>
                    <Button.Text onClick={() => setOpen(false)}>Close</Button.Text>
                </Dialog.Footer>
            </Dialog>
            <button
                aria-label={'View additional event metadata'}
                className={
                    'p-2 transition-colors duration-100 text-gray-400 group-hover:text-gray-300 group-hover:hover:text-gray-50'
                }
                onClick={() => setOpen(true)}
            >
                <ClipboardListIcon className={'w-5 h-5'} />
            </button>
        </div>
    );
};
