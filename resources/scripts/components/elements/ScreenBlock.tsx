import React from 'react';
import PageContentBlock from '@/components/elements/PageContentBlock';
import Glyph from '@/components/elements/Icon';
import { ArrowLeftIcon, RefreshCwIcon } from 'lucide-react';
import { CircleAlert, ShieldOff, MapPinOff, type LucideIcon } from 'lucide-react';

interface BaseProps {
    title: string;
    code?: number;
    icon?: LucideIcon;
    message: string;
    onRetry?: () => void;
    onBack?: () => void;
}

interface PropsWithRetry extends BaseProps {
    onRetry?: () => void;
    onBack?: never;
}

interface PropsWithBack extends BaseProps {
    onBack?: () => void;
    onRetry?: never;
}

export type ScreenBlockProps = PropsWithBack | PropsWithRetry;

const ScreenBlock = ({ title, icon: Symbol = CircleAlert, code, message, onBack, onRetry }: ScreenBlockProps) => (
    <PageContentBlock>
        <section role='alert' className='screen-feedback'>
            <Symbol aria-hidden size={36} strokeWidth={1.6} />
            {code && <strong>{code}</strong>}
            <div>
                <h2>{title}</h2>
                <p>{message}</p>
                {(onRetry || onBack) && (
                    <button type='button' className='action' onClick={onRetry || onBack}>
                        <Glyph icon={onRetry ? RefreshCwIcon : ArrowLeftIcon} /> {onRetry ? 'Retry' : 'Back'}
                    </button>
                )}
                <a className='action quiet' href='/'>
                    All servers
                </a>
            </div>
        </section>
    </PageContentBlock>
);

type ServerErrorProps = (Omit<PropsWithBack, 'icon' | 'title'> | Omit<PropsWithRetry, 'icon' | 'title'>) & {
    title?: string;
};

const ServerError = ({ title, ...props }: ServerErrorProps) => (
    <ScreenBlock
        title={title || 'Something went wrong'}
        icon={title === 'Access Denied' ? ShieldOff : CircleAlert}
        code={title === 'Access Denied' ? 403 : undefined}
        {...props}
    />
);

const NotFound = ({ title, message, onBack }: Partial<Pick<ScreenBlockProps, 'title' | 'message' | 'onBack'>>) => (
    <ScreenBlock
        title={title || 'Page not found'}
        icon={MapPinOff}
        code={404}
        message={message || 'The requested resource was not found.'}
        onBack={onBack}
    />
);

export { ServerError, NotFound };
export default ScreenBlock;
