import { Websocket } from './Websocket';

class Transport {
    static OPEN = 1;
    static instances: Transport[] = [];
    readyState = Transport.OPEN;
    send = jest.fn();
    close = jest.fn();
    onopen!: () => void;
    onclose!: (event: { code: number }) => void;
    onmessage!: (event: { data: string }) => void;

    constructor() {
        Transport.instances.push(this);
    }
}

const original = Object.getOwnPropertyDescriptor(globalThis, 'WebSocket');
beforeEach(() => {
    jest.useFakeTimers();
    Transport.instances = [];
    Object.defineProperty(globalThis, 'WebSocket', { configurable: true, value: Transport });
});
afterEach(() => {
    jest.useRealTimers();
    if (original) Object.defineProperty(globalThis, 'WebSocket', original);
    else Reflect.deleteProperty(globalThis, 'WebSocket');
});

it.each([1000, 1001, 4400, 4409])('does not reconnect after terminal close %i', (code) => {
    new Websocket().connect('wss://example.test');
    Transport.instances[0].onclose({ code });
    jest.runAllTimers();
    expect(Transport.instances).toHaveLength(1);
});

it('renews authentication without replaying console commands', () => {
    const socket = new Websocket().setToken('first').connect('wss://example.test');
    const first = Transport.instances[0];
    first.onopen();
    expect(first.send).toHaveBeenCalledWith(JSON.stringify({ event: 'auth', args: ['first'] }));
    socket.send('send command', 'status');
    first.onclose({ code: 1006 });
    socket.setToken('second', true);
    jest.advanceTimersByTime(1000);
    const second = Transport.instances[1];
    second.onopen();
    expect(second.send).toHaveBeenCalledTimes(1);
    expect(second.send).toHaveBeenCalledWith(JSON.stringify({ event: 'auth', args: ['second'] }));
    const listener = jest.fn();
    socket.on('status', listener);
    first.onmessage({ data: JSON.stringify({ event: 'status', args: ['offline'] }) });
    second.onmessage({ data: JSON.stringify({ event: 'status', args: ['running'] }) });
    expect(listener).toHaveBeenCalledTimes(1);
    expect(listener).toHaveBeenCalledWith('running');
    second.onclose({ code: 1006 });
    socket.close();
    jest.runAllTimers();
    expect(Transport.instances).toHaveLength(2);
});

it('handles daemon errors without throwing or exposing the raw payload', () => {
    const socket = new Websocket().connect('wss://example.test');
    const handler = jest.fn();
    socket.on('SOCKET_ERROR', handler);
    Transport.instances[0].onmessage({ data: JSON.stringify({ event: 'error', args: ['private detail'] }) });
    expect(handler).toHaveBeenCalledWith(new Error('Wings reported a connection error.'));
    socket.close();
});
