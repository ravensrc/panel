import React, { useEffect, useState } from 'react';
import { Websocket } from '@/plugins/Websocket';
import { ServerContext } from '@/state/server';
import getWebsocketToken from '@/api/server/getWebsocketToken';
import ContentContainer from '@/components/elements/ContentContainer';
import Fade from '@/components/elements/Fade';
import Spinner from '@/components/elements/Spinner';
import tw from 'twin.macro';

const reconnectErrors = ['jwt: exp claim is invalid', 'jwt: created too far in past (denylist)'];

export default () => {
    const [error, setError] = useState<'connecting' | string>('');
    const { connected } = ServerContext.useStoreState((state) => state.socket);
    const uuid = ServerContext.useStoreState((state) => state.server.data?.uuid);
    const setServerStatus = ServerContext.useStoreActions((actions) => actions.status.setServerStatus);
    const { setInstance, setConnectionState } = ServerContext.useStoreActions((actions) => actions.socket);

    useEffect(() => {
        if (connected) setError('');
    }, [connected]);

    useEffect(() => {
        if (!uuid) return;

        let dispose: () => void;
        const connect = () => {
            const socket = new Websocket();
            const controller = new AbortController();
            const { signal } = controller;
            dispose = () => {
                controller.abort();
                socket.removeAllListeners();
                socket.close();
            };

            let updating = false;
            const updateToken = async () => {
                if (updating) return;
                updating = true;
                try {
                    const { token } = await getWebsocketToken(uuid, signal);
                    if (!signal.aborted) socket.setToken(token, true);
                } catch {
                    if (!signal.aborted) setError('Unable to renew the console connection. Please refresh the page.');
                } finally {
                    updating = false;
                }
            };

            socket.on('auth success', () => setConnectionState(true));
            socket.on('SOCKET_CLOSE', () => setConnectionState(false));
            socket.on('SOCKET_CONNECT_ERROR', () => {
                setError('Failed to connect to websocket instance after multiple attempts: try refreshing the page.');
            });
            socket.on('SOCKET_ERROR', () => {
                setError('connecting');
                setConnectionState(false);
            });
            socket.on('status', (status) => setServerStatus(status));

            socket.on('daemon error', (message) => {
                console.warn('Got error message from daemon socket:', message);
            });

            socket.on('token expiring', () => updateToken());
            socket.on('token expired', () => updateToken());
            socket.on('jwt error', (error: string) => {
                setConnectionState(false);
                console.warn('JWT validation error from wings:', error);

                if (reconnectErrors.find((v) => error.toLowerCase().indexOf(v) >= 0)) {
                    updateToken();
                } else {
                    setError(
                        'There was an error validating the credentials provided for the websocket. Please refresh the page.'
                    );
                }
            });

            socket.on('transfer status', (status: string) => {
                if (status === 'starting' || status === 'success') {
                    return;
                }

                // This code forces a reconnection to the websocket which will connect us to the target node instead of the source node
                // in order to be able to receive transfer logs from the target node.
                dispose();
                setError('connecting');
                setConnectionState(false);
                setInstance(null);
                connect();
            });

            getWebsocketToken(uuid, signal)
                .then(({ token, socket: url }) => {
                    if (signal.aborted) return;
                    socket.setToken(token).connect(url);
                    setInstance(socket);
                })
                .catch(() => {
                    if (!signal.aborted) setError('Unable to connect to the console. Please refresh the page.');
                });
        };

        connect();
        return () => {
            dispose();
            setInstance(null);
            setConnectionState(false);
        };
    }, [uuid, setConnectionState, setInstance, setServerStatus]);

    return error ? (
        <Fade in appear>
            <div css={tw`bg-red-500 py-2`}>
                <ContentContainer css={tw`flex items-center justify-center`}>
                    {error === 'connecting' ? (
                        <>
                            <Spinner size={'small'} />
                            <p css={tw`ml-2 text-sm text-red-100`}>
                                We&apos;re having some trouble connecting to your server, please wait...
                            </p>
                        </>
                    ) : (
                        <p css={tw`ml-2 text-sm text-white`}>{error}</p>
                    )}
                </ContentContainer>
            </div>
        </Fade>
    ) : null;
};
