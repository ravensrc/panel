import React from 'react';
import styled from 'styled-components/macro';
import Spinner from '@/components/elements/Spinner';

interface Props {
    isLoading?: boolean;
    size?: 'xsmall' | 'small' | 'large' | 'xlarge';
    color?: 'green' | 'red' | 'primary' | 'grey';
    isSecondary?: boolean;
}

const ButtonStyle = styled.button<Omit<Props, 'isLoading'>>`
    position: relative;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    font-size: ${(p) => (p.size === 'xsmall' ? '12px' : '14px')};
    font-weight: 500;
    line-height: 1.4;
    width: ${(p) => (p.size === 'xlarge' ? '100%' : 'auto')};
    padding: ${(p) =>
        p.size === 'xsmall' ? '5px 10px' : p.size === 'large' || p.size === 'xlarge' ? '11px 18px' : '8px 14px'};
    border-radius: 7px;
    --action: ${(p) => (p.color === 'red' ? 'var(--danger)' : p.color === 'green' ? 'var(--good)' : 'var(--ink)')};
    background: ${(p) => (p.isSecondary || p.color === 'grey' ? 'transparent' : 'var(--action)')};
    color: ${(p) => (p.isSecondary || p.color === 'grey' ? 'var(--action)' : 'var(--bg)')};
    border: 1px solid ${(p) => (p.isSecondary || p.color === 'grey' ? 'var(--strong)' : 'transparent')};
    &:hover:not(:disabled) {
        opacity: 0.85;
        border-color: var(--muted);
    }
    &:disabled {
        opacity: 0.6;
    }
`;

type ComponentProps = Omit<JSX.IntrinsicElements['button'], 'ref' | keyof Props> & Props;

const Button: React.FC<ComponentProps> = ({ children, isLoading, ...props }) => (
    <ButtonStyle {...props}>
        {isLoading && (
            <div className='absolute inset-0 flex items-center justify-center'>
                <Spinner size={'small'} />
            </div>
        )}
        <span className={isLoading ? 'opacity-0' : undefined}>{children}</span>
    </ButtonStyle>
);

type LinkProps = Omit<JSX.IntrinsicElements['a'], 'ref' | keyof Props> & Props;

const LinkButton: React.FC<LinkProps> = (props) => <ButtonStyle as={'a'} {...props} />;

export { LinkButton, ButtonStyle };
export default Button;
