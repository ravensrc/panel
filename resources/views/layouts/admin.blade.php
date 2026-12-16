<!DOCTYPE html>
<html>
    <head>
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <title>{{ config('app.name', 'RavenSRC Panel') }} - @yield('title')</title>
        <meta content="width=device-width, initial-scale=1" name="viewport">
        <meta name="_token" content="{{ csrf_token() }}">

        <link rel="apple-touch-icon" sizes="180x180" href="/favicons/apple-touch-icon.png">
        <link rel="icon" type="image/png" href="/favicons/favicon-32x32.png" sizes="32x32">
        <link rel="icon" type="image/png" href="/favicons/favicon-16x16.png" sizes="16x16">
        <link rel="manifest" href="/favicons/manifest.json">
        <link rel="shortcut icon" href="/favicons/favicon.ico">
        <meta name="msapplication-config" content="/favicons/browserconfig.xml">
        <meta name="theme-color" content="#09090b">
        <script src="/js/theme.js"></script>

        @include('layouts.scripts')

        @section('scripts')
            {!! Theme::css('vendor/select2/select2.min.css?t={cache-version}') !!}
        @show
        @vite('resources/styles/admin.css')
    <script>
document.addEventListener('error', function (event) {
    const image = event.target;
    if (image instanceof HTMLImageElement && image.getAttribute('src')?.startsWith('/profile/avatar/')) image.src = '/avatar.svg';
}, true);
</script>
</head>
    <body class="desk" data-page="{{ request()->route()->getName() }}">
<script>try{if(matchMedia('(min-width:768px)').matches&&sessionStorage.getItem('raven:admin:collapsed')==='1')document.body.classList.add('sidebar-collapse')}catch{}</script>
<aside class="main-sidebar" id="navigation">
    <a href="{{ route('index') }}" class="brand" aria-label="{{ config('app.name') }} dashboard">@include('partials.brand')</a>
    <nav class="sidebar">
        <ul class="sidebar-menu" aria-label="Administration">
            @foreach ([
                            'Overview' => [['admin.index','layout-dashboard','Dashboard'],['admin.health','activity','Health'],['admin.activity','clock','Activity']],
                            'Management' => [['admin.servers','server','Servers'],['admin.users','users','Users']],
                            'Infrastructure' => [['admin.nodes','network','Nodes'],['admin.locations','globe','Locations'],['admin.databases','database','Database hosts'],['admin.mounts','folder-tree','Mounts']],
                            'Configuration' => [['admin.eggs','boxes','Eggs'],['admin.settings','settings','Settings'],['admin.api.index','lock','API credentials']],
                            'Customization' => [['admin.plugins','gamepad2','Plugins'],['admin.themes','sun','Themes']]
                        ] as $section => $links)
                            <li class="header">{{ $section }}</li>
                            @foreach ($links as [$route,$icon,$label])
                                @php($active = request()->routeIs($route, $route.'.*') || ($route === 'admin.eggs' && request()->routeIs('admin.nests*')) || ($route === 'admin.api.index' && request()->routeIs('admin.api.*')))
                                <li class="{{ $active ? 'active' : '' }}"><a title="{{ $label }}" href="{{ route($route) }}" @if($active) aria-current="page" @endif><i class="ui-icon i-{{ $icon }}"></i><span>{{ $label }}</span></a></li>
                            @endforeach
                        @endforeach
        </ul>
    </nav>
</aside>
<button class="curtain" aria-label="Dismiss navigation"></button>
<header class="command">
    <button class="sidebar-toggle" aria-label="Toggle navigation" aria-controls="navigation"><i class="ui-icon i-menu"></i></button>
    <a href="/admin" class="desktop">Administration</a>
    <button class="jump-trigger" aria-haspopup="dialog"><i class="ui-icon i-search"></i> Find page <kbd>Ctrl K</kbd></button>
    <div class="themes" role="group" aria-label="Colour theme">
                                @foreach (['dark' => 'moon', 'light' => 'sun', 'system' => 'monitor'] as $mode => $icon)
                                    <button type="button" data-mode="{{ $mode }}" aria-label="{{ $mode }} theme" title="{{ $mode }} theme"><i class="ui-icon i-{{ $icon }}"></i></button>
                                @endforeach
                            </div>
    <a href="{{ route('account') }}" title="Account settings"><img class="round" src="/profile/avatar/{{ Auth::user()->uuid }}" width="26" height="26" alt="Account"></a>
    <a href="{{ route('index') }}" title="Return to servers" aria-label="Return to servers"><i class="ui-icon i-server"></i></a>
    <a href="{{ route('auth.logout') }}" id="logoutButton" title="Sign out" aria-label="Sign out"><i class="ui-icon i-log-out"></i></a>
</header>
<dialog id="jump">
    <form method="dialog" class="tools"><input type="search" aria-label="Find admin page" placeholder="Find a page..." autocomplete="off"><button>Close</button></form><nav></nav>
</dialog>
<main class="content">
    @php($area = request()->segment(2))
    @if(request()->segment(3))
    <a class="back" href="/admin/{{ $area }}">&larr; {{ ['api'=>'API credentials','databases'=>'Database hosts'][$area]??ucfirst($area) }}</a>
    @endif
    <header class="titlebar">@yield('content-header')</header>
    @if ($errors->any())
        <section role="alert" class="notice danger"><b>Check the following fields</b><ul>
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul></section>
    @endif
    @foreach(Alert::getMessages() as $type=>$messages)
        @foreach($messages as $message)
            <div role="alert" class="notice {{ $type }}"><span>{{ $message }}</span><button type="button" data-dismiss-notice aria-label="Dismiss message"><i class="ui-icon i-x" aria-hidden="true"></i></button></div>
        @endforeach
    @endforeach
    @yield('content')
</main>
<footer class="main-footer">
                <span>&copy; {{ now()->year }} <a href="https://ravensrc.net">RavenSRC</a></span>
                <span>{{ $appVersion }} &middot; {{ round(microtime(true) - LARAVEL_START, 3) }}s</span>
                <a href="/logos/NOTICE.txt">Credits</a>
            </footer>

        @section('footer-scripts')
            {!! Theme::js('vendor/jquery/jquery.min.js?t={cache-version}') !!}
            {!! Theme::js('vendor/select2/select2.full.min.js?t={cache-version}') !!}
            <script src="/js/autocomplete.js" type="application/javascript"></script>

            @if(Auth::user()->root_admin)
                <script>
                    $('#logoutButton').on('click', function (event) {
                        event.preventDefault();

                        var that = this;
                        ravenPrompt({
                            title: 'Do you want to log out?',
                            type: 'warning',
                            showCancelButton: true,
                            confirmButtonColor: '#d9534f',
                            cancelButtonColor: '#d33',
                            confirmButtonText: 'Log out'
                        }, function () {
                             $.ajax({
                                type: 'POST',
                                url: '{{ route('auth.logout') }}',
                                data: {
                                    _token: '{{ csrf_token() }}'
                                },complete: function () {
                                    window.location.href = '{{route('auth.login')}}';
                                }
                        });
                    });
                });
                </script>
            @endif


        @show
    <script src="/js/operations.js?v={{ config('app.version') }}-1"></script>
    @if(request()->routeIs('admin.index','admin.health','admin.nodes','admin.nodes.view'))
        <script src="/js/admin-health.js?v=2"></script>
    @endif
    </body>
</html>
