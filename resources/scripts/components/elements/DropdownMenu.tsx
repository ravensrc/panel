import React, { createRef } from 'react';
import styled from 'styled-components/macro';
import tw from 'twin.macro';
import Fade from '@/components/elements/Fade';

interface Props {
    children: React.ReactNode;
    renderToggle: (onClick: (e: React.MouseEvent<any, MouseEvent>) => void) => React.ReactChild;
}

export const DropdownButtonRow = styled.button<{ danger?: boolean }>`
    ${tw`p-2 flex items-center rounded w-full text-neutral-500`};
    transition: 150ms all ease;

    &:hover {
        ${(props) => (props.danger ? tw`text-red-700 bg-red-100` : tw`text-neutral-100 bg-neutral-600`)};
    }
`;

interface State {
    posX: number;
    visible: boolean;
}

class DropdownMenu extends React.PureComponent<Props, State> {
    menu = createRef<HTMLDivElement>();
    trigger?: HTMLElement;

    state: State = {
        posX: 0,
        visible: false,
    };

    componentWillUnmount() {
        this.removeListeners();
    }

    componentDidUpdate(prevProps: Readonly<Props>, prevState: Readonly<State>) {
        const menu = this.menu.current;

        if (this.state.visible && !prevState.visible && menu) {
            document.addEventListener('click', this.windowListener);
            document.addEventListener('keydown', this.keyListener);
            document.addEventListener('contextmenu', this.contextMenuListener);
            const parent = menu.offsetParent?.getBoundingClientRect();
            menu.style.left = `${
                Math.max(
                    8,
                    Math.min(window.innerWidth - menu.clientWidth - 8, Math.round(this.state.posX - menu.clientWidth))
                ) - (parent?.left || 0)
            }px`;
            menu.style.maxHeight = 'min(420px, 65vh)';
            menu.style.overflowY = 'auto';
            const bounds = menu.getBoundingClientRect();
            if (bounds.bottom > window.innerHeight - 10)
                menu.style.transform =
                    'translateY(-' +
                    Math.min(Math.max(0, bounds.top - 10), bounds.bottom - window.innerHeight + 10) +
                    'px)';
            menu.querySelector<HTMLButtonElement>('button:not(:disabled)')?.focus({ preventScroll: true });
        }

        if (!this.state.visible && prevState.visible) {
            this.removeListeners();
        }
    }

    keyListener = (event: KeyboardEvent) => {
        if (this.menu.current && ['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(event.key)) {
            const options = Array.from(
                this.menu.current.querySelectorAll<HTMLElement>('button:not(:disabled),a[href]')
            );
            if (!options.length) return;
            event.preventDefault();
            const pos = options.indexOf(document.activeElement as HTMLElement);
            const idx =
                event.key === 'Home'
                    ? 0
                    : event.key === 'End'
                    ? options.length - 1
                    : (pos + (event.key === 'ArrowDown' ? 1 : -1) + options.length) % options.length;
            options[idx].focus();
        }
        if (event.key === 'Escape') {
            this.setState({ visible: false });
            this.trigger?.focus();
        }
    };

    removeListeners = () => {
        document.removeEventListener('keydown', this.keyListener);
        document.removeEventListener('click', this.windowListener);
        document.removeEventListener('contextmenu', this.contextMenuListener);
    };

    onClickHandler = (e: React.MouseEvent<any, MouseEvent>) => {
        e.preventDefault();
        this.trigger = e.currentTarget;
        this.triggerMenu(e.clientX || e.currentTarget.getBoundingClientRect().right);
    };

    contextMenuListener = () => this.setState({ visible: false });

    windowListener = (e: MouseEvent) => {
        const menu = this.menu.current;

        if (e.button === 2 || !this.state.visible || !menu) {
            return;
        }

        if (e.target === menu || menu.contains(e.target as Node)) {
            return;
        }

        if (e.target !== menu && !menu.contains(e.target as Node)) {
            this.setState({ visible: false });
        }
    };

    triggerMenu = (posX: number) =>
        this.setState((s) => ({
            posX: !s.visible ? posX : s.posX,
            visible: !s.visible,
        }));

    render() {
        return (
            <div>
                {this.props.renderToggle(this.onClickHandler)}
                <Fade in={this.state.visible}>
                    <div
                        ref={this.menu}
                        onClick={(e) => {
                            e.stopPropagation();
                            this.setState({ visible: false });
                        }}
                        style={{ width: '12rem', maxHeight: 'min(70vh, 26rem)', overflowY: 'auto' }}
                        css={tw`absolute bg-neutral-700 p-2 rounded-lg border border-neutral-600 shadow-lg text-neutral-200 z-50`}
                    >
                        {this.props.children}
                    </div>
                </Fade>
            </div>
        );
    }
}

export default DropdownMenu;
