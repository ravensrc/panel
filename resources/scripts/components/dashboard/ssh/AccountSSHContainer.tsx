import React, { useEffect } from 'react';
import { Settings } from '@/components/dashboard/Settings';
import SpinnerOverlay from '@/components/elements/SpinnerOverlay';
import FlashMessageRender from '@/components/FlashMessageRender';
import tw from 'twin.macro';
import { useSSHKeys } from '@/api/account/ssh-keys';
import { useFlashKey } from '@/plugins/useFlash';
import Glyph from '@/components/elements/Icon';
import { KeyIcon } from 'lucide-react';
import { format } from 'date-fns';
import CreateSSHKeyForm from '@/components/dashboard/ssh/CreateSSHKeyForm';
import DeleteSSHKeyButton from '@/components/dashboard/ssh/DeleteSSHKeyButton';

export default () => {
    const { clearAndAddHttpError } = useFlashKey('account');
    const { data, isValidating, error } = useSSHKeys({
        revalidateOnMount: true,
        revalidateOnFocus: false,
    });

    useEffect(() => {
        clearAndAddHttpError(error);
    }, [error]);

    return (
        <Settings title='SSH keys' description='Authorize an SSH public key for SFTP access to your files.'>
            <FlashMessageRender byKey={'account'} />
            <div className='credentials'>
                <div className='key-count'>{data?.length ?? 0} registered</div>
                <details>
                    <summary>Add SSH Key</summary>
                    <div className='key-content'>
                        <CreateSSHKeyForm />
                    </div>
                </details>
                <div className='key-content'>
                    <SpinnerOverlay visible={!data && isValidating} />
                    {!data || !data.length ? (
                        <p css={tw`text-center text-sm`}>
                            {!data ? 'Loading...' : 'No SSH Keys exist for this account.'}
                        </p>
                    ) : (
                        data.map((key) => (
                            <div className='credential-line' key={key.fingerprint}>
                                <Glyph icon={KeyIcon} css={tw`text-neutral-300`} />
                                <div css={tw`flex-1`}>
                                    <p css={tw`text-sm break-words font-medium`}>{key.name}</p>
                                    <p css={tw`text-xs mt-1 font-mono truncate`}>SHA256:{key.fingerprint}</p>
                                    <p css={tw`text-xs mt-1 text-neutral-300 uppercase`}>
                                        Added on:&nbsp;
                                        {format(key.createdAt, 'MMM do, yyyy HH:mm')}
                                    </p>
                                </div>
                                <DeleteSSHKeyButton name={key.name} fingerprint={key.fingerprint} />
                            </div>
                        ))
                    )}
                </div>
            </div>
        </Settings>
    );
};
