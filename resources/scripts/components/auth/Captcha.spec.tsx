/** @jest-environment jsdom */
import React from 'react';
import { act, fireEvent, render, screen, waitFor } from '@testing-library/react';
import { StoreProvider } from 'easy-peasy';
import { MemoryRouter, Route } from 'react-router-dom';
import { store } from '@/state';
import http from '@/api/http';
import LoginContainer from './LoginContainer';
import ForgotPasswordContainer from './ForgotPasswordContainer';

interface Challenge {
    callback: (token: string) => void;
    'expired-callback': () => void;
    'error-callback': () => void;
}

let challenge: Challenge;
const execute = jest.fn();
const reset = jest.fn();

beforeEach(() => {
    Object.defineProperty(window, 'grecaptcha', {
        configurable: true,
        value: {
            ready: (callback: () => void) => callback(),
            render: (_: HTMLElement, callbacks: Challenge) => {
                challenge = callbacks;
                return 0;
            },
            execute,
            reset,
        },
    });
    store.getActions().settings.setSettings({
        name: 'Panel',
        locale: 'en',
        recaptcha: { enabled: true, siteKey: 'test-key' },
    });
    jest.spyOn(http, 'get').mockResolvedValue({ data: '' });
    jest.spyOn(http, 'post').mockResolvedValue({
        data: { data: { complete: false, confirmation_token: 'checkpoint' } },
    });
});

afterEach(() => {
    jest.restoreAllMocks();
    jest.clearAllMocks();
    Reflect.deleteProperty(window, 'grecaptcha');
});

async function startLogin(remember = false) {
    const { container } = render(
        <StoreProvider store={store}>
            <MemoryRouter initialEntries={['/auth/login']}>
                <Route exact path='/auth/login' component={LoginContainer} />
                <Route path='/auth/login/checkpoint'>Enter second factor</Route>
            </MemoryRouter>
        </StoreProvider>
    );
    expect(screen.getByRole('button', { name: /Sign in with a passkey/ })).toBeEnabled();
    if (remember) fireEvent.click(screen.getByLabelText('Remember me'));
    fireEvent.change(container.querySelector('input[name=username]')!, { target: { value: 'tester' } });
    fireEvent.change(container.querySelector('input[name=password]')!, { target: { value: 'test-value' } });
    fireEvent.click(screen.getByRole('button', { name: 'Sign in' }));
    await waitFor(() => expect(execute).toHaveBeenCalledTimes(1));
}

it('uses the first CAPTCHA result once and proceeds to the two-factor checkpoint', async () => {
    await startLogin();
    expect(http.post).not.toHaveBeenCalled();
    await act(async () => challenge.callback('verified'));
    expect(execute).toHaveBeenCalledTimes(1);
    expect(http.get).toHaveBeenCalledWith('/sanctum/csrf-cookie');
    expect(http.post).toHaveBeenCalledWith('/auth/login', {
        user: 'tester',
        password: 'test-value',
        remember: false,
        'g-recaptcha-response': 'verified',
    });
    expect(http.post).toHaveBeenCalledTimes(1);
    expect(await screen.findByText('Enter second factor')).toBeInTheDocument();
});

it('submits the selected remember preference after verification', async () => {
    await startLogin(true);
    await act(async () => challenge.callback('verified'));
    expect(http.post).toHaveBeenCalledWith('/auth/login', expect.objectContaining({ remember: true }));
    expect(await screen.findByText('Enter second factor')).toBeInTheDocument();
});

it.each(['expired-callback', 'error-callback'] as const)('shows %s and permits a fresh attempt', async (event) => {
    await startLogin();
    await act(async () => challenge[event]());
    expect(await screen.findByRole('alert')).toHaveTextContent(/Verification (expired|failed)/);
    expect(http.post).not.toHaveBeenCalled();
    const button = screen.getByRole('button', { name: 'Sign in' });
    expect(button).toBeEnabled();
    fireEvent.click(button);
    await waitFor(() => expect(execute).toHaveBeenCalledTimes(2));
    await act(async () => challenge.callback('fresh'));
    expect(http.post).toHaveBeenCalledTimes(1);
    expect(await screen.findByText('Enter second factor')).toBeInTheDocument();
});

it('ignores duplicate verification and displays an API rejection', async () => {
    jest.mocked(http.post).mockRejectedValueOnce(new Error('Login was rejected'));
    await startLogin();
    await act(async () => {
        challenge.callback('verified');
        challenge.callback('duplicate');
    });
    expect(http.post).toHaveBeenCalledTimes(1);
    expect(await screen.findByRole('alert')).toHaveTextContent('Login was rejected');
    expect(screen.getByRole('button', { name: 'Sign in' })).toBeEnabled();
});

it('sends the password reset request once after verification', async () => {
    jest.mocked(http.post).mockResolvedValueOnce({ data: { status: 'Check your email' } });
    render(
        <StoreProvider store={store}>
            <MemoryRouter>
                <ForgotPasswordContainer />
            </MemoryRouter>
        </StoreProvider>
    );
    fireEvent.change(screen.getByRole('textbox'), { target: { value: 'tester@example.test' } });
    fireEvent.click(screen.getByRole('button', { name: 'Send Email' }));
    await waitFor(() => expect(execute).toHaveBeenCalledTimes(1));
    await act(async () => challenge.callback('verified'));
    expect(http.post).toHaveBeenCalledTimes(1);
    expect(http.post).toHaveBeenCalledWith('/auth/password', {
        email: 'tester@example.test',
        'g-recaptcha-response': 'verified',
    });
    expect(await screen.findByRole('alert')).toHaveTextContent('Check your email');
});

it('releases a stalled challenge and ignores a late token', async () => {
    jest.useFakeTimers();
    try {
        await startLogin();
        await act(async () => jest.advanceTimersByTimeAsync(90000));
        expect(screen.getByRole('alert')).toHaveTextContent('Verification expired');
        expect(screen.getByRole('button', { name: 'Sign in' })).toBeEnabled();
        await act(async () => challenge.callback('too-late'));
        expect(http.post).not.toHaveBeenCalled();
    } finally {
        jest.useRealTimers();
    }
});
