import http from '@/api/http';

export async function signInWithPasskey(remember: boolean) {
    if (!window.PublicKeyCredential?.parseRequestOptionsFromJSON)
        throw new Error('Use a browser with passkey support over HTTPS.');
    await http.get('/sanctum/csrf-cookie');
    const options = await http.post('/auth/passkeys/options');
    const credential = await navigator.credentials.get({
        publicKey: PublicKeyCredential.parseRequestOptionsFromJSON(options.data),
    });
    if (!credential) throw new Error('Sign-in cancelled.');
    const response = await http.post('/auth/passkeys/verify', { credential, remember });
    return response.data.data;
}

export async function registerPasskey(name: string, password: string) {
    if (!window.PublicKeyCredential?.parseCreationOptionsFromJSON)
        throw new Error('Use a browser with passkey support over HTTPS.');
    const options = await http.post('/profile/passkeys/options', { password });
    const credential = await navigator.credentials.create({
        publicKey: PublicKeyCredential.parseCreationOptionsFromJSON(options.data),
    });
    if (!credential) throw new Error('Registration cancelled.');
    await http.post('/profile/passkeys', { name, credential });
}
