const { chromium } = require('playwright');
(async () => {
    const input = JSON.parse(require('fs').readFileSync(0, 'utf8'));
    const b = await chromium.launch({ channel: 'chrome', headless: true });
    try {
        const p = await b.newPage();
        await p.route('**/*', (r) => r.fulfill({ contentType: 'text/html', body: '<title>Local test</title>' }));
        await p.goto('https://panel.test/');
        const c = await p.context().newCDPSession(p);
        await c.send('WebAuthn.enable');
        const { authenticatorId } = await c.send('WebAuthn.addVirtualAuthenticator', {
            options: {
                protocol: 'ctap2',
                transport: 'internal',
                hasResidentKey: true,
                hasUserVerification: true,
                isUserVerified: true,
                automaticPresenceSimulation: true,
            },
        });
        if (input.key) await c.send('WebAuthn.addCredential', { authenticatorId, credential: input.key });
        const response = await p.evaluate(
            async ({ options, key }) =>
                (
                    await (key
                        ? navigator.credentials.get({
                              publicKey: PublicKeyCredential.parseRequestOptionsFromJSON(options),
                          })
                        : navigator.credentials.create({
                              publicKey: PublicKeyCredential.parseCreationOptionsFromJSON(options),
                          }))
                ).toJSON(),
            input
        );
        const { credentials } = await c.send('WebAuthn.getCredentials', { authenticatorId });
        console.log(JSON.stringify({ response, key: credentials[0] }));
    } finally {
        await b.close();
    }
})().catch((e) => {
    console.error(e);
    process.exitCode = 1;
});
