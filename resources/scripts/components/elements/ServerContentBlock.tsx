import { ChevronRight } from 'lucide-react';
import PageContentBlock, { PageContentBlockProps } from '@/components/elements/PageContentBlock';
import React from 'react';
import { ServerContext } from '@/state/server';

interface Props extends PageContentBlockProps {
    title: string;
}

const ServerContentBlock: React.FC<Props> = ({ title, children, ...props }) => {
    const name = ServerContext.useStoreState((state) => state.server.data!.name);

    return (
        <PageContentBlock title={`${name} | ${title}`} {...props}>
            {title !== 'Console' && title !== 'Overview' && (
                <h1 className='section-title'>
                    <span title={name}>{name}</span>
                    <ChevronRight size={16} />
                    {title}
                </h1>
            )}
            {children}
        </PageContentBlock>
    );
};

export default ServerContentBlock;
