import { Archive as SectionIcon } from 'lucide-react';
import ResourceIndex from '@/components/elements/ResourceIndex';
import React, { useContext, useEffect, useState } from 'react';
import Spinner from '@/components/elements/Spinner';
import useFlash from '@/plugins/useFlash';
import Can from '@/components/elements/Can';
import CreateBackupButton from '@/components/server/backups/CreateBackupButton';
import FlashMessageRender from '@/components/FlashMessageRender';
import BackupRow from '@/components/server/backups/BackupRow';
import tw from 'twin.macro';
import getServerBackups, { Context as ServerBackupContext } from '@/api/swr/getServerBackups';
import { ServerContext } from '@/state/server';
import ServerContentBlock from '@/components/elements/ServerContentBlock';
import Pagination from '@/components/elements/Pagination';

const BackupContainer = () => {
    const { page, setPage } = useContext(ServerBackupContext);
    const { clearFlashes, clearAndAddHttpError } = useFlash();
    const { data: backups, error, isValidating } = getServerBackups();

    const backupLimit = ServerContext.useStoreState((state) => state.server.data!.featureLimits.backups);

    useEffect(() => {
        if (!error) {
            clearFlashes('backups');

            return;
        }

        clearAndAddHttpError({ error, key: 'backups' });
    }, [error]);

    if (error && !isValidating && !backups)
        return (
            <ServerContentBlock title='Backups'>
                <FlashMessageRender byKey='backups' />
                <button className='action' onClick={() => window.location.reload()}>
                    Retry
                </button>
            </ServerContentBlock>
        );
    if (!backups || (error && isValidating)) {
        return <Spinner size={'large'} centered />;
    }

    return (
        <ServerContentBlock title={'Backups'}>
            <div className='resource-intro'>
                <SectionIcon size={22} />
                <div>
                    <h2>Recovery points</h2>
                    <p>Backups preserve server files. Lock important recovery points to prevent accidental removal.</p>
                </div>
                <Can action={'backup.create'}>
                    <div css={tw`sm:flex items-center justify-end`}>
                        {backupLimit > 0 && backupLimit > backups.backupCount && (
                            <CreateBackupButton css={tw`w-full sm:w-auto`} />
                        )}
                    </div>
                </Can>
            </div>
            <FlashMessageRender byKey={'backups'} css={tw`mb-4`} />
            <Pagination data={backups} onPageSelect={setPage}>
                {({ items }) =>
                    !items.length ? (
                        // Don't show any error messages if the server has no backups and the user cannot
                        // create additional ones for the server.
                        !backupLimit ? null : (
                            <p className='empty-state'>
                                {page > 1
                                    ? "Looks like we've run out of backups to show you, try going back a page."
                                    : 'No recovery points saved yet.'}
                            </p>
                        )
                    ) : (
                        <ResourceIndex
                            items={items}
                            label='backups'
                            describe={(b) => b.name}
                            limit={backupLimit}
                            count={backups.backupCount}
                            detail={items.filter((b) => b.isLocked).length + ' locked on page'}
                        >
                            {(backup, index) => (
                                <BackupRow key={backup.uuid} backup={backup} css={index > 0 ? tw`mt-2` : undefined} />
                            )}
                        </ResourceIndex>
                    )
                }
            </Pagination>
            {backupLimit === 0 && (
                <p className='empty-state'>
                    Backups cannot be created for this server because the backup limit is set to 0.
                </p>
            )}
        </ServerContentBlock>
    );
};

export default () => {
    const [page, setPage] = useState<number>(1);
    return (
        <ServerBackupContext.Provider value={{ page, setPage }}>
            <BackupContainer />
        </ServerBackupContext.Provider>
    );
};
