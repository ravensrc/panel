import React, { useEffect, useState } from 'react';
import { useStoreState } from '@/state/hooks';

function Avatar({ name }: { name?: string }) {
    const [version, setVersion] = useState(0);
    useEffect(() => {
        const update = () => setVersion((v) => v + 1);
        window.addEventListener('avatar-updated', update);
        return () => window.removeEventListener('avatar-updated', update);
    }, []);
    return (
        <img
            className='raven-avatar'
            alt=''
            referrerPolicy='no-referrer'
            src={
                name && name !== 'system'
                    ? '/profile/avatar/' + encodeURIComponent(name) + '?v=' + version
                    : '/avatar.svg'
            }
            onError={(e) => {
                if (!e.currentTarget.src.endsWith('/avatar.svg')) e.currentTarget.src = '/avatar.svg';
            }}
        />
    );
}
function UserAvatar() {
    return <Avatar name={useStoreState((state) => state.user.data?.uuid)} />;
}
export default Object.assign(Avatar, { User: UserAvatar });
