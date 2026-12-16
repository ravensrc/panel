import { X } from 'lucide-react';
import React, { useEffect, useMemo, useRef, useState } from 'react';
import Spinner from '@/components/elements/Spinner';
import tw from 'twin.macro';
import styled, { css } from 'styled-components/macro';
import { breakpoint } from '@/theme';
import Fade from '@/components/elements/Fade';
import { createPortal } from 'react-dom';

export interface RequiredModalProps {
    visible: boolean;
    onDismissed: () => void;
    appear?: boolean;
    top?: boolean;
}

export interface ModalProps extends RequiredModalProps {
    children?: React.ReactNode;
    dismissable?: boolean;
    closeOnEscape?: boolean;
    closeOnBackground?: boolean;
    showSpinnerOverlay?: boolean;
}

export const ModalMask = styled.div`
    ${tw`fixed z-50 overflow-auto flex w-full inset-0`};
    background: rgba(0, 0, 0, 0.7);
`;

const ModalContainer = styled.div<{ alignTop?: boolean }>`
    max-width: 95%;
    max-height: calc(100dvh - 7rem);
    outline: none;
    ${breakpoint('md')`max-width: 75%`};
    ${breakpoint('lg')`max-width: min(740px, 65%)`};

    ${tw`relative flex flex-col w-full m-auto`};
    ${(props) =>
        props.alignTop &&
        css`
            margin-top: 20%;
            ${breakpoint('md')`margin-top: 10%`};
        `};

    margin-bottom: auto;

    & > .close-icon {
        ${tw`absolute right-0 p-2 text-white cursor-pointer opacity-75 transition-all duration-150 ease-linear hover:opacity-100`};
        top: -2.5rem;

        & > svg {
            ${tw`w-6 h-6`};
        }
    }
`;

const Modal: React.FC<ModalProps> = ({
    visible,
    appear,
    dismissable,
    showSpinnerOverlay,
    top = true,
    closeOnBackground = true,
    closeOnEscape = true,
    onDismissed,
    children,
}) => {
    const [render, setRender] = useState(visible);

    const isDismissable = useMemo(() => {
        return (dismissable ?? true) && !(showSpinnerOverlay || false);
    }, [dismissable, showSpinnerOverlay]);

    useEffect(() => {
        if (!isDismissable || !closeOnEscape) return;

        const handler = (e: KeyboardEvent) => {
            if (e.key === 'Escape') setRender(false);
        };

        window.addEventListener('keydown', handler);
        return () => {
            window.removeEventListener('keydown', handler);
        };
    }, [isDismissable, closeOnEscape, render]);

    useEffect(() => setRender(visible), [visible]);
    const dialog = useRef<HTMLDivElement>(null);
    useEffect(() => {
        if (!render) return;
        const previous = document.activeElement;
        const box = dialog.current;
        if (!box) return;
        if (!box.contains(previous)) box.focus();
        const trap = (event: KeyboardEvent) => {
            if (event.key !== 'Tab' || !box.contains(document.activeElement)) return;
            const focusable = Array.from(
                box.querySelectorAll<HTMLElement>('a[href],button,input,textarea,select,[tabindex]')
            ).filter((item) => item.tabIndex >= 0 && !item.matches(':disabled') && item.getClientRects().length);
            const first = focusable[0] || box;
            const last = focusable[focusable.length - 1] || box;
            if (document.activeElement === box || document.activeElement === (event.shiftKey ? first : last)) {
                event.preventDefault();
                (event.shiftKey ? last : first).focus();
            }
        };
        box.addEventListener('keydown', trap);
        return () => {
            box.removeEventListener('keydown', trap);
            if (previous instanceof HTMLElement && previous.isConnected) previous.focus();
        };
    }, [render]);

    return (
        <Fade in={render} appear={appear ?? true} onExited={() => onDismissed()}>
            <ModalMask
                onClick={(e) => e.stopPropagation()}
                onContextMenu={(e) => e.stopPropagation()}
                onMouseDown={(e) => {
                    if (isDismissable && closeOnBackground) {
                        e.stopPropagation();
                        if (e.target === e.currentTarget) {
                            setRender(false);
                        }
                    }
                }}
            >
                <ModalContainer
                    ref={dialog}
                    role='dialog'
                    aria-modal='true'
                    aria-label='Dialog'
                    tabIndex={-1}
                    alignTop={top}
                >
                    {isDismissable && (
                        <button
                            type='button'
                            aria-label='Close dialog'
                            className={'close-icon'}
                            onClick={() => setRender(false)}
                        >
                            <X size={20} />
                        </button>
                    )}
                    {showSpinnerOverlay && (
                        <Fade appear in>
                            <div
                                css={tw`absolute w-full h-full rounded flex items-center justify-center`}
                                style={{ background: 'hsla(211, 10%, 53%, 0.35)', zIndex: 9999 }}
                            >
                                <Spinner />
                            </div>
                        </Fade>
                    )}
                    <div
                        css={tw`bg-neutral-800 p-3 sm:p-4 md:p-6 rounded-xl border border-neutral-600 shadow-xl overflow-y-auto transition-all duration-150`}
                    >
                        {children}
                    </div>
                </ModalContainer>
            </ModalMask>
        </Fade>
    );
};

const PortaledModal: React.FC<ModalProps> = ({ children, ...props }) => {
    const element = useRef(document.getElementById('modal-portal'));

    return createPortal(<Modal {...props}>{children}</Modal>, element.current!);
};

export default PortaledModal;
