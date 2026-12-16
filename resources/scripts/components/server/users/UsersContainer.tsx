import { Users as SectionIcon } from 'lucide-react';
import ResourceIndex from '@/components/elements/ResourceIndex';
import React, { useEffect, useState } from 'react';
import { ServerContext } from '@/state/server';
import { Actions, useStoreActions } from 'easy-peasy';
import { ApplicationStore } from '@/state';
import { ServerError } from '@/components/elements/ScreenBlock';
import Spinner from '@/components/elements/Spinner';
import AddSubuserButton from '@/components/server/users/AddSubuserButton';
import UserRow from '@/components/server/users/UserRow';
import FlashMessageRender from '@/components/FlashMessageRender';
import getServerSubusers from '@/api/server/users/getServerSubusers';
import { httpErrorToHuman } from '@/api/http';
import Can from '@/components/elements/Can';
import ServerContentBlock from '@/components/elements/ServerContentBlock';
import tw from 'twin.macro';

export default () => {
    const [loading, setLoading] = useState(true);

    const uuid = ServerContext.useStoreState((state) => state.server.data!.uuid);
    const subusers = ServerContext.useStoreState((state) => state.subusers.data);
    const setSubusers = ServerContext.useStoreActions((actions) => actions.subusers.setSubusers);

    const getPermissions = useStoreActions((actions: Actions<ApplicationStore>) => actions.permissions.getPermissions);
    const { clearFlashes } = useStoreActions((actions: Actions<ApplicationStore>) => actions.flashes);

    const [failure, setFailure] = useState('');
    const [attempt, retry] = useState(0);
    useEffect(() => {
        let active = true;
        clearFlashes('users');
        setFailure('');
        setLoading(true);
        Promise.all([getServerSubusers(uuid), getPermissions()])
            .then(([list]) => {
                if (active) setSubusers(list);
            })
            .catch((error) => {
                if (active) setFailure(httpErrorToHuman(error));
            })
            .finally(() => {
                if (active) setLoading(false);
            });
        return () => {
            active = false;
        };
    }, [uuid, attempt]);
    if (failure) return <ServerError message={failure} onRetry={() => retry((n) => n + 1)} />;
    if (loading) return <Spinner size='large' centered />;
    return (
        <ServerContentBlock title={'Users'}>
            <div className='resource-intro'>
                <SectionIcon size={22} />
                <div>
                    <h2>Shared access</h2>
                    <p>Invite users by email and choose which actions they can perform on this server.</p>
                </div>
                <Can action={'user.create'}>
                    <div css={tw`flex justify-end mt-6`}>
                        <AddSubuserButton />
                    </div>
                </Can>
            </div>
            <FlashMessageRender byKey={'users'} css={tw`mb-4`} />
            {!subusers.length ? (
                <p className='empty-state'>No additional users have access to this server.</p>
            ) : (
                <ResourceIndex
                    items={subusers}
                    label='users'
                    describe={(u) => u.email}
                    detail={subusers.filter((u) => u.twoFactorEnabled).length + ' using two-factor authentication'}
                >
                    {(subuser) => <UserRow key={subuser.uuid} subuser={subuser} />}
                </ResourceIndex>
            )}
        </ServerContentBlock>
    );
};
