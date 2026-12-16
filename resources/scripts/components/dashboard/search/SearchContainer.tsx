import React, { useState } from 'react';
import Glyph from '@/components/elements/Icon';
import { SearchIcon } from 'lucide-react';
import useEventListener from '@/plugins/useEventListener';
import SearchModal from '@/components/dashboard/search/SearchModal';
import Tooltip from '@/components/elements/tooltip/Tooltip';

export default () => {
    const [visible, setVisible] = useState(false);

    useEventListener('keydown', (e: KeyboardEvent) => {
        if (['input', 'textarea'].indexOf(((e.target as HTMLElement).tagName || 'input').toLowerCase()) < 0) {
            if (!visible && (e.metaKey || e.ctrlKey) && e.key.toLowerCase() === '/') {
                e.preventDefault();
                setVisible(true);
            }
        }
    });

    return (
        <>
            <SearchModal open={visible} onClose={() => setVisible(false)} />
            <Tooltip placement={'bottom'} content={'Search'}>
                <button aria-label='Search servers' className={'navigation-link'} onClick={() => setVisible(true)}>
                    <Glyph icon={SearchIcon} />
                    <span>
                        Find a server <kbd>Ctrl /</kbd>
                    </span>
                </button>
            </Tooltip>
        </>
    );
};
