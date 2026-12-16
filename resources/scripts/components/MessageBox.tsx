import * as React from 'react';
import { CircleAlert, CircleCheck, X, Info, TriangleAlert } from 'lucide-react';
import styled from 'styled-components/macro';

export type FlashMessageType = 'success' | 'info' | 'warning' | 'error';

interface Props {
    onDismiss?: () => void;
    title?: string;
    children: string;
    type?: FlashMessageType;
}

const icons = { success: CircleCheck, error: CircleAlert, warning: TriangleAlert, info: Info };
const colors = { success: 'var(--good)', error: 'var(--danger)', warning: 'var(--warn)', info: 'var(--second)' };

const Container = styled.div<{ $type: FlashMessageType }>`
    --tone: ${(p) => colors[p.$type]};
    display: flex;
    gap: 10px;
    align-items: flex-start;
    background: color-mix(in srgb, var(--tone) 8%, var(--surface));
    border: 1px solid color-mix(in srgb, var(--tone) 28%, var(--line));
    border-radius: 8px;
    padding: 12px 14px;
    color: var(--second);
    overflow-wrap: anywhere;
    svg {
        color: var(--tone);
        margin-top: 2px;
    }
    strong {
        display: block;
        font-weight: 550;
        color: var(--tone);
    }
`;

const MessageBox = ({ title, children, onDismiss, type = 'info' }: Props) => {
    const Icon = icons[type] || Info;
    return (
        <Container $type={type} role='alert'>
            <Icon size={17} />
            <div>
                {title && <strong>{title}</strong>}
                {children}
            </div>
            {onDismiss && (
                <button type='button' style={{ marginLeft: 'auto' }} onClick={onDismiss} aria-label='Dismiss message'>
                    <X size={16} />
                </button>
            )}
        </Container>
    );
};
export default MessageBox;
