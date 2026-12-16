<?php
$code ??= 500;
$pages = [
    400 => ['FileQuestion', 'Bad request', 'Check the address or form fields and try again.'],
    401 => ['KeyRound', 'Sign in required', 'Sign in to continue to the panel.'],
    403 => ['ShieldOff', 'Access denied', 'You do not have permission to open this page. Contact a panel administrator if you need access.'],
    404 => ['MapPinOff', 'Page not found', 'Check the address. This page may have moved or been removed.'],
    405 => ['Ban', 'Action unavailable', 'Open the page from the panel and try the action again.'],
    408 => ['Timer', 'Request timed out', 'Check your connection and try again.'],
    409 => ['GitPullRequest', 'Conflicting changes', 'Reload the page to see the latest changes before continuing.'],
    413 => ['FileWarning', 'Upload too large', 'Choose a smaller file and try again.'],
    419 => ['Clock', 'Session expired', 'Sign in again before submitting your changes.'],
    422 => ['ListChecks', 'Check your entries', 'Review the form and correct the highlighted fields.'],
    429 => ['Hourglass', 'Too many requests', 'Wait a moment before you try again.'],
    500 => ['ServerCrash', 'Internal server error', 'The panel could not complete your request. Try again shortly.'],
    502 => ['Unplug', 'Service unavailable', 'An upstream service did not respond correctly. Try again shortly.'],
    503 => ['Wrench', 'Service unavailable', 'The panel is temporarily unavailable or undergoing maintenance. Please try again later.'],
    504 => ['Timer', 'Gateway timeout', 'A service took too long to respond. Check again in a moment.'],
];
[$icon, $title, $description] = $pages[$code] ?? ($code >= 500 ? $pages[500] : $pages[400]);
$login = in_array($code, [401, 419], true);
$icons = [
    'FileQuestion' => '<svg xmlns="http://www.w3.org/2000/svg" width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-file-question-mark lucide-file-question" aria-hidden="true"><path d="M6 22a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h8a2.4 2.4 0 0 1 1.704.706l3.588 3.588A2.4 2.4 0 0 1 20 8v12a2 2 0 0 1-2 2z"></path><path d="M9 9.5a3 2.5 0 0 1 6 0c0 2-2 2-3 3.5"></path><path d="M12 17h.01"></path></svg>',
    'KeyRound' => '<svg xmlns="http://www.w3.org/2000/svg" width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-key-round" aria-hidden="true"><path d="M2.586 17.414A2 2 0 0 0 2 18.828V21a1 1 0 0 0 1 1h3a1 1 0 0 0 1-1v-1a1 1 0 0 1 1-1h1a1 1 0 0 0 1-1v-1a1 1 0 0 1 1-1h.172a2 2 0 0 0 1.414-.586l.814-.814a6.5 6.5 0 1 0-4-4z"></path><circle cx="16.5" cy="7.5" r=".5" fill="currentColor"></circle></svg>',
    'ShieldOff' => '<svg xmlns="http://www.w3.org/2000/svg" width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-shield-off" aria-hidden="true"><path d="m2 2 20 20"></path><path d="M5 5a1 1 0 0 0-1 1v7c0 5 3.5 7.5 7.67 8.94a1 1 0 0 0 .67.01c2.35-.82 4.48-1.97 5.9-3.71"></path><path d="M9.309 3.652A12.3 12.3 0 0 0 11.24 2.28a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1v7a10 10 0 0 1-.08 1.264"></path></svg>',
    'MapPinOff' => '<svg xmlns="http://www.w3.org/2000/svg" width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-map-pin-off" aria-hidden="true"><path d="M12.75 7.09a3 3 0 0 1 2.16 2.16"></path><path d="M17.072 17.072c-1.634 2.17-3.527 3.912-4.471 4.727a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 1.432-4.568"></path><path d="m2 2 20 20"></path><path d="M8.475 2.818A8 8 0 0 1 20 10c0 1.183-.31 2.377-.81 3.533"></path><path d="M9.13 9.13a3 3 0 0 0 3.74 3.74"></path></svg>',
    'Ban' => '<svg xmlns="http://www.w3.org/2000/svg" width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-ban" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><path d="M4.929 4.929 19.07 19.071"></path></svg>',
    'Timer' => '<svg xmlns="http://www.w3.org/2000/svg" width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-timer" aria-hidden="true"><line x1="10" x2="14" y1="2" y2="2"></line><line x1="12" x2="15" y1="14" y2="11"></line><circle cx="12" cy="14" r="8"></circle></svg>',
    'GitPullRequest' => '<svg xmlns="http://www.w3.org/2000/svg" width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-git-pull-request" aria-hidden="true"><circle cx="18" cy="18" r="3"></circle><circle cx="6" cy="6" r="3"></circle><path d="M13 6h3a2 2 0 0 1 2 2v7"></path><line x1="6" x2="6" y1="9" y2="21"></line></svg>',
    'FileWarning' => '<svg xmlns="http://www.w3.org/2000/svg" width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-file-exclamation-point lucide-file-warning" aria-hidden="true"><path d="M6 22a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h8a2.4 2.4 0 0 1 1.704.706l3.588 3.588A2.4 2.4 0 0 1 20 8v12a2 2 0 0 1-2 2z"></path><path d="M12 9v4"></path><path d="M12 17h.01"></path></svg>',
    'Clock' => '<svg xmlns="http://www.w3.org/2000/svg" width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-clock" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><path d="M12 6v6l4 2"></path></svg>',
    'ListChecks' => '<svg xmlns="http://www.w3.org/2000/svg" width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-list-checks" aria-hidden="true"><path d="M13 5h8"></path><path d="M13 12h8"></path><path d="M13 19h8"></path><path d="m3 17 2 2 4-4"></path><path d="m3 7 2 2 4-4"></path></svg>',
    'Hourglass' => '<svg xmlns="http://www.w3.org/2000/svg" width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-hourglass" aria-hidden="true"><path d="M5 22h14"></path><path d="M5 2h14"></path><path d="M17 22v-4.172a2 2 0 0 0-.586-1.414L12 12l-4.414 4.414A2 2 0 0 0 7 17.828V22"></path><path d="M7 2v4.172a2 2 0 0 0 .586 1.414L12 12l4.414-4.414A2 2 0 0 0 17 6.172V2"></path></svg>',
    'ServerCrash' => '<svg xmlns="http://www.w3.org/2000/svg" width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-server-crash" aria-hidden="true"><path d="M6 10H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2h-2"></path><path d="M6 14H4a2 2 0 0 0-2 2v4a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-4a2 2 0 0 0-2-2h-2"></path><path d="M6 6h.01"></path><path d="M6 18h.01"></path><path d="m13 6-4 6h6l-4 6"></path></svg>',
    'Unplug' => '<svg xmlns="http://www.w3.org/2000/svg" width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-unplug" aria-hidden="true"><path d="m19 5 3-3"></path><path d="m2 22 3-3"></path><path d="M6.3 20.3a2.4 2.4 0 0 0 3.4 0L12 18l-6-6-2.3 2.3a2.4 2.4 0 0 0 0 3.4Z"></path><path d="M7.5 13.5 10 11"></path><path d="M10.5 16.5 13 14"></path><path d="m12 6 6 6 2.3-2.3a2.4 2.4 0 0 0 0-3.4l-2.6-2.6a2.4 2.4 0 0 0-3.4 0Z"></path></svg>',
    'Wrench' => '<svg xmlns="http://www.w3.org/2000/svg" width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-wrench" aria-hidden="true"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.106-3.105c.32-.322.863-.22.983.218a6 6 0 0 1-8.259 7.057l-7.91 7.91a1 1 0 0 1-2.999-3l7.91-7.91a6 6 0 0 1 7.057-8.259c.438.12.54.662.219.984z"></path></svg>',
    'Timer' => '<svg xmlns="http://www.w3.org/2000/svg" width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-timer" aria-hidden="true"><line x1="10" x2="14" y1="2" y2="2"></line><line x1="12" x2="15" y1="14" y2="11"></line><circle cx="12" cy="14" r="8"></circle></svg>',
];
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $code ?> · <?= $title ?> · RavenSRC</title>
<style>
:root{color-scheme:dark;--bg:#09090b;--fg:#fafafa;--secondary:#a1a1aa;--accent:#f9c470;--fault:#fc9292;--info:#87bbff}
@media(prefers-color-scheme:light){:root:not([data-theme=dark]){color-scheme:light;--bg:white;--fg:#141417;--secondary:#55555d;--accent:#915000;--fault:#ad252c;--info:#185ab0}}
:root[data-theme=light]{color-scheme:light;--bg:white;--fg:#141417;--secondary:#55555d;--accent:#915000;--fault:#ad252c;--info:#185ab0}
html{scrollbar-width:thin;scrollbar-color:var(--secondary) transparent}
body{display:grid;place-items:center;margin:0;background:var(--bg);color:var(--fg);min-height:100vh;min-height:100dvh;font:15px/1.55 system-ui,sans-serif;letter-spacing:-.015em}
main{max-width:395px;text-align:center;padding:24px}svg{color:var(--<?= $code===404?'info':($code>=500&&$code!==503?'fault':'accent') ?>)}
strong{display:block;font-size:clamp(52px,10vw,76px);letter-spacing:-.07em;line-height:1.15;margin:14px 0}
h1{font-size:22px;font-weight:570;letter-spacing:-.04em;margin:0}
p{color:var(--secondary);margin:8px 0 26px}
a{display:inline-block;padding:10px 17px;color:var(--bg);background:var(--fg);text-decoration:none;border-radius:8px;font-weight:600;font-size:14px}
footer{margin-top:38px;color:var(--secondary);font-weight:600;letter-spacing:-.04em}
</style>
<script>try{document.documentElement.dataset.theme=localStorage.getItem('theme')||'system'}catch{}</script>
</head>
<body><main>
<?= $icons[$icon] ?>
<strong><?= $code ?></strong>
<h1><?= $title ?></h1>
<p><?= $description ?></p>
<a href="<?= $login ? '/auth/login' : '/' ?>"><?= $login ? 'Sign in' : 'Return to panel' ?></a>
<footer>RavenSRC</footer>
</main></body></html>
