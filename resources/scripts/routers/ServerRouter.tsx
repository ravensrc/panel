import TransferListener from '@/components/server/TransferListener';
import React, { useEffect, useState } from 'react';
import { NavLink, Route, Switch, useRouteMatch } from 'react-router-dom';
import NavigationBar from '@/components/NavigationBar';
import TransitionRouter from '@/TransitionRouter';
import WebsocketHandler from '@/components/server/WebsocketHandler';
import { ServerContext } from '@/state/server';
import Can from '@/components/elements/Can';
import Spinner from '@/components/elements/Spinner';
import { NotFound, ServerError } from '@/components/elements/ScreenBlock';
import { httpErrorToHuman } from '@/api/http';
import { useStoreState } from 'easy-peasy';
import InstallListener from '@/components/server/InstallListener';
import ErrorBoundary from '@/components/elements/ErrorBoundary';
import Glyph from '@/components/elements/Icon';
import { ExternalLinkIcon } from 'lucide-react';
import { useLocation } from 'react-router';
import ConflictStateRenderer from '@/components/server/ConflictStateRenderer';
import PermissionRoute from '@/components/elements/PermissionRoute';
import routes from '@/routers/routes';

import {
    Terminal,
    Folder,
    Database,
    Calendar,
    Users,
    Archive,
    Network,
    Rocket,
    Settings,
    Activity,
    Menu,
    Server,
} from 'lucide-react';
const icons: Record<string, typeof Server> = {
    Console: Terminal,
    Files: Folder,
    Databases: Database,
    Schedules: Calendar,
    Users,
    Backups: Archive,
    Network,
    Startup: Rocket,
    Settings,
    Activity,
};
function Entry({ label }: { label: string }) {
    const Icon = icons[label] || Server;
    return (
        <>
            <Icon size={17} />
            {label}
        </>
    );
}
function ServerStatus() {
    const status = ServerContext.useStoreState((s) => s.status.value);
    const connected = ServerContext.useStoreState((s) => s.socket.connected);
    return (
        <small className='server-state' role='status'>
            {connected ? status || 'Connected' : 'Connecting'}
        </small>
    );
}

export default () => {
    const [expanded, toggle] = useState(false);
    const app = ServerContext.useStoreState((s) => s.server.data?.application);
    const name = ServerContext.useStoreState((s) => s.server.data?.name);

    const match = useRouteMatch<{ id: string }>();
    const location = useLocation();

    const rootAdmin = useStoreState((state) => state.user.data!.rootAdmin);
    const [error, setError] = useState('');

    const id = ServerContext.useStoreState((state) => state.server.data?.id);
    const uuid = ServerContext.useStoreState((state) => state.server.data?.uuid);
    const inConflictState = ServerContext.useStoreState((state) => state.server.inConflictState);
    const serverId = ServerContext.useStoreState((state) => state.server.data?.internalId);
    const getServer = ServerContext.useStoreActions((actions) => actions.server.getServer);
    const clearServerState = ServerContext.useStoreActions((actions) => actions.clearServerState);

    const to = (value: string, url = false) => {
        if (value === '/') {
            return url ? match.url : match.path;
        }
        return `${(url ? match.url : match.path).replace(/\/*$/, '')}/${value.replace(/^\/+/, '')}`;
    };

    useEffect(() => {
        setError('');

        getServer(match.params.id).catch((error) => {
            console.error(error);
            setError(httpErrorToHuman(error));
        });

        return () => {
            clearServerState();
        };
    }, [match.params.id]);

    return (
        <React.Fragment key={'server-router'}>
            <NavigationBar />
            {!uuid || !id ? (
                error ? (
                    <ServerError message={error} />
                ) : (
                    <Spinner size={'large'} centered />
                )
            ) : (
                <>
                    <div className='server-workspace'>
                        <aside className='server-menu'>
                            <button aria-expanded={expanded} onClick={() => toggle(!expanded)}>
                                <Menu size={18} />
                                {name}
                                <ServerStatus />
                            </button>
                            <strong>
                                {app?.logo && <img className='egg-mark' src={app.logo} alt='' />}
                                <span>
                                    {name}
                                    <ServerStatus />
                                </span>
                            </strong>
                            <nav
                                className={expanded ? 'expanded' : ''}
                                aria-label='Server pages'
                                onClick={() => toggle(false)}
                            >
                                {routes.server
                                    .filter((route) => !!route.name)
                                    .map((route) =>
                                        route.permission ? (
                                            <Can key={route.path} action={route.permission} matchAny>
                                                <NavLink to={to(route.path, true)} exact={route.exact}>
                                                    <Entry label={route.name!} />
                                                </NavLink>
                                            </Can>
                                        ) : (
                                            <NavLink key={route.path} to={to(route.path, true)} exact={route.exact}>
                                                <Entry label={route.name!} />
                                            </NavLink>
                                        )
                                    )}
                                {rootAdmin && (
                                    // eslint-disable-next-line react/jsx-no-target-blank
                                    <a
                                        aria-label='Manage server in administration'
                                        href={`/admin/servers/view/${serverId}`}
                                        target={'_blank'}
                                    >
                                        <Glyph icon={ExternalLinkIcon} /> Manage
                                    </a>
                                )}
                            </nav>
                        </aside>
                        <main className='server-main'>
                            <InstallListener />
                            <TransferListener />
                            <WebsocketHandler />
                            {inConflictState &&
                            (!rootAdmin || (rootAdmin && !location.pathname.endsWith(`/server/${id}`))) ? (
                                <ConflictStateRenderer />
                            ) : (
                                <ErrorBoundary>
                                    <TransitionRouter>
                                        <Switch location={location}>
                                            {routes.server.map(({ path, permission, component: Component }) => (
                                                <PermissionRoute
                                                    key={path}
                                                    permission={permission}
                                                    path={to(path)}
                                                    exact
                                                >
                                                    <Spinner.Suspense>
                                                        <Component />
                                                    </Spinner.Suspense>
                                                </PermissionRoute>
                                            ))}
                                            <Route path={'*'} component={NotFound} />
                                        </Switch>
                                    </TransitionRouter>
                                </ErrorBoundary>
                            )}
                        </main>
                    </div>
                </>
            )}
        </React.Fragment>
    );
};
