# Browser checks

Run from the panel root with Chrome and the Playwright Node module available to Node. The scripts use Chrome's headless channel. Playwright is a test-only prerequisite. The release bundle has no Playwright dependency.

Build the production assets and run `node tests/Browser/layouts.cjs`. It intercepts browser requests, simulates a server and checks client routes for rendering and horizontal overflow at 360, 768 and 1440 pixels in both themes. The scenarios include sticky footers, profile edits, avatar cropping and uploads, mobile navigation scroll, device renaming and sign-out, security dialogs with reduced motion, inbox dismissal, the startup reset confirmation, database creation dialog, event details, simulated console and resource events, and mobile graph bounds. These checks do not exercise a live daemon.

Set `RAVEN_CAPTURE=1` for local screenshots under `review/` and additional loading, missing page and error previews. The script intercepts the dashboard request for these failure scenarios. Keep the captures out of release archives.

Run `php vendor/bin/phpunit tests/Browser/CeremonyTest.php` only with the isolated testing database configured for PHPUnit. The test bootstrap rebuilds the database. Set APP_URL to https://panel.test and use array session, mail and cache drivers. The test submits Chrome virtual authenticator responses to the PHP routes, verifies replay rejection, last use and the two-factor checkpoint, and removes the credential.

For admin coverage, set RAVEN_ADMIN_BROWSER=1 and run `php vendor/bin/phpunit --filter testAdminWorkspace tests/Integration/Http/WorkspaceTest.php` on the isolated test database with built assets. Rendered test pages pass directly to Chrome through standard input. This checks the command palette, sidebar state, footer position and horizontal overflow at desktop, tablet and phone widths. Set RAVEN_AUTH_ONLY=1 to limit the client layout script to sign-in and recovery routes.
