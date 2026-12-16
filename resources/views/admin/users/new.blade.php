@extends('layouts.admin')
@section('title')
    Create User
@endsection
@section('content-header')
    <h1>Create User</h1>
@endsection
@section('content')
    <form method="post">
    <section class="chapter">
        <header>
            <h2>Account profile</h2>
        </header>
        <div class="fields">
            <div class="field">
                <label for="email" class="control-label">Email</label>
                <div>
                    <input type="text" autocomplete="off" name="email" value="{{ old('email') }}" class="control" />
                </div>
            </div>
            <div class="field">
                <label for="username" class="control-label">Username</label>
                <div>
                    <input type="text" autocomplete="off" name="username" value="{{ old('username') }}" class="control" />
                </div>
            </div>
            <div class="field">
                <label for="name_first" class="control-label">Client First Name</label>
                <div>
                    <input type="text" autocomplete="off" name="name_first" value="{{ old('name_first') }}" class="control" />
                </div>
            </div>
            <div class="field">
                <label for="name_last" class="control-label">Client Last Name</label>
                <div>
                    <input type="text" autocomplete="off" name="name_last" value="{{ old('name_last') }}" class="control" />
                </div>
            </div>
            <div class="field">
                <label class="control-label">Default Language</label>
                <div>
                    <select name="language" class="control">
                        @foreach($languages as $key => $value)
                            <option value="{{ $key }}" @if(config('app.locale') === $key) selected @endif>{{ $value }}</option>
                        @endforeach
                    </select>
                    <p class="text-muted"><small>The default language to use when rendering the Panel for this user.</small></p>
                </div>
            </div>
        </div>

    </section>
    <section class="chapter">
        <header>
            <h2>Panel access</h2>
        </header>
        <div class="fields">
            <div class="field wide">
                <label for="root_admin" class="control-label">Administrator</label>
                <div>
                    <select name="root_admin" class="control">
                        <option value="0">@lang('strings.no')</option>
                        <option value="1">@lang('strings.yes')</option>
                    </select>
                    <p class="text-muted"><small>Setting this to 'Yes' gives a user full administrative access.</small></p>
                </div>
            </div>
        </div>
    </section>
    <section class="chapter">
        <header>
            <h2>Sign-in password</h2>
        </header>
        <div class="fields">
            <div class="notice info">
                <p>Providing a user password is optional. New user emails prompt users to create a password the first time they login. If a password is provided here you will need to find a different method of providing it to the user.</p>
            </div>
            <div id="gen_pass" class="notice success" style="display:none;margin-bottom: 10px;"></div>
            <div class="field">
                <label for="pass" class="control-label">Password</label>
                <div>
                    <input type="password" name="password" class="control" />
                </div>
            </div>
        </div>
    </section>
    <footer class="commit">
            {!! csrf_field() !!}
            <input type="submit" value="Create User" class="action primary">
        </footer>
</form>
@endsection
@section('footer-scripts')
    @parent
    <script>$("#gen_pass_bttn").click(function (event) {
            event.preventDefault();
            $.ajax({
                type: "GET",
                url: "/password-gen/12",
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
               },
                success: function(data) {
                    $("#gen_pass").html('<strong>Generated Password:</strong> ' + data).slideDown();
                    $('input[name="password"], input[name="password_confirmation"]').val(data);
                    return false;
                }
            });
            return false;
        });
    </script>
@endsection
