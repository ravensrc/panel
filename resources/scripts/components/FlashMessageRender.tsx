import { AnimatePresence, motion } from 'framer-motion';
import { surface } from '@/motion';
import React from 'react';
import MessageBox from '@/components/MessageBox';
import { useStoreState, useStoreActions } from '@/state/hooks';
import tw from 'twin.macro';

type Props = Readonly<{
    byKey?: string;
    className?: string;
}>;

const FlashMessageRender = ({ byKey, className }: Props) => {
    const items = useStoreState((state) => state.flashes.items);
    const dismiss = useStoreActions((actions) => actions.flashes.dismissFlash);
    const flashes = items.filter((f) => !byKey || f.key === byKey);

    return (
        <AnimatePresence>
            {flashes.length > 0 && (
                <motion.div {...surface} className={className}>
                    {flashes.map((flash, index) => (
                        <React.Fragment key={flash.id || flash.type + flash.message + index}>
                            {index > 0 && <div css={tw`mt-2`}></div>}
                            <MessageBox
                                onDismiss={() => dismiss(items.indexOf(flash))}
                                type={flash.type}
                                title={flash.title}
                            >
                                {flash.message}
                            </MessageBox>
                        </React.Fragment>
                    ))}
                </motion.div>
            )}
        </AnimatePresence>
    );
};

export default FlashMessageRender;
