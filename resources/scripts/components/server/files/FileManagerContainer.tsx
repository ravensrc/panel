import React, { useEffect } from 'react';
import { httpErrorToHuman } from '@/api/http';
import Fade from '@/components/elements/Fade';
import Spinner from '@/components/elements/Spinner';
import FileObjectRow from '@/components/server/files/FileObjectRow';
import FileManagerBreadcrumbs from '@/components/server/files/FileManagerBreadcrumbs';
import { FileObject } from '@/api/server/files/loadDirectory';
import NewDirectoryButton from '@/components/server/files/NewDirectoryButton';
import { NavLink, useLocation } from 'react-router-dom';
import Can from '@/components/elements/Can';
import { ServerError } from '@/components/elements/ScreenBlock';
import tw from 'twin.macro';
import { Button } from '@/components/elements/button/index';
import { ServerContext } from '@/state/server';
import useFileManagerSwr from '@/plugins/useFileManagerSwr';
import FileManagerStatus from '@/components/server/files/FileManagerStatus';
import MassActionsBar from '@/components/server/files/MassActionsBar';
import UploadButton from '@/components/server/files/UploadButton';
import ServerContentBlock from '@/components/elements/ServerContentBlock';
import { useStoreActions } from '@/state/hooks';
import ErrorBoundary from '@/components/elements/ErrorBoundary';
import { FileActionCheckbox } from '@/components/server/files/SelectFileCheckbox';
import { hashToPath } from '@/helpers';
import style from './style.module.css';

const sortFiles = (files: FileObject[]): FileObject[] => {
    const sortedFiles: FileObject[] = files
        .sort((a, b) => a.name.localeCompare(b.name))
        .sort((a, b) => (a.isFile === b.isFile ? 0 : a.isFile ? 1 : -1));
    return sortedFiles.filter((file, index) => index === 0 || file.name !== sortedFiles[index - 1].name);
};

export default () => {
    const [order, setOrder] = React.useState('name');
    const [query, setQuery] = React.useState('');
    const [page, setPage] = React.useState(0);
    const id = ServerContext.useStoreState((state) => state.server.data!.id);
    const { hash } = useLocation();
    const { data: files, error, mutate } = useFileManagerSwr();
    const directory = ServerContext.useStoreState((state) => state.files.directory);
    const clearFlashes = useStoreActions((actions) => actions.flashes.clearFlashes);
    const setDirectory = ServerContext.useStoreActions((actions) => actions.files.setDirectory);

    const setSelectedFiles = ServerContext.useStoreActions((actions) => actions.files.setSelectedFiles);
    const selectedFilesLength = ServerContext.useStoreState((state) => state.files.selectedFiles.length);

    useEffect(() => {
        clearFlashes('files');
        setSelectedFiles([]);
        setQuery('');
        setPage(0);
        setDirectory(hashToPath(hash));
    }, [hash]);

    useEffect(() => {
        mutate();
    }, [directory]);

    const matches = React.useMemo(
        () => sortFiles((files || []).filter((f) => f.name.toLowerCase().includes(query.trim().toLowerCase()))),
        [files, query]
    );
    const current = Math.min(page, Math.max(0, Math.ceil(matches.length / 100) - 1));
    const sorted = React.useMemo(
        () =>
            order === 'name'
                ? matches
                : [...matches].sort(
                      (a, b) =>
                          Number(a.isFile) - Number(b.isFile) ||
                          (order === 'size' ? b.size - a.size : b.modifiedAt.getTime() - a.modifiedAt.getTime())
                  ),
        [matches, order]
    );
    const visible = sorted.slice(current * 100, current * 100 + 100);
    function changePage(next: number) {
        setSelectedFiles([]);
        setPage(next);
    }
    const onSelectAllClick = (e: React.ChangeEvent<HTMLInputElement>) => {
        setSelectedFiles(e.currentTarget.checked ? visible.map((file) => file.name) : []);
    };

    if (error) {
        return <ServerError message={httpErrorToHuman(error)} onRetry={() => mutate()} />;
    }

    return (
        <ServerContentBlock title={'File Manager'} showFlashKey={'files'}>
            <div className='directory-summary'>
                <b>{files?.filter((f) => !f.isFile).length ?? '-'} folders</b> &middot;{' '}
                {files?.filter((f) => f.isFile).length ?? '-'} files
            </div>
            <ErrorBoundary>
                <div className={'flex flex-wrap-reverse md:flex-nowrap mb-4'}>
                    <FileManagerBreadcrumbs
                        renderLeft={
                            <FileActionCheckbox
                                aria-label='Select files on this page'
                                type={'checkbox'}
                                css={tw`mx-4`}
                                checked={!!visible.length && selectedFilesLength === visible.length}
                                onChange={onSelectAllClick}
                            />
                        }
                    />
                    <Can action={'file.create'}>
                        <div className={style.manager_actions}>
                            <FileManagerStatus />
                            <NewDirectoryButton />
                            <UploadButton />
                            <NavLink to={`/server/${id}/files/new${window.location.hash}`}>
                                <Button>New File</Button>
                            </NavLink>
                        </div>
                    </Can>
                </div>
            </ErrorBoundary>
            <div className='resource-tools'>
                <select
                    aria-label='Sort files'
                    value={order}
                    onChange={(e) => {
                        changePage(0);
                        setOrder(e.target.value);
                    }}
                >
                    <option value='name'>Name</option>
                    <option value='size'>Largest first</option>
                    <option value='date'>Recently updated</option>
                </select>
                <input
                    type='search'
                    placeholder='Filter this directory'
                    aria-label='Filter this directory'
                    value={query}
                    onChange={(e) => {
                        changePage(0);
                        setQuery(e.target.value);
                    }}
                />
                <span role='status'>
                    {matches.length} items {selectedFilesLength > 0 && ' / ' + selectedFilesLength + ' selected'}
                </span>
                <button onClick={() => mutate()}>Refresh</button>
                {matches.length > 100 && (
                    <>
                        <button disabled={!current} onClick={() => changePage(current - 1)}>
                            Previous
                        </button>
                        <span>
                            {current + 1} / {Math.ceil(matches.length / 100)}
                        </span>
                        <button
                            disabled={(current + 1) * 100 >= matches.length}
                            onClick={() => changePage(current + 1)}
                        >
                            Next
                        </button>
                    </>
                )}
            </div>
            {!files ? (
                <Spinner size={'large'} centered />
            ) : (
                <>
                    {!matches.length ? (
                        <p className='empty-state'>
                            {files.length ? 'No matching files.' : 'This directory is empty.'}
                        </p>
                    ) : (
                        <Fade appear in>
                            <div>
                                {visible.map((file) => (
                                    <FileObjectRow key={file.key} file={file} />
                                ))}
                                <MassActionsBar />
                            </div>
                        </Fade>
                    )}
                </>
            )}
        </ServerContentBlock>
    );
};
