import { Row } from '@/components/dashboard/Settings';
import React from 'react';
import { ServerContext } from '@/state/server';
import { useStoreState } from 'easy-peasy';
import RenameServerBox from '@/components/server/settings/RenameServerBox';
import FlashMessageRender from '@/components/FlashMessageRender';
import Can from '@/components/elements/Can';
import ReinstallServerBox from '@/components/server/settings/ReinstallServerBox';
import tw from 'twin.macro';
import ServerContentBlock from '@/components/elements/ServerContentBlock';
import isEqual from 'react-fast-compare';
import CopyOnClick from '@/components/elements/CopyOnClick';
import { ip } from '@/lib/formatters';

export default () => {
    const username = useStoreState((state) => state.user.data!.username);
    const id = ServerContext.useStoreState((state) => state.server.data!.id);
    const uuid = ServerContext.useStoreState((state) => state.server.data!.uuid);
    const node = ServerContext.useStoreState((state) => state.server.data!.node);
    const sftp = ServerContext.useStoreState((state) => state.server.data!.sftpDetails, isEqual);

    return (
        <ServerContentBlock title={'Settings'}>
            <FlashMessageRender byKey={'settings'} css={tw`mb-4`} />
            <div className='settings-sheet server-preferences'>
                <Can action='settings.rename'>
                    <Row title='Server identity' hint='The name and description appear in your server list.'>
                        <RenameServerBox />
                    </Row>
                </Can>
                <Row title='Server identifiers' hint='Select a value to copy it.'>
                    <div className='connection-info'>
                        <CopyOnClick text={uuid}>
                            <button>
                                <span>Server ID</span>
                                <code>{uuid}</code>
                            </button>
                        </CopyOnClick>
                        <CopyOnClick text={node}>
                            <button>
                                <span>Node</span>
                                <code>{node}</code>
                            </button>
                        </CopyOnClick>
                    </div>
                </Row>
                <Can action='file.sftp'>
                    <Row
                        title='File transfer'
                        hint='Use your panel password or an authorized SSH key with an SFTP client.'
                    >
                        <div className='connection-info'>
                            <CopyOnClick text={'sftp://' + ip(sftp.ip) + ':' + sftp.port}>
                                <button>
                                    <span>Address</span>
                                    <code>{'sftp://' + ip(sftp.ip) + ':' + sftp.port}</code>
                                </button>
                            </CopyOnClick>
                            <CopyOnClick text={username + '.' + id}>
                                <button>
                                    <span>Username</span>
                                    <code>
                                        {username}.{id}
                                    </code>
                                </button>
                            </CopyOnClick>
                            <a
                                className='action quiet'
                                href={'sftp://' + username + '.' + id + '@' + ip(sftp.ip) + ':' + sftp.port}
                            >
                                Launch SFTP
                            </a>
                        </div>
                    </Row>
                </Can>
                <Can action='settings.reinstall'>
                    <Row title='Recovery' hint='Reinstallation can change or remove files.'>
                        <details className='danger-zone'>
                            <summary>Reinstall this server</summary>
                            <ReinstallServerBox />
                        </details>
                    </Row>
                </Can>
            </div>
        </ServerContentBlock>
    );
};
