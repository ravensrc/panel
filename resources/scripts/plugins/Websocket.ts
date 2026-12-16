import { EventEmitter } from 'events';

const terminalCodes = new Set([1000, 1001, 1005, 4400, 4409]);

export class Websocket extends EventEmitter {
    private socket?: WebSocket;
    private url?: string;
    private token = '';
    private attempts = 0;
    private retry?: ReturnType<typeof setTimeout>;

    connect(url: string): this {
        this.url = url;
        this.attempts = 0;
        this.open();
        return this;
    }

    open() {
        if (!this.url || this.socket) return;
        clearTimeout(this.retry);
        const socket = new WebSocket(this.url);
        this.socket = socket;

        socket.onopen = () => {
            if (socket !== this.socket) return;
            this.attempts = 0;
            this.emit('SOCKET_OPEN');
            this.authenticate();
        };
        socket.onmessage = ({ data }) => {
            if (socket !== this.socket) return;
            let message: { event: string; args?: unknown[] };
            try {
                message = JSON.parse(data);
            } catch {
                console.warn('Invalid JSON from the daemon socket.');
                return;
            }
            if (typeof message?.event !== 'string' || !Array.isArray(message.args ?? [])) {
                console.warn('Invalid event from the daemon socket.');
                return;
            }
            if (message.event === 'error' && !this.listenerCount('error')) {
                this.emit('SOCKET_ERROR', new Error('Wings reported a connection error.'));
                return;
            }
            this.emit(message.event, ...(message.args ?? []));
        };
        socket.onerror = (error) => {
            if (socket === this.socket) this.emit('SOCKET_ERROR', error);
        };
        socket.onclose = ({ code }) => {
            if (socket !== this.socket) return;
            this.socket = undefined;
            this.emit('SOCKET_CLOSE');
            if (!terminalCodes.has(code)) this.reconnect();
        };
    }

    reconnect() {
        if (!this.url || this.socket) return;
        clearTimeout(this.retry);
        if (this.attempts >= 20) {
            this.emit('SOCKET_CONNECT_ERROR');
            return;
        }

        const delay = Math.min(1000 * 2 ** this.attempts++, 15000);
        this.retry = setTimeout(() => {
            this.emit('SOCKET_RECONNECT');
            this.open();
        }, delay);
    }

    setToken(token: string, isUpdate = false): this {
        this.token = token;
        if (isUpdate) this.authenticate();
        return this;
    }

    authenticate() {
        if (this.token && this.socket?.readyState === WebSocket.OPEN) this.send('auth', this.token);
    }

    close(code = 1000, reason?: string) {
        clearTimeout(this.retry);
        this.url = undefined;
        this.token = '';
        const socket = this.socket;
        this.socket = undefined;
        if (socket) {
            socket.close(code, reason);
            this.emit('SOCKET_CLOSE');
        }
    }

    send(event: string, payload?: string | string[]) {
        if (this.socket?.readyState !== WebSocket.OPEN) {
            this.emit('SOCKET_ERROR', new Error('The console is disconnected.'));
            return;
        }
        this.socket.send(JSON.stringify({ event, args: Array.isArray(payload) ? payload : [payload] }));
    }
}
