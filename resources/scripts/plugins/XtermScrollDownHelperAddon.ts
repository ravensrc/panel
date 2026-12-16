import { createElement } from 'react';
import { createRoot, Root } from 'react-dom/client';
import { ArrowDown } from 'lucide-react';
import type { Terminal, ITerminalAddon, IDisposable } from 'xterm';

export class ScrollDownHelperAddon implements ITerminalAddon {
    private terminal?: Terminal;
    private subscriptions: IDisposable[] = [];
    private element?: HTMLButtonElement;
    private icon?: Root;

    activate(terminal: Terminal): void {
        this.terminal = terminal;

        this.subscriptions.push(
            terminal.onScroll(() => {
                if (this.isScrolledDown()) {
                    this.hide();
                }
            })
        );

        this.subscriptions.push(
            terminal.onLineFeed(() => {
                if (!this.isScrolledDown()) {
                    this.show();
                }
            })
        );

        this.show();
    }

    dispose(): void {
        this.subscriptions.splice(0).forEach((subscription) => subscription.dispose());
        this.icon?.unmount();
        this.icon = undefined;
        this.element?.remove();
        this.element = undefined;
        this.terminal = undefined;
    }

    show(): void {
        if (!this.terminal || !this.terminal.element) {
            return;
        }
        if (this.element) {
            this.element.style.visibility = 'visible';
            return;
        }

        this.terminal.element.style.position = 'relative';

        this.element = document.createElement('button');
        this.element.type = 'button';
        this.element.setAttribute('aria-label', 'Scroll to latest output');
        this.icon = createRoot(this.element);
        this.icon.render(createElement(ArrowDown, { size: 18 }));
        this.element.style.borderRadius = '8px';
        this.element.style.color = 'var(--ink)';
        this.element.style.position = 'absolute';
        this.element.style.right = '1.5rem';
        this.element.style.bottom = '.5rem';
        this.element.style.padding = '.5rem';
        this.element.style.fontSize = '1.25em';
        this.element.style.boxShadow = 'var(--shadow)';
        this.element.style.backgroundColor = 'var(--hover)';
        this.element.style.zIndex = '999';
        this.element.style.cursor = 'pointer';

        this.element.addEventListener('click', () => {
            this.terminal?.scrollToBottom();
        });

        this.terminal.element.appendChild(this.element);
    }

    hide(): void {
        if (this.element) {
            this.element.style.visibility = 'hidden';
        }
    }

    isScrolledDown(): boolean {
        const buffer = this.terminal?.buffer.active;
        return buffer?.viewportY === buffer?.baseY;
    }
}
