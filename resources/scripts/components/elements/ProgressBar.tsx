import React from 'react';
import { useStoreState } from '@/state/hooks';
export default function ProgressBar() {
    const loading = useStoreState((s) => s.progress.pending > 0);
    return loading ? <div className='request-progress' role='progressbar' aria-label='Loading' /> : null;
}
