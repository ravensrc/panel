@extends('layouts.admin')
@include('partials/admin.settings.nav', ['activeTab' => 'advanced'])
@section('title')
    Advanced Settings
@endsection
@section('content-header')
    <h1>Advanced Settings</h1>
@endsection
@section('content')
    @yield('settings::nav')
    <div class="admin-preferences">
    <form action="" method="POST">
<fieldset class="settings-fields" @disabled(config('ravensrc.load_environment_only'))>
        <section class="chapter">
            <header>
                <h2>reCAPTCHA</h2>
            </header>
            <div class="fields">
                    <div class="field">
                        <label class="control-label">Status</label>
                        <div>
                            <select class="control" name="recaptcha:enabled">
                                <option value="true">Enabled</option>
                                <option value="false" @selected(!filter_var(old('recaptcha:enabled', config('recaptcha.enabled')), FILTER_VALIDATE_BOOLEAN))>Disabled</option>
                            </select>
                            <p class="text-muted small">If enabled, login forms and password reset forms will do a silent captcha check and display a visible captcha if needed.</p>
                        </div>
                    </div>
                    <div class="field">
                        <label class="control-label">Site Key</label>
                        <div>
                            <input type="text" class="control" name="recaptcha:website_key" value="{{ old('recaptcha:website_key', config('recaptcha.website_key')) }}">
                        </div>
                    </div>
                    <div class="field">
                        <label class="control-label">Secret Key</label>
                        <div>
                            <input type="text" class="control" name="recaptcha:secret_key" value="{{ old('recaptcha:secret_key', config('recaptcha.secret_key')) }}">
                            <p class="text-muted small">Used for communication between your site and Google. Be sure to keep it a secret.</p>
                        </div>
                    </div>
                @if($showRecaptchaWarning)
                            <div class="notice warning">
                                You are currently using reCAPTCHA keys that were shipped with this Panel. For improved security it is recommended to <a href="https://www.google.com/recaptcha/admin">generate new invisible reCAPTCHA keys</a> that tied specifically to your website.
                            </div>
                @endif
            </div>
        </section>
        <section class="chapter">
            <header>
                <h2>HTTP Connections</h2>
            </header>
            <div class="fields">
                    <div class="field">
                        <label class="control-label">Connection Timeout</label>
                        <div>
                            <input type="number" min="1" max="60" required class="control" name="ravensrc:guzzle:connect_timeout" value="{{ old('ravensrc:guzzle:connect_timeout', config('ravensrc.guzzle.connect_timeout')) }}">
                            <p class="text-muted small">The amount of time in seconds to wait for a connection to be opened before throwing an error.</p>
                        </div>
                    </div>
                    <div class="field">
                        <label class="control-label">Request Timeout</label>
                        <div>
                            <input type="number" min="1" max="60" required class="control" name="ravensrc:guzzle:timeout" value="{{ old('ravensrc:guzzle:timeout', config('ravensrc.guzzle.timeout')) }}">
                            <p class="text-muted small">The amount of time in seconds to wait for a request to be completed before throwing an error.</p>
                        </div>
                    </div>
            </div>
        </section>
        <section class="chapter">
            <header>
                <h2>Automatic Allocation Creation</h2>
            </header>
            <div class="fields">
                    <div class="field">
                        <label class="control-label">Status</label>
                        <div>
                            <select class="control" name="ravensrc:client_features:allocations:enabled">
                                <option value="false">Disabled</option>
                                <option value="true" @selected(filter_var(old('ravensrc:client_features:allocations:enabled', config('ravensrc.client_features.allocations.enabled')), FILTER_VALIDATE_BOOLEAN))>Enabled</option>
                            </select>
                            <p class="text-muted small">If enabled users will have the option to automatically create new allocations for their server via the frontend.</p>
                        </div>
                    </div>
                    <div class="field">
                        <label class="control-label">Starting Port</label>
                        <div>
                            <input type="number" class="control" name="ravensrc:client_features:allocations:range_start" value="{{ old('ravensrc:client_features:allocations:range_start', config('ravensrc.client_features.allocations.range_start')) }}">
                            <p class="text-muted small">The starting port in the range that can be automatically allocated.</p>
                        </div>
                    </div>
                    <div class="field">
                        <label class="control-label">Ending Port</label>
                        <div>
                            <input type="number" class="control" name="ravensrc:client_features:allocations:range_end" value="{{ old('ravensrc:client_features:allocations:range_end', config('ravensrc.client_features.allocations.range_end')) }}">
                            <p class="text-muted small">The ending port in the range that can be automatically allocated.</p>
                        </div>
                    </div>
            </div>
        </section>
        <footer class="commit">
                {{ csrf_field() }}
                <button type="submit" name="_method" value="PATCH" class="action primary">Save</button>
            </footer>
    </fieldset>
</form>
</div>
@endsection
