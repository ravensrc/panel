import React from 'react';
import PageContentBlock from '@/components/elements/PageContentBlock';
import { Dialog } from '@/components/elements/dialog';
import FlashMessageRender from '@/components/FlashMessageRender';
export function Settings({
    title,
    description,
    children,
}: {
    title: string;
    description: string;
    children: React.ReactNode;
}) {
    return (
        <PageContentBlock title={title}>
            <div className='settings-sheet'>
                <header>
                    <h1>{title}</h1>
                    <p>{description}</p>
                </header>
                {children}
            </div>
        </PageContentBlock>
    );
}
export function Row({ title, hint, children }: { title: string; hint?: React.ReactNode; children: React.ReactNode }) {
    return (
        <section className='setting-row'>
            <div>
                <h2>{title}</h2>
                {hint && <p>{hint}</p>}
            </div>
            <div>{children}</div>
        </section>
    );
}
export function Editor({
    title,
    open,
    close,
    children,
    flash,
}: {
    title: string;
    open: boolean;
    close: () => void;
    children: React.ReactNode;
    flash?: string;
}) {
    return (
        <Dialog open={open} onClose={close} title={title}>
            <div className='settings-editor'>
                {flash && <FlashMessageRender byKey={flash} />}
                {children}
            </div>
        </Dialog>
    );
}
