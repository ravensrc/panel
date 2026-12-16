import { Network as SectionIcon } from 'lucide-react';
import ResourceIndex from '@/components/elements/ResourceIndex';
import React, { useEffect, useState } from 'react';
import Spinner from '@/components/elements/Spinner';
import { useFlashKey } from '@/plugins/useFlash';
import ServerContentBlock from '@/components/elements/ServerContentBlock';
import { ServerContext } from '@/state/server';
import AllocationRow from '@/components/server/network/AllocationRow';
import Button from '@/components/elements/Button';
import createServerAllocation from '@/api/server/network/createServerAllocation';
import tw from 'twin.macro';
import Can from '@/components/elements/Can';
import SpinnerOverlay from '@/components/elements/SpinnerOverlay';
import getServerAllocations from '@/api/swr/getServerAllocations';
import isEqual from 'react-fast-compare';
import { useDeepCompareEffect } from '@/plugins/useDeepCompareEffect';

const NetworkContainer = () => {
    const [loading, setLoading] = useState(false);
    const uuid = ServerContext.useStoreState((state) => state.server.data!.uuid);
    const allocationLimit = ServerContext.useStoreState((state) => state.server.data!.featureLimits.allocations);
    const allocations = ServerContext.useStoreState((state) => state.server.data!.allocations, isEqual);
    const setServerFromState = ServerContext.useStoreActions((actions) => actions.server.setServerFromState);

    const { clearFlashes, clearAndAddHttpError } = useFlashKey('server:network');
    const { data, error, mutate } = getServerAllocations();

    useEffect(() => {
        mutate(allocations);
    }, []);

    useEffect(() => {
        clearAndAddHttpError(error);
    }, [error]);

    useDeepCompareEffect(() => {
        if (!data) return;

        setServerFromState((state) => ({ ...state, allocations: data }));
    }, [data]);

    const onCreateAllocation = () => {
        clearFlashes();

        setLoading(true);
        createServerAllocation(uuid)
            .then((allocation) => {
                setServerFromState((s) => ({ ...s, allocations: s.allocations.concat(allocation) }));
                return mutate(data?.concat(allocation), false);
            })
            .catch((error) => clearAndAddHttpError(error))
            .then(() => setLoading(false));
    };

    return (
        <ServerContentBlock showFlashKey={'server:network'} title={'Network'}>
            <div className='resource-intro'>
                <SectionIcon size={22} />
                <div>
                    <h2>Ports and addresses</h2>
                    <p>
                        The primary allocation is the default connection address. Keep notes on how each additional port
                        is used.
                    </p>
                </div>
                {data && allocationLimit > 0 && (
                    <Can action={'allocation.create'}>
                        <SpinnerOverlay visible={loading} />
                        <div css={tw`sm:flex items-center justify-end`}>
                            {allocationLimit > data.length && (
                                <Button css={tw`w-full sm:w-auto`} color={'primary'} onClick={onCreateAllocation}>
                                    Create Allocation
                                </Button>
                            )}
                        </div>
                    </Can>
                )}
            </div>
            {!data ? (
                <Spinner size={'large'} centered />
            ) : (
                <>
                    {
                        <ResourceIndex
                            items={data}
                            label='allocations'
                            describe={(a) => (a.alias || a.ip) + ':' + a.port + ' ' + (a.notes || '')}
                            limit={allocationLimit}
                        >
                            {(allocation) => (
                                <AllocationRow key={`${allocation.ip}:${allocation.port}`} allocation={allocation} />
                            )}
                        </ResourceIndex>
                    }
                </>
            )}
        </ServerContentBlock>
    );
};

export default NetworkContainer;
