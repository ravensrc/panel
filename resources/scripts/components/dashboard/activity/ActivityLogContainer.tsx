import ActivityTools from '@/components/elements/activity/ActivityTools';
import React, { useEffect, useState } from 'react';
import { ActivityLogFilters, useActivityLogs } from '@/api/account/activity';
import { useFlashKey } from '@/plugins/useFlash';
import PageContentBlock from '@/components/elements/PageContentBlock';
import FlashMessageRender from '@/components/FlashMessageRender';
import { useHistory } from 'react-router-dom';
import PaginationFooter from '@/components/elements/table/PaginationFooter';
import { MonitorIcon } from 'lucide-react';
import Spinner from '@/components/elements/Spinner';
import ActivityLogEntry from '@/components/elements/activity/ActivityLogEntry';
import Tooltip from '@/components/elements/tooltip/Tooltip';
import useLocationHash from '@/plugins/useLocationHash';

export default () => {
    const history = useHistory();
    const { hash } = useLocationHash();
    const { clearAndAddHttpError } = useFlashKey('account');
    const [filters, setFilters] = useState<ActivityLogFilters>({ page: 1, sorts: { timestamp: -1 } });
    const { data, isValidating, error } = useActivityLogs(filters, {
        revalidateOnMount: true,
        revalidateOnFocus: false,
    });

    useEffect(() => {
        setFilters((value) => ({ ...value, page: 1, filters: { event: hash.event } }));
    }, [hash]);

    useEffect(() => {
        clearAndAddHttpError(error);
    }, [error]);

    return (
        <PageContentBlock title='Account Activity Log'>
            <h1 className='section-title'>Account activity</h1>
            <FlashMessageRender byKey={'account'} />
            <ActivityTools
                key={String(hash.event || '')}
                initial={String(hash.event || '')}
                onChange={(event, direction) => {
                    if (!event && history.location.hash) history.replace({ ...history.location, hash: '' });
                    setFilters({ page: 1, filters: { event }, sorts: { timestamp: direction } });
                }}
            />

            {!data && isValidating ? (
                <Spinner centered />
            ) : (
                <div className='event-list'>
                    {!data?.items.length && !error && <p className='empty-state'>No matching events.</p>}
                    {data?.items.map((activity) => (
                        <ActivityLogEntry key={activity.id} activity={activity}>
                            {typeof activity.properties.useragent === 'string' && (
                                <Tooltip content={activity.properties.useragent} placement={'top'}>
                                    <span>
                                        <MonitorIcon />
                                    </span>
                                </Tooltip>
                            )}
                        </ActivityLogEntry>
                    ))}
                </div>
            )}
            {!!data?.items.length && data && (
                <PaginationFooter
                    pagination={data.pagination}
                    onPageSelect={(page) => setFilters((value) => ({ ...value, page }))}
                />
            )}
        </PageContentBlock>
    );
};
