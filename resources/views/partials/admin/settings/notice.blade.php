@section('settings::notice')
    @if(config('ravensrc.load_environment_only'))
        <div class="notice info" role="status">
            Settings are read-only. To enable editing, set <code>APP_ENVIRONMENT_ONLY=false</code>
            in the server’s <code>.env</code> file and run <code>php artisan config:clear</code>.
        </div>
    @endif
@endsection
