import React, { memo } from 'react';
import Glyph from '@/components/elements/Icon';
import { LucideIcon } from 'lucide-react';
import tw from 'twin.macro';
import isEqual from 'react-fast-compare';

interface Props {
    icon?: LucideIcon;
    title: string | React.ReactNode;
    className?: string;
    children: React.ReactNode;
}

const TitledGreyBox = ({ icon, title, children, className }: Props) => (
    <div css={tw`rounded-lg border border-neutral-600 bg-neutral-700`} className={className}>
        <div css={tw`rounded-t-lg py-3 px-4 border-b border-neutral-600`}>
            {typeof title === 'string' ? (
                <p css={tw`text-base font-medium`}>
                    {icon && <Glyph icon={icon} css={tw`mr-2 text-neutral-300`} />}
                    {title}
                </p>
            ) : (
                title
            )}
        </div>
        <div css={tw`p-4`}>{children}</div>
    </div>
);

export default memo(TitledGreyBox, isEqual);
