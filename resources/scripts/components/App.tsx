import { MotionConfig } from 'framer-motion';
import React, { lazy } from 'react';
import { Route, Router, Switch } from 'react-router-dom';
import { StoreProvider } from 'easy-peasy';
import { store } from '@/state';
import { SiteSettings } from '@/state/settings';
import ProgressBar from '@/components/elements/ProgressBar';
import { NotFound } from '@/components/elements/ScreenBlock';
import { transition } from '@/motion';
import GlobalStylesheet from '@/assets/css/GlobalStylesheet';
import { history } from '@/components/history';
import { setupInterceptors } from '@/api/interceptors';
import AuthenticatedRoute from '@/components/elements/AuthenticatedRoute';
import { ServerContext } from '@/state/server';
import '@/assets/tailwind.css';
import Spinner from '@/components/elements/Spinner';

const DashboardRouter = lazy(() => import('@/routers/DashboardRouter'));
const ServerRouter = lazy(() => import('@/routers/ServerRouter'));
const AuthenticationRouter = lazy(() => import('@/routers/AuthenticationRouter'));

interface ExtendedWindow extends Window {
    SiteConfiguration?: SiteSettings;
    ravensrcUser?: {
        uuid: string;
        username: string;
        email: string;
        /* eslint-disable camelcase */
        root_admin: boolean;
        use_totp: boolean;
        language: string;
        updated_at: string;
        created_at: string;
        /* eslint-enable camelcase */
    };
}

setupInterceptors(history);

const App = () => {
    const { ravensrcUser, SiteConfiguration } = window as ExtendedWindow;
    if (ravensrcUser && !store.getState().user.data) {
        store.getActions().user.setUserData({
            uuid: ravensrcUser.uuid,
            username: ravensrcUser.username,
            email: ravensrcUser.email,
            language: ravensrcUser.language,
            rootAdmin: ravensrcUser.root_admin,
            useTotp: ravensrcUser.use_totp,
            createdAt: new Date(ravensrcUser.created_at),
            updatedAt: new Date(ravensrcUser.updated_at),
        });
    }

    if (!store.getState().settings.data) {
        store.getActions().settings.setSettings(SiteConfiguration!);
    }

    return (
        <>
            <GlobalStylesheet />
            <MotionConfig reducedMotion='user' transition={transition}>
                <StoreProvider store={store}>
                    <ProgressBar />
                    <div className='raven-app'>
                        <Router history={history}>
                            <Switch>
                                <Route path={'/auth'}>
                                    <Spinner.Suspense>
                                        <AuthenticationRouter />
                                    </Spinner.Suspense>
                                </Route>
                                <AuthenticatedRoute path={'/server/:id'}>
                                    <Spinner.Suspense>
                                        <ServerContext.Provider>
                                            <ServerRouter />
                                        </ServerContext.Provider>
                                    </Spinner.Suspense>
                                </AuthenticatedRoute>
                                <AuthenticatedRoute path={'/'}>
                                    <Spinner.Suspense>
                                        <DashboardRouter />
                                    </Spinner.Suspense>
                                </AuthenticatedRoute>
                                <Route path={'*'}>
                                    <NotFound />
                                </Route>
                            </Switch>
                        </Router>
                        <footer className='panel-bottom'>
                            <span>
                                &copy; {new Date().getFullYear()} <a href='https://ravensrc.net'>RavenSRC</a>
                            </span>
                            <a href='/logos/NOTICE.txt'>Credits</a>
                            <a href='https://ravensrc.net'>Help</a>
                        </footer>
                    </div>
                </StoreProvider>
            </MotionConfig>
        </>
    );
};

export default App;
