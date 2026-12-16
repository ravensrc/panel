import { ServerContext } from '@/state/server';
import ActivityTools from '@/components/elements/activity/ActivityTools';
import React, { useEffect, useState } from 'react';
import { useActivityLogs } from '@/api/server/activity';
import ServerContentBlock from '@/components/elements/ServerContentBlock';
import { useFlashKey } from '@/plugins/useFlash';
import FlashMessageRender from '@/components/FlashMessageRender';
import Spinner from '@/components/elements/Spinner';
import ActivityLogEntry from '@/components/elements/activity/ActivityLogEntry';
import PaginationFooter from '@/components/elements/table/PaginationFooter';
import { ActivityLogFilters } from '@/api/account/activity';
import { useHistory } from 'react-router-dom';
import useLocationHash from '@/plugins/useLocationHash';

export default () => {
    const resource = ServerContext.useStoreState((s) => s.server.data?.name);
    const history = useHistory();
    const { hash } = useLocationHash();
    const { clearAndAddHttpError } = useFlashKey('server:activity');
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
        <ServerContentBlock title={'Activity Log'}>
            <FlashMessageRender byKey={'server:activity'} />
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
                        <ActivityLogEntry resource={resource} key={activity.id} activity={activity}>
                            <span />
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
        </ServerContentBlock>
    );
};
