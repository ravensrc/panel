@extends('layouts.admin')
@section('title')
    Manage User: {{ $user->username }}
@endsection
@section('content-header')
    <h1>{{ $user->name_first }} {{ $user->name_last}}</h1>
@endsection
@section('content')
    <form action="{{ route('admin.users.view', $user->id) }}" method="post">
    <section class="chapter">
        <header>
            <h2>Account profile</h2>
        </header>
        <div class="fields">
            <div class="field">
                <label for="email" class="control-label">Email</label>
                <div>
                    <input type="email" name="email" value="{{ $user->email }}" class="control form-autocomplete-stop">
                </div>
            </div>
            <div class="field">
                <label for="registered" class="control-label">Username</label>
                <div>
                    <input type="text" name="username" value="{{ $user->username }}" class="control form-autocomplete-stop">
                </div>
            </div>
            <div class="field">
                <label for="registered" class="control-label">Client First Name</label>
                <div>
                    <input type="text" name="name_first" value="{{ $user->name_first }}" class="control form-autocomplete-stop">
                </div>
            </div>
            <div class="field">
                <label for="registered" class="control-label">Client Last Name</label>
                <div>
                    <input type="text" name="name_last" value="{{ $user->name_last }}" class="control form-autocomplete-stop">
                </div>
            </div>
            <div class="field">
                <label class="control-label">Default Language</label>
                <div>
                    <select name="language" class="control">
                        @foreach($languages as $key => $value)
                            <option value="{{ $key }}" @if($user->language === $key) selected @endif>{{ $value }}</option>
                        @endforeach
                    </select>
                    <p class="text-muted"><small>The default language to use when rendering the Panel for this user.</small></p>
                </div>
            </div>
        </div>

    </section>
    <section class="chapter">
        <header>
            <h2>Sign-in password</h2>
        </header>
        <div class="fields">
            <div class="notice success" style="display:none;margin-bottom:10px;" id="gen_pass"></div>
            <div class="field">
                <label for="password" class="control-label">Password <span class="field-optional"></span></label>
                <div>
                    <input type="password" id="password" name="password" class="control form-autocomplete-stop">
                    <p class="text-muted small">Leave blank to keep this user's password the same. User will not receive any notification if password is changed.</p>
                </div>
            </div>
        </div>
    </section>
    <section class="chapter">
        <header>
            <h2>Panel access</h2>
        </header>
        <div class="fields">
            <div class="field">
                <label for="root_admin" class="control-label">Administrator</label>
                <div>
                    <select name="root_admin" class="control">
                        <option value="0">@lang('strings.no')</option>
                        <option value="1" {{ $user->root_admin ? 'selected="selected"' : '' }}>@lang('strings.yes')</option>
                    </select>
                    <p class="text-muted"><small>Setting this to 'Yes' gives a user full administrative access.</small></p>
                </div>
            </div>
        </div>
    </section>
    <footer class="commit">
            {!! csrf_field() !!}
            {!! method_field('PATCH') !!}
            <input type="submit" value="Update User" class="action primary">
        </footer>
</form>
<section class="chapter caution">
    <header>
        <h2>Delete User</h2>
    </header>
    <div class="fields">
        <p >There must be no servers associated with this account in order for it to be deleted.</p>
    </div>
    <footer class="actions">
        <form action="{{ route('admin.users.view', $user->id) }}" method="POST">
            {!! csrf_field() !!}
            {!! method_field('DELETE') !!}
            <input id="delete" type="submit" class="action danger" {{ $user->servers->count() < 1 ?: 'disabled' }} value="Delete User" />
        </form>
    </footer>
</section>
@endsection
