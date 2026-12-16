import React from 'react';
import { AnimatePresence, motion, useReducedMotion } from 'framer-motion';
import { transition } from '@/motion';

type Props = React.PropsWithChildren<{ in?: boolean; appear?: boolean; onExited?: () => void }>;
export default function Fade({ in: visible = true, appear = true, children, onExited }: Props) {
    const reduced = useReducedMotion();
    return (
        <AnimatePresence initial={appear && !reduced} onExitComplete={onExited}>
            {visible && (
                <motion.div
                    key='content'
                    initial={{ opacity: 0 }}
                    animate={{ opacity: 1 }}
                    exit={{ opacity: 0, pointerEvents: 'none' }}
                    transition={reduced ? { duration: 0 } : transition}
                >
                    {children}
                </motion.div>
            )}
        </AnimatePresence>
    );
}
