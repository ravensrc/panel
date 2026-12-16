import React, { useLayoutEffect, useRef } from 'react';
import { useLocation } from 'react-router';
import { reveal, restoreNavigation } from '@/motion';
export default function TransitionRouter({ children }: React.PropsWithChildren) {
    const ref = useRef<HTMLDivElement>(null);
    const { pathname } = useLocation();
    useLayoutEffect(() => {
        const animation = reveal(ref.current);
        const nav = document.querySelector<HTMLElement>('.server-menu nav, .account-menu nav');
        const stop = nav && restoreNavigation(nav, pathname.startsWith('/account') ? 'profile' : 'server');
        return () => {
            animation?.cancel();
            stop?.();
        };
    }, [pathname]);
    return (
        <div ref={ref} className='route-content'>
            {children}
        </div>
    );
}
