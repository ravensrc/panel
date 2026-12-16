import React, { useEffect, useState } from 'react';
import { Server } from '@/api/server/getServer';
import getServers from '@/api/getServers';
import ServerCard from '@/components/dashboard/ServerCard';
import PageContentBlock from '@/components/elements/PageContentBlock';
import useFlash from '@/plugins/useFlash';
import { useStoreState } from 'easy-peasy';
import { usePersistedState } from '@/plugins/usePersistedState';
import { Grid2X2, List, Star } from 'lucide-react';

import useSWR from 'swr';
import { PaginatedResult } from '@/api/http';
import Pagination from '@/components/elements/Pagination';
import { useLocation } from 'react-router-dom';

export default () => {
    const { search } = useLocation();
    const defaultPage = Number(new URLSearchParams(search).get('page') || '1');

    const [page, setPage] = useState(Number.isSafeInteger(defaultPage) && defaultPage > 0 ? defaultPage : 1);
    const { clearFlashes, clearAndAddHttpError } = useFlash();
    const uuid = useStoreState((state) => state.user.data!.uuid);
    const rootAdmin = useStoreState((state) => state.user.data!.rootAdmin);
    const [showOnlyAdmin, setShowOnlyAdmin] = usePersistedState(`${uuid}:show_all_servers`, false);

    const [dense, layout] = usePersistedState(uuid + ':compact', false);
    const [stars = [], pin] = usePersistedState<string[]>(uuid + ':pinned', []);
    const {
        data: servers,
        error,
        mutate,
    } = useSWR<PaginatedResult<Server>>(['/api/client/servers', showOnlyAdmin && rootAdmin, page], () =>
        getServers({ page, type: showOnlyAdmin && rootAdmin ? 'admin' : undefined })
    );

    useEffect(() => {
        if (!servers) return;
        if (servers.pagination.currentPage > 1 && !servers.items.length) {
            setPage(1);
        }
    }, [servers?.pagination.currentPage]);

    useEffect(() => {
        // Don't use react-router to handle changing this part of the URL, otherwise it
        // triggers a needless re-render. We just want to track this in the URL incase the
        // user refreshes the page.
        window.history.replaceState(window.history.state, document.title, `/${page <= 1 ? '' : `?page=${page}`}`);
    }, [page]);

    useEffect(() => {
        if (error) clearAndAddHttpError({ key: 'dashboard', error });
        if (!error) clearFlashes('dashboard');
    }, [error]);

    return (
        <PageContentBlock title={'Dashboard'} showFlashKey={'dashboard'}>
            <div className='page-title'>
                <h1>
                    Servers <small>{servers?.pagination.total}</small>
                </h1>
                {rootAdmin && (
                    <div className='segmented'>
                        <button
                            aria-pressed={!showOnlyAdmin}
                            onClick={() => {
                                setPage(1);
                                setShowOnlyAdmin(false);
                            }}
                        >
                            My servers
                        </button>
                        <button
                            aria-pressed={showOnlyAdmin}
                            onClick={() => {
                                setPage(1);
                                setShowOnlyAdmin(true);
                            }}
                        >
                            Other servers
                        </button>
                    </div>
                )}
            </div>
            <div className='server-view-tools'>
                <div className='segmented'>
                    <button aria-label='Grid view' aria-pressed={!dense} onClick={() => layout(false)}>
                        <Grid2X2 size={17} />
                    </button>
                    <button aria-label='Compact view' aria-pressed={dense} onClick={() => layout(true)}>
                        <List size={17} />
                    </button>
                </div>
            </div>
            {error && !servers ? (
                <button className='action' onClick={() => mutate()}>
                    Retry loading servers
                </button>
            ) : !servers ? (
                <div className='skeletons' role='status' aria-label='Loading servers'>
                    <div />
                    <div />
                    <div />
                </div>
            ) : (
                <Pagination data={servers} onPageSelect={setPage}>
                    {({ items }) =>
                        items.length > 0 ? (
                            <div className={'server-grid' + (dense ? ' compact' : '')}>
                                {[...items]
                                    .sort((a, b) => Number(stars.includes(b.uuid)) - Number(stars.includes(a.uuid)))
                                    .map((server) => (
                                        <div className='machine-slot' key={server.uuid}>
                                            <ServerCard server={server} />
                                            <button
                                                className='pin'
                                                aria-label={'Pin ' + server.name}
                                                aria-pressed={stars.includes(server.uuid)}
                                                onClick={() =>
                                                    pin(
                                                        stars.includes(server.uuid)
                                                            ? stars.filter((id) => id !== server.uuid)
                                                            : [...stars, server.uuid]
                                                    )
                                                }
                                            >
                                                <Star size={18} />
                                            </button>
                                        </div>
                                    ))}
                            </div>
                        ) : (
                            <p className='empty-state'>
                                {showOnlyAdmin
                                    ? 'There are no other servers to display.'
                                    : 'There are no servers associated with your account.'}
                            </p>
                        )
                    }
                </Pagination>
            )}
        </PageContentBlock>
    );
};
