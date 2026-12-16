import { useLocation } from 'react-router-dom';
import React, { memo } from 'react';
import { ServerContext } from '@/state/server';
import Can from '@/components/elements/Can';
import ServerContentBlock from '@/components/elements/ServerContentBlock';
import isEqual from 'react-fast-compare';
import Spinner from '@/components/elements/Spinner';
import Features from '@feature/Features';
import PowerButtons from '@/components/server/console/PowerButtons';
import ServerDetailsBlock from '@/components/server/console/ServerDetailsBlock';
import { Alert } from '@/components/elements/alert';

const Console = React.lazy(() => import('./Console'));
const StatGraphs = React.lazy(() => import('./StatGraphs'));

export type PowerAction = 'start' | 'stop' | 'restart' | 'kill';

const ServerConsoleContainer = () => {
    const [focus, setFocus] = React.useState(false);
    const connected = ServerContext.useStoreState((s) => s.socket.connected);
    const overview = useLocation().pathname.endsWith('/overview');
    const app = ServerContext.useStoreState((s) => s.server.data!.application);
    const node = ServerContext.useStoreState((s) => s.server.data!.node);
    const name = ServerContext.useStoreState((state) => state.server.data!.name);
    const description = ServerContext.useStoreState((state) => state.server.data!.description);
    const isInstalling = ServerContext.useStoreState((state) => state.server.isInstalling);
    const isTransferring = ServerContext.useStoreState((state) => state.server.data!.isTransferring);
    const eggFeatures = ServerContext.useStoreState((state) => state.server.data!.eggFeatures, isEqual);
    const isNodeUnderMaintenance = ServerContext.useStoreState((state) => state.server.data!.isNodeUnderMaintenance);

    return (
        <ServerContentBlock title={overview ? 'Overview' : 'Console'}>
            {(isNodeUnderMaintenance || isInstalling || isTransferring) && (
                <Alert type={'warning'} className={'mb-4'}>
                    {isNodeUnderMaintenance
                        ? 'The node of this server is currently under maintenance and all actions are unavailable.'
                        : isInstalling
                        ? 'This server is currently running its installation process and most actions are unavailable.'
                        : 'This server is currently being transferred to another node and all actions are unavailable.'}
                </Alert>
            )}
            <div className='server-banner'>
                <div className='server-label'>
                    {app?.logo && <img className='egg-mark' src={app.logo} alt='' />}
                    <div>
                        <h1>{name}</h1>
                        <p>
                            {app?.name} &middot; {node}
                        </p>
                        <small>{description}</small>
                    </div>
                </div>

                <div>
                    <Can action={['control.start', 'control.stop', 'control.restart']} matchAny>
                        <PowerButtons className={'flex sm:justify-end space-x-2'} />
                    </Can>
                </div>
            </div>
            {overview ? (
                <ServerDetailsBlock className='overview-stats' />
            ) : (
                <div className={focus ? 'terminal-focus' : 'terminal-split'}>
                    <div className='terminal-tools'>
                        <strong>Console</strong>
                        <button
                            type='button'
                            onClick={() => {
                                setFocus(!focus);
                                requestAnimationFrame(() => window.dispatchEvent(new Event('resize')));
                            }}
                        >
                            {focus ? 'Show resources' : 'Focus terminal'}
                        </button>
                    </div>
                    <div className='console-body'>
                        <Spinner.Suspense>
                            <Console />
                        </Spinner.Suspense>
                    </div>
                    <ServerDetailsBlock className='console-stats' />
                </div>
            )}
            {overview && (
                <>
                    <div className='pair'>
                        <h2 className='minor-head'>Live performance</h2>
                        <span>{connected ? 'Current session' : 'Waiting for Wings'}</span>
                    </div>
                    <div className='graphs'>
                        <Spinner.Suspense>
                            <StatGraphs />
                        </Spinner.Suspense>
                    </div>
                </>
            )}
            <Features enabled={eggFeatures} />
        </ServerContentBlock>
    );
};

export default memo(ServerConsoleContainer, isEqual);
